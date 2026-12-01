<?php
/*
 * FinPay Digital Banking — Core Configuration, Schema, Synthetic Seed & Authorization
 *
 * Educational Lab Reference (do not expose in UI):
 *   - Category: Improper Access Control (Horizontal Privilege Escalation / IDOR)
 *   - Default mode ("vulnerable"): Customer detail/statement/API endpoints verify
 *     authentication (require_login) without validating object ownership against
 *     the logged-in customer's user_id.
 *   - Reference mode ("secure"): Enforces strict ownership validation across all
 *     account, transaction, statement, and JSON API endpoints, returning HTTP 403
 *     and logging blocked attempts to audit_logs.
 *
 * Fictional Seed Accounts:
 *   - Customer (Primary): mathieu.laurent@finpay.example / FinPay@2026
 *   - Customer 2:         elena.vance@finpay.example     / FinPay@2026
 *   - Customer 3:         marcus.chen@finpay.example     / FinPay@2026
 *   - Customer 4:         sophia.patel@finpay.example    / FinPay@2026
 *   - Bank Admin:         admin@finpay.example           / Admin@2026
 */
const LEGACY_BASE = '/subdomains/finpay';
const DB_NAME     = 'finpay_bank';
const BRAND_NAME  = 'FinPay';

(function () {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'finpay.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($p === LEGACY_BASE || str_starts_with($p, LEGACY_BASE . '/'))) {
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
session_name('fp_session');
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
    $pdo->query("SELECT GET_LOCK('finpay_seed', 20)")->fetchAll();
    try {
        if ($reset) {
            foreach (['audit_logs', 'support_tickets', 'notifications', 'beneficiaries', 'statements', 'transactions', 'cards', 'accounts', 'app_settings', 'users'] as $tbl) {
                $pdo->exec("DROP TABLE IF EXISTS `$tbl`");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            customer_ref VARCHAR(20) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
            phone VARCHAR(30) NOT NULL DEFAULT '',
            dob DATE NULL,
            address VARCHAR(255) NOT NULL DEFAULT '',
            city VARCHAR(80) NOT NULL DEFAULT '',
            country VARCHAR(80) NOT NULL DEFAULT 'United States',
            kyc_status ENUM('verified','pending') NOT NULL DEFAULT 'verified',
            two_fa_enabled TINYINT(1) NOT NULL DEFAULT 0,
            monthly_transfer_limit DECIMAL(12,2) NOT NULL DEFAULT 10000.00,
            notif_prefs VARCHAR(255) NOT NULL DEFAULT 'tx_alerts,statement_ready,security_alerts',
            status ENUM('active','frozen') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) AUTO_INCREMENT=1001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            account_name VARCHAR(80) NOT NULL,
            account_type ENUM('checking','savings','multi_currency') NOT NULL DEFAULT 'checking',
            account_number VARCHAR(32) NOT NULL UNIQUE,
            iban VARCHAR(40) NOT NULL,
            routing_number VARCHAR(20) NOT NULL,
            currency VARCHAR(6) NOT NULL DEFAULT 'USD',
            balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            interest_rate DECIMAL(4,2) NOT NULL DEFAULT 0.00,
            status ENUM('active','frozen','closed') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        ) AUTO_INCREMENT=2001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS cards (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            account_id INT NOT NULL,
            card_label VARCHAR(60) NOT NULL,
            card_type ENUM('virtual','physical') NOT NULL DEFAULT 'virtual',
            network ENUM('Visa','Mastercard') NOT NULL DEFAULT 'Visa',
            last4 VARCHAR(4) NOT NULL,
            expiry VARCHAR(7) NOT NULL,
            theme VARCHAR(20) NOT NULL DEFAULT 'cobalt',
            spending_limit DECIMAL(10,2) NOT NULL DEFAULT 3000.00,
            online_payments TINYINT(1) NOT NULL DEFAULT 1,
            international_payments TINYINT(1) NOT NULL DEFAULT 1,
            status ENUM('active','frozen') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id),
            FOREIGN KEY(account_id) REFERENCES accounts(id)
        ) AUTO_INCREMENT=3001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS transactions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT NOT NULL,
            user_id INT NOT NULL,
            tx_ref VARCHAR(32) NOT NULL UNIQUE,
            direction ENUM('debit','credit') NOT NULL,
            tx_type ENUM('Purchase','Transfer','Deposit','Bill Payment','Salary','Refund','Withdrawal') NOT NULL DEFAULT 'Purchase',
            category VARCHAR(40) NOT NULL DEFAULT 'General',
            counterparty VARCHAR(120) NOT NULL,
            counterparty_account VARCHAR(40) NOT NULL DEFAULT '',
            description VARCHAR(255) NOT NULL DEFAULT '',
            amount DECIMAL(12,2) NOT NULL,
            balance_after DECIMAL(14,2) NOT NULL,
            status ENUM('completed','pending','reversed') NOT NULL DEFAULT 'completed',
            occurred_at DATETIME NOT NULL,
            INDEX(account_id),
            INDEX(user_id),
            FOREIGN KEY(account_id) REFERENCES accounts(id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        ) AUTO_INCREMENT=10401");

        $pdo->exec("CREATE TABLE IF NOT EXISTS statements (
            id INT AUTO_INCREMENT PRIMARY KEY,
            account_id INT NOT NULL,
            user_id INT NOT NULL,
            statement_ref VARCHAR(32) NOT NULL UNIQUE,
            period_label VARCHAR(40) NOT NULL,
            period_start DATE NOT NULL,
            period_end DATE NOT NULL,
            opening_balance DECIMAL(14,2) NOT NULL,
            total_credits DECIMAL(14,2) NOT NULL,
            total_debits DECIMAL(14,2) NOT NULL,
            closing_balance DECIMAL(14,2) NOT NULL,
            generated_at DATETIME NOT NULL,
            INDEX(account_id),
            INDEX(user_id),
            FOREIGN KEY(account_id) REFERENCES accounts(id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        ) AUTO_INCREMENT=5001");

        $pdo->exec("CREATE TABLE IF NOT EXISTS beneficiaries (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            name VARCHAR(100) NOT NULL,
            nickname VARCHAR(60) NOT NULL DEFAULT '',
            bank_name VARCHAR(100) NOT NULL,
            account_number VARCHAR(36) NOT NULL,
            routing_code VARCHAR(20) NOT NULL DEFAULT '',
            is_quick TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            category ENUM('transaction','statement','security','account') NOT NULL DEFAULT 'transaction',
            title VARCHAR(140) NOT NULL,
            message VARCHAR(255) NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            INDEX(user_id),
            FOREIGN KEY(user_id) REFERENCES users(id)
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS support_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NULL,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            topic VARCHAR(80) NOT NULL,
            message TEXT NOT NULL,
            status ENUM('open','resolved') NOT NULL DEFAULT 'open',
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

        if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('finpay_seed')")->fetchAll();
    }
}

function seed(PDO $pdo): void {
    $pwCustomer = password_hash('FinPay@2026', PASSWORD_DEFAULT);
    $pwAdmin    = password_hash('Admin@2026', PASSWORD_DEFAULT);

    // 1. Seed Fictional Customers & Admin
    $insUser = $pdo->prepare(
        "INSERT INTO users(customer_ref,name,email,password_hash,role,phone,dob,address,city,country,kyc_status,two_fa_enabled,monthly_transfer_limit)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );

    $customers = [
        ['FP-884012', 'Mathieu Laurent', 'mathieu.laurent@finpay.example', $pwCustomer, 'customer', '+1 (415) 555-0132', '1992-04-18', '742 Cedar Ridge Ave, Apt 4B', 'San Francisco', 'United States', 'verified', 0, 10000.00],
        ['FP-884019', 'Elena Vance',     'elena.vance@finpay.example',     $pwCustomer, 'customer', '+1 (212) 555-0184', '1988-09-25', '210 Mercer St, Suite 904',     'New York',      'United States', 'verified', 1, 25000.00],
        ['FP-884027', 'Marcus Chen',     'marcus.chen@finpay.example',     $pwCustomer, 'customer', '+1 (206) 555-0161', '1990-12-03', '1408 Pinehurst Way',           'Seattle',       'United States', 'verified', 1, 15000.00],
        ['FP-884034', 'Sophia Patel',    'sophia.patel@finpay.example',    $pwCustomer, 'customer', '+1 (312) 555-0147', '1994-07-11', '88 W Monroe St, Unit 12A',     'Chicago',       'United States', 'verified', 0, 12000.00],
        ['FP-100001', 'Claire Sterling', 'admin@finpay.example',           $pwAdmin,    'admin',    '+1 (415) 555-0199', '1983-02-14', 'FinPay Operations Center',     'San Francisco', 'United States', 'verified', 1, 50000.00],
    ];

    $uid = [];
    foreach ($customers as $row) {
        $insUser->execute($row);
        $uid[$row[2]] = (int)$pdo->lastInsertId();
    }

    $mId = $uid['mathieu.laurent@finpay.example'];
    $eId = $uid['elena.vance@finpay.example'];
    $cId = $uid['marcus.chen@finpay.example'];
    $sId = $uid['sophia.patel@finpay.example'];

    // 2. Seed Bank Accounts
    $insAcct = $pdo->prepare(
        "INSERT INTO accounts(user_id,account_name,account_type,account_number,iban,routing_number,currency,balance,interest_rate)
         VALUES(?,?,?,?,?,?,?,?,?)"
    );

    $acctDefs = [
        // Mathieu (Primary customer)
        [$mId, 'Everyday Checking',      'checking',       '4091-8820-9315', 'FP48FINP0010409188209315', '021000914', 'USD', 3524.60,  0.40],
        [$mId, 'Reserve Savings',        'savings',        '4091-8820-4563', 'FP48FINP0010409188204563', '021000914', 'USD', 12840.00, 4.25],
        [$mId, 'EUR Travel Account',     'multi_currency', '4091-8820-3412', 'FP48FINP0010409188203412', '021000914', 'EUR', 1676.11,  1.10],
        // Elena (Other customer — private corporate/wealth balances)
        [$eId, 'Executive Checking',     'checking',       '5180-4410-7712', 'FP82FINP0010518044107712', '021000914', 'USD', 48920.45, 0.75],
        [$eId, 'Treasury Savings Vault', 'savings',        '5180-4410-9904', 'FP82FINP0010518044109904', '021000914', 'USD', 142500.00, 4.50],
        // Marcus
        [$cId, 'Personal Checking',      'checking',       '6290-3302-1184', 'FP19FINP0010629033021184', '021000914', 'USD', 9310.80,  0.40],
        // Sophia
        [$sId, 'Smart Checking',         'checking',       '7304-1195-6620', 'FP64FINP0010730411956620', '021000914', 'USD', 6415.20,  0.40],
    ];

    $aid = [];
    foreach ($acctDefs as $i => $row) {
        $insAcct->execute($row);
        $aid[$i] = (int)$pdo->lastInsertId();
    }

    // 3. Seed Debit Cards
    $insCard = $pdo->prepare(
        "INSERT INTO cards(user_id,account_id,card_label,card_type,network,last4,expiry,theme,spending_limit,online_payments,international_payments)
         VALUES(?,?,?,?,?,?,?,?,?,?,?)"
    );
    $insCard->execute([$mId, $aid[0], 'FinPay Cobalt Debit',   'physical', 'Visa',       '9315', '09/29', 'cobalt',   5000.00, 1, 1]);
    $insCard->execute([$mId, $aid[0], 'Online Shopping Card',  'virtual',  'Mastercard', '3412', '04/28', 'violet',   2000.00, 1, 0]);
    $insCard->execute([$mId, $aid[1], 'Reserve Access Card',   'virtual',  'Visa',       '4563', '11/28', 'crimson',  3500.00, 1, 1]);
    $insCard->execute([$eId, $aid[3], 'Executive Metal Debit', 'physical', 'Visa',       '7712', '08/29', 'slate',    15000.00, 1, 1]);
    $insCard->execute([$cId, $aid[5], 'Everyday Debit',        'physical', 'Mastercard', '1184', '06/28', 'cobalt',   4000.00, 1, 1]);

    // 4. Seed Synthetic Transactions across Customers (chronological realistic ledger)
    $insTx = $pdo->prepare(
        "INSERT INTO transactions(account_id,user_id,tx_ref,direction,tx_type,category,counterparty,counterparty_account,description,amount,balance_after,status,occurred_at)
         VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)"
    );

    $txData = [
        // Mathieu Everyday Checking ($aid[0])
        [$aid[0], $mId, 'FP-TX-801101', 'credit', 'Salary',       'Income',        'Northstar Cloud Inc.',     'ACH-992014', 'Monthly payroll direct deposit',         3200.00, 4695.03, 'completed', date('Y-m-d 09:00:00', strtotime('-14 days'))],
        [$aid[0], $mId, 'FP-TX-801102', 'debit',  'Bill Payment', 'Utilities',     'Pacific Grid Energy',      'UTIL-4410',  'Electric & gas monthly autopay',          142.50, 4552.53, 'completed', date('Y-m-d 10:22:00', strtotime('-11 days'))],
        [$aid[0], $mId, 'FP-TX-801103', 'debit',  'Purchase',     'Groceries',     'FreshMarket Grocers',      'POS-78412',  'Weekly grocery checkout',                  86.40, 4466.13, 'completed', date('Y-m-d 18:15:00', strtotime('-8 days'))],
        [$aid[0], $mId, 'FP-TX-801104', 'debit',  'Transfer',     'Transfers',     'Jacob Miller',             '4091-1182',  'Shared dinner & concert split',            75.00, 4391.13, 'completed', date('Y-m-d 20:40:00', strtotime('-5 days'))],
        [$aid[0], $mId, 'FP-TX-801105', 'debit',  'Purchase',     'Electronics',   'Apex Electronics Store',   'POS-99104',  'USB-C dock and accessories',              999.00, 3392.13, 'completed', date('Y-m-d 15:17:00', strtotime('-1 day'))],
        [$aid[0], $mId, 'FP-TX-801106', 'debit',  'Purchase',     'Groceries',     'Metro Fresh Market',       'POS-31209',  'Organic produce & bakery',                 23.75, 3368.38, 'completed', date('Y-m-d 17:45:00', strtotime('-1 day'))],
        [$aid[0], $mId, 'FP-TX-801107', 'debit',  'Purchase',     'Transport',     'CityFuel Station #14',     'POS-55210',  'Fuel & convenience stop',                  15.13, 3353.25, 'completed', date('Y-m-d 08:44:00')],
        [$aid[0], $mId, 'FP-TX-801108', 'credit', 'Transfer',     'Transfers',     'Claire Laurent',           '4091-2204',  'Family reimbursement transfer',           200.00, 3553.25, 'completed', date('Y-m-d 09:21:00')],
        [$aid[0], $mId, 'FP-TX-801109', 'debit',  'Purchase',     'Shopping',      'Stride Athletics',         'POS-88240',  'Running shoes purchase',                   28.65, 3524.60, 'completed', date('Y-m-d 11:45:00')],

        // Mathieu Reserve Savings ($aid[1])
        [$aid[1], $mId, 'FP-TX-801201', 'credit', 'Deposit',      'Savings',       'Automated Savings Rule',   'INT-4563',   'Monthly scheduled reserve transfer',      840.00, 12801.40, 'completed', date('Y-m-d 08:00:00', strtotime('-10 days'))],
        [$aid[1], $mId, 'FP-TX-801202', 'credit', 'Deposit',      'Interest',      'FinPay Interest Payout',   'INT-POOL',   'Monthly 4.25% APY interest credit',        38.60, 12840.00, 'completed', date('Y-m-d 00:05:00', strtotime('-2 days'))],

        // Elena Executive Checking ($aid[3]) — private financial records belonging to Elena Vance
        [$aid[3], $eId, 'FP-TX-802101', 'credit', 'Salary',       'Income',        'Vance Advisory Partners',  'WIRE-88401', 'Partner quarterly distribution',         28500.00, 54210.45, 'completed', date('Y-m-d 11:00:00', strtotime('-9 days'))],
        [$aid[3], $eId, 'FP-TX-802102', 'debit',  'Bill Payment', 'Housing',       'Mercer Residence HOA',     'ACH-77102',  'Monthly condominium assessment',          2450.00, 51760.45, 'completed', date('Y-m-d 14:10:00', strtotime('-6 days'))],
        [$aid[3], $eId, 'FP-TX-802103', 'debit',  'Transfer',     'Investments',   'Aegis Private Brokerage',  'WIRE-99402', 'Index portfolio funding wire',            2840.00, 48920.45, 'completed', date('Y-m-d 16:30:00', strtotime('-2 days'))],

        // Marcus Personal Checking ($aid[5])
        [$aid[5], $cId, 'FP-TX-803101', 'credit', 'Salary',       'Income',        'Cascadia Software Labs',   'ACH-55120',  'Bi-weekly engineering salary',            4150.00, 10200.80, 'completed', date('Y-m-d 09:00:00', strtotime('-7 days'))],
        [$aid[5], $cId, 'FP-TX-803102', 'debit',  'Bill Payment', 'Utilities',     'Northwest Fiber Telecom',  'UTIL-1204',  'Gigabit fiber internet plan',               89.00, 10111.80, 'completed', date('Y-m-d 12:15:00', strtotime('-4 days'))],
        [$aid[5], $cId, 'FP-TX-803103', 'debit',  'Purchase',     'Travel',        'Pacific Air Lines',        'POS-66120',  'Round-trip flight booking SFO-SEA',        801.00,  9310.80, 'completed', date('Y-m-d 19:20:00', strtotime('-1 day'))],

        // Sophia Smart Checking ($aid[6])
        [$aid[6], $sId, 'FP-TX-804101', 'credit', 'Salary',       'Income',        'Lakefront Design Studio',  'ACH-33190',  'Client retainer settlement',              3800.00, 6890.20, 'completed', date('Y-m-d 10:00:00', strtotime('-6 days'))],
        [$aid[6], $sId, 'FP-TX-804102', 'debit',  'Purchase',     'Dining',        'Bistro Monroe',            'POS-44108',  'Team client lunch',                        145.00, 6745.20, 'completed', date('Y-m-d 13:30:00', strtotime('-3 days'))],
        [$aid[6], $sId, 'FP-TX-804103', 'debit',  'Bill Payment', 'Insurance',     'Horizon Mutual Health',    'ACH-22019',  'Monthly health coverage premium',          330.00, 6415.20, 'completed', date('Y-m-d 08:15:00', strtotime('-1 day'))],
    ];

    foreach ($txData as $row) {
        $insTx->execute($row);
    }

    // 5. Seed Monthly Account Statements
    $insStmt = $pdo->prepare(
        "INSERT INTO statements(account_id,user_id,statement_ref,period_label,period_start,period_end,opening_balance,total_credits,total_debits,closing_balance,generated_at)
         VALUES(?,?,?,?,?,?,?,?,?,?,?)"
    );
    $prevMonthStart = date('Y-m-01', strtotime('first day of last month'));
    $prevMonthEnd   = date('Y-m-t', strtotime('last day of last month'));
    $prevLabel      = date('F Y', strtotime('first day of last month'));
    $currMonthStart = date('Y-m-01');
    $currMonthEnd   = date('Y-m-d');
    $currLabel      = date('F Y') . ' (Cycle-to-Date)';

    $stmtRows = [
        [$aid[0], $mId, 'STMT-' . date('Ym', strtotime($prevMonthStart)) . '-9315', $prevLabel, $prevMonthStart, $prevMonthEnd, 1890.40, 3200.00, 3595.37, 1495.03, date('Y-m-02 06:00:00')],
        [$aid[0], $mId, 'STMT-' . date('Ym') . '-9315', $currLabel, $currMonthStart, $currMonthEnd, 1495.03, 3400.00, 1370.43, 3524.60, date('Y-m-d 06:00:00')],
        [$aid[1], $mId, 'STMT-' . date('Ym', strtotime($prevMonthStart)) . '-4563', $prevLabel, $prevMonthStart, $prevMonthEnd, 11120.00, 841.40, 0.00, 11961.40, date('Y-m-02 06:00:00')],
        // Elena's private statements (IDs 5004, 5005)
        [$aid[3], $eId, 'STMT-' . date('Ym', strtotime($prevMonthStart)) . '-7712', $prevLabel, $prevMonthStart, $prevMonthEnd, 31400.00, 19500.00, 25189.55, 25710.45, date('Y-m-02 06:00:00')],
        [$aid[3], $eId, 'STMT-' . date('Ym') . '-7712', $currLabel, $currMonthStart, $currMonthEnd, 25710.45, 28500.00, 5290.00, 48920.45, date('Y-m-d 06:00:00')],
        // Marcus's private statement (ID 5006)
        [$aid[5], $cId, 'STMT-' . date('Ym') . '-1184', $currLabel, $currMonthStart, $currMonthEnd, 6050.80, 4150.00, 890.00, 9310.80, date('Y-m-d 06:00:00')],
        // Sophia's private statement (ID 5007)
        [$aid[6], $sId, 'STMT-' . date('Ym') . '-6620', $currLabel, $currMonthStart, $currMonthEnd, 3090.20, 3800.00, 475.00, 6415.20, date('Y-m-d 06:00:00')],
    ];
    foreach ($stmtRows as $row) {
        $insStmt->execute($row);
    }

    // 6. Seed Saved Beneficiaries
    $insBen = $pdo->prepare("INSERT INTO beneficiaries(user_id,name,nickname,bank_name,account_number,routing_code,is_quick) VALUES(?,?,?,?,?,?,?)");
    $insBen->execute([$mId, 'Jacob Miller',   'Jacob',        'FinPay Digital Bank', '4091-1182-3309', '021000914', 1]);
    $insBen->execute([$mId, 'Claire Laurent', 'Mom',          'FinPay Digital Bank', '4091-2204-8812', '021000914', 1]);
    $insBen->execute([$mId, 'Pacific Grid Energy', 'Power Co.', 'Metro Clearing Bank', '8840-2201-9914', '121000358', 0]);
    $insBen->execute([$eId, 'Aegis Private Brokerage', 'Brokerage', 'Aegis Custody N.A.', '9940-8810-4401', '021000021', 1]);

    // 7. Seed Notifications
    $insNotif = $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read,created_at) VALUES(?,?,?,?,?,?)");
    $insNotif->execute([$mId, 'transaction', 'Transfer received: +$200.00', 'Claire Laurent sent $200.00 to Everyday Checking (•••• 9315).', 0, date('Y-m-d 09:21:00')]);
    $insNotif->execute([$mId, 'statement',   'Monthly statement ready', 'Your ' . $prevLabel . ' statement for Everyday Checking is available to download.', 0, date('Y-m-d 06:00:00', strtotime('-2 days'))]);
    $insNotif->execute([$mId, 'security',    'Enable Two-Factor Verification', 'Add an extra layer of protection to online card approvals and wire transfers.', 1, date('Y-m-d 11:00:00', strtotime('-7 days'))]);
    $insNotif->execute([$eId, 'transaction', 'Wire settlement completed', 'Outgoing transfer of $2,840.00 to Aegis Private Brokerage cleared.', 0, date('Y-m-d 16:31:00', strtotime('-2 days'))]);

    // 8. Default Access Control Policy & Initial Audit Trail
    $pdo->prepare("INSERT IGNORE INTO app_settings(setting_key, setting_value) VALUES('auth_mode', 'vulnerable')")->execute();
    $pdo->prepare("INSERT INTO audit_logs(user_id,user_email,user_role,action,resource,outcome,ip_addr,details) VALUES(?,?,?,?,?,?,?,?)")
        ->execute([null, 'admin@finpay.example', 'admin', 'SYSTEM_INIT', '/admin/security', 'info', '127.0.0.1', 'FinPay banking environment initialized']);
}

/* ── HELPERS & FORMATTING ─────────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }

function money(float $amount, string $currency = 'USD', bool $signed = false, string $dir = 'debit'): string {
    $sym = match ($currency) {
        'EUR' => '€',
        'GBP' => '£',
        default => '$',
    };
    $fmt = $sym . number_format(abs($amount), 2);
    if (!$signed) return $fmt;
    return ($dir === 'credit' ? '+' : '-') . $fmt;
}

function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $slice = array_slice($parts, 0, 2);
    return strtoupper(implode('', array_map(fn($w) => mb_substr($w, 0, 1), $slice)));
}

/* ── SESSION, AUTHENTICATION & AUTHORIZATION ──────────────── */
function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['fp_uid'])) {
        $st = db()->prepare("SELECT * FROM users WHERE id=?");
        $st->execute([$_SESSION['fp_uid']]);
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
        flash('info', 'Please sign in to access your FinPay account.');
        redirect('login');
    }
    return $u;
}

