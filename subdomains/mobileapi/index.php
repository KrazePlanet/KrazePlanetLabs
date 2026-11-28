<?php
// ============================================================
// Lab 851 — BOLA (Broken Object Level Authorization)
// Host:  mobileapi.veltra.io   (Veltra Pay — mobile wallet backend)
// Scope given to the hunter:  mobileapi.veltra.io   (tag: API Testing)
//
// This is a REAL API host: it serves JSON, not a website. Hitting / gives a
// 401 that breadcrumbs to the OpenAPI reference (like Stripe's 401 pointing at
// its docs). Recon the spec, grab a sandbox token, then call the resource
// endpoint and tamper the {account_id} path segment — there is NO ownership
// check (BOLA). The internal settlement account's statement leaks the flag.
//
// Intended recon + exploit path (documented in the Solution page):
//   GET /                              -> 401 JSON, "see /openapi.json"
//   GET /openapi.json                  -> OpenAPI 3 spec, lists the endpoints
//   GET /v1/auth/token                 -> sandbox bearer token (account 100204)
//   GET /v1/accounts/100204/statement  -> your own statement (baseline)
//   GET /v1/accounts/100200/statement  -> BOLA: settlement account -> flag
// ============================================================

define('LAB_FLAG', 'flag{bola_path_id_mobileapi_851}');
define('MY_ACCOUNT', 100204);
define('SANDBOX_TOKEN', 'vlt_sandbox_8f3b21c9a7e40d6b');

// ── Database (connected lazily — the bare-host responses don't need it) ──────
function db() {
    static $db = null;
    if ($db !== null) return $db;
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USER') ?: 'root',
                      getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    if ($db->connect_error) { out(['error'=>['message'=>'service unavailable','type'=>'api_error']], 503); }
    $name = getenv('DB_NAME') ?: 'KrazePlanet';
    $db->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db->select_db($name);
    $db->set_charset('utf8mb4');
    $db->query("CREATE TABLE IF NOT EXISTS lab851_accounts (
        account_id INT PRIMARY KEY,
        owner_id   INT NOT NULL,
        holder     VARCHAR(100) NOT NULL,
        account_type VARCHAR(40) NOT NULL,
        iban       VARCHAR(40) NOT NULL,
        balance    DECIMAL(14,2) NOT NULL,
        currency   VARCHAR(8) NOT NULL DEFAULT 'USD',
        memo       VARCHAR(255) DEFAULT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab851_accounts WHERE account_id = 100200");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $db->query("INSERT INTO lab851_accounts
            (account_id, owner_id, holder, account_type, iban, balance, currency, memo) VALUES
            (100200, 9000, 'Veltra Settlement',  'internal_settlement', 'DE00 1001 0010 0000 0000 00', 4821930.55, 'USD', '$flag'),
            (100201, 9001, 'Priya Nair',         'personal_wallet',     'DE22 1001 0010 0210 0100 11', 2140.90,    'USD', 'Rent auto-pay'),
            (100202, 9002, 'Marcus Feld',        'personal_wallet',     'DE22 1001 0010 0210 0100 22', 18.42,      'EUR', 'Low balance alert'),
            (100203, 9003, 'Dana Okoro',         'business_wallet',     'DE22 1001 0010 0210 0100 33', 76550.00,   'USD', 'Payroll Q2'),
            (100204, 9004, 'Sandbox Wallet',     'personal_wallet',     'DE22 1001 0010 0210 0100 44', 312.75,     'USD', 'Sandbox wallet for API testing')");
    }
    return $db;
}

// ── JSON response helper ─────────────────────────────────────────────────────
function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('X-Api-Service: mobileapi');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
function api_error($message, $type, $code) {
    out(['error' => ['message'=>$message, 'type'=>$type, 'status'=>$code]], $code,
        $code === 401 ? ['WWW-Authenticate: Bearer'] : []);
}

