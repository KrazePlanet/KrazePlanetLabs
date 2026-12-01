<?php
/* ══════════════ FINPAY CUSTOMER BANKING APPLICATION ══════════════ */

function user_accounts(int $uid): array {
    $st = db()->prepare("SELECT * FROM accounts WHERE user_id=? ORDER BY id ASC");
    $st->execute([$uid]);
    return $st->fetchAll();
}

function app_dashboard(): void {
    $u = require_login();
    if ($u['role'] === 'admin') redirect('admin');
    $uid = (int)$u['id'];
    $pdo = db();

    $accounts = user_accounts($uid);
    $cardsByAcct = [];
    $stCards = $pdo->prepare("SELECT * FROM cards WHERE user_id=? ORDER BY id ASC");
    $stCards->execute([$uid]);
    foreach ($stCards->fetchAll() as $c) {
        $cardsByAcct[(int)$c['account_id']][] = $c;
    }

    $stBen = $pdo->prepare("SELECT * FROM beneficiaries WHERE user_id=? ORDER BY is_quick DESC, id ASC LIMIT 2");
    $stBen->execute([$uid]);
    $quickBens = $stBen->fetchAll();

    $stTx = $pdo->prepare(
        "SELECT t.*, a.currency, a.account_name
         FROM transactions t
         JOIN accounts a ON a.id = t.account_id
         WHERE t.user_id=?
         ORDER BY t.occurred_at DESC, t.id DESC
         LIMIT 9"
    );
    $stTx->execute([$uid]);
    $recentTx = $stTx->fetchAll();

    // Monthly outgoing transfer / spending stats
    $monthStart = date('Y-m-01 00:00:00');
    $stOut = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE user_id=? AND direction='debit' AND tx_type IN ('Transfer','Bill Payment') AND occurred_at >= ?");
    $stOut->execute([$uid, $monthStart]);
    $monthlyTransfers = (float)$stOut->fetchColumn();
    $limit = max(1.0, (float)$u['monthly_transfer_limit']);
    $limitPct = min(100, round(($monthlyTransfers / $limit) * 100));

    $stSpend = $pdo->prepare(
        "SELECT category, SUM(amount) AS total
         FROM transactions
         WHERE user_id=? AND direction='debit' AND occurred_at >= ?
         GROUP BY category
         ORDER BY total DESC"
    );
    $stSpend->execute([$uid, $monthStart]);
    $spendCats = $stSpend->fetchAll();
    $totalSpend = array_sum(array_map(fn($r) => (float)$r['total'], $spendCats));
    $catColors = ['#2563EB', '#0EA5E9', '#10B981', '#F59E0B', '#6366F1', '#EC4899'];

    // Group recent history by date label
    $grouped = [];
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    foreach ($recentTx as $tx) {
        $d = substr($tx['occurred_at'], 0, 10);
        $lbl = match ($d) {
            $today     => 'Today, ' . date('d F', strtotime($d)),
            $yesterday => 'Yesterday, ' . date('d F', strtotime($d)),
            default    => date('d F Y', strtotime($d)),
        };
        $grouped[$lbl][] = $tx;
    }

    app_open('Dashboard', 'app');
    ?>
    <div class="fp-dash-grid">
      <!-- LEFT COLUMN: ACCOUNTS RAIL -->
      <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
          <h1 style="font-size:1.18rem;font-weight:700">Accounts</h1>
          <a href="<?= url('app/accounts') ?>" class="fp-icon-btn" title="Open New Account"><?= icon('plus', 17) ?></a>
        </div>

        <?php foreach ($accounts as $ac):
          $acCards = $cardsByAcct[(int)$ac['id']] ?? [];
        ?>
        <a href="<?= url('app/accounts/view?id=' . (int)$ac['id']) ?>" class="fp-acct-card">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:8px">
            <div>
              <div class="fp-acct-bal" data-balance><?= money((float)$ac['balance'], $ac['currency']) ?></div>
              <div class="small muted"><?= h($ac['account_name']) ?></div>
            </div>
            <span class="mono small muted"><?= h($ac['currency']) ?></span>
          </div>
          <?php if ($acCards): ?>
          <div class="fp-mini-cards">
            <?php foreach (array_slice($acCards, 0, 2) as $cd): ?>
            <div class="fp-mini-card <?= h($cd['theme']) ?>">
              <span style="opacity:0.85"><?= h($cd['network']) ?></span>
              <span class="mono"><?= h($cd['last4']) ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </a>
        <?php endforeach; ?>

        <div style="padding:8px 4px;display:flex;flex-direction:column;gap:8px;margin-top:6px">
          <button type="button" id="fp-toggle-balance" class="btn btn-o btn-sm" style="justify-content:flex-start;border-color:transparent;background:transparent;padding-left:6px">
            <?= icon('eye-off', 15) ?> <span id="fp-hide-label">Hide balance</span>
          </button>
          <a href="<?= url('app/statements') ?>" class="btn btn-o btn-sm" style="justify-content:flex-start;border-color:transparent;background:transparent;padding-left:6px">
            <?= icon('file', 15) ?> <span>Monthly statements</span>
          </a>
        </div>
      </div>

      <!-- CENTER COLUMN: SEARCH, ACTIONS, LIMITS & SPENDING -->
      <div>
        <form method="GET" action="<?= url('app/history') ?>" class="fp-search-bar">
          <?= icon('search', 16) ?>
          <input class="in" name="q" placeholder="Search transactions, payees, or references...">
        </form>

        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
          <h2 style="font-size:1.05rem;font-weight:700">Actions</h2>
          <a href="<?= url('app/payments') ?>" class="small" style="font-weight:600">All actions</a>
        </div>

        <div class="grid g2" style="gap:12px;margin-bottom:14px">
          <a href="<?= url('app/payments') ?>" class="fp-action-tile">
            <div style="font-weight:600;font-size:0.9rem">Transfer</div>
            <div class="fp-action-icon"><?= icon('send', 14) ?></div>
          </a>
          <a href="<?= url('app/payments?tab=deposit') ?>" class="fp-action-tile">
            <div style="font-weight:600;font-size:0.9rem">Deposit / Receive</div>
            <div class="fp-action-icon"><?= icon('swap', 14) ?></div>
          </a>
          <?php foreach ($quickBens as $qb): ?>
          <a href="<?= url('app/payments?ben=' . (int)$qb['id']) ?>" class="fp-action-tile">
            <div style="font-weight:600;font-size:0.9rem">Send to <?= h($qb['nickname'] ?: explode(' ', $qb['name'])[0]) ?></div>
            <div class="fp-action-icon" style="background:var(--fp-primary-soft);color:var(--fp-primary)"><?= h(initials($qb['name'])) ?></div>
          </a>
          <?php endforeach; ?>
        </div>

        <div class="grid g2" style="gap:12px;margin-bottom:14px">
          <div class="card pad">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
              <strong style="font-size:0.88rem">Outgoing Transfers</strong>
              <a href="<?= url('app/settings') ?>" class="muted" title="Adjust Limit"><?= icon('settings', 14) ?></a>
            </div>
            <div class="small muted" style="margin-bottom:8px">Monthly limit</div>
            <div style="display:flex;justify-content:space-between;align-items:baseline;font-size:0.85rem">
              <strong class="num" data-balance><?= money($monthlyTransfers) ?></strong>
              <span class="small muted num">of <?= money($limit) ?></span>
            </div>
            <div class="fp-progress">
              <div class="fp-progress-bar" style="width:<?= $limitPct ?>%"></div>
            </div>
            <div class="small muted">Resets on <?= date('M 1', strtotime('first day of next month')) ?></div>
          </div>

          <div class="card pad">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
              <strong style="font-size:0.88rem">Spending in <?= date('F') ?></strong>
              <a href="<?= url('app/analytics') ?>" class="small" style="font-weight:600">Details</a>
            </div>
            <div style="font-size:1.25rem;font-weight:700;margin:10px 0 8px" class="num" data-balance><?= money($totalSpend) ?></div>
            <div class="fp-progress" style="height:8px">
              <?php if ($totalSpend > 0): foreach (array_slice($spendCats, 0, 5) as $idx => $sc):
                $pct = max(4, round(((float)$sc['total'] / $totalSpend) * 100));
              ?>
                <div style="width:<?= $pct ?>%;background:<?= $catColors[$idx % count($catColors)] ?>" title="<?= h($sc['category'] . ': ' . money((float)$sc['total'])) ?>"></div>
              <?php endforeach; endif; ?>
            </div>
            <div class="small muted">
              <?= $spendCats ? h($spendCats[0]['category']) . ' is top category' : 'No spending recorded this month' ?>
            </div>
          </div>
        </div>

        <div class="card pad" style="background:var(--fp-navy);color:#FFFFFF;display:flex;justify-content:space-between;align-items:center;gap:14px">
          <div>
            <div style="font-weight:600;font-size:0.95rem;margin-bottom:2px">Protect your account</div>
            <div class="small" style="color:#CBD5E1">
              <?= !empty($u['two_fa_enabled']) ? 'Two-factor verification is enabled on your profile.' : 'Enable two-factor verification to protect card purchases and transfers.' ?>
            </div>
          </div>
          <a href="<?= url('app/settings') ?>" class="btn btn-p btn-sm"><?= !empty($u['two_fa_enabled']) ? 'Security' : 'Enable 2FA' ?></a>
        </div>
      </div>

      <!-- RIGHT COLUMN: HISTORY TIMELINE -->
      <div class="fp-dash-history">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px">
          <h2 style="font-size:1.15rem;font-weight:700">History</h2>
          <a href="<?= url('app/history') ?>" class="small" style="font-weight:600">View all</a>
        </div>

        <div class="card" style="overflow:hidden">
          <?php if (!$grouped): ?>
            <div class="empty">No transactions recorded yet.</div>
          <?php else: ?>
            <?php foreach ($grouped as $dateLbl => $items): ?>
              <div style="padding:12px 16px 4px;font-size:0.77rem;font-weight:600;color:var(--fp-muted)"><?= h($dateLbl) ?></div>
              <?php foreach ($items as $tx): ?>
              <a href="<?= url('app/transactions/view?id=' . (int)$tx['id']) ?>" class="fp-tx-row">
                <div style="display:flex;align-items:center;gap:11px;min-width:0">
                  <div class="fp-tx-icon"><?= h(initials($tx['counterparty'])) ?></div>
                  <div style="min-width:0">
                    <div style="font-weight:600;font-size:0.86rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($tx['counterparty']) ?></div>
                    <div class="small muted"><?= h($tx['tx_type']) ?> · <?= h($tx['category']) ?></div>
                  </div>
                </div>
                <div class="fp-tx-amt <?= $tx['direction'] === 'credit' ? 'credit' : '' ?>">
                  <div data-balance><?= money((float)$tx['amount'], $tx['currency'], true, $tx['direction']) ?></div>
                  <div class="small muted" style="font-weight:400;font-size:0.72rem"><?= date('g:i A', strtotime($tx['occurred_at'])) ?></div>
                </div>
              </a>
              <?php endforeach; ?>
            <?php endforeach; ?>
          <?php endif; ?>
          <div style="padding:12px 16px;border-top:1px solid var(--fp-border)">
            <a href="<?= url('app/history') ?>" class="btn btn-soft btn-block btn-sm">All operations</a>
          </div>
        </div>
      </div>
    </div>
<?php
    app_close();
}

