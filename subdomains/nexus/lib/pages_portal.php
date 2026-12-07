<?php
/* ══════════════ NEXUS CORPORATE PORTAL — PAGES ══════════════ */
/*
 * Intended permission matrix (enforced ONLY by hiding sidebar links):
 *   Admin Dashboard ........ Admin
 *   Employee Management .... Admin
 *   Payroll Management ..... Admin
 *   Role Management ........ Admin
 *   Application Settings ... Admin
 *   Team Management ........ Admin, Manager
 *   Leave Approval ......... Admin, Manager
 *   Submit Leave ........... Everyone
 *   Own Profile ............ Everyone
 * Every handler below only calls require_login() — no role check.
 */

const NX_ROLES = [
    'employee' => 'Employee',
    'manager'  => 'Manager',
    'admin'    => 'Administrator',
];

function nx_role_picker(string $name, string $selected, array $lock = []): string {
    $out = '<div class="nx-roletabs" role="tablist">';
    foreach (NX_ROLES as $key => $label) {
        $locked = in_array($key, $lock, true);
        $on  = $selected === $key && !$locked ? ' checked' : '';
        $dis = $locked ? ' disabled' : '';
        $cls = 'nx-roletab' . ($locked ? ' locked' : '');
        $out .= '<label class="' . $cls . '"' . ($locked ? ' title="Provisioned by IT"' : '') . '>'
            . '<input type="radio" name="' . h($name) . '" value="' . h($key) . '"' . $on . $dis . '>'
            . '<span>' . h($label) . '</span></label>';
    }
    return $out . '</div>';
}

/* ── AUTH ─────────────────────────────────────────────────── */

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
      <div class="form-row"><label class="l">Sign in as</label><?= nx_role_picker('role_hint', $selRole) ?></div>
      <div class="form-row"><label class="l" for="nx-username">Username or work email</label><input id="nx-username" class="in" name="username" required autofocus autocomplete="username" placeholder="e.g. jtaylor"></div>
      <div class="form-row"><label class="l" for="nx-password">Password</label><input id="nx-password" class="in" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn btn-p btn-block" style="padding:10px">Sign In</button>
    </form>
    <div style="margin-top:18px;padding-top:15px;border-top:1px solid var(--nx-border);text-align:center" class="small muted">
      New to Nexus? <a href="<?= url('register') ?>" style="font-weight:600">Create your account →</a>
    </div>
  </div>
  <div class="card pad" style="padding:16px 20px;margin-top:14px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:8px">LAB TEST ACCOUNTS</div>
    <table class="tbl" style="font-size:0.82rem">
      <thead><tr><th>Role</th><th>Username</th><th>Password</th></tr></thead>
      <tbody>
        <tr><td><span class="tag t-indigo">ADMIN</span></td><td class="mono">cbennett</td><td class="mono">Nexus@Admin2026</td></tr>
        <tr><td><span class="tag t-amber">MANAGER</span></td><td class="mono">mvance</td><td class="mono">Nexus@Mgr2026</td></tr>
        <tr><td><span class="tag t-grey">EMPLOYEE</span></td><td class="mono">jtaylor</td><td class="mono">Nexus@Emp2026</td></tr>
      </tbody>
    </table>
    <div class="small muted" style="margin-top:8px">Sign in with any role to explore the portal, or register your own employee account.</div>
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
        <?= nx_role_picker('role', 'employee', ['manager', 'admin']) ?>
        <div class="small muted" style="margin-top:6px">Manager and Administrator accounts are provisioned by IT.</div>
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
    session_regenerate_id(true);
    $_SESSION['nx_uid'] = (int)db()->lastInsertId();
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

/* ── DASHBOARD (everyone) ─────────────────────────────────── */

