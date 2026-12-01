<?php
/*
 * MediCore Health Systems — Clinical & Patient Care Platform
 * Core Configuration, Database Schema, Seed Data, and Authorization Layer
 */
const LEGACY_BASE = '/subdomains/medicore';
const DB_NAME     = 'medicore_portal';
const HOSPITAL    = 'MediCore Health Systems';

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

/* ── REFERENCE CLINICAL CATALOGS ──────────────────────────── */
const DOCTORS = [
    ['sharma', 'Dr. R. Sharma', 'General Medicine',         'MBBS, MD (Internal Medicine)', 22, 'Mon – Sat, 10:00 AM – 02:00 PM'],
    ['iyer',   'Dr. A. Iyer',   'Endocrinology',            'MBBS, MD, DM (Endocrinology)', 14, 'Mon, Wed, Fri, 11:00 AM – 04:00 PM'],
    ['rao',    'Dr. V. Rao',    'Cardiology',               'MBBS, MD, DM (Cardiology)',    18, 'Tue, Thu, Sat, 09:00 AM – 01:00 PM'],
    ['menon',  'Dr. K. Menon',  'Orthopaedics',             'MBBS, MS (Orthopaedics)',      12, 'Tue – Sat, 10:00 AM – 02:00 PM'],
    ['khan',   'Dr. S. Khan',   'Pathology & Lab Medicine', 'MBBS, MD (Pathology)',         15, 'Mon – Sat, 08:00 AM – 05:00 PM'],
];
const PATHOLOGIST = 'khan';

const TESTS = [
    'cbc'   => ['Complete Blood Count (CBC)',    450,  'EDTA whole blood', 'No fasting required', 'Same day (4–6 hrs)'],
    'lipid' => ['Lipid Profile',                 650,  'Serum (fasting)',  '10–12 hr overnight fast', 'Same day (6 hrs)'],
    'tft'   => ['Thyroid Profile (T3, T4, TSH)', 550,  'Serum',            'Morning sample preferred', 'Same day (6–8 hrs)'],
    'hba1c' => ['HbA1c (Glycated Haemoglobin)',  500,  'EDTA whole blood', 'No fasting required', 'Same day (4–6 hrs)'],
    'lft'   => ['Liver Function Test (LFT)',     800,  'Serum',            '8–10 hr fast advised', 'Same day (6 hrs)'],
    'vitd'  => ['Vitamin D (25-Hydroxy)',        1200, 'Serum',            'No fasting required', 'Next business day'],
];

const PACKAGES = [
    ['Essential Health Check',     1499, ['cbc', 'lipid', 'hba1c'],                      'Baseline metabolic and haematology screening for routine preventive review.'],
    ['Comprehensive Health Check', 3499, ['cbc', 'lipid', 'hba1c', 'tft', 'lft', 'vitd'], 'Complete biochemical, endocrine, hepatic, and micronutrient diagnostic panel.'],
    ['Thyroid & Vitamin Panel',    1599, ['tft', 'vitd'],                                 'Focused endocrine and vitamin D evaluation for fatigue and metabolic follow-up.'],
    ['Senior Care Metabolic Panel', 3999, ['cbc', 'lipid', 'hba1c', 'lft', 'vitd'],       'Structured cardio-metabolic and organ function assessment for older adults.'],
];

const SEED_DEPARTMENTS = [
    [
        'general-medicine',
        'General Medicine',
        'Primary adult care, acute illness evaluation, preventive health assessments, and chronic disease coordination.',
        'Preventive screenings, hypertension & fever clinics, immunization, chronic care referrals',
        'Mon – Sat, 09:00 AM – 05:00 PM',
        'Outpatient Wing A, Level 1',
    ],
    [
        'cardiology',
        'Cardiology',
        'Non-invasive cardiovascular evaluation, lipid disorders, hypertension titration, and arrhythmia follow-up.',
        '12-lead ECG, echocardiography, ambulatory BP monitoring, lipid & cardiac risk clinic',
        'Mon – Sat, 09:00 AM – 04:00 PM',
        'Cardiac Care Block, Level 2',
    ],
    [
        'endocrinology',
        'Endocrinology',
        'Comprehensive management of diabetes mellitus, thyroid disorders, bone metabolism, and endocrine conditions.',
        'Glycaemic control clinics, thyroid evaluation, osteoporosis & vitamin D management',
        'Mon, Wed, Fri, 10:00 AM – 05:00 PM',
        'Outpatient Wing B, Level 2',
    ],
    [
        'orthopaedics',
        'Orthopaedics',
        'Musculoskeletal consultations, joint preservation, sports injury care, and post-operative rehabilitation.',
        'Joint & spine clinics, fracture follow-up, musculoskeletal physiotherapy planning',
        'Tue – Sat, 10:00 AM – 04:00 PM',
        'Surgical & Ortho Wing, Level 1',
    ],
    [
        'pathology',
        'Pathology & Lab Medicine',
        'Centralized clinical biochemistry, haematology, endocrinology assays, and outpatient phlebotomy.',
        'Walk-in phlebotomy, home sample collection, verified electronic lab reporting',
        'Mon – Sat, 07:00 AM – 06:00 PM',
        'Diagnostic Centre, Ground Floor',
    ],
    [
        'preventive-care',
        'Preventive & Family Care',
        'Structured annual wellness checkups, adult vaccination clinics, and continuity of family health records.',
        'Annual health panels, adult immunizations, pre-employment & travel medicals',
        'Mon – Sat, 08:30 AM – 04:30 PM',
        'Outpatient Wing A, Ground Floor',
    ],
];

/* ── DATABASE & SCHEMA MANAGEMENT ─────────────────────────── */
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
        ensure_schema_upgraded($pdo);
    } catch (PDOException $e) {
        if ((int)$e->getCode() !== 1049) throw $e;
        $r = new PDO($dsn, 'root', '', $opt);
        $r->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4');
        $pdo = new PDO($dsn . ';dbname=' . DB_NAME, 'root', '', $opt);
        install_schema($pdo);
    }
    return $pdo;
}

