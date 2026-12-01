<?php
/* ══════════════ NEXUS CORPORATE PORTAL — REST JSON API ══════════════ */

function api_sanitize_user(array $u): array {
    unset($u['password_hash']);
    $u['id'] = (int)$u['id'];
    $u['department_id'] = $u['department_id'] !== null ? (int)$u['department_id'] : null;
    $u['manager_id'] = $u['manager_id'] !== null ? (int)$u['manager_id'] : null;
    $u['salary'] = (int)$u['salary'];
    return $u;
}

/* ── AUTHENTICATION ENDPOINTS ────────────────────────────── */

function api_auth_session(): void {
    $u = user();
    json_response([
        'authenticated' => $u !== null,
        'user'          => $u ? api_sanitize_user($u) : null,
        'csrfToken'     => csrf_token(),
        'labMode'       => lab_mode(),
    ]);
}

function api_auth_login(): void {
    $b = json_body();
    $username = trim((string)($b['username'] ?? ''));
    $password = (string)($b['password'] ?? '');
    if ($username === '' || $password === '') {
        json_response(['error' => 'Username and password are required', 'code' => 400], 400);
    }

    $st = db()->prepare("SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE (u.username=? OR u.email=?) AND u.status='active'");
    $st->execute([$username, $username]);
    $u = $st->fetch();

    if (!$u || !password_verify($password, $u['password_hash'])) {
        audit_log('API_LOGIN_FAILED', 'denied', "Invalid login attempt for '$username'");
        json_response(['error' => 'Invalid credentials or inactive account', 'code' => 401], 401);
    }

    session_regenerate_id(true);
    $_SESSION['nx_uid'] = (int)$u['id'];
    unset($_SESSION['nx_csrf']);
    $tok = csrf_token();
    audit_log('API_LOGIN', 'allowed', "Authenticated via REST API as {$u['username']} ({$u['role']})");

    json_response([
        'ok'        => true,
        'user'      => api_sanitize_user($u),
        'csrfToken' => $tok,
        'labMode'   => lab_mode(),
    ]);
}

