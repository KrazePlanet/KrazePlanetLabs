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
        '/patients'       => page_patients(),
        '/appointments'   => page_appointments(),
        '/prescriptions'  => page_prescriptions(),
        '/lab-results'    => page_lab_results(),
        '/imaging'        => page_imaging(),
        '/messages'       => page_messages(),
        '/reports'        => page_reports(),
        '/billing'        => page_billing(),
        '/payments'       => page_payments(),
        '/integrations'   => page_integrations(),
        '/staff'          => page_staff(),
        '/permissions'    => page_permissions(),
        '/settings'       => page_settings(),
        '/audit'          => page_audit(),
        '/profile'        => page_profile(),
        default           => page_404(),
    };
} elseif ($method === 'POST') {
    match ($path) {
        '/login'        => action_login(),
        '/register'     => action_register(),
        '/logout'       => action_logout(),
        '/integrations' => action_integrations(),
        '/staff'        => action_staff(),
        '/permissions'  => action_permissions(),
        '/settings'     => action_settings(),
        '/profile'      => action_profile(),
        default         => page_404(),
    };
} else {
    page_404('Unsupported HTTP method.');
}
