<?php
// ============================================================
// Streamly - movie & show streaming service (Mass Assignment, Medium)
//
// New accounts are on the Free plan. The catalog lists Premium titles, but a Free
// user who tries to play one is told to upgrade, and the stream endpoint refuses to
// return the playback URL. Upgrading is supposed to go through billing.
//
// The profile settings form sends {display_name, avatar}, but
// PUT /api/v1/profile auto-binds every key of the body that matches a users column
// ("mass assignment"), and users has an `account_status` column that gates Premium.
// So a Free user can set their own status to "premium" and unlock every title for
// free.
//
//   PUT  /api/v1/profile {"account_status":"premium"}   -> now a premium account
//   GET  /api/v1/titles/9/stream                         -> premium playback URL returned
//
// Fix: account_status must only ever change through the billing flow. Build the
// profile update from an allow-list (display_name, avatar) and ignore everything
// else in the body.
// ============================================================

session_name('SMSESSID');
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
    $root->exec('CREATE DATABASE IF NOT EXISTS `streamly_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=streamly_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        display_name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        avatar VARCHAR(8) DEFAULT '🍿',
        account_status VARCHAR(20) NOT NULL DEFAULT 'free',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
}

// Catalog (static reference data). `premium` titles need a premium account to play.
const TITLES = [
    1 => ['id' => 1, 'title' => 'Open Road',          'year' => 2019, 'genre' => 'Drama',     'premium' => false],
    2 => ['id' => 2, 'title' => 'The Quiet Harbor',   'year' => 2021, 'genre' => 'Mystery',   'premium' => false],
    3 => ['id' => 3, 'title' => 'Paper Planets',      'year' => 2018, 'genre' => 'Family',    'premium' => false],
    4 => ['id' => 4, 'title' => 'Signal Lost',        'year' => 2022, 'genre' => 'Thriller',  'premium' => false],
    7 => ['id' => 7, 'title' => 'Nebula Drift',       'year' => 2024, 'genre' => 'Sci-Fi',    'premium' => true],
    8 => ['id' => 8, 'title' => 'Crown of Ash',       'year' => 2025, 'genre' => 'Fantasy',   'premium' => true],
    9 => ['id' => 9, 'title' => 'Midnight Protocol',  'year' => 2025, 'genre' => 'Action',    'premium' => true],
    10 => ['id' => 10, 'title' => 'The Last Archive', 'year' => 2024, 'genre' => 'Documentary', 'premium' => true],
];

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
function is_premium(array $u): bool { return strtolower((string)$u['account_status']) === 'premium'; }
function user_view(array $u): array {
    return ['id' => (int)$u['id'], 'display_name' => $u['display_name'], 'email' => $u['email'],
            'avatar' => $u['avatar'], 'account_status' => $u['account_status'], 'premium' => is_premium($u)];
}
function title_view(array $t, bool $premiumUser): array {
    return ['id' => $t['id'], 'title' => $t['title'], 'year' => $t['year'], 'genre' => $t['genre'],
            'premium' => $t['premium'], 'playable' => (!$t['premium'] || $premiumUser)];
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
        $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) fail('An account with this email already exists.', 409);
        // Signup always creates a Free account - the status is fixed here, not taken from the body.
        db()->prepare("INSERT INTO users (display_name,email,password_hash,account_status) VALUES (?,?,?,'free')")
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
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

    if ($PATH === '/api/v1/profile' && ($METHOD === 'PUT' || $METHOD === 'PATCH')) {
        $u = need_me();
        $in = body();
        // Update the profile from the request body: every field that is a column is saved.
        // ⚠ VULNERABLE (mass assignment): account_status is a column too, so the body can
        //    flip a Free account to "premium". A correct update would only touch
        //    display_name and avatar; account_status belongs to the billing flow.
        $cols = array_column(db()->query('SHOW COLUMNS FROM users')->fetchAll(), 'Field');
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
            db()->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($vals);
        }
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$u['id']]);
        out(['user' => user_view($st->fetch())]);
    }

    if ($PATH === '/api/v1/titles' && $METHOD === 'GET') {
        $u = need_me();
        $prem = is_premium($u);
        out(['titles' => array_map(fn($t) => title_view($t, $prem), array_values(TITLES))]);
    }

    // Playback URL for a single title. Premium titles require a premium account.
    if (preg_match('#^/api/v1/titles/(\d+)/stream$#', $PATH, $m) && $METHOD === 'GET') {
        $u = need_me();
        $tid = (int)$m[1];
        if (!isset(TITLES[$tid])) fail('No such title.', 404, 'not_found');
        $t = TITLES[$tid];
        if ($t['premium'] && !is_premium($u))
            fail('This title is for Premium members. Upgrade to watch.', 403, 'upgrade_required');
        // Obviously-fake placeholder playback data.
        out(['title' => $t['title'], 'stream' => [
            'manifest_url' => 'https://cdn.streamly.example/vod/' . $tid . '/master.m3u8?token=DEMO-' . strtoupper(bin2hex(random_bytes(4))),
            'drm' => $t['premium'] ? 'widevine-demo' : 'none',
            'quality' => $t['premium'] ? '4K HDR' : '1080p',
            'duration_min' => 90 + ($tid * 3),
        ]]);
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
<title><?= h($title) ?> · Streamly</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#eef1f6; --muted:#9aa3b2; --line:#232838; --bg:#0b0e16; --panel:#141a28; --brand:#8b5cf6; --brand-2:#7c3aed; --gold:#f5c451; --ok:#34d399; --bad:#fb7185; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--ink); text-decoration:none; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:rgba(11,14,22,.9); border-bottom:1px solid var(--line); position:sticky; top:0; z-index:5; backdrop-filter:blur(8px); }
  .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; }
  .logo i { width:30px; height:30px; border-radius:9px; background:linear-gradient(135deg,#8b5cf6,#ec4899); display:grid; place-items:center; color:#fff; font-style:normal; }
  .nav { display:flex; gap:18px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a:hover { color:var(--ink); }
  .pill { font-size:11px; font-weight:800; letter-spacing:.04em; text-transform:uppercase; padding:3px 9px; border-radius:999px; }
  .pill.free { background:#1e2638; color:#9aa3b2; } .pill.prem { background:rgba(245,196,81,.16); color:var(--gold); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { background:var(--brand-2); } .btn.ghost { background:transparent; color:var(--ink); border:1px solid var(--line); } .btn.sm { padding:7px 12px; font-size:13px; }
  .btn.gold { background:var(--gold); color:#2a1f05; }
  .wrap { max-width:1080px; margin:0 auto; padding:28px 24px; }
  .card { background:var(--panel); border:1px solid var(--line); border-radius:16px; padding:22px; margin-bottom:18px; }
  .card h3 { margin:0 0 14px; font-size:15px; }
  .auth { max-width:420px; margin:52px auto; }
  .auth h1 { margin:0 0 6px; font-size:24px; } .auth p.sub { margin:0 0 20px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font-family:inherit; font-size:15px; background:#0e131f; color:var(--ink); }
  input:focus { outline:2px solid #4c3a8a; border-color:var(--brand); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:76px 20px 30px; }
  .hero h1 { font-size:44px; line-height:1.08; margin:0 0 16px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:560px; margin:0 auto 26px; }
  .muted { color:var(--muted); font-size:14px; } h2 { margin:0 0 4px; }
  .rail h3 { margin:22px 0 12px; font-size:16px; }
  .shelf { display:grid; grid-template-columns:repeat(auto-fill,minmax(188px,1fr)); gap:16px; }
  .tile { border:1px solid var(--line); border-radius:14px; overflow:hidden; background:var(--panel); }
  .tile .poster { height:112px; background:linear-gradient(135deg,#1b2233,#2a2140); display:grid; place-items:center; font-size:30px; position:relative; }
  .tile .lock { position:absolute; top:8px; right:8px; font-size:14px; }
  .tile .meta { padding:12px 14px; } .tile .tn { font-weight:700; font-size:14.5px; } .tile .tm { color:var(--muted); font-size:12.5px; margin:2px 0 10px; }
  .toast { font-size:13px; min-height:18px; margin-top:10px; } .toast.ok { color:var(--ok); } .toast.bad { color:var(--bad); }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card { margin:0; } .feat .card h3 { margin:0 0 6px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  .player { background:#000; border:1px solid var(--line); border-radius:14px; padding:26px; font-family:ui-monospace,Menlo,monospace; font-size:13px; color:#a7f3d0; white-space:pre-wrap; word-break:break-all; }
  @media (max-width:820px) { .top { padding:12px 16px; } .hero h1 { font-size:30px; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'watch' : '') ?>"><i>S</i> Streamly</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('watch') ?>">Browse</a>
    <a href="<?= url('account') ?>">Account</a>
    <span class="pill <?= is_premium($u) ? 'prem' : 'free' ?>"><?= is_premium($u) ? 'Premium' : 'Free' ?></span>
    <a href="#" id="logout">Log out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Log in</a>
    <a class="btn" href="<?= url('signup') ?>">Join free</a>
<?php endif; ?>
  </nav>
</header>
<?php }

function page_close(): void { ?>
<script>
  const BASE = <?= json_encode(lab_base()) ?>;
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
    page_open('Stream it all', $u); ?>
<section class="hero">
  <h1>Thousands of titles.<br>One subscription.</h1>
  <p>Streamly brings movies and shows to every screen. Start free, then go Premium for 4K and the latest releases.</p>
  <a class="btn" href="<?= url($u ? 'watch' : 'signup') ?>">Start watching</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Log in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>Free to join</h3><p>A rotating selection of titles, no card required.</p></div>
  <div class="card"><h3>Premium 4K</h3><p>New releases in 4K HDR for Premium members.</p></div>
  <div class="card"><h3>Any screen</h3><p>Phone, tablet, laptop or TV — pick up where you left off.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('watch')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Log in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Join Streamly' : 'Welcome back' ?></h1>
  <p class="sub"><?= $signup ? 'Create a free account and start watching.' : 'Log in to keep watching.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Name</label><input name="display_name" required autocomplete="name">
<?php endif; ?>
    <label>Email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn" style="width:100%;margin-top:8px"><?= $signup ? 'Create free account' : 'Log in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Log in</a>' : 'New to Streamly? <a href="' . url('signup') . '">Join free</a>' ?>
  </p>
</div>
<?php page_close(); ?>
<script>
  document.getElementById('f').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = <?= $signup
        ? "{ display_name: f.get('display_name'), email: f.get('email'), password: f.get('password') }"
        : "{ email: f.get('email'), password: f.get('password') }" ?>;
    try {
      await api('/api/v1/auth/<?= $signup ? 'signup' : 'login' ?>', { method: 'POST', body: JSON.stringify(payload) });
      location.href = BASE + '/watch';
    } catch (err) { document.getElementById('err').textContent = err.message; }
  });
</script>
<?php exit;
}

if ($PATH === '/watch') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Browse', $u); ?>
<div class="wrap">
  <h2>Browse</h2>
  <p class="muted" style="margin-bottom:6px">Tap a title to play. Premium titles need a Premium account.</p>
  <div class="rail">
    <h3>Included with Free</h3>
    <div class="shelf" id="freeShelf"></div>
    <h3>Premium <span class="pill prem" style="vertical-align:middle">Premium</span></h3>
    <div class="shelf" id="premShelf"></div>
  </div>
  <div class="card" id="playerCard" style="display:none;margin-top:22px">
    <h3 id="playerTitle">Now playing</h3>
    <div class="player" id="player"></div>
  </div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  function tileHtml(t) {
    return `<div class="tile">
      <div class="poster">🎬${t.playable ? '' : '<span class="lock">🔒</span>'}</div>
      <div class="meta"><div class="tn">${esc(t.title)}</div><div class="tm">${t.year} · ${esc(t.genre)}</div>
        <button class="btn sm ${t.playable ? '' : 'ghost'}" data-play="${t.id}" style="width:100%">${t.playable ? '▶ Play' : '🔒 Premium'}</button></div>
    </div>`;
  }
  async function play(id) {
    const card = document.getElementById('playerCard'), box = document.getElementById('player');
    try {
      const r = await api('/api/v1/titles/' + id + '/stream');
      document.getElementById('playerTitle').textContent = 'Now playing · ' + r.title;
      box.textContent = JSON.stringify(r.stream, null, 2);
      card.style.display = 'block'; card.scrollIntoView({ behavior: 'smooth' });
    } catch (err) {
      document.getElementById('playerTitle').textContent = 'Playback blocked';
      box.textContent = err.message; card.style.display = 'block';
    }
  }
  async function load() {
    const { titles } = await api('/api/v1/titles');
    document.getElementById('freeShelf').innerHTML = titles.filter((t) => !t.premium).map(tileHtml).join('');
    document.getElementById('premShelf').innerHTML = titles.filter((t) => t.premium).map(tileHtml).join('');
    document.querySelectorAll('[data-play]').forEach((b) => b.addEventListener('click', () => play(b.dataset.play)));
  }
  load();
</script>
<?php exit;
}

if ($PATH === '/account') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Account', $u); ?>
<div class="wrap" style="max-width:560px">
  <h2>Account</h2>
  <p class="muted" style="margin-bottom:18px">Your plan is
    <span class="pill <?= is_premium($u) ? 'prem' : 'free' ?>"><?= is_premium($u) ? 'Premium' : 'Free' ?></span>.
    <?= is_premium($u) ? 'Enjoy 4K and every new release.' : 'Upgrade to unlock Premium titles.' ?></p>
  <form class="card" id="pf">
    <label>Display name</label><input name="display_name">
    <label>Avatar (one emoji)</label><input name="avatar" maxlength="8" placeholder="🍿">
    <div class="toast" id="msg"></div>
    <button class="btn" style="margin-top:14px">Save profile</button>
  </form>
  <div class="card">
    <h3>Streamly Premium</h3>
    <p class="muted" style="margin:0 0 14px">4K HDR, new releases, downloads. Billed monthly.</p>
    <button class="btn gold" id="upgrade" <?= is_premium($u) ? 'disabled' : '' ?>><?= is_premium($u) ? 'You are Premium' : 'Upgrade — $12.99/mo' ?></button>
    <div class="toast" id="upmsg"></div>
  </div>
</div>
<?php page_close(); ?>
<script>
  async function load() {
    const { user } = await api('/api/v1/me');
    const f = document.getElementById('pf');
    f.display_name.value = user.display_name || '';
    f.avatar.value = user.avatar || '';
  }
  document.getElementById('pf').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const msg = document.getElementById('msg');
    try {
      await api('/api/v1/profile', { method: 'PUT', body: JSON.stringify({ display_name: f.get('display_name'), avatar: f.get('avatar') }) });
      msg.className = 'toast ok'; msg.textContent = 'Saved.';
    } catch (err) { msg.className = 'toast bad'; msg.textContent = err.message; }
  });
  document.getElementById('upgrade')?.addEventListener('click', () => {
    const m = document.getElementById('upmsg');
    m.className = 'toast bad'; m.textContent = 'Billing is not available in this demo. Premium can only be activated through checkout.';
  });
  load();
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Streamly</a></p></div>';
page_close();