function api_auth_logout(): void {
    verify_csrf(true);
    $u = user();
    if ($u) {
        audit_log('API_LOGOUT', 'info', "Signed out via REST API ({$u['username']})");
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    json_response(['ok' => true]);
}

/* ── ADMIN ENDPOINTS (SCENARIOS 1, 2, 3, 4) ──────────────── */

function api_admin_dashboard(): void {
    // Scenario 1: Incorrect Role Validation (checks $u['role'] !== 'guest' instead of ['admin'])
    rbac_gate(['admin'], fn(array $u): bool => $u['role'] !== 'guest', 'API_ADMIN_DASHBOARD', true);

    $pdo = db();
    $stats = [
        'activeEmployees' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE status='active' AND role!='instructor'")->fetchColumn(),
        'departments'     => (int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn(),
        'pendingLeaves'   => (int)$pdo->query("SELECT COUNT(*) FROM leave_requests WHERE status='pending'")->fetchColumn(),
        'monthlyPayroll'  => (float)$pdo->query("SELECT COALESCE(SUM(net_pay),0) FROM payroll_records")->fetchColumn(),
        'annualPayroll'   => (float)$pdo->query("SELECT COALESCE(SUM(salary),0) FROM users WHERE status='active' AND role!='instructor'")->fetchColumn(),
    ];
    $departments = $pdo->query("SELECT d.*, COUNT(u.id) AS headcount FROM departments d LEFT JOIN users u ON u.department_id=d.id AND u.status='active' GROUP BY d.id ORDER BY d.id")->fetchAll();
    $recentAudit = $pdo->query("SELECT id, username, user_role, action, method, endpoint, outcome, details, created_at FROM audit_logs ORDER BY id DESC LIMIT 10")->fetchAll();

    json_response([
        'labMode'     => lab_mode(),
        'stats'       => $stats,
        'departments' => $departments,
        'recentAudit' => $recentAudit,
    ]);
}

function api_admin_employees_list(): void {
    // Scenario 1: Incorrect Role Validation (checks $u['role'] !== 'guest' instead of ['admin'])
    rbac_gate(['admin'], fn(array $u): bool => $u['role'] !== 'guest', 'API_ADMIN_EMPLOYEES_LIST', true);

    $q      = trim((string)($_GET['q'] ?? ''));
    $role   = trim((string)($_GET['role'] ?? ''));
    $dept   = (int)($_GET['department'] ?? 0);
    $status = trim((string)($_GET['status'] ?? ''));
    $page   = max(1, (int)($_GET['page'] ?? 1));
    $limit  = 8;

    $where = ["u.role != 'instructor'"];
    $args  = [];
    if ($q !== '') {
        $where[] = "(u.name LIKE ? OR u.email LIKE ? OR u.employee_code LIKE ? OR u.job_title LIKE ?)";
        $like = '%' . $q . '%';
        array_push($args, $like, $like, $like, $like);
    }
    if (in_array($role, ['admin', 'manager', 'employee'], true)) {
        $where[] = "u.role = ?";
        $args[]  = $role;
    }
    if ($dept > 0) {
        $where[] = "u.department_id = ?";
        $args[]  = $dept;
    }
    if (in_array($status, ['active', 'inactive'], true)) {
        $where[] = "u.status = ?";
        $args[]  = $status;
    }

    $wSql = implode(' AND ', $where);
    $pdo  = db();

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM users u WHERE $wSql");
    $cnt->execute($args);
    $total  = (int)$cnt->fetchColumn();
    $pages  = max(1, (int)ceil($total / $limit));
    $page   = min($page, $pages);
    $offset = ($page - 1) * $limit;

    $st = $pdo->prepare(
        "SELECT u.id, u.employee_code, u.username, u.name, u.email, u.role, u.department_id, u.manager_id,
                u.job_title, u.phone, u.location, u.salary, u.hire_date, u.status, d.name AS department_name
         FROM users u LEFT JOIN departments d ON d.id=u.department_id
         WHERE $wSql ORDER BY u.id LIMIT $limit OFFSET $offset"
    );
    $st->execute($args);

    json_response([
        'employees' => $st->fetchAll(),
        'pagination' => [
            'page'  => $page,
            'pages' => $pages,
            'total' => $total,
            'limit' => $limit,
        ],
    ]);
}

function api_admin_employees_create(): void {
    verify_csrf(true);
    // Scenario 2: Missing Role Verification (any authenticated user succeeds in Mode A)
    rbac_gate(['admin'], fn(): bool => true, 'API_ADMIN_EMPLOYEES_CREATE', true);

    $b     = json_body();
    $name  = trim((string)($b['name'] ?? ''));
    $uname = trim((string)($b['username'] ?? ''));
    $email = trim((string)($b['email'] ?? ''));
    $pw    = (string)($b['password'] ?? 'NexusTemp@2026');
    $role  = (string)($b['role'] ?? 'employee');
    $dept  = (int)($b['department_id'] ?? 1);
    $mgr   = !empty($b['manager_id']) ? (int)$b['manager_id'] : null;
    $title = trim((string)($b['job_title'] ?? 'Associate'));
    $sal   = max(35000, (int)($b['salary'] ?? 85000));
    $loc   = trim((string)($b['location'] ?? 'San Francisco HQ'));

    if ($name === '' || $uname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['error' => 'Valid name, username, and email are required', 'code' => 400], 400);
    }
    if (!in_array($role, ['admin', 'manager', 'employee'], true)) {
        json_response(['error' => 'Role must be admin, manager, or employee', 'code' => 400], 400);
    }

    $pdo = db();
    $dup = $pdo->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $dup->execute([$uname, $email]);
    if ($dup->fetch()) {
        json_response(['error' => 'Username or email already exists', 'code' => 409], 409);
    }

    $nextNum = 1001 + (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $code = 'NX-' . $nextNum;

    $pdo->prepare(
        "INSERT INTO users(employee_code,username,name,email,password_hash,role,department_id,manager_id,job_title,location,salary,hire_date,status)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?, 'active')"
    )->execute([$code, $uname, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $dept ?: null, $mgr, $title, $loc, $sal, date('Y-m-d')]);

    $newId = (int)$pdo->lastInsertId();
    $row = $pdo->prepare("SELECT id, employee_code, username, name, email, role, department_id, job_title, location, salary, status FROM users WHERE id=?");
    $row->execute([$newId]);

    json_response(['ok' => true, 'employee' => $row->fetch()], 201);
}

function api_admin_employee_update(int $id): void {
    verify_csrf(true);
    require_roles(['admin'], 'API_ADMIN_EMPLOYEE_UPDATE', true);

    $pdo = db();
    $cur = $pdo->prepare("SELECT * FROM users WHERE id=? AND role!='instructor'");
    $cur->execute([$id]);
    $target = $cur->fetch();
    if (!$target) {
        json_response(['error' => 'Employee not found', 'code' => 404], 404);
    }

    $b      = json_body();
    $name   = trim((string)($b['name'] ?? $target['name']));
    $title  = trim((string)($b['job_title'] ?? $target['job_title']));
    $loc    = trim((string)($b['location'] ?? $target['location']));
    $dept   = isset($b['department_id']) ? (int)$b['department_id'] : (int)$target['department_id'];
    $sal    = isset($b['salary']) ? max(30000, (int)$b['salary']) : (int)$target['salary'];
    $status = in_array($b['status'] ?? '', ['active', 'inactive'], true) ? $b['status'] : $target['status'];

    $pdo->prepare("UPDATE users SET name=?, job_title=?, location=?, department_id=?, salary=?, status=? WHERE id=?")
        ->execute([$name, $title, $loc, $dept ?: null, $sal, $status, $id]);
    audit_log('API_ADMIN_EMPLOYEE_UPDATE', 'allowed', "Updated employee #$id");

    json_response(['ok' => true, 'id' => $id]);
}

function api_admin_employee_delete(int $id): void {
    verify_csrf(true);
    // Scenario 4 Contrast: Properly enforces ['admin'] role on DELETE
    $u = require_roles(['admin'], 'API_ADMIN_EMPLOYEE_DELETE', true);

    if ($id === (int)$u['id']) {
        json_response(['error' => 'Cannot deactivate your own administrator session', 'code' => 400], 400);
    }

    $pdo = db();
    $chk = $pdo->prepare("SELECT id, username FROM users WHERE id=? AND role!='instructor'");
    $chk->execute([$id]);
    $target = $chk->fetch();
    if (!$target) {
        json_response(['error' => 'Employee not found', 'code' => 404], 404);
    }

    $pdo->prepare("UPDATE users SET status='inactive' WHERE id=?")->execute([$id]);
    audit_log('API_ADMIN_EMPLOYEE_DELETE', 'allowed', "Deactivated employee {$target['username']} (#$id)");
    json_response(['ok' => true, 'deactivatedId' => $id]);
}

function api_admin_departments_list(): void {
    require_roles(['admin'], 'API_ADMIN_DEPARTMENTS_LIST', true);
    $rows = db()->query("SELECT d.*, COUNT(u.id) AS headcount FROM departments d LEFT JOIN users u ON u.department_id=d.id AND u.status='active' GROUP BY d.id ORDER BY d.id")->fetchAll();
    json_response(['departments' => $rows]);
}

function api_admin_departments_create(): void {
    verify_csrf(true);
    // Scenario 4 Contrast: Properly enforces ['admin'] role on department creation
    require_roles(['admin'], 'API_ADMIN_DEPARTMENT_CREATE', true);

    $b    = json_body();
    $code = strtoupper(trim((string)($b['code'] ?? '')));
    $name = trim((string)($b['name'] ?? ''));
    $head = trim((string)($b['head_name'] ?? ''));
    $loc  = trim((string)($b['location'] ?? 'San Francisco HQ'));
    $bud  = max(0, (int)($b['budget'] ?? 250000));
    $desc = trim((string)($b['description'] ?? ''));

    if ($code === '' || $name === '') {
        json_response(['error' => 'Department code and name are required', 'code' => 400], 400);
    }

    $pdo = db();
    $dup = $pdo->prepare("SELECT id FROM departments WHERE code=?");
    $dup->execute([$code]);
    if ($dup->fetch()) {
        json_response(['error' => 'Department code already exists', 'code' => 409], 409);
    }

    $pdo->prepare("INSERT INTO departments(code,name,head_name,budget,location,description) VALUES(?,?,?,?,?,?)")
        ->execute([$code, $name, $head, $bud, $loc, $desc]);
    $newId = (int)$pdo->lastInsertId();
    audit_log('API_ADMIN_DEPARTMENT_CREATE', 'allowed', "Created department $code ($name)");

    json_response(['ok' => true, 'id' => $newId, 'code' => $code, 'name' => $name], 201);
}

function api_admin_department_update(int $id): void {
    verify_csrf(true);
    require_roles(['admin'], 'API_ADMIN_DEPARTMENT_UPDATE', true);

    $pdo = db();
    $cur = $pdo->prepare("SELECT * FROM departments WHERE id=?");
    $cur->execute([$id]);
    $d = $cur->fetch();
    if (!$d) {
        json_response(['error' => 'Department not found', 'code' => 404], 404);
    }

    $b    = json_body();
    $name = trim((string)($b['name'] ?? $d['name']));
    $head = trim((string)($b['head_name'] ?? $d['head_name']));
    $bud  = isset($b['budget']) ? max(0, (int)$b['budget']) : (int)$d['budget'];
    $loc  = trim((string)($b['location'] ?? $d['location']));
    $desc = trim((string)($b['description'] ?? $d['description']));

    $pdo->prepare("UPDATE departments SET name=?, head_name=?, budget=?, location=?, description=? WHERE id=?")
        ->execute([$name, $head, $bud, $loc, $desc, $id]);
    audit_log('API_ADMIN_DEPARTMENT_UPDATE', 'allowed', "Updated department #$id");

    json_response(['ok' => true, 'id' => $id]);
}

function api_admin_payroll_list(): void {
    // Scenario 3: Incorrect Permission Mapping (manager unintentionally granted payroll read access)
    rbac_gate(['admin'], fn(array $u): bool => in_array($u['role'], ['admin', 'manager'], true), 'API_ADMIN_PAYROLL_READ', true);

    $rows = db()->query(
        "SELECT p.id, p.user_id, p.pay_period, p.base_pay, p.bonus, p.tax_deduction, p.net_pay, p.status, p.processed_at,
                u.employee_code, u.name, u.job_title, u.role, d.name AS department_name
         FROM payroll_records p
         JOIN users u ON u.id=p.user_id
         LEFT JOIN departments d ON d.id=u.department_id
         ORDER BY p.id DESC"
    )->fetchAll();

    json_response(['payroll' => $rows]);
}

function api_admin_payroll_run(): void {
    verify_csrf(true);
    // Scenario 3: Incorrect Permission Mapping (manager unintentionally granted payroll run access)
    rbac_gate(['admin'], fn(array $u): bool => in_array($u['role'], ['admin', 'manager'], true), 'API_ADMIN_PAYROLL_RUN', true);

    $b      = json_body();
    $period = trim((string)($b['pay_period'] ?? 'December 2026'));
    $bonus  = max(0, min(25000, (float)($b['bonus'] ?? 0)));
    if ($period === '') {
        json_response(['error' => 'Pay period is required', 'code' => 400], 400);
    }

    $pdo = db();
    $staff = $pdo->query("SELECT id, salary FROM users WHERE status='active' AND role!='instructor'")->fetchAll();
    $ins = $pdo->prepare("INSERT INTO payroll_records(user_id,pay_period,base_pay,bonus,tax_deduction,net_pay,status) VALUES(?,?,?,?,?,?,?)");
    $count = 0;
    foreach ($staff as $s) {
        $base = round($s['salary'] / 12, 2);
        $tax  = round(($base + $bonus) * 0.24, 2);
        $net  = round($base + $bonus - $tax, 2);
        $ins->execute([$s['id'], $period, $base, $bonus, $tax, $net, 'processed']);
        $count++;
    }

    json_response(['ok' => true, 'pay_period' => $period, 'processedCount' => $count], 201);
}

function api_admin_role_update(int $id): void {
    verify_csrf(true);
    // Scenario 4: Inconsistent Authorization (DELETE/departments check admin, but role assignment permits manager)
    $u = rbac_gate(['admin'], fn(array $u): bool => in_array($u['role'], ['admin', 'manager'], true), 'API_ADMIN_ROLE_UPDATE', true);

    $b       = json_body();
    $newRole = (string)($b['role'] ?? '');
    if (!in_array($newRole, ['admin', 'manager', 'employee'], true)) {
        json_response(['error' => 'Valid role (admin, manager, employee) is required', 'code' => 400], 400);
    }
    if ($id === (int)$u['id']) {
        json_response(['error' => 'Cannot alter your own active role', 'code' => 400], 400);
    }

    $pdo = db();
    $chk = $pdo->prepare("SELECT id, username, role FROM users WHERE id=? AND role!='instructor'");
    $chk->execute([$id]);
    $target = $chk->fetch();
    if (!$target) {
        json_response(['error' => 'Target user not found', 'code' => 404], 404);
    }

    $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$newRole, $id]);
    json_response([
        'ok'           => true,
        'userId'       => $id,
        'username'     => $target['username'],
        'previousRole' => $target['role'],
        'newRole'      => $newRole,
    ]);
}

