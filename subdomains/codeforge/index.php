<?php
// ============================================================
// Codeforge - code hosting / git platform (Mass Assignment, Medium)
//
// Repos belong to the "acme-platform" workspace. Every member can SEE the repo
// list (including private repo names) and has write access to edit a repo's
// settings - but the FILES of a private repo are only returned to its owner.
//
// The "repo settings" form only sends {name, description, default_branch}, yet
// PATCH /api/v1/repos/{id} builds the update straight from the JSON body
// ("autobinding"). owner_id is a column too, so a member can reassign any repo
// to themselves and then read its private files.
//
//   GET   /api/v1/workspace/repos         -> every repo's metadata (find the id)
//   GET   /api/v1/repos/3                  -> metadata, but files are owner-only
//   PATCH /api/v1/repos/3 {"owner_id": me} -> you are now the owner
//   GET   /api/v1/repos/3                  -> files + their (fake) secrets
//
// This is the 2012 GitHub mass-assignment bug: a write you are allowed to make
// carries a field (owner_id) that silently escalates it to a takeover.
//
// All secrets in the seeded files are obviously-fake placeholders.
//
// Fix: build the settings update from an allow-list (name, description,
// default_branch). owner_id only changes through an explicit transfer flow that
// checks the current owner.
// ============================================================

session_name('CFSESSID');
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
    $root->exec('CREATE DATABASE IF NOT EXISTS `codeforge_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=codeforge_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        handle VARCHAR(60) NOT NULL UNIQUE,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS repos (
        id INT AUTO_INCREMENT PRIMARY KEY,
        owner_id INT NOT NULL,
        name VARCHAR(120) NOT NULL,
        description VARCHAR(255) DEFAULT '',
        visibility VARCHAR(20) NOT NULL DEFAULT 'private',
        default_branch VARCHAR(60) NOT NULL DEFAULT 'main',
        stars INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS repo_files (
        id INT AUTO_INCREMENT PRIMARY KEY,
        repo_id INT NOT NULL,
        path VARCHAR(160) NOT NULL,
        content MEDIUMTEXT NOT NULL
    )");
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) return;

    // Workspace owner bot account (id 1). Members sign up as id >= 2.
    $pdo->prepare('INSERT INTO users (name,handle,email,password_hash) VALUES (?,?,?,?)')
        ->execute(['acme-platform', 'acme-platform', 'bot@acme.example', password_hash('Not-A-Login-' . bin2hex(random_bytes(8)), PASSWORD_DEFAULT)]);
    $acme = (int)$pdo->lastInsertId();

    $repo = $pdo->prepare('INSERT INTO repos (owner_id,name,description,visibility,default_branch,stars) VALUES (?,?,?,?,?,?)');
    $file = $pdo->prepare('INSERT INTO repo_files (repo_id,path,content) VALUES (?,?,?)');

    // Public repo - anyone can read its files.
    $repo->execute([$acme, 'docs', 'Public developer documentation for the acme-platform APIs.', 'public', 'main', 128]);
    $docsId = (int)$pdo->lastInsertId();
    $file->execute([$docsId, 'README.md', "# acme-platform docs\n\nPublic documentation. Start at /guides/quickstart.\n"]);
    $file->execute([$docsId, 'guides/quickstart.md', "# Quickstart\n\n1. Create an API client.\n2. Get a sandbox token.\n3. Call the API.\n"]);

    // Private repo - the target. Files hold OBVIOUSLY-FAKE placeholder secrets.
    $repo->execute([$acme, 'payments-service', 'Internal payments microservice. Do not share outside the team.', 'private', 'main', 0]);
    $payId = (int)$pdo->lastInsertId();
    $file->execute([$payId, 'README.md', "# payments-service\n\nInternal service. Config lives in `.env`. Deploy notes in `DEPLOY.md`.\n"]);
    $file->execute([$payId, '.env', implode("\n", [
        '# PLACEHOLDER / FAKE values for a training lab - not real credentials',
        'DATABASE_URL=postgres://demo_user:demo_pass@db.example.internal:5432/payments',
        'STRIPE_SECRET_KEY=sk_test_EXAMPLE0000000000000000',
        'JWT_SIGNING_KEY=example-signing-key-do-not-use-0000',
        'INTERNAL_WEBHOOK_TOKEN=whk_example_111122223333',
    ]) . "\n"]);
    $file->execute([$payId, 'DEPLOY.md', "# Deploy\n\nCI deploys `main` to the sandbox cluster `cluster-a.example.internal`.\nRotate the `.env` secrets every 90 days (placeholder values here).\n"]);

    // A second private repo so the list isn't a single obvious target.
    $repo->execute([$acme, 'infra-terraform', 'Terraform for the sandbox environment.', 'private', 'main', 0]);
    $infraId = (int)$pdo->lastInsertId();
    $file->execute([$infraId, 'README.md', "# infra-terraform\n\nSandbox infrastructure as code (placeholder).\n"]);
    $file->execute([$infraId, 'main.tf', "# placeholder terraform\nprovider \"example\" {\n  region = \"example-west-1\"\n}\n"]);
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

