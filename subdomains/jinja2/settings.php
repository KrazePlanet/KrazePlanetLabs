<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$ws = &$_SESSION['sendflow']['workspace'];
$flash_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_workspace') {
        $ws['name'] = trim($_POST['ws_name'] ?? $ws['name']);
        $ws['support_email'] = trim($_POST['support_email'] ?? $ws['support_email']);
        $ws['address'] = trim($_POST['address'] ?? $ws['address']);
        $ws['footer_template'] = $_POST['footer_template'] ?? $ws['footer_template'];
        $ws['webhook_url'] = trim($_POST['webhook_url'] ?? $ws['webhook_url']);
        $flash_msg = 'Workspace branding and notification settings saved.';
    } elseif ($action === 'reset_demo') {
        unset($_SESSION['sendflow']);
        sendflow_init_state();
        $ws = &$_SESSION['sendflow']['workspace'];
        $flash_msg = 'Workspace settings and templates restored to defaults.';
    }
}

sendflow_render_head('Workspace & API');
sendflow_render_sidebar('settings');
sendflow_render_topbar('Workspace & API');
?>

<main class="sf-content">
    <?php if ($flash_msg): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3" style="font-size: 13.5px;">
            <i class="bi bi-check-circle-fill me-2"></i><?= htmlspecialchars($flash_msg) ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <h2 class="h4 fw-bold mb-1">Workspace &amp; API Settings</h2>
        <p class="text-secondary mb-0" style="font-size: 13.5px;">Configure sender identity, global email footer template, API credentials, and webhooks.</p>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" action="settings.php" class="sf-card p-4">
                <input type="hidden" name="action" value="save_workspace">
                <h3 class="h6 fw-bold mb-3">Branding &amp; Global Email Footer</h3>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-medium" style="font-size: 13px;">Workspace Name</label>
                        <input type="text" name="ws_name" class="form-control" value="<?= htmlspecialchars($ws['name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-medium" style="font-size: 13px;">Support Reply-To Email</label>
                        <input type="email" name="support_email" class="form-control" value="<?= htmlspecialchars($ws['support_email']) ?>">
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium" style="font-size: 13px;">Physical Mailing Address (CAN-SPAM)</label>
                    <input type="text" name="address" class="form-control" value="<?= htmlspecialchars($ws['address']) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium" style="font-size: 13px;">Global Email Footer Template</label>
                    <textarea name="footer_template" rows="3" class="form-control font-mono" style="font-size: 12.5px;"><?= htmlspecialchars($ws['footer_template']) ?></textarea>
                    <div class="form-text">Automatically rendered and appended to all outgoing transactional emails.</div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-medium" style="font-size: 13px;">Delivery Webhook Endpoint</label>
                    <input type="url" name="webhook_url" class="form-control font-mono" style="font-size: 13px;" value="<?= htmlspecialchars($ws['webhook_url']) ?>">
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-sf-primary">Save Settings</button>
                </div>
            </form>
        </div>

        <div class="col-lg-5 d-flex flex-column gap-4">
            <div class="sf-card p-4">
                <h3 class="h6 fw-bold mb-3">API Credentials</h3>
                <div class="mb-3">
                    <label class="form-label text-muted mb-1" style="font-size: 12px;">Live Secret Key</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control font-mono bg-light" value="<?= htmlspecialchars($ws['api_key_live']) ?>" readonly>
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                    </div>
                </div>
                <div>
                    <label class="form-label text-muted mb-1" style="font-size: 12px;">Sandbox Key</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control font-mono bg-light" value="<?= htmlspecialchars($ws['api_key_test']) ?>" readonly>
                        <span class="input-group-text"><i class="bi bi-terminal"></i></span>
                    </div>
                </div>
            </div>

            <div class="sf-card p-4">
                <h3 class="h6 fw-bold mb-2">Sending Domain DNS</h3>
                <p class="text-secondary mb-3" style="font-size: 13px;">Domain <strong class="font-mono"><?= htmlspecialchars($ws['domain']) ?></strong> is verified for DKIM, SPF, and DMARC.</p>
                <div class="d-flex flex-column gap-2" style="font-size: 12.5px;">
                    <div class="d-flex justify-content-between p-2 rounded bg-light border">
                        <span class="font-mono">SPF (TXT)</span>
                        <span class="sf-badge sf-badge-success">Verified</span>
                    </div>
                    <div class="d-flex justify-content-between p-2 rounded bg-light border">
                        <span class="font-mono">DKIM (CNAME)</span>
                        <span class="sf-badge sf-badge-success">Verified</span>
                    </div>
                </div>
            </div>

            <form method="POST" action="settings.php" class="sf-card p-4">
                <input type="hidden" name="action" value="reset_demo">
                <h3 class="h6 fw-bold mb-1">Reset Workspace</h3>
                <p class="text-secondary mb-3" style="font-size: 12.5px;">Restore default templates, contacts, and delivery logs.</p>
                <button type="submit" class="btn btn-sf-outline btn-sm text-danger border-danger-subtle">Restore Default Settings</button>
            </form>
        </div>
    </div>
</main>

<?php sendflow_render_footer(); ?>
