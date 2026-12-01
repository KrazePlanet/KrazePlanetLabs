<?php
function icon(string $n, int $s = 16): string {
    static $p = [
        'flask'     => '<path d="M9 3h6M10 3v6l-5.5 9.5A2 2 0 0 0 6.2 21.5h11.6a2 2 0 0 0 1.7-3L14 9V3"/><path d="M7.5 15h9"/>',
        'calendar'  => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'home'      => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'file'      => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'folder'    => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'pill'      => '<path d="M10.5 20.5 19 12a4.95 4.95 0 1 0-7-7L3.5 13.5a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h6"/>',
        'download'  => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'phone'     => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'pin'       => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12z"/><circle cx="12" cy="10" r="2.5"/>',
        'heart'     => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21.2l8.8-8.8a5.5 5.5 0 0 0 0-7.8z"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'steth'     => '<path d="M6 3v6a6 6 0 0 0 12 0V3"/><path d="M12 15v2a4 4 0 0 0 8 0v-2"/><circle cx="20" cy="13" r="2"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
        'users'     => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-5-6.7"/>',
        'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'check'     => '<path d="M20 6L9 17l-5-5"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'bone'      => '<path d="M17 10c.7-.7 1.7-.7 2.6-.2a2 2 0 1 0 .6-3.4A2 2 0 1 0 16.8 7L7 16.8a2 2 0 1 0-3.4.6 2 2 0 1 0 .2 2.6c.5.9.5 1.9-.2 2.6"/>',
        'activity'  => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'print'     => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
        'list'      => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'alert'     => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'building'  => '<rect x="4" y="2" width="16" height="20" rx="1"/><path d="M9 22v-4h6v4M8 6h2M14 6h2M8 10h2M14 10h2M8 14h2M14 14h2"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'layers'    => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 12 12 17 22 12"/><polyline points="2 17 12 22 22 17"/>',
        'sliders'   => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'menu'      => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'external'  => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function logo(): string {
    return '<a href="' . url() . '" class="mc-logo"><span class="mc-logo-mark"><svg viewBox="0 0 24 24" width="16" height="16"><path fill="#fff" d="M9.5 4h5v5.5H20v5h-5.5V20h-5v-5.5H4v-5h5.5z"/></svg></span><span>MediCore<small>Health Systems</small></span></a>';
}

const FAVICON = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='4' fill='%230B6E6E'/%3E%3Cpath fill='%23fff' d='M10 5h4v5h5v4h-5v5h-4v-5H5v-4h5z'/%3E%3C/svg%3E";

function page_head(string $title, string $bodyClass = ''): void {
    $full = $title === '' ? HOSPITAL . ' — Outpatient Care & Clinical Portal' : $title . ' | ' . HOSPITAL;
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($full) ?></title>
  <link rel="icon" href="<?= FAVICON ?>">
  <link rel="stylesheet" href="<?= h(url('assets/styles.css?v=4.0.0')) ?>">
</head>
<body<?= $bodyClass !== '' ? ' class="' . h($bodyClass) . '"' : '' ?>>
<?php
}

function flashes(bool $inContainer = true): void {
    $fl = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    if (!$fl) return;
    if ($inContainer) echo '<div class="container flashes">';
    foreach ($fl as [$t, $m]) {
        echo '<div class="flash flash-' . h($t) . '"><span>' . h($m) . '</span></div>';
    }
    if ($inContainer) echo '</div>';
}

function page_open(string $title = '', ?string $active = null): void {
    page_head($title);
    $u = user();
    $nav = [
        ''                 => 'Home',
        'about'            => 'About',
        'departments'      => 'Departments',
        'doctors'          => 'Find a Doctor',
        'diagnostics'      => 'Diagnostics',
        'book-appointment' => 'Appointments',
        'contact'          => 'Contact',
    ];
    $portalHome = $u ? match ($u['role']) {
        'doctor' => 'portal/clinician',
        'admin'  => 'portal/admin/users',
        default  => 'portal',
    } : 'login';
    ?>
<div class="mc-topbar">
  <div class="container">
    <span><?= icon('clock', 13) ?> Outpatient Hours: Mon – Sat, 8:00 AM – 8:00 PM</span>
    <span class="hide-sm"><?= icon('mail', 13) ?> care@medicore.example</span>
    <span class="mc-em"><?= icon('phone', 13) ?> Care Desk: +91 (022) 5550-0140</span>
  </div>
</div>

<header class="mc-header">
  <div class="container">
    <?= logo() ?>
    <nav class="mc-nav" aria-label="Primary">
      <?php foreach ($nav as $p => $l):
        $isActive = ($active === $p) || ($p === 'diagnostics' && $active === 'health-packages');
      ?>
      <a href="<?= url($p) ?>" class="<?= $isActive ? 'on' : '' ?>"><?= h($l) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="mc-hdr-right">
      <?php if ($u): ?>
        <a href="<?= url($portalHome) ?>" class="btn btn-p btn-sm"><?= icon('user', 14) ?> Open Portal</a>
      <?php else: ?>
        <a href="<?= url('register') ?>" class="btn btn-o btn-sm">Register</a>
        <a href="<?= url('login') ?>" class="btn btn-p btn-sm"><?= icon('user', 14) ?> Patient Login</a>
      <?php endif; ?>
      <button type="button" class="mc-menu-btn" data-toggle-nav="mc-mobile-nav" aria-label="Toggle navigation">
        <?= icon('menu', 18) ?>
      </button>
    </div>
  </div>
  <nav id="mc-mobile-nav" class="mc-mobile-nav" aria-label="Mobile Navigation">
    <?php foreach ($nav as $p => $l):
      $isActive = ($active === $p) || ($p === 'diagnostics' && $active === 'health-packages');
    ?>
    <a href="<?= url($p) ?>" class="<?= $isActive ? 'on' : '' ?>"><?= h($l) ?></a>
    <?php endforeach; ?>
    <div class="mc-mobile-actions">
      <?php if ($u): ?>
        <a href="<?= url($portalHome) ?>" class="btn btn-p btn-sm btn-block">Open Portal</a>
      <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-p btn-sm">Patient Login</a>
        <a href="<?= url('register') ?>" class="btn btn-o btn-sm">Register</a>
      <?php endif; ?>
    </div>
  </nav>
</header>

<main>
<?php
    flashes();
}

function page_close(): void {
    ?>
</main>
<footer class="mc-footer">
  <div class="container">
    <div class="cols">
      <div>
        <?= logo() ?>
        <p style="margin-top:10px;max-width:340px;line-height:1.6">
          MediCore Health Systems provides integrated outpatient consultations, pathology diagnostics, electronic health records, and coordinated patient care.
        </p>
      </div>
      <div>
        <h4>Hospital &amp; Care</h4>
        <a href="<?= url('about') ?>">About the Hospital</a>
        <a href="<?= url('departments') ?>">Medical Departments</a>
        <a href="<?= url('doctors') ?>">Find a Doctor</a>
        <a href="<?= url('diagnostics') ?>">Diagnostics &amp; Lab</a>
      </div>
      <div>
        <h4>Patient Services</h4>
        <a href="<?= url('book-appointment') ?>">Book an Appointment</a>
        <a href="<?= url('login') ?>">Patient Portal Login</a>
        <a href="<?= url('register') ?>">Patient Registration</a>
        <a href="<?= url('login?staff=1') ?>">Clinician &amp; Staff Portal</a>
      </div>
      <div>
        <h4>Main Campus</h4>
        <p style="margin-bottom:8px;color:#CBD5E1">Plot 14, Sector 8 Health Park<br>Andheri East, Mumbai 400069</p>
        <p style="color:#94A3B8">Appointment Desk: +91 (022) 5550-0140<br>care@medicore.example</p>
        <a href="<?= url('contact') ?>" style="margin-top:6px">Campus Directory &amp; Support →</a>
      </div>
    </div>
    <div class="base">
      <span>© <?= date('Y') ?> MediCore Health Systems. All rights reserved.</span>
      <span>Outpatient Care · Diagnostic Medicine · Electronic Health Records</span>
    </div>
  </div>
</footer>
<script src="<?= h(url('assets/portal.js?v=4.0.0')) ?>" data-base="<?= h(BASE) ?>"></script>
</body>
</html>
<?php
}

function portal_open(string $title, string $active): void {
    page_head($title, 'mc-app-body');
    $u = user();

    $workspaceLabel = match ($u['role']) {
        'doctor' => 'Clinician EHR Workspace',
        'admin'  => 'Staff Administration',
        default  => 'Patient Care Portal',
    };

    $patientMenu = [
        'portal'               => ['home',      'Dashboard'],
        'portal/appointments'  => ['calendar',  'Appointments'],
        'portal/reports'       => ['file',      'Laboratory Reports'],
        'portal/book-test'     => ['flask',     'Book Lab Test'],
        'portal/history'       => ['clipboard', 'Medical History'],
        'portal/prescriptions' => ['pill',      'Prescriptions'],
        'portal/documents'     => ['folder',    'Medical Documents'],
        'portal/profile'       => ['user',      'Personal Information'],
        'portal/settings'      => ['settings',  'Account Settings'],
    ];

    $clinicianMenu = [
        'portal/clinician'               => ['activity',  'Clinical Dashboard'],
        'portal/clinician/patients'      => ['users',     'Patient Directory'],
        'portal/clinician/appointments'  => ['calendar',  'Appointments'],
        'portal/clinician/consultations' => ['clipboard', 'Consultation Notes'],
        'portal/clinician/diagnoses'     => ['heart',     'Diagnoses Registry'],
        'portal/clinician/labs'          => ['flask',     'Laboratory Results'],
        'portal/clinician/prescriptions' => ['pill',      'Prescriptions'],
        'portal/profile'                 => ['user',      'Clinician Profile'],
        'portal/settings'                => ['settings',  'Account Settings'],
    ];

    $adminMenu = [
        'portal/admin/staff'       => ['steth',    'Staff Directory'],
        'portal/admin/clinicians'  => ['activity', 'Clinician Accounts'],
        'portal/admin/patients'    => ['user',     'Patient Accounts'],
        'portal/admin/departments' => ['building', 'Departments'],
        'portal/admin/users'       => ['users',    'Role Management'],
        'portal/admin/permissions' => ['lock',     'Permission Management'],
        'portal/admin/audit'       => ['list',     'Audit History'],
    ];
    ?>
<header class="mc-app-bar">
  <div class="mc-app-bar-left">
    <button type="button" class="mc-menu-btn" data-toggle-sidebar="1" aria-label="Toggle workspace menu">
      <?= icon('menu', 17) ?>
    </button>
    <?= logo() ?>
    <div class="mc-app-context">
      <span><?= h($workspaceLabel) ?></span>
      <?php if ($u['role'] === 'doctor' && !empty($u['department'])): ?>
        <span>·</span>
        <span><?= h($u['department']) ?></span>
      <?php endif; ?>
    </div>
  </div>
  <div class="mc-app-bar-right">
    <a href="<?= url() ?>" class="btn btn-o btn-sm hide-sm"><?= icon('external', 13) ?> Hospital Website</a>
    <span class="mc-app-user-chip">
      <?= icon('user', 14) ?>
      <strong><?= h($u['name']) ?></strong>
      <span class="muted">· <?= h($u['role'] === 'doctor' ? 'Clinician' : ucfirst($u['role'])) ?></span>
    </span>
  </div>
</header>

<div class="mc-app-shell">
  <aside id="mc-app-rail" class="mc-app-rail" aria-label="Workspace Navigation">
    <div class="mc-side-user">
      <div class="mc-side-name"><?= h($u['name']) ?></div>
      <div class="mc-side-meta">
        <?php if ($u['role'] === 'doctor'): ?>
          Clinician · <?= h($u['department'] ?: 'Medical Staff') ?>
        <?php elseif ($u['role'] === 'admin'): ?>
          Administrator · <?= h($u['department'] ?: 'Governance') ?>
        <?php else: ?>
          MRN <span class="mono"><?= mrn((int)$u['id']) ?></span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($u['role'] === 'patient'): ?>
      <div class="mc-side-group">
        <div class="mc-side-label">Patient Portal</div>
        <?php foreach ($patientMenu as $p => [$ic, $l]): ?>
          <a href="<?= url($p) ?>" class="mc-side-link <?= $active === $p ? 'on' : '' ?>"><?= icon($ic, 15) ?> <span><?= h($l) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php elseif ($u['role'] === 'doctor'): ?>
      <div class="mc-side-group">
        <div class="mc-side-label">Clinician EHR</div>
        <?php foreach ($clinicianMenu as $p => [$ic, $l]): ?>
          <a href="<?= url($p) ?>" class="mc-side-link <?= $active === $p ? 'on' : '' ?>"><?= icon($ic, 15) ?> <span><?= h($l) ?></span></a>
        <?php endforeach; ?>
      </div>
    <?php elseif ($u['role'] === 'admin'): ?>
      <div class="mc-side-group">
        <div class="mc-side-label">Staff Administration</div>
        <?php foreach ($adminMenu as $p => [$ic, $l]): ?>
          <a href="<?= url($p) ?>" class="mc-side-link <?= $active === $p ? 'on' : '' ?>"><?= icon($ic, 15) ?> <span><?= h($l) ?></span></a>
        <?php endforeach; ?>
      </div>
      <div class="mc-side-group" style="border-top:1px solid var(--mc-border)">
        <div class="mc-side-label">Clinical Access</div>
        <a href="<?= url('portal/clinician') ?>" class="mc-side-link <?= str_starts_with($active, 'portal/clinician') ? 'on' : '' ?>"><?= icon('steth', 15) ?> <span>Clinician Workspace</span></a>
      </div>
    <?php endif; ?>

    <div class="mc-side-foot">
      <a href="<?= url() ?>" class="mc-side-link" style="margin-bottom:4px"><?= icon('home', 15) ?> <span>Public Website</span></a>
      <form method="POST" action="<?= url('logout') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button type="submit" class="mc-side-logout"><?= icon('logout', 15) ?> <span>Sign out</span></button>
      </form>
    </div>
  </aside>

  <main class="mc-app-main">
    <?php flashes(false); ?>
<?php
}

function portal_close(): void {
    ?>
  </main>
</div>
<script src="<?= h(url('assets/portal.js?v=4.0.0')) ?>" data-base="<?= h(BASE) ?>"></script>
</body>
</html>
<?php
}

function status_tag(string $s): string {
    return match ($s) {
        'reviewed', 'completed', 'active', 'allowed', 'resolved', 'confirmed' => '<span class="tag t-green">' . h(ucfirst($s)) . '</span>',
        'ready', 'scheduled', 'managed'                                       => '<span class="tag t-teal">' . h(ucfirst($s)) . '</span>',
        'processing', 'info', 'pending', 'open'                               => '<span class="tag t-amber">' . h(ucfirst($s)) . '</span>',
        'denied', 'discontinued', 'inactive', 'severe'                        => '<span class="tag t-red">' . h(ucfirst($s)) . '</span>',
        'cancelled', 'mild'                                                   => '<span class="tag t-grey">' . h(ucfirst($s)) . '</span>',
        default                                                               => '<span class="tag t-grey">' . h(ucfirst($s)) . '</span>',
    };
}

function result_table(array $detail): string {
    $o = '<table class="tbl"><thead><tr><th>Investigation</th><th>Result</th><th>Unit</th><th class="hide-sm">Reference Range</th></tr></thead><tbody>';
    foreach ($detail['rows'] ?? [] as [$n, $v, $u, $r, $f]) {
        $o .= '<tr><td>' . h($n) . '</td><td class="mono res-' . h($f) . '">' . h($v) . ($f ? ' ' . h($f) : '') . '</td><td class="muted">' . h($u) . '</td><td class="muted mono hide-sm">' . h($r) . '</td></tr>';
    }
    return $o . '</tbody></table>';
}

function render_calendar(array $appointments, int $month, int $year): string {
    $firstTs = mktime(0, 0, 0, $month, 1, $year);
    $daysInMonth = (int)date('t', $firstTs);
    $startDow = (int)date('N', $firstTs);
    $byDate = [];
    foreach ($appointments as $a) {
        $byDate[$a['appointment_date']][] = $a;
    }

    $prevTs = strtotime('-1 month', $firstTs);
    $nextTs = strtotime('+1 month', $firstTs);

    $out = '<div class="card" style="overflow:hidden">';
    $out .= '<div class="card-hdr"><h3>' . date('F Y', $firstTs) . '</h3><div style="display:flex;gap:6px">';
    $out .= '<a class="btn btn-o btn-sm" href="?cal=' . date('Y-m', $prevTs) . '">Prev</a>';
    $out .= '<a class="btn btn-o btn-sm" href="?cal=' . date('Y-m') . '">Today</a>';
    $out .= '<a class="btn btn-o btn-sm" href="?cal=' . date('Y-m', $nextTs) . '">Next</a>';
    $out .= '</div></div>';

    $out .= '<div class="mc-cal-grid">';
    foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $d) {
        $out .= '<div class="mc-cal-head">' . $d . '</div>';
    }

    for ($i = 1; $i < $startDow; $i++) {
        $out .= '<div class="mc-cal-cell other"></div>';
    }
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $dateStr = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $isToday = ($dateStr === date('Y-m-d'));
        $out .= '<div class="mc-cal-cell">';
        $out .= '<span class="mc-cal-day" style="' . ($isToday ? 'background:var(--mc-teal);color:#fff;padding:1px 6px;border-radius:3px' : '') . '">' . $day . '</span>';
        foreach ($byDate[$dateStr] ?? [] as $ev) {
            $label = $ev['appointment_time'] . ' · ' . ($ev['patient'] ?? $ev['doctor'] ?? $ev['reason']);
            $out .= '<span class="mc-cal-pill" title="' . h($label . ' (' . $ev['status'] . ')') . '">' . h($label) . '</span>';
        }
        $out .= '</div>';
    }
    $totalCells = ($startDow - 1) + $daysInMonth;
    $rem = (7 - ($totalCells % 7)) % 7;
    for ($i = 0; $i < $rem; $i++) {
        $out .= '<div class="mc-cal-cell other"></div>';
    }
    $out .= '</div></div>';
    return $out;
}