function install_schema(PDO $pdo, bool $reset = false): void {
    $pdo->query("SELECT GET_LOCK('medicore_seed', 20)")->fetchAll();
    try {
        if ($reset) {
            $tables = [
                'contact_inquiries',
                'appointment_requests',
                'diagnoses',
                'audit_logs',
                'documents',
                'clinical_notes',
                'medical_history',
                'prescriptions',
                'appointments',
                'reports',
                'departments',
                'app_settings',
                'users',
            ];
            foreach ($tables as $tbl) {
                $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient',
            department VARCHAR(80) NULL,
            qualification VARCHAR(140) NULL,
            consultation_hours VARCHAR(140) NULL,
            experience_years INT NULL,
            bio VARCHAR(500) NOT NULL DEFAULT '',
            assigned_doctor_id INT NULL,
            gender ENUM('M','F','O') NULL,
            dob DATE NULL,
            blood_group VARCHAR(5) NULL,
            allergies VARCHAR(255) NOT NULL DEFAULT 'None known',
            phone VARCHAR(20) NOT NULL DEFAULT '',
            city VARCHAR(80) NOT NULL DEFAULT '',
            address VARCHAR(255) NOT NULL DEFAULT '',
            emergency_contact VARCHAR(120) NOT NULL DEFAULT '',
            insurance_provider VARCHAR(120) NOT NULL DEFAULT '',
            policy_number VARCHAR(80) NOT NULL DEFAULT '',
            notification_prefs VARCHAR(255) NOT NULL DEFAULT 'email_reports,email_appts',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) AUTO_INCREMENT=100231");

        $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            description TEXT NOT NULL,
            services VARCHAR(500) NOT NULL DEFAULT '',
            opd_hours VARCHAR(120) NOT NULL DEFAULT 'Mon – Sat, 09:00 AM – 05:00 PM',
            location VARCHAR(120) NOT NULL DEFAULT '',
            head_doctor_id INT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS reports (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            ordered_by INT NOT NULL,
            test_code VARCHAR(20) NOT NULL,
            test_type VARCHAR(120) NOT NULL,
            sample_type VARCHAR(60) NOT NULL,
            collected_at DATETIME NOT NULL,
            reported_at DATETIME NOT NULL,
            result_summary VARCHAR(500) NOT NULL,
            result_detail TEXT NOT NULL,
            status ENUM('processing','ready','reviewed') NOT NULL DEFAULT 'ready',
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id),
            FOREIGN KEY(ordered_by) REFERENCES users(id)
        ) AUTO_INCREMENT=48211");

        $pdo->exec("CREATE TABLE IF NOT EXISTS appointments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            appointment_date DATE NOT NULL,
            appointment_time VARCHAR(10) NOT NULL,
            visit_type ENUM('In-Person','Follow-Up','Teleconsult') NOT NULL DEFAULT 'In-Person',
            department VARCHAR(80) NOT NULL DEFAULT '',
            reason VARCHAR(255) NOT NULL,
            status ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
            notes VARCHAR(255) NOT NULL DEFAULT '',
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id),
            FOREIGN KEY(doctor_id) REFERENCES users(id)
        ) AUTO_INCREMENT=7301");

        $pdo->exec("CREATE TABLE IF NOT EXISTS prescriptions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            medication VARCHAR(120) NOT NULL,
            dosage VARCHAR(60) NOT NULL,
            frequency VARCHAR(80) NOT NULL,
            duration VARCHAR(60) NOT NULL,
            instructions VARCHAR(255) NOT NULL DEFAULT '',
            prescribed_date DATE NOT NULL,
            status ENUM('active','completed','discontinued') NOT NULL DEFAULT 'active',
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id),
            FOREIGN KEY(doctor_id) REFERENCES users(id)
        ) AUTO_INCREMENT=3101");

        $pdo->exec("CREATE TABLE IF NOT EXISTS medical_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            category ENUM('condition','procedure','immunization','family') NOT NULL DEFAULT 'condition',
            title VARCHAR(150) NOT NULL,
            diagnosed_date DATE NULL,
            clinical_status ENUM('active','resolved','managed') NOT NULL DEFAULT 'active',
            notes VARCHAR(255) NOT NULL DEFAULT '',
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS diagnoses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            doctor_id INT NOT NULL,
            icd_code VARCHAR(20) NOT NULL DEFAULT '',
            title VARCHAR(180) NOT NULL,
            severity ENUM('mild','moderate','severe','chronic') NOT NULL DEFAULT 'moderate',
            clinical_status ENUM('active','managed','resolved') NOT NULL DEFAULT 'active',
            onset_date DATE NULL,
            notes VARCHAR(500) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id),
            FOREIGN KEY(doctor_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS clinical_notes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            author_id INT NOT NULL,
            note_type ENUM('Consultation','Progress','Lab Review','Follow-up') NOT NULL DEFAULT 'Consultation',
            encounter_date DATE NULL,
            vitals_bp VARCHAR(30) NOT NULL DEFAULT '',
            vitals_hr VARCHAR(20) NOT NULL DEFAULT '',
            vitals_temp VARCHAR(20) NOT NULL DEFAULT '',
            vitals_spo2 VARCHAR(20) NOT NULL DEFAULT '',
            subjective TEXT NOT NULL,
            objective TEXT NULL,
            assessment TEXT NOT NULL,
            plan TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id),
            FOREIGN KEY(author_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_id INT NOT NULL,
            author_id INT NOT NULL,
            doc_type ENUM('Discharge Summary','Imaging Report','Referral Letter','Vaccination Record') NOT NULL DEFAULT 'Referral Letter',
            title VARCHAR(160) NOT NULL,
            summary VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            issued_date DATE NOT NULL,
            INDEX(patient_id),
            FOREIGN KEY(patient_id) REFERENCES users(id),
            FOREIGN KEY(author_id) REFERENCES users(id)
        ) AUTO_INCREMENT=9001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS appointment_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            patient_name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            department VARCHAR(100) NOT NULL,
            doctor_id INT NULL,
            preferred_date DATE NOT NULL,
            preferred_slot VARCHAR(30) NOT NULL,
            reason VARCHAR(255) NOT NULL,
            status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS contact_inquiries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(30) NOT NULL DEFAULT '',
            department VARCHAR(100) NOT NULL DEFAULT 'General Inquiry',
            message TEXT NOT NULL,
            status ENUM('open','reviewed') NOT NULL DEFAULT 'open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            user_email VARCHAR(190) NOT NULL DEFAULT '',
            user_role VARCHAR(30) NOT NULL DEFAULT 'guest',
            action VARCHAR(80) NOT NULL,
            resource VARCHAR(190) NOT NULL,
            outcome ENUM('allowed','denied','info') NOT NULL DEFAULT 'allowed',
            ip_addr VARCHAR(45) NOT NULL DEFAULT '',
            details VARCHAR(255) NOT NULL DEFAULT '',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(64) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL
        )");

        if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('medicore_seed')")->fetchAll();
    }
}

/**
 * Safely upgrades an existing medicore_portal database without losing existing data.
 */
