<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$pages = &$_SESSION['devwiki']['pages'];
$revisions = &$_SESSION['devwiki']['revisions'];

$is_new = isset($_GET['new']) && $_GET['new'] == '1';
$slug = $_GET['slug'] ?? $_GET['doc'] ?? 'home';
if (!$is_new && !isset($pages[$slug])) {
    $slug = 'home';
}

$current = $is_new ? [
    'slug' => '',
    'title' => '',
    'space' => 'Onboarding',
    'author' => 'David Miller',
    'author_email' => 'dmiller@redwood.internal',
    'updated_at' => date('M d, Y'),
    'revision' => 'r1',
    'tags' => [],
    'content' => "<h2>Overview</h2>\n<p>Describe the purpose and steps here.</p>\n\n<h2>Commands</h2>\n<pre><code># Example command\n</code></pre>",
    'comments' => []
] : $pages[$slug];

$title_input = $_POST['title'] ?? $current['title'];
$space_input = $_POST['space'] ?? $current['space'];
$tags_input = $_POST['tags'] ?? implode(', ', $current['tags'] ?? []);
$edit_summary = $_POST['edit_summary'] ?? '';
$content_input = $_POST['content'] ?? $current['content'];

$show_preview = false;
$rendered_title = '';
$rendered_content = '';
$error_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? 'preview';

    if ($action === 'save') {
        $clean_title = trim($title_input);
        if ($clean_title === '') {
            $error_msg = 'Page title cannot be empty.';
        } else {
            if ($is_new) {
                $target_slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $clean_title), '-'));
                if ($target_slug === '' || isset($pages[$target_slug])) {
                    $target_slug = 'page-' . substr(md5(uniqid('', true)), 0, 6);
                }
                $new_rev = 'r1';
            } else {
                $target_slug = $slug;
                $old_num = (int) ltrim($current['revision'], 'r');
                $new_rev = 'r' . ($old_num + 1);
            }

            $tag_list = array_values(array_filter(array_map('trim', explode(',', $tags_input))));

            $pages[$target_slug] = [
                'slug' => $target_slug,
                'title' => $clean_title,
                'space' => $space_input,
                'author' => 'David Miller',
                'author_email' => 'dmiller@redwood.internal',
                'updated_at' => date('M d, Y'),
                'revision' => $new_rev,
                'tags' => $tag_list,
                'content' => $content_input,
                'comments' => $current['comments'] ?? []
            ];

            array_unshift($revisions, [
                'slug' => $target_slug,
                'title' => $clean_title,
                'rev' => $new_rev,
                'author' => 'David Miller',
                'summary' => $edit_summary !== '' ? $edit_summary : ($is_new ? 'Created page' : 'Updated page content'),
                'time' => date('M d, Y')
            ]);

            $dest = ($target_slug === 'home') ? 'index.php' : 'article.php?slug=' . urlencode($target_slug);
            header('Location: ' . $dest);
            exit;
        }
    } else {
        $show_preview = true;
    }
}

if ($show_preview) {
    $ctx = devwiki_build_context([
        'slug' => $is_new ? 'draft' : $slug,
        'title' => $title_input,
        'space' => $space_input,
        'author' => 'David Miller',
        'author_email' => 'dmiller@redwood.internal',
        'updated_at' => date('M d, Y'),
        'revision' => $current['revision']
    ]);
    $rendered_title = runTornadoEvaluator($title_input, $ctx);
    $rendered_content = runTornadoEvaluator($content_input, $ctx);
}

devwiki_render_head($is_new ? 'New Page' : 'Edit: ' . $current['title']);
devwiki_render_header('home');
devwiki_render_sidebar($is_new ? '' : $slug);
?>

