<?php
// Signs out here and on the central login server, then comes back to this
// site's home page.
require_once __DIR__ . '/../config/sso.php';
require_once __DIR__ . '/../config/lab_pass.php';
startKrazeSession();

if (krazeLoggedIn()) {
    krazeSsoCall('logout');
}
krazeLocalLogout();
$_SESSION = [];
session_destroy();
krazeLabPassRevoke();

header('Location: ' . krazeSsoUrl() . '/logout.php?client_id=' . urlencode(krazeSite()['client_id']));
