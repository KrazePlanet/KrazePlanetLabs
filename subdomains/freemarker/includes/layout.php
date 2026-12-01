<?php
function pulsefeedback_render_head($title) {
    $safe = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safe} - PulseFeedback</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
HTML;
}

function pulsefeedback_render_header($active = 'survey') {
    $s = $_SESSION['pulsefeedback']['settings'];
    $org = htmlspecialchars($s['org_name'], ENT_QUOTES, 'UTF-8');
    ?>
    <header class="pf-header">
        <div class="pf-header-inner">
            <a href="index.php" class="pf-brand">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #2563eb;">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>PulseFeedback</span>
            </a>

            <nav class="pf-nav">
                <a href="index.php" class="pf-nav-link <?= $active === 'survey' ? 'active' : '' ?>">Survey</a>
                <a href="responses.php" class="pf-nav-link <?= $active === 'responses' ? 'active' : '' ?>">Responses</a>
                <a href="analytics.php" class="pf-nav-link <?= $active === 'analytics' ? 'active' : '' ?>">Summary</a>
                <a href="settings.php" class="pf-nav-link <?= $active === 'settings' ? 'active' : '' ?>">Settings</a>
            </nav>

            <span class="pf-org-chip"><?= $org ?></span>
        </div>
    </header>
    <?php
}

function pulsefeedback_render_footer() {
    echo "</body>\n</html>";
}
