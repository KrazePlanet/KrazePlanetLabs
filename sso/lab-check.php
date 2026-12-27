<?php
// Asked by the gateway before every lab request (deploy/gateway/lab-gate.inc).
// 204 = let it through, 401 = send the visitor to sso/lab.php.
require_once __DIR__ . '/../config/lab_pass.php';

header('Cache-Control: no-store'); // the gateway keeps a 204 for a moment on its own
$expires = krazeLabPassExpiry($_COOKIE[KP_LAB_COOKIE] ?? '');
if ($expires) {
    krazeLabRememberIp($expires);
    http_response_code(204);
    exit;
}
// A browser opening a page must have the cookie; the address alone is not enough.
$opensPage = ($_SERVER['HTTP_X_KP_FETCH_MODE'] ?? '') === 'navigate';
http_response_code(!$opensPage && krazeLabIpKnown() ? 204 : 401);