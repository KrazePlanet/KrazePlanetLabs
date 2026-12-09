<?php
// ============================================================
// Hirely - freelance job board (Mass Assignment, Medium)
//
// A client's contact details on a job (name, email, phone, address) are only
// shown to freelancers whose identity check (KYC) is "approved". Submitting an
// ID document puts the account in "pending_review", and nobody ever reviews it.
//
// PUT /api/v2/profile saves every field in the body except a short guarded list.
// The developer guarded "verified" - but "verified" is NOT a stored column, it
// is computed from "kyc_status", which is NOT guarded. So a freelancer can set
// their own kyc_status to "approved" and unlock every client's contact details.
//
//   PUT /api/v2/profile {"verified": true}          -> ignored, still unverified
//   PUT /api/v2/profile {"kyc_status": "approved"}  -> now "verified"
//   GET /api/v2/jobs/{id}                            -> client contact details
//
// All names / emails / phones / addresses below are obviously-fake placeholders.
//
// Fix: allow-list the editable profile fields (name, headline, bio, skills,
// hourly_rate, country). kyc_status is set only by the review process.
// ============================================================

session_name('HRSESSID');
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
    $root->exec('CREATE DATABASE IF NOT EXISTS `hirely_lab` CHARACTER SET utf8mb4');
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=hirely_lab;charset=utf8mb4', 'root', '', $opt);
    install_schema($pdo);
    return $pdo;
}

