<?php
/*
 * Nexus Corporate Management Portal
 * Internal HR, payroll, and workforce management system.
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
            foreach (['notifications', 'payroll_records', 'leave_requests', 'announcements', 'users', 'departments', 'app_config'] as $tbl) {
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

        $pdo->exec("CREATE TABLE IF NOT EXISTS announcements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            body VARCHAR(500) NOT NULL,
            author VARCHAR(100) NOT NULL DEFAULT 'People & Operations',
            pinned TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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
        ['company_name', 'Nexus Corporate Systems, Inc.'],
        ['fiscal_year', '2026'],
        ['work_week', 'Monday - Friday'],
        ['max_auto_leave_days', '2'],
        ['sso_enforced', 'true'],
        ['support_email', 'peopleops@nexus-corp.test'],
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
    $insDept->execute(['SAL', 'Sales & Partnerships', 'Nadia Haddad', 1120000, 'Floor 3, West Wing', 'Enterprise sales, channel partnerships, and account management.']);
    $salId = (int)$pdo->lastInsertId();
    $insDept->execute(['MKT', 'Marketing & Comms', 'Oscar Lindqvist', 560000, 'Floor 2, East Wing', 'Brand, demand generation, events, and corporate communications.']);
    $mktId = (int)$pdo->lastInsertId();
    $insDept->execute(['SEC', 'Security & IT', 'Grace Okoro', 740000, 'Floor 4, South Wing', 'Information security, corporate IT, and identity administration.']);
    $secId = (int)$pdo->lastInsertId();

    $insUser = $pdo->prepare(
        "INSERT INTO users(employee_code,username,name,email,password_hash,role,department_id,manager_id,job_title,phone,location,emergency_contact,bio,salary,hire_date,status)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );

    // Primary accounts (passwords kept simple for internal demo tenant)
    $insUser->execute(['NX-1001', 'cbennett', 'Claire Bennett', 'claire.bennett@nexus-corp.test', password_hash('Nexus@Admin2026', PASSWORD_DEFAULT), 'admin', $hrId, null, 'VP of People & System Administrator', '+1 (415) 555-0101', 'San Francisco HQ', 'Robert Bennett (+1 415 555 0190)', 'Oversees corporate HR governance, payroll runs, and portal administration.', 192000, '2021-03-10', 'active']);
    $adminId = (int)$pdo->lastInsertId();

    $insUser->execute(['NX-1002', 'mvance', 'Marcus Vance', 'marcus.vance@nexus-corp.test', password_hash('Nexus@Mgr2026', PASSWORD_DEFAULT), 'manager', $engId, $adminId, 'Director, Platform Engineering', '+1 (415) 555-0102', 'San Francisco HQ', 'Laura Vance (+1 415 555 0191)', 'Manages Platform Engineering delivery teams and leave approvals.', 164000, '2022-01-18', 'active']);
    $managerId = (int)$pdo->lastInsertId();

    $insUser->execute(['NX-1003', 'jtaylor', 'Jordan Taylor', 'jordan.taylor@nexus-corp.test', password_hash('Nexus@Emp2026', PASSWORD_DEFAULT), 'employee', $engId, $managerId, 'Senior Software Engineer', '+1 (415) 555-0103', 'San Francisco HQ', 'Sam Taylor (+1 415 555 0192)', 'Backend services engineer working on internal platform APIs.', 138000, '2023-06-05', 'active']);
    $emp1Id = (int)$pdo->lastInsertId();

    $insUser->execute(['NX-1004', 'pnair', 'Priya Nair', 'priya.nair@nexus-corp.test', password_hash('Nexus@Emp2026', PASSWORD_DEFAULT), 'employee', $engId, $managerId, 'Product Engineer', '+1 (512) 555-0104', 'Austin Remote', 'Arjun Nair (+1 512 555 0193)', 'Frontend specialist supporting employee self-service portals.', 121000, '2024-02-12', 'active']);
    $emp2Id = (int)$pdo->lastInsertId();

    // Wider staff roster — fictional, 555 phone numbers, .test emails.
    $extraPw = password_hash('Nexus@Staff2026', PASSWORD_DEFAULT);
    $staff = [
        ['NX-1005', 'erostova',  'Elena Rostova',    'elena.rostova@nexus-corp.test',    'manager',  $prodId, $adminId,   'Director of Product',          '+1 (212) 555-0105', 'New York Office',  158000, '2022-04-01'],
        ['NX-1006', 'dsterling', 'David Sterling',   'david.sterling@nexus-corp.test',   'manager',  $finId,  $adminId,   'Finance Controller',           '+1 (415) 555-0106', 'San Francisco HQ', 162000, '2021-09-14'],
        ['NX-1007', 'nhaddad',   'Nadia Haddad',     'nadia.haddad@nexus-corp.test',     'manager',  $salId,  $adminId,   'VP of Sales',                  '+1 (646) 555-0107', 'New York Office',  171000, '2021-11-02'],
        ['NX-1008', 'olindqvist','Oscar Lindqvist',  'oscar.lindqvist@nexus-corp.test',  'manager',  $mktId,  $adminId,   'Head of Marketing',            '+1 (415) 555-0108', 'San Francisco HQ', 149000, '2022-07-19'],
        ['NX-1009', 'gokoro',    'Grace Okoro',      'grace.okoro@nexus-corp.test',      'manager',  $secId,  $adminId,   'Director of Security & IT',    '+1 (415) 555-0109', 'San Francisco HQ', 167000, '2021-06-28'],
        ['NX-1010', 'kchen',     'Kevin Chen',       'kevin.chen@nexus-corp.test',       'employee', $engId,  $managerId, 'Site Reliability Engineer',    '+1 (206) 555-0110', 'Seattle Remote',   132000, '2023-03-20'],
        ['NX-1011', 'rmehta',    'Rohan Mehta',      'rohan.mehta@nexus-corp.test',      'employee', $engId,  $managerId, 'Software Engineer II',         '+1 (415) 555-0111', 'San Francisco HQ', 118000, '2023-08-14'],
        ['NX-1012', 'lschmidt',  'Lena Schmidt',     'lena.schmidt@nexus-corp.test',     'employee', $engId,  $managerId, 'DevOps Engineer',              '+1 (415) 555-0112', 'San Francisco HQ', 126000, '2024-01-09'],
        ['NX-1013', 'mgarcia',   'Maya Garcia',      'maya.garcia@nexus-corp.test',      'employee', $prodId, 5,          'Senior UX Designer',           '+1 (312) 555-0113', 'Chicago Remote',   112000, '2023-11-01'],
        ['NX-1014', 'tbaker',    'Thomas Baker',     'thomas.baker@nexus-corp.test',     'employee', $prodId, 5,          'Product Manager',              '+1 (212) 555-0114', 'New York Office',  124000, '2024-03-18'],
        ['NX-1015', 'swilson',   'Sophie Wilson',    'sophie.wilson@nexus-corp.test',    'employee', $prodId, 5,          'Product Analyst',              '+1 (212) 555-0115', 'New York Office',   98000, '2024-06-24'],
        ['NX-1016', 'lwright',   'Liam Wright',      'liam.wright@nexus-corp.test',      'employee', $finId,  6,          'Payroll Analyst',              '+1 (415) 555-0116', 'San Francisco HQ',  96000, '2024-05-15'],
        ['NX-1017', 'fdubois',   'Fatima Dubois',    'fatima.dubois@nexus-corp.test',    'employee', $finId,  6,          'Accountant',                   '+1 (415) 555-0117', 'San Francisco HQ',  94000, '2023-10-07'],
        ['NX-1018', 'akim',      'Aria Kim',         'aria.kim@nexus-corp.test',         'employee', $hrId,   $adminId,   'HR Generalist',                '+1 (415) 555-0118', 'San Francisco HQ',  89000, '2024-07-08'],
        ['NX-1019', 'droberts',  'Daniel Roberts',   'daniel.roberts@nexus-corp.test',   'employee', $hrId,   $adminId,   'Talent Acquisition Partner',   '+1 (415) 555-0119', 'San Francisco HQ',  91000, '2024-02-26'],
        ['NX-1020', 'cmoreau',   'Camille Moreau',   'camille.moreau@nexus-corp.test',   'employee', $salId,  7,          'Account Executive',            '+1 (646) 555-0120', 'New York Office',  104000, '2023-09-11'],
        ['NX-1021', 'jokafor',   'James Okafor',     'james.okafor@nexus-corp.test',     'employee', $salId,  7,          'Enterprise Account Executive', '+1 (646) 555-0121', 'New York Office',  116000, '2022-12-05'],
        ['NX-1022', 'ypetrova',  'Yulia Petrova',    'yulia.petrova@nexus-corp.test',    'employee', $salId,  7,          'Sales Development Rep',        '+1 (646) 555-0122', 'New York Office',   78000, '2024-08-19'],
        ['NX-1023', 'hpark',     'Hana Park',        'hana.park@nexus-corp.test',        'employee', $mktId,  8,          'Content Marketing Lead',       '+1 (415) 555-0123', 'San Francisco HQ', 102000, '2023-05-22'],
        ['NX-1024', 'bmitchell', 'Ben Mitchell',     'ben.mitchell@nexus-corp.test',     'employee', $mktId,  8,          'Growth Marketing Manager',     '+1 (415) 555-0124', 'Remote',           108000, '2023-07-30'],
        ['NX-1025', 'nsantos',   'Nora Santos',      'nora.santos@nexus-corp.test',      'employee', $mktId,  8,          'Events Coordinator',           '+1 (415) 555-0125', 'San Francisco HQ',  82000, '2024-09-03'],
        ['NX-1026', 'iivanov',   'Ivan Ivanov',      'ivan.ivanov@nexus-corp.test',      'employee', $secId,  9,          'Security Engineer',            '+1 (415) 555-0126', 'San Francisco HQ', 134000, '2022-10-17'],
        ['NX-1027', 'awalsh',    'Aoife Walsh',      'aoife.walsh@nexus-corp.test',      'employee', $secId,  9,          'IT Support Specialist',        '+1 (415) 555-0127', 'San Francisco HQ',  84000, '2024-04-11'],
        ['NX-1028', 'tyamamoto', 'Taro Yamamoto',    'taro.yamamoto@nexus-corp.test',    'employee', $engId,  $managerId, 'Software Engineer I',          '+1 (415) 555-0128', 'San Francisco HQ', 104000, '2024-10-01'],
        ['NX-1029', 'eadeyemi',  'Esther Adeyemi',   'esther.adeyemi@nexus-corp.test',   'employee', $engId,  $managerId, 'QA Engineer',                  '+1 (415) 555-0129', 'Remote',            99000, '2024-11-12'],
    ];
    foreach ($staff as [$code, $un, $nm, $em, $rl, $dp, $mg, $jt, $ph, $loc, $sal, $hd]) {
        $insUser->execute([$code, $un, $nm, $em, $extraPw, $rl, $dp, $mg, $jt, $ph, $loc, '', '', $sal, $hd, 'active']);
    }

    $insLeave = $pdo->prepare("INSERT INTO leave_requests(user_id,leave_type,start_date,end_date,days,reason,status,reviewed_by,review_note) VALUES(?,?,?,?,?,?,?,?,?)");
    $insLeave->execute([$emp1Id, 'Annual',   '2026-12-18', '2026-12-22', 3, 'Year-end family travel', 'pending', null, '']);
    $insLeave->execute([$emp2Id, 'Sick',     '2026-12-10', '2026-12-11', 2, 'Dental procedure and recovery', 'pending', null, '']);
    $insLeave->execute([$emp1Id, 'Personal', '2026-10-14', '2026-10-15', 2, 'Home relocation', 'approved', $managerId, 'Approved; sprint handoff covered.']);
    $insLeave->execute([$emp2Id, 'Annual',   '2026-09-02', '2026-09-04', 3, 'Autumn break', 'approved', $managerId, 'Approved.']);
    $insLeave->execute([10, 'Annual', '2026-12-23', '2026-12-31', 7, 'Winter holidays with family', 'pending', null, '']);
    $insLeave->execute([13, 'Sick', '2026-11-28', '2026-11-28', 1, 'Migraine', 'approved', 5, 'Get well soon.']);

    $insPay = $pdo->prepare("INSERT INTO payroll_records(user_id,pay_period,base_pay,bonus,tax_deduction,net_pay,status) VALUES(?,?,?,0,?,?,?)");
    foreach ($pdo->query("SELECT id, salary FROM users")->fetchAll() as $pu) {
        $base = round($pu['salary'] / 12, 2);
        $tax  = round($base * 0.24, 2);
        $net  = round($base - $tax, 2);
        $insPay->execute([$pu['id'], 'November 2026', $base, $tax, $net, 'processed']);
    }

    $insNotif = $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read) VALUES(?,?,?,?,?)");
    $insNotif->execute([$emp1Id,    'leave',   'Leave Request Submitted', 'Your Annual leave request for Dec 18-22 is awaiting manager review.', 0]);
    $insNotif->execute([$emp2Id,    'leave',   'Leave Request Submitted', 'Your Sick leave request for Dec 10-11 is awaiting manager review.', 0]);
    $insNotif->execute([$managerId, 'team',    '2 Pending Team Leave Requests', 'Jordan Taylor and Priya Nair have pending leave approvals.', 0]);
    $insNotif->execute([$adminId,   'payroll', 'November Payroll Cycle Completed', 'All corporate payroll disbursements have been processed.', 1]);
    $insNotif->execute([$emp1Id,    'system',  'Welcome to the new Nexus Portal', 'Self-service leave, payslips, and directory are now live. Update your profile to get started.', 0]);

    $insAnn = $pdo->prepare("INSERT INTO announcements(title,body,author,pinned) VALUES(?,?,?,?)");
    $insAnn->execute(['Q4 All-Hands — December 15', 'Join the company all-hands in the Floor 6 auditorium and on the livestream at 10:00 AM PT. Q4 results, 2027 roadmap, and the annual service awards.', 'Claire Bennett, People & Operations', 1]);
    $insAnn->execute(['Open Enrollment closes Dec 12', 'Benefits open enrollment ends Friday. Review your medical, dental, and 401(k) elections in the Benefits section before the deadline.', 'People & Operations', 1]);
    $insAnn->execute(['Holiday office closure', 'All offices will be closed December 25 through January 1. On-call rotation for Platform Engineering remains in effect.', 'People & Operations', 0]);
    $insAnn->execute(['New SSO rollout', 'Corporate SSO is now enforced for all staff. If you have trouble signing in, contact Security & IT.', 'Grace Okoro, Security & IT', 0]);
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

/*
 * Role check used by the management modules. The second argument is the
 * access rule evaluated for the current request.
 */
function rbac_gate(array $secureRoles, callable $accessCheck, string $actionLabel, bool $isApi = false): array {
    $u = require_login($isApi);
    if (!(bool)$accessCheck($u)) {
        audit_log($actionLabel . '_DENIED', 'denied', "Denied role '{$u['role']}'");
        if ($isApi) {
            json_response(['error' => 'Forbidden: insufficient role privileges', 'code' => 403], 403);
        }
        page_403('Access restricted. Your role does not permit this operation.');
        exit;
    }
    audit_log($actionLabel, 'allowed', "Permitted role '{$u['role']}'");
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
