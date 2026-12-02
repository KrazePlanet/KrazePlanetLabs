<?php
// Mobad — profile-update IDOR leading to account takeover.
// Ref: HackerOne #1272478 (MTN). POST /api/user/<id> updates a profile by the
// numeric id in the path with no ownership check, and lets the caller change
// `userName` (the login identifier, separate from the contact email). An
// attacker rewrites a victim's userName to an address they control, then uses
// password reset to seize the account. IDs are incremental and guessable.

session_start();
define('LAB_FLAG', 'flag{idor_profile_username_account_takeover_mtnmobad}');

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

$db->query("CREATE TABLE IF NOT EXISTS lab_mtn_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_name VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    address VARCHAR(190) NOT NULL DEFAULT '',
    contact_email VARCHAR(190) NOT NULL DEFAULT '',
    role VARCHAR(30) NOT NULL DEFAULT 'Advertiser',
    api_key VARCHAR(120) NOT NULL DEFAULT '',
    reset_token VARCHAR(64) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    modified_by VARCHAR(30) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_mtn_mail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient VARCHAR(190) NOT NULL,
    sender VARCHAR(190) NOT NULL DEFAULT 'Mobad <no-reply@mobad.ng>',
    subject VARCHAR(190) NOT NULL,
    body MEDIUMTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed accounts (ids incremental, like the report's 572/573) ──────────────
$seed = $db->query("SELECT id FROM lab_mtn_users WHERE id=501");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_mtn_users AUTO_INCREMENT=501");
    $flag = LAB_FLAG;
    $u = $db->prepare("INSERT INTO lab_mtn_users (user_name,password,name,address,contact_email,role,api_key) VALUES (?,?,?,?,?,?,?)");
    $seeds = [
        // The high-value target: the portal admin. api_key is the prize (shown
        // only on the dashboard once you're logged into the account).
        ['admin@mobad.ng', password_hash('mobad-admin-7731',PASSWORD_BCRYPT),'Mobad Business Admin','MTN House, Falomo, Lagos','ops@mobad.ng','Admin',$flag],
        ['chidi.okeke@brightfoods.ng', password_hash('chidi-2026',PASSWORD_BCRYPT),'Chidi Okeke','14 Awolowo Rd, Ikoyi, Lagos','chidi@brightfoods.ng','Advertiser','mk_live_7af2c1'],
        ['amara@novatelecoms.ng', password_hash('amara-2026',PASSWORD_BCRYPT),'Amara Nwosu','3 Aba Rd, Port Harcourt','amara@novatelecoms.ng','Advertiser','mk_live_93bb20'],
    ];
    foreach ($seeds as $s) { $u->bind_param('sssssss',$s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6]); $u->execute(); }
    $u->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cur_user($db){
    if (empty($_SESSION['mtn_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_mtn_users WHERE id=?");
    $st->bind_param('i',$_SESSION['mtn_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function new_key(){ return 'mk_live_'.bin2hex(random_bytes(5)); }

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';

if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ── Profile API: GET reads any profile, POST updates any profile (IDOR) ─────
if ($view === 'api_user') {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['status'=>401,'message'=>'Not authenticated']); exit; }
    $id = (int)($_GET['id'] ?? 0);
    $st = $db->prepare("SELECT * FROM lab_mtn_users WHERE id=?");
    $st->bind_param('i',$id); $st->execute();
    $target = $st->get_result()->fetch_assoc(); $st->close();
    if (!$target) { http_response_code(404); echo json_encode(['status'=>404,'message'=>'User not found']); exit; }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // IDOR read: any user's profile (as in the report's JSON object).
        echo json_encode([
            'id'=>(int)$target['id'],
            'userStatus'=>'started','systemStatus'=>'serving',
            'createdAt'=>strtotime($target['created_at'])*1000,
            'modifiedBy'=>$target['modified_by'],
            'userName'=>$target['user_name'],
            'password'=>$target['password'],
            'passwordUpdatedOn'=>0,'passwordUpdatedCount'=>0,
            'contact'=>['name'=>$target['name'],'address'=>$target['address'],'email'=>$target['contact_email']],
            'role'=>$target['role'],
        ]);
        exit;
    }

    // POST/PUT update — VULNERABLE: no check that <id> is the caller's own, and
    // `userName` (the login identifier) can be freely changed, with no
    // uniqueness check. This is the account-takeover primitive.
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body)) $body = $_POST;
    $userName = isset($body['userName']) ? trim($body['userName']) : $target['user_name'];
    $name     = isset($body['contact']['name']) ? trim($body['contact']['name']) : (isset($body['name'])?trim($body['name']):$target['name']);
    $address  = isset($body['contact']['address']) ? trim($body['contact']['address']) : (isset($body['address'])?trim($body['address']):$target['address']);
    $cemail   = isset($body['contact']['email']) ? trim($body['contact']['email']) : (isset($body['contactEmail'])?trim($body['contactEmail']):$target['contact_email']);
    if ($userName === '') { http_response_code(400); echo json_encode(['status'=>400,'message'=>'userName required']); exit; }
    $modBy = (string)$me['id'];
    $up = $db->prepare("UPDATE lab_mtn_users SET user_name=?, name=?, address=?, contact_email=?, modified_by=? WHERE id=?");
    $up->bind_param('sssssi',$userName,$name,$address,$cemail,$modBy,$id);
    $up->execute(); $up->close();
    echo json_encode(['status'=>200,'message'=>'Profile updated','id'=>$id,'userName'=>$userName,
        'contact'=>['name'=>$name,'address'=>$address,'email'=>$cemail]]);
    exit;
}

// ── Register ────────────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $userName=trim($_POST['userName']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??'');
    if ($userName===''||strlen($pass)<6||$name==='') { $error='Enter your name, a login email, and a 6+ char password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_mtn_users WHERE user_name=?"); $chk->bind_param('s',$userName); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $h=password_hash($pass,PASSWORD_BCRYPT); $k=new_key();
            $st=$db->prepare("INSERT INTO lab_mtn_users (user_name,password,name,contact_email,api_key) VALUES (?,?,?,?,?)");
            $st->bind_param('sssss',$userName,$h,$name,$userName,$k); $st->execute();
            $_SESSION['mtn_uid']=$db->insert_id; $st->close();
            header('Location: index.php?view=dashboard'); exit;
        }
    }
}
// ── Login (verifies against every account sharing the userName) ─────────────
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['userName'])) {
    $userName=trim($_POST['userName']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_mtn_users WHERE user_name=? ORDER BY id ASC"); $st->bind_param('s',$userName); $st->execute();
    $res=$st->get_result(); $matched=null;
    while($row=$res->fetch_assoc()){ if(password_verify($pass,$row['password'])){ $matched=$row; break; } }
    $st->close();
    if ($matched) { $_SESSION['mtn_uid']=$matched['id']; header('Location: index.php?view=dashboard'); exit; }
    $error='Invalid email or password.';
}

// ── Forgot password (reset link keyed on userName, delivered to the inbox) ──
if ($action==='forgot' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??'');
    if ($email!=='') {
        $st=$db->prepare("SELECT * FROM lab_mtn_users WHERE user_name=? ORDER BY id ASC LIMIT 1");
        $st->bind_param('s',$email); $st->execute();
        $acct=$st->get_result()->fetch_assoc(); $st->close();
        if ($acct) {
            $token=bin2hex(random_bytes(24));
            $up=$db->prepare("UPDATE lab_mtn_users SET reset_token=?, reset_expires=DATE_ADD(NOW(),INTERVAL 60 MINUTE) WHERE id=?");
            $up->bind_param('si',$token,$acct['id']); $up->execute(); $up->close();
            $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
            $link=$scheme.'://'.($_SERVER['HTTP_HOST']??'localhost').'/index.php?action=reset&token='.$token;
            $html='<p>Hello '.esc($acct['name']).',</p><p>We received a request to reset your Mobad password. '
                 .'This link expires in 60 minutes.</p><p><a href="'.esc($link).'" style="display:inline-block;background:#FFCB05;color:#111;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:700;">Reset password</a></p>'
                 .'<p style="font-size:12px;color:#666;">Or paste: '.esc($link).'</p>';
            $mi=$db->prepare("INSERT INTO lab_mtn_mail (recipient,subject,body) VALUES (?, 'Reset your Mobad password', ?)");
            $mi->bind_param('ss',$email,$html); $mi->execute(); $mi->close();
        }
        $notice='If an account exists for '.esc($email).', a reset link has been sent.';
    }
}

