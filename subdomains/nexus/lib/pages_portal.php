<?php
/* ══════════════ NEXUS CORPORATE PORTAL — PAGES ══════════════ */

const NX_ROLES = [
    'employee' => 'Employee',
    'admin'    => 'Administrator',
];

/*
 * Compact account-type tab. On registration the Administrator option is
 * locked (admin accounts are provisioned by IT), so self-service sign-up
 * only ever creates Employee accounts.
 */
function nx_role_picker(string $name, string $selected, bool $lockAdmin = false): string {
    $out = '<div class="nx-roletabs" role="tablist">';
    foreach (NX_ROLES as $key => $label) {
        $locked = $lockAdmin && $key === 'admin';
        $on  = $selected === $key && !$locked ? ' checked' : '';
        $dis = $locked ? ' disabled' : '';
        $cls = 'nx-roletab' . ($locked ? ' locked' : '');
        $out .= '<label class="' . $cls . '"' . ($locked ? ' title="Administrator accounts are provisioned by IT"' : '') . '>'
            . '<input type="radio" name="' . h($name) . '" value="' . h($key) . '"' . $on . $dis . '>'
            . '<span>' . h($label) . '</span></label>';
    }
    return $out . '</div>';
}

function page_login(): void {
    if (user()) redirect('');
    $selRole = isset($_GET['as'], NX_ROLES[$_GET['as']]) ? $_GET['as'] : 'employee';
    layout_open('Sign In');
    ?>
<div style="max-width:460px;margin:24px auto">
  <div class="card pad" style="padding:28px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:4px">CORPORATE SSO</div>
    <h1 style="font-size:1.35rem;margin-bottom:4px">Sign in to the Nexus Portal</h1>
    <p class="small muted" style="margin-bottom:20px">Access your staff profile and company resources.</p>

    <form method="POST" action="<?= url('login') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <label class="l">Sign in as</label>
        <?= nx_role_picker('role_hint', $selRole) ?>
      </div>
      <div class="form-row">
        <label class="l" for="nx-username">Username or work email</label>
        <input id="nx-username" class="in" name="username" required autofocus autocomplete="username" placeholder="e.g. jtaylor">
      </div>
      <div class="form-row">
        <label class="l" for="nx-password">Password</label>
        <input id="nx-password" class="in" type="password" name="password" required autocomplete="current-password">
      </div>
      <button class="btn btn-p btn-block" style="padding:10px">Sign In</button>
    </form>

    <div style="margin-top:18px;padding-top:15px;border-top:1px solid var(--nx-border);text-align:center" class="small muted">
      New to Nexus? <a href="<?= url('register') ?>" style="font-weight:600">Create your account →</a>
    </div>
  </div>
</div>
<?php
    layout_close();
}

