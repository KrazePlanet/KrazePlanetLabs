<?php
// ============================================================
// Lab 854 — BOLA : Base64-encoded object reference
// Host:  deskapi.helporbit.io   (HelpOrbit — support widget API)
// Scope given to the hunter:  deskapi.helporbit.io   (tag: API Testing)
//
// Real API host whose discovery surface is the CLIENT JS:
//   GET /                 -> JSON banner pointing at the widget script
//   GET /static/widget.js -> embeds the widget token AND shows that the ticket
//                            "ref" is just base64("TKT-" + number)
//   GET /v1/tickets?ref={base64}  -> BOLA: decodes ref, no ownership check.
// Reverse the JS, learn ref = base64("TKT-xxxx"), then request other tickets.
// The internal IT ticket (TKT-2041) body leaks the flag.
// ============================================================

define('LAB_FLAG', 'flag{bola_base64_ref_deskapi_854}');
define('MY_UID', 3099);
define('WIDGET_TOKEN', 'ho_widget_pub_7f1ad2c40b');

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
    $db->query("CREATE TABLE IF NOT EXISTS lab854_tickets (
        ticket_no VARCHAR(20) PRIMARY KEY,
        owner_id  INT NOT NULL,
        requester VARCHAR(100) NOT NULL,
        email     VARCHAR(120) NOT NULL,
        subject   VARCHAR(160) NOT NULL,
        queue     VARCHAR(40) NOT NULL,
        status    VARCHAR(20) NOT NULL,
        body      TEXT NOT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab854_tickets WHERE ticket_no = 'TKT-2041'");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $db->query("INSERT INTO lab854_tickets (ticket_no, owner_id, requester, email, subject, queue, status, body) VALUES
          ('TKT-2041', 3001, 'HelpOrbit Internal', 'it-ops@helporbit.io', '[INTERNAL] Admin console password rotation', 'Internal-IT', 'open', 'Rotating the shared admin console credential this week. Vault recovery note: $flag  - delete after rotation.'),
          ('TKT-2042', 3002, 'Elena Petrova', 'elena.p@example.com', 'Refund not received for order #88120', 'Billing', 'pending', 'Returned the item 10 days ago, no refund yet. Card ending 4291.'),
          ('TKT-2043', 3003, 'Raj Malhotra', 'raj.m@example.com', 'Cannot log in after password reset', 'Accounts', 'open', 'Reset link says expired. Email raj.m@example.com, phone +1 206-555-0133.'),
          ('TKT-2044', 3004, 'Chloe Dubois', 'chloe.d@example.com', 'Feature request: dark mode', 'Product', 'open', 'Please add a dark theme.'),
          ('TKT-2045', 3005, 'Ben Carter', 'ben.c@example.com', 'Invoice address is wrong', 'Billing', 'resolved', 'Company address changed.'),
          ('TKT-2046', 3006, 'Aisha Khan', 'aisha.k@example.com', 'App crashes on upload', 'Technical', 'open', 'App crashes uploading a PDF over 5MB.'),
          ('TKT-2047', 3099, 'Sandbox user', 'you@sandbox.helporbit.io', 'How do I export my data?', 'Accounts', 'open', 'Looking to export all my tickets as CSV.'),
          ('TKT-2048', 3099, 'Sandbox user', 'you@sandbox.helporbit.io', 'Billing question about my plan', 'Billing', 'pending', 'Am I on the Pro plan? Charged twice this month.')");
    }
    return $db;
}

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('X-Api-Service: deskapi');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
function api_error($message, $type, $code) {
    out(['error' => ['message'=>$message, 'type'=>$type, 'status'=>$code]], $code);
}
function lab_base() {
    $self = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    return rtrim(str_replace('index.php', '', $self), '/');
}
function lab_path() {
    $base = lab_base();
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    if ($base !== '' && strpos($path, $base) === 0) $path = substr($path, strlen($base));
    if ($path === '' || $path === '/' || substr($path, -10) === '/index.php') {
        $qs = $_SERVER['QUERY_STRING'] ?? '';
        if ($qs !== '' && $qs[0] === '/') $path = explode('&', $qs)[0];
    }
    return '/' . trim(rawurldecode($path), '/');
}
$path = lab_path();
$base = lab_base();

function token_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === WIDGET_TOKEN) return true;
    if (($_GET['access_token'] ?? '') === WIDGET_TOKEN) return true; // access_token query param
    return false;
}

// GET /  — bare API host root, points at the widget.
if ($path === '/') {
    out(['service'=>'deskapi','status'=>'operational','widget'=>($base === '' ? '' : $base).'/static/widget.js']);
}

// GET /static/widget.js  — the client widget (discovery surface).
if ($path === '/static/widget.js') {
    http_response_code(200);
    header('Content-Type: application/javascript; charset=utf-8');
    header('X-Api-Service: deskapi');
    $apiBase = ($base === '' ? '' : $base);
    $widgetToken = WIDGET_TOKEN;
    echo <<<JS
/*! HelpOrbit embeddable support widget  v1.9.1 */
(function () {
  var API_BASE = "{$apiBase}";
  // Public widget token (shipped to every page that embeds the widget).
  var WIDGET_TOKEN = "{$widgetToken}";

  // A ticket "ref" is just the ticket number, base64-encoded.
  function refFor(ticketNo) { return btoa("TKT-" + ticketNo); }

  function loadTicket(ticketNo) {
    var ref = refFor(ticketNo);
    return fetch(API_BASE + "/v1/tickets?ref=" + encodeURIComponent(ref), {
      headers: { "Authorization": "Bearer " + WIDGET_TOKEN }
    }).then(function (r) { return r.json(); });
  }

  window.HelpOrbit = { loadTicket: loadTicket, refFor: refFor };
})();
JS;
    exit;
}

// GET /v1/tickets?ref=<base64 of TKT-xxxx>
if ($path === '/v1/tickets') {
    if (!token_ok()) api_error('Invalid or missing bearer token.', 'authentication_error', 401);
    $ref = (string)($_GET['ref'] ?? '');
    if ($ref === '') api_error('Query parameter ref is required.', 'invalid_request_error', 400);
    $ticketNo = base64_decode($ref, true);
    if ($ticketNo === false) api_error('ref is not valid base64.', 'invalid_request_error', 400);
    $ticketNo = trim($ticketNo);
    // ⚠ VULNERABLE (BOLA): decode the ref and look up the ticket, no owner check.
    $st = db()->prepare('SELECT * FROM lab854_tickets WHERE ticket_no = ?');
    $st->bind_param('s', $ticketNo); $st->execute();
    $t = $st->get_result()->fetch_assoc(); $st->close();
    if (!$t) api_error('No such ticket.', 'not_found', 404);
    out([
        'ticket_no'=>$t['ticket_no'],'ref'=>base64_encode($t['ticket_no']),
        'requester'=>$t['requester'],'email'=>$t['email'],'subject'=>$t['subject'],
        'queue'=>$t['queue'],'status'=>$t['status'],'body'=>$t['body'],
    ]);
}

api_error('Unknown endpoint.', 'not_found', 404);