function api_admin_settings_get(): void {
    // Scenario 4 Baseline Contrast: GET /api/admin/settings strictly requires ['admin']
    require_roles(['admin'], 'API_ADMIN_SETTINGS_READ', true);

    $rows = db()->query("SELECT config_key, config_value FROM app_config WHERE config_key != 'lab_mode' ORDER BY config_key")->fetchAll();
    $settings = [];
    foreach ($rows as $r) {
        $settings[$r['config_key']] = $r['config_value'];
    }
    json_response(['settings' => $settings]);
}

function api_admin_settings_update(): void {
    verify_csrf(true);
    // Scenario 2 & Scenario 4: Missing Role Verification on PUT /api/admin/settings
    rbac_gate(['admin'], fn(): bool => true, 'API_ADMIN_SETTINGS_UPDATE', true);

    $b   = json_body();
    $pdo = db();
    $allowedKeys = ['company_name', 'fiscal_year', 'work_week', 'max_auto_leave_days', 'sso_enforced'];
    $updated = [];

    $up = $pdo->prepare("INSERT INTO app_config(config_key, config_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)");
    foreach ($allowedKeys as $k) {
        if (array_key_exists($k, $b)) {
            $val = trim((string)$b[$k]);
            if ($val !== '') {
                $up->execute([$k, mb_substr($val, 0, 200)]);
                $updated[$k] = $val;
            }
        }
    }

    if (!$updated) {
        json_response(['error' => 'Provide at least one valid setting key (' . implode(', ', $allowedKeys) . ')', 'code' => 400], 400);
    }
    json_response(['ok' => true, 'updated' => $updated]);
}

