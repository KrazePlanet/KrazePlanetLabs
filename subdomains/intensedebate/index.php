<?php
// Threadly — "Edit anyone's blogs/websites" IDOR.
// Ref: HackerOne #974222 (IntenseDebate). POST /edit-user-profile updates a
// blog row by the client-supplied hidBlogID[] (and radMainSite) with no
// ownership check, so an attacker edits any user's blog by swapping in the
// victim's incremental blog id. The save confirmation echoes the saved blog,
// which leaks the blog's private widget key.

session_start();
define('LAB_FLAG', 'flag{idor_edit_blogs_websites_intensedebate}');

// ── Database ────────────────────────────────────────────────────────────────
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'KrazePlanet';
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($db_host, $db_user, $db_pass);
if ($db->connect_error) { http_response_code(500); die('Service unavailable'); }
$db->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->select_db($db_name);
$db->set_charset('utf8mb4');

$db->query("CREATE TABLE IF NOT EXISTS lab_id_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    display_name VARCHAR(120) NOT NULL DEFAULT '',
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_id_blogs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    title VARCHAR(160) NOT NULL DEFAULT '',
    url VARCHAR(255) NOT NULL DEFAULT '',
    rss VARCHAR(255) NOT NULL DEFAULT '',
    widget_key VARCHAR(80) NOT NULL DEFAULT '',
    is_main TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed victim (staff) + a decoy, blog ids are incremental like the real app ─
$seed = $db->query("SELECT id FROM lab_id_blogs WHERE id=5001001");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_id_blogs AUTO_INCREMENT=5001001");
    $u = $db->prepare("INSERT INTO lab_id_users (username,email,password,display_name,description) VALUES (?,?,?,?,?)");
    $ps = password_hash('sarah-staff-pw-2026', PASSWORD_BCRYPT);
    $pm = password_hash('marco-pw-2026', PASSWORD_BCRYPT);
    $seeds = [
        ['sarah','sarah@threadly.io',$ps,'Sarah Mills','Threadly community lead. I moderate the official blog.'],
        ['marco','marco@threadly.io',$pm,'Marco Reyes','Travel writer. Comments welcome.'],
    ];
    foreach ($seeds as $s) { $u->bind_param('sssss',$s[0],$s[1],$s[2],$s[3],$s[4]); $u->execute(); }
    $u->close();
    $sarahId = 1; $marcoId = 2;
    $flag = LAB_FLAG;
    $b = $db->prepare("INSERT INTO lab_id_blogs (id,owner_id,title,url,rss,widget_key,is_main) VALUES (?,?,?,?,?,?,?)");
    $blogs = [
        [5001001,$sarahId,'Threadly Official Blog','https://blog.threadly.io','https://blog.threadly.io/feed',$flag,1],
        [5001002,$marcoId,'Marco Eats the World','https://marcoeats.example','https://marcoeats.example/rss','wk_live_8f21c9a4e7',1],
    ];
    foreach ($blogs as $r) { $b->bind_param('iissssi',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6]); $b->execute(); }
    $b->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cur_user($db){
    if (empty($_SESSION['id_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_id_users WHERE id=?");
    $st->bind_param('i',$_SESSION['id_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function new_widget_key(){ return 'wk_live_'.bin2hex(random_bytes(6)); }

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error = ''; $notice = ''; $savedBlogs = [];

if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ── Register ────────────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username) || $email==='' || strlen($pass)<6) {
        $error = 'Pick a username (3–40 chars), a valid email, and a 6+ char password.';
    } else {
        $chk = $db->prepare("SELECT id FROM lab_id_users WHERE username=?");
        $chk->bind_param('s',$username); $chk->execute();
        $taken = $chk->get_result()->num_rows>0; $chk->close();
        if ($taken) { $error = 'That username is taken.'; }
        else {
            $h = password_hash($pass, PASSWORD_BCRYPT);
            $st = $db->prepare("INSERT INTO lab_id_users (username,email,password,display_name) VALUES (?,?,?,?)");
            $st->bind_param('ssss',$username,$email,$h,$username); $st->execute();
            $uid = $db->insert_id; $st->close();
            // Give the new user a starter blog so the profile has a site to edit
            $wk = new_widget_key();
            $st = $db->prepare("INSERT INTO lab_id_blogs (owner_id,title,url,rss,widget_key,is_main) VALUES (?, 'My Blog','http://example.com','http://example.com/feed', ?, 1)");
            $st->bind_param('is',$uid,$wk); $st->execute(); $st->close();
            $_SESSION['id_uid'] = $uid;
            header('Location: /edit-user-profile'); exit;
        }
    }
}

// ── Login ───────────────────────────────────────────────────────────────────
if ($action === '' && $view === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username']) && !isset($_POST['txt_name'])) {
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $st = $db->prepare("SELECT * FROM lab_id_users WHERE username=?");
    $st->bind_param('s',$username); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass, $u['password'])) {
        $_SESSION['id_uid'] = $u['id'];
        header('Location: /edit-user-profile'); exit;
    }
    $error = 'Invalid username or password.';
}

$me = cur_user($db);

// ── Save profile — THE BUG: blogs updated by hidBlogID with no owner check ───
if ($me && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['txt_name'])) {
    $name = trim($_POST['txt_name'] ?? '');
    $desc = trim($_POST['txtDescription'] ?? '');
    $up = $db->prepare("UPDATE lab_id_users SET display_name=?, description=? WHERE id=?");
    $up->bind_param('ssi',$name,$desc,$me['id']); $up->execute(); $up->close();
    $me['display_name'] = $name; $me['description'] = $desc;

    $titles = $_POST['txtBlogTitle'] ?? [];
    $urls   = $_POST['txtBlogURL'] ?? [];
    $rsss   = $_POST['txtBlogRSS'] ?? [];
    $ids    = $_POST['hidBlogID'] ?? [];
    if (!is_array($titles)) $titles=[$titles];
    if (!is_array($urls)) $urls=[$urls];
    if (!is_array($rsss)) $rsss=[$rsss];
    if (!is_array($ids)) $ids=[$ids];

    $savedIds = [];
    $n = count($titles);
    for ($i=0; $i<$n; $i++) {
        $t = trim($titles[$i] ?? '');
        $url = trim($urls[$i] ?? '');
        $rss = trim($rsss[$i] ?? '');
        $bid = isset($ids[$i]) ? trim((string)$ids[$i]) : '';
        if ($t==='' && $url==='' && $rss==='') continue;
        if ($bid !== '' && ctype_digit($bid)) {
            // VULNERABLE: updates the blog with this id no matter who owns it.
            $st = $db->prepare("UPDATE lab_id_blogs SET title=?, url=?, rss=? WHERE id=?");
            $st->bind_param('sssi',$t,$url,$rss,$bid); $st->execute(); $st->close();
            $savedIds[] = (int)$bid;
        } else {
            $wk = new_widget_key();
            $st = $db->prepare("INSERT INTO lab_id_blogs (owner_id,title,url,rss,widget_key,is_main) VALUES (?,?,?,?,?,0)");
            $st->bind_param('issss',$me['id'],$t,$url,$rss,$wk); $st->execute();
            $savedIds[] = $db->insert_id; $st->close();
        }
    }

    // radMainSite: also trusted without an ownership check (the 2nd parameter
    // from the report). Sets the chosen blog as the account's main site.
    $main = trim((string)($_POST['radMainSite'] ?? ''));
    if ($main !== '' && ctype_digit($main)) {
        $db->query("UPDATE lab_id_blogs SET is_main=0 WHERE owner_id=".(int)$me['id']);
        $st = $db->prepare("UPDATE lab_id_blogs SET is_main=1 WHERE id=?");
        $st->bind_param('i',$main); $st->execute(); $st->close();
    }

    // Save confirmation echoes exactly the blogs that were written (by id).
    if ($savedIds) {
        $in = implode(',', array_map('intval',$savedIds));
        $res = $db->query("SELECT * FROM lab_id_blogs WHERE id IN ($in) ORDER BY id");
        while ($row = $res->fetch_assoc()) $savedBlogs[] = $row;
    }
    $notice = 'Your settings have been saved.';
}