function app_accounts(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $accounts = user_accounts($uid);
    $totalUsd = 0.0;
    foreach ($accounts as $ac) {
        if ($ac['currency'] === 'USD') $totalUsd += (float)$ac['balance'];
    }

    app_open('Accounts', 'app/accounts');
    ?>
    <div class="ph">
      <div>
        <h1>Accounts &amp; Balances</h1>
        <p class="muted small">Overview of your active checking, reserve savings, and currency accounts.</p>
      </div>
      <div style="text-align:right">
        <div class="small muted">Total USD Balance</div>
        <div style="font-size:1.35rem;font-weight:700" class="num" data-balance><?= money($totalUsd) ?></div>
      </div>
    </div>

    <div class="grid g3" style="margin-bottom:22px">
      <?php foreach ($accounts as $ac): ?>
      <div class="card pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:14px">
        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <span class="tag t-blue"><?= h(ucwords(str_replace('_', ' ', $ac['account_type']))) ?></span>
            <?= status_tag($ac['status']) ?>
          </div>
          <h2 style="font-size:1.02rem;font-weight:700"><?= h($ac['account_name']) ?></h2>
          <div style="font-size:1.5rem;font-weight:700;margin:8px 0" class="num" data-balance><?= money((float)$ac['balance'], $ac['currency']) ?></div>
          <div class="small muted mono">Acct: <?= h($ac['account_number']) ?></div>
          <div class="small muted">APY: <?= number_format((float)$ac['interest_rate'], 2) ?>%</div>
        </div>
        <div style="display:flex;gap:8px;padding-top:12px;border-top:1px solid var(--fp-border)">
          <a href="<?= url('app/accounts/view?id=' . (int)$ac['id']) ?>" class="btn btn-o btn-sm" style="flex:1">Account Details</a>
          <a href="<?= url('app/payments?from=' . (int)$ac['id']) ?>" class="btn btn-p btn-sm">Transfer</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/accounts') ?>" style="max-width:640px">
      <?= csrf_field() ?>
      <h2 style="font-size:1rem;margin-bottom:12px">Open an Additional Sub-Account</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Account Label</label><input class="in" name="account_name" required maxlength="80" placeholder="e.g. Emergency Reserve"></div>
        <div class="form-row"><label class="l">Account Type</label><select class="in" name="account_type"><option value="savings">Reserve Savings (4.25% APY)</option><option value="checking">Checking (0.40% APY)</option><option value="multi_currency">Travel Currency</option></select></div>
        <div class="form-row"><label class="l">Currency</label><select class="in" name="currency"><option value="USD">USD ($)</option><option value="EUR">EUR (€)</option><option value="GBP">GBP (£)</option></select></div>
      </div>
      <button class="btn btn-p btn-sm">Open Sub-Account</button>
    </form>
<?php
    app_close();
}

