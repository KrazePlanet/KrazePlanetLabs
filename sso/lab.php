<?php
// Visitors without a lab pass go from the gateway to the central login server
// (its open.php) and, once signed in there, come here:
//   /sso/lab.php?to=https://<lab>.<domain>/path?query
// Students signed in on this site get the pass and go to the lab; anyone else
// goes through the normal sign-in first, which is instant by now.
// "to" is not URL-encoded (nginx can't), so it is everything after "to=".
require_once __DIR__ . '/../config/sso.php';
require_once __DIR__ . '/../config/lab_pass.php';
startKrazeSession();
header('Cache-Control: no-store');

$query = $_SERVER['QUERY_STRING'] ?? '';
$to = strncmp($query, 'to=', 3) === 0 ? substr($query, 3) : '';
$domain = preg_quote(getKrazeBaseDomain(), '#');
if (!preg_match('#^https?://(?:[a-z0-9_-]+\.)+' . $domain . '(?::\d+)?/[^\s\\\\]*$#iD', $to)) {
    $to = '/';
}

if (!krazeLoggedIn()) {
    // callback.php gives the pass too, so it can go straight to the lab. Lab URLs
    // with payloads that krazeSafeReturn() can't read come back through this page.
    header('Location: ' . krazeLoginUrl(krazeSafeReturn($to) === $to ? $to : $_SERVER['REQUEST_URI']));
    exit;
}
krazeLabPassGrant();
header('Location: ' . $to);
