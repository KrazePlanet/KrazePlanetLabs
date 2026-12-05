<?php
/* ══════════════ NEXUS CORPORATE HR PORTAL PAGES ══════════════ */

const NX_ROLES = [
    'employee'   => ['Employee', 'Personal profile, leave requests, payslips, and the staff directory.'],
    'manager'    => ['Manager', 'Everything an employee has, plus team directory, leave approvals, and reports.'],
    'admin'      => ['Administrator', 'Full HR, payroll, department, role, and portal settings control.'],
    'instructor' => ['Instructor', 'Read-only workforce overview and audit history for program leads.'],
];

function nx_role_picker(string $name, string $selected): string {
    $out = '<div class="nx-roletabs" role="tablist">';
    foreach (NX_ROLES as $key => [$label, $desc]) {
        $on = $selected === $key ? ' checked' : '';
        $out .= '<label class="nx-roletab">'
            . '<input type="radio" name="' . h($name) . '" value="' . h($key) . '"' . $on . '>'
            . '<span>' . h($label) . '</span></label>';
    }
    return $out . '</div>';
}

function page_login(): void {
    $u = user();
    if ($u) {
        redirect('');
    }
    $selRole = isset($_GET['as'], NX_ROLES[$_GET['as']]) ? $_GET['as'] : 'employee';
    layout_open('Sign In');
    ?>
<div style="max-width:560px;margin:24px auto">
  <div class="card pad" style="padding:28px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:4px">CORPORATE SSO</div>
    <h1 style="font-size:1.35rem;margin-bottom:4px">Sign in to the Nexus Portal</h1>
    <p class="small muted" style="margin-bottom:20px">Access employee services, team leave workflows, and corporate HR administration.</p>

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
        audit_log('LOGIN_FAILED', 'denied', "Invalid credentials for '$un'");
        flash('error', 'Invalid username or password.');
        redirect('login');
    }

    session_regenerate_id(true);
    $_SESSION['nx_uid'] = (int)$u['id'];
    audit_log('LOGIN_SUCCESS', 'allowed', "Authenticated as {$u['username']} ({$u['role']})");
    redirect('');
}

function page_register(): void {
    if (user()) redirect('');
    $selRole = isset($_POST['role'], NX_ROLES[$_POST['role']]) ? $_POST['role'] : 'employee';
    layout_open('Create Account');
    $depts = db()->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();
    ?>
<div style="max-width:620px;margin:24px auto">
  <div class="card pad" style="padding:28px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:4px">NEW ACCOUNT</div>
    <h1 style="font-size:1.35rem;margin-bottom:4px">Create your Nexus account</h1>
    <p class="small muted" style="margin-bottom:20px">Register to access the corporate portal. Choose the account type that matches your role.</p>

    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <label class="l">Account type</label>
        <?= nx_role_picker('role', $selRole) ?>
      </div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required value="<?= h($_POST['name'] ?? '') ?>"></div>
        <div class="form-row"><label class="l">Username</label><input class="in" name="username" required value="<?= h($_POST['username'] ?? '') ?>" placeholder="e.g. jtaylor"></div>
      </div>
      <div class="form-row"><label class="l">Work email</label><input class="in" type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Department</label><select class="in" name="department_id"><?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label class="l">Job title</label><input class="in" name="job_title" value="<?= h($_POST['job_title'] ?? '') ?>" placeholder="e.g. Software Engineer"></div>
      </div>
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
    $role  = isset($_POST['role'], NX_ROLES[$_POST['role']]) ? $_POST['role'] : 'employee';
    $name  = trim($_POST['name'] ?? '');
    $un    = strtolower(trim($_POST['username'] ?? ''));
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password2'] ?? '');
    $dept  = (int)($_POST['department_id'] ?? 0) ?: null;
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

    $code = 'NX-' . mt_rand(1100, 9999);
    $salaryByRole = ['admin' => 170000, 'manager' => 150000, 'instructor' => 0, 'employee' => 95000];
    db()->prepare("INSERT INTO users(employee_code,username,name,email,password_hash,role,department_id,job_title,salary) VALUES(?,?,?,?,?,?,?,?,?)")
        ->execute([$code, $un, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $dept, $title, $salaryByRole[$role]]);
    $newId = (int)db()->lastInsertId();

    db()->prepare("INSERT INTO notifications(user_id,category,title,message,is_read) VALUES(?,?,?,?,0)")
        ->execute([$newId, 'system', 'Welcome to Nexus', "Your account ($code) is active. Complete your profile to get started."]);
    audit_log('ACCOUNT_REGISTERED', 'allowed', "New $role account $un created");

    session_regenerate_id(true);
    $_SESSION['nx_uid'] = $newId;
    flash('success', "Welcome, $name. Your account has been created.");
    redirect('');
}

function action_logout(): void {
    verify_csrf();
    audit_log('LOGOUT', 'info', 'Session ended');
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}

