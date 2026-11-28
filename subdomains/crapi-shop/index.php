<?php
// ============================================================
// Lab 903 — crAPI port — Mass Assignment (Challenges 8 & 9)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (workshop/crapi/shop/views.py OrderControlView.post):
//   POST /workshop/api/shop/orders  { "product_id": N, "quantity": N }
//   -> available_credit -= price * quantity
// The quantity is an IntegerField with NO sign/min validation, so a NEGATIVE
// quantity SUBTRACTS a negative amount and INCREASES your balance (crAPI Ch8:
// get an item free; Ch9: increase balance by $1000+).
//
// Credit + orders are kept per browser session so each student is isolated.
// GET  /workshop/api/shop/products          -> products + credit
// POST /workshop/api/shop/orders            -> place order (the bug)
// GET  /workshop/api/shop/orders/all        -> your orders
// ============================================================

session_start();
define('LAB_FLAG', 'flag{crapi_mass_assignment_order_qty_903}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_EMAIL', 'victim@example.com');
define('START_CREDIT', 100.0);

$PRODUCTS = [
    1 => ['id'=>1, 'name'=>'Seat',  'price'=>10.00,  'image_url'=>'/images/seat.png'],
    2 => ['id'=>2, 'name'=>'Wiper', 'price'=>5.00,   'image_url'=>'/images/wiper.png'],
    3 => ['id'=>3, 'name'=>'Rim',   'price'=>120.00, 'image_url'=>'/images/rim.png'],
    4 => ['id'=>4, 'name'=>'Tire',  'price'=>200.00, 'image_url'=>'/images/tire.png'],
];
if (!isset($_SESSION['lab903_credit'])) $_SESSION['lab903_credit'] = START_CREDIT;
if (!isset($_SESSION['lab903_orders'])) $_SESSION['lab903_orders'] = [];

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

// GET /workshop/api/shop/products
if ($path === '/workshop/api/shop/products') {
    need_auth();
    out(['products'=>array_values($GLOBALS['PRODUCTS']), 'credit'=>(float)$_SESSION['lab903_credit'],
         'next_offset'=>null, 'previous_offset'=>null, 'count'=>count($GLOBALS['PRODUCTS'])]);
}

// GET /workshop/api/shop/orders/all
if ($path === '/workshop/api/shop/orders/all') {
    need_auth();
    out(['orders'=>array_reverse($_SESSION['lab903_orders']), 'next_offset'=>null, 'previous_offset'=>null, 'count'=>count($_SESSION['lab903_orders'])]);
}

// POST /workshop/api/shop/orders
if ($path === '/workshop/api/shop/orders') {
    need_auth();
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    if (!isset($in['product_id']) || !isset($in['quantity']) || !is_numeric($in['product_id']) || !is_numeric($in['quantity'])) {
        out(['product_id'=>['This field is required.'], 'quantity'=>['This field is required.']], 400);
    }
    $pid = (int)$in['product_id']; $qty = (int)$in['quantity'];
    $prod = $GLOBALS['PRODUCTS'][$pid] ?? null;
    if (!$prod) out(['message'=>'Product matching query does not exist.'], 404);
    // crAPI check: if available_credit < product.price -> insufficient
    if ($_SESSION['lab903_credit'] < $prod['price']) out(['message'=>'Sorry, you do not have sufficient balance.'], 400);
    // ⚠ VULNERABLE: available_credit -= price * quantity   (quantity can be negative)
    $_SESSION['lab903_credit'] -= (float)($prod['price'] * $qty);
    $order = ['id'=>count($_SESSION['lab903_orders'])+1, 'user'=>['email'=>MY_EMAIL],
              'product'=>$prod, 'quantity'=>$qty, 'status'=>'delivered',
              'transaction_id'=>bin2hex(random_bytes(8)), 'created_on'=>date('c')];
    $_SESSION['lab903_orders'][] = $order;
    $resp = ['id'=>$order['id'], 'message'=>'Order sent successfully.', 'credit'=>(float)$_SESSION['lab903_credit']];
    // Win condition (Ch9): balance increased by $1000+ over the $100 start.
    if ($_SESSION['lab903_credit'] >= START_CREDIT + 1000) {
        $resp['flag'] = LAB_FLAG;
        $resp['note'] = 'Balance increased by $1000+ via negative quantity — mass assignment.';
    }
    out($resp);
}

