<?php
// Bastion Store — order-information IDOR.
// Ref: HackerOne #287789 (Bohemia Interactive store). GET /order/<id>?confirmed=true
// returns the order JSON by its numeric id with no ownership check, leaking other
// customers' order data (IP address, items, totals, payment note). Order ids are
// sequential, so an attacker iterates the id to read anyone's order.

session_start();
define('LAB_FLAG', 'flag{idor_view_order_information_bistudio}');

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

$db->query("CREATE TABLE IF NOT EXISTS lab_store_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    name VARCHAR(120) NOT NULL DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_store_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    payment_method_id INT NOT NULL DEFAULT 1,
    transaction_id VARCHAR(40) NOT NULL DEFAULT '',
    order_status_id INT NOT NULL DEFAULT 5,
    currency_code VARCHAR(6) NOT NULL DEFAULT 'EUR',
    currency_symbol VARCHAR(6) NOT NULL DEFAULT '€',
    ip_address VARCHAR(45) NOT NULL DEFAULT '',
    bill_email VARCHAR(190) NOT NULL DEFAULT '',
    bill_name VARCHAR(120) NOT NULL DEFAULT '',
    bill_address VARCHAR(200) NOT NULL DEFAULT '',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
    tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    shipping_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL DEFAULT 0,
    note VARCHAR(255) NOT NULL DEFAULT '',
    items_json MEDIUMTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed customers + orders (ids sequential like the report's 1003xxx) ──────
$seed = $db->query("SELECT id FROM lab_store_users WHERE email='j.vesely@example.cz'");
if ($seed && $seed->num_rows === 0) {
    $flag = LAB_FLAG;
    $u = $db->prepare("INSERT INTO lab_store_users (email,password,name) VALUES (?,?,?)");
    foreach ([
        ['j.vesely@example.cz', password_hash('vesely-2026',PASSWORD_BCRYPT),'Jan Vesely'],
        ['m.novak@example.cz', password_hash('novak-2026',PASSWORD_BCRYPT),'Marek Novak'],
        ['l.turner@example.com', password_hash('turner-2026',PASSWORD_BCRYPT),'Laura Turner'],
    ] as $r) { $u->bind_param('sss',$r[0],$r[1],$r[2]); $u->execute(); }
    $u->close();
    $vesely=1; $novak=2; $turner=3; // fresh table → sequential ids

    $tshirt = function($pid,$name,$sku,$size,$price){ return ['id'=>$pid,'name'=>$name,'sku'=>$sku,'quantity'=>1,'price'=>'0.00','final_price'=>number_format($price,2),'options'=>'{"Size":"'.$size.'"}']; };
    $db->query("ALTER TABLE lab_store_orders AUTO_INCREMENT=1003790");
    // types: id i, user_id i, pm i, txn s, status i, cur s, sym s, ip s, email s,
    //        name s, addr s, subtotal d, tax d, ship d, total d, note s, items s
    $o = $db->prepare("INSERT INTO lab_store_orders (id,user_id,payment_method_id,transaction_id,order_status_id,currency_code,currency_symbol,ip_address,bill_email,bill_name,bill_address,subtotal,tax,shipping_price,total,note,items_json) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $orders = [
        // The target order — the flag is in the internal payment note.
        [1003790,$vesely,1,'9JL06847K29244924',5,'EUR','€','94.218.66.40','j.vesely@example.cz','Jan Vesely','Krizova 12, 150 00 Praha 5, CZ',22.00,4.58,7.40,33.98,"paypal sale-completed received | internal-ref:{$flag}",
            json_encode([$tshirt(1030062,'Bastion Ops Tee','STORE-TEE-OPS-001','L',22.00)])],
        [1003791,$novak,1,'48T66537MM5839600',5,'CZK','Kč','46.167.210.42','m.novak@example.cz','Marek Novak','Nadrazni 5, 702 00 Ostrava, CZ',34.00,7.14,8.00,49.14,'paypal sale-completed received',
            json_encode([$tshirt(1029414,'Bastion Logo Hoodie','STORE-HOOD-001','XL',34.00)])],
        [1003792,$turner,1,'7KK19283LP0028371',2,'USD','$','203.0.113.77','l.turner@example.com','Laura Turner','88 Market St, Austin, TX 78701, US',44.00,3.63,9.50,57.13,'card payment authorized',
            json_encode([$tshirt(1029415,'Bastion Field Cap','STORE-CAP-001','One',22.00),$tshirt(1029416,'Bastion Sticker Pack','STORE-STK-001','One',22.00)])],
    ];
    foreach ($orders as $r) {
        $o->bind_param('iiisissssssddddss',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[8],$r[9],$r[10],$r[11],$r[12],$r[13],$r[14],$r[15],$r[16]);
        $o->execute();
    }
    $o->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function cur_user($db){
    if (empty($_SESSION['store_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_store_users WHERE id=?");
    $st->bind_param('i',$_SESSION['store_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';

if ($action === 'logout') { session_destroy(); header('Location: /index.php'); exit; }

// ── Order JSON endpoint (the vulnerable surface) ────────────────────────────
if ($view === 'order_api') {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['error'=>'Not authenticated']); exit; }
    $id = (int)($_GET['id'] ?? 0);
    // VULNERABLE: fetches the order by id only, with no check that it belongs to
    // the signed-in customer. ?confirmed=true is cosmetic, as in the report.
    $st = $db->prepare("SELECT * FROM lab_store_orders WHERE id=?");
    $st->bind_param('i',$id); $st->execute();
    $ord = $st->get_result()->fetch_assoc(); $st->close();
    if (!$ord) { http_response_code(404); echo json_encode(['error'=>'Order not found']); exit; }
    $items = json_decode($ord['items_json'] ?: '[]', true) ?: [];
    foreach ($items as &$it) { $it['order_id']=(int)$ord['id']; $it['user_id']=(int)$ord['user_id']; }
    unset($it);
    echo json_encode([
        'id'=>(string)$ord['id'],
        'payment_method_id'=>(string)$ord['payment_method_id'],
        'transaction_id'=>$ord['transaction_id'],
        'hash'=>null,
        'price_subtotal'=>number_format($ord['subtotal'],2,'.',''),
        'tax'=>number_format($ord['tax'],2,'.',''),
        'shipping_price'=>number_format($ord['shipping_price'],2,'.',''),
        'discount'=>null,
        'ip_address'=>$ord['ip_address'],
        'user_id'=>(string)$ord['user_id'],
        'order_status_id'=>(string)$ord['order_status_id'],
        'price_total'=>number_format($ord['total'],2,'.',''),
        'created_at'=>$ord['created_at'],
        'note'=>$ord['note'],
        'confirmed'=>($_GET['confirmed'] ?? '') === 'true',
        'billing'=>['name'=>$ord['bill_name'],'email'=>$ord['bill_email'],'address'=>$ord['bill_address']],
        'currency'=>['code'=>$ord['currency_code'],'symbol'=>$ord['currency_symbol']],
        'order_items'=>$items,
        'coupon'=>null,
    ]);
    exit;
}

// ── Register / Login ────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??'');
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, email, and a 6+ character password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_store_users WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_store_users (email,password,name) VALUES (?,?,?)");
            $st->bind_param('sss',$email,$h,$name); $st->execute();
            $uid=$db->insert_id; $st->close();
            // give the new customer a starter order so they have one to confirm
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            $items = json_encode([['id'=>1030099,'name'=>'Bastion Welcome Tee','sku'=>'STORE-TEE-WEL-001','quantity'=>1,'price'=>'0.00','final_price'=>'19.00','options'=>'{"Size":"M"}']]);
            $txn = 'TXN'.strtoupper(bin2hex(random_bytes(6)));
            $ins=$db->prepare("INSERT INTO lab_store_orders (user_id,payment_method_id,transaction_id,order_status_id,currency_code,currency_symbol,ip_address,bill_email,bill_name,subtotal,tax,shipping_price,total,note,items_json) VALUES (?,1,?,5,'EUR','€',?,?,?,19.00,3.99,4.50,27.49,'paypal sale-completed received', ?)");
            $ins->bind_param('isssss',$uid,$txn,$ip,$email,$name,$items);
            $ins->execute(); $ins->close();
            $_SESSION['store_uid']=$uid;
            header('Location: /index.php?view=account'); exit;
        }
    }
}
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_store_users WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['store_uid']=$u['id']; header('Location: /index.php?view=account'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);
if (!$me && in_array($view,['account','confirm'],true)) { header('Location: /index.php'); exit; }
if ($me && $action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: /index.php?view=account'); exit; }

$myOrders=[];
if ($me && $view==='account') {
    $st=$db->prepare("SELECT * FROM lab_store_orders WHERE user_id=? ORDER BY id DESC");
    $st->bind_param('i',$me['id']); $st->execute();
    $r=$st->get_result(); while($x=$r->fetch_assoc())$myOrders[]=$x; $st->close();
}
$confirmId = ($me && $view==='confirm') ? (int)($_GET['id'] ?? 0) : 0;

$pageTitle='Bastion Store';
if ($view==='account') $pageTitle='My Account · Bastion Store';
elseif ($view==='confirm') $pageTitle='Order Confirmation · Bastion Store';
elseif ($action==='register') $pageTitle='Create account · Bastion Store';
elseif (!$me) $pageTitle='Sign in · Bastion Store';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Oswald:wght@600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#15181C;color:#E6E8EB;line-height:1.5;min-height:100vh;}
a{color:#E0A000;text-decoration:none;}a:hover{text-decoration:underline;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.nav{background:#0E1013;border-bottom:1px solid #23272E;height:58px;display:flex;align-items:center;padding:0 20px;gap:14px;}
.nav .logo{font-family:'Oswald',sans-serif;font-weight:700;font-size:1.25rem;letter-spacing:.03em;color:#fff;text-transform:uppercase;}
.nav .logo b{color:#E0A000;}
.nav .sp{flex:1;}
.nav a.navlink{color:#AEB4BD;font-size:.84rem;}.nav a.navlink:hover{color:#fff;text-decoration:none;}
.nav .who{color:#AEB4BD;font-size:.82rem;}

.auth{max-width:400px;margin:0 auto;padding:52px 22px;}
.brand{text-align:center;font-family:'Oswald',sans-serif;font-weight:700;font-size:1.7rem;letter-spacing:.03em;text-transform:uppercase;color:#fff;margin-bottom:4px;}
.brand b{color:#E0A000;}
.auth-sub{text-align:center;font-size:.85rem;color:#8B93A0;margin-bottom:22px;}
.card{background:#1C2026;border:1px solid #2A2F37;border-radius:10px;}
.card-pad{padding:26px 28px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#C4CBD4;margin-bottom:5px;}
.inp{width:100%;padding:10px 12px;border:1px solid #3A414B;border-radius:7px;font-size:.9rem;color:#E6E8EB;font-family:inherit;background:#12151A;}
.inp:focus{outline:none;border-color:#E0A000;box-shadow:0 0 0 3px rgba(224,160,0,.2);}
.btn{border:none;border-radius:7px;font-size:.9rem;font-weight:700;cursor:pointer;font-family:inherit;padding:11px 18px;}
.btn-primary{background:#E0A000;color:#15181C;}.btn-primary:hover{background:#C98F00;}
.btn-wide{width:100%;}
.alert{border-radius:7px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#3A1D1D;color:#F5A3A3;border:1px solid #613030;}
.auth-foot{text-align:center;margin-top:15px;font-size:.85rem;color:#8B93A0;}
.legal{text-align:center;font-size:.72rem;color:#5A616B;margin-top:18px;}

.wrap{max-width:820px;margin:0 auto;padding:26px 20px;}
.h1{font-family:'Oswald',sans-serif;font-size:1.5rem;font-weight:700;text-transform:uppercase;letter-spacing:.02em;}
.sub{font-size:.86rem;color:#8B93A0;margin-top:2px;}
.panel{background:#1C2026;border:1px solid #2A2F37;border-radius:10px;margin-top:18px;overflow:hidden;}
.panel-h{padding:14px 20px;border-bottom:1px solid #262B32;font-weight:700;font-size:.95rem;display:flex;justify-content:space-between;align-items:center;}
.tbl{width:100%;border-collapse:collapse;font-size:.88rem;}
.tbl th{text-align:left;font-size:.72rem;font-weight:600;color:#8B93A0;text-transform:uppercase;letter-spacing:.03em;padding:10px 16px;border-bottom:1px solid #2A2F37;}
.tbl td{padding:12px 16px;border-bottom:1px solid #22262D;}
.tbl tr:last-child td{border-bottom:none;}
.tbl td.r,.tbl th.r{text-align:right;}
.pill{display:inline-block;font-size:.68rem;font-weight:700;padding:2px 9px;border-radius:20px;background:#223524;color:#7FD18A;}
.pill.proc{background:#3A2E18;color:#E7B45A;}
.view{color:#E0A000;font-weight:600;}
.panel-b{padding:18px 20px;}
.kv{display:grid;grid-template-columns:200px 1fr;gap:9px 16px;font-size:.88rem;}
.kv dt{color:#8B93A0;}.kv dd{color:#E6E8EB;}
.kv dd.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}
.muted{color:#5A616B;}
.ipbox{color:#F0B33A;}
@media(max-width:620px){.kv{grid-template-columns:1fr;}}
</style>
</head>
<body>

<?php if (!$me): ?>
<?php $isRegister=($action==='register'); ?>
<div class="auth">
  <div class="brand">Bastion<b>Store</b></div>
  <div class="auth-sub">Official merch for Bastion Interactive games.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/register':'/login' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Full name</label>
      <input class="inp" name="name" placeholder="Jane Doe" required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@example.com" required style="margin-bottom:13px;">
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Create account':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already have an account? <a href="/login">Sign in</a>' : 'New customer? <a href="/register">Create an account</a>' ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Bastion Interactive &middot; <a href="#">Terms</a> &middot; <a href="#">Privacy</a></div>
</div>

<?php else: ?>
<nav class="nav">
  <div class="logo">Bastion<b>Store</b></div>
  <div class="sp"></div>
  <a class="navlink" href="/index.php?view=account">My Account</a>
  <span class="who"><?= esc($me['name']) ?></span>
  <a class="navlink" href="/index.php?action=logout">Sign out</a>
</nav>
<div class="wrap">

  <?php if ($view==='account'): ?>
    <div class="h1">My Orders</div>
    <div class="sub">Order history and confirmations for <?= esc($me['email']) ?>.</div>
    <div class="panel">
      <table class="tbl">
        <thead><tr><th>Order</th><th>Date</th><th>Status</th><th class="r">Total</th><th></th></tr></thead>
        <tbody>
        <?php if (empty($myOrders)): ?>
          <tr><td colspan="5" class="muted" style="text-align:center;padding:28px;">No orders yet.</td></tr>
        <?php else: foreach ($myOrders as $o):
          $st = (int)$o['order_status_id']===5?'pill':'pill proc'; $lab=(int)$o['order_status_id']===5?'Completed':'Processing'; ?>
          <tr>
            <td class="mono">#<?= (int)$o['id'] ?></td>
            <td><?= esc(date('d M Y', strtotime($o['created_at']))) ?></td>
            <td><span class="<?= $st ?>"><?= $lab ?></span></td>
            <td class="r mono"><?= esc($o['currency_code']) ?> <?= number_format($o['total'],2) ?></td>
            <td class="r"><a class="view" href="/index.php?view=confirm&id=<?= (int)$o['id'] ?>">View order</a></td>
          </tr>
        <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>

  <?php elseif ($view==='confirm'): ?>
    <div class="h1">Order Confirmation</div>
    <div class="sub">Order <span class="mono" id="oNum">#<?= (int)$confirmId ?></span></div>
    <div id="oBody" style="margin-top:18px;"></div>
    <script>
      var ORDER_ID = <?= (int)$confirmId ?>;
      function esc(s){var d=document.createElement('div');d.textContent=(s==null?'':String(s));return d.innerHTML;}
      // The confirmation page loads the order from the JSON API, as in the real store.
      fetch('/order/' + ORDER_ID + '?confirmed=true', {
        headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin'
      }).then(function(r){return r.json();}).then(function(o){
        if(!o || o.error){ document.getElementById('oBody').innerHTML='<div class="panel"><div class="panel-b muted">Order not found.</div></div>'; return; }
        var cur=(o.currency&&o.currency.code)||'', items=o.order_items||[], b=o.billing||{};
        var rows='';
        items.forEach(function(it){ var opt=''; try{opt=JSON.parse(it.options).Size?(' · Size '+JSON.parse(it.options).Size):'';}catch(e){}
          rows+='<tr><td>'+esc(it.name)+opt+'</td><td class="mono">'+esc(it.sku)+'</td><td class="r">'+esc(it.quantity)+'</td><td class="r mono">'+cur+' '+esc(it.final_price)+'</td></tr>'; });
        var h='';
        h+='<div class="panel"><div class="panel-h">Summary <span class="muted mono" style="font-weight:400">#'+esc(o.id)+'</span></div><div class="panel-b"><dl class="kv">'
          +'<dt>Status</dt><dd>'+(o.order_status_id==5?'Completed':'Processing')+'</dd>'
          +'<dt>Placed</dt><dd>'+esc(o.created_at)+'</dd>'
          +'<dt>Transaction</dt><dd class="mono">'+esc(o.transaction_id)+'</dd>'
          +'<dt>Payment note</dt><dd>'+esc(o.note)+'</dd>'
          +'<dt>Billed to</dt><dd>'+esc(b.name)+'<br>'+esc(b.email)+'<br>'+esc(b.address||'')+'</dd>'
          +'<dt>Placed from IP</dt><dd class="mono ipbox">'+esc(o.ip_address)+'</dd>'
          +'</dl></div></div>';
        h+='<div class="panel"><div class="panel-h">Items</div><table class="tbl"><thead><tr><th>Product</th><th>SKU</th><th class="r">Qty</th><th class="r">Price</th></tr></thead><tbody>'+rows
          +'<tr><td colspan="3" class="r">Subtotal</td><td class="r mono">'+cur+' '+esc(o.price_subtotal)+'</td></tr>'
          +'<tr><td colspan="3" class="r">Shipping</td><td class="r mono">'+cur+' '+esc(o.shipping_price)+'</td></tr>'
          +'<tr><td colspan="3" class="r">Tax</td><td class="r mono">'+cur+' '+esc(o.tax)+'</td></tr>'
          +'<tr><td colspan="3" class="r"><strong>Total</strong></td><td class="r mono"><strong>'+cur+' '+esc(o.price_total)+'</strong></td></tr>'
          +'</tbody></table></div>';
        document.getElementById('oBody').innerHTML=h;
      }).catch(function(){ document.getElementById('oBody').innerHTML='<div class="panel"><div class="panel-b muted">Could not load this order.</div></div>'; });
    </script>
  <?php endif; ?>
</div>
<?php endif; ?>

</body>
</html>
