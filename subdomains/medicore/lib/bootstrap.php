<?php
/*
 * MediCore — Clinical Console
 * A healthcare practice-management / EHR staff console with granular,
 * per-staff role permissions. Each staff account carries an individual set of
 * capability permissions (Patient records, Appointments, Prescriptions, Lab
 * results, Billing, Remittances, Staff, Permissions, ...), modelled on a real
 * EHR "role permissions" screen.
 */
const LEGACY_BASE = '/subdomains/medicore';
const DB_NAME     = 'medicore_ehr';
const BRAND_NAME  = 'MediCore';

(function () {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'medicore.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($p === LEGACY_BASE || str_starts_with($p, LEGACY_BASE . '/'))) {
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
session_name('mc_session');
session_start();

/* ── PERMISSION CATALOG ───────────────────────────────────────
 * The granular permissions a staff account can hold, grouped exactly like the
 * practice's "Role permissions" screen. key => [label, group].
 */
const MC_PERMS = [
    'patients'            => ['Patient records',                'Clinical'],
    'appointments'        => ['Appointments & scheduling',      'Clinical'],
    'prescriptions'       => ['Prescriptions & medications',    'Clinical'],
    'lab_results'         => ['Lab results',                    'Clinical'],
    'imaging'             => ['Imaging & radiology',            'Clinical'],
    'clinical_notes'      => ['Clinical notes',                 'Clinical'],
    'messages'            => ['Patient messages',               'Front office'],
    'reports'             => ['Reports & analytics',            'Front office'],
    'billing'             => ['Billing & claims',               'Billing'],
    'view_payments'       => ['View remittances & payouts',     'Billing'],
    'view_insurance'      => ['Insurance & eligibility',        'Billing'],
    'manage_integrations' => ['Manage integrations',            'Administration'],
    'manage_staff'        => ['Add and remove staff',           'Administration'],
    'edit_permissions'    => ['Edit staff permissions',         'Administration'],
    'manage_settings'     => ['Manage practice settings',       'Administration'],
    'manage_locations'    => ['Manage locations',               'Administration'],
    'view_audit'          => ['View audit log',                 'Administration'],
];

function mc_perm_keys(): array { return array_keys(MC_PERMS); }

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
    $pdo->query("SELECT GET_LOCK('medicore_seed', 20)")->fetchAll();
    try {
        if ($reset) {
            foreach (['patients', 'appointments', 'prescriptions', 'lab_results', 'imaging', 'claims', 'payments', 'integrations', 'practice_config', 'staff'] as $t) {
                $pdo->exec("DROP TABLE IF EXISTS `$t`");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS staff (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            is_admin TINYINT(1) NOT NULL DEFAULT 0,
            permissions TEXT NOT NULL,
            job_title VARCHAR(100) NOT NULL DEFAULT 'Staff',
            last_login_at DATETIME NULL,
            status ENUM('active','suspended') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS patients (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mrn VARCHAR(16) NOT NULL,
            name VARCHAR(100) NOT NULL,
            dob DATE NOT NULL,
            sex ENUM('F','M','X') NOT NULL DEFAULT 'X',
            phone VARCHAR(30) NOT NULL DEFAULT '',
            email VARCHAR(190) NOT NULL DEFAULT '',
            address VARCHAR(160) NOT NULL DEFAULT '',
            city VARCHAR(80) NOT NULL DEFAULT '',
            region VARCHAR(80) NOT NULL DEFAULT '',
            insurer VARCHAR(90) NOT NULL DEFAULT '',
            member_id VARCHAR(40) NOT NULL DEFAULT '',
            primary_provider VARCHAR(100) NOT NULL DEFAULT ''
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mrn VARCHAR(16) NOT NULL,
            patient_name VARCHAR(100) NOT NULL,
            provider VARCHAR(100) NOT NULL,
            department VARCHAR(80) NOT NULL,
            scheduled_at DATETIME NOT NULL,
            reason VARCHAR(160) NOT NULL DEFAULT '',
            status ENUM('scheduled','checked_in','completed','cancelled') NOT NULL DEFAULT 'scheduled'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS prescriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mrn VARCHAR(16) NOT NULL,
            patient_name VARCHAR(100) NOT NULL,
            drug VARCHAR(120) NOT NULL,
            dosage VARCHAR(60) NOT NULL,
            sig VARCHAR(160) NOT NULL DEFAULT '',
            prescriber VARCHAR(100) NOT NULL,
            written_at DATE NOT NULL,
            status ENUM('active','completed','discontinued') NOT NULL DEFAULT 'active'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS lab_results (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mrn VARCHAR(16) NOT NULL,
            patient_name VARCHAR(100) NOT NULL,
            panel VARCHAR(120) NOT NULL,
            result VARCHAR(120) NOT NULL,
            flag ENUM('normal','high','low','critical') NOT NULL DEFAULT 'normal',
            collected_at DATE NOT NULL,
            status ENUM('final','preliminary') NOT NULL DEFAULT 'final'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS imaging (
            id INT AUTO_INCREMENT PRIMARY KEY,
            mrn VARCHAR(16) NOT NULL,
            patient_name VARCHAR(100) NOT NULL,
            study VARCHAR(140) NOT NULL,
            modality VARCHAR(20) NOT NULL,
            findings VARCHAR(220) NOT NULL DEFAULT '',
            performed_at DATE NOT NULL,
            status ENUM('final','pending') NOT NULL DEFAULT 'final'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS claims (
            id INT AUTO_INCREMENT PRIMARY KEY,
            claim_no VARCHAR(20) NOT NULL,
            patient_name VARCHAR(100) NOT NULL,
            payer VARCHAR(90) NOT NULL,
            service_date DATE NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            status ENUM('paid','submitted','denied','pending') NOT NULL DEFAULT 'submitted'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            payout_date DATE NOT NULL,
            gross DECIMAL(10,2) NOT NULL,
            adjustments DECIMAL(10,2) NOT NULL,
            net DECIMAL(10,2) NOT NULL,
            status ENUM('deposited','in_transit') NOT NULL DEFAULT 'deposited',
            payer VARCHAR(90) NOT NULL,
            bank_name VARCHAR(80) NOT NULL,
            bank_last4 VARCHAR(4) NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS integrations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            vendor VARCHAR(100) NOT NULL,
            scope VARCHAR(180) NOT NULL DEFAULT '',
            monthly_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
            status ENUM('connected','available') NOT NULL DEFAULT 'available'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS practice_config (
            config_key VARCHAR(64) PRIMARY KEY,
            config_value VARCHAR(255) NOT NULL
        )");

        if ((int)$pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn() === 0) {
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('medicore_seed')")->fetchAll();
    }
}

function seed(PDO $pdo): void {
    $ins = $pdo->prepare(
        "INSERT INTO staff(name,email,username,password_hash,is_admin,permissions,job_title,last_login_at,status)
         VALUES(?,?,?,?,?,?,?,?, 'active')"
    );
    $pwAdmin = password_hash('MediCore@Admin2026', PASSWORD_DEFAULT);
    $pwStaff = password_hash('MediCore@Staff2026', PASSWORD_DEFAULT);
    $j = fn(array $p) => json_encode($p);

    // Practice administrator — holds every permission.
    $ins->execute(['Priya Raman', 'priya.raman@medicore-clinic.test', 'praman', $pwAdmin, 1, $j(mc_perm_keys()), 'Practice Administrator', '2026-12-07 08:41:00']);

    // Staff with limited, granular permission sets (NO patient records, labs,
    // imaging, billing, payments, staff or permissions).
    $ins->execute(['Marcus Bell', 'marcus.bell@medicore-clinic.test', 'mbell', $pwStaff, 0,
        $j(['appointments', 'messages']), 'Front Desk Coordinator', '2026-12-07 14:12:00']);
    $ins->execute(['Dr. Elena Sokolova', 'elena.sokolova@medicore-clinic.test', 'esokolova', $pwStaff, 0,
        $j(['patients', 'appointments', 'prescriptions', 'lab_results', 'imaging', 'clinical_notes', 'messages']), 'Attending Physician', '2026-12-07 09:58:00']);
    $ins->execute(['Grace Oduya', 'grace.oduya@medicore-clinic.test', 'goduya', $pwStaff, 0,
        $j(['billing', 'view_insurance', 'reports']), 'Billing Specialist', '2026-12-06 16:30:00']);

    // Patients (PHI — the most sensitive records).
    $pat = $pdo->prepare("INSERT INTO patients(mrn,name,dob,sex,phone,email,address,city,region,insurer,member_id,primary_provider) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)");
    foreach ([
        ['MRN-20471', 'Amelia Fletcher',  '1986-03-14', 'F', '+1 (415) 555-0142', 'amelia.fletcher@example.test', '1180 Cortland Ave',    'San Francisco', 'CA', 'Blue Shield PPO',    'BSC-4471902', 'Dr. Elena Sokolova'],
        ['MRN-20472', 'Noah Beckett',     '1979-11-02', 'M', '+1 (503) 555-0188', 'noah.beckett@example.test',    '4420 SE Hawthorne Blvd','Portland',     'OR', 'Aetna Choice',       'AET-6650231', 'Dr. Elena Sokolova'],
        ['MRN-20473', 'Priya Varma',      '1994-07-29', 'F', '+1 (212) 555-0119', 'priya.varma@example.test',     '77 Grand St, Apt 5B',  'New York',      'NY', 'UnitedHealthcare',   'UHC-9012845', 'Dr. Omar Haddad'],
        ['MRN-20474', 'Luca Moretti',     '1963-01-19', 'M', '+1 (312) 555-0171', 'luca.moretti@example.test',    '905 N Damen Ave',      'Chicago',       'IL', 'Cigna Open Access',  'CIG-3388120', 'Dr. Omar Haddad'],
        ['MRN-20475', 'Sofia Haddad',     '2001-09-06', 'F', '+1 (617) 555-0160', 'sofia.haddad@example.test',    '33 Beacon St',         'Boston',        'MA', 'Harvard Pilgrim',    'HPH-5521477', 'Dr. Elena Sokolova'],
        ['MRN-20476', 'Diego Navarro',    '1972-05-23', 'M', '+1 (305) 555-0133', 'diego.navarro@example.test',   '210 Collins Ave',      'Miami',         'FL', 'Florida Blue',       'FLB-7740998', 'Dr. Omar Haddad'],
        ['MRN-20477', 'Hannah Kowalski',  '1990-12-11', 'F', '+1 (206) 555-0124', 'hannah.kowalski@example.test', '512 Pine St',          'Seattle',       'WA', 'Premera Blue Cross', 'PBC-2219863', 'Dr. Elena Sokolova'],
        ['MRN-20478', 'Ethan Brooks',     '1958-08-30', 'M', '+1 (512) 555-0107', 'ethan.brooks@example.test',    '1601 Barton Springs', 'Austin',        'TX', 'Medicare Part B',    'MED-1A4477C', 'Dr. Omar Haddad'],
    ] as $r) { $pat->execute($r); }

    // Appointments.
    $ap = $pdo->prepare("INSERT INTO appointments(mrn,patient_name,provider,department,scheduled_at,reason,status) VALUES(?,?,?,?,?,?,?)");
    foreach ([
        ['MRN-20471', 'Amelia Fletcher', 'Dr. Elena Sokolova', 'Internal Medicine', '2026-12-08 09:00:00', 'Follow-up — hypertension', 'checked_in'],
        ['MRN-20475', 'Sofia Haddad',    'Dr. Elena Sokolova', 'Internal Medicine', '2026-12-08 09:30:00', 'Annual physical',          'scheduled'],
        ['MRN-20473', 'Priya Varma',     'Dr. Omar Haddad',    'Cardiology',        '2026-12-08 10:15:00', 'Palpitations — eval',      'scheduled'],
        ['MRN-20472', 'Noah Beckett',    'Dr. Elena Sokolova', 'Internal Medicine', '2026-12-08 11:00:00', 'Lab review',               'scheduled'],
        ['MRN-20478', 'Ethan Brooks',    'Dr. Omar Haddad',    'Cardiology',        '2026-12-07 14:30:00', 'Post-op check',            'completed'],
        ['MRN-20474', 'Luca Moretti',    'Dr. Omar Haddad',    'Cardiology',        '2026-12-07 15:15:00', 'Chest pain — follow-up',   'completed'],
        ['MRN-20476', 'Diego Navarro',   'Dr. Omar Haddad',    'Cardiology',        '2026-12-09 08:45:00', 'Echocardiogram review',    'scheduled'],
        ['MRN-20477', 'Hannah Kowalski', 'Dr. Elena Sokolova', 'Internal Medicine', '2026-12-09 10:00:00', 'Medication refill',        'scheduled'],
    ] as $r) { $ap->execute($r); }

    // Prescriptions (clinical, sensitive).
    $rx = $pdo->prepare("INSERT INTO prescriptions(mrn,patient_name,drug,dosage,sig,prescriber,written_at,status) VALUES(?,?,?,?,?,?,?,?)");
    foreach ([
        ['MRN-20471', 'Amelia Fletcher', 'Lisinopril',       '10 mg',  'Take 1 tablet by mouth once daily',           'Dr. Elena Sokolova', '2026-11-20', 'active'],
        ['MRN-20474', 'Luca Moretti',    'Atorvastatin',     '40 mg',  'Take 1 tablet by mouth at bedtime',           'Dr. Omar Haddad',    '2026-11-28', 'active'],
        ['MRN-20473', 'Priya Varma',     'Sertraline',       '50 mg',  'Take 1 tablet by mouth each morning',         'Dr. Omar Haddad',    '2026-12-01', 'active'],
        ['MRN-20478', 'Ethan Brooks',    'Metoprolol succ.', '25 mg',  'Take 1 tablet by mouth once daily',           'Dr. Omar Haddad',    '2026-12-02', 'active'],
        ['MRN-20477', 'Hannah Kowalski', 'Levothyroxine',    '75 mcg', 'Take 1 tablet by mouth daily, empty stomach', 'Dr. Elena Sokolova', '2026-11-15', 'active'],
        ['MRN-20472', 'Noah Beckett',    'Amoxicillin',      '500 mg', 'Take 1 capsule three times daily x10 days',   'Dr. Elena Sokolova', '2026-11-30', 'completed'],
    ] as $r) { $rx->execute($r); }

    // Lab results (clinical, sensitive).
    $lab = $pdo->prepare("INSERT INTO lab_results(mrn,patient_name,panel,result,flag,collected_at,status) VALUES(?,?,?,?,?,?,?)");
    foreach ([
        ['MRN-20471', 'Amelia Fletcher', 'Lipid Panel',           'LDL 162 mg/dL',   'high',     '2026-11-18', 'final'],
        ['MRN-20474', 'Luca Moretti',    'Troponin I',            '0.02 ng/mL',      'normal',   '2026-12-07', 'final'],
        ['MRN-20473', 'Priya Varma',     'TSH',                   '5.9 mIU/L',       'high',     '2026-12-01', 'final'],
        ['MRN-20478', 'Ethan Brooks',    'Basic Metabolic Panel', 'K+ 5.8 mmol/L',   'critical', '2026-12-06', 'final'],
        ['MRN-20475', 'Sofia Haddad',    'CBC w/ Differential',   'WBC 3.1 x10^9/L', 'low',      '2026-12-05', 'final'],
        ['MRN-20477', 'Hannah Kowalski', 'HbA1c',                 '6.4 %',           'high',     '2026-11-14', 'final'],
        ['MRN-20472', 'Noah Beckett',    'Vitamin D, 25-OH',      '28 ng/mL',        'normal',   '2026-11-29', 'final'],
    ] as $r) { $lab->execute($r); }

    // Imaging / radiology (clinical, sensitive).
    $img = $pdo->prepare("INSERT INTO imaging(mrn,patient_name,study,modality,findings,performed_at,status) VALUES(?,?,?,?,?,?,?)");
    foreach ([
        ['MRN-20474', 'Luca Moretti',   'Chest, 2 views',          'X-Ray', 'No acute cardiopulmonary process. Stable cardiomegaly.',     '2026-12-07', 'final'],
        ['MRN-20476', 'Diego Navarro',  'Transthoracic Echo',      'US',    'EF 45%. Mild LV systolic dysfunction. Trace MR.',           '2026-12-06', 'final'],
        ['MRN-20478', 'Ethan Brooks',   'Coronary CT Angiography', 'CT',    'Moderate stenosis mid-LAD (~50-60%). No high-risk plaque.', '2026-12-05', 'final'],
        ['MRN-20473', 'Priya Varma',    'Thyroid Ultrasound',      'US',    '1.2 cm hypoechoic nodule, right lobe. TI-RADS 3.',          '2026-12-02', 'final'],
        ['MRN-20471', 'Amelia Fletcher','Renal Ultrasound',        'US',    'Pending radiologist review.',                               '2026-12-08', 'pending'],
    ] as $r) { $img->execute($r); }

    // Claims (billing).
    $cl = $pdo->prepare("INSERT INTO claims(claim_no,patient_name,payer,service_date,amount,status) VALUES(?,?,?,?,?,?)");
    foreach ([
        ['CLM-50231', 'Ethan Brooks',    'Medicare Part B',    '2026-12-07', 1420.00, 'submitted'],
        ['CLM-50230', 'Luca Moretti',    'Cigna Open Access',  '2026-12-07',  685.00, 'submitted'],
        ['CLM-50229', 'Amelia Fletcher', 'Blue Shield PPO',    '2026-12-05',  240.00, 'paid'],
        ['CLM-50228', 'Priya Varma',     'UnitedHealthcare',   '2026-12-01',  510.00, 'denied'],
        ['CLM-50227', 'Hannah Kowalski', 'Premera Blue Cross', '2026-11-28',  180.00, 'paid'],
        ['CLM-50226', 'Noah Beckett',    'Aetna Choice',       '2026-11-30',  320.00, 'pending'],
    ] as $r) { $cl->execute($r); }

    // Remittances / payouts (financial — the sensitive one; practice bank acct).
    $pay = $pdo->prepare("INSERT INTO payments(payout_date,gross,adjustments,net,status,payer,bank_name,bank_last4) VALUES(?,?,?,?,?,?,?,?)");
    foreach ([
        ['2026-12-05', 18460.20, 2214.80, 16245.40, 'deposited',  'Blue Shield PPO',   'Mercantile Bank', '6627'],
        ['2026-11-28', 22110.00, 3016.55, 19093.45, 'deposited',  'Medicare Part B',   'Mercantile Bank', '6627'],
        ['2026-11-21', 15964.40, 1880.10, 14084.30, 'deposited',  'UnitedHealthcare',  'Mercantile Bank', '6627'],
        ['2026-11-14', 29047.75, 4120.24, 24927.51, 'deposited',  'Aetna Choice',      'Mercantile Bank', '6627'],
        ['2026-12-06',  9680.00, 1107.07,  8572.93, 'in_transit', 'Cigna Open Access', 'Mercantile Bank', '6627'],
    ] as $r) { $pay->execute($r); }

    // Integrations (connected + available).
    $intg = $pdo->prepare("INSERT INTO integrations(name,vendor,scope,monthly_charge,status) VALUES(?,?,?,?,?)");
    foreach ([
        ['LabLink Interface',        'Quest Diagnostics', 'read_patients, write_lab_results',          0.00,   'connected'],
        ['RxConnect e-Prescribe',    'Surescripts',       'read_patients, write_prescriptions',        89.00,  'connected'],
        ['ClaimStream Clearinghouse','Waystar',           'read_claims, write_claims, read_payments',  149.00, 'connected'],
        ['PatientReach SMS',         'Twilio Health',     'read_appointments, send_messages',          39.00,  'available'],
        ['InsightMD Analytics',      'Northwind Health',  'read_reports, read_claims',                 59.00,  'available'],
    ] as $r) { $intg->execute($r); }

    $cfg = $pdo->prepare("INSERT INTO practice_config(config_key, config_value) VALUES(?, ?)");
    foreach ([
        ['practice_name', 'MediCore Clinic'],
        ['legal_name',    'MediCore Medical Group, PC'],
        ['npi',           '1659472013'],
        ['tax_id',        '47-8820194'],
        ['plan',          'Practice Pro'],
        ['plan_price',    '399.00'],
        ['currency',      'USD'],
        ['billing_email', 'billing@medicore-clinic.test'],
        ['card_brand',    'Visa'],
        ['card_last4',    '4242'],
        ['domain',        'medicore-clinic.test'],
        ['support_email', 'support@medicore-clinic.test'],
    ] as [$k, $v]) {
        $cfg->execute([$k, $v]);
    }
}

/* ── HELPERS & AUTHENTICATION ─────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['mc_flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function money($n): string { return '$' . number_format((float)$n, 2); }

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['mc_uid'])) {
        $st = db()->prepare("SELECT * FROM staff WHERE id=?");
        $st->execute([$_SESSION['mc_uid']]);
        $row = $st->fetch();
        if ($row && $row['status'] === 'active') {
            $u = $row;
        }
    }
    return $u;
}

/* The permissions a staff account effectively holds. Admin = everything. */
function staff_perms(array $u): array {
    if ((int)$u['is_admin'] === 1) return mc_perm_keys();
    $p = json_decode((string)($u['permissions'] ?? '[]'), true);
    return is_array($p) ? array_values(array_intersect(mc_perm_keys(), $p)) : [];
}
function has_perm(array $u, string $key): bool {
    return (int)$u['is_admin'] === 1 || in_array($key, staff_perms($u), true);
}
function is_admin(?array $u = null): bool { $u ??= user(); return $u !== null && (int)$u['is_admin'] === 1; }

function require_login(): array {
    $u = user();
    if (!$u) {
        $_SESSION['mc_after'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Please sign in to the MediCore console.');
        redirect('login');
    }
    return $u;
}

/*
 * Correct permission guard, for reference. The intended model is that every
 * console function requires the matching permission from the catalog above
 * (e.g. /patients needs patients, /permissions needs edit_permissions).
 * NOTE: the page handlers do NOT call this — they only require a logged-in
 * staff account, so any staffer can reach any function.
 */
function require_perm(string $key): array {
    $u = require_login();
    if (!has_perm($u, $key)) {
        $label = MC_PERMS[$key][0] ?? $key;
        page_403('This section requires the "' . $label . '" permission.');
        exit;
    }
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['mc_csrf'])) {
        $_SESSION['mc_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['mc_csrf'];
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
