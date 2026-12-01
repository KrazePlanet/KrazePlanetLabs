<?php
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';
require_once __DIR__ . '/lib/pages_public.php';
require_once __DIR__ . '/lib/pages_patient.php';
require_once __DIR__ . '/lib/pages_clinician.php';
require_once __DIR__ . '/lib/pages_admin.php';

$path   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rel    = '/' . trim(substr($path, strlen(BASE)), '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$post   = ($method === 'POST');

match (true) {
    /* Public Hospital & Auth Routes */
    $rel === '/'                                         => page_home(),
    $rel === '/about'                                    => page_about(),
    $rel === '/departments'                              => page_departments(),
    $rel === '/doctors'                                  => page_doctors(),
    $rel === '/diagnostics' || $rel === '/health-packages' => page_diagnostics(),
    $rel === '/book-appointment'                         => $post ? action_book_public_appointment() : page_book_appointment(),
    $rel === '/contact'                                  => $post ? action_contact() : page_contact(),
    $rel === '/login'                                    => $post ? action_login() : page_login(),
    $rel === '/register'                                 => $post ? action_register() : page_register(),
    $rel === '/forgot-password'                          => $post ? action_forgot() : page_forgot(),
    $rel === '/logout' && $post                          => action_logout(),

    /* Patient Portal Routes */
    $rel === '/portal'                                   => portal_home(),
    $rel === '/portal/reports'                           => portal_reports(),
    $rel === '/portal/reports/view'                      => portal_report_view(),
    $rel === '/portal/reports/print'                     => portal_report_print(),
    $rel === '/portal/book-test'                         => $post ? action_book_test() : portal_book_test(),
    $rel === '/portal/appointments'                      => $post ? action_book_appointment() : portal_appointments(),
    $rel === '/portal/appointments/cancel' && $post      => action_cancel_appointment(),
    $rel === '/portal/history'                           => portal_history(),
    $rel === '/portal/prescriptions'                     => portal_prescriptions(),
    $rel === '/portal/documents'                         => portal_documents(),
    $rel === '/portal/documents/view'                    => portal_document_view(),
    $rel === '/portal/profile'                           => $post ? action_profile() : portal_profile(),
    $rel === '/portal/settings'                          => $post ? action_settings() : portal_settings(),

    /* Clinician Workspace Routes */
    $rel === '/portal/clinician'                         => clinician_home(),
    $rel === '/portal/clinician/patients'                => clinician_patients(),
    $rel === '/portal/clinician/patients/view'           => clinician_chart(),
    $rel === '/portal/clinician/patient-update' && $post => action_clinician_patient_update(),
    $rel === '/portal/clinician/consultations'           => clinician_consultations(),
    $rel === '/portal/clinician/diagnoses'               => $post ? action_clinician_diagnosis() : clinician_diagnoses(),
    $rel === '/portal/clinician/history' && $post        => action_clinician_history(),
    $rel === '/portal/clinician/documents' && $post      => action_clinician_document(),
    $rel === '/portal/clinician/appointments'            => $post ? action_clinician_appt_status() : clinician_appointments(),
    $rel === '/portal/clinician/labs'                    => $post ? action_clinician_labs() : clinician_labs(),
    $rel === '/portal/clinician/prescriptions'           => $post ? action_clinician_rx() : clinician_prescriptions(),
    $rel === '/portal/clinician/notes' && $post          => action_clinician_note(),

    /* Clinician JSON APIs */
    $rel === '/api/clinician/patients'                   => api_clinician_patients(),
    $rel === '/api/clinician/patient'                    => api_clinician_patient(),

    /* Administrative Interface Routes */
    $rel === '/portal/admin'                             => redirect('portal/admin/users'),
    $rel === '/portal/admin/users'                       => $post ? action_admin_user_role() : admin_users(),
    $rel === '/portal/admin/staff'                       => admin_staff(),
    $rel === '/portal/admin/clinicians'                  => $post ? action_admin_clinicians() : admin_clinicians(),
    $rel === '/portal/admin/patients'                    => $post ? action_admin_patients() : admin_patients(),
    $rel === '/portal/admin/departments'                 => $post ? action_admin_departments() : admin_departments(),
    $rel === '/portal/admin/permissions'                 => $post ? action_admin_auth_mode() : admin_permissions(),
    $rel === '/portal/admin/audit'                       => admin_audit(),

    default                                              => page_404(),
};