// ── Resolve the request path (works as a vhost root AND under /subdomains/..) ─
function lab_path() {
    $self = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $base = rtrim(str_replace('index.php', '', $self), '/');   // '' on a vhost, '/subdomains/mobileapi' locally
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    // Fallback for setups without URL rewriting: index.php?/v1/accounts/1
    if ($path === '' || $path === '/' || substr($path, -10) === '/index.php') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        if ($qs !== '' && $qs[0] === '/') $path = explode('&', $qs)[0];
    }
    return '/' . trim(rawurldecode($path), '/');
}
$path   = lab_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// ── Bearer auth (sandbox token) ──────────────────────────────────────────────
function bearer_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['vlt_session']) && $_COOKIE['vlt_session'] === SANDBOX_TOKEN;
}

// ============================================================
// ROUTES
// ============================================================

// GET /  — root of a real API host: no website, just a 401 that points at docs.
if ($path === '/' ) {
    api_error('Authentication required. Provide a bearer token in the Authorization header. API reference: /openapi.json',
              'authentication_error', 401);
}

// GET /openapi.json  — the machine-readable API reference (discovery).
if ($path === '/openapi.json') {
    out([
        'openapi' => '3.0.3',
        'info' => ['title' => 'Veltra Pay Mobile API', 'version' => '1.4.2',
                   'description' => 'Wallet backend for the Veltra Pay mobile app.'],
        'servers' => [['url' => 'https://mobileapi.veltra.io']],
        'components' => ['securitySchemes' => ['bearerAuth' => ['type'=>'http','scheme'=>'bearer']]],
        'security' => [['bearerAuth' => []]],
        'paths' => [
            '/v1/auth/token' => ['get' => [
                'summary' => 'Issue a sandbox bearer token for the test wallet',
                'security' => [], 'responses' => ['200' => ['description' => 'token issued']]]],
            '/v1/accounts/{account_id}' => ['get' => [
                'summary' => 'Get an account',
                'parameters' => [['name'=>'account_id','in'=>'path','required'=>true,'schema'=>['type'=>'integer'],'example'=>MY_ACCOUNT]],
                'responses' => ['200' => ['description' => 'account object']]]],
            '/v1/accounts/{account_id}/statement' => ['get' => [
                'summary' => 'Get an account statement',
                'parameters' => [['name'=>'account_id','in'=>'path','required'=>true,'schema'=>['type'=>'integer'],'example'=>MY_ACCOUNT]],
                'responses' => ['200' => ['description' => 'statement with transactions']]]],
        ],
    ]);
}

// GET /v1/auth/token  — hand out a sandbox token for the demo wallet.
if ($path === '/v1/auth/token') {
    setcookie('vlt_session', SANDBOX_TOKEN, ['path' => '/', 'samesite' => 'Lax']);
    out(['token_type' => 'Bearer', 'access_token' => SANDBOX_TOKEN,
         'account_id' => MY_ACCOUNT, 'expires_in' => 3600, 'scope' => 'wallet.read']);
}

// GET /v1/accounts/{id}  and  /v1/accounts/{id}/statement
if (preg_match('#^/v1/accounts/(\d+)(/statement)?$#', $path, $m)) {
    if (!bearer_ok()) {
        api_error('Invalid or missing bearer token. Call GET /v1/auth/token for a sandbox token.',
                  'authentication_error', 401);
    }
    $accountId = (int)$m[1];
    $wantStatement = !empty($m[2]);

    // ⚠ VULNERABLE (BOLA): looked up purely by {account_id} from the path.
    //    A correct check would be: WHERE account_id = ? AND owner_id = <token owner>.
    $st = db()->prepare('SELECT * FROM lab851_accounts WHERE account_id = ?');
    $st->bind_param('i', $accountId);
    $st->execute();
    $acct = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$acct) api_error('No such account.', 'not_found', 404);

    $base = [
        'account_id'   => (int)$acct['account_id'],
        'holder'       => $acct['holder'],
        'account_type' => $acct['account_type'],
        'iban'         => $acct['iban'],
        'balance'      => (float)$acct['balance'],
        'currency'     => $acct['currency'],
    ];
    if ($wantStatement) {
        $base['memo'] = $acct['memo'];
        $base['transactions'] = [
            ['date'=>'2026-11-20','description'=>'Card purchase','amount'=>-18.40],
            ['date'=>'2026-11-19','description'=>'Incoming transfer','amount'=>120.00],
        ];
    }
    out($base);
}

// Anything else on this host: 404 JSON.
api_error('Unknown endpoint. See /openapi.json for the API reference.', 'not_found', 404);