function page_dashboard(): void {
    $u = require_login();
    $pdo = db();
    $uid = (int)$u['id'];

    $stLeaves = $pdo->prepare("SELECT * FROM leave_requests WHERE user_id=? ORDER BY id DESC LIMIT 5");
    $stLeaves->execute([$uid]);
    $myLeaves = $stLeaves->fetchAll();

    $stNotifs = $pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 5");
    $stNotifs->execute([$uid]);
    $notifs = $stNotifs->fetchAll();

    $announcements = $pdo->query("SELECT title, body, author, created_at FROM announcements ORDER BY pinned DESC, id DESC LIMIT 4")->fetchAll();

    $adminMetrics = null;
    if ($u['role'] === 'admin') {
        $adminMetrics = [
            'employees'   => (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn(),
            'departments' => (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn(),
            'pending'     => (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn(),
            'payroll'     => (float)$pdo->query("SELECT COALESCE(SUM(net_pay),0) FROM payroll_records")->fetchColumn(),
        ];
    }

    layout_open('Dashboard', '');
    ?>
    <div class="ph">
      <div>
        <h1>Welcome back, <?= h($u['name']) ?></h1>
        <p class="small muted"><?= h($u['job_title']) ?> · <?= h($u['department_name'] ?: 'Corporate') ?> · Role: <strong><?= h(strtoupper($u['role'])) ?></strong></p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= url('leave') ?>" class="btn btn-o btn-sm">Submit Leave</a>
        <a href="<?= url('profile') ?>" class="btn btn-p btn-sm">My Profile</a>
      </div>
    </div>

    <?php if ($adminMetrics): ?>
    <div class="nx-summary-strip">
      <div class="nx-summary-cell"><div class="k">Total Employees</div><div class="v"><?= $adminMetrics['employees'] ?></div><div class="sub"><a href="<?= url('employees') ?>">Manage directory</a></div></div>
      <div class="nx-summary-cell"><div class="k">Departments</div><div class="v"><?= $adminMetrics['departments'] ?></div><div class="sub"><a href="<?= url('departments') ?>">View units</a></div></div>
      <div class="nx-summary-cell"><div class="k">Pending Leave</div><div class="v" style="color:var(--nx-amber)"><?= $adminMetrics['pending'] ?></div><div class="sub"><a href="<?= url('leave') ?>">Review queue</a></div></div>
      <div class="nx-summary-cell"><div class="k">Monthly Net Payroll</div><div class="v" style="color:var(--nx-green)">$<?= number_format($adminMetrics['payroll'], 0) ?></div><div class="sub"><a href="<?= url('payroll') ?>">Payroll register</a></div></div>
    </div>
    <?php endif; ?>

    <div class="grid g2" style="align-items:start">
      <div class="card">
        <div class="card-hdr"><h2>My Leave Requests</h2><a href="<?= url('leave') ?>" class="small" style="font-weight:600">Manage →</a></div>
        <?php if (!$myLeaves): ?>
          <div class="empty">No leave requests submitted.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Dates</th><th>Type</th><th>Status</th></tr></thead>
              <tbody>
                <?php foreach ($myLeaves as $l): ?>
                <tr>
                  <td><strong><?= h($l['start_date']) ?> → <?= h($l['end_date']) ?></strong><div class="small muted"><?= (int)$l['days'] ?> day(s)</div></td>
                  <td><?= h($l['leave_type']) ?></td>
                  <td><?= status_tag($l['status']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hdr"><h2>Recent Notifications</h2><a href="<?= url('notifications') ?>" class="small" style="font-weight:600">View all →</a></div>
        <?php if (!$notifs): ?>
          <div class="empty">No notifications on file.</div>
        <?php else: foreach ($notifs as $i => $n): ?>
          <div style="padding:12px 16px;<?= $i > 0 ? 'border-top:1px solid var(--nx-border);' : '' ?>">
            <div style="font-weight:600;font-size:0.86rem"><?= h($n['title']) ?></div>
            <div class="small muted"><?= h($n['message']) ?></div>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>

    <?php if ($announcements): ?>
    <div class="card" style="margin-top:18px">
      <div class="card-hdr"><h2>Company Announcements</h2><span class="small muted">People &amp; Operations</span></div>
      <?php foreach ($announcements as $i => $a): ?>
      <div style="padding:14px 18px;<?= $i > 0 ? 'border-top:1px solid var(--nx-border);' : '' ?>">
        <div style="font-weight:600;font-size:0.9rem"><?= h($a['title']) ?></div>
        <div class="small muted" style="margin:3px 0 6px"><?= h($a['body']) ?></div>
        <div class="small muted" style="font-size:0.74rem"><?= h($a['author']) ?> · <?= h(date('M j, Y', strtotime($a['created_at']))) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
<?php
    layout_close();
}

function page_employees(): void {
    $u = rbac_gate(['admin'], fn($usr) => $usr['role'] !== 'guest', 'EMPLOYEES_PAGE');

    $search = trim($_GET['search'] ?? '');
    $role   = trim($_GET['role'] ?? '');
    $deptId = (int)($_GET['department_id'] ?? 0);
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 7;
    $offset = ($page - 1) * $limit;

    $clauses = ["u.role != 'instructor'"];
    $params = [];
    if ($search !== '') {
        $clauses[] = "(u.name LIKE ? OR u.email LIKE ? OR u.employee_code LIKE ? OR u.job_title LIKE ?)";
        $like = "%$search%";
        array_push($params, $like, $like, $like, $like);
    }
    if (in_array($role, ['admin', 'manager', 'employee'], true)) {
        $clauses[] = "u.role = ?";
        $params[] = $role;
    }
    if ($deptId > 0) {
        $clauses[] = "u.department_id = ?";
        $params[] = $deptId;
    }
    $where = 'WHERE ' . implode(' AND ', $clauses);

    $pdo = db();
    $stCount = $pdo->prepare("SELECT COUNT(*) FROM users u $where");
    $stCount->execute($params);
    $total = (int)$stCount->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $limit));

    $st = $pdo->prepare(
        "SELECT u.*, d.name AS department_name
         FROM users u
         LEFT JOIN departments d ON d.id = u.department_id
         $where
         ORDER BY u.id ASC
         LIMIT $limit OFFSET $offset"
    );
    $st->execute($params);
    $employees = $st->fetchAll();
    $depts = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll();

    layout_open('Employees', 'employees');
    ?>
    <div class="ph">
      <div>
        <h1>Employee Management</h1>
        <p class="small muted">Corporate directory, compensation records, and onboarding (<?= $total ?> employees).</p>
      </div>
      <form method="GET" action="<?= url('employees') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="search" value="<?= h($search) ?>" placeholder="Search name, code, title..." style="width:190px">
        <select name="role" class="in" style="width:120px" onchange="this.form.submit()">
          <option value="">All Roles</option>
          <?php foreach (['admin', 'manager', 'employee'] as $r): ?>
          <option value="<?= $r ?>" <?= $role === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="department_id" class="in" style="width:165px" onchange="this.form.submit()">
          <option value="0">All Departments</option>
          <?php foreach ($depts as $d): ?>
          <option value="<?= (int)$d['id'] ?>" <?= $deptId === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-p btn-sm">Filter</button>
      </form>
    </div>

    <div class="card" style="margin-bottom:18px">
      <div class="tbl-wrap">
        <table class="tbl">
          <thead><tr><th>Code</th><th>Employee</th><th>Department &amp; Title</th><th>Role</th><th>Salary</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($employees as $emp): ?>
            <tr>
              <td class="mono small muted"><?= h($emp['employee_code']) ?></td>
              <td><div style="font-weight:600"><?= h($emp['name']) ?></div><div class="small muted"><?= h($emp['email']) ?></div></td>
              <td><div><?= h($emp['department_name'] ?: '—') ?></div><div class="small muted"><?= h($emp['job_title']) ?></div></td>
              <td><span class="tag t-grey"><?= h(strtoupper($emp['role'])) ?></span></td>
              <td class="mono">$<?= number_format((int)$emp['salary']) ?></td>
              <td><?= status_tag($emp['status']) ?></td>
              <td style="text-align:right">
                <?php if ($emp['status'] === 'active' && (int)$emp['id'] !== (int)$u['id']): ?>
                <form method="POST" action="<?= url('employees') ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="deactivate">
                  <input type="hidden" name="emp_id" value="<?= (int)$emp['id'] ?>">
                  <button class="btn btn-danger btn-sm">Deactivate</button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card-hdr" style="border-top:1px solid var(--nx-border);border-bottom:0">
        <span class="small muted">Page <?= $page ?> of <?= $totalPages ?></span>
        <div style="display:flex;gap:6px">
          <?php if ($page > 1): ?><a class="btn btn-o btn-sm" href="<?= url('employees?page=' . ($page - 1)) ?>">Prev</a><?php endif; ?>
          <?php if ($page < $totalPages): ?><a class="btn btn-o btn-sm" href="<?= url('employees?page=' . ($page + 1)) ?>">Next</a><?php endif; ?>
        </div>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('employees') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Onboard New Employee</h2>
      <div class="grid g4" style="gap:10px">
        <div class="form-row"><label class="l">Username</label><input class="in" name="username" required></div>
        <div class="form-row"><label class="l">Full Name</label><input class="in" name="name" required></div>
        <div class="form-row"><label class="l">Email</label><input class="in" type="email" name="email" required></div>
        <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8" value="Welcome@2026"></div>
        <div class="form-row"><label class="l">Department</label><select class="in" name="department_id"><?php foreach ($depts as $d): ?><option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label class="l">Job Title</label><input class="in" name="job_title" required value="Software Engineer"></div>
        <div class="form-row"><label class="l">Role</label><select class="in" name="role"><option value="employee">Employee</option><option value="manager">Manager</option><option value="admin">Admin</option></select></div>
        <div class="form-row"><label class="l">Annual Salary</label><input class="in" type="number" name="salary" value="90000"></div>
      </div>
      <button class="btn btn-p btn-sm">Create Employee</button>
    </form>
<?php
    layout_close();
}

function action_employees(): void {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        rbac_gate(['admin'], fn() => true, 'CREATE_EMPLOYEE');
        $un    = strtolower(trim($_POST['username'] ?? ''));
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw    = (string)($_POST['password'] ?? 'Welcome@2026');
        $role  = in_array($_POST['role'] ?? '', ['admin', 'manager', 'employee'], true) ? $_POST['role'] : 'employee';
        $dept  = (int)($_POST['department_id'] ?? 0) ?: null;
        $title = mb_substr(trim($_POST['job_title'] ?? 'Associate'), 0, 100);
        $sal   = max(30000, (int)($_POST['salary'] ?? 85000));

        if ($un === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
            flash('error', 'Please enter valid username, name, email, and 8+ char password.');
            redirect('employees');
        }
        $exists = db()->prepare("SELECT 1 FROM users WHERE username=? OR email=?");
        $exists->execute([$un, $email]);
        if ($exists->fetchColumn()) {
            flash('error', 'Username or email already exists.');
            redirect('employees');
        }
        $code = 'NX-' . mt_rand(1100, 9999);
        db()->prepare("INSERT INTO users(employee_code,username,name,email,password_hash,role,department_id,job_title,salary) VALUES(?,?,?,?,?,?,?,?,?)")
            ->execute([$code, $un, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $dept, $title, $sal]);
        audit_log('EMPLOYEE_CREATED', 'allowed', "Created $un ($role)");
        flash('success', "Employee $name ($code) created.");
    } elseif ($act === 'deactivate') {
        $admin = require_roles(['admin'], 'ADMIN_EMPLOYEE_DELETE');
        $eid = (int)($_POST['emp_id'] ?? 0);
        if ($eid > 0 && $eid !== (int)$admin['id']) {
            db()->prepare("UPDATE users SET status='inactive' WHERE id=? AND role != 'instructor'")->execute([$eid]);
            audit_log('EMPLOYEE_DEACTIVATED', 'allowed', "Deactivated #$eid");
            flash('info', 'Employee deactivated.');
        }
    }
    redirect('employees');
}

function page_departments(): void {
    $u = require_login();
    $depts = db()->query(
        "SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.department_id=d.id AND u.status='active') AS member_count
         FROM departments d ORDER BY d.name"
    )->fetchAll();

    layout_open('Departments', 'departments');
    ?>
    <div class="ph">
      <div><h1>Departments</h1><p class="small muted">Corporate organizational units, department leads, and office locations.</p></div>
    </div>

    <div class="grid g2" style="margin-bottom:18px">
      <?php foreach ($depts as $d): ?>
      <div class="card pad">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
          <span class="mono small" style="color:var(--nx-accent);font-weight:700"><?= h($d['code']) ?></span>
          <span class="tag t-grey"><?= (int)$d['member_count'] ?> members</span>
        </div>
        <h2 style="font-size:1rem;margin-bottom:4px"><?= h($d['name']) ?></h2>
        <p class="small muted" style="margin-bottom:10px"><?= h($d['description']) ?></p>
        <div class="small" style="padding-top:8px;border-top:1px solid var(--nx-border);display:flex;justify-content:space-between">
          <span>Lead: <strong><?= h($d['head_name'] ?: '—') ?></strong></span>
          <span class="muted"><?= h($d['location']) ?></span>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($u['role'] === 'admin'): ?>
    <form class="card pad" method="POST" action="<?= url('departments') ?>">
      <?= csrf_field() ?>
      <h2 style="font-size:0.98rem;margin-bottom:12px">Add Department</h2>
      <div class="grid g3" style="gap:10px">
        <div class="form-row"><label class="l">Code</label><input class="in" name="code" required maxlength="16" placeholder="SEC"></div>
        <div class="form-row"><label class="l">Name</label><input class="in" name="name" required maxlength="100"></div>
        <div class="form-row"><label class="l">Lead</label><input class="in" name="head_name" maxlength="100"></div>
        <div class="form-row"><label class="l">Budget (USD)</label><input class="in" type="number" name="budget" value="450000"></div>
        <div class="form-row"><label class="l">Location</label><input class="in" name="location" maxlength="120"></div>
        <div class="form-row"><label class="l">Description</label><input class="in" name="description" maxlength="255"></div>
      </div>
      <button class="btn btn-p btn-sm">Create Department</button>
    </form>
    <?php endif; ?>
<?php
    layout_close();
}

function action_departments(): void {
    require_roles(['admin'], 'ADMIN_DEPT_CREATE');
    verify_csrf();
    $code = strtoupper(trim($_POST['code'] ?? ''));
    $name = trim($_POST['name'] ?? '');
    if ($code !== '' && $name !== '') {
        db()->prepare("INSERT INTO departments(code,name,head_name,budget,location,description) VALUES(?,?,?,?,?,?)")
            ->execute([$code, $name, trim($_POST['head_name'] ?? ''), (int)($_POST['budget'] ?? 0), trim($_POST['location'] ?? ''), trim($_POST['description'] ?? '')]);
        flash('success', "Department $name created.");
    }
    redirect('departments');
}

function page_team(): void {
    $u = require_roles(['admin', 'manager'], 'MANAGER_TEAM_VIEW');
    $pdo = db();
    if ($u['role'] === 'admin') {
        $members = $pdo->query("SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role != 'instructor' ORDER BY u.name")->fetchAll();
    } else {
        $st = $pdo->prepare("SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.manager_id=? OR u.id=? ORDER BY u.name");
        $st->execute([(int)$u['id'], (int)$u['id']]);
        $members = $st->fetchAll();
    }

    layout_open('Team Management', 'team');
    ?>
    <div class="ph">
      <div><h1>Team Management</h1><p class="small muted">Assigned direct reports, titles, and office assignments.</p></div>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Code</th><th>Member</th><th>Department</th><th>Job Title &amp; Location</th><th>Update</th></tr></thead>
        <tbody>
          <?php foreach ($members as $m): ?>
          <tr>
            <td class="mono small muted"><?= h($m['employee_code']) ?></td>
            <td><div style="font-weight:600"><?= h($m['name']) ?></div><div class="small muted"><?= h($m['email']) ?></div></td>
            <td class="small"><?= h($m['department_name'] ?: '—') ?></td>
            <td class="small"><div><?= h($m['job_title']) ?></div><div class="muted"><?= h($m['location']) ?></div></td>
            <td>
              <form method="POST" action="<?= url('team') ?>" style="display:inline-flex;gap:6px">
                <?= csrf_field() ?>
                <input type="hidden" name="member_id" value="<?= (int)$m['id'] ?>">
                <input class="in" name="job_title" value="<?= h($m['job_title']) ?>" style="width:160px;padding:4px 8px;font-size:0.78rem">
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
    $u = require_roles(['admin', 'manager'], 'MANAGER_TEAM_UPDATE');
    verify_csrf();
    $mid = (int)($_POST['member_id'] ?? 0);
    $title = mb_substr(trim($_POST['job_title'] ?? ''), 0, 100);
    $st = db()->prepare("SELECT manager_id FROM users WHERE id=?");
    $st->execute([$mid]);
    $mgr = $st->fetchColumn();
    if ($mgr !== false && ($u['role'] === 'admin' || (int)$mgr === (int)$u['id']) && $title !== '') {
        db()->prepare("UPDATE users SET job_title=? WHERE id=?")->execute([$title, $mid]);
        flash('success', 'Team member title updated.');
    } else {
        flash('error', 'Unable to update that team member.');
    }
    redirect('team');
}

function page_leave(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $pdo = db();

    $stMy = $pdo->prepare("SELECT * FROM leave_requests WHERE user_id=? ORDER BY id DESC");
    $stMy->execute([$uid]);
    $myLeaves = $stMy->fetchAll();

    $teamLeaves = [];
    if ($u['role'] === 'admin') {
        $teamLeaves = $pdo->query("SELECT lr.*, u.name AS employee_name, d.name AS department_name FROM leave_requests lr JOIN users u ON u.id=lr.user_id LEFT JOIN departments d ON d.id=u.department_id ORDER BY lr.id DESC")->fetchAll();
    } elseif ($u['role'] === 'manager') {
        $stT = $pdo->prepare("SELECT lr.*, u.name AS employee_name, d.name AS department_name FROM leave_requests lr JOIN users u ON u.id=lr.user_id LEFT JOIN departments d ON d.id=u.department_id WHERE u.manager_id=? ORDER BY lr.id DESC");
        $stT->execute([$uid]);
        $teamLeaves = $stT->fetchAll();
    }

    layout_open('Leave Management', 'leave');
    ?>
    <div class="ph">
      <div><h1>Leave Management</h1><p class="small muted">Submit personal time-off requests and review team approvals.</p></div>
    </div>

    <div class="grid g2" style="align-items:start;margin-bottom:18px">
      <form class="card pad" method="POST" action="<?= url('leave') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="submit">
        <h2 style="font-size:0.98rem;margin-bottom:12px">Request Time Off</h2>
        <div class="grid g3" style="gap:10px">
          <div class="form-row"><label class="l">Type</label><select class="in" name="leave_type"><option>Annual</option><option>Sick</option><option>Personal</option><option>Parental</option></select></div>
          <div class="form-row"><label class="l">Start Date</label><input class="in" type="date" name="start_date" required value="<?= date('Y-m-d', strtotime('+5 days')) ?>"></div>
          <div class="form-row"><label class="l">End Date</label><input class="in" type="date" name="end_date" required value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></div>
        </div>
        <div class="form-row"><label class="l">Reason</label><input class="in" name="reason" required maxlength="250" placeholder="Reason for time off"></div>
        <button class="btn btn-p btn-sm">Submit Request</button>
      </form>

      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>My Leave History</h2><span class="small muted"><?= count($myLeaves) ?></span></div>
        <table class="tbl">
          <thead><tr><th>ID</th><th>Dates</th><th>Type</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($myLeaves as $l): ?>
            <tr>
              <td class="mono small muted">#<?= (int)$l['id'] ?></td>
              <td><?= h($l['start_date']) ?> → <?= h($l['end_date']) ?> (<?= (int)$l['days'] ?>d)</td>
              <td><?= h($l['leave_type']) ?></td>
              <td><?= status_tag($l['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <?php if (in_array($u['role'], ['admin', 'manager'], true)): ?>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Team Leave Approval Queue</h2><span class="small muted"><?= count($teamLeaves) ?></span></div>
      <table class="tbl">
        <thead><tr><th>Employee</th><th>Dates</th><th>Reason</th><th>Status</th><th>Decision</th></tr></thead>
        <tbody>
          <?php foreach ($teamLeaves as $l): ?>
          <tr>
            <td><strong><?= h($l['employee_name']) ?></strong> <span class="small muted">(<?= h($l['department_name']) ?>)</span></td>
            <td><?= h($l['start_date']) ?> → <?= h($l['end_date']) ?> (<?= (int)$l['days'] ?>d)</td>
            <td class="small muted"><?= h($l['reason']) ?></td>
            <td><?= status_tag($l['status']) ?></td>
            <td>
              <?php if ($l['status'] === 'pending'): ?>
              <form method="POST" action="<?= url('leave') ?>" style="display:inline-flex;gap:6px">
                <?= csrf_field() ?>
                <input type="hidden" name="leave_id" value="<?= (int)$l['id'] ?>">
                <button name="action" value="approve" class="btn btn-green btn-sm">Approve</button>
                <button name="action" value="reject" class="btn btn-danger btn-sm">Reject</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
<?php
    layout_close();
}

function action_leave(): void {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'submit') {
        $u = require_login();
        $type  = in_array($_POST['leave_type'] ?? '', ['Annual', 'Sick', 'Personal', 'Parental'], true) ? $_POST['leave_type'] : 'Annual';
        $start = $_POST['start_date'] ?? '';
        $end   = $_POST['end_date'] ?? '';
        $why   = trim($_POST['reason'] ?? '');
        if (!DateTime::createFromFormat('Y-m-d', $start) || !DateTime::createFromFormat('Y-m-d', $end) || $end < $start || $why === '') {
            flash('error', 'Please enter valid dates and reason.');
            redirect('leave');
        }
        $days = max(1, (int)(new DateTime($start))->diff(new DateTime($end))->days + 1);
        db()->prepare("INSERT INTO leave_requests(user_id,leave_type,start_date,end_date,days,reason) VALUES(?,?,?,?,?,?)")
            ->execute([(int)$u['id'], $type, $start, $end, $days, mb_substr($why, 0, 300)]);
        flash('success', 'Leave request submitted.');
    } elseif (in_array($act, ['approve', 'reject'], true)) {
        $u = rbac_gate(['admin', 'manager'], fn($usr) => in_array($usr['role'], ['admin', 'manager', 'employee'], true), 'LEAVE_DECISION');
        $lid = (int)($_POST['leave_id'] ?? 0);
        $st = db()->prepare("SELECT lr.*, u.manager_id FROM leave_requests lr JOIN users u ON u.id=lr.user_id WHERE lr.id=?");
        $st->execute([$lid]);
        $leave = $st->fetch();
        if (!$leave) {
            flash('error', 'Leave request not found.');
            redirect('leave');
        }
        if ($u['role'] === 'manager' && (int)$leave['manager_id'] !== (int)$u['id']) {
            page_403('Leave request is outside your team.');
            exit;
        }
        if ($u['role'] === 'employee' && (int)$leave['user_id'] !== (int)$u['id']) {
            page_403('Cannot act on another employee leave request.');
            exit;
        }
        $status = $act === 'approve' ? 'approved' : 'rejected';
        db()->prepare("UPDATE leave_requests SET status=?, reviewed_by=? WHERE id=?")->execute([$status, (int)$u['id'], $lid]);
        flash('success', "Leave #$lid marked as $status.");
    }
    redirect('leave');
}

function page_payroll(): void {
    rbac_gate(['admin'], fn($usr) => in_array($usr['role'], ['admin', 'manager'], true), 'PAYROLL_VIEW');
    $rows = db()->query(
        "SELECT pr.*, u.employee_code, u.name AS employee_name, d.name AS department_name
         FROM payroll_records pr
         JOIN users u ON u.id=pr.user_id
         LEFT JOIN departments d ON d.id=u.department_id
         ORDER BY pr.id DESC"
    )->fetchAll();

    layout_open('Payroll Management', 'payroll');
    ?>
    <div class="ph">
      <div><h1>Payroll Management</h1><p class="small muted">Corporate compensation disbursements and pay cycles.</p></div>
      <form method="POST" action="<?= url('payroll') ?>" style="display:flex;gap:8px">
        <?= csrf_field() ?>
        <input class="in" name="pay_period" value="December 2026" style="width:160px">
        <button class="btn btn-p btn-sm">Run Payroll Cycle</button>
      </form>
    </div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Period</th><th>Employee</th><th>Department</th><th>Gross Pay</th><th>Tax</th><th>Net Pay</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td style="font-weight:600"><?= h($r['pay_period']) ?></td>
            <td><div><?= h($r['employee_name']) ?></div><div class="small mono muted"><?= h($r['employee_code']) ?></div></td>
            <td class="small muted"><?= h($r['department_name']) ?></td>
            <td class="mono">$<?= number_format((float)$r['base_pay'], 2) ?></td>
            <td class="mono muted">-$<?= number_format((float)$r['tax_deduction'], 2) ?></td>
            <td class="mono" style="font-weight:700;color:var(--nx-green)">$<?= number_format((float)$r['net_pay'], 2) ?></td>
            <td><?= status_tag($r['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_payroll(): void {
    rbac_gate(['admin'], fn($usr) => in_array($usr['role'], ['admin', 'manager'], true), 'PAYROLL_RUN');
    verify_csrf();
    $period = mb_substr(trim($_POST['pay_period'] ?? 'December 2026'), 0, 40);
    $pdo = db();
    $users = $pdo->query("SELECT id, salary FROM users WHERE status='active' AND role != 'instructor'")->fetchAll();
    $ins = $pdo->prepare("INSERT INTO payroll_records(user_id,pay_period,base_pay,bonus,tax_deduction,net_pay,status) VALUES(?,?,?,0,?,?,'processed')");
    foreach ($users as $u) {
        $base = round($u['salary'] / 12, 2);
        $tax  = round($base * 0.24, 2);
        $net  = round($base - $tax, 2);
        $ins->execute([(int)$u['id'], $period, $base, $tax, $net]);
    }
    flash('success', "Processed payroll cycle for $period.");
    redirect('payroll');
}

function page_reports(): void {
    rbac_gate(['admin', 'manager'], fn($usr) => in_array($usr['role'], ['admin', 'manager', 'employee'], true), 'REPORTS_VIEW');
    $deptStats = db()->query(
        "SELECT d.code, d.name, d.budget, COUNT(u.id) AS headcount, COALESCE(SUM(u.salary),0) AS total_comp, COALESCE(ROUND(AVG(u.salary)),0) AS avg_sal
         FROM departments d
         LEFT JOIN users u ON u.department_id=d.id AND u.role != 'instructor' AND u.status='active'
         GROUP BY d.id ORDER BY d.name"
    )->fetchAll();
    $maxBudget = max(1, max(array_map(fn($d) => (int)$d['budget'], $deptStats)));

    layout_open('Reports', 'reports');
    ?>
    <div class="ph">
      <div><h1>Department &amp; Workforce Reports</h1><p class="small muted">Compensation budgets, departmental headcount, and workforce utilization.</p></div>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <h2 style="font-size:0.96rem;margin-bottom:14px">Department Budget Allocation</h2>
      <?php foreach ($deptStats as $d): $pct = round(((int)$d['budget'] / $maxBudget) * 100); ?>
      <div style="margin-bottom:12px">
        <div style="display:flex;justify-content:space-between;font-size:0.83rem">
          <span><strong><?= h($d['name']) ?></strong> <span class="muted">(<?= (int)$d['headcount'] ?> staff)</span></span>
          <span class="mono">$<?= number_format((int)$d['budget']) ?></span>
        </div>
        <div class="nx-bar"><div class="nx-bar-fill" style="width:<?= $pct ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Department</th><th>Headcount</th><th>Annual Budget</th><th>Total Compensation</th><th>Avg Salary</th></tr></thead>
        <tbody>
          <?php foreach ($deptStats as $d): ?>
          <tr>
            <td style="font-weight:600"><?= h($d['name']) ?></td>
            <td class="mono"><?= (int)$d['headcount'] ?></td>
            <td class="mono">$<?= number_format((int)$d['budget']) ?></td>
            <td class="mono">$<?= number_format((int)$d['total_comp']) ?></td>
            <td class="mono">$<?= number_format((int)$d['avg_sal']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function page_settings(): void {
    require_roles(['admin'], 'ADMIN_SETTINGS_READ');
    $rows = db()->query("SELECT config_key, config_value FROM app_config")->fetchAll(PDO::FETCH_KEY_PAIR);
    $users = db()->query("SELECT id, username, name, role FROM users ORDER BY id")->fetchAll();
    $logs = db()->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 25")->fetchAll();

    layout_open('Admin & Roles', 'settings');
    ?>
    <div class="ph">
      <div><h1>Administrative Settings &amp; Role Management</h1><p class="small muted">Configure HR policies, manage user role assignments, and inspect audit history.</p></div>
    </div>

    <div class="grid g2" style="align-items:start;margin-bottom:18px">
      <form class="card pad" method="POST" action="<?= url('settings') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="settings">
        <h2 style="font-size:0.98rem;margin-bottom:12px">Application Settings</h2>
        <div class="form-row"><label class="l">Company Name</label><input class="in" name="company_name" value="<?= h($rows['company_name'] ?? '') ?>"></div>
        <div class="grid g2" style="gap:10px">
          <div class="form-row"><label class="l">Fiscal Year</label><input class="in" name="fiscal_year" value="<?= h($rows['fiscal_year'] ?? '2026') ?>"></div>
          <div class="form-row"><label class="l">Work Week</label><input class="in" name="work_week" value="<?= h($rows['work_week'] ?? '') ?>"></div>
        </div>
        <div class="form-row"><label class="l">Auto-Approve Leave Threshold (Days)</label><input class="in" name="max_auto_leave_days" value="<?= h($rows['max_auto_leave_days'] ?? '2') ?>"></div>
        <button class="btn btn-p btn-sm">Save Settings</button>
      </form>

      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>Role Management</h2><span class="small muted"><?= count($users) ?> users</span></div>
        <table class="tbl">
          <thead><tr><th>User</th><th>Role</th></tr></thead>
          <tbody>
            <?php foreach ($users as $usr): ?>
            <tr>
              <td><div style="font-weight:600"><?= h($usr['name']) ?></div><div class="small mono muted"><?= h($usr['username']) ?></div></td>
              <td>
                <form method="POST" action="<?= url('settings') ?>" style="display:inline-flex;gap:6px">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="role">
                  <input type="hidden" name="uid" value="<?= (int)$usr['id'] ?>">
                  <select name="role" class="in" style="width:115px;padding:4px 7px;font-size:0.78rem">
                    <?php foreach (['employee', 'manager', 'admin'] as $r): ?>
                    <option value="<?= $r ?>" <?= $usr['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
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
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Audit Logs</h2><span class="small muted">Latest 25 events</span></div>
      <table class="tbl">
        <thead><tr><th>Actor</th><th>Action</th><th>Endpoint</th><th>Outcome</th><th>Details</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
          <tr>
            <td class="small"><?= h($lg['username']) ?> (<?= h($lg['user_role']) ?>)</td>
            <td class="mono small"><?= h($lg['action']) ?></td>
            <td class="mono small muted"><?= h($lg['endpoint']) ?></td>
            <td><?= status_tag($lg['outcome']) ?></td>
            <td class="small muted"><?= h($lg['details']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_settings(): void {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'settings') {
        rbac_gate(['admin'], fn() => true, 'UPDATE_SETTINGS');
        $upd = db()->prepare("INSERT INTO app_config(config_key, config_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)");
        foreach (['company_name', 'fiscal_year', 'work_week', 'max_auto_leave_days'] as $k) {
            if (isset($_POST[$k])) {
                $upd->execute([$k, mb_substr(trim($_POST[$k]), 0, 120)]);
            }
        }
        flash('success', 'Application settings updated.');
    } elseif ($act === 'role') {
        $u = rbac_gate(['admin'], fn($usr) => in_array($usr['role'], ['admin', 'manager'], true), 'ROLE_ASSIGN');
        $uid  = (int)($_POST['uid'] ?? 0);
        $role = in_array($_POST['role'] ?? '', ['admin', 'manager', 'employee'], true) ? $_POST['role'] : '';
        if ($uid > 0 && $role !== '' && !($uid === (int)$u['id'] && $role !== 'admin')) {
            db()->prepare("UPDATE users SET role=? WHERE id=? AND role != 'instructor'")->execute([$role, $uid]);
            flash('success', "Role updated to $role.");
        }
    }
    redirect('settings');
}

function page_profile(): void {
    $u = require_login();
    $stMgr = db()->prepare("SELECT name FROM users WHERE id=?");
    $stMgr->execute([(int)($u['manager_id'] ?? 0)]);
    $mgrName = $stMgr->fetchColumn() ?: 'Executive';

    layout_open('My Profile', 'profile');
    ?>
    <div class="ph"><div><h1>My Profile</h1><p class="small muted">Personal contact details, reporting line, and password.</p></div></div>
    <div class="card pad" style="margin-bottom:18px">
      <div class="grid g4">
        <div><div class="small muted">Employee Code</div><strong class="mono"><?= h($u['employee_code']) ?></strong></div>
        <div><div class="small muted">Role</div><strong style="text-transform:uppercase"><?= h($u['role']) ?></strong></div>
        <div><div class="small muted">Department</div><strong><?= h($u['department_name'] ?: 'Corporate') ?></strong></div>
        <div><div class="small muted">Reporting Manager</div><strong><?= h($mgrName) ?></strong></div>
      </div>
    </div>

    <div class="card" style="margin-bottom:18px">
      <div class="card-hdr"><h2>Access Level</h2><span class="small muted">What each account type can do</span></div>
      <div class="pad">
        <div class="nx-access-list">
          <?php foreach (NX_ROLES as $key => [$label, $desc]): ?>
          <div class="nx-access-row <?= $u['role'] === $key ? 'on' : '' ?>">
            <div class="nx-access-name"><?= h($label) ?><?php if ($u['role'] === $key): ?> <span class="tag t-indigo" style="margin-left:4px">Your account</span><?php endif; ?></div>
            <div class="nx-access-desc"><?= h($desc) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('profile') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="info">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Personal Contact Details</h2>
        <div class="form-row"><label class="l">Phone</label><input class="in" name="phone" value="<?= h($u['phone']) ?>" maxlength="30"></div>
        <div class="form-row"><label class="l">Location</label><input class="in" name="location" value="<?= h($u['location']) ?>" maxlength="100"></div>
        <div class="form-row"><label class="l">Emergency Contact</label><input class="in" name="emergency_contact" value="<?= h($u['emergency_contact']) ?>" maxlength="120"></div>
        <div class="form-row"><label class="l">Bio</label><textarea class="in" name="bio" rows="3" maxlength="400"><?= h($u['bio']) ?></textarea></div>
        <button class="btn btn-p btn-sm">Save Profile</button>
      </form>

      <form class="card pad" method="POST" action="<?= url('profile') ?>">
        <?= csrf_field() ?>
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
    $u = require_login();
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'info') {
        db()->prepare("UPDATE users SET phone=?, location=?, emergency_contact=?, bio=? WHERE id=?")->execute([
            mb_substr(trim($_POST['phone'] ?? ''), 0, 30),
            mb_substr(trim($_POST['location'] ?? ''), 0, 100),
            mb_substr(trim($_POST['emergency_contact'] ?? ''), 0, 120),
            mb_substr(trim($_POST['bio'] ?? ''), 0, 400),
            (int)$u['id'],
        ]);
        flash('success', 'Personal profile updated.');
    } elseif ($act === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($cur, $u['password_hash']) || strlen($new) < 8) {
            flash('error', 'Current password incorrect or new password under 8 characters.');
            redirect('profile');
        }
        db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
        flash('success', 'Password updated.');
    }
    redirect('profile');
}

function page_notifications(): void {
    $u = require_login();
    $st = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY id DESC");
    $st->execute([(int)$u['id']]);
    $items = $st->fetchAll();

    layout_open('Notifications', 'notifications');
    ?>
    <div class="ph">
      <div><h1>Notifications</h1><p class="small muted">Leave approvals, team updates, and corporate announcements.</p></div>
      <?php if ($items): ?>
      <form method="POST" action="<?= url('notifications') ?>" style="margin:0"><?= csrf_field() ?><button class="btn btn-o btn-sm">Mark all read</button></form>
      <?php endif; ?>
    </div>
    <div class="card">
      <?php if (!$items): ?>
        <div class="empty">No notifications right now.</div>
      <?php else: foreach ($items as $i => $n): ?>
        <div style="padding:13px 16px;<?= $i > 0 ? 'border-top:1px solid var(--nx-border);' : '' ?><?= !$n['is_read'] ? 'background:#F5F7FF;' : '' ?>">
          <div style="font-weight:600;font-size:0.88rem"><?= h($n['title']) ?></div>
          <div class="small muted"><?= h($n['message']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
<?php
    layout_close();
}

function action_notifications(): void {
    $u = require_login();
    verify_csrf();
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([(int)$u['id']]);
    flash('info', 'All notifications marked as read.');
    redirect('notifications');
}