function page_dashboard(): void {
    $u = require_login();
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
        <div class="tbl-wrap"><table class="tbl">
          <thead><tr><th>Name</th><th>Title</th><th>Department</th></tr></thead>
          <tbody>
            <?php foreach ($directory as $d): ?>
            <tr><td style="font-weight:600"><?= h($d['name']) ?></td><td class="small"><?= h($d['job_title']) ?></td><td class="small muted"><?= h($d['department']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
    </div>
<?php
    layout_close();
}

/* ── ADMIN DASHBOARD (intended: Admin) ────────────────────── */

function page_admin(): void {
    require_login();   // intended: Admin only
    $pdo = db();
    $counts = $pdo->query("SELECT role, COUNT(*) c FROM users WHERE status='active' GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
    $payroll = (int)$pdo->query("SELECT COALESCE(SUM(salary),0) FROM users WHERE status='active'")->fetchColumn();
    $pending = (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn();
    $depts = $pdo->query("SELECT department, COUNT(*) headcount, COALESCE(SUM(salary),0) payroll FROM users WHERE status='active' GROUP BY department ORDER BY department")->fetchAll();

    layout_open('Admin Dashboard', 'admin');
    ?>
    <div class="ph"><div><h1>Admin Dashboard</h1><p class="small muted">Company-wide headcount, payroll, and activity overview.</p></div></div>
    <div class="nx-summary-strip">
      <div class="nx-summary-cell"><div class="k">Total Staff</div><div class="v"><?= array_sum($counts) ?></div></div>
      <div class="nx-summary-cell"><div class="k">Managers</div><div class="v"><?= (int)($counts['manager'] ?? 0) ?></div></div>
      <div class="nx-summary-cell"><div class="k">Pending Leave</div><div class="v" style="color:var(--nx-amber)"><?= $pending ?></div></div>
      <div class="nx-summary-cell"><div class="k">Annual Payroll</div><div class="v" style="color:var(--nx-green)">$<?= number_format($payroll) ?></div></div>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>By Department</h2><span class="small muted">Confidential</span></div>
      <table class="tbl">
        <thead><tr><th>Department</th><th>Headcount</th><th>Salary Commitment</th></tr></thead>
        <tbody>
          <?php foreach ($depts as $d): ?>
          <tr><td style="font-weight:600"><?= h($d['department']) ?></td><td class="mono"><?= (int)$d['headcount'] ?></td><td class="mono">$<?= number_format((int)$d['payroll']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── EMPLOYEE MANAGEMENT (intended: Admin) ────────────────── */

function page_employees(): void {
    $u = require_login();   // intended: Admin only
    $rows = db()->query("SELECT * FROM users ORDER BY id")->fetchAll();
    layout_open('Employee Management', 'employees');
    ?>
    <div class="ph"><div><h1>Employee Management</h1><p class="small muted">Full employee records, compensation, and contact details.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Employee Records</h2><span class="small muted">Confidential — HR only</span></div>
      <table class="tbl">
        <thead><tr><th>Code</th><th>Name</th><th>Email</th><th>Phone</th><th>Dept</th><th>Role</th><th>Salary</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $e): ?>
          <tr>
            <td class="mono small muted"><?= h($e['employee_code']) ?></td>
            <td><div style="font-weight:600"><?= h($e['name']) ?></div><div class="small muted"><?= h($e['job_title']) ?></div></td>
            <td class="small"><?= h($e['email']) ?></td>
            <td class="small mono"><?= h($e['phone']) ?></td>
            <td class="small"><?= h($e['department']) ?></td>
            <td><span class="tag <?= $e['role'] === 'admin' ? 't-indigo' : ($e['role'] === 'manager' ? 't-amber' : 't-grey') ?>"><?= h(strtoupper($e['role'])) ?></span></td>
            <td class="mono" style="font-weight:700">$<?= number_format((int)$e['salary']) ?></td>
            <td><?= status_tag($e['status']) ?></td>
            <td style="text-align:right">
              <?php if ($e['status'] === 'active' && (int)$e['id'] !== (int)$u['id']): ?>
              <form method="POST" action="<?= url('employees') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="emp_id" value="<?= (int)$e['id'] ?>"><button class="btn btn-danger btn-sm">Deactivate</button></form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_employees(): void {
    verify_csrf();
    $u = require_login();   // intended: Admin only
    $id = (int)($_POST['emp_id'] ?? 0);
    if ($id > 0 && $id !== (int)$u['id']) {
        db()->prepare("UPDATE users SET status='inactive' WHERE id=?")->execute([$id]);
        flash('info', 'Employee deactivated.');
    }
    redirect('employees');
}

/* ── TEAM MANAGEMENT (intended: Admin, Manager) ───────────── */

function page_team(): void {
    require_login();   // intended: Admin or Manager
    $rows = db()->query("SELECT u.*, m.name AS manager_name FROM users u LEFT JOIN users m ON m.id=u.manager_id WHERE u.status='active' ORDER BY u.name")->fetchAll();
    layout_open('Team Management', 'team');
    ?>
    <div class="ph"><div><h1>Team Management</h1><p class="small muted">Staff assignments, reporting lines, and job titles.</p></div></div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Member</th><th>Department</th><th>Reports To</th><th>Job Title</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $m): ?>
          <tr>
            <td><div style="font-weight:600"><?= h($m['name']) ?></div><div class="small muted"><?= h($m['email']) ?></div></td>
            <td class="small"><?= h($m['department']) ?></td>
            <td class="small muted"><?= h($m['manager_name'] ?: '—') ?></td>
            <td>
              <form method="POST" action="<?= url('team') ?>" style="display:inline-flex;gap:6px"><?= csrf_field() ?>
                <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                <input class="in" name="job_title" value="<?= h($m['job_title']) ?>" style="width:190px;padding:4px 8px;font-size:0.78rem">
                <button class="btn btn-o btn-sm">Save</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_team(): void {
    verify_csrf();
    require_login();   // intended: Admin or Manager
    $id = (int)($_POST['member_id'] ?? 0);
    $title = mb_substr(trim($_POST['job_title'] ?? ''), 0, 100);
    if ($id > 0 && $title !== '') {
        db()->prepare("UPDATE users SET job_title=? WHERE id=?")->execute([$title, $id]);
        flash('success', 'Job title updated.');
    }
    redirect('team');
}

/* ── LEAVE APPROVAL (intended: Admin, Manager) ────────────── */

function page_approvals(): void {
    require_login();   // intended: Admin or Manager
    $rows = db()->query(
        "SELECT l.*, u.name AS employee_name, u.department FROM leave_requests l JOIN users u ON u.id=l.user_id ORDER BY (l.status='pending') DESC, l.id DESC"
    )->fetchAll();
    layout_open('Leave Approval', 'approvals');
    ?>
    <div class="ph"><div><h1>Leave Approval</h1><p class="small muted">Review and decide staff time-off requests.</p></div></div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Employee</th><th>Type</th><th>Dates</th><th>Reason</th><th>Status</th><th>Decision</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $l): ?>
          <tr>
            <td><strong><?= h($l['employee_name']) ?></strong><div class="small muted"><?= h($l['department']) ?></div></td>
            <td><?= h($l['leave_type']) ?></td>
            <td class="small"><?= h($l['start_date']) ?> → <?= h($l['end_date']) ?> (<?= (int)$l['days'] ?>d)</td>
            <td class="small muted"><?= h($l['reason']) ?></td>
            <td><?= status_tag($l['status']) ?></td>
            <td>
              <?php if ($l['status'] === 'pending'): ?>
              <form method="POST" action="<?= url('approvals') ?>" style="display:inline-flex;gap:6px"><?= csrf_field() ?>
                <input type="hidden" name="leave_id" value="<?= (int)$l['id'] ?>">
                <button name="decision" value="approve" class="btn btn-green btn-sm">Approve</button>
                <button name="decision" value="reject" class="btn btn-danger btn-sm">Reject</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_approvals(): void {
    verify_csrf();
    $u = require_login();   // intended: Admin or Manager
    $id = (int)($_POST['leave_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    if ($id > 0 && in_array($decision, ['approve', 'reject'], true)) {
        $status = $decision === 'approve' ? 'approved' : 'rejected';
        db()->prepare("UPDATE leave_requests SET status=?, reviewed_by=? WHERE id=?")->execute([$status, (int)$u['id'], $id]);
        flash('success', "Leave request #$id $status.");
    }
    redirect('approvals');
}

/* ── SUBMIT LEAVE (everyone) ──────────────────────────────── */

function page_leave(): void {
    $u = require_login();
    $st = db()->prepare("SELECT * FROM leave_requests WHERE user_id=? ORDER BY id DESC");
    $st->execute([(int)$u['id']]);
    $mine = $st->fetchAll();
    layout_open('Submit Leave', 'leave');
    ?>
    <div class="ph"><div><h1>Submit Leave</h1><p class="small muted">Request time off and track your own requests.</p></div></div>
    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('leave') ?>"><?= csrf_field() ?>
        <h2 style="font-size:0.98rem;margin-bottom:12px">Request Time Off</h2>
        <div class="form-row"><label class="l">Type</label><select class="in" name="leave_type"><option>Annual</option><option>Sick</option><option>Personal</option><option>Parental</option></select></div>
        <div class="grid g2" style="gap:10px">
          <div class="form-row"><label class="l">Start</label><input class="in" type="date" name="start_date" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></div>
          <div class="form-row"><label class="l">End</label><input class="in" type="date" name="end_date" required value="<?= date('Y-m-d', strtotime('+9 days')) ?>"></div>
        </div>
        <div class="form-row"><label class="l">Reason</label><input class="in" name="reason" required maxlength="250" placeholder="Reason for time off"></div>
        <button class="btn btn-p btn-sm">Submit Request</button>
      </form>
      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>My Requests</h2><span class="small muted"><?= count($mine) ?></span></div>
        <table class="tbl">
          <thead><tr><th>Type</th><th>Dates</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($mine as $l): ?>
            <tr><td><?= h($l['leave_type']) ?></td><td class="small"><?= h($l['start_date']) ?> → <?= h($l['end_date']) ?></td><td><?= status_tag($l['status']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$mine): ?><tr><td colspan="3" class="empty">No requests yet.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
<?php
    layout_close();
}

function action_leave(): void {
    verify_csrf();
    $u = require_login();
    $type  = in_array($_POST['leave_type'] ?? '', ['Annual', 'Sick', 'Personal', 'Parental'], true) ? $_POST['leave_type'] : 'Annual';
    $start = $_POST['start_date'] ?? '';
    $end   = $_POST['end_date'] ?? '';
    $why   = trim($_POST['reason'] ?? '');
    if (!DateTime::createFromFormat('Y-m-d', $start) || !DateTime::createFromFormat('Y-m-d', $end) || $end < $start || $why === '') {
        flash('error', 'Please enter valid dates and a reason.');
        redirect('leave');
    }
    $days = max(1, (int)(new DateTime($start))->diff(new DateTime($end))->days + 1);
    db()->prepare("INSERT INTO leave_requests(user_id,leave_type,start_date,end_date,days,reason) VALUES(?,?,?,?,?,?)")
        ->execute([(int)$u['id'], $type, $start, $end, $days, mb_substr($why, 0, 300)]);
    flash('success', 'Leave request submitted.');
    redirect('leave');
}

/* ── PAYROLL MANAGEMENT (intended: Admin) ─────────────────── */

function page_payroll(): void {
    require_login();   // intended: Admin only
    $rows = db()->query("SELECT employee_code, name, department, role, salary FROM users WHERE status='active' ORDER BY salary DESC")->fetchAll();
    $total = 0;
    layout_open('Payroll Management', 'payroll');
    ?>
    <div class="ph"><div><h1>Payroll Management</h1><p class="small muted">Monthly compensation run for all active staff.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Payroll Register — <?= date('F Y') ?></h2><span class="small muted">Confidential</span></div>
      <table class="tbl">
        <thead><tr><th>Code</th><th>Employee</th><th>Annual Salary</th><th>Monthly Gross</th><th>Tax (24%)</th><th>Net Pay</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): $gross = $r['salary'] / 12; $tax = $gross * 0.24; $net = $gross - $tax; $total += $net; ?>
          <tr>
            <td class="mono small muted"><?= h($r['employee_code']) ?></td>
            <td><div style="font-weight:600"><?= h($r['name']) ?></div><div class="small muted"><?= h($r['department']) ?></div></td>
            <td class="mono">$<?= number_format((int)$r['salary']) ?></td>
            <td class="mono">$<?= number_format($gross, 2) ?></td>
            <td class="mono muted">-$<?= number_format($tax, 2) ?></td>
            <td class="mono" style="font-weight:700;color:var(--nx-green)">$<?= number_format($net, 2) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="5" style="text-align:right;font-weight:600">Total net this month</td><td class="mono" style="font-weight:700">$<?= number_format($total, 2) ?></td></tr></tfoot>
      </table>
    </div>
<?php
    layout_close();
}

/* ── ROLE MANAGEMENT (intended: Admin) ────────────────────── */

function page_roles(): void {
    $u = require_login();   // intended: Admin only
    $rows = db()->query("SELECT id, employee_code, name, username, role FROM users ORDER BY id")->fetchAll();
    layout_open('Role Management', 'roles');
    ?>
    <div class="ph"><div><h1>Role Management</h1><p class="small muted">Assign access roles to staff accounts.</p></div></div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Employee</th><th>Username</th><th>Current Role</th><th>Assign</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td><div style="font-weight:600"><?= h($r['name']) ?></div><div class="small mono muted"><?= h($r['employee_code']) ?></div></td>
            <td class="small mono"><?= h($r['username']) ?></td>
            <td><span class="tag <?= $r['role'] === 'admin' ? 't-indigo' : ($r['role'] === 'manager' ? 't-amber' : 't-grey') ?>"><?= h(strtoupper($r['role'])) ?></span></td>
            <td>
              <form method="POST" action="<?= url('roles') ?>" style="display:inline-flex;gap:6px"><?= csrf_field() ?>
                <input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
                <select name="role" class="in" style="width:130px;padding:4px 8px;font-size:0.78rem">
                  <?php foreach (['employee', 'manager', 'admin'] as $ro): ?>
                  <option value="<?= $ro ?>" <?= $r['role'] === $ro ? 'selected' : '' ?>><?= ucfirst($ro) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-o btn-sm">Assign</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_roles(): void {
    verify_csrf();
    require_login();   // intended: Admin only
    $id   = (int)($_POST['uid'] ?? 0);
    $role = in_array($_POST['role'] ?? '', ['employee', 'manager', 'admin'], true) ? $_POST['role'] : '';
    if ($id > 0 && $role !== '') {
        db()->prepare("UPDATE users SET role=? WHERE id=?")->execute([$role, $id]);
        flash('success', "Role updated to $role.");
    }
    redirect('roles');
}

/* ── APPLICATION SETTINGS (intended: Admin) ───────────────── */

function page_settings(): void {
    require_login();   // intended: Admin only
    $cfg = db()->query("SELECT config_key, config_value FROM app_config")->fetchAll(PDO::FETCH_KEY_PAIR);
    layout_open('Application Settings', 'settings');
    ?>
    <div class="ph"><div><h1>Application Settings</h1><p class="small muted">Company-wide portal configuration.</p></div></div>
    <form class="card pad" method="POST" action="<?= url('settings') ?>" style="max-width:560px"><?= csrf_field() ?>
      <div class="form-row"><label class="l">Company Name</label><input class="in" name="company_name" value="<?= h($cfg['company_name'] ?? '') ?>"></div>
      <div class="grid g2" style="gap:10px">
        <div class="form-row"><label class="l">Fiscal Year</label><input class="in" name="fiscal_year" value="<?= h($cfg['fiscal_year'] ?? '') ?>"></div>
        <div class="form-row"><label class="l">Work Week</label><input class="in" name="work_week" value="<?= h($cfg['work_week'] ?? '') ?>"></div>
      </div>
      <div class="form-row"><label class="l">Support Email</label><input class="in" name="support_email" value="<?= h($cfg['support_email'] ?? '') ?>"></div>
      <button class="btn btn-p btn-sm">Save Settings</button>
    </form>
<?php
    layout_close();
}

function action_settings(): void {
    verify_csrf();
    require_login();   // intended: Admin only
    $up = db()->prepare("INSERT INTO app_config(config_key, config_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)");
    foreach (['company_name', 'fiscal_year', 'work_week', 'support_email'] as $k) {
        if (isset($_POST[$k])) {
            $up->execute([$k, mb_substr(trim($_POST[$k]), 0, 200)]);
        }
    }
    flash('success', 'Settings saved.');
    redirect('settings');
}

/* ── OWN PROFILE (everyone) ───────────────────────────────── */

function page_profile(): void {
    $u = require_login();
    $mgr = '—';
    if (!empty($u['manager_id'])) {
        $st = db()->prepare("SELECT name FROM users WHERE id=?");
        $st->execute([(int)$u['manager_id']]);
        $mgr = $st->fetchColumn() ?: '—';
    }
    layout_open('My Profile', 'profile');
    ?>
    <div class="ph"><div><h1>My Profile</h1><p class="small muted">Your personal details and password.</p></div></div>
    <div class="card pad" style="margin-bottom:18px">
      <div class="grid g4">
        <div><div class="small muted">Employee Code</div><strong class="mono"><?= h($u['employee_code']) ?></strong></div>
        <div><div class="small muted">Role</div><strong style="text-transform:uppercase"><?= h($u['role']) ?></strong></div>
        <div><div class="small muted">Department</div><strong><?= h($u['department']) ?></strong></div>
        <div><div class="small muted">Reports To</div><strong><?= h($mgr) ?></strong></div>
      </div>
    </div>
    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('profile') ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="info">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Contact Details</h2>
        <div class="form-row"><label class="l">Phone</label><input class="in" name="phone" value="<?= h($u['phone']) ?>" maxlength="30"></div>
        <div class="form-row"><label class="l">Location</label><input class="in" name="location" value="<?= h($u['location']) ?>" maxlength="100"></div>
        <button class="btn btn-p btn-sm">Save</button>
      </form>
      <form class="card pad" method="POST" action="<?= url('profile') ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Change Password</h2>
        <div class="form-row"><label class="l">Current Password</label><input class="in" type="password" name="current_password" required></div>
        <div class="form-row"><label class="l">New Password</label><input class="in" type="password" name="new_password" required minlength="8"></div>
        <button class="btn btn-o btn-sm">Update Password</button>
      </form>
    </div>
<?php
    layout_close();
}

function action_profile(): void {
    verify_csrf();
    $u = require_login();
    $act = $_POST['action'] ?? '';
    if ($act === 'info') {
        db()->prepare("UPDATE users SET phone=?, location=? WHERE id=?")->execute([
            mb_substr(trim($_POST['phone'] ?? ''), 0, 30),
            mb_substr(trim($_POST['location'] ?? ''), 0, 100),
            (int)$u['id'],
        ]);
        flash('success', 'Profile updated.');
    } elseif ($act === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($cur, $u['password_hash']) || strlen($new) < 8) {
            flash('error', 'Current password incorrect or new password too short.');
            redirect('profile');
        }
        db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
        flash('success', 'Password updated.');
    }
    redirect('profile');
}