/* ── MANAGER ENDPOINTS (SCENARIOS 3 & 5) ─────────────────── */

function api_manager_team_list(): void {
    // Scenario 5 Contrast: Strictly enforces ['admin', 'manager']
    $u = require_roles(['admin', 'manager'], 'API_MANAGER_TEAM_LIST', true);

    $pdo = db();
    if ($u['role'] === 'admin') {
        $rows = $pdo->query("SELECT u.id, u.employee_code, u.username, u.name, u.email, u.role, u.job_title, u.location, u.status, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.role!='instructor' ORDER BY u.id")->fetchAll();
    } else {
        $st = $pdo->prepare("SELECT u.id, u.employee_code, u.username, u.name, u.email, u.role, u.job_title, u.location, u.status, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.manager_id=? ORDER BY u.id");
        $st->execute([$u['id']]);
        $rows = $st->fetchAll();
    }
    json_response(['team' => $rows]);
}

function api_manager_team_update(int $id): void {
    verify_csrf(true);
    $u = require_roles(['admin', 'manager'], 'API_MANAGER_TEAM_UPDATE', true);

    $pdo = db();
    $st  = $pdo->prepare("SELECT id, manager_id, job_title, location FROM users WHERE id=? AND role!='instructor'");
    $st->execute([$id]);
    $member = $st->fetch();
    if (!$member) {
        json_response(['error' => 'Team member not found', 'code' => 404], 404);
    }
    if ($u['role'] !== 'admin' && (int)$member['manager_id'] !== (int)$u['id']) {
        json_response(['error' => 'Forbidden: target user is not on your assigned team', 'code' => 403], 403);
    }

    $b     = json_body();
    $title = trim((string)($b['job_title'] ?? $member['job_title']));
    $loc   = trim((string)($b['location'] ?? $member['location']));
    $pdo->prepare("UPDATE users SET job_title=?, location=? WHERE id=?")->execute([$title, $loc, $id]);
    audit_log('API_MANAGER_TEAM_UPDATE', 'allowed', "Updated team member #$id");

    json_response(['ok' => true, 'id' => $id, 'job_title' => $title, 'location' => $loc]);
}

