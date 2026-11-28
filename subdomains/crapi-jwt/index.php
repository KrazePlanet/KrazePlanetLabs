<?php
// ============================================================
// Lab 913 — crAPI port — JWT Vulnerabilities (Challenge 15)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// crAPI lists several JWT bugs (challengeSolutions.md). This lab reproduces the
// "Invalid Signature" variant (the most portable): the user dashboard API reads
// the `sub` claim from the JWT but DOES NOT validate the signature. Forge a
// token with another user's email in `sub` and you read their data.
//
//   POST /identity/api/auth/login        -> a valid JWT for you (sub = you)
//   GET  /identity/api/auth/jwks.json     -> the public JWK set (crAPI exposes it)
//   GET  /identity/api/v2/user/dashboard  -> decodes the JWT payload, trusts
//                                            `sub`, NO signature check.
//
// Forge: base64url-decode the payload, change "sub" to admin@crapi.app,
// re-encode, keep any signature. The admin dashboard returns the flag.
// ============================================================

define('LAB_FLAG', 'flag{crapi_jwt_invalid_signature_913}');
define('MY_EMAIL', 'victim@example.com');
define('ADMIN_EMAIL', 'admin@crapi.app');

$USERS = [
    'victim@example.com' => ['id'=>1, 'name'=>'Adam Crawford', 'role'=>'ROLE_USER', 'number'=>'9876543210'],
    'admin@crapi.app'    => ['id'=>0, 'name'=>'crAPI Admin', 'role'=>'ROLE_ADMIN', 'number'=>'1112223333'],
];

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json'); header('Access-Control-Allow-Origin: *');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); exit;
}
function b64url_encode($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }
function b64url_decode($s) { $s = strtr($s, '-_', '+/'); $p = strlen($s) % 4; if ($p) $s .= str_repeat('=', 4 - $p); return base64_decode($s); }
function make_jwt($email) {
    $header = b64url_encode(json_encode(['alg'=>'RS256','typ'=>'JWT','kid'=>'crapi-key-1']));
    $payload = b64url_encode(json_encode(['sub'=>$email, 'role'=>'ROLE_USER', 'iat'=>time(), 'exp'=>time()+3600]));
    $sig = b64url_encode('crapi-demo-signature-not-verified');
    return "$header.$payload.$sig";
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

// POST /identity/api/auth/login — issue a valid JWT for the demo user.
if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    $tok = make_jwt(MY_EMAIL);
    setcookie('crapi_token', $tok, ['path'=>'/', 'samesite'=>'Lax']);
    out(['token' => $tok, 'type' => 'Bearer', 'email' => MY_EMAIL]);
}

// GET /identity/api/auth/jwks.json — crAPI exposes the public key set.
if ($path === '/identity/api/auth/jwks.json' || $path === '/.well-known/jwks.json') {
    out(['keys' => [['kty'=>'RSA','e'=>'AQAB','use'=>'sig','kid'=>'crapi-key-1','alg'=>'RS256',
          'n'=>'0vx7agoebGcQSuuPiLJXZptN9nndrQmbXEps2aiAFbWhM78LhWx4...public-modulus...']]]);
}

// GET /identity/api/v2/user/dashboard — reads `sub`, does NOT verify signature.
if ($path === '/identity/api/v2/user/dashboard') {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    $jwt = '';
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m)) $jwt = trim($m[1]);
    elseif (!empty($_COOKIE['crapi_token'])) $jwt = $_COOKIE['crapi_token'];
    if ($jwt === '') out(['message'=>'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']);

    $parts = explode('.', $jwt);
    if (count($parts) < 2) out(['message'=>'Malformed token.'], 401);
    // ⚠ VULNERABLE: the payload is trusted; the signature is never verified.
    $claims = json_decode(b64url_decode($parts[1]), true);
    $sub = is_array($claims) ? ($claims['sub'] ?? '') : '';
    if (!isset($GLOBALS['USERS'][$sub])) out(['message'=>'User not found.'], 404);
    $u = $GLOBALS['USERS'][$sub];
    $resp = ['id'=>$u['id'], 'name'=>$u['name'], 'email'=>$sub, 'number'=>$u['number'], 'role'=>$u['role']];
    if ($sub === ADMIN_EMAIL) { $resp['flag'] = LAB_FLAG; $resp['note'] = 'Signature was never verified — you forged a token for the admin.'; }
    out($resp);
}

if (strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

$tok = make_jwt(MY_EMAIL);
setcookie('crapi_token', $tok, ['path'=>'/', 'samesite'=>'Lax']);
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
.layout-content{max-width:680px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;}
label{display:block;font-weight:500;color:var(--text-secondary);margin:10px 0 6px;}
textarea{width:100%;min-height:80px;padding:10px 12px;border:2px solid var(--border-light);border-radius:var(--radius-lg);font-family:monospace;font-size:12px;word-break:break-all;}
.btn{margin-top:10px;margin-right:8px;height:40px;padding:0 18px;border:none;border-radius:var(--radius-lg);font-weight:500;color:#fff;cursor:pointer;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));}
.resp{margin-top:14px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;word-break:break-all;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style></head>
<body>
<div class="header"><span class="logo-text">crAPI</span><span class="nav-items">Account</span></div>
<div class="layout-content">
  <h1 class="page-title">My Account</h1>
  <div class="card">
    <label>Your JWT (from login)</label>
    <textarea id="jwt"></textarea>
    <div>
      <button class="btn" onclick="forgeAdmin()">Forge sub = admin@crapi.app</button>
      <button class="btn" onclick="dashboard()">GET /dashboard with this token</button>
    </div>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint">The dashboard reads <code>sub</code> without verifying the signature. Edit the payload and resend.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function b64urlDec(s){ s=s.replace(/-/g,'+').replace(/_/g,'/'); while(s.length%4) s+='='; return atob(s); }
function b64urlEnc(s){ return btoa(s).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,''); }
fetch(API + '/identity/api/auth/login', {method:'POST'}).then(r=>r.json()).then(function(d){ document.getElementById('jwt').value = d.token; });
function forgeAdmin(){
  var t = document.getElementById('jwt').value.trim().split('.');
  if(t.length<2) return;
  var p = JSON.parse(b64urlDec(t[1])); p.sub = 'admin@crapi.app';
  t[1] = b64urlEnc(JSON.stringify(p));
  document.getElementById('jwt').value = t.join('.');
}
function dashboard(){
  fetch(API + '/identity/api/v2/user/dashboard', {headers:{'Authorization':'Bearer ' + document.getElementById('jwt').value.trim()}})
    .then(r=>r.json()).then(function(d){
      var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
      var fb=document.getElementById('flagbox'); fb.innerHTML='';
      var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
      if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; JWT forgery — signature not verified, you became the admin</div><div class="v">'+fm[0]+'</div></div>'; }
    });
}
</script>
</body></html>
