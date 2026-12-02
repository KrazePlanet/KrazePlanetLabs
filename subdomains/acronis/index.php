<?php
// Aegis Cyber Cloud — partner-lead API IDOR (predictable integer token).
// Ref: HackerOne #1182465 (Acronis). The registration autocomplete API
//   /en-us/api/v1/lead/id:<code>&token:_mch-aegis.cloud-<ts>-<NNNNN>
// returns a partner lead's private business info keyed on a token whose only
// meaningful part is a small, sequential integer suffix — guessable, with no
// ownership check — so an attacker enumerates it to read other leads' PII.

session_start();
define('LAB_FLAG', 'flag{idor_lead_api_predictable_token_acronis}');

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

$db->query("CREATE TABLE IF NOT EXISTS lab_acr_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_acr_leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    lead_code VARCHAR(20) NOT NULL DEFAULT '929-HVV-335',
    token_ts BIGINT NOT NULL,
    token_seq INT NOT NULL UNIQUE,
    company VARCHAR(160) NOT NULL DEFAULT '',
    first_name VARCHAR(80) NOT NULL DEFAULT '',
    last_name VARCHAR(80) NOT NULL DEFAULT '',
    email VARCHAR(190) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    country VARCHAR(60) NOT NULL DEFAULT '',
    company_size VARCHAR(40) NOT NULL DEFAULT '',
    partner_tier VARCHAR(40) NOT NULL DEFAULT 'Registered',
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed leads (sequential 5-digit token suffixes, like the real tokens) ────
$seed = $db->query("SELECT id FROM lab_acr_leads WHERE token_seq=50010");
if ($seed && $seed->num_rows === 0) {
    $flag = LAB_FLAG;
    $base_ts = 1620041734821;
    $l = $db->prepare("INSERT INTO lab_acr_leads (user_id,token_ts,token_seq,company,first_name,last_name,email,phone,country,company_size,partner_tier,note) VALUES (NULL,?,?,?,?,?,?,?,?,?,?,?)");
    $rows = [
        [$base_ts+101,50010,'BrightByte IT Services','Marco','Reyes','m.reyes@brightbyte.example','+1 (415) 555-0132','United States','11-50 employees','Registered','MSP onboarding in progress.'],
        // The high-value target lead — flag in the internal note.
        [$base_ts+140,50011,'Northwind Managed Services','Sarah','Whitfield','s.whitfield@northwind.example','+1 (206) 555-0199','United States','201-500 employees','Platinum',"Enterprise partner. Deal-reg reference: {$flag}"],
        [$base_ts+173,50012,'Datenschild GmbH','Lukas','Hoffmann','l.hoffmann@datenschild.example','+49 30 5550144','Germany','51-200 employees','Gold','Awaiting signed partner agreement.'],
    ];
    // SQL has user_id=NULL literal, then 11 placeholders.
    // row = [token_ts, token_seq, company, first, last, email, phone, country, size, tier, note]
    foreach ($rows as $r) {
        $l->bind_param('iisssssssss',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[8],$r[9],$r[10]);
        $l->execute();
    }
    $l->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cur_user($db){
    if (empty($_SESSION['acr_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_acr_users WHERE id=?");
    $st->bind_param('i',$_SESSION['acr_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function next_seq($db){
    $r = $db->query("SELECT COALESCE(MAX(token_seq),50012)+1 AS n FROM lab_acr_leads");
    return (int)$r->fetch_assoc()['n'];
}
function make_token($ts,$seq){ return '_mch-aegis.cloud-'.$ts.'-'.$seq; }

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';

if ($action === 'logout') { session_destroy(); header('Location: /index.php'); exit; }

// ── Lead autocomplete API (the vulnerable surface) ──────────────────────────
$uri = $_SERVER['REQUEST_URI'] ?? '';
if (strpos(strtok($uri,'?'),'/api/v1/lead/') !== false || $view==='lead_api') {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['status'=>401,'message'=>'Authentication required']); exit; }

    // Token looks like _mch-aegis.cloud-<ts>-<NNNNN>; only the trailing integer
    // identifies the lead. The timestamp is not validated (matches the report:
    // "the only part that changes is the last 5 digits").
    $raw = urldecode($uri);
    $seq = 0; $leadCode = '';
    if (preg_match('/token:_mch-aegis\.cloud-\d+-(\d+)/', $raw, $m)) $seq = (int)$m[1];
    if (!$seq && preg_match('/-(\d{4,6})(?:$|&|\?)/', $raw, $m2)) $seq = (int)$m2[1];
    if (preg_match('/id:([0-9A-Za-z-]+)/', $raw, $mc)) $leadCode = $mc[1];
    if (!$seq) { http_response_code(400); echo json_encode(['status'=>400,'message'=>'Invalid token']); exit; }

    // VULNERABLE: returns the lead for this token with no check that it belongs
    // to the signed-in partner.
    $st = $db->prepare("SELECT * FROM lab_acr_leads WHERE token_seq=?");
    $st->bind_param('i',$seq); $st->execute();
    $lead = $st->get_result()->fetch_assoc(); $st->close();
    if (!$lead) { http_response_code(404); echo json_encode(['status'=>404,'message'=>'Lead not found']); exit; }

    echo json_encode([
        'status'=>200,
        'id'=>$lead['lead_code'],
        'token'=>make_token($lead['token_ts'],$lead['token_seq']),
        'lead'=>[
            'company'=>$lead['company'],
            'firstName'=>$lead['first_name'],
            'lastName'=>$lead['last_name'],
            'email'=>$lead['email'],
            'phone'=>$lead['phone'],
            'country'=>$lead['country'],
            'companySize'=>$lead['company_size'],
            'partnerTier'=>$lead['partner_tier'],
            'note'=>$lead['note'],
            'createdAt'=>$lead['created_at'],
        ],
    ]);
    exit;
}

// ── Register (account) ──────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??'');
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, email, and a 6+ character password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_acr_users WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_acr_users (email,password,name) VALUES (?,?,?)");
            $st->bind_param('sss',$email,$h,$name); $st->execute();
            $_SESSION['acr_uid']=$db->insert_id; $st->close();
            header('Location: /index.php?view=registration'); exit;
        }
    }
}
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_acr_users WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['acr_uid']=$u['id']; header('Location: /index.php?view=registration'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);

// ── Submit partner registration → creates a lead with a predictable token ───
if ($me && $view==='registration' && $_SERVER['REQUEST_METHOD']==='POST') {
    $company=trim($_POST['company']??''); $fn=trim($_POST['first_name']??''); $ln=trim($_POST['last_name']??'');
    $phone=trim($_POST['phone']??''); $country=trim($_POST['country']??''); $size=trim($_POST['company_size']??'');
    if ($company && $fn && $ln) {
        $seq = next_seq($db);
        $ts = (int)(microtime(true)*1000);
        // One lead per account: update in place if it exists, else insert.
        $existing = null;
        $q=$db->prepare("SELECT id FROM lab_acr_leads WHERE user_id=? LIMIT 1"); $q->bind_param('i',$me['id']); $q->execute();
        $existing=$q->get_result()->fetch_assoc(); $q->close();
        if ($existing) {
            $up=$db->prepare("UPDATE lab_acr_leads SET company=?,first_name=?,last_name=?,email=?,phone=?,country=?,company_size=? WHERE id=?");
            $up->bind_param('sssssssi',$company,$fn,$ln,$me['email'],$phone,$country,$size,$existing['id']);
            $up->execute(); $up->close();
            $r=$db->prepare("SELECT token_ts,token_seq FROM lab_acr_leads WHERE id=?"); $r->bind_param('i',$existing['id']); $r->execute();
            $row=$r->get_result()->fetch_assoc(); $r->close();
            $seq=(int)$row['token_seq']; $ts=(int)$row['token_ts'];
        } else {
            $ins=$db->prepare("INSERT INTO lab_acr_leads (user_id,token_ts,token_seq,company,first_name,last_name,email,phone,country,company_size) VALUES (?,?,?,?,?,?,?,?,?,?)");
            $ins->bind_param('iiisssssss',$me['id'],$ts,$seq,$company,$fn,$ln,$me['email'],$phone,$country,$size);
            $ins->execute(); $ins->close();
        }
        $_SESSION['acr_last_seq']=$seq; $_SESSION['acr_last_ts']=$ts;
        header('Location: /index.php?view=registration&submitted=1'); exit;
    } else {
        $error='Please fill in company name and your first and last name.';
    }
}

if (!$me && in_array($view,['registration'],true)) { header('Location: /index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: /index.php?view=registration'); exit; }

// My own lead (if I created one) for prefilling + showing my token
$myLead = null;
if ($me) {
    $st=$db->prepare("SELECT * FROM lab_acr_leads WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $st->bind_param('i',$me['id']); $st->execute();
    $myLead=$st->get_result()->fetch_assoc(); $st->close();
}

$pageTitle='Aegis Cyber Cloud';
if ($view==='registration') $pageTitle='Partner Registration · Aegis';
elseif ($action==='register') $pageTitle='Create account · Aegis';
elseif (!$me) $pageTitle='Sign in · Aegis';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#F2F5F9;color:#0E1C2B;line-height:1.5;min-height:100vh;}
a{color:#0B6BCB;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.nav{background:#0A2540;height:56px;display:flex;align-items:center;padding:0 20px;gap:12px;}
.nav .logo{display:flex;align-items:center;gap:9px;color:#fff;font-weight:800;font-size:1.05rem;}
.nav .logo .m{width:28px;height:28px;border-radius:7px;background:#19A2E6;display:flex;align-items:center;justify-content:center;font-weight:800;}
.nav .sp{flex:1;}
.nav a.navlink{color:#AFC4DB;font-size:.84rem;}.nav a.navlink:hover{color:#fff;}
.nav .who{color:#AFC4DB;font-size:.82rem;}

.auth{max-width:400px;margin:0 auto;padding:52px 22px;}
.brand{text-align:center;display:flex;align-items:center;justify-content:center;gap:9px;font-size:1.5rem;font-weight:800;color:#0A2540;margin-bottom:4px;}
.brand .m{width:32px;height:32px;border-radius:8px;background:#19A2E6;color:#fff;display:flex;align-items:center;justify-content:center;}
.auth-sub{text-align:center;font-size:.85rem;color:#5B6B7B;margin-bottom:22px;}
.card{background:#fff;border:1px solid #DCE4EC;border-radius:12px;box-shadow:0 1px 3px rgba(10,37,64,.06);}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#33475B;margin-bottom:5px;}
.inp{width:100%;padding:10px 12px;border:1px solid #BCC8D6;border-radius:7px;font-size:.9rem;color:#0E1C2B;font-family:inherit;background:#fff;}
.inp:focus{outline:none;border-color:#19A2E6;box-shadow:0 0 0 3px rgba(25,162,230,.2);}
.btn{border:none;border-radius:7px;font-size:.9rem;font-weight:600;cursor:pointer;font-family:inherit;padding:11px 18px;}
.btn-primary{background:#19A2E6;color:#fff;}.btn-primary:hover{background:#0F8BCB;}
.btn-wide{width:100%;}
.alert{border-radius:7px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FDECEC;color:#B4232B;border:1px solid #F5C6C6;}
.alert-ok{background:#E9F7EF;color:#1B7F4B;border:1px solid #BFE6CE;}
.auth-foot{text-align:center;margin-top:15px;font-size:.85rem;color:#5B6B7B;}
.legal{text-align:center;font-size:.72rem;color:#8498AB;margin-top:18px;}

.wrap{max-width:720px;margin:0 auto;padding:26px 20px;}
.h1{font-size:1.5rem;font-weight:700;}
.sub{font-size:.88rem;color:#5B6B7B;margin-top:3px;}
.panel{background:#fff;border:1px solid #DCE4EC;border-radius:12px;margin-top:18px;}
.panel-h{padding:14px 20px;border-bottom:1px solid #EDF1F6;font-weight:700;font-size:.95rem;}
.panel-b{padding:20px;}
.frow{display:flex;gap:14px;margin-bottom:14px;}
.frow>div{flex:1;}
.hintline{font-size:.78rem;color:#8498AB;margin-top:5px;}
.tokbox{background:#0A2540;color:#8FD4F5;font-family:'SFMono-Regular',Menlo,Consolas,monospace;font-size:.82rem;padding:12px 14px;border-radius:8px;word-break:break-all;margin-top:8px;}
.muted{color:#8498AB;}
@media(max-width:560px){.frow{flex-direction:column;gap:14px;}}
</style>
</head>
<body>

<?php if (!$me): ?>
<?php $isRegister=($action==='register'); ?>
<div class="auth">
  <div class="brand"><span class="m">A</span> Aegis</div>
  <div class="auth-sub">Cyber protection for service providers.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/register':'/login' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Full name</label>
      <input class="inp" name="name" placeholder="Jane Doe" required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Work email</label>
      <input class="inp" type="email" name="email" placeholder="you@company.com" required style="margin-bottom:13px;">
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Create account':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already have an account? <a href="/login">Sign in</a>' : 'New partner? <a href="/register">Create an account</a>' ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Aegis Cyber Cloud &middot; <a href="#">Terms</a> &middot; <a href="#">Privacy</a></div>
</div>

<?php else: ?>
<nav class="nav">
  <div class="logo"><span class="m">A</span> Aegis <span style="color:#AFC4DB;font-weight:500;font-size:.8rem;">Partner Portal</span></div>
  <div class="sp"></div>
  <span class="who"><?= esc($me['name']) ?></span>
  <a class="navlink" href="/index.php?action=logout">Sign out</a>
</nav>
<div class="wrap">
  <?php if ($view==='registration'):
    $pref = $myLead ?: [];
    $submitted = isset($_GET['submitted']); ?>
    <div class="h1">Partner Program Registration</div>
    <div class="sub">Join the Aegis Partner Program. Your details are saved so the form auto-fills next time.</div>

    <?php if ($submitted && !empty($_SESSION['acr_last_seq'])): ?>
    <div class="panel">
      <div class="panel-h">Registration received</div>
      <div class="panel-b">
        <div class="alert alert-ok" style="margin-bottom:14px;">Thanks! A partner manager will be in touch. Your application is saved.</div>
        <div class="lbl">Your saved lead token (used to auto-fill this form)</div>
        <div class="tokbox"><?= esc(make_token($_SESSION['acr_last_ts'], $_SESSION['acr_last_seq'])) ?></div>
        <div class="hintline">The form fetches your saved details from
          <span class="mono">/en-us/api/v1/lead/id:929-HVV-335&amp;token:&lt;your token&gt;</span>.</div>
      </div>
    </div>
    <?php endif; ?>

    <div class="panel">
      <div class="panel-h">Company &amp; contact</div>
      <div class="panel-b">
        <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
        <form method="POST" action="/index.php?view=registration">
          <label class="lbl">Company name</label>
          <input class="inp" name="company" value="<?= esc($pref['company'] ?? '') ?>" required style="margin-bottom:14px;">
          <div class="frow">
            <div><label class="lbl">First name</label><input class="inp" name="first_name" value="<?= esc($pref['first_name'] ?? '') ?>" required></div>
            <div><label class="lbl">Last name</label><input class="inp" name="last_name" value="<?= esc($pref['last_name'] ?? '') ?>" required></div>
          </div>
          <div class="frow">
            <div><label class="lbl">Phone</label><input class="inp" name="phone" value="<?= esc($pref['phone'] ?? '') ?>" placeholder="+1 (555) 000-0000"></div>
            <div><label class="lbl">Country</label><input class="inp" name="country" value="<?= esc($pref['country'] ?? '') ?>" placeholder="United States"></div>
          </div>
          <label class="lbl">Company size</label>
          <input class="inp" name="company_size" value="<?= esc($pref['company_size'] ?? '') ?>" placeholder="11-50 employees" style="margin-bottom:18px;">
          <button class="btn btn-primary">Submit registration</button>
        </form>
      </div>
    </div>

    <?php if ($myLead): ?>
    <script>
      // On load, the form pulls the saved lead from the autocomplete API — this
      // is the request to replay with a different token.
      (function(){
        var token = <?= json_encode(make_token($myLead['token_ts'],$myLead['token_seq'])) ?>;
        fetch('/en-us/api/v1/lead/id:' + <?= json_encode($myLead['lead_code']) ?> + '&token:' + token, {
          headers:{'Accept':'application/json'}, credentials:'same-origin'
        }).then(function(r){return r.json();}).then(function(j){
          if(j && j.lead){
            var f=document.forms[0]; if(!f) return;
            if(!f.company.value) f.company.value=j.lead.company||'';
            if(!f.first_name.value) f.first_name.value=j.lead.firstName||'';
            if(!f.last_name.value) f.last_name.value=j.lead.lastName||'';
            if(!f.phone.value) f.phone.value=j.lead.phone||'';
            if(!f.country.value) f.country.value=j.lead.country||'';
          }
        }).catch(function(){});
      })();
    </script>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?php endif; ?>

</body>
</html>
