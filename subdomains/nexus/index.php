<?php
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
require __DIR__ . '/lib/pages_portal.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path   = (BASE !== '' && str_starts_with($rawUri, BASE))
    ? substr($rawUri, strlen(BASE))
    : $rawUri;
$path   = '/' . trim((string)$path, '/');
if ($path === '//') {
    $path = '/';
}

if ($method === 'GET') {
    match ($path) {
        '/', '/dashboard' => page_dashboard(),
        '/login'          => page_login(),
        '/register'       => page_register(),
        '/admin'          => page_admin(),
        '/employees'      => page_employees(),
        '/team'           => page_team(),
        '/approvals'      => page_approvals(),
        '/leave'          => page_leave(),
        '/payroll'        => page_payroll(),
        '/roles'          => page_roles(),
        '/settings'       => page_settings(),
        '/profile'        => page_profile(),
        default           => page_404(),
    };
} elseif ($method === 'POST') {
    match ($path) {
        '/login'     => action_login(),
        '/register'  => action_register(),
        '/logout'    => action_logout(),
        '/employees' => action_employees(),
        '/team'      => action_team(),
        '/approvals' => action_approvals(),
        '/leave'     => action_leave(),
        '/roles'     => action_roles(),
        '/settings'  => action_settings(),
        '/profile'   => action_profile(),
        default      => page_404(),
    };
} else {
    page_404('Unsupported HTTP method.');
}
