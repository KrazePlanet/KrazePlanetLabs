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
        '/orders'         => page_orders(),
        '/products'       => page_products(),
        '/customers'      => page_customers(),
        '/discounts'      => page_discounts(),
        '/reports'        => page_reports(),
        '/payouts'        => page_payouts(),
        '/billing'        => page_billing(),
        '/apps'           => page_apps(),
        '/staff'          => page_staff(),
        '/permissions'    => page_permissions(),
        '/settings'       => page_settings(),
        '/profile'        => page_profile(),
        default           => page_404(),
    };
} elseif ($method === 'POST') {
    match ($path) {
        '/login'       => action_login(),
        '/register'    => action_register(),
        '/logout'      => action_logout(),
        '/apps'        => action_apps(),
        '/staff'       => action_staff(),
        '/permissions' => action_permissions(),
        '/settings'    => action_settings(),
        '/profile'     => action_profile(),
        default        => page_404(),
    };
} else {
    page_404('Unsupported HTTP method.');
}
