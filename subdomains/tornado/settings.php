<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$site = &$_SESSION['devwiki']['site'];
$flash_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_site') {
        $site['title'] = trim($_POST['site_title'] ?? $site['title']);
        $site['org'] = trim($_POST['site_org'] ?? $site['org']);
        $site['git_remote'] = trim($_POST['git_remote'] ?? $site['git_remote']);
        $site['notice_banner'] = $_POST['notice_banner'] ?? '';
        $site['footer_note'] = $_POST['footer_note'] ?? $site['footer_note'];
        $flash_msg = 'Wiki settings saved.';
    } elseif ($action === 'reset_wiki') {
        unset($_SESSION['devwiki']);
        devwiki_init_state();
        $site = &$_SESSION['devwiki']['site'];
        $flash_msg = 'Wiki pages and settings restored from repository defaults.';
    }
}

devwiki_render_head('Wiki Settings');
devwiki_render_header('settings');
devwiki_render_sidebar('settings');
?>

<main class="wk-main">
    <div class="wk-page-container">
        <div class="wk-page-bar">
            <div class="wk-breadcrumb">
                <a href="index.php">Wiki</a>
                <span>/</span>
                <span>Settings</span>
            </div>
        </div>

        <div class="wk-title-block">
            <h1 class="wk-title">Wiki Settings</h1>
        </div>

        <?php if ($flash_msg): ?>
            <div class="wk-alert-ok">
                <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($flash_msg) ?>
            </div>
        <?php endif; ?>

        <div class="wk-box">
            <div class="wk-box-head">General Settings</div>
            <div class="wk-box-body">
                <form method="POST" action="settings.php">
                    <input type="hidden" name="action" value="save_site">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Wiki Name</label>
                            <input type="text" name="site_title" class="wk-input" value="<?= htmlspecialchars($site['title']) ?>" required>
                        </div>
                        <div>
                            <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Organization</label>
                            <input type="text" name="site_org" class="wk-input" value="<?= htmlspecialchars($site['org']) ?>" required>
                        </div>
                    </div>

                    <div style="margin-bottom: 14px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Git Mirror Remote</label>
                        <input type="text" name="git_remote" class="wk-input font-mono" value="<?= htmlspecialchars($site['git_remote']) ?>">
                    </div>

                    <div style="margin-bottom: 14px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Site Announcement Banner (optional)</label>
                        <textarea name="notice_banner" class="wk-textarea" rows="2" placeholder="Leave blank for no banner."><?= htmlspecialchars($site['notice_banner']) ?></textarea>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Page Footer</label>
                        <textarea name="footer_note" class="wk-textarea" rows="2"><?= htmlspecialchars($site['footer_note']) ?></textarea>
                    </div>

                    <button type="submit" class="wk-btn wk-btn-primary">Save Settings</button>
                </form>
            </div>
        </div>

        <div class="wk-box">
            <div class="wk-box-head">Repository Sync</div>
            <div class="wk-box-body" style="display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
                <div style="font-size: 13.5px;">
                    <strong>Reset local wiki state</strong>
                    <div style="color: var(--wk-text-muted); font-size: 12.5px;">Discard unsaved session edits and re-sync all pages from <code>main</code>.</div>
                </div>
                <form method="POST" action="settings.php" style="margin: 0;">
                    <input type="hidden" name="action" value="reset_wiki">
                    <button type="submit" class="wk-btn wk-btn-danger">Re-sync from Git</button>
                </form>
            </div>
        </div>
    </div>
</main>

<?php devwiki_render_footer(); ?>
