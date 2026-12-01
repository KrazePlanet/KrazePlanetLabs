<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$logs = $_SESSION['sendflow']['logs'];
$inspect_id = $_GET['inspect'] ?? ($logs[0]['id'] ?? null);
$inspected = null;

foreach ($logs as $log) {
    if ($log['id'] === $inspect_id) {
        $inspected = $log;
        break;
    }
}
if ($inspected === null && !empty($logs)) {
    $inspected = $logs[0];
}

sendflow_render_head('Delivery Logs');
sendflow_render_sidebar('logs');
sendflow_render_topbar('Delivery Logs', '
    <a href="templates.php" class="btn btn-sf-primary btn-sm"><i class="bi bi-file-earmark-code me-1"></i>Edit Templates</a>
');
?>

<main class="sf-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Delivery Logs</h2>
            <p class="text-secondary mb-0" style="font-size: 13.5px;">Real-time SMTP dispatch history and rendered message inspector.</p>
        </div>
        <span class="sf-badge sf-badge-neutral"><?= count($logs) ?> messages logged</span>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="sf-card overflow-hidden">
                <div class="sf-card-header">
                    <h3 class="sf-card-title">Recent Dispatches</h3>
                </div>
                <div class="list-group list-group-flush">
                    <?php foreach ($logs as $log):
                        $is_active = $inspected && $inspected['id'] === $log['id'];
                    ?>
                    <a href="logs.php?inspect=<?= urlencode($log['id']) ?>"
                       class="list-group-item list-group-item-action px-3 py-3 <?= $is_active ? 'bg-light border-start border-3 border-primary' : '' ?>">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="fw-semibold text-dark text-truncate" style="font-size: 13px; max-width: 220px;">
                                <?= htmlspecialchars($log['to']) ?>
                            </span>
                            <span class="sf-badge sf-badge-success"><?= htmlspecialchars($log['status']) ?></span>
                        </div>
                        <div class="text-secondary text-truncate" style="font-size: 12.5px;">
                            <?= htmlspecialchars($log['subject']) ?>
                        </div>
                        <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 11.5px;">
                            <span class="font-mono"><?= htmlspecialchars($log['id']) ?></span>
                            <span><?= htmlspecialchars($log['timestamp']) ?></span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <?php if ($inspected): ?>
            <div class="sf-card p-4">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
                    <div>
                        <span class="sf-badge sf-badge-success mb-2"><?= htmlspecialchars($inspected['status']) ?> &middot; <?= htmlspecialchars($inspected['latency']) ?></span>
                        <h3 class="h5 fw-bold mb-1"><?= htmlspecialchars($inspected['subject']) ?></h3>
                        <div class="text-secondary" style="font-size: 13px;">
                            <strong>From:</strong> <?= htmlspecialchars($inspected['from']) ?><br>
                            <strong>To:</strong> <?= htmlspecialchars($inspected['to']) ?>
                        </div>
                    </div>
                    <span class="font-mono text-muted" style="font-size: 12px;"><?= htmlspecialchars($inspected['id']) ?></span>
                </div>

                <div class="mb-2 d-flex justify-content-between align-items-center">
                    <span class="fw-semibold text-secondary" style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.04em;">Rendered Message Body</span>
                    <span class="text-muted" style="font-size: 12px;">Template: <?= htmlspecialchars($inspected['template_name']) ?></span>
                </div>

                <div class="p-3 rounded-3 border" style="background: #f8fafc;">
                    <?= $inspected['html'] ?>
                </div>
            </div>
            <?php else: ?>
            <div class="sf-card p-5 text-center text-muted">
                No delivery logs recorded yet.
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php sendflow_render_footer(); ?>
