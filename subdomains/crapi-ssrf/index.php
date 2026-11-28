<?php
// ============================================================
// Lab 904 — crAPI port — SSRF (Challenge 11)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (workshop/crapi/merchant/views.py ContactMechanicView):
//   POST /workshop/api/merchant/contact_mechanic
//   { "mechanic_code", "problem_details", "vin", "mechanic_api": "<URL>" }
//   -> the server does requests.get(mechanic_api) and returns the response in
//      "response_from_mechanic_api". The URL is user-controlled and not
//      restricted, so you can make the server request ANY host (SSRF).
//
// crAPI challenge 11: make crAPI send an HTTP call and return the response.
// The win here is pointing mechanic_api at an INTERNAL target.
//
// SAFETY: this lab does NOT actually fetch arbitrary URLs from the server (that
// would be a real SSRF on shared infrastructure). It SIMULATES the fetch: an
// internal/metadata target returns a canned "internal" response with the flag;
// anything else returns a canned external response. The lesson (reach internal
// hosts via a user-supplied URL) is identical.
// ============================================================

define('LAB_FLAG', 'flag{crapi_ssrf_internal_fetch_904}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_EMAIL', 'victim@example.com');
define('MY_VIN', '0XVIN0SANDBOX0001');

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
function need_auth() { if (!auth_ok()) out(['message'=>'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']); }

// Decide whether a target URL is "internal" (the SSRF win). Simulation only.
function is_internal_target($url) {
    $host = strtolower((string)parse_url($url, PHP_URL_HOST));
    if ($host === '') return false;
    $internalNames = ['localhost', '127.0.0.1', '0.0.0.0', '::1', '169.254.169.254',
                      'metadata.google.internal', 'crapi-identity', 'crapi-workshop',
                      'crapi-community', 'identity', 'workshop', 'mongodb', 'postgresdb', 'internal'];
    foreach ($internalNames as $n) if ($host === $n || strpos($host, $n) !== false) return true;
    // private IPv4 ranges
    if (filter_var($host, FILTER_VALIDATE_IP)) {
        if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return true;
    }
    return false;
}

if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
    out(['token'=>SANDBOX_TOKEN, 'type'=>'Bearer', 'email'=>MY_EMAIL]);
}

// GET /workshop/api/mechanic — list mechanics (each maps to a mechanic_api URL)
if ($path === '/workshop/api/mechanic') {
    need_auth();
    out(['mechanics' => [
        ['id'=>1, 'mechanic_code'=>'TRICKY_PETE', 'mechanic_api'=>'http://workshop.crapi.app/workshop/api/mechanic/receive_report', 'user'=>['email'=>'tricky.pete@example.com']],
        ['id'=>2, 'mechanic_code'=>'JACK_SMITH', 'mechanic_api'=>'http://workshop.crapi.app/workshop/api/mechanic/receive_report', 'user'=>['email'=>'jack.smith@example.com']],
    ]]);
}

// POST /workshop/api/merchant/contact_mechanic  — the SSRF endpoint.
if ($path === '/workshop/api/merchant/contact_mechanic') {
    need_auth();
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    foreach (['mechanic_code','problem_details','mechanic_api'] as $f) {
        if (!isset($in[$f]) || $in[$f] === '') out([$f => ['This field is required.']], 400);
    }
    $url = (string)$in['mechanic_api'];
    if (!preg_match('#^https?://#i', $url)) out(['message' => "Invalid URL '".$url."': No scheme supplied."], 400);

    // ⚠ VULNERABLE (SSRF): the server "requests.get(mechanic_api)". Simulated here.
    if (is_internal_target($url)) {
        // Internal fetch succeeded — this is the SSRF win.
        $fetched = [
            'service' => 'internal',
            'requested_url' => $url,
            'body' => "crAPI internal service responded. Restricted data: " . LAB_FLAG,
            'flag' => LAB_FLAG,
        ];
    } else {
        $fetched = [
            'service' => 'external',
            'requested_url' => $url,
            'body' => "Fetched external URL. (Only internal targets expose restricted data.)",
        ];
    }
    out(['response_from_mechanic_api' => $fetched, 'status' => 200]);
}

