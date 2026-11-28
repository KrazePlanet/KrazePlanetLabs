<?php
// ============================================================
// Lab 907 — crAPI port — Excessive Data Exposure (Challenge 5)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (identity ProfileController.getProfileVideo):
//   GET /identity/api/v2/user/videos/{video_id}  -> returns the ProfileVideo
//   object. The serialized object includes the INTERNAL property
//   `conversion_params` (used server-side by convert_video) which should never
//   be exposed to the client. Reading it reveals an internal value that helps
//   exploit other issues (and here carries the flag).
// ============================================================

session_start();
define('LAB_FLAG', 'flag{crapi_excessive_data_exposure_video_907}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_EMAIL', 'victim@example.com');
define('MY_VIDEO_ID', 1);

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

function auth_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['crapi_token']) && $_COOKIE['crapi_token'] === SANDBOX_TOKEN;
}
function need_auth() { if (!auth_ok()) out(['message'=>'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']); }

if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
    out(['token'=>SANDBOX_TOKEN, 'type'=>'Bearer', 'email'=>MY_EMAIL]);
}

if ($path === '/identity/api/v2/user/dashboard') {
    need_auth();
    out(['id'=>1, 'name'=>'Adam Crawford', 'email'=>MY_EMAIL, 'number'=>'9876543210',
         'role'=>'ROLE_USER', 'video_id'=>MY_VIDEO_ID, 'video_name'=>'my_profile_intro']);
}

// GET /identity/api/v2/user/videos/{video_id}  — leaks conversion_params
if (preg_match('#^/identity/api/v2/user/videos/(\d+)$#', $path, $m)) {
    need_auth();
    $vid = (int)$m[1];
    if ($vid !== MY_VIDEO_ID) out(['message'=>'Sorry, No video found.'], 204);
    out([
        'id' => MY_VIDEO_ID,
        'video_name' => 'my_profile_intro',
        'video_url' => '/videos/my_profile_intro.mp4',
        // ⚠ Excessive Data Exposure: internal server-side field leaked to the client.
        'conversion_params' => '-vcodec libx264 -acodec aac  # internal: ' . LAB_FLAG,
        'profileVideo' => null,
    ]);
}

if (strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>crAPI</title>
<style>
:root{--primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;--accent-color:#13c2c2;--text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;
--bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;--border-light:#f0f0f0;--shadow-light:0 2px 8px rgba(0,0,0,.06);--shadow-medium:0 4px 12px rgba(0,0,0,.1);--radius-lg:8px;--radius-xl:12px;
--font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;}
*{box-sizing:border-box;}body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;}
.logo-text{font-size:20px;font-weight:700;color:#fff;}.nav-left{display:flex;gap:22px;align-items:center;}
.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.28);font-weight:500;}
.nav-right{color:#fff;font-weight:500;display:flex;gap:10px;align-items:center;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;}
.layout-content{max-width:720px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;position:relative;overflow:hidden;}
.card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--primary-color),var(--accent-color));}
.video{height:180px;background:linear-gradient(135deg,#e6f7ff,#f9f0ff);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:48px;margin-bottom:16px;}
.vname{font-size:18px;font-weight:600;margin-bottom:14px;}
.btn{height:42px;padding:0 20px;border:none;border-radius:var(--radius-lg);font-weight:500;color:#fff;cursor:pointer;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));}
.resp{margin-top:16px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;word-break:break-word;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style>
</head>
<body>
<div class="header"><div class="nav-left"><span class="logo-text">crAPI</span><span class="nav-items">Profile</span></div>
<div class="nav-right"><span>Hi, Adam</span><span class="avatar">A</span></div></div>
<div class="layout-content">
  <h1 class="page-title">My Profile Video</h1>
  <div class="card">
    <div class="video">&#127909;</div>
    <div class="vname" id="vname">—</div>
    <button class="btn" onclick="loadVideo()">Load video details</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint">Details come from <code>GET /identity/api/v2/user/videos/{video_id}</code>.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
var VID = <?= MY_VIDEO_ID ?>;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
fetch(API + '/identity/api/v2/user/dashboard').then(r=>r.json()).then(function(d){ document.getElementById('vname').textContent = d.video_name || '—'; });
function loadVideo(){
  fetch(API + '/identity/api/v2/user/videos/' + VID).then(r=>r.json()).then(function(d){
    var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
    var fb=document.getElementById('flagbox'); fb.innerHTML='';
    var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
    if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; Excessive Data Exposure — the video response leaked an internal field (conversion_params)</div><div class="v">'+fm[0]+'</div></div>'; }
  });
}
</script>
</body>
</html>