function ensure_schema_upgraded(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $cols = [];
        foreach ($pdo->query("SHOW COLUMNS FROM users")->fetchAll() as $c) {
            $cols[$c['Field']] = $c['Type'];
        }
        if (isset($cols['role']) && !str_contains($cols['role'], "'admin'")) {
            $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('patient','doctor','admin') NOT NULL DEFAULT 'patient'");
        }
        $userAdditions = [
            'assigned_doctor_id' => "ALTER TABLE users ADD COLUMN assigned_doctor_id INT NULL AFTER department",
            'qualification'      => "ALTER TABLE users ADD COLUMN qualification VARCHAR(140) NULL AFTER department",
            'consultation_hours' => "ALTER TABLE users ADD COLUMN consultation_hours VARCHAR(140) NULL AFTER qualification",
            'experience_years'   => "ALTER TABLE users ADD COLUMN experience_years INT NULL AFTER consultation_hours",
            'bio'                => "ALTER TABLE users ADD COLUMN bio VARCHAR(500) NOT NULL DEFAULT '' AFTER experience_years",
            'address'            => "ALTER TABLE users ADD COLUMN address VARCHAR(255) NOT NULL DEFAULT '' AFTER city",
            'emergency_contact'  => "ALTER TABLE users ADD COLUMN emergency_contact VARCHAR(120) NOT NULL DEFAULT '' AFTER address",
            'insurance_provider' => "ALTER TABLE users ADD COLUMN insurance_provider VARCHAR(120) NOT NULL DEFAULT '' AFTER emergency_contact",
            'policy_number'      => "ALTER TABLE users ADD COLUMN policy_number VARCHAR(80) NOT NULL DEFAULT '' AFTER insurance_provider",
            'notification_prefs' => "ALTER TABLE users ADD COLUMN notification_prefs VARCHAR(255) NOT NULL DEFAULT 'email_reports,email_appts' AFTER policy_number",
            'status'             => "ALTER TABLE users ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER notification_prefs",
        ];
        foreach ($userAdditions as $col => $sql) {
            if (!isset($cols[$col])) {
                $pdo->exec($sql);
            }
        }

        $apptCols = [];
        foreach ($pdo->query("SHOW COLUMNS FROM appointments")->fetchAll() as $c) {
            $apptCols[$c['Field']] = true;
        }
        if (!isset($apptCols['visit_type'])) {
            $pdo->exec("ALTER TABLE appointments ADD COLUMN visit_type ENUM('In-Person','Follow-Up','Teleconsult') NOT NULL DEFAULT 'In-Person' AFTER appointment_time");
        }
        if (!isset($apptCols['department'])) {
            $pdo->exec("ALTER TABLE appointments ADD COLUMN department VARCHAR(80) NOT NULL DEFAULT '' AFTER visit_type");
        }
        if (!isset($apptCols['notes'])) {
            $pdo->exec("ALTER TABLE appointments ADD COLUMN notes VARCHAR(255) NOT NULL DEFAULT '' AFTER status");
        }

        $noteCols = [];
        foreach ($pdo->query("SHOW COLUMNS FROM clinical_notes")->fetchAll() as $c) {
            $noteCols[$c['Field']] = true;
        }
        $noteAdditions = [
            'encounter_date' => "ALTER TABLE clinical_notes ADD COLUMN encounter_date DATE NULL AFTER note_type",
            'vitals_bp'      => "ALTER TABLE clinical_notes ADD COLUMN vitals_bp VARCHAR(30) NOT NULL DEFAULT '' AFTER encounter_date",
            'vitals_hr'      => "ALTER TABLE clinical_notes ADD COLUMN vitals_hr VARCHAR(20) NOT NULL DEFAULT '' AFTER vitals_bp",
            'vitals_temp'    => "ALTER TABLE clinical_notes ADD COLUMN vitals_temp VARCHAR(20) NOT NULL DEFAULT '' AFTER vitals_hr",
            'vitals_spo2'    => "ALTER TABLE clinical_notes ADD COLUMN vitals_spo2 VARCHAR(20) NOT NULL DEFAULT '' AFTER vitals_temp",
            'objective'      => "ALTER TABLE clinical_notes ADD COLUMN objective TEXT NULL AFTER subjective",
        ];
        foreach ($noteAdditions as $col => $sql) {
            if (!isset($noteCols[$col])) {
                $pdo->exec($sql);
            }
        }

        install_schema($pdo, false);

        // Backfill clinician profiles if missing qualification/hours
        $updDoc = $pdo->prepare("UPDATE users SET qualification=?, consultation_hours=?, experience_years=? WHERE email=? AND (qualification IS NULL OR qualification='')");
        foreach (DOCTORS as [$key, , , $qual, $yrs, $hrs]) {
            $updDoc->execute([$qual, $hrs, $yrs, $key . '@staff.example.com']);
        }

        // Seed departments if empty
        if ((int)$pdo->query("SELECT COUNT(*) FROM departments")->fetchColumn() === 0) {
            seed_departments($pdo);
        }

        // Ensure primary demo accounts exist if upgrading from older DB
        $hasAdmin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
        if ($hasAdmin === 0) {
            $pdo->prepare("INSERT IGNORE INTO users(name,email,password_hash,role,department,city) VALUES(?,?,?,?,?,?)")
                ->execute(['Priya Nair', 'admin@staff.example.com', password_hash('Admin@2026', PASSWORD_DEFAULT), 'admin', 'Clinical Governance & IT', 'Mumbai']);
        }

        $stDoc = $pdo->prepare("SELECT id FROM users WHERE email='sharma@staff.example.com'");
        $stDoc->execute();
        $sharmaId = (int)$stDoc->fetchColumn();

        $hasPatientDemo = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE email='aarav.mehta@patient.medicore.example'")->fetchColumn();
        if ($hasPatientDemo === 0 && $sharmaId > 0) {
            seed_clinical_extensions($pdo, $sharmaId);
        }

        // Seed diagnoses from existing clinical history if diagnoses table is empty
        if ((int)$pdo->query("SELECT COUNT(*) FROM diagnoses")->fetchColumn() === 0 && $sharmaId > 0) {
            seed_diagnoses($pdo, $sharmaId);
        }
    } catch (Throwable) {
        // Ignore non-fatal schema inspection errors
    }
}

function seed_departments(PDO $pdo): void {
    $headMap = [];
    foreach ($pdo->query("SELECT id, department FROM users WHERE role='doctor'")->fetchAll() as $d) {
        $headMap[$d['department']] = (int)$d['id'];
    }
    $ins = $pdo->prepare("INSERT IGNORE INTO departments(slug,name,description,services,opd_hours,location,head_doctor_id) VALUES(?,?,?,?,?,?,?)");
    foreach (SEED_DEPARTMENTS as [$slug, $name, $desc, $svc, $hrs, $loc]) {
        $ins->execute([$slug, $name, $desc, $svc, $hrs, $loc, $headMap[$name] ?? null]);
    }
}

