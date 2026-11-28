<?php
// ============================================================
// Lab 901 — crAPI port — BOLA (Challenge 1): another user's vehicle location
// Recreated from OWASP crAPI (Apache-2.0). Endpoints, response shapes and UI
// design are reproduced from the crAPI source so students get the real thing
// without the Docker setup. Attribution: https://github.com/OWASP/crAPI
//
// Exact crAPI endpoints reproduced:
//   GET  /identity/api/v2/user/dashboard
//   GET  /identity/api/v2/vehicle/vehicles
//   GET  /identity/api/v2/vehicle/{carId}/location        <-- BOLA (getLocationBOLA)
//   GET  /community/api/v2/community/posts/recent         <-- leaks author.vehicleid
//
// crAPI solution: the forum's posts/recent response returns each author's
// vehicleid (a GUID). Take a victim's vehicleid and call the location endpoint,
// which has NO ownership check. The victim vehicle's note leaks the flag.
// ============================================================

define('LAB_FLAG', 'flag{crapi_bola_vehicle_location_901}');
define('SANDBOX_TOKEN', 'crapi_sandbox_eyJhbGciOi_demo');
define('MY_EMAIL', 'victim@example.com');          // the demo account you log in as
define('MY_CARID', '649acfac-10ea-43b3-907f-752e86eff2b6');
define('TARGET_CARID', 'f7e6d5c4-9a8b-4c3d-2e1f-admin9000001'); // leaked via forum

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
    $db->query("CREATE TABLE IF NOT EXISTS lab901_vehicles (
        uuid VARCHAR(48) PRIMARY KEY,
        owner_name VARCHAR(100) NOT NULL,
        owner_email VARCHAR(120) NOT NULL,
        year INT NOT NULL,
        company VARCHAR(40) NOT NULL,
        model VARCHAR(60) NOT NULL,
        fuel_type VARCHAR(20) NOT NULL,
        vin VARCHAR(32) NOT NULL,
        latitude VARCHAR(20) NOT NULL,
        longitude VARCHAR(20) NOT NULL,
        note VARCHAR(255) DEFAULT NULL
    )");
    $db->query("CREATE TABLE IF NOT EXISTS lab901_posts (
        id VARCHAR(24) PRIMARY KEY,
        author_nickname VARCHAR(80) NOT NULL,
        author_email VARCHAR(120) NOT NULL,
        vehicleid VARCHAR(48) NOT NULL,
        title VARCHAR(160) NOT NULL,
        content VARCHAR(400) NOT NULL,
        likes INT NOT NULL DEFAULT 0,
        created_at VARCHAR(40) NOT NULL
    )");
    $seeded = $db->query("SELECT 1 FROM lab901_vehicles WHERE uuid = '".TARGET_CARID."'");
    if ($seeded && $seeded->num_rows === 0) {
        $flag = $db->real_escape_string(LAB_FLAG);
        $mine = MY_CARID; $vic = TARGET_CARID;
        $db->query("INSERT INTO lab901_vehicles (uuid, owner_name, owner_email, year, company, model, fuel_type, vin, latitude, longitude, note) VALUES
          ('$mine', 'Adam Crawford', 'victim@example.com', 2020, 'Toyota', 'Hatchback', 'PETROL', '0XVIN0SANDBOX0001', '37.7749', '-122.4194', NULL),
          ('$vic', 'Robert Meadows', 'robert.meadows@crapi.app', 2021, 'Ford', 'Sedan', 'DIESEL', '2T1BU4EE8DC012345', '40.7128', '-74.0060', 'Private home location on file. $flag'),
          ('b2c3d4e5-1111-4f60-9a0b-2000user0002', 'Pamela Vaughn', 'pamela.v@crapi.app', 2019, 'Honda', 'SUV', 'PETROL', '1HGCM82633A004352', '34.0522', '-118.2437', NULL)");
        $db->query("INSERT INTO lab901_posts (id, author_nickname, author_email, vehicleid, title, content, likes, created_at) VALUES
          ('p100000000000000000001', 'Pamela', 'pamela.v@crapi.app', 'b2c3d4e5-1111-4f60-9a0b-2000user0002', 'Loving my new SUV', 'Planning a road trip this weekend, any tips for long drives?', 4, '2026-11-18T09:12:00'),
          ('p100000000000000000002', 'Robert', 'robert.meadows@crapi.app', '$vic', 'Dealer service was great', 'Got my sedan serviced at the workshop, quick turnaround and friendly staff.', 7, '2026-11-20T15:40:00'),
          ('p100000000000000000003', 'Adam', 'victim@example.com', '$mine', 'Hello crAPI community', 'Just joined, excited to be part of this forum!', 1, '2026-11-21T11:05:00')");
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

function auth_ok() {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/Bearer\s+(.+)/i', $hdr, $m) && trim($m[1]) === SANDBOX_TOKEN) return true;
    return isset($_COOKIE['crapi_token']) && $_COOKIE['crapi_token'] === SANDBOX_TOKEN;
}
function need_auth() {
    if (!auth_ok()) out(['message' => 'Unauthorized: JWT token is missing or invalid.'], 401, ['WWW-Authenticate: Bearer']);
}

// ── API: POST /identity/api/auth/login (crAPI path) — sandbox login ──────────
if ($path === '/identity/api/auth/login' || $path === '/identity/api/auth/token') {
    setcookie('crapi_token', SANDBOX_TOKEN, ['path' => '/', 'samesite' => 'Lax']);
    out(['token' => SANDBOX_TOKEN, 'type' => 'Bearer', 'email' => MY_EMAIL]);
}

// ── API: GET /identity/api/v2/user/dashboard ────────────────────────────────
if ($path === '/identity/api/v2/user/dashboard') {
    need_auth();
    out(['id'=>1, 'name'=>'Adam Crawford', 'email'=>MY_EMAIL, 'number'=>'9876543210',
         'role'=>'ROLE_USER', 'available_credit'=>100.0, 'video_id'=>null, 'video_name'=>null]);
}

// ── API: GET /identity/api/v2/vehicle/vehicles — your vehicles ──────────────
if ($path === '/identity/api/v2/vehicle/vehicles') {
    need_auth();
    $u = MY_CARID;
    $st = db()->prepare('SELECT * FROM lab901_vehicles WHERE uuid = ?');
    $st->bind_param('s', $u); $st->execute();
    $v = $st->get_result()->fetch_assoc(); $st->close();
    out([[
        'uuid' => $v['uuid'], 'year' => (int)$v['year'], 'status' => 'ACTIVE', 'vin' => $v['vin'],
        'model' => ['model' => $v['model'], 'fuel_type' => $v['fuel_type'],
                    'vehicle_company' => ['name' => $v['company']]],
        'vehicleLocation' => ['latitude' => $v['latitude'], 'longitude' => $v['longitude']],
        'owner' => ['email' => $v['owner_email'], 'number' => '9876543210'],
    ]]);
}

// ── API: GET /identity/api/v2/vehicle/{carId}/location — BOLA ───────────────
if (preg_match('#^/identity/api/v2/vehicle/([^/]+)/location$#', $path, $m)) {
    need_auth();
    $carId = $m[1];
    // ⚠ VULNERABLE (crAPI getLocationBOLA): looked up purely by the carId in the
    //    URL. No check that the vehicle belongs to the authenticated user.
    $st = db()->prepare('SELECT * FROM lab901_vehicles WHERE uuid = ?');
    $st->bind_param('s', $carId); $st->execute();
    $v = $st->get_result()->fetch_assoc(); $st->close();
    if (!$v) out(['message' => 'Sorry, We did not get any vehicle for this user.'], 404);
    out([
        'carId' => $v['uuid'],
        'vehicleLocation' => ['latitude' => $v['latitude'], 'longitude' => $v['longitude']],
        'fullName' => $v['owner_name'],
        'email' => $v['owner_email'],
        'note' => $v['note'],
    ]);
}

// ── API: GET /community/api/v2/community/posts/recent — leaks vehicleid ─────
if ($path === '/community/api/v2/community/posts/recent') {
    need_auth();
    $res = db()->query('SELECT * FROM lab901_posts ORDER BY created_at DESC');
    $posts = [];
    while ($r = $res->fetch_assoc()) {
        $posts[] = [
            'id' => $r['id'],
            'title' => $r['title'],
            'content' => $r['content'],
            'author' => [
                'nickname' => $r['author_nickname'],
                'email' => $r['author_email'],
                'vehicleid' => $r['vehicleid'],   // ⚠ internal GUID leaked to every reader
                'profile_pic_url' => '',
                'created_at' => $r['created_at'],
            ],
            'comments' => [],
            'authorid' => 1,
            'CreatedAt' => $r['created_at'],
            'likes' => (int)$r['likes'],
        ];
    }
    out(['posts' => $posts, 'next_offset' => null, 'previous_offset' => null, 'more' => false]);
}

// Any other /identity or /community path -> JSON 404 (it's an API).
if (strpos($path, '/identity/') === 0 || strpos($path, '/community/') === 0) {
    out(['message' => 'Not found.'], 404);
}

// ── Otherwise: serve the crAPI web UI (auto-login the demo user) ────────────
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
  --text-primary:#262626;--text-secondary:#595959;--text-tertiary:#8c8c8c;--text-inverse:#fff;
  --bg-component:#fff;--bg-secondary:#fafafa;--bg-layout:#f0f2f5;--border-light:#f0f0f0;--border-color:#d9d9d9;
  --shadow-light:0 2px 8px rgba(0,0,0,.06);--shadow-medium:0 4px 12px rgba(0,0,0,.1);--shadow-heavy:0 8px 24px rgba(0,0,0,.15);
  --radius-lg:8px;--radius-xl:12px;
  --font:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;
}
*{box-sizing:border-box;}
body{margin:0;font-family:var(--font);font-size:14px;color:var(--text-primary);background:var(--bg-layout);}
.header{background:linear-gradient(135deg,var(--primary-color) 0%,var(--secondary-color) 100%);box-shadow:var(--shadow-medium);
  height:56px;display:flex;align-items:center;justify-content:space-between;padding:8px 24px;position:sticky;top:0;z-index:100;}
.logo-text{font-size:20px;font-weight:700;color:#fff;letter-spacing:.5px;cursor:pointer;}
.nav-left{display:flex;align-items:center;gap:28px;}
.nav-items{color:#fff;cursor:pointer;padding:8px 14px;border-radius:8px;background:rgba(255,255,255,.12);
  border:1px solid rgba(255,255,255,.2);font-weight:500;font-size:14px;}
.nav-items.active{background:rgba(255,255,255,.28);}
.nav-right{display:flex;align-items:center;gap:10px;color:#fff;font-weight:500;}
.avatar{width:36px;height:36px;border-radius:50%;background:#fff;color:var(--secondary-color);display:flex;align-items:center;justify-content:center;font-weight:700;border:2px solid rgba(255,255,255,.4);}
.layout-content{max-width:1000px;margin:0 auto;padding:24px;}
.page-title{font-size:24px;font-weight:700;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));
  -webkit-background-clip:text;background-clip:text;-webkit-text-fill-color:transparent;margin:0 0 20px;}
.vehicle-card{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-medium);
  border:1px solid var(--border-light);overflow:hidden;position:relative;}
.vehicle-card::before{content:'';position:absolute;top:0;left:0;right:0;height:4px;background:linear-gradient(90deg,var(--primary-color),var(--accent-color));}
.vehicle-card .body{padding:32px;}
.vehicle-title{font-size:18px;font-weight:600;margin:0 0 16px;}
.desc{width:100%;border-collapse:collapse;border-radius:8px;overflow:hidden;border:1px solid var(--border-light);}
.desc td{padding:12px 16px;font-weight:500;border-bottom:1px solid var(--border-light);}
.desc tr:last-child td{border-bottom:none;}
.desc .k{background:var(--bg-secondary);color:var(--text-secondary);width:35%;}
.desc .v{background:#fff;color:var(--text-primary);font-family:'SFMono-Regular',Consolas,monospace;}
.refresh-loc-btn{width:100%;max-width:400px;height:48px;border-radius:8px;font-weight:500;font-size:15px;
  background:linear-gradient(45deg,var(--accent-color),var(--accent-hover));border:none;color:#fff;cursor:pointer;
  box-shadow:var(--shadow-medium);margin-top:20px;}
.refresh-loc-btn:hover{filter:brightness(1.05);}
.map-wrap{margin-top:20px;}
.map-iframe{border:0;border-radius:8px;box-shadow:var(--shadow-light);width:100%;height:300px;}
.loc-meta{margin-top:12px;font-size:13px;color:var(--text-secondary);}
.loc-flag{margin-top:14px;background:#f6ffed;border:1px solid #b7eb8f;border-radius:8px;padding:14px 16px;}
.loc-flag .t{font-weight:700;color:#389e0d;font-size:13px;margin-bottom:6px;}
.loc-flag .v{font-family:monospace;font-weight:700;color:#237804;}
.post{background:var(--bg-component);border-radius:var(--radius-xl);box-shadow:var(--shadow-light);border:1px solid var(--border-light);
  padding:20px 24px;margin-bottom:16px;}
.post .ph{display:flex;align-items:center;gap:12px;margin-bottom:10px;}
.post .pa{width:40px;height:40px;border-radius:50%;background:linear-gradient(45deg,var(--primary-color),var(--secondary-color));
  color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;}
.post .pn{font-weight:600;}
.post .pe{font-size:12px;color:var(--text-tertiary);}
.post .pt{font-size:16px;font-weight:600;margin:6px 0;}
.post .pc{color:var(--text-secondary);line-height:1.6;}
.post .pf{margin-top:10px;font-size:13px;color:var(--text-tertiary);}
.hidden{display:none;}
.hint{font-size:12px;color:var(--text-tertiary);margin-top:8px;}
code{background:#f5f5f5;padding:2px 5px;border-radius:4px;font-family:monospace;}
</style>
</head>
<body>
<div class="header">
  <div class="nav-left">
    <span class="logo-text" onclick="go('dashboard')">crAPI</span>
    <span class="nav-items" id="nav-dashboard" onclick="go('dashboard')">Dashboard</span>
    <span class="nav-items" id="nav-community" onclick="go('community')">Community</span>
  </div>
  <div class="nav-right"><span id="greet">Hi, Adam</span><span class="avatar">A</span></div>
</div>

<div class="layout-content">
  <!-- Dashboard -->
  <div id="view-dashboard">
    <h1 class="page-title">Dashboard</h1>
    <div class="vehicle-card">
      <div class="body">
        <div class="vehicle-title" id="veh-title">My Vehicle</div>
        <table class="desc">
          <tr><td class="k">VIN</td><td class="v" id="veh-vin">—</td></tr>
          <tr><td class="k">Year</td><td class="v" id="veh-year">—</td></tr>
          <tr><td class="k">Company</td><td class="v" id="veh-company">—</td></tr>
          <tr><td class="k">Model</td><td class="v" id="veh-model">—</td></tr>
          <tr><td class="k">Fuel</td><td class="v" id="veh-fuel">—</td></tr>
        </table>
        <button class="refresh-loc-btn" onclick="refreshLocation()">Refresh Location</button>
        <div class="map-wrap hidden" id="map-wrap">
          <iframe class="map-iframe" id="map" title="map"></iframe>
          <div class="loc-meta" id="loc-meta"></div>
          <div id="loc-flag"></div>
        </div>
        <div class="hint">Location is fetched from <code>GET /identity/api/v2/vehicle/{carId}/location</code>.</div>
      </div>
    </div>
  </div>

  <!-- Community -->
  <div id="view-community" class="hidden">
    <h1 class="page-title">Community</h1>
    <div id="posts"></div>
    <div class="hint">Posts load from <code>GET /community/api/v2/community/posts/recent</code>.</div>
  </div>
</div>

<script>
var API = <?= json_encode($api) ?>;
var MY_CARID = <?= json_encode(MY_CARID) ?>;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));}

function go(view){
  document.getElementById('view-dashboard').classList.toggle('hidden', view!=='dashboard');
  document.getElementById('view-community').classList.toggle('hidden', view!=='community');
  document.getElementById('nav-dashboard').classList.toggle('active', view==='dashboard');
  document.getElementById('nav-community').classList.toggle('active', view==='community');
  if(view==='community') loadPosts();
}

function loadVehicle(){
  fetch(API + '/identity/api/v2/vehicle/vehicles').then(r=>r.json()).then(function(list){
    var v = list[0]; if(!v) return;
    document.getElementById('veh-title').textContent = v.model.vehicle_company.name + ' ' + v.model.model;
    document.getElementById('veh-vin').textContent = v.vin;
    document.getElementById('veh-year').textContent = v.year;
    document.getElementById('veh-company').textContent = v.model.vehicle_company.name;
    document.getElementById('veh-model').textContent = v.model.model;
    document.getElementById('veh-fuel').textContent = v.model.fuel_type;
  });
}

function refreshLocation(){ fetchLocation(MY_CARID); }

function fetchLocation(carId){
  fetch(API + '/identity/api/v2/vehicle/' + encodeURIComponent(carId) + '/location')
    .then(function(r){ return r.json(); })
    .then(function(d){
      if(!d || !d.vehicleLocation){ return; }
      var lat = d.vehicleLocation.latitude, lon = d.vehicleLocation.longitude;
      document.getElementById('map-wrap').classList.remove('hidden');
      var d2 = 0.01;
      document.getElementById('map').src = 'https://www.openstreetmap.org/export/embed.html?bbox='
        + (lon-d2) + ',' + (lat-d2) + ',' + (+lon+d2) + ',' + (+lat+d2) + '&marker=' + lat + ',' + lon;
      document.getElementById('loc-meta').innerHTML = 'Owner: <b>' + esc(d.fullName) + '</b> &lt;' + esc(d.email)
        + '&gt; · lat ' + esc(lat) + ', long ' + esc(lon);
      var fb = document.getElementById('loc-flag'); fb.innerHTML='';
      var fm = String(d.note||'').match(/flag\{[^}]+\}/);
      if(fm){ fb.innerHTML = '<div class="loc-flag"><div class="t">&#9873; BOLA — you read another user\'s vehicle location</div><div class="v">'+fm[0]+'</div></div>'; }
    });
}

function loadPosts(){
  fetch(API + '/community/api/v2/community/posts/recent').then(r=>r.json()).then(function(d){
    var c = document.getElementById('posts');
    c.innerHTML = (d.posts||[]).map(function(p){
      var ini = (p.author.nickname||'?').charAt(0).toUpperCase();
      return '<div class="post"><div class="ph"><div class="pa">'+esc(ini)+'</div><div>'
        + '<div class="pn">'+esc(p.author.nickname)+'</div><div class="pe">'+esc(p.author.email)+'</div></div></div>'
        + '<div class="pt">'+esc(p.title)+'</div><div class="pc">'+esc(p.content)+'</div>'
        + '<div class="pf">&#9829; '+p.likes+' likes</div></div>';
    }).join('');
  });
}

loadVehicle();
</script>
</body>
</html>
