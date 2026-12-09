<?php
// ============================================================
// Tasklane — team task manager (Mass Assignment, Easy)
//
// The sign-up form only sends {name, email, password, company}. The API builds
// the new user straight from the JSON body ("autobinding"): every key that
// matches a column of the users table is saved, including `role` and `plan`.
//
//   POST /api/v1/auth/signup  {"name":..,"email":..,"password":..,"role":"admin"}
//   -> the new account is a Tasklane staff admin
//   -> /admin and GET /api/v1/admin/customers show every customer's contact,
//      billing address, card and login details.
//
// Fix: build the user from an allow-list of fields (name, email, password,
// company) and set role/plan on the server.
// ============================================================

session_name('TLSESSID');
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

// ── Request path (works at the vhost root and under /subdomains/tasklane) ──
function lab_base(): string {
    return rtrim(str_replace('index.php', '', $_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/');
}
function lab_path(): string {
    $base = lab_base();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    return '/' . trim(rawurldecode($path), '/');
}
$BASE   = lab_base();
$PATH   = lab_path();
$METHOD = $_SERVER['REQUEST_METHOD'] ?? 'GET';
function url(string $p = ''): string { return lab_base() . '/' . ltrim($p, '/'); }
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// ── Database (own DB, created + seeded on first use) ──
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false];
    $root = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '', $opt);
    $root->exec('CREATE DATABASE IF NOT EXISTS `tasklane_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=tasklane_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        company VARCHAR(120) DEFAULT '',
        role VARCHAR(20) NOT NULL DEFAULT 'member',
        plan VARCHAR(20) NOT NULL DEFAULT 'free',
        phone VARCHAR(40) DEFAULT '',
        billing_address VARCHAR(255) DEFAULT '',
        card_brand VARCHAR(20) DEFAULT '',
        card_last4 VARCHAR(4) DEFAULT '',
        last_login_ip VARCHAR(45) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        title VARCHAR(200) NOT NULL,
        list VARCHAR(40) NOT NULL DEFAULT 'To do',
        done TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) return;

    // name, email, password, company, role, plan, phone, billing address, card brand, last4, last ip
    $seed = [
        ['Rachel Kim',      'rachel.kim@tasklane.io',        'Tl!Staff-Rk#2026', 'Tasklane',               'admin',  'internal',   '+1 (415) 555-0142', '500 Howard St, Floor 4, San Francisco, CA 94105', '',     '',     '10.20.1.14'],
        ['Owen Patel',      'owen.patel@tasklane.io',        'Tl!Supp0rt-Op26',  'Tasklane',               'admin',  'internal',   '+1 (415) 555-0178', '500 Howard St, Floor 4, San Francisco, CA 94105', '',     '',     '10.20.1.31'],
        ['Hannah Brooks',   'hannah@northwindstudio.co',     'N0rthw!nd-Hb',     'Northwind Studio',       'member', 'business',   '+1 (503) 555-0119', '2218 NW Flanders St, Portland, OR 97210',         'Visa', '4417', '73.25.188.40'],
        ['Tomás Herrera',   'tomas@herrera-logistics.mx',    'Herr3ra!Log',      'Herrera Logistics',      'member', 'business',   '+52 55 5550 2231',  'Av. Insurgentes Sur 1602, CDMX 03940, MX',         'Mastercard', '8820', '187.190.44.12'],
        ['Priya Raman',     'priya.raman@lumenhealth.org',   'Lum3n#Pr2026',     'Lumen Health Clinic',    'member', 'enterprise', '+1 (617) 555-0163', '75 Francis St, Suite 210, Boston, MA 02115',      'Amex', '1009', '146.115.8.201'],
        ['Jonas Weber',     'j.weber@kraftwerk-design.de',   'Kr@ftw3rk-JW',     'Kraftwerk Design GmbH',  'member', 'pro',        '+49 30 5557 1820',  'Torstraße 109, 10119 Berlin, DE',                 'Visa', '6631', '84.190.21.77'],
        ['Aaliyah Johnson', 'aaliyah@brightpathtutoring.com','Br!ghtP@th22',     'BrightPath Tutoring',    'member', 'pro',        '+1 (404) 555-0187', '1180 Peachtree St NE, Atlanta, GA 30309',         'Visa', '2294', '68.98.140.3'],
        ['Kenji Mori',      'kenji.mori@harbor-coffee.jp',   'H@rb0rK3nji',      'Harbor Coffee Roasters', 'member', 'free',       '+81 3-5550-4471',   '2-14-6 Jingumae, Shibuya-ku, Tokyo 150-0001, JP', '',     '',     '126.72.15.88'],
    ];
    $ins = $pdo->prepare('INSERT INTO users (name,email,password_hash,company,role,plan,phone,billing_address,card_brand,card_last4,last_login_ip)
                          VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $task = $pdo->prepare('INSERT INTO tasks (user_id,title,list,done) VALUES (?,?,?,?)');
    foreach ($seed as $u) {
        $ins->execute([$u[0], $u[1], password_hash($u[2], PASSWORD_DEFAULT), $u[3], $u[4], $u[5], $u[6], $u[7], $u[8], $u[9], $u[10]]);
        $id = (int)$pdo->lastInsertId();
        foreach ([['Weekly planning', 'To do', 0], ['Client review call', 'In progress', 0], ['Send invoices', 'Done', 1]] as $t) {
            $task->execute([$id, $t[0], $t[1], $t[2]]);
        }
    }
}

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
    $raw = file_get_contents('php://input');
    $j = json_decode((string)$raw, true);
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
function is_staff(array $u): bool { return in_array($u['role'], ['admin', 'owner'], true); }
function public_user(array $u): array {
    return ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'company' => $u['company'],
            'role' => $u['role'], 'plan' => $u['plan'], 'created_at' => $u['created_at']];
}

