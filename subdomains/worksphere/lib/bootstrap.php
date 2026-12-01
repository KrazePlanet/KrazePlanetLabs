<?php
/*
 * WorkSphere Enterprise SaaS — Multi-Tenant Business & Project Management Platform
 *
 * Educational Lab Reference (do not expose in UI):
 *   - Category: Improper Access Control (Broken Tenant Isolation / IDOR)
 *   - Default mode ("vulnerable"): Object endpoints (/app/projects/view, /app/tasks/view,
 *     /app/documents/view, /app/directory/profile, /api/projects, /api/project, /api/documents)
 *     check authentication (require_login) without verifying that the target object's org_id
 *     matches the caller's active organization.
 *   - Reference mode ("secure"): Enforces strict tenant ownership validation ($resourceOrgId ===
 *     current_org_id()) across web views, actions, org switching, and JSON APIs, returning
 *     HTTP 403 and logging TENANT_ISOLATION_DENIED to audit_logs.
 *
 * Fictional Seeded Organizations & Accounts:
 *   - Acme Technologies (org_id=101):
 *       alex.morgan@acme.example   / WorkSphere@2026 (member)
 *       rachel.kim@acme.example    / Admin@2026      (org_admin)
 *   - BluePeak Solutions (org_id=102):
 *       jordan.blake@bluepeak.example / BluePeak@2026 (org_admin)
 *   - Nova Digital (org_id=103):
 *       maya.lin@novadigital.example  / Nova@2026     (org_admin)
 */
const LEGACY_BASE = '/subdomains/worksphere';
const DB_NAME     = 'worksphere_saas';
const BRAND_NAME  = 'WorkSphere';

