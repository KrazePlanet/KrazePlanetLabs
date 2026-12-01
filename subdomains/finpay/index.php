<?php
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/pages_public.php';
require_once __DIR__ . '/lib/pages_banking.php';
require_once __DIR__ . '/lib/pages_admin.php';

$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rel    = '/' . trim(substr($path, strlen(BASE)), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$post   = ($method === 'POST');

match (true) {
    /* Public Banking Website & Auth Routes */
    $rel === '/'                         => page_home(),
    $rel === '/personal-banking'         => page_personal_banking(),
    $rel === '/accounts-info'            => page_accounts_info(),
    $rel === '/cards-payments'           => page_cards_payments(),
    $rel === '/help' || $rel === '/support' => $post ? action_help() : page_help(),
    $rel === '/login'                    => $post ? action_login() : page_login(),
    $rel === '/register'                 => $post ? action_register() : page_register(),
    $rel === '/forgot-password'          => $post ? action_forgot() : page_forgot(),
    $rel === '/logout' && $post          => action_logout(),

    /* Customer Banking Portal Routes */
    $rel === '/app'                      => app_dashboard(),
    $rel === '/app/accounts'             => $post ? action_open_account() : app_accounts(),
    $rel === '/app/accounts/view'        => app_account_view(),
    $rel === '/app/payments'             => $post ? action_payment() : app_payments(),
    $rel === '/app/history'              => app_history(),
    $rel === '/app/transactions/view'    => app_transaction_view(),
    $rel === '/app/statements'           => app_statements(),
    $rel === '/app/statements/view'      => app_statement_view(),
    $rel === '/app/statements/download'  => app_statement_download(),
    $rel === '/app/cards'                => $post ? action_card() : app_cards(),
    $rel === '/app/analytics'            => app_analytics(),
    $rel === '/app/beneficiaries'        => $post ? action_beneficiaries() : app_beneficiaries(),
    $rel === '/app/profile'              => $post ? action_profile() : app_profile(),
    $rel === '/app/notifications'        => $post ? action_notifications() : app_notifications(),
    $rel === '/app/settings'             => $post ? action_settings() : app_settings(),

    /* Banking JSON APIs */
    $rel === '/api/transactions'         => api_transactions(),
    $rel === '/api/statement'            => api_statement(),

    /* Internal Admin Operations */
    $rel === '/admin'                    => $post ? action_admin_mode() : admin_home(),

    default                              => page_404(),
};
