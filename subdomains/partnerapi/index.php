<?php
// ============================================================
// Lab 852 — BOLA : Object ID in a query-string parameter
// Host:  partnerapi.snackbit.io   (Snackbit — delivery partner API)
// Scope given to the hunter:  partnerapi.snackbit.io   (tag: API Testing)
//
// Real API host. Surface / discovery differs from the other labs:
//   GET /            -> bare 404 JSON (no website)
//   GET /robots.txt  -> leaks the hidden API paths (classic recon)
//   GET /v1/auth/token -> sandbox partner API key (header: X-Api-Key)
//   GET /v1/orders/mine?partner -> your own orders
//   GET /v1/orders?order_id={id} -> BOLA: no ownership check on order_id.
// The corporate catering order's driver_note leaks the flag.
// ============================================================

define('LAB_FLAG', 'flag{bola_query_param_partnerapi_852}');
define('MY_PARTNER', 7009);
define('SANDBOX_KEY', 'snb_partner_8fa23c71bd04e9');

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
    $db->query("CREATE TABLE IF NOT EXISTS lab852_orders (
        order_id   INT PRIMARY KEY,
        customer_id INT NOT NULL,
        customer   VARCHAR(100) NOT NULL,
        phone      VARCHAR(30) NOT NULL,
        address    VARCHAR(200) NOT NULL,
        restaurant VARCHAR(100) NOT NULL,
        items      VARCHAR(255) NOT NULL,
        total      DECIMAL(8,2) NOT NULL,
        status     VARCHAR(30) NOT NULL,
        driver_note VARCHAR(255) DEFAULT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab852_orders WHERE order_id = 48048");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $db->query("INSERT INTO lab852_orders
          (order_id, customer_id, customer, phone, address, restaurant, items, total, status, driver_note) VALUES
          (48048, 7001, 'Northgate Capital (Catering)', '+1 415-555-0148', '55 Market St, Floor 20, San Francisco, CA', 'Olive & Thyme', '3x Exec Lunch Platter, 2x Juice Box', 428.00, 'delivered', 'Gate code / staff note: $flag'),
          (48049, 7002, 'Leila Hassan', '+1 408-555-0192', '88 Rosewood Ave, Apt 4, San Jose, CA', 'Taco Verde', '2x Al Pastor, 1x Horchata', 24.80, 'delivered', 'Leave at door'),
          (48050, 7003, 'Tomas Rivera', '+1 510-555-0177', '12 Lakeshore Blvd, Oakland, CA', 'Noodle House', '1x Pho, 1x Spring Rolls', 19.50, 'en_route', 'Call on arrival'),
          (48051, 7009, 'Sandbox Customer', '+1 650-555-0100', '400 Demo Lane, Palo Alto, CA', 'Burger Yard', '1x Double Cheese, 1x Fries', 15.25, 'delivered', NULL),
          (48052, 7009, 'Sandbox Customer', '+1 650-555-0100', '400 Demo Lane, Palo Alto, CA', 'Green Bowl', '1x Poke Bowl', 13.00, 'preparing', NULL)");
    }
    return $db;
}

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('X-Api-Service: partnerapi');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
function api_error($message, $type, $code) {
    out(['error' => ['message'=>$message, 'type'=>$type, 'status'=>$code]], $code);
}
function lab_path() {
    $self = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $base = rtrim(str_replace('index.php', '', $self), '/');
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    if ($path === '' || $path === '/' || substr($path, -10) === '/index.php') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        if ($qs !== '' && $qs[0] === '/') $path = explode('&', $qs)[0];
    }
    return '/' . trim(rawurldecode($path), '/');
}
$path = lab_path();

function key_ok() {
    $k = $_SERVER['HTTP_X_API_KEY'] ?? '';
    if ($k === SANDBOX_KEY) return true;
    return isset($_COOKIE['snb_key']) && $_COOKIE['snb_key'] === SANDBOX_KEY;
}

// GET /robots.txt  — leaks the hidden API paths (served as text, not JSON).
if ($path === '/robots.txt') {
    http_response_code(200);
    header('Content-Type: text/plain');
    echo "User-agent: *\n";
    echo "Disallow: /v1/auth/\n";
    echo "Disallow: /v1/orders\n";
    echo "Disallow: /v1/orders/mine\n";
    exit;
}

// GET /  — bare API host root.
if ($path === '/') {
    api_error('Not found. This host serves the Snackbit partner API only.', 'not_found', 404);
}

// GET /v1/auth/token  — sandbox partner API key.
if ($path === '/v1/auth/token') {
    setcookie('snb_key', SANDBOX_KEY, ['path' => '/', 'samesite' => 'Lax']);
    out(['api_key' => SANDBOX_KEY, 'partner_id' => MY_PARTNER, 'header' => 'X-Api-Key', 'scope' => 'orders.read']);
}

// GET /v1/orders/mine  — your own orders.
if ($path === '/v1/orders/mine') {
    if (!key_ok()) api_error('Missing or invalid API key. Send header X-Api-Key. Get one from /v1/auth/token.', 'authentication_error', 401);
    $uid = MY_PARTNER;
    $st = db()->prepare('SELECT order_id, restaurant, total, status FROM lab852_orders WHERE customer_id = ? ORDER BY order_id');
    $st->bind_param('i', $uid); $st->execute();
    $res = $st->get_result(); $o = [];
    while ($r = $res->fetch_assoc()) { $r['order_id']=(int)$r['order_id']; $r['total']=(float)$r['total']; $o[] = $r; }
    $st->close();
    out(['orders' => $o]);
}

// GET /v1/orders?order_id={id}
if ($path === '/v1/orders') {
    if (!key_ok()) api_error('Missing or invalid API key. Send header X-Api-Key. Get one from /v1/auth/token.', 'authentication_error', 401);
    if (!isset($_GET['order_id'])) api_error('Query parameter order_id is required.', 'invalid_request_error', 400);
    $orderId = (int)$_GET['order_id'];
    // ⚠ VULNERABLE (BOLA): no "AND customer_id = <key partner>".
    $st = db()->prepare('SELECT * FROM lab852_orders WHERE order_id = ?');
    $st->bind_param('i', $orderId); $st->execute();
    $o = $st->get_result()->fetch_assoc(); $st->close();
    if (!$o) api_error('No such order.', 'not_found', 404);
    out([
        'order_id'=>(int)$o['order_id'],'customer'=>$o['customer'],'phone'=>$o['phone'],
        'address'=>$o['address'],'restaurant'=>$o['restaurant'],'items'=>$o['items'],
        'total'=>(float)$o['total'],'status'=>$o['status'],'driver_note'=>$o['driver_note'],
    ]);
}

api_error('Unknown endpoint.', 'not_found', 404);
