<?php
// ============================================================
// Lab 910 — crAPI port — Broken User Authentication (Challenge 3)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (identity AuthController):
//   POST /identity/api/auth/forget-password  { "email" }  -> OtpService.generateOtp
//   POST /identity/api/auth/v2/check-otp  { "email","otp","password" }
//        -> validateOtp. crAPI's own comment: "non secure API for attacker. in
//        this attacker can enter 'n' number of times invalid otp" — there is NO
//        rate limit, so the 4-digit OTP is brute-forceable. (v3/check-otp is the
//        fixed version that locks after 10 tries.)
//
// Reset a DIFFERENT user's password: request an OTP for their email, then
// brute-force /v2/check-otp (Burp Intruder, 0000-9999) to take over the account.
//
// OTP state is per browser session so each student is isolated.
// ============================================================

session_start();
define('LAB_FLAG', 'flag{crapi_broken_auth_otp_brute_910}');
define('TARGET_EMAIL', 'robert.meadows@crapi.app'); // the other user you take over
define('MY_EMAIL', 'victim@example.com');

$USERS = ['victim@example.com' => 'Adam Crawford', 'robert.meadows@crapi.app' => 'Robert Meadows'];

function out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json'); header('Access-Control-Allow-Origin: *');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); exit;
}
function lab_base() { $s = $_SERVER['SCRIPT_NAME'] ?? '/index.php'; return rtrim(str_replace('index.php','',$s), '/'); }
function lab_path() {
    $base = lab_base();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    if ($path === '' || $path === '/' || substr($path, -10) === '/index.php') {
        $qs = $_SERVER['QUERY_STRING'] ?? ''; if ($qs !== '' && $qs[0] === '/') $path = explode('&', $qs)[0];
    }
    return '/' . trim(rawurldecode($path), '/');
}
$path = lab_path(); $base = lab_base();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// POST /identity/api/auth/forget-password { email }
if ($path === '/identity/api/auth/forget-password') {
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $email = $in['email'] ?? '';
    if (!isset($GLOBALS['USERS'][$email])) out(['message'=>'User not found.'], 404);
    // generate a 4-digit OTP, store server-side, "email" it (not returned).
    $_SESSION['lab910_otp'][$email] = str_pad((string)random_int(0, 9999), 4, '0', STR_PAD_LEFT);
    out(['message' => 'We have sent an OTP to your email ' . $email . '. Please check.']);
}

// POST /identity/api/auth/v2/check-otp  { email, otp, password }  -- NO rate limit
if ($path === '/identity/api/auth/v2/check-otp') {
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $email = $in['email'] ?? ''; $otp = (string)($in['otp'] ?? ''); $pw = $in['password'] ?? '';
    $stored = $_SESSION['lab910_otp'][$email] ?? null;
    if ($stored === null) out(['message' => 'Please request an OTP first (forget-password).'], 500);
    // ⚠ VULNERABLE: unlimited attempts, no lockout, no throttling.
    if ($otp !== $stored) out(['message' => 'Invalid OTP! Please try again..'], 500);
    unset($_SESSION['lab910_otp'][$email]);
    $resp = ['message' => 'OTP verified. Password changed successfully for ' . $email . '.'];
    if ($email === TARGET_EMAIL) { $resp['flag'] = LAB_FLAG; $resp['note'] = 'You reset another user\'s password by brute-forcing an unthrottled OTP.'; }
    out($resp);
}
// v3/check-otp — the FIXED version (locks after 10 wrong tries). Shown for contrast.
if ($path === '/identity/api/auth/v3/check-otp') {
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $email = $in['email'] ?? ''; $otp = (string)($in['otp'] ?? '');
    $stored = $_SESSION['lab910_otp'][$email] ?? null;
    $_SESSION['lab910_tries'][$email] = ($_SESSION['lab910_tries'][$email] ?? 0) + 1;
    if ($_SESSION['lab910_tries'][$email] > 10) out(['message'=>'OTP invalidated after too many attempts. Request a new one.'], 503);
    if ($stored === null || $otp !== $stored) out(['message'=>'Invalid OTP! Please try again..'], 500);
    out(['message'=>'OTP verified.']);
}

if (strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>crAPI</title>
<style>
:root{--primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;--text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;
--bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;--border-light:#f0f0f0;--shadow-medium:0 4px 12px rgba(0,0,0,.1);--radius-lg:8px;--radius-xl:12px;
--font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;}
*{box-sizing:border-box;}body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);height:56px;display:flex;align-items:center;padding:8px 24px;gap:22px;}
.logo-text{font-size:20px;font-weight:700;color:#fff;}.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.28);font-weight:500;}
.layout-content{max-width:620px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;}
label{display:block;font-weight:500;color:var(--text-secondary);margin:10px 0 6px;}
input{width:100%;padding:10px 12px;border:2px solid var(--border-light);border-radius:var(--radius-lg);font-family:inherit;font-size:14px;}
.btn{margin-top:14px;height:42px;padding:0 20px;border:none;border-radius:var(--radius-lg);font-weight:500;color:#fff;cursor:pointer;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));}
.resp{margin-top:14px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style></head>
<body>
<div class="header"><span class="logo-text">crAPI</span><span class="nav-items">Forgot Password</span></div>
<div class="layout-content">
  <h1 class="page-title">Forgot Password</h1>
  <div class="card">
    <label>Email</label>
    <input id="email" value="<?= TARGET_EMAIL ?>">
    <button class="btn" onclick="sendOtp()">Send OTP</button>
    <label>OTP</label>
    <input id="otp" placeholder="4 digits">
    <label>New password</label>
    <input id="pw" value="Pwned!2026">
    <button class="btn" onclick="checkOtp()">Verify OTP &amp; reset</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint">OTP check: <code>POST /identity/api/auth/v2/check-otp</code> — no rate limit; brute 0000-9999 with Burp Intruder.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function j(path, body, cb){ fetch(API + path, {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body)}).then(r=>r.json()).then(cb); }
function show(d){ var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
  var fb=document.getElementById('flagbox'); fb.innerHTML='';
  var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
  if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; Broken Auth — account takeover via unthrottled OTP brute-force</div><div class="v">'+fm[0]+'</div></div>'; } }
function sendOtp(){ j('/identity/api/auth/forget-password', {email:document.getElementById('email').value}, show); }
function checkOtp(){ j('/identity/api/auth/v2/check-otp', {email:document.getElementById('email').value, otp:document.getElementById('otp').value, password:document.getElementById('pw').value}, show); }
</script>
</body></html>
