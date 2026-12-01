<?php
function icon(string $n, int $s = 16): string {
    static $p = [
        'home'     => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'building' => '<rect x="4" y="2" width="16" height="20" rx="1"/><path d="M9 22v-4h6v4M8 6h2M14 6h2M8 10h2M14 10h2M8 14h2M14 14h2"/>',
        'folder'   => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'check-sq' => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'users'    => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-5-6.7"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'msg'      => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'file'     => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'activity' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'chart'    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'bell'     => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'layers'   => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 12 12 17 22 12"/><polyline points="2 17 12 22 22 17"/>',
        'list'     => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1"/><circle cx="4" cy="12" r="1"/><circle cx="4" cy="18" r="1"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'plus'     => '<path d="M12 5v14M5 12h14"/>',
        'check'    => '<path d="M20 6L9 17l-5-5"/>',
        'arrow'    => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'     => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'print'    => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function logo(string $href = ''): string {
    return '<a href="' . url($href) . '" class="ws-logo"><span class="ws-logo-mark"><svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="#fff" stroke-width="2.2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><span>WorkSphere</span></a>';
}

const FAVICON = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='5' fill='%234F46E5'/%3E%3Crect x='5' y='5' width='5.5' height='5.5' rx='1' fill='%23fff'/%3E%3Crect x='13.5' y='5' width='5.5' height='5.5' rx='1' fill='%23fff'/%3E%3Crect x='5' y='13.5' width='5.5' height='5.5' rx='1' fill='%23fff'/%3E%3Crect x='13.5' y='13.5' width='5.5' height='5.5' rx='1' fill='%23fff'/%3E%3C/svg%3E";

function page_head(string $title): void {
    $full = $title === '' ? 'WorkSphere — Enterprise Project & Workspace Platform' : $title . ' | WorkSphere';
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($full) ?></title>
  <link rel="icon" href="<?= FAVICON ?>">
  <link rel="stylesheet" href="<?= h(url('assets/styles.css?v=1.0.0')) ?>">
</head>
<body>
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

function public_open(string $title = '', ?string $active = null): void {
    page_head($title);
    $u = user();
    $nav = [
        ''         => 'Home',
        'features' => 'Features',
        'pricing'  => 'Pricing',
        'about'    => 'About',
        'contact'  => 'Contact',
    ];
    ?>
<header class="ws-header">
  <div class="container">
    <?= logo('') ?>
    <nav class="ws-nav" aria-label="Primary">
      <?php foreach ($nav as $p => $l): ?>
      <a href="<?= url($p) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= h($l) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="ws-hdr-right">
      <?php if ($u): ?>
        <a href="<?= url('app') ?>" class="btn btn-p btn-sm">Open Workspace</a>
      <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-o btn-sm">Sign In</a>
        <a href="<?= url('register') ?>" class="btn btn-p btn-sm">Start Workspace</a>
      <?php endif; ?>
      <button type="button" class="ws-menu-btn" data-toggle-nav="ws-mobile-nav" aria-label="Toggle navigation"><?= icon('menu', 18) ?></button>
    </div>
  </div>
  <nav id="ws-mobile-nav" class="ws-mobile-nav" aria-label="Mobile Navigation">
    <?php foreach ($nav as $p => $l): ?>
    <a href="<?= url($p) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= h($l) ?></a>
    <?php endforeach; ?>
    <div class="ws-mobile-actions">
      <?php if ($u): ?>
        <a href="<?= url('app') ?>" class="btn btn-p btn-sm btn-block">Open Workspace</a>
      <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-o btn-sm">Sign In</a>
        <a href="<?= url('register') ?>" class="btn btn-p btn-sm">Start Workspace</a>
      <?php endif; ?>
    </div>
  </nav>
</header>
<main>
<?php
    flashes();
}

function public_close(): void {
    ?>
</main>
<footer class="ws-footer">
  <div class="container">
    <div class="cols">
      <div>
        <?= logo('') ?>
        <p style="margin-top:10px;max-width:340px;line-height:1.6">
          WorkSphere is a multi-tenant enterprise workspace platform for project execution, task tracking, internal documentation, and cross-functional team collaboration.
        </p>
      </div>
      <div>
        <h4>Product</h4>
        <a href="<?= url('features') ?>">Platform Features</a>
        <a href="<?= url('pricing') ?>">Enterprise Pricing</a>
        <a href="<?= url('about') ?>">About WorkSphere</a>
        <a href="<?= url('contact') ?>">Contact Sales</a>
      </div>
      <div>
        <h4>Workspaces</h4>
        <a href="<?= url('login') ?>">Customer Sign In</a>
        <a href="<?= url('register') ?>">Create Organization</a>
        <a href="<?= url('app') ?>">Company Dashboard</a>
        <a href="<?= url('app/projects') ?>">Project Boards</a>
      </div>
      <div>
        <h4>Headquarters</h4>
        <p style="margin-bottom:8px;color:#CBD5E1">450 Mission Commons<br>San Francisco, CA 94105</p>
        <p style="color:#94A3B8">hello@worksphere.example<br>+1 (415) 555-0190</p>
      </div>
    </div>
    <div class="base">
      <span>© <?= date('Y') ?> WorkSphere Software Inc. All rights reserved.</span>
      <span>Multi-Tenant Workspaces · Project Management · Document Collaboration</span>
    </div>
  </div>
</footer>
<script src="<?= h(url('assets/app.js?v=1.0.0')) ?>" data-base="<?= h(BASE) ?>"></script>
</body>
</html>
<?php
}

function app_open(string $title, string $active): void {
    page_head($title);
    $u = user();
    $org = current_org();
    $orgs = user_organizations((int)$u['id']);

    $stUnread = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stUnread->execute([(int)$u['id']]);
    $unread = (int)$stUnread->fetchColumn();

    $workspaceNav = [
        'app'               => ['home',     'Company Dashboard'],
        'app/projects'      => ['folder',   'Projects'],
        'app/tasks'         => ['check-sq', 'Tasks'],
        'app/collaboration' => ['msg',      'Team Collaboration'],
        'app/documents'     => ['file',     'Business Documents'],
        'app/directory'     => ['users',    'Employee Directory'],
        'app/analytics'     => ['chart',    'Business Analytics'],
        'app/activity'      => ['activity', 'Activity History'],
        'app/organization'  => ['building', 'Organization Profile'],
    ];

    $adminNav = [
        'app/admin/employees'   => ['users',    'Employee Management'],
        'app/admin/departments' => ['layers',   'Department Management'],
        'app/admin/roles'       => ['shield',   'Role Assignments'],
        'app/admin/permissions' => ['lock',     'Project Permissions'],
        'app/admin/settings'    => ['settings', 'Company Settings'],
        'app/admin/audit'       => ['list',     'Audit Logs'],
    ];
    ?>
<header class="ws-app-bar">
  <div class="ws-app-bar-left">
    <button type="button" class="ws-menu-btn" data-toggle-sidebar="1" aria-label="Toggle menu"><?= icon('menu', 17) ?></button>
    <?= logo('app') ?>
    <form method="POST" action="<?= url('app/org/switch') ?>" class="ws-org-switcher">
      <?= csrf_field() ?>
      <select name="org_id" class="in" style="width:auto;padding:4px 9px;font-size:0.8rem;font-weight:600" onchange="this.form.submit()" aria-label="Organization Switcher">
        <?php foreach ($orgs as $o): ?>
        <option value="<?= (int)$o['id'] ?>" <?= (int)$o['id'] === (int)$org['id'] ? 'selected' : '' ?>><?= h($o['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <span class="tag t-indigo hide-sm"><?= h($org['plan']) ?></span>
    </form>
  </div>
  <div class="ws-app-bar-right">
    <a href="<?= url('app/notifications') ?>" class="ws-icon-btn" title="Notifications" aria-label="Notifications">
      <?= icon('bell', 16) ?>
      <?php if ($unread > 0): ?><span class="ws-badge-dot"></span><?php endif; ?>
    </a>
    <a href="<?= url('app/directory/profile?id=' . (int)$u['id']) ?>" class="btn btn-o btn-sm" style="gap:7px">
      <span class="ws-avatar" style="width:22px;height:22px;font-size:0.65rem"><?= h(initials($u['name'])) ?></span>
      <span class="hide-sm"><?= h($u['name']) ?></span>
    </a>
    <form method="POST" action="<?= url('logout') ?>" style="margin:0">
      <?= csrf_field() ?>
      <button type="submit" class="ws-icon-btn" title="Sign out" aria-label="Sign out"><?= icon('logout', 16) ?></button>
    </form>
  </div>
</header>

<div class="ws-app-shell">
  <aside id="ws-app-rail" class="ws-app-rail" aria-label="Workspace Navigation">
    <div class="ws-side-org">
      <div style="font-weight:700;font-size:0.89rem"><?= h($org['name']) ?></div>
      <div class="small muted"><?= h($u['job_title']) ?> · <?= h(str_replace('_', ' ', ucfirst($u['role']))) ?></div>
    </div>

    <div class="ws-side-group">
      <div class="ws-side-label">Company Workspace</div>
      <?php foreach ($workspaceNav as $p => [$ic, $l]): ?>
      <a href="<?= url($p) ?>" class="ws-side-link <?= $active === $p ? 'on' : '' ?>"><?= icon($ic, 15) ?> <span><?= h($l) ?></span></a>
      <?php endforeach; ?>
    </div>

    <?php if ($u['role'] === 'org_admin'): ?>
    <div class="ws-side-group" style="border-top:1px solid var(--ws-border)">
      <div class="ws-side-label">Organization Admin</div>
      <?php foreach ($adminNav as $p => [$ic, $l]): ?>
      <a href="<?= url($p) ?>" class="ws-side-link <?= $active === $p ? 'on' : '' ?>"><?= icon($ic, 15) ?> <span><?= h($l) ?></span></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="ws-side-foot">
      <a href="<?= url() ?>" class="ws-side-link"><?= icon('home', 15) ?> <span>Public Website</span></a>
    </div>
  </aside>

  <main class="ws-app-main">
    <?php flashes(false); ?>
<?php
}

function app_close(): void {
    ?>
  </main>
</div>
<script src="<?= h(url('assets/app.js?v=1.0.0')) ?>" data-base="<?= h(BASE) ?>"></script>
</body>
</html>
<?php
}

function status_tag(string $s): string {
    return match ($s) {
        'completed', 'done', 'active', 'allowed', 'org_wide'         => '<span class="tag t-green">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'in_progress', 'review', 'department'                        => '<span class="tag t-indigo">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'planning', 'todo', 'info', 'medium', 'Internal'             => '<span class="tag t-blue">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'high', 'Confidential'                                       => '<span class="tag t-amber">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        'critical', 'urgent', 'restricted', 'Restricted', 'denied', 'inactive' => '<span class="tag t-red">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
        default                                                      => '<span class="tag t-grey">' . h(ucwords(str_replace('_', ' ', $s))) . '</span>',
    };
}

function page_403(string $msg = 'You do not have permission to access this organization resource.'): void {
    http_response_code(403);
    $u = user();
    $u ? app_open('Access Restricted', '') : public_open('Access Restricted');
    ?>
<div style="max-width:520px;margin:48px auto">
  <div class="card pad" style="text-align:center;padding:34px 26px">
    <div style="width:44px;height:44px;border-radius:var(--ws-radius);background:var(--ws-red-bg);color:var(--ws-red);border:1px solid var(--ws-red-bd);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px">
      <?= icon('lock', 20) ?>
    </div>
    <div class="mono small" style="color:var(--ws-red);font-weight:700;margin-bottom:6px">HTTP 403 · TENANT ACCESS RESTRICTED</div>
    <h1 style="font-size:1.25rem;margin-bottom:8px">Authorization Required</h1>
    <p class="muted small" style="margin-bottom:20px"><?= h($msg) ?></p>
    <a href="<?= url($u ? 'app' : '') ?>" class="btn btn-p btn-sm">Return to Workspace</a>
  </div>
</div>
<?php
    $u ? app_close() : public_close();
}

function page_404(string $msg = 'The requested workspace item or page could not be found.'): void {
    http_response_code(404);
    $u = user();
    $u ? app_open('Not Found', '') : public_open('Not Found');
    ?>
<div style="text-align:center;padding:64px 20px">
  <div class="mono small" style="color:var(--ws-accent);font-weight:700;margin-bottom:6px">404 · NOT FOUND</div>
  <h1 style="font-size:1.35rem;margin-bottom:8px">Page not found</h1>
  <p class="muted small"><?= h($msg) ?></p>
  <a href="<?= url($u ? 'app' : '') ?>" class="btn btn-p btn-sm" style="margin-top:18px">Go to <?= $u ? 'Dashboard' : 'Home' ?></a>
</div>
<?php
    $u ? app_close() : public_close();
}
