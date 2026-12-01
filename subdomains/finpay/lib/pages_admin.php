<?php
/* ══════════════ FINPAY INTERNAL OPERATIONS & ACCESS POLICY ══════════════ */

function admin_home(): void {
    require_role(['admin']);
    $mode = auth_mode();
    $customers = db()->query(
        "SELECT u.*,
                (SELECT COUNT(*) FROM accounts a WHERE a.user_id=u.id) AS n_accts,
                (SELECT COALESCE(SUM(a.balance),0) FROM accounts a WHERE a.user_id=u.id AND a.currency='USD') AS total_usd
         FROM users u
         WHERE u.role='customer'
         ORDER BY u.id"
    )->fetchAll();

    $logs = db()->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 40")->fetchAll();

    app_open('Bank Operations & Governance', 'admin');
    ?>
    <div class="ph">
      <div>
        <h1>Bank Operations &amp; Access Governance</h1>
        <p class="muted small">Internal compliance controls, customer account overview, and object-ownership enforcement policy.</p>
      </div>
      <span class="tag <?= $mode === 'secure' ? 't-green' : 't-amber' ?>">
        Object Ownership Policy: <?= $mode === 'secure' ? 'Strict Reference Mode' : 'Unchecked Legacy Mode' ?>
      </span>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <h2 style="font-size:1rem;margin-bottom:6px">Customer Object Authorization Mode</h2>
      <p class="small muted" style="margin-bottom:14px;max-width:840px;line-height:1.6">
        Controls whether transaction receipts (<span class="mono">/app/transactions/view?id=</span>), account views (<span class="mono">/app/accounts/view?id=</span>), statements (<span class="mono">/app/statements/view?id=</span>, <span class="mono">/app/statements/download?id=</span>), and JSON APIs (<span class="mono">/api/transactions</span>, <span class="mono">/api/statement</span>) enforce server-side object ownership checks.
      </p>
      <form method="POST" action="<?= url('admin') ?>" style="display:flex;gap:10px;flex-wrap:wrap">
        <?= csrf_field() ?>
        <button type="submit" name="mode" value="vulnerable" class="btn <?= $mode === 'vulnerable' ? 'btn-n' : 'btn-o' ?>">
          Legacy Mode (Missing Ownership Check)
        </button>
        <button type="submit" name="mode" value="secure" class="btn <?= $mode === 'secure' ? 'btn-p' : 'btn-o' ?>">
          Secure Reference Mode (Ownership Enforced)
        </button>
      </form>
    </div>

    <div class="card tbl-wrap" style="margin-bottom:18px">
      <div class="card-hdr"><h2>Customer Accounts Summary</h2><span class="small muted"><?= count($customers) ?> customers</span></div>
      <table class="tbl">
        <thead><tr><th>Customer</th><th>Ref</th><th>Email</th><th>Accounts</th><th>Total USD</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($customers as $c): ?>
          <tr>
            <td style="font-weight:600"><?= h($c['name']) ?></td>
            <td class="mono small muted"><?= h($c['customer_ref']) ?></td>
            <td class="small muted"><?= h($c['email']) ?></td>
            <td class="mono"><?= (int)$c['n_accts'] ?></td>
            <td class="num" style="font-weight:600"><?= money((float)$c['total_usd']) ?></td>
            <td><?= status_tag($c['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Security &amp; Access Audit Log</h2><span class="small muted">Latest 40 events</span></div>
      <table class="tbl">
        <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Resource</th><th>Outcome</th><th class="hide-sm">Details</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
          <tr>
            <td class="mono small muted"><?= date('d M H:i:s', strtotime($lg['created_at'])) ?></td>
            <td><div class="small" style="font-weight:600"><?= h($lg['user_email']) ?></div><div class="small muted"><?= h($lg['user_role']) ?></div></td>
            <td class="mono small"><?= h($lg['action']) ?></td>
            <td class="mono small muted"><?= h($lg['resource']) ?></td>
            <td><?= status_tag($lg['outcome']) ?></td>
            <td class="hide-sm small muted"><?= h($lg['details']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    app_close();
}

function action_admin_mode(): void {
    require_role(['admin']);
    verify_csrf();
    $mode = ($_POST['mode'] ?? '') === 'secure' ? 'secure' : 'vulnerable';
    set_auth_mode($mode);
    audit_log('AUTH_MODE_CHANGED', '/admin', 'info', 'Switched object ownership policy to ' . $mode);
    flash('success', 'Object ownership policy updated to ' . ($mode === 'secure' ? 'Secure Reference Mode' : 'Legacy Mode') . '.');
    redirect('admin');
}