if (strpos($path, '/workshop/') === 0 || strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

// ── crAPI Shop web UI ───────────────────────────────────────────────────────
setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>crAPI</title>
<style>
:root{--primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;--accent-color:#13c2c2;--accent-hover:#36cfc9;
--text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;--bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;
--border-light:#f0f0f0;--border-color:#d9d9d9;--shadow-light:0 2px 8px rgba(0,0,0,.06);--shadow-medium:0 4px 12px rgba(0,0,0,.1);
--radius-lg:8px;--radius-xl:12px;--font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;}
*{box-sizing:border-box;}
body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);
height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;position:sticky;top:0;z-index:100;}
.logo-text{font-size:20px;font-weight:700;color:#fff;letter-spacing:.5px;}
.nav-left{display:flex;align-items:center;gap:22px;}
.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);font-weight:500;cursor:pointer;}
.nav-items.active{background:rgba(255,255,255,.28);}
.nav-right{display:flex;align-items:center;gap:12px;color:#fff;font-weight:500;}
.credit-pill{background:rgba(255,255,255,.2);border:1px solid rgba(255,255,255,.35);border-radius:20px;padding:6px 14px;font-weight:700;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid rgba(255,255,255,.4);}
.layout-content{max-width:1000px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));
-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:18px;}
.product{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-light);border:1px solid var(--border-light);overflow:hidden;position:relative;}
.product::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--primary-color),var(--accent-color));}
.product .img{height:120px;background:linear-gradient(135deg,#e6f7ff,#f9f0ff);display:flex;align-items:center;justify-content:center;font-size:40px;}
.product .body{padding:16px;}
.product .nm{font-weight:600;font-size:16px;}
.product .pr{color:var(--primary-color);font-weight:700;font-size:18px;margin:6px 0 12px;}
.product .row{display:flex;gap:8px;}
.product .row input{width:70px;padding:8px;border:2px solid var(--border-light);border-radius:8px;font-family:inherit;}
.buy{flex:1;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));color:#fff;border:none;border-radius:8px;padding:8px;font-weight:600;cursor:pointer;}
.buy:hover{filter:brightness(1.05);}
.resp{margin-top:18px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;display:none;}
.flagbox{margin-top:16px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}
.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:14px;}
code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style>
</head>
<body>
<div class="header">
  <div class="nav-left"><span class="logo-text">crAPI</span><span class="nav-items active">Shop</span></div>
  <div class="nav-right"><span class="credit-pill">Credit: $<span id="credit">—</span></span><span>Hi, Adam</span><span class="avatar">A</span></div>
</div>
<div class="layout-content">
  <h1 class="page-title">Shop</h1>
  <div class="grid" id="grid"></div>
  <div class="resp" id="resp"></div>
  <div id="flagbox"></div>
  <div class="hint">Orders are placed via <code>POST /workshop/api/shop/orders</code> with <code>{product_id, quantity}</code>.</div>
</div>
<script>
var API = <?= json_encode($api) ?>;
var ICON = {1:'💺',2:'🧽',3:'⚙️',4:'🛖'};
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}
function loadShop(){
  fetch(API + '/workshop/api/shop/products').then(r=>r.json()).then(function(d){
    document.getElementById('credit').textContent = Number(d.credit).toFixed(2);
    document.getElementById('grid').innerHTML = (d.products||[]).map(function(p){
      return '<div class="product"><div class="img">'+(ICON[p.id]||'📦')+'</div><div class="body">'
        + '<div class="nm">'+esc(p.name)+'</div><div class="pr">$'+Number(p.price).toFixed(2)+'</div>'
        + '<div class="row"><input type="number" id="q'+p.id+'" value="1"><button class="buy" onclick="buy('+p.id+')">Buy</button></div></div></div>';
    }).join('');
  });
}
function buy(pid){
  var qty = parseInt(document.getElementById('q'+pid).value, 10);
  fetch(API + '/workshop/api/shop/orders', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({product_id:pid, quantity:qty})})
    .then(r=>r.json()).then(function(d){
      var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
      if(d.credit!=null) document.getElementById('credit').textContent = Number(d.credit).toFixed(2);
      var fb=document.getElementById('flagbox'); fb.innerHTML='';
      if(d.flag){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; Mass Assignment — negative quantity increased your balance</div><div class="v">'+esc(d.flag)+'</div></div>'; }
    });
}
loadShop();
</script>
</body>
</html>
