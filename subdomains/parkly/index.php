<?php
// ============================================================
// Parkly - parking wallet app (Mass Assignment, Easy)
//
// You pay for parking from a prepaid wallet. New accounts get a small promo
// credit; you are supposed to add money with a card to park for longer.
//
// The account settings form only sends {display_name, vehicle_plate, phone}, but
// PUT /api/v1/account builds the update straight from the JSON body ("auto-
// binding"): every key that matches a column of the accounts table is saved,
// including wallet_balance. So a user can set their own balance to any amount.
//
//   PUT /api/v1/account {"wallet_balance": 100000}  -> balance overwritten
//   POST /api/v1/sessions {"zone_id":4,"hours":12}  -> park for free, forever
//
// Fix: build the update from an allow-list (display_name, vehicle_plate, phone).
// wallet_balance only ever changes through a real top-up or a parking charge.
// ============================================================

session_name('PKSESSID');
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
    $root->exec('CREATE DATABASE IF NOT EXISTS `parkly_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=parkly_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS accounts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        display_name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        vehicle_plate VARCHAR(20) DEFAULT '',
        phone VARCHAR(40) DEFAULT '',
        wallet_balance DECIMAL(10,2) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ledger (
        id INT AUTO_INCREMENT PRIMARY KEY,
        account_id INT NOT NULL,
        label VARCHAR(120) NOT NULL,
        amount DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS sessions_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        account_id INT NOT NULL,
        zone VARCHAR(80) NOT NULL,
        hours INT NOT NULL,
        cost DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Parking zones with hourly rates (static reference data).
const ZONES = [
    1 => ['id' => 1, 'name' => 'Downtown Street Parking', 'code' => 'DT-01', 'rate' => 3.50],
    2 => ['id' => 2, 'name' => 'Riverside Lot', 'code' => 'RS-04', 'rate' => 2.00],
    3 => ['id' => 3, 'name' => 'Central Garage', 'code' => 'CG-12', 'rate' => 4.25],
    4 => ['id' => 4, 'name' => 'Airport Long-Stay', 'code' => 'AP-09', 'rate' => 6.00],
];
const START_CREDIT = 5.00;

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
        $st = db()->prepare('SELECT * FROM accounts WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}
function need_me(): array { return me() ?? fail('Sign in first.', 401, 'unauthorized'); }
function account_view(array $u): array {
    return ['id' => (int)$u['id'], 'display_name' => $u['display_name'], 'email' => $u['email'],
            'vehicle_plate' => $u['vehicle_plate'], 'phone' => $u['phone'], 'wallet_balance' => (float)$u['wallet_balance']];
}

// ============================================================
// API  (/api/v1/...)
// ============================================================
if (strpos($PATH, '/api/') === 0) {

    if ($PATH === '/api/v1/auth/signup' && $METHOD === 'POST') {
        $in = body();
        $name = trim((string)($in['display_name'] ?? $in['name'] ?? ''));
        $email = strtolower(trim((string)($in['email'] ?? '')));
        $password = (string)($in['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Name and a valid email are required.', 422);
        if (strlen($password) < 8) fail('Password must be at least 8 characters.', 422);
        $st = db()->prepare('SELECT 1 FROM accounts WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) fail('An account with this email already exists.', 409);
        // Signup uses an allow-list + a fixed promo credit - the bug is in the account update.
        db()->prepare('INSERT INTO accounts (display_name,email,password_hash,vehicle_plate,wallet_balance) VALUES (?,?,?,?,?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), strtoupper(trim((string)($in['vehicle_plate'] ?? ''))), START_CREDIT]);
        $id = (int)db()->lastInsertId();
        db()->prepare('INSERT INTO ledger (account_id,label,amount) VALUES (?,?,?)')->execute([$id, 'Welcome promo credit', START_CREDIT]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        out(['account' => account_view(me())], 201);
    }

    if ($PATH === '/api/v1/auth/login' && $METHOD === 'POST') {
        $in = body();
        $st = db()->prepare('SELECT * FROM accounts WHERE email = ?');
        $st->execute([strtolower(trim((string)($in['email'] ?? '')))]);
        $u = $st->fetch();
        if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) fail('Incorrect email or password.', 401, 'unauthorized');
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        out(['account' => account_view($u)]);
    }

    if ($PATH === '/api/v1/auth/logout' && $METHOD === 'POST') { $_SESSION = []; session_destroy(); out(['ok' => true]); }

    if ($PATH === '/api/v1/account' && $METHOD === 'GET') out(['account' => account_view(need_me())]);

    if ($PATH === '/api/v1/account' && ($METHOD === 'PUT' || $METHOD === 'PATCH')) {
        $u = need_me();
        $in = body();
        // Update the account from the request body: every field that is a column is saved.
        // ⚠ VULNERABLE (mass assignment): wallet_balance is a column too, so the body can set it.
        //    A correct update would only touch display_name, vehicle_plate and phone.
        $cols = array_column(db()->query('SHOW COLUMNS FROM accounts')->fetchAll(), 'Field');
        $skip = ['id', 'email', 'password', 'password_hash', 'created_at'];
        $set = [];
        $vals = [];
        foreach ($in as $k => $v) {
            if (in_array($k, $skip, true) || !in_array($k, $cols, true) || !is_scalar($v)) continue;
            $set[] = "`$k` = ?";
            $vals[] = $v;
        }
        if ($set) {
            $vals[] = $u['id'];
            db()->prepare('UPDATE accounts SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($vals);
        }
        $st = db()->prepare('SELECT * FROM accounts WHERE id = ?');
        $st->execute([$u['id']]);
        out(['account' => account_view($st->fetch())]);
    }

    if ($PATH === '/api/v1/wallet' && $METHOD === 'GET') {
        $u = need_me();
        $st = db()->prepare('SELECT label, amount, created_at FROM ledger WHERE account_id = ? ORDER BY id DESC LIMIT 20');
        $st->execute([$u['id']]);
        out(['wallet_balance' => (float)$u['wallet_balance'], 'ledger' => $st->fetchAll()]);
    }

    if ($PATH === '/api/v1/zones' && $METHOD === 'GET') { need_me(); out(['zones' => array_values(ZONES)]); }

    if ($PATH === '/api/v1/sessions' && $METHOD === 'POST') {
        $u = need_me();
        $in = body();
        $zoneId = (int)($in['zone_id'] ?? 0);
        $hours = (int)($in['hours'] ?? 0);
        if (!isset(ZONES[$zoneId]) || $hours < 1 || $hours > 72) fail('Pick a zone and 1-72 hours.', 422);
        $zone = ZONES[$zoneId];
        $cost = round($zone['rate'] * $hours, 2);
        if ((float)$u['wallet_balance'] < $cost) fail('Insufficient wallet balance. Add money to your wallet to start this session.', 402, 'payment_required');
        db()->prepare('UPDATE accounts SET wallet_balance = wallet_balance - ? WHERE id = ?')->execute([$cost, $u['id']]);
        db()->prepare('INSERT INTO ledger (account_id,label,amount) VALUES (?,?,?)')->execute([$u['id'], 'Parking · ' . $zone['name'] . ' · ' . $hours . 'h', -$cost]);
        db()->prepare('INSERT INTO sessions_log (account_id,zone,hours,cost) VALUES (?,?,?,?)')->execute([$u['id'], $zone['name'], $hours, $cost]);
        $bal = db()->prepare('SELECT wallet_balance FROM accounts WHERE id = ?');
        $bal->execute([$u['id']]);
        out(['ok' => true, 'charged' => $cost, 'wallet_balance' => (float)$bal->fetchColumn(),
             'ticket' => strtoupper(substr($zone['code'], 0, 2)) . '-' . random_int(1000, 9999)], 201);
    }

    if ($PATH === '/api/v1/sessions' && $METHOD === 'GET') {
        $u = need_me();
        $st = db()->prepare('SELECT zone, hours, cost, created_at FROM sessions_log WHERE account_id = ? ORDER BY id DESC LIMIT 20');
        $st->execute([$u['id']]);
        out(['sessions' => $st->fetchAll()]);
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
<title><?= h($title) ?> · Parkly</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#0b1220; --muted:#64748b; --line:#e2e8f0; --bg:#f1f5f9; --brand:#2563eb; --brand-2:#1d4ed8; --ok:#059669; --bad:#dc2626; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--brand); text-decoration:none; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--line); }
  .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; color:var(--ink); }
  .logo i { width:30px; height:30px; border-radius:9px; background:linear-gradient(135deg,#3b82f6,#06b6d4); display:grid; place-items:center; color:#fff; font-style:normal; }
  .nav { display:flex; gap:18px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a:hover { color:var(--ink); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { background:var(--brand-2); } .btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); } .btn.sm { padding:7px 12px; font-size:13px; }
  .wrap { max-width:1000px; margin:0 auto; padding:30px 24px; }
  .grid { display:grid; grid-template-columns:1.4fr 1fr; gap:18px; align-items:start; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:22px; margin-bottom:18px; }
  .card h3 { margin:0 0 14px; font-size:15px; }
  .auth { max-width:420px; margin:52px auto; }
  .auth h1 { margin:0 0 6px; font-size:24px; } .auth p.sub { margin:0 0 20px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input,select { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font-family:inherit; font-size:15px; background:#fff; }
  input:focus,select:focus { outline:2px solid #bfdbfe; border-color:var(--brand); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:84px 20px 36px; }
  .hero h1 { font-size:44px; line-height:1.1; margin:0 0 16px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:540px; margin:0 auto 26px; }
  .muted { color:var(--muted); font-size:14px; } h2 { margin:0 0 4px; }
  .wallet { background:linear-gradient(135deg,#1e3a8a,#2563eb); color:#fff; border:0; }
  .wallet .bal { font-size:38px; font-weight:800; letter-spacing:-0.02em; margin:4px 0 2px; }
  .wallet .lbl { font-size:13px; opacity:.85; } .wallet .plate { font-size:13px; opacity:.85; margin-top:10px; }
  .led { font-size:13.5px; } .led .row { display:flex; justify-content:space-between; padding:9px 0; border-bottom:1px solid var(--line); }
  .led .row:last-child { border-bottom:0; } .pos { color:var(--ok); font-weight:600; } .neg { color:var(--bad); font-weight:600; }
  .zone { display:flex; justify-content:space-between; align-items:center; border:1px solid var(--line); border-radius:12px; padding:12px 14px; margin-bottom:10px; }
  .zone .z-name { font-weight:600; font-size:14px; } .zone .z-code { color:var(--muted); font-size:12.5px; }
  .zone .z-rate { font-weight:700; } .zone .z-rate span { font-weight:400; color:var(--muted); font-size:12px; }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card { margin:0; } .feat .card h3 { margin:0 0 6px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  .toast { font-size:13px; min-height:18px; margin-top:8px; } .toast.ok { color:var(--ok); } .toast.bad { color:var(--bad); }
  @media (max-width:760px) { .grid { grid-template-columns:1fr; } .top { padding:12px 16px; } .hero h1 { font-size:32px; } .nav { gap:12px; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'app' : '') ?>"><i>P</i> Parkly</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('app') ?>">Park</a>
    <a href="<?= url('settings') ?>">Settings</a>
    <span class="muted"><?= h($u['display_name']) ?></span>
    <a href="#" id="logout">Log out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Log in</a>
    <a class="btn" href="<?= url('signup') ?>">Get the app</a>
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
    page_open('Pay for parking in seconds', $u); ?>
<section class="hero">
  <h1>Parking, paid<br>from your phone.</h1>
  <p>Top up your Parkly wallet once, then start and stop parking sessions anywhere in the city - no coins, no tickets.</p>
  <a class="btn" href="<?= url($u ? 'app' : 'signup') ?>">Start parking</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Log in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>One wallet</h3><p>Top up once and park across every zone in the city.</p></div>
  <div class="card"><h3>By the hour</h3><p>Pay only for the time you park. Extend from your phone.</p></div>
  <div class="card"><h3>$5 to start</h3><p>New accounts get $5 of promo credit to try it out.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('app')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Log in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Create your Parkly account' : 'Welcome back' ?></h1>
  <p class="sub"><?= $signup ? 'Get $5 of promo credit to start.' : 'Log in to your Parkly wallet.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Name</label><input name="display_name" required autocomplete="name">
    <label>Vehicle plate</label><input name="vehicle_plate" placeholder="e.g. TEST-001">
<?php endif; ?>
    <label>Email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn" style="width:100%;margin-top:8px"><?= $signup ? 'Create account' : 'Log in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Log in</a>' : 'New to Parkly? <a href="' . url('signup') . '">Create an account</a>' ?>
  </p>
</div>
<?php page_close(); ?>
<script>
  document.getElementById('f').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = <?= $signup
        ? "{ display_name: f.get('display_name'), vehicle_plate: f.get('vehicle_plate'), email: f.get('email'), password: f.get('password') }"
        : "{ email: f.get('email'), password: f.get('password') }" ?>;
    try {
      await api('/api/v1/auth/<?= $signup ? 'signup' : 'login' ?>', { method: 'POST', body: JSON.stringify(payload) });
      location.href = BASE + '/app';
    } catch (err) { document.getElementById('err').textContent = err.message; }
  });
</script>
<?php exit;
}

if ($PATH === '/app') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Park', $u); ?>
<div class="wrap">
  <h2>Hi, <?= h(explode(' ', $u['display_name'])[0]) ?></h2>
  <p class="muted" style="margin-bottom:20px">Start a parking session from your wallet.</p>
  <div class="grid">
    <div>
      <div class="card">
        <h3>Start a parking session</h3>
        <form id="startf">
          <label>Zone</label>
          <select name="zone_id" id="zoneSel"></select>
          <label>Hours</label>
          <input name="hours" type="number" min="1" max="72" value="2">
          <div class="toast" id="startMsg"></div>
          <button class="btn" style="margin-top:12px">Start session · <span id="costPreview">—</span></button>
        </form>
      </div>
      <div class="card">
        <h3>Recent sessions</h3>
        <div class="led" id="sessions"><p class="muted">No sessions yet.</p></div>
      </div>
    </div>
    <div>
      <div class="card wallet">
        <div class="lbl">Wallet balance</div>
        <div class="bal" id="bal">—</div>
        <div class="plate">Plate · <?= h($u['vehicle_plate'] ?: 'not set') ?></div>
      </div>
      <div class="card">
        <h3>Wallet activity</h3>
        <div class="led" id="ledger"><p class="muted">Loading…</p></div>
      </div>
    </div>
  </div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  let ZONES = [];
  function updateCost() {
    const z = ZONES.find((x) => x.id == document.getElementById('zoneSel').value);
    const hours = Number(document.querySelector('[name=hours]').value) || 0;
    document.getElementById('costPreview').textContent = z ? money(z.rate * hours) : '—';
  }
  async function loadZones() {
    ZONES = (await api('/api/v1/zones')).zones;
    document.getElementById('zoneSel').innerHTML = ZONES.map((z) => `<option value="${z.id}">${esc(z.name)} — ${money(z.rate)}/hr</option>`).join('');
    updateCost();
  }
  async function loadWallet() {
    const w = await api('/api/v1/wallet');
    document.getElementById('bal').textContent = money(w.wallet_balance);
    document.getElementById('ledger').innerHTML = w.ledger.length ? w.ledger.map((l) =>
      `<div class="row"><span>${esc(l.label)}</span><span class="${l.amount < 0 ? 'neg' : 'pos'}">${l.amount < 0 ? '-' : '+'}${money(Math.abs(l.amount))}</span></div>`).join('') : '<p class="muted">No activity.</p>';
  }
  async function loadSessions() {
    const s = (await api('/api/v1/sessions')).sessions;
    document.getElementById('sessions').innerHTML = s.length ? s.map((x) =>
      `<div class="row"><span>${esc(x.zone)} · ${x.hours}h</span><span class="neg">${money(x.cost)}</span></div>`).join('') : '<p class="muted">No sessions yet.</p>';
  }
  document.getElementById('zoneSel').addEventListener('change', updateCost);
  document.querySelector('[name=hours]').addEventListener('input', updateCost);
  document.getElementById('startf').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const msg = document.getElementById('startMsg');
    try {
      const r = await api('/api/v1/sessions', { method: 'POST', body: JSON.stringify({ zone_id: Number(f.get('zone_id')), hours: Number(f.get('hours')) }) });
      msg.className = 'toast ok';
      msg.textContent = `Parked. Ticket ${r.ticket}, charged ${money(r.charged)}.`;
      loadWallet(); loadSessions();
    } catch (err) { msg.className = 'toast bad'; msg.textContent = err.message; }
  });
  loadZones(); loadWallet(); loadSessions();
</script>
<?php exit;
}

if ($PATH === '/settings') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Settings', $u); ?>
<div class="wrap" style="max-width:560px">
  <h2>Account settings</h2>
  <p class="muted" style="margin-bottom:18px">Update your name, vehicle plate and phone number.</p>
  <form class="card" id="sf">
    <label>Display name</label><input name="display_name">
    <label>Vehicle plate</label><input name="vehicle_plate" placeholder="e.g. TEST-001">
    <label>Phone</label><input name="phone" placeholder="e.g. +1 555-0100">
    <div class="toast" id="msg"></div>
    <button class="btn" style="margin-top:14px">Save changes</button>
  </form>
</div>
<?php page_close(); ?>
<script>
  async function load() {
    const { account } = await api('/api/v1/account');
    const f = document.getElementById('sf');
    ['display_name', 'vehicle_plate', 'phone'].forEach((k) => f[k].value = account[k] || '');
  }
  document.getElementById('sf').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const msg = document.getElementById('msg');
    try {
      await api('/api/v1/account', { method: 'PUT', body: JSON.stringify({ display_name: f.get('display_name'), vehicle_plate: f.get('vehicle_plate'), phone: f.get('phone') }) });
      msg.className = 'toast ok'; msg.textContent = 'Saved.';
    } catch (err) { msg.className = 'toast bad'; msg.textContent = err.message; }
  });
  load();
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Parkly</a></p></div>';
page_close();