// ── Reset password ──────────────────────────────────────────────────────────
$resetUser=null;
if ($action==='reset') {
    $token=$_GET['token']??($_POST['token']??'');
    if ($token!=='') { $st=$db->prepare("SELECT * FROM lab_mtn_users WHERE reset_token=? AND reset_expires>NOW() LIMIT 1"); $st->bind_param('s',$token); $st->execute(); $resetUser=$st->get_result()->fetch_assoc(); $st->close(); }
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $new=$_POST['password']??'';
        if (!$resetUser) $error='This reset link is invalid or has expired.';
        elseif (strlen($new)<6) $error='Password must be at least 6 characters.';
        else { $h=password_hash($new,PASSWORD_BCRYPT); $up=$db->prepare("UPDATE lab_mtn_users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?"); $up->bind_param('si',$h,$resetUser['id']); $up->execute(); $up->close(); header('Location: index.php?reset=done'); exit; }
    }
}
if (isset($_GET['reset']) && $_GET['reset']==='done') $notice='Password updated. You can sign in with your new password.';

$me = cur_user($db);
if (!$me && in_array($view,['dashboard','profile','inbox'],true)) { header('Location: index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: index.php?view=dashboard'); exit; }

$inbox=[];
if ($me && $view==='inbox') {
    $st=$db->prepare("SELECT * FROM lab_mtn_mail WHERE recipient=? ORDER BY id DESC LIMIT 25");
    $st->bind_param('s',$me['user_name']); $st->execute();
    $r=$st->get_result(); while($x=$r->fetch_assoc())$inbox[]=$x; $st->close();
}

