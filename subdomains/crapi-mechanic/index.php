<?php
// ============================================================
// Lab 902 — crAPI port — BOLA (Challenge 2): other users' mechanic reports
// Recreated from OWASP crAPI (Apache-2.0). Endpoints, response shapes and UI
// reproduced from the crAPI source. Attribution: https://github.com/OWASP/crAPI
//
// Exact crAPI endpoints reproduced (workshop service):
//   GET  /workshop/api/mechanic                         (MechanicView: list)
//   POST /workshop/api/merchant/contact_mechanic        (creates the report)
//   GET  /workshop/api/mechanic/receive_report          (ReceiveReportView)
//   GET  /workshop/api/mechanic/mechanic_report?report_id={id}   <-- BOLA
//
// crAPI solution: contacting a mechanic returns a report_link containing a
// SEQUENTIAL report_id. GetReportView does `ServiceRequest.objects.filter(
// id=report_id).first()` with NO owner check, so decrementing report_id reads
// other users' reports. Report #1's mechanic comment leaks the flag.
// ============================================================

define('LAB_FLAG', 'flag{crapi_bola_mechanic_report_902}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_EMAIL', 'victim@example.com');
define('MY_VIN', '0XVIN0SANDBOX0001');

function db() {
    static $db = null;
    if ($db !== null) return $db;
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USER') ?: 'root',
                      getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
    if ($db->connect_error) { out(['message'=>'service unavailable'], 503); }
    $name = getenv('DB_NAME') ?: 'KrazePlanet';
    $db->query("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db->select_db($name);
    $db->set_charset('utf8mb4');
    $db->query("CREATE TABLE IF NOT EXISTS lab902_mechanics (
        id INT PRIMARY KEY, mechanic_code VARCHAR(40) NOT NULL,
        email VARCHAR(120) NOT NULL, number VARCHAR(20) NOT NULL
    )");
    $db->query("CREATE TABLE IF NOT EXISTS lab902_reports (
        id INT AUTO_INCREMENT PRIMARY KEY,
        mechanic_id INT NOT NULL,
        owner_email VARCHAR(120) NOT NULL,
        vin VARCHAR(32) NOT NULL,
        vehicle_year INT NOT NULL, vehicle_model VARCHAR(60) NOT NULL, vehicle_company VARCHAR(40) NOT NULL,
        problem_details VARCHAR(500) NOT NULL,
        status VARCHAR(20) NOT NULL,
        created_on VARCHAR(40) NOT NULL,
        updated_on VARCHAR(40) DEFAULT NULL
    )");
    $db->query("CREATE TABLE IF NOT EXISTS lab902_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        report_id INT NOT NULL, comment VARCHAR(500) NOT NULL, created_on VARCHAR(40) NOT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab902_reports WHERE id = 1");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $db->query("INSERT INTO lab902_mechanics (id, mechanic_code, email, number) VALUES
          (1, 'TRICKY_PETE', 'tricky.pete@example.com', '4156895312'),
          (2, 'JACK_SMITH', 'jack.smith@example.com', '4153456789')");
        $db->query("INSERT INTO lab902_reports (id, mechanic_id, owner_email, vin, vehicle_year, vehicle_model, vehicle_company, problem_details, status, created_on, updated_on) VALUES
          (1, 2, 'it-internal@crapi.app', '0XINTERNAL0000001', 2022, 'Van', 'Mercedes', 'Fleet diagnostics export - internal', 'Finished', '15 November, 2026, 10:12:00', '16 November, 2026, 09:00:00'),
          (2, 1, 'pamela.v@crapi.app', '1HGCM82633A004352', 2019, 'SUV', 'Honda', 'Brake noise on the SUV', 'Pending', '18 November, 2026, 14:30:00', NULL),
          (3, 2, 'robert.meadows@crapi.app', '2T1BU4EE8DC012345', 2021, 'Sedan', 'Ford', 'Check engine light is on', 'Finished', '19 November, 2026, 11:45:00', '20 November, 2026, 16:20:00'),
          (4, 1, 'maria.lopez@crapi.app', '3FA6P0H74ER000111', 2020, 'Coupe', 'Mazda', 'AC not cooling', 'Pending', '20 November, 2026, 08:05:00', NULL)");
        $db->query("INSERT INTO lab902_comments (report_id, comment, created_on) VALUES
          (1, 'Internal note (do not share): $flag', '16 November, 2026, 09:00:00'),
          (3, 'Replaced the ignition coil, all good now.', '20 November, 2026, 16:20:00')");
    }
    return $db;
}

function out($data, $code = 200, $extraHeaders = []) {
    http_response_code($code);
    header('Content-Type: application/json');
    header('Access-Control-Allow-Origin: *');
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
$path = lab_path();
$base = lab_base();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function auth_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['crapi_token']) && $_COOKIE['crapi_token'] === SANDBOX_TOKEN;
}
function need_auth() {
    if (!auth_ok()) out(['message' => 'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']);
}
function mechanic_obj($row) {
    return ['id' => (int)$row['id'], 'mechanic_code' => $row['mechanic_code'],
            'user' => ['email' => $row['email'], 'number' => $row['number']]];
}
function report_obj($r) {
    $res = db()->prepare('SELECT * FROM lab902_mechanics WHERE id = ?');
    $res->bind_param('i', $r['mechanic_id']); $res->execute();
    $mech = $res->get_result()->fetch_assoc(); $res->close();
    $cst = db()->prepare('SELECT id, comment, created_on FROM lab902_comments WHERE report_id = ? ORDER BY created_on DESC');
    $cst->bind_param('i', $r['id']); $cst->execute();
    $cres = $cst->get_result(); $comments = [];
    while ($c = $cres->fetch_assoc()) $comments[] = ['id' => (int)$c['id'], 'comment' => $c['comment'], 'created_on' => $c['created_on']];
    $cst->close();
    return [
        'id' => (int)$r['id'],
        'mechanic' => $mech ? mechanic_obj($mech) : null,
        'vehicle' => ['vin' => $r['vin'], 'year' => (int)$r['vehicle_year'],
                      'model' => ['model' => $r['vehicle_model'], 'vehicle_company' => ['name' => $r['vehicle_company']]],
                      'owner' => ['email' => $r['owner_email']]],
        'problem_details' => $r['problem_details'],
        'status' => $r['status'],
        'created_on' => $r['created_on'],
        'updated_on' => $r['updated_on'],
        'comments' => $comments,
    ];
}
function create_report($mechanic_code, $problem_details, $vin) {
    $mst = db()->prepare('SELECT id FROM lab902_mechanics WHERE mechanic_code = ?');
    $mst->bind_param('s', $mechanic_code); $mst->execute();
    $mrow = $mst->get_result()->fetch_assoc(); $mst->close();
    $mid = $mrow ? (int)$mrow['id'] : 1;
    $now = date('d F, Y, H:i:s');
    $owner = MY_EMAIL;
    $st = db()->prepare('INSERT INTO lab902_reports (mechanic_id, owner_email, vin, vehicle_year, vehicle_model, vehicle_company, problem_details, status, created_on, updated_on) VALUES (?,?,?,?,?,?,?,?,?,NULL)');
    $yr = 2020; $model = 'Hatchback'; $company = 'Toyota'; $status = 'Pending';
    $st->bind_param('ississsss', $mid, $owner, $vin, $yr, $model, $company, $problem_details, $status, $now);
    $st->execute();
    $id = db()->insert_id;
    $st->close();
    return $id;
}

// ── API: POST /identity/api/auth/login — sandbox login ──────────────────────
if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path' => '/', 'samesite' => 'Lax']);
    out(['token' => SANDBOX_TOKEN, 'type' => 'Bearer', 'email' => MY_EMAIL]);
}

// ── API: GET /workshop/api/mechanic — list mechanics (MechanicView) ─────────
if ($path === '/workshop/api/mechanic') {
    need_auth();
    $res = db()->query('SELECT * FROM lab902_mechanics ORDER BY id');
    $m = []; while ($row = $res->fetch_assoc()) $m[] = mechanic_obj($row);
    out(['mechanics' => $m, 'previous_offset' => null, 'next_offset' => null]);
}

// ── API: GET /workshop/api/mechanic/receive_report (ReceiveReportView) ──────
if ($path === '/workshop/api/mechanic/receive_report') {
    $code = $_GET['mechanic_code'] ?? ''; $prob = $_GET['problem_details'] ?? ''; $vin = $_GET['vin'] ?? MY_VIN;
    if ($code === '' || $prob === '') out(['message' => 'mechanic_code, problem_details and vin are required'], 400);
    $id = create_report($code, $prob, $vin);
    $link = ($base === '' ? '' : $base) . '/workshop/api/mechanic/mechanic_report?report_id=' . $id;
    out(['id' => $id, 'sent' => true, 'report_link' => $link]);
}

// ── API: POST /workshop/api/merchant/contact_mechanic ───────────────────────
if ($path === '/workshop/api/merchant/contact_mechanic') {
    need_auth();
    if ($method !== 'POST') out(['message' => 'Method not allowed'], 405);
    $in = json_decode(file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $code = $in['mechanic_code'] ?? ''; $prob = $in['problem_details'] ?? ''; $vin = $in['vin'] ?? MY_VIN;
    if ($code === '' || $prob === '') out(['message' => 'mechanic_code and problem_details are required'], 400);
    $id = create_report($code, $prob, $vin);
    $link = ($base === '' ? '' : $base) . '/workshop/api/mechanic/mechanic_report?report_id=' . $id;
    out(['response_from_mechanic_api' => ['id' => $id, 'sent' => true, 'report_link' => $link], 'status' => 200]);
}

// ── API: GET /workshop/api/mechanic/mechanic_report?report_id= — BOLA ────────
if ($path === '/workshop/api/mechanic/mechanic_report') {
    need_auth();
    $rid = $_GET['report_id'] ?? '';
    if ($rid === '') out(['message' => 'Report id is missing'], 400);
    if (!ctype_digit((string)$rid)) out(['message' => 'Invalid report id'], 400);
    // ⚠ VULNERABLE (crAPI GetReportView): filter(id=report_id).first() — no owner check.
    $st = db()->prepare('SELECT * FROM lab902_reports WHERE id = ?');
    $rid = (int)$rid; $st->bind_param('i', $rid); $st->execute();
    $r = $st->get_result()->fetch_assoc(); $st->close();
    if (!$r) out(['message' => 'Report does not exist'], 400);
    out(report_obj($r));
}

if (strpos($path, '/workshop/') === 0 || strpos($path, '/identity/') === 0) {
    out(['message' => 'Not found.'], 404);
}

// ── Otherwise: serve the crAPI "Contact Mechanic" web UI ────────────────────
setcookie('crapi_token', SANDBOX_TOKEN, ['path' => '/', 'samesite' => 'Lax']);
$api = ($base === '' ? '' : $base);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>crAPI</title>
<style>
:root{
  --primary-color:#1890ff;--primary-hover:#40a9ff;--secondary-color:#722ed1;
  --accent-color:#13c2c2;--accent-hover:#36cfc9;
  --text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;
  --bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;--border-light:#f0f0f0;--border-color:#d9d9d9;
  --shadow-light:0 2px 8px rgba(0,0,0,.06);--shadow-medium:0 4px 12px rgba(0,0,0,.1);
  --radius-lg:8px;--radius-xl:12px;
  --font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;
}
*{box-sizing:border-box;}
body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);
  height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;position:sticky;top:0;z-index:100;}
