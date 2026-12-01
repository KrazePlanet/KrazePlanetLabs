<?php
/* ══════════════ PUBLIC BANKING WEBSITE & AUTHENTICATION ══════════════ */

function page_home(): void {
    public_open('', '');
    ?>
<section class="fp-hero">
  <div class="container fp-hero-grid">
    <div>
      <div class="small mono" style="color:var(--fp-primary);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px">
        Digital Personal Banking
      </div>
      <h1 style="font-size:2rem;font-weight:700;letter-spacing:-0.03em;margin-bottom:14px">
        Everyday banking, instant transfers, and transparent financial control.
      </h1>
      <p style="color:var(--fp-ink-2);font-size:0.97rem;max-width:540px;margin-bottom:24px;line-height:1.65">
        Open a digital checking or high-yield reserve account in minutes. Manage virtual and physical debit cards, track real-time spending analytics, and download verified monthly statements from one unified portal.
      </p>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="<?= url('register') ?>" class="btn btn-p btn-lg">Open an Account</a>
        <a href="<?= url('login') ?>" class="btn btn-o btn-lg">Customer Sign In</a>
      </div>
      <div style="display:flex;gap:22px;margin-top:24px;padding-top:16px;border-top:1px solid var(--fp-border);flex-wrap:wrap;font-size:0.81rem;color:var(--fp-muted)">
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('shield', 14) ?> Real-time card freeze</span>
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('swap', 14) ?> Instant peer transfers</span>
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('file', 14) ?> Monthly e-statements</span>
      </div>
    </div>

    <div class="card pad" style="padding:22px">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
        <span class="small" style="font-weight:600;color:var(--fp-muted)">DIGITAL ACCOUNT OVERVIEW</span>
        <span class="tag t-green">Online Banking</span>
      </div>
      <div class="fp-bank-card cobalt" style="margin-bottom:16px">
        <div style="display:flex;justify-content:space-between;align-items:center">
          <span style="font-size:0.78rem;opacity:0.85">FinPay Everyday Checking</span>
          <span style="font-weight:700;font-size:0.9rem">VISA</span>
        </div>
        <div>
          <div style="font-size:1.45rem;font-weight:700;letter-spacing:-0.02em" class="num">$3,524.60</div>
          <div class="mono" style="font-size:0.78rem;opacity:0.85;margin-top:4px">••••  ••••  ••••  9315</div>
        </div>
      </div>
      <div style="display:flex;flex-direction:column;gap:8px">
        <?php foreach ([
            ['Northstar Cloud Inc.', 'Salary Deposit', '+$3,200.00', true],
            ['Pacific Grid Energy',  'Utilities Autopay', '-$142.50', false],
            ['FreshMarket Grocers',  'Card Purchase', '-$86.40', false],
        ] as [$name, $cat, $amt, $isCredit]): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 10px;border:1px solid var(--fp-border);border-radius:var(--fp-radius-sm);font-size:0.83rem">
          <div>
            <div style="font-weight:600"><?= h($name) ?></div>
            <div class="small muted"><?= h($cat) ?></div>
          </div>
          <span class="num" style="font-weight:600;color:<?= $isCredit ? 'var(--fp-green)' : 'var(--fp-ink)' ?>"><?= h($amt) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="ph">
      <div>
        <h2 class="sec-title">Banking Built for Clarity</h2>
        <p class="muted small">Core personal banking products with zero hidden maintenance fees.</p>
      </div>
      <a href="<?= url('personal-banking') ?>" class="btn btn-o btn-sm">Explore personal banking <?= icon('arrow', 13) ?></a>
    </div>

    <div class="grid g3">
      <div class="card pad">
        <div style="color:var(--fp-primary);margin-bottom:10px"><?= icon('bank', 22) ?></div>
        <h3 style="font-size:1rem;margin-bottom:6px">Checking &amp; Reserve Accounts</h3>
        <p class="small muted" style="margin-bottom:12px">Hold everyday funds in checking alongside high-yield savings vaults and travel currency sub-accounts.</p>
        <a href="<?= url('accounts-info') ?>" class="small" style="font-weight:600">Account specifications →</a>
      </div>
      <div class="card pad">
        <div style="color:var(--fp-primary);margin-bottom:10px"><?= icon('card', 22) ?></div>
        <h3 style="font-size:1rem;margin-bottom:6px">Virtual &amp; Physical Cards</h3>
        <p class="small muted" style="margin-bottom:12px">Issue single-purpose virtual cards for online checkout, set monthly spending caps, or freeze cards in one click.</p>
        <a href="<?= url('cards-payments') ?>" class="small" style="font-weight:600">Cards &amp; payments →</a>
      </div>
      <div class="card pad">
        <div style="color:var(--fp-primary);margin-bottom:10px"><?= icon('file', 22) ?></div>
        <h3 style="font-size:1rem;margin-bottom:6px">Statements &amp; Spending Analytics</h3>
        <p class="small muted" style="margin-bottom:12px">Categorized monthly spending summaries, searchable transaction receipts, and downloadable account statements.</p>
        <a href="<?= url('login') ?>" class="small" style="font-weight:600">Sign in to portal →</a>
      </div>
    </div>
  </div>
</section>

<section class="sec" style="background:var(--fp-surface);border-top:1px solid var(--fp-border);border-bottom:1px solid var(--fp-border)">
  <div class="container">
    <h2 class="sec-title">Account Tiers &amp; Transparent Terms</h2>
    <p class="sec-sub">Standardized limits and rates across FinPay personal accounts.</p>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead>
          <tr>
            <th>Account Product</th>
            <th>Currency</th>
            <th>Annual Yield</th>
            <th>Monthly Outgoing Limit</th>
            <th>Maintenance Fee</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td style="font-weight:600">Everyday Checking</td>
            <td class="mono">USD</td>
            <td class="mono">0.40% APY</td>
            <td class="mono">$10,000.00</td>
            <td class="mono">$0 / month</td>
          </tr>
          <tr>
            <td style="font-weight:600">Reserve Savings Vault</td>
            <td class="mono">USD</td>
            <td class="mono">4.25% APY</td>
            <td class="mono">Unlimited internal</td>
            <td class="mono">$0 / month</td>
          </tr>
          <tr>
            <td style="font-weight:600">Multi-Currency Travel</td>
            <td class="mono">EUR / GBP</td>
            <td class="mono">1.10% APY</td>
            <td class="mono">€10,000.00</td>
            <td class="mono">$0 / month</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_personal_banking(): void {
    public_open('Personal Banking Services', 'personal-banking');
    ?>
<section class="fp-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--fp-primary);font-weight:600;margin-bottom:4px">PERSONAL BANKING</div>
    <h1>Personal Banking Services</h1>
    <p class="muted" style="max-width:680px">Flexible checking, automated savings vaults, direct payroll deposit, and bill payments designed for daily money management.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="margin-bottom:28px">
      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:8px">Everyday Checking &amp; Direct Deposit</h2>
        <p class="small muted" style="line-height:1.65;margin-bottom:14px">
          Receive payroll and client payouts directly via routing and account numbers. Track incoming credits and outgoing card purchases in real time with itemized merchant receipts.
        </p>
        <ul style="padding-left:18px;font-size:0.84rem;color:var(--fp-ink-2);line-height:1.8">
          <li>Instant peer-to-peer FinPay transfers</li>
          <li>Saved beneficiary management for recurring payees</li>
          <li>Automated monthly account statements in CSV and printable formats</li>
        </ul>
      </div>
      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:8px">Reserve Savings &amp; Goal Vaults</h2>
        <p class="small muted" style="line-height:1.65;margin-bottom:14px">
          Separate long-term reserves from daily spending balances while earning competitive monthly interest credited directly to your savings balance.
        </p>
        <ul style="padding-left:18px;font-size:0.84rem;color:var(--fp-ink-2);line-height:1.8">
          <li>4.25% APY compounded and credited monthly</li>
          <li>Zero-fee instant transfers between checking and reserve accounts</li>
          <li>Separate statement ledger per account</li>
        </ul>
      </div>
    </div>

    <div class="card pad" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
      <div>
        <h2 style="font-size:1rem;margin-bottom:3px">Ready to manage your banking online?</h2>
        <p class="small muted">Open a FinPay personal account in less than two minutes.</p>
      </div>
      <div style="display:flex;gap:10px">
        <a href="<?= url('accounts-info') ?>" class="btn btn-o btn-sm">Compare Accounts</a>
        <a href="<?= url('register') ?>" class="btn btn-p btn-sm">Open an Account</a>
      </div>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_accounts_info(): void {
    public_open('Digital Account Information', 'accounts-info');
    ?>
<section class="fp-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--fp-primary);font-weight:600;margin-bottom:4px">DIGITAL ACCOUNTS</div>
    <h1>Digital Account Information</h1>
    <p class="muted" style="max-width:680px">Unified multi-account architecture with instant internal transfers, IBAN and ACH routing support, and auditable statements.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g3" style="margin-bottom:28px">
      <div class="card pad">
        <span class="tag t-blue" style="margin-bottom:10px">Checking</span>
        <h2 style="font-size:1.05rem;margin-bottom:6px">Everyday Checking</h2>
        <div style="font-size:1.4rem;font-weight:700;margin-bottom:8px">$0 <span class="small muted" style="font-weight:400">/ month</span></div>
        <p class="small muted" style="margin-bottom:14px">Built for daily card purchases, direct deposits, and domestic transfers.</p>
        <ul style="list-style:none;font-size:0.83rem;color:var(--fp-ink-2);line-height:1.85">
          <li>• Unique account &amp; IBAN identifiers</li>
          <li>• Physical &amp; virtual debit cards linked</li>
          <li>• Monthly cycle statements</li>
        </ul>
      </div>
      <div class="card pad">
        <span class="tag t-green" style="margin-bottom:10px">Savings</span>
        <h2 style="font-size:1.05rem;margin-bottom:6px">Reserve Savings</h2>
        <div style="font-size:1.4rem;font-weight:700;margin-bottom:8px">4.25% <span class="small muted" style="font-weight:400">APY</span></div>
        <p class="small muted" style="margin-bottom:14px">Dedicated high-yield reserve account with instant liquidity to checking.</p>
        <ul style="list-style:none;font-size:0.83rem;color:var(--fp-ink-2);line-height:1.85">
          <li>• Monthly interest payout</li>
          <li>• No minimum balance penalty</li>
          <li>• Dedicated reserve card option</li>
        </ul>
      </div>
      <div class="card pad">
        <span class="tag t-grey" style="margin-bottom:10px">Multi-Currency</span>
        <h2 style="font-size:1.05rem;margin-bottom:6px">EUR Travel Account</h2>
        <div style="font-size:1.4rem;font-weight:700;margin-bottom:8px">0% <span class="small muted" style="font-weight:400">FX markup</span></div>
        <p class="small muted" style="margin-bottom:14px">Hold Euro balances alongside USD accounts for international travel and billing.</p>
        <ul style="list-style:none;font-size:0.83rem;color:var(--fp-ink-2);line-height:1.85">
          <li>• Dedicated EUR IBAN</li>
          <li>• Real-time balance visibility</li>
          <li>• Instant account opening in dashboard</li>
        </ul>
      </div>
    </div>

    <div class="card">
      <div class="card-hdr"><h2>Electronic Statement &amp; Reporting Standards</h2></div>
      <div class="pad">
        <div class="fp-kv-grid">
          <div><div class="fp-kv-label">Statement Frequency</div><div class="fp-kv-val">Monthly &amp; Cycle-to-Date</div></div>
          <div><div class="fp-kv-label">Export Formats</div><div class="fp-kv-val">Printable PDF Sheet &amp; CSV Ledger</div></div>
          <div><div class="fp-kv-label">Routing Support</div><div class="fp-kv-val mono">ACH 021000914 / IBAN</div></div>
          <div><div class="fp-kv-label">Balance Privacy</div><div class="fp-kv-val">One-click dashboard balance masking</div></div>
        </div>
      </div>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_cards_payments(): void {
    public_open('Cards & Payment Services', 'cards-payments');
    ?>
<section class="fp-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--fp-primary);font-weight:600;margin-bottom:4px">CARDS &amp; TRANSFERS</div>
    <h1>Cards &amp; Payment Services</h1>
    <p class="muted" style="max-width:680px">Control virtual and physical Visa/Mastercard debit cards, manage beneficiaries, and send instant account transfers.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="margin-bottom:24px">
      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:10px">Granular Card Controls</h2>
        <p class="small muted" style="line-height:1.65;margin-bottom:12px">
          Every FinPay debit card includes real-time controls right inside your customer portal so you decide how and where your card can be charged.
        </p>
        <div class="tbl-wrap">
          <table class="tbl">
            <tbody>
              <tr><td style="font-weight:600">Instant Freeze / Unfreeze</td><td class="small muted">Temporarily lock lost or unused cards immediately</td></tr>
              <tr><td style="font-weight:600">Online Payment Toggle</td><td class="small muted">Disable card-not-present e-commerce transactions</td></tr>
              <tr><td style="font-weight:600">International Toggle</td><td class="small muted">Restrict cross-border charges when not travelling</td></tr>
              <tr><td style="font-weight:600">Spending Limits</td><td class="small muted">Adjust monthly card caps from your Cards workspace</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:10px">Payment &amp; Transfer Channels</h2>
        <p class="small muted" style="line-height:1.65;margin-bottom:12px">
          Send funds cleanly to saved beneficiaries, internal FinPay accounts, or utility billers with instant ledger confirmation.
        </p>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Transfer Method</th><th>Processing Speed</th><th>Fee</th></tr></thead>
            <tbody>
              <tr><td style="font-weight:600">Own-Account Transfer</td><td class="small muted">Instant</td><td class="mono">$0.00</td></tr>
              <tr><td style="font-weight:600">FinPay Peer Transfer</td><td class="small muted">Instant</td><td class="mono">$0.00</td></tr>
              <tr><td style="font-weight:600">External Beneficiary ACH</td><td class="small muted">Same / Next business day</td><td class="mono">$0.00</td></tr>
              <tr><td style="font-weight:600">Utility &amp; Bill Pay</td><td class="small muted">Same business day</td><td class="mono">$0.00</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_help(): void {
    $u = user();
    $u ? app_open('Help & Support', 'help') : public_open('Help & Support', 'help');
    ?>
<section class="<?= $u ? '' : 'fp-page-band' ?>" style="<?= $u ? 'margin-bottom:22px' : '' ?>">
  <div class="<?= $u ? '' : 'container' ?>">
    <div class="small mono" style="color:var(--fp-primary);font-weight:600;margin-bottom:4px">CUSTOMER SUPPORT</div>
    <h1 style="font-size:1.45rem;font-weight:700">Help &amp; Support</h1>
    <p class="muted small">Answers to common banking questions and direct support ticket submission.</p>
  </div>
</section>

<div class="<?= $u ? '' : 'container sec' ?>">
  <div class="grid g2" style="align-items:start;gap:24px">
    <div style="display:flex;flex-direction:column;gap:14px">
      <div class="card pad">
        <h2 style="font-size:1rem;margin-bottom:12px">Frequently Asked Questions</h2>
        <?php foreach ([
            ['How do I download my monthly account statement?', 'Sign in to your banking portal, open the Statements section, and select View or Download CSV for any monthly billing period.'],
            ['How fast are internal FinPay transfers?', 'Transfers between your own FinPay accounts or to another FinPay account number settle immediately and appear in History right away.'],
            ['What should I do if I misplace my debit card?', 'Open the Cards page inside your dashboard and click Freeze Card. You can unfreeze it anytime if found.'],
            ['How can I adjust my monthly transfer limit?', 'Navigate to Account Settings in the top-right gear menu to review or adjust your monthly outgoing transfer cap.'],
        ] as [$q, $a]): ?>
        <div style="padding:10px 0;border-bottom:1px solid var(--fp-border)">
          <div style="font-weight:600;font-size:0.88rem;margin-bottom:3px"><?= h($q) ?></div>
          <div class="small muted"><?= h($a) ?></div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="card pad">
        <h3 style="font-size:0.95rem;margin-bottom:8px">Support Channels</h3>
        <div class="small muted" style="line-height:1.75">
          <div>Customer Care Phone: <span class="mono">+1 (800) 555-0194</span> (Mon – Sat, 8:00 AM – 8:00 PM)</div>
          <div>Support Email: <span class="mono">support@finpay.example</span></div>
          <div>Operations Office: 540 Market Terrace, San Francisco, CA</div>
        </div>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('help') ?>">
      <?= csrf_field() ?>
      <h2 style="font-size:1rem;margin-bottom:14px">Submit a Support Request</h2>
      <div class="form-row"><label class="l">Full Name</label><input class="in" name="name" required maxlength="100" value="<?= h($u['name'] ?? '') ?>"></div>
      <div class="form-row"><label class="l">Email Address</label><input class="in" type="email" name="email" required maxlength="190" value="<?= h($u['email'] ?? '') ?>"></div>
      <div class="form-row">
        <label class="l">Topic</label>
        <select class="in" name="topic">
          <option>Account &amp; Balance Inquiry</option>
          <option>Transfers &amp; Payments</option>
          <option>Debit Cards &amp; Limits</option>
          <option>Statements &amp; Tax Documents</option>
          <option>Security &amp; Login</option>
        </select>
      </div>
      <div class="form-row"><label class="l">Message</label><textarea class="in" name="message" rows="4" required maxlength="2000"></textarea></div>
      <button class="btn btn-p btn-block">Send Support Request</button>
    </form>
  </div>
</div>
<?php
    $u ? app_close() : public_close();
}

function action_help(): void {
    verify_csrf();
    $u = user();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $topic = trim($_POST['topic'] ?? 'General');
    $msg   = trim($_POST['message'] ?? '');

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $msg === '') {
        flash('error', 'Please enter your name, a valid email address, and your message.');
        redirect('help');
    }

    db()->prepare("INSERT INTO support_tickets(user_id,name,email,topic,message) VALUES(?,?,?,?,?)")
        ->execute([$u ? (int)$u['id'] : null, mb_substr($name, 0, 100), mb_substr($email, 0, 190), mb_substr($topic, 0, 80), mb_substr($msg, 0, 2000)]);
    flash('success', 'Support ticket #' . db()->lastInsertId() . ' created. Our support team will respond shortly.');
    redirect('help');
}

/* ══════════════ AUTHENTICATION PAGES & ACTIONS ══════════════ */
function auth_box_open(string $title, string $sub): void {
    public_open($title);
    ?>
<div class="container" style="max-width:440px;padding:46px 20px">
  <div class="card pad" style="padding:26px">
    <h1 style="font-size:1.3rem;font-weight:700;margin-bottom:4px"><?= h($title) ?></h1>
    <p class="muted small" style="margin-bottom:20px"><?= h($sub) ?></p>
<?php
}

function auth_box_close(): void {
    echo "  </div>\n</div>\n";
    public_close();
}

function page_login(): void {
    $u = user();
    if ($u) {
        redirect($u['role'] === 'admin' ? 'admin' : 'app');
    }
    auth_box_open('Sign in to FinPay', 'Access your accounts, transfers, cards, and statements.');
    ?>
    <form method="POST" action="<?= url('login') ?>">
      <?= csrf_field() ?>
      <div class="form-row">
        <label class="l" for="fp-email">Email address</label>
        <input id="fp-email" class="in" type="email" name="email" required autofocus autocomplete="username">
      </div>
      <div class="form-row">
        <label class="l" for="fp-pass">Password</label>
        <input id="fp-pass" class="in" type="password" name="password" required autocomplete="current-password">
      </div>
      <div style="text-align:right;margin:-4px 0 16px" class="small">
        <a href="<?= url('forgot-password') ?>">Forgot password?</a>
      </div>
      <button class="btn btn-p btn-block btn-lg">Sign in</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px">
      New to FinPay? <a href="<?= url('register') ?>">Open a personal account</a>
    </p>
<?php
    auth_box_close();
}

function action_login(): void {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $st = db()->prepare("SELECT * FROM users WHERE email=?");
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || ($u['status'] ?? 'active') !== 'active' || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        audit_log('LOGIN_FAILED', '/login', 'denied', 'Failed sign-in for ' . $email);
        flash('error', 'Incorrect email or password, or account unavailable.');
        redirect('login');
    }

    session_regenerate_id(true);
    $_SESSION['fp_uid'] = (int)$u['id'];
    audit_log('LOGIN_SUCCESS', '/login', 'allowed', 'Customer session started');

    $next = $_SESSION['after_login'] ?? '';
    unset($_SESSION['after_login']);
    if (is_string($next) && preg_match('#^' . preg_quote(BASE, '#') . '/(app|admin)(/[A-Za-z0-9/_-]*)?(\?[A-Za-z0-9=&_-]*)?$#', $next)) {
        header('Location: ' . $next);
        exit;
    }

    redirect($u['role'] === 'admin' ? 'admin' : 'app');
}

function page_register(): void {
    if (user()) redirect('app');
    auth_box_open('Open a FinPay Account', 'Create your digital checking account and debit card.');
    ?>
    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l">Full Legal Name</label><input class="in" name="name" required maxlength="100" autocomplete="name"></div>
      <div class="form-row"><label class="l">Email Address</label><input class="in" type="email" name="email" required maxlength="190" autocomplete="email"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Phone Number</label><input class="in" name="phone" required maxlength="30" placeholder="+1 (555) 010-0000"></div>
        <div class="form-row"><label class="l">Date of Birth</label><input class="in" type="date" name="dob" required max="<?= date('Y-m-d', strtotime('-18 years')) ?>"></div>
      </div>
      <div class="form-row"><label class="l">City</label><input class="in" name="city" required maxlength="80"></div>
      <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8" autocomplete="new-password"></div>
      <div class="form-row"><label class="l">Confirm Password</label><input class="in" type="password" name="password2" required minlength="8" autocomplete="new-password"></div>
      <label class="small muted" style="display:flex;gap:8px;align-items:flex-start;margin-bottom:16px">
        <input type="checkbox" required style="margin-top:3px">
        <span>I agree to the FinPay Digital Account Terms and Electronic Statement delivery.</span>
      </label>
      <button class="btn btn-p btn-block btn-lg">Create Account</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px">Already a customer? <a href="<?= url('login') ?>">Sign in</a></p>
<?php
    auth_box_close();
}

function action_register(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $dob   = $_POST['dob'] ?? '';
    $city  = trim($_POST['city'] ?? '');
    $pw    = $_POST['password'] ?? '';

    $err = match (true) {
        $name === '' || mb_strlen($name) > 100                             => 'Please enter your full name.',
        !filter_var($email, FILTER_VALIDATE_EMAIL)                         => 'Please enter a valid email address.',
        $phone === ''                                                      => 'Please enter a phone number.',
        !DateTime::createFromFormat('Y-m-d', $dob)                         => 'Please enter a valid date of birth.',
        strlen($pw) < 8                                                    => 'Password must be at least 8 characters.',
        $pw !== ($_POST['password2'] ?? '')                                => 'Passwords do not match.',
        default                                                            => null,
    };

    if (!$err) {
        $st = db()->prepare("SELECT 1 FROM users WHERE email=?");
        $st->execute([$email]);
        if ($st->fetchColumn()) {
            $err = 'An account with this email is already registered.';
        }
    }
    if ($err) {
        flash('error', $err);
        redirect('register');
    }

    $pdo = db();
    $custRef = 'FP-' . mt_rand(890000, 999999);
    $pdo->prepare(
        "INSERT INTO users(customer_ref,name,email,password_hash,role,phone,dob,city) VALUES(?,?,?,?,'customer',?,?,?)"
    )->execute([$custRef, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $phone, $dob, $city]);
    $newUid = (int)$pdo->lastInsertId();

    $last4 = str_pad((string)mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    $acctNo = '4091-' . mt_rand(1000, 9999) . '-' . $last4;
    $iban   = 'FP55FINP0010' . str_replace('-', '', $acctNo);
    $pdo->prepare(
        "INSERT INTO accounts(user_id,account_name,account_type,account_number,iban,routing_number,currency,balance,interest_rate)
         VALUES(?,'Everyday Checking','checking',?,?,'021000914','USD',1500.00,0.40)"
    )->execute([$newUid, $acctNo, $iban]);
    $newAid = (int)$pdo->lastInsertId();

    $pdo->prepare(
        "INSERT INTO cards(user_id,account_id,card_label,card_type,network,last4,expiry,theme)
         VALUES(?,?,'FinPay Virtual Debit','virtual','Visa',?,'09/29','cobalt')"
    )->execute([$newUid, $newAid, $last4]);

    $pdo->prepare(
        "INSERT INTO transactions(account_id,user_id,tx_ref,direction,tx_type,category,counterparty,counterparty_account,description,amount,balance_after,status,occurred_at)
         VALUES(?,?,?,'credit','Deposit','Opening Bonus','FinPay Welcome Credit','INT-0001','Initial checking account funding',1500.00,1500.00,'completed',NOW())"
    )->execute([$newAid, $newUid, 'FP-TX-OPEN-' . $newUid]);

    $pdo->prepare(
        "INSERT INTO statements(account_id,user_id,statement_ref,period_label,period_start,period_end,opening_balance,total_credits,total_debits,closing_balance,generated_at)
         VALUES(?,?,?,?,?,?,0.00,1500.00,0.00,1500.00,NOW())"
    )->execute([$newAid, $newUid, 'STMT-' . date('Ym') . '-' . $last4, date('F Y') . ' (Cycle-to-Date)', date('Y-m-01'), date('Y-m-d')]);

    $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read,created_at) VALUES(?,'account','Welcome to FinPay','Your Everyday Checking account is active with $1,500.00 opening balance.',0,NOW())")
        ->execute([$newUid]);

    session_regenerate_id(true);
    $_SESSION['fp_uid'] = $newUid;
    audit_log('CUSTOMER_REGISTERED', '/register', 'allowed', 'Customer ' . $custRef);
    flash('success', 'Your FinPay checking account is ready.');
    redirect('app');
}

function page_forgot(): void {
    auth_box_open('Reset Password', 'Enter your registered email to receive recovery instructions.');
    ?>
    <form method="POST" action="<?= url('forgot-password') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l">Email address</label><input class="in" type="email" name="email" required></div>
      <button class="btn btn-p btn-block">Send reset link</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px"><a href="<?= url('login') ?>">Back to sign in</a></p>
<?php
    auth_box_close();
}

function action_forgot(): void {
    verify_csrf();
    flash('info', 'If an account matches that email, password recovery instructions have been sent.');
    redirect('login');
}

function action_logout(): void {
    verify_csrf();
    audit_log('LOGOUT', '/logout', 'info', 'Session ended');
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}
