<?php
// ============================================================
// Cartly - online electronics store (Mass Assignment, Medium)
//
// You shop with store credit. New accounts get a small credit balance to try a
// purchase; real money top-ups are "coming soon", so you can only afford the
// cheap items. The flagship laptop costs far more than your credit.
//
// The cart sends each line as {product_id, quantity}, and the server looks up the
// real price from its own catalog. But when it writes each line into order_items
// it auto-binds every key of the line object that matches a column ("mass
// assignment") - and order_items has a `price` column. So the client can send its
// own price and the server charges that instead of the catalog price.
//
//   POST /api/v1/checkout {"items":[{"product_id":3,"quantity":1,"price":1}]}
//      -> the $1,299 laptop is charged as $1, order succeeds within your credit
//
// Fix: price must ALWAYS come from the server catalog, never from the request.
// Build the order line from an allow-list (product_id, quantity) and compute the
// price server-side.
// ============================================================

session_name('CTSESSID');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

function lab_base(): string {
    return rtrim(str_replace('index.php', '', $_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/');
}
function lab_path(): string {
    $base = lab_base();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    return '/' . trim(rawurldecode($path), '/');
}
$PATH   = lab_path();
$METHOD = $_SERVER['REQUEST_METHOD'] ?? 'GET';
function url(string $p = ''): string { return lab_base() . '/' . ltrim($p, '/'); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false];
    $root = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', $opt);
    $root->exec('CREATE DATABASE IF NOT EXISTS `cartly_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=cartly_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        store_credit DECIMAL(10,2) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        reference VARCHAR(24) NOT NULL,
        total DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INT AUTO_INCREMENT PRIMARY KEY,
        order_id INT NOT NULL,
        product_id INT NOT NULL,
        name VARCHAR(120) NOT NULL,
        quantity INT NOT NULL DEFAULT 1,
        price DECIMAL(10,2) NOT NULL DEFAULT 0
    )");
}

// Product catalog (static reference data). Prices here are the "real" prices.
const PRODUCTS = [
    1 => ['id' => 1, 'name' => 'Cartly USB-C Cable (2m)',   'price' => 12.00,   'tag' => 'Accessories', 'blurb' => 'Braided 100W charge + data cable.'],
    2 => ['id' => 2, 'name' => 'Cartly Wireless Earbuds',   'price' => 39.00,   'tag' => 'Audio',       'blurb' => 'Noise-isolating, 24h battery case.'],
    3 => ['id' => 3, 'name' => 'Aurora Pro 14" Laptop',     'price' => 1299.00, 'tag' => 'Computers',   'blurb' => 'Flagship ultrabook. The one everyone wants.'],
    4 => ['id' => 4, 'name' => 'Cartly 4K Webcam',          'price' => 79.00,   'tag' => 'Video',       'blurb' => 'Sharp 4K with auto-framing.'],
    5 => ['id' => 5, 'name' => 'Aurora Mechanical Keyboard', 'price' => 119.00, 'tag' => 'Computers',   'blurb' => 'Hot-swap switches, aluminum frame.'],
];
const START_CREDIT = 50.00;

// ── JSON helpers ──
function out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
function fail(string $msg, int $code, string $type = 'invalid_request'): never { out(['error' => ['type' => $type, 'message' => $msg]], $code); }
function body(): array {
    $j = json_decode((string)file_get_contents('php://input'), true);
    return is_array($j) ? $j : $_POST;
}
function me(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}
function need_me(): array { return me() ?? fail('Sign in first.', 401, 'unauthorized'); }
function user_view(array $u): array {
    return ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'store_credit' => (float)$u['store_credit']];
}