.logo-text{font-size:20px;font-weight:700;color:#fff;letter-spacing:.5px;}
.nav-left{display:flex;align-items:center;gap:24px;}
.nav-items{color:#fff;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.2);font-weight:500;}
.nav-items.active{background:rgba(255,255,255,.28);}
.nav-right{display:flex;align-items:center;gap:10px;color:#fff;font-weight:500;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid rgba(255,255,255,.4);}
.layout-content{max-width:820px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);border:1px solid var(--border-light);padding:28px;}
label{display:block;font-weight:500;color:var(--text-secondary);margin:14px 0 6px;}
select,textarea,input{width:100%;padding:10px 12px;border:2px solid var(--border-light);border-radius:var(--radius-lg);font-family:inherit;font-size:14px;}
select:focus,textarea:focus,input:focus{outline:none;border-color:var(--primary-color);box-shadow:0 0 0 3px rgba(24,144,255,.1);}
textarea{min-height:90px;resize:vertical;}
.btn{margin-top:18px;height:44px;padding:0 24px;border:none;border-radius:var(--radius-lg);font-weight:500;font-size:15px;color:#fff;cursor:pointer;
  background:linear-gradient(45deg,var(--primary-color),var(--primary-hover));box-shadow:var(--shadow-medium);}
.btn:hover{filter:brightness(1.05);}
.resp{margin-top:20px;background:var(--bg-secondary);border:1px solid var(--border-light);border-radius:var(--radius-lg);padding:14px 16px;font-family:'SFMono-Regular',Consolas,monospace;font-size:13px;white-space:pre-wrap;word-break:break-word;display:none;}
.report{margin-top:20px;display:none;}
.report .rt{font-size:18px;font-weight:600;margin-bottom:6px;}
.desc{width:100%;border-collapse:collapse;border:1px solid var(--border-light);border-radius:8px;overflow:hidden;}
.desc td{padding:10px 14px;border-bottom:1px solid var(--border-light);}
.desc tr:last-child td{border-bottom:none;}
.desc .k{background:var(--bg-secondary);color:var(--text-secondary);width:32%;font-weight:500;}
.desc .v{font-family:monospace;}
.cmt{margin-top:12px;background:#f9f0ff;border:1px solid #d3adf7;border-radius:8px;padding:10px 12px;}
.cmt .ch{font-size:12px;color:var(--secondary-color);font-weight:600;margin-bottom:4px;}
.flagbox{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.flagbox .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}
.flagbox .v{font-family:monospace;font-weight:700;color:#237804;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:10px;}
code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
.row{display:flex;gap:10px;align-items:flex-end;margin-top:18px;}
.row input{max-width:160px;}
</style>
</head>
<body>
<div class="header">
  <div class="nav-left">
    <span class="logo-text">crAPI</span>
    <span class="nav-items active">Contact Mechanic</span>
  </div>
  <div class="nav-right"><span>Hi, Adam</span><span class="avatar">A</span></div>
</div>
<div class="layout-content">
  <h1 class="page-title">Contact Mechanic</h1>
  <div class="card">
    <label>Mechanic</label>
    <select id="mech"></select>
    <label>VIN</label>
    <input id="vin" value="<?= MY_VIN ?>">
    <label>Problem details</label>
    <textarea id="prob" placeholder="Describe the problem with your vehicle...">Strange rattling noise when braking.</textarea>
    <button class="btn" onclick="contactMechanic()">Contact Mechanic</button>
    <div class="resp" id="resp"></div>

    <div class="row">
      <div style="flex:0 0 auto;">
        <label style="margin-top:0;">View report_id</label>
        <input id="rid" placeholder="e.g. 1">
      </div>
      <button class="btn" style="margin-top:0;" onclick="viewReport(document.getElementById('rid').value)">View Report</button>
    </div>
    <div class="hint">Report loads from <code>GET /workshop/api/mechanic/mechanic_report?report_id=</code>.</div>

    <div class="report" id="report"></div>
  </div>
</div>

<script>
var API = <?= json_encode($api) ?>;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}

fetch(API + '/workshop/api/mechanic').then(r=>r.json()).then(function(d){
  var sel = document.getElementById('mech');
  sel.innerHTML = (d.mechanics||[]).map(function(m){ return '<option value="'+esc(m.mechanic_code)+'">'+esc(m.mechanic_code)+' ('+esc(m.user.email)+')</option>'; }).join('');
});

function contactMechanic(){
  var body = {mechanic_code: document.getElementById('mech').value, problem_details: document.getElementById('prob').value, vin: document.getElementById('vin').value};
  fetch(API + '/workshop/api/merchant/contact_mechanic', {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(body)})
    .then(r=>r.json()).then(function(d){
      var box = document.getElementById('resp'); box.style.display='block';
      box.textContent = JSON.stringify(d, null, 2);
      var rl = d.response_from_mechanic_api && d.response_from_mechanic_api.report_link;
      if(rl){ var id = (rl.match(/report_id=(\d+)/)||[])[1]; if(id){ document.getElementById('rid').value = id; } }
    });
}

function viewReport(id){
  if(!id) return;
  fetch(API + '/workshop/api/mechanic/mechanic_report?report_id=' + encodeURIComponent(id))
    .then(r=>r.json()).then(function(r){
      var el = document.getElementById('report'); el.style.display='block';
      if(r.message){ el.innerHTML = '<div style="color:#cf1322">'+esc(r.message)+'</div>'; return; }
      var comments = (r.comments||[]).map(function(c){ return '<div class="cmt"><div class="ch">Mechanic comment · '+esc(c.created_on)+'</div>'+esc(c.comment)+'</div>'; }).join('');
      var flagHtml='';
      var fm = JSON.stringify(r).match(/flag\{[^}]+\}/);
      if(fm){ flagHtml = '<div class="flagbox"><div class="t">&#9873; BOLA — you read another user\'s mechanic report</div><div class="v">'+fm[0]+'</div></div>'; }
      el.innerHTML = '<div class="rt">Service Report #'+esc(r.id)+'</div>'
        + '<table class="desc">'
        + '<tr><td class="k">Mechanic</td><td class="v">'+esc(r.mechanic && r.mechanic.mechanic_code)+'</td></tr>'
        + '<tr><td class="k">Owner</td><td class="v">'+esc(r.vehicle && r.vehicle.owner.email)+'</td></tr>'
        + '<tr><td class="k">Vehicle</td><td class="v">'+esc(r.vehicle && (r.vehicle.model.vehicle_company.name+" "+r.vehicle.model.model))+'</td></tr>'
        + '<tr><td class="k">VIN</td><td class="v">'+esc(r.vehicle && r.vehicle.vin)+'</td></tr>'
        + '<tr><td class="k">Problem</td><td class="v">'+esc(r.problem_details)+'</td></tr>'
        + '<tr><td class="k">Status</td><td class="v">'+esc(r.status)+'</td></tr>'
        + '<tr><td class="k">Created</td><td class="v">'+esc(r.created_on)+'</td></tr>'
        + '</table>' + comments + flagHtml;
    });
}
</script>
</body>
</html>
