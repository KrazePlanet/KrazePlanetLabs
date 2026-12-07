<?php
function icon(string $n, int $s = 16): string {
    static $p = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'cart'     => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'box'      => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7L12 12l8.7-5M12 22V12"/>',
        'users'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-5-6.7"/>',
        'tag'      => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'chart'    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'bank'     => '<line x1="3" y1="21" x2="21" y2="21"/><path d="M3 10h18M5 10v9M19 10v9M9 10v9M15 10v9M12 3L3 8h18z"/>',
        'card'     => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
        'plug'     => '<path d="M9 2v6M15 2v6M6 8h12v3a6 6 0 0 1-12 0z"/><path d="M12 17v5"/>',
        'team'     => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'     => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'store'    => '<path d="M3 9l1.5-5h15L21 9M4 9v11h16V9M3 9h18"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function flashes(): void {
    $fl = $_SESSION['vd_flash'] ?? [];
    unset($_SESSION['vd_flash']);
    foreach ($fl as [$t, $m]) {
        echo '<div class="flash flash-' . h($t) . '">' . h($m) . '</div>';
    }
}

/* Body classes advertise the permissions this staffer holds, so the CSS can
 * hide nav links they lack. This is cosmetic only — the server does not block
 * the routes themselves. */
function vd_body_class(?array $u): string {
    $c = ['vd-app'];
    if ($u) {
        if ((int)$u['is_owner'] === 1) $c[] = 'owner';
        foreach (staff_perms($u) as $k) $c[] = 'perm-' . $k;
    } else {
        $c[] = 'guest';
    }
    return implode(' ', $c);
}

function layout_open(string $title, string $active = ''): void {
    $u = user();
    $full = $title === '' ? 'Vendly — Store Admin' : $title . ' | Vendly';
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($full) ?></title>
  <link rel="stylesheet" href="<?= h(url('assets/styles.css?v=1.0.0')) ?>">
</head>
<body class="<?= h(vd_body_class($u)) ?>">
<header class="nx-header">
  <div style="display:flex;align-items:center;gap:12px">
    <?php if ($u): ?>
      <button type="button" class="nx-menu-btn" data-toggle-rail="1" aria-label="Toggle Menu"><?= icon('menu', 18) ?></button>
    <?php endif; ?>
    <a href="<?= url($u ? '' : 'login') ?>" class="nx-logo">
      <span class="nx-logo-mark">V</span>
      <span>Vendly<small>Store Admin</small></span>
    </a>
  </div>

  <div style="display:flex;align-items:center;gap:10px">
    <?php if ($u): ?>
      <a href="<?= url('profile') ?>" class="tag <?= is_owner($u) ? 't-green' : 't-grey' ?> hide-sm"><?= h($u['name']) ?> · <?= is_owner($u) ? 'OWNER' : 'STAFF' ?></a>
      <form method="POST" action="<?= url('logout') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-o btn-sm"><?= icon('logout', 14) ?> Sign out</button>
      </form>
    <?php else: ?>
      <a href="<?= url('register') ?>" class="btn btn-o btn-sm">Create staff account</a>
      <a href="<?= url('login') ?>" class="btn btn-p btn-sm">Log in</a>
    <?php endif; ?>
  </div>
</header>

<?php if ($u): ?>
<div class="nx-shell">
  <aside id="nx-rail" class="nx-rail" aria-label="Sidebar Navigation">
    <div class="nx-rail-user">
      <div style="font-weight:700;font-size:0.9rem"><?= h($u['name']) ?></div>
      <div class="small muted"><?= h($u['job_title']) ?></div>
      <div class="small mono" style="color:var(--nx-accent);margin-top:2px"><?= is_owner($u) ? 'Owner · all permissions' : count(staff_perms($u)) . ' permissions' ?></div>
    </div>
    <?php
      // key => [route, icon, label, permission-needed('' = always)]
      $groups = [
        'Sales' => [
          ['',          'home',  'Home',          ''],
          ['orders',    'cart',  'Orders',        'orders'],
          ['products',  'box',   'Products',      'products'],
          ['customers', 'users', 'Customers',     'customers'],
          ['discounts', 'tag',   'Discounts',     'discounts'],
          ['reports',   'chart', 'Reports',       'reports'],
        ],
        'Finance' => [
          ['payouts', 'bank', 'Payouts', 'view_payouts'],
          ['billing', 'card', 'Billing', 'view_billing'],
        ],
        'Apps' => [
          ['apps', 'plug', 'Apps & channels', 'manage_apps'],
        ],
        'Settings' => [
          ['staff',       'team',     'Staff',          'manage_staff'],
          ['permissions', 'lock',     'Permissions',    'edit_permissions'],
          ['settings',    'settings', 'Store settings', 'manage_settings'],
        ],
        'Account' => [
          ['profile', 'user', 'My account', ''],
        ],
      ];
      foreach ($groups as $label => $items) {
          echo '<div class="nx-rail-group"><div class="nx-rail-label">' . h($label) . '</div>';
          foreach ($items as [$route, $ic, $lbl, $perm]) {
              $need = $perm !== '' ? ' need need-' . $perm : '';
              $on   = $active === ($route === '' ? 'home' : $route) ? ' on' : '';
              echo '<a href="' . url($route) . '" class="nx-rail-link' . $need . $on . '">' . icon($ic, 15) . ' <span>' . h($lbl) . '</span></a>';
          }
          echo '</div>';
      }
    ?>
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
        'paid', 'fulfilled', 'active', 'installed'       => '<span class="tag t-green">' . h(ucfirst($s)) . '</span>',
        'pending', 'in_transit', 'due', 'draft', 'info'  => '<span class="tag t-amber">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'refunded', 'unfulfilled', 'suspended', 'denied' => '<span class="tag t-red">' . h(ucfirst($s)) . '</span>',
        default                                          => '<span class="tag t-grey">' . h(ucfirst($s)) . '</span>',
    };
}

function page_403(string $msg = 'You do not have permission to access this resource.'): void {
    http_response_code(403);
    layout_open('Access Denied');
    ?>
<div class="card pad" style="max-width:520px;margin:40px auto;text-align:center;padding:32px 24px">
  <div style="width:44px;height:44px;border-radius:6px;background:var(--nx-red-bg);color:var(--nx-red);border:1px solid var(--nx-red-bd);display:inline-flex;align-items:center;justify-content:center;margin-bottom:12px">
    <?= icon('lock', 20) ?>
  </div>
  <div class="mono small" style="color:var(--nx-red);font-weight:700;margin-bottom:6px">HTTP 403 · FORBIDDEN</div>
  <h1 style="font-size:1.22rem;margin-bottom:8px">Insufficient Permissions</h1>
  <p class="small muted" style="margin-bottom:18px"><?= h($msg) ?></p>
  <a href="<?= url('') ?>" class="btn btn-p btn-sm">Return to Home</a>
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
