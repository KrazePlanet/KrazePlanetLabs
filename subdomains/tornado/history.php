<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$revisions = $_SESSION['devwiki']['revisions'];
$pages = $_SESSION['devwiki']['pages'];

$filter_slug = $_GET['slug'] ?? '';
if ($filter_slug !== '' && isset($pages[$filter_slug])) {
    $filtered = array_filter($revisions, function($r) use ($filter_slug) {
        return $r['slug'] === $filter_slug;
    });
    $page_title = 'History: ' . $pages[$filter_slug]['title'];
} else {
    $filter_slug = '';
    $filtered = $revisions;
    $page_title = 'Recent Changes';
}

devwiki_render_head($page_title);
devwiki_render_header('history');
devwiki_render_sidebar($filter_slug !== '' ? $filter_slug : 'history');
?>

<main class="wk-main">
    <div class="wk-page-container">
        <div class="wk-page-bar">
            <div class="wk-breadcrumb">
                <a href="index.php">Wiki</a>
                <span>/</span>
                <?php if ($filter_slug !== ''): ?>
                    <a href="<?= $filter_slug === 'home' ? 'index.php' : 'article.php?slug=' . urlencode($filter_slug) ?>"><?= htmlspecialchars($pages[$filter_slug]['title']) ?></a>
                    <span>/</span>
                    <span>History</span>
                <?php else: ?>
                    <span>Recent Changes</span>
                <?php endif; ?>
            </div>

            <?php if ($filter_slug !== ''): ?>
                <?php devwiki_render_page_tabs($filter_slug, 'history'); ?>
            <?php endif; ?>
        </div>

        <div class="wk-title-block">
            <h1 class="wk-title"><?= htmlspecialchars($page_title) ?></h1>
            <div class="wk-byline">
                <?php if ($filter_slug !== ''): ?>
                    <span>Showing revisions for this page. <a href="history.php">View all wiki changes</a></span>
                <?php else: ?>
                    <span>All page edits across the Redwood Software engineering wiki.</span>
                <?php endif; ?>
            </div>
        </div>

        <div class="wk-box">
            <div class="wk-box-head">Revision Log</div>
            <div>
                <?php if (empty($filtered)): ?>
                    <div style="padding: 24px; text-align: center; color: var(--wk-text-muted);">
                        No recorded revisions found.
                    </div>
                <?php else: ?>
                    <?php foreach ($filtered as $rev): 
                        $link = ($rev['slug'] === 'home') ? 'index.php' : 'article.php?slug=' . urlencode($rev['slug']);
                    ?>
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding: 12px 16px; border-bottom: 1px solid var(--wk-border-muted); font-size: 13.5px;">
                            <div>
                                <div style="margin-bottom: 2px;">
                                    <span class="font-mono" style="background: var(--wk-sidebar-bg); border: 1px solid var(--wk-border); border-radius: 4px; padding: 1px 6px; font-size: 11.5px; margin-right: 6px;"><?= htmlspecialchars($rev['rev']) ?></span>
                                    <a href="<?= $link ?>" style="font-weight: 600; text-decoration: none;"><?= htmlspecialchars($rev['title']) ?></a>
                                </div>
                                <div style="color: var(--wk-text-muted); font-size: 12.5px;">
                                    <?= htmlspecialchars($rev['summary']) ?> &middot; edited by <strong><?= htmlspecialchars($rev['author']) ?></strong>
                                </div>
                            </div>
                            <div style="color: var(--wk-text-muted); font-size: 12px; white-space: nowrap;">
                                <?= htmlspecialchars($rev['time']) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php devwiki_render_footer(); ?>