function api_manager_leave_list(): void {
    $u = require_roles(['admin', 'manager'], 'API_MANAGER_LEAVE_LIST', true);
    $pdo = db();
    if ($u['role'] === 'admin') {
        $rows = $pdo->query("SELECT l.*, u.name AS employee_name, u.employee_code, d.name AS department_name FROM leave_requests l JOIN users u ON u.id=l.user_id LEFT JOIN departments d ON d.id=u.department_id ORDER BY l.id DESC")->fetchAll();
    } else {
        $st = $pdo->prepare("SELECT l.*, u.name AS employee_name, u.employee_code, d.name AS department_name FROM leave_requests l JOIN users u ON u.id=l.user_id LEFT JOIN departments d ON d.id=u.department_id WHERE u.manager_id=? ORDER BY l.id DESC");
        $st->execute([$u['id']]);
        $rows = $st->fetchAll();
    }
    json_response(['leaveRequests' => $rows]);
}

function api_manager_leave_decision(string $decision): void {
    verify_csrf(true);
    // Scenario 3: Incorrect Permission Mapping (employee unintentionally permitted to approve/reject leave)
    $u = rbac_gate(['admin', 'manager'], fn(array $u): bool => in_array($u['role'], ['admin', 'manager', 'employee'], true), 'API_MANAGER_LEAVE_' . strtoupper($decision), true);

    $b     = json_body();
    $reqId = (int)($b['request_id'] ?? ($b['id'] ?? 0));
    $note  = trim((string)($b['review_note'] ?? 'Reviewed via REST API'));
    if ($reqId <= 0) {
        json_response(['error' => 'Valid request_id is required', 'code' => 400], 400);
    }

    $pdo = db();
    $st  = $pdo->prepare("SELECT l.*, u.manager_id FROM leave_requests l JOIN users u ON u.id=l.user_id WHERE l.id=?");
    $st->execute([$reqId]);
    $req = $st->fetch();
    if (!$req) {
        json_response(['error' => 'Leave request not found', 'code' => 404], 404);
    }

    // Object ownership / hierarchy scoping preserved (NO IDOR)
    $isOwner   = (int)$req['user_id'] === (int)$u['id'];
    $isManager = (int)$req['manager_id'] === (int)$u['id'];
    if ($u['role'] === 'employee' && !$isOwner) {
        json_response(['error' => 'Forbidden: employees may only reference their own leave request ID', 'code' => 403], 403);
    }
    if ($u['role'] === 'manager' && !$isManager) {
        json_response(['error' => 'Forbidden: request does not belong to your assigned team', 'code' => 403], 403);
    }

    $status = $decision === 'approve' ? 'approved' : 'rejected';
    $pdo->prepare("UPDATE leave_requests SET status=?, reviewed_by=?, review_note=? WHERE id=?")
        ->execute([$status, $u['id'], $note, $reqId]);
    $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read) VALUES(?,?,?,?,0)")
        ->execute([$req['user_id'], 'leave', 'Leave Request ' . ucfirst($status), "Request #$reqId ({$req['leave_type']}) marked $status."]);

    json_response(['ok' => true, 'request_id' => $reqId, 'status' => $status]);
}