function seed_diagnoses(PDO $pdo, int $defaultDocId): void {
    $st = $pdo->query("SELECT id, email FROM users WHERE role='patient'");
    $patients = [];
    foreach ($st->fetchAll() as $r) {
        $patients[$r['email']] = (int)$r['id'];
    }
    $docs = [];
    foreach ($pdo->query("SELECT id, email FROM users WHERE role='doctor'")->fetchAll() as $r) {
        $docs[$r['email']] = (int)$r['id'];
    }
    $sharma = $docs['sharma@staff.example.com'] ?? $defaultDocId;
    $iyer   = $docs['iyer@staff.example.com'] ?? $defaultDocId;
    $rao    = $docs['rao@staff.example.com'] ?? $defaultDocId;

    $ins = $pdo->prepare("INSERT INTO diagnoses(patient_id,doctor_id,icd_code,title,severity,clinical_status,onset_date,notes) VALUES(?,?,?,?,?,?,?,?)");
    $rows = [
        ['aarav.mehta@patient.medicore.example', $sharma, 'J30.2', 'Seasonal Allergic Rhinitis', 'mild', 'managed', '2021-03-10', 'Monsoon flare pattern; responsive to short-course second-generation antihistamine.'],
        ['aarav.mehta@patient.medicore.example', $sharma, 'E55.9', 'Vitamin D Insufficiency', 'mild', 'active', '2026-10-14', 'Started on weekly cholecalciferol supplementation; recheck in 12 weeks.'],
        ['patient1@example.com', $sharma, 'E03.9', 'Subclinical Hypothyroidism', 'mild', 'managed', '2023-01-19', 'Euthyroid on Levothyroxine 50 mcg OD.'],
        ['patient2@example.com', $iyer,   'E11.9', 'Type 2 Diabetes Mellitus without complications', 'moderate', 'active', '2024-05-11', 'Managed with Metformin 500 mg SR and structured nutrition therapy.'],
        ['patient4@example.com', $rao,    'E78.5', 'Mixed Dyslipidaemia', 'moderate', 'managed', '2022-11-04', 'On Atorvastatin 20 mg HS; annual hepatic & lipid monitoring.'],
        ['patient6@example.com', $rao,    'I10',   'Essential Hypertension (Stage 1)', 'moderate', 'managed', '2020-08-22', 'Amlodipine 5 mg OD; home BP log reviewed quarterly.'],
    ];
    foreach ($rows as [$email, $docId, $icd, $title, $sev, $status, $onset, $notes]) {
        if (!empty($patients[$email])) {
            $ins->execute([$patients[$email], $docId, $icd, $title, $sev, $status, $onset, $notes]);
        }
    }
}