function page_403(string $msg = 'You do not have permission to access this resource.'): void {
    http_response_code(403);
    page_open('Access Denied');
    $u = user();
    $home = $u ? ($u['role'] === 'doctor' ? 'portal/clinician' : ($u['role'] === 'admin' ? 'portal/admin/users' : 'portal')) : '';
    ?>
<div class="container" style="max-width:520px;padding:60px 20px">
  <div class="card pad" style="text-align:center;padding:32px 24px">
    <div style="width:44px;height:44px;border-radius:var(--mc-radius);background:var(--mc-red-bg);color:var(--mc-red);border:1px solid var(--mc-red-bd);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px">
      <?= icon('lock', 20) ?>
    </div>
    <div class="mono small" style="color:var(--mc-red);font-weight:700;margin-bottom:6px">HTTP 403 · ACCESS RESTRICTED</div>
    <h1 style="font-size:1.25rem;margin-bottom:8px">Authorization Required</h1>
    <p class="muted small" style="margin-bottom:20px"><?= h($msg) ?></p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
      <a href="<?= url($home) ?>" class="btn btn-p btn-sm">Return to Workspace</a>
      <a href="<?= url() ?>" class="btn btn-o btn-sm">Hospital Home</a>
    </div>
  </div>
</div>
<?php
    page_close();
}

function page_404(string $msg = 'The requested record or page could not be found.'): void {
    http_response_code(404);
    page_open('Not Found');
    $u = user();
    ?>
<div class="container" style="text-align:center;padding:64px 20px">
  <div class="mono small" style="font-weight:700;color:var(--mc-teal);margin-bottom:6px">404 · NOT FOUND</div>
  <h1 style="font-size:1.35rem;margin-bottom:8px">Page not found</h1>
  <p class="muted small"><?= h($msg) ?></p>
  <a href="<?= url($u ? 'portal' : '') ?>" class="btn btn-p btn-sm" style="margin-top:18px">Return to <?= $u ? 'Portal' : 'Home' ?></a>
</div>
<?php
    page_close();
}
