<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$pages = $_SESSION['devwiki']['pages'];

$q = trim($_GET['q'] ?? '');
$rendered_q = '';
$matches = [];

if ($q !== '') {
    $rendered_q = runTornadoEvaluator($q);

    foreach ($pages as $slug => $p) {
        $hit = false;
        if (stripos($p['title'], $q) !== false) $hit = true;
        if (stripos($p['content'], $q) !== false) $hit = true;
        if (stripos($p['space'], $q) !== false) $hit = true;
        foreach ($p['tags'] as $t) {
            if (stripos($t, $q) !== false) $hit = true;
        }
        if ($hit) {
            $matches[$slug] = $p;
        }
    }
}

devwiki_render_head($q !== '' ? 'Search: ' . $q : 'Search Wiki');
devwiki_render_header('home');
devwiki_render_sidebar('');
?>

<main class="wk-main">
    <div class="wk-page-container">
        <div class="wk-page-bar">
            <div class="wk-breadcrumb">
                <a href="index.php">Wiki</a>
                <span>/</span>
                <span>Search</span>
            </div>
        </div>

        <div class="wk-title-block">
            <h1 class="wk-title">Search Wiki</h1>
        </div>

        <form action="search.php" method="GET" style="display: flex; gap: 8px; margin-bottom: 20px;">
            <input type="text" name="q" class="wk-input" placeholder="Search page titles, commands, or tags..." value="<?= htmlspecialchars($q) ?>" autofocus>
            <button type="submit" class="wk-btn wk-btn-primary">Search</button>
        </form>

        <?php if ($q !== ''): ?>
            <p style="font-size: 13.5px; color: var(--wk-text-muted); margin-bottom: 16px;">
                Showing <?= count($matches) ?> result<?= count($matches) === 1 ? '' : 's' ?> for <strong><?= $rendered_q ?></strong>
            </p>

            <?php if (!empty($matches)): ?>
                <div class="wk-box">
                    <?php foreach ($matches as $slug => $p): 
                        $href = ($slug === 'home') ? 'index.php' : 'article.php?slug=' . urlencode($slug);
                        $plain_snippet = trim(preg_replace('/\s+/', ' ', strip_tags($p['content'])));
                        if (strlen($plain_snippet) > 190) {
                            $plain_snippet = substr($plain_snippet, 0, 190) . '...';
                        }
                    ?>
                        <div style="padding: 14px 16px; border-bottom: 1px solid var(--wk-border-muted);">
                            <div style="margin-bottom: 4px;">
                                <a href="<?= $href ?>" style="font-size: 15.5px; font-weight: 600; text-decoration: none;">
                                    <?= htmlspecialchars($p['title']) ?>
                                </a>
                                <span style="font-size: 12px; color: var(--wk-text-muted); margin-left: 8px;">
                                    in <?= htmlspecialchars($p['space']) ?>
                                </span>
                            </div>
                            <p style="margin: 0 0 6px; font-size: 13.5px; color: var(--wk-text-muted);">
                                <?= htmlspecialchars($plain_snippet) ?>
                            </p>
                            <div style="font-size: 12px; color: var(--wk-text-muted);">
                                Updated <?= htmlspecialchars($p['updated_at']) ?> by <?= htmlspecialchars($p['author']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="wk-box">
                    <div class="wk-box-body" style="color: var(--wk-text-muted); font-size: 14px;">
                        No pages matched your search.
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p style="color: var(--wk-text-muted); font-size: 14px;">
                Search across <?= count($pages) ?> wiki pages.
            </p>
        <?php endif; ?>
    </div>
</main>

<?php devwiki_render_footer(); ?>
