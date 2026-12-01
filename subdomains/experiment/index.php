<?php
// Forgeline — ML Model Registry IDOR via GraphQL.
// Ref: HackerOne #2528293 (GitLab ML Model Registry). The GraphQL resolver
// mlModel(id:) returns any model by its incremental global id with no
// visibility/ownership check, so decrementing the id exposes other projects'
// private models. Front-end hits POST /api/graphql with a getModel operation.

session_start();
define('LAB_FLAG', 'flag{idor_graphql_ml_model_registry_experiment}');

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

$db->query("CREATE TABLE IF NOT EXISTS lab_exp_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_exp_models (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_id INT NOT NULL,
    project VARCHAR(120) NOT NULL,
    namespace VARCHAR(120) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    visibility ENUM('private','public') DEFAULT 'private',
    version VARCHAR(20) DEFAULT '1.0.0',
    vid INT NOT NULL,
    pid INT NOT NULL,
    cand_name VARCHAR(80) DEFAULT '',
    cand_eid VARCHAR(48) DEFAULT '',
    status VARCHAR(20) DEFAULT 'finished',
    params_json MEDIUMTEXT,
    metadata_json MEDIUMTEXT,
    metrics_json MEDIUMTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ── Seed victims' private models (ids start at 1000401 like the real product) ─
$seed = $db->query("SELECT id FROM lab_exp_models WHERE id=1000401");
if ($seed && $seed->num_rows === 0) {
    $db->query("ALTER TABLE lab_exp_models AUTO_INCREMENT=1000401");
    $pw = password_hash('mlops-admin-pw-2026', PASSWORD_BCRYPT);
    $pw2 = password_hash('ds-team-pw-2026', PASSWORD_BCRYPT);
    $u = $db->prepare("INSERT INTO lab_exp_users (username,email,password) VALUES (?,?,?)");
    foreach ([['mlops-admin','mlops-admin@forgeline.io',$pw],['ds-team','ds-team@forgeline.io',$pw2]] as $r) {
        $u->bind_param('sss',$r[0],$r[1],$r[2]); $u->execute();
    }
    $u->close();
    $adminId = 1; $dsId = 2;
    $flag = LAB_FLAG;

    $fraudParams = [
        ['model_type','xgboost'],['objective','binary:logistic'],['max_depth','8'],
        ['learning_rate','0.03'],['n_estimators','1200'],['subsample','0.85'],
        ['dataset_path','s3://payments-ml/datasets/fraud_2026Q2/'],
        ['feature_store','feast://payments/online'],
        ['registry_promotion_token', $flag],
        ['approved_by','s.okafor@forgeline.io'],
    ];
    $fraudMetrics = [
        ['auc','0.9942',0],['auc','0.9951',1],['auc','0.9963',2],
        ['precision','0.971',2],['recall','0.944',2],['ks','0.88',2],
    ];
    $fraudMeta = [['mlflow.runName','fraud-scoring-prod'],['git.commit','7f3a9c1'],['promoted','production']];

    $churnParams = [['model_type','lightgbm'],['num_leaves','64'],['learning_rate','0.05'],
        ['dataset_path','s3://payments-ml/datasets/churn_2026Q1/'],['n_estimators','800']];
    $churnMetrics = [['auc','0.871',0],['auc','0.889',1],['logloss','0.302',1]];

    $defectParams = [['backbone','resnet50'],['img_size','512'],['epochs','90'],
        ['optimizer','adamw'],['lr','0.0008'],['dataset_path','gs://vision-ml/pcb_defects/']];
    $defectMetrics = [['map50','0.812',0],['map50','0.861',1],['f1','0.83',1]];

    $m = $db->prepare("INSERT INTO lab_exp_models
        (id,owner_id,project,namespace,name,description,visibility,version,vid,pid,cand_name,cand_eid,status,params_json,metadata_json,metrics_json)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
    $rows = [
        [1000401,$adminId,'payments-ml','mlops-admin','fraud-scoring-prod','Confidential — production fraud scoring model. Internal use only.','private','3.4.0',1000535,25943931,'swift-otter-915','a13f7d46-4850-4ea7-aac0-8b58b11d0847','finished',$fraudParams,$fraudMeta,$fraudMetrics],
        [1000402,$adminId,'payments-ml','mlops-admin','churn-propensity','Customer churn propensity model (restricted).','private','2.1.0',1000520,25943902,'brave-lynx-204','bb2c1e90-7711-4a0e-9d2a-7761aa0cc511','finished',$churnParams,[['mlflow.runName','churn-propensity']],$churnMetrics],
        [1000403,$dsId,'vision','ds-team','pcb-defect-detector','PCB defect detection (internal pilot).','private','1.0.0',1000510,25943880,'calm-heron-77','cc9f0a21-1234-4bb0-8aa1-0f0b22ee9900','finished',$defectParams,[['mlflow.runName','pcb-defect-detector']],$defectMetrics],
    ];
    foreach ($rows as $r) {
        $pj = json_encode($r[13]); $mdj = json_encode($r[14]); $mj = json_encode($r[15]);
        // types: id i, owner i, project s, namespace s, name s, description s, visibility s,
        //        version s, vid i, pid i, cand_name s, cand_eid s, status s, pj s, mdj s, mj s
        $m->bind_param('iissssssiissssss',
            $r[0],$r[1],$r[2],$r[3],$r[4],$r[5],$r[6],$r[7],$r[8],$r[9],$r[10],$r[11],$r[12],$pj,$mdj,$mj);
        $m->execute();
    }
    $m->close();
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function gid($type,$n){ return "gid://forgeline/$type/$n"; }
function cur_user($db){
    if (empty($_SESSION['exp_uid'])) return null;
    $st = $db->prepare("SELECT * FROM lab_exp_users WHERE id=?");
    $st->bind_param('i',$_SESSION['exp_uid']); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}

// ── GraphQL endpoint (POST JSON) — the vulnerable surface ───────────────────
$ctype = $_SERVER['CONTENT_TYPE'] ?? '';
$isGraphql = ($_SERVER['REQUEST_METHOD'] === 'POST')
    && (stripos($ctype,'application/json') !== false
        || preg_match('#/api/graphql/?$#', strtok($_SERVER['REQUEST_URI'] ?? '', '?')));

if ($isGraphql) {
    header('Content-Type: application/json');
    $me = cur_user($db);
    if (!$me) { http_response_code(401); echo json_encode(['errors'=>[['message'=>'Unauthenticated. Please sign in.']]]); exit; }

    $raw = file_get_contents('php://input');
    $req = json_decode($raw, true);
    $op = $req['operationName'] ?? '';
    $vars = $req['variables'] ?? [];

    // Build the GraphQL payload for a model row. NOTE: no ownership/visibility
    // check anywhere here — any authenticated user may read any model id.
    $buildCandidate = function($row){
        $params = json_decode($row['params_json'] ?: '[]', true) ?: [];
        $meta   = json_decode($row['metadata_json'] ?: '[]', true) ?: [];
        $metrics= json_decode($row['metrics_json'] ?: '[]', true) ?: [];
        $pn=[]; $i=0; foreach ($params as $p){ $pn[]=['id'=>gid('Ml::CandidateParam',(int)$row['id'].$i),'name'=>$p[0],'value'=>$p[1],'__typename'=>'MlCandidateParam']; $i++; }
        $mdn=[]; $i=0; foreach ($meta as $p){ $mdn[]=['id'=>gid('Ml::CandidateMetadata',(int)$row['id'].$i),'name'=>$p[0],'value'=>$p[1],'__typename'=>'MlCandidateMetadata']; $i++; }
        $mn=[]; $i=0; foreach ($metrics as $p){ $mn[]=['id'=>gid('Ml::CandidateMetric',(int)$row['id'].$i),'name'=>$p[0],'value'=>$p[1],'step'=>$p[2],'__typename'=>'MlCandidateMetric']; $i++; }
        $base = "/{$row['namespace']}/{$row['project']}/-/ml";
        return [
            'id'=>gid('Ml::Candidate', 1050000 + (int)$row['id']),
            'name'=>$row['cand_name'],'iid'=>1,'eid'=>$row['cand_eid'],'status'=>$row['status'],
            'params'=>['nodes'=>$pn,'__typename'=>'MlCandidateParamConnection'],
            'metadata'=>['nodes'=>$mdn,'__typename'=>'MlCandidateMetadataConnection'],
            'metrics'=>['nodes'=>$mn,'__typename'=>'MlCandidateMetricConnection'],
            'ciJob'=>null,
            '_links'=>['showPath'=>"$base/candidates/1",'artifactPath'=>"$base/../packages/{$row['pid']}",'__typename'=>'MlCandidateLinks'],
            '__typename'=>'MlCandidate',
        ];
    };
    $buildVersion = function($row) use ($buildCandidate){
        $base = "/{$row['namespace']}/{$row['project']}/-/ml";
        return [
            'id'=>gid('Ml::ModelVersion',(int)$row['vid']),
            'version'=>$row['version'],
            'packageId'=>gid('Packages::Package',(int)$row['pid']),
            'description'=>$row['description'],
            'candidate'=>$buildCandidate($row),
            '_links'=>['showPath'=>"$base/models/{$row['id']}/versions/{$row['vid']}",'__typename'=>'MlModelVersionLinks'],
            '__typename'=>'MlModelVersion',
        ];
    };
    $fetchModel = function($modelId) use ($db){
        if (!preg_match('#Ml::Model/(\d+)#', (string)$modelId, $mm)) return null;
        $id = (int)$mm[1];
        $st = $db->prepare("SELECT * FROM lab_exp_models WHERE id=?");  // <-- IDOR: id only, no owner check
        $st->bind_param('i',$id); $st->execute();
        $row = $st->get_result()->fetch_assoc(); $st->close();
        return $row;
    };

    if ($op === 'getModel' || isset($vars['id'])) {
        $row = $fetchModel($vars['id'] ?? '');
        if (!$row) { echo json_encode(['data'=>['mlModel'=>null]]); exit; }
        echo json_encode(['data'=>['mlModel'=>[
            'id'=>gid('Ml::Model',(int)$row['id']),
            'description'=>$row['description'],
            'name'=>$row['name'],
            'versionCount'=>1,'candidateCount'=>1,
            'latestVersion'=>$buildVersion($row),
            '__typename'=>'MlModel',
        ]]]);
        exit;
    }
    if ($op === 'getModelVersion') {
        $row = $fetchModel($vars['modelId'] ?? '');
        if (!$row) { echo json_encode(['data'=>['mlModel'=>null]]); exit; }
        echo json_encode(['data'=>['mlModel'=>[
            'id'=>gid('Ml::Model',(int)$row['id']),
            'name'=>$row['name'],
            'version'=>$buildVersion($row),
            '__typename'=>'MlModel',
        ]]]);
        exit;
    }
    echo json_encode(['errors'=>[['message'=>'Unknown operation']]]);
    exit;
}

// ── Page routing ────────────────────────────────────────────────────────────
$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error = ''; $notice = '';

if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username) || $email==='' || strlen($pass)<6) {
        $error = 'Choose a username (3–40 chars), a valid email, and a 6+ char password.';
    } else {
        $chk = $db->prepare("SELECT id FROM lab_exp_users WHERE username=?");
        $chk->bind_param('s',$username); $chk->execute();
        $taken = $chk->get_result()->num_rows>0; $chk->close();
        if ($taken) { $error = 'That username is taken.'; }
        else {
            $h = password_hash($pass, PASSWORD_BCRYPT);
            $st = $db->prepare("INSERT INTO lab_exp_users (username,email,password) VALUES (?,?,?)");
            $st->bind_param('sss',$username,$email,$h); $st->execute();
            $uid = $db->insert_id; $st->close();
            // Give the new user a starter public model so the registry isn't empty
            $params = json_encode([['model_type','sklearn.LogisticRegression'],['C','1.0'],['max_iter','200'],['dataset_path','./data/iris.csv']]);
            $metrics = json_encode([['accuracy','0.96',0],['accuracy','0.97',1]]);
            $meta = json_encode([['mlflow.runName','demo-run']]);
            $proj = $username.'-sandbox';
            $vis='public'; $ver='1.0.0';
            $vid = 1000600 + $uid; $pid = 25944000 + $uid;
            $cn='demo-run-'.$uid; $ceid = bin2hex(random_bytes(8)).'-demo';
            $st = $db->prepare("INSERT INTO lab_exp_models (owner_id,project,namespace,name,description,visibility,version,vid,pid,cand_name,cand_eid,status,params_json,metadata_json,metrics_json) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'finished', ?,?,?)");
            $desc='Starter demo model from the Forgeline quickstart.';
            $name='hello-forgeline';
            // types: owner i, project s, namespace s, name s, desc s, visibility s, version s,
            //        vid i, pid i, cand_name s, cand_eid s, params s, metadata s, metrics s
            $st->bind_param('issssssiisssss',$uid,$proj,$username,$name,$desc,$vis,$ver,$vid,$pid,$cn,$ceid,$params,$meta,$metrics);
            $st->execute(); $st->close();
            $_SESSION['exp_uid'] = $uid;
            header('Location: index.php?view=registry'); exit;
        }
    }
}

