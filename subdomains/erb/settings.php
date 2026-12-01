<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$site = &$_SESSION['pagecraft']['site'];
$flash_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_settings') {
        $site['name'] = trim($_POST['site_name'] ?? $site['name']);
        $site['domain'] = trim($_POST['site_domain'] ?? $site['domain']);
        $site['support_email'] = trim($_POST['support_email'] ?? $site['support_email']);
        $site['footer_html'] = $_POST['footer_html'] ?? $site['footer_html'];
        $flash_msg = 'Site settings saved.';
    } elseif ($action === 'reset_site') {
        unset($_SESSION['pagecraft']);
        pagecraft_init_state();
        $site = &$_SESSION['pagecraft']['site'];
        $flash_msg = 'Site restored to defaults.';
    }
}

pagecraft_render_head('Settings');
pagecraft_render_topbar('settings', false);
?>

<main class="pc-page-wrap">
    <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 16px;">Site Settings</h1>

    <?php if ($flash_msg): ?>
        <div class="pc-alert"><?= htmlspecialchars($flash_msg) ?></div>
    <?php endif; ?>

    <div class="pc-card">
        <div class="pc-card-head">General</div>
        <div class="pc-card-body">
            <form method="POST" action="settings.php" style="display: flex; flex-direction: column; gap: 14px;">
                <input type="hidden" name="action" value="save_settings">

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <div>
                        <label class="pc-field-label">Site Name</label>
                        <input type="text" name="site_name" class="pc-input" value="<?= htmlspecialchars($site['name']) ?>" required>
                    </div>
                    <div>
                        <label class="pc-field-label">Primary Domain</label>
                        <input type="text" name="site_domain" class="pc-input font-mono" value="<?= htmlspecialchars($site['domain']) ?>" required>
                    </div>
                </div>

                <div>
                    <label class="pc-field-label">Support Email</label>
                    <input type="email" name="support_email" class="pc-input" value="<?= htmlspecialchars($site['support_email']) ?>">
                </div>

                <div>
                    <label class="pc-field-label">Footer HTML</label>
                    <textarea name="footer_html" class="pc-textarea" rows="2"><?= htmlspecialchars($site['footer_html']) ?></textarea>
                </div>

                <div>
                    <button type="submit" class="pc-btn pc-btn-primary">Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <div class="pc-card">
        <div class="pc-card-head">Reset Theme</div>
        <div class="pc-card-body" style="display: flex; align-items: center; justify-content: space-between; gap: 16px;">
            <div style="font-size: 13px; color: var(--pc-muted);">
                Restore default landing page copy, sections, and offers.
            </div>
            <form method="POST" action="settings.php" style="margin: 0;">
                <input type="hidden" name="action" value="reset_site">
                <button type="submit" class="pc-btn pc-btn-danger">Restore Defaults</button>
            </form>
        </div>
    </div>
</main>

<?php pagecraft_render_footer(); ?>