// Gate
if (!$me && $view === 'profile') { header('Location: index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: /edit-user-profile'); exit; }

// Current user's blogs for the editor
$myBlogs = [];
if ($me) {
    $st = $db->prepare("SELECT * FROM lab_id_blogs WHERE owner_id=? ORDER BY is_main DESC, id ASC");
    $st->bind_param('i',$me['id']); $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) $myBlogs[] = $row;
    $st->close();
}
$mainId = 0; foreach ($myBlogs as $bg) { if ((int)$bg['is_main']===1) { $mainId=(int)$bg['id']; break; } }
if (!$mainId && $myBlogs) $mainId = (int)$myBlogs[0]['id'];

$pageTitle = $me ? 'Edit Profile · Threadly' : (($action==='register')?'Sign up · Threadly':'Sign in · Threadly');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#EDEFF2;color:#2C3338;line-height:1.5;min-height:100vh;}
a{color:#2271B1;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

/* Masthead */
.mast{background:#23282D;height:50px;display:flex;align-items:center;padding:0 20px;gap:12px;}
.mast-logo{display:flex;align-items:center;gap:8px;color:#fff;font-weight:800;font-size:1.08rem;}
.mast-logo .dot{width:22px;height:22px;border-radius:6px;background:#2271B1;display:flex;align-items:center;justify-content:center;font-size:.8rem;}
.mast-right{margin-left:auto;display:flex;align-items:center;gap:14px;color:#C3C4C7;font-size:.84rem;}
.mast-right a{color:#C3C4C7;}.mast-right a:hover{color:#fff;}

/* Auth */
.auth{max-width:400px;margin:0 auto;padding:56px 22px;}
.auth-logo{text-align:center;font-size:1.7rem;font-weight:800;color:#23282D;margin-bottom:4px;}
.auth-logo span{color:#2271B1;}
.auth-sub{text-align:center;font-size:.86rem;color:#6B7280;margin-bottom:24px;}
.card{background:#fff;border:1px solid #DCDCDE;border-radius:10px;}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#3C434A;margin-bottom:6px;}
.inp{width:100%;padding:10px 12px;border:1px solid #C3C4C7;border-radius:6px;font-size:.9rem;color:#2C3338;font-family:inherit;background:#fff;}
.inp:focus{outline:none;border-color:#2271B1;box-shadow:0 0 0 2px rgba(34,113,177,.2);}
.btn{border:none;border-radius:6px;font-size:.9rem;font-weight:600;cursor:pointer;font-family:inherit;padding:10px 18px;}
.btn-primary{background:#2271B1;color:#fff;}.btn-primary:hover{background:#135E96;}
.btn-wide{width:100%;}
.alert{border-radius:6px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FCF0F1;color:#9B1C1C;border-left:4px solid #D63638;}
.alert-ok{background:#EDFAEF;color:#0A7B34;border-left:4px solid #00A32A;}
.auth-foot{text-align:center;margin-top:16px;font-size:.85rem;color:#6B7280;}
.legal{text-align:center;font-size:.72rem;color:#8C8F94;margin-top:18px;}

/* App */
.wrap{max-width:900px;margin:0 auto;padding:26px 20px;display:flex;gap:24px;}
.side{width:200px;flex-shrink:0;}
.side-group{background:#fff;border:1px solid #DCDCDE;border-radius:8px;margin-bottom:14px;overflow:hidden;}
.side-link{display:block;padding:11px 16px;font-size:.88rem;color:#2271B1;border-bottom:1px solid #F0F0F1;}
.side-link:last-child{border-bottom:none;}
.side-link:hover{background:#F6F7F7;text-decoration:none;}
.side-link.active{background:#F0F0F1;color:#1D2327;font-weight:600;}
.content{flex:1;min-width:0;}
.panel{background:#fff;border:1px solid #DCDCDE;border-radius:8px;padding:26px 30px;}
.frow{display:flex;gap:18px;align-items:flex-start;margin-bottom:22px;}
.frow label.k{width:140px;flex-shrink:0;font-size:.92rem;font-weight:600;color:#1D2327;padding-top:8px;}
.frow .v{flex:1;}
.cnt{font-size:.76rem;color:#8C8F94;margin-top:5px;}

.sec-hdr{display:flex;justify-content:space-between;align-items:center;border-bottom:2px solid #8DC63F;padding-bottom:8px;margin:26px 0 16px;}
.sec-hdr h3{font-size:1.05rem;font-weight:700;color:#1D2327;}
.addlink{font-size:.92rem;font-weight:600;}
.thead{display:flex;gap:16px;font-size:.78rem;color:#646970;font-weight:600;padding:0 0 10px;border-bottom:1px solid #F0F0F1;}
.thead .c1{width:90px;} .thead .c2{flex:1;}
.blog{border-bottom:1px solid #F0F0F1;padding:18px 0;display:flex;gap:16px;}
.blog .radio{width:90px;flex-shrink:0;padding-top:4px;}
.blog .fields{flex:1;min-width:0;}
.blog .brow{display:flex;gap:14px;align-items:center;margin-bottom:10px;}
.blog .brow:last-child{margin-bottom:0;}
.blog .blabel{width:90px;flex-shrink:0;font-size:.86rem;font-weight:600;color:#3C434A;}
.blog .remove{margin-left:auto;font-size:.84rem;color:#B32D2E;}
.bkey{font-size:.76rem;color:#8C8F94;margin-top:4px;}
.bkey code{background:#F6F7F7;border:1px solid #E0E0E0;border-radius:4px;padding:1px 6px;color:#2C3338;}

.saved{background:#F6FBF7;border:1px solid #Bfe3C6;border-radius:8px;padding:16px 20px;margin-bottom:18px;}
.saved h4{font-size:.9rem;color:#0A7B34;margin-bottom:10px;}
.saved table{width:100%;border-collapse:collapse;font-size:.83rem;}
.saved th{text-align:left;color:#646970;font-weight:600;font-size:.74rem;text-transform:uppercase;letter-spacing:.03em;padding:6px 10px;border-bottom:1px solid #E6EFE8;}
.saved td{padding:7px 10px;border-bottom:1px solid #EEF6EF;}
.saved td.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;word-break:break-all;}
.save-bar{margin-top:22px;}
@media(max-width:720px){.wrap{flex-direction:column;}.side{width:100%;}.frow{flex-direction:column;gap:6px;}.frow label.k{width:auto;padding-top:0;}}
</style>
</head>
<body>

<?php if (!$me): ?>
<?php $isRegister = ($action==='register'); ?>
<div class="auth">
  <div class="auth-logo">Thread<span>ly</span></div>
  <div class="auth-sub">Comments &amp; community for your blog.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister ? '/signup' : '/login' ?>">
      <label class="lbl">Username</label>
      <input class="inp" name="username" placeholder="yourhandle" required style="margin-bottom:13px;">
      <?php if ($isRegister): ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@example.com" required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'At least 6 characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Create account':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already registered? <a href="/login">Sign in</a>' : "Don't have an account? <a href=\"/signup\">Sign up</a>" ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Threadly &middot; <a href="#">Terms</a> &middot; <a href="#">Privacy</a></div>
</div>

<?php else: ?>
<div class="mast">
  <div class="mast-logo"><span class="dot">T</span> Thread<span style="color:#72AEE6">ly</span></div>
  <div class="mast-right">
    <span><?= esc($me['username']) ?></span>
    <a href="/edit-user-profile">Dashboard</a>
    <a href="index.php?action=logout">Sign out</a>
  </div>
</div>

<div class="wrap">
  <aside class="side">
    <div class="side-group">
      <a class="side-link" href="#">Account</a>
      <a class="side-link active" href="/edit-user-profile">Profile</a>
      <a class="side-link" href="#">Picture</a>
      <a class="side-link" href="#">Services</a>
    </div>
    <div class="side-group">
      <a class="side-link" href="#">Following</a>
    </div>
    <div class="side-group">
      <a class="side-link" href="#">Your Information</a>
    </div>
  </aside>

  <section class="content">
    <div class="panel">
      <?php if ($notice): ?><div class="alert alert-ok"><?= esc($notice) ?></div><?php endif; ?>

      <?php if ($savedBlogs): ?>
      <div class="saved">
        <h4>&#10003; Saved sites</h4>
        <table>
          <thead><tr><th>Site ID</th><th>Title</th><th>URL</th><th>Widget key</th></tr></thead>
          <tbody>
            <?php foreach ($savedBlogs as $sb): ?>
            <tr>
              <td class="mono">#<?= (int)$sb['id'] ?></td>
              <td><?= esc($sb['title']) ?></td>
              <td class="mono"><?= esc($sb['url']) ?></td>
              <td class="mono"><?= esc($sb['widget_key']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <form method="POST" action="/edit-user-profile" id="profileForm">
        <input type="hidden" name="_idnonce" value="<?= esc(substr(hash('sha256', session_id().'threadly'),0,10)) ?>">

        <div class="frow">
          <label class="k">Display Name:</label>
          <div class="v"><input class="inp" type="text" name="txt_name" value="<?= esc($me['display_name']) ?>"></div>
        </div>
        <div class="frow">
          <label class="k">Description:</label>
          <div class="v">
            <textarea class="inp" name="txtDescription" rows="3" maxlength="140"><?= esc($me['description']) ?></textarea>
            <div class="cnt"><?= strlen($me['description']) ?>/140 characters used</div>
          </div>
        </div>

        <div class="sec-hdr">
          <h3>Blogs / Websites</h3>
          <a href="#" class="addlink" id="addBlog">Add Blog / Website</a>
        </div>

        <div class="thead"><div class="c1">Main site</div><div class="c2">Description</div></div>

        <div id="blogList">
          <?php foreach ($myBlogs as $bg): ?>
          <div class="blog">
            <div class="radio">
              <input type="radio" name="radMainSite" value="<?= (int)$bg['id'] ?>" <?= ((int)$bg['id']===$mainId)?'checked':'' ?>>
            </div>
            <div class="fields">
              <input type="hidden" name="hidBlogID[]" value="<?= (int)$bg['id'] ?>">
              <div class="brow">
                <span class="blabel">Blog Title:</span>
                <input class="inp" type="text" name="txtBlogTitle[]" value="<?= esc($bg['title']) ?>">
                <a href="#" class="remove">Remove site</a>
              </div>
              <div class="brow">
                <span class="blabel">Blog URL:</span>
                <input class="inp" type="text" name="txtBlogURL[]" value="<?= esc($bg['url']) ?>">
              </div>
              <div class="brow">
                <span class="blabel">Blog RSS:</span>
                <input class="inp" type="text" name="txtBlogRSS[]" value="<?= esc($bg['rss']) ?>">
              </div>
              <div class="bkey">Widget key: <code><?= esc($bg['widget_key']) ?></code> &nbsp;·&nbsp; Site ID <span class="mono">#<?= (int)$bg['id'] ?></span></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="save-bar">
          <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
      </form>
    </div>
  </section>
</div>

<template id="blogTpl">
  <div class="blog">
    <div class="radio"><input type="radio" name="radMainSite" value=""></div>
    <div class="fields">
      <input type="hidden" name="hidBlogID[]" value="">
      <div class="brow"><span class="blabel">Blog Title:</span><input class="inp" type="text" name="txtBlogTitle[]" placeholder="My blog"><a href="#" class="remove">Remove site</a></div>
      <div class="brow"><span class="blabel">Blog URL:</span><input class="inp" type="text" name="txtBlogURL[]" placeholder="http://"></div>
      <div class="brow"><span class="blabel">Blog RSS:</span><input class="inp" type="text" name="txtBlogRSS[]" placeholder="http://"></div>
    </div>
  </div>
</template>

<script>
  document.getElementById('addBlog').addEventListener('click', function(e){
    e.preventDefault();
    var t = document.getElementById('blogTpl').content.cloneNode(true);
    document.getElementById('blogList').appendChild(t);
  });
  document.getElementById('blogList').addEventListener('click', function(e){
    if (e.target.classList.contains('remove')) { e.preventDefault(); e.target.closest('.blog').remove(); }
  });
</script>

<?php endif; ?>

</body>
</html>