function seed(PDO $pdo): void {
    $randPw = fn() => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT);

    $ins = $pdo->prepare(
        'INSERT INTO users(name,email,password_hash,role,department,qualification,consultation_hours,experience_years,bio,assigned_doctor_id,gender,dob,blood_group,allergies,phone,city,address,emergency_contact,insurance_provider,policy_number)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)'
    );

    $bios = [
        'sharma' => 'Senior consultant in internal medicine focused on preventive health evaluations and multi-system outpatient care.',
        'iyer'   => 'Endocrinologist specializing in diabetes management, thyroid disorders, and metabolic bone health.',
        'rao'    => 'Clinical cardiologist managing preventive cardiology, hypertension, dyslipidaemia, and non-invasive cardiac diagnostics.',
        'menon'  => 'Orthopaedic specialist focusing on joint preservation, sports injuries, and outpatient fracture care.',
        'khan'   => 'Lead consultant pathologist overseeing clinical haematology, biochemistry quality assurance, and diagnostic reporting.',
    ];

    // 1. Seed Clinicians
    $doc = [];
    foreach (DOCTORS as [$key, $name, $dept, $qual, $yrs, $hrs]) {
        $hash = ($key === 'sharma') ? password_hash('Doctor@2026', PASSWORD_DEFAULT) : $randPw();
        $ins->execute([
            $name,
            $key . '@staff.example.com',
            $hash,
            'doctor',
            $dept,
            $qual,
            $hrs,
            $yrs,
            $bios[$key] ?? '',
            null,
            null,
            null,
            null,
            'None known',
            '+91 22 5550 100' . count($doc),
            'Mumbai',
            'MediCore Health Park, Andheri East',
            '',
            '',
            '',
        ]);
        $doc[$key] = (int)$pdo->lastInsertId();
    }

    // 2. Seed Hospital Administrator
    $ins->execute([
        'Priya Nair',
        'admin@staff.example.com',
        password_hash('Admin@2026', PASSWORD_DEFAULT),
        'admin',
        'Clinical Governance & IT',
        'MHA, Health Informatics',
        'Mon – Fri, 09:00 AM – 06:00 PM',
        11,
        'Oversees clinical governance, user access policies, and medical records administration.',
        null,
        'F',
        '1984-05-14',
        'O+',
        'None known',
        '+91 22 5550 1099',
        'Mumbai',
        'Administration Block, Andheri East',
        '',
        '',
        '',
    ]);

    // 3. Seed Primary Fictional Patient Account
    $ins->execute([
        'Aarav Mehta',
        'aarav.mehta@patient.medicore.example',
        password_hash('Patient@2026', PASSWORD_DEFAULT),
        'patient',
        null,
        null,
        null,
        null,
        '',
        $doc['sharma'],
        'M',
        '1993-08-19',
        'B+',
        'Penicillin (mild rash)',
        '+91 98201 44120',
        'Mumbai',
        'Flat 402, Cedar Residency, Andheri East, Mumbai 400069',
        'Kavita Mehta (+91 98201 44121)',
        'Horizon Health Care Plan',
        'HHC-884120-M',
    ]);
    $primaryPatientId = (int)$pdo->lastInsertId();

    // 4. Seed Fictional Patient Directory
    $patients = [
        ['Ananya Kumar',  'F', '1990-04-11', 'B+',  'Sulfa drugs',         'sharma', 'Andheri West, Mumbai',  'Rohan Kumar (+91 98190 11001)'],
        ['Vikram Singh',  'M', '1985-11-23', 'O+',  'None known',          'iyer',   'Bandra East, Mumbai',   'Meera Singh (+91 98190 11002)'],
        ['Chitra Das',    'F', '1992-02-08', 'A+',  'Dust mites',          'iyer',   'Powai, Mumbai',         'Arjun Das (+91 98190 11003)'],
        ['Deepak Verma',  'M', '1978-07-30', 'AB+', 'Aspirin sensitivity', 'rao',    'Juhu, Mumbai',          'Sunita Verma (+91 98190 11004)'],
        ['Esha Joshi',    'F', '1995-09-14', 'O-',  'None known',          'menon',  'Dadar, Mumbai',         'Nikhil Joshi (+91 98190 11005)'],
        ['Farhan Gupta',  'M', '1969-12-03', 'A-',  'Latex',               'rao',    'Worli, Mumbai',         'Zoya Gupta (+91 98190 11006)'],
        ['Gauri Reddy',   'F', '1988-03-27', 'B-',  'Shellfish',           'menon',  'Malabar Hill, Mumbai',  'Kiran Reddy (+91 98190 11007)'],
        ['Harsh Bose',    'M', '1999-06-15', 'O+',  'Peanuts',             'sharma', 'Thane West',            'Soma Bose (+91 98190 11008)'],
    ];
    $pid = [];
    foreach ($patients as $i => [$name, $g, $dob, $bg, $alg, $docKey, $city, $ec]) {
        $n = $i + 1;
        $ins->execute([
            $name,
            "patient$n@example.com",
            $randPw(),
            'patient',
            null,
            null,
            null,
            null,
            '',
            $doc[$docKey],
            $g,
            $dob,
            $bg,
            $alg,
            sprintf('+91 90000 %05d', $n),
            $city,
            $city,
            $ec,
            'MediCore Outpatient Plan',
            sprintf('MCP-%05d', 41000 + $n),
        ]);
        $pid[] = (int)$pdo->lastInsertId();
    }

    seed_departments($pdo);

    // Seed Lab Reports
    $plan = [
        [5, 'lipid', 'rao', 'reviewed'],    [0, 'cbc', 'sharma', 'reviewed'],
        [3, 'hba1c', 'iyer', 'reviewed'],   [1, 'lipid', 'sharma', 'reviewed'],
        [2, 'tft', 'iyer', 'reviewed'],     [4, 'cbc', 'menon', 'reviewed'],
        [5, 'hba1c', 'iyer', 'reviewed'],   [6, 'vitd', 'menon', 'reviewed'],
        [0, 'tft', 'iyer', 'reviewed'],     [3, 'lft', 'sharma', 'reviewed'],
        [1, 'hba1c', 'iyer', 'ready'],      [7, 'cbc', 'sharma', 'ready'],
        [2, 'vitd', 'iyer', 'ready'],       [5, 'lft', 'rao', 'ready'],
        [6, 'tft', 'iyer', 'ready'],        [4, 'lipid', 'rao', 'ready'],
        [0, 'lipid', 'sharma', 'ready'],    [7, 'vitd', 'menon', 'ready'],
        [3, 'cbc', 'sharma', 'ready'],
    ];
    mt_srand(48211);
    $t = strtotime('2026-08-04 08:40');
    foreach ($plan as [$pi, $code, $by, $status]) {
        $t += mt_rand(2, 5) * 86400 + mt_rand(-90, 90) * 60;
        insert_report($pdo, $pid[$pi], $doc[$by], $code, $t, $status);
    }
    insert_report($pdo, $primaryPatientId, $doc['sharma'], 'cbc', strtotime('2026-10-12 09:15'), 'reviewed');
    insert_report($pdo, $primaryPatientId, $doc['sharma'], 'lipid', strtotime('2026-11-18 08:30'), 'ready');
    mt_srand();

    // Seed Appointments
    $ai = $pdo->prepare('INSERT INTO appointments(patient_id,doctor_id,appointment_date,appointment_time,visit_type,department,reason,status,notes) VALUES(?,?,?,?,?,?,?,?,?)');
    foreach ([
        [$primaryPatientId, 'sharma', 'General Medicine', '2026-10-14', '10:30 AM', 'In-Person', 'Annual preventive health check', 'completed', 'Vitals stable. Ordered baseline lipid panel.'],
        [$primaryPatientId, 'sharma', 'General Medicine', date('Y-m-d', strtotime('+4 days')), '11:00 AM', 'Follow-Up', 'Lipid panel follow-up', 'scheduled', 'Bring fasting lipid report.'],
        [$primaryPatientId, 'iyer',   'Endocrinology',    date('Y-m-d', strtotime('+12 days')), '11:30 AM', 'In-Person', 'Thyroid screening consult', 'scheduled', 'Routine endocrine consultation.'],
        [$pid[0], 'sharma', 'General Medicine', '2026-09-02', '10:30 AM', 'Follow-Up', 'Follow-up consultation', 'completed', 'CBC reviewed.'],
        [$pid[1], 'iyer',   'Endocrinology',    '2026-10-28', '11:30 AM', 'Follow-Up', 'HbA1c report review', 'completed', 'Continue Metformin 500mg.'],
        [$pid[5], 'rao',    'Cardiology',       date('Y-m-d', strtotime('+3 days')), '09:30 AM', 'In-Person', 'Hypertension & ECG review', 'scheduled', 'Check ambulatory BP log.'],
        [$pid[0], 'iyer',   'Endocrinology',    date('Y-m-d', strtotime('+7 days')), '11:00 AM', 'Follow-Up', 'Thyroid follow-up', 'scheduled', 'Review TSH dosage.'],
        [$pid[3], 'rao',    'Cardiology',       date('Y-m-d', strtotime('+9 days')), '10:00 AM', 'In-Person', 'Cardiac risk assessment', 'scheduled', 'Fasting lipid + LFT review.'],
    ] as [$pId, $by, $dept, $d, $tm, $vt, $why, $st, $notes]) {
        $ai->execute([$pId, $doc[$by], $d, $tm, $vt, $dept, $why, $st, $notes]);
    }

    // Seed Prescriptions
    $pr = $pdo->prepare('INSERT INTO prescriptions(patient_id,doctor_id,medication,dosage,frequency,duration,instructions,prescribed_date,status) VALUES(?,?,?,?,?,?,?,?,?)');
    $rxRows = [
        [$primaryPatientId, 'sharma', 'Cholecalciferol (Vitamin D3)', '60,000 IU', 'Once weekly', '8 weeks', 'Take after main meal with water.', '2026-10-14', 'active'],
        [$primaryPatientId, 'sharma', 'Cetirizine Hydrochloride', '10 mg', 'Once daily at night', '10 days', 'Take as needed for seasonal rhinitis.', '2026-09-04', 'completed'],
        [$pid[0], 'sharma', 'Levothyroxine Sodium', '50 mcg', 'Once daily before breakfast', '90 days', 'Take on empty stomach 30 min prior to food.', '2026-09-02', 'active'],
        [$pid[1], 'iyer',   'Metformin Hydrochloride SR', '500 mg', 'Once daily with dinner', '90 days', 'Monitor fasting blood glucose weekly.', '2026-10-28', 'active'],
        [$pid[3], 'rao',    'Atorvastatin', '20 mg', 'Once daily at bedtime', '60 days', 'Repeat LFT and lipid panel after 8 weeks.', '2026-10-05', 'active'],
        [$pid[5], 'rao',    'Amlodipine Besylate', '5 mg', 'Once daily in the morning', '90 days', 'Maintain home BP diary.', '2026-09-20', 'active'],
    ];
    foreach ($rxRows as [$pId, $by, $med, $dos, $freq, $dur, $inst, $dt, $st]) {
        $pr->execute([$pId, $doc[$by], $med, $dos, $freq, $dur, $inst, $dt, $st]);
    }

    // Seed Medical History
    $mh = $pdo->prepare('INSERT INTO medical_history(patient_id,category,title,diagnosed_date,clinical_status,notes) VALUES(?,?,?,?,?,?)');
    $mhRows = [
        [$primaryPatientId, 'condition',    'Mild Seasonal Allergic Rhinitis', '2021-03-10', 'managed',  'Triggered during monsoon transitions; well controlled.'],
        [$primaryPatientId, 'immunization', 'Influenza Quadrivalent Vaccine',   '2025-10-12', 'resolved', 'Administered at MediCore Outpatient Clinic.'],
        [$primaryPatientId, 'procedure',    'Wisdom Tooth Extraction (LR8)',    '2019-06-18', 'resolved', 'Uncomplicated outpatient dental surgery.'],
        [$pid[0], 'condition',    'Subclinical Hypothyroidism',         '2023-01-19', 'managed',  'Controlled on 50 mcg Levothyroxine.'],
        [$pid[1], 'condition',    'Type 2 Diabetes Mellitus (Early)',   '2024-05-11', 'active',   'Diet modification plus Metformin 500mg SR.'],
        [$pid[3], 'condition',    'Dyslipidaemia',                      '2022-11-04', 'managed',  'Statin therapy initiated; annual cardiology follow-up.'],
        [$pid[5], 'condition',    'Essential Hypertension (Stage 1)',   '2020-08-22', 'managed',  'Target BP < 130/80 mmHg.'],
    ];
    foreach ($mhRows as $row) {
        $mh->execute($row);
    }

    seed_diagnoses($pdo, $doc['sharma']);

    // Seed Clinical Notes (with vitals & objective findings)
    $cn = $pdo->prepare('INSERT INTO clinical_notes(patient_id,author_id,note_type,encounter_date,vitals_bp,vitals_hr,vitals_temp,vitals_spo2,subjective,objective,assessment,plan) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)');
    $cnRows = [
        [
            $primaryPatientId, $doc['sharma'], 'Consultation', '2026-10-14', '118/76 mmHg', '72 bpm', '98.4 °F', '99%',
            'Patient presents for annual preventive screening. No chest pain, dyspnoea, or fever.',
            'Alert, oriented. Cardiopulmonary auscultation normal; abdomen soft, non-tender.',
            'Clinically stable. Mild Vitamin D insufficiency noted previously.',
            'Continue weekly Vitamin D3 supplementation. Review fasting lipid panel at upcoming visit.',
        ],
        [
            $pid[1], $doc['iyer'], 'Lab Review', '2026-10-28', '124/78 mmHg', '76 bpm', '98.2 °F', '99%',
            'Asymptomatic on Metformin 500mg SR. Adherent to low-glycaemic diet.',
            'BMI 25.4 kg/m2. Foot examination intact; no peripheral neuropathy.',
            'HbA1c trending down toward target (< 6.5%).',
            'Continue current regimen; repeat HbA1c in 12 weeks.',
        ],
        [
            $pid[5], $doc['rao'], 'Progress', '2026-09-20', '134/84 mmHg', '74 bpm', '98.4 °F', '98%',
            'Occasional morning headache reported last week; home BP readings averaging 132/82 mmHg.',
            'Heart sounds S1/S2 regular, no murmur. No pedal oedema.',
            'Stage 1 hypertension — borderline control.',
            'Reinforce sodium restriction and continue Amlodipine 5mg OD.',
        ],
    ];
    foreach ($cnRows as $row) {
        $cn->execute($row);
    }

    // Seed Patient Documents
    $dm = $pdo->prepare('INSERT INTO documents(patient_id,author_id,doc_type,title,summary,content,issued_date) VALUES(?,?,?,?,?,?,?)');
    $dmRows = [
        [$primaryPatientId, $doc['sharma'], 'Vaccination Record', 'Adult Immunization Certificate — Influenza 2025', 'Annual quadrivalent influenza immunization administered.', "Patient: Aarav Mehta\nVaccine: Quadrivalent Inactivated Influenza\nLot: MC-FLU-2509\nSite: Left Deltoid\nAdverse Events: None observed.", '2025-10-12'],
        [$primaryPatientId, $doc['sharma'], 'Referral Letter',    'Preventive Cardiology Clearance Note',            'Baseline physical exam clearance for endurance training.', "To Whom It May Concern,\nAarav Mehta was evaluated in General Medicine OPD. Resting vitals and baseline CBC are within normal limits. Cleared for endurance training.", '2026-10-14'],
        [$pid[3], $doc['rao'], 'Imaging Report', '12-Lead Resting ECG & Echocardiogram Summary', 'Normal sinus rhythm; preserved LVEF 60%.', "Resting HR: 72 bpm. Normal axis. No ST-T changes. Left ventricular ejection fraction estimated at 60%. No regional wall motion abnormality.", '2026-10-05'],
        [$pid[5], $doc['rao'], 'Discharge Summary', 'Day-Care Ambulatory BP Monitoring Summary', '24-hour ABPM profile recorded for hypertension titration.', "24-hour mean BP: 131/81 mmHg. Normal nocturnal dipping preserved. Advised morning Amlodipine dosing and dietary sodium reduction.", '2026-09-20'],
    ];
    foreach ($dmRows as $row) {
        $dm->execute($row);
    }

    // Default policy setting & initial audit log
    $pdo->prepare("INSERT IGNORE INTO app_settings(setting_key, setting_value) VALUES('auth_mode', 'vulnerable')")->execute();

    $au = $pdo->prepare('INSERT INTO audit_logs(user_id,user_email,user_role,action,resource,outcome,ip_addr,details) VALUES(?,?,?,?,?,?,?,?)');
    $au->execute([$doc['sharma'], 'sharma@staff.example.com', 'doctor', 'CHART_VIEW', '/portal/clinician/patients/view?id=' . $primaryPatientId, 'allowed', '10.24.4.18', 'Routine outpatient follow-up review']);
    $au->execute([null, 'admin@staff.example.com', 'admin', 'POLICY_INIT', '/portal/admin/permissions', 'info', '127.0.0.1', 'Clinical portal environment initialized']);
}

