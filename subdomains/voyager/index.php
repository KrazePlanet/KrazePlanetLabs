<?php
// Connectly — "delete anyone's featured media" IDOR.
// Ref: HackerOne #1608735 (LinkedIn). DELETE on the Voyager treasury-media
// endpoint takes a profileId + mediaId and deletes the media with no ownership
// check. Both ids are exposed in the victim's public profile (the featured
// single-media-viewer links), so no guessing is needed.

session_start();
define('LAB_FLAG', 'flag{idor_delete_featured_media_voyager}');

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

$db->query("CREATE TABLE IF NOT EXISTS lab_voy_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    slug VARCHAR(90) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    headline VARCHAR(190) NOT NULL DEFAULT '',
    location VARCHAR(120) NOT NULL DEFAULT '',
    verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_voy_featured (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'IMAGE',
    title VARCHAR(160) NOT NULL DEFAULT '',
    subtitle VARCHAR(200) NOT NULL DEFAULT '',
    hue INT NOT NULL DEFAULT 210,
    protected TINYINT(1) NOT NULL DEFAULT 0,
    secret VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed people + featured media (ids incremental, exposed in profile links) ─
$seed = $db->query("SELECT id FROM lab_voy_users WHERE slug='sarah-chen'");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_voy_users AUTO_INCREMENT=3100");
    $u = $db->prepare("INSERT INTO lab_voy_users (email,password,slug,name,headline,location,verified) VALUES (?,?,?,?,?,?,?)");
    $seeds = [
        ['sarah.chen@connectly.example', password_hash('sarah-staff-2026',PASSWORD_BCRYPT),'sarah-chen','Sarah Chen','VP of Engineering at Northwind · Keynote Speaker','San Francisco, CA',1],
        ['marco.reyes@connectly.example', password_hash('marco-2026',PASSWORD_BCRYPT),'marco-reyes','Marco Reyes','Product Designer · ex-Figma','Austin, TX',0],
    ];
    foreach ($seeds as $s) { $u->bind_param('ssssssi',$s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6]); $u->execute(); }
    $u->close();
    $sarahId = 3100; $marcoId = 3101;
    $flag = LAB_FLAG;
    $db->query("ALTER TABLE lab_voy_featured AUTO_INCREMENT=90200");
    $f = $db->prepare("INSERT INTO lab_voy_featured (owner_id,kind,title,subtitle,hue,protected,secret) VALUES (?,?,?,?,?,?,?)");
    $items = [
        // Sarah's pinned, verified keynote announcement — the protected target.
        [$sarahId,'IMAGE','Keynote: Scaling Northwind to 1B requests/day','Featured talk · DevCon 2026', 265, 1, $flag],
        [$sarahId,'LINK','“Women in Engineering Leadership” — my panel recap','northwind.example/blog', 210, 0, null],
        [$marcoId,'IMAGE','Redesigning the Connectly profile','Case study', 150, 0, null],
    ];
    foreach ($items as $r) { $f->bind_param('issssis',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6]); $f->execute(); }
    $f->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cur_user($db){
    if (empty($_SESSION['voy_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_voy_users WHERE id=?");
    $st->bind_param('i',$_SESSION['voy_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function user_by_slug($db,$slug){
    $st = $db->prepare("SELECT * FROM lab_voy_users WHERE slug=?");
    $st->bind_param('s',$slug); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function featured_of($db,$ownerId){
    $st = $db->prepare("SELECT * FROM lab_voy_featured WHERE owner_id=? ORDER BY id ASC");
    $st->bind_param('i',$ownerId); $st->execute();
    $r = $st->get_result(); $out=[]; while($x=$r->fetch_assoc())$out[]=$x; $st->close();
    return $out;
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';

if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ── Voyager DELETE endpoint — the vulnerable surface ────────────────────────
$uri = $_SERVER['REQUEST_URI'] ?? '';
$isVoyager = (strpos(strtok($uri,'?'),'/voyager/api/') !== false) || ($view === 'voyager');
if ($isVoyager) {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['status'=>401,'message'=>'Not authenticated']); exit; }
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { http_response_code(405); echo json_encode(['status'=>405,'message'=>'Method not allowed']); exit; }

    // urn:li:fsd_profileTreasuryMedia:(<profileId>,<mediaId>)
    $profileId = 0; $mediaId = 0;
    if (preg_match('#profileTreasuryMedia:\((\d+),(\d+)\)#', $uri, $m)) { $profileId=(int)$m[1]; $mediaId=(int)$m[2]; }
    if (!$mediaId && isset($_GET['mediaId'])) $mediaId = (int)$_GET['mediaId'];
    if (!$profileId && isset($_GET['profileId'])) $profileId = (int)$_GET['profileId'];
    if (!$mediaId) { http_response_code(400); echo json_encode(['status'=>400,'message'=>'Invalid treasury media URN']); exit; }

    $st = $db->prepare("SELECT * FROM lab_voy_featured WHERE id=?");
    $st->bind_param('i',$mediaId); $st->execute();
    $media = $st->get_result()->fetch_assoc(); $st->close();
    if (!$media) { http_response_code(404); echo json_encode(['status'=>404,'message'=>'Treasury media not found']); exit; }

    // VULNERABLE: deletes the media by id with no check that it belongs to the
    // authenticated member (profileId from the request is trusted / ignored).
    $del = $db->prepare("DELETE FROM lab_voy_featured WHERE id=?");
    $del->bind_param('i',$mediaId); $del->execute(); $del->close();

    $resp = ['status'=>200,'deleted'=>true,'treasuryMediaId'=>$mediaId,'profileId'=>(int)$media['owner_id']];
    // Proof of cross-member deletion: the protected target returns its token.
    if ((int)$media['owner_id'] !== (int)$me['id'] && !empty($media['secret'])) {
        $resp['confirmation'] = $media['secret'];
    }
    echo json_encode($resp);
    exit;
}

// ── Register / Login ────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??'');
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, a valid email, and a 6+ char password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_voy_users WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $base = preg_replace('/[^a-z0-9]+/','-',strtolower($name)); $base=trim($base,'-'); if($base==='')$base='member';
            $slug=$base; $n=1;
            while (user_by_slug($db,$slug)) { $slug=$base.'-'.(++$n); }
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_voy_users (email,password,slug,name,headline,location) VALUES (?,?,?,?, 'Member at Connectly','') ");
            $st->bind_param('ssss',$email,$h,$slug,$name); $st->execute();
            $uid=$db->insert_id; $st->close();
            // Starter featured item so the new member has something to delete
            $st=$db->prepare("INSERT INTO lab_voy_featured (owner_id,kind,title,subtitle,hue) VALUES (?, 'IMAGE','My first project','Added to Featured', 190)");
            $st->bind_param('i',$uid); $st->execute(); $st->close();
            $_SESSION['voy_uid']=$uid; header('Location: index.php?view=me'); exit;
        }
    }
}
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_voy_users WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['voy_uid']=$u['id']; header('Location: index.php?view=me'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);

// Profile to show
$profileUser = null;
if ($view === 'profile') { $profileUser = user_by_slug($db, $_GET['slug'] ?? ''); }
elseif ($view === 'me' && $me) { $profileUser = $me; }

if (($view==='me') && !$me) { header('Location: index.php'); exit; }
if (!$me && $view==='' && $action===''){ /* show login */ }
elseif ($me && $view==='' && $action==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: index.php?view=me'); exit; }

// Directory of people (for discovery)
$people = [];
if ($me && $view==='home') {
    $r = $db->query("SELECT * FROM lab_voy_users WHERE id <> ".(int)$me['id']." ORDER BY verified DESC, id ASC LIMIT 10");
    while ($x=$r->fetch_assoc()) $people[]=$x;
}

$featured = $profileUser ? featured_of($db, $profileUser['id']) : [];
$isOwnProfile = ($me && $profileUser && (int)$me['id']===(int)$profileUser['id']);

$pageTitle = 'Connectly';
if ($profileUser) $pageTitle = $profileUser['name'].' · Connectly';
elseif ($action==='register') $pageTitle='Join Connectly';
elseif (!$me) $pageTitle='Sign in · Connectly';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#F4F2EE;color:#1B1F23;line-height:1.5;min-height:100vh;}
a{color:#0A66C2;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.nav{background:#fff;border-bottom:1px solid #E6E6E6;height:52px;display:flex;align-items:center;padding:0 20px;gap:14px;position:sticky;top:0;z-index:20;}
.nav .logo{font-weight:800;font-size:1.2rem;color:#0A66C2;letter-spacing:-.02em;}
.nav .logo b{background:#0A66C2;color:#fff;padding:1px 6px;border-radius:5px;}
.nav .sp{flex:1;}
.nav a.navlink{font-size:.84rem;color:#5E6468;}
.nav .me{display:flex;align-items:center;gap:8px;}
.av{border-radius:50%;background:#0A66C2;color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.av-32{width:32px;height:32px;font-size:.8rem;}
.av-72{width:72px;height:72px;font-size:1.6rem;}

.auth{max-width:400px;margin:0 auto;padding:52px 22px;}
.brand{text-align:center;font-size:1.7rem;font-weight:800;color:#0A66C2;margin-bottom:6px;}
.auth-sub{text-align:center;font-size:.88rem;color:#5E6468;margin-bottom:22px;}
.card{background:#fff;border:1px solid #E6E6E6;border-radius:12px;box-shadow:0 2px 8px rgba(0,0,0,.04);}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#1B1F23;margin-bottom:5px;}
.inp{width:100%;padding:11px 12px;border:1px solid #9CA3AF;border-radius:6px;font-size:.92rem;color:#1B1F23;font-family:inherit;}
.inp:focus{outline:none;border-color:#0A66C2;box-shadow:0 0 0 2px rgba(10,102,194,.25);}
.btn{border:none;border-radius:24px;font-size:.95rem;font-weight:600;cursor:pointer;font-family:inherit;padding:11px 22px;}
.btn-primary{background:#0A66C2;color:#fff;}.btn-primary:hover{background:#004182;}
.btn-wide{width:100%;}
.btn-outline{background:#fff;border:1px solid #0A66C2;color:#0A66C2;padding:7px 16px;font-size:.84rem;}
.btn-danger{background:#fff;border:1px solid #B24020;color:#B24020;padding:6px 14px;font-size:.82rem;border-radius:20px;cursor:pointer;font-weight:600;}
.btn-danger:hover{background:#FCEEEA;}
.alert{border-radius:8px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FDEDED;color:#8E1B1B;border:1px solid #F5C2C2;}
.auth-foot{text-align:center;margin-top:15px;font-size:.86rem;color:#5E6468;}
.legal{text-align:center;font-size:.72rem;color:#8C9196;margin-top:18px;}

.wrap{max-width:720px;margin:0 auto;padding:22px 16px;}
.pcard{background:#fff;border:1px solid #E6E6E6;border-radius:12px;overflow:hidden;margin-bottom:16px;}
.pcover{height:84px;background:linear-gradient(120deg,#0A66C2,#378FE9);}
.pbody{padding:0 22px 22px;}
.pbody .av-72{margin-top:-40px;border:3px solid #fff;}
.pname{font-size:1.35rem;font-weight:700;margin-top:10px;display:flex;align-items:center;gap:7px;}
.verified{color:#0A66C2;font-size:1rem;}
.phead{font-size:.95rem;color:#2C3338;margin-top:2px;}
.ploc{font-size:.82rem;color:#5E6468;margin-top:4px;}
.pactions{margin-top:14px;display:flex;gap:10px;}

.sec{background:#fff;border:1px solid #E6E6E6;border-radius:12px;padding:20px 22px;margin-bottom:16px;}
.sec h2{font-size:1.15rem;font-weight:700;margin-bottom:4px;}
.sec .hint{font-size:.82rem;color:#5E6468;margin-bottom:16px;}
.feat-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
@media(max-width:620px){.feat-grid{grid-template-columns:1fr;}}
.feat{border:1px solid #E6E6E6;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;}
.feat .thumb{height:120px;display:flex;align-items:flex-end;padding:10px;color:#fff;font-size:.72rem;font-weight:600;}
.feat .ft{padding:12px 14px;flex:1;}
.feat .fkind{font-size:.68rem;font-weight:700;color:#8C9196;text-transform:uppercase;letter-spacing:.04em;}
.feat .ftitle{font-size:.92rem;font-weight:600;color:#1B1F23;margin-top:4px;line-height:1.35;}
.feat .fsub{font-size:.8rem;color:#5E6468;margin-top:4px;}
.feat .fbar{padding:10px 14px;border-top:1px solid #F0F0F0;display:flex;justify-content:space-between;align-items:center;}
.feat .viewlink{font-size:.8rem;}

.person{display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid #F0F0F0;}
.person:last-child{border-bottom:none;}
.person .pn{font-weight:600;font-size:.92rem;}
.person .ph{font-size:.8rem;color:#5E6468;}
.person .go{margin-left:auto;}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#1B1F23;color:#fff;padding:12px 18px;border-radius:8px;font-size:.86rem;box-shadow:0 6px 20px rgba(0,0,0,.25);display:none;max-width:90vw;}
.toast.show{display:block;}
.toast code{color:#7CC0FF;}
</style>
</head>
<body>

<?php if (!$me && !$profileUser): ?>
<?php $isRegister=($action==='register'); ?>
<div class="auth">
  <div class="brand">Connect<span style="color:#1B1F23">ly</span></div>
  <div class="auth-sub">Welcome to your professional community.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/signup':'/login' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Full name</label>
      <input class="inp" name="name" placeholder="Jane Doe" required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@example.com" required style="margin-bottom:13px;">
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Join now':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already on Connectly? <a href="/login">Sign in</a>' : 'New to Connectly? <a href="/signup">Join now</a>' ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Connectly &middot; <a href="#">User Agreement</a> &middot; <a href="#">Privacy Policy</a></div>
</div>

<?php else: ?>
<nav class="nav">
  <div class="logo">in<b>C</b></div>
  <?php if ($me): ?>
  <a class="navlink" href="index.php?view=home">Home</a>
  <a class="navlink" href="index.php?view=me">Me</a>
  <?php endif; ?>
  <div class="sp"></div>
  <?php if ($me): ?>
  <div class="me"><div class="av av-32"><?= esc(strtoupper(substr($me['name'],0,1))) ?></div>
    <a class="navlink" href="index.php?action=logout">Sign out</a></div>
  <?php else: ?>
  <a class="navlink" href="/login">Sign in</a>
  <?php endif; ?>
</nav>

<div class="wrap">

  <?php if ($view==='home'): ?>
    <div class="sec">
      <h2>People you may know</h2>
      <div class="hint">Grow your network — view a member's profile to see their featured work.</div>
      <?php foreach ($people as $p): ?>
      <div class="person">
        <div class="av av-32"><?= esc(strtoupper(substr($p['name'],0,1))) ?></div>
        <div>
          <div class="pn"><?= esc($p['name']) ?> <?= $p['verified']?'<span class="verified">&#10004;</span>':'' ?></div>
          <div class="ph"><?= esc($p['headline']) ?></div>
        </div>
        <a class="go btn-outline" href="/in/<?= esc($p['slug']) ?>">View profile</a>
      </div>
      <?php endforeach; ?>
    </div>

  <?php elseif ($profileUser): ?>
    <div class="pcard">
      <div class="pcover"></div>
      <div class="pbody">
        <div class="av av-72"><?= esc(strtoupper(substr($profileUser['name'],0,1))) ?></div>
        <div class="pname"><?= esc($profileUser['name']) ?> <?= $profileUser['verified']?'<span class="verified" title="Verified">&#10004;</span>':'' ?></div>
        <div class="phead"><?= esc($profileUser['headline']) ?></div>
        <?php if ($profileUser['location']): ?><div class="ploc"><?= esc($profileUser['location']) ?></div><?php endif; ?>
        <div class="pactions">
          <?php if ($isOwnProfile): ?>
            <a class="btn btn-primary" style="padding:7px 18px;font-size:.85rem;" href="index.php?view=me">Edit featured</a>
          <?php else: ?>
            <button class="btn btn-primary" style="padding:7px 18px;font-size:.85rem;">Connect</button>
            <button class="btn btn-outline">Message</button>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="sec">
      <h2>Featured</h2>
      <div class="hint"><?= $isOwnProfile ? 'Showcase your best work. Open a preview, or remove an item.' : 'Highlights from '.esc($profileUser['name']).'.' ?></div>
      <?php if (empty($featured)): ?>
        <div style="color:#8C9196;font-size:.9rem;">Nothing featured yet.</div>
      <?php else: ?>
      <div class="feat-grid">
        <?php foreach ($featured as $ft): ?>
        <div class="feat" data-media="<?= (int)$ft['id'] ?>">
          <div class="thumb" style="background:linear-gradient(135deg,hsl(<?= (int)$ft['hue'] ?>,70%,52%),hsl(<?= ((int)$ft['hue']+40)%360 ?>,70%,38%));"><?= esc($ft['kind']) ?></div>
          <div class="ft">
            <div class="fkind"><?= esc($ft['kind']) ?><?= $ft['protected']?' · Pinned':'' ?></div>
            <div class="ftitle"><?= esc($ft['title']) ?></div>
            <?php if ($ft['subtitle']): ?><div class="fsub"><?= esc($ft['subtitle']) ?></div><?php endif; ?>
          </div>
          <div class="fbar">
            <a class="viewlink" href="/in/<?= esc($profileUser['slug']) ?>/details/featured/<?= (int)$ft['id'] ?>/single-media-viewer?type=<?= esc($ft['kind']) ?>&profileId=<?= (int)$profileUser['id'] ?>">Open</a>
            <?php if ($isOwnProfile): ?>
              <button class="btn-danger" data-del data-media="<?= (int)$ft['id'] ?>" data-profile="<?= (int)$profileUser['id'] ?>">Remove</button>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
  <?php endif; ?>

</div>

<div class="toast" id="toast"></div>

<script>
  // Removing a featured item issues the Voyager treasury-media DELETE.
  function voyagerDelete(profileId, mediaId){
    var urn = 'urn:li:fsd_profileTreasuryMedia:(' + profileId + ',' + mediaId + ')';
    var sectionUrn = 'urn:li:fsd_profile:' + profileId;
    var url = '/voyager/api/voyagerIdentityDashProfileTreasuryMedia/' + urn + '?sectionUrn=' + encodeURIComponent(sectionUrn);
    return fetch(url, { method:'DELETE', headers:{'accept':'application/json'}, credentials:'same-origin' })
      .then(function(r){ return r.json(); });
  }
  function toast(html){ var t=document.getElementById('toast'); t.innerHTML=html; t.classList.add('show'); setTimeout(function(){t.classList.remove('show');},6000); }
  document.querySelectorAll('[data-del]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var mid = btn.getAttribute('data-media'), pid = btn.getAttribute('data-profile');
      voyagerDelete(pid, mid).then(function(j){
        if (j && j.deleted){
          var card = document.querySelector('.feat[data-media="'+mid+'"]');
          if (card) card.remove();
          toast('Featured item removed.');
        } else { toast('Could not remove item.'); }
      });
    });
  });
</script>

<?php endif; ?>

</body>
</html>
