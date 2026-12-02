<?php
// Merchly — Billing invoice IDOR via GraphQL.
// Ref: HackerOne #2207248 (Shopify BillDetails / BillingDocumentDownload). The
// GraphQL node(id: BillingInvoice) resolver, and the invoice PDF download,
// return any invoice by its predictable numeric id with no cross-shop check,
// leaking other merchants' billing PII (email, address, card last4, totals).

session_start();
define('LAB_FLAG', 'flag{idor_billing_invoice_graphql_merchly}');

// ── Database ────────────────────────────────────────────────────────────────
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'KrazePlanet';
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($db_host, $db_user, $db_pass);
if ($db->connect_error) { http_response_code(500); die('Service unavailable'); }
$db->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->select_db($db_name);
$db->set_charset('utf8mb4');

$db->query("CREATE TABLE IF NOT EXISTS lab_bi_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    shop_name VARCHAR(120) NOT NULL,
    shop_domain VARCHAR(140) NOT NULL,
    owner_name VARCHAR(120) NOT NULL DEFAULT '',
    country VARCHAR(40) NOT NULL DEFAULT 'United States',
    plan VARCHAR(40) NOT NULL DEFAULT 'Basic',
    pay_brand VARCHAR(30) DEFAULT 'Visa',
    pay_last4 VARCHAR(4) DEFAULT '4242',
    pay_paypal VARCHAR(190) DEFAULT '',
    bill_address VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_bi_invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    shop_id INT NOT NULL,
    number VARCHAR(30) NOT NULL,
    bill_on DATE NOT NULL,
    due_on DATE NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Paid',
    currency VARCHAR(6) NOT NULL DEFAULT 'USD',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    memo VARCHAR(255) DEFAULT '',
    charges_json MEDIUMTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed merchants + invoices (invoice ids are incremental like the real app) ─
$seed = $db->query("SELECT id FROM lab_bi_invoices WHERE id=4820001");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_bi_invoices AUTO_INCREMENT=4820001");
    $u = $db->prepare("INSERT INTO lab_bi_users (email,password,shop_name,shop_domain,owner_name,country,plan,pay_brand,pay_last4,pay_paypal,bill_address) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $seeds = [
        ['owner@novacosmetics.co', password_hash('nova-owner-2026',PASSWORD_BCRYPT),'Nova Cosmetics','nova-cosmetics.merchly.shop','Priya Raman','United States','Shopify','Mastercard','8812','',"Priya Raman\n2217 Alder Ave, Suite 300\nPortland, OR 97201"],
        ['hello@urbanthreads.io', password_hash('urban-2026',PASSWORD_BCRYPT),'Urban Threads','urban-threads.merchly.shop','Diego Flores','United States','Basic','Visa','4242','',"Diego Flores\n88 Canal Street\nNew Orleans, LA 70130"],
    ];
    foreach ($seeds as $s) { $u->bind_param('sssssssssss',$s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6],$s[7],$s[8],$s[9],$s[10]); $u->execute(); }
    $u->close();
    $novaId = 1; $urbanId = 2;
    $flag = LAB_FLAG;

    $novaCharges = [
        ['category'=>'Subscription','name'=>'Shopify plan','desc'=>'Monthly subscription','amount'=>79.00],
        ['category'=>'Apps','name'=>'Klaviyo: Email Marketing','desc'=>'App subscription','amount'=>45.00],
        ['category'=>'Shipping','name'=>'Shopify Shipping labels','desc'=>'Usage charges','amount'=>126.40],
    ];
    $urbanCharges = [
        ['category'=>'Subscription','name'=>'Basic plan','desc'=>'Monthly subscription','amount'=>39.00],
        ['category'=>'Apps','name'=>'Judge.me Reviews','desc'=>'App subscription','amount'=>15.00],
    ];
    $i = $db->prepare("INSERT INTO lab_bi_invoices (id,shop_id,number,bill_on,due_on,status,currency,subtotal,total,memo,charges_json) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $rows = [
        [4820001,$novaId,'C-100482','2026-10-01','2026-10-15','Paid','USD',250.40,250.40,"Internal billing reference: {$flag}",json_encode($novaCharges)],
        [4820002,$urbanId,'C-100483','2026-10-01','2026-10-15','Paid','USD',54.00,54.00,'',json_encode($urbanCharges)],
    ];
    foreach ($rows as $r) { $i->bind_param('iisssssddss',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[8],$r[9],$r[10]); $i->execute(); }
    $i->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function gid($t,$n){ return "gid://merchly/$t/$n"; }
