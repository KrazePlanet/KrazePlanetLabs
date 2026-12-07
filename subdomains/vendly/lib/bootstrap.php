<?php
/*
 * Vendly — Store Admin
 * A Shopify-style commerce admin with granular, per-staff permissions.
 * Staff accounts each carry an individual set of capability permissions
 * (Orders, Products, Payouts, Billing, Staff, Permissions, ...).
 */
const LEGACY_BASE = '/subdomains/vendly';
const DB_NAME     = 'vendly_perms';
const BRAND_NAME  = 'Vendly';

(function () {
    $p = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

    if (str_starts_with($host, 'vendly.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($p === LEGACY_BASE || str_starts_with($p, LEGACY_BASE . '/'))) {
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
session_name('vd_session');
session_start();

/* ── PERMISSION CATALOG ───────────────────────────────────────
 * The granular permissions a staff account can hold, grouped exactly
 * like the store's "Edit permissions" screen. key => [label, group].
 */
const VD_PERMS = [
    'orders'           => ['Orders',                                   'General'],
    'draft_orders'     => ['Draft orders',                            'General'],
    'products'         => ['Products',                                 'General'],
    'gift_cards'       => ['Gift cards',                               'General'],
    'customers'        => ['Customers',                                'General'],
    'reports'          => ['Reports',                                  'General'],
    'dashboards'       => ['Dashboards',                               'General'],
    'marketing'        => ['Marketing',                                'General'],
    'discounts'        => ['Discounts',                                'General'],
    'themes'           => ['Themes',                                   'Online Store'],
    'blog'             => ['Blog posts and pages',                     'Online Store'],
    'navigation'       => ['Navigation',                              'Online Store'],
    'domains'          => ['Domains',                                  'Online Store'],
    'manage_settings'  => ['Manage settings',                         'Administration'],
    'manage_locations' => ['Manage locations',                        'Administration'],
    'edit_permissions' => ['Edit permissions',                        'Administration'],
    'manage_staff'     => ['Add and remove staff',                    'Administration'],
    'view_payouts'     => ['View Shopify Payments payouts',           'Administration'],
    'view_billing'     => ['View billing and receive billing emails', 'Administration'],
    'view_apps'        => ['View private apps',                        'Administration'],
    'edit_apps'        => ['Edit private app details and permissions', 'Administration'],
    'manage_apps'      => ['Manage and install apps and channels',    'Apps and channels'],
    'approve_charges'  => ['Approve app charges',                     'Apps and channels'],
];

function vd_perm_keys(): array { return array_keys(VD_PERMS); }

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
    $pdo->query("SELECT GET_LOCK('vendly_seed', 20)")->fetchAll();
    try {
        if ($reset) {
            foreach (['orders', 'products', 'customers', 'payouts', 'invoices', 'apps', 'store_config', 'staff'] as $t) {
                $pdo->exec("DROP TABLE IF EXISTS `$t`");
            }
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS staff (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            is_owner TINYINT(1) NOT NULL DEFAULT 0,
            permissions TEXT NOT NULL,
            job_title VARCHAR(100) NOT NULL DEFAULT 'Staff',
            last_login_at DATETIME NULL,
            status ENUM('active','suspended') NOT NULL DEFAULT 'active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_no VARCHAR(16) NOT NULL,
            customer_name VARCHAR(100) NOT NULL,
            customer_email VARCHAR(190) NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            financial_status ENUM('paid','pending','refunded') NOT NULL DEFAULT 'paid',
            fulfillment_status ENUM('fulfilled','unfulfilled') NOT NULL DEFAULT 'unfulfilled',
            placed_at DATE NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS products (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(140) NOT NULL,
            sku VARCHAR(40) NOT NULL,
            price DECIMAL(10,2) NOT NULL,
            inventory INT NOT NULL DEFAULT 0,
            status ENUM('active','draft') NOT NULL DEFAULT 'active'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS customers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(190) NOT NULL,
            phone VARCHAR(30) NOT NULL DEFAULT '',
            address VARCHAR(160) NOT NULL DEFAULT '',
            city VARCHAR(80) NOT NULL DEFAULT '',
            region VARCHAR(80) NOT NULL DEFAULT '',
            orders_count INT NOT NULL DEFAULT 0,
            total_spent DECIMAL(10,2) NOT NULL DEFAULT 0
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS payouts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            payout_date DATE NOT NULL,
            gross DECIMAL(10,2) NOT NULL,
            fees DECIMAL(10,2) NOT NULL,
            net DECIMAL(10,2) NOT NULL,
            status ENUM('paid','in_transit') NOT NULL DEFAULT 'paid',
            bank_name VARCHAR(80) NOT NULL,
            bank_last4 VARCHAR(4) NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS invoices (
            id INT AUTO_INCREMENT PRIMARY KEY,
            invoice_no VARCHAR(20) NOT NULL,
            invoice_date DATE NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            status ENUM('paid','due') NOT NULL DEFAULT 'paid',
            description VARCHAR(160) NOT NULL
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS apps (
            id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            developer VARCHAR(100) NOT NULL,
            scope VARCHAR(160) NOT NULL DEFAULT '',
            monthly_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
            status ENUM('installed','available') NOT NULL DEFAULT 'available'
        )");

        $pdo->exec("CREATE TABLE IF NOT EXISTS store_config (
            config_key VARCHAR(64) PRIMARY KEY,
            config_value VARCHAR(255) NOT NULL
        )");

        if ((int)$pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn() === 0) {
            seed($pdo);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('vendly_seed')")->fetchAll();
    }
}

function seed(PDO $pdo): void {
    $ins = $pdo->prepare(
        "INSERT INTO staff(name,email,username,password_hash,is_owner,permissions,job_title,last_login_at,status)
         VALUES(?,?,?,?,?,?,?,?, 'active')"
    );
    $pwOwner = password_hash('Vendly@Owner2026', PASSWORD_DEFAULT);
    $pwStaff = password_hash('Vendly@Staff2026', PASSWORD_DEFAULT);
    $j = fn(array $p) => json_encode($p);

    // Store owner — holds every permission.
    $ins->execute(['Hilary Okafor', 'hilary.okafor@vendly-store.test', 'hokafor', $pwOwner, 1, $j(vd_perm_keys()), 'Store Owner', '2026-12-06 09:12:00']);

    // Staff with limited, granular permission sets (NO payouts / billing /
    // staff / permissions / settings).
    $ins->execute(['Devon Price', 'devon.price@vendly-store.test', 'dprice', $pwStaff, 0,
        $j(['orders', 'products', 'customers']), 'Support Associate', '2026-12-06 14:48:00']);
    $ins->execute(['Rae Lindqvist', 'rae.lindqvist@vendly-store.test', 'rlindqvist', $pwStaff, 0,
        $j(['orders', 'draft_orders', 'products', 'customers', 'discounts', 'reports', 'marketing']), 'Marketing Coordinator', '2026-12-05 18:03:00']);
    $ins->execute(['Tomás Herrera', 'tomas.herrera@vendly-store.test', 'therrera', $pwStaff, 0,
        $j(['orders', 'products', 'customers', 'themes', 'blog', 'navigation', 'domains']), 'Storefront Designer', '2026-12-04 11:27:00']);

    // Customers (shoppers) — realistic contact + spend data.
    $cust = $pdo->prepare("INSERT INTO customers(name,email,phone,address,city,region,orders_count,total_spent) VALUES(?,?,?,?,?,?,?,?)");
    foreach ([
        ['Amelia Fletcher', 'amelia.fletcher@example.test', '+1 (415) 555-0142', '1180 Cortland Ave',   'San Francisco', 'CA', 7, 842.60],
        ['Noah Beckett',    'noah.beckett@example.test',    '+1 (503) 555-0188', '4420 SE Hawthorne Blvd','Portland',     'OR', 3, 318.00],
        ['Priya Varma',     'priya.varma@example.test',     '+1 (212) 555-0119', '77 Grand St, Apt 5B',  'New York',      'NY', 12, 1964.25],
        ['Luca Moretti',    'luca.moretti@example.test',    '+1 (312) 555-0171', '905 N Damen Ave',      'Chicago',       'IL', 2, 149.90],
        ['Sofia Haddad',    'sofia.haddad@example.test',    '+1 (617) 555-0160', '33 Beacon St',         'Boston',        'MA', 5, 522.40],
        ['Diego Navarro',   'diego.navarro@example.test',   '+1 (305) 555-0133', '210 Collins Ave',      'Miami',         'FL', 1, 79.00],
        ['Hannah Kowalski', 'hannah.kowalski@example.test', '+1 (206) 555-0124', '512 Pine St',          'Seattle',       'WA', 9, 1103.75],
        ['Ethan Brooks',    'ethan.brooks@example.test',    '+1 (512) 555-0107', '1601 Barton Springs',  'Austin',        'TX', 4, 410.20],
    ] as $c) { $cust->execute($c); }

    // Orders.
    $ord = $pdo->prepare("INSERT INTO orders(order_no,customer_name,customer_email,total,financial_status,fulfillment_status,placed_at) VALUES(?,?,?,?,?,?,?)");
    foreach ([
        ['#1048', 'Priya Varma',     'priya.varma@example.test',     214.00, 'paid',     'fulfilled',   '2026-12-05'],
        ['#1047', 'Amelia Fletcher', 'amelia.fletcher@example.test', 129.50, 'paid',     'fulfilled',   '2026-12-05'],
        ['#1046', 'Ethan Brooks',    'ethan.brooks@example.test',     79.00, 'pending',  'unfulfilled', '2026-12-04'],
        ['#1045', 'Hannah Kowalski', 'hannah.kowalski@example.test', 342.75, 'paid',     'unfulfilled', '2026-12-04'],
        ['#1044', 'Sofia Haddad',    'sofia.haddad@example.test',    118.40, 'paid',     'fulfilled',   '2026-12-03'],
        ['#1043', 'Luca Moretti',    'luca.moretti@example.test',     64.90, 'refunded', 'unfulfilled', '2026-12-02'],
        ['#1042', 'Noah Beckett',    'noah.beckett@example.test',    156.00, 'paid',     'fulfilled',   '2026-12-01'],
        ['#1041', 'Diego Navarro',   'diego.navarro@example.test',    79.00, 'paid',     'fulfilled',   '2026-11-30'],
    ] as $o) { $ord->execute($o); }

    // Products.
    $prod = $pdo->prepare("INSERT INTO products(title,sku,price,inventory,status) VALUES(?,?,?,?,?)");
    foreach ([
        ['Aurora Linen Throw',        'VN-THR-001', 68.00, 140, 'active'],
        ['Copper Pour-Over Kettle',   'VN-KET-014', 94.00,  62, 'active'],
        ['Terra Ceramic Mug Set',     'VN-MUG-022', 42.00, 310, 'active'],
        ['Drift Merino Beanie',       'VN-BEA-008', 34.00, 220, 'active'],
        ['Harbor Canvas Tote',        'VN-TOT-031', 58.00,  95, 'active'],
        ['Ember Soy Candle',          'VN-CAN-017', 28.00, 480, 'active'],
        ['Slate Notebook A5',         'VN-NOT-003', 18.00, 540, 'active'],
        ['Verde Watering Can',        'VN-WAT-029', 46.00,   0, 'draft'],
    ] as $p) { $prod->execute($p); }

    // Shopify Payments payouts (financial — the sensitive one).
    $pay = $pdo->prepare("INSERT INTO payouts(payout_date,gross,fees,net,status,bank_name,bank_last4) VALUES(?,?,?,?,?,?,?)");
    foreach ([
        ['2026-12-05', 1842.60, 53.44, 1789.16, 'paid',       'First Republic', '8841'],
        ['2026-11-28', 2210.00, 64.09, 2145.91, 'paid',       'First Republic', '8841'],
        ['2026-11-21', 1596.40, 46.30, 1550.10, 'paid',       'First Republic', '8841'],
        ['2026-11-14', 2904.75, 84.24, 2820.51, 'paid',       'First Republic', '8841'],
        ['2026-12-06',  968.00, 28.07,  939.93, 'in_transit', 'First Republic', '8841'],
    ] as $p) { $pay->execute($p); }

    // Billing invoices (subscription + app charges).
    $inv = $pdo->prepare("INSERT INTO invoices(invoice_no,invoice_date,amount,status,description) VALUES(?,?,?,?,?)");
    foreach ([
        ['INV-2026-0012', '2026-12-01', 299.00, 'paid', 'Vendly Advanced plan — monthly'],
        ['INV-2026-0011', '2026-11-01', 299.00, 'paid', 'Vendly Advanced plan — monthly'],
        ['INV-2026-0010', '2026-11-01',  49.00, 'paid', 'App charge — Stellar Reviews'],
        ['INV-2026-0009', '2026-10-01', 299.00, 'paid', 'Vendly Advanced plan — monthly'],
        ['INV-2026-0013', '2026-12-06',  19.00, 'due',  'App charge — Bulk Discount Pro'],
    ] as $i) { $inv->execute($i); }

    // Apps & channels (installed + available to install).
    $app = $pdo->prepare("INSERT INTO apps(name,developer,scope,monthly_charge,status) VALUES(?,?,?,?,?)");
    foreach ([
        ['Stellar Reviews',   'Stellar Labs',    'read_products, read_customers', 49.00, 'installed'],
        ['ShipEasy',          'ShipEasy Inc.',   'read_orders, write_fulfillment', 0.00, 'installed'],
        ['Bulk Discount Pro', 'Greenfield Apps', 'write_discounts, read_orders',  19.00, 'available'],
        ['Insight Analytics', 'Northwind',       'read_reports, read_orders',     29.00, 'available'],
        ['AutoMailer',        'Postline',        'read_customers, send_email',    15.00, 'available'],
    ] as $a) { $app->execute($a); }

    $cfg = $pdo->prepare("INSERT INTO store_config(config_key, config_value) VALUES(?, ?)");
    foreach ([
        ['store_name',    'Vendly'],
        ['legal_name',    'Vendly Commerce LLC'],
        ['plan',          'Advanced'],
        ['plan_price',    '299.00'],
        ['currency',      'USD'],
        ['billing_email', 'billing@vendly-store.test'],
        ['card_brand',    'Visa'],
        ['card_last4',    '4242'],
        ['store_domain',  'vendly-store.test'],
        ['support_email', 'support@vendly-store.test'],
    ] as [$k, $v]) {
        $cfg->execute([$k, $v]);
    }
}

/* ── HELPERS & AUTHENTICATION ─────────────────────────────── */
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE . '/' . ltrim($p, '/'); }
function flash(string $t, string $m): void { $_SESSION['vd_flash'][] = [$t, $m]; }
function redirect(string $p): never { header('Location: ' . url($p)); exit; }
function money($n): string { return '$' . number_format((float)$n, 2); }

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['vd_uid'])) {
        $st = db()->prepare("SELECT * FROM staff WHERE id=?");
        $st->execute([$_SESSION['vd_uid']]);
        $row = $st->fetch();
        if ($row && $row['status'] === 'active') {
            $u = $row;
        }
    }
    return $u;
}

/* The permissions a staff account effectively holds. Owner = everything. */
function staff_perms(array $u): array {
    if ((int)$u['is_owner'] === 1) return vd_perm_keys();
    $p = json_decode((string)($u['permissions'] ?? '[]'), true);
    return is_array($p) ? array_values(array_intersect(vd_perm_keys(), $p)) : [];
}
function has_perm(array $u, string $key): bool {
    return (int)$u['is_owner'] === 1 || in_array($key, staff_perms($u), true);
}
function is_owner(?array $u = null): bool { $u ??= user(); return $u !== null && (int)$u['is_owner'] === 1; }

function require_login(): array {
    $u = user();
    if (!$u) {
        $_SESSION['vd_after'] = $_SERVER['REQUEST_URI'] ?? '';
        flash('info', 'Please sign in to the Vendly admin.');
        redirect('login');
    }
    return $u;
}

/*
 * Correct permission guard, for reference. The intended model is that every
 * admin function requires the matching permission from the catalog above
 * (e.g. /payouts needs view_payouts, /permissions needs edit_permissions).
 * NOTE: the page handlers do NOT call this — they only require a logged-in
 * staff account, so any staffer can reach any function.
 */
function require_perm(string $key): array {
    $u = require_login();
    if (!has_perm($u, $key)) {
        $label = VD_PERMS[$key][0] ?? $key;
        page_403('This section requires the "' . $label . '" permission.');
        exit;
    }
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['vd_csrf'])) {
        $_SESSION['vd_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['vd_csrf'];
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