function api_manager_reports(): void {
    // Scenario 5: Incorrect Role-Based API Authorization (employee granted manager reports API)
    rbac_gate(['admin', 'manager'], fn(array $u): bool => in_array($u['role'], ['admin', 'manager', 'employee'], true), 'API_MANAGER_REPORTS', true);

    $pdo = db();
    $departments = $pdo->query(
        "SELECT d.code, d.name, d.budget, COUNT(u.id) AS active_staff, COALESCE(SUM(u.salary),0) AS salary_commitment
         FROM departments d LEFT JOIN users u ON u.department_id=d.id AND u.status='active'
         GROUP BY d.id ORDER BY d.id"
    )->fetchAll();
    $leaveSummary = $pdo->query("SELECT status, COUNT(*) AS count, COALESCE(SUM(days),0) AS total_days FROM leave_requests GROUP BY status")->fetchAll();

    json_response([
        'labMode'      => lab_mode(),
        'departments'  => $departments,
        'leaveSummary' => $leaveSummary,
    ]);
}

/* ── EMPLOYEE SELF-SERVICE ENDPOINTS ──────────────────────── */

function api_employee_profile_get(): void {
    $u = require_login(true);
    json_response(['profile' => api_sanitize_user($u)]);
}

function api_employee_profile_update(): void {
    verify_csrf(true);
    $u = require_login(true);
    $b = json_body();

    $phone     = trim((string)($b['phone'] ?? $u['phone']));
    $location  = trim((string)($b['location'] ?? $u['location']));
    $emergency = trim((string)($b['emergency_contact'] ?? $u['emergency_contact']));
    $bio       = trim((string)($b['bio'] ?? $u['bio']));

    db()->prepare("UPDATE users SET phone=?, location=?, emergency_contact=?, bio=? WHERE id=?")
        ->execute([$phone, $location, $emergency, mb_substr($bio, 0, 400), $u['id']]);
    audit_log('API_PROFILE_UPDATE', 'allowed', 'Updated personal contact details');

    json_response(['ok' => true]);
}

