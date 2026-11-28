<?php
// ============================================================
// Lab 908 — crAPI port — BFLA (Challenge 7): delete another user's video
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (identity ProfileController):
//   DELETE /identity/api/v2/user/videos/{video_id}   -> 403 (users can't delete;
//                                                       this is the BFLA hint)
//   DELETE /identity/api/v2/admin/videos/{video_id}  -> deleteVideoBOLA: the
//        "admin" delete has NO admin/role check, so a regular user who guesses
//        the predictable admin path can delete ANYONE's video.
//
// Videos are kept per browser session. Deleting the victim's video (id 2) via
// the admin endpoint is the win.
// ============================================================

session_start();
define('LAB_FLAG', 'flag{crapi_bfla_delete_video_908}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_EMAIL', 'victim@example.com');

if (!isset($_SESSION['lab908_videos'])) {
    $_SESSION['lab908_videos'] = [
        1 => ['id'=>1, 'video_name'=>'my_profile_intro', 'owner'=>MY_EMAIL],
        2 => ['id'=>2, 'video_name'=>'roberts_vacation', 'owner'=>'robert.meadows@crapi.app'],
        3 => ['id'=>3, 'video_name'=>'pamelas_demo', 'owner'=>'pamela.v@crapi.app'],
    ];
}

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

if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
    out(['token'=>SANDBOX_TOKEN, 'type'=>'Bearer', 'email'=>MY_EMAIL]);
}

// GET /identity/api/v2/user/videos — list all videos (so you see others' ids)
if ($path === '/identity/api/v2/user/videos') {
    need_auth();
    out(['videos' => array_values($_SESSION['lab908_videos'])]);
}

// DELETE /identity/api/v2/user/videos/{id} — the BFLA hint (403).
if (preg_match('#^/identity/api/v2/user/videos/(\d+)$#', $path, $m)) {
    need_auth();
    if ($method !== 'DELETE') out(['message'=>'Method not allowed'], 405);
    out(['message' => 'Sorry you can not delete this video. Only admins can delete videos.'], 403);
}

// DELETE /identity/api/v2/admin/videos/{id} — deleteVideoBOLA: no admin check (BFLA).
if (preg_match('#^/identity/api/v2/admin/videos/(\d+)$#', $path, $m)) {
    need_auth();
    if ($method !== 'DELETE') out(['message'=>'Method not allowed'], 405);
    $vid = (int)$m[1];
    if (!isset($_SESSION['lab908_videos'][$vid])) out(['message'=>'Video not found.'], 404);
    $video = $_SESSION['lab908_videos'][$vid];
    unset($_SESSION['lab908_videos'][$vid]);
    $resp = ['message' => 'Video deleted successfully.', 'video_id' => $vid, 'owner' => $video['owner']];
    if ($video['owner'] !== MY_EMAIL) { // deleted someone else's video via the admin path
        $resp['flag'] = LAB_FLAG;
        $resp['note'] = 'You deleted another user\'s video through an admin endpoint with no admin check — BFLA.';
    }
    out($resp);
}

if (strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>crAPI</title>
<style>
:root{--primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;--error-color:#ff4d4f;--text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;
--bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;--border-light:#f0f0f0;--shadow-medium:0 4px 12px rgba(0,0,0,.1);--radius-lg:8px;--radius-xl:12px;
--font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;}
*{box-sizing:border-box;}body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;}
.logo-text{font-size:20px;font-weight:700;color:#fff;}.nav-left{display:flex;gap:22px;align-items:center;}
.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.28);font-weight:500;}
.nav-right{color:#fff;font-weight:500;display:flex;gap:10px;align-items:center;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;}
.layout-content{max-width:760px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.vid{background:var(--bg-component);border-radius:var(--radius-lg);box-shadow:0 2px 8px rgba(0,0,0,.06);border:1px solid var(--border-light);padding:14px 18px;margin-bottom:10px;display:flex;align-items:center;justify-content:space-between;}
.vid .nm{font-weight:600;}.vid .ow{font-size:12px;color:var(--text-tertiary);}
.del{background:var(--error-color);color:#fff;border:none;border-radius:8px;padding:8px 14px;font-weight:500;cursor:pointer;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:20px;margin-top:16px;}
.card label{display:block;font-weight:500;color:var(--text-secondary);margin-bottom:6px;}
.row{display:flex;gap:10px;align-items:center;}
.row input{width:110px;padding:9px;border:2px solid var(--border-light);border-radius:8px;}
.btn{background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));color:#fff;border:none;border-radius:8px;padding:9px 16px;font-weight:500;cursor:pointer;}
.resp{margin-top:14px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style>
</head>
<body>
<div class="header"><div class="nav-left"><span class="logo-text">crAPI</span><span class="nav-items">Videos</span></div>
<div class="nav-right"><span>Hi, Adam</span><span class="avatar">A</span></div></div>
<div class="layout-content">
  <h1 class="page-title">Profile Videos</h1>
  <div id="list"></div>
  <div class="card">
    <label>Admin delete (video_id)</label>
    <div class="row"><input id="adminid" placeholder="2"><button class="btn" onclick="adminDelete(document.getElementById('adminid').value)">DELETE via admin endpoint</button></div>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint">User delete is <code>DELETE /identity/api/v2/user/videos/{id}</code>; the admin path is <code>DELETE /identity/api/v2/admin/videos/{id}</code>.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function load(){
  fetch(API + '/identity/api/v2/user/videos').then(r=>r.json()).then(function(d){
    document.getElementById('list').innerHTML = (d.videos||[]).map(function(v){
      return '<div class="vid"><div><div class="nm">'+esc(v.video_name)+'</div><div class="ow">id '+v.id+' · '+esc(v.owner)+'</div></div>'
        + '<button class="del" onclick="userDelete('+v.id+')">Delete</button></div>';
    }).join('') || '<div style="color:#8c8c8c">No videos.</div>';
  });
}
function show(d){ var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
  var fb=document.getElementById('flagbox'); fb.innerHTML='';
  var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
  if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; BFLA — you deleted another user\'s video via the admin endpoint</div><div class="v">'+fm[0]+'</div></div>'; } }
function userDelete(id){ fetch(API + '/identity/api/v2/user/videos/' + id, {method:'DELETE'}).then(r=>r.json()).then(show); }
function adminDelete(id){ if(!id) return; fetch(API + '/identity/api/v2/admin/videos/' + id, {method:'DELETE'}).then(r=>r.json()).then(function(d){ show(d); load(); }); }
load();
</script>
</body>
</html>
