<?php
/*
 * Nexus Corporate Management Portal — Pure PHP RBAC Training Lab
 *
 * Strictly focused on Improper Role-Based Access Control (RBAC).
 * Zero SQLi, XSS, CSRF, IDOR, or Auth Bypass vulnerabilities.
 */
const LEGACY_BASE = '/subdomains/nexus';
const DB_NAME     = 'nexus_rbac';
const BRAND_NAME  = 'Nexus Corporate';

(function () {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'nexus.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($p === LEGACY_BASE || str_starts_with($p, LEGACY_BASE . '/'))) {
        $clean = substr($p, strlen(LEGACY_BASE)) ?: '/';
        $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
        header('Location: ' . $clean . $qs, true, 302);
        exit;
    }

    define('BASE', ($p === LEGACY_BASE || str_starts_with($p, LEGACY_BASE . '/')) ? LEGACY_BASE : '');

    if (preg_match('/\.[A-Za-z0-9]{2,5}$/', $p)) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=UTF-8');
        exit("404 Not Found\n");
    }
})();

session_set_cookie_params([
    'path'     => BASE === '' ? '/' : BASE,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('nx_session');
session_start();

const INTENDED_MATRIX = [
    ['Admin Dashboard',       'GET /api/admin/dashboard',                   true,  false, false],
    ['Employee Management',   'GET/POST/PUT/DELETE /api/admin/employees',   true,  false, false],
    ['Department Management', 'GET/POST/PUT /api/admin/departments',        true,  false, false],
    ['Team Management',       'GET/PUT /api/manager/team',                  true,  true,  false],
    ['Leave Approval',        'POST /api/manager/leave/approve',            true,  true,  false],
    ['Manager Reports',       'GET /api/manager/reports',                   true,  true,  false],
    ['Submit Leave',          'POST /api/employee/leave',                   true,  true,  true],
    ['Payroll Management',    'GET/POST /api/admin/payroll',                true,  false, false],
    ['Role Management',       'PUT /api/admin/roles/:id',                   true,  false, false],
    ['Application Settings',  'GET/PUT /api/admin/settings',                true,  false, false],
    ['Own Profile',           'GET/PUT /api/employee/profile',              true,  true,  true],
];

/* ── DATABASE & SCHEMA ────────────────────────────────────── */
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $opt = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $dsn = 'mysql:host=127.0.0.1;charset=utf8mb4';
    try {
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, 'root', '', $opt);
        ensure_schema_ready($pdo);
    } catch (PDOException $e) {
        if ((int)$e->getCode() !== 1049) throw $e;
        $r = new PDO($dsn, 'root', '', $opt);
        $r->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4');
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, 'root', '', $opt);
        install_schema($pdo);
    }
    return $pdo;
}

function ensure_schema_ready(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;
    install_schema($pdo, false);
}

