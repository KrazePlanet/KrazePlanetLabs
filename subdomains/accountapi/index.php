<?php
// ============================================================
// Lab 855 — BOLA chained to Account Takeover (Hard)
// Host:  accountapi.circleboard.com   (Circleboard — identity GraphQL API)
// Scope given to the hunter:  accountapi.circleboard.com   (tag: API Testing)
//
// Real API host whose surface is a GRAPHQL endpoint with introspection ON:
//   GET  /            -> 401 JSON, points at /graphql
//   GET  /graphql     -> GraphiQL-style playground (text/html)
//   POST /graphql     -> GraphQL. Introspection reveals the schema, including
//                        User.passwordResetToken (it should never be exposed).
// Chain:
//   1. BOLA            query { user(id: 5000) { ... } }  — any id, no owner check
//   2. Excessive data  the User type exposes email, role AND passwordResetToken
//   3. BOLA -> ATO     mutation { resetPassword(token: "<admin token>", newPassword: "x") }
// Enumerate users, read the owner's (role=admin) passwordResetToken, reset it.
// The takeover response returns the flag.
// ============================================================

define('LAB_FLAG', 'flag{bola_chain_account_takeover_accountapi_855}');
define('MY_UID', 5002);

function db() {
    static $db = null;
    if ($db !== null) return $db;
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USER') ?: 'root',
                      getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    if ($db->connect_error) { out(['errors'=>[['message'=>'service unavailable']]], 503); }
    $name = getenv('DB_NAME') ?: 'KrazePlanet';
    $db->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db->select_db($name);
    $db->set_charset('utf8mb4');
    $db->query("CREATE TABLE IF NOT EXISTS lab855_members (
        id INT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        handle VARCHAR(50) NOT NULL,
        email VARCHAR(120) NOT NULL,
        role VARCHAR(20) NOT NULL,
        bio VARCHAR(200) DEFAULT NULL,
        posts INT NOT NULL DEFAULT 0,
        password_reset_token VARCHAR(60) NOT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab855_members WHERE id = 5000");
    if ($seeded && $seeded->num_rows === 0) {
        $db->query("INSERT INTO lab855_members (id, name, handle, email, role, bio, posts, password_reset_token) VALUES
          (5000, 'Nadia Brooks', 'nadia',  'nadia@circleboard.com',   'admin',  'Workspace owner & founder.', 812, 'rst_a9f3c1e7b40d2king'),
          (5001, 'Owen Price',   'owenp',  'owen@circleboard.com',    'member', 'Community mod.', 143, 'rst_1b77e0aa90c4member1'),
          (5002, 'Sandbox User', 'demo',   'you@sandbox.circleboard.com','member','Exploring.', 3, 'rst_demo5002selfserveok'),
          (5003, 'Grace Lin',    'glin',   'grace@circleboard.com',   'member', 'Designer.', 67, 'rst_55cd2f8items0member3')");
    }
    return $db;
}

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
    header('X-Api-Service: accountapi');
    foreach ($extraHeaders as $h) header($h);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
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
$path   = lab_path();
$base   = lab_base();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// GET /  — bare API host root.
if ($path === '/') {
    out(['error' => ['message' => 'Authentication required. GraphQL endpoint: /graphql', 'type' => 'authentication_error', 'status' => 401]], 401, ['WWW-Authenticate: Bearer']);
}

if ($path !== '/graphql') {
    out(['error' => ['message' => 'Unknown endpoint. GraphQL endpoint: /graphql', 'type' => 'not_found', 'status' => 404]], 404);
}

// GET /graphql with an HTML Accept and no query -> serve a playground.
$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
$hasQueryParam = isset($_GET['query']);
if ($method === 'GET' && !$hasQueryParam && strpos($accept, 'text/html') !== false) {
    $endpoint = ($base === '' ? '' : $base) . '/graphql';
    header('Content-Type: text/html; charset=utf-8');
    header('X-Api-Service: accountapi');
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>accountapi.circleboard.com — GraphQL</title>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:ui-monospace,Menlo,Consolas,monospace;background:#0b1021;color:#dbe4f3;height:100vh;display:flex;flex-direction:column;}
.bar{background:#121a33;border-bottom:1px solid #22304f;padding:10px 16px;font-size:.9rem;color:#fff;font-weight:700;}
.bar span{color:#8aa0c6;font-weight:400;font-size:.8rem;margin-left:8px;}
.main{flex:1;display:flex;min-height:0;}
.pane{flex:1;display:flex;flex-direction:column;border-right:1px solid #22304f;}
textarea{flex:1;background:#0b1021;color:#dbe4f3;border:none;padding:14px;font-family:inherit;font-size:.82rem;resize:none;outline:none;}
.run{background:#4f46e5;color:#fff;border:none;padding:10px;font-weight:700;cursor:pointer;font-family:inherit;}
pre{flex:1;margin:0;padding:14px;overflow:auto;font-size:.82rem;color:#9fe6c0;white-space:pre-wrap;word-break:break-word;}
</style>
</head>
<body>
<div class="bar">accountapi.circleboard.com <span>POST /graphql · introspection enabled</span></div>
<div class="main">
  <div class="pane">
    <textarea id="q"># Try introspection, then query users by id.
query {
  user(id: 5002) {
    id
    name
    role
    email
  }
}</textarea>
    <button class="run" onclick="run()">▶ Run (POST /graphql)</button>
  </div>
  <div class="pane"><pre id="out">// response</pre></div>
</div>
<script>
var ENDPOINT = <?= json_encode($endpoint) ?>;
function run(){
  fetch(ENDPOINT, {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({query: document.getElementById('q').value})})
    .then(function(r){ return r.json(); })
    .then(function(j){ document.getElementById('out').textContent = JSON.stringify(j, null, 2); })
    .catch(function(e){ document.getElementById('out').textContent = String(e); });
}
run();
</script>
</body>
</html>
    <?php
    exit;
}

// ── GraphQL request handling ────────────────────────────────────────────────
$query = '';
if ($hasQueryParam) {
    $query = (string)$_GET['query'];
} else {
    $in = json_decode(file_get_contents('php://input'), true);
    if (is_array($in) && isset($in['query'])) $query = (string)$in['query'];
}
if (trim($query) === '') {
    out(['errors' => [['message' => 'No GraphQL query provided.']]], 400);
}

// Introspection (how a hunter discovers the schema, incl. passwordResetToken).
if (strpos($query, '__schema') !== false || strpos($query, 'IntrospectionQuery') !== false) {
    out(['data' => ['__schema' => [
        'queryType' => ['name' => 'Query'],
        'mutationType' => ['name' => 'Mutation'],
        'types' => [
            ['kind'=>'OBJECT','name'=>'Query','fields'=>[
                ['name'=>'user','args'=>[['name'=>'id','type'=>['kind'=>'SCALAR','name'=>'Int']]],'type'=>['kind'=>'OBJECT','name'=>'User']],
                ['name'=>'me','args'=>[],'type'=>['kind'=>'OBJECT','name'=>'User']],
            ]],
            ['kind'=>'OBJECT','name'=>'Mutation','fields'=>[
                ['name'=>'resetPassword','args'=>[
                    ['name'=>'token','type'=>['kind'=>'SCALAR','name'=>'String']],
                    ['name'=>'newPassword','type'=>['kind'=>'SCALAR','name'=>'String']],
                ],'type'=>['kind'=>'OBJECT','name'=>'ResetResult']],
            ]],
            ['kind'=>'OBJECT','name'=>'User','fields'=>[
                ['name'=>'id','type'=>['kind'=>'SCALAR','name'=>'Int']],
                ['name'=>'name','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'handle','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'email','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'role','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'bio','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'posts','type'=>['kind'=>'SCALAR','name'=>'Int']],
                ['name'=>'passwordResetToken','type'=>['kind'=>'SCALAR','name'=>'String']],
            ]],
            ['kind'=>'OBJECT','name'=>'ResetResult','fields'=>[
                ['name'=>'ok','type'=>['kind'=>'SCALAR','name'=>'Boolean']],
                ['name'=>'handle','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'role','type'=>['kind'=>'SCALAR','name'=>'String']],
                ['name'=>'flag','type'=>['kind'=>'SCALAR','name'=>'String']],
            ]],
        ],
    ]]]);
}

// mutation resetPassword(token: "...", newPassword: "...")
if (preg_match('/resetPassword\s*\(/', $query)) {
    if (!preg_match('/token\s*:\s*"([^"]+)"/', $query, $tm)) {
        out(['errors' => [['message' => 'Argument "token" of type String! is required.']]], 400);
    }
    $token = $tm[1];
    $st = db()->prepare('SELECT * FROM lab855_members WHERE password_reset_token = ?');
    $st->bind_param('s', $token); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    if (!$u) out(['data' => ['resetPassword' => null], 'errors' => [['message' => 'invalid or expired token']]]);
    $result = ['ok' => true, 'handle' => $u['handle'], 'role' => $u['role'], 'flag' => null];
    if ($u['role'] === 'admin') $result['flag'] = LAB_FLAG;
    out(['data' => ['resetPassword' => $result]]);
}

// query { user(id: N) { ... } }  — BOLA + excessive data exposure
if (preg_match('/\buser\s*\(\s*id\s*:\s*"?(\d+)"?/', $query, $um)) {
    $id = (int)$um[1];
    $st = db()->prepare('SELECT * FROM lab855_members WHERE id = ?');
    $st->bind_param('i', $id); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    if (!$u) out(['data' => ['user' => null]]);
    // The resolver returns the whole record; passwordResetToken is exposed on the type.
    out(['data' => ['user' => [
        'id' => (int)$u['id'], 'name' => $u['name'], 'handle' => $u['handle'],
        'email' => $u['email'], 'role' => $u['role'], 'bio' => $u['bio'],
        'posts' => (int)$u['posts'], 'passwordResetToken' => $u['password_reset_token'],
    ]]]);
}

// query { me { ... } }
if (preg_match('/\bme\b/', $query)) {
    $id = MY_UID;
    $st = db()->prepare('SELECT * FROM lab855_members WHERE id = ?');
    $st->bind_param('i', $id); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    out(['data' => ['me' => [
        'id' => (int)$u['id'], 'name' => $u['name'], 'handle' => $u['handle'],
        'email' => $u['email'], 'role' => $u['role'], 'posts' => (int)$u['posts'],
    ]]]);
}

out(['errors' => [['message' => 'Cannot parse query. Supported: user(id), me, resetPassword(token, newPassword), and __schema introspection.']]], 400);