if ($action==='' && $view==='' && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['username'])) {
    $username = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    $st = $db->prepare("SELECT * FROM lab_exp_users WHERE username=?");
    $st->bind_param('s',$username); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    if ($u && password_verify($pass, $u['password'])) {
        $_SESSION['exp_uid'] = $u['id'];
        header('Location: index.php?view=registry'); exit;
    }
    $error = 'Invalid username or password.';
}

$me = cur_user($db);
if (!$me && in_array($view, ['registry','model'], true)) { header('Location: index.php'); exit; }
if ($me && $action==='' && $view==='') { header('Location: index.php?view=registry'); exit; }

// Current user's own models (authorized list)
$myModels = [];
if ($me && $view === 'registry') {
    $st = $db->prepare("SELECT * FROM lab_exp_models WHERE owner_id=? ORDER BY id DESC");
    $st->bind_param('i',$me['id']); $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) $myModels[] = $row;
    $st->close();
}
$modelIdParam = 0;
if ($me && $view === 'model') { $modelIdParam = (int)($_GET['id'] ?? 0); }

$pageTitle = 'Forgeline';
if ($view==='registry') $pageTitle='Model registry · Forgeline';
elseif ($view==='model') $pageTitle='Model · Forgeline';
elseif ($action==='register') $pageTitle='Sign up · Forgeline';
elseif (!$me) $pageTitle='Sign in · Forgeline';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#F5F6FA;color:#1F2430;line-height:1.5;min-height:100vh;}
a{color:#4F46E5;text-decoration:none;}a:hover{text-decoration:underline;}
code,.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

/* Auth */
.auth-wrap{max-width:420px;margin:0 auto;padding:54px 22px;}
.brand{display:flex;align-items:center;justify-content:center;gap:10px;margin-bottom:8px;}
.brand-mark{width:34px;height:34px;border-radius:9px;background:linear-gradient(135deg,#6D28D9,#4F46E5);display:flex;align-items:center;justify-content:center;color:#fff;font-weight:800;font-size:1rem;}
.brand-name{font-size:1.5rem;font-weight:800;color:#1F2430;letter-spacing:-.02em;}
.auth-sub{text-align:center;font-size:.88rem;color:#6B7280;margin-bottom:24px;}
.card{background:#fff;border:1px solid #E5E7EB;border-radius:12px;}
.card-pad{padding:28px 30px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#374151;margin-bottom:6px;}
.inp{width:100%;padding:10px 12px;border:1px solid #D1D5DB;border-radius:8px;font-size:.9rem;color:#1F2430;font-family:inherit;}
.inp:focus{outline:none;border-color:#6366F1;box-shadow:0 0 0 3px rgba(99,102,241,.12);}
.btn{width:100%;padding:11px 16px;border:none;border-radius:8px;font-size:.9rem;font-weight:600;cursor:pointer;font-family:inherit;}
.btn-primary{background:#4F46E5;color:#fff;}.btn-primary:hover{background:#4338CA;}
.btn-sm{width:auto;padding:7px 14px;font-size:.82rem;}
.alert{border-radius:8px;padding:10px 13px;font-size:.84rem;margin-bottom:15px;}
.alert-err{background:#FEF2F2;color:#B91C1C;border:1px solid #FECACA;}
.alert-ok{background:#F0FDF4;color:#15803D;border:1px solid #BBF7D0;}
.auth-foot{text-align:center;margin-top:16px;font-size:.85rem;color:#6B7280;}
.legal{text-align:center;font-size:.72rem;color:#9CA3AF;margin-top:20px;}

/* App shell */
.top{background:#1F2430;height:52px;display:flex;align-items:center;padding:0 18px;gap:14px;position:sticky;top:0;z-index:20;}
.top .brand-name{color:#fff;font-size:1.05rem;}
.top .brand-mark{width:26px;height:26px;font-size:.82rem;}
.top-search{flex:1;max-width:420px;}
.top-search input{width:100%;background:#2B3242;border:1px solid #3A4357;border-radius:7px;color:#C7CDDA;padding:7px 11px;font-size:.82rem;}
.top-right{margin-left:auto;display:flex;align-items:center;gap:14px;color:#C7CDDA;font-size:.82rem;}
.top-av{width:28px;height:28px;border-radius:50%;background:#6D28D9;color:#fff;font-weight:700;font-size:.78rem;display:flex;align-items:center;justify-content:center;}
.top-right a{color:#C7CDDA;}.top-right a:hover{color:#fff;}
.layout{display:flex;min-height:calc(100vh - 52px);}
.side{width:230px;background:#fff;border-right:1px solid #E5E7EB;padding:16px 0;flex-shrink:0;}
.side-proj{padding:0 18px 14px;border-bottom:1px solid #F1F2F6;margin-bottom:10px;display:flex;align-items:center;gap:10px;}
.side-proj-ic{width:30px;height:30px;border-radius:7px;background:#EDE9FE;color:#6D28D9;font-weight:800;display:flex;align-items:center;justify-content:center;}
.side-proj-name{font-weight:700;font-size:.9rem;color:#1F2430;}
.side-proj-sub{font-size:.72rem;color:#9CA3AF;}
.side-link{display:flex;align-items:center;gap:10px;padding:8px 18px;font-size:.85rem;color:#4B5563;font-weight:500;}
.side-link:hover{background:#F7F7FB;text-decoration:none;color:#1F2430;}
.side-link.active{color:#4F46E5;background:#F2F1FD;box-shadow:inset 3px 0 0 #4F46E5;}
.side-sec{font-size:.68rem;font-weight:700;color:#9CA3AF;text-transform:uppercase;letter-spacing:.05em;padding:14px 18px 6px;}
.main{flex:1;padding:26px 30px;min-width:0;}
.crumbs{font-size:.8rem;color:#9CA3AF;margin-bottom:14px;}
.crumbs a{color:#6B7280;}
.h1{font-size:1.45rem;font-weight:700;color:#1F2430;letter-spacing:-.01em;}
.sub{font-size:.86rem;color:#6B7280;margin-top:3px;}

.badge{display:inline-block;font-size:.68rem;font-weight:700;padding:3px 9px;border-radius:20px;letter-spacing:.02em;}
.badge-private{background:#FEF3C7;color:#B45309;}
.badge-public{background:#DCFCE7;color:#15803D;}

.mlist{background:#fff;border:1px solid #E5E7EB;border-radius:12px;margin-top:18px;overflow:hidden;}
.mrow{display:flex;align-items:center;gap:16px;padding:16px 20px;border-bottom:1px solid #F1F2F6;}
.mrow:last-child{border-bottom:none;}
.mrow-main{flex:1;min-width:0;}
.mrow-name{font-weight:700;color:#1F2430;font-size:.98rem;}
.mrow-desc{font-size:.82rem;color:#6B7280;margin-top:2px;}
.mrow-meta{font-size:.74rem;color:#9CA3AF;margin-top:6px;display:flex;gap:12px;flex-wrap:wrap;}
.mrow-open{font-size:.82rem;font-weight:600;color:#4F46E5;border:1px solid #C7D2FE;background:#EEF2FF;padding:6px 13px;border-radius:7px;white-space:nowrap;}
.mrow-open:hover{background:#E0E7FF;text-decoration:none;}

.panel{background:#fff;border:1px solid #E5E7EB;border-radius:12px;margin-bottom:20px;}
.panel-h{padding:14px 20px;border-bottom:1px solid #F1F2F6;font-weight:700;font-size:.95rem;color:#1F2430;display:flex;justify-content:space-between;align-items:center;}
.panel-b{padding:18px 20px;}
.kv{display:grid;grid-template-columns:230px 1fr;gap:8px 16px;font-size:.86rem;}
.kv dt{color:#6B7280;font-weight:600;}
.kv dd{color:#1F2430;font-family:'SFMono-Regular',Menlo,Consolas,monospace;word-break:break-all;}
.tbl{width:100%;border-collapse:collapse;font-size:.85rem;}
.tbl th{text-align:left;font-size:.72rem;font-weight:700;color:#6B7280;text-transform:uppercase;letter-spacing:.03em;padding:9px 12px;border-bottom:1px solid #E5E7EB;background:#FAFAFC;}
.tbl td{padding:9px 12px;border-bottom:1px solid #F1F2F6;}
.tbl tr:last-child td{border-bottom:none;}
.tbl td.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}
.muted{color:#9CA3AF;font-size:.85rem;}
.spin{display:inline-block;width:16px;height:16px;border:2px solid #C7D2FE;border-top-color:#4F46E5;border-radius:50%;animation:s .7s linear infinite;vertical-align:-3px;}
@keyframes s{to{transform:rotate(360deg)}}
@media(max-width:760px){.side{display:none;}.kv{grid-template-columns:1fr;}}
</style>
</head>
<body>

<?php if (!$me): ?>
<?php $isRegister = ($action==='register'); ?>
<div class="auth-wrap">
  <div class="brand"><div class="brand-mark">F</div><div class="brand-name">Forgeline</div></div>
  <div class="auth-sub">The DevOps &amp; MLOps platform for teams.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister ? 'index.php?action=register' : 'index.php' ?>">
      <label class="lbl">Username</label>
      <input class="inp" name="username" placeholder="your-handle" required style="margin-bottom:13px;">
      <?php if ($isRegister): ?>
      <label class="lbl">Email</label>
      <input class="inp" type="email" name="email" placeholder="you@company.com" required style="margin-bottom:13px;">
      <?php endif; ?>
      <label class="lbl">Password</label>
      <input class="inp" type="password" name="password" placeholder="<?= $isRegister?'At least 6 characters':'••••••••' ?>" required style="margin-bottom:18px;">
      <button class="btn btn-primary"><?= $isRegister?'Create account':'Sign in' ?></button>
    </form>
    <div class="auth-foot">
      <?= $isRegister ? 'Already have an account? <a href="index.php">Sign in</a>' : 'New to Forgeline? <a href="index.php?action=register">Create an account</a>' ?>
    </div>
  </div></div>
  <div class="legal">&copy; 2026 Forgeline, Inc. · <a href="#">Terms</a> · <a href="#">Privacy</a></div>
</div>

<?php else: ?>
<div class="top">
  <div class="brand"><div class="brand-mark">F</div><div class="brand-name">Forgeline</div></div>
  <div class="top-search"><input placeholder="Search or go to…"></div>
  <div class="top-right">
    <a href="#" title="Help">?</a>
    <div class="top-av"><?= esc(strtoupper(substr($me['username'],0,1))) ?></div>
    <span><?= esc($me['username']) ?></span>
    <a href="index.php?action=logout">Sign out</a>
  </div>
</div>
<div class="layout">
  <aside class="side">
    <div class="side-proj">
      <div class="side-proj-ic"><?= esc(strtoupper(substr($me['username'],0,1))) ?></div>
      <div><div class="side-proj-name"><?= esc($me['username']) ?>-sandbox</div><div class="side-proj-sub">Project</div></div>
    </div>
    <a class="side-link" href="#">&#9873; Project overview</a>
    <a class="side-link" href="#">&#128218; Repository</a>
    <a class="side-link" href="#">&#9881; CI/CD</a>
    <div class="side-sec">Deploy</div>
    <a class="side-link" href="#">Package Registry</a>
    <a class="side-link" href="#">Container Registry</a>
    <a class="side-link <?= ($view==='registry'||$view==='model')?'active':'' ?>" href="index.php?view=registry">Model registry</a>
    <div class="side-sec">Analyze</div>
    <a class="side-link" href="#">Model experiments</a>
    <a class="side-link" href="#">CI/CD analytics</a>
  </aside>
  <main class="main">

  <?php if ($view === 'registry'): ?>
    <div class="crumbs"><a href="#"><?= esc($me['username']) ?></a> / <a href="#"><?= esc($me['username']) ?>-sandbox</a> / Model registry</div>
    <div class="h1">Model registry</div>
    <div class="sub">Manage and version the machine learning models in this project.</div>
    <div class="mlist">
      <?php if (empty($myModels)): ?>
        <div style="padding:40px;text-align:center;" class="muted">No models yet. Log a model with the Forgeline MLflow client.</div>
      <?php else: foreach ($myModels as $mdl): ?>
      <div class="mrow">
        <div class="mrow-main">
          <div class="mrow-name"><?= esc($mdl['name']) ?></div>
          <div class="mrow-desc"><?= esc($mdl['description']) ?></div>
          <div class="mrow-meta">
            <span class="badge <?= $mdl['visibility']==='public'?'badge-public':'badge-private' ?>"><?= esc(ucfirst($mdl['visibility'])) ?></span>
            <span>v<?= esc($mdl['version']) ?></span>
            <span class="mono">Model ID #<?= (int)$mdl['id'] ?></span>
          </div>
        </div>
        <a class="mrow-open" href="index.php?view=model&id=<?= (int)$mdl['id'] ?>">Open</a>
      </div>
      <?php endforeach; endif; ?>
    </div>

  <?php elseif ($view === 'model'): ?>
    <div class="crumbs"><a href="index.php?view=registry">Model registry</a> / <span id="crumbName">…</span></div>
    <div id="mv-head">
      <div class="h1"><span id="mName"><span class="spin"></span></span></div>
      <div class="sub" id="mDesc"></div>
    </div>
    <div id="mv-body" style="margin-top:18px;"></div>
    <div id="mv-error"></div>

    <script>
      // The model page is rendered client-side from the GraphQL API, exactly
      // like the real product. The model id travels in the request body.
      var MODEL_ID = <?= (int)$modelIdParam ?>;
      function esc(s){var d=document.createElement('div');d.textContent=(s==null?'':String(s));return d.innerHTML;}

      var getModelQuery = "query getModel($id: MlModelID!) {\n  mlModel(id: $id) {\n    id\n    description\n    name\n    versionCount\n    candidateCount\n    latestVersion {\n      id\n      version\n      packageId\n      description\n      candidate {\n        id\n        name\n        iid\n        eid\n        status\n        params { nodes { id name value __typename } __typename }\n        metadata { nodes { id name value __typename } __typename }\n        metrics { nodes { id name value step __typename } __typename }\n        _links { showPath artifactPath __typename }\n        __typename\n      }\n      _links { showPath __typename }\n      __typename\n    }\n    __typename\n  }\n}";

      function loadModel(id){
        return fetch('/api/graphql', {
          method:'POST',
          headers:{'Content-Type':'application/json'},
          credentials:'same-origin',
          body: JSON.stringify({
            operationName:'getModel',
            variables:{ id:'gid://forgeline/Ml::Model/'+id },
            query: getModelQuery
          })
        }).then(function(r){return r.json();});
      }

      function render(d){
        if(!d || !d.data || !d.data.mlModel){
          document.getElementById('mName').textContent='Model not found';
          document.getElementById('mv-body').innerHTML='<div class="panel"><div class="panel-b muted">This model does not exist.</div></div>';
          return;
        }
        var m = d.data.mlModel, v = m.latestVersion||{}, c = (v.candidate)||{};
        document.getElementById('mName').textContent = m.name;
        document.getElementById('crumbName').textContent = m.name;
        document.getElementById('mDesc').textContent = m.description||'';
        var params = (c.params&&c.params.nodes)||[];
        var metrics = (c.metrics&&c.metrics.nodes)||[];
        var meta = (c.metadata&&c.metadata.nodes)||[];
        var h = '';
        h += '<div class="panel"><div class="panel-h">Version details</div><div class="panel-b"><dl class="kv">'
           + '<dt>Model</dt><dd>'+esc(m.name)+'</dd>'
           + '<dt>Version</dt><dd>'+esc(v.version)+'</dd>'
           + '<dt>Model ID</dt><dd>'+esc(m.id)+'</dd>'
           + '<dt>Package ID</dt><dd>'+esc(v.packageId)+'</dd>'
           + '<dt>Run name</dt><dd>'+esc(c.name)+'</dd>'
           + '<dt>Run ID</dt><dd>'+esc(c.eid)+'</dd>'
           + '<dt>Status</dt><dd>'+esc(c.status)+'</dd>'
           + '</dl></div></div>';
        h += '<div class="panel"><div class="panel-h">Parameters</div><div class="panel-b">';
        if(params.length){ h+='<table class="tbl"><thead><tr><th>Name</th><th>Value</th></tr></thead><tbody>';
          params.forEach(function(p){ h+='<tr><td class="mono">'+esc(p.name)+'</td><td class="mono">'+esc(p.value)+'</td></tr>'; });
          h+='</tbody></table>'; } else { h+='<div class="muted">No parameters logged.</div>'; }
        h += '</div></div>';
        h += '<div class="panel"><div class="panel-h">Metrics</div><div class="panel-b">';
        if(metrics.length){ h+='<table class="tbl"><thead><tr><th>Metric</th><th>Value</th><th>Step</th></tr></thead><tbody>';
          metrics.forEach(function(p){ h+='<tr><td>'+esc(p.name)+'</td><td class="mono">'+esc(p.value)+'</td><td class="mono">'+esc(p.step)+'</td></tr>'; });
          h+='</tbody></table>'; } else { h+='<div class="muted">No metrics logged.</div>'; }
        h += '</div></div>';
        if(meta.length){ h+='<div class="panel"><div class="panel-h">Metadata</div><div class="panel-b"><table class="tbl"><thead><tr><th>Name</th><th>Value</th></tr></thead><tbody>';
          meta.forEach(function(p){ h+='<tr><td class="mono">'+esc(p.name)+'</td><td class="mono">'+esc(p.value)+'</td></tr>'; });
          h+='</tbody></table></div></div>'; }
        document.getElementById('mv-body').innerHTML = h;
      }

      loadModel(MODEL_ID).then(render).catch(function(){
        document.getElementById('mName').textContent='Error';
        document.getElementById('mv-body').innerHTML='<div class="panel"><div class="panel-b muted">Could not load this model.</div></div>';
      });
    </script>
  <?php endif; ?>

  </main>
</div>
<?php endif; ?>

</body>
</html>
