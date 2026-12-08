<?php
function icon(string $n, int $s = 16): string {
    static $p = [
        'grid'       => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
        'clipboard'  => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h4"/>',
        'calendar'   => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'pill'       => '<path d="M10.5 20.5a4.95 4.95 0 0 1-7-7l6-6a4.95 4.95 0 0 1 7 7z"/><line x1="8.5" y1="8.5" x2="15.5" y2="15.5"/>',
        'flask'      => '<path d="M9 2h6M10 2v6.5L4.8 18a2 2 0 0 0 1.7 3h11a2 2 0 0 0 1.7-3L14 8.5V2"/><line x1="7" y1="15" x2="17" y2="15"/>',
        'scan'       => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><circle cx="12" cy="12" r="3.2"/>',
        'message'    => '<path d="M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.8-.9L3 21l1.9-5.7A8.5 8.5 0 0 1 12.5 3 8.38 8.38 0 0 1 21 11.5z"/>',
        'chart'      => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'receipt'    => '<path d="M5 2v20l2-1.5L9 22l2-1.5L13 22l2-1.5L17 22l2-1.5V2l-2 1.5L15 2l-2 1.5L11 2 9 3.5 7 2z"/><line x1="8" y1="8" x2="16" y2="8"/><line x1="8" y1="12" x2="16" y2="12"/>',
        'bank'       => '<line x1="3" y1="21" x2="21" y2="21"/><path d="M3 10h18M5 10v9M19 10v9M9 10v9M15 10v9M12 3L3 8h18z"/>',
        'plug'       => '<path d="M9 2v6M15 2v6M6 8h12v3a6 6 0 0 1-12 0z"/><path d="M12 17v5"/>',
        'team'       => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'lock'       => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'settings'   => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'history'    => '<path d="M3 3v5h5"/><path d="M3.05 13A9 9 0 1 0 6 5.3L3 8"/><path d="M12 7v5l4 2"/>',
        'user'       => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'logout'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'       => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'cross'      => '<path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6z"/>',
        'pulse'      => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'search'     => '<circle cx="11" cy="11" r="7"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'bell'       => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'help'       => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'shield'     => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'check'      => '<polyline points="20 6 9 17 4 12"/>',
        'clock'      => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'alert'      => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function flashes(): void {
    $fl = $_SESSION['mc_flash'] ?? [];
    unset($_SESSION['mc_flash']);
    foreach ($fl as [$t, $m]) {
        echo '<div class="flash flash-' . h($t) . '">' . h($m) . '</div>';
    }
}

/* Body classes advertise the permissions this staffer holds, so the CSS can
 * hide nav links they lack. This is cosmetic only — the server does not block
 * the routes themselves. */
function mc_body_class(?array $u): string {
    $c = ['mc-app'];
    if ($u) {
        if ((int)$u['is_admin'] === 1) $c[] = 'admin';
        foreach (staff_perms($u) as $k) $c[] = 'perm-' . $k;
    } else {
        $c[] = 'guest';
    }
    return implode(' ', $c);
}

function doc_head(string $title): void {
    $full = $title === '' ? 'MediCore — Clinical Console' : $title . ' · MediCore';
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="MediCore is the clinical console and practice-management platform for modern care teams — scheduling, charting, labs, imaging and revenue cycle in one place.">
  <title><?= h($full) ?></title>
  <link rel="stylesheet" href="<?= h(url('assets/styles.css?v=1.3.0')) ?>">
</head>
<?php
}

function layout_open(string $title, string $active = ''): void {
    $u = user();
    doc_head($title);
    ?>
<body class="<?= h(mc_body_class($u)) ?>">
<header class="mc-header">
  <a href="<?= url($u ? '' : 'login') ?>" class="mc-logo">
    <span class="mc-logo-mark"><?= icon('cross', 18) ?></span>
    <span>MediCore<small>Clinical Console</small></span>
  </a>

  <?php if ($u): ?>
  <form class="mc-search" action="<?= url('patients') ?>" method="GET" role="search">
    <?= icon('search', 16) ?>
    <input type="text" name="q" placeholder="Search patients, MRN, claims…" aria-label="Search" autocomplete="off">
  </form>
  <?php endif; ?>

  <div class="mc-header-right">
    <?php if ($u): ?>
      <a href="<?= url('messages') ?>" class="mc-icon-btn hide-sm" aria-label="Messages" title="Messages"><?= icon('bell', 18) ?><span class="mc-dot"></span></a>
      <a href="#" class="mc-icon-btn hide-sm" aria-label="Help" title="Help &amp; support"><?= icon('help', 18) ?></a>
      <a href="<?= url('profile') ?>" class="mc-whoami hide-sm">
        <span class="mc-whoami-avatar"><?= h(strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
        <span class="mc-whoami-text">
          <span class="mc-whoami-name"><?= h($u['name']) ?></span>
          <span class="mc-whoami-role"><?= is_admin($u) ? 'Administrator' : h($u['job_title']) ?></span>
        </span>
      </a>
      <form method="POST" action="<?= url('logout') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-o btn-sm"><?= icon('logout', 14) ?> <span class="hide-sm">Sign out</span></button>
      </form>
    <?php else: ?>
      <a href="<?= url('register') ?>" class="btn btn-o btn-sm">Create account</a>
      <a href="<?= url('login') ?>" class="btn btn-p btn-sm">Sign in</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($u): ?>
<button type="button" class="mc-menu-btn" data-toggle-rail="1" aria-label="Toggle navigation"><?= icon('menu', 18) ?></button>
<div class="mc-shell">
  <aside id="mc-rail" class="mc-rail" aria-label="Primary navigation">
    <div class="mc-rail-user">
      <div class="mc-rail-avatar"><?= h(strtoupper(mb_substr($u['name'], 0, 1))) ?></div>
      <div style="min-width:0">
        <div class="mc-rail-name"><?= h($u['name']) ?></div>
        <div class="mc-rail-sub"><?= is_admin($u) ? 'Administrator · all access' : h($u['job_title']) ?></div>
      </div>
    </div>
    <div class="mc-rail-scroll">
    <?php
      // key => [route, icon, label, permission-needed('' = always)]
      $groups = [
        'Clinical' => [
          ['',             'grid',      'Dashboard',     ''],
          ['patients',     'clipboard', 'Patients',      'patients'],
          ['appointments', 'calendar',  'Appointments',  'appointments'],
          ['prescriptions','pill',      'Prescriptions', 'prescriptions'],
          ['lab-results',  'flask',     'Lab results',   'lab_results'],
          ['imaging',      'scan',      'Imaging',       'imaging'],
        ],
        'Front office' => [
          ['messages', 'message', 'Messages', 'messages'],
          ['reports',  'chart',   'Reports',  'reports'],
        ],
        'Billing' => [
          ['billing',  'receipt', 'Billing & claims', 'billing'],
          ['payments', 'bank',    'Remittances',      'view_payments'],
        ],
        'Administration' => [
          ['integrations', 'plug',     'Integrations',      'manage_integrations'],
          ['staff',        'team',     'Staff',             'manage_staff'],
          ['permissions',  'lock',     'Permissions',       'edit_permissions'],
          ['settings',     'settings', 'Practice settings', 'manage_settings'],
          ['audit',        'history',  'Audit log',         'view_audit'],
        ],
        'Account' => [
          ['profile', 'user', 'My account', ''],
        ],
      ];
      foreach ($groups as $label => $items) {
          echo '<div class="mc-rail-group"><div class="mc-rail-label">' . h($label) . '</div>';
          foreach ($items as [$route, $ic, $lbl, $perm]) {
              $need = $perm !== '' ? ' need need-' . $perm : '';
              $on   = $active === ($route === '' ? 'home' : $route) ? ' on' : '';
              echo '<a href="' . url($route) . '" class="mc-rail-link' . $need . $on . '">' . icon($ic, 16) . ' <span>' . h($lbl) . '</span></a>';
          }
          echo '</div>';
      }
    ?>
    </div>
  </aside>
  <div class="mc-content">
    <main class="mc-main">
      <?php flashes(); ?>
<?php else: ?>
<main class="container" style="padding-top:28px;padding-bottom:48px">
  <?php flashes(); ?>
<?php endif;
}

function site_footer(): void {
    ?>
<footer class="mc-footer">
  <div class="mc-footer-inner">
    <div class="mc-footer-brand">
      <span class="mc-footer-mark"><?= icon('cross', 14) ?></span>
      <span>MediCore</span>
      <span class="mc-foot-badge"><?= icon('shield', 12) ?> HIPAA compliant</span>
    </div>
    <div class="mc-footer-links">
      <a href="#">Privacy</a>
      <a href="#">Terms</a>
      <a href="#">Security</a>
      <a href="#">Status</a>
      <a href="#">Support</a>
    </div>
    <div class="mc-footer-copy">© 2026 MediCore Medical Group, PC · All rights reserved</div>
  </div>
</footer>
<?php
}

function layout_close(): void {
    $u = user();
    if ($u): ?>
    </main>
    <?php site_footer(); ?>
  </div>
</div>
<?php else: ?>
  </main>
<?php site_footer(); endif; ?>
<script src="<?= h(url('assets/portal.js?v=1.2.0')) ?>"></script>
</body>
</html>
<?php
}

/* ── AUTH LAYOUT (split-screen, no app chrome) ───────────────── */
function auth_open(string $title): void {
    doc_head($title);
    ?>
<body class="mc-auth">
<div class="mc-auth-wrap">
  <aside class="mc-auth-brand">
    <a href="<?= url('login') ?>" class="mc-logo mc-logo-light">
      <span class="mc-logo-mark"><?= icon('cross', 18) ?></span>
      <span>MediCore<small>Clinical Console</small></span>
    </a>
    <div class="mc-auth-brand-body">
      <h2>One platform for your whole practice.</h2>
      <p>Charting, scheduling, labs, imaging and revenue cycle — unified, secure, and built for the way care teams actually work.</p>
      <ul class="mc-auth-feats">
        <li><span><?= icon('check', 14) ?></span> Unified patient chart &amp; scheduling</li>
        <li><span><?= icon('check', 14) ?></span> Integrated labs, imaging &amp; e-prescribing</li>
        <li><span><?= icon('check', 14) ?></span> Claims, remittances &amp; reporting in one place</li>
        <li><span><?= icon('check', 14) ?></span> Role-based access across your team</li>
      </ul>
    </div>
    <div class="mc-auth-brand-foot">
      <span class="mc-foot-badge light"><?= icon('shield', 12) ?> HIPAA compliant</span>
      <span>© 2026 MediCore Medical Group, PC</span>
    </div>
  </aside>
  <section class="mc-auth-panel">
    <div class="mc-auth-card">
      <?php flashes(); ?>
<?php
}

function auth_close(): void {
    ?>
    </div>
  </section>
</div>
<script src="<?= h(url('assets/portal.js?v=1.2.0')) ?>"></script>
</body>
</html>
<?php
}

function status_tag(string $s): string {
    return match ($s) {
        'paid', 'completed', 'active', 'connected', 'deposited', 'final' => '<span class="tag t-green">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'pending', 'in_transit', 'submitted', 'scheduled', 'preliminary', 'info' => '<span class="tag t-amber">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'denied', 'cancelled', 'suspended', 'discontinued' => '<span class="tag t-red">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'checked_in' => '<span class="tag t-blue">Checked in</span>',
        default => '<span class="tag t-grey">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
    };
}

function flag_tag(string $f): string {
    return match ($f) {
        'high', 'low' => '<span class="tag t-amber">' . h(ucfirst($f)) . '</span>',
        'critical'    => '<span class="tag t-red">Critical</span>',
        default       => '<span class="tag t-green">Normal</span>',
    };
}

function page_403(string $msg = 'You do not have permission to access this resource.'): void {
    http_response_code(403);
    layout_open('Access Denied');
    ?>
<div class="card pad" style="max-width:520px;margin:40px auto;text-align:center;padding:32px 24px">
  <div style="width:44px;height:44px;border-radius:8px;background:var(--mc-red-bg);color:var(--mc-red);border:1px solid var(--mc-red-bd);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
    <?= icon('lock', 20) ?>
  </div>
  <div class="mono small" style="color:var(--mc-red);font-weight:700;margin-bottom:6px">HTTP 403 · FORBIDDEN</div>
  <h1 style="font-size:1.22rem;margin-bottom:8px">Insufficient Permissions</h1>
  <p class="small muted" style="margin-bottom:18px"><?= h($msg) ?></p>
  <a href="<?= url('') ?>" class="btn btn-p btn-sm">Return to Dashboard</a>
</div>
<?php
    layout_close();
}

function page_404(string $msg = 'The requested page or endpoint could not be found.'): void {
    http_response_code(404);
    layout_open('Not Found');
    ?>
<div style="text-align:center;padding:56px 20px">
  <div class="mono small" style="color:var(--mc-teal);font-weight:700;margin-bottom:6px">404 · NOT FOUND</div>
  <h1 style="font-size:1.3rem;margin-bottom:8px">Page not found</h1>
  <p class="small muted"><?= h($msg) ?></p>
  <a href="<?= url() ?>" class="btn btn-p btn-sm" style="margin-top:16px">Return to Dashboard</a>
</div>
<?php
    layout_close();
}