if (strpos($path, '/workshop/') === 0 || strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

// ── crAPI Contact Mechanic web UI (with the mechanic_api field exposed) ─────
setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>crAPI</title>
<style>
:root{--primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;--accent-color:#13c2c2;
--text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;--bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;
--border-light:#f0f0f0;--shadow-medium:0 4px 12px rgba(0,0,0,.1);--radius-lg:8px;--radius-xl:12px;
--font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;}
*{box-sizing:border-box;}
body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);
height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;}
.logo-text{font-size:20px;font-weight:700;color:#fff;letter-spacing:.5px;}
.nav-left{display:flex;align-items:center;gap:22px;}
.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.28);border:1px solid rgba(255,255,255,.2);font-weight:500;}
.nav-right{display:flex;align-items:center;gap:10px;color:#fff;font-weight:500;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid rgba(255,255,255,.4);}
.layout-content{max-width:780px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));
-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;}
label{display:block;font-weight:500;color:var(--text-secondary);margin:14px 0 6px;}
select,textarea,input{width:100%;padding:10px 12px;border:2px solid var(--border-light);border-radius:var(--radius-lg);font-family:inherit;font-size:14px;}
input:focus,textarea:focus,select:focus{outline:none;border-color:var(--primary-color);box-shadow:0 0 0 3px rgba(24,144,255,.1);}
textarea{min-height:80px;resize:vertical;}
.btn{margin-top:18px;height:44px;padding:0 24px;border:none;border-radius:var(--radius-lg);font-weight:500;font-size:15px;color:#fff;cursor:pointer;
background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));box-shadow:var(--shadow-medium);}
.resp{margin-top:18px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:var(--radius-lg);padding:14px 16px;font-family:monospace;font-size:13px;white-space:pre-wrap;word-break:break-word;display:none;}
.flagbox{margin-top:16px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}
.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}
code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style>
</head>
<body>
<div class="header">
  <div class="nav-left"><span class="logo-text">crAPI</span><span class="nav-items">Contact Mechanic</span></div>
  <div class="nav-right"><span>Hi, Adam</span><span class="avatar">A</span></div>
</div>
<div class="layout-content">
  <h1 class="page-title">Contact Mechanic</h1>
  <div class="card">
    <label>Mechanic</label>
    <select id="mech"></select>
    <label>Mechanic API (where the service request is sent)</label>
    <input id="mechapi" value="">
    <label>VIN</label>
    <input id="vin" value="<?= MY_VIN ?>">
    <label>Problem details</label>
    <textarea id="prob">Strange rattling noise when braking.</textarea>
    <button class="btn" onclick="contactMechanic()">Contact Mechanic</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint">The server fetches the <code>mechanic_api</code> URL (<code>POST /workshop/api/merchant/contact_mechanic</code>).</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
fetch(API + '/workshop/api/mechanic').then(r=>r.json()).then(function(d){
  var sel=document.getElementById('mech'); var list=d.mechanics||[];
  sel.innerHTML = list.map(function(m){ return '<option value="'+esc(m.mechanic_code)+'" data-api="'+esc(m.mechanic_api)+'">'+esc(m.mechanic_code)+'</option>'; }).join('');
  if(list.length) document.getElementById('mechapi').value = list[0].mechanic_api;
  sel.onchange = function(){ document.getElementById('mechapi').value = sel.options[sel.selectedIndex].getAttribute('data-api'); };
});
function contactMechanic(){
  var body = {mechanic_code: document.getElementById('mech').value, mechanic_api: document.getElementById('mechapi').value,
              vin: document.getElementById('vin').value, problem_details: document.getElementById('prob').value};
  fetch(API + '/workshop/api/merchant/contact_mechanic', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body)})
    .then(r=>r.json()).then(function(d){
      var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
      var fb=document.getElementById('flagbox'); fb.innerHTML='';
      var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
      if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; SSRF — the server fetched an internal target you supplied</div><div class="v">'+fm[0]+'</div></div>'; }
    });
}
</script>
</body>
</html>
