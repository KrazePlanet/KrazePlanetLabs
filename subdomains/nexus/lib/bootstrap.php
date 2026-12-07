<?php
/*
 * Nexus Corporate Portal
 * Small internal staff portal: employee self-service + an admin console.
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
            $pdo->exec("DROP TABLE IF EXISTS `users`");
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            employee_code VARCHAR(20) NOT NULL UNIQUE,
            username VARCHAR(60) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin','employee') NOT NULL DEFAULT 'employee',
            department VARCHAR(80) NOT NULL DEFAULT 'General',
            job_title VARCHAR(100) NOT NULL DEFAULT 'Associate',
            phone VARCHAR(30) NOT NULL DEFAULT '',
            location VARCHAR(100) NOT NULL DEFAULT 'San Francisco HQ',
            salary INT NOT NULL DEFAULT 85000,
            hire_date DATE NOT NULL DEFAULT '2024-01-15',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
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
    $ins = $pdo->prepare(
        "INSERT INTO users(employee_code,username,name,email,password_hash,role,department,job_title,phone,location,salary,hire_date)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?)"
    );

    // One administrator (HR). Credentials are not published to staff.
    $ins->execute(['NX-1001', 'cbennett', 'Claire Bennett', 'claire.bennett@nexus-corp.test', password_hash('Nexus@Admin2026', PASSWORD_DEFAULT), 'admin', 'People & Operations', 'VP of People & Portal Administrator', '+1 (415) 555-0101', 'San Francisco HQ', 192000, '2021-03-10']);

    // Fictional staff roster — 555 phone numbers, .test emails.
    $pw = password_hash('Nexus@Emp2026', PASSWORD_DEFAULT);
    $staff = [
        ['NX-1002', 'jtaylor',   'Jordan Taylor',   'jordan.taylor@nexus-corp.test',   'Engineering',        'Senior Software Engineer', '+1 (415) 555-0102', 'San Francisco HQ', 138000, '2023-06-05'],
        ['NX-1003', 'pnair',     'Priya Nair',      'priya.nair@nexus-corp.test',      'Engineering',        'Product Engineer',         '+1 (512) 555-0103', 'Austin Remote',    121000, '2024-02-12'],
        ['NX-1004', 'kchen',     'Kevin Chen',      'kevin.chen@nexus-corp.test',      'Engineering',        'Site Reliability Engineer','+1 (206) 555-0104', 'Seattle Remote',   132000, '2023-03-20'],
        ['NX-1005', 'mgarcia',   'Maya Garcia',     'maya.garcia@nexus-corp.test',     'Product & Design',   'Senior UX Designer',       '+1 (312) 555-0105', 'Chicago Remote',   112000, '2023-11-01'],
        ['NX-1006', 'tbaker',    'Thomas Baker',    'thomas.baker@nexus-corp.test',    'Product & Design',   'Product Manager',          '+1 (212) 555-0106', 'New York Office',  124000, '2024-03-18'],
        ['NX-1007', 'lwright',   'Liam Wright',     'liam.wright@nexus-corp.test',     'Finance',            'Payroll Analyst',          '+1 (415) 555-0107', 'San Francisco HQ',  96000, '2024-05-15'],
        ['NX-1008', 'fdubois',   'Fatima Dubois',   'fatima.dubois@nexus-corp.test',   'Finance',            'Accountant',               '+1 (415) 555-0108', 'San Francisco HQ',  94000, '2023-10-07'],
        ['NX-1009', 'cmoreau',   'Camille Moreau',  'camille.moreau@nexus-corp.test',  'Sales',              'Account Executive',        '+1 (646) 555-0109', 'New York Office',  104000, '2023-09-11'],
        ['NX-1010', 'jokafor',   'James Okafor',    'james.okafor@nexus-corp.test',    'Sales',              'Enterprise Account Exec',  '+1 (646) 555-0110', 'New York Office',  116000, '2022-12-05'],
        ['NX-1011', 'akim',      'Aria Kim',        'aria.kim@nexus-corp.test',        'People & Operations','HR Generalist',            '+1 (415) 555-0111', 'San Francisco HQ',  89000, '2024-07-08'],
        ['NX-1012', 'iivanov',   'Ivan Ivanov',     'ivan.ivanov@nexus-corp.test',     'Security & IT',      'Security Engineer',        '+1 (415) 555-0112', 'San Francisco HQ', 134000, '2022-10-17'],
    ];
    foreach ($staff as $s) {
        $ins->execute([$s[0], $s[1], $s[2], $s[3], $pw, 'employee', $s[4], $s[5], $s[6], $s[7], $s[8], $s[9]]);
    }
}

/* ── HELPERS & AUTHENTICATION ─────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['nx_flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['nx_uid'])) {
        $st = db()->prepare("SELECT * FROM users WHERE id=?");
        $st->execute([$_SESSION['nx_uid']]);
        $row = $st->fetch();
        if ($row && $row['status'] === 'active') {
            $u = $row;
        }
    }
    return $u;
}

function is_admin(?array $u = null): bool {
    $u ??= user();
    return $u !== null && $u['role'] === 'admin';
}

function require_login(): array {
    $u = user();
    if (!$u) {
        $_SESSION['nx_after'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Please sign in to access the Nexus Portal.');
        redirect('login');
    }
    return $u;
}

/*
 * Correct role guard for admin-only pages. (Note: not every admin
 * page actually calls this — see the Admin Console.)
 */
function require_admin(): array {
    $u = require_login();
    if (!is_admin($u)) {
        page_403('This area is restricted to administrators.');
        exit;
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

function verify_csrf(): void {
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    if (!is_string($provided) || !hash_equals(csrf_token(), $provided)) {
        http_response_code(400);
        flash('error', 'Your session expired. Please submit the form again.');
        redirect('login');
    }
}

db();
