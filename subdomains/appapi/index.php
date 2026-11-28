<?php
// ============================================================
// Lab 853 — BOLA : Object ID inside a POST JSON body
// Host:  appapi.draftnest.app   (DraftNest — workspace content API)
// Scope given to the hunter:  appapi.draftnest.app   (tag: API Testing)
//
// Real API host whose discovery surface is an EXPOSED SWAGGER UI:
//   GET /            -> 401 JSON, points at /docs
//   GET /docs        -> Swagger UI (interactive API reference)
//   GET /openapi.json-> the spec behind it
//   GET /v1/auth/token            -> sandbox bearer token
//   POST /v1/documents/fetch {doc_id}  -> BOLA (doc_id in the BODY, not the URL)
// The Legal "Project Halo" doc (DOC-5001) body leaks the flag.
// ============================================================

define('LAB_FLAG', 'flag{bola_post_body_appapi_853}');
define('MY_UID', 4099);
define('SANDBOX_TOKEN', 'dn_sandbox_3c7f90aa21be4d');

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
    $db->query("CREATE TABLE IF NOT EXISTS lab853_docs (
        doc_id   VARCHAR(20) PRIMARY KEY,
        owner_id INT NOT NULL,
        owner    VARCHAR(100) NOT NULL,
        workspace VARCHAR(60) NOT NULL,
        title    VARCHAR(150) NOT NULL,
        visibility VARCHAR(20) NOT NULL,
        updated  VARCHAR(30) NOT NULL,
        body     TEXT NOT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab853_docs WHERE doc_id = 'DOC-5001'");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $db->query("INSERT INTO lab853_docs (doc_id, owner_id, owner, workspace, title, visibility, updated, body) VALUES
          ('DOC-5001', 4001, 'Sarah Lindqvist (Legal)', 'Executive', 'Project Halo - Acquisition Terms (CONFIDENTIAL)', 'private', '2026-11-18', 'Only Legal and the exec team may view this. Final offer: USD 240M. Vault recovery note: $flag'),
          ('DOC-5002', 4002, 'Marcus Feld (Finance)', 'Finance', 'FY27 Budget - Draft v3', 'private', '2026-11-15', 'Headcount plan and spend by department. Do not circulate.'),
          ('DOC-5003', 4003, 'Priya Nair (People)', 'People Ops', 'Compensation Bands - Engineering', 'private', '2026-11-10', 'Levelling matrix and salary ranges for E3-E7.'),
          ('DOC-5004', 4004, 'Dana Okoro (Security)', 'Security', 'Incident Postmortem - INC-204', 'restricted', '2026-11-02', 'Root cause and remediation timeline for the Oct outage.'),
          ('DOC-5005', 4005, 'Tomas Rivera (Marketing)', 'Marketing', 'Q1 Launch Narrative', 'team', '2026-10-28', 'Messaging pillars and press timeline.'),
          ('DOC-5006', 4099, 'Sandbox user', 'My Workspace', 'Welcome to DraftNest', 'private', '2026-11-20', 'Your personal welcome document.'),
          ('DOC-5007', 4099, 'Sandbox user', 'My Workspace', 'Meeting notes - standup', 'private', '2026-11-21', 'Notes from this week standup.')");
    }
    return $db;
}

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('X-Api-Service: appapi');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}
function api_error($message, $type, $code) {
    out(['error' => ['message'=>$message, 'type'=>$type, 'status'=>$code]], $code);
}
function lab_base() {
    $self = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    return rtrim(str_replace('index.php', '', $self), '/'); // '' on vhost root, '/subdomains/appapi' locally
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

function bearer_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['dn_session']) && $_COOKIE['dn_session'] === SANDBOX_TOKEN;
}
function json_body() { $j = json_decode(file_get_contents('php://input'), true); return is_array($j) ? $j : []; }

// GET /  — bare API host root, points at the docs UI.
if ($path === '/') {
    api_error('Authentication required. Interactive API reference: /docs', 'authentication_error', 401);
}