(function () {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'worksphere.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($p === LEGACY_BASE || str_starts_with($p, LEGACY_BASE . '/'))) {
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
session_name('ws_session');
session_start();

/* ── DATABASE CONNECTION & SCHEMA ─────────────────────────── */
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
    $pdo->query("SELECT GET_LOCK('worksphere_seed', 20)")->fetchAll();
    try {
        if ($reset) {
            $tables = [
                'contact_inquiries',
                'audit_logs',
                'notifications',
                'activity_logs',
                'project_comments',
                'documents',
                'tasks',
                'projects',
                'org_memberships',
                'departments',
                'users',
                'organizations',
                'app_settings',
            ];
            foreach ($tables as $tbl) {
                $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS organizations (
            id INT AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(60) NOT NULL UNIQUE,
            name VARCHAR(120) NOT NULL,
            industry VARCHAR(100) NOT NULL DEFAULT 'Technology',
            domain VARCHAR(120) NOT NULL DEFAULT '',
            plan ENUM('Starter','Business','Enterprise') NOT NULL DEFAULT 'Business',
            hq_location VARCHAR(120) NOT NULL DEFAULT '',
            description VARCHAR(500) NOT NULL DEFAULT '',
            default_visibility ENUM('org_wide','department','restricted') NOT NULL DEFAULT 'org_wide',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) AUTO_INCREMENT=101");

        $pdo->exec("CREATE TABLE IF NOT EXISTS departments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            lead_name VARCHAR(100) NOT NULL DEFAULT '',
            description VARCHAR(255) NOT NULL DEFAULT '',
            status ENUM('active','archived') NOT NULL DEFAULT 'active',
            INDEX(org_id),
            FOREIGN KEY(org_id) REFERENCES organizations(id)
        ) AUTO_INCREMENT=201");

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            dept_id INT NULL,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('member','manager','org_admin') NOT NULL DEFAULT 'member',
            job_title VARCHAR(100) NOT NULL DEFAULT 'Team Member',
            phone VARCHAR(30) NOT NULL DEFAULT '',
            location VARCHAR(100) NOT NULL DEFAULT '',
            bio VARCHAR(400) NOT NULL DEFAULT '',
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(org_id),
            FOREIGN KEY(org_id) REFERENCES organizations(id)
        ) AUTO_INCREMENT=1001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS org_memberships (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            org_id INT NOT NULL,
            role ENUM('member','manager','org_admin') NOT NULL DEFAULT 'member',
            UNIQUE KEY uq_user_org (user_id, org_id),
            FOREIGN KEY(user_id) REFERENCES users(id),
            FOREIGN KEY(org_id) REFERENCES organizations(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            dept_id INT NULL,
            owner_id INT NOT NULL,
            project_key VARCHAR(20) NOT NULL,
            name VARCHAR(160) NOT NULL,
            summary VARCHAR(500) NOT NULL DEFAULT '',
            status ENUM('planning','in_progress','review','completed') NOT NULL DEFAULT 'in_progress',
            priority ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
            visibility ENUM('org_wide','department','restricted') NOT NULL DEFAULT 'org_wide',
            due_date DATE NULL,
            budget_usd DECIMAL(12,2) NOT NULL DEFAULT 0.00,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(org_id),
            FOREIGN KEY(org_id) REFERENCES organizations(id),
            FOREIGN KEY(owner_id) REFERENCES users(id)
        ) AUTO_INCREMENT=4001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS tasks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            project_id INT NOT NULL,
            assignee_id INT NULL,
            created_by INT NOT NULL,
            title VARCHAR(180) NOT NULL,
            description TEXT NOT NULL,
            status ENUM('todo','in_progress','review','done') NOT NULL DEFAULT 'todo',
            priority ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
            due_date DATE NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(org_id),
            INDEX(project_id),
            FOREIGN KEY(org_id) REFERENCES organizations(id),
            FOREIGN KEY(project_id) REFERENCES projects(id)
        ) AUTO_INCREMENT=6001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS documents (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            project_id INT NULL,
            author_id INT NOT NULL,
            category ENUM('Strategy','Engineering','Finance','Legal','HR') NOT NULL DEFAULT 'Engineering',
            classification ENUM('Internal','Confidential','Restricted') NOT NULL DEFAULT 'Internal',
            title VARCHAR(180) NOT NULL,
            summary VARCHAR(255) NOT NULL,
            content TEXT NOT NULL,
            updated_at DATETIME NOT NULL,
            INDEX(org_id),
            FOREIGN KEY(org_id) REFERENCES organizations(id),
            FOREIGN KEY(author_id) REFERENCES users(id)
        ) AUTO_INCREMENT=8001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS project_comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            project_id INT NOT NULL,
            author_id INT NOT NULL,
            body TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(org_id),
            INDEX(project_id),
            FOREIGN KEY(org_id) REFERENCES organizations(id),
            FOREIGN KEY(project_id) REFERENCES projects(id),
            FOREIGN KEY(author_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            user_id INT NOT NULL,
            action VARCHAR(80) NOT NULL,
            target_type VARCHAR(40) NOT NULL,
            target_id INT NULL,
            summary VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(org_id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NOT NULL,
            user_id INT NOT NULL,
            category ENUM('task','project','document','system') NOT NULL DEFAULT 'task',
            title VARCHAR(140) NOT NULL,
            message VARCHAR(255) NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            INDEX(user_id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            org_id INT NULL,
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

        $pdo->exec("CREATE TABLE IF NOT EXISTS contact_inquiries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL,
            company VARCHAR(120) NOT NULL DEFAULT '',
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(64) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL
        )");

        if ((int)$pdo->query("SELECT COUNT(*) FROM organizations")->fetchColumn() === 0) {
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('worksphere_seed')")->fetchAll();
    }
}

function seed(PDO $pdo): void {
    // 1. Seed 3 Distinct Fictional Organizations
    $insOrg = $pdo->prepare(
        "INSERT INTO organizations(slug,name,industry,domain,plan,hq_location,description) VALUES(?,?,?,?,?,?,?)"
    );
    $insOrg->execute(['acme', 'Acme Technologies', 'Enterprise Cloud Software', 'acme.example', 'Enterprise', 'San Francisco, CA', 'Cloud infrastructure, identity automation, and enterprise platform engineering.']);
    $acmeId = (int)$pdo->lastInsertId();

    $insOrg->execute(['bluepeak', 'BluePeak Solutions', 'Corporate Advisory & FinTech', 'bluepeak.example', 'Enterprise', 'New York, NY', 'Strategic M&A advisory, ERP transformation, and financial systems consulting.']);
    $blueId = (int)$pdo->lastInsertId();

    $insOrg->execute(['novadigital', 'Nova Digital', 'Digital Media & AdTech', 'novadigital.example', 'Business', 'Austin, TX', 'Programmatic media platforms, brand design systems, and real-time analytics.']);
    $novaId = (int)$pdo->lastInsertId();

    // 2. Seed Departments per Organization
    $insDept = $pdo->prepare("INSERT INTO departments(org_id,name,lead_name,description) VALUES(?,?,?,?)");
    $deptIds = [];
    foreach ([
        [$acmeId, 'Platform Engineering', 'Liam Carter',    'Core cloud services, APIs, and reliability engineering.'],
        [$acmeId, 'Product Management',   'Rachel Kim',     'Product roadmap, customer experience, and release planning.'],
        [$acmeId, 'Operations & IT',      'Priya Sharma',   'Internal tooling, vendor management, and security governance.'],
        [$blueId, 'M&A Advisory',         'Jordan Blake',   'Confidential merger due diligence and financial modeling.'],
        [$blueId, 'ERP Delivery',         'Hannah Wright',  'Enterprise resource planning deployments and integration.'],
        [$novaId, 'AdTech Engineering',   'Maya Lin',       'High-throughput bidding engines and attribution pipelines.'],
        [$novaId, 'Brand & Design',       'Sofia Ruiz',     'Multi-brand design systems and campaign creative ops.'],
    ] as [$oId, $dName, $lead, $desc]) {
        $insDept->execute([$oId, $dName, $lead, $desc]);
        $deptIds[$oId . ':' . $dName] = (int)$pdo->lastInsertId();
    }

    // 3. Seed Employees across Organizations
    $insUser = $pdo->prepare(
        "INSERT INTO users(org_id,dept_id,name,email,password_hash,role,job_title,phone,location,bio) VALUES(?,?,?,?,?,?,?,?,?,?)"
    );
    $insMem = $pdo->prepare("INSERT IGNORE INTO org_memberships(user_id,org_id,role) VALUES(?,?,?)");

    $pwAcme = password_hash('WorkSphere@2026', PASSWORD_DEFAULT);
    $pwAdm  = password_hash('Admin@2026', PASSWORD_DEFAULT);
    $pwBlue = password_hash('BluePeak@2026', PASSWORD_DEFAULT);
    $pwNova = password_hash('Nova@2026', PASSWORD_DEFAULT);

    $users = [
        // Acme Technologies
        [$acmeId, $deptIds["$acmeId:Platform Engineering"], 'Alex Morgan',  'alex.morgan@acme.example',  $pwAcme, 'member',    'Senior Software Engineer', '+1 (415) 555-0112', 'San Francisco, CA', 'Builds distributed backend services and customer APIs.'],
        [$acmeId, $deptIds["$acmeId:Product Management"],   'Rachel Kim',   'rachel.kim@acme.example',   $pwAdm,  'org_admin', 'VP of Product & Admin',    '+1 (415) 555-0114', 'San Francisco, CA', 'Leads product strategy and Acme workspace administration.'],
        [$acmeId, $deptIds["$acmeId:Platform Engineering"], 'Liam Carter',  'liam.carter@acme.example',  $pwAcme, 'manager',   'Engineering Manager',      '+1 (415) 555-0118', 'Seattle, WA',       'Oversees cloud infrastructure and platform delivery milestones.'],
        [$acmeId, $deptIds["$acmeId:Operations & IT"],      'Priya Sharma', 'priya.sharma@acme.example', $pwAcme, 'member',    'IT Operations Lead',       '+1 (415) 555-0121', 'San Jose, CA',      'Manages internal IT systems, vendor SLAs, and compliance readiness.'],
        // BluePeak Solutions
        [$blueId, $deptIds["$blueId:M&A Advisory"],         'Jordan Blake', 'jordan.blake@bluepeak.example', $pwBlue, 'org_admin', 'Managing Director',      '+1 (212) 555-0140', 'New York, NY', 'Directs confidential M&A advisory engagements and client governance.'],
        [$blueId, $deptIds["$blueId:ERP Delivery"],         'Hannah Wright','hannah.wright@bluepeak.example',$pwBlue, 'manager',   'Principal ERP Architect','+1 (212) 555-0144', 'Boston, MA',   'Leads enterprise ERP migration programs for regulated clients.'],
        [$blueId, $deptIds["$blueId:M&A Advisory"],         'Devon Brooks', 'devon.brooks@bluepeak.example', $pwBlue, 'member',    'Senior Financial Analyst','+1 (212) 555-0149', 'New York, NY', 'Prepares valuation models and due diligence data rooms.'],
        // Nova Digital
        [$novaId, $deptIds["$novaId:AdTech Engineering"],   'Maya Lin',     'maya.lin@novadigital.example',  $pwNova, 'org_admin', 'CTO & Co-Founder',       '+1 (512) 555-0171', 'Austin, TX',   'Architects real-time bidding platforms and oversees Nova Digital workspace.'],
        [$novaId, $deptIds["$novaId:Brand & Design"],       'Sofia Ruiz',   'sofia.ruiz@novadigital.example',$pwNova, 'manager',   'Creative Director',      '+1 (512) 555-0175', 'Austin, TX',   'Leads multi-channel brand systems and campaign launches.'],
        [$novaId, $deptIds["$novaId:AdTech Engineering"],   'Ethan Cole',   'ethan.cole@novadigital.example',$pwNova, 'member',    'Staff Data Engineer',    '+1 (512) 555-0179', 'Denver, CO',   'Builds streaming attribution pipelines and ML feature stores.'],
    ];

    $uid = [];
    foreach ($users as $u) {
        $insUser->execute($u);
        $id = (int)$pdo->lastInsertId();
        $uid[$u[3]] = $id;
        $insMem->execute([$id, $u[0], $u[5]]);
    }

    // 4. Seed Projects across All 3 Organizations
    $insProj = $pdo->prepare(
        "INSERT INTO projects(org_id,dept_id,owner_id,project_key,name,summary,status,priority,visibility,due_date,budget_usd)
         VALUES(?,?,?,?,?,?,?,?,?,?,?)"
    );
    $projDefs = [
        // Acme (IDs 4001-4003)
        [$acmeId, $deptIds["$acmeId:Platform Engineering"], $uid['liam.carter@acme.example'], 'ACME-101', 'Cloud Identity Migration',      'Consolidate SSO and directory provisioning across regional clusters.', 'in_progress', 'high',     'org_wide',   date('Y-m-d', strtotime('+24 days')), 145000.00],
        [$acmeId, $deptIds["$acmeId:Product Management"],   $uid['rachel.kim@acme.example'],  'ACME-102', 'Customer Portal v4 Refresh',    'Redesign enterprise billing and self-service onboarding flows.',       'review',      'medium',   'org_wide',   date('Y-m-d', strtotime('+12 days')), 88000.00],
        [$acmeId, $deptIds["$acmeId:Operations & IT"],      $uid['priya.sharma@acme.example'],'ACME-103', 'Vendor SLA Standardization',    'Audit and standardize SaaS procurement contracts for Q1 renewal.',     'planning',    'low',      'department', date('Y-m-d', strtotime('+45 days')), 32000.00],
        // BluePeak (IDs 4004-4005) — Private Confidential Projects
        [$blueId, $deptIds["$blueId:M&A Advisory"],         $uid['jordan.blake@bluepeak.example'], 'BP-201', 'Project Atlas — Confidential M&A Due Diligence', 'Restricted valuation and acquisition readiness for Horizon Bancorp buyout.', 'in_progress', 'critical', 'restricted', date('Y-m-d', strtotime('+18 days')), 620000.00],
        [$blueId, $deptIds["$blueId:ERP Delivery"],         $uid['hannah.wright@bluepeak.example'],'BP-202', 'Global ERP Ledger Cutover',                     'Multi-subsidiary SAP-to-cloud general ledger migration.',                  'in_progress', 'high',     'org_wide',   date('Y-m-d', strtotime('+35 days')), 310000.00],
        // Nova Digital (IDs 4006-4007) — Private Confidential Projects
        [$novaId, $deptIds["$novaId:AdTech Engineering"],   $uid['maya.lin@novadigital.example'],   'NOVA-301', 'RTB Bidding Engine v3 (Unannounced)', 'Sub-12ms auction engine with proprietary attribution scoring.', 'in_progress', 'critical', 'restricted', date('Y-m-d', strtotime('+28 days')), 490000.00],
        [$novaId, $deptIds["$novaId:Brand & Design"],       $uid['sofia.ruiz@novadigital.example'], 'NOVA-302', 'Q1 Partner Acquisition Campaign',     'Launch creative assets for upcoming enterprise partner reveal.',  'completed',   'medium',   'org_wide',   date('Y-m-d', strtotime('-5 days')),  95000.00],
    ];

    $pid = [];
    foreach ($projDefs as $i => $row) {
        $insProj->execute($row);
        $pid[$i] = (int)$pdo->lastInsertId();
    }

    // 5. Seed Tasks
    $insTask = $pdo->prepare(
        "INSERT INTO tasks(org_id,project_id,assignee_id,created_by,title,description,status,priority,due_date) VALUES(?,?,?,?,?,?,?,?,?)"
    );
    $taskDefs = [
        // Acme
        [$acmeId, $pid[0], $uid['alex.morgan@acme.example'],  $uid['liam.carter@acme.example'], 'Migrate OAuth token issuer keys', 'Rotate signing keys and validate zero-downtime rollover in staging.', 'in_progress', 'urgent', date('Y-m-d', strtotime('+3 days'))],
        [$acmeId, $pid[0], $uid['priya.sharma@acme.example'], $uid['liam.carter@acme.example'], 'Verify regional failover runbook', 'Execute automated DR drill across US-West and US-East nodes.',       'todo',        'high',   date('Y-m-d', strtotime('+9 days'))],
        [$acmeId, $pid[1], $uid['alex.morgan@acme.example'],  $uid['rachel.kim@acme.example'],  'Implement invoice export table',  'Add CSV and PDF invoice export actions to customer billing view.',   'review',      'medium', date('Y-m-d', strtotime('+5 days'))],
        [$acmeId, $pid[1], $uid['rachel.kim@acme.example'],   $uid['rachel.kim@acme.example'],  'Sign off Q4 onboarding copy',     'Review updated welcome emails and enterprise onboarding checklist.',   'done',        'low',    date('Y-m-d', strtotime('-2 days'))],
        // BluePeak (Confidential Tasks)
        [$blueId, $pid[3], $uid['devon.brooks@bluepeak.example'], $uid['jordan.blake@bluepeak.example'], 'Finalize Horizon Bancorp EBITDA adjustments', 'Reconcile Q3 non-recurring charges prior to board term sheet review.', 'in_progress', 'urgent', date('Y-m-d', strtotime('+2 days'))],
        [$blueId, $pid[3], $uid['jordan.blake@bluepeak.example'], $uid['jordan.blake@bluepeak.example'], 'Review confidential executive retention terms', 'Validate golden-parachute and equity vesting schedules for target C-suite.', 'review', 'high', date('Y-m-d', strtotime('+6 days'))],
        [$blueId, $pid[4], $uid['hannah.wright@bluepeak.example'],$uid['hannah.wright@bluepeak.example'],'Validate multi-currency tax mapping', 'Confirm EU VAT reconciliation rules before dry-run cutover.', 'todo', 'medium', date('Y-m-d', strtotime('+14 days'))],
        // Nova Digital (Confidential Tasks)
        [$novaId, $pid[5], $uid['ethan.cole@novadigital.example'], $uid['maya.lin@novadigital.example'], 'Benchmark Kafka auction ingest at 400k msg/s', 'Verify p99 latency under peak campaign burst traffic.', 'in_progress', 'urgent', date('Y-m-d', strtotime('+4 days'))],
        [$novaId, $pid[6], $uid['sofia.ruiz@novadigital.example'], $uid['maya.lin@novadigital.example'], 'Approve press kit & partner co-branding', 'Finalize launch deck for enterprise partner announcement.', 'done', 'medium', date('Y-m-d', strtotime('-6 days'))],
    ];
    foreach ($taskDefs as $row) {
        $insTask->execute($row);
    }

    // 6. Seed Business Documents (Private per Organization)
    $insDoc = $pdo->prepare(
        "INSERT INTO documents(org_id,project_id,author_id,category,classification,title,summary,content,updated_at) VALUES(?,?,?,?,?,?,?,?,?)"
    );
    $docDefs = [
        // Acme (IDs 8001-8002)
        [$acmeId, $pid[0], $uid['liam.carter@acme.example'], 'Engineering', 'Internal', 'Cloud Identity Architecture Spec v2.1', 'Token lifecycle, regional failover, and service mesh topology.', "Document Owner: Platform Engineering (Acme Technologies)\n\n1. Scope\nDefines multi-region OIDC token signing, session revocation, and automated key rotation for Acme Cloud services.\n\n2. Rollout Milestones\n- Phase 1: Staging cluster validation\n- Phase 2: Canary tenant migration\n- Phase 3: Full production cutover", date('Y-m-d H:i:s', strtotime('-2 days'))],
        [$acmeId, $pid[1], $uid['rachel.kim@acme.example'],  'Strategy',    'Internal', 'Q4 Enterprise Product Roadmap',         'Prioritized deliverables for Customer Portal v4 and billing.', "Acme Technologies — Q4 Product Priorities\n\n- Self-service SSO setup wizard\n- Automated quarterly usage exports\n- Role-based invoice approval workflows", date('Y-m-d H:i:s', strtotime('-5 days'))],
        // BluePeak (IDs 8003-8004)
        [$blueId, $pid[3], $uid['jordan.blake@bluepeak.example'], 'Finance', 'Confidential', 'Project Atlas — Horizon Bancorp Valuation Memo', 'Confidential acquisition pricing range ($410M–$445M) and synergy model.', "STRICTLY CONFIDENTIAL — BLUEPEAK SOLUTIONS M&A ADVISORY\n\nTarget: Horizon Bancorp Regional Holdings\nProposed Enterprise Value: \$428,000,000 (11.4x Adj. EBITDA)\nClosing Target: Q1 Board Vote\n\nKey Findings:\n- Core deposit base shows 14% YoY retention growth.\n- Technology integration requires \$18.5M post-close capex.", date('Y-m-d H:i:s', strtotime('-1 day'))],
        [$blueId, $pid[3], $uid['devon.brooks@bluepeak.example'], 'Legal',   'Restricted',   'Executive Retention & Severance Schedule',        'Private compensation terms for acquired leadership team.', "RESTRICTED — BLUEPEAK SOLUTIONS\n\nRetention Pool Allocation: \$14.2M over 24 months.\nChange-of-control acceleration clauses verified by outside counsel.", date('Y-m-d H:i:s', strtotime('-3 days'))],
        // Nova Digital (IDs 8005-8006)
        [$novaId, $pid[5], $uid['maya.lin@novadigital.example'], 'Engineering', 'Confidential', 'Proprietary RTB Bidding Algorithm Patent Draft', 'Unpublished scoring model and latency optimization architecture.', "CONFIDENTIAL — NOVA DIGITAL IP FILING\n\nTitle: Low-Latency Predictive Bid Shading in Multi-Exchange Auctions\n\nSummary:\nDescribes Nova Digital's proprietary gradient-boosted bid shading model achieving 19% margin improvement at sub-8ms inference.", date('Y-m-d H:i:s', strtotime('-1 day'))],
        [$novaId, $pid[6], $uid['sofia.ruiz@novadigital.example'], 'Strategy',   'Internal',     'Enterprise Partner Co-Marketing Brief',           'Creative guidelines and launch calendar.', "Nova Digital Brand & Design\n\nApproved visual system, typography tokens, and embargoed press schedule.", date('Y-m-d H:i:s', strtotime('-4 days'))],
    ];
    foreach ($docDefs as $row) {
        $insDoc->execute($row);
    }

    // 7. Seed Project Collaboration Comments
    $insCom = $pdo->prepare("INSERT INTO project_comments(org_id,project_id,author_id,body) VALUES(?,?,?,?)");
    $insCom->execute([$acmeId, $pid[0], $uid['liam.carter@acme.example'], 'Staging key rotation passed integration suite. @Alex please confirm token TTL metrics before Friday review.']);
    $insCom->execute([$acmeId, $pid[0], $uid['alex.morgan@acme.example'], 'Confirmed — p99 token verification sits at 3.2ms across all three availability zones.']);
    $insCom->execute([$blueId, $pid[3], $uid['jordan.blake@bluepeak.example'], 'Remind team: keep Horizon Bancorp deal terms inside this restricted workspace until Friday board briefing.']);
    $insCom->execute([$novaId, $pid[5], $uid['maya.lin@novadigital.example'], 'Patent counsel requested updated latency benchmarks for Section 4 before provisional filing.']);

    // 8. Seed Activity & Notifications
    $insAct = $pdo->prepare("INSERT INTO activity_logs(org_id,user_id,action,target_type,target_id,summary) VALUES(?,?,?,?,?,?)");
    $insAct->execute([$acmeId, $uid['alex.morgan@acme.example'],  'TASK_UPDATED',    'project', $pid[0], 'Updated progress on Migrate OAuth token issuer keys']);
    $insAct->execute([$acmeId, $uid['rachel.kim@acme.example'],   'DOC_PUBLISHED',   'document', 8002,   'Published Q4 Enterprise Product Roadmap']);
    $insAct->execute([$blueId, $uid['jordan.blake@bluepeak.example'],'DOC_PUBLISHED','document', 8003,   'Uploaded Project Atlas — Horizon Bancorp Valuation Memo']);
    $insAct->execute([$novaId, $uid['maya.lin@novadigital.example'], 'DOC_PUBLISHED','document', 8005,   'Drafted Proprietary RTB Bidding Algorithm Patent Draft']);

    $insNotif = $pdo->prepare("INSERT INTO notifications(org_id,user_id,category,title,message,is_read,created_at) VALUES(?,?,?,?,?,?,?)");
    $insNotif->execute([$acmeId, $uid['alex.morgan@acme.example'], 'task',     'Assigned: Migrate OAuth token issuer keys', 'Liam Carter assigned you an urgent task in Cloud Identity Migration.', 0, date('Y-m-d H:i:s', strtotime('-3 hours'))]);
    $insNotif->execute([$acmeId, $uid['alex.morgan@acme.example'], 'project',  'Comment in Cloud Identity Migration', 'Liam Carter mentioned you in the project discussion thread.', 0, date('Y-m-d H:i:s', strtotime('-2 hours'))]);
    $insNotif->execute([$acmeId, $uid['rachel.kim@acme.example'],  'document', 'Architecture spec updated', 'Liam Carter updated Cloud Identity Architecture Spec v2.1.', 1, date('Y-m-d H:i:s', strtotime('-1 day'))]);

    // 9. Default Access Mode & Initial Audit Log
    $pdo->prepare("INSERT IGNORE INTO app_settings(setting_key, setting_value) VALUES('auth_mode', 'vulnerable')")->execute();
    $pdo->prepare("INSERT INTO audit_logs(org_id,user_id,user_email,user_role,action,resource,outcome,ip_addr,details) VALUES(?,?,?,?,?,?,?,?,?)")
        ->execute([$acmeId, $uid['rachel.kim@acme.example'], 'rachel.kim@acme.example', 'org_admin', 'WORKSPACE_INIT', '/app/admin/permissions', 'info', '127.0.0.1', 'WorkSphere multi-tenant platform initialized']);
}

/* ── HELPERS ──────────────────────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $slice = array_slice($parts, 0, 2);
    return strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), $slice)));
}

/* ── AUTHENTICATION, TENANT CONTEXT & AUTHORIZATION ───────── */
function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['ws_uid'])) {
        $st = db()->prepare(
            "SELECT u.*, d.name AS dept_name
             FROM users u
             LEFT JOIN departments d ON d.id = u.dept_id
             WHERE u.id = ?"
        );
        $st->execute([$_SESSION['ws_uid']]);
        $row = $st->fetch();
        if ($row && ($row['status'] ?? 'active') === 'active') {
            $u = $row;
        }
    }
    return $u;
}

function user_organizations(int $uid): array {
    $st = db()->prepare(
        "SELECT o.*, m.role AS membership_role
         FROM org_memberships m
         JOIN organizations o ON o.id = m.org_id
         WHERE m.user_id = ?
         ORDER BY o.id"
    );
    $st->execute([$uid]);
    return $st->fetchAll();
}

function current_org(): ?array {
    static $org = false;
    if ($org !== false) return $org;
    $u = user();
    if (!$u) {
        $org = null;
        return null;
    }
    $targetOrgId = (int)($_SESSION['ws_org_id'] ?? $u['org_id']);
    $st = db()->prepare("SELECT * FROM organizations WHERE id=?");
    $st->execute([$targetOrgId]);
    $row = $st->fetch();
    if (!$row) {
        $st->execute([(int)$u['org_id']]);
        $row = $st->fetch();
    }
    $org = $row ?: null;
    return $org;
}

function current_org_id(): int {
    $o = current_org();
    return $o ? (int)$o['id'] : 0;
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
        flash('info', 'Please sign in to access your WorkSphere workspace.');
        redirect('login');
    }
    return $u;
}

function require_org_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'org_admin') {
        audit_log('ADMIN_ACCESS_DENIED', $_SERVER['REQUEST_URI'] ?? '/', 'denied', 'User role ' . $u['role'] . ' attempted organization admin access');
        page_403('Organization Administrator privileges are required to access this governance section.');
        exit;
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
        db()->prepare("INSERT INTO audit_logs(org_id,user_id,user_email,user_role,action,resource,outcome,ip_addr,details) VALUES(?,?,?,?,?,?,?,?,?)")
            ->execute([
                $u ? (int)$u['org_id'] : null,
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
    }
}

function log_activity(string $action, string $targetType, ?int $targetId, string $summary): void {
    $u = user();
    if (!$u) return;
    try {
        db()->prepare("INSERT INTO activity_logs(org_id,user_id,action,target_type,target_id,summary) VALUES(?,?,?,?,?,?)")
            ->execute([current_org_id(), (int)$u['id'], $action, $targetType, $targetId, mb_substr($summary, 0, 255)]);
    } catch (Throwable) {
    }
}

/**
 * Multi-tenant authorization gate for organization-scoped objects (projects, tasks,
 * documents, employee profiles, and tenant API queries).
 *   - In "vulnerable" mode: checks authentication only (missing tenant org_id check).
 *   - In "secure" reference mode: enforces $resourceOrgId === current_org_id(),
 *     returning HTTP 403 and logging TENANT_ISOLATION_DENIED.
 */
function authorize_tenant_object(int $resourceOrgId, string $resourceType, int $resourceId, bool $is_api = false): array {
    $u = require_login($is_api);
    $callerOrg = current_org_id();
    $reqPath = $_SERVER['REQUEST_URI'] ?? '/';

    if (!is_secure_mode()) {
        // INTENTIONAL LAB VULNERABILITY: Authentication is verified, but server-side
        // tenant isolation ($resourceOrgId === $callerOrg) is omitted.
        if ($resourceOrgId !== $callerOrg) {
            audit_log('CROSS_TENANT_' . strtoupper($resourceType) . '_READ', $reqPath, 'allowed', "Org #$callerOrg accessed $resourceType #$resourceId owned by Org #$resourceOrgId");
        }
        return $u;
    }

    // SECURE REFERENCE IMPLEMENTATION:
    if ($resourceOrgId !== $callerOrg) {
        audit_log('TENANT_ISOLATION_DENIED', $reqPath, 'denied', "Blocked Org #$callerOrg user #{$u['id']} from $resourceType #$resourceId in Org #$resourceOrgId");
        if ($is_api) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            exit(json_encode(['error' => 'Forbidden: resource belongs to another organization', 'code' => 403]));
        }
        page_403('Access restricted. This ' . $resourceType . ' belongs to a different organization workspace.');
        exit;
    }

    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['ws_csrf'])) {
        $_SESSION['ws_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['ws_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void {
    if (!hash_equals($_SESSION['ws_csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(400);
        flash('error', 'Your session expired. Please submit the form again.');
        redirect(ltrim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE)), '/'));
    }
}

db();