function seed_clinical_extensions(PDO $pdo, int $sharmaId): void {
    $pdo->prepare(
        "INSERT IGNORE INTO users(name,email,password_hash,role,department,assigned_doctor_id,gender,dob,blood_group,allergies,phone,city,address,emergency_contact)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
    )->execute([
        'Aarav Mehta',
        'aarav.mehta@patient.medicore.example',
        password_hash('Patient@2026', PASSWORD_DEFAULT),
        'patient',
        null,
        $sharmaId,
        'M',
        '1993-08-19',
        'B+',
        'Penicillin (mild rash)',
        '+91 98201 44120',
        'Mumbai',
        'Flat 402, Cedar Residency, Andheri East, Mumbai 400069',
        'Kavita Mehta (+91 98201 44121)',
    ]);
    $pdo->prepare("INSERT IGNORE INTO app_settings(setting_key, setting_value) VALUES('auth_mode', 'vulnerable')")->execute();
}

/* ── CATALOG & DIRECTORY QUERIES ──────────────────────────── */
function get_departments(bool $activeOnly = true): array {
    $sql = "SELECT d.*, u.name AS head_name,
                   (SELECT COUNT(*) FROM users doc WHERE doc.role='doctor' AND doc.department=d.name AND doc.status='active') AS doctor_count
            FROM departments d
            LEFT JOIN users u ON u.id = d.head_doctor_id"
         . ($activeOnly ? " WHERE d.status='active'" : "")
         . " ORDER BY d.name";
    return db()->query($sql)->fetchAll();
}