// ============================================================
// API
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

        // Build the user from the request: every field that is a users column is saved.
        // ⚠ VULNERABLE (mass assignment): role, plan, ... are columns too, so they're taken from the body.
        $cols = array_column(db()->query('SHOW COLUMNS FROM users')->fetchAll(), 'Field');
        $data = $in;
        unset($data['password'], $data['id'], $data['created_at']);
        $data['name'] = $name;
        $data['email'] = $email;
        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        $data['last_login_ip'] = $_SERVER['REMOTE_ADDR'] ?? '';
        $data = array_filter($data, fn($k) => in_array($k, $cols, true) && is_scalar($data[$k]), ARRAY_FILTER_USE_KEY);
        $sql = 'INSERT INTO users (`' . implode('`,`', array_keys($data)) . '`) VALUES (' . implode(',', array_fill(0, count($data), '?')) . ')';
        db()->prepare($sql)->execute(array_values($data));
        $id = (int)db()->lastInsertId();
        $t = db()->prepare('INSERT INTO tasks (user_id,title,list) VALUES (?,?,?)');
        foreach ([['Invite your team', 'To do'], ['Create your first project', 'To do'], ['Explore Tasklane', 'In progress']] as $x) $t->execute([$id, $x[0], $x[1]]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        $st = db()->prepare('SELECT * FROM users WHERE id = ?');
        $st->execute([$id]);
        out(['user' => public_user($st->fetch())], 201);
    }

    if ($PATH === '/api/v1/auth/login' && $METHOD === 'POST') {
        $in = body();
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([strtolower(trim((string)($in['email'] ?? '')))]);
        $u = $st->fetch();
        if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) fail('Incorrect email or password.', 401, 'unauthorized');
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        db()->prepare('UPDATE users SET last_login_ip = ? WHERE id = ?')->execute([$_SERVER['REMOTE_ADDR'] ?? '', $u['id']]);
        out(['user' => public_user($u)]);
    }

    if ($PATH === '/api/v1/auth/logout' && $METHOD === 'POST') { $_SESSION = []; session_destroy(); out(['ok' => true]); }

    if ($PATH === '/api/v1/users/me' && $METHOD === 'GET') out(['user' => public_user(need_me())]);

    if ($PATH === '/api/v1/tasks') {
        $u = need_me();
        if ($METHOD === 'POST') {
            $title = trim((string)(body()['title'] ?? ''));
            if ($title === '') fail('Task title is required.', 422);
            db()->prepare('INSERT INTO tasks (user_id,title) VALUES (?,?)')->execute([$u['id'], mb_substr($title, 0, 200)]);
        }
        $st = db()->prepare('SELECT id,title,list,done,created_at FROM tasks WHERE user_id = ? ORDER BY id DESC');
        $st->execute([$u['id']]);
        out(['tasks' => $st->fetchAll()]);
    }

    if (preg_match('#^/api/v1/tasks/(\d+)$#', $PATH, $m) && $METHOD === 'PATCH') {
        $u = need_me();
        $done = !empty(body()['done']) ? 1 : 0;
        db()->prepare('UPDATE tasks SET done = ?, list = IF(? = 1, "Done", "To do") WHERE id = ? AND user_id = ?')->execute([$done, $done, $m[1], $u['id']]);
        out(['ok' => true]);
    }

    // Staff console data
    if ($PATH === '/api/v1/admin/customers' && $METHOD === 'GET') {
        $u = need_me();
        if (!is_staff($u)) fail('Staff access required.', 403, 'forbidden');
        $rows = db()->query('SELECT id,name,email,company,role,plan,phone,billing_address,card_brand,card_last4,last_login_ip,created_at FROM users ORDER BY id')->fetchAll();
        out(['customers' => $rows, 'total' => count($rows)]);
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
<title><?= h($title) ?> · Tasklane</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#1e1b4b; --muted:#6b7280; --line:#e5e7eb; --bg:#f7f7fb; --brand:#5b5bd6; --brand-2:#4338ca; --ok:#059669; --bad:#dc2626; }
  * { box-sizing: border-box; }
  body { margin:0; font-family:'Plus Jakarta Sans',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--brand); text-decoration:none; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--line); }
  .logo { display:flex; align-items:center; gap:10px; font-weight:800; font-size:19px; color:var(--ink); }
  .logo i { width:30px; height:30px; border-radius:9px; background:linear-gradient(135deg,#6366f1,#8b5cf6); display:grid; place-items:center; color:#fff; font-style:normal; font-size:15px; }
  .nav { display:flex; gap:18px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a.on, .nav a:hover { color:var(--ink); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { background:var(--brand-2); } .btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); }
  .wrap { max-width:1040px; margin:0 auto; padding:32px 24px; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:24px; }
  .auth { max-width:420px; margin:56px auto; }
  .auth h1 { margin:0 0 6px; font-size:24px; } .auth p.sub { margin:0 0 22px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font-family:inherit; font-size:15px; }
  input:focus { outline:2px solid #c7d2fe; border-color:var(--brand); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:84px 20px 40px; }
  .hero h1 { font-size:46px; line-height:1.1; margin:0 0 16px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:560px; margin:0 auto 28px; }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card h3 { margin:0 0 6px; font-size:16px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  .board { display:grid; grid-template-columns:repeat(auto-fit,minmax(240px,1fr)); gap:16px; }
  .col h4 { margin:0 0 10px; font-size:13px; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); }
  .task { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px; margin-bottom:10px; display:flex; gap:10px; align-items:center; font-size:14px; }
  .task input { width:auto; } .task.done span { text-decoration:line-through; color:var(--muted); }
  .row { display:flex; gap:10px; margin-bottom:20px; } .row input { flex:1; }
  table { width:100%; border-collapse:collapse; font-size:13px; }
  th, td { text-align:left; padding:10px 12px; border-bottom:1px solid var(--line); vertical-align:top; }
  th { font-size:11px; text-transform:uppercase; letter-spacing:.06em; color:var(--muted); background:#fafafa; }
  .pill { display:inline-block; padding:2px 8px; border-radius:999px; font-size:12px; font-weight:600; background:#eef2ff; color:var(--brand-2); }
  .mono { font-family:ui-monospace,Menlo,Consolas,monospace; font-size:12px; }
  h2 { margin:0 0 4px; } .muted { color:var(--muted); font-size:14px; }
  @media (max-width:640px) { .top { padding:12px 16px; } .hero h1 { font-size:32px; } .nav { gap:12px; } table { display:block; overflow-x:auto; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'app' : '') ?>"><i>✓</i> Tasklane</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('app') ?>">My tasks</a>
<?php if (is_staff($u)): ?>    <a href="<?= url('admin') ?>">Staff console</a>
<?php endif; ?>
    <span class="muted"><?= h($u['name']) ?></span>
    <a href="#" id="logout">Log out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Log in</a>
    <a class="btn" href="<?= url('signup') ?>">Start free</a>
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
    page_open('Plan work together', $u); ?>
<section class="hero">
  <h1>Your team's work,<br>in one calm place.</h1>
  <p>Tasklane keeps projects, tasks and deadlines organised so your team always knows what's next.</p>
  <a class="btn" href="<?= url($u ? 'app' : 'signup') ?>">Get started for free</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Log in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>Boards & lists</h3><p>Move tasks from To do to Done in one click.</p></div>
  <div class="card"><h3>Built for teams</h3><p>Invite your whole company and share projects.</p></div>
  <div class="card"><h3>Plans that scale</h3><p>Free for small teams. Pro and Business when you grow.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('app')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Log in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Create your account' : 'Welcome back' ?></h1>
  <p class="sub"><?= $signup ? 'Free forever for small teams.' : 'Log in to your Tasklane workspace.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Full name</label><input name="name" required autocomplete="name">
    <label>Company</label><input name="company" autocomplete="organization">
<?php endif; ?>
    <label>Work email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn" style="width:100%;margin-top:8px"><?= $signup ? 'Create account' : 'Log in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Log in</a>' : 'New to Tasklane? <a href="' . url('signup') . '">Create an account</a>' ?>
  </p>
</div>
<?php page_close(); ?>
<script>
  document.getElementById('f').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = <?= $signup
        ? "{ name: f.get('name'), company: f.get('company'), email: f.get('email'), password: f.get('password') }"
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
    page_open('My tasks', $u); ?>
<div class="wrap">
  <h2>Good to see you, <?= h(explode(' ', $u['name'])[0]) ?></h2>
  <p class="muted" style="margin-bottom:22px"><?= h($u['company'] ?: 'Personal workspace') ?> · <span class="pill"><?= h(ucfirst($u['plan'])) ?> plan</span></p>
  <form class="row" id="add"><input name="title" placeholder="Add a task and press Enter" maxlength="200"><button class="btn">Add task</button></form>
  <div class="board" id="board"></div>
</div>
<?php page_close(); ?>
<script>
  const lists = ['To do', 'In progress', 'Done'];
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  function render(tasks) {
    document.getElementById('board').innerHTML = lists.map((l) => `<div class="col"><h4>${l}</h4>` +
      tasks.filter((t) => t.list === l).map((t) => `<label class="task${t.done ? ' done' : ''}"><input type="checkbox" data-id="${t.id}"${t.done ? ' checked' : ''}><span>${esc(t.title)}</span></label>`).join('') + '</div>').join('');
  }
  async function load() { render((await api('/api/v1/tasks')).tasks); }
  document.getElementById('board').addEventListener('change', async (e) => {
    if (!e.target.dataset.id) return;
    await api('/api/v1/tasks/' + e.target.dataset.id, { method: 'PATCH', body: JSON.stringify({ done: e.target.checked }) });
    load();
  });
  document.getElementById('add').addEventListener('submit', async (e) => {
    e.preventDefault();
    const title = e.target.title.value.trim();
    if (!title) return;
    render((await api('/api/v1/tasks', { method: 'POST', body: JSON.stringify({ title }) })).tasks);
    e.target.reset();
  });
  load();
</script>
<?php exit;
}

if ($PATH === '/admin') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    if (!is_staff($u)) {
        http_response_code(403);
        page_open('Access denied', $u);
        echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>403 · Staff only</h2><p class="muted">The staff console is limited to Tasklane employees.</p></div>';
        page_close();
        exit;
    }
    page_open('Staff console', $u); ?>
<div class="wrap" style="max-width:1280px">
  <h2>Staff console</h2>
  <p class="muted" style="margin-bottom:18px">All Tasklane accounts · <span id="total">…</span> customers</p>
  <div class="card" style="padding:0;overflow:hidden"><table>
    <thead><tr><th>ID</th><th>Customer</th><th>Company / plan</th><th>Phone</th><th>Billing address</th><th>Card</th><th>Last login IP</th></tr></thead>
    <tbody id="rows"></tbody>
  </table></div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  api('/api/v1/admin/customers').then((d) => {
    document.getElementById('total').textContent = d.total;
    document.getElementById('rows').innerHTML = d.customers.map((c) => `<tr>
      <td class="mono">${c.id}</td>
      <td><strong>${esc(c.name)}</strong><br><span class="muted">${esc(c.email)}</span></td>
      <td>${esc(c.company)}<br><span class="pill">${esc(c.plan)}</span> <span class="pill">${esc(c.role)}</span></td>
      <td>${esc(c.phone)}</td><td>${esc(c.billing_address)}</td>
      <td>${c.card_last4 ? esc(c.card_brand) + ' •••• ' + esc(c.card_last4) : '—'}</td>
      <td class="mono">${esc(c.last_login_ip)}</td></tr>`).join('');
  });
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Tasklane</a></p></div>';
page_close();
