<?php
// Connectly — "delete anyone's featured media" IDOR.
// Ref: HackerOne #1608735 (LinkedIn). DELETE on the Voyager treasury-media
// endpoint takes a profileId + mediaId and deletes the media with no ownership
// check. Both ids are exposed in the victim's public profile (the featured
// single-media-viewer links), so no guessing is needed.

session_start();

// ── Database ────────────────────────────────────────────────────────────────
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'KrazePlanet';
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($db_host, $db_user, $db_pass);
if ($db->connect_error) { http_response_code(500); die('Service unavailable'); }
$db->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->select_db($db_name);
$db->set_charset('utf8mb4');

$db->query("CREATE TABLE IF NOT EXISTS lab_voy_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    slug VARCHAR(90) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    headline VARCHAR(190) NOT NULL DEFAULT '',
    location VARCHAR(120) NOT NULL DEFAULT '',
    verified TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_voy_featured (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    kind VARCHAR(10) NOT NULL DEFAULT 'IMAGE',
    title VARCHAR(160) NOT NULL DEFAULT '',
    subtitle VARCHAR(200) NOT NULL DEFAULT '',
    hue INT NOT NULL DEFAULT 210,
    protected TINYINT(1) NOT NULL DEFAULT 0,
    secret VARCHAR(120) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Profile photos, covers, about/experience, featured images and the home feed.
// Image columns hold Unsplash photo ids (see img()).
$db->query("ALTER TABLE lab_voy_users
    ADD COLUMN IF NOT EXISTS avatar VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS cover VARCHAR(40) NULL,
    ADD COLUMN IF NOT EXISTS about TEXT NULL,
    ADD COLUMN IF NOT EXISTS experience TEXT NULL,
    ADD COLUMN IF NOT EXISTS connections INT NOT NULL DEFAULT 0");
$db->query("ALTER TABLE lab_voy_featured ADD COLUMN IF NOT EXISTS image VARCHAR(40) NULL");
$db->query("CREATE TABLE IF NOT EXISTS lab_voy_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    author_id INT NOT NULL,
    body TEXT NOT NULL,
    image VARCHAR(40) NULL,
    likes INT NOT NULL DEFAULT 0,
    comments INT NOT NULL DEFAULT 0,
    reposts INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed people + featured media (ids incremental, exposed in profile links) ─
$seed = $db->query("SELECT id FROM lab_voy_users WHERE slug='sarah-chen'");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_voy_users AUTO_INCREMENT=3100");
    $u = $db->prepare("INSERT INTO lab_voy_users (email,password,slug,name,headline,location,verified) VALUES (?,?,?,?,?,?,?)");
    $seeds = [
        ['sarah.chen@connectly.example', password_hash('sarah-staff-2026',PASSWORD_BCRYPT),'sarah-chen','Sarah Chen','VP of Engineering at Northwind · Keynote Speaker','San Francisco, CA',1],
        ['marco.reyes@connectly.example', password_hash('marco-2026',PASSWORD_BCRYPT),'marco-reyes','Marco Reyes','Product Designer · ex-Figma','Austin, TX',0],
    ];
    foreach ($seeds as $s) { $u->bind_param('ssssssi',$s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6]); $u->execute(); }
    $u->close();
    $sarahId = 3100; $marcoId = 3101;
    $db->query("ALTER TABLE lab_voy_featured AUTO_INCREMENT=90200");
    $f = $db->prepare("INSERT INTO lab_voy_featured (owner_id,kind,title,subtitle,hue,protected,secret) VALUES (?,?,?,?,?,?,?)");
    $items = [
        // Sarah's pinned, verified keynote announcement — the protected target.
        [$sarahId,'IMAGE','Keynote: Scaling Northwind to 1B requests/day','Featured talk · DevCon 2026', 265, 1, null],
        [$sarahId,'LINK','“Women in Engineering Leadership” — my panel recap','northwind.example/blog', 210, 0, null],
        [$marcoId,'IMAGE','Redesigning the Connectly profile','Case study', 150, 0, null],
    ];
    foreach ($items as $r) { $f->bind_param('issssis',$r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6]); $f->execute(); }
    $f->close();
}

// Older databases stored a flag on the pinned keynote; clear it.
$db->query("UPDATE lab_voy_featured SET secret=NULL WHERE secret IS NOT NULL");

// Rest of the network: extra members with photos, experience and featured work.
// [slug, name, headline, location, verified, avatar, cover, connections, about, experience[], featured[]]
$network = [
    ['sarah-chen', 'Sarah Chen', null, null, 1, '1573496359142-b8d87734a5a2', '1451187580459-43490279c0fa', 12480,
     "I lead a 140-person engineering org at Northwind, where we run the payments and identity platform behind 30M+ customers. Before that I built infrastructure teams at two startups (one acquired).\n\nI speak about scaling systems and scaling teams — and the uncomfortable overlap between the two.",
     [['VP of Engineering', 'Northwind', '2022 – Present', 'Payments, identity and platform reliability. Grew the org from 45 to 140 engineers.'],
      ['Director of Infrastructure', 'Lumen Labs', '2018 – 2022', 'Led the move to multi-region; cut p99 latency by 63%.'],
      ['Senior Software Engineer', 'Brightpath (acq. 2017)', '2014 – 2018', 'Built the event pipeline that processed 2B events/day.']], []],
    ['marco-reyes', 'Marco Reyes', null, null, 0, '1507003211169-0a1dd7228f2d', '1499951360447-b19be8fe80f5', 864,
     "Product designer focused on profiles, identity and trust surfaces. I like turning messy flows into calm ones. Previously on the collaboration team at a large design-tools company.",
     [['Product Designer', 'Connectly', '2024 – Present', 'Profile, Featured and creator tools.'],
      ['Senior Product Designer', 'Canvasly', '2020 – 2024', 'Multiplayer editing and comments.']],
     [['IMAGE', 'Design system tokens for dark mode', 'Dribbble shot', '1558655146-9f40138edfeb']]],
    ['priya-nair', 'Priya Nair', 'Senior Data Scientist at Northwind · Churn & Forecasting', 'Seattle, WA', 1, '1580489944761-15a19d654956', '1551288049-bebda4e38f71', 3215,
     "Data scientist building forecasting and churn models that product teams actually use. Python, SQL, and a lot of patience with messy event data.",
     [['Senior Data Scientist', 'Northwind', '2021 – Present', 'Churn prediction, LTV forecasting, experimentation platform.'],
      ['Data Scientist', 'Quantive', '2018 – 2021', 'Demand forecasting for 1,200 retail locations.']],
     [['IMAGE', 'What 18 months of churn modelling taught us', 'Blog post · 9 min read', '1460925895917-afdab827c52f']]],
    ['james-oconnor', "James O'Connor", 'Technical Recruiter at Northwind · We are hiring!', 'New York, NY', 0, '1519085360753-af0119f7cbe7', '1504384308090-c894fdcc538d', 9870,
     "I help engineers find teams where they do their best work. Currently hiring for platform, data and mobile roles at Northwind. DMs open.",
     [['Technical Recruiter', 'Northwind', '2023 – Present', 'Engineering hiring across platform, data and mobile.'],
      ['Talent Partner', 'Hirewell', '2019 – 2023', 'Placed 120+ engineers at Series A–C startups.']],
     [['IMAGE', "We're hiring: 12 engineering roles", 'Northwind Careers', '1600880292203-757bb62b4baf']]],
    ['elena-petrova', 'Elena Petrova', 'UX Researcher · Interviewing users so you don’t guess', 'Berlin, Germany', 0, '1438761681033-6461ffad8d80', '1552664730-d307ca884978', 1940,
     "Mixed-methods UX researcher. I run discovery programmes, usability studies and the occasional very long diary study.",
     [['Lead UX Researcher', 'Fieldnote', '2022 – Present', 'Built the research ops function from scratch.'],
      ['UX Researcher', 'Mobilio', '2019 – 2022', 'Onboarding and retention research for a 5M-user app.']],
     [['LINK', 'Interviewing 40 users in two weeks: my playbook', 'fieldnote.example/blog', '1501504905252-473c47e087f8']]],
    ['david-kim', 'David Kim', 'Staff Backend Engineer at Northwind · Go, Postgres, Kafka', 'Toronto, Canada', 0, '1500648767791-00dcc994a43e', '1555066931-4365d14bab8c', 2760,
     "Backend engineer who enjoys the boring parts: rate limiting, idempotency, retries and on-call that doesn't page you at 3am.",
     [['Staff Backend Engineer', 'Northwind', '2021 – Present', 'API gateway, rate limiting, idempotent payments.'],
      ['Senior Engineer', 'Shopwave', '2017 – 2021', 'Order pipeline and inventory service.']],
     [['LINK', 'Open-sourcing our distributed rate limiter', 'github.example/northwind/ratelimit', '1517694712202-14dd9538aa97']]],
    ['amara-okafor', 'Amara Okafor', 'Head of People at Northwind · Remote-first culture', 'London, UK', 1, '1573497019940-1c28c88b4f3e', '1515187029135-18ee286d815b', 6105,
     "People leader building remote-first teams across 14 countries. I care about fair pay, clear career ladders and meetings that could have been documents.",
     [['Head of People', 'Northwind', '2022 – Present', 'Remote-first operating model across 14 countries.'],
      ['People Partner', 'Orbit', '2018 – 2022', 'Scaled the company from 80 to 600 people.']],
     [['IMAGE', 'Our remote-first culture playbook', 'Northwind handbook', '1529156069898-49953e39b3ac']]],
    ['tom-becker', 'Tom Becker', 'CTO at Northwind · Board advisor', 'San Francisco, CA', 1, '1560250097-0b93528c311a', '1497366216548-37526070297c', 15320,
     "CTO at Northwind. Three-time founder, one-time acquirer, full-time believer in small teams with clear ownership.",
     [['Chief Technology Officer', 'Northwind', '2019 – Present', 'Engineering, security and data.'],
      ['Co-founder & CTO', 'Brightpath (acq.)', '2012 – 2017', 'Built and sold an analytics platform.']],
     [['IMAGE', 'Northwind engineering all-hands, Q2', 'Event recap', '1505373877841-8d25f7d46678']]],
];

$findSlug = $db->prepare("SELECT id, avatar FROM lab_voy_users WHERE slug=?");
foreach ($network as $p) {
    [$slug, $name, $headline, $loc, $ver, $avatar, $cover, $conns, $about, $exp, $feats] = $p;
    $findSlug->bind_param('s', $slug); $findSlug->execute();
    $row = $findSlug->get_result()->fetch_assoc();
    if (!$row) {
        $email = $slug . '@connectly.example';
        $pw = password_hash(bin2hex(random_bytes(12)), PASSWORD_BCRYPT);
        $ins = $db->prepare("INSERT INTO lab_voy_users (email,password,slug,name,headline,location,verified) VALUES (?,?,?,?,?,?,?)");
        $ins->bind_param('ssssssi', $email, $pw, $slug, $name, $headline, $loc, $ver);
        $ins->execute(); $uid = $db->insert_id; $ins->close();
        $fi = $db->prepare("INSERT INTO lab_voy_featured (owner_id,kind,title,subtitle,image) VALUES (?,?,?,?,?)");
        foreach ($feats as $f) { $fi->bind_param('issss', $uid, $f[0], $f[1], $f[2], $f[3]); $fi->execute(); }
        $fi->close();
        $row = ['id' => $uid, 'avatar' => null];
    } elseif ($slug === 'marco-reyes' && $row['avatar'] === null) {
        $uid = (int)$row['id'];
        $fi = $db->prepare("INSERT INTO lab_voy_featured (owner_id,kind,title,subtitle,image) VALUES (?,?,?,?,?)");
        foreach ($feats as $f) { $fi->bind_param('issss', $uid, $f[0], $f[1], $f[2], $f[3]); $fi->execute(); }
        $fi->close();
    }
    if ($row['avatar'] === null) {
        $expJson = json_encode($exp);
        $up = $db->prepare("UPDATE lab_voy_users SET avatar=?, cover=?, about=?, experience=?, connections=? WHERE id=?");
        $up->bind_param('ssssii', $avatar, $cover, $about, $expJson, $conns, $row['id']);
        $up->execute(); $up->close();
    }
}
$findSlug->close();

// Images for the original seeded featured items, then a fallback for anything else.
$db->query("UPDATE lab_voy_featured SET image='1540575467063-178a50c2df87' WHERE image IS NULL AND title LIKE 'Keynote:%'");
$db->query("UPDATE lab_voy_featured SET image='1531482615713-2afd69097998' WHERE image IS NULL AND title LIKE '%Women in Engineering%'");
$db->query("UPDATE lab_voy_featured SET image='1561070791-2526d30994b5' WHERE image IS NULL AND title LIKE 'Redesigning the Connectly%'");
$starterPool = ['1519389950473-47ba0277781c', '1486312338219-ce68d2c6f44d', '1501504905252-473c47e087f8', '1499951360447-b19be8fe80f5', '1542744173-8e7e53415bb0'];
$res = $db->query("SELECT id FROM lab_voy_featured WHERE image IS NULL");
while ($res && $r = $res->fetch_assoc()) {
    $im = $starterPool[(int)$r['id'] % count($starterPool)];
    $db->query("UPDATE lab_voy_featured SET image='" . $im . "' WHERE id=" . (int)$r['id']);
}
// Members who joined before covers existed
$db->query("UPDATE lab_voy_users SET cover='1522071820081-009f0129c71c', connections=FLOOR(40 + RAND()*400) WHERE cover IS NULL");

// Home feed posts
$hasPosts = $db->query("SELECT COUNT(*) c FROM lab_voy_posts")->fetch_assoc()['c'];
if ((int)$hasPosts === 0) {
    $posts = [
        ['sarah-chen', "Thrilled to share that I'll be giving the opening keynote at DevCon 2026: \"Scaling Northwind to 1B requests/day\".\n\nWe'll cover the three rewrites we didn't do, the one we did, and what it cost us. Slides are pinned on my profile.", '1540575467063-178a50c2df87', 1284, 96, 41, 2],
        ['priya-nair', "New write-up: what 18 months of churn modelling taught us. Spoiler: the best feature wasn't in the model, it was a support ticket tag nobody was using.", '1551288049-bebda4e38f71', 432, 38, 12, 5],
        ['james-oconnor', "Northwind is hiring! 12 open engineering roles across platform, data and mobile. Fully remote within US/Canada/UK. Comment \"interested\" and I'll reach out.", '1600880292203-757bb62b4baf', 918, 211, 57, 9],
        ['marco-reyes', "Spent the week redesigning the Featured section on profiles. Bigger thumbnails, clearer ownership controls, and one less modal. Case study on my profile.", '1561070791-2526d30994b5', 276, 24, 6, 20],
        ['amara-okafor', "Remote-first doesn't mean remote-only. Twice a year our whole team gets together in person — this was Lisbon. Same people, very different conversations.", '1515187029135-18ee286d815b', 1530, 87, 33, 30],
        ['david-kim', "Our distributed rate limiter is now open source. Token bucket, Redis-backed, and battle-tested at ~40k RPS. PRs welcome.", '1555066931-4365d14bab8c', 689, 52, 74, 46],
    ];
    $pst = $db->prepare("INSERT INTO lab_voy_posts (author_id, body, image, likes, comments, reposts, created_at)
                         SELECT id, ?, ?, ?, ?, ?, DATE_SUB(NOW(), INTERVAL ? HOUR) FROM lab_voy_users WHERE slug=?");
    foreach ($posts as $p) { $pst->bind_param('ssiiiis', $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[0]); $pst->execute(); }
    $pst->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function img($id, $w, $h = null) {
    return 'https://images.unsplash.com/photo-' . rawurlencode($id) . '?auto=format&fit=crop&q=70&w=' . (int)$w . ($h ? '&h=' . (int)$h : '');
}
function avatar($u, $px, $extra = '') {
    if (!empty($u['avatar'])) {
        return '<img class="av ' . $extra . '" style="width:' . $px . 'px;height:' . $px . 'px" src="' . esc(img($u['avatar'], $px * 2, $px * 2)) . '" alt="' . esc($u['name']) . '">';
    }
    return '<div class="av av-init ' . $extra . '" style="width:' . $px . 'px;height:' . $px . 'px;font-size:' . round($px * 0.42) . 'px">' . esc(strtoupper(substr($u['name'], 0, 1))) . '</div>';
}
function ago($seconds) {
    $d = (int)$seconds;
    if ($d < 3600) return max(1, (int)($d / 60)) . 'm';
    if ($d < 86400) return (int)($d / 3600) . 'h';
    if ($d < 604800) return (int)($d / 86400) . 'd';
    return (int)($d / 604800) . 'w';
}
function cur_user($db){
    if (empty($_SESSION['voy_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_voy_users WHERE id=?");
    $st->bind_param('i',$_SESSION['voy_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function user_by_slug($db,$slug){
    $st = $db->prepare("SELECT * FROM lab_voy_users WHERE slug=?");
    $st->bind_param('s',$slug); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}
function featured_of($db,$ownerId){
    $st = $db->prepare("SELECT * FROM lab_voy_featured WHERE owner_id=? ORDER BY id ASC");
    $st->bind_param('i',$ownerId); $st->execute();
    $r = $st->get_result(); $out=[]; while($x=$r->fetch_assoc())$out[]=$x; $st->close();
    return $out;
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error=''; $notice='';

if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ── Voyager DELETE endpoint — the vulnerable surface ────────────────────────
$uri = $_SERVER['REQUEST_URI'] ?? '';
$isVoyager = (strpos(strtok($uri,'?'),'/voyager/api/') !== false) || ($view === 'voyager');
if ($isVoyager) {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['status'=>401,'message'=>'Not authenticated']); exit; }
    if ($_SERVER['REQUEST_METHOD'] !== 'DELETE') { http_response_code(405); echo json_encode(['status'=>405,'message'=>'Method not allowed']); exit; }

    // urn:li:fsd_profileTreasuryMedia:(<profileId>,<mediaId>)
    $profileId = 0; $mediaId = 0;
    if (preg_match('#profileTreasuryMedia:\((\d+),(\d+)\)#', $uri, $m)) { $profileId=(int)$m[1]; $mediaId=(int)$m[2]; }
    if (!$mediaId && isset($_GET['mediaId'])) $mediaId = (int)$_GET['mediaId'];
    if (!$profileId && isset($_GET['profileId'])) $profileId = (int)$_GET['profileId'];
    if (!$mediaId) { http_response_code(400); echo json_encode(['status'=>400,'message'=>'Invalid treasury media URN']); exit; }

    $st = $db->prepare("SELECT * FROM lab_voy_featured WHERE id=?");
    $st->bind_param('i',$mediaId); $st->execute();
    $media = $st->get_result()->fetch_assoc(); $st->close();
    if (!$media) { http_response_code(404); echo json_encode(['status'=>404,'message'=>'Treasury media not found']); exit; }

    // VULNERABLE: deletes the media by id with no check that it belongs to the
    // authenticated member (profileId from the request is trusted / ignored).
    $del = $db->prepare("DELETE FROM lab_voy_featured WHERE id=?");
    $del->bind_param('i',$mediaId); $del->execute(); $del->close();

    echo json_encode(['status'=>200,'deleted'=>true,'treasuryMediaId'=>$mediaId,'profileId'=>(int)$media['owner_id']]);
    exit;
}

// ── Register / Login ────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD']==='POST') {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??''; $name=trim($_POST['name']??'');
    if ($email===''||strlen($pass)<6||$name==='') { $error='Enter your name, a valid email, and a 6+ char password.'; }
    else {
        $chk=$db->prepare("SELECT id FROM lab_voy_users WHERE email=?"); $chk->bind_param('s',$email); $chk->execute();
        $exists=$chk->get_result()->num_rows>0; $chk->close();
        if ($exists) { $error='An account with that email already exists.'; }
        else {
            $base = preg_replace('/[^a-z0-9]+/','-',strtolower($name)); $base=trim($base,'-'); if($base==='')$base='member';
            $slug=$base; $n=1;
            while (user_by_slug($db,$slug)) { $slug=$base.'-'.(++$n); }
            $h=password_hash($pass,PASSWORD_BCRYPT);
            $st=$db->prepare("INSERT INTO lab_voy_users (email,password,slug,name,headline,location,cover,connections) VALUES (?,?,?,?, 'Member at Connectly','', '1522071820081-009f0129c71c', 12) ");
            $st->bind_param('ssss',$email,$h,$slug,$name); $st->execute();
            $uid=$db->insert_id; $st->close();
            // Starter featured item so the new member has something to delete
            $im = $starterPool[$uid % count($starterPool)];
            $st=$db->prepare("INSERT INTO lab_voy_featured (owner_id,kind,title,subtitle,hue,image) VALUES (?, 'IMAGE','My first project','Added to Featured', 190, ?)");
            $st->bind_param('is',$uid,$im); $st->execute(); $st->close();
            $_SESSION['voy_uid']=$uid; header('Location: index.php?view=me'); exit;
        }
    }
}
if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['email'])) {
    $email=trim($_POST['email']??''); $pass=$_POST['password']??'';
    $st=$db->prepare("SELECT * FROM lab_voy_users WHERE email=?"); $st->bind_param('s',$email); $st->execute();
    $u=$st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass,$u['password'])) { $_SESSION['voy_uid']=$u['id']; header('Location: index.php?view=me'); exit; }
    $error='Invalid email or password.';
}

$me = cur_user($db);

// Profile / media to show
$profileUser = null; $media = null;
if ($view === 'profile') { $profileUser = user_by_slug($db, $_GET['slug'] ?? ''); }
elseif ($view === 'me' && $me) { $profileUser = $me; }
elseif ($view === 'media') {
    $profileUser = user_by_slug($db, $_GET['slug'] ?? '');
    if ($profileUser) {
        $mid = (int)($_GET['mediaId'] ?? 0);
        $st = $db->prepare("SELECT * FROM lab_voy_featured WHERE id=? AND owner_id=?");
        $st->bind_param('ii', $mid, $profileUser['id']); $st->execute();
        $media = $st->get_result()->fetch_assoc(); $st->close();
    }
}

if (($view==='me' || $view==='home') && !$me) { header('Location: index.php'); exit; }
if (!$me && $view==='' && $action===''){ /* show login */ }
elseif ($me && $view==='' && $action==='' && $_SERVER['REQUEST_METHOD']==='GET') { header('Location: index.php?view=me'); exit; }

// Suggestions (sidebar) and home feed
$people = [];
if ($me || $profileUser) {
    $excl = [(int)($me['id'] ?? 0), (int)($profileUser['id'] ?? 0)];
    $r = $db->query("SELECT * FROM lab_voy_users WHERE id NOT IN (" . implode(',', $excl) . ") AND avatar IS NOT NULL ORDER BY verified DESC, connections DESC LIMIT 5");
    while ($r && $x=$r->fetch_assoc()) $people[]=$x;
}
$feed = [];
if ($me && $view==='home') {
    $r = $db->query("SELECT p.*, TIMESTAMPDIFF(SECOND, p.created_at, NOW()) AS age, u.name, u.slug, u.headline, u.avatar, u.verified FROM lab_voy_posts p JOIN lab_voy_users u ON u.id=p.author_id ORDER BY p.created_at DESC LIMIT 20");
    while ($r && $x=$r->fetch_assoc()) $feed[]=$x;
}

$featured = $profileUser ? featured_of($db, $profileUser['id']) : [];
$isOwnProfile = ($me && $profileUser && (int)$me['id']===(int)$profileUser['id']);
$experience = ($profileUser && $profileUser['experience']) ? (json_decode($profileUser['experience'], true) ?: []) : [];

$pageTitle = 'Connectly';
if ($view==='home') $pageTitle = 'Feed · Connectly';
elseif ($media) $pageTitle = $media['title'].' · Connectly';
elseif ($profileUser) $pageTitle = $profileUser['name'].' · Connectly';
elseif ($action==='register') $pageTitle='Join Connectly';
elseif (!$me) $pageTitle='Sign in · Connectly';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#F4F2EE;color:#1B1F23;line-height:1.5;min-height:100vh;}
a{color:#0A66C2;text-decoration:none;}a:hover{text-decoration:underline;}
img{display:block;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

/* nav */
.nav{background:#fff;border-bottom:1px solid #E6E6E6;height:56px;position:sticky;top:0;z-index:20;}
.nav-in{max-width:1128px;margin:0 auto;height:100%;display:flex;align-items:center;gap:10px;padding:0 16px;}
.logo{display:flex;align-items:center;gap:2px;font-weight:800;font-size:1.25rem;color:#0A66C2;letter-spacing:-.02em;text-decoration:none!important;}
.logo b{background:#0A66C2;color:#fff;padding:0 6px;border-radius:5px;margin-left:1px;}
.search{position:relative;flex:0 1 280px;}
.search input{width:100%;background:#EEF3F8;border:1px solid transparent;border-radius:6px;padding:8px 12px 8px 34px;font:inherit;font-size:.86rem;}
.search input:focus{outline:none;border-color:#0A66C2;background:#fff;}
.search svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:16px;height:16px;fill:#5E6468;}
.nav-sp{flex:1;}
.nav-items{display:flex;align-items:stretch;height:100%;}
.ni{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:2px;min-width:76px;color:#5E6468;font-size:.72rem;text-decoration:none!important;border-bottom:2px solid transparent;}
.ni svg{width:22px;height:22px;fill:currentColor;}
.ni:hover{color:#1B1F23;}
.ni.on{color:#1B1F23;border-bottom-color:#1B1F23;}
.ni .av{width:24px!important;height:24px!important;}
.av{border-radius:50%;object-fit:cover;flex-shrink:0;background:#DCE6F1;}
.av-init{background:#0A66C2;color:#fff;font-weight:700;display:flex;align-items:center;justify-content:center;}
@media(max-width:820px){.ni span{display:none}.ni{min-width:48px}.search{display:none}}

/* auth */
.auth-page{min-height:100vh;display:grid;grid-template-columns:1fr 1fr;background:#fff;}
.auth-left{display:flex;flex-direction:column;justify-content:center;padding:48px 8%;}
.auth-left .logo{font-size:1.6rem;margin-bottom:36px;}
.auth-h{font-size:2.3rem;line-height:1.15;font-weight:400;color:#8F5849;margin-bottom:28px;max-width:460px;}
.auth-right{position:relative;background:#DCE6F1 center/cover no-repeat;}
.auth-right::after{content:'';position:absolute;inset:0;background:linear-gradient(180deg,rgba(10,102,194,0) 55%,rgba(10,30,60,.55));}
.auth-quote{position:absolute;left:36px;right:36px;bottom:32px;color:#fff;z-index:1;font-size:.95rem;}
.auth-quote b{display:block;font-size:1.15rem;margin-bottom:4px;}
@media(max-width:860px){.auth-page{grid-template-columns:1fr}.auth-right{display:none}.auth-h{font-size:1.8rem}}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#1B1F23;margin-bottom:5px;}
.inp{width:100%;max-width:420px;padding:12px 13px;border:1px solid #9CA3AF;border-radius:6px;font-size:.95rem;color:#1B1F23;font-family:inherit;margin-bottom:14px;display:block;}
.inp:focus{outline:none;border-color:#0A66C2;box-shadow:0 0 0 2px rgba(10,102,194,.25);}
.btn{border:none;border-radius:24px;font-size:.95rem;font-weight:600;cursor:pointer;font-family:inherit;padding:11px 22px;display:inline-flex;align-items:center;gap:6px;text-decoration:none!important;}
.btn-primary{background:#0A66C2;color:#fff;}.btn-primary:hover{background:#004182;}
.btn-wide{width:100%;max-width:420px;justify-content:center;padding:13px;}
.btn-outline{background:#fff;border:1px solid #0A66C2;color:#0A66C2;padding:6px 16px;font-size:.86rem;}
.btn-outline:hover{background:#EAF2FB;}
.btn-muted{background:#fff;border:1px solid #5E6468;color:#5E6468;padding:6px 16px;font-size:.86rem;}
.btn-sm{padding:6px 16px;font-size:.86rem;}
.btn-danger{background:#fff;border:1px solid #B24020;color:#B24020;padding:5px 14px;font-size:.8rem;border-radius:20px;cursor:pointer;font-weight:600;font-family:inherit;}
.btn-danger:hover{background:#FCEEEA;}
.alert{border-radius:8px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;max-width:420px;}
.alert-err{background:#FDEDED;color:#8E1B1B;border:1px solid #F5C2C2;}
.auth-foot{margin-top:18px;font-size:.9rem;color:#5E6468;}
.legal{font-size:.74rem;color:#8C9196;margin-top:30px;}

/* layout */
.layout{max-width:1128px;margin:0 auto;padding:24px 16px;display:grid;gap:24px;}
.layout-home{grid-template-columns:225px minmax(0,1fr) 300px;}
.layout-profile{grid-template-columns:minmax(0,1fr) 300px;}
@media(max-width:1000px){.layout-home{grid-template-columns:minmax(0,1fr) 300px}.col-left{display:none}}
@media(max-width:760px){.layout-home,.layout-profile{grid-template-columns:1fr}.col-right{display:none}}
.box{background:#fff;border:1px solid #E6E6E6;border-radius:10px;overflow:hidden;margin-bottom:10px;}
.box-pad{padding:18px 20px;}
.box h2{font-size:1.15rem;font-weight:700;}
.box h3{font-size:1rem;font-weight:600;margin-bottom:12px;}
.muted{color:#5E6468;font-size:.84rem;}

/* mini profile */
.mini .cov{height:58px;background:#A0B4B7 center/cover;}
.mini .body{padding:0 14px 14px;text-align:center;}
.mini .av{margin:-34px auto 8px;border:2px solid #fff;}
.mini .nm{font-weight:600;font-size:1rem;}
.mini .hd{font-size:.76rem;color:#5E6468;margin-top:2px;}
.mini .stat{display:flex;justify-content:space-between;font-size:.76rem;color:#5E6468;padding:10px 14px;border-top:1px solid #EEE;}
.mini .stat b{color:#0A66C2;}

/* feed */
.composer{display:flex;gap:10px;align-items:center;}
.composer .fake{flex:1;border:1px solid #9CA3AF;border-radius:30px;padding:11px 16px;color:#5E6468;font-size:.88rem;font-weight:500;}
.comp-actions{display:flex;justify-content:space-around;margin-top:10px;}
.comp-actions span{font-size:.82rem;font-weight:600;color:#5E6468;display:flex;align-items:center;gap:6px;padding:8px;}
.comp-actions i{width:18px;height:18px;border-radius:4px;display:inline-block;}
.post-h{display:flex;gap:10px;padding:14px 16px 8px;}
.post-h .nm{font-weight:600;font-size:.9rem;color:#1B1F23;}
.post-h .hd{font-size:.76rem;color:#5E6468;line-height:1.35;}
.post-b{padding:0 16px 12px;font-size:.9rem;white-space:pre-line;}
.post-img{width:100%;height:auto;max-height:440px;object-fit:cover;background:#EEE;}
.post-stats{display:flex;justify-content:space-between;padding:8px 16px;font-size:.76rem;color:#5E6468;border-bottom:1px solid #EEE;}
.post-stats .rx{display:flex;align-items:center;gap:4px;}
.post-stats .rx i{width:16px;height:16px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:9px;color:#fff;font-style:normal;}
.post-act{display:flex;justify-content:space-around;padding:4px 8px;}
.post-act span{flex:1;text-align:center;font-size:.84rem;font-weight:600;color:#5E6468;padding:10px 4px;border-radius:4px;cursor:pointer;}
.post-act span:hover{background:#F3F3F3;}

/* suggestions */
.sugg{display:flex;gap:10px;padding:10px 0;}
.sugg .nm{font-weight:600;font-size:.86rem;color:#1B1F23;}
.sugg .hd{font-size:.76rem;color:#5E6468;line-height:1.35;margin-bottom:6px;}
.news li{list-style:none;padding:6px 0;}
.news b{display:block;font-size:.84rem;}
.news small{color:#8C9196;font-size:.74rem;}

/* profile */
.pcover{height:200px;background:#A0B4B7 center/cover;}
.pbody{padding:0 24px 22px;position:relative;}
.pbody .pav{margin-top:-84px;border:4px solid #fff;}
.pname{font-size:1.5rem;font-weight:700;margin-top:10px;display:flex;align-items:center;gap:7px;}
.verified{display:inline-flex;width:18px;height:18px;}
.phead{font-size:1rem;color:#1B1F23;margin-top:2px;}
.ploc{font-size:.84rem;color:#5E6468;margin-top:6px;}
.ploc a{font-weight:600;}
.pconn{font-size:.84rem;font-weight:600;color:#0A66C2;margin-top:4px;}
.pactions{margin-top:14px;display:flex;gap:8px;flex-wrap:wrap;}
.about{font-size:.9rem;white-space:pre-line;color:#2C3338;}
.exp{display:flex;gap:12px;padding:12px 0;border-bottom:1px solid #EEE;}
.exp:last-child{border-bottom:none;}
.exp .logo-sq{width:48px;height:48px;border-radius:6px;background:#EEF3F8;color:#0A66C2;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.exp .t{font-weight:600;font-size:.92rem;}
.exp .c{font-size:.86rem;}
.exp .d{font-size:.78rem;color:#5E6468;}
.exp .x{font-size:.84rem;color:#2C3338;margin-top:4px;}
.feat-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px;margin-top:14px;}
.feat{border:1px solid #E6E6E6;border-radius:10px;overflow:hidden;display:flex;flex-direction:column;background:#fff;transition:box-shadow .15s;}
.feat:hover{box-shadow:0 4px 14px rgba(0,0,0,.08);}
.feat .thumb{position:relative;height:140px;background:#E6E6E6 center/cover;}
.feat .tag{position:absolute;left:10px;top:10px;background:rgba(0,0,0,.6);color:#fff;font-size:.66rem;font-weight:700;padding:3px 8px;border-radius:4px;letter-spacing:.04em;}
.feat .pin{left:auto;right:10px;background:#0A66C2;}
.feat .ft{padding:12px 14px;flex:1;}
.feat .ftitle{font-size:.9rem;font-weight:600;color:#1B1F23;line-height:1.35;}
.feat .fsub{font-size:.78rem;color:#5E6468;margin-top:4px;}
.feat .fbar{padding:10px 14px;border-top:1px solid #F0F0F0;display:flex;justify-content:space-between;align-items:center;}
.feat .viewlink{font-size:.82rem;font-weight:600;}

/* media viewer */
.viewer{background:#1B1F23;border-radius:10px;overflow:hidden;}
.viewer img{width:100%;max-height:560px;object-fit:contain;background:#000;}
.viewer-meta{background:#fff;padding:18px 20px;display:flex;gap:12px;align-items:flex-start;}

.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%);background:#1B1F23;color:#fff;padding:12px 18px;border-radius:8px;font-size:.86rem;box-shadow:0 6px 20px rgba(0,0,0,.25);display:none;max-width:90vw;z-index:50;}
.toast.show{display:block;}
.foot-links{font-size:.74rem;color:#5E6468;text-align:center;line-height:2;padding:6px 10px;}
.foot-links a{color:#5E6468;margin:0 5px;}
</style>
</head>
<body>
<?php
$verifiedBadge = '<svg class="verified" viewBox="0 0 24 24" aria-label="Verified"><path fill="#0A66C2" d="M12 1l2.6 2.1 3.3-.3.9 3.2 2.9 1.6-1 3.2 1 3.2-2.9 1.6-.9 3.2-3.3-.3L12 23l-2.6-2.1-3.3.3-.9-3.2-2.9-1.6 1-3.2-1-3.2 2.9-1.6.9-3.2 3.3.3z"/><path fill="#fff" d="M10.6 15.6l-3.2-3.2 1.4-1.4 1.8 1.8 4.6-4.6 1.4 1.4z"/></svg>';
?>

<?php if (!$me && !$profileUser): ?>
<?php $isRegister=($action==='register'); ?>
<div class="auth-page">
  <div class="auth-left">
    <a class="logo" href="/login">Connect<b>ly</b></a>
    <h1 class="auth-h"><?= $isRegister ? 'Make the most of your professional life' : 'Welcome to your professional community' ?></h1>
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister?'/signup':'/login' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Full name</label>
      <input class="inp" name="name" placeholder="Jane Doe" required>
      <?php endif; ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@example.com" required>
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'6+ characters':'••••••••' ?>" required style="margin-bottom:20px;">
      <button class="btn btn-primary btn-wide"><?= $isRegister?'Agree &amp; join':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already on Connectly? <a href="/login"><b>Sign in</b></a>' : 'New to Connectly? <a href="/signup"><b>Join now</b></a>' ?>
    </div>
    <div class="legal">&copy; 2026 Connectly Corporation &middot; <a href="#">User Agreement</a> &middot; <a href="#">Privacy Policy</a> &middot; <a href="#">Cookie Policy</a></div>
  </div>
  <div class="auth-right" style="background-image:url('<?= esc(img('1522071820081-009f0129c71c', 1400)) ?>')">
    <div class="auth-quote"><b>Over 40 million professionals</b>Find people you know, showcase your best work and get discovered.</div>
  </div>
</div>

<?php else: ?>
<nav class="nav"><div class="nav-in">
  <a class="logo" href="<?= $me ? 'index.php?view=home' : '/login' ?>">in<b>C</b></a>
  <label class="search"><svg viewBox="0 0 24 24"><path d="M21.4 20l-5.6-5.6A7.5 7.5 0 1 0 14.4 15.8l5.6 5.6zM4 9.5A5.5 5.5 0 1 1 9.5 15 5.5 5.5 0 0 1 4 9.5z"/></svg><input placeholder="Search"></label>
  <div class="nav-sp"></div>
  <div class="nav-items">
    <?php if ($me): ?>
    <a class="ni <?= $view==='home'?'on':'' ?>" href="index.php?view=home"><svg viewBox="0 0 24 24"><path d="M23 9v2h-2v7a3 3 0 0 1-3 3h-4v-6h-4v6H6a3 3 0 0 1-3-3v-7H1V9l11-7z"/></svg><span>Home</span></a>
    <a class="ni" href="#"><svg viewBox="0 0 24 24"><path d="M12 16v6H3v-6a3 3 0 0 1 3-3h3a3 3 0 0 1 3 3zm5.5-3A3.5 3.5 0 1 0 14 9.5a3.5 3.5 0 0 0 3.5 3.5zm1 2h-2a2.5 2.5 0 0 0-2.5 2.5V22h7v-4.5a2.5 2.5 0 0 0-2.5-2.5zM7.5 2A4.5 4.5 0 1 0 12 6.5 4.49 4.49 0 0 0 7.5 2z"/></svg><span>My Network</span></a>
    <a class="ni" href="#"><svg viewBox="0 0 24 24"><path d="M17 6V5a3 3 0 0 0-3-3h-4a3 3 0 0 0-3 3v1H2v4a3 3 0 0 0 3 3h14a3 3 0 0 0 3-3V6zM9 5a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1H9zm10 9a4 4 0 0 0 3-1.38V17a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3v-4.38A4 4 0 0 0 5 14z"/></svg><span>Jobs</span></a>
    <a class="ni" href="#"><svg viewBox="0 0 24 24"><path d="M16 4H8a7 7 0 0 0 0 14h4v4l8.16-5.39A6.78 6.78 0 0 0 23 11.29 7.3 7.3 0 0 0 16 4z"/></svg><span>Messaging</span></a>
    <a class="ni" href="#"><svg viewBox="0 0 24 24"><path d="M22 19h-8.28a2 2 0 1 1-3.44 0H2v-1a4.52 4.52 0 0 1 1.17-2.83l1-1.17h15.7l1 1.17A4.42 4.42 0 0 1 22 18zM18.21 7.44A6.27 6.27 0 0 0 12 2a6.27 6.27 0 0 0-6.21 5.44L5 13h14z"/></svg><span>Notifications</span></a>
    <a class="ni <?= $isOwnProfile?'on':'' ?>" href="index.php?view=me"><?= avatar($me, 24) ?><span>Me</span></a>
    <a class="ni" href="index.php?action=logout"><svg viewBox="0 0 24 24"><path d="M16 17v-3H9v-4h7V7l5 5zM14 2a2 2 0 0 1 2 2v2h-2V4H5v16h9v-2h2v2a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2z"/></svg><span>Sign out</span></a>
    <?php else: ?>
    <a class="btn btn-outline" style="align-self:center" href="/login">Sign in</a>
    <?php endif; ?>
  </div>
</div></nav>

<?php if ($view==='home'): ?>
<div class="layout layout-home">
  <aside class="col-left">
    <div class="box mini">
      <div class="cov" style="background-image:url('<?= esc(img($me['cover'] ?: '1522071820081-009f0129c71c', 450, 120)) ?>')"></div>
      <div class="body">
        <?= avatar($me, 68) ?>
        <a class="nm" href="index.php?view=me" style="color:#1B1F23"><?= esc($me['name']) ?></a>
        <div class="hd"><?= esc($me['headline']) ?></div>
      </div>
      <div class="stat"><span>Connections</span><b><?= number_format((int)$me['connections']) ?></b></div>
      <div class="stat"><span>Profile viewers</span><b><?= 7 + ((int)$me['id'] % 23) ?></b></div>
    </div>
    <div class="box box-pad" style="font-size:.8rem">
      <div style="font-weight:600;margin-bottom:8px">Recent</div>
      <div class="muted" style="line-height:2"># engineeringleadership<br># productdesign<br># remotework<br># devcon2026</div>
    </div>
  </aside>

  <main>
    <div class="box box-pad">
      <div class="composer"><?= avatar($me, 48) ?><div class="fake">Start a post</div></div>
      <div class="comp-actions">
        <span><i style="background:#378FE9"></i>Media</span>
        <span><i style="background:#C37D16"></i>Event</span>
        <span><i style="background:#E06847"></i>Write article</span>
      </div>
    </div>
    <?php foreach ($feed as $p): ?>
    <article class="box">
      <div class="post-h">
        <a href="/in/<?= esc($p['slug']) ?>"><?= avatar($p, 48) ?></a>
        <div>
          <a class="nm" href="/in/<?= esc($p['slug']) ?>"><?= esc($p['name']) ?></a> <?= $p['verified'] ? $verifiedBadge : '' ?>
          <div class="hd"><?= esc($p['headline']) ?></div>
          <div class="hd"><?= ago($p['age']) ?> &middot; &#127760;</div>
        </div>
      </div>
      <div class="post-b"><?= esc($p['body']) ?></div>
      <?php if ($p['image']): ?><img class="post-img" loading="lazy" src="<?= esc(img($p['image'], 1100, 620)) ?>" alt=""><?php endif; ?>
      <div class="post-stats">
        <span class="rx"><i style="background:#378FE9">&#128077;</i><i style="background:#DF704D;margin-left:-6px">&#10084;</i> <?= number_format((int)$p['likes']) ?></span>
        <span><?= number_format((int)$p['comments']) ?> comments &middot; <?= number_format((int)$p['reposts']) ?> reposts</span>
      </div>
      <div class="post-act"><span>&#128077; Like</span><span>&#128172; Comment</span><span>&#128257; Repost</span><span>&#10148; Send</span></div>
    </article>
    <?php endforeach; ?>
  </main>

  <aside class="col-right">
    <div class="box box-pad">
      <h3>Add to your feed</h3>
      <?php foreach ($people as $p): ?>
      <div class="sugg">
        <a href="/in/<?= esc($p['slug']) ?>"><?= avatar($p, 48) ?></a>
        <div>
          <a class="nm" href="/in/<?= esc($p['slug']) ?>"><?= esc($p['name']) ?></a> <?= $p['verified'] ? $verifiedBadge : '' ?>
          <div class="hd"><?= esc($p['headline']) ?></div>
          <a class="btn btn-muted btn-sm" href="/in/<?= esc($p['slug']) ?>">+ Follow</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="box box-pad">
      <h3>Connectly News</h3>
      <ul class="news">
        <li><b>Platform teams are shrinking</b><small>2d ago &middot; 4,812 readers</small></li>
        <li><b>DevCon 2026 speakers announced</b><small>1d ago &middot; 2,104 readers</small></li>
        <li><b>Remote hiring rebounds in Q4</b><small>6h ago &middot; 9,377 readers</small></li>
        <li><b>Designers on the AI-tools shift</b><small>3d ago &middot; 1,450 readers</small></li>
      </ul>
    </div>
    <div class="foot-links"><a href="#">About</a><a href="#">Accessibility</a><a href="#">Help Center</a><a href="#">Privacy &amp; Terms</a><br>Connectly Corporation &copy; 2026</div>
  </aside>
</div>

<?php elseif ($view==='media'): ?>
<div class="layout layout-profile">
  <main>
    <div style="margin-bottom:12px"><a href="/in/<?= esc($profileUser['slug'] ?? '') ?>">&larr; Back to <?= esc($profileUser['name'] ?? 'profile') ?></a></div>
    <?php if ($media): ?>
    <div class="viewer">
      <img src="<?= esc(img($media['image'] ?: '1519389950473-47ba0277781c', 1400)) ?>" alt="<?= esc($media['title']) ?>">
      <div class="viewer-meta">
        <?= avatar($profileUser, 48) ?>
        <div>
          <div style="font-weight:700;font-size:1.05rem"><?= esc($media['title']) ?></div>
          <div class="muted"><?= esc($media['subtitle']) ?></div>
          <div class="muted" style="margin-top:6px">Featured by <a href="/in/<?= esc($profileUser['slug']) ?>"><?= esc($profileUser['name']) ?></a> &middot; <?= esc(ucfirst(strtolower($media['kind']))) ?> &middot; <?= date('M j, Y', strtotime($media['created_at'])) ?></div>
        </div>
      </div>
    </div>
    <?php else: ?>
    <div class="box box-pad" style="text-align:center;padding:48px"><h2>This item isn't available</h2><p class="muted" style="margin-top:6px">It may have been removed from Featured.</p></div>
    <?php endif; ?>
  </main>
  <aside class="col-right">
    <div class="box box-pad">
      <h3>More from <?= esc($profileUser['name'] ?? 'this member') ?></h3>
      <?php foreach ($featured as $ft): if ($media && (int)$ft['id'] === (int)$media['id']) continue; ?>
      <a class="sugg" style="text-decoration:none" href="/in/<?= esc($profileUser['slug']) ?>/details/featured/<?= (int)$ft['id'] ?>/single-media-viewer?type=<?= esc($ft['kind']) ?>&profileId=<?= (int)$profileUser['id'] ?>">
        <img src="<?= esc(img($ft['image'] ?: '1519389950473-47ba0277781c', 160, 120)) ?>" style="width:72px;height:54px;border-radius:6px;object-fit:cover" alt="">
        <div><div class="nm"><?= esc($ft['title']) ?></div><div class="hd"><?= esc($ft['subtitle']) ?></div></div>
      </a>
      <?php endforeach; ?>
      <?php if (count($featured) <= ($media ? 1 : 0)): ?><div class="muted">Nothing else featured.</div><?php endif; ?>
    </div>
  </aside>
</div>

<?php elseif ($profileUser): ?>
<div class="layout layout-profile">
  <main>
    <div class="box">
      <div class="pcover" style="background-image:url('<?= esc(img($profileUser['cover'] ?: '1522071820081-009f0129c71c', 1200, 300)) ?>')"></div>
      <div class="pbody">
        <?= avatar($profileUser, 152, 'pav') ?>
        <div class="pname"><?= esc($profileUser['name']) ?> <?= $profileUser['verified'] ? $verifiedBadge : '' ?></div>
        <div class="phead"><?= esc($profileUser['headline']) ?></div>
        <div class="ploc"><?= $profileUser['location'] ? esc($profileUser['location']) . ' &middot; ' : '' ?><a href="#">Contact info</a></div>
        <div class="pconn"><?= number_format((int)$profileUser['connections']) ?><?= (int)$profileUser['connections'] >= 500 ? '+' : '' ?> connections</div>
        <div class="pactions">
          <?php if ($isOwnProfile): ?>
            <a class="btn btn-primary btn-sm" href="#featured">Edit featured</a>
            <a class="btn btn-outline" href="#">Add profile section</a>
          <?php else: ?>
            <button class="btn btn-primary btn-sm">+ Connect</button>
            <button class="btn btn-outline">Message</button>
            <button class="btn btn-muted">More</button>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if (!empty($profileUser['about'])): ?>
    <div class="box box-pad"><h2 style="margin-bottom:10px">About</h2><div class="about"><?= esc($profileUser['about']) ?></div></div>
    <?php endif; ?>

    <div class="box box-pad" id="featured">
      <h2>Featured</h2>
      <div class="muted"><?= $isOwnProfile ? 'Showcase your best work. Open a preview, or remove an item.' : 'Highlights from '.esc($profileUser['name']).'.' ?></div>
      <?php if (empty($featured)): ?>
        <div class="muted" style="margin-top:14px">Nothing featured yet.</div>
      <?php else: ?>
      <div class="feat-grid">
        <?php foreach ($featured as $ft):
          $viewUrl = '/in/' . $profileUser['slug'] . '/details/featured/' . (int)$ft['id'] . '/single-media-viewer?type=' . $ft['kind'] . '&profileId=' . (int)$profileUser['id']; ?>
        <div class="feat" data-media="<?= (int)$ft['id'] ?>">
          <a class="thumb" href="<?= esc($viewUrl) ?>" style="background-image:url('<?= esc(img($ft['image'] ?: '1519389950473-47ba0277781c', 600, 360)) ?>')">
            <span class="tag"><?= esc($ft['kind']) ?></span>
            <?php if ($ft['protected']): ?><span class="tag pin">PINNED</span><?php endif; ?>
          </a>
          <div class="ft">
            <div class="ftitle"><?= esc($ft['title']) ?></div>
            <?php if ($ft['subtitle']): ?><div class="fsub"><?= esc($ft['subtitle']) ?></div><?php endif; ?>
          </div>
          <div class="fbar">
            <a class="viewlink" href="<?= esc($viewUrl) ?>">Open</a>
            <?php if ($isOwnProfile): ?>
              <button class="btn-danger" data-del data-media="<?= (int)$ft['id'] ?>" data-profile="<?= (int)$profileUser['id'] ?>">Remove</button>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($experience): ?>
    <div class="box box-pad">
      <h2 style="margin-bottom:6px">Experience</h2>
      <?php foreach ($experience as $e): ?>
      <div class="exp">
        <div class="logo-sq"><?= esc(strtoupper(substr($e[1], 0, 1))) ?></div>
        <div>
          <div class="t"><?= esc($e[0]) ?></div>
          <div class="c"><?= esc($e[1]) ?></div>
          <div class="d"><?= esc($e[2]) ?></div>
          <?php if (!empty($e[3])): ?><div class="x"><?= esc($e[3]) ?></div><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </main>

  <aside class="col-right">
    <div class="box box-pad">
      <h3>People also viewed</h3>
      <?php foreach ($people as $p): ?>
      <div class="sugg">
        <a href="/in/<?= esc($p['slug']) ?>"><?= avatar($p, 48) ?></a>
        <div>
          <a class="nm" href="/in/<?= esc($p['slug']) ?>"><?= esc($p['name']) ?></a> <?= $p['verified'] ? $verifiedBadge : '' ?>
          <div class="hd"><?= esc($p['headline']) ?></div>
          <a class="btn btn-muted btn-sm" href="/in/<?= esc($p['slug']) ?>">View profile</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="box">
      <img src="<?= esc(img('1600880292203-757bb62b4baf', 600, 300)) ?>" style="width:100%;height:150px;object-fit:cover" alt="">
      <div class="box-pad"><b>Northwind is hiring</b><div class="muted" style="margin:4px 0 10px">12 open engineering roles &middot; Remote</div><a class="btn btn-outline" href="/in/james-oconnor">See jobs</a></div>
    </div>
    <div class="foot-links"><a href="#">About</a><a href="#">Accessibility</a><a href="#">Help Center</a><a href="#">Privacy &amp; Terms</a><br>Connectly Corporation &copy; 2026</div>
  </aside>
</div>
<?php endif; ?>

<div class="toast" id="toast"></div>

<script>
  // Removing a featured item issues the Voyager treasury-media DELETE.
  function voyagerDelete(profileId, mediaId){
    var urn = 'urn:li:fsd_profileTreasuryMedia:(' + profileId + ',' + mediaId + ')';
    var sectionUrn = 'urn:li:fsd_profile:' + profileId;
    var url = '/voyager/api/voyagerIdentityDashProfileTreasuryMedia/' + urn + '?sectionUrn=' + encodeURIComponent(sectionUrn);
    return fetch(url, { method:'DELETE', headers:{'accept':'application/json'}, credentials:'same-origin' })
      .then(function(r){ return r.json(); });
  }
  function toast(html){ var t=document.getElementById('toast'); t.innerHTML=html; t.classList.add('show'); setTimeout(function(){t.classList.remove('show');},6000); }
  document.querySelectorAll('[data-del]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var mid = btn.getAttribute('data-media'), pid = btn.getAttribute('data-profile');
      voyagerDelete(pid, mid).then(function(j){
        if (j && j.deleted){
          var card = document.querySelector('.feat[data-media="'+mid+'"]');
          if (card) card.remove();
          toast('Featured item removed.');
        } else { toast('Could not remove item.'); }
      });
    });
  });
</script>

<?php endif; ?>

</body>
</html>