function get_clinicians(bool $activeOnly = true, string $dept = ''): array {
    $where = "role='doctor'";
    $params = [];
    if ($activeOnly) {
        $where .= " AND status='active'";
    }
    if ($dept !== '') {
        $where .= " AND department=?";
        $params[] = $dept;
    }
    $st = db()->prepare("SELECT * FROM users WHERE $where ORDER BY department, name");
    $st->execute($params);
    return $st->fetchAll();
}

/* ── LAB RESULTS GENERATOR ────────────────────────────────── */
function rnd(float $a, float $b): float {
    return $a + mt_rand() / mt_getrandmax() * ($b - $a);
}

function lr(string $n, float $v, string $u, float $lo, float $hi, int $dp = 1, ?string $range = null): array {
    $f = fn($x) => number_format($x, $dp, '.', '');
    return [$n, $f($v), $u, $range ?? ($f($lo) . ' – ' . $f($hi)), $v < $lo ? 'L' : ($v > $hi ? 'H' : '')];
}

function lab_rows(string $code): array {
    return match ($code) {
        'cbc' => [
            lr('Haemoglobin', rnd(11.0, 16.2), 'g/dL', 12.0, 16.5),
            lr('Total RBC count', rnd(3.9, 5.6), 'million/µL', 4.0, 5.5, 2),
            lr('Haematocrit (PCV)', rnd(34, 49), '%', 36, 48),
            lr('MCV', rnd(78, 98), 'fL', 80, 96),
            lr('Total WBC count', rnd(4200, 11500), '/µL', 4000, 11000, 0),
            lr('Platelet count', rnd(1.4, 4.1), 'lakh/µL', 1.5, 4.0, 2),
        ],
        'lipid' => (function () {
            $tg = rnd(80, 230);
            return [
                lr('Total cholesterol', rnd(150, 245), 'mg/dL', 0, 200, 0, '< 200'),
                lr('LDL cholesterol', rnd(70, 170), 'mg/dL', 0, 130, 0, '< 130'),
                lr('HDL cholesterol', rnd(34, 66), 'mg/dL', 40, 999, 0, '> 40'),
                lr('Triglycerides', $tg, 'mg/dL', 0, 150, 0, '< 150'),
                lr('VLDL cholesterol', $tg / 5, 'mg/dL', 0, 30, 0, '< 30'),
            ];
        })(),
        'tft' => [
            lr('Total T3', rnd(0.8, 2.0), 'ng/mL', 0.8, 2.0, 2),
            lr('Total T4', rnd(5.0, 13.0), 'µg/dL', 5.1, 14.1),
            lr('TSH (ultrasensitive)', rnd(0.6, 6.5), 'µIU/mL', 0.27, 4.2, 2),
        ],
        'hba1c' => (function () {
            $a = rnd(4.9, 7.4);
            return [
                lr('HbA1c', $a, '%', 0, 5.6, 1, '< 5.7'),
                lr('Estimated average glucose', 28.7 * $a - 46.7, 'mg/dL', 0, 999, 0, '—'),
            ];
        })(),
        'lft' => [
            lr('Bilirubin, total', rnd(0.3, 1.4), 'mg/dL', 0.2, 1.2, 2),
            lr('SGOT (AST)', rnd(15, 52), 'U/L', 0, 40, 0, '< 40'),
            lr('SGPT (ALT)', rnd(12, 60), 'U/L', 0, 41, 0, '< 41'),
            lr('Alkaline phosphatase', rnd(48, 140), 'U/L', 44, 147, 0),
            lr('Albumin', rnd(3.4, 5.0), 'g/dL', 3.5, 5.2),
        ],
        'vitd' => [lr('25-Hydroxy vitamin D', rnd(12, 46), 'ng/mL', 30, 100)],
        default => [],
    };
}

