<?php
function icon(string $n, int $s = 16): string {
    static $p = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'users'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-5-6.7"/>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="1"/><path d="M9 22v-4h6v4M8 6h2M14 6h2M8 10h2M14 10h2M8 14h2M14 14h2"/>',
        'team'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'dollar'   => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'chart'    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'bell'     => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'flag'     => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'     => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function flashes(): void {
    $fl = $_SESSION['nx_flash'] ?? [];
    unset($_SESSION['nx_flash']);
    foreach ($fl as [$t, $m]) {
        echo '<div class="flash flash-' . h($t) . '">' . h($m) . '</div>';
    }
}

function layout_open(string $title, string $active = ''): void {
    $u = user();
    $mode = lab_mode();
    $full = $title === '' ? 'Nexus Corporate Management Portal' : $title . ' | Nexus Corporate';

    $nav = [];
    if ($u) {
        if ($u['role'] === 'instructor') {
            $nav = [
                'instructor' => ['shield', 'Instructor Console'],
                'challenges' => ['flag',   'Student Challenges'],
            ];
        } else {
            $nav[''] = ['home', 'Dashboard'];
            if ($u['role'] === 'admin') {
                $nav['employees']   = ['users',    'Employees'];
                $nav['departments'] = ['building', 'Departments'];
                $nav['payroll']     = ['dollar',   'Payroll'];
                $nav['settings']    = ['settings', 'Admin & Roles'];
            } else {
                $nav['departments'] = ['building', 'Departments'];
            }
            if (in_array($u['role'], ['admin', 'manager'], true)) {
                $nav['team']    = ['team',  'Team Management'];
                $nav['reports'] = ['chart', 'Reports'];
            }
            $nav['leave']         = ['calendar', 'Leave Requests'];
            $nav['notifications'] = ['bell',     'Notifications'];
            $nav['profile']       = ['user',     'My Profile'];
            $nav['challenges']    = ['flag',     'RBAC Challenges'];
        }
    }
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($full) ?></title>
  <link rel="stylesheet" href="<?= h(url('assets/styles.css?v=1.0.0')) ?>">
</head>
<body>
<div class="nx-labbar">
  <span>Educational Security Lab — Intentionally Vulnerable Environment for Local RBAC Training</span>
  <span class="nx-mode-pill <?= $mode === 'secure' ? 'nx-mode-sec' : 'nx-mode-vuln' ?>">
    <?= $mode === 'secure' ? 'Mode B: Secure Lab' : 'Mode A: Vulnerable Lab' ?>
  </span>
</div>

<header class="nx-header">
  <div style="display:flex;align-items:center;gap:12px">
    <?php if ($u): ?>
      <button type="button" class="nx-menu-btn" data-toggle-rail="1" aria-label="Toggle Menu"><?= icon('menu', 18) ?></button>
    <?php endif; ?>
    <a href="<?= url($u ? ($u['role'] === 'instructor' ? 'instructor' : '') : 'login') ?>" class="nx-logo">
      <span class="nx-logo-mark">NX</span>
      <span>Nexus Corporate<small>People &amp; Operations Portal</small></span>
    </a>
  </div>

  <div style="display:flex;align-items:center;gap:10px">
    <?php if ($u): ?>
      <span class="tag t-indigo hide-sm"><?= h($u['name']) ?> · <?= h(strtoupper($u['role'])) ?></span>
      <form method="POST" action="<?= url('logout') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-o btn-sm"><?= icon('logout', 14) ?> Sign out</button>
      </form>
    <?php else: ?>
      <a href="<?= url('challenges') ?>" class="btn btn-o btn-sm">Challenges</a>
      <a href="<?= url('login') ?>" class="btn btn-p btn-sm">Sign In</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($u): ?>
<div class="nx-shell">
  <aside id="nx-rail" class="nx-rail" aria-label="Sidebar Navigation">
    <div class="nx-rail-user">
      <div style="font-weight:700;font-size:0.9rem"><?= h($u['name']) ?></div>
      <div class="small muted"><?= h($u['job_title']) ?></div>
      <div class="small mono" style="color:var(--nx-accent);margin-top:2px"><?= h($u['employee_code']) ?> · <?= h($u['department_name'] ?: 'Corporate') ?></div>
    </div>
    <div class="nx-rail-group">
      <div class="nx-rail-label">Workspace</div>
      <?php foreach ($nav as $p => [$ic, $lbl]): ?>
        <a href="<?= url($p) ?>" class="nx-rail-link <?= $active === $p ? 'on' : '' ?>"><?= icon($ic, 15) ?> <span><?= h($lbl) ?></span></a>
      <?php endforeach; ?>
    </div>
  </aside>
  <main class="nx-main">
    <?php flashes(); ?>
<?php else: ?>
<main class="container" style="padding-top:28px;padding-bottom:48px">
  <?php flashes(); ?>
<?php endif;
}

function layout_close(): void {
    $u = user();
    ?>
  </main>
<?php if ($u): ?>
</div>
<?php endif; ?>
<script src="<?= h(url('assets/app.js?v=1.0.0')) ?>"></script>
</body>
</html>
<?php
}

function status_tag(string $s): string {
    return match ($s) {
        'approved', 'processed', 'active', 'allowed' => '<span class="tag t-green">' . h(ucfirst($s)) . '</span>',
        'pending', 'info'                            => '<span class="tag t-amber">' . h(ucfirst($s)) . '</span>',
        'rejected', 'inactive', 'denied'             => '<span class="tag t-red">' . h(ucfirst($s)) . '</span>',
        default                                      => '<span class="tag t-grey">' . h(ucfirst($s)) . '</span>',
    };
}

function page_403(string $msg = 'You do not have permission to access this resource.'): void {
    http_response_code(403);
    layout_open('Access Denied');
    $u = user();
    ?>
<div class="card pad" style="max-width:520px;margin:40px auto;text-align:center;padding:32px 24px">
  <div style="width:44px;height:44px;border-radius:6px;background:var(--nx-red-bg);color:var(--nx-red);border:1px solid var(--nx-red-bd);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
    <?= icon('lock', 20) ?>
  </div>
  <div class="mono small" style="color:var(--nx-red);font-weight:700;margin-bottom:6px">HTTP 403 · FORBIDDEN</div>
  <h1 style="font-size:1.22rem;margin-bottom:8px">Insufficient Role Privileges</h1>
  <p class="small muted" style="margin-bottom:18px"><?= h($msg) ?></p>
  <a href="<?= url($u && $u['role'] === 'instructor' ? 'instructor' : '') ?>" class="btn btn-p btn-sm">Return to Dashboard</a>
</div>
<?php
    layout_close();
}

function page_404(string $msg = 'The requested page or endpoint could not be found.'): void {
    http_response_code(404);
    layout_open('Not Found');
    ?>
<div style="text-align:center;padding:56px 20px">
  <div class="mono small" style="color:var(--nx-accent);font-weight:700;margin-bottom:6px">404 · NOT FOUND</div>
  <h1 style="font-size:1.3rem;margin-bottom:8px">Page not found</h1>
  <p class="small muted"><?= h($msg) ?></p>
  <a href="<?= url() ?>" class="btn btn-p btn-sm" style="margin-top:16px">Return Home</a>
</div>
<?php
    layout_close();
}
