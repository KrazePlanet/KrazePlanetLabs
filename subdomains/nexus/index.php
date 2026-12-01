<?php
declare(strict_types=1);

require __DIR__ . '/lib/bootstrap.php';
require __DIR__ . '/lib/layout.php';
require __DIR__ . '/lib/pages_portal.php';
require __DIR__ . '/lib/pages_lab.php';
require __DIR__ . '/lib/api.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path   = (BASE !== '' && str_starts_with($rawUri, BASE))
    ? substr($rawUri, strlen(BASE))
    : $rawUri;
$path   = '/' . trim((string)$path, '/');
if ($path === '//') {
    $path = '/';
}

/* ── CORS / JSON ERROR SAFETY FOR API ROUTES ──────────────── */
if (str_starts_with($path, '/api/')) {
    if ($method === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
    try {
        dispatch_api($method, $path);
    } catch (Throwable $e) {
        error_log('[Nexus API Error] ' . $e->getMessage());
        json_response(['error' => 'Internal server error', 'code' => 500], 500);
    }
    exit;
}

/* ── PORTAL UI ROUTES ─────────────────────────────────────── */
dispatch_ui($method, $path);

function dispatch_ui(string $method, string $path): void {
    if ($method === 'GET') {
        match ($path) {
            '/', '/dashboard' => page_dashboard(),
            '/login'          => page_login(),
            '/employees'      => page_employees(),
            '/departments'    => page_departments(),
            '/team'           => page_team(),
            '/leave'          => page_leave(),
            '/payroll'        => page_payroll(),
            '/reports'        => page_reports(),
            '/settings'       => page_settings(),
            '/profile'        => page_profile(),
            '/notifications'  => page_notifications(),
            '/challenges'     => page_challenges(),
            '/instructor'     => page_instructor(),
            default           => page_404(),
        };
        return;
    }

    if ($method === 'POST') {
        match ($path) {
            '/login'         => action_login(),
            '/logout'        => action_logout(),
            '/employees'     => action_employees(),
            '/departments'   => action_departments(),
            '/team'          => action_team(),
            '/leave'         => action_leave(),
            '/payroll'       => action_payroll(),
            '/settings'      => action_settings(),
            '/profile'       => action_profile(),
            '/notifications' => action_notifications(),
            '/challenges'    => action_challenges_submit(),
            '/instructor'    => action_instructor(),
            default          => page_404(),
        };
        return;
    }

    page_404('Unsupported HTTP method.');
}

function dispatch_api(string $method, string $path): void {
    // Parameterized ID routes
    if (preg_match('#^/api/admin/employees/(\d+)$#', $path, $m)) {
        $id = (int)$m[1];
        if ($method === 'PUT')    { api_admin_employee_update($id); return; }
        if ($method === 'DELETE') { api_admin_employee_delete($id); return; }
        json_response(['error' => 'Method not allowed', 'code' => 405], 405);
    }
    if (preg_match('#^/api/admin/departments/(\d+)$#', $path, $m)) {
        if ($method === 'PUT') { api_admin_department_update((int)$m[1]); return; }
        json_response(['error' => 'Method not allowed', 'code' => 405], 405);
    }
    if (preg_match('#^/api/admin/roles/(\d+)$#', $path, $m)) {
        if ($method === 'PUT') { api_admin_role_update((int)$m[1]); return; }
        json_response(['error' => 'Method not allowed', 'code' => 405], 405);
    }
    if (preg_match('#^/api/manager/team/(\d+)$#', $path, $m)) {
        if ($method === 'PUT') { api_manager_team_update((int)$m[1]); return; }
        json_response(['error' => 'Method not allowed', 'code' => 405], 405);
    }

    $key = $method . ' ' . $path;
    match ($key) {
        'GET /api/auth/session'              => api_auth_session(),
        'POST /api/auth/login'               => api_auth_login(),
        'POST /api/auth/logout'              => api_auth_logout(),

        'GET /api/admin/dashboard'           => api_admin_dashboard(),
        'GET /api/admin/employees'           => api_admin_employees_list(),
        'POST /api/admin/employees'          => api_admin_employees_create(),
        'GET /api/admin/departments'         => api_admin_departments_list(),
        'POST /api/admin/departments'        => api_admin_departments_create(),
        'GET /api/admin/payroll'             => api_admin_payroll_list(),
        'POST /api/admin/payroll/run'        => api_admin_payroll_run(),
        'GET /api/admin/settings'            => api_admin_settings_get(),
        'PUT /api/admin/settings'            => api_admin_settings_update(),

        'GET /api/manager/team'              => api_manager_team_list(),
        'GET /api/manager/leave'             => api_manager_leave_list(),
        'POST /api/manager/leave/approve'    => api_manager_leave_decision('approve'),
        'POST /api/manager/leave/reject'     => api_manager_leave_decision('reject'),
        'GET /api/manager/reports'           => api_manager_reports(),

        'GET /api/employee/profile'          => api_employee_profile_get(),
        'PUT /api/employee/profile'          => api_employee_profile_update(),
        'PUT /api/employee/password'         => api_employee_password_update(),
        'GET /api/employee/leave'            => api_employee_leave_list(),
        'POST /api/employee/leave'           => api_employee_leave_create(),
        'GET /api/employee/notifications'    => api_employee_notifications_list(),
        'POST /api/employee/notifications/read' => api_employee_notifications_read(),

        'GET /api/challenges'                => api_challenges_list(),
        'POST /api/challenges/submit'        => api_challenges_submit(),

        'GET /api/instructor/overview'       => api_instructor_overview(),
        'POST /api/instructor/mode'          => api_instructor_mode(),
        'POST /api/instructor/reset'         => api_instructor_reset(),

        default => json_response(['error' => 'API endpoint not found', 'path' => $path, 'code' => 404], 404),
    };
}
