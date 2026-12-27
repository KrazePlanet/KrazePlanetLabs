<?php
// The gateway sends visitors without a lab pass here:
//   /sso/lab.php?to=https://<lab>.<domain>/path?query
// Signed-in students get the pass and go straight back to the lab; anyone else
// signs in first. "to" is not URL-encoded (nginx can't), so it is everything
// after "to=".
require_once __DIR__ . '/../config/sso.php';
require_once __DIR__ . '/../config/lab_pass.php';
krazeRequireLogin();

$query = $_SERVER['QUERY_STRING'] ?? '';
$to = strncmp($query, 'to=', 3) === 0 ? substr($query, 3) : '';
$domain = preg_quote(getKrazeBaseDomain(), '#');
if (!preg_match('#^https?://(?:[a-z0-9_-]+\.)+' . $domain . '(?::\d+)?/[^\s\\\\]*$#iD', $to)) {
    $to = '/';
}

krazeLabPassGrant();
header('Cache-Control: no-store');
header('Location: ' . $to);