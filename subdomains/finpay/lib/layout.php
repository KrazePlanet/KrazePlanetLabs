<?php
function icon(string $n, int $s = 16): string {
    static $p = [
        'home'      => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'send'      => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'swap'      => '<polyline points="17 1 21 5 17 9"/><path d="M3 11V9a4 4 0 0 1 4-4h14"/><polyline points="7 23 3 19 7 15"/><path d="M21 13v2a4 4 0 0 1-4 4H3"/>',
        'card'      => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
        'chart'     => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'file'      => '<path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6M8 13h8M8 17h5"/>',
        'users'     => '<circle cx="9" cy="8" r="4"/><path d="M2 21a7 7 0 0 1 14 0M16 3.5a4 4 0 0 1 0 7.5M22 21a7 7 0 0 0-5-6.7"/>',
        'user'      => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'bell'      => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'search'    => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'download'  => '<path d="M12 3v12M7 10l5 5 5-5M5 21h14"/>',
        'print'     => '<path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7"/>',
        'shield'    => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/>',
        'lock'      => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'eye-off'   => '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>',
        'plus'      => '<path d="M12 5v14M5 12h14"/>',
        'check'     => '<path d="M20 6L9 17l-5-5"/>',
        'arrow'     => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
        'help'      => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'logout'    => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'      => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'globe'     => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'bank'      => '<path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}

function logo(string $href = ''): string {
    return '<a href="' . url($href) . '" class="fp-logo"><span class="fp-logo-mark">F<span>P</span></span><span>FinPay</span></a>';
}

const FAVICON = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Crect width='24' height='24' rx='6' fill='%230B1426'/%3E%3Ctext x='5' y='16' font-family='sans-serif' font-weight='800' font-size='11' fill='%23ffffff'%3EFP%3C/text%3E%3C/svg%3E";

function page_head(string $title): void {
    $full = $title === '' ? 'FinPay — Modern Digital Banking' : $title . ' | FinPay';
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
        ''                 => 'Home',
        'personal-banking' => 'Personal Banking',
        'accounts-info'    => 'Digital Accounts',
        'cards-payments'   => 'Cards & Payments',
        'help'             => 'Help & Support',
    ];
    ?>
<header class="fp-header">
  <div class="container">
    <?= logo('') ?>
    <nav class="fp-nav" aria-label="Primary">
      <?php foreach ($nav as $p => $l): ?>
      <a href="<?= url($p) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= h($l) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="fp-hdr-right">
      <?php if ($u): ?>
        <a href="<?= url($u['role'] === 'admin' ? 'admin' : 'app') ?>" class="btn btn-p btn-sm"><?= icon('user', 14) ?> Open Banking App</a>
      <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-o btn-sm">Sign In</a>
        <a href="<?= url('register') ?>" class="btn btn-p btn-sm">Open Account</a>
      <?php endif; ?>
      <button type="button" class="fp-menu-btn" data-toggle-nav="fp-mobile-nav" aria-label="Toggle navigation"><?= icon('menu', 18) ?></button>
    </div>
  </div>
  <nav id="fp-mobile-nav" class="fp-mobile-nav" aria-label="Mobile Navigation">
    <?php foreach ($nav as $p => $l): ?>
    <a href="<?= url($p) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= h($l) ?></a>
    <?php endforeach; ?>
    <div class="fp-mobile-actions">
      <?php if ($u): ?>
        <a href="<?= url($u['role'] === 'admin' ? 'admin' : 'app') ?>" class="btn btn-p btn-sm btn-block">Open Banking App</a>
      <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-o btn-sm">Sign In</a>
        <a href="<?= url('register') ?>" class="btn btn-p btn-sm">Open Account</a>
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
<footer class="fp-footer">
  <div class="container">
    <div class="cols">
      <div>
        <?= logo('') ?>
        <p style="margin-top:10px;max-width:340px;line-height:1.6">
          FinPay provides modern checking, high-yield savings, instant transfers, virtual debit cards, and transparent statement reporting.
        </p>
      </div>
      <div>
        <h4>Personal Banking</h4>
        <a href="<?= url('personal-banking') ?>">Checking &amp; Savings</a>
        <a href="<?= url('accounts-info') ?>">Digital Account Details</a>
        <a href="<?= url('cards-payments') ?>">Cards &amp; Payments</a>
        <a href="<?= url('register') ?>">Open an Account</a>
      </div>
      <div>
        <h4>Customer Access</h4>
        <a href="<?= url('login') ?>">Customer Sign In</a>
        <a href="<?= url('app') ?>">Online Banking Dashboard</a>
        <a href="<?= url('app/statements') ?>">Account Statements</a>
        <a href="<?= url('help') ?>">Help &amp; Support</a>
      </div>
      <div>
        <h4>Support</h4>
        <p style="margin-bottom:8px;color:#CBD5E1">FinPay Digital Operations<br>540 Market Terrace, San Francisco, CA</p>
        <p style="color:#94A3B8">Support: +1 (800) 555-0194<br>support@finpay.example</p>
      </div>
    </div>
    <div class="base">
      <span>© <?= date('Y') ?> FinPay Financial Technologies. All rights reserved.</span>
      <span>Digital Banking · Card Controls · Instant Transfers</span>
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
    $unread = 0;
    if ($u) {
        $st = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
        $st->execute([(int)$u['id']]);
        $unread = (int)$st->fetchColumn();
    }

    $nav = [
        'app'               => 'Dashboard',
        'app/accounts'      => 'Accounts',
        'app/payments'      => 'Payments',
        'app/analytics'     => 'Analytics',
        'app/cards'         => 'Cards',
        'app/history'       => 'History',
        'app/statements'    => 'Statements',
        'app/beneficiaries' => 'Beneficiaries',
        'help'              => 'Help',
    ];
    $firstName = explode(' ', $u['name'])[0] ?? $u['name'];
    ?>
<header class="fp-header">
  <div class="fp-app-bar-inner">
    <?= logo('app') ?>
    <nav class="fp-nav" aria-label="Banking Navigation">
      <?php foreach ($nav as $p => $l): ?>
      <a href="<?= url($p) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= h($l) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="fp-hdr-right">
      <a href="<?= url('app/settings') ?>" class="fp-icon-btn" title="Account Settings" aria-label="Account Settings">
        <?= icon('settings', 17) ?>
      </a>
      <a href="<?= url('app/notifications') ?>" class="fp-icon-btn" title="Notification Center" aria-label="Notifications">
        <?= icon('bell', 17) ?>
        <?php if ($unread > 0): ?><span class="fp-badge-dot"></span><?php endif; ?>
      </a>
      <a href="<?= url('app/profile') ?>" class="fp-user-pill">
        <span class="fp-avatar-sm"><?= h(initials($u['name'])) ?></span>
        <span><?= h($firstName) ?></span>
      </a>
      <form method="POST" action="<?= url('logout') ?>" style="margin:0" class="hide-sm">
        <?= csrf_field() ?>
        <button type="submit" class="fp-icon-btn" title="Sign Out" aria-label="Sign Out"><?= icon('logout', 17) ?></button>
      </form>
      <button type="button" class="fp-menu-btn" data-toggle-nav="fp-app-mobile-nav" aria-label="Toggle menu"><?= icon('menu', 18) ?></button>
    </div>
  </div>
  <nav id="fp-app-mobile-nav" class="fp-mobile-nav" aria-label="Mobile Banking Navigation">
    <?php foreach ($nav as $p => $l): ?>
    <a href="<?= url($p) ?>" class="<?= $active === $p ? 'on' : '' ?>"><?= h($l) ?></a>
    <?php endforeach; ?>
    <a href="<?= url('app/notifications') ?>">Notifications <?= $unread > 0 ? '(' . $unread . ')' : '' ?></a>
    <a href="<?= url('app/profile') ?>">Personal Information</a>
    <a href="<?= url('app/settings') ?>">Account Settings</a>
    <div class="fp-mobile-actions">
      <form method="POST" action="<?= url('logout') ?>" style="width:100%">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-o btn-sm btn-block">Sign Out</button>
      </form>
    </div>
  </nav>
</header>

<main class="fp-app-main">
  <?php flashes(false); ?>
<?php
}

