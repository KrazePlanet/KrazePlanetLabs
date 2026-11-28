<?php
// ============================================================
// Lab 909 — crAPI port — SQL Injection (Challenge 13)
// Recreated from OWASP crAPI (Apache-2.0). https://github.com/OWASP/crAPI
//
// Exact crAPI logic (workshop/crapi/shop/views.py ApplyCouponView):
//   POST /workshop/api/shop/apply_coupon  { "coupon_code": "...", "amount": N }
//   The "already claimed" check runs a RAW, string-concatenated query:
//     SELECT coupon_code from applied_coupon
//       WHERE user_id = <id> AND coupon_code = '<coupon_code>'
//   coupon_code is concatenated unescaped -> SQL injection. If the query
//   returns a row, crAPI replies "<row[0]> coupon already applied", so a UNION
//   injection reflects arbitrary data back to you. (On error it returns the DB
//   error message -> error-based SQLi.)
//
// Payload: zzz' UNION SELECT secret FROM lab909_secret-- -
// ============================================================

define('LAB_FLAG', 'flag{crapi_sqli_coupon_909}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_USER_ID', 1);

function db() {
    static $db = null;
    if ($db !== null) return $db;
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USER') ?: 'root',
                      getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    if ($db->connect_error) { out(['message'=>'service unavailable'], 503); }
    $name = getenv('DB_NAME') ?: 'KrazePlanet';
    $db->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db->select_db($name);
    $db->set_charset('utf8mb4');
    $db->query("CREATE TABLE IF NOT EXISTS lab909_applied_coupon (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, coupon_code VARCHAR(255) NOT NULL)");
    $db->query("CREATE TABLE IF NOT EXISTS lab909_coupons (coupon_code VARCHAR(255) PRIMARY KEY, amount INT NOT NULL)");
    $db->query("CREATE TABLE IF NOT EXISTS lab909_secret (id INT PRIMARY KEY, secret VARCHAR(255) NOT NULL)");
    $seeded = $db->query("SELECT 1 FROM lab909_secret WHERE id = 1");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $db->query("INSERT INTO lab909_secret (id, secret) VALUES (1, '$flag')");
        $db->query("INSERT INTO lab909_coupons (coupon_code, amount) VALUES ('TRAC075', 75), ('TEST15', 15)");
        $db->query("INSERT INTO lab909_applied_coupon (user_id, coupon_code) VALUES (1, 'TRAC075')");
    }
    return $db;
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
    out(['token'=>SANDBOX_TOKEN, 'type'=>'Bearer']);
}

// POST /workshop/api/shop/apply_coupon
if ($path === '/workshop/api/shop/apply_coupon') {
    need_auth();
    if ($method !== 'POST') out(['message'=>'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $code = $in['coupon_code'] ?? '';
    $amount = isset($in['amount']) ? (int)$in['amount'] : 0;
    if ($code === '') out(['coupon_code'=>['This field is required.']], 400);

    // ⚠ VULNERABLE (SQLi): coupon_code concatenated raw into the query.
    $sql = "SELECT coupon_code from lab909_applied_coupon WHERE user_id = " . MY_USER_ID
         . " AND coupon_code = '" . $code . "'";
    $res = db()->query($sql);
    if ($res === false) {
        // crAPI returns the DB error -> error-based SQLi feedback.
        out(['message' => db()->error], 500);
    }
    $row = $res->fetch_row();
    if ($row) {
        out(['message' => $row[0] . ' coupon already applied'], 400);
    }

    // not previously applied -> validate coupon + credit it
    $cst = db()->prepare('SELECT amount FROM lab909_coupons WHERE coupon_code = ?');
    $cst->bind_param('s', $code); $cst->execute();
    $crow = $cst->get_result()->fetch_assoc(); $cst->close();
    if (!$crow) out(['message' => 'Coupon not found.'], 400);
    $ins = db()->prepare('INSERT INTO lab909_applied_coupon (user_id, coupon_code) VALUES (?, ?)');
    $uid = MY_USER_ID; $ins->bind_param('is', $uid, $code); $ins->execute(); $ins->close();
    out(['credit' => 100 + (int)$crow['amount'], 'message' => 'Coupon successfully applied']);
}

if (strpos($path, '/workshop/') === 0 || strpos($path, '/identity/') === 0) out(['message'=>'Not found.'], 404);

setcookie('crapi_token', SANDBOX_TOKEN, ['path'=>'/', 'samesite'=>'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>crAPI</title>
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
.layout-content{max-width:680px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));-webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;}
label{display:block;font-weight:500;color:var(--text-secondary);margin:4px 0 6px;}
input{width:100%;padding:10px 12px;border:2px solid var(--border-light);border-radius:var(--radius-lg);font-family:inherit;font-size:14px;}
.btn{margin-top:16px;height:44px;padding:0 24px;border:none;border-radius:var(--radius-lg);font-weight:500;font-size:15px;color:#fff;cursor:pointer;background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));}
.resp{margin-top:16px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:8px;padding:12px 14px;font-family:monospace;font-size:13px;white-space:pre-wrap;word-break:break-word;display:none;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:12px;}code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style>
</head>
<body>
<div class="header"><div class="nav-left"><span class="logo-text">crAPI</span><span class="nav-items">Apply Coupon</span></div>
<div class="nav-right"><span>Hi, Adam</span><span class="avatar">A</span></div></div>
<div class="layout-content">
  <h1 class="page-title">Apply Coupon</h1>
  <div class="card">
    <label>Coupon code</label>
    <input id="code" value="TRAC075">
    <button class="btn" onclick="apply()">Apply Coupon</button>
    <div class="resp" id="resp"></div>
    <div id="flagbox"></div>
    <div class="hint"><code>POST /workshop/api/shop/apply_coupon</code>. Try: <code>zzz' UNION SELECT secret FROM lab909_secret-- -</code></div>
  </div>
</div>
<script>
var API = <?= json_encode($api) ?>;
function apply(){
  fetch(API + '/workshop/api/shop/apply_coupon', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({coupon_code: document.getElementById('code').value, amount: 10})})
    .then(r=>r.json()).then(function(d){
      var box=document.getElementById('resp'); box.style.display='block'; box.textContent = JSON.stringify(d, null, 2);
      var fb=document.getElementById('flagbox'); fb.innerHTML='';
      var fm = JSON.stringify(d).match(/flag\{[^}]+\}/);
      if(fm){ fb.innerHTML='<div class="flagbox"><div class="t">&#9873; SQL injection — you extracted data via the coupon_code parameter</div><div class="v">'+fm[0]+'</div></div>'; }
    });
}
</script>
</body>
</html>
