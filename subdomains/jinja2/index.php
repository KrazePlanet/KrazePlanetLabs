<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$templates = $_SESSION['sendflow']['templates'];
$logs = $_SESSION['sendflow']['logs'];
$contacts = $_SESSION['sendflow']['contacts'];
$ws = $_SESSION['sendflow']['workspace'];

$total_sent = 0;
foreach ($templates as $tpl) {
    $total_sent += (int)$tpl['sent_count'];
}
$total_sent += max(0, count($logs) - 4);

sendflow_render_head('Overview');
sendflow_render_sidebar('overview');
sendflow_render_topbar('Overview', '
    <a href="logs.php" class="btn btn-sf-outline btn-sm"><i class="bi bi-send-check me-1"></i>View Logs</a>
    <a href="templates.php?edit=order_receipt" class="btn btn-sf-primary btn-sm"><i class="bi bi-pencil-square me-1"></i>Open Template Studio</a>
');
?>

<main class="sf-content">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Welcome back, Hannah</h2>
            <p class="text-secondary mb-0" style="font-size: 13.5px;">
                Transactional email performance and notification templates for <strong><?= htmlspecialchars($ws['name']) ?></strong>.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="sf-badge sf-badge-success"><i class="bi bi-circle-fill" style="font-size: 7px;"></i> All SMTP Relays Operational</span>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="sf-card sf-stat-card">
                <div class="sf-stat-label">Emails Sent (30d)</div>
                <div class="sf-stat-value"><?= number_format($total_sent) ?></div>
                <div class="sf-stat-delta text-success"><i class="bi bi-arrow-up-short"></i> +12.4% vs last period</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sf-card sf-stat-card">
                <div class="sf-stat-label">Deliverability Rate</div>
                <div class="sf-stat-value">99.94%</div>
                <div class="sf-stat-delta text-secondary">0.06% hard &amp; soft bounces</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sf-card sf-stat-card">
                <div class="sf-stat-label">Avg. Render &amp; Dispatch</div>
                <div class="sf-stat-value">108 ms</div>
                <div class="sf-stat-delta text-success"><i class="bi bi-lightning-charge"></i> us-west-2 edge</div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="sf-card sf-stat-card">
                <div class="sf-stat-label">Active Templates</div>
                <div class="sf-stat-value"><?= count($templates) ?></div>
                <div class="sf-stat-delta text-secondary"><?= count($contacts) ?> verified contacts</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Templates Quick Access -->
        <div class="col-lg-7">
            <div class="sf-card h-100">
                <div class="sf-card-header">
                    <h3 class="sf-card-title">Transactional Templates</h3>
                    <a href="templates.php" class="text-decoration-none fw-medium" style="font-size: 13px; color: var(--sf-primary);">Manage all &rarr;</a>
                </div>
                <div class="table-responsive">
                    <table class="sf-table">
                        <thead>
                            <tr>
                                <th>Template</th>
                                <th>Category</th>
                                <th>Open Rate</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($templates as $key => $tpl): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark"><?= htmlspecialchars($tpl['name']) ?></div>
                                    <div class="text-muted font-mono" style="font-size: 11.5px;"><?= htmlspecialchars($tpl['id']) ?></div>
                                </td>
                                <td><span class="sf-badge sf-badge-neutral"><?= htmlspecialchars($tpl['category']) ?></span></td>
                                <td class="fw-medium"><?= htmlspecialchars($tpl['open_rate']) ?></td>
                                <td class="text-end">
                                    <a href="templates.php?edit=<?= urlencode($key) ?>" class="btn btn-sf-outline btn-sm">Edit</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Recent Activity & Quick API -->
        <div class="col-lg-5 d-flex flex-column gap-4">
            <div class="sf-card">
                <div class="sf-card-header">
                    <h3 class="sf-card-title">Recent Deliveries</h3>
                    <a href="logs.php" class="text-decoration-none fw-medium" style="font-size: 13px; color: var(--sf-primary);">View logs &rarr;</a>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($logs, 0, 4) as $log): ?>
                    <a href="logs.php?inspect=<?= urlencode($log['id']) ?>" class="list-group-item list-group-item-action px-3 py-3 border-light">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold text-dark text-truncate" style="font-size: 13px; max-width: 240px;"><?= htmlspecialchars($log['to']) ?></span>
                            <span class="sf-badge sf-badge-success"><?= htmlspecialchars($log['status']) ?></span>
                        </div>
                        <div class="text-secondary text-truncate" style="font-size: 12.5px;"><?= htmlspecialchars($log['subject']) ?></div>
                        <div class="text-muted mt-1" style="font-size: 11.5px;"><?= htmlspecialchars($log['template_name']) ?> &middot; <?= htmlspecialchars($log['timestamp']) ?></div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="sf-card p-3">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold" style="font-size: 13.5px;">Quick API Trigger</span>
                    <span class="font-mono text-muted" style="font-size: 11.5px;">POST /v1/send</span>
                </div>
                <pre class="mb-0 p-3 rounded-3 font-mono" style="background: #0f172a; color: #e2e8f0; font-size: 11.5px; overflow-x: auto;">curl -X POST https://api.sendflow.io/v1/send \
  -H "Authorization: Bearer <?= htmlspecialchars(substr($ws['api_key_live'], 0, 14)) ?>..." \
  -d '{"template_id":"tpl_order_receipt","to":"alex.mercer@nexus-tech.io"}'</pre>
            </div>
        </div>
    </div>
</main>

<?php sendflow_render_footer(); ?>