// ============================================================
// API  (/api/v1/...)
// ============================================================
if (strpos($PATH, '/api/') === 0) {

    if ($PATH === '/api/v1/auth/signup' && $METHOD === 'POST') {
        $in = body();
        $name = trim((string)($in['name'] ?? ''));
        $email = strtolower(trim((string)($in['email'] ?? '')));
        $password = (string)($in['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Name and a valid email are required.', 422);
        if (strlen($password) < 8) fail('Password must be at least 8 characters.', 422);
        $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) fail('An account with this email already exists.', 409);
        db()->prepare('INSERT INTO users (name,email,password_hash,store_credit) VALUES (?,?,?,?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), START_CREDIT]);
        $id = (int)db()->lastInsertId();
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        out(['user' => user_view(me())], 201);
    }

    if ($PATH === '/api/v1/auth/login' && $METHOD === 'POST') {
        $in = body();
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([strtolower(trim((string)($in['email'] ?? '')))]);
        $u = $st->fetch();
        if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) fail('Incorrect email or password.', 401, 'unauthorized');
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        out(['user' => user_view($u)]);
    }

    if ($PATH === '/api/v1/auth/logout' && $METHOD === 'POST') { $_SESSION = []; session_destroy(); out(['ok' => true]); }

    if ($PATH === '/api/v1/me' && $METHOD === 'GET') out(['user' => user_view(need_me())]);

    if ($PATH === '/api/v1/products' && $METHOD === 'GET') out(['products' => array_values(PRODUCTS)]);

    // Place an order. The cart is supposed to send only {product_id, quantity} per line.
    if ($PATH === '/api/v1/checkout' && $METHOD === 'POST') {
        $u = need_me();
        $in = body();
        $items = $in['items'] ?? [];
        if (!is_array($items) || !$items) fail('Your cart is empty.', 422);

        $cols = array_column(db()->query('SHOW COLUMNS FROM order_items')->fetchAll(), 'Field');
        $lines = [];
        $total = 0.0;
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $pid = (int)($item['product_id'] ?? 0);
            if (!isset(PRODUCTS[$pid])) fail('Unknown product in cart: ' . $pid, 422);
            $p = PRODUCTS[$pid];
            $qty = max(1, min(10, (int)($item['quantity'] ?? 1)));

            // Build the order line, starting from the server catalog.
            $line = ['product_id' => $pid, 'name' => $p['name'], 'quantity' => $qty, 'price' => $p['price']];
            // ⚠ VULNERABLE (mass assignment): merge every field of the client line
            //    whose key matches an order_items column. `price` is a column, so the
            //    client's own price silently overwrites the catalog price above.
            //    A correct checkout would ONLY read product_id + quantity here and keep
            //    the catalog price.
            foreach ($item as $k => $v) {
                if (!in_array($k, $cols, true) || !is_scalar($v)) continue;
                if ($k === 'id' || $k === 'order_id' || $k === 'name') continue;
                $line[$k] = $v;
            }
            $line['quantity'] = max(1, min(10, (int)$line['quantity']));
            $total += (float)$line['price'] * (int)$line['quantity'];
            $lines[] = $line;
        }

        $total = round($total, 2);
        if ($total < 0) fail('Invalid order total.', 422);
        if ((float)$u['store_credit'] < $total)
            fail('Not enough store credit for this order. Real-money top-ups are coming soon.', 402, 'payment_required');

        $ref = 'CT-' . strtoupper(bin2hex(random_bytes(3)));
        db()->prepare('INSERT INTO orders (user_id,reference,total) VALUES (?,?,?)')->execute([$u['id'], $ref, $total]);
        $oid = (int)db()->lastInsertId();
        $ins = db()->prepare('INSERT INTO order_items (order_id,product_id,name,quantity,price) VALUES (?,?,?,?,?)');
        foreach ($lines as $l) $ins->execute([$oid, $l['product_id'], $l['name'], (int)$l['quantity'], (float)$l['price']]);
        db()->prepare('UPDATE users SET store_credit = store_credit - ? WHERE id = ?')->execute([$total, $u['id']]);

        $bal = db()->prepare('SELECT store_credit FROM users WHERE id = ?');
        $bal->execute([$u['id']]);
        out(['ok' => true, 'order' => ['reference' => $ref, 'total' => $total,
             'items' => array_map(fn($l) => ['name' => $l['name'], 'quantity' => (int)$l['quantity'], 'price' => (float)$l['price']], $lines)],
             'store_credit' => (float)$bal->fetchColumn()], 201);
    }

    if ($PATH === '/api/v1/orders' && $METHOD === 'GET') {
        $u = need_me();
        $st = db()->prepare('SELECT id, reference, total, created_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 20');
        $st->execute([$u['id']]);
        $orders = $st->fetchAll();
        $itemSt = db()->prepare('SELECT name, quantity, price FROM order_items WHERE order_id = ?');
        foreach ($orders as &$o) { $itemSt->execute([$o['id']]); $o['items'] = $itemSt->fetchAll(); }
        out(['orders' => $orders]);
    }

    fail('Not found.', 404, 'not_found');
}