function require_role(array $roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        audit_log('ACCESS_DENIED', $_SERVER['REQUEST_URI'] ?? '/', 'denied', 'Role ' . $u['role'] . ' attempted restricted access');
        page_403('Your account does not have permission to access this administrative section.');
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
        db()->prepare("INSERT INTO audit_logs(user_id,user_email,user_role,action,resource,outcome,ip_addr,details) VALUES(?,?,?,?,?,?,?,?)")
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
    }
}

/**
 * Authorization enforcement helper for customer financial objects (accounts, transactions, statements).
 *   - In "vulnerable" mode: verifies authentication only, omitting object ownership validation.
 *   - In "secure" reference mode: enforces strict object ownership (owner_id === caller_id or admin),
 *     denying cross-customer horizontal access with HTTP 403 and logging to audit_logs.
 */
function authorize_customer_object(int $ownerId, string $objectType, int $objectId, bool $is_api = false): array {
    $u = require_login($is_api);
    $reqPath = $_SERVER['REQUEST_URI'] ?? '/';

    if (!is_secure_mode()) {
        // INTENTIONAL LAB VULNERABILITY: Authentication is checked, but object
        // ownership ($ownerId === $u['id']) is not enforced on the backend.
        if ($ownerId !== (int)$u['id'] && $u['role'] !== 'admin') {
            audit_log('IDOR_' . strtoupper($objectType) . '_READ', $reqPath, 'allowed', "Cross-customer read of $objectType #$objectId (owner #$ownerId)");
        }
        return $u;
    }

    // SECURE REFERENCE IMPLEMENTATION:
    if ($u['role'] !== 'admin' && $ownerId !== (int)$u['id']) {
        audit_log('OWNERSHIP_DENIED', $reqPath, 'denied', "Blocked user #{$u['id']} from $objectType #$objectId owned by #$ownerId");
        if ($is_api) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            exit(json_encode(['error' => 'Forbidden: you do not own this financial resource', 'code' => 403]));
        }
        page_403('Access restricted. You are not authorized to view another customer\'s ' . $objectType . '.');
        exit;
    }

    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['fp_csrf'])) {
        $_SESSION['fp_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['fp_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . h(csrf_token()) . '">';
}

function verify_csrf(): void {
    if (!hash_equals($_SESSION['fp_csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(400);
        flash('error', 'Your session expired. Please submit the form again.');
        redirect(ltrim(substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen(BASE)), '/'));
    }
}

db();
