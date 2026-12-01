<?php
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/pages_public.php';
require_once __DIR__ . '/lib/pages_workspace.php';
require_once __DIR__ . '/lib/pages_admin.php';

$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rel    = '/' . trim(substr($path, strlen(BASE)), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$post   = ($method === 'POST');

match (true) {
    /* Public Website & Auth */
    $rel === '/'                         => page_home(),
    $rel === '/features'                 => page_features(),
    $rel === '/pricing'                  => page_pricing(),
    $rel === '/about'                    => page_about(),
    $rel === '/contact'                  => $post ? action_contact() : page_contact(),
    $rel === '/login'                    => $post ? action_login() : page_login(),
    $rel === '/register'                 => $post ? action_register() : page_register(),
    $rel === '/forgot-password'          => $post ? action_forgot() : page_forgot(),
    $rel === '/logout' && $post          => action_logout(),

    /* Company Workspace */
    $rel === '/app'                      => app_dashboard(),
    $rel === '/app/org/switch' && $post  => action_org_switch(),
    $rel === '/app/organization'         => app_organization(),
    $rel === '/app/directory'            => app_directory(),
    $rel === '/app/directory/profile'    => app_employee_profile(),
    $rel === '/app/projects'             => $post ? action_create_project() : app_projects(),
    $rel === '/app/projects/view'        => app_project_view(),
    $rel === '/app/projects/comment' && $post => action_project_comment(),
    $rel === '/app/tasks'                => $post ? action_tasks() : app_tasks(),
    $rel === '/app/tasks/view'           => app_task_view(),
    $rel === '/app/collaboration'        => app_collaboration(),
    $rel === '/app/documents'            => $post ? action_create_document() : app_documents(),
    $rel === '/app/documents/view'       => app_document_view(),
    $rel === '/app/activity'             => app_activity(),
    $rel === '/app/analytics'            => app_analytics(),
    $rel === '/app/notifications'        => $post ? action_notifications() : app_notifications(),

    /* Workspace JSON APIs */
    $rel === '/api/projects'             => api_projects(),
    $rel === '/api/project'              => api_project(),
    $rel === '/api/documents'            => api_documents(),

    /* Organization Administration */
    $rel === '/app/admin'                => redirect('app/admin/employees'),
    $rel === '/app/admin/employees'      => $post ? action_admin_employees() : admin_employees(),
    $rel === '/app/admin/departments'    => $post ? action_admin_departments() : admin_departments(),
    $rel === '/app/admin/roles'          => $post ? action_admin_roles() : admin_roles(),
    $rel === '/app/admin/permissions'    => $post ? action_admin_permissions() : admin_permissions(),
    $rel === '/app/admin/settings'       => $post ? action_admin_settings() : admin_settings(),
    $rel === '/app/admin/audit'          => admin_audit(),

    default                              => page_404(),
};