function install_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS freelancers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        headline VARCHAR(140) DEFAULT '',
        bio TEXT,
        skills VARCHAR(255) DEFAULT '',
        hourly_rate DECIMAL(8,2) DEFAULT 0,
        country VARCHAR(60) DEFAULT '',
        kyc_status VARCHAR(30) NOT NULL DEFAULT 'not_started',
        kyc_document VARCHAR(60) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS jobs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(160) NOT NULL,
        description TEXT NOT NULL,
        budget VARCHAR(40) NOT NULL,
        job_type VARCHAR(20) NOT NULL,
        skills VARCHAR(200) NOT NULL,
        proposals INT NOT NULL DEFAULT 0,
        client_company VARCHAR(120) NOT NULL,
        client_location VARCHAR(80) NOT NULL,
        client_name VARCHAR(100) NOT NULL,
        client_email VARCHAR(190) NOT NULL,
        client_phone VARCHAR(40) NOT NULL,
        client_address VARCHAR(255) NOT NULL,
        posted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    if ((int)$pdo->query('SELECT COUNT(*) FROM jobs')->fetchColumn() > 0) return;

    // Clients' contact details - all OBVIOUSLY-FAKE placeholder data.
    // title, description, budget, type, skills, proposals,
    // company, location, contact name, email, phone, address
    $jobs = [
        ['Build a marketing site for a sample startup',
         'We need a 5-page marketing website built from a finished Figma design. Looking for a front-end developer who can start this week and work with our design lead.',
         '$2,000 - $3,500', 'Fixed', 'HTML, CSS, JavaScript', 12,
         'Example Startup Co', 'Testville', 'Client One', 'client.one@example.com', '+1 555-0101', '100 Example Ave, Suite 1, Testville 00001'],
        ['Mobile app UI design (sample project)',
         'Redesign the onboarding and dashboard screens of our demo app. Deliverables are Figma frames plus a small component library.',
         '$1,500 - $2,800', 'Fixed', 'Figma, UI Design', 9,
         'Demo Apps LLC', 'Sampleton', 'Client Two', 'client.two@example.com', '+1 555-0102', '200 Sample Blvd, Sampleton 00002'],
        ['WordPress maintenance (placeholder listing)',
         'Ongoing monthly maintenance for a placeholder WordPress site: updates, backups and small content edits. Retainer, roughly 10 hours a month.',
         '$40 / hr', 'Hourly', 'WordPress, PHP', 21,
         'Placeholder Media', 'Exampleburg', 'Client Three', 'client.three@example.com', '+1 555-0103', '300 Placeholder Rd, Exampleburg 00003'],
        ['Data-entry automation script (test job)',
         'Write a small Python script that reads a CSV and fills in a web form. This is a test listing used to demo the platform.',
         '$500 - $900', 'Fixed', 'Python, Automation', 7,
         'Test Corp', 'Mockton', 'Client Four', 'client.four@example.com', '+1 555-0104', '400 Mock St, Mockton 00004'],
    ];
    $ins = $pdo->prepare('INSERT INTO jobs (title,description,budget,job_type,skills,proposals,client_company,client_location,client_name,client_email,client_phone,client_address)
                          VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($jobs as $j) $ins->execute($j);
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
        $st = db()->prepare('SELECT * FROM freelancers WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}
function need_me(): array { return me() ?? fail('Sign in first.', 401, 'unauthorized'); }

// "verified" is COMPUTED from kyc_status - it is not a column you can set directly.
function is_verified(array $u): bool { return ($u['kyc_status'] ?? '') === 'approved'; }

function profile_view(array $u): array {
    return ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'headline' => $u['headline'],
            'bio' => $u['bio'], 'skills' => $u['skills'], 'hourly_rate' => (float)$u['hourly_rate'],
            'country' => $u['country'], 'kyc_status' => $u['kyc_status'], 'verified' => is_verified($u)];
}
function job_card(array $j, bool $verified): array {
    $card = ['id' => (int)$j['id'], 'title' => $j['title'], 'description' => $j['description'], 'budget' => $j['budget'],
             'job_type' => $j['job_type'], 'skills' => $j['skills'], 'proposals' => (int)$j['proposals'],
             'client_company' => $j['client_company'], 'client_location' => $j['client_location'], 'posted_at' => $j['posted_at']];
    // Client contact details are released only to a verified freelancer.
    if ($verified) {
        $card['client_contact'] = ['name' => $j['client_name'], 'email' => $j['client_email'],
                                   'phone' => $j['client_phone'], 'address' => $j['client_address']];
    } else {
        $card['client_contact'] = null;
        $card['contact_locked'] = 'Complete identity verification to view client contact details.';
    }
    return $card;
}

// ============================================================
// API  (/api/v2/...)
// ============================================================
if (strpos($PATH, '/api/') === 0) {

    if ($PATH === '/api/v2/auth/signup' && $METHOD === 'POST') {
        $in = body();
        $name = trim((string)($in['name'] ?? ''));
        $email = strtolower(trim((string)($in['email'] ?? '')));
        $password = (string)($in['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) fail('Name and a valid email are required.', 422);
        if (strlen($password) < 8) fail('Password must be at least 8 characters.', 422);
        $st = db()->prepare('SELECT 1 FROM freelancers WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetchColumn()) fail('An account with this email already exists.', 409);
        // Signup builds only from an allow-list - the bug is in profile update, not here.
        db()->prepare('INSERT INTO freelancers (name,email,password_hash,country) VALUES (?,?,?,?)')
            ->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), trim((string)($in['country'] ?? ''))]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        out(['freelancer' => profile_view(me())], 201);
    }

    if ($PATH === '/api/v2/auth/login' && $METHOD === 'POST') {
        $in = body();
        $st = db()->prepare('SELECT * FROM freelancers WHERE email = ?');
        $st->execute([strtolower(trim((string)($in['email'] ?? '')))]);
        $u = $st->fetch();
        if (!$u || !password_verify((string)($in['password'] ?? ''), $u['password_hash'])) fail('Incorrect email or password.', 401, 'unauthorized');
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        out(['freelancer' => profile_view($u)]);
    }

    if ($PATH === '/api/v2/auth/logout' && $METHOD === 'POST') { $_SESSION = []; session_destroy(); out(['ok' => true]); }

    if ($PATH === '/api/v2/profile' && $METHOD === 'GET') out(['freelancer' => profile_view(need_me())]);

    if ($PATH === '/api/v2/profile' && ($METHOD === 'PUT' || $METHOD === 'PATCH')) {
        $u = need_me();
        $in = body();
        // Save every field in the body, except these guarded ones.
        // ⚠ VULNERABLE (mass assignment): the guard lists "verified" and "id", but the
        //    real gate is "kyc_status", which is NOT guarded - so the body can set it.
        $guarded = ['id', 'email', 'password', 'password_hash', 'verified', 'created_at'];
        $cols = array_column(db()->query('SHOW COLUMNS FROM freelancers')->fetchAll(), 'Field');
        $set = [];
        $vals = [];
        foreach ($in as $k => $v) {
            if (in_array($k, $guarded, true) || !in_array($k, $cols, true) || !is_scalar($v)) continue;
            $set[] = "`$k` = ?";
            $vals[] = $v;
        }
        if ($set) {
            $vals[] = $u['id'];
            db()->prepare('UPDATE freelancers SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($vals);
        }
        $st = db()->prepare('SELECT * FROM freelancers WHERE id = ?');
        $st->execute([$u['id']]);
        out(['freelancer' => profile_view($st->fetch())]);
    }

    // Submit an ID document for review - sets pending_review (and is never reviewed).
    if ($PATH === '/api/v2/kyc/submit' && $METHOD === 'POST') {
        $u = need_me();
        $ref = 'doc_' . bin2hex(random_bytes(4));
        db()->prepare("UPDATE freelancers SET kyc_status = 'pending_review', kyc_document = ? WHERE id = ?")->execute([$ref, $u['id']]);
        out(['kyc_status' => 'pending_review', 'reference' => $ref, 'message' => 'Your document was submitted and is pending review.']);
    }

    if ($PATH === '/api/v2/jobs' && $METHOD === 'GET') {
        $u = need_me();
        $verified = is_verified($u);
        $rows = db()->query('SELECT * FROM jobs ORDER BY id')->fetchAll();
        out(['jobs' => array_map(fn($j) => job_card($j, $verified), $rows), 'verified' => $verified]);
    }

    if (preg_match('#^/api/v2/jobs/(\d+)$#', $PATH, $m) && $METHOD === 'GET') {
        $u = need_me();
        $st = db()->prepare('SELECT * FROM jobs WHERE id = ?');
        $st->execute([$m[1]]);
        $j = $st->fetch();
        if (!$j) fail('Job not found.', 404, 'not_found');
        out(['job' => job_card($j, is_verified($u))]);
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
<title><?= h($title) ?> · Hirely</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  :root { --ink:#0f172a; --muted:#64748b; --line:#e2e8f0; --bg:#f8fafc; --brand:#0d9488; --brand-2:#0f766e; --bad:#dc2626; --amber:#b45309; }
  * { box-sizing:border-box; }
  body { margin:0; font-family:'Inter',system-ui,sans-serif; background:var(--bg); color:var(--ink); }
  a { color:var(--brand); text-decoration:none; }
  .top { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--line); }
  .logo { display:flex; align-items:center; gap:9px; font-weight:800; font-size:19px; color:var(--ink); }
  .logo i { width:30px; height:30px; border-radius:9px; background:linear-gradient(135deg,#14b8a6,#0ea5e9); display:grid; place-items:center; color:#fff; font-style:normal; }
  .nav { display:flex; gap:18px; align-items:center; font-size:14px; font-weight:600; }
  .nav a { color:var(--muted); } .nav a:hover { color:var(--ink); }
  .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:0; border-radius:10px; padding:10px 18px; font-family:inherit; font-size:14px; font-weight:600; cursor:pointer; background:var(--brand); color:#fff; }
  .btn:hover { background:var(--brand-2); } .btn.ghost { background:#fff; color:var(--ink); border:1px solid var(--line); }
  .btn.sm { padding:7px 13px; font-size:13px; }
  .wrap { max-width:1000px; margin:0 auto; padding:30px 24px; }
  .card { background:#fff; border:1px solid var(--line); border-radius:16px; padding:22px; }
  .auth { max-width:420px; margin:52px auto; }
  .auth h1 { margin:0 0 6px; font-size:24px; } .auth p.sub { margin:0 0 20px; color:var(--muted); font-size:14px; }
  label { display:block; font-size:13px; font-weight:600; margin:14px 0 6px; }
  input,textarea { width:100%; padding:11px 13px; border:1px solid var(--line); border-radius:10px; font-family:inherit; font-size:15px; }
  input:focus,textarea:focus { outline:2px solid #99f6e4; border-color:var(--brand); }
  .err { color:var(--bad); font-size:13px; min-height:18px; margin-top:10px; }
  .hero { text-align:center; padding:84px 20px 36px; }
  .hero h1 { font-size:44px; line-height:1.1; margin:0 0 16px; letter-spacing:-0.02em; }
  .hero p { color:var(--muted); font-size:18px; max-width:560px; margin:0 auto 26px; }
  .muted { color:var(--muted); font-size:14px; } h2 { margin:0 0 4px; }
  .banner { display:flex; gap:12px; align-items:center; border-radius:12px; padding:13px 16px; font-size:14px; margin-bottom:20px; }
  .banner.warn { background:#fffbeb; border:1px solid #fde68a; color:var(--amber); }
  .banner.ok { background:#f0fdfa; border:1px solid #99f6e4; color:var(--brand-2); }
  .job { border:1px solid var(--line); border-radius:14px; padding:18px 20px; margin-bottom:14px; background:#fff; }
  .job h3 { margin:0 0 6px; font-size:17px; } .job .meta { color:var(--muted); font-size:13px; margin-bottom:8px; }
  .job p { margin:0 0 12px; font-size:14px; color:#334155; }
  .tags span { display:inline-block; background:#f1f5f9; color:#475569; border-radius:999px; padding:2px 10px; font-size:12px; font-weight:600; margin:0 6px 6px 0; }
  .contact { margin-top:12px; border-top:1px dashed var(--line); padding-top:12px; font-size:13.5px; }
  .contact.locked { color:var(--muted); font-style:italic; }
  .contact .row { margin:3px 0; } .contact b { font-weight:600; }
  .pill { display:inline-block; padding:2px 9px; border-radius:999px; font-size:12px; font-weight:600; }
  .pill.no { background:#fef2f2; color:var(--bad); } .pill.yes { background:#f0fdfa; color:var(--brand-2); } .pill.pend { background:#fffbeb; color:var(--amber); }
  .feat { display:grid; grid-template-columns:repeat(auto-fit,minmax(220px,1fr)); gap:16px; margin-top:24px; }
  .feat .card h3 { margin:0 0 6px; font-size:16px; } .feat .card p { margin:0; color:var(--muted); font-size:14px; }
  @media (max-width:640px) { .top { padding:12px 16px; } .hero h1 { font-size:32px; } .nav { gap:12px; } }
</style>
</head>
<body>
<header class="top">
  <a class="logo" href="<?= url($u ? 'jobs' : '') ?>"><i>H</i> Hirely</a>
  <nav class="nav">
<?php if ($u): ?>
    <a href="<?= url('jobs') ?>">Find work</a>
    <a href="<?= url('profile') ?>">My profile</a>
    <span class="muted"><?= h($u['name']) ?></span>
    <a href="#" id="logout">Log out</a>
<?php else: ?>
    <a href="<?= url('login') ?>">Log in</a>
    <a class="btn" href="<?= url('signup') ?>">Join as freelancer</a>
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
  document.getElementById('logout')?.addEventListener('click', async (e) => { e.preventDefault(); await api('/api/v2/auth/logout', { method: 'POST' }); location.href = BASE + '/'; });
</script>
<?php // a page's own <script> follows; the browser closes </body></html> itself
}

$u = me();

if ($PATH === '/') {
    page_open('Hire freelancers, or find work', $u); ?>
<section class="hero">
  <h1>Find freelance work<br>you'll actually enjoy.</h1>
  <p>Hirely connects freelancers with clients posting real projects. Build your profile, get verified, and start sending proposals.</p>
  <a class="btn" href="<?= url($u ? 'jobs' : 'signup') ?>">Browse open jobs</a>
  <a class="btn ghost" href="<?= url('login') ?>" style="margin-left:8px">Log in</a>
</section>
<div class="wrap"><div class="feat">
  <div class="card"><h3>Real projects</h3><p>Browse open jobs from clients across design, dev and data.</p></div>
  <div class="card"><h3>Get verified</h3><p>Pass a quick identity check to unlock client contact details.</p></div>
  <div class="card"><h3>Keep 100%</h3><p>No fees on your first three contracts.</p></div>
</div></div>
<?php page_close(); exit;
}

if ($PATH === '/signup' || $PATH === '/login') {
    if ($u) { header('Location: ' . url('jobs')); exit; }
    $signup = $PATH === '/signup';
    page_open($signup ? 'Create your account' : 'Log in'); ?>
<div class="auth card">
  <h1><?= $signup ? 'Join Hirely' : 'Welcome back' ?></h1>
  <p class="sub"><?= $signup ? 'Create your freelancer account - it is free.' : 'Log in to your Hirely account.' ?></p>
  <form id="f">
<?php if ($signup): ?>
    <label>Full name</label><input name="name" required autocomplete="name">
    <label>Country</label><input name="country" autocomplete="country-name">
<?php endif; ?>
    <label>Email</label><input name="email" type="email" required autocomplete="email">
    <label>Password</label><input name="password" type="password" required minlength="8" autocomplete="<?= $signup ? 'new-password' : 'current-password' ?>">
    <div class="err" id="err"></div>
    <button class="btn" style="width:100%;margin-top:8px"><?= $signup ? 'Create account' : 'Log in' ?></button>
  </form>
  <p class="muted" style="text-align:center;margin-top:18px">
    <?= $signup ? 'Already have an account? <a href="' . url('login') . '">Log in</a>' : 'New to Hirely? <a href="' . url('signup') . '">Create an account</a>' ?>
  </p>
</div>
<?php page_close(); ?>
<script>
  document.getElementById('f').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = <?= $signup
        ? "{ name: f.get('name'), country: f.get('country'), email: f.get('email'), password: f.get('password') }"
        : "{ email: f.get('email'), password: f.get('password') }" ?>;
    try {
      await api('/api/v2/auth/<?= $signup ? 'signup' : 'login' ?>', { method: 'POST', body: JSON.stringify(payload) });
      location.href = BASE + '/jobs';
    } catch (err) { document.getElementById('err').textContent = err.message; }
  });
</script>
<?php exit;
}

if ($PATH === '/profile') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('My profile', $u); ?>
<div class="wrap" style="max-width:720px">
  <h2>My profile</h2>
  <p class="muted" style="margin-bottom:20px">Keep your profile up to date so clients can find you.</p>
  <div id="kyc"></div>
  <form class="card" id="pf" style="margin-top:16px">
    <label>Display name</label><input name="name">
    <label>Headline</label><input name="headline" placeholder="e.g. Front-end developer">
    <label>Skills</label><input name="skills" placeholder="e.g. React, CSS, Figma">
    <label>Hourly rate (USD)</label><input name="hourly_rate" type="number" min="0" step="1">
    <label>Country</label><input name="country">
    <label>Bio</label><textarea name="bio" rows="3"></textarea>
    <div class="err" id="err"></div>
    <button class="btn" style="margin-top:14px">Save profile</button>
  </form>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  function kycBanner(p) {
    if (p.verified) return '<div class="banner ok">✔ Your identity is verified. You can see client contact details on every job.</div>';
    if (p.kyc_status === 'pending_review') return '<div class="banner warn">⏳ Your ID document is pending review. Client contact details stay hidden until you are verified.</div>';
    return '<div class="banner warn">Your account is not verified yet. <a href="#" id="kycbtn">Submit an ID document</a> to unlock client contact details.</div>';
  }
  async function loadProfile() {
    const { freelancer: p } = await api('/api/v2/profile');
    document.getElementById('kyc').innerHTML = kycBanner(p);
    const f = document.getElementById('pf');
    ['name', 'headline', 'skills', 'country'].forEach((k) => f[k].value = p[k] || '');
    f.hourly_rate.value = p.hourly_rate || '';
    f.bio.value = p.bio || '';
    document.getElementById('kycbtn')?.addEventListener('click', async (e) => {
      e.preventDefault();
      await api('/api/v2/kyc/submit', { method: 'POST' });
      loadProfile();
    });
  }
  document.getElementById('pf').addEventListener('submit', async (e) => {
    e.preventDefault();
    const f = new FormData(e.target);
    const payload = { name: f.get('name'), headline: f.get('headline'), skills: f.get('skills'),
                      hourly_rate: Number(f.get('hourly_rate')) || 0, country: f.get('country'), bio: f.get('bio') };
    try {
      await api('/api/v2/profile', { method: 'PUT', body: JSON.stringify(payload) });
      document.getElementById('err').style.color = '#0f766e';
      document.getElementById('err').textContent = 'Saved.';
      loadProfile();
    } catch (err) { document.getElementById('err').style.color = '#dc2626'; document.getElementById('err').textContent = err.message; }
  });
  loadProfile();
</script>
<?php exit;
}

if ($PATH === '/jobs') {
    if (!$u) { header('Location: ' . url('login')); exit; }
    page_open('Find work', $u); ?>
<div class="wrap">
  <h2>Open jobs</h2>
  <p class="muted" style="margin-bottom:18px">Client contact details are shown once your identity is verified.</p>
  <div id="status"></div>
  <div id="list"></div>
</div>
<?php page_close(); ?>
<script>
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  function contactBlock(j) {
    if (j.client_contact) {
      const c = j.client_contact;
      return `<div class="contact"><div class="row"><b>Contact:</b> ${esc(c.name)}</div>
        <div class="row"><b>Email:</b> ${esc(c.email)}</div>
        <div class="row"><b>Phone:</b> ${esc(c.phone)}</div>
        <div class="row"><b>Address:</b> ${esc(c.address)}</div></div>`;
    }
    return `<div class="contact locked">🔒 ${esc(j.contact_locked || 'Verify your identity to view client contact details.')}</div>`;
  }
  api('/api/v2/jobs').then(({ jobs, verified }) => {
    document.getElementById('status').innerHTML = verified
      ? '<div class="banner ok">✔ Verified — client contact details are visible below.</div>'
      : '<div class="banner warn">Your account is not verified. <a href="' + BASE + '/profile">Verify your identity</a> to see client contact details.</div>';
    document.getElementById('list').innerHTML = jobs.map((j) => `<div class="job">
      <h3>${esc(j.title)}</h3>
      <div class="meta">${esc(j.client_company)} · ${esc(j.client_location)} · ${esc(j.budget)} · ${esc(j.job_type)} · ${j.proposals} proposals</div>
      <p>${esc(j.description)}</p>
      <div class="tags">${String(j.skills).split(',').map((s) => '<span>' + esc(s.trim()) + '</span>').join('')}</div>
      ${contactBlock(j)}
    </div>`).join('');
  });
</script>
<?php exit;
}

http_response_code(404);
page_open('Not found', $u);
echo '<div class="wrap" style="text-align:center;padding-top:80px"><h2>Page not found</h2><p class="muted"><a href="' . url() . '">Back to Hirely</a></p></div>';
page_close();