// GET /openapi.json  — the spec (servers set to this host's base so Try-it-out works).
if ($path === '/openapi.json') {
    out([
        'openapi' => '3.0.3',
        'info' => ['title' => 'DraftNest Content API', 'version' => '3.3.0'],
        'servers' => [['url' => ($base === '' ? '/' : $base)]],
        'components' => ['securitySchemes' => ['bearerAuth' => ['type'=>'http','scheme'=>'bearer']]],
        'paths' => [
            '/v1/auth/token' => ['get' => ['summary'=>'Issue a sandbox bearer token','security'=>[],
                'responses'=>['200'=>['description'=>'token']]]],
            '/v1/documents/list' => ['get' => ['summary'=>'List your documents','security'=>[['bearerAuth'=>[]]],
                'responses'=>['200'=>['description'=>'documents']]]],
            '/v1/documents/fetch' => ['post' => ['summary'=>'Fetch a document by id','security'=>[['bearerAuth'=>[]]],
                'requestBody'=>['required'=>true,'content'=>['application/json'=>['schema'=>[
                    'type'=>'object','properties'=>['doc_id'=>['type'=>'string','example'=>'DOC-5007']],'required'=>['doc_id']]]]],
                'responses'=>['200'=>['description'=>'document']]]],
        ],
    ]);
}

// GET /docs  — Swagger UI (the discovery surface for this lab).
if ($path === '/docs') {
    $specUrl = ($base === '' ? '' : $base) . '/openapi.json';
    http_response_code(200);
    header('Content-Type: text/html; charset=utf-8');
    header('X-Api-Service: appapi');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DraftNest Content API — Reference</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui.min.css">
<style>body{margin:0;background:#fafafa;}</style>
</head>
<body>
<div id="swagger-ui"></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/swagger-ui/5.11.0/swagger-ui-bundle.min.js"></script>
<script>
window.onload = function(){
  window.ui = SwaggerUIBundle({
    url: <?= json_encode($specUrl) ?>,
    dom_id: '#swagger-ui',
    deepLinking: true,
    presets: [SwaggerUIBundle.presets.apis],
    layout: 'BaseLayout'
  });
};
</script>
</body>
</html>
    <?php
    exit;
}

// GET /v1/auth/token
if ($path === '/v1/auth/token') {
    setcookie('dn_session', SANDBOX_TOKEN, ['path' => '/', 'samesite' => 'Lax']);
    out(['token_type'=>'Bearer','access_token'=>SANDBOX_TOKEN,'user_id'=>MY_UID,'expires_in'=>3600]);
}

// GET /v1/documents/list  — your own docs.
if ($path === '/v1/documents/list') {
    if (!bearer_ok()) api_error('Invalid or missing bearer token. Call /v1/auth/token.', 'authentication_error', 401);
    $uid = MY_UID;
    $st = db()->prepare('SELECT doc_id, title FROM lab853_docs WHERE owner_id = ? ORDER BY doc_id');
    $st->bind_param('i', $uid); $st->execute();
    $res = $st->get_result(); $o = [];
    while ($r = $res->fetch_assoc()) $o[] = $r;
    $st->close();
    out(['documents' => $o]);
}

// POST /v1/documents/fetch  {"doc_id":"..."}
if ($path === '/v1/documents/fetch') {
    if (!bearer_ok()) api_error('Invalid or missing bearer token. Call /v1/auth/token.', 'authentication_error', 401);
    $in = json_body();
    $docId = isset($in['doc_id']) ? (string)$in['doc_id'] : '';
    if ($docId === '') api_error('Field doc_id is required in the JSON body.', 'invalid_request_error', 400);
    // ⚠ VULNERABLE (BOLA): fetch by doc_id from the body, no "AND owner_id = <token owner>".
    $st = db()->prepare('SELECT * FROM lab853_docs WHERE doc_id = ?');
    $st->bind_param('s', $docId); $st->execute();
    $doc = $st->get_result()->fetch_assoc(); $st->close();
    if (!$doc) api_error('No such document.', 'not_found', 404);
    out([
        'doc_id'=>$doc['doc_id'],'title'=>$doc['title'],'owner'=>$doc['owner'],
        'workspace'=>$doc['workspace'],'visibility'=>$doc['visibility'],
        'updated'=>$doc['updated'],'body'=>$doc['body'],
    ]);
}

api_error('Unknown endpoint. Interactive API reference: /docs', 'not_found', 404);