function install_schema(PDO $pdo, bool $reset = false): void {
    $pdo->query("SELECT GET_LOCK('nexus_seed', 20)")->fetchAll();
    try {
        if ($reset) {
            foreach (['challenge_submissions', 'audit_logs', 'notifications', 'payroll_records', 'leave_requests', 'users', 'departments', 'app_config'] as $tbl) {
                $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS app_config (
            config_key VARCHAR(64) PRIMARY KEY,
            config_value VARCHAR(255) NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(16) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            head_name VARCHAR(100) NOT NULL DEFAULT '',
            budget INT NOT NULL DEFAULT 0,
            location VARCHAR(120) NOT NULL DEFAULT '',
            description VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_code VARCHAR(20) NOT NULL UNIQUE,
            username VARCHAR(60) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin','manager','employee','instructor') NOT NULL DEFAULT 'employee',
            department_id INT NULL,
            manager_id INT NULL,
            job_title VARCHAR(100) NOT NULL DEFAULT 'Specialist',
            phone VARCHAR(30) NOT NULL DEFAULT '',
            location VARCHAR(100) NOT NULL DEFAULT 'San Francisco HQ',
            emergency_contact VARCHAR(120) NOT NULL DEFAULT '',
            bio VARCHAR(400) NOT NULL DEFAULT '',
            salary INT NOT NULL DEFAULT 75000,
            hire_date DATE NOT NULL DEFAULT '2024-01-15',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY(department_id) REFERENCES departments(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS leave_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            leave_type ENUM('Annual','Sick','Personal','Parental') NOT NULL DEFAULT 'Annual',
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            days INT NOT NULL,
            reason VARCHAR(300) NOT NULL,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            reviewed_by INT NULL,
            review_note VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS payroll_records (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            pay_period VARCHAR(60) NOT NULL,
            base_pay DECIMAL(12,2) NOT NULL,
            bonus DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            tax_deduction DECIMAL(12,2) NOT NULL,
            net_pay DECIMAL(12,2) NOT NULL,
            status ENUM('scheduled','processed') NOT NULL DEFAULT 'processed',
            processed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            category VARCHAR(40) NOT NULL DEFAULT 'system',
            title VARCHAR(140) NOT NULL,
            message VARCHAR(255) NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            username VARCHAR(80) NOT NULL DEFAULT 'anonymous',
            user_role VARCHAR(30) NOT NULL DEFAULT 'guest',
            action VARCHAR(80) NOT NULL,
            method VARCHAR(12) NOT NULL DEFAULT 'GET',
            endpoint VARCHAR(190) NOT NULL,
            outcome ENUM('allowed','denied','info') NOT NULL DEFAULT 'allowed',
            details VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS challenge_submissions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            challenge_id VARCHAR(32) NOT NULL,
            student_name VARCHAR(80) NOT NULL,
            tested_account VARCHAR(60) NOT NULL,
            affected_endpoint VARCHAR(140) NOT NULL,
            findings TEXT NOT NULL,
            submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('nexus_seed')")->fetchAll();
    }
}

function seed(PDO $pdo): void {
    $cfg = $pdo->prepare("INSERT INTO app_config(config_key, config_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)");
    foreach ([
        ['lab_mode', 'vulnerable'],
        ['company_name', 'Nexus Corporate Systems'],
        ['fiscal_year', '2026'],
        ['work_week', 'Monday - Friday'],
        ['max_auto_leave_days', '2'],
        ['sso_enforced', 'false'],
    ] as [$k, $v]) {
        $cfg->execute([$k, $v]);
    }

    $insDept = $pdo->prepare("INSERT INTO departments(code,name,head_name,budget,location,description) VALUES(?,?,?,?,?,?)");
    $insDept->execute(['ENG', 'Platform Engineering', 'Marcus Vance', 1850000, 'Floor 4, North Wing', 'Core product architecture, cloud infrastructure, and reliability engineering.']);
    $engId = (int)$pdo->lastInsertId();
    $insDept->execute(['PRD', 'Product & Design', 'Elena Rostova', 920000, 'Floor 3, East Wing', 'Product strategy, UX research, and enterprise release management.']);
    $prodId = (int)$pdo->lastInsertId();
    $insDept->execute(['HR', 'People & Operations', 'Claire Bennett', 640000, 'Floor 2, Central', 'Talent acquisition, employee relations, payroll governance, and compliance.']);
    $hrId = (int)$pdo->lastInsertId();
    $insDept->execute(['FIN', 'Finance & Payroll', 'David Sterling', 780000, 'Floor 5, Executive Suite', 'Corporate budgeting, payroll runs, and financial controls.']);
    $finId = (int)$pdo->lastInsertId();

    $insUser = $pdo->prepare(
        "INSERT INTO users(employee_code,username,name,email,password_hash,role,department_id,manager_id,job_title,phone,location,emergency_contact,bio,salary,hire_date,status)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );

    $insUser->execute(['NX-1001', 'admin', 'Claire Bennett', 'admin@nexus.local', password_hash('AdminLab@123', PASSWORD_DEFAULT), 'admin', $hrId, null, 'VP of People & System Admin', '+1 (415) 555-0101', 'San Francisco HQ', 'Robert Bennett (+1 415 555 0190)', 'Oversees corporate HR governance, payroll runs, and system roles.', 165000, '2021-03-10', 'active']);
    $adminId = (int)$pdo->lastInsertId();

    $insUser->execute(['NX-1002', 'manager', 'Marcus Vance', 'manager@nexus.local', password_hash('ManagerLab@123', PASSWORD_DEFAULT), 'manager', $engId, $adminId, 'Engineering Manager', '+1 (415) 555-0102', 'San Francisco HQ', 'Laura Vance (+1 415 555 0191)', 'Manages Platform Engineering delivery teams and leave approvals.', 142000, '2022-01-18', 'active']);
    $managerId = (int)$pdo->lastInsertId();

    $insUser->execute(['NX-1003', 'employee1', 'Jordan Taylor', 'employee1@nexus.local', password_hash('EmployeeLab@123', PASSWORD_DEFAULT), 'employee', $engId, $managerId, 'Senior Software Engineer', '+1 (415) 555-0103', 'San Francisco HQ', 'Sam Taylor (+1 415 555 0192)', 'Backend services engineer working on internal platform APIs.', 118000, '2023-06-05', 'active']);
    $emp1Id = (int)$pdo->lastInsertId();

    $insUser->execute(['NX-1004', 'employee2', 'Priya Nair', 'employee2@nexus.local', password_hash('EmployeeLab@123', PASSWORD_DEFAULT), 'employee', $engId, $managerId, 'Product Engineer', '+1 (415) 555-0104', 'Austin Remote', 'Arjun Nair (+1 512 555 0193)', 'Frontend specialist supporting employee self-service portals.', 108000, '2024-02-12', 'active']);
    $emp2Id = (int)$pdo->lastInsertId();

    $insUser->execute(['LAB-0001', 'instructor', 'Dr. Alan Mercer', 'instructor@nexus.local', password_hash('InstructorLab@123', PASSWORD_DEFAULT), 'instructor', $hrId, null, 'Security Lab Instructor', '+1 (415) 555-0199', 'Training Environment', 'Lab Operations', 'Authorizes lab mode switching, database resets, and scenario reviews.', 0, '2024-01-01', 'active']);

    $extraPw = password_hash('StaffInternal@2026', PASSWORD_DEFAULT);
    foreach ([
        ['NX-1005', 'erostova',  'Elena Rostova',  'elena.rostova@nexus.local',  'manager',  $prodId, $adminId,   'Director of Product',     '+1 (415) 555-0105', 'New York Office',  148000, '2022-04-01'],
        ['NX-1006', 'dsterling', 'David Sterling', 'david.sterling@nexus.local', 'manager',  $finId,  $adminId,   'Finance Controller',      '+1 (415) 555-0106', 'San Francisco HQ', 152000, '2021-09-14'],
        ['NX-1007', 'kchen',     'Kevin Chen',     'kevin.chen@nexus.local',     'employee', $engId,  $managerId, 'Site Reliability Engineer','+1 (415) 555-0107', 'Seattle Remote',   124000, '2023-03-20'],
        ['NX-1008', 'mgarcia',   'Maya Garcia',    'maya.garcia@nexus.local',    'employee', $prodId, null,       'UX Designer',             '+1 (415) 555-0108', 'Chicago Remote',    98000, '2023-11-01'],
        ['NX-1009', 'lwright',   'Liam Wright',    'liam.wright@nexus.local',    'employee', $finId,  null,       'Payroll Analyst',         '+1 (415) 555-0109', 'San Francisco HQ',  92000, '2024-05-15'],
        ['NX-1010', 'akim',      'Aria Kim',       'aria.kim@nexus.local',       'employee', $hrId,   $adminId,   'HR Generalist',           '+1 (415) 555-0110', 'San Francisco HQ',  86000, '2024-07-08'],
    ] as [$code, $un, $nm, $em, $rl, $dp, $mg, $jt, $ph, $loc, $sal, $hd]) {
        $insUser->execute([$code, $un, $nm, $em, $extraPw, $rl, $dp, $mg, $jt, $ph, $loc, '', '', $sal, $hd, 'active']);
    }

    $insLeave = $pdo->prepare("INSERT INTO leave_requests(user_id,leave_type,start_date,end_date,days,reason,status,reviewed_by,review_note) VALUES(?,?,?,?,?,?,?,?,?)");
    $insLeave->execute([$emp1Id, 'Annual',   '2026-12-18', '2026-12-22', 3, 'Year-end family travel', 'pending', null, '']);
    $insLeave->execute([$emp2Id, 'Sick',     '2026-12-10', '2026-12-11', 2, 'Dental procedure and recovery', 'pending', null, '']);
    $insLeave->execute([$emp1Id, 'Personal', '2026-10-14', '2026-10-15', 2, 'Home relocation', 'approved', $managerId, 'Approved; sprint handoff covered.']);
    $insLeave->execute([$emp2Id, 'Annual',   '2026-09-02', '2026-09-04', 3, 'Autumn break', 'approved', $managerId, 'Approved.']);

    $insPay = $pdo->prepare("INSERT INTO payroll_records(user_id,pay_period,base_pay,bonus,tax_deduction,net_pay,status) VALUES(?,?,?,0,?,?,?)");
    foreach ($pdo->query("SELECT id, salary FROM users WHERE role != 'instructor'")->fetchAll() as $pu) {
        $base = round($pu['salary'] / 12, 2);
        $tax  = round($base * 0.24, 2);
        $net  = round($base - $tax, 2);
        $insPay->execute([$pu['id'], 'November 2026', $base, $tax, $net, 'processed']);
    }

    $insNotif = $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read) VALUES(?,?,?,?,?)");
    $insNotif->execute([$emp1Id,    'leave',   'Leave Request Submitted', 'Your Annual leave request for Dec 18–22 is awaiting manager review.', 0]);
    $insNotif->execute([$emp2Id,    'leave',   'Leave Request Submitted', 'Your Sick leave request for Dec 10–11 is awaiting manager review.', 0]);
    $insNotif->execute([$managerId, 'team',    '2 Pending Team Leave Requests', 'Jordan Taylor and Priya Nair have pending leave approvals.', 0]);
    $insNotif->execute([$adminId,   'payroll', 'November Payroll Cycle Completed', 'All 10 corporate payroll disbursements have been processed.', 1]);

    $pdo->prepare("INSERT INTO audit_logs(user_id,username,user_role,action,method,endpoint,outcome,details) VALUES(?,?,?,?,?,?,?,?)")
        ->execute([$adminId, 'admin', 'admin', 'SYSTEM_INIT', 'SYSTEM', '/boot', 'info', 'Nexus Corporate Portal initialized in Vulnerable Lab Mode (Mode A)']);
}

/* ── HELPERS & AUTHENTICATION ─────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['nx_flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }

function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return $_POST;
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['nx_uid'])) {
        $st = db()->prepare("SELECT u.*, d.name AS department_name FROM users u LEFT JOIN departments d ON d.id=u.department_id WHERE u.id=?");
        $st->execute([$_SESSION['nx_uid']]);
        $row = $st->fetch();
        if ($row && $row['status'] === 'active') {
            $u = $row;
        }
    }
    return $u;
}

function lab_mode(): string {
    try {
        $v = db()->query("SELECT config_value FROM app_config WHERE config_key='lab_mode'")->fetchColumn();
        return $v === 'secure' ? 'secure' : 'vulnerable';
    } catch (Throwable) {
        return 'vulnerable';
    }
}

function set_lab_mode(string $mode): string {
    $val = $mode === 'secure' ? 'secure' : 'vulnerable';
    db()->prepare("INSERT INTO app_config(config_key, config_value) VALUES('lab_mode', ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)")
        ->execute([$val]);
    return $val;
}

function audit_log(string $action, string $outcome = 'allowed', string $details = ''): void {
    try {
        $u = user();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $endpoint = $_SERVER['REQUEST_URI'] ?? '/';
        db()->prepare("INSERT INTO audit_logs(user_id,username,user_role,action,method,endpoint,outcome,details) VALUES(?,?,?,?,?,?,?,?)")
            ->execute([
                $u ? (int)$u['id'] : null,
                $u ? $u['username'] : 'anonymous',
                $u ? $u['role'] : 'guest',
                $action,
                $method,
                mb_substr($endpoint, 0, 190),
                $outcome,
                mb_substr($details, 0, 255),
            ]);
    } catch (Throwable) {
    }
}

function require_login(bool $isApi = false): array {
    $u = user();
    if (!$u) {
        if ($isApi) {
            json_response(['error' => 'Authentication required', 'code' => 401], 401);
        }
        $_SESSION['nx_after'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Please sign in to access the Nexus Corporate Portal.');
        redirect('login');
    }
    return $u;
}

function require_instructor(bool $isApi = false): array {
    $u = require_login($isApi);
    if ($u['role'] !== 'instructor') {
        audit_log('INSTRUCTOR_ACCESS_DENIED', 'denied', "Role '{$u['role']}' attempted instructor access");
        if ($isApi) {
            json_response(['error' => 'Forbidden: Instructor access required', 'code' => 403], 403);
        }
        page_403('Access restricted. Only instructors may view the Instructor Solution & Mode Console.');
        exit;
    }
    return $u;
}

function require_roles(array $allowedRoles, string $actionLabel = 'RBAC_CHECK', bool $isApi = false): array {
    $u = require_login($isApi);
    if (!in_array($u['role'], $allowedRoles, true)) {
        audit_log($actionLabel . '_DENIED', 'denied', "Role '{$u['role']}' not in [" . implode(', ', $allowedRoles) . ']');
        if ($isApi) {
            json_response([
                'error' => 'Forbidden: insufficient role privileges',
                'requiredRoles' => $allowedRoles,
                'currentRole' => $u['role'],
                'code' => 403,
            ], 403);
        }
        page_403('Access restricted. Your role (' . ucfirst($u['role']) . ') does not have permission for this module.');
        exit;
    }
    return $u;
}

function rbac_gate(array $secureRoles, callable $vulnerableCheck, string $scenarioName, bool $isApi = false): array {
    $u = require_login($isApi);
    if (lab_mode() === 'secure') {
        if (!in_array($u['role'], $secureRoles, true)) {
            audit_log($scenarioName . '_DENIED', 'denied', "Secure mode blocked role '{$u['role']}'");
            if ($isApi) {
                json_response([
                    'error' => 'Forbidden: insufficient role privileges',
                    'requiredRoles' => $secureRoles,
                    'currentRole' => $u['role'],
                    'code' => 403,
                ], 403);
            }
            page_403('Access restricted. Mode B (Secure Lab) rejected role "' . $u['role'] . '".');
            exit;
        }
        audit_log($scenarioName, 'allowed', "Secure mode verified role '{$u['role']}'");
        return $u;
    }

    // Mode A — Vulnerable Lab: executes the scenario's intentionally flawed role check
    $allowed = (bool)$vulnerableCheck($u);
    if (!$allowed) {
        audit_log($scenarioName . '_DENIED', 'denied', "Denied role '{$u['role']}'");
        if ($isApi) {
            json_response(['error' => 'Forbidden: insufficient role privileges', 'code' => 403], 403);
        }
        page_403('Access restricted. Your role does not permit this operation.');
        exit;
    }

    if (!in_array($u['role'], $secureRoles, true)) {
        audit_log($scenarioName . '_RBAC_BYPASS', 'allowed', "Vulnerable mode permitted role '{$u['role']}' (intended: [" . implode(', ', $secureRoles) . '])');
    } else {
        audit_log($scenarioName, 'allowed', "Permitted role '{$u['role']}'");
    }
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['nx_csrf'])) {
        $_SESSION['nx_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['nx_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(bool $isApi = false): void {
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    if (!is_string($provided) || $provided === '') {
        $body = json_body();
        $provided = (string)($body['_csrf'] ?? '');
    }
    if (!hash_equals(csrf_token(), (string)$provided)) {
        if ($isApi) {
            json_response(['error' => 'Invalid or missing CSRF token', 'code' => 403], 403);
        }
        http_response_code(400);
        flash('error', 'Your session expired. Please submit the form again.');
        redirect(ltrim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE)), '/'));
    }
}

db();
