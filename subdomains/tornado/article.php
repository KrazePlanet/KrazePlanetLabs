<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$pages = &$_SESSION['devwiki']['pages'];
$site = $_SESSION['devwiki']['site'];

$slug = $_GET['slug'] ?? $_GET['doc'] ?? ($default_slug ?? 'home');
if (!isset($pages[$slug])) {
    $slug = 'home';
}

// Handle posting a comment on this page
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && ($_POST['action'] ?? '') === 'add_comment') {
    $comment_body = trim($_POST['comment_body'] ?? '');
    if ($comment_body !== '') {
        $pages[$slug]['comments'][] = [
            'author' => 'David Miller',
            'time' => date('M d, Y \a\t H:i'),
            'body' => $comment_body
        ];
    }
    $redir = ($slug === 'home') ? 'index.php#comments' : 'article.php?slug=' . urlencode($slug) . '#comments';
    header('Location: ' . $redir);
    exit;
}

$page = $pages[$slug];
$ctx = devwiki_build_context($page);

$title_raw = $_GET['title'] ?? $page['title'];
$content_raw = $_GET['content'] ?? $page['content'];

$rendered_title = runTornadoEvaluator($title_raw, $ctx);
$rendered_content = runTornadoEvaluator($content_raw, $ctx);
$rendered_notice = !empty($site['notice_banner']) ? runTornadoEvaluator($site['notice_banner'], $ctx) : '';
$rendered_footer_note = !empty($site['footer_note']) ? runTornadoEvaluator($site['footer_note'], $ctx) : '';

devwiki_render_head($page['title']);
devwiki_render_header('home');
devwiki_render_sidebar($slug);
?>

<main class="wk-main">
    <div class="wk-page-container">
        <?php if ($rendered_notice !== ''): ?>
            <div class="wk-site-notice">
                <div class="wiki-note"><?= $rendered_notice ?></div>
            </div>
        <?php endif; ?>

        <!-- Breadcrumb & Wiki Tabs -->
        <div class="wk-page-bar">
            <div class="wk-breadcrumb">
                <a href="index.php">Wiki</a>
                <span>/</span>
                <span><?= htmlspecialchars($page['space']) ?></span>
                <span>/</span>
                <span><?= htmlspecialchars($page['title']) ?></span>
            </div>

            <?php devwiki_render_page_tabs($slug, 'view'); ?>
        </div>

        <!-- Page Heading -->
        <div class="wk-title-block">
            <h1 class="wk-title"><?= $rendered_title ?></h1>
            <div class="wk-byline">
                <span>Last edited by <strong><?= htmlspecialchars($page['author']) ?></strong> on <?= htmlspecialchars($page['updated_at']) ?></span>
                <span>&middot;</span>
                <span>Revision <?= htmlspecialchars($page['revision']) ?></span>
                <?php if (!empty($page['tags'])): ?>
                    <span>&middot;</span>
                    <?php foreach ($page['tags'] as $tag): ?>
                        <a href="search.php?q=<?= urlencode($tag) ?>" class="wk-tag"><?= htmlspecialchars($tag) ?></a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Rendered Page Content -->
        <article class="wk-article">
            <?= $rendered_content ?>
        </article>

        <!-- Page Footer -->
        <div class="wk-page-footer">
            <div>
                <?= $rendered_footer_note ?>
            </div>
            <div>
                <a href="editor.php?slug=<?= urlencode($slug) ?>">Improve this page</a>
            </div>
        </div>

        <!-- Team Comments -->
        <section id="comments" class="wk-comments">
            <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 14px;">
                Discussion (<?= count($page['comments']) ?>)
            </h3>

            <?php foreach ($page['comments'] as $c): ?>
                <div class="wk-comment-item">
                    <div class="wk-comment-head">
                        <strong><?= htmlspecialchars($c['author']) ?></strong> commented on <?= htmlspecialchars($c['time']) ?>
                    </div>
                    <div class="wk-comment-body">
                        <?= nl2br(htmlspecialchars($c['body'])) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <form method="POST" action="<?= $slug === 'home' ? 'index.php' : 'article.php?slug=' . urlencode($slug) ?>" style="margin-top: 14px;">
                <input type="hidden" name="action" value="add_comment">
                <textarea name="comment_body" class="wk-textarea" rows="3" placeholder="Leave a note or clarification on this page..." style="font-family: var(--wk-font-sans); margin-bottom: 8px;" required></textarea>
                <button type="submit" class="wk-btn">Comment</button>
            </form>
        </section>
    </div>
</main>

<?php devwiki_render_footer(); ?>
