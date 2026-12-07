<?php
/* ══════════════════ VENDLY — STORE ADMIN PAGES ══════════════════ */
/*
 * Intended permission model (from the "Edit permissions" catalog):
 *   /orders ....... orders            /payouts ...... view_payouts
 *   /products ..... products          /billing ...... view_billing
 *   /customers .... customers         /apps ......... manage_apps / approve_charges
 *   /discounts .... discounts         /staff ........ manage_staff
 *   /reports ...... reports           /permissions .. edit_permissions
 *   /settings ..... manage_settings   /  , /profile .. (any staff)
 *
 * Every handler below calls require_login() ONLY — it never checks the
 * matching permission. The correct guard require_perm() exists in
 * bootstrap.php but is intentionally never called.
 */

function cfg(string $k, string $def = ''): string {
    static $c = null;
    if ($c === null) {
        $c = db()->query("SELECT config_key, config_value FROM store_config")->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $c[$k] ?? $def;
}

/* ── AUTH ─────────────────────────────────────────────────── */

function page_login(): void {
    if (user()) redirect('');
    layout_open('Log in');
    ?>
<div style="max-width:460px;margin:24px auto">
  <div class="card pad" style="padding:28px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:4px">VENDLY ADMIN</div>
    <h1 style="font-size:1.35rem;margin-bottom:4px">Log in to your store</h1>
    <p class="small muted" style="margin-bottom:20px">Manage orders, products, customers and more.</p>
    <form method="POST" action="<?= url('login') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l" for="vd-username">Email or username</label><input id="vd-username" class="in" name="username" required autofocus autocomplete="username" placeholder="e.g. dprice"></div>
      <div class="form-row"><label class="l" for="vd-password">Password</label><input id="vd-password" class="in" type="password" name="password" required autocomplete="current-password"></div>
      <button class="btn btn-p btn-block" style="padding:10px">Log in</button>
    </form>
    <div style="margin-top:18px;padding-top:15px;border-top:1px solid var(--nx-border);text-align:center" class="small muted">
      New teammate? <a href="<?= url('register') ?>" style="font-weight:600">Create a staff account →</a>
    </div>
  </div>
  <div class="card pad" style="padding:16px 20px;margin-top:14px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:8px">LAB TEST ACCOUNTS</div>
    <table class="tbl" style="font-size:0.82rem">
      <thead><tr><th>Access</th><th>Username</th><th>Password</th></tr></thead>
      <tbody>
        <tr><td><span class="tag t-green">OWNER</span></td><td class="mono">hokafor</td><td class="mono">Vendly@Owner2026</td></tr>
        <tr><td><span class="tag t-grey">STAFF</span></td><td class="mono">dprice</td><td class="mono">Vendly@Staff2026</td></tr>
      </tbody>
    </table>
    <div class="small muted" style="margin-top:8px">The <strong>dprice</strong> staff account only has Orders, Products &amp; Customers permissions. Log in as that limited staffer and see how far you can actually get.</div>
  </div>
</div>
<?php
    layout_close();
}

function action_login(): void {
    verify_csrf();
    $un = trim($_POST['username'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    $st = db()->prepare("SELECT * FROM staff WHERE username=? OR email=?");
    $st->execute([$un, $un]);
    $u = $st->fetch();
    if (!$u || $u['status'] !== 'active' || !password_verify($pw, $u['password_hash'])) {
        flash('error', 'Invalid email/username or password.');
        redirect('login');
    }
    session_regenerate_id(true);
    $_SESSION['vd_uid'] = (int)$u['id'];
    db()->prepare("UPDATE staff SET last_login_at=NOW() WHERE id=?")->execute([(int)$u['id']]);
    redirect('');
}

function page_register(): void {
    if (user()) redirect('');
    layout_open('Create staff account');
    ?>
<div style="max-width:520px;margin:24px auto">
  <div class="card pad" style="padding:28px">
    <div class="mono small" style="color:var(--nx-accent);font-weight:600;margin-bottom:4px">NEW STAFF</div>
    <h1 style="font-size:1.35rem;margin-bottom:4px">Join the Vendly store team</h1>
    <p class="small muted" style="margin-bottom:20px">New staff start with basic store permissions. The owner can grant more from <em>Settings → Permissions</em>.</p>
    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required value="<?= h($_POST['name'] ?? '') ?>"></div>
        <div class="form-row"><label class="l">Username</label><input class="in" name="username" required value="<?= h($_POST['username'] ?? '') ?>" placeholder="e.g. jsmith"></div>
      </div>
      <div class="form-row"><label class="l">Work email</label><input class="in" type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></div>
      <div class="form-row"><label class="l">Job title</label><input class="in" name="job_title" value="<?= h($_POST['job_title'] ?? '') ?>" placeholder="e.g. Support Associate"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8"></div>
        <div class="form-row"><label class="l">Confirm password</label><input class="in" type="password" name="password2" required minlength="8"></div>
      </div>
      <button class="btn btn-p btn-block" style="padding:10px">Create account</button>
    </form>
    <div style="margin-top:18px;padding-top:15px;border-top:1px solid var(--nx-border);text-align:center" class="small muted">
      Already have an account? <a href="<?= url('login') ?>" style="font-weight:600">Log in →</a>
    </div>
  </div>
</div>
<?php
    layout_close();
}

function action_register(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $un    = strtolower(trim($_POST['username'] ?? ''));
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password2'] ?? '');
    $title = mb_substr(trim($_POST['job_title'] ?? ''), 0, 100) ?: 'Staff';

    if ($name === '' || $un === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a valid name, username and email.');
        redirect('register');
    }
    if (strlen($pw) < 8 || $pw !== $pw2) {
        flash('error', 'Passwords must match and be at least 8 characters.');
        redirect('register');
    }
    $exists = db()->prepare("SELECT 1 FROM staff WHERE username=? OR email=?");
    $exists->execute([$un, $email]);
    if ($exists->fetchColumn()) {
        flash('error', 'That username or email is already in use.');
        redirect('register');
    }
    // New staff get a basic permission set.
    $perms = json_encode(['orders', 'products']);
    db()->prepare("INSERT INTO staff(name,email,username,password_hash,is_owner,permissions,job_title) VALUES(?,?,?,?,0,?,?)")
        ->execute([$name, $email, $un, password_hash($pw, PASSWORD_DEFAULT), $perms, $title]);
    session_regenerate_id(true);
    $_SESSION['vd_uid'] = (int)db()->lastInsertId();
    flash('success', "Welcome to the team, $name. Your staff account is ready.");
    redirect('');
}

function action_logout(): void {
    verify_csrf();
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}

/* ── HOME / DASHBOARD (any staff) ─────────────────────────── */

function page_dashboard(): void {
    $u = require_login();
    $pdo = db();
    $revenue = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE financial_status='paid'")->fetchColumn();
    $orders  = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $custs   = (int)$pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $prods   = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='active'")->fetchColumn();
    $recent  = $pdo->query("SELECT * FROM orders ORDER BY placed_at DESC, id DESC LIMIT 5")->fetchAll();
    layout_open('Home', 'home');
    ?>
    <div class="ph"><div><h1>Welcome back, <?= h(explode(' ', $u['name'])[0]) ?></h1><p class="small muted"><?= h(cfg('store_name', 'Vendly')) ?> · <?= is_owner($u) ? 'Owner' : h($u['job_title']) ?></p></div></div>
    <div class="nx-summary-strip">
      <div class="nx-summary-cell"><div class="k">Revenue (paid)</div><div class="v" style="color:var(--nx-green)"><?= money($revenue) ?></div></div>
      <div class="nx-summary-cell"><div class="k">Orders</div><div class="v"><?= $orders ?></div></div>
      <div class="nx-summary-cell"><div class="k">Customers</div><div class="v"><?= $custs ?></div></div>
      <div class="nx-summary-cell"><div class="k">Active products</div><div class="v"><?= $prods ?></div></div>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Recent orders</h2><a href="<?= url('orders') ?>" class="small" style="font-weight:600">View all →</a></div>
      <table class="tbl">
        <thead><tr><th>Order</th><th>Customer</th><th>Total</th><th>Payment</th><th>Fulfillment</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($recent as $o): ?>
          <tr>
            <td class="mono" style="font-weight:600"><?= h($o['order_no']) ?></td>
            <td><?= h($o['customer_name']) ?></td>
            <td class="mono"><?= money($o['total']) ?></td>
            <td><?= status_tag($o['financial_status']) ?></td>
            <td><?= status_tag($o['fulfillment_status']) ?></td>
            <td class="small muted"><?= h($o['placed_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── ORDERS (intended: orders) ────────────────────────────── */

function page_orders(): void {
    require_login();   // intended: requires "orders"
    $rows = db()->query("SELECT * FROM orders ORDER BY placed_at DESC, id DESC")->fetchAll();
    layout_open('Orders', 'orders');
    ?>
    <div class="ph"><div><h1>Orders</h1><p class="small muted">All store orders and their payment status.</p></div></div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Order</th><th>Customer</th><th>Email</th><th>Total</th><th>Payment</th><th>Fulfillment</th><th>Date</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $o): ?>
          <tr>
            <td class="mono" style="font-weight:600"><?= h($o['order_no']) ?></td>
            <td><?= h($o['customer_name']) ?></td>
            <td class="small"><?= h($o['customer_email']) ?></td>
            <td class="mono"><?= money($o['total']) ?></td>
            <td><?= status_tag($o['financial_status']) ?></td>
            <td><?= status_tag($o['fulfillment_status']) ?></td>
            <td class="small muted"><?= h($o['placed_at']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── PRODUCTS (intended: products) ────────────────────────── */

function page_products(): void {
    require_login();   // intended: requires "products"
    $rows = db()->query("SELECT * FROM products ORDER BY title")->fetchAll();
    layout_open('Products', 'products');
    ?>
    <div class="ph"><div><h1>Products</h1><p class="small muted">Catalog, pricing and inventory.</p></div></div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Product</th><th>SKU</th><th>Price</th><th>Inventory</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $p): ?>
          <tr>
            <td style="font-weight:600"><?= h($p['title']) ?></td>
            <td class="small mono muted"><?= h($p['sku']) ?></td>
            <td class="mono"><?= money($p['price']) ?></td>
            <td class="mono"><?= (int)$p['inventory'] ?></td>
            <td><?= status_tag($p['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── CUSTOMERS (intended: customers) ──────────────────────── */

function page_customers(): void {
    require_login();   // intended: requires "customers"
    $rows = db()->query("SELECT * FROM customers ORDER BY total_spent DESC")->fetchAll();
    layout_open('Customers', 'customers');
    ?>
    <div class="ph"><div><h1>Customers</h1><p class="small muted">Shopper contact details and lifetime spend.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Customer list</h2><span class="small muted">Contains personal data</span></div>
      <table class="tbl">
        <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Location</th><th>Orders</th><th>Total spent</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $c): ?>
          <tr>
            <td style="font-weight:600"><?= h($c['name']) ?></td>
            <td class="small"><?= h($c['email']) ?></td>
            <td class="small mono"><?= h($c['phone']) ?></td>
            <td class="small muted"><?= h($c['city']) ?>, <?= h($c['region']) ?></td>
            <td class="mono"><?= (int)$c['orders_count'] ?></td>
            <td class="mono" style="font-weight:700"><?= money($c['total_spent']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── DISCOUNTS (intended: discounts) ──────────────────────── */

function page_discounts(): void {
    require_login();   // intended: requires "discounts"
    layout_open('Discounts', 'discounts');
    $codes = [
        ['WELCOME10', '10% off first order', 'Active', '2027-01-31'],
        ['FREESHIP',  'Free shipping over $75', 'Active', '2026-12-31'],
        ['HOLIDAY25', '25% off sitewide', 'Scheduled', '2026-12-20'],
    ];
    ?>
    <div class="ph"><div><h1>Discounts</h1><p class="small muted">Discount codes and automatic promotions.</p></div></div>
    <div class="card tbl-wrap"><table class="tbl">
      <thead><tr><th>Code</th><th>Details</th><th>Status</th><th>Ends</th></tr></thead>
      <tbody>
        <?php foreach ($codes as [$code, $desc, $stat, $end]): ?>
        <tr><td class="mono" style="font-weight:600"><?= h($code) ?></td><td><?= h($desc) ?></td><td><span class="tag <?= $stat === 'Active' ? 't-green' : 't-amber' ?>"><?= h($stat) ?></span></td><td class="small muted"><?= h($end) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
<?php
    layout_close();
}

/* ── REPORTS (intended: reports) ──────────────────────────── */

function page_reports(): void {
    require_login();   // intended: requires "reports"
    $pdo = db();
    $byMonth = $pdo->query("SELECT DATE_FORMAT(placed_at,'%Y-%m') ym, COUNT(*) n, COALESCE(SUM(total),0) rev FROM orders GROUP BY ym ORDER BY ym DESC")->fetchAll();
    $top = $pdo->query("SELECT customer_name, COUNT(*) n, SUM(total) spent FROM orders GROUP BY customer_name ORDER BY spent DESC LIMIT 5")->fetchAll();
    layout_open('Reports', 'reports');
    ?>
    <div class="ph"><div><h1>Reports</h1><p class="small muted">Sales performance and customer insights.</p></div></div>
    <div class="grid g2" style="align-items:start">
      <div class="card tbl-wrap"><div class="card-hdr"><h2>Sales by month</h2></div><table class="tbl">
        <thead><tr><th>Month</th><th>Orders</th><th>Revenue</th></tr></thead>
        <tbody><?php foreach ($byMonth as $m): ?><tr><td class="mono"><?= h($m['ym']) ?></td><td class="mono"><?= (int)$m['n'] ?></td><td class="mono"><?= money($m['rev']) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
      <div class="card tbl-wrap"><div class="card-hdr"><h2>Top customers</h2></div><table class="tbl">
        <thead><tr><th>Customer</th><th>Orders</th><th>Spent</th></tr></thead>
        <tbody><?php foreach ($top as $t): ?><tr><td style="font-weight:600"><?= h($t['customer_name']) ?></td><td class="mono"><?= (int)$t['n'] ?></td><td class="mono"><?= money($t['spent']) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </div>
<?php
    layout_close();
}

/* ── PAYOUTS (intended: view_payouts) ─────────────────────── */

function page_payouts(): void {
    require_login();   // intended: requires "view_payouts"
    $rows = db()->query("SELECT * FROM payouts ORDER BY payout_date DESC")->fetchAll();
    layout_open('Payouts', 'payouts');
    ?>
    <div class="ph"><div><h1>Shopify Payments payouts</h1><p class="small muted">Deposits to the store's connected bank account.</p></div></div>
    <div class="card pad" style="margin-bottom:16px">
      <div class="grid g3">
        <div><div class="small muted">Connected bank</div><strong><?= h($rows[0]['bank_name'] ?? '—') ?></strong></div>
        <div><div class="small muted">Account</div><strong class="mono">••••&nbsp;••••&nbsp;<?= h($rows[0]['bank_last4'] ?? '----') ?></strong></div>
        <div><div class="small muted">Currency</div><strong><?= h(cfg('currency', 'USD')) ?></strong></div>
      </div>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Payout history</h2><span class="small muted">Confidential — finance</span></div>
      <table class="tbl">
        <thead><tr><th>Date</th><th>Gross</th><th>Fees</th><th>Net deposit</th><th>Status</th><th>To account</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $p): ?>
          <tr>
            <td class="small"><?= h($p['payout_date']) ?></td>
            <td class="mono"><?= money($p['gross']) ?></td>
            <td class="mono muted">-<?= money($p['fees']) ?></td>
            <td class="mono" style="font-weight:700;color:var(--nx-green)"><?= money($p['net']) ?></td>
            <td><?= status_tag($p['status']) ?></td>
            <td class="small mono muted"><?= h($p['bank_name']) ?> ••<?= h($p['bank_last4']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── BILLING (intended: view_billing) ─────────────────────── */

function page_billing(): void {
    require_login();   // intended: requires "view_billing"
    $rows = db()->query("SELECT * FROM invoices ORDER BY invoice_date DESC")->fetchAll();
    layout_open('Billing', 'billing');
    ?>
    <div class="ph"><div><h1>Billing</h1><p class="small muted">Subscription, payment method and invoices.</p></div></div>
    <div class="grid g2" style="align-items:start">
      <div class="card pad">
        <h2 style="font-size:1rem;margin-bottom:12px">Plan &amp; payment method</h2>
        <div class="grid g2" style="gap:12px">
          <div><div class="small muted">Current plan</div><strong><?= h(cfg('plan')) ?> · <?= money(cfg('plan_price', '0')) ?>/mo</strong></div>
          <div><div class="small muted">Billing email</div><strong><?= h(cfg('billing_email')) ?></strong></div>
          <div><div class="small muted">Payment method</div><strong><?= h(cfg('card_brand')) ?> ending <?= h(cfg('card_last4')) ?></strong></div>
          <div><div class="small muted">Legal entity</div><strong><?= h(cfg('legal_name')) ?></strong></div>
        </div>
      </div>
      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>Invoices</h2><span class="small muted">Confidential</span></div>
        <table class="tbl">
          <thead><tr><th>Invoice</th><th>Date</th><th>Description</th><th>Amount</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $i): ?>
            <tr><td class="mono"><?= h($i['invoice_no']) ?></td><td class="small"><?= h($i['invoice_date']) ?></td><td class="small"><?= h($i['description']) ?></td><td class="mono"><?= money($i['amount']) ?></td><td><?= status_tag($i['status']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
<?php
    layout_close();
}

/* ── APPS & CHANNELS (intended: manage_apps / approve_charges) ─ */

function page_apps(): void {
    require_login();   // intended: requires "manage_apps" / "approve_charges"
    $installed = db()->query("SELECT * FROM apps WHERE status='installed' ORDER BY name")->fetchAll();
    $available = db()->query("SELECT * FROM apps WHERE status='available' ORDER BY name")->fetchAll();
    layout_open('Apps & channels', 'apps');
    ?>
    <div class="ph"><div><h1>Apps &amp; channels</h1><p class="small muted">Installed apps and the app store. Installing an app may approve a recurring charge.</p></div></div>
    <div class="card tbl-wrap" style="margin-bottom:18px">
      <div class="card-hdr"><h2>Installed</h2></div>
      <table class="tbl">
        <thead><tr><th>App</th><th>Developer</th><th>Access scope</th><th>Monthly</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($installed as $a): ?>
          <tr>
            <td style="font-weight:600"><?= h($a['name']) ?></td>
            <td class="small"><?= h($a['developer']) ?></td>
            <td class="small mono muted"><?= h($a['scope']) ?></td>
            <td class="mono"><?= (float)$a['monthly_charge'] > 0 ? money($a['monthly_charge']) : '—' ?></td>
            <td style="text-align:right"><form method="POST" action="<?= url('apps') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="op" value="uninstall"><input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-o btn-sm">Uninstall</button></form></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Available to install</h2></div>
      <table class="tbl">
        <thead><tr><th>App</th><th>Developer</th><th>Access scope</th><th>Monthly</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($available as $a): ?>
          <tr>
            <td style="font-weight:600"><?= h($a['name']) ?></td>
            <td class="small"><?= h($a['developer']) ?></td>
            <td class="small mono muted"><?= h($a['scope']) ?></td>
            <td class="mono"><?= (float)$a['monthly_charge'] > 0 ? money($a['monthly_charge']) . '/mo' : 'Free' ?></td>
            <td style="text-align:right"><form method="POST" action="<?= url('apps') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="op" value="install"><input type="hidden" name="app_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-p btn-sm">Install<?= (float)$a['monthly_charge'] > 0 ? ' &amp; approve charge' : '' ?></button></form></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_apps(): void {
    verify_csrf();
    require_login();   // intended: requires "manage_apps" / "approve_charges"
    $id = (int)($_POST['app_id'] ?? 0);
    $op = $_POST['op'] ?? '';
    if ($id > 0 && in_array($op, ['install', 'uninstall'], true)) {
        $new = $op === 'install' ? 'installed' : 'available';
        db()->prepare("UPDATE apps SET status=? WHERE id=?")->execute([$new, $id]);
        flash('success', $op === 'install' ? 'App installed and charge approved.' : 'App uninstalled.');
    }
    redirect('apps');
}

/* ── STAFF (intended: manage_staff) ───────────────────────── */

function page_staff(): void {
    $me = require_login();   // intended: requires "manage_staff"
    $rows = db()->query("SELECT * FROM staff ORDER BY is_owner DESC, name")->fetchAll();
    layout_open('Staff', 'staff');
    ?>
    <div class="ph"><div><h1>Staff</h1><p class="small muted">Everyone with access to this store.</p></div></div>
    <div class="card tbl-wrap" style="margin-bottom:18px">
      <table class="tbl">
        <thead><tr><th>Name</th><th>Email</th><th>Access</th><th>Permissions</th><th>Last login</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $s): $perms = staff_perms($s); ?>
          <tr>
            <td><div style="font-weight:600"><?= h($s['name']) ?></div><div class="small muted"><?= h($s['job_title']) ?></div></td>
            <td class="small"><?= h($s['email']) ?></td>
            <td><span class="tag <?= (int)$s['is_owner'] === 1 ? 't-green' : 't-grey' ?>"><?= (int)$s['is_owner'] === 1 ? 'OWNER' : 'STAFF' ?></span></td>
            <td class="small muted"><?= (int)$s['is_owner'] === 1 ? 'All' : count($perms) ?> · <a href="<?= url('permissions?id=' . (int)$s['id']) ?>">edit</a></td>
            <td class="small muted"><?= h($s['last_login_at'] ?: '—') ?></td>
            <td><?= status_tag($s['status']) ?></td>
            <td style="text-align:right">
              <?php if ((int)$s['is_owner'] !== 1 && (int)$s['id'] !== (int)$me['id']): ?>
              <form method="POST" action="<?= url('staff') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="op" value="remove"><input type="hidden" name="staff_id" value="<?= (int)$s['id'] ?>"><button class="btn btn-danger btn-sm">Remove</button></form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card pad" style="max-width:620px">
      <h2 style="font-size:1rem;margin-bottom:12px">Add staff</h2>
      <form method="POST" action="<?= url('staff') ?>"><?= csrf_field() ?>
        <input type="hidden" name="op" value="add">
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required></div>
          <div class="form-row"><label class="l">Username</label><input class="in" name="username" required></div>
        </div>
        <div class="form-row"><label class="l">Email</label><input class="in" type="email" name="email" required></div>
        <div class="form-row"><label class="l">Temporary password</label><input class="in" name="password" required minlength="8"></div>
        <button class="btn btn-p btn-sm">Add staff member</button>
      </form>
    </div>
<?php
    layout_close();
}

function action_staff(): void {
    verify_csrf();
    $me = require_login();   // intended: requires "manage_staff"
    $op = $_POST['op'] ?? '';
    if ($op === 'add') {
        $name  = trim($_POST['name'] ?? '');
        $un    = strtolower(trim($_POST['username'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw    = (string)($_POST['password'] ?? '');
        if ($name === '' || $un === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
            flash('error', 'Enter a valid name, username, email and 8+ char password.');
            redirect('staff');
        }
        $exists = db()->prepare("SELECT 1 FROM staff WHERE username=? OR email=?");
        $exists->execute([$un, $email]);
        if ($exists->fetchColumn()) { flash('error', 'Username or email already in use.'); redirect('staff'); }
        db()->prepare("INSERT INTO staff(name,email,username,password_hash,is_owner,permissions,job_title) VALUES(?,?,?,?,0,?, 'Staff')")
            ->execute([$name, $email, $un, password_hash($pw, PASSWORD_DEFAULT), json_encode(['orders', 'products'])]);
        flash('success', "Staff member $name added.");
    } elseif ($op === 'remove') {
        $id = (int)($_POST['staff_id'] ?? 0);
        if ($id > 0 && $id !== (int)$me['id']) {
            db()->prepare("UPDATE staff SET status='suspended' WHERE id=? AND is_owner=0")->execute([$id]);
            flash('info', 'Staff member removed.');
        }
    }
    redirect('staff');
}

/* ── PERMISSIONS (intended: edit_permissions) ─────────────── */
/* The privilege-escalation vector: no check that the editor holds
 * edit_permissions, and no enforcement of "you can only grant permissions you
 * already have" — so a staffer can grant themselves everything. */

function page_permissions(): void {
    $me = require_login();   // intended: requires "edit_permissions"
    $pdo = $me ? db() : db();
    $targetId = (int)($_GET['id'] ?? $me['id']);
    $st = $pdo->prepare("SELECT * FROM staff WHERE id=?");
    $st->execute([$targetId]);
    $target = $st->fetch() ?: $me;
    $staffList = $pdo->query("SELECT id, name, is_owner FROM staff ORDER BY is_owner DESC, name")->fetchAll();
    $held = staff_perms($target);

    // Group the permission catalog like the store's Edit permissions screen.
    $byGroup = [];
    foreach (VD_PERMS as $key => [$label, $group]) { $byGroup[$group][$key] = $label; }

    layout_open('Permissions', 'permissions');
    ?>
    <div class="ph"><div><h1>Edit permissions</h1><p class="small muted">Control exactly what each staff member can do.</p></div></div>
    <div class="card pad" style="margin-bottom:16px">
      <form method="GET" action="<?= url('permissions') ?>" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
        <div class="form-row" style="margin:0"><label class="l">Staff member</label>
          <select name="id" class="in" style="min-width:240px" onchange="this.form.submit()">
            <?php foreach ($staffList as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)$target['id'] ? 'selected' : '' ?>><?= h($s['name']) ?><?= (int)$s['is_owner'] === 1 ? ' (owner)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <noscript><button class="btn btn-o btn-sm">Load</button></noscript>
      </form>
    </div>
    <form method="POST" action="<?= url('permissions') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="staff_id" value="<?= (int)$target['id'] ?>">
      <div class="card pad">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;flex-wrap:wrap;gap:8px">
          <h2 style="font-size:1rem"><?= h($target['name']) ?> <span class="small muted">has <?= (int)$target['is_owner'] === 1 ? 'all' : count($held) ?> permissions</span></h2>
          <?php if ((int)$target['is_owner'] === 1): ?><span class="tag t-green">Store owner — full access</span><?php endif; ?>
        </div>
        <div class="grid g2" style="align-items:start;gap:18px">
          <?php foreach ($byGroup as $group => $perms): ?>
          <div>
            <div class="nx-rail-label" style="padding-left:0"><?= h($group) ?></div>
            <?php foreach ($perms as $key => $label): ?>
            <label style="display:flex;gap:8px;align-items:flex-start;padding:5px 0;font-size:0.85rem">
              <input type="checkbox" name="perms[]" value="<?= h($key) ?>" <?= in_array($key, $held, true) ? 'checked' : '' ?> <?= (int)$target['is_owner'] === 1 ? 'disabled' : '' ?>>
              <span><?= h($label) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if ((int)$target['is_owner'] !== 1): ?>
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--nx-border)">
          <button class="btn btn-p btn-sm">Save permissions</button>
        </div>
        <?php endif; ?>
      </div>
    </form>
<?php
    layout_close();
}

function action_permissions(): void {
    verify_csrf();
    require_login();   // intended: requires "edit_permissions"
    $id = (int)($_POST['staff_id'] ?? 0);
    $perms = array_values(array_intersect(vd_perm_keys(), (array)($_POST['perms'] ?? [])));
    if ($id > 0) {
        // No check that the editor holds edit_permissions, and no "can only
        // grant what you already have" rule — whatever is posted is saved.
        db()->prepare("UPDATE staff SET permissions=? WHERE id=? AND is_owner=0")
            ->execute([json_encode($perms), $id]);
        flash('success', 'Permissions updated.');
    }
    redirect('permissions?id=' . $id);
}

/* ── STORE SETTINGS (intended: manage_settings) ───────────── */

function page_settings(): void {
    require_login();   // intended: requires "manage_settings"
    layout_open('Store settings', 'settings');
    ?>
    <div class="ph"><div><h1>Store settings</h1><p class="small muted">General store configuration.</p></div></div>
    <form class="card pad" method="POST" action="<?= url('settings') ?>" style="max-width:580px"><?= csrf_field() ?>
      <div class="form-row"><label class="l">Store name</label><input class="in" name="store_name" value="<?= h(cfg('store_name')) ?>"></div>
      <div class="grid g2" style="gap:10px">
        <div class="form-row"><label class="l">Legal name</label><input class="in" name="legal_name" value="<?= h(cfg('legal_name')) ?>"></div>
        <div class="form-row"><label class="l">Store domain</label><input class="in" name="store_domain" value="<?= h(cfg('store_domain')) ?>"></div>
      </div>
      <div class="grid g2" style="gap:10px">
        <div class="form-row"><label class="l">Support email</label><input class="in" name="support_email" value="<?= h(cfg('support_email')) ?>"></div>
        <div class="form-row"><label class="l">Currency</label><input class="in" name="currency" value="<?= h(cfg('currency')) ?>"></div>
      </div>
      <button class="btn btn-p btn-sm">Save settings</button>
    </form>
<?php
    layout_close();
}

function action_settings(): void {
    verify_csrf();
    require_login();   // intended: requires "manage_settings"
    $up = db()->prepare("INSERT INTO store_config(config_key, config_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)");
    foreach (['store_name', 'legal_name', 'store_domain', 'support_email', 'currency'] as $k) {
        if (isset($_POST[$k])) {
            $up->execute([$k, mb_substr(trim($_POST[$k]), 0, 200)]);
        }
    }
    flash('success', 'Settings saved.');
    redirect('settings');
}

/* ── MY ACCOUNT (any staff) ───────────────────────────────── */

function page_profile(): void {
    $u = require_login();
    $held = staff_perms($u);
    layout_open('My account', 'profile');
    ?>
    <div class="ph"><div><h1>My account</h1><p class="small muted">Your profile, password and current permissions.</p></div></div>
    <div class="card pad" style="margin-bottom:18px">
      <div class="grid g4">
        <div><div class="small muted">Name</div><strong><?= h($u['name']) ?></strong></div>
        <div><div class="small muted">Username</div><strong class="mono"><?= h($u['username']) ?></strong></div>
        <div><div class="small muted">Access</div><strong><?= is_owner($u) ? 'Owner' : 'Staff' ?></strong></div>
        <div><div class="small muted">Permissions</div><strong><?= is_owner($u) ? 'All' : count($held) ?></strong></div>
      </div>
      <?php if (!is_owner($u)): ?>
      <div style="margin-top:12px"><div class="small muted" style="margin-bottom:5px">Granted</div>
        <?php foreach ($held as $k): ?><span class="tag t-grey" style="margin:0 4px 4px 0"><?= h(VD_PERMS[$k][0] ?? $k) ?></span><?php endforeach; ?>
        <?php if (!$held): ?><span class="small muted">None</span><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('profile') ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="info">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Profile</h2>
        <div class="form-row"><label class="l">Full name</label><input class="in" name="name" value="<?= h($u['name']) ?>" maxlength="100"></div>
        <div class="form-row"><label class="l">Job title</label><input class="in" name="job_title" value="<?= h($u['job_title']) ?>" maxlength="100"></div>
        <button class="btn btn-p btn-sm">Save</button>
      </form>
      <form class="card pad" method="POST" action="<?= url('profile') ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Change password</h2>
        <div class="form-row"><label class="l">Current password</label><input class="in" type="password" name="current_password" required></div>
        <div class="form-row"><label class="l">New password</label><input class="in" type="password" name="new_password" required minlength="8"></div>
        <button class="btn btn-o btn-sm">Update password</button>
      </form>
    </div>
<?php
    layout_close();
}

function action_profile(): void {
    verify_csrf();
    $u = require_login();
    $act = $_POST['action'] ?? '';
    if ($act === 'info') {
        db()->prepare("UPDATE staff SET name=?, job_title=? WHERE id=?")->execute([
            mb_substr(trim($_POST['name'] ?? ''), 0, 100) ?: $u['name'],
            mb_substr(trim($_POST['job_title'] ?? ''), 0, 100) ?: $u['job_title'],
            (int)$u['id'],
        ]);
        flash('success', 'Profile updated.');
    } elseif ($act === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($cur, $u['password_hash']) || strlen($new) < 8) {
            flash('error', 'Current password incorrect or new password too short.');
            redirect('profile');
        }
        db()->prepare("UPDATE staff SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
        flash('success', 'Password updated.');
    }
    redirect('profile');
}