function insert_report(PDO $pdo, int $patient, int $doctor, string $code, int $collected, string $status): int {
    [$name, , $sample] = TESTS[$code];
    $rows = lab_rows($code);
    $out = array_values(array_filter($rows, fn($r) => $r[4] !== ''));
    $summary = $out
        ? 'Outside reference range: ' . implode(', ', array_map(fn($r) => $r[0] . ($r[4] === 'H' ? ' (high)' : ' (low)'), $out)) . '.'
        : 'All parameters within reference range.';
    $remark = $out ? 'Kindly correlate clinically. Repeat testing may be advised by your physician.' : 'No abnormality detected.';
    $pdo->prepare('INSERT INTO reports(patient_id,ordered_by,test_code,test_type,sample_type,collected_at,reported_at,result_summary,result_detail,status) VALUES(?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $patient,
            $doctor,
            $code,
            $name,
            $sample,
            date('Y-m-d H:i:s', $collected),
            date('Y-m-d H:i:s', $collected + mt_rand(4, 9) * 3600),
            $summary,
            json_encode(['rows' => $rows, 'remark' => $remark], JSON_UNESCAPED_UNICODE),
            $status,
        ]);
    return (int)$pdo->lastInsertId();
}

/* ── HELPERS & AUTHORIZATION ──────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function mrn(int $id): string { return 'MC' . str_pad((string)$id, 8, '0', STR_PAD_LEFT); }
function age(?string $dob): string { return $dob ? (string)(new DateTime($dob))->diff(new DateTime())->y : '—'; }
function sex(?string $g): string { return ['M' => 'Male', 'F' => 'Female', 'O' => 'Other'][$g] ?? '—'; }
function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $filtered = array_values(array_filter($parts, fn($w) => strcasecmp($w, 'Dr.') !== 0 && $w !== ''));
    $slice = array_slice($filtered ?: $parts, 0, 2);
    return strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), $slice)));
}

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $st = db()->prepare('SELECT * FROM users WHERE id=?');
        $st->execute([$_SESSION['uid']]);
        $row = $st->fetch();
        if ($row && ($row['status'] ?? 'active') === 'active') {
            $u = $row;
        }
    }
    return $u;
}

function require_login(bool $is_api = false): array {
    $u = user();
    if (!$u) {
        if ($is_api) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            exit(json_encode(['error' => 'Authentication required', 'code' => 401]));
        }
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Please sign in to access the MediCore portal.');
        redirect('login');
    }
    return $u;
}

function auth_mode(): string {
    try {
        $v = db()->query("SELECT setting_value FROM app_settings WHERE setting_key='auth_mode'")->fetchColumn();
        return $v === 'secure' ? 'secure' : 'vulnerable';
    } catch (Throwable) {
        return 'vulnerable';
    }
}

function is_secure_mode(): bool {
    return auth_mode() === 'secure';
}

function set_auth_mode(string $mode): void {
    $val = $mode === 'secure' ? 'secure' : 'vulnerable';
    db()->prepare("INSERT INTO app_settings(setting_key, setting_value) VALUES('auth_mode', ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)")
        ->execute([$val]);
}

function audit_log(string $action, string $resource, string $outcome = 'allowed', string $details = ''): void {
    try {
        $u = user();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        db()->prepare('INSERT INTO audit_logs(user_id,user_email,user_role,action,resource,outcome,ip_addr,details) VALUES(?,?,?,?,?,?,?,?)')
            ->execute([
                $u ? (int)$u['id'] : null,
                $u ? $u['email'] : 'anonymous',
                $u ? $u['role'] : 'guest',
                $action,
                mb_substr($resource, 0, 190),
                $outcome,
                mb_substr($ip, 0, 45),
                mb_substr($details, 0, 255),
            ]);
    } catch (Throwable) {
        // Do not break application flow on audit failure
    }
}

/**
 * Strict server-side RBAC check used across Administrative endpoints
 * and across Clinician endpoints when Secure Reference Mode is enabled.
 */
function require_role(array $roles, bool $is_api = false): array {
    $u = require_login($is_api);
    if (!in_array($u['role'], $roles, true)) {
        $reqPath = $_SERVER['REQUEST_URI'] ?? '/';
        audit_log('ACCESS_DENIED', $reqPath, 'denied', 'Required role: ' . implode('|', $roles) . '; caller role: ' . $u['role']);
        if ($is_api) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            exit(json_encode(['error' => 'Forbidden: insufficient role privileges', 'code' => 403]));
        }
        page_403('Your account role (' . ucfirst($u['role']) . ') is not authorized to access this clinical or administrative workspace.');
        exit;
    }
    return $u;
}

/**
 * Clinician workspace authorization gate.
 *   - In "vulnerable" mode: checks authentication only (missing role & care-panel checks).
 *   - In "secure" reference mode: enforces role ('doctor'|'admin') AND assigned clinician ownership.
 */
function authorize_clinician_access(?int $patient_id = null, bool $is_api = false): array {
    $u = require_login($is_api);
    $reqPath = $_SERVER['REQUEST_URI'] ?? '/';

    if (!is_secure_mode()) {
        audit_log('CLINICIAN_ACCESS', $reqPath, 'allowed', 'Policy mode: permissive (role check omitted)');
        return $u;
    }

    if (!in_array($u['role'], ['doctor', 'admin'], true)) {
        audit_log('CLINICIAN_ACCESS_BLOCKED', $reqPath, 'denied', 'Reference mode blocked non-clinician access to clinician resource');
        if ($is_api) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            exit(json_encode(['error' => 'Forbidden: clinician role required', 'code' => 403]));
        }
        page_403('Access restricted. Only verified MediCore clinicians and administrators may open the Clinician Workspace.');
        exit;
    }

    if ($patient_id !== null && $u['role'] === 'doctor') {
        $st = db()->prepare("SELECT assigned_doctor_id FROM users WHERE id=? AND role='patient'");
        $st->execute([$patient_id]);
        $assignedDoc = $st->fetchColumn();
        if ($assignedDoc !== false && $assignedDoc !== null && (int)$assignedDoc !== (int)$u['id']) {
            $stRel = db()->prepare(
                "SELECT 1 FROM appointments WHERE patient_id=? AND doctor_id=?
                 UNION SELECT 1 FROM reports WHERE patient_id=? AND ordered_by=? LIMIT 1"
            );
            $stRel->execute([$patient_id, $u['id'], $patient_id, $u['id']]);
            if (!$stRel->fetchColumn()) {
                audit_log('CHART_ASSIGNMENT_DENIED', $reqPath, 'denied', 'Clinician #' . $u['id'] . ' not assigned to patient #' . $patient_id);
                if ($is_api) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=UTF-8');
                    exit(json_encode(['error' => 'Forbidden: patient not in clinician care panel', 'code' => 403]));
                }
                page_403('Access restricted. This patient is not assigned to your clinical care panel.');
                exit;
            }
        }
    }

    audit_log('CLINICIAN_ACCESS', $reqPath, 'allowed', 'Reference mode verified role & assignment');
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(400);
        flash('error', 'Your session expired. Please submit the form again.');
        redirect(ltrim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE)), '/'));
    }
}

db();
