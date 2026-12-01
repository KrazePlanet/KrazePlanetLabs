<?php
/* ══════════════ STUDENT CHALLENGE & INSTRUCTOR CONSOLES ══════════════ */

function challenges_catalog(): array {
    return [
        [
            'id'         => 'rbac-1',
            'title'      => 'Challenge 1: Executive Dashboard Role Check Investigation',
            'difficulty' => 'Easy',
            'module'     => 'Admin Dashboard & Directory',
            'account'    => 'employee1 / EmployeeLab@123',
            'objective'  => 'Determine whether administrative dashboard metrics and full employee compensation data enforce strict Administrator-only role validation.',
            'scenario'   => 'The Admin Dashboard metrics and full Employee Management directory are hidden from regular employees in the UI. Investigate how the backend REST APIs respond to non-admin sessions.',
        ],
        [
            'id'         => 'rbac-2',
            'title'      => 'Challenge 2: Unprotected Administrative Mutations',
            'difficulty' => 'Easy',
            'module'     => 'Employee Provisioning & App Settings',
            'account'    => 'employee1 / EmployeeLab@123',
            'objective'  => 'Identify administrative write operations that fail to verify the caller role on the server side.',
            'scenario'   => 'Evaluate whether creating new employee accounts or updating corporate application settings enforces Administrator privileges across HTTP POST and PUT requests.',
        ],
        [
            'id'         => 'rbac-3',
            'title'      => 'Challenge 3: Misconfigured Role-to-Permission Mapping',
            'difficulty' => 'Easy',
            'module'     => 'Payroll & Leave Approval',
            'account'    => 'manager / ManagerLab@123 & employee1 / EmployeeLab@123',
            'objective'  => 'Spot discrepancies between the intended Permission Matrix and actual role permissions granted to Managers and Employees.',
            'scenario'   => 'Test whether a Manager can access Admin-only Payroll workflows, and whether an Employee can invoke Manager-only Leave Approval actions.',
        ],
        [
            'id'         => 'rbac-4',
            'title'      => 'Challenge 4: Inconsistent Enforcement Across Admin Controls',
            'difficulty' => 'Medium',
            'module'     => 'Role Management & Settings',
            'account'    => 'manager / ManagerLab@123',
            'objective'  => 'Compare authorization consistency across related administrative endpoints (read vs. write, delete vs. role assignment).',
            'scenario'   => 'While certain administrative actions properly return HTTP 403 to non-admins, inspect Role Assignment and Settings endpoints for inconsistent enforcement.',
        ],
        [
            'id'         => 'rbac-5',
            'title'      => 'Challenge 5: REST API Authorization on Management Reports',
            'difficulty' => 'Easy',
            'module'     => 'Manager Reports API',
            'account'    => 'employee1 / EmployeeLab@123',
            'objective'  => 'Use Burp Suite Community Edition to verify whether manager reporting REST APIs reject Employee sessions.',
            'scenario'   => 'Inspect API traffic for departmental analytics and compensation reports, then replay those requests using an Employee session cookie and CSRF token.',
        ],
    ];
}