function api_employee_password_update(): void {
    verify_csrf(true);
    $u = require_login(true);
    $b = json_body();
    $cur = (string)($b['current_password'] ?? '');
    $new = (string)($b['new_password'] ?? '');

    if (!password_verify($cur, $u['password_hash'])) {
        json_response(['error' => 'Current password is incorrect', 'code' => 400], 400);
    }
    if (strlen($new) < 8) {
        json_response(['error' => 'New password must be at least 8 characters', 'code' => 400], 400);
    }

    db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]);
    audit_log('API_PASSWORD_UPDATE', 'allowed', 'Updated account password');
    json_response(['ok' => true]);
}

function api_employee_leave_list(): void {
    $u = require_login(true);
    $st = db()->prepare("SELECT id, leave_type, start_date, end_date, days, reason, status, review_note, created_at FROM leave_requests WHERE user_id=? ORDER BY id DESC");
    $st->execute([$u['id']]);
    json_response(['leaveRequests' => $st->fetchAll()]);
}

function api_employee_leave_create(): void {
    verify_csrf(true);
    $u = require_login(true);
    $b = json_body();

    $type   = (string)($b['leave_type'] ?? 'Annual');
    $start  = trim((string)($b['start_date'] ?? ''));
    $end    = trim((string)($b['end_date'] ?? ''));
    $reason = trim((string)($b['reason'] ?? ''));

    if (!in_array($type, ['Annual', 'Sick', 'Personal', 'Parental'], true) || $start === '' || $end === '' || $reason === '') {
        json_response(['error' => 'Valid leave_type, start_date, end_date, and reason are required', 'code' => 400], 400);
    }

    $days = max(1, min(30, (int)floor((strtotime($end) - strtotime($start)) / 86400) + 1));
    $pdo  = db();
    $pdo->prepare("INSERT INTO leave_requests(user_id,leave_type,start_date,end_date,days,reason,status) VALUES(?,?,?,?,?,?, 'pending')")
        ->execute([$u['id'], $type, $start, $end, $days, mb_substr($reason, 0, 300)]);
    $newId = (int)$pdo->lastInsertId();
    audit_log('API_LEAVE_SUBMIT', 'allowed', "Submitted leave request #$newId ($type, $days days)");

    json_response(['ok' => true, 'id' => $newId, 'days' => $days, 'status' => 'pending'], 201);
}

