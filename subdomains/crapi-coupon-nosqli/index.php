<?php
// ============================================================
// Lab 906 — crAPI port — NoSQL Injection (Challenge 12)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (community/api/controllers/coupon_controller.go ValidateCoupon):
//   POST /community/api/v2/coupon/validate-coupon
//   The JSON body is unmarshalled straight into a Mongo filter (bson.M) and
//   passed to the DB query. So whatever object you send BECOMES the query.
//   Sending a Mongo operator ({"coupon_code": {"$gt": ""}} or {"$ne": "x"})
//   matches ANY coupon -> you get a valid coupon without knowing its code.
//
// This lab SIMULATES the Mongo matcher in PHP (no Mongo on shared infra): a
// string coupon_code is matched exactly; an operator object matches any coupon
// and returns the highest-value (secret) coupon, which carries the flag.
// ============================================================

define('LAB_FLAG', 'flag{crapi_nosqli_free_coupon_906}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');

// Seeded coupons (crAPI stores these in Mongo). SECRET500 is the sensitive one.
$COUPONS = [
    ['coupon_code' => 'TRAC075',   'amount' => 75],
    ['coupon_code' => 'TEST15',    'amount' => 15],
    ['coupon_code' => 'SECRET500', 'amount' => 500, 'note' => 'VIP coupon — ' . LAB_FLAG],
];

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
function lab_base() { $s = $_SERVER['SCRIPT_NAME'] ?? '/index.php'; return rtrim(str_replace('index.php','',$s), '/'); }
function lab_path() {
    $base = lab_base();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    if ($path === '' || $path === '/' || substr($path, -10) === '/index.php') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        if ($qs !== '' && $qs[0] === '/') $path = explode('&', $qs)[0];
    }
    return '/' . trim(rawurldecode($path), '/');
}
$path = lab_path(); $base = lab_base();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function auth_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['crapi_token']) && $_COOKIE['crapi_token'] === SANDBOX_TOKEN;
}

if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
    out(['token'=>SANDBOX_TOKEN, 'type'=>'Bearer']);
}

// POST /community/api/v2/coupon/validate-coupon
if ($path === '/community/api/v2/coupon/validate-coupon') {
    if (!auth_ok()) out(['message'=>'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']);
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $filter = json_decode(file_get_contents('php://input'), true);
    if (!is_array($filter)) out(['message'=>'Failed to read json body'], 422);

    // ⚠ VULNERABLE (NoSQLi): the whole JSON body is used as the DB filter.
    $cc = $filter['coupon_code'] ?? null;
    $match = null;
    if (is_string($cc)) {
        foreach ($GLOBALS['COUPONS'] as $c) if ($c['coupon_code'] === $cc) { $match = $c; break; }
    } elseif (is_array($cc) || array_key_exists('$where', $filter) || $cc === null) {
        // An operator object ({"$gt":""},{"$ne":"x"}, ...) matches any document.
        // Mongo would return a match; return the highest-value coupon.
        usort($GLOBALS['COUPONS'], fn($a,$b)=>$b['amount']-$a['amount']);
        $match = $GLOBALS['COUPONS'][0];
    }
    if (!$match) out(['message'=>'mongo: no documents in result'], 500);
    out($match); // crAPI returns the coupon document
}

if (strpos($path, '/community/') === 0 || strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>crAPI</title>
<style>
:root{--primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;--text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;
--bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;--border-light:#f0f0f0;--shadow-medium:0 4px 12px rgba(0,0,0,.1);--radius-lg:8px;--radius-xl:12px;
--font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;}
*{box-sizing:border-box;}body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;}
.logo-text{font-size:20px;font-weight:700;color:#fff;}.nav-left{display:flex;gap:22px;align-items:center;}
.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.28);font-weight:500;}
.nav-right{color:#fff;font-weight:500;display:flex;gap:10px;align-items:center;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;}
.layout-content{max-width:700px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;}
label{display:block;font-weight:500;color:var(--text-secondary);margin:4px 0 6px;}
input,textarea{width:100%;padding:10px 12px;border:2px solid var(--border-light);border-radius:var(--radius-lg);font-family:inherit;font-size:14px;}
textarea{min-height:70px;font-family:monospace;}
.btn{margin-top:16px;height:44px;padding:0 24px;border:none;border-radius:var(--radius-lg);font-weight:500;font-size:15px;color:#fff;cursor:pointer;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));}
.resp{margin-top:16px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
.tabs{display:flex;gap:8px;margin-bottom:12px;}.tab{padding:7px 12px;border:1px solid var(--border-light);border-radius:8px;background:#fff;cursor:pointer;font-size:13px;}
</style>
</head>
<body>
<div class="header"><div class="nav-left"><span class="logo-text">crAPI</span><span class="nav-items">Coupons</span></div>
<div class="nav-right"><span>Hi, Adam</span><span class="avatar">A</span></div></div>
<div class="layout-content">
  <h1 class="page-title">Validate Coupon</h1>
  <div class="card">
    <div class="tabs">
      <span class="tab" onclick="setBody('{&quot;coupon_code&quot;:&quot;TRAC075&quot;}')">normal</span>
      <span class="tab" onclick="setBody('{&quot;coupon_code&quot;:{&quot;$gt&quot;:&quot;&quot;}}')">operator $gt</span>
      <span class="tab" onclick="setBody('{&quot;coupon_code&quot;:{&quot;$ne&quot;:&quot;x&quot;}}')">operator $ne</span>
    </div>
    <label>Request body (sent as the Mongo filter)</label>
    <textarea id="body">{"coupon_code":"TRAC075"}</textarea>
    <button class="btn" onclick="validate()">Validate Coupon</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint"><code>POST /community/api/v2/coupon/validate-coupon</code> — the body is used directly as the DB query.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function setBody(b){ document.getElementById('body').value = b; }
function validate(){
  fetch(API + '/community/api/v2/coupon/validate-coupon', {method:'POST', headers:{'Content-Type':'application/json'}, body: document.getElementById('body').value})
    .then(r=>r.json()).then(function(d){
      var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
      var fb=document.getElementById('flagbox'); fb.innerHTML='';
      var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
      if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; NoSQL injection — an operator matched a coupon you never knew</div><div class="v">'+fm[0]+'</div></div>'; }
    }).catch(function(e){ var box=document.getElementById('resp'); box.style.display='block'; box.textContent=String(e); });
}
</script>
</body>
</html>