function page_challenges(): void {
    $challenges = challenges_catalog();
    $subs = db()->query("SELECT id, challenge_id, student_name, tested_account, affected_endpoint, submitted_at FROM challenge_submissions ORDER BY id DESC LIMIT 20")->fetchAll();

    layout_open('Student Challenges', 'challenges');
    ?>
    <div class="ph">
      <div>
        <div class="mono small" style="color:var(--nx-accent);font-weight:600">STUDENT TESTING ENVIRONMENT</div>
        <h1>RBAC Assessment Challenges</h1>
        <p class="small muted">Compare intended role permissions across Employee, Manager, and Admin sessions using Burp Suite Community Edition, and document your findings below.</p>
      </div>
    </div>

    <div class="grid g2" style="margin-bottom:20px">
      <?php foreach ($challenges as $c): ?>
      <div class="card pad">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
          <span class="tag t-indigo"><?= h($c['module']) ?></span>
          <span class="tag <?= $c['difficulty'] === 'Easy' ? 't-green' : 't-amber' ?>"><?= h($c['difficulty']) ?></span>
        </div>
        <h2 style="font-size:0.96rem;margin-bottom:6px"><?= h($c['title']) ?></h2>
        <p class="small muted" style="margin-bottom:8px"><?= h($c['scenario']) ?></p>
        <div class="small" style="margin-bottom:4px"><strong>Objective:</strong> <?= h($c['objective']) ?></div>
        <div class="small muted"><strong>Required Account:</strong> <span class="mono"><?= h($c['account']) ?></span></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('challenges') ?>">
        <?= csrf_field() ?>
        <h2 style="font-size:0.98rem;margin-bottom:12px">Submit Challenge Findings</h2>
        <div class="form-row">
          <label class="l">Challenge</label>
          <select class="in" name="challenge_id">
            <?php foreach ($challenges as $c): ?><option value="<?= h($c['id']) ?>"><?= h($c['title']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="grid g2" style="gap:10px">
          <div class="form-row"><label class="l">Student Name</label><input class="in" name="student_name" required maxlength="80"></div>
          <div class="form-row"><label class="l">Tested Account</label><input class="in" name="tested_account" required value="employee1" maxlength="60"></div>
        </div>
        <div class="form-row"><label class="l">Affected Endpoint (Method + Path)</label><input class="in" name="affected_endpoint" required placeholder="e.g. GET /api/..." maxlength="140"></div>
        <div class="form-row"><label class="l">Observed Behavior &amp; Impact</label><textarea class="in" name="findings" rows="4" required placeholder="Document expected vs actual HTTP responses..."></textarea></div>
        <button class="btn btn-p btn-sm">Submit Findings</button>
      </form>

      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>Recent Student Submissions</h2><span class="small muted"><?= count($subs) ?></span></div>
        <?php if (!$subs): ?>
          <div class="empty">No challenge findings submitted yet.</div>
        <?php else: ?>
          <table class="tbl">
            <thead><tr><th>Student</th><th>Challenge</th><th>Endpoint</th></tr></thead>
            <tbody>
              <?php foreach ($subs as $s): ?>
              <tr>
                <td><strong><?= h($s['student_name']) ?></strong><div class="small muted"><?= h($s['tested_account']) ?></div></td>
                <td class="mono small"><?= h($s['challenge_id']) ?></td>
                <td class="mono small muted"><?= h($s['affected_endpoint']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
<?php
    layout_close();
}

function action_challenges_submit(): void {
    verify_csrf();
    $cid  = trim($_POST['challenge_id'] ?? '');
    $name = mb_substr(trim($_POST['student_name'] ?? ''), 0, 80);
    $acct = mb_substr(trim($_POST['tested_account'] ?? ''), 0, 60);
    $ep   = mb_substr(trim($_POST['affected_endpoint'] ?? ''), 0, 140);
    $body = mb_substr(trim($_POST['findings'] ?? ''), 0, 2000);
    $validIds = array_column(challenges_catalog(), 'id');

    if (!in_array($cid, $validIds, true) || $name === '' || $ep === '' || $body === '') {
        flash('error', 'Please complete all challenge submission fields.');
        redirect('challenges');
    }
    db()->prepare("INSERT INTO challenge_submissions(challenge_id,student_name,tested_account,affected_endpoint,findings) VALUES(?,?,?,?,?)")
        ->execute([$cid, $name, $acct, $ep, $body]);
    flash('success', 'Challenge findings submitted.');
    redirect('challenges');
}

function instructor_scenarios(): array {
    return [
        [
            'scenario'    => 'Scenario 1: Incorrect Role Validation',
            'feature'     => 'Admin Dashboard & Employee Directory',
            'frontend'    => 'Sidebar hides Admin Dashboard and Employees links from non-admin roles.',
            'endpoints'   => 'GET /api/admin/dashboard | GET /api/admin/employees | GET /employees',
            'intended'    => 'Allow: Admin | Deny: Manager, Employee',
            'actual'      => 'Allows any authenticated user because the check only rejects role === "guest".',
            'rootCause'   => 'Faulty negative role validation ($user["role"] !== "guest") instead of an explicit allowlist.',
            'steps'       => ['Sign in as employee1 (EmployeeLab@123).', 'Request GET /api/admin/dashboard or GET /api/admin/employees in Burp Suite.', 'Observe HTTP 200 OK exposing payroll totals and all employee salaries.'],
            'httpReq'     => "GET " . url('api/admin/dashboard') . " HTTP/1.1\nCookie: nx_session=<employee1>",
            'httpVuln'    => "HTTP/1.1 200 OK\n{\"metrics\":{\"totalEmployees\":10,\"monthlyPayroll\":79973.34}}",
            'httpSec'     => "HTTP/1.1 403 Forbidden\n{\"error\":\"Forbidden: insufficient role privileges\",\"requiredRoles\":[\"admin\"]}",
            'remediation' => 'Use explicit role allowlists: require_roles([\'admin\'], ..., true).',
        ],
        [
            'scenario'    => 'Scenario 2: Missing Role Verification',
            'feature'     => 'Employee Provisioning & Settings Update',
            'frontend'    => 'Onboarding and Settings forms are shown only in Admin views.',
            'endpoints'   => 'POST /api/admin/employees | PUT /api/admin/settings',
            'intended'    => 'Allow: Admin | Deny: Manager, Employee',
            'actual'      => 'Authentication is checked, but server-side role verification is omitted.',
            'rootCause'   => 'Server relied on frontend UI hiding instead of enforcing role middleware on mutations.',
            'steps'       => ['Sign in as employee1 and obtain X-CSRF-Token from GET /api/auth/session.', 'Send POST /api/admin/employees or PUT /api/admin/settings.', 'Observe HTTP 201/200 confirming unauthorized creation or policy update.'],
            'httpReq'     => "POST " . url('api/admin/employees') . " HTTP/1.1\nCookie: nx_session=<employee1>\nX-CSRF-Token: <token>\n\n{\"username\":\"rogue\",\"name\":\"Test\",\"email\":\"r@nexus.local\",\"password\":\"Password@123\"}",
            'httpVuln'    => "HTTP/1.1 201 Created\n{\"id\":11,\"message\":\"Employee created.\"}",
            'httpSec'     => "HTTP/1.1 403 Forbidden\n{\"error\":\"Forbidden: insufficient role privileges\"}",
            'remediation' => 'Require require_roles([\'admin\'], ..., true) on every administrative write route.',
        ],
        [
            'scenario'    => 'Scenario 3: Incorrect Permission Mapping',
            'feature'     => 'Payroll Management & Leave Approval',
            'frontend'    => 'Payroll is Admin-only in UI; Leave Approval is Manager/Admin in UI.',
            'endpoints'   => 'GET/POST /api/admin/payroll* | POST /api/manager/leave/approve',
            'intended'    => 'Payroll: Admin only | Leave Approval: Admin & Manager',
            'actual'      => 'Manager is mapped to Payroll; Employee is mapped to Leave Approval (own request).',
            'rootCause'   => 'Misconfigured role arrays grant higher-privilege capabilities than the intended policy matrix.',
            'steps'       => ['Sign in as manager -> GET /api/admin/payroll returns 200 OK.', 'Sign in as employee1, submit leave, then POST /api/manager/leave/approve -> self-approves with 200 OK.'],
            'httpReq'     => "POST " . url('api/manager/leave/approve') . " HTTP/1.1\nCookie: nx_session=<employee1>\nX-CSRF-Token: <token>\n\n{\"leaveId\":1}",
            'httpVuln'    => "HTTP/1.1 200 OK\n{\"message\":\"Leave request #1 approved.\"}",
            'httpSec'     => "HTTP/1.1 403 Forbidden\n{\"error\":\"Forbidden: insufficient role privileges\",\"requiredRoles\":[\"admin\",\"manager\"]}",
            'remediation' => 'Verify every route permission against a centralized policy matrix and add role-matrix tests.',
        ],
        [
            'scenario'    => 'Scenario 4: Inconsistent Authorization Across Features',
            'feature'     => 'Role Assignment & Settings Read vs. Write',
            'frontend'    => 'Admin Settings & Role Management.',
            'endpoints'   => 'PUT /api/admin/roles/:id | PUT /api/admin/settings (vs DELETE employee & GET settings)',
            'intended'    => 'All Admin-only.',
            'actual'      => 'DELETE employee & GET settings return 403 to Manager, while PUT roles permits Manager and PUT settings omits role check.',
            'rootCause'   => 'Ad-hoc per-endpoint checks produced inconsistent enforcement across related operations.',
            'steps'       => ['Sign in as manager.', 'Send GET /api/admin/settings -> 403 Forbidden.', 'Send PUT /api/admin/roles/3 with {"role":"admin"} -> 200 OK.'],
            'httpReq'     => "PUT " . url('api/admin/roles/3') . " HTTP/1.1\nCookie: nx_session=<manager>\nX-CSRF-Token: <token>\n\n{\"role\":\"admin\"}",
            'httpVuln'    => "HTTP/1.1 200 OK\n{\"message\":\"Updated employee1 to admin.\"}",
            'httpSec'     => "HTTP/1.1 403 Forbidden\n{\"error\":\"Forbidden: insufficient role privileges\"}",
            'remediation' => 'Apply uniform namespace-level role guards across all /api/admin/* handlers.',
        ],
        [
            'scenario'    => 'Scenario 5: Incorrect Role-Based API Authorization',
            'feature'     => 'Manager Reports REST API',
            'frontend'    => 'Reports link is hidden from Employee sidebar.',
            'endpoints'   => 'GET /api/manager/reports (vs GET /api/manager/team)',
            'intended'    => 'Allow: Admin, Manager | Deny: Employee',
            'actual'      => 'GET /api/manager/team rejects Employee with 403, while GET /api/manager/reports allows Employee.',
            'rootCause'   => 'Reporting API endpoint included employee in its allowed role check.',
            'steps'       => ['Sign in as employee1.', 'Request GET /api/manager/team -> 403 Forbidden.', 'Request GET /api/manager/reports -> 200 OK with department budgets & average salaries.'],
            'httpReq'     => "GET " . url('api/manager/reports') . " HTTP/1.1\nCookie: nx_session=<employee1>",
            'httpVuln'    => "HTTP/1.1 200 OK\n{\"departmentStats\":[{\"code\":\"ENG\",\"budget\":1850000,\"avg_salary\":123000}]}",
            'httpSec'     => "HTTP/1.1 403 Forbidden\n{\"error\":\"Forbidden: insufficient role privileges\"}",
            'remediation' => 'Enforce require_roles([\'admin\', \'manager\'], ..., true) uniformly on all /api/manager/* endpoints.',
        ],
    ];
}

function page_instructor(): void {
    require_instructor();
    $mode = lab_mode();
    $scenarios = instructor_scenarios();
    $subs = db()->query("SELECT * FROM challenge_submissions ORDER BY id DESC")->fetchAll();

    layout_open('Instructor Console', 'instructor');
    ?>
    <div class="ph">
      <div>
        <div class="mono small" style="color:var(--nx-accent);font-weight:600">INSTRUCTOR-ONLY CONSOLE</div>
        <h1>RBAC Scenarios, Solutions &amp; Lab Controls</h1>
        <p class="small muted">Switch between Vulnerable and Secure modes, inspect permission deviations, and review solutions.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="POST" action="<?= url('instructor') ?>" style="display:inline-flex;gap:8px;flex-wrap:wrap">
          <?= csrf_field() ?>
          <button name="action" value="mode_vulnerable" class="btn btn-sm <?= $mode === 'vulnerable' ? 'btn-amber' : 'btn-o' ?>">Mode A — Vulnerable Lab</button>
          <button name="action" value="mode_secure" class="btn btn-sm <?= $mode === 'secure' ? 'btn-green' : 'btn-o' ?>">Mode B — Secure Lab</button>
          <button name="action" value="reset" class="btn btn-danger btn-sm">Reset Lab DB</button>
        </form>
      </div>
    </div>

    <div class="card tbl-wrap" style="margin-bottom:20px">
      <div class="card-hdr">
        <h2>Intended vs. Actual Permission Matrix</h2>
        <span class="small muted">Active Mode: <strong><?= h(strtoupper($mode)) ?></strong></span>
      </div>
      <table class="tbl">
        <thead><tr><th>Functionality</th><th>Endpoint</th><th>Admin</th><th>Manager (Intended / Actual)</th><th>Employee (Intended / Actual)</th></tr></thead>
        <tbody>
          <?php foreach (INTENDED_MATRIX as [$feat, $ep, $adm, $mgr, $emp]):
            $actMgr = $mgr;
            $actEmp = $emp;
            if ($mode === 'vulnerable') {
                if (in_array($feat, ['Admin Dashboard', 'Employee Management'], true)) { $actMgr = true; $actEmp = true; }
                elseif (in_array($feat, ['Payroll Management', 'Role Management'], true)) { $actMgr = true; }
                elseif ($feat === 'Application Settings') { $actMgr = true; $actEmp = true; }
                elseif (in_array($feat, ['Leave Approval', 'Manager Reports'], true)) { $actEmp = true; }
            }
          ?>
          <tr>
            <td style="font-weight:600"><?= h($feat) ?></td>
            <td class="mono small muted"><?= h($ep) ?></td>
            <td><?= $adm ? 'Allow' : 'Deny' ?></td>
            <td><?= $mgr ? 'Allow' : 'Deny' ?> / <strong style="color:<?= $actMgr !== $mgr ? 'var(--nx-red)' : 'var(--nx-green)' ?>"><?= $actMgr ? 'Allow' : 'Deny' ?></strong></td>
            <td><?= $emp ? 'Allow' : 'Deny' ?> / <strong style="color:<?= $actEmp !== $emp ? 'var(--nx-red)' : 'var(--nx-green)' ?>"><?= $actEmp ? 'Allow' : 'Deny' ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 style="font-size:1.05rem;margin-bottom:12px">Detailed RBAC Scenarios &amp; Reproduction Guide</h2>
    <?php foreach ($scenarios as $s): ?>
    <div class="card pad" style="margin-bottom:14px">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px">
        <h3 style="font-size:0.96rem"><?= h($s['scenario']) ?> — <?= h($s['feature']) ?></h3>
        <span class="mono small" style="color:var(--nx-accent)"><?= h($s['endpoints']) ?></span>
      </div>
      <div class="grid g2 small" style="margin-bottom:10px">
        <div><strong>Intended Policy:</strong> <?= h($s['intended']) ?></div>
        <div><strong>Actual Vulnerable Behavior:</strong> <span style="color:var(--nx-red)"><?= h($s['actual']) ?></span></div>
        <div><strong>Frontend Functionality:</strong> <?= h($s['frontend']) ?></div>
        <div><strong>Root Cause:</strong> <?= h($s['rootCause']) ?></div>
      </div>
      <div class="small" style="margin-bottom:10px">
        <strong>Reproduction Steps:</strong>
        <ol style="padding-left:18px;margin-top:4px"><?php foreach ($s['steps'] as $st): ?><li><?= h($st) ?></li><?php endforeach; ?></ol>
      </div>
      <div class="grid g3" style="gap:10px;margin-bottom:10px">
        <pre class="code"><?= h($s['httpReq']) ?></pre>
        <pre class="code" style="background:#451A03;color:#FEF3C7"><?= h($s['httpVuln']) ?></pre>
        <pre class="code" style="background:#064E3B;color:#D1FAE5"><?= h($s['httpSec']) ?></pre>
      </div>
      <div class="flash flash-success" style="margin-bottom:0"><strong>Remediation:</strong> <?= h($s['remediation']) ?></div>
    </div>
    <?php endforeach; ?>

    <div class="card pad" style="margin-bottom:18px">
      <h2 style="font-size:0.96rem;margin-bottom:8px">Secure PHP Reference Implementation</h2>
      <pre class="code">function require_roles(array $allowedRoles, string $action, bool $isApi = false): array {
    $u = require_login($isApi);
    if (!in_array($u['role'], $allowedRoles, true)) {
        audit_log($action . '_DENIED', 'denied', "Blocked role '{$u['role']}'");
        if ($isApi) json_response(['error' => 'Forbidden: insufficient role privileges'], 403);
        page_403('Insufficient role privileges.');
        exit;
    }
    return $u;
}</pre>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Student Challenge Submissions</h2><span class="small muted"><?= count($subs) ?></span></div>
      <?php if (!$subs): ?>
        <div class="empty">No student submissions yet.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Student</th><th>Challenge</th><th>Account</th><th>Endpoint</th><th>Findings</th></tr></thead>
          <tbody>
            <?php foreach ($subs as $sb): ?>
            <tr>
              <td style="font-weight:600"><?= h($sb['student_name']) ?></td>
              <td class="mono small"><?= h($sb['challenge_id']) ?></td>
              <td class="mono small"><?= h($sb['tested_account']) ?></td>
              <td class="mono small"><?= h($sb['affected_endpoint']) ?></td>
              <td class="small muted"><?= h($sb['findings']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    layout_close();
}

function action_instructor(): void {
    require_instructor();
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'mode_vulnerable') {
        set_lab_mode('vulnerable');
        audit_log('LAB_MODE_SWITCHED', 'info', 'Switched to Mode A (Vulnerable Lab)');
        flash('info', 'Switched to Mode A — Vulnerable Lab.');
    } elseif ($act === 'mode_secure') {
        set_lab_mode('secure');
        audit_log('LAB_MODE_SWITCHED', 'info', 'Switched to Mode B (Secure Lab)');
        flash('success', 'Switched to Mode B — Secure Lab.');
    } elseif ($act === 'reset') {
        install_schema(db(), true);
        flash('success', 'Lab database reset to clean initial seed defaults (Mode A).');
    }
    redirect('instructor');
}