function action_open_account(): void {
    $u = require_login();
    verify_csrf();
    $name = trim($_POST['account_name'] ?? '');
    $type = in_array($_POST['account_type'] ?? '', ['checking', 'savings', 'multi_currency'], true) ? $_POST['account_type'] : 'savings';
    $curr = in_array($_POST['currency'] ?? '', ['USD', 'EUR', 'GBP'], true) ? $_POST['currency'] : 'USD';
    if ($name === '') {
        flash('error', 'Please enter an account name.');
        redirect('app/accounts');
    }
    $rate = match ($type) { 'savings' => 4.25, 'multi_currency' => 1.10, default => 0.40 };
    $last4 = str_pad((string)mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
    $acctNo = '4091-' . mt_rand(1000, 9999) . '-' . $last4;
    $iban = 'FP55FINP0010' . str_replace('-', '', $acctNo);

    db()->prepare("INSERT INTO accounts(user_id,account_name,account_type,account_number,iban,routing_number,currency,balance,interest_rate) VALUES(?,?,?,?,?,'021000914',?,0.00,?)")
        ->execute([(int)$u['id'], mb_substr($name, 0, 80), $type, $acctNo, $iban, $curr, $rate]);
    flash('success', 'Sub-account "' . $name . '" opened (' . $acctNo . ').');
    redirect('app/accounts');
}

function app_account_view(): void {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT a.*, u.name AS holder_name, u.customer_ref FROM accounts a JOIN users u ON u.id=a.user_id WHERE a.id=?");
    $st->execute([$id]);
    $ac = $st->fetch();
    if (!$ac) {
        require_login();
        page_404('Account not found.');
        return;
    }

    authorize_customer_object((int)$ac['user_id'], 'account', $id);

    $stTx = db()->prepare("SELECT * FROM transactions WHERE account_id=? ORDER BY occurred_at DESC, id DESC LIMIT 20");
    $stTx->execute([$id]);
    $txs = $stTx->fetchAll();

    $stSt = db()->prepare("SELECT * FROM statements WHERE account_id=? ORDER BY period_start DESC");
    $stSt->execute([$id]);
    $stmts = $stSt->fetchAll();

    app_open($ac['account_name'], 'app/accounts');
    ?>
    <div style="margin-bottom:10px"><a href="<?= url('app/accounts') ?>" class="small">← Back to Accounts</a></div>
    <div class="ph">
      <div>
        <h1><?= h($ac['account_name']) ?></h1>
        <p class="muted small">Account Holder: <?= h($ac['holder_name']) ?> (<?= h($ac['customer_ref']) ?>)</p>
      </div>
      <div style="text-align:right">
        <div class="small muted">Available Balance</div>
        <div style="font-size:1.6rem;font-weight:700" class="num"><?= money((float)$ac['balance'], $ac['currency']) ?></div>
      </div>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <div class="fp-kv-grid">
        <div>
          <div class="fp-kv-label">Account Number</div>
          <div class="fp-kv-val mono"><?= h($ac['account_number']) ?> <button type="button" class="btn btn-o btn-sm" style="padding:2px 7px;margin-left:4px" data-copy="<?= h($ac['account_number']) ?>">Copy</button></div>
        </div>
        <div>
          <div class="fp-kv-label">IBAN</div>
          <div class="fp-kv-val mono small"><?= h($ac['iban']) ?> <button type="button" class="btn btn-o btn-sm" style="padding:2px 7px;margin-left:4px" data-copy="<?= h($ac['iban']) ?>">Copy</button></div>
        </div>
        <div><div class="fp-kv-label">Routing Number</div><div class="fp-kv-val mono"><?= h($ac['routing_number']) ?></div></div>
        <div><div class="fp-kv-label">Interest Rate</div><div class="fp-kv-val"><?= number_format((float)$ac['interest_rate'], 2) ?>% APY</div></div>
      </div>
    </div>

    <div class="grid g2" style="align-items:start">
      <div class="card">
        <div class="card-hdr"><h2>Recent Account Transactions</h2><span class="small muted"><?= count($txs) ?></span></div>
        <?php if (!$txs): ?>
          <div class="empty">No transactions on this account yet.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Date</th><th>Counterparty</th><th>Amount</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($txs as $tx): ?>
                <tr>
                  <td class="small muted"><?= date('d M', strtotime($tx['occurred_at'])) ?></td>
                  <td><div style="font-weight:600"><?= h($tx['counterparty']) ?></div><div class="small muted"><?= h($tx['tx_type']) ?></div></td>
                  <td class="num" style="font-weight:600;color:<?= $tx['direction'] === 'credit' ? 'var(--fp-green)' : 'var(--fp-ink)' ?>"><?= money((float)$tx['amount'], $ac['currency'], true, $tx['direction']) ?></td>
                  <td style="text-align:right"><a href="<?= url('app/transactions/view?id=' . (int)$tx['id']) ?>" class="btn btn-o btn-sm">Receipt</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hdr"><h2>Account Statements</h2><span class="small muted"><?= count($stmts) ?></span></div>
        <?php if (!$stmts): ?>
          <div class="empty">No statements generated yet.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Period</th><th>Closing Balance</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($stmts as $sm): ?>
                <tr>
                  <td><div style="font-weight:600"><?= h($sm['period_label']) ?></div><div class="small mono muted"><?= h($sm['statement_ref']) ?></div></td>
                  <td class="num" style="font-weight:600"><?= money((float)$sm['closing_balance'], $ac['currency']) ?></td>
                  <td style="text-align:right"><a href="<?= url('app/statements/view?id=' . (int)$sm['id']) ?>" class="btn btn-o btn-sm">View</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
<?php
    app_close();
}

function app_payments(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $accounts = user_accounts($uid);
    $stBen = db()->prepare("SELECT * FROM beneficiaries WHERE user_id=? ORDER BY name");
    $stBen->execute([$uid]);
    $bens = $stBen->fetchAll();

    $preBen  = (int)($_GET['ben'] ?? 0);
    $preFrom = (int)($_GET['from'] ?? 0);
    $tab     = $_GET['tab'] ?? 'transfer';

    $stHist = db()->prepare(
        "SELECT t.*, a.account_name, a.currency
         FROM transactions t
         JOIN accounts a ON a.id = t.account_id
         WHERE t.user_id=? AND t.direction='debit' AND t.tx_type IN ('Transfer','Bill Payment')
         ORDER BY t.occurred_at DESC, t.id DESC"
    );
    $stHist->execute([$uid]);
    $payments = $stHist->fetchAll();

    app_open('Payments & Transfers', 'app/payments');
    ?>
    <div class="ph">
      <div>
        <h1>Payments &amp; Transfers</h1>
        <p class="muted small">Send funds to beneficiaries, transfer between your accounts, or record a deposit.</p>
      </div>
      <div class="fp-tabs">
        <a href="<?= url('app/payments') ?>" class="fp-tab <?= $tab === 'transfer' ? 'on' : '' ?>">Send Transfer</a>
        <a href="<?= url('app/payments?tab=deposit') ?>" class="fp-tab <?= $tab === 'deposit' ? 'on' : '' ?>">Deposit / Receive</a>
      </div>
    </div>

    <div class="grid g2" style="align-items:start;margin-bottom:22px">
      <?php if ($tab === 'deposit'): ?>
      <form class="card pad" method="POST" action="<?= url('app/payments') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="deposit">
        <h2 style="font-size:1rem;margin-bottom:14px">Add Funds / Direct Deposit</h2>
        <div class="form-row">
          <label class="l">Destination Account</label>
          <select class="in" name="account_id">
            <?php foreach ($accounts as $ac): ?>
            <option value="<?= (int)$ac['id'] ?>"><?= h($ac['account_name']) ?> (<?= money((float)$ac['balance'], $ac['currency']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Amount</label><input class="in" type="number" step="0.01" min="1" max="50000" name="amount" required placeholder="250.00"></div>
          <div class="form-row"><label class="l">Source / Sender</label><input class="in" name="source" required maxlength="100" placeholder="e.g. Client Reimbursement"></div>
        </div>
        <div class="form-row"><label class="l">Reference Note</label><input class="in" name="note" maxlength="200" placeholder="Optional memo"></div>
        <button class="btn btn-p btn-block">Deposit Funds</button>
      </form>
      <?php else: ?>
      <form class="card pad" method="POST" action="<?= url('app/payments') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="transfer">
        <h2 style="font-size:1rem;margin-bottom:14px">New Money Transfer</h2>
        <div class="form-row">
          <label class="l">From Account</label>
          <select class="in" name="from_account">
            <?php foreach ($accounts as $ac): ?>
            <option value="<?= (int)$ac['id'] ?>" <?= $preFrom === (int)$ac['id'] ? 'selected' : '' ?>><?= h($ac['account_name']) ?> — <?= money((float)$ac['balance'], $ac['currency']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <label class="l">Saved Beneficiary (or enter custom account below)</label>
          <select class="in" name="beneficiary_id">
            <option value="">Custom recipient / Own account</option>
            <?php foreach ($bens as $b): ?>
            <option value="<?= (int)$b['id'] ?>" <?= $preBen === (int)$b['id'] ? 'selected' : '' ?>><?= h($b['name']) ?> (<?= h($b['bank_name']) ?> · <?= h($b['account_number']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Recipient Name (if custom)</label><input class="in" name="recipient_name" maxlength="100" placeholder="e.g. Elena Vance"></div>
          <div class="form-row"><label class="l">Recipient Account # (if custom)</label><input class="in" name="recipient_account" maxlength="36" placeholder="e.g. 4091-8820-4563"></div>
        </div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Amount</label><input class="in" type="number" step="0.01" min="1" name="amount" required placeholder="100.00"></div>
          <div class="form-row"><label class="l">Category</label><select class="in" name="category"><option>Transfers</option><option>Utilities</option><option>Housing</option><option>Services</option></select></div>
        </div>
        <div class="form-row"><label class="l">Payment Reference</label><input class="in" name="description" required maxlength="200" placeholder="e.g. Invoice settlement or monthly split"></div>
        <button class="btn btn-p btn-block">Send Payment</button>
      </form>
      <?php endif; ?>

      <div class="card">
        <div class="card-hdr">
          <h2>Outgoing Payment History</h2>
          <span class="small muted"><?= count($payments) ?> payments</span>
        </div>
        <?php if (!$payments): ?>
          <div class="empty">No outgoing transfers or bill payments yet.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Date</th><th>Recipient</th><th>Amount</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($payments as $p): ?>
                <tr>
                  <td class="small muted"><?= date('d M Y', strtotime($p['occurred_at'])) ?></td>
                  <td>
                    <div style="font-weight:600"><?= h($p['counterparty']) ?></div>
                    <div class="small muted"><?= h($p['account_name']) ?> · <?= h($p['description']) ?></div>
                  </td>
                  <td class="num" style="font-weight:600"><?= money((float)$p['amount'], $p['currency'], true, 'debit') ?></td>
                  <td style="text-align:right"><a href="<?= url('app/transactions/view?id=' . (int)$p['id']) ?>" class="btn btn-o btn-sm">Receipt</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>
<?php
    app_close();
}

function action_payment(): void {
    $u = require_login();
    verify_csrf();
    $uid = (int)$u['id'];
    $pdo = db();
    $act = $_POST['action'] ?? 'transfer';

    if ($act === 'deposit') {
        $aid = (int)($_POST['account_id'] ?? 0);
        $amt = round((float)($_POST['amount'] ?? 0), 2);
        $src = trim($_POST['source'] ?? '');
        $note = mb_substr(trim($_POST['note'] ?? '') ?: 'Account deposit', 0, 200);

        $st = $pdo->prepare("SELECT * FROM accounts WHERE id=? AND user_id=? AND status='active'");
        $st->execute([$aid, $uid]);
        $ac = $st->fetch();
        if (!$ac || $amt <= 0 || $amt > 50000 || $src === '') {
            flash('error', 'Please enter a valid deposit account, source, and amount.');
            redirect('app/payments?tab=deposit');
        }

        $pdo->beginTransaction();
        try {
            $newBal = (float)$ac['balance'] + $amt;
            $pdo->prepare("UPDATE accounts SET balance=? WHERE id=?")->execute([$newBal, $aid]);
            $txRef = 'FP-TX-' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare("INSERT INTO transactions(account_id,user_id,tx_ref,direction,tx_type,category,counterparty,counterparty_account,description,amount,balance_after,status,occurred_at) VALUES(?,?,?,'credit','Deposit','Income',?,'EXT-ACH',?,?,?,'completed',NOW())")
                ->execute([$aid, $uid, $txRef, mb_substr($src, 0, 120), $note, $amt, $newBal]);
            $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read,created_at) VALUES(?,'transaction',?,?,0,NOW())")
                ->execute([$uid, 'Deposit received: +' . money($amt, $ac['currency']), $src . ' credited ' . money($amt, $ac['currency']) . ' to ' . $ac['account_name'] . '.']);
            $pdo->commit();
            flash('success', 'Deposit of ' . money($amt, $ac['currency']) . ' credited to ' . $ac['account_name'] . '.');
        } catch (Throwable $e) {
            $pdo->rollBack();
            flash('error', 'Unable to process deposit.');
        }
        redirect('app/payments?tab=deposit');
    }

    // Outgoing transfer
    $fromId = (int)($_POST['from_account'] ?? 0);
    $benId  = (int)($_POST['beneficiary_id'] ?? 0);
    $amt    = round((float)($_POST['amount'] ?? 0), 2);
    $cat    = trim($_POST['category'] ?? 'Transfers');
    $desc   = trim($_POST['description'] ?? '');

    $stFrom = $pdo->prepare("SELECT * FROM accounts WHERE id=? AND user_id=? AND status='active'");
    $stFrom->execute([$fromId, $uid]);
    $fromAc = $stFrom->fetch();

    if (!$fromAc || $amt <= 0 || $desc === '') {
        flash('error', 'Please verify source account, amount, and payment reference.');
        redirect('app/payments');
    }
    if ((float)$fromAc['balance'] < $amt) {
        flash('error', 'Insufficient available balance in ' . $fromAc['account_name'] . '.');
        redirect('app/payments');
    }

    $recName = trim($_POST['recipient_name'] ?? '');
    $recAcct = trim($_POST['recipient_account'] ?? '');
    if ($benId > 0) {
        $stB = $pdo->prepare("SELECT * FROM beneficiaries WHERE id=? AND user_id=?");
        $stB->execute([$benId, $uid]);
        $ben = $stB->fetch();
        if (!$ben) {
            flash('error', 'Selected beneficiary was not found.');
            redirect('app/payments');
        }
        $recName = $ben['name'];
        $recAcct = $ben['account_number'];
    }
    if ($recName === '' || $recAcct === '') {
        flash('error', 'Please choose a saved beneficiary or provide recipient name and account number.');
        redirect('app/payments');
    }
    if ($recAcct === $fromAc['account_number']) {
        flash('error', 'Source and destination accounts cannot be the same.');
        redirect('app/payments');
    }

    $pdo->beginTransaction();
    try {
        $newFromBal = (float)$fromAc['balance'] - $amt;
        $pdo->prepare("UPDATE accounts SET balance=? WHERE id=?")->execute([$newFromBal, $fromId]);

        $txRef = 'FP-TX-' . strtoupper(bin2hex(random_bytes(4)));
        $txType = ($cat === 'Utilities' || $cat === 'Housing') ? 'Bill Payment' : 'Transfer';
        $pdo->prepare("INSERT INTO transactions(account_id,user_id,tx_ref,direction,tx_type,category,counterparty,counterparty_account,description,amount,balance_after,status,occurred_at) VALUES(?,?,?,'debit',?,?,?,?,?,?,?,'completed',NOW())")
            ->execute([$fromId, $uid, $txRef, $txType, mb_substr($cat, 0, 40), mb_substr($recName, 0, 120), mb_substr($recAcct, 0, 40), mb_substr($desc, 0, 255), $amt, $newFromBal]);

        // If recipient account exists inside FinPay, credit it atomically
        $stDest = $pdo->prepare("SELECT * FROM accounts WHERE account_number=? AND status='active'");
        $stDest->execute([$recAcct]);
        $destAc = $stDest->fetch();
        if ($destAc) {
            $newDestBal = (float)$destAc['balance'] + $amt;
            $pdo->prepare("UPDATE accounts SET balance=? WHERE id=?")->execute([$newDestBal, (int)$destAc['id']]);
            $pdo->prepare("INSERT INTO transactions(account_id,user_id,tx_ref,direction,tx_type,category,counterparty,counterparty_account,description,amount,balance_after,status,occurred_at) VALUES(?,?,?,'credit','Transfer','Transfers',?,?,?,?,?,'completed',NOW())")
                ->execute([(int)$destAc['id'], (int)$destAc['user_id'], $txRef . '-R', $u['name'], $fromAc['account_number'], mb_substr($desc, 0, 255), $amt, $newDestBal]);
            $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read,created_at) VALUES(?,'transaction',?,?,0,NOW())")
                ->execute([(int)$destAc['user_id'], 'Transfer received: +' . money($amt, $destAc['currency']), $u['name'] . ' sent ' . money($amt, $destAc['currency']) . ' to ' . $destAc['account_name'] . '.']);
        }

        $pdo->prepare("INSERT INTO notifications(user_id,category,title,message,is_read,created_at) VALUES(?,'transaction',?,?,0,NOW())")
            ->execute([$uid, 'Payment sent: -' . money($amt, $fromAc['currency']), 'Transferred ' . money($amt, $fromAc['currency']) . ' to ' . $recName . ' (' . $txRef . ').']);

        $pdo->commit();
        audit_log('TRANSFER_COMPLETED', '/app/payments', 'allowed', "$txRef -> $recName ($amt)");
        flash('success', 'Payment of ' . money($amt, $fromAc['currency']) . ' sent to ' . $recName . ' (' . $txRef . ').');
    } catch (Throwable $e) {
        $pdo->rollBack();
        flash('error', 'Transfer failed. Please verify details and try again.');
    }
    redirect('app/payments');
}

function app_history(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $accounts = user_accounts($uid);

    $q   = trim($_GET['q'] ?? '');
    $aid = (int)($_GET['account_id'] ?? 0);
    $dir = $_GET['direction'] ?? '';
    $typ = $_GET['type'] ?? '';

    $where = "t.user_id=?";
    $params = [$uid];
    if ($aid > 0) {
        $where .= " AND t.account_id=?";
        $params[] = $aid;
    }
    if (in_array($dir, ['debit', 'credit'], true)) {
        $where .= " AND t.direction=?";
        $params[] = $dir;
    }
    if ($typ !== '') {
        $where .= " AND t.tx_type=?";
        $params[] = $typ;
    }
    if ($q !== '') {
        $where .= " AND (t.counterparty LIKE ? OR t.description LIKE ? OR t.tx_ref LIKE ? OR t.category LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }

    $st = db()->prepare(
        "SELECT t.*, a.account_name, a.currency
         FROM transactions t
         JOIN accounts a ON a.id = t.account_id
         WHERE $where
         ORDER BY t.occurred_at DESC, t.id DESC"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    app_open('Transaction History', 'app/history');
    ?>
    <div class="ph">
      <div>
        <h1>Transaction History</h1>
        <p class="muted small">Complete chronological ledger across your accounts (<?= count($rows) ?> entries).</p>
      </div>
      <form method="GET" action="<?= url('app/history') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search merchant, ref, category" style="width:210px">
        <select name="account_id" class="in" style="width:170px" onchange="this.form.submit()">
          <option value="0">All Accounts</option>
          <?php foreach ($accounts as $ac): ?>
          <option value="<?= (int)$ac['id'] ?>" <?= $aid === (int)$ac['id'] ? 'selected' : '' ?>><?= h($ac['account_name']) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="direction" class="in" style="width:120px" onchange="this.form.submit()">
          <option value="">All Types</option>
          <option value="debit" <?= $dir === 'debit' ? 'selected' : '' ?>>Outgoing</option>
          <option value="credit" <?= $dir === 'credit' ? 'selected' : '' ?>>Incoming</option>
        </select>
        <button class="btn btn-p btn-sm">Filter</button>
        <?php if ($q !== '' || $aid > 0 || $dir !== '' || $typ !== ''): ?><a href="<?= url('app/history') ?>" class="btn btn-o btn-sm">Reset</a><?php endif; ?>
      </form>
    </div>

    <div class="card tbl-wrap">
      <?php if (!$rows): ?>
        <div class="empty">No transactions match the selected filters.</div>
      <?php else: ?>
        <table class="tbl">
          <thead>
            <tr>
              <th>Date &amp; Ref</th>
              <th>Counterparty &amp; Description</th>
              <th class="hide-sm">Account</th>
              <th class="hide-sm">Category</th>
              <th>Status</th>
              <th style="text-align:right">Amount</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $tx): ?>
            <tr>
              <td>
                <div style="font-weight:600"><?= date('d M Y', strtotime($tx['occurred_at'])) ?></div>
                <div class="small mono muted"><?= h($tx['tx_ref']) ?></div>
              </td>
              <td>
                <div style="font-weight:600"><?= h($tx['counterparty']) ?></div>
                <div class="small muted"><?= h($tx['description']) ?></div>
              </td>
              <td class="hide-sm small muted"><?= h($tx['account_name']) ?></td>
              <td class="hide-sm"><span class="tag t-grey"><?= h($tx['category']) ?></span></td>
              <td><?= status_tag($tx['status']) ?></td>
              <td style="text-align:right;font-weight:600;color:<?= $tx['direction'] === 'credit' ? 'var(--fp-green)' : 'var(--fp-ink)' ?>" class="num">
                <?= money((float)$tx['amount'], $tx['currency'], true, $tx['direction']) ?>
              </td>
              <td style="text-align:right">
                <a href="<?= url('app/transactions/view?id=' . (int)$tx['id']) ?>" class="btn btn-o btn-sm">Details</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    app_close();
}

function app_transaction_view(): void {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare(
        "SELECT t.*, a.account_name, a.account_number, a.currency, u.name AS holder_name, u.customer_ref
         FROM transactions t
         JOIN accounts a ON a.id = t.account_id
         JOIN users u ON u.id = t.user_id
         WHERE t.id = ?"
    );
    $st->execute([$id]);
    $tx = $st->fetch();
    if (!$tx) {
        require_login();
        page_404('Transaction record not found.');
        return;
    }

    authorize_customer_object((int)$tx['user_id'], 'transaction', $id);

    app_open('Transaction Receipt ' . $tx['tx_ref'], 'app/history');
    ?>
    <div class="no-print" style="margin-bottom:10px"><a href="<?= url('app/history') ?>" class="small">← Back to History</a></div>
    <div style="max-width:680px;margin:0 auto">
      <div class="card pad" style="padding:28px">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;padding-bottom:16px;border-bottom:1px solid var(--fp-border);margin-bottom:18px">
          <div>
            <div class="small mono muted"><?= h($tx['tx_ref']) ?></div>
            <h1 style="font-size:1.3rem;margin-top:2px"><?= h($tx['counterparty']) ?></h1>
            <div class="small muted"><?= date('d M Y, h:i A', strtotime($tx['occurred_at'])) ?></div>
          </div>
          <div style="text-align:right">
            <div style="font-size:1.65rem;font-weight:700;color:<?= $tx['direction'] === 'credit' ? 'var(--fp-green)' : 'var(--fp-ink)' ?>" class="num">
              <?= money((float)$tx['amount'], $tx['currency'], true, $tx['direction']) ?>
            </div>
            <?= status_tag($tx['status']) ?>
          </div>
        </div>

        <div class="fp-kv-grid" style="margin-bottom:20px">
          <div><div class="fp-kv-label">Account Holder</div><div class="fp-kv-val"><?= h($tx['holder_name']) ?> (<?= h($tx['customer_ref']) ?>)</div></div>
          <div><div class="fp-kv-label">Account</div><div class="fp-kv-val"><?= h($tx['account_name']) ?> · <span class="mono"><?= h($tx['account_number']) ?></span></div></div>
          <div><div class="fp-kv-label">Operation Type</div><div class="fp-kv-val"><?= h($tx['tx_type']) ?> · <?= h($tx['category']) ?></div></div>
          <div><div class="fp-kv-label">Counterparty Account</div><div class="fp-kv-val mono"><?= h($tx['counterparty_account'] ?: '—') ?></div></div>
          <div><div class="fp-kv-label">Balance After</div><div class="fp-kv-val num"><?= money((float)$tx['balance_after'], $tx['currency']) ?></div></div>
          <div><div class="fp-kv-label">Description</div><div class="small"><?= h($tx['description']) ?></div></div>
        </div>

        <div class="no-print" style="display:flex;justify-content:flex-end;gap:10px;padding-top:14px;border-top:1px solid var(--fp-border)">
          <button type="button" class="btn btn-o btn-sm" onclick="window.print()"><?= icon('print', 14) ?> Print Receipt</button>
        </div>
      </div>
    </div>
<?php
    app_close();
}

function app_statements(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $st = db()->prepare(
        "SELECT s.*, a.account_name, a.account_number, a.currency
         FROM statements s
         JOIN accounts a ON a.id = s.account_id
         WHERE s.user_id=?
         ORDER BY s.period_start DESC, s.id DESC"
    );
    $st->execute([$uid]);
    $rows = $st->fetchAll();

    app_open('Account Statements', 'app/statements');
    ?>
    <div class="ph">
      <div>
        <h1>Account Statements</h1>
        <p class="muted small">Monthly billing cycle statements with opening/closing balances and itemized activity.</p>
      </div>
    </div>

    <div class="card tbl-wrap">
      <?php if (!$rows): ?>
        <div class="empty">No statements generated yet.</div>
      <?php else: ?>
        <table class="tbl">
          <thead>
            <tr>
              <th>Statement Ref</th>
              <th>Account</th>
              <th>Period</th>
              <th class="hide-sm">Credits</th>
              <th class="hide-sm">Debits</th>
              <th>Closing Balance</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $sm): ?>
            <tr>
              <td class="mono small muted"><?= h($sm['statement_ref']) ?></td>
              <td><div style="font-weight:600"><?= h($sm['account_name']) ?></div><div class="small mono muted"><?= h($sm['account_number']) ?></div></td>
              <td><?= h($sm['period_label']) ?></td>
              <td class="hide-sm num" style="color:var(--fp-green)">+<?= money((float)$sm['total_credits'], $sm['currency']) ?></td>
              <td class="hide-sm num">-<?= money((float)$sm['total_debits'], $sm['currency']) ?></td>
              <td class="num" style="font-weight:700"><?= money((float)$sm['closing_balance'], $sm['currency']) ?></td>
              <td style="text-align:right;white-space:nowrap">
                <a href="<?= url('app/statements/view?id=' . (int)$sm['id']) ?>" class="btn btn-o btn-sm">View</a>
                <a href="<?= url('app/statements/download?id=' . (int)$sm['id']) ?>" class="btn btn-p btn-sm"><?= icon('download', 13) ?> CSV</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    app_close();
}

function load_statement(int $id): ?array {
    $st = db()->prepare(
        "SELECT s.*, a.account_name, a.account_number, a.iban, a.routing_number, a.currency,
                u.name AS holder_name, u.customer_ref, u.address, u.city, u.country
         FROM statements s
         JOIN accounts a ON a.id = s.account_id
         JOIN users u ON u.id = s.user_id
         WHERE s.id = ?"
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function app_statement_view(): void {
    $id = (int)($_GET['id'] ?? 0);
    $sm = load_statement($id);
    if (!$sm) {
        require_login();
        page_404('Statement not found.');
        return;
    }

    authorize_customer_object((int)$sm['user_id'], 'statement', $id);

    $stTx = db()->prepare(
        "SELECT * FROM transactions
         WHERE account_id=? AND DATE(occurred_at) BETWEEN ? AND ?
         ORDER BY occurred_at ASC, id ASC"
    );
    $stTx->execute([(int)$sm['account_id'], $sm['period_start'], $sm['period_end']]);
    $txs = $stTx->fetchAll();

    app_open('Statement ' . $sm['statement_ref'], 'app/statements');
    ?>
    <div class="no-print ph">
      <div>
        <a href="<?= url('app/statements') ?>" class="small">← Back to Statements</a>
        <h1 style="margin-top:4px"><?= h($sm['period_label']) ?> Statement</h1>
        <p class="muted small mono"><?= h($sm['statement_ref']) ?> · <?= h($sm['account_name']) ?></p>
      </div>
      <div style="display:flex;gap:8px">
        <a href="<?= url('app/statements/download?id=' . (int)$sm['id']) ?>" class="btn btn-o btn-sm"><?= icon('download', 14) ?> Download CSV</a>
        <button type="button" class="btn btn-n btn-sm" onclick="window.print()"><?= icon('print', 14) ?> Print / PDF</button>
      </div>
    </div>

    <div class="card pad" style="margin-bottom:18px;padding:24px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;padding-bottom:16px;border-bottom:2px solid var(--fp-navy);margin-bottom:18px">
        <div>
          <?= logo('app') ?>
          <div class="small muted" style="margin-top:8px">FinPay Digital Banking Operations<br>540 Market Terrace, San Francisco, CA</div>
        </div>
        <div style="text-align:right" class="small">
          <div><strong><?= h($sm['holder_name']) ?></strong> (<?= h($sm['customer_ref']) ?>)</div>
          <div class="muted"><?= h($sm['address'] ? $sm['address'] . ', ' : '') ?><?= h($sm['city']) ?></div>
          <div class="mono muted" style="margin-top:4px">Statement: <?= h($sm['statement_ref']) ?></div>
        </div>
      </div>

      <div class="fp-kv-grid" style="margin-bottom:18px">
        <div><div class="fp-kv-label">Account</div><div class="fp-kv-val"><?= h($sm['account_name']) ?></div></div>
        <div><div class="fp-kv-label">Account Number</div><div class="fp-kv-val mono"><?= h($sm['account_number']) ?></div></div>
        <div><div class="fp-kv-label">IBAN</div><div class="fp-kv-val mono small"><?= h($sm['iban']) ?></div></div>
        <div><div class="fp-kv-label">Cycle Dates</div><div class="fp-kv-val"><?= date('d M Y', strtotime($sm['period_start'])) ?> – <?= date('d M Y', strtotime($sm['period_end'])) ?></div></div>
      </div>

      <div class="fp-summary-strip" style="margin-bottom:0">
        <div class="fp-summary-cell"><div class="k">Opening Balance</div><div class="v"><?= money((float)$sm['opening_balance'], $sm['currency']) ?></div></div>
        <div class="fp-summary-cell"><div class="k">Total Credits</div><div class="v" style="color:var(--fp-green)">+<?= money((float)$sm['total_credits'], $sm['currency']) ?></div></div>
        <div class="fp-summary-cell"><div class="k">Total Debits</div><div class="v">-<?= money((float)$sm['total_debits'], $sm['currency']) ?></div></div>
        <div class="fp-summary-cell"><div class="k">Closing Balance</div><div class="v"><?= money((float)$sm['closing_balance'], $sm['currency']) ?></div></div>
      </div>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Itemized Statement Activity</h2><span class="small muted"><?= count($txs) ?> transactions in cycle</span></div>
      <?php if (!$txs): ?>
        <div class="empty">No itemized transactions fell within this statement window.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Date</th><th>Reference</th><th>Counterparty &amp; Details</th><th style="text-align:right">Amount</th><th style="text-align:right">Balance</th></tr></thead>
          <tbody>
            <?php foreach ($txs as $tx): ?>
            <tr>
              <td class="small muted"><?= date('d M Y', strtotime($tx['occurred_at'])) ?></td>
              <td class="mono small muted"><?= h($tx['tx_ref']) ?></td>
              <td><div style="font-weight:600"><?= h($tx['counterparty']) ?></div><div class="small muted"><?= h($tx['description']) ?></div></td>
              <td style="text-align:right;font-weight:600;color:<?= $tx['direction'] === 'credit' ? 'var(--fp-green)' : 'var(--fp-ink)' ?>" class="num"><?= money((float)$tx['amount'], $sm['currency'], true, $tx['direction']) ?></td>
              <td style="text-align:right" class="num muted"><?= money((float)$tx['balance_after'], $sm['currency']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    app_close();
}

function app_statement_download(): void {
    $id = (int)($_GET['id'] ?? 0);
    $sm = load_statement($id);
    if (!$sm) {
        require_login();
        page_404('Statement not found.');
        return;
    }

    authorize_customer_object((int)$sm['user_id'], 'statement', $id);

    $stTx = db()->prepare(
        "SELECT occurred_at, tx_ref, tx_type, category, counterparty, counterparty_account, description, direction, amount, balance_after
         FROM transactions
         WHERE account_id=? AND DATE(occurred_at) BETWEEN ? AND ?
         ORDER BY occurred_at ASC, id ASC"
    );
    $stTx->execute([(int)$sm['account_id'], $sm['period_start'], $sm['period_end']]);
    $txs = $stTx->fetchAll();

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_-]/', '', $sm['statement_ref']) . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['FinPay Statement', $sm['statement_ref'], $sm['holder_name'], $sm['account_number'], $sm['period_label']]);
    fputcsv($out, ['Opening Balance', $sm['opening_balance'], 'Closing Balance', $sm['closing_balance'], $sm['currency']]);
    fputcsv($out, []);
    fputcsv($out, ['Date', 'Reference', 'Type', 'Category', 'Counterparty', 'Counterparty Account', 'Description', 'Direction', 'Amount', 'Balance After']);
    foreach ($txs as $row) {
        fputcsv($out, array_values($row));
    }
    fclose($out);
    exit;
}

function app_cards(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $accounts = user_accounts($uid);
    $st = db()->prepare("SELECT c.*, a.account_name, a.currency FROM cards c JOIN accounts a ON a.id=c.account_id WHERE c.user_id=? ORDER BY c.id ASC");
    $st->execute([$uid]);
    $cards = $st->fetchAll();

    app_open('Cards', 'app/cards');
    ?>
    <div class="ph">
      <div>
        <h1>Debit Cards &amp; Controls</h1>
        <p class="muted small">Manage physical and virtual cards, freeze lost cards, and configure spending caps.</p>
      </div>
    </div>

    <div class="grid g3" style="margin-bottom:22px">
      <?php foreach ($cards as $c): ?>
      <div class="card pad" style="display:flex;flex-direction:column;gap:14px">
        <div class="fp-bank-card <?= h($c['theme']) ?> <?= $c['status'] === 'frozen' ? 'frozen' : '' ?>">
          <div style="display:flex;justify-content:space-between;align-items:center">
            <span class="small" style="opacity:0.9"><?= h(ucfirst($c['card_type'])) ?> · <?= h($c['account_name']) ?></span>
            <span style="font-weight:700"><?= h($c['network']) ?></span>
          </div>
          <div>
            <div style="font-weight:600;margin-bottom:4px"><?= h($c['card_label']) ?></div>
            <div style="display:flex;justify-content:space-between;align-items:center">
              <span class="mono">•••• •••• •••• <?= h($c['last4']) ?></span>
              <span class="mono small">EXP <?= h($c['expiry']) ?></span>
            </div>
          </div>
        </div>

        <form method="POST" action="<?= url('app/cards') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update">
          <input type="hidden" name="card_id" value="<?= (int)$c['id'] ?>">
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
            <span class="small muted">Status</span>
            <?= status_tag($c['status']) ?>
          </div>
          <div class="form-row">
            <label class="l">Monthly Spending Limit (<?= h($c['currency']) ?>)</label>
            <input class="in" type="number" step="50" min="100" max="25000" name="spending_limit" value="<?= (float)$c['spending_limit'] ?>">
          </div>
          <label style="display:flex;gap:8px;align-items:center;font-size:0.82rem;margin-bottom:6px">
            <input type="checkbox" name="online_payments" value="1" <?= !empty($c['online_payments']) ? 'checked' : '' ?>> Online &amp; e-commerce payments
          </label>
          <label style="display:flex;gap:8px;align-items:center;font-size:0.82rem;margin-bottom:12px">
            <input type="checkbox" name="international_payments" value="1" <?= !empty($c['international_payments']) ? 'checked' : '' ?>> International merchant charges
          </label>
          <div style="display:flex;gap:8px">
            <button type="submit" name="save_controls" value="1" class="btn btn-o btn-sm" style="flex:1">Save Controls</button>
            <button type="submit" name="toggle_freeze" value="1" class="btn <?= $c['status'] === 'frozen' ? 'btn-p' : 'btn-danger' ?> btn-sm">
              <?= $c['status'] === 'frozen' ? 'Unfreeze' : 'Freeze Card' ?>
            </button>
          </div>
        </form>
      </div>
      <?php endforeach; ?>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/cards') ?>" style="max-width:640px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="issue">
      <h2 style="font-size:1rem;margin-bottom:12px">Issue New Virtual Debit Card</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Card Label</label><input class="in" name="card_label" required maxlength="60" placeholder="e.g. Travel Subscriptions"></div>
        <div class="form-row">
          <label class="l">Linked Account</label>
          <select class="in" name="account_id">
            <?php foreach ($accounts as $ac): ?><option value="<?= (int)$ac['id'] ?>"><?= h($ac['account_name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label class="l">Network</label><select class="in" name="network"><option>Visa</option><option>Mastercard</option></select></div>
      </div>
      <button class="btn btn-p btn-sm">Create Virtual Card</button>
    </form>
<?php
    app_close();
}

function action_card(): void {
    $u = require_login();
    verify_csrf();
    $uid = (int)$u['id'];
    $act = $_POST['action'] ?? '';

    if ($act === 'issue') {
        $aid   = (int)($_POST['account_id'] ?? 0);
        $label = trim($_POST['card_label'] ?? '');
        $net   = in_array($_POST['network'] ?? '', ['Visa', 'Mastercard'], true) ? $_POST['network'] : 'Visa';
        $st = db()->prepare("SELECT 1 FROM accounts WHERE id=? AND user_id=?");
        $st->execute([$aid, $uid]);
        if ($st->fetchColumn() && $label !== '') {
            $last4 = str_pad((string)mt_rand(1000, 9999), 4, '0', STR_PAD_LEFT);
            $themes = ['cobalt', 'violet', 'crimson', 'slate'];
            $theme = $themes[array_rand($themes)];
            db()->prepare("INSERT INTO cards(user_id,account_id,card_label,card_type,network,last4,expiry,theme) VALUES(?,?,?,'virtual',?,?,?,?)")
                ->execute([$uid, $aid, mb_substr($label, 0, 60), $net, $last4, date('m/y', strtotime('+3 years')), $theme]);
            flash('success', 'Virtual card •••• ' . $last4 . ' issued.');
        }
    } elseif ($act === 'update') {
        $cid = (int)($_POST['card_id'] ?? 0);
        $st = db()->prepare("SELECT * FROM cards WHERE id=? AND user_id=?");
        $st->execute([$cid, $uid]);
        $card = $st->fetch();
        if ($card) {
            if (!empty($_POST['toggle_freeze'])) {
                $next = $card['status'] === 'frozen' ? 'active' : 'frozen';
                db()->prepare("UPDATE cards SET status=? WHERE id=? AND user_id=?")->execute([$next, $cid, $uid]);
                flash('info', 'Card •••• ' . $card['last4'] . ' is now ' . $next . '.');
            } else {
                $lim  = max(100.0, min(25000.0, (float)($_POST['spending_limit'] ?? 3000)));
                $onl  = !empty($_POST['online_payments']) ? 1 : 0;
                $intl = !empty($_POST['international_payments']) ? 1 : 0;
                db()->prepare("UPDATE cards SET spending_limit=?, online_payments=?, international_payments=? WHERE id=? AND user_id=?")
                    ->execute([$lim, $onl, $intl, $cid, $uid]);
                flash('success', 'Card controls updated for •••• ' . $card['last4'] . '.');
            }
        }
    }
    redirect('app/cards');
}

function app_analytics(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $pdo = db();

    $stTotals = $pdo->prepare("SELECT direction, SUM(amount) AS total FROM transactions WHERE user_id=? GROUP BY direction");
    $stTotals->execute([$uid]);
    $totals = $stTotals->fetchAll(PDO::FETCH_KEY_PAIR);
    $totalIn  = (float)($totals['credit'] ?? 0);
    $totalOut = (float)($totals['debit'] ?? 0);

    $stCats = $pdo->prepare(
        "SELECT category, SUM(amount) AS total, COUNT(*) AS tx_count
         FROM transactions
         WHERE user_id=? AND direction='debit'
         GROUP BY category
         ORDER BY total DESC"
    );
    $stCats->execute([$uid]);
    $cats = $stCats->fetchAll();

    $stAccts = $pdo->prepare(
        "SELECT a.account_name, a.currency,
                COALESCE(SUM(CASE WHEN t.direction='credit' THEN t.amount ELSE 0 END),0) AS credits,
                COALESCE(SUM(CASE WHEN t.direction='debit' THEN t.amount ELSE 0 END),0) AS debits
         FROM accounts a
         LEFT JOIN transactions t ON t.account_id = a.id
         WHERE a.user_id=?
         GROUP BY a.id"
    );
    $stAccts->execute([$uid]);
    $acctFlows = $stAccts->fetchAll();

    app_open('Analytics', 'app/analytics');
    ?>
    <div class="ph">
      <div>
        <h1>Spending &amp; Cash-Flow Analytics</h1>
        <p class="muted small">Visual breakdown of incoming credits, category spending, and account cash flow.</p>
      </div>
    </div>

    <div class="fp-summary-strip">
      <div class="fp-summary-cell"><div class="k">Total Credits</div><div class="v" style="color:var(--fp-green)"><?= money($totalIn) ?></div><div class="sub">All incoming deposits &amp; transfers</div></div>
      <div class="fp-summary-cell"><div class="k">Total Outflow</div><div class="v"><?= money($totalOut) ?></div><div class="sub">Purchases, bills &amp; transfers</div></div>
      <div class="fp-summary-cell"><div class="k">Net Cash Flow</div><div class="v" style="color:<?= ($totalIn - $totalOut) >= 0 ? 'var(--fp-green)' : 'var(--fp-red)' ?>"><?= money($totalIn - $totalOut) ?></div><div class="sub">Period net movement</div></div>
      <div class="fp-summary-cell"><div class="k">Categories Active</div><div class="v"><?= count($cats) ?></div><div class="sub">Tracked spend categories</div></div>
    </div>

    <div class="grid g2" style="align-items:start">
      <div class="card pad">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Spending by Category</h2>
        <?php if (!$cats): ?>
          <div class="empty">No outgoing transactions recorded yet.</div>
        <?php else:
          $maxCat = max(1.0, max(array_map(fn($c) => (float)$c['total'], $cats)));
          foreach ($cats as $c):
            $pct = round(((float)$c['total'] / $maxCat) * 100);
        ?>
          <div style="margin-bottom:12px">
            <div style="display:flex;justify-content:space-between;font-size:0.84rem;margin-bottom:4px">
              <span><strong><?= h($c['category']) ?></strong> <span class="muted small">(<?= (int)$c['tx_count'] ?>)</span></span>
              <span class="num" style="font-weight:600"><?= money((float)$c['total']) ?></span>
            </div>
            <div class="fp-progress" style="margin:0"><div class="fp-progress-bar" style="width:<?= $pct ?>%"></div></div>
          </div>
        <?php endforeach; endif; ?>
      </div>

      <div class="card pad">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Account Cash-Flow Comparison</h2>
        <?php
        $maxFlow = 1.0;
        foreach ($acctFlows as $af) {
            $maxFlow = max($maxFlow, (float)$af['credits'], (float)$af['debits']);
        }
        foreach ($acctFlows as $af):
          $inW  = round(((float)$af['credits'] / $maxFlow) * 100);
          $outW = round(((float)$af['debits'] / $maxFlow) * 100);
        ?>
          <div style="padding:10px 0;border-bottom:1px solid var(--fp-border)">
            <div style="display:flex;justify-content:space-between;font-size:0.85rem;margin-bottom:6px">
              <strong><?= h($af['account_name']) ?></strong>
              <span class="mono small muted"><?= h($af['currency']) ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;font-size:0.78rem;margin-bottom:4px">
              <span style="width:58px" class="muted">Inflow</span>
              <div class="fp-progress" style="flex:1;margin:0"><div class="fp-progress-bar" style="width:<?= $inW ?>%;background:var(--fp-green)"></div></div>
              <span class="num" style="width:86px;text-align:right;color:var(--fp-green)"><?= money((float)$af['credits'], $af['currency']) ?></span>
            </div>
            <div style="display:flex;align-items:center;gap:10px;font-size:0.78rem">
              <span style="width:58px" class="muted">Outflow</span>
              <div class="fp-progress" style="flex:1;margin:0"><div class="fp-progress-bar" style="width:<?= $outW ?>%;background:var(--fp-primary)"></div></div>
              <span class="num" style="width:86px;text-align:right"><?= money((float)$af['debits'], $af['currency']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
<?php
    app_close();
}

function app_beneficiaries(): void {
    $u = require_login();
    $st = db()->prepare("SELECT * FROM beneficiaries WHERE user_id=? ORDER BY is_quick DESC, name ASC");
    $st->execute([(int)$u['id']]);
    $rows = $st->fetchAll();

    app_open('Beneficiaries', 'app/beneficiaries');
    ?>
    <div class="ph">
      <div>
        <h1>Beneficiary Management</h1>
        <p class="muted small">Save trusted payees for fast transfers and dashboard quick actions.</p>
      </div>
      <input type="search" class="in" style="width:220px" placeholder="Filter payees..." data-filter-input="#fp-ben-rows tr">
    </div>

    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('app/beneficiaries') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Add New Beneficiary</h2>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Recipient Legal Name</label><input class="in" name="name" required maxlength="100" placeholder="e.g. Jordan Rivera"></div>
          <div class="form-row"><label class="l">Short Nickname</label><input class="in" name="nickname" maxlength="60" placeholder="e.g. Jordan"></div>
        </div>
        <div class="form-row"><label class="l">Bank Name</label><input class="in" name="bank_name" required maxlength="100" value="FinPay Digital Bank"></div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Account Number</label><input class="in" name="account_number" required maxlength="36" placeholder="e.g. 6290-3302-1184"></div>
          <div class="form-row"><label class="l">Routing / Sort Code</label><input class="in" name="routing_code" maxlength="20" value="021000914"></div>
        </div>
        <label style="display:flex;gap:8px;align-items:center;font-size:0.83rem;margin-bottom:14px">
          <input type="checkbox" name="is_quick" value="1"> Pin to dashboard Quick Actions
        </label>
        <button class="btn btn-p btn-block">Save Beneficiary</button>
      </form>

      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>Saved Beneficiaries</h2><span class="small muted"><?= count($rows) ?></span></div>
        <?php if (!$rows): ?>
          <div class="empty">No saved beneficiaries yet.</div>
        <?php else: ?>
          <table class="tbl">
            <thead><tr><th>Payee</th><th>Bank &amp; Account</th><th></th></tr></thead>
            <tbody id="fp-ben-rows">
              <?php foreach ($rows as $b): ?>
              <tr>
                <td>
                  <div style="font-weight:600"><?= h($b['name']) ?> <?= !empty($b['is_quick']) ? '<span class="tag t-blue">Quick</span>' : '' ?></div>
                  <?php if ($b['nickname']): ?><div class="small muted"><?= h($b['nickname']) ?></div><?php endif; ?>
                </td>
                <td><div class="small"><?= h($b['bank_name']) ?></div><div class="small mono muted"><?= h($b['account_number']) ?></div></td>
                <td style="text-align:right;white-space:nowrap">
                  <a href="<?= url('app/payments?ben=' . (int)$b['id']) ?>" class="btn btn-o btn-sm">Pay</a>
                  <form method="POST" action="<?= url('app/beneficiaries') ?>" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="ben_id" value="<?= (int)$b['id'] ?>">
                    <button class="btn btn-danger btn-sm">Remove</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>
    </div>
<?php
    app_close();
}

function action_beneficiaries(): void {
    $u = require_login();
    verify_csrf();
    $uid = (int)$u['id'];
    $act = $_POST['action'] ?? '';
    if ($act === 'add') {
        $name = trim($_POST['name'] ?? '');
        $nick = mb_substr(trim($_POST['nickname'] ?? ''), 0, 60);
        $bank = trim($_POST['bank_name'] ?? '');
        $acct = trim($_POST['account_number'] ?? '');
        $rt   = mb_substr(trim($_POST['routing_code'] ?? ''), 0, 20);
        $qck  = !empty($_POST['is_quick']) ? 1 : 0;
        if ($name !== '' && $bank !== '' && $acct !== '') {
            db()->prepare("INSERT INTO beneficiaries(user_id,name,nickname,bank_name,account_number,routing_code,is_quick) VALUES(?,?,?,?,?,?,?)")
                ->execute([$uid, mb_substr($name, 0, 100), $nick, mb_substr($bank, 0, 100), mb_substr($acct, 0, 36), $rt, $qck]);
            flash('success', 'Beneficiary "' . $name . '" saved.');
        }
    } elseif ($act === 'delete') {
        $bid = (int)($_POST['ben_id'] ?? 0);
        db()->prepare("DELETE FROM beneficiaries WHERE id=? AND user_id=?")->execute([$bid, $uid]);
        flash('info', 'Beneficiary removed.');
    }
    redirect('app/beneficiaries');
}

function app_profile(): void {
    $u = require_login();
    app_open('Personal Information', 'app/profile');
    ?>
    <div class="ph">
      <div>
        <h1>Personal Information</h1>
        <p class="muted small">Verified customer identity, residential address, and contact details.</p>
      </div>
      <a href="<?= url('app/settings') ?>" class="btn btn-o btn-sm"><?= icon('settings', 14) ?> Account Settings</a>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <div class="fp-kv-grid">
        <div><div class="fp-kv-label">Full Legal Name</div><div class="fp-kv-val"><?= h($u['name']) ?></div></div>
        <div><div class="fp-kv-label">Customer Reference</div><div class="fp-kv-val mono"><?= h($u['customer_ref']) ?></div></div>
        <div><div class="fp-kv-label">Email Address</div><div class="fp-kv-val"><?= h($u['email']) ?></div></div>
        <div><div class="fp-kv-label">Date of Birth</div><div class="fp-kv-val"><?= $u['dob'] ? date('d M Y', strtotime($u['dob'])) : '—' ?></div></div>
        <div><div class="fp-kv-label">KYC Verification</div><div><?= status_tag($u['kyc_status'] ?? 'verified') ?></div></div>
        <div><div class="fp-kv-label">Customer Since</div><div class="fp-kv-val"><?= date('M Y', strtotime($u['created_at'])) ?></div></div>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/profile') ?>" style="max-width:680px">
      <?= csrf_field() ?>
      <h2 style="font-size:0.98rem;margin-bottom:14px">Contact &amp; Residential Details</h2>
      <div class="form-row"><label class="l">Phone Number</label><input class="in" name="phone" value="<?= h($u['phone']) ?>" maxlength="30"></div>
      <div class="form-row"><label class="l">Street Address</label><input class="in" name="address" value="<?= h($u['address']) ?>" maxlength="255"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">City</label><input class="in" name="city" value="<?= h($u['city']) ?>" maxlength="80"></div>
        <div class="form-row"><label class="l">Country</label><input class="in" name="country" value="<?= h($u['country']) ?>" maxlength="80"></div>
      </div>
      <button class="btn btn-p">Save Changes</button>
    </form>
<?php
    app_close();
}

function action_profile(): void {
    $u = require_login();
    verify_csrf();
    db()->prepare("UPDATE users SET phone=?, address=?, city=?, country=? WHERE id=?")->execute([
        mb_substr(trim($_POST['phone'] ?? ''), 0, 30),
        mb_substr(trim($_POST['address'] ?? ''), 0, 255),
        mb_substr(trim($_POST['city'] ?? ''), 0, 80),
        mb_substr(trim($_POST['country'] ?? 'United States'), 0, 80),
        (int)$u['id'],
    ]);
    flash('success', 'Personal information updated.');
    redirect('app/profile');
}

function app_notifications(): void {
    $u = require_login();
    $st = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC, id DESC");
    $st->execute([(int)$u['id']]);
    $items = $st->fetchAll();

    app_open('Notification Center', 'app/notifications');
    ?>
    <div class="ph">
      <div>
        <h1>Notification Center</h1>
        <p class="muted small">Real-time transfer alerts, monthly statement notices, and security updates.</p>
      </div>
      <?php if ($items): ?>
      <form method="POST" action="<?= url('app/notifications') ?>" style="margin:0">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="read_all">
        <button class="btn btn-o btn-sm">Mark all as read</button>
      </form>
      <?php endif; ?>
    </div>

    <div class="card">
      <?php if (!$items): ?>
        <div class="empty">No notifications right now.</div>
      <?php else: ?>
        <?php foreach ($items as $i => $n): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:14px;padding:14px 18px;<?= $i > 0 ? 'border-top:1px solid var(--fp-border);' : '' ?><?= !$n['is_read'] ? 'background:#F8FAFF;' : '' ?>">
          <div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px">
              <span class="tag <?= $n['category'] === 'security' ? 't-amber' : ($n['category'] === 'statement' ? 't-blue' : 't-green') ?>"><?= h(ucfirst($n['category'])) ?></span>
              <strong style="font-size:0.9rem"><?= h($n['title']) ?></strong>
              <?php if (!$n['is_read']): ?><span class="tag t-blue">New</span><?php endif; ?>
            </div>
            <div class="small muted"><?= h($n['message']) ?></div>
            <div class="small muted" style="font-size:0.74rem;margin-top:3px"><?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></div>
          </div>
          <?php if (!$n['is_read']): ?>
          <form method="POST" action="<?= url('app/notifications') ?>" style="margin:0">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="read_one">
            <input type="hidden" name="notif_id" value="<?= (int)$n['id'] ?>">
            <button class="btn btn-o btn-sm">Mark read</button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
<?php
    app_close();
}

function action_notifications(): void {
    $u = require_login();
    verify_csrf();
    $uid = (int)$u['id'];
    if (($_POST['action'] ?? '') === 'read_all') {
        db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$uid]);
        flash('info', 'All notifications marked as read.');
    } elseif (($_POST['action'] ?? '') === 'read_one') {
        $nid = (int)($_POST['notif_id'] ?? 0);
        db()->prepare("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?")->execute([$nid, $uid]);
    }
    redirect('app/notifications');
}

function app_settings(): void {
    $u = require_login();
    $prefs = array_filter(explode(',', (string)($u['notif_prefs'] ?? 'tx_alerts,statement_ready')));

    app_open('Account Settings', 'app/settings');
    ?>
    <div class="ph">
      <div>
        <h1>Account Settings</h1>
        <p class="muted small">Security preferences, transfer limits, password management, and alerts.</p>
      </div>
    </div>

    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('app/settings') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Change Password</h2>
        <div class="form-row"><label class="l">Current Password</label><input class="in" type="password" name="current_password" required></div>
        <div class="form-row"><label class="l">New Password</label><input class="in" type="password" name="new_password" required minlength="8"></div>
        <div class="form-row"><label class="l">Confirm New Password</label><input class="in" type="password" name="confirm_password" required minlength="8"></div>
        <button class="btn btn-p">Update Password</button>
      </form>

      <form class="card pad" method="POST" action="<?= url('app/settings') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="preferences">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Security, Limits &amp; Alerts</h2>
        <div class="form-row">
          <label class="l">Monthly Outgoing Transfer Limit (USD)</label>
          <input class="in" type="number" step="500" min="1000" max="50000" name="monthly_transfer_limit" value="<?= (float)$u['monthly_transfer_limit'] ?>">
        </div>
        <label style="display:flex;gap:8px;align-items:flex-start;margin-bottom:12px;font-size:0.85rem">
          <input type="checkbox" name="two_fa_enabled" value="1" <?= !empty($u['two_fa_enabled']) ? 'checked' : '' ?> style="margin-top:3px">
          <span><strong>Two-Factor Authentication (2FA)</strong><div class="small muted">Require secondary verification on sensitive transfers and new card actions.</div></span>
        </label>
        <div style="border-top:1px solid var(--fp-border);padding-top:12px;margin-bottom:14px">
          <div class="small" style="font-weight:600;margin-bottom:8px">Notification Alerts</div>
          <label style="display:flex;gap:8px;align-items:center;font-size:0.84rem;margin-bottom:6px">
            <input type="checkbox" name="prefs[]" value="tx_alerts" <?= in_array('tx_alerts', $prefs, true) ? 'checked' : '' ?>> Real-time incoming &amp; outgoing transaction alerts
          </label>
          <label style="display:flex;gap:8px;align-items:center;font-size:0.84rem;margin-bottom:6px">
            <input type="checkbox" name="prefs[]" value="statement_ready" <?= in_array('statement_ready', $prefs, true) ? 'checked' : '' ?>> Monthly e-statement availability notices
          </label>
          <label style="display:flex;gap:8px;align-items:center;font-size:0.84rem">
            <input type="checkbox" name="prefs[]" value="security_alerts" <?= in_array('security_alerts', $prefs, true) ? 'checked' : '' ?>> Sign-in &amp; security policy alerts
          </label>
        </div>
        <button class="btn btn-o">Save Preferences</button>
      </form>
    </div>
<?php
    app_close();
}

function action_settings(): void {
    $u = require_login();
    verify_csrf();
    $uid = (int)$u['id'];
    $act = $_POST['action'] ?? '';

    if ($act === 'password') {
        $cur = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $cnf = $_POST['confirm_password'] ?? '';
        if (!password_verify($cur, $u['password_hash'])) {
            flash('error', 'Current password is incorrect.');
            redirect('app/settings');
        }
        if (strlen($new) < 8 || $new !== $cnf) {
            flash('error', 'New password must be at least 8 characters and match confirmation.');
            redirect('app/settings');
        }
        db()->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        audit_log('PASSWORD_CHANGED', '/app/settings', 'allowed', 'Customer updated password');
        flash('success', 'Password updated.');
    } elseif ($act === 'preferences') {
        $lim = max(1000.0, min(50000.0, (float)($_POST['monthly_transfer_limit'] ?? 10000)));
        $twoFa = !empty($_POST['two_fa_enabled']) ? 1 : 0;
        $allowed = ['tx_alerts', 'statement_ready', 'security_alerts'];
        $chosen = array_values(array_intersect($allowed, (array)($_POST['prefs'] ?? [])));
        db()->prepare("UPDATE users SET monthly_transfer_limit=?, two_fa_enabled=?, notif_prefs=? WHERE id=?")
            ->execute([$lim, $twoFa, implode(',', $chosen), $uid]);
        flash('success', 'Account settings saved.');
    }
    redirect('app/settings');
}

/* ── BANKING JSON APIs (Object-Level Access Control Demo) ── */
function api_transactions(): void {
    $aid = (int)($_GET['account_id'] ?? 0);
    $st = db()->prepare("SELECT id, user_id, account_name, account_number, currency, balance FROM accounts WHERE id=?");
    $st->execute([$aid]);
    $ac = $st->fetch();
    if (!$ac) {
        require_login(true);
        http_response_code(404);
        header('Content-Type: application/json; charset=UTF-8');
        exit(json_encode(['error' => 'Account not found']));
    }

    authorize_customer_object((int)$ac['user_id'], 'account', $aid, true);

    $tx = db()->prepare("SELECT id, tx_ref, direction, tx_type, category, counterparty, description, amount, balance_after, status, occurred_at FROM transactions WHERE account_id=? ORDER BY occurred_at DESC");
    $tx->execute([$aid]);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'account' => $ac,
        'transactions' => $tx->fetchAll(),
    ], JSON_PRETTY_PRINT);
}

function api_statement(): void {
    $id = (int)($_GET['id'] ?? 0);
    $sm = load_statement($id);
    if (!$sm) {
        require_login(true);
        http_response_code(404);
        header('Content-Type: application/json; charset=UTF-8');
        exit(json_encode(['error' => 'Statement not found']));
    }

    authorize_customer_object((int)$sm['user_id'], 'statement', $id, true);

    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['statement' => $sm], JSON_PRETTY_PRINT);
}
