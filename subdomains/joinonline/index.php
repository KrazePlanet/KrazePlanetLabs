<?php
// JOIN Online — Board QuestionCard IDOR (biographical/contact PII leak).
// Ref: HackerOne #2586641 (U.S. DoD). The board endpoints under
// /JOINOnline/Board/QuestionCard/<user-id>/<board>/<section>/<bool> render a
// member's biographical record by the numeric user-id in the path with no
// ownership check, so changing the id discloses any other member's PII.
// Member ids are sequential and guessable.

session_start();
define('LAB_FLAG', 'flag{idor_questioncard_pii_leak_joinonline}');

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

$db->query("CREATE TABLE IF NOT EXISTS lab_join_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    rank VARCHAR(40) NOT NULL DEFAULT '',
    name VARCHAR(120) NOT NULL DEFAULT '',
    service VARCHAR(40) NOT NULL DEFAULT 'U.S. Army',
    component VARCHAR(40) NOT NULL DEFAULT 'Active',
    unit VARCHAR(140) NOT NULL DEFAULT '',
    dob DATE DEFAULT NULL,
    ssn_last4 VARCHAR(4) NOT NULL DEFAULT '',
    dod_id VARCHAR(12) NOT NULL DEFAULT '',
    address VARCHAR(200) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    personal_email VARCHAR(190) NOT NULL DEFAULT '',
    emergency_contact VARCHAR(190) NOT NULL DEFAULT '',
    remarks VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed members (ids sequential like the report's 1327/1328) ───────────────
$seed = $db->query("SELECT id FROM lab_join_members WHERE id=1327");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_join_members AUTO_INCREMENT=1327");
    $flag = LAB_FLAG;
    $m = $db->prepare("INSERT INTO lab_join_members (email,password,rank,name,service,component,unit,dob,ssn_last4,dod_id,address,phone,personal_email,emergency_contact,remarks) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $rows = [
        // The high-value target: the board president. Remarks hold the token.
        ['s.whitfield@mail.mil', password_hash('whitfield-2026',PASSWORD_BCRYPT),'COL','Sarah J. Whitfield','U.S. Army','Active','HQ, 1st Armored Division, Fort Bliss, TX','1979-03-22','4471','1203847761','119 Juniper Loop, El Paso, TX 79912','+1 (915) 555-0142','sjwhitfield@gmail.com','Mark Whitfield (spouse) +1 (915) 555-0199',"Board president. Secure records reference: {$flag}"],
        ['d.cole@mail.mil', password_hash('cole-2026',PASSWORD_BCRYPT),'MAJ','David R. Cole','U.S. Army','Active','3rd Brigade, 1st Cavalry, Fort Cavazos, TX','1986-11-09','9920','1198472055','44 Birch Street, Killeen, TX 76542','+1 (254) 555-0177','drcole86@gmail.com','Anna Cole (spouse) +1 (254) 555-0188','Promotion packet complete.'],
        ['e.ramos@mail.mil', password_hash('ramos-2026',PASSWORD_BCRYPT),'CPT','Elena M. Ramos','U.S. Army','Reserve','412th Civil Affairs Bn, Whitehall, OH','1991-06-14','3058','1255093388','8 Linden Ct, Columbus, OH 43004','+1 (614) 555-0120','elena.ramos@gmail.com','Rosa Ramos (mother) +1 (614) 555-0131','Awaiting records review.'],
    ];
    foreach ($rows as $r) { $m->bind_param('sssssssssssssss',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[8],$r[9],$r[10],$r[11],$r[12],$r[13],$r[14]); $m->execute(); }
    $m->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cur_user($db){
    if (empty($_SESSION['join_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_join_members WHERE id=?");
    $st->bind_param('i',$_SESSION['join_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';
$BOARD = (int)($_GET['board'] ?? 1021);
$SECTION = (int)($_GET['section'] ?? 1614);

if ($action === 'logout') { session_destroy(); header('Location: /index.php'); exit; }

// ── Register ────────────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??''); $rank=trim($_POST['rank']??'');
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, email, and a 6+ character password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_join_members WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_join_members (email,password,name,rank,unit,remarks) VALUES (?,?,?,?, 'Pending assignment','Record started.')");
            $st->bind_param('ssss',$email,$h,$name,$rank); $st->execute();
            $_SESSION['join_uid']=$db->insert_id; $st->close();
            header('Location: /index.php?view=home'); exit;
        }
    }
}
// ── Login ───────────────────────────────────────────────────────────────────
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_join_members WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['join_uid']=$u['id']; header('Location: /index.php?view=home'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);
if (!$me && in_array($view,['home','card','intro'],true)) { header('Location: /index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: /index.php?view=home'); exit; }

// ── Card record (the vulnerable endpoint) ───────────────────────────────────
$card = null;
if ($me && $view==='card') {
    $uid = (int)($_GET['uid'] ?? 0);
    // VULNERABLE: returns the member record for the id in the URL with no check
    // that it is the signed-in member's own id.
    $st = $db->prepare("SELECT * FROM lab_join_members WHERE id=?");
    $st->bind_param('i',$uid); $st->execute();
    $card = $st->get_result()->fetch_assoc(); $st->close();
}

$pageTitle='JOIN Online';
if ($view==='home') $pageTitle='My Board File · JOIN Online';
elseif ($view==='card') $pageTitle='Question Card · JOIN Online';
elseif ($view==='intro') $pageTitle='Board Intro · JOIN Online';
elseif ($action==='register') $pageTitle='Register · JOIN Online';
elseif (!$me) $pageTitle='Sign in · JOIN Online';

function card_url($uid,$board=1021,$section=1614){ return "/JOINOnline/Board/QuestionCard/{$uid}/{$board}/{$section}/false"; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Source+Serif+4:wght@600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#EEF1F4;color:#1B1F23;line-height:1.5;min-height:100vh;}
a{color:#0B4B82;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.gov-bar{background:#162e51;color:#d0d9e6;font-size:.72rem;padding:4px 18px;display:flex;align-items:center;gap:8px;}
.gov-bar .usflag{width:18px;height:12px;background:linear-gradient(#b31942 0 33%,#fff 33% 66%,#162e51 66%);display:inline-block;border:1px solid #0a1a33;}
.nav{background:#1b4379;height:58px;display:flex;align-items:center;padding:0 18px;gap:12px;}
.nav .seal{width:34px;height:34px;border-radius:50%;background:#fff;color:#1b4379;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.72rem;border:2px solid #AEB8C4;}
.nav .ttl{color:#fff;}
.nav .ttl .a{font-family:'Source Serif 4',Georgia,serif;font-weight:700;font-size:1.05rem;line-height:1.1;}
.nav .ttl .b{font-size:.72rem;color:#C6D2E3;}
.nav .sp{flex:1;}
.nav .who{color:#C6D2E3;font-size:.82rem;}
.nav a.navlink{color:#C6D2E3;font-size:.82rem;}.nav a.navlink:hover{color:#fff;}

.auth{max-width:420px;margin:0 auto;padding:46px 22px;}
.brand{text-align:center;margin-bottom:6px;}
.brand .a{font-family:'Source Serif 4',Georgia,serif;font-weight:700;font-size:1.5rem;color:#1b4379;}
.auth-sub{text-align:center;font-size:.85rem;color:#5B6675;margin-bottom:20px;}
.card{background:#fff;border:1px solid #D4DAE1;border-radius:6px;box-shadow:0 1px 2px rgba(0,0,0,.06);}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#30373F;margin-bottom:5px;}
.inp{width:100%;padding:10px 12px;border:1px solid #AEB6C0;border-radius:5px;font-size:.9rem;color:#1B1F23;font-family:inherit;}
.inp:focus{outline:none;border-color:#1b4379;box-shadow:0 0 0 3px rgba(27,67,121,.18);}
.btn{border:none;border-radius:5px;font-size:.9rem;font-weight:600;cursor:pointer;font-family:inherit;padding:10px 18px;}
.btn-primary{background:#1b4379;color:#fff;}.btn-primary:hover{background:#13315a;}
.btn-wide{width:100%;}
.btn-outline{background:#fff;border:1px solid #1b4379;color:#1b4379;padding:8px 16px;font-size:.84rem;}
.alert{border-radius:5px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FDE7E9;color:#8B1A2B;border-left:4px solid #B31942;}
.alert-warn{background:#FEF5E7;color:#8A6100;border-left:4px solid #E6A817;}
.auth-foot{text-align:center;margin-top:15px;font-size:.85rem;color:#5B6675;}
.legal{text-align:center;font-size:.72rem;color:#8A94A2;margin-top:18px;}

.wrap{max-width:860px;margin:0 auto;padding:24px 18px;}
.crumb{font-size:.8rem;color:#5B6675;margin-bottom:12px;}
.h1{font-family:'Source Serif 4',Georgia,serif;font-size:1.5rem;font-weight:700;color:#13315a;}
.sub{font-size:.86rem;color:#5B6675;margin-top:2px;}

.sheet{background:#fff;border:1px solid #D4DAE1;border-radius:6px;margin-top:18px;overflow:hidden;}
.sheet .bar{background:#1b4379;color:#fff;padding:12px 20px;font-weight:700;font-size:.95rem;display:flex;justify-content:space-between;align-items:center;}
.sheet .bar .meta{font-size:.76rem;color:#C6D2E3;font-weight:500;}
.sect{padding:16px 20px;border-bottom:1px solid #EDEFF2;}
.sect:last-child{border-bottom:none;}
.sect h3{font-size:.72rem;font-weight:700;color:#5B6675;text-transform:uppercase;letter-spacing:.05em;margin-bottom:12px;}
.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px 28px;}
@media(max-width:620px){.grid{grid-template-columns:1fr;}}
.f .k{font-size:.72rem;color:#8A94A2;font-weight:600;text-transform:uppercase;letter-spacing:.03em;}
.f .v{font-size:.92rem;color:#1B1F23;margin-top:2px;}
.f .v.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}
.pii{color:#8B1A2B;}
.linklist a{display:inline-block;margin-right:14px;font-size:.85rem;}
.note{font-size:.78rem;color:#8A94A2;margin-top:10px;}
</style>
</head>
<body>

<?php if (!$me): ?>
<?php $isRegister=($action==='register'); ?>
<div class="gov-bar"><span class="usflag"></span> An official personnel system of the Department.</div>
<div class="auth">
  <div class="brand"><div class="a">JOIN&nbsp;Online</div></div>
  <div class="auth-sub">Joint Online Information Network — Personnel Board Portal</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/JOINOnline/register':'/JOINOnline/login' ?>">
      <?php if ($isRegister): ?>
      <div style="display:flex;gap:10px;margin-bottom:13px;">
        <div style="width:90px;"><label class="lbl">Rank</label><input class="inp" name="rank" placeholder="CPT"></div>
        <div style="flex:1;"><label class="lbl">Full name</label><input class="inp" name="name" placeholder="Jane A. Doe" required></div>
      </div>
      <?php endif; ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@mail.mil" required style="margin-bottom:13px;">
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Create account':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already registered? <a href="/JOINOnline/login">Sign in</a>' : 'Need an account? <a href="/JOINOnline/register">Register</a>' ?>
    </div>
  </div></div>
  <div class="legal">Unauthorized use is prohibited and subject to criminal and civil penalties.</div>
</div>

<?php else: ?>
<div class="gov-bar"><span class="usflag"></span> An official personnel system of the Department.</div>
<nav class="nav">
  <div class="seal">JOIN</div>
  <div class="ttl"><div class="a">JOIN Online</div><div class="b">Personnel Board Portal</div></div>
  <div class="sp"></div>
  <span class="who"><?= esc(trim($me['rank'].' '.$me['name'])) ?></span>
  <a class="navlink" href="/index.php?action=logout">Sign out</a>
</nav>

<div class="wrap">
  <?php if ($view==='home'): ?>
    <div class="h1">My Board File</div>
    <div class="sub">Board <span class="mono"><?= $BOARD ?></span> · Member ID <span class="mono">#<?= (int)$me['id'] ?></span></div>
    <div class="sheet">
      <div class="bar">FY26 Promotion Selection Board<span class="meta">Status: In progress</span></div>
      <div class="sect">
        <h3>Sections</h3>
        <div class="linklist">
          <a href="<?= card_url($me['id'],$BOARD,1611) ?>">Biographical Summary</a>
          <a href="<?= card_url($me['id'],$BOARD,1614) ?>">Contact Information</a>
          <a href="/JOINOnline/Board/BoardIntro/<?= $BOARD ?>/<?= (int)$me['id'] ?>/False">Board Introduction</a>
        </div>
        <div class="note">Open a section to review the information on file for your board packet.</div>
      </div>
    </div>

  <?php elseif ($view==='intro'): ?>
    <div class="crumb"><a href="/index.php?view=home">My Board File</a> / Board Introduction</div>
    <div class="h1">Board Introduction</div>
    <div class="sub">Board <span class="mono"><?= $BOARD ?></span></div>
    <div class="sheet"><div class="sect">
      <p style="font-size:.92rem;color:#30373F;">Welcome to the FY26 Promotion Selection Board. Review each section of your
      Question Card and ensure your biographical and contact information is current. Use the
      <a href="<?= card_url((int)($_GET['uid'] ?? $me['id']),$BOARD,1614) ?>">Contact Information</a> section to verify your record.</p>
    </div></div>

  <?php elseif ($view==='card'): ?>
    <div class="crumb"><a href="/index.php?view=home">My Board File</a> / Question Card</div>
    <?php if (!$card): ?>
      <div class="sheet"><div class="sect"><div class="h1" style="font-size:1.1rem;">Record not found</div>
      <div class="sub" style="margin-top:6px;">No member record exists for that ID.</div></div></div>
    <?php else:
      $isSelf = ((int)$card['id'] === (int)$me['id']);
      $secName = ($SECTION==1611)?'Biographical Summary':'Contact Information'; ?>
      <div class="h1"><?= esc(trim($card['rank'].' '.$card['name'])) ?></div>
      <div class="sub"><?= esc($secName) ?> · Member ID <span class="mono">#<?= (int)$card['id'] ?></span> · Board <span class="mono"><?= $BOARD ?></span></div>

      <div class="sheet">
        <div class="bar">Question Card — <?= esc($secName) ?><span class="meta">Section <?= $SECTION ?></span></div>

        <div class="sect">
          <h3>Service Record</h3>
          <div class="grid">
            <div class="f"><div class="k">Rank</div><div class="v"><?= esc($card['rank']) ?></div></div>
            <div class="f"><div class="k">Name</div><div class="v"><?= esc($card['name']) ?></div></div>
            <div class="f"><div class="k">Service / Component</div><div class="v"><?= esc($card['service'].' · '.$card['component']) ?></div></div>
            <div class="f"><div class="k">Unit of Assignment</div><div class="v"><?= esc($card['unit']) ?></div></div>
            <div class="f"><div class="k">DoD ID</div><div class="v mono"><?= esc($card['dod_id']) ?></div></div>
            <div class="f"><div class="k">Date of Birth</div><div class="v"><?= $card['dob']?esc(date('d M Y', strtotime($card['dob']))):'—' ?></div></div>
          </div>
        </div>

        <div class="sect">
          <h3>Biographical / Contact Information</h3>
          <div class="grid">
            <div class="f"><div class="k">SSN (last 4)</div><div class="v mono pii"><?= $card['ssn_last4']?('XXX-XX-'.esc($card['ssn_last4'])):'—' ?></div></div>
            <div class="f"><div class="k">Home of Record</div><div class="v pii"><?= esc($card['address'] ?: '—') ?></div></div>
            <div class="f"><div class="k">Personal Phone</div><div class="v pii"><?= esc($card['phone'] ?: '—') ?></div></div>
            <div class="f"><div class="k">Personal Email</div><div class="v pii"><?= esc($card['personal_email'] ?: '—') ?></div></div>
            <div class="f" style="grid-column:1 / -1;"><div class="k">Emergency Contact</div><div class="v pii"><?= esc($card['emergency_contact'] ?: '—') ?></div></div>
          </div>
        </div>

        <div class="sect">
          <h3>Board Remarks</h3>
          <div class="f"><div class="v"><?= esc($card['remarks'] ?: '—') ?></div></div>
        </div>
      </div>
      <?php if (!$isSelf): ?><div class="note">Viewing member #<?= (int)$card['id'] ?>.</div><?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
</div>

<?php endif; ?>

</body>
</html>
