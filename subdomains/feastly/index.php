<?php
// ============================================================
// Feastly - food delivery ordering app (Mass Assignment, Easy)
//
// You order food and pay from a small wallet balance. Promo codes can apply a
// discount, but only Feastly's own promo engine is allowed to set one - the
// checkout form just sends the items and, optionally, a promo code string.
//
// But POST /api/v1/orders builds the order row by auto-binding every key of the
// request body that matches an orders column ("mass assignment"), and orders has
// a `discount_percent` column. So the client can send its own discount and knock
// any amount off the bill - including 100%.
//
//   POST /api/v1/orders {"items":[{"item_id":5,"quantity":1}],"discount_percent":100}
//      -> total becomes $0.00, order placed for free
//
// Fix: discount_percent must be derived server-side from a validated promo code,
// never read from the request body. Build the order from an allow-list
// (items, promo_code, address) and compute the discount yourself.
// ============================================================

session_name('FSSESSID');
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
    $root->exec('CREATE DATABASE IF NOT EXISTS `feastly_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=feastly_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        wallet DECIMAL(10,2) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        reference VARCHAR(24) NOT NULL,
        subtotal DECIMAL(10,2) NOT NULL,
        discount_percent INT NOT NULL DEFAULT 0,
        total DECIMAL(10,2) NOT NULL,
        promo_code VARCHAR(40) DEFAULT '',
        address VARCHAR(190) DEFAULT '',
        items_json TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Menu (static reference data).
const MENU = [
    1 => ['id' => 1, 'name' => 'Margherita Pizza',    'price' => 11.50, 'kitchen' => 'Napoli Corner', 'emoji' => '🍕'],
    2 => ['id' => 2, 'name' => 'Double Cheeseburger', 'price' => 9.00,  'kitchen' => 'Grill House',   'emoji' => '🍔'],
    3 => ['id' => 3, 'name' => 'Chicken Katsu Bowl',  'price' => 10.75, 'kitchen' => 'Rice & Roll',   'emoji' => '🍱'],
    4 => ['id' => 4, 'name' => 'Falafel Wrap',        'price' => 7.25,  'kitchen' => 'Green Pita',    'emoji' => '🌯'],
    5 => ['id' => 5, 'name' => 'Family Feast Platter', 'price' => 34.00, 'kitchen' => 'Grill House',  'emoji' => '🍗'],
    6 => ['id' => 6, 'name' => 'Mango Lassi',         'price' => 3.50,  'kitchen' => 'Rice & Roll',   'emoji' => '🥭'],
];
// The ONLY valid promo code and its real discount (server-controlled).
const PROMOS = ['WELCOME5' => 5];  // 5% off, first order
const START_WALLET = 25.00;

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
    return ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'wallet' => (float)$u['wallet']];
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
        db()->prepare('INSERT INTO users (name,email,password_hash,wallet) VALUES (?,?,?,?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), START_WALLET]);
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

    if ($PATH === '/api/v1/menu' && $METHOD === 'GET') out(['menu' => array_values(MENU)]);

    // Place a food order. The checkout is supposed to send only items + an optional promo_code.
    if ($PATH === '/api/v1/orders' && $METHOD === 'POST') {
        $u = need_me();
        $in = body();
        $items = $in['items'] ?? [];
        if (!is_array($items) || !$items) fail('Your basket is empty.', 422);

        $subtotal = 0.0;
        $lines = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $iid = (int)($item['item_id'] ?? 0);
            if (!isset(MENU[$iid])) fail('Unknown menu item: ' . $iid, 422);
            $m = MENU[$iid];
            $qty = max(1, min(20, (int)($item['quantity'] ?? 1)));
            $subtotal += $m['price'] * $qty;
            $lines[] = ['name' => $m['name'], 'quantity' => $qty, 'price' => $m['price']];
        }
        $subtotal = round($subtotal, 2);

        // Validate the promo code server-side (this part is correct).
        $promo = strtoupper(trim((string)($in['promo_code'] ?? '')));
        $validDiscount = ($promo !== '' && isset(PROMOS[$promo])) ? PROMOS[$promo] : 0;

        // Build the order row from the request body.
        $cols = array_column(db()->query('SHOW COLUMNS FROM orders')->fetchAll(), 'Field');
        $row = [
            'user_id' => $u['id'],
            'reference' => 'FS-' . strtoupper(bin2hex(random_bytes(3))),
            'subtotal' => $subtotal,
            'discount_percent' => $validDiscount,   // server-computed value...
            'promo_code' => $validDiscount ? $promo : '',
            'address' => '',
            'items_json' => json_encode($lines, JSON_UNESCAPED_UNICODE),
        ];
        // ⚠ VULNERABLE (mass assignment): merge every body key that matches a column.
        //    `discount_percent` is a column, so the client's own value overwrites the
        //    validated discount above. A correct checkout would NEVER read
        //    discount_percent from the body - it should only trust the promo lookup.
        foreach ($in as $k => $v) {
            if (!in_array($k, $cols, true) || !is_scalar($v)) continue;
            if (in_array($k, ['id', 'user_id', 'reference', 'subtotal', 'total', 'items_json', 'created_at'], true)) continue;
            $row[$k] = $v;
        }

        $disc = (int)$row['discount_percent'];
        if ($disc < 0) $disc = 0;
        if ($disc > 100) $disc = 100;
        $row['discount_percent'] = $disc;
        $total = round($subtotal * (1 - $disc / 100), 2);
        $row['total'] = $total;

        if ((float)$u['wallet'] < $total) fail('Not enough wallet balance for this order.', 402, 'payment_required');

        db()->prepare('INSERT INTO orders (user_id,reference,subtotal,discount_percent,total,promo_code,address,items_json)
                       VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$row['user_id'], $row['reference'], $row['subtotal'], $row['discount_percent'], $row['total'],
                       (string)$row['promo_code'], (string)$row['address'], $row['items_json']]);
        db()->prepare('UPDATE users SET wallet = wallet - ? WHERE id = ?')->execute([$total, $u['id']]);

        $bal = db()->prepare('SELECT wallet FROM users WHERE id = ?');
        $bal->execute([$u['id']]);
        out(['ok' => true, 'order' => ['reference' => $row['reference'], 'subtotal' => $subtotal,
             'discount_percent' => $disc, 'total' => $total, 'items' => $lines],
             'wallet' => (float)$bal->fetchColumn()], 201);
    }

    if ($PATH === '/api/v1/orders' && $METHOD === 'GET') {
        $u = need_me();
        $st = db()->prepare('SELECT reference, subtotal, discount_percent, total, promo_code, items_json, created_at FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 20');
        $st->execute([$u['id']]);
        $orders = array_map(function ($o) {
            $o['items'] = json_decode($o['items_json'] ?? '[]', true) ?: [];
            unset($o['items_json']);
            return $o;
        }, $st->fetchAll());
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
<title><?= h($title) ?> · Feastly</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#1a140f; --muted:#7a6f66; --line:#ece6df; --bg:#faf7f3; --brand:#e11d48; --brand-2:#be123c; --ok:#16a34a; --bad:#dc2626; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--brand); text-decoration:none; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--line); position:sticky; top:0; z-index:5; }
  .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; color:var(--ink); }
  .logo i { width:30px; height:30px; border-radius:9px; background:linear-gradient(135deg,#f43f5e,#fb7185); display:grid; place-items:center; color:#fff; font-style:normal; }
  .nav { display:flex; gap:18px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a:hover { color:var(--ink); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { background:var(--brand-2); } .btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); } .btn.sm { padding:7px 12px; font-size:13px; }
  .wrap { max-width:1040px; margin:0 auto; padding:28px 24px; }
  .grid { display:grid; grid-template-columns:1.6fr 1fr; gap:20px; align-items:start; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:22px; margin-bottom:18px; }
  .card h3 { margin:0 0 14px; font-size:15px; }
  .auth { max-width:420px; margin:52px auto; }
  .auth h1 { margin:0 0 6px; font-size:24px; } .auth p.sub { margin:0 0 20px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font-family:inherit; font-size:15px; background:#fff; }
  input:focus { outline:2px solid #fecdd3; border-color:var(--brand); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:72px 20px 30px; }
  .hero h1 { font-size:42px; line-height:1.1; margin:0 0 16px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:540px; margin:0 auto 26px; }
  .muted { color:var(--muted); font-size:14px; } h2 { margin:0 0 4px; }
  .dish { display:flex; align-items:center; gap:14px; border:1px solid var(--line); border-radius:14px; padding:12px 14px; margin-bottom:10px; }
  .dish .em { width:48px; height:48px; border-radius:11px; background:#fff1f2; display:grid; place-items:center; font-size:24px; }
  .dish .dn { font-weight:700; font-size:15px; } .dish .dk { color:var(--muted); font-size:12.5px; }
  .dish .dp { margin-left:auto; text-align:right; } .dish .price { font-weight:800; }
  .wallet { background:linear-gradient(135deg,#9f1239,#e11d48); color:#fff; border:0; }
  .wallet .bal { font-size:34px; font-weight:800; letter-spacing:-0.02em; margin:4px 0 2px; }
  .wallet .lbl { font-size:13px; opacity:.85; }
  .cart .row { display:flex; justify-content:space-between; align-items:center; padding:9px 0; border-bottom:1px solid var(--line); font-size:14px; }
  .cart .row:last-of-type { border-bottom:0; } .cart .qty { color:var(--muted); font-size:12.5px; }
  .sumrow { display:flex; justify-content:space-between; font-size:14px; margin-top:8px; }
  .total { display:flex; justify-content:space-between; font-weight:800; font-size:17px; margin-top:8px; padding-top:10px; border-top:1px solid var(--line); }
  .toast { font-size:13px; min-height:18px; margin-top:10px; } .toast.ok { color:var(--ok); } .toast.bad { color:var(--bad); }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card { margin:0; } .feat .card h3 { margin:0 0 6px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  @media (max-width:820px) { .grid { grid-template-columns:1fr; } .top { padding:12px 16px; } .hero h1 { font-size:30px; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'order' : '') ?>"><i>F</i> Feastly</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('order') ?>">Order</a>
    <a href="<?= url('orders') ?>">My orders</a>
    <span class="muted"><?= h($u['name']) ?></span>
    <a href="#" id="logout">Log out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Log in</a>
    <a class="btn" href="<?= url('signup') ?>">Sign up</a>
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
    page_open('Food, fast', $u); ?>
<section class="hero">
  <h1>Hungry?<br>Feastly delivers.</h1>
  <p>Order from local kitchens and pay from your Feastly wallet. New accounts start with $25 to spend.</p>
  <a class="btn" href="<?= url($u ? 'order' : 'signup') ?>">Order now</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Log in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>$25 to start</h3><p>New accounts get $25 of wallet credit.</p></div>
  <div class="card"><h3>Local kitchens</h3><p>Pizza, burgers, bowls and more, delivered hot.</p></div>
  <div class="card"><h3>Promo codes</h3><p>Use <strong>WELCOME5</strong> for 5% off your first order.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('order')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Log in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Create your Feastly account' : 'Welcome back' ?></h1>
  <p class="sub"><?= $signup ? 'Get $25 of wallet credit to start.' : 'Log in to order food.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Name</label><input name="name" required autocomplete="name">
<?php endif; ?>
    <label>Email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn" style="width:100%;margin-top:8px"><?= $signup ? 'Create account' : 'Log in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Log in</a>' : 'New to Feastly? <a href="' . url('signup') . '">Create an account</a>' ?>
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
      location.href = BASE + '/order';
    } catch (err) { document.getElementById('err').textContent = err.message; }
  });
</script>
<?php exit;
}

if ($PATH === '/order') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Order', $u); ?>
<div class="wrap">
  <h2>Order food</h2>
  <p class="muted" style="margin-bottom:20px">Add dishes to your basket and check out with your wallet.</p>
  <div class="grid">
    <div><div id="menu"></div></div>
    <div>
      <div class="card wallet">
        <div class="lbl">Wallet balance</div>
        <div class="bal" id="bal">—</div>
      </div>
      <div class="card">
        <h3>Your basket</h3>
        <div class="cart" id="cart"><p class="muted">Your basket is empty.</p></div>
        <label style="margin-top:12px">Promo code</label>
        <input id="promo" placeholder="e.g. WELCOME5" style="text-transform:uppercase">
        <div class="sumrow"><span>Subtotal</span><span id="sub">$0.00</span></div>
        <div class="sumrow" id="discRow" style="display:none;color:var(--ok)"><span>Discount</span><span id="disc">-$0.00</span></div>
        <div class="total"><span>Total</span><span id="total">$0.00</span></div>
        <div class="toast" id="msg"></div>
        <button class="btn" id="place" style="width:100%;margin-top:12px" disabled>Place order</button>
      </div>
    </div>
  </div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const PROMO_RATES = { WELCOME5: 5 };
  let MENU = [], basket = {};
  async function loadMe() { document.getElementById('bal').textContent = money((await api('/api/v1/me')).user.wallet); }
  async function loadMenu() {
    MENU = (await api('/api/v1/menu')).menu;
    document.getElementById('menu').innerHTML = MENU.map((m) => `
      <div class="dish">
        <div class="em">${m.emoji}</div>
        <div><div class="dn">${esc(m.name)}</div><div class="dk">${esc(m.kitchen)}</div></div>
        <div class="dp"><div class="price">${money(m.price)}</div>
          <button class="btn sm" data-add="${m.id}" style="margin-top:6px">Add</button></div>
      </div>`).join('');
    document.querySelectorAll('[data-add]').forEach((b) => b.addEventListener('click', () => {
      const id = Number(b.dataset.add); basket[id] = (basket[id] || 0) + 1; render();
    }));
  }
  function render() {
    const ids = Object.keys(basket).filter((id) => basket[id] > 0);
    const box = document.getElementById('cart');
    let sub = 0;
    if (!ids.length) { box.innerHTML = '<p class="muted">Your basket is empty.</p>'; }
    else {
      box.innerHTML = ids.map((id) => {
        const m = MENU.find((x) => x.id == id), q = basket[id]; sub += m.price * q;
        return `<div class="row"><div><div>${esc(m.name)}</div><div class="qty">${money(m.price)} × ${q}</div></div>
          <button class="btn ghost sm" data-del="${id}">✕</button></div>`;
      }).join('');
      box.querySelectorAll('[data-del]').forEach((b) => b.addEventListener('click', () => { delete basket[b.dataset.del]; render(); }));
    }
    const promo = document.getElementById('promo').value.trim().toUpperCase();
    const rate = PROMO_RATES[promo] || 0;
    const disc = sub * rate / 100, total = sub - disc;
    document.getElementById('sub').textContent = money(sub);
    document.getElementById('discRow').style.display = rate ? 'flex' : 'none';
    document.getElementById('disc').textContent = '-' + money(disc);
    document.getElementById('total').textContent = money(total);
    document.getElementById('place').disabled = !ids.length;
  }
  document.getElementById('promo').addEventListener('input', render);
  document.getElementById('place').addEventListener('click', async () => {
    const msg = document.getElementById('msg');
    const items = Object.keys(basket).filter((id) => basket[id] > 0).map((id) => ({ item_id: Number(id), quantity: basket[id] }));
    const promo = document.getElementById('promo').value.trim().toUpperCase();
    try {
      const r = await api('/api/v1/orders', { method: 'POST', body: JSON.stringify({ items, promo_code: promo }) });
      msg.className = 'toast ok'; msg.textContent = `Order ${r.order.reference} placed — ${money(r.order.total)} charged.`;
      basket = {}; document.getElementById('promo').value = ''; render(); loadMe();
    } catch (err) { msg.className = 'toast bad'; msg.textContent = err.message; }
  });
  loadMe(); loadMenu();
</script>
<?php exit;
}

if ($PATH === '/orders') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('My orders', $u); ?>
<div class="wrap" style="max-width:640px">
  <h2>My orders</h2>
  <p class="muted" style="margin-bottom:18px">Your recent Feastly orders.</p>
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
        <div class="muted" style="margin:6px 0 10px">${esc(o.created_at)}${Number(o.discount_percent) ? ' · ' + o.discount_percent + '% off' + (o.promo_code ? ' (' + esc(o.promo_code) + ')' : '') : ''}</div>
        ${(o.items || []).map((i) => `<div class="cart"><div class="row"><div>${esc(i.name)} <span class="qty">× ${i.quantity}</span></div><div>${money(i.price)}</div></div></div>`).join('')}
      </div>`).join('') : '<p class="muted">No orders yet.</p>';
  }
  load();
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Feastly</a></p></div>';
page_close();
