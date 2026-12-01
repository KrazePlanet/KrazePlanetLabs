<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$blocks = &$_SESSION['pagecraft']['blocks'];
$flash_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $block_id = $_POST['block_id'] ?? '';
    if (isset($blocks[$block_id])) {
        $blocks[$block_id]['html'] = $_POST['html'] ?? $blocks[$block_id]['html'];
        $blocks[$block_id]['updated_at'] = date('M d, Y');
        $flash_msg = 'Section updated.';
    }
}

$ctx = pagecraft_build_context();

pagecraft_render_head('Sections');
pagecraft_render_topbar('modules', false);
?>

<main class="pc-page-wrap">
    <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 16px;">Page Sections</h1>

    <?php if ($flash_msg): ?>
        <div class="pc-alert"><?= htmlspecialchars($flash_msg) ?></div>
    <?php endif; ?>

    <?php foreach ($blocks as $id => $blk): 
        $rendered = runErbEvaluator($blk['html'], $ctx);
    ?>
        <div class="pc-card">
            <div class="pc-card-head">
                <span><?= htmlspecialchars($blk['name']) ?></span>
                <span style="font-size: 12px; font-weight: 400; color: var(--pc-dim);">Updated <?= htmlspecialchars($blk['updated_at']) ?></span>
            </div>
            <div class="pc-card-body">
                <form method="POST" action="modules.php" style="margin-bottom: 14px;">
                    <input type="hidden" name="block_id" value="<?= htmlspecialchars($id) ?>">
                    <textarea name="html" class="pc-textarea" rows="5" style="margin-bottom: 10px;"><?= htmlspecialchars($blk['html']) ?></textarea>
                    <button type="submit" class="pc-btn pc-btn-primary">Save Section</button>
                </form>

                <div style="border-top: 1px solid var(--pc-border); padding-top: 12px;">
                    <div style="font-size: 11.5px; color: var(--pc-dim); margin-bottom: 6px;">Rendered output</div>
                    <div style="background: #faf9f5; border: 1px solid var(--pc-border); border-radius: 6px; padding: 14px;">
                        <?= $rendered ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</main>

<?php pagecraft_render_footer(); ?>