<main class="wk-main">
    <div class="wk-page-container">
        <div class="wk-page-bar">
            <div class="wk-breadcrumb">
                <a href="index.php">Wiki</a>
                <span>/</span>
                <?php if ($is_new): ?>
                    <span>New Page</span>
                <?php else: ?>
                    <span><?= htmlspecialchars($current['space']) ?></span>
                    <span>/</span>
                    <a href="<?= $slug === 'home' ? 'index.php' : 'article.php?slug=' . urlencode($slug) ?>"><?= htmlspecialchars($current['title']) ?></a>
                    <span>/</span>
                    <span>Edit</span>
                <?php endif; ?>
            </div>

            <?php if (!$is_new): ?>
                <?php devwiki_render_page_tabs($slug, 'edit'); ?>
            <?php endif; ?>
        </div>

        <h1 class="wk-title" style="margin-bottom: 18px;">
            <?= $is_new ? 'Create new page' : 'Editing "' . htmlspecialchars($current['title']) . '"' ?>
        </h1>

        <?php if ($error_msg): ?>
            <div style="background: #ffebe9; border: 1px solid rgba(207,34,46,0.3); color: #cf222e; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; font-size: 13.5px;">
                <?= htmlspecialchars($error_msg) ?>
            </div>
        <?php endif; ?>

        <?php if ($show_preview): ?>
            <div class="wk-box" style="margin-bottom: 22px;">
                <div class="wk-box-head" style="display: flex; justify-content: space-between; align-items: center;">
                    <span>Preview</span>
                    <span style="font-weight: 400; color: var(--wk-text-muted); font-size: 12px;">Unsaved draft</span>
                </div>
                <div class="wk-box-body">
                    <h1 class="wk-title" style="border-bottom: 1px solid var(--wk-border-muted); padding-bottom: 8px; margin-bottom: 14px;">
                        <?= $rendered_title !== '' ? $rendered_title : '<span style="color:#8c959f;">Untitled page</span>' ?>
                    </h1>
                    <div class="wk-article">
                        <?= $rendered_content ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="editor.php<?= $is_new ? '?new=1' : '?slug=' . urlencode($slug) ?>">
            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Page Title</label>
                <input type="text" name="title" class="wk-input" value="<?= htmlspecialchars($title_input) ?>" placeholder="e.g. Redis Cluster Failover Notes" required>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Space</label>
                    <select name="space" class="wk-select">
                        <option value="Onboarding" <?= $space_input === 'Onboarding' ? 'selected' : '' ?>>Onboarding</option>
                        <option value="Infrastructure" <?= $space_input === 'Infrastructure' ? 'selected' : '' ?>>Infrastructure</option>
                        <option value="Architecture" <?= $space_input === 'Architecture' ? 'selected' : '' ?>>Architecture</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Tags (comma-separated)</label>
                    <input type="text" name="tags" class="wk-input" value="<?= htmlspecialchars($tags_input) ?>" placeholder="docker, deploy, ops">
                </div>
            </div>

            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Content</label>
                <div class="wk-editor-toolbar">
                    <div style="display: flex; align-items: center; gap: 2px;">
                        <button type="button" class="wk-tb-btn" onclick="wrapSelection('<strong>', '</strong>')" title="Bold"><strong>B</strong></button>
                        <button type="button" class="wk-tb-btn" onclick="wrapSelection('<em>', '</em>')" title="Italic"><em>I</em></button>
                        <button type="button" class="wk-tb-btn" onclick="wrapSelection('<h2>', '</h2>')" title="Heading">H2</button>
                        <button type="button" class="wk-tb-btn" onclick="wrapSelection('<code>', '</code>')" title="Inline Code"><code>&lt;/&gt;</code></button>
                        <button type="button" class="wk-tb-btn" onclick="insertSnippet('<pre><code>\n\n</code></pre>')" title="Code Block">Code block</button>
                        <button type="button" class="wk-tb-btn" onclick="insertSnippet('<div class=&quot;wiki-note&quot;>\n    <strong>Note:</strong> \n</div>')" title="Callout Note">Note</button>
                    </div>
                </div>
                <textarea name="content" id="wikiContentInput" class="wk-textarea" rows="18" required><?= htmlspecialchars($content_input) ?></textarea>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px;">Edit summary (optional)</label>
                <input type="text" name="edit_summary" class="wk-input" value="<?= htmlspecialchars($edit_summary) ?>" placeholder="Briefly describe what you changed">
            </div>

            <div style="display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                <a href="<?= $is_new ? 'index.php' : ($slug === 'home' ? 'index.php' : 'article.php?slug=' . urlencode($slug)) ?>" class="wk-btn">Cancel</a>
                <div style="display: flex; gap: 8px;">
                    <button type="submit" name="action" value="preview" class="wk-btn">Preview</button>
                    <button type="submit" name="action" value="save" class="wk-btn wk-btn-primary">Save Page</button>
                </div>
            </div>
        </form>
    </div>
</main>

<script>
function wrapSelection(before, after) {
    var el = document.getElementById('wikiContentInput');
    var start = el.selectionStart;
    var end = el.selectionEnd;
    var selected = el.value.substring(start, end) || 'text';
    el.value = el.value.substring(0, start) + before + selected + after + el.value.substring(end);
    el.focus();
    el.selectionStart = start + before.length;
    el.selectionEnd = start + before.length + selected.length;
}
function insertSnippet(snippet) {
    var el = document.getElementById('wikiContentInput');
    var start = el.selectionStart;
    var end = el.selectionEnd;
    el.value = el.value.substring(0, start) + snippet + el.value.substring(end);
    el.focus();
    el.selectionStart = el.selectionEnd = start + snippet.length;
}
</script>

<?php devwiki_render_footer(); ?>