$pageTitle='Mobad';
if ($view==='dashboard') $pageTitle='Dashboard · Mobad';
elseif ($view==='profile') $pageTitle='Update Profile · Mobad';
elseif ($view==='inbox') $pageTitle='Mailbox · Mobad';
elseif ($action==='forgot') $pageTitle='Reset password · Mobad';
elseif ($action==='reset') $pageTitle='Choose a password · Mobad';
elseif ($action==='register') $pageTitle='Sign up · Mobad';
elseif (!$me) $pageTitle='Sign in · Mobad';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#F4F5F7;color:#1A1A1A;line-height:1.5;min-height:100vh;}
a{color:#1a56db;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.nav{background:#111;height:56px;display:flex;align-items:center;padding:0 22px;gap:14px;position:sticky;top:0;z-index:20;}
.nav .logo{display:flex;align-items:center;gap:9px;font-weight:800;color:#fff;font-size:1.05rem;}
.nav .logo .m{width:30px;height:30px;border-radius:8px;background:#FFCB05;color:#111;display:flex;align-items:center;justify-content:center;font-weight:800;}
.nav .sp{flex:1;}
.nav .bell{color:#FFCB05;position:relative;}
.nav .welcome{color:#D7D7D7;font-size:.86rem;}
.nav a.navlink{color:#D7D7D7;font-size:.84rem;}.nav a.navlink:hover{color:#fff;}
.nav .menu{position:relative;}
.nav .menu .dd{display:none;position:absolute;right:0;top:34px;background:#fff;border:1px solid #E3E3E3;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.14);min-width:180px;overflow:hidden;z-index:30;}
.nav .menu:hover .dd{display:block;}
.nav .menu .dd a{display:block;padding:11px 16px;color:#1A1A1A;font-size:.88rem;border-bottom:1px solid #F2F2F2;}
.nav .menu .dd a:last-child{border-bottom:none;}
.nav .menu .dd a:hover{background:#FFF9E0;text-decoration:none;}
.av{width:32px;height:32px;border-radius:50%;background:#FFCB05;color:#111;font-weight:700;display:flex;align-items:center;justify-content:center;cursor:pointer;}

.auth{max-width:400px;margin:0 auto;padding:52px 22px;}
.brand{text-align:center;display:flex;align-items:center;justify-content:center;gap:10px;font-size:1.6rem;font-weight:800;margin-bottom:6px;}
.brand .m{width:34px;height:34px;border-radius:9px;background:#FFCB05;color:#111;display:flex;align-items:center;justify-content:center;}
.auth-sub{text-align:center;font-size:.88rem;color:#6B7280;margin-bottom:22px;}
.card{background:#fff;border:1px solid #E5E7EB;border-radius:12px;box-shadow:0 1px 3px rgba(0,0,0,.05);}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:5px;}
.hinttext{font-size:.74rem;color:#9CA3AF;margin-top:4px;}
.inp{width:100%;padding:10px 12px;border:1px solid #C7CAD1;border-radius:8px;font-size:.9rem;color:#1A1A1A;font-family:inherit;}
.inp:focus{outline:none;border-color:#FFCB05;box-shadow:0 0 0 3px rgba(255,203,5,.3);}
.btn{border:none;border-radius:8px;font-size:.9rem;font-weight:700;cursor:pointer;font-family:inherit;padding:10px 18px;}
.btn-primary{background:#FFCB05;color:#111;}.btn-primary:hover{background:#ECB900;}
.btn-wide{width:100%;}
.alert{border-radius:8px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FEF2F2;color:#B91C1C;border:1px solid #FECACA;}
.alert-ok{background:#F0FDF4;color:#15803D;border:1px solid #BBF7D0;}
.auth-foot{text-align:center;margin-top:15px;font-size:.85rem;color:#6B7280;}
.legal{text-align:center;font-size:.72rem;color:#9CA3AF;margin-top:18px;}

.wrap{max-width:860px;margin:0 auto;padding:26px 20px;}
.h1{font-size:1.4rem;font-weight:700;}
.sub{font-size:.86rem;color:#6B7280;margin-top:2px;}
.panel{background:#fff;border:1px solid #E5E7EB;border-radius:12px;margin-top:18px;}
.panel-h{padding:14px 20px;border-bottom:1px solid #F1F1F1;font-weight:700;font-size:.95rem;}
.panel-b{padding:20px;}
.kv{display:grid;grid-template-columns:200px 1fr;gap:10px 16px;font-size:.9rem;}
.kv dt{color:#6B7280;font-weight:600;}.kv dd{color:#1A1A1A;}
.keybox{background:#111;color:#FFCB05;font-family:'SFMono-Regular',Menlo,Consolas,monospace;font-size:.92rem;padding:12px 14px;border-radius:8px;word-break:break-all;}
.stat{display:flex;gap:16px;margin-top:18px;flex-wrap:wrap;}
.stat .s{flex:1;min-width:150px;background:#fff;border:1px solid #E5E7EB;border-radius:12px;padding:16px 18px;}
.stat .s .v{font-size:1.5rem;font-weight:800;}.stat .s .l{font-size:.78rem;color:#6B7280;}
.muted{color:#9CA3AF;}
.mail{border-bottom:1px solid #F1F1F1;padding:16px 20px;}
.mail:last-child{border-bottom:none;}
.mail .s{font-weight:600;}.mail .f{font-size:.78rem;color:#9CA3AF;}
.mail .b{margin-top:10px;background:#FAFAFA;border:1px solid #EEE;border-radius:8px;padding:12px 14px;font-size:.88rem;}
.row{display:flex;gap:16px;align-items:center;margin-bottom:14px;}
.row label{width:150px;flex-shrink:0;font-size:.86rem;font-weight:600;color:#374151;}
@media(max-width:640px){.kv{grid-template-columns:1fr;}.row{flex-direction:column;align-items:stretch;gap:5px;}.row label{width:auto;}}
</style>
</head>
<body>

<?php if (!$me && in_array($action,['','register','forgot','reset'],true) && $view===''): ?>

<?php if ($action==='reset'): ?>
<div class="auth">
  <div class="brand"><span class="m">M</span> Mobad</div>
  <div class="auth-sub">Choose a new password</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($resetUser): ?>
      <p style="font-size:.86rem;color:#6B7280;margin-bottom:16px;">Resetting the password for <strong><?= esc($resetUser['user_name']) ?></strong>.</p>
      <form method="POST" action="index.php?action=reset">
        <input type="hidden" name="token" value="<?= esc($_GET['token']??'') ?>">
        <label class="lbl">New password</label>
        <input class="inp" type="password" name="password" required placeholder="At least 6 characters" style="margin-bottom:16px;">
        <button class="btn btn-primary btn-wide">Update password</button>
      </form>
    <?php else: ?><div class="alert alert-err">This reset link is invalid or has expired.</div><a class="navlink" href="index.php?action=forgot">Request a new link</a><?php endif; ?>
  </div></div>
  <div class="legal"><a href="index.php">&larr; Back to sign in</a></div>
</div>

<?php elseif ($action==='forgot'): ?>
<div class="auth">
  <div class="brand"><span class="m">M</span> Mobad</div>
  <div class="auth-sub">Reset your password</div>
  <div class="card"><div class="card-pad">
    <?php if ($notice): ?><div class="alert alert-ok"><?= $notice ?></div><?php endif; ?>
    <p style="font-size:.86rem;color:#6B7280;margin-bottom:16px;">Enter your login email and we'll send a reset link.</p>
    <form method="POST" action="index.php?action=forgot">
      <label class="lbl">Login email</label>
      <input class="inp" type="email" name="email" required placeholder="you@company.ng" style="margin-bottom:16px;">
      <button class="btn btn-primary btn-wide">Send reset link</button>
    </form>
  </div></div>
  <div class="legal"><a href="index.php">&larr; Back to sign in</a></div>
</div>

<?php else: $isRegister=($action==='register'); ?>
<div class="auth">
  <div class="brand"><span class="m">M</span> Mobad</div>
  <div class="auth-sub">Mobile advertising for businesses.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="alert alert-ok"><?= $notice ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/signup':'/login' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Full name</label>
      <input class="inp" name="name" placeholder="Jane Doe" required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Login email</label>
      <input class="inp" type="email" name="userName" placeholder="you@company.ng" required style="margin-bottom:13px;">
      <div class="row-split" style="display:flex;justify-content:space-between;align-items:center;">
        <label class="lbl" style="margin-bottom:0;">Password</label>
        <?php if (!$isRegister): ?><a href="index.php?action=forgot" style="font-size:.8rem;">Forgot password?</a><?php endif; ?>
      </div>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-top:6px;margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Create account':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already registered? <a href="/login">Sign in</a>' : 'New to Mobad? <a href="/signup">Create an account</a>' ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Mobad &middot; <a href="#">Terms</a> &middot; <a href="#">Privacy</a></div>
</div>
<?php endif; ?>

<?php else: ?>
<nav class="nav">
  <div class="logo"><span class="m">M</span> Mobad</div>
  <div class="sp"></div>
  <a class="bell" href="index.php?view=inbox" title="Mailbox">&#9993;</a>
  <span class="welcome">Welcome <?= esc($me['name']) ?></span>
  <div class="menu">
    <div class="av"><?= esc(strtoupper(substr($me['name'],0,1))) ?></div>
    <div class="dd">
      <a href="index.php?view=profile">Update Profile</a>
      <a href="index.php?action=forgot">Change Password</a>
      <a href="index.php?action=logout">Log Out</a>
    </div>
  </div>
</nav>

<div class="wrap">
  <?php if ($notice): ?><div class="alert alert-ok" style="margin-top:18px;"><?= $notice ?></div><?php endif; ?>

  <?php if ($view==='dashboard'): ?>
    <div class="h1">Welcome back, <?= esc($me['name']) ?></div>
    <div class="sub">Your Mobad advertiser account <span class="mono">#<?= (int)$me['id'] ?></span> · <?= esc($me['role']) ?></div>
    <div class="stat">
      <div class="s"><div class="v">2.4M</div><div class="l">Impressions (30d)</div></div>
      <div class="s"><div class="v">18.2K</div><div class="l">Clicks</div></div>
      <div class="s"><div class="v">&#8358;412k</div><div class="l">Spend</div></div>
    </div>
    <div class="panel">
      <div class="panel-h">Account &amp; API</div>
      <div class="panel-b">
        <dl class="kv">
          <dt>Account ID</dt><dd class="mono">#<?= (int)$me['id'] ?></dd>
          <dt>Login email (userName)</dt><dd class="mono"><?= esc($me['user_name']) ?></dd>
          <dt>Role</dt><dd><?= esc($me['role']) ?></dd>
          <dt>Contact email</dt><dd><?= esc($me['contact_email']) ?></dd>
        </dl>
        <div style="margin-top:16px;">
          <div class="lbl">API key</div>
          <div class="keybox"><?= esc($me['api_key']) ?></div>
          <div class="hinttext">Use this key to submit campaigns via the Mobad API. Keep it secret.</div>
        </div>
      </div>
    </div>

  <?php elseif ($view==='profile'): ?>
    <div class="h1">Update Profile</div>
    <div class="sub">Update your contact details and login email.</div>
    <div class="panel"><div class="panel-b">
      <div id="msg"></div>
      <div class="row"><label>Login email</label><input class="inp" id="userName" value="<?= esc($me['user_name']) ?>"></div>
      <div class="row"><label>Full name</label><input class="inp" id="name" value="<?= esc($me['name']) ?>"></div>
      <div class="row"><label>Address</label><input class="inp" id="address" value="<?= esc($me['address']) ?>"></div>
      <div class="row"><label>Contact email</label><input class="inp" id="contactEmail" value="<?= esc($me['contact_email']) ?>"></div>
      <div style="margin-top:8px;"><button class="btn btn-primary" id="save">Save changes</button></div>
    </div></div>
    <script>
      var MY_ID = <?= (int)$me['id'] ?>;
      document.getElementById('save').addEventListener('click', function(){
        var payload = {
          userName: document.getElementById('userName').value,
          contact: {
            name: document.getElementById('name').value,
            address: document.getElementById('address').value,
            email: document.getElementById('contactEmail').value
          }
        };
        fetch('/api/user/' + MY_ID, {
          method:'POST', headers:{'Content-Type':'application/json'}, credentials:'same-origin',
          body: JSON.stringify(payload)
        }).then(function(r){return r.json();}).then(function(j){
          var m=document.getElementById('msg');
          m.className='alert ' + (j.status===200?'alert-ok':'alert-err');
          m.textContent = j.status===200 ? 'Profile updated.' : (j.message||'Update failed.');
        });
      });
    </script>

  <?php elseif ($view==='inbox'): ?>
    <div class="h1">Mailbox</div>
    <div class="sub">Messages for <?= esc($me['user_name']) ?></div>
    <div class="panel">
      <?php if (empty($inbox)): ?><div class="panel-b muted">Your inbox is empty.</div>
      <?php else: foreach ($inbox as $mm): ?>
      <div class="mail">
        <div class="s"><?= esc($mm['subject']) ?></div>
        <div class="f">From <?= esc($mm['sender']) ?> · <?= date('M j, g:i a', strtotime($mm['created_at'])) ?></div>
        <div class="b"><?= $mm['body'] ?></div>
      </div>
      <?php endforeach; endif; ?>
    </div>
  <?php endif; ?>
</div>

<?php endif; ?>

</body>
</html>