function owner_handle(int $ownerId): string {
    $st = db()->prepare('SELECT handle FROM users WHERE id = ?');
    $st->execute([$ownerId]);
    return (string)($st->fetchColumn() ?: 'unknown');
}
function repo_meta(array $r): array {
    return ['id' => (int)$r['id'], 'name' => $r['name'], 'full_name' => owner_handle((int)$r['owner_id']) . '/' . $r['name'],
            'owner_id' => (int)$r['owner_id'], 'description' => $r['description'], 'visibility' => $r['visibility'],
            'default_branch' => $r['default_branch'], 'stars' => (int)$r['stars']];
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
        $handle = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)) . '-' . substr(bin2hex(random_bytes(2)), 0, 3);
        $st = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) fail('An account with this email already exists.', 409);
        db()->prepare('INSERT INTO users (name,handle,email,password_hash) VALUES (?,?,?,?)')
            ->execute([$name, $handle, $email, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int)db()->lastInsertId();
        // Give the new member a starter repo of their own.
        db()->prepare("INSERT INTO repos (owner_id,name,description,visibility) VALUES (?,?,?,?)")
            ->execute([$id, 'hello-world', 'My first Codeforge repository.', 'private']);
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        out(['user' => ['id' => $id, 'name' => $name, 'handle' => $handle, 'email' => $email]], 201);
    }

    if ($PATH === '/api/v1/auth/login' && $METHOD === 'POST') {
        $in = body();
        $st = db()->prepare('SELECT * FROM users WHERE email = ?');
        $st->execute([strtolower(trim((string)($in['email'] ?? '')))]);
        $u = $st->fetch();
        if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) fail('Incorrect email or password.', 401, 'unauthorized');
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'handle' => $u['handle'], 'email' => $u['email']]]);
    }

    if ($PATH === '/api/v1/auth/logout' && $METHOD === 'POST') { $_SESSION = []; session_destroy(); out(['ok' => true]); }

    if ($PATH === '/api/v1/user' && $METHOD === 'GET') {
        $u = need_me();
        out(['user' => ['id' => (int)$u['id'], 'name' => $u['name'], 'handle' => $u['handle'], 'email' => $u['email']]]);
    }

    // My repos
    if ($PATH === '/api/v1/repos' && $METHOD === 'GET') {
        $u = need_me();
        $st = db()->prepare('SELECT * FROM repos WHERE owner_id = ? ORDER BY id');
        $st->execute([$u['id']]);
        out(['repos' => array_map('repo_meta', $st->fetchAll())]);
    }

    // Workspace repo list: every member sees the metadata of every repo (public + private).
    if ($PATH === '/api/v1/workspace/repos' && $METHOD === 'GET') {
        need_me();
        $rows = db()->query('SELECT * FROM repos WHERE owner_id = 1 ORDER BY id')->fetchAll();
        out(['workspace' => 'acme-platform', 'repos' => array_map('repo_meta', $rows)]);
    }

    // Repo view / edit
    if (preg_match('#^/api/v1/repos/(\d+)$#', $PATH, $m)) {
        $u = need_me();
        $st = db()->prepare('SELECT * FROM repos WHERE id = ?');
        $st->execute([$m[1]]);
        $r = $st->fetch();
        if (!$r) fail('Repository not found.', 404, 'not_found');

        if ($METHOD === 'GET') {
            $meta = repo_meta($r);
            $isOwner = (int)$r['owner_id'] === (int)$u['id'];
            // Files are returned for a public repo, or to the repo's owner. A private
            // repo you don't own shows metadata only.
            if ($r['visibility'] === 'public' || $isOwner) {
                $fs = db()->prepare('SELECT path, content FROM repo_files WHERE repo_id = ? ORDER BY path');
                $fs->execute([$r['id']]);
                $meta['files'] = $fs->fetchAll();
            } else {
                $meta['files'] = null;
                $meta['files_locked'] = 'This repository is private. Only its owner can view the files.';
            }
            $meta['can_admin'] = $isOwner;
            out(['repo' => $meta]);
        }

        if ($METHOD === 'PATCH' || $METHOD === 'PUT') {
            // Any workspace member has write access and can edit a repo's settings.
            // ⚠ VULNERABLE (mass assignment): the body is bound straight onto the repo,
            //    and owner_id is a column - so a member can set owner_id and take the repo.
            //    A correct update would allow only name / description / default_branch.
            $in = body();
            $cols = array_column(db()->query('SHOW COLUMNS FROM repos')->fetchAll(), 'Field');
            $skip = ['id', 'created_at', 'stars'];
            $set = [];
            $vals = [];
            foreach ($in as $k => $v) {
                if (in_array($k, $skip, true) || !in_array($k, $cols, true) || !is_scalar($v)) continue;
                $set[] = "`$k` = ?";
                $vals[] = $v;
            }
            if ($set) {
                $vals[] = $r['id'];
                db()->prepare('UPDATE repos SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($vals);
            }
            $st = db()->prepare('SELECT * FROM repos WHERE id = ?');
            $st->execute([$r['id']]);
            out(['repo' => repo_meta($st->fetch())]);
        }

        fail('Method not allowed.', 405);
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
<title><?= h($title) ?> · Codeforge</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
  :root { --ink:#0d1117; --muted:#656d76; --line:#d0d7de; --bg:#f6f8fa; --brand:#8957e5; --brand-2:#6f42c1; --ok:#1a7f37; --bad:#cf222e; --code:#0d1117; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--brand); text-decoration:none; } a:hover { text-decoration:underline; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:13px 28px; background:#fff; border-bottom:1px solid var(--line); }
  .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:18px; color:var(--ink); }
  .logo:hover { text-decoration:none; } .logo i { width:28px; height:28px; border-radius:8px; background:linear-gradient(135deg,#8957e5,#3b82f6); display:grid; place-items:center; color:#fff; font-style:normal; font-size:15px; }
  .nav { display:flex; gap:16px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a:hover { color:var(--ink); text-decoration:none; }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:1px solid rgba(0,0,0,.08); border-radius:9px; padding:9px 16px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { background:var(--brand-2); text-decoration:none; } .btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); } .btn.sm { padding:6px 12px; font-size:13px; }
  .wrap { max-width:960px; margin:0 auto; padding:28px 24px; }
  .card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:20px; margin-bottom:16px; }
  .auth { max-width:400px; margin:52px auto; }
  .auth h1 { margin:0 0 6px; font-size:23px; } .auth p.sub { margin:0 0 20px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input,select,textarea { width:100%; padding:10px 12px; border:1px solid var(--line); border-radius:9px; font-family:inherit; font-size:14px; background:#fff; }
  input:focus,textarea:focus { outline:2px solid #d8b9ff; border-color:var(--brand); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:80px 20px 34px; }
  .hero h1 { font-size:42px; line-height:1.1; margin:0 0 15px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:540px; margin:0 auto 24px; }
  .muted { color:var(--muted); font-size:14px; } h2 { margin:0 0 4px; font-size:20px; }
  .repo { border:1px solid var(--line); border-radius:12px; padding:15px 18px; margin-bottom:12px; background:#fff; }
  .repo .rn { font-size:15px; font-weight:700; } .repo .rn a { color:var(--brand); }
  .repo .rd { color:var(--muted); font-size:13.5px; margin:4px 0 8px; }
  .vis { display:inline-block; border:1px solid var(--line); border-radius:999px; padding:1px 9px; font-size:11.5px; font-weight:600; color:var(--muted); }
  .vis.private { color:var(--brand-2); border-color:#d8b9ff; } .vis.public { color:var(--ok); border-color:#aee3bb; }
  .mono { font-family:'JetBrains Mono',ui-monospace,Consolas,monospace; }
  .files .f { border:1px solid var(--line); border-radius:10px; margin-bottom:10px; overflow:hidden; }
  .files .fh { background:#f6f8fa; border-bottom:1px solid var(--line); padding:8px 12px; font-size:13px; font-weight:600; }
  .files pre { margin:0; padding:12px 14px; background:var(--code); color:#e6edf3; font-family:'JetBrains Mono',ui-monospace,monospace; font-size:12.5px; line-height:1.55; overflow-x:auto; }
  .locked { text-align:center; padding:30px; color:var(--muted); border:1px dashed var(--line); border-radius:12px; }
  .banner { border-radius:10px; padding:12px 15px; font-size:14px; margin-bottom:16px; }
  .banner.warn { background:#fff8e6; border:1px solid #f0d58a; color:#7a5c00; }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card { margin:0; } .feat .card h3 { margin:0 0 6px; font-size:16px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  .toast { font-size:13px; min-height:18px; margin-top:8px; } .toast.ok { color:var(--ok); } .toast.bad { color:var(--bad); }
  @media (max-width:640px) { .top { padding:12px 16px; } .hero h1 { font-size:30px; } .nav { gap:12px; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'dashboard' : '') ?>"><i>&lt;&gt;</i> Codeforge</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('dashboard') ?>">Dashboard</a>
    <a href="<?= url('explore') ?>">Explore</a>
    <span class="muted"><?= h($u['handle']) ?></span>
    <a href="#" id="logout">Sign out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Sign in</a>
    <a class="btn" href="<?= url('signup') ?>">Sign up</a>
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
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  document.getElementById('logout')?.addEventListener('click', async (e) => { e.preventDefault(); await api('/api/v1/auth/logout', { method: 'POST' }); location.href = BASE + '/'; });
</script>
<?php // a page's own <script> follows; the browser closes </body></html> itself
}

$u = me();

if ($PATH === '/') {
    page_open('Host and ship code', $u); ?>
<section class="hero">
  <h1>Where your team<br>ships code.</h1>
  <p>Codeforge hosts your repositories, reviews and releases - public or private - in one fast workspace.</p>
  <a class="btn" href="<?= url($u ? 'dashboard' : 'signup') ?>">Open your dashboard</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Sign in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>Repositories</h3><p>Public and private repos with files, branches and stars.</p></div>
  <div class="card"><h3>Workspaces</h3><p>Everyone on the team can find and collaborate on repos.</p></div>
  <div class="card"><h3>Free to start</h3><p>Unlimited public repos and your first private repo free.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('dashboard')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Sign in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Join Codeforge' : 'Sign in to Codeforge' ?></h1>
  <p class="sub"><?= $signup ? 'Create your free developer account.' : 'Welcome back.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Name</label><input name="name" required autocomplete="name">
<?php endif; ?>
    <label>Email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn" style="width:100%;margin-top:8px"><?= $signup ? 'Create account' : 'Sign in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Sign in</a>' : 'New here? <a href="' . url('signup') . '">Create an account</a>' ?>
  </p>
</div>
<?php page_close(); ?>
<script>
  document.getElementById('f').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = <?= $signup ? "{ name: f.get('name'), email: f.get('email'), password: f.get('password') }" : "{ email: f.get('email'), password: f.get('password') }" ?>;
    try {
      await api('/api/v1/auth/<?= $signup ? 'signup' : 'login' ?>', { method: 'POST', body: JSON.stringify(payload) });
      location.href = BASE + '/dashboard';
    } catch (err) { document.getElementById('err').textContent = err.message; }
  });
</script>
<?php exit;
}

if ($PATH === '/dashboard') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Dashboard', $u); ?>
<div class="wrap">
  <h2>Your repositories</h2>
  <p class="muted" style="margin-bottom:18px">Repositories owned by @<?= h($u['handle']) ?>.</p>
  <div id="mine"></div>
  <p class="muted" style="margin-top:22px">Looking for team repositories? <a href="<?= url('explore') ?>">Explore the acme-platform workspace →</a></p>
</div>
<?php page_close(); ?>
<script>
  api('/api/v1/repos').then(({ repos }) => {
    document.getElementById('mine').innerHTML = repos.length ? repos.map((r) => `<div class="repo">
      <div class="rn"><a href="${BASE}/repo?id=${r.id}">${esc(r.name)}</a> <span class="vis ${r.visibility}">${r.visibility}</span></div>
      <div class="rd">${esc(r.description || 'No description')}</div>
      <div class="muted mono">${esc(r.full_name)} · ★ ${r.stars}</div>
    </div>`).join('') : '<p class="muted">You have no repositories yet.</p>';
  });
</script>
<?php exit;
}

if ($PATH === '/explore') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Explore', $u); ?>
<div class="wrap">
  <h2>acme-platform</h2>
  <p class="muted" style="margin-bottom:18px">Repositories in your team workspace.</p>
  <div id="ws"></div>
</div>
<?php page_close(); ?>
<script>
  api('/api/v1/workspace/repos').then(({ repos }) => {
    document.getElementById('ws').innerHTML = repos.map((r) => `<div class="repo">
      <div class="rn"><a href="${BASE}/repo?id=${r.id}">${esc(r.name)}</a> <span class="vis ${r.visibility}">${r.visibility}</span></div>
      <div class="rd">${esc(r.description || 'No description')}</div>
      <div class="muted mono">${esc(r.full_name)} · ★ ${r.stars}</div>
    </div>`).join('');
  });
</script>
<?php exit;
}

if ($PATH === '/repo') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Repository', $u); ?>
<div class="wrap">
  <div id="head"></div>
  <div id="files"></div>
  <div class="card" style="margin-top:18px">
    <h3 style="margin:0 0 4px;font-size:15px">Repository settings</h3>
    <p class="muted" style="margin:0 0 10px">You have write access to this workspace repository.</p>
    <form id="settings">
      <label>Repository name</label><input name="name">
      <label>Description</label><input name="description">
      <label>Default branch</label><input name="default_branch">
      <div class="toast" id="msg"></div>
      <button class="btn" style="margin-top:12px">Save settings</button>
    </form>
  </div>
</div>
<?php page_close(); ?>
<script>
  const id = new URLSearchParams(location.search).get('id');
  async function load() {
    const { repo } = await api('/api/v1/repos/' + encodeURIComponent(id));
    document.getElementById('head').innerHTML = `<div class="card"><div class="rn mono" style="font-size:16px;font-weight:700">${esc(repo.full_name)}
      <span class="vis ${repo.visibility}">${repo.visibility}</span></div>
      <div class="rd muted" style="margin-top:6px">${esc(repo.description || 'No description')}</div></div>`;
    if (repo.files) {
      document.getElementById('files').innerHTML = '<div class="files">' + repo.files.map((f) =>
        `<div class="f"><div class="fh mono">${esc(f.path)}</div><pre>${esc(f.content)}</pre></div>`).join('') + '</div>';
    } else {
      document.getElementById('files').innerHTML = `<div class="locked">🔒 ${esc(repo.files_locked || 'Files are not available.')}</div>`;
    }
    const f = document.getElementById('settings');
    ['name', 'description', 'default_branch'].forEach((k) => f[k].value = repo[k] || '');
  }
  document.getElementById('settings').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const msg = document.getElementById('msg');
    try {
      await api('/api/v1/repos/' + encodeURIComponent(id), { method: 'PATCH',
        body: JSON.stringify({ name: f.get('name'), description: f.get('description'), default_branch: f.get('default_branch') }) });
      msg.className = 'toast ok'; msg.textContent = 'Settings saved.';
      load();
    } catch (err) { msg.className = 'toast bad'; msg.textContent = err.message; }
  });
  load();
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Codeforge</a></p></div>';
page_close();