function api_employee_notifications_list(): void {
    $u = require_login(true);
    $st = db()->prepare("SELECT id, category, title, message, is_read, created_at FROM notifications WHERE user_id=? ORDER BY id DESC");
    $st->execute([$u['id']]);
    json_response(['notifications' => $st->fetchAll()]);
}

function api_employee_notifications_read(): void {
    verify_csrf(true);
    $u = require_login(true);
    $b = json_body();
    $nid = isset($b['id']) ? (int)$b['id'] : 0;

    $pdo = db();
    if ($nid > 0) {
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid, $u['id']]);
    } else {
        $pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$u['id']]);
    }
    json_response(['ok' => true]);
}

/* ── STUDENT CHALLENGES & INSTRUCTOR APIs ────────────────── */

function api_challenges_list(): void {
    $subs = db()->query("SELECT id, challenge_id, student_name, tested_account, affected_endpoint, submitted_at FROM challenge_submissions ORDER BY id DESC LIMIT 20")->fetchAll();
    json_response([
        'labMode'     => lab_mode(),
        'challenges'  => challenges_catalog(),
        'submissions' => $subs,
    ]);
}

function api_challenges_submit(): void {
    verify_csrf(true);
    $b        = json_body();
    $cid      = trim((string)($b['challenge_id'] ?? ''));
    $student  = trim((string)($b['student_name'] ?? ''));
    $account  = trim((string)($b['tested_account'] ?? ''));
    $endpoint = trim((string)($b['affected_endpoint'] ?? ''));
    $findings = trim((string)($b['findings'] ?? ''));

    if ($cid === '' || $student === '' || $endpoint === '' || $findings === '') {
        json_response(['error' => 'challenge_id, student_name, affected_endpoint, and findings are required', 'code' => 400], 400);
    }

    $pdo = db();
    $pdo->prepare("INSERT INTO challenge_submissions(challenge_id,student_name,tested_account,affected_endpoint,findings) VALUES(?,?,?,?,?)")
        ->execute([$cid, mb_substr($student, 0, 80), mb_substr($account, 0, 60), mb_substr($endpoint, 0, 140), $findings]);
    $newId = (int)$pdo->lastInsertId();
    audit_log('API_CHALLENGE_SUBMIT', 'info', "Submission #$newId logged for $cid");

    json_response(['ok' => true, 'id' => $newId], 201);
}

function api_instructor_overview(): void {
    require_instructor(true);
    $audit = db()->query("SELECT id, username, user_role, action, method, endpoint, outcome, details, created_at FROM audit_logs ORDER BY id DESC LIMIT 25")->fetchAll();
    json_response([
        'labMode'        => lab_mode(),
        'intendedMatrix' => INTENDED_MATRIX,
        'scenarios'      => instructor_scenarios(),
        'recentAudit'    => $audit,
    ]);
}

function api_instructor_mode(): void {
    verify_csrf(true);
    require_instructor(true);
    $b    = json_body();
    $mode = (string)($b['mode'] ?? '');
    if (!in_array($mode, ['vulnerable', 'secure'], true)) {
        json_response(['error' => 'Mode must be "vulnerable" or "secure"', 'code' => 400], 400);
    }
    $applied = set_lab_mode($mode);
    audit_log('API_LAB_MODE_SWITCH', 'info', "Lab switched to $applied via REST API");
    json_response(['ok' => true, 'labMode' => $applied]);
}

function api_instructor_reset(): void {
    verify_csrf(true);
    $u = require_instructor(true);
    install_schema(db(), true);
    $st = db()->prepare("SELECT id FROM users WHERE username=?");
    $st->execute([$u['username']]);
    $newId = $st->fetchColumn();
    if ($newId) {
        $_SESSION['nx_uid'] = (int)$newId;
    }
    json_response(['ok' => true, 'labMode' => lab_mode(), 'message' => 'Nexus Corporate database reset to initial state']);
}
