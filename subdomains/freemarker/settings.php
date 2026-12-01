<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$settings = &$_SESSION['pulsefeedback']['settings'];
$flash_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_settings') {
        $settings['org_name'] = trim($_POST['org_name'] ?? $settings['org_name']);
        $settings['survey_title'] = trim($_POST['survey_title'] ?? $settings['survey_title']);
        $settings['support_email'] = trim($_POST['support_email'] ?? $settings['support_email']);
        $settings['receipt_header'] = $_POST['receipt_header'] ?? $settings['receipt_header'];
        $settings['receipt_body'] = $_POST['receipt_body'] ?? $settings['receipt_body'];
        $flash_msg = 'Settings saved.';
    } elseif ($action === 'reset') {
        unset($_SESSION['pulsefeedback']);
        pulsefeedback_init_state();
        $settings = &$_SESSION['pulsefeedback']['settings'];
        $flash_msg = 'Survey responses and settings restored to defaults.';
    }
}

pulsefeedback_render_head('Settings');
pulsefeedback_render_header('settings');
?>

<main class="pf-container">
    <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 16px;">Survey &amp; Receipt Settings</h1>

    <?php if ($flash_msg): ?>
        <div class="pf-alert-ok"><?= htmlspecialchars($flash_msg) ?></div>
    <?php endif; ?>

    <div class="pf-card">
        <div class="pf-card-head">Confirmation Receipt</div>
        <form method="POST" action="settings.php" class="pf-card-body">
            <input type="hidden" name="action" value="save_settings">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                <div class="pf-field">
                    <label class="pf-label">Organization Name</label>
                    <input type="text" name="org_name" class="pf-input" value="<?= htmlspecialchars($settings['org_name']) ?>" required>
                </div>
                <div class="pf-field">
                    <label class="pf-label">Survey Heading</label>
                    <input type="text" name="survey_title" class="pf-input" value="<?= htmlspecialchars($settings['survey_title']) ?>" required>
                </div>
            </div>

            <div class="pf-field">
                <label class="pf-label">Support Reply-To Email</label>
                <input type="email" name="support_email" class="pf-input" value="<?= htmlspecialchars($settings['support_email']) ?>">
            </div>

            <div class="pf-field">
                <label class="pf-label">Receipt Title</label>
                <input type="text" name="receipt_header" class="pf-input font-mono" style="font-size: 13px;" value="<?= htmlspecialchars($settings['receipt_header']) ?>">
            </div>

            <div class="pf-field">
                <label class="pf-label">Receipt Message Body</label>
                <textarea name="receipt_body" class="pf-textarea font-mono" style="font-size: 12.5px;" rows="5"><?= htmlspecialchars($settings['receipt_body']) ?></textarea>
            </div>

            <button type="submit" class="pf-btn pf-btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="pf-card">
        <div class="pf-card-head">Reset Data</div>
        <div class="pf-card-body" style="display: flex; justify-content: space-between; align-items: center; gap: 16px;">
            <div style="font-size: 13px; color: var(--pf-muted);">Restore default survey responses and receipt wording.</div>
            <form method="POST" action="settings.php" style="margin: 0;">
                <input type="hidden" name="action" value="reset">
                <button type="submit" class="pf-btn pf-btn-danger">Restore Defaults</button>
            </form>
        </div>
    </div>
</main>

<?php pulsefeedback_render_footer(); ?>
