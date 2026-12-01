<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$site = $_SESSION['pagecraft']['site'];
$hero = $_SESSION['pagecraft']['hero'];
$blocks = $_SESSION['pagecraft']['blocks'];

$headline_raw = $_GET['headline'] ?? $hero['headline'];
$tagline_raw = $_GET['tagline'] ?? $hero['tagline'];
$layout_raw = $_GET['layout'] ?? $hero['layout_body'];

$ctx = pagecraft_build_context();

$rendered_announcement = runErbEvaluator($site['announcement'], $ctx);
$rendered_headline = runErbEvaluator($headline_raw, $ctx);
$rendered_tagline = runErbEvaluator($tagline_raw, $ctx);
$rendered_layout = runErbEvaluator($layout_raw, $ctx);
$rendered_testimonial = runErbEvaluator($blocks['testimonial']['html'] ?? '', $ctx);
$rendered_pricing = runErbEvaluator($blocks['pricing_banner']['html'] ?? '', $ctx);
$rendered_footer = runErbEvaluator($site['footer_html'], $ctx);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($site['name']) ?> - Field Service Software</title>
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body style="background: #faf9f5;">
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

    <div style="position: fixed; bottom: 14px; right: 14px; z-index: 50;">
        <a href="index.php" class="pc-btn" style="box-shadow: 0 2px 8px rgba(0,0,0,0.12); font-size: 12px;">
            Edit in PageCraft
        </a>
    </div>
</body>
</html>