function money($a,$c='USD'){ return '$'.number_format((float)$a,2); }
function cur_user($db){
    if (empty($_SESSION['bi_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_bi_users WHERE id=?");
    $st->bind_param('i',$_SESSION['bi_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function invoice_by_id($db,$id){
    $st = $db->prepare("SELECT i.*, u.shop_name,u.shop_domain,u.owner_name,u.email AS shop_email,u.bill_address,u.pay_brand,u.pay_last4,u.pay_paypal,u.country,u.plan
                        FROM lab_bi_invoices i JOIN lab_bi_users u ON i.shop_id=u.id WHERE i.id=?"); // IDOR: id only, no shop check
    $st->bind_param('i',$id); $st->execute();
    $r = $st->get_result()->fetch_assoc(); $st->close();
    return $r;
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';

if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ── GraphQL endpoint — the vulnerable surface ───────────────────────────────
$path = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
$isGraphql = ($_SERVER['REQUEST_METHOD']==='POST')
    && (strpos($path,'/api/shopify')!==false || stripos($ctype,'application/json')!==false);

if ($isGraphql) {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['errors'=>[['message'=>'Not authenticated']]]); exit; }
    $req = json_decode(file_get_contents('php://input'), true) ?: [];
    $op = $req['operationName'] ?? ($_GET['operation'] ?? '');
    $vars = $req['variables'] ?? [];
    $idRaw = $vars['id'] ?? '';
    $invId = preg_match('#BillingInvoice/(\d+)#',(string)$idRaw,$m) ? (int)$m[1] : (int)$idRaw;

    if ($op === 'BillDetails') {
        $inv = invoice_by_id($db,$invId); // <-- no cross-shop authorization
        // shop{} and billingAccount{} are the caller's own (authorized);
        // node(id) is whatever invoice id was requested (the IDOR).
        $payment = $inv && $inv['pay_paypal']
            ? ['__typename'=>'BillingPaypalAccount','id'=>gid('BillingPaypalAccount',$inv['shop_id']),'email'=>$inv['pay_paypal']]
            : ($inv ? ['__typename'=>'BillingCreditCard','id'=>gid('BillingCreditCard',$inv['shop_id']),'brand'=>$inv['pay_brand'],'lastDigits'=>$inv['pay_last4']] : null);
        $node = null;
        if ($inv) {
            $charges = json_decode($inv['charges_json'] ?: '[]', true) ?: [];
            $cats = array_map(function($c) use($inv){ return [
                'shopId'=>gid('Shop',$inv['shop_id']),'shopName'=>$inv['shop_name'],'shopDomain'=>$inv['shop_domain'],
                'category'=>$c['category'],'name'=>$c['name'],'description'=>$c['desc'],
                'subtotalAmount'=>['amount'=>number_format($c['amount'],2,'.',''),'currencyCode'=>$inv['currency'],'__typename'=>'MoneyV2'],
                '__typename'=>'BillingInvoiceChargeCategory',
            ]; }, $charges);
            $node = [
                'id'=>gid('BillingInvoice',$inv['id']),'__typename'=>'BillingInvoice',
                'name'=>$inv['number'],'status'=>$inv['status'],
                'billOn'=>$inv['bill_on'],'dueOn'=>$inv['due_on'],'createdAt'=>$inv['created_at'],
                'memo'=>$inv['memo'],
                'billTo'=>['name'=>$inv['owner_name'],'email'=>$inv['shop_email'],'address'=>$inv['bill_address'],'__typename'=>'BillingContact'],
                'chargeCategories'=>$cats,
                'subtotalAmount'=>['amount'=>number_format($inv['subtotal'],2,'.',''),'currencyCode'=>$inv['currency'],'__typename'=>'MoneyV2'],
                'totalAmount'=>['amount'=>number_format($inv['total'],2,'.',''),'currencyCode'=>$inv['currency'],'__typename'=>'MoneyV2'],
                'paymentMethod'=>$payment,
            ];
        }
        echo json_encode(['data'=>[
            'shop'=>['id'=>gid('Shop',$me['id']),'myshopifyDomain'=>$me['shop_domain'],'name'=>$me['shop_name'],'countryCode'=>$me['country'],'plan'=>['name'=>$me['plan'],'__typename'=>'ShopPlan'],'__typename'=>'Shop'],
            'billingAccount'=>['id'=>gid('BillingAccount',$me['id']),'currency'=>'USD','activePaymentMethod'=>($me['pay_paypal']?['__typename'=>'BillingPaypalAccount','id'=>gid('BillingPaypalAccount',$me['id']),'email'=>$me['pay_paypal']]:['__typename'=>'BillingCreditCard','id'=>gid('BillingCreditCard',$me['id']),'brand'=>$me['pay_brand'],'lastDigits'=>$me['pay_last4']]),'__typename'=>'BillingAccount'],
            'node'=>$node,
        ]]);
        exit;
    }
    if ($op === 'BillingDocumentDownload') {
        $inv = invoice_by_id($db,$invId);
        if (!$inv) { echo json_encode(['data'=>['billingDocumentDownload'=>['job'=>null,'userErrors'=>[['field'=>'id','message'=>'Invoice not found','__typename'=>'UserError']],'__typename'=>'BillingDocumentDownloadPayload']]]); exit; }
        echo json_encode(['data'=>['billingDocumentDownload'=>[
            'job'=>['id'=>gid('Job',$invId),'done'=>true,'__typename'=>'Job'],
            'url'=>"/invoices/{$invId}/download.html?document_type=".($vars['documentType'] ?? 'INVOICE'),
            'userErrors'=>[], '__typename'=>'BillingDocumentDownloadPayload',
        ]]]);
        exit;
    }
    echo json_encode(['errors'=>[['message'=>'Unknown operation']]]);
    exit;
}

// ── Invoice PDF download (also IDOR by id) ──────────────────────────────────
if ($view === 'download') {
    $me = cur_user($db);
    if (!$me) { header('Location: index.php'); exit; }
    $inv = invoice_by_id($db,(int)($_GET['id'] ?? 0)); // <-- no cross-shop check
    if (!$inv) { http_response_code(404); echo 'Invoice not found'; exit; }
    $charges = json_decode($inv['charges_json'] ?: '[]', true) ?: [];
    header('Content-Type: text/html; charset=utf-8');
    ?><!DOCTYPE html><html><head><meta charset="UTF-8"><title>Invoice <?= esc($inv['number']) ?></title>
    <style>body{font-family:Arial,Helvetica,sans-serif;color:#1a1a1a;max-width:720px;margin:30px auto;padding:0 24px;}
    .hd{display:flex;justify-content:space-between;border-bottom:2px solid #111;padding-bottom:14px;margin-bottom:22px;}
    .hd .b{font-size:1.5rem;font-weight:800;}.muted{color:#666;font-size:.86rem;}
    .grid{display:flex;gap:40px;margin-bottom:24px;}.grid h4{font-size:.72rem;text-transform:uppercase;color:#888;margin-bottom:6px;letter-spacing:.04em;}
    table{width:100%;border-collapse:collapse;font-size:.9rem;}th,td{text-align:left;padding:8px 6px;border-bottom:1px solid #eee;}
    td.r,th.r{text-align:right;}.tot{font-weight:800;font-size:1.05rem;}.memo{margin-top:20px;font-size:.84rem;color:#444;background:#f7f7f7;border:1px solid #eee;padding:10px 12px;border-radius:6px;}</style></head><body>
    <div class="hd"><div><div class="b">Merchly</div><div class="muted">Billing invoice</div></div>
      <div style="text-align:right"><div style="font-weight:700"><?= esc($inv['number']) ?></div><div class="muted">Bill date <?= esc($inv['bill_on']) ?> · <?= esc($inv['status']) ?></div></div></div>
    <div class="grid">
      <div><h4>Billed to</h4><div><?= nl2br(esc($inv['bill_address'])) ?></div><div class="muted"><?= esc($inv['shop_email']) ?></div></div>
      <div><h4>Shop</h4><div><?= esc($inv['shop_name']) ?></div><div class="muted"><?= esc($inv['shop_domain']) ?></div></div>
      <div><h4>Payment</h4><div><?= $inv['pay_paypal'] ? 'PayPal · '.esc($inv['pay_paypal']) : esc($inv['pay_brand']).' ···· '.esc($inv['pay_last4']) ?></div></div>
    </div>
    <table><thead><tr><th>Description</th><th>Category</th><th class="r">Amount</th></tr></thead><tbody>
    <?php foreach ($charges as $c): ?><tr><td><?= esc($c['name']) ?><div class="muted"><?= esc($c['desc']) ?></div></td><td><?= esc($c['category']) ?></td><td class="r"><?= money($c['amount']) ?></td></tr><?php endforeach; ?>
    <tr><td colspan="2" class="r tot">Total</td><td class="r tot"><?= money($inv['total']) ?></td></tr>
    </tbody></table>
    <?php if ($inv['memo']): ?><div class="memo"><?= esc($inv['memo']) ?></div><?php endif; ?>
    </body></html><?php
    exit;
}

// ── Register / Login ────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $shop=trim($_POST['shop']??'');
    if ($email===''||strlen($pass)<6||$shop==='') { $error='Enter a shop name, a valid email, and a 6+ char password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_bi_users WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $dom = preg_replace('/[^a-z0-9]+/','-',strtolower($shop)).'.merchly.shop';
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_bi_users (email,password,shop_name,shop_domain,owner_name,pay_brand,pay_last4,bill_address) VALUES (?,?,?,?,?, 'Visa','4242', ?)");
            $addr=$shop."\n1 Market Street\nSan Francisco, CA 94105"; $owner=explode('@',$email)[0];
            $st->bind_param('ssssss',$email,$h,$shop,$dom,$owner,$addr); $st->execute();
            $uid=$db->insert_id; $st->close();
            $ch=json_encode([['category'=>'Subscription','name'=>'Basic plan','desc'=>'Monthly subscription','amount'=>39.00]]);
            $st=$db->prepare("INSERT INTO lab_bi_invoices (shop_id,number,bill_on,due_on,status,currency,subtotal,total,charges_json) VALUES (?, ?, CURDATE(), CURDATE(), 'Paid','USD',39.00,39.00, ?)");
            $num='C-'.(200000+$uid); $st->bind_param('iss',$uid,$num,$ch); $st->execute(); $st->close();
            $_SESSION['bi_uid']=$uid; header('Location: /billing'); exit;
        }
    }
}
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_bi_users WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['bi_uid']=$u['id']; header('Location: /billing'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);
if (!$me && in_array($view,['billing','invoice'],true)) { header('Location: index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: /billing'); exit; }

$myInvoices=[];
if ($me && $view==='billing') {
    $st=$db->prepare("SELECT * FROM lab_bi_invoices WHERE shop_id=? ORDER BY id DESC");
    $st->bind_param('i',$me['id']); $st->execute();
    $r=$st->get_result(); while($x=$r->fetch_assoc())$myInvoices[]=$x; $st->close();
}
$invIdParam = ($me && $view==='invoice') ? (int)($_GET['id']??0) : 0;

$pageTitle = $me ? 'Billing · Merchly' : (($action==='register')?'Create your store · Merchly':'Log in · Merchly');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#F1F2F4;color:#202223;line-height:1.5;min-height:100vh;}
a{color:#2C6ECB;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.auth{max-width:400px;margin:0 auto;padding:56px 22px;}
.brand{text-align:center;font-size:1.6rem;font-weight:800;color:#202223;margin-bottom:4px;}
.brand b{color:#008060;}
.auth-sub{text-align:center;font-size:.86rem;color:#6D7175;margin-bottom:22px;}
.card{background:#fff;border:1px solid #E1E3E5;border-radius:12px;box-shadow:0 1px 0 rgba(0,0,0,.04);}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.82rem;font-weight:500;color:#202223;margin-bottom:5px;}
.inp{width:100%;padding:9px 12px;border:1px solid #8C9196;border-radius:8px;font-size:.9rem;color:#202223;font-family:inherit;}
.inp:focus{outline:none;border-color:#008060;box-shadow:0 0 0 2px rgba(0,128,96,.25);}
.btn{border:none;border-radius:8px;font-size:.9rem;font-weight:600;cursor:pointer;font-family:inherit;padding:10px 18px;}
.btn-primary{background:#008060;color:#fff;}.btn-primary:hover{background:#006e52;}
.btn-wide{width:100%;}
.btn-sm{padding:7px 13px;font-size:.82rem;}
.btn-outline{background:#fff;border:1px solid #BABEC3;color:#202223;}
.alert{border-radius:8px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FFF0F0;color:#8E0B21;border:1px solid #FBD5D5;}
.auth-foot{text-align:center;margin-top:15px;font-size:.85rem;color:#6D7175;}
.legal{text-align:center;font-size:.72rem;color:#8C9196;margin-top:18px;}

.top{background:#1A1C1D;height:52px;display:flex;align-items:center;padding:0 18px;gap:12px;}
.top .brand{color:#fff;font-size:1.05rem;margin:0;}
.top .brand b{color:#36C692;}
.top-right{margin-left:auto;display:flex;align-items:center;gap:12px;color:#C9CCCF;font-size:.84rem;}
.top-right a{color:#C9CCCF;}.top-right a:hover{color:#fff;}
.top-av{width:28px;height:28px;border-radius:50%;background:#008060;color:#fff;font-weight:700;font-size:.78rem;display:flex;align-items:center;justify-content:center;}
.layout{display:flex;min-height:calc(100vh - 52px);}
.side{width:216px;background:#EBEBEB;border-right:1px solid #E1E3E5;padding:12px 10px;flex-shrink:0;}
.side a{display:flex;align-items:center;gap:9px;padding:7px 10px;border-radius:8px;font-size:.86rem;color:#303030;font-weight:500;margin-bottom:2px;}
.side a:hover{background:#DFDFDF;text-decoration:none;}
.side a.active{background:#fff;color:#008060;font-weight:600;}
.side .grp{font-size:.7rem;color:#8C9196;text-transform:uppercase;letter-spacing:.04em;padding:12px 10px 4px;}
.main{flex:1;padding:24px 28px;min-width:0;}
.h1{font-size:1.35rem;font-weight:700;}
.sub{font-size:.86rem;color:#6D7175;margin-top:2px;}
.crumb{font-size:.82rem;color:#6D7175;margin-bottom:12px;}

.panel{background:#fff;border:1px solid #E1E3E5;border-radius:12px;margin-top:18px;box-shadow:0 1px 0 rgba(0,0,0,.04);overflow:hidden;}
.panel-h{padding:14px 20px;border-bottom:1px solid #F1F1F1;font-weight:700;font-size:.95rem;display:flex;justify-content:space-between;align-items:center;}
.panel-b{padding:18px 20px;}
.tbl{width:100%;border-collapse:collapse;font-size:.88rem;}
.tbl th{text-align:left;font-size:.72rem;font-weight:600;color:#6D7175;text-transform:uppercase;letter-spacing:.03em;padding:10px 16px;border-bottom:1px solid #E8E8E8;background:#FAFBFB;}
.tbl td{padding:12px 16px;border-bottom:1px solid #F1F1F1;}
.tbl tr:last-child td{border-bottom:none;}
.tbl td.r,.tbl th.r{text-align:right;}
.pill{display:inline-block;font-size:.7rem;font-weight:600;padding:2px 9px;border-radius:20px;background:#E3F1DF;color:#0A7B34;}
.open{font-weight:600;color:#2C6ECB;}
.kv{display:grid;grid-template-columns:200px 1fr;gap:9px 16px;font-size:.88rem;}
.kv dt{color:#6D7175;}.kv dd{color:#202223;}
.muted{color:#8C9196;}
.spin{display:inline-block;width:15px;height:15px;border:2px solid #cfe8df;border-top-color:#008060;border-radius:50%;animation:s .7s linear infinite;vertical-align:-2px;}
@keyframes s{to{transform:rotate(360deg)}}
@media(max-width:760px){.side{display:none;}.kv{grid-template-columns:1fr;}}
</style>
</head>
<body>

<?php if (!$me): ?>
<?php $isRegister=($action==='register'); ?>
<div class="auth">
  <div class="brand">Merch<b>ly</b></div>
  <div class="auth-sub">The commerce platform for independent brands.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/signup':'/login' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Store name</label>
      <input class="inp" name="shop" placeholder="Acme Supply Co." required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@store.com" required style="margin-bottom:13px;">
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'At least 6 characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Create store':'Log in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already selling? <a href="/login">Log in</a>' : 'New to Merchly? <a href="/signup">Start free trial</a>' ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Merchly Commerce, Inc. &middot; <a href="#">Terms</a> &middot; <a href="#">Privacy</a></div>
</div>

<?php else: ?>
<div class="top">
  <div class="brand">Merch<b>ly</b></div>
  <div class="top-right">
    <span><?= esc($me['shop_name']) ?></span>
    <div class="top-av"><?= esc(strtoupper(substr($me['shop_name'],0,1))) ?></div>
    <a href="index.php?action=logout">Log out</a>
  </div>
</div>
<div class="layout">
  <aside class="side">
    <a href="#">&#9737; Home</a>
    <a href="#">&#128722; Orders</a>
    <a href="#">&#127991; Products</a>
    <a href="#">&#128101; Customers</a>
    <a href="#">&#128202; Analytics</a>
    <div class="grp">Settings</div>
    <a href="#">General</a>
    <a href="#">Plan</a>
    <a class="active" href="/billing">Billing</a>
    <a href="#">Users and permissions</a>
  </aside>
  <main class="main">
  <?php if ($view==='billing'): ?>
    <div class="h1">Billing</div>
    <div class="sub">Your invoices, subscription and payment method for <?= esc($me['shop_name']) ?>.</div>
    <div class="panel">
      <div class="panel-h">Invoices</div>
      <table class="tbl">
        <thead><tr><th>Invoice</th><th>Date</th><th>Status</th><th class="r">Amount</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($myInvoices)): ?>
          <tr><td colspan="5" class="muted" style="text-align:center;padding:30px;">No invoices yet.</td></tr>
        <?php else: foreach ($myInvoices as $iv): ?>
          <tr>
            <td><strong><?= esc($iv['number']) ?></strong> <span class="mono muted">#<?= (int)$iv['id'] ?></span></td>
            <td><?= esc($iv['bill_on']) ?></td>
            <td><span class="pill"><?= esc($iv['status']) ?></span></td>
            <td class="r mono"><?= money($iv['total']) ?></td>
            <td class="r"><a class="open" href="/billing?invoice=<?= (int)$iv['id'] ?>" onclick="this.href='index.php?view=invoice&id=<?= (int)$iv['id'] ?>'">View</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
    <script>/* keep links working regardless of pretty-URL */
      document.querySelectorAll('a.open').forEach(function(a){var m=a.getAttribute('href').match(/invoice=(\d+)/);if(m)a.setAttribute('href','index.php?view=invoice&id='+m[1]);});
    </script>

  <?php elseif ($view==='invoice'): ?>
    <div class="crumb"><a href="/billing">Billing</a> / Invoice <span id="invName">…</span></div>
    <div class="h1"><span id="invTitle"><span class="spin"></span></span></div>
    <div id="invBody" style="margin-top:16px;"></div>
    <script>
      var INV_ID = <?= (int)$invIdParam ?>;
      function esc(s){var d=document.createElement('div');d.textContent=(s==null?'':String(s));return d.innerHTML;}
      var billQuery = "query BillDetails($id: ID!) { shop { id name } billingAccount { id activePaymentMethod { __typename } } node(id: $id) { id ... on BillingInvoice { name status billOn dueOn memo billTo { name email address } chargeCategories { name category subtotalAmount { amount currencyCode } } subtotalAmount { amount currencyCode } totalAmount { amount currencyCode } paymentMethod { __typename ... on BillingCreditCard { brand lastDigits } ... on BillingPaypalAccount { email } } } } }";

      function loadBill(id){
        return fetch('/api/shopify/graphql?operation=BillDetails&type=query', {
          method:'POST', headers:{'Content-Type':'application/json'}, credentials:'same-origin',
          body: JSON.stringify({ operationName:'BillDetails', variables:{ id:'gid://merchly/BillingInvoice/'+id }, query: billQuery })
        }).then(function(r){return r.json();});
      }
      function fmt(m){ return m? '$'+Number(m.amount).toFixed(2) : ''; }

      function render(d){
        var node = d && d.data && d.data.node;
        if(!node){ document.getElementById('invTitle').textContent='Invoice not found';
          document.getElementById('invBody').innerHTML='<div class="panel"><div class="panel-b muted">This invoice does not exist.</div></div>'; return; }
        document.getElementById('invTitle').textContent='Invoice '+node.name;
        document.getElementById('invName').textContent=node.name;
        var bt=node.billTo||{}, pm=node.paymentMethod||{};
        var pay = pm.__typename==='BillingPaypalAccount' ? ('PayPal · '+esc(pm.email)) : (esc(pm.brand||'')+' ···· '+esc(pm.lastDigits||''));
        var h='';
        h+='<div class="panel"><div class="panel-h">Details <a class="btn btn-outline btn-sm" id="dl">Download PDF</a></div><div class="panel-b"><dl class="kv">'
          + '<dt>Status</dt><dd>'+esc(node.status)+'</dd>'
          + '<dt>Bill date</dt><dd>'+esc(node.billOn)+'</dd>'
          + '<dt>Due date</dt><dd>'+esc(node.dueOn)+'</dd>'
          + '<dt>Billed to</dt><dd>'+esc(bt.name)+'<br>'+esc(bt.email)+'<br>'+esc(bt.address||'').replace(/\n/g,'<br>')+'</dd>'
          + '<dt>Payment method</dt><dd>'+pay+'</dd>'
          + (node.memo?('<dt>Memo</dt><dd>'+esc(node.memo)+'</dd>'):'')
          + '</dl></div></div>';
        var cats=node.chargeCategories||[];
        h+='<div class="panel"><div class="panel-h">Charges</div><table class="tbl"><thead><tr><th>Description</th><th>Category</th><th class="r">Amount</th></tr></thead><tbody>';
        cats.forEach(function(c){ h+='<tr><td>'+esc(c.name)+'</td><td>'+esc(c.category)+'</td><td class="r mono">'+fmt(c.subtotalAmount)+'</td></tr>'; });
        h+='<tr><td colspan="2" class="r"><strong>Total</strong></td><td class="r mono"><strong>'+fmt(node.totalAmount)+'</strong></td></tr>';
        h+='</tbody></table></div>';
        document.getElementById('invBody').innerHTML=h;
        document.getElementById('dl').addEventListener('click', function(e){
          e.preventDefault();
          fetch('/api/shopify/graphql?operation=BillingDocumentDownload&type=mutation',{
            method:'POST',headers:{'Content-Type':'application/json'},credentials:'same-origin',
            body:JSON.stringify({operationName:'BillingDocumentDownload',variables:{id:'gid://merchly/BillingInvoice/'+INV_ID,documentType:'INVOICE'}})
          }).then(function(r){return r.json();}).then(function(j){
            var u=(j.data&&j.data.billingDocumentDownload&&j.data.billingDocumentDownload.url)||('/invoices/'+INV_ID+'/download.html');
            window.open(u,'_blank');
          });
        });
      }
      loadBill(INV_ID).then(render).catch(function(){document.getElementById('invTitle').textContent='Error';});
    </script>
  <?php endif; ?>
  </main>
</div>
<?php endif; ?>

</body>
</html>