function app_close(): void {
    ?>
</main>
<script src="<?= h(url('assets/app.js?v=1.0.0')) ?>" data-base="<?= h(BASE) ?>"></script>
</body>
</html>
<?php
}

function status_tag(string $s): string {
    return match ($s) {
        'completed', 'active', 'verified', 'allowed', 'resolved' => '<span class="tag t-green">' . h(ucfirst($s)) . '</span>',
        'pending', 'info', 'open'                                => '<span class="tag t-amber">' . h(ucfirst($s)) . '</span>',
        'frozen', 'denied', 'reversed', 'closed'                 => '<span class="tag t-red">' . h(ucfirst($s)) . '</span>',
        default                                                  => '<span class="tag t-grey">' . h(ucfirst($s)) . '</span>',
    };
}

function page_403(string $msg = 'You do not have permission to access this financial resource.'): void {
    http_response_code(403);
    $u = user();
    $u ? app_open('Access Restricted', '') : public_open('Access Restricted');
    ?>
<div style="max-width:520px;margin:48px auto">
  <div class="card pad" style="text-align:center;padding:34px 26px">
    <div style="width:46px;height:46px;border-radius:10px;background:var(--fp-red-bg);color:var(--fp-red);border:1px solid var(--fp-red-bd);display:inline-flex;align-items:center;justify-content:center;margin-bottom:14px">
      <?= icon('lock', 20) ?>
    </div>
    <div class="mono small" style="color:var(--fp-red);font-weight:700;margin-bottom:6px">HTTP 403 · ACCESS RESTRICTED</div>
    <h1 style="font-size:1.25rem;margin-bottom:8px">Authorization Required</h1>
    <p class="muted small" style="margin-bottom:20px"><?= h($msg) ?></p>
    <a href="<?= url($u ? ($u['role'] === 'admin' ? 'admin' : 'app') : '') ?>" class="btn btn-p btn-sm">Return to Dashboard</a>
  </div>
</div>
<?php
    $u ? app_close() : public_close();
}

function page_404(string $msg = 'The requested page or financial record could not be found.'): void {
    http_response_code(404);
    $u = user();
    $u ? app_open('Not Found', '') : public_open('Not Found');
    ?>
<div style="text-align:center;padding:64px 20px">
  <div class="mono small" style="color:var(--fp-primary);font-weight:700;margin-bottom:6px">404 · NOT FOUND</div>
  <h1 style="font-size:1.35rem;margin-bottom:8px">Page not found</h1>
  <p class="muted small"><?= h($msg) ?></p>
  <a href="<?= url($u ? 'app' : '') ?>" class="btn btn-p btn-sm" style="margin-top:18px">Go to <?= $u ? 'Dashboard' : 'Home' ?></a>
</div>
<?php
    $u ? app_close() : public_close();
}
