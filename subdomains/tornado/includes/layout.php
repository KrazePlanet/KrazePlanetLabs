<?php
function devwiki_render_head($title) {
    $safe_title = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safe_title} - DevWiki</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
HTML;
}

function devwiki_render_header($active_tab = 'home') {
    $site = $_SESSION['devwiki']['site'];
    $org = htmlspecialchars($site['org'], ENT_QUOTES, 'UTF-8');
    $q_val = isset($_GET['q']) ? htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8') : '';
    ?>
    <header class="wk-header">
        <div class="wk-header-left">
            <a href="index.php" class="wk-brand">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: #58a6ff;">
                    <path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"></path>
                </svg>
                <span>DevWiki</span>
                <span class="wk-brand-org">/ <?= $org ?></span>
            </a>

            <nav class="wk-top-nav">
                <a href="index.php" class="wk-top-link <?= $active_tab === 'home' ? 'active' : '' ?>">Home</a>
                <a href="history.php" class="wk-top-link <?= $active_tab === 'history' ? 'active' : '' ?>">Recent Changes</a>
                <a href="settings.php" class="wk-top-link <?= $active_tab === 'settings' ? 'active' : '' ?>">Settings</a>
            </nav>
        </div>

        <div class="wk-header-right">
            <form action="search.php" method="GET" class="wk-header-search">
                <i class="bi bi-search"></i>
                <input type="text" name="q" id="globalWikiSearch" placeholder="Search wiki..." value="<?= $q_val ?>" autocomplete="off">
                <kbd>/</kbd>
            </form>

            <a href="editor.php?new=1" class="wk-btn-new">
                <i class="bi bi-plus"></i> New Page
            </a>

            <div class="wk-user-pill" title="Signed in as David Miller (dmiller@redwood.internal)">
                <span class="wk-avatar">DM</span>
                <span class="d-none d-md-inline">dmiller</span>
            </div>
        </div>
    </header>
    <div class="wk-shell">
    <?php
}

function devwiki_render_sidebar($active_slug = '') {
    $pages = $_SESSION['devwiki']['pages'];

    $groups = [];
    foreach ($pages as $slug => $p) {
        $space = $p['space'] ?? 'General';
        $groups[$space][$slug] = $p;
    }
    ?>
    <aside class="wk-sidebar">
        <div class="wk-tree-filter">
            <i class="bi bi-funnel"></i>
            <input type="text" id="pageTreeFilter" placeholder="Filter pages..." autocomplete="off">
        </div>

        <div id="pageTreeList">
            <?php foreach ($groups as $space => $items): ?>
                <div class="wk-tree-group">
                    <div class="wk-tree-label"><?= htmlspecialchars($space) ?></div>
                    <?php foreach ($items as $slug => $p): 
                        $href = ($slug === 'home') ? 'index.php' : 'article.php?slug=' . urlencode($slug);
                        $is_active = ($active_slug === $slug);
                    ?>
                        <a href="<?= $href ?>" class="wk-tree-link <?= $is_active ? 'active' : '' ?>" data-title="<?= htmlspecialchars(strtolower($p['title'])) ?>">
                            <i class="bi <?= $slug === 'home' ? 'bi-house' : 'bi-file-text' ?>"></i>
                            <span style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?= htmlspecialchars($p['title']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="wk-sidebar-bottom">
            <a href="history.php" class="wk-tree-link <?= $active_slug === 'history' ? 'active' : '' ?>">
                <i class="bi bi-clock-history"></i>
                <span>Revision History</span>
            </a>
            <a href="settings.php" class="wk-tree-link <?= $active_slug === 'settings' ? 'active' : '' ?>">
                <i class="bi bi-gear"></i>
                <span>Wiki Settings</span>
            </a>
        </div>
    </aside>
    <?php
}

function devwiki_render_page_tabs($slug, $active_mode = 'view') {
    $view_href = ($slug === 'home') ? 'index.php' : 'article.php?slug=' . urlencode($slug);
    $edit_href = 'editor.php?slug=' . urlencode($slug);
    $hist_href = 'history.php?slug=' . urlencode($slug);
    ?>
    <div class="wk-tabs">
        <a href="<?= $view_href ?>" class="wk-tab <?= $active_mode === 'view' ? 'active' : '' ?>">
            <i class="bi bi-book"></i> Read
        </a>
        <a href="<?= $edit_href ?>" class="wk-tab <?= $active_mode === 'edit' ? 'active' : '' ?>">
            <i class="bi bi-pencil"></i> Edit
        </a>
        <a href="<?= $hist_href ?>" class="wk-tab <?= $active_mode === 'history' ? 'active' : '' ?>">
            <i class="bi bi-clock-history"></i> History
        </a>
    </div>
    <?php
}

function devwiki_render_footer() {
    ?>
    </div>
    <script>
    (function() {
        // '/' shortcut focuses search
        document.addEventListener('keydown', function(e) {
            if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') {
                e.preventDefault();
                var s = document.getElementById('globalWikiSearch');
                if (s) s.focus();
            }
        });

        // Page tree live filter
        var filterInput = document.getElementById('pageTreeFilter');
        if (filterInput) {
            filterInput.addEventListener('input', function() {
                var q = this.value.toLowerCase().trim();
                var links = document.querySelectorAll('#pageTreeList .wk-tree-link');
                links.forEach(function(link) {
                    var title = link.getAttribute('data-title') || '';
                    link.style.display = (!q || title.indexOf(q) !== -1) ? 'flex' : 'none';
                });
            });
        }

        // Add copy button to <pre> code blocks
        document.querySelectorAll('.wk-article pre').forEach(function(pre) {
            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'wk-copy-btn';
            btn.textContent = 'Copy';
            btn.addEventListener('click', function() {
                var code = pre.querySelector('code');
                var text = code ? code.innerText : pre.innerText;
                if (navigator.clipboard) {
                    navigator.clipboard.writeText(text);
                }
                btn.textContent = 'Copied';
                setTimeout(function() { btn.textContent = 'Copy'; }, 1500);
            });
            pre.appendChild(btn);
        });
    })();
    </script>
    </body>
    </html>
    <?php
}
