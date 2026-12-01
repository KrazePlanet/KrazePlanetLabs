<?php
function sendflow_render_head($title) {
    $safe_title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safe_title} &mdash; SendFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
<div class="sf-shell">
HTML;
}

function sendflow_render_sidebar($active_page) {
    $ws = $_SESSION['sendflow']['workspace'];
    $ws_name = htmlspecialchars($ws['name'], ENT_QUOTES, 'UTF-8');
    $ws_domain = htmlspecialchars($ws['domain'], ENT_QUOTES, 'UTF-8');
    $initials = strtoupper(substr($ws['name'], 0, 1));

    $nav = [
        'Messaging' => [
            ['id' => 'overview', 'label' => 'Overview', 'href' => 'index.php', 'icon' => 'bi-house'],
            ['id' => 'templates', 'label' => 'Templates', 'href' => 'templates.php', 'icon' => 'bi-code-square'],
            ['id' => 'logs', 'label' => 'Delivery Logs', 'href' => 'logs.php', 'icon' => 'bi-activity'],
            ['id' => 'contacts', 'label' => 'Contacts', 'href' => 'contacts.php', 'icon' => 'bi-people'],
        ],
        'Configuration' => [
            ['id' => 'settings', 'label' => 'Domains & API', 'href' => 'settings.php', 'icon' => 'bi-sliders'],
        ]
    ];
    ?>
    <aside class="sf-sidebar">
        <div class="sf-brand">
            <a href="index.php" class="sf-brand-logo">
                <span class="sf-logo-mark">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 2L11 13"></path>
                        <path d="M22 2L15 22L11 13L2 9L22 2Z"></path>
                    </svg>
                </span>
                <span>SendFlow</span>
            </a>
            <span class="sf-env-tag">Live</span>
        </div>

        <div class="sf-workspace-pill">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
                <span class="sf-workspace-avatar"><?= $initials ?></span>
                <span class="fw-semibold text-truncate" style="max-width: 140px;"><?= $ws_name ?></span>
            </div>
            <i class="bi bi-chevron-expand text-muted" style="font-size: 11px;"></i>
        </div>

        <nav class="sf-nav">
            <?php foreach ($nav as $section => $items): ?>
                <div class="sf-nav-label"><?= $section ?></div>
                <?php foreach ($items as $item): ?>
                    <a href="<?= $item['href'] ?>" class="sf-nav-link <?= $active_page === $item['id'] ? 'active' : '' ?>">
                        <i class="bi <?= $item['icon'] ?>"></i>
                        <span><?= $item['label'] ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sf-sidebar-footer">
            <div class="sf-domain-status">
                <span class="text-truncate text-secondary font-mono" style="font-size:11.5px;"><?= $ws_domain ?></span>
                <span class="sf-badge sf-badge-success" style="font-size:10.5px;">Verified</span>
            </div>
            <div class="sf-user-row">
                <div class="sf-user-avatar">HL</div>
                <div class="lh-sm overflow-hidden">
                    <div class="fw-semibold text-truncate" style="font-size: 12.5px;">Hannah Lindqvist</div>
                    <div class="text-muted text-truncate" style="font-size: 11px;">hannah@<?= $ws_domain ?></div>
                </div>
            </div>
        </div>
    </aside>
    <div class="sf-main">
    <?php
}

function sendflow_render_topbar($page_title, $right_html = '') {
    $safe_title = htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8');
    ?>
    <header class="sf-topbar">
        <div class="d-flex align-items-center gap-2">
            <div class="dropdown d-lg-none">
                <button class="btn btn-sf-outline btn-sm" type="button" data-bs-toggle="dropdown" aria-label="Navigation">
                    <i class="bi bi-list"></i>
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="index.php">Overview</a></li>
                    <li><a class="dropdown-item" href="templates.php">Templates</a></li>
                    <li><a class="dropdown-item" href="logs.php">Delivery Logs</a></li>
                    <li><a class="dropdown-item" href="contacts.php">Contacts</a></li>
                    <li><a class="dropdown-item" href="settings.php">Domains &amp; API</a></li>
                </ul>
            </div>
            <h1 class="h6 mb-0 fw-semibold"><?= $safe_title ?></h1>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?= $right_html ?>
        </div>
    </header>
    <?php
}

function sendflow_render_footer() {
    echo <<<HTML
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
HTML;
}
