<?php
// config/lab_pass.php - Proof for the gateway that a visitor may open the labs.
//
// The labs are vulnerable on purpose, so they never see the main site's session.
// Instead a signed-in student gets a "kp_lab" cookie for all lab subdomains: only
// an expiry time and a signature. The gateway asks sso/lab-check.php about it on
// every lab request and removes it before the request reaches the lab.
//
// Tools (ffuf, curl, sqlmap) and cross-origin exploit pages often send no cookie,
// so the student's address is remembered as well. lab-check.php accepts that only
// for requests that are not a browser opening a page.

require_once __DIR__ . '/domain.php';

const KP_LAB_COOKIE = 'kp_lab';
const KP_LAB_PASS_TTL = 86400; // 24 hours, as long as a main site session

function krazeLabPassSign($expires) {
    $secret = getenv('SSO_CLIENT_SECRET') ?: '';
    return $secret === '' ? '' : hash_hmac('sha256', 'kp-lab-pass|' . $expires, $secret);
}

// Expiry time of a valid pass, or 0.
function krazeLabPassExpiry($pass) {
    if (!is_string($pass) || !preg_match('/^(\d{10})\.([0-9a-f]{64})$/D', $pass, $m)) return 0;
    $sig = krazeLabPassSign($m[1]);
    return $sig !== '' && hash_equals($sig, $m[2]) && (int)$m[1] > time() ? (int)$m[1] : 0;
}

function krazeLabCookie($value, $expires) {
    $secure = (bool)ini_get('session.cookie_secure');
    setcookie(KP_LAB_COOKIE, $value, [
        'expires'  => $expires,
        'path'     => '/',
        'domain'   => getKrazeBaseDomain(),
        'secure'   => $secure,
        'httponly' => true,
        // None: CSRF, CORS and clickjacking labs are attacked from another site.
        'samesite' => $secure ? 'None' : 'Lax',
    ]);
}

// The visitor's address (Apache fills it in from the gateway's header). IPv6 counts per /64, because
// one computer keeps changing addresses inside its /64.
function krazeLabIpFile() {
    $ip = @inet_pton($_SERVER['REMOTE_ADDR'] ?? '');
    if ($ip === false || $ip === '') return '';
    if (strlen($ip) === 16) $ip = substr($ip, 0, 8);
    return rtrim(session_save_path() ?: sys_get_temp_dir(), '/') . '/kpip_' . bin2hex($ip);
}

function krazeLabRememberIp($expires) {
    $file = krazeLabIpFile();
    if ($file === '') return;
    @touch($file, $expires);
    if (random_int(1, 200) === 1) {
        foreach (glob(dirname($file) . '/kpip_*') ?: [] as $old) {
            if (@filemtime($old) < time()) @unlink($old);
        }
    }
}

function krazeLabIpKnown() {
    $file = krazeLabIpFile();
    return $file !== '' && is_file($file) && filemtime($file) > time();
}

function krazeLabPassGrant() {
    $expires = time() + KP_LAB_PASS_TTL;
    krazeLabCookie($expires . '.' . krazeLabPassSign($expires), $expires);
    krazeLabRememberIp($expires);
}

// The labs pages call this before any output, so a signed-in student always has a
// fresh pass and labs open without a detour.
function krazeLabPassKeep() {
    if (empty($_SESSION['sso_token'])) return;
    if (krazeLabPassExpiry($_COOKIE[KP_LAB_COOKIE] ?? '') < time() + KP_LAB_PASS_TTL / 2) krazeLabPassGrant();
}

function krazeLabPassRevoke() {
    krazeLabCookie('', 1);
    $file = krazeLabIpFile();
    if ($file !== '' && is_file($file)) @unlink($file);
}