function action_login(): void {
    verify_csrf();
    $un = trim($_POST['username'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    $st = db()->prepare("SELECT * FROM users WHERE username=? OR email=?");
    $st->execute([$un, $un]);
    $u = $st->fetch();

    if (!$u || $u['status'] !== 'active' || !password_verify($pw, $u['password_hash'])) {
        flash('error', 'Invalid username or password.');
        redirect('login');
    }

    session_regenerate_id(true);
    $_SESSION['nx_uid'] = (int)$u['id'];
    redirect('');
}

function page_register(): void {
    if (user()) redirect('');
    layout_open('Create Account');
    ?>
<div style="max-width:520px;margin:24px auto">
  <div class="card pad" style="padding:28px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:4px">NEW ACCOUNT</div>
    <h1 style="font-size:1.35rem;margin-bottom:4px">Create your Nexus account</h1>
    <p class="small muted" style="margin-bottom:20px">Register for employee self-service access to the corporate portal.</p>

    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <label class="l">Account type</label>
        <?= nx_role_picker('role', 'employee', true) ?>
        <div class="small muted" style="margin-top:6px">Administrator accounts are provisioned by IT.</div>
      </div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required value="<?= h($_POST['name'] ?? '') ?>"></div>
        <div class="form-row"><label class="l">Username</label><input class="in" name="username" required value="<?= h($_POST['username'] ?? '') ?>" placeholder="e.g. jtaylor"></div>
      </div>
      <div class="form-row"><label class="l">Work email</label><input class="in" type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></div>
      <div class="form-row"><label class="l">Job title</label><input class="in" name="job_title" value="<?= h($_POST['job_title'] ?? '') ?>" placeholder="e.g. Software Engineer"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8"></div>
        <div class="form-row"><label class="l">Confirm password</label><input class="in" type="password" name="password2" required minlength="8"></div>
      </div>
      <button class="btn btn-p btn-block" style="padding:10px">Create Account</button>
    </form>

    <div style="margin-top:18px;padding-top:15px;border-top:1px solid var(--nx-border);text-align:center" class="small muted">
      Already registered? <a href="<?= url('login') ?>" style="font-weight:600">Sign in →</a>
    </div>
  </div>
</div>
<?php
    layout_close();
}

function action_register(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $un    = strtolower(trim($_POST['username'] ?? ''));
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password2'] ?? '');
    $title = mb_substr(trim($_POST['job_title'] ?? ''), 0, 100) ?: 'Associate';

    if ($name === '' || $un === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a valid name, username, and work email.');
        redirect('register');
    }
    if (strlen($pw) < 8 || $pw !== $pw2) {
        flash('error', 'Passwords must match and be at least 8 characters.');
        redirect('register');
    }

    $exists = db()->prepare("SELECT 1 FROM users WHERE username=? OR email=?");
    $exists->execute([$un, $email]);
    if ($exists->fetchColumn()) {
        flash('error', 'That username or email is already registered.');
        redirect('register');
    }

    // Self-service sign-up always creates an Employee account.
    $code = 'NX-' . mt_rand(2000, 9999);
    db()->prepare("INSERT INTO users(employee_code,username,name,email,password_hash,role,department,job_title,salary) VALUES(?,?,?,?,?, 'employee', 'General', ?, 90000)")
        ->execute([$code, $un, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $title]);
    $newId = (int)db()->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['nx_uid'] = $newId;
    flash('success', "Welcome, $name. Your employee account ($code) is ready.");
    redirect('');
}

function action_logout(): void {
    verify_csrf();
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}

function page_dashboard(): void {
    $u = require_login();
    // Shared staff directory: names, titles, departments only (no pay or contact details).
    $directory = db()->query("SELECT name, job_title, department FROM users WHERE status='active' ORDER BY name")->fetchAll();

    layout_open('Dashboard', '');
    ?>
    <div class="ph">
      <div>
        <h1>Welcome back, <?= h($u['name']) ?></h1>
        <p class="small muted"><?= h($u['job_title']) ?> · <?= h($u['department']) ?> · Role: <strong><?= h(strtoupper($u['role'])) ?></strong></p>
      </div>
    </div>

    <div class="grid g2" style="align-items:start">
      <div class="card pad">
        <h2 style="font-size:1rem;margin-bottom:12px">My Details</h2>
        <div class="grid g2" style="gap:12px">
          <div><div class="small muted">Employee Code</div><strong class="mono"><?= h($u['employee_code']) ?></strong></div>
          <div><div class="small muted">Department</div><strong><?= h($u['department']) ?></strong></div>
          <div><div class="small muted">Work Email</div><strong><?= h($u['email']) ?></strong></div>
          <div><div class="small muted">Office</div><strong><?= h($u['location']) ?></strong></div>
        </div>
      </div>

      <div class="card">
        <div class="card-hdr"><h2>Staff Directory</h2><span class="small muted"><?= count($directory) ?> people</span></div>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Name</th><th>Title</th><th>Department</th></tr></thead>
            <tbody>
              <?php foreach ($directory as $d): ?>
              <tr>
                <td style="font-weight:600"><?= h($d['name']) ?></td>
                <td class="small"><?= h($d['job_title']) ?></td>
                <td class="small muted"><?= h($d['department']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
<?php
    layout_close();
}

/*
 * Admin Console — the full HR view with salaries and personal contact details.
 * The "Admin Console" link is only shown to administrators in the sidebar,
 * so this page is treated as admin-only. It only checks that the visitor is
 * logged in and never confirms the account is actually an administrator.
 */
function page_admin(): void {
    $u = require_login();   // <-- missing is_admin() / require_admin() check

    $pdo = db();
    $staff = $pdo->query("SELECT * FROM users ORDER BY id")->fetchAll();
    $headcount  = count($staff);
    $payroll    = 0;
    foreach ($staff as $s) { $payroll += (int)$s['salary']; }

    layout_open('Admin Console', 'admin');
    ?>
    <div class="ph">
      <div>
        <h1>Admin Console</h1>
        <p class="small muted">Full staff records, compensation, and personal contact details.</p>
      </div>
    </div>

    <div class="nx-summary-strip">
      <div class="nx-summary-cell"><div class="k">Total Staff</div><div class="v"><?= $headcount ?></div></div>
      <div class="nx-summary-cell"><div class="k">Administrators</div><div class="v"><?= count(array_filter($staff, fn($s) => $s['role'] === 'admin')) ?></div></div>
      <div class="nx-summary-cell"><div class="k">Annual Payroll</div><div class="v" style="color:var(--nx-green)">$<?= number_format($payroll) ?></div></div>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Employee Records</h2><span class="small muted">Confidential — HR only</span></div>
      <table class="tbl">
        <thead><tr><th>Code</th><th>Name</th><th>Work Email</th><th>Phone</th><th>Department</th><th>Role</th><th>Salary</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($staff as $s): ?>
          <tr>
            <td class="mono small muted"><?= h($s['employee_code']) ?></td>
            <td><div style="font-weight:600"><?= h($s['name']) ?></div><div class="small muted"><?= h($s['job_title']) ?></div></td>
            <td class="small"><?= h($s['email']) ?></td>
            <td class="small mono"><?= h($s['phone']) ?></td>
            <td class="small"><?= h($s['department']) ?></td>
            <td><span class="tag <?= $s['role'] === 'admin' ? 't-indigo' : 't-grey' ?>"><?= h(strtoupper($s['role'])) ?></span></td>
            <td class="mono" style="font-weight:700">$<?= number_format((int)$s['salary']) ?></td>
            <td><?= status_tag($s['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}
