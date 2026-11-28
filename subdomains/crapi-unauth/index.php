<?php
// ============================================================
// Lab 912 — crAPI port — Unauthenticated Access (Challenge 14)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (workshop/crapi/shop/views.py OrderControlView):
//   The POST/PUT handlers carry @jwt_auth_required, but the GET handler does NOT:
//     def get(self, request, order_id=None, user=None):
//   So GET /workshop/api/shop/orders/{order_id} needs NO token — any
//   unauthenticated caller can read any order (customer name, email, product).
//
// Orders are static. Find the endpoint missing auth, enumerate order ids.
// The internal/VIP order carries the flag.
// ============================================================

define('LAB_FLAG', 'flag{crapi_unauthenticated_order_access_912}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');

$ORDERS = [
    1 => ['id'=>1, 'user'=>['email'=>'victim@example.com','number'=>'9876543210'], 'product'=>['id'=>1,'name'=>'Seat','price'=>'10.00'], 'quantity'=>1, 'status'=>'delivered'],
    2 => ['id'=>2, 'user'=>['email'=>'pamela.v@crapi.app','number'=>'4155550192'], 'product'=>['id'=>4,'name'=>'Tire','price'=>'200.00'], 'quantity'=>2, 'status'=>'delivered'],
    3 => ['id'=>3, 'user'=>['email'=>'it-internal@crapi.app','number'=>'0000000000'], 'product'=>['id'=>99,'name'=>'Internal Fleet Package','price'=>'0.00'], 'quantity'=>1, 'status'=>'delivered', 'note'=>'Internal order — ' . LAB_FLAG],
];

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

// GET /workshop/api/shop/orders/all  — requires auth (for contrast).
if ($path === '/workshop/api/shop/orders/all') {
    if (!auth_ok()) out(['message'=>'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']);
    $mine = array_values(array_filter($GLOBALS['ORDERS'], fn($o)=>$o['user']['email']==='victim@example.com'));
    out(['orders'=>$mine]);
}

// GET /workshop/api/shop/orders/{order_id}  — NO auth required (the bug).
if (preg_match('#^/workshop/api/shop/orders/(\d+)$#', $path, $m)) {
    if ($method !== 'GET') out(['message'=>'Method not allowed'], 405);
    // ⚠ VULNERABLE: no auth check at all on this GET handler.
    $oid = (int)$m[1];
    $o = $GLOBALS['ORDERS'][$oid] ?? null;
    if (!$o) out(['message'=>'Order matching query does not exist.'], 404);
    out(['order'=>$o, 'payment'=>[]]);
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
label{display:block;font-weight:500;color:var(--text-secondary);margin:4px 0 6px;}
input{width:120px;padding:9px;border:2px solid var(--border-light);border-radius:var(--radius-lg);}
.btn{margin-left:10px;height:40px;padding:0 18px;border:none;border-radius:var(--radius-lg);font-weight:500;color:#fff;cursor:pointer;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));}
.resp{margin-top:16px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style></head>
<body>
<div class="header"><span class="logo-text">crAPI</span><span class="nav-items">Orders</span></div>
<div class="layout-content">
  <h1 class="page-title">View Order</h1>
  <div class="card">
    <label>Order id</label>
    <input id="oid" value="3"><button class="btn" onclick="view(document.getElementById('oid').value)">Get order</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint"><code>GET /workshop/api/shop/orders/{id}</code> has no auth check — try it with no token, enumerate ids.</div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function view(id){
  fetch(API + '/workshop/api/shop/orders/' + encodeURIComponent(id)).then(r=>r.json()).then(function(d){
    var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
    var fb=document.getElementById('flagbox'); fb.innerHTML='';
    var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
    if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; Unauthenticated Access — read another user\'s order with no token</div><div class="v">'+fm[0]+'</div></div>'; }
  });
}
</script>
</body></html>
