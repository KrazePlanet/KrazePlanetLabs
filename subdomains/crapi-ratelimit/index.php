<?php
// ============================================================
// Lab 911 — crAPI port — Rate Limiting / Layer-7 DoS (Challenge 6)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (workshop/crapi/merchant/views.py ContactMechanicView):
//   POST /workshop/api/merchant/contact_mechanic
//   { "mechanic_code","problem_details","mechanic_api",
//     "repeat_request_if_failed": true, "number_of_repeats": N }
//   -> the server loops and makes up to N outbound requests for ONE inbound
//      request. The only guard is 1 <= N <= 100; there is NO rate limit on how
//      often you call it, so it is a layer-7 DoS amplifier.
//
// The server does not actually make outbound requests here (that would be a real
// DoS source on shared infra) — it counts the repeats it WOULD perform. Driving
// the repeat count high demonstrates the missing rate limit.
// ============================================================

define('LAB_FLAG', 'flag{crapi_rate_limit_dos_amplify_911}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json'); header('Access-Control-Allow-Origin: *');
    foreach ($extraHeaders as $h) header($h);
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
function auth_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['crapi_token']) && $_COOKIE['crapi_token'] === SANDBOX_TOKEN;
}

if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']); out(['token'=>SANDBOX_TOKEN, 'type'=>'Bearer']);
}

if ($path === '/workshop/api/merchant/contact_mechanic') {
    if (!auth_ok()) out(['message'=>'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']);
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $repeat = !empty($in['repeat_request_if_failed']);
    $n = isset($in['number_of_repeats']) ? (int)$in['number_of_repeats'] : 1;
    // crAPI's only guards:
    if ($repeat && $n < 1) out(['message' => 'Minimum number of repeats should be 1'], 503);
    if ($repeat && $n > 100) out(['message' => 'Number of repeats exceeded the limit'], 503);
    $performed = $repeat ? $n : 1;
    // ⚠ VULNERABLE: one request causes `performed` server-side requests; no rate limit.
    $resp = ['response_from_mechanic_api' => ['sent' => true], 'status' => 200, 'repeats_performed' => $performed];
    if ($performed >= 50) {
        $resp['flag'] = LAB_FLAG;
        $resp['note'] = 'One request triggered ' . $performed . ' server-side requests — layer-7 DoS, no rate limiting.';
    }
    out($resp);
}

if (strpos($path, '/workshop/') === 0 || strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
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
.layout-content{max-width:640px;margin:0 auto;padding:24px;}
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
<div class="header"><span class="logo-text">crAPI</span><span class="nav-items">Contact Mechanic</span></div>
<div class="layout-content">
  <h1 class="page-title">Contact Mechanic</h1>
  <div class="card">
    <label>repeat_request_if_failed</label>
    <input id="repeat" value="true">
    <label>number_of_repeats</label>
    <input id="n" type="number" value="100">
    <button class="btn" onclick="send()">Send Service Request</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint"><code>POST /workshop/api/merchant/contact_mechanic</code> loops up to 100 outbound requests per call, with no rate limit.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function send(){
  var body = {mechanic_code:'TRICKY_PETE', problem_details:'x', mechanic_api:'http://workshop.crapi.app/workshop/api/mechanic/receive_report',
              repeat_request_if_failed: document.getElementById('repeat').value === 'true', number_of_repeats: parseInt(document.getElementById('n').value,10)};
  fetch(API + '/workshop/api/merchant/contact_mechanic', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body)})
    .then(r=>r.json()).then(function(d){
      var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
      var fb=document.getElementById('flagbox'); fb.innerHTML='';
      var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
      if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; Rate Limiting — one request amplified into many server-side requests</div><div class="v">'+fm[0]+'</div></div>'; }
    });
}
</script>
</body></html>