// ============================================================
// Pages
// ============================================================
function page_open(string $title, ?array $u = null): void { ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> · Cartly</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#0f1117; --muted:#6b7280; --line:#e6e8ec; --bg:#f6f7f9; --brand:#111827; --accent:#f97316; --ok:#16a34a; --bad:#dc2626; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--ink); text-decoration:none; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--line); position:sticky; top:0; z-index:5; }
  .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; }
  .logo i { width:30px; height:30px; border-radius:9px; background:linear-gradient(135deg,#f97316,#fb923c); display:grid; place-items:center; color:#fff; font-style:normal; }
  .nav { display:flex; gap:18px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a:hover { color:var(--ink); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { opacity:.92; } .btn.accent { background:var(--accent); } .btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); } .btn.sm { padding:7px 12px; font-size:13px; }
  .wrap { max-width:1040px; margin:0 auto; padding:28px 24px; }
  .grid { display:grid; grid-template-columns:1.6fr 1fr; gap:20px; align-items:start; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:22px; margin-bottom:18px; }
  .card h3 { margin:0 0 14px; font-size:15px; }
  .auth { max-width:420px; margin:52px auto; }
  .auth h1 { margin:0 0 6px; font-size:24px; } .auth p.sub { margin:0 0 20px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font-family:inherit; font-size:15px; background:#fff; }
  input:focus { outline:2px solid #fed7aa; border-color:var(--accent); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:72px 20px 30px; }
  .hero h1 { font-size:42px; line-height:1.1; margin:0 0 16px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:540px; margin:0 auto 26px; }
  .muted { color:var(--muted); font-size:14px; } h2 { margin:0 0 4px; }
  .shelf { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:16px; }
  .prod { border:1px solid var(--line); border-radius:14px; padding:16px; background:#fff; display:flex; flex-direction:column; }
  .prod .thumb { height:120px; border-radius:10px; background:linear-gradient(135deg,#f1f5f9,#e2e8f0); display:grid; place-items:center; color:#94a3b8; font-size:30px; margin-bottom:12px; }
  .prod .tag { font-size:11px; font-weight:700; letter-spacing:.04em; text-transform:uppercase; color:var(--accent); }
  .prod .pn { font-weight:700; font-size:15px; margin:4px 0 2px; } .prod .pb { font-size:13px; color:var(--muted); flex:1; margin:0 0 12px; }
  .prod .pr { display:flex; align-items:center; justify-content:space-between; }
  .prod .price { font-weight:800; font-size:17px; }
  .credit { background:linear-gradient(135deg,#111827,#1f2937); color:#fff; border:0; }
  .credit .bal { font-size:34px; font-weight:800; letter-spacing:-0.02em; margin:4px 0 2px; }
  .credit .lbl { font-size:13px; opacity:.8; }
  .cart .row { display:flex; justify-content:space-between; align-items:center; padding:9px 0; border-bottom:1px solid var(--line); font-size:14px; }
  .cart .row:last-of-type { border-bottom:0; }
  .cart .qty { color:var(--muted); font-size:12.5px; }
  .total { display:flex; justify-content:space-between; font-weight:800; font-size:17px; margin-top:12px; }
  .toast { font-size:13px; min-height:18px; margin-top:10px; } .toast.ok { color:var(--ok); } .toast.bad { color:var(--bad); }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card { margin:0; } .feat .card h3 { margin:0 0 6px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  @media (max-width:820px) { .grid { grid-template-columns:1fr; } .top { padding:12px 16px; } .hero h1 { font-size:30px; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'shop' : '') ?>"><i>C</i> Cartly</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('shop') ?>">Shop</a>
    <a href="<?= url('orders') ?>">Orders</a>
    <span class="muted"><?= h($u['name']) ?></span>
    <a href="#" id="logout">Log out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Log in</a>
    <a class="btn accent" href="<?= url('signup') ?>">Create account</a>
<?php endif; ?>
  </nav>
</header>
<?php }

function page_close(): void { ?>
<script>
  const BASE = <?= json_encode(lab_base()) ?>;
  const money = (n) => '$' + Number(n).toFixed(2);
  async function api(path, opts = {}) {
    const res = await fetch(BASE + path, Object.assign({ headers: { 'Content-Type': 'application/json' }, credentials: 'same-origin' }, opts));
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
    return data;
  }
  document.getElementById('logout')?.addEventListener('click', async (e) => { e.preventDefault(); await api('/api/v1/auth/logout', { method: 'POST' }); location.href = BASE + '/'; });
</script>
<?php // a page's own <script> follows; the browser closes </body></html> itself
}

$u = me();

if ($PATH === '/') {
    page_open('Gear you actually want', $u); ?>
<section class="hero">
  <h1>Tech, delivered.<br>Pay with store credit.</h1>
  <p>Cartly is the simplest way to shop gadgets. Every new account gets $50 of store credit to spend right away.</p>
  <a class="btn accent" href="<?= url($u ? 'shop' : 'signup') ?>">Start shopping</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Log in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>$50 to start</h3><p>New accounts get $50 of store credit on the house.</p></div>
  <div class="card"><h3>Fast checkout</h3><p>One tap from cart to confirmation. No card needed yet.</p></div>
  <div class="card"><h3>Curated gear</h3><p>A tight catalog of things worth buying.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('shop')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Log in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Create your Cartly account' : 'Welcome back' ?></h1>
  <p class="sub"><?= $signup ? 'Get $50 of store credit to start.' : 'Log in to keep shopping.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Name</label><input name="name" required autocomplete="name">
<?php endif; ?>
    <label>Email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn accent" style="width:100%;margin-top:8px"><?= $signup ? 'Create account' : 'Log in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Log in</a>' : 'New to Cartly? <a href="' . url('signup') . '">Create an account</a>' ?>
  </p>
</div>
<?php page_close(); ?>
<script>
  document.getElementById('f').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = <?= $signup
        ? "{ name: f.get('name'), email: f.get('email'), password: f.get('password') }"
        : "{ email: f.get('email'), password: f.get('password') }" ?>;
    try {
      await api('/api/v1/auth/<?= $signup ? 'signup' : 'login' ?>', { method: 'POST', body: JSON.stringify(payload) });
      location.href = BASE + '/shop';
    } catch (err) { document.getElementById('err').textContent = err.message; }
  });
</script>
<?php exit;
}

if ($PATH === '/shop') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Shop', $u); ?>
<div class="wrap">
  <h2>Shop</h2>
  <p class="muted" style="margin-bottom:20px">Add gear to your cart and check out with store credit.</p>
  <div class="grid">
    <div>
      <div class="shelf" id="shelf"></div>
    </div>
    <div>
      <div class="card credit">
        <div class="lbl">Store credit</div>
        <div class="bal" id="bal">—</div>
      </div>
      <div class="card">
        <h3>Your cart</h3>
        <div class="cart" id="cart"><p class="muted">Your cart is empty.</p></div>
        <div class="total" id="totalRow" style="display:none"><span>Total</span><span id="total">$0.00</span></div>
        <div class="toast" id="msg"></div>
        <button class="btn accent" id="checkout" style="width:100%;margin-top:12px" disabled>Checkout</button>
      </div>
    </div>
  </div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let PRODUCTS = [], cart = {};
  async function loadMe() { document.getElementById('bal').textContent = money((await api('/api/v1/me')).user.store_credit); }
  async function loadShop() {
    PRODUCTS = (await api('/api/v1/products')).products;
    document.getElementById('shelf').innerHTML = PRODUCTS.map((p) => `
      <div class="prod">
        <div class="thumb">▣</div>
        <div class="tag">${esc(p.tag)}</div>
        <div class="pn">${esc(p.name)}</div>
        <div class="pb">${esc(p.blurb)}</div>
        <div class="pr"><span class="price">${money(p.price)}</span>
          <button class="btn sm" data-add="${p.id}">Add</button></div>
      </div>`).join('');
    document.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => {
      const id = Number(b.dataset.add); cart[id] = (cart[id] || 0) + 1; renderCart();
    }));
  }
  function renderCart() {
    const ids = Object.keys(cart).filter((id) => cart[id] > 0);
    const box = document.getElementById('cart');
    if (!ids.length) { box.innerHTML = '<p class="muted">Your cart is empty.</p>';
      document.getElementById('totalRow').style.display = 'none';
      document.getElementById('checkout').disabled = true; return; }
    let total = 0;
    box.innerHTML = ids.map((id) => {
      const p = PRODUCTS.find((x) => x.id == id), q = cart[id]; total += p.price * q;
      return `<div class="row"><div><div>${esc(p.name)}</div><div class="qty">${money(p.price)} × ${q}</div></div>
        <div><button class="btn ghost sm" data-del="${id}">✕</button></div></div>`;
    }).join('');
    document.getElementById('total').textContent = money(total);
    document.getElementById('totalRow').style.display = 'flex';
    document.getElementById('checkout').disabled = false;
    box.querySelectorAll('[data-del]').forEach((b) => b.addEventListener('click', () => { delete cart[b.dataset.del]; renderCart(); }));
  }
  document.getElementById('checkout').addEventListener('click', async () => {
    const msg = document.getElementById('msg');
    const items = Object.keys(cart).filter((id) => cart[id] > 0).map((id) => ({ product_id: Number(id), quantity: cart[id] }));
    try {
      const r = await api('/api/v1/checkout', { method: 'POST', body: JSON.stringify({ items }) });
      msg.className = 'toast ok'; msg.textContent = `Order ${r.order.reference} placed — ${money(r.order.total)} charged.`;
      cart = {}; renderCart(); loadMe();
    } catch (err) { msg.className = 'toast bad'; msg.textContent = err.message; }
  });
  loadMe(); loadShop();
</script>
<?php exit;
}

if ($PATH === '/orders') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Orders', $u); ?>
<div class="wrap" style="max-width:640px">
  <h2>Your orders</h2>
  <p class="muted" style="margin-bottom:18px">Everything you've bought with store credit.</p>
  <div id="list"><p class="muted">Loading…</p></div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  async function load() {
    const { orders } = await api('/api/v1/orders');
    document.getElementById('list').innerHTML = orders.length ? orders.map((o) => `
      <div class="card">
        <div style="display:flex;justify-content:space-between"><strong>${esc(o.reference)}</strong><strong>${money(o.total)}</strong></div>
        <div class="muted" style="margin:6px 0 10px">${esc(o.created_at)}</div>
        ${o.items.map((i) => `<div class="cart"><div class="row"><div>${esc(i.name)} <span class="qty">× ${i.quantity}</span></div><div>${money(i.price)}</div></div></div>`).join('')}
      </div>`).join('') : '<p class="muted">No orders yet.</p>';
  }
  load();
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Cartly</a></p></div>';
page_close();
