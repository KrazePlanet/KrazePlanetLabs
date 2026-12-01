<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$site = &$_SESSION['pagecraft']['site'];
$hero = &$_SESSION['pagecraft']['hero'];
$blocks = $_SESSION['pagecraft']['blocks'];

$announcement_input = $_POST['announcement'] ?? $site['announcement'];
$headline_input = $_POST['headline'] ?? $hero['headline'];
$tagline_input = $_POST['tagline'] ?? $hero['tagline'];
$cta_input = $_POST['cta_text'] ?? $hero['cta_text'];
$layout_input = $_POST['layout_body'] ?? $hero['layout_body'];

$flash_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? 'preview';
    if ($action === 'publish') {
        $site['announcement'] = $announcement_input;
        $hero['headline'] = $headline_input;
        $hero['tagline'] = $tagline_input;
        $hero['cta_text'] = $cta_input;
        $hero['layout_body'] = $layout_input;
        $flash_msg = 'Changes published to live site.';
    }
}

$ctx = pagecraft_build_context();
$ctx['campaign']['cta_text'] = $cta_input;

$rendered_announcement = runErbEvaluator($announcement_input, $ctx);
$rendered_headline = runErbEvaluator($headline_input, $ctx);
$rendered_tagline = runErbEvaluator($tagline_input, $ctx);
$rendered_layout = runErbEvaluator($layout_input, $ctx);
$rendered_testimonial = runErbEvaluator($blocks['testimonial']['html'] ?? '', $ctx);
$rendered_pricing = runErbEvaluator($blocks['pricing_banner']['html'] ?? '', $ctx);
$rendered_footer = runErbEvaluator($site['footer_html'], $ctx);

pagecraft_render_head('Site Editor');
pagecraft_render_topbar('customizer', true);
?>

<div class="pc-customizer">
    <!-- Left Inspector Panel -->
    <aside class="pc-inspector">
        <div class="pc-inspector-head">
            <span>Home Page</span>
            <span style="font-size: 11.5px; color: var(--pc-dim); font-weight: 400;">Hero &amp; Banner</span>
        </div>

        <form id="editorForm" method="POST" action="index.php" class="pc-inspector-body">
            <?php if ($flash_msg): ?>
                <div class="pc-alert" style="margin-bottom: 0;"><?= htmlspecialchars($flash_msg) ?></div>
            <?php endif; ?>

            <div>
                <label class="pc-field-label" for="announcementInput">Announcement Bar</label>
                <input type="text" id="announcementInput" name="announcement" class="pc-input font-mono" style="font-size: 12px;" value="<?= htmlspecialchars($announcement_input) ?>">
            </div>

            <div>
                <label class="pc-field-label" for="headlineInput">Hero Headline</label>
                <input type="text" id="headlineInput" name="headline" class="pc-input" value="<?= htmlspecialchars($headline_input) ?>" required>
            </div>

            <div>
                <label class="pc-field-label" for="taglineInput">Subheadline</label>
                <textarea id="taglineInput" name="tagline" class="pc-textarea" rows="2" style="font-family: var(--pc-font-sans); font-size: 13px;"><?= htmlspecialchars($tagline_input) ?></textarea>
            </div>

            <div>
                <label class="pc-field-label" for="ctaInput">Primary Button Label</label>
                <input type="text" id="ctaInput" name="cta_text" class="pc-input" value="<?= htmlspecialchars($cta_input) ?>">
            </div>

            <div>
                <label class="pc-field-label" for="layoutInput">Hero Actions &amp; Markup</label>
                <textarea id="layoutInput" name="layout_body" class="pc-textarea" rows="9"><?= htmlspecialchars($layout_input) ?></textarea>
            </div>
        </form>

        <div class="pc-inspector-foot">
            <button type="submit" form="editorForm" name="action" value="preview" class="pc-btn" style="flex: 1;">
                Preview
            </button>
            <button type="submit" form="editorForm" name="action" value="publish" class="pc-btn pc-btn-primary" style="flex: 1.4;">
                Publish
            </button>
        </div>
    </aside>

    <!-- Live Site Preview Canvas -->
    <main class="pc-canvas-wrap">
        <div class="pc-preview-frame" id="previewFrame">
            <div class="pc-browser-chrome">
                <div class="pc-dots"><span></span><span></span><span></span></div>
                <div class="pc-url-bar">https://<?= htmlspecialchars($site['domain']) ?>/</div>
            </div>

            <?php
            pagecraft_render_public_site(
                $rendered_announcement,
                $rendered_headline,
                $rendered_tagline,
                $rendered_layout,
                $rendered_testimonial,
                $rendered_pricing,
                $rendered_footer,
                $site['name']
            );
            ?>
        </div>
    </main>
</div>

<script>
function setPreviewDevice(mode) {
    var frame = document.getElementById('previewFrame');
    var btnD = document.getElementById('btnDesktop');
    var btnM = document.getElementById('btnMobile');
    if (mode === 'mobile') {
        frame.classList.add('mobile');
        btnM.classList.add('active');
        btnD.classList.remove('active');
    } else {
        frame.classList.remove('mobile');
        btnD.classList.add('active');
        btnM.classList.remove('active');
    }
}
</script>

<?php pagecraft_render_footer(); ?>
