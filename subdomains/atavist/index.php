<?php
// Longform CMS — account email-change IDOR leading to account takeover.
// Ref: HackerOne #950881 (Atavist). The settings "change email" endpoint
// (POST ?view=account&save=true) trusts a client-supplied `id` with no ownership
// check, and accepts an email already in use. An attacker rewrites a victim's
// email to one they control, then uses forgot-password to seize the account.
// Black-box: no hints in the UI.

session_start();

// Fictional credential that sits in the editor's private memo (the takeover prize)
define('BREAK_GLASS_TOKEN', 'lfadm_live_9Xk2pQ7vR4tZ8mW1nC6s');

// ── Database ────────────────────────────────────────────────────────────────
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'KrazePlanet';

mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli($db_host, $db_user, $db_pass);
if ($db->connect_error) {
    die('<h3 style="font-family:sans-serif;padding:32px;color:#b00">Service temporarily unavailable.</h3>');
}
$db->query("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$db->select_db($db_name);
$db->set_charset('utf8mb4');

// ── Schema ──────────────────────────────────────────────────────────────────
$db->query("CREATE TABLE IF NOT EXISTS lab_atavist_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(40) NOT NULL DEFAULT 'Contributor',
    bio VARCHAR(255) DEFAULT '',
    reset_token VARCHAR(64) DEFAULT NULL,
    reset_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_atavist_stories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(180) NOT NULL,
    dek VARCHAR(255) DEFAULT '',
    body MEDIUMTEXT,
    status ENUM('Draft','Scheduled','Published') DEFAULT 'Draft',
    is_private TINYINT(1) DEFAULT 0,
    words INT DEFAULT 0,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

$db->query("CREATE TABLE IF NOT EXISTS lab_atavist_mail (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient VARCHAR(190) NOT NULL,
    sender VARCHAR(190) NOT NULL DEFAULT 'Longform <no-reply@longform.studio>',
    subject VARCHAR(190) NOT NULL,
    body MEDIUMTEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Email verification (OTP) columns. Existing accounts default to verified.
$db->query("ALTER TABLE lab_atavist_users
    ADD COLUMN IF NOT EXISTS email_verified TINYINT(1) NOT NULL DEFAULT 1,
    ADD COLUMN IF NOT EXISTS otp_hash CHAR(64) NULL,
    ADD COLUMN IF NOT EXISTS otp_expires DATETIME NULL,
    ADD COLUMN IF NOT EXISTS otp_attempts INT NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS otp_sent_at DATETIME NULL");

// ── Seed editorial team + stories ───────────────────────────────────────────
$seeded = $db->query("SELECT id FROM lab_atavist_users WHERE email='sarah.mills@longform.studio'");
if ($seeded && $seeded->num_rows === 0) {
    $pS = password_hash('M!lls_Editor_2026_x7q', PASSWORD_BCRYPT);
    $pD = password_hash('Daniel_Price_contrib_98', PASSWORD_BCRYPT);
    $st = $db->prepare("INSERT INTO lab_atavist_users (name,email,password,role,bio) VALUES (?,?,?,?,?)");
    $rows = [
        ['Sarah Mills','sarah.mills@longform.studio',$pS,'Editor-in-Chief','Runs the Longform newsroom. Coffee, commas, and cover stories.'],
        ['Daniel Price','daniel.price@longform.studio',$pD,'Staff Writer','Writes about cities, transit, and the people in between.'],
    ];
    foreach ($rows as $r) { $st->bind_param('sssss',$r[0],$r[1],$r[2],$r[3],$r[4]); $st->execute(); }
    $st->close();

    $flag = BREAK_GLASS_TOKEN;
    $confidential = "INTERNAL — Editorial Operations Memo (do not publish)\n\n"
        . "Q3 contributor payouts and the FY26 features budget are locked below. "
        . "Circulation of this draft is restricted to the masthead.\n\n"
        . "- Features budget (Q3): \$48,500\n"
        . "- Pending payouts: J. Okafor \$2,400, R. Nunes \$1,850, staff pool \$3,200\n"
        . "- Paid CMS admin console: https://admin.longform.studio (SSO)\n"
        . "- Break-glass admin access token: {$flag}\n\n"
        . "If you can read this, treat the token above as a live credential and rotate it.";

    $pub = "The 6:14 pulls out of the yard before the city has decided whether to wake up. "
        . "For the drivers who run the first shift, the day is already half over by the time the rest of us are pouring coffee...";

    $sti = $db->prepare("INSERT INTO lab_atavist_stories (user_id,title,dek,body,status,is_private,words) VALUES (?,?,?,?,?,?,?)");
    $stories = [
        [1,'Masthead, Budgets & Contributor Payouts','Editorial operations — restricted to the masthead.',$confidential,'Draft',1,180],
        [1,'The Last Print Shop on Delancey','Inside the family-run press that refuses to quit.',$pub,'Published',0,2400],
        [2,'Riding the First Train Out','What the city sounds like before it opens its eyes.',$pub,'Draft',0,1680],
    ];
    foreach ($stories as $s) { $sti->bind_param('isssssi',$s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6]); $sti->execute(); }
    $sti->close();
}

// Older seeds put a CTF flag in the memo; swap it for the fictional token
$fixMemo = $db->prepare("UPDATE lab_atavist_stories SET body = REGEXP_REPLACE(body, 'flag\\\\{[^}]*\\\\}', ?) WHERE body LIKE '%flag{%'");
$tok = BREAK_GLASS_TOKEN;
$fixMemo->bind_param('s', $tok); $fixMemo->execute(); $fixMemo->close();

// ── Mailer (shared PHPMailer + config/mail.php SMTP settings) ───────────────
foreach ([__DIR__ . '/../PHPMailer', __DIR__ . '/PHPMailer', '/opt/lampp/htdocs/subdomains/PHPMailer'] as $pmDir) {
    if (file_exists($pmDir . '/PHPMailer.php')) {
        require_once $pmDir . '/Exception.php';
        require_once $pmDir . '/PHPMailer.php';
        require_once $pmDir . '/SMTP.php';
        break;
    }
}
if (file_exists(__DIR__ . '/../../config/mail.php')) {
    require_once __DIR__ . '/../../config/mail.php';
}

function send_longform_mail($to, $toName, $subject, $html, $text) {
    if (!class_exists('PHPMailer\PHPMailer\PHPMailer') || !function_exists('configureKrazeMailer')) {
        error_log('Longform mail: PHPMailer or config/mail.php not available');
        return false;
    }
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        configureKrazeMailer($mail, null, 'Longform');
        $mail->CharSet = 'UTF-8';
        $mail->addAddress($to, $toName);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $text;
        $mail->send();
        return true;
    } catch (\Throwable $e) {
        error_log('Longform mail error: ' . $mail->ErrorInfo);
        return false;
    }
}

// ── Helpers ─────────────────────────────────────────────────────────────────
function esc($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

const OTP_TTL_MIN = 10;      // code lifetime
const OTP_MAX_TRIES = 5;     // wrong guesses before a new code is required
const OTP_RESEND_SEC = 60;   // cooldown between sends

// Generates a 6-digit code, stores only its hash, and emails it.
function issue_signup_otp($db, array $user) {
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = hash('sha256', $code);
    $st = $db->prepare("UPDATE lab_atavist_users SET otp_hash=?, otp_expires=DATE_ADD(NOW(), INTERVAL " . OTP_TTL_MIN . " MINUTE), otp_attempts=0, otp_sent_at=NOW() WHERE id=?");
    $st->bind_param('si', $hash, $user['id']); $st->execute(); $st->close();

    $html = '<p>Hi ' . esc($user['name']) . ',</p>'
          . '<p>Use this code to verify your email and finish creating your Longform account:</p>'
          . '<p style="font-size:30px;font-weight:700;letter-spacing:8px;font-family:Menlo,Consolas,monospace;color:#1A1816;background:#FBFAF7;border:1px solid #EAE5DC;border-radius:10px;padding:14px 18px;display:inline-block;">' . $code . '</p>'
          . '<p style="font-size:12px;color:#6b7280;">This code expires in ' . OTP_TTL_MIN . ' minutes. If you didn\'t sign up for Longform, you can ignore this email.</p>';
    $text = "Hi {$user['name']},\n\nYour Longform verification code is: {$code}\n\n"
          . "It expires in " . OTP_TTL_MIN . " minutes. If you didn't sign up for Longform, you can ignore this email.";
    return send_longform_mail($user['email'], $user['name'], 'Your Longform verification code: ' . $code, $html, $text);
}

function load_user($db, $id) {
    $st = $db->prepare("SELECT *, TIMESTAMPDIFF(SECOND, otp_sent_at, NOW()) AS otp_age, (otp_expires > NOW()) AS otp_live FROM lab_atavist_users WHERE id=?");
    $st->bind_param('i', $id); $st->execute();
    $u = $st->get_result()->fetch_assoc(); $st->close();
    return $u;
}

// Sends the user to the verify page, issuing a fresh code unless one went out very recently.
function start_verification($db, array $user) {
    $_SESSION['atavist_pending'] = (int)$user['id'];
    $u = load_user($db, $user['id']);
    if ($u['otp_age'] === null || (int)$u['otp_age'] >= OTP_RESEND_SEC || !$u['otp_live']) {
        issue_signup_otp($db, $u);
    }
    header('Location: index.php?action=verify'); exit;
}
function base_url(){
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') ? 'https' : 'http';
    // The gateway sends the visitor's Host with its port in X-KP-Host; Host itself loses the port.
    $host = $_SERVER['HTTP_X_KP_HOST'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $path = strtok($_SERVER['REQUEST_URI'] ?? '/index.php', '?');
    return $scheme.'://'.$host.$path;
}

$action = $_GET['action'] ?? '';
$view   = $_GET['view'] ?? '';
$error  = '';
$notice = '';

// ── Logout ──────────────────────────────────────────────────────────────────
if ($action === 'logout') { session_destroy(); header('Location: index.php'); exit; }

// ── Register ────────────────────────────────────────────────────────────────
if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        $error = 'Please enter your name, a valid email, and a password of at least 6 characters.';
    } else {
        $chk = $db->prepare("SELECT id, email_verified FROM lab_atavist_users WHERE email=? ORDER BY id ASC");
        $chk->bind_param('s',$email); $chk->execute();
        $existing = $chk->get_result()->fetch_all(MYSQLI_ASSOC); $chk->close();
        $verified = array_filter($existing, fn($r) => (int)$r['email_verified'] === 1);
        $h = password_hash($pass, PASSWORD_BCRYPT);
        if ($verified) {
            $error = 'An account with that email already exists.';
        } elseif ($existing) {
            // Unfinished sign-up with this email: take the new details and send a fresh code
            $uid = (int)$existing[0]['id'];
            $st = $db->prepare("UPDATE lab_atavist_users SET name=?, password=? WHERE id=?");
            $st->bind_param('ssi',$name,$h,$uid); $st->execute(); $st->close();
            $db->query("UPDATE lab_atavist_users SET otp_sent_at=NULL WHERE id=" . $uid);
            start_verification($db, ['id' => $uid]);
        } else {
            $st = $db->prepare("INSERT INTO lab_atavist_users (name,email,password,role,bio,email_verified) VALUES (?,?,?, 'Contributor','', 0)");
            $st->bind_param('sss',$name,$email,$h); $st->execute();
            $uid = $db->insert_id; $st->close();
            // Starter draft so the new contributor's dashboard isn't empty
            $body = "Start writing here. Longform saves your drafts automatically.\n\nEvery great story starts with a single messy sentence.";
            $sd = $db->prepare("INSERT INTO lab_atavist_stories (user_id,title,dek,body,status,is_private,words) VALUES (?, 'Untitled draft','', ?, 'Draft', 0, 24)");
            $sd->bind_param('is',$uid,$body); $sd->execute(); $sd->close();
            start_verification($db, ['id' => $uid]);
        }
    }
}

// ── Verify email (6-digit code) ─────────────────────────────────────────────
$pending = null;
if ($action === 'verify') {
    $pending = !empty($_SESSION['atavist_pending']) ? load_user($db, (int)$_SESSION['atavist_pending']) : null;
    if (!$pending || (int)$pending['email_verified'] === 1) {
        unset($_SESSION['atavist_pending']);
        header('Location: index.php'); exit;
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resend'])) {
        if ($pending['otp_age'] !== null && (int)$pending['otp_age'] < OTP_RESEND_SEC) {
            $error = 'Please wait ' . (OTP_RESEND_SEC - (int)$pending['otp_age']) . ' seconds before requesting another code.';
        } else {
            issue_signup_otp($db, $pending);
            $pending = load_user($db, $pending['id']);
            $notice = 'We sent a new code to ' . esc($pending['email']) . '.';
        }
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $code = preg_replace('/\D/', '', $_POST['code'] ?? '');
        if ((int)$pending['otp_attempts'] >= OTP_MAX_TRIES) {
            $error = 'Too many incorrect attempts. Request a new code.';
        } elseif (!$pending['otp_hash'] || !$pending['otp_live']) {
            $error = 'This code has expired. Request a new code.';
        } elseif (strlen($code) === 6 && hash_equals($pending['otp_hash'], hash('sha256', $code))) {
            $st = $db->prepare("UPDATE lab_atavist_users SET email_verified=1, otp_hash=NULL, otp_expires=NULL, otp_attempts=0 WHERE id=?");
            $st->bind_param('i', $pending['id']); $st->execute(); $st->close();
            unset($_SESSION['atavist_pending']);
            session_regenerate_id(true);
            $_SESSION['atavist_uid'] = (int)$pending['id'];
            header('Location: index.php?view=dashboard'); exit;
        } else {
            $db->query("UPDATE lab_atavist_users SET otp_attempts = otp_attempts + 1 WHERE id=" . (int)$pending['id']);
            $left = OTP_MAX_TRIES - (int)$pending['otp_attempts'] - 1;
            $error = $left > 0 ? "That code isn't right. {$left} attempt" . ($left === 1 ? '' : 's') . ' left.'
                               : 'Too many incorrect attempts. Request a new code.';
        }
    }
}

// ── Login (verifies against every account sharing the email) ────────────────
if ($action === '' && $view === '' && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $st = $db->prepare("SELECT * FROM lab_atavist_users WHERE email=? ORDER BY id ASC");
    $st->bind_param('s',$email); $st->execute();
    $res = $st->get_result();
    $matched = null;
    while ($row = $res->fetch_assoc()) {
        if (password_verify($pass, $row['password'])) { $matched = $row; break; }
    }
    $st->close();
    if ($matched) {
        if ((int)$matched['email_verified'] !== 1) {
            start_verification($db, $matched);
        }
        $_SESSION['atavist_uid'] = $matched['id'];
        header('Location: index.php?view=dashboard'); exit;
    }
    $error = 'Invalid email or password.';
}

// ── Current user ────────────────────────────────────────────────────────────
$me = null;
if (!empty($_SESSION['atavist_uid'])) {
    $st = $db->prepare("SELECT * FROM lab_atavist_users WHERE id=?");
    $st->bind_param('i',$_SESSION['atavist_uid']); $st->execute();
    $me = $st->get_result()->fetch_assoc(); $st->close();
    if (!$me) { session_destroy(); header('Location: index.php'); exit; }
}

// ── Update account — THE BUG: no ownership check on `id`, email not unique ───
// Request shape mirrors the report: POST ?view=account&save=true with
// MAX_FILE_SIZE, loading_style, editing_began, id, username (the email).
if ($view === 'account' && ($_GET['save'] ?? '') === 'true' && $_SERVER['REQUEST_METHOD'] === 'POST' && $me) {
    $targetId = (int)($_POST['id'] ?? 0);
    $email = trim($_POST['username'] ?? '');
    if ($email === '') {
        $error = 'Email cannot be empty.';
    } else {
        // Updates whatever id the client sends. No check that it is the session user's.
        $st = $db->prepare("UPDATE lab_atavist_users SET email=? WHERE id=?");
        $st->bind_param('si',$email,$targetId);
        $st->execute(); $st->close();
        // Refresh session user in case they edited themselves
        $st = $db->prepare("SELECT * FROM lab_atavist_users WHERE id=?");
        $st->bind_param('i',$_SESSION['atavist_uid']); $st->execute();
        $me = $st->get_result()->fetch_assoc(); $st->close();
        $notice = 'Your account settings have been saved.';
    }
}

// ── Forgot password — sends a reset link to the account's email on file ─────
if ($action === 'forgot' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    if ($email !== '') {
        $st = $db->prepare("SELECT * FROM lab_atavist_users WHERE email=? ORDER BY id ASC LIMIT 1");
        $st->bind_param('s',$email); $st->execute();
        $acct = $st->get_result()->fetch_assoc(); $st->close();
        if ($acct) {
            $token = bin2hex(random_bytes(24));
            $up = $db->prepare("UPDATE lab_atavist_users SET reset_token=?, reset_expires=DATE_ADD(NOW(), INTERVAL 60 MINUTE) WHERE id=?");
            $up->bind_param('si',$token,$acct['id']); $up->execute(); $up->close();
            $link = base_url().'?action=reset&token='.$token;
            $html = '<p>Hi '.esc($acct['name']).',</p>'
                  . '<p>We received a request to reset the password for your Longform account. '
                  . 'Click the button below to choose a new password. This link expires in 60 minutes.</p>'
                  . '<p><a href="'.esc($link).'" style="display:inline-block;background:#9D2235;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600;">Reset your password</a></p>'
                  . '<p style="font-size:12px;color:#6b7280;">Or paste this link into your browser:<br>'.esc($link).'</p>'
                  . '<p style="font-size:12px;color:#6b7280;">If you didn\'t request this, you can ignore this email.</p>';
            $mi = $db->prepare("INSERT INTO lab_atavist_mail (recipient,subject,body) VALUES (?, 'Reset your Longform password', ?)");
            $mi->bind_param('ss',$email,$html); $mi->execute(); $mi->close();

            $text = "Hi {$acct['name']},\n\nWe received a request to reset the password for your Longform account. "
                  . "Open this link to choose a new password (it expires in 60 minutes):\n\n{$link}\n\n"
                  . "If you didn't request this, you can ignore this email.";
            send_longform_mail($email, $acct['name'], 'Reset your Longform password', $html, $text);
        }
        $notice = 'If an account exists for '.esc($email).', we\'ve emailed a link to reset your password.';
    }
}

// ── Reset password ──────────────────────────────────────────────────────────
$resetUser = null;
if ($action === 'reset') {
    $token = $_GET['token'] ?? ($_POST['token'] ?? '');
    if ($token !== '') {
        $st = $db->prepare("SELECT * FROM lab_atavist_users WHERE reset_token=? AND reset_expires > NOW() LIMIT 1");
        $st->bind_param('s',$token); $st->execute();
        $resetUser = $st->get_result()->fetch_assoc(); $st->close();
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $new = $_POST['password'] ?? '';
        if (!$resetUser) {
            $error = 'This reset link is invalid or has expired.';
        } elseif (strlen($new) < 6) {
            $error = 'Your new password must be at least 6 characters.';
        } else {
            $h = password_hash($new, PASSWORD_BCRYPT);
            $up = $db->prepare("UPDATE lab_atavist_users SET password=?, reset_token=NULL, reset_expires=NULL WHERE id=?");
            $up->bind_param('si',$h,$resetUser['id']); $up->execute(); $up->close();
            header('Location: index.php?reset=done'); exit;
        }
    }
}
if (isset($_GET['reset']) && $_GET['reset'] === 'done') {
    $notice = 'Your password has been updated. You can sign in with your new password.';
}

// ── Data for views ──────────────────────────────────────────────────────────
$myStories = [];
if ($me && ($view === 'dashboard' || $view === '')) {
    $st = $db->prepare("SELECT * FROM lab_atavist_stories WHERE user_id=? ORDER BY updated_at DESC");
    $st->bind_param('i',$me['id']); $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) $myStories[] = $row;
    $st->close();
}
$story = null;
if ($me && $view === 'story' && isset($_GET['id'])) {
    // Ownership-checked: you can only open your own stories.
    $sid = (int)$_GET['id'];
    $st = $db->prepare("SELECT * FROM lab_atavist_stories WHERE id=? AND user_id=?");
    $st->bind_param('ii',$sid,$me['id']); $st->execute();
    $story = $st->get_result()->fetch_assoc(); $st->close();
}
$inbox = [];
if ($me && $view === 'inbox') {
    $st = $db->prepare("SELECT * FROM lab_atavist_mail WHERE recipient=? ORDER BY id DESC LIMIT 25");
    $st->bind_param('s',$me['email']); $st->execute();
    $r = $st->get_result();
    while ($row = $r->fetch_assoc()) $inbox[] = $row;
    $st->close();
}

// Gate protected views
if (!$me && in_array($view, ['dashboard','account','story','inbox'], true)) {
    header('Location: index.php'); exit;
}
if ($me && $action === '' && $view === '') { header('Location: index.php?view=dashboard'); exit; }

$pageTitle = 'Longform';
if ($action==='register') $pageTitle='Join Longform';
elseif ($action==='forgot') $pageTitle='Reset password — Longform';
elseif ($action==='verify') $pageTitle='Verify your email — Longform';
elseif ($action==='reset') $pageTitle='Choose a new password — Longform';
elseif ($view==='dashboard') $pageTitle='Your desk — Longform';
elseif ($view==='account') $pageTitle='Account settings — Longform';
elseif ($view==='story') $pageTitle=($story? $story['title'].' — ':'').'Longform';
elseif ($view==='inbox') $pageTitle='Mailbox — Longform';
elseif (!$me) $pageTitle='Sign in — Longform';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= esc($pageTitle) ?></title>
<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Inter:wght@400;500;600;700&display=swap');
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',-apple-system,BlinkMacSystemFont,sans-serif;background:#FBFAF7;color:#1A1816;line-height:1.55;min-height:100vh;}
a{color:#9D2235;text-decoration:none;}a:hover{text-decoration:underline;}

.lf-nav{background:#FFFDF9;border-bottom:1px solid #EAE5DC;height:60px;display:flex;align-items:center;padding:0 24px;position:sticky;top:0;z-index:20;}
.lf-logo{font-family:'Fraunces',Georgia,serif;font-weight:700;font-size:1.35rem;color:#1A1816;letter-spacing:-.02em;}
.lf-logo b{color:#9D2235;}
.lf-links{margin-left:36px;display:flex;gap:26px;flex:1;}
.lf-link{font-size:.88rem;font-weight:500;color:#6B6358;padding:19px 0;border-bottom:2px solid transparent;}
.lf-link:hover{color:#1A1816;text-decoration:none;}
.lf-link.active{color:#9D2235;border-bottom-color:#9D2235;}
.lf-right{margin-left:auto;display:flex;align-items:center;gap:14px;}
.lf-av{width:32px;height:32px;border-radius:50%;background:#1A1816;color:#FBFAF7;font-size:.8rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.lf-whoami{font-size:.85rem;color:#1A1816;font-weight:500;}
.lf-whoami small{display:block;color:#9A9287;font-size:.72rem;font-weight:400;}
.lf-out{font-size:.82rem;color:#6B6358;}.lf-out:hover{color:#9D2235;}

.wrap{max-width:900px;margin:0 auto;padding:36px 24px;}
.wrap-narrow{max-width:440px;margin:0 auto;padding:52px 24px;}

.card{background:#fff;border:1px solid #EAE5DC;border-radius:14px;}
.card-pad{padding:30px 32px;}

.auth-head{text-align:center;margin-bottom:26px;}
.auth-logo{font-family:'Fraunces',Georgia,serif;font-weight:700;font-size:1.9rem;color:#1A1816;}
.auth-logo b{color:#9D2235;}
.auth-sub{font-size:.88rem;color:#8A8277;margin-top:6px;}
.lbl{display:block;font-size:.8rem;font-weight:600;color:#4A443C;margin-bottom:6px;}
.inp{width:100%;padding:11px 13px;border:1px solid #D8D1C6;border-radius:9px;font-size:.92rem;background:#fff;color:#1A1816;font-family:inherit;}
.inp:focus{outline:none;border-color:#9D2235;box-shadow:0 0 0 3px rgba(157,34,53,.1);}
.btn{width:100%;padding:12px 16px;border:none;border-radius:9px;font-size:.92rem;font-weight:600;cursor:pointer;font-family:inherit;}
.btn-primary{background:#9D2235;color:#fff;}.btn-primary:hover{background:#86182A;}
.btn-ghost{display:inline-block;width:auto;background:#fff;color:#1A1816;border:1px solid #D8D1C6;padding:9px 16px;}
.btn-ghost:hover{background:#FBFAF7;text-decoration:none;}
.alert{border-radius:9px;padding:11px 14px;font-size:.85rem;margin-bottom:16px;}
.alert-err{background:#FDF2F2;color:#9B1C1C;border:1px solid #F7D4D4;}
.alert-ok{background:#F0FAF2;color:#1E7A43;border:1px solid #CDEBD6;}
.divider{display:flex;align-items:center;gap:12px;margin:18px 0 14px;color:#A8A094;font-size:.78rem;}
.divider::before,.divider::after{content:'';flex:1;height:1px;background:#EAE5DC;}
.social{display:flex;gap:10px;}
.social a{flex:1;display:flex;align-items:center;justify-content:center;gap:8px;padding:9px;border:1px solid #D8D1C6;border-radius:9px;font-size:.82rem;font-weight:600;color:#3A342D;background:#fff;}
.social a:hover{background:#FBFAF7;text-decoration:none;}.social svg{width:16px;height:16px;}
.auth-foot{text-align:center;margin-top:18px;font-size:.86rem;color:#8A8277;}
.legal{text-align:center;font-size:.72rem;color:#A8A094;margin-top:22px;line-height:1.7;}
.legal a{color:#6B6358;}
.tagline{text-align:center;font-size:.82rem;color:#A8A094;margin:-14px 0 24px;}
.row-split{display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;}
.forgot{font-size:.8rem;}
.otp-inp{font-family:'SFMono-Regular',Menlo,Consolas,monospace;font-size:1.4rem;letter-spacing:.5em;text-align:center;}
.link-btn{background:none;border:none;padding:0;font:inherit;color:#9D2235;cursor:pointer;}
.link-btn:hover{text-decoration:underline;}

.page-head{margin-bottom:22px;}
.page-title{font-family:'Fraunces',Georgia,serif;font-size:1.7rem;font-weight:700;color:#1A1816;letter-spacing:-.01em;}
.page-sub{font-size:.88rem;color:#8A8277;margin-top:3px;}

.story-card{display:flex;align-items:flex-start;gap:16px;padding:20px 24px;border-bottom:1px solid #F1ECE4;}
.story-card:last-child{border-bottom:none;}
.story-main{flex:1;min-width:0;}
.story-title{font-family:'Fraunces',Georgia,serif;font-size:1.12rem;font-weight:600;color:#1A1816;margin-bottom:3px;}
.story-dek{font-size:.86rem;color:#7A7266;margin-bottom:8px;}
.story-meta{font-size:.76rem;color:#A8A094;display:flex;gap:12px;flex-wrap:wrap;align-items:center;}
.badge{display:inline-block;font-size:.68rem;font-weight:700;padding:3px 9px;border-radius:20px;letter-spacing:.02em;}
.badge-draft{background:#F3EFE8;color:#7A7266;}
.badge-published{background:#F0FAF2;color:#1E7A43;}
.badge-scheduled{background:#FEF6E7;color:#B4690E;}
.badge-lock{background:#FDF2F2;color:#9B1C1C;}
.story-open{font-size:.82rem;font-weight:600;color:#9D2235;background:#FDF4F2;border:1px solid #F2D9D4;padding:6px 13px;border-radius:8px;white-space:nowrap;}
.story-open:hover{background:#FBE9E6;text-decoration:none;}

.reader{max-width:720px;margin:0 auto;}
.reader-kicker{font-size:.75rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#9D2235;margin-bottom:10px;}
.reader h1{font-family:'Fraunces',Georgia,serif;font-size:2.1rem;line-height:1.2;color:#120F0C;margin-bottom:10px;letter-spacing:-.02em;}
.reader-dek{font-size:1.05rem;color:#6B6358;margin-bottom:18px;}
.reader-byline{font-size:.82rem;color:#8A8277;border-top:1px solid #EAE5DC;border-bottom:1px solid #EAE5DC;padding:12px 0;margin-bottom:26px;display:flex;gap:14px;align-items:center;}
.reader-body{font-family:'Fraunces',Georgia,serif;font-size:1.08rem;line-height:1.85;color:#2A2620;white-space:pre-wrap;}

.sec-title{font-size:.74rem;font-weight:700;color:#8A8277;text-transform:uppercase;letter-spacing:.05em;margin-bottom:14px;}
.acct-row{display:flex;justify-content:space-between;align-items:center;padding:13px 0;border-bottom:1px solid #F1ECE4;}
.acct-row:last-child{border-bottom:none;}
.acct-k{font-size:.82rem;font-weight:600;color:#6B6358;}
.acct-v{font-size:.9rem;color:#1A1816;}
.mono{font-family:'SFMono-Regular',Menlo,Consolas,monospace;}

.mail-head{display:flex;align-items:center;gap:10px;padding:16px 22px;border-bottom:1px solid #EAE5DC;}
.mail-dot{width:28px;height:28px;border-radius:7px;background:#9D2235;color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;}
.mail-item{padding:16px 22px;border-bottom:1px solid #F1ECE4;}
.mail-item:last-child{border-bottom:none;}
.mail-row1{display:flex;justify-content:space-between;align-items:baseline;gap:12px;}
.mail-subj{font-weight:600;color:#1A1816;font-size:.95rem;}
.mail-from{font-size:.78rem;color:#9A9287;margin-top:2px;}
.mail-date{font-size:.75rem;color:#A8A094;white-space:nowrap;}
.mail-body{margin-top:12px;padding:14px 16px;background:#FBFAF7;border:1px solid #EFE9E0;border-radius:9px;font-size:.88rem;color:#3A342D;}
.mail-body a{color:#9D2235;}
.mail-empty{padding:44px 22px;text-align:center;color:#A8A094;}

.foot{background:#FFFDF9;border-top:1px solid #EAE5DC;margin-top:56px;}
.foot-in{max-width:900px;margin:0 auto;padding:34px 24px;display:flex;flex-wrap:wrap;gap:28px;}
.foot-brand{flex:1;min-width:220px;}
.foot-logo{font-family:'Fraunces',Georgia,serif;font-weight:700;font-size:1.1rem;color:#1A1816;margin-bottom:10px;}
.foot-logo b{color:#9D2235;}
.foot-blurb{font-size:.8rem;color:#A8A094;max-width:250px;line-height:1.7;}
.foot-col{min-width:130px;}
.foot-h{font-size:.72rem;font-weight:700;color:#6B6358;text-transform:uppercase;letter-spacing:.04em;margin-bottom:12px;}
.foot-col a{display:block;font-size:.82rem;color:#8A8277;margin-bottom:9px;}
.foot-col a:hover{color:#9D2235;}
.foot-bar{border-top:1px solid #F1ECE4;}
.foot-bar-in{max-width:900px;margin:0 auto;padding:16px 24px;display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;font-size:.78rem;color:#A8A094;}
.foot-bar-in a{color:#A8A094;}
@media(max-width:620px){
  .lf-links{margin-left:14px;gap:14px;}
  .lf-whoami{display:none;}
  .wrap{padding:24px 16px;}
}
</style>
</head>
<body>

<?php if (!$me && in_array($action, ['', 'register', 'forgot', 'reset', 'verify'], true) && $view === ''): ?>

<?php if ($action === 'verify'): ?>
<div class="wrap-narrow">
  <div class="auth-head">
    <div class="auth-logo">Long<b>form</b></div>
    <div class="auth-sub">Verify your email</div>
  </div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="alert alert-ok"><?= $notice ?></div><?php endif; ?>
    <p style="font-size:.86rem;color:#6B6358;margin-bottom:18px;">We sent a 6-digit code to <strong><?= esc($pending['email']) ?></strong>. Enter it below to finish creating your account. The code expires in <?= OTP_TTL_MIN ?> minutes.</p>
    <form method="POST" action="index.php?action=verify">
      <label class="lbl">Verification code</label>
      <input type="text" name="code" class="inp otp-inp" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" placeholder="000000" required autofocus style="margin-bottom:18px;">
      <button class="btn btn-primary">Verify email</button>
    </form>
    <form method="POST" action="index.php?action=verify" class="auth-foot">
      Didn't get it? Check spam, or
      <button type="submit" name="resend" value="1" class="link-btn">send a new code</button>
    </form>
  </div></div>
  <div class="legal"><a href="index.php?action=register">&larr; Use a different email</a></div>
</div>

<?php elseif ($action === 'reset'): ?>
<div class="wrap-narrow">
  <div class="auth-head">
    <div class="auth-logo">Long<b>form</b></div>
    <div class="auth-sub">Choose a new password</div>
  </div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($resetUser): ?>
      <p style="font-size:.86rem;color:#6B6358;margin-bottom:18px;">Setting a new password for <strong><?= esc($resetUser['email']) ?></strong>.</p>
      <form method="POST" action="index.php?action=reset">
        <input type="hidden" name="token" value="<?= esc($_GET['token'] ?? '') ?>">
        <label class="lbl">New password</label>
        <input type="password" name="password" class="inp" placeholder="At least 6 characters" required style="margin-bottom:18px;">
        <button class="btn btn-primary">Update password</button>
      </form>
    <?php else: ?>
      <div class="alert alert-err">This reset link is invalid or has expired.</div>
      <a href="index.php?action=forgot" class="btn-ghost">Request a new link</a>
    <?php endif; ?>
  </div></div>
  <div class="legal"><a href="index.php">&larr; Back to sign in</a></div>
</div>

<?php elseif ($action === 'forgot'): ?>
<div class="wrap-narrow">
  <div class="auth-head">
    <div class="auth-logo">Long<b>form</b></div>
    <div class="auth-sub">Reset your password</div>
  </div>
  <div class="card"><div class="card-pad">
    <?php if ($notice): ?><div class="alert alert-ok"><?= $notice ?></div><?php endif; ?>
    <p style="font-size:.86rem;color:#6B6358;margin-bottom:18px;">Enter the email associated with your account and we'll send you a link to reset your password.</p>
    <form method="POST" action="index.php?action=forgot">
      <label class="lbl">Email address</label>
      <input type="email" name="email" class="inp" placeholder="you@example.com" required style="margin-bottom:18px;">
      <button class="btn btn-primary">Send reset link</button>
    </form>
  </div></div>
  <div class="legal"><a href="index.php">&larr; Back to sign in</a></div>
</div>

<?php else:
    $isRegister = ($action === 'register'); ?>
<div class="wrap-narrow">
  <div class="auth-head">
    <div class="auth-logo">Long<b>form</b></div>
    <div class="auth-sub"><?= $isRegister ? 'Create your account' : 'Sign in to your account' ?></div>
  </div>
  <div class="tagline">Beautiful long-form stories, published your way.</div>
  <div class="card"><div class="card-pad">
    <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>
    <?php if ($notice): ?><div class="alert alert-ok"><?= $notice ?></div><?php endif; ?>
    <form method="POST" action="<?= $isRegister ? 'index.php?action=register' : 'index.php' ?>">
      <?php if ($isRegister): ?>
      <label class="lbl">Full name</label>
      <input type="text" name="name" class="inp" placeholder="Jane Doe" required style="margin-bottom:14px;">
      <?php endif; ?>
      <label class="lbl">Email address</label>
      <input type="email" name="email" class="inp" placeholder="you@example.com" required style="margin-bottom:14px;">
      <div class="row-split">
        <label class="lbl" style="margin-bottom:0;">Password</label>
        <?php if (!$isRegister): ?><a href="index.php?action=forgot" class="forgot">Forgot password?</a><?php endif; ?>
      </div>
      <input type="password" name="password" class="inp" placeholder="<?= $isRegister ? 'At least 6 characters' : '••••••••' ?>" required style="margin-top:6px;margin-bottom:18px;">
      <button class="btn btn-primary"><?= $isRegister ? 'Create account' : 'Sign in' ?></button>
    </form>

    <div class="divider">or continue with</div>
    <div class="social">
      <a href="#" title="Continue with Google"><svg viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 01-2.2 3.32v2.76h3.56c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.56-2.76c-.98.66-2.23 1.06-3.72 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0012 23z"/><path fill="#FBBC05" d="M5.84 14.11a6.6 6.6 0 010-4.22V7.05H2.18a11 11 0 000 9.9z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1A11 11 0 002.18 7.05l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/></svg> Google</a>
      <a href="#" title="Continue with Apple"><svg viewBox="0 0 24 24" fill="#000"><path d="M16.37 1.43c.09 1.02-.32 2.02-.98 2.74-.7.76-1.84 1.35-2.94 1.26-.11-1 .39-2.03 1-2.68.68-.73 1.86-1.28 2.92-1.32zM19.9 17.4c-.57 1.32-.85 1.9-1.58 3.07-1.02 1.62-2.47 3.64-4.26 3.66-1.59.01-2-1.04-4.16-1.03-2.16.01-2.6 1.05-4.19 1.04-1.79-.02-3.16-1.84-4.18-3.46-2.86-4.54-3.16-9.86-1.4-12.69 1.26-2.01 3.24-3.19 5.1-3.19 1.9 0 3.09 1.04 4.66 1.04 1.52 0 2.45-1.04 4.65-1.04 1.66 0 3.42.9 4.68 2.46-4.11 2.25-3.44 8.11.88 10.13z"/></svg> Apple</a>
    </div>

    <div class="auth-foot">
      <?= $isRegister ? 'Already have an account? <a href="index.php">Sign in</a>' : 'New to Longform? <a href="index.php?action=register">Create an account</a>' ?>
    </div>
  </div></div>
  <div class="legal">
    <?php if ($isRegister): ?>By creating an account you agree to our <a href="#">Terms</a> and <a href="#">Privacy Policy</a>.<?php else: ?>&#128274; Secured sign-in &middot; Longform will never ask for your password by email.<?php endif; ?>
    <div style="margin-top:12px;">&copy; 2026 Longform Media, Inc.</div>
  </div>
</div>
<?php endif; ?>

<?php else: ?>
<nav class="lf-nav">
  <a href="index.php?view=dashboard" class="lf-logo" style="text-decoration:none;">Long<b>form</b></a>
  <div class="lf-links">
    <a href="index.php?view=dashboard" class="lf-link <?= ($view==='dashboard'||$view==='story')?'active':'' ?>">Your Desk</a>
    <a href="index.php?view=inbox" class="lf-link <?= $view==='inbox'?'active':'' ?>">Mailbox</a>
    <a href="index.php?view=account" class="lf-link <?= $view==='account'?'active':'' ?>">Account</a>
  </div>
  <div class="lf-right">
    <div class="lf-av"><?= esc(strtoupper(substr(trim($me['name']),0,1))) ?></div>
    <div class="lf-whoami"><?= esc($me['name']) ?><small><?= esc($me['role']) ?></small></div>
    <a href="index.php?action=logout" class="lf-out">Sign out</a>
  </div>
</nav>

<?php if ($view === 'dashboard'): ?>
<div class="wrap">
  <div class="page-head" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;">
    <div>
      <div class="page-title">Your Desk</div>
      <div class="page-sub">Drafts, scheduled pieces, and published stories.</div>
    </div>
    <a href="#" class="btn-ghost">+ New story</a>
  </div>
  <div class="card">
    <?php if (empty($myStories)): ?>
      <div style="padding:44px;text-align:center;color:#A8A094;">You haven't started any stories yet.</div>
    <?php else: foreach ($myStories as $s):
      $bc = $s['status']==='Published'?'badge-published':($s['status']==='Scheduled'?'badge-scheduled':'badge-draft'); ?>
    <div class="story-card">
      <div class="story-main">
        <div class="story-title"><?= esc($s['title']) ?></div>
        <?php if ($s['dek']!==''): ?><div class="story-dek"><?= esc($s['dek']) ?></div><?php endif; ?>
        <div class="story-meta">
          <span class="badge <?= $bc ?>"><?= esc($s['status']) ?></span>
          <?php if ((int)$s['is_private']===1): ?><span class="badge badge-lock">&#128274; Private</span><?php endif; ?>
          <span><?= (int)$s['words'] ?> words</span>
          <span>Updated <?= date('M j, Y', strtotime($s['updated_at'])) ?></span>
        </div>
      </div>
      <a href="index.php?view=story&id=<?= (int)$s['id'] ?>" class="story-open">Open</a>
    </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php elseif ($view === 'story'): ?>
<div class="wrap">
  <div style="margin-bottom:16px;"><a href="index.php?view=dashboard" style="font-size:.85rem;color:#6B6358;">&larr; Back to Your Desk</a></div>
  <?php if ($story): ?>
  <div class="card"><div class="card-pad">
    <div class="reader">
      <div class="reader-kicker"><?= esc($story['status']) ?><?= (int)$story['is_private']===1?' · Confidential':'' ?></div>
      <h1><?= esc($story['title']) ?></h1>
      <?php if ($story['dek']!==''): ?><div class="reader-dek"><?= esc($story['dek']) ?></div><?php endif; ?>
      <div class="reader-byline">
        <div class="lf-av" style="background:#9D2235;"><?= esc(strtoupper(substr(trim($me['name']),0,1))) ?></div>
        <div>By <?= esc($me['name']) ?> · <?= (int)$story['words'] ?> words · Updated <?= date('F j, Y', strtotime($story['updated_at'])) ?></div>
      </div>
      <div class="reader-body"><?= esc($story['body']) ?></div>
    </div>
  </div></div>
  <?php else: ?>
  <div class="card"><div class="card-pad" style="text-align:center;padding:48px;">
    <div class="page-title" style="font-size:1.2rem;">Story not found</div>
    <div class="page-sub" style="margin:8px 0 18px;">This story doesn't exist, or it isn't in your drafts.</div>
    <a href="index.php?view=dashboard" class="btn-ghost">Back to Your Desk</a>
  </div></div>
  <?php endif; ?>
</div>

<?php elseif ($view === 'inbox'): ?>
<div class="wrap">
  <div class="page-head">
    <div class="page-title">Mailbox</div>
    <div class="page-sub">Messages for <?= esc($me['email']) ?></div>
  </div>
  <div class="card">
    <div class="mail-head">
      <div class="mail-dot">&#9993;</div>
      <div><div style="font-weight:600;font-size:.92rem;"><?= esc($me['email']) ?></div><div style="font-size:.76rem;color:#9A9287;"><?= count($inbox) ?> message<?= count($inbox)===1?'':'s' ?></div></div>
    </div>
    <?php if (empty($inbox)): ?>
      <div class="mail-empty">Your inbox is empty.</div>
    <?php else: foreach ($inbox as $m): ?>
    <div class="mail-item">
      <div class="mail-row1">
        <div><div class="mail-subj"><?= esc($m['subject']) ?></div><div class="mail-from">From <?= esc($m['sender']) ?></div></div>
        <div class="mail-date"><?= date('M j, g:i a', strtotime($m['created_at'])) ?></div>
      </div>
      <div class="mail-body"><?= $m['body'] /* app-generated reset email */ ?></div>
    </div>
    <?php endforeach; endif; ?>
  </div>
</div>

<?php elseif ($view === 'account'): ?>
<div class="wrap">
  <div class="page-head">
    <div class="page-title">Account settings</div>
    <div class="page-sub">Manage your sign-in email.</div>
  </div>
  <?php if ($notice): ?><div class="alert alert-ok"><?= $notice ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-err"><?= esc($error) ?></div><?php endif; ?>

  <div class="card" style="margin-bottom:20px;"><div class="card-pad">
    <div class="sec-title">Sign-in email</div>
    <form method="POST" action="index.php?view=account&amp;save=true">
      <input type="hidden" name="MAX_FILE_SIZE" value="262144000">
      <input type="hidden" name="loading_style" value="0">
      <input type="hidden" name="editing_began" value="<?= time() ?>">
      <input type="hidden" name="id" value="<?= (int)$me['id'] ?>">
      <label class="lbl">Email address</label>
      <input type="email" name="username" class="inp" value="<?= esc($me['email']) ?>" style="margin-bottom:20px;">
      <button class="btn btn-primary" style="width:auto;padding:11px 22px;">Save changes</button>
    </form>
  </div></div>

  <div class="card"><div class="card-pad">
    <div class="sec-title">Account</div>
    <div class="acct-row"><span class="acct-k">Display name</span><span class="acct-v"><?= esc($me['name']) ?></span></div>
    <div class="acct-row"><span class="acct-k">Contributor ID</span><span class="acct-v mono">#<?= (int)$me['id'] ?></span></div>
    <div class="acct-row"><span class="acct-k">Role</span><span class="acct-v"><?= esc($me['role']) ?></span></div>
    <div class="acct-row"><span class="acct-k">Member since</span><span class="acct-v"><?= date('F j, Y', strtotime($me['created_at'])) ?></span></div>
    <div class="acct-row"><span class="acct-k">Two-factor authentication</span><span class="acct-v" style="color:#B4690E;">Disabled · <a href="#">Enable</a></span></div>
  </div></div>
</div>
<?php endif; ?>

<footer class="foot">
  <div class="foot-in">
    <div class="foot-brand">
      <div class="foot-logo">Long<b>form</b></div>
      <div class="foot-blurb">Longform is a publishing platform for writers and independent magazines — drafts, editing, and distribution in one place.</div>
    </div>
    <div class="foot-col">
      <div class="foot-h">Product</div>
      <a href="index.php?view=dashboard">Your Desk</a>
      <a href="index.php?view=account">Account</a>
      <a href="#">Pricing</a>
      <a href="#">Changelog</a>
    </div>
    <div class="foot-col">
      <div class="foot-h">Support</div>
      <a href="mailto:support@longform.studio">Help Center</a>
      <a href="#">Writer Guide</a>
      <a href="#">Status</a>
      <a href="mailto:support@longform.studio">Contact</a>
    </div>
    <div class="foot-col">
      <div class="foot-h">Company</div>
      <a href="#">About</a>
      <a href="#">Careers</a>
      <a href="#">Privacy</a>
      <a href="#">Terms</a>
    </div>
  </div>
  <div class="foot-bar"><div class="foot-bar-in">
    <div>&copy; 2026 Longform Media, Inc. All rights reserved.</div>
    <div>support@longform.studio</div>
  </div></div>
</footer>

<?php endif; ?>

</body>
</html>
