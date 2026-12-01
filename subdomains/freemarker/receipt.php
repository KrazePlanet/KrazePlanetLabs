<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$settings = $_SESSION['pulsefeedback']['settings'];
$responses = $_SESSION['pulsefeedback']['responses'];

$id = $_GET['id'] ?? array_key_first($responses);
$entry = $responses[$id] ?? reset($responses);

$header_tpl = $_GET['header'] ?? $settings['receipt_header'];
$comments_tpl = $_GET['comments'] ?? $entry['comments'];

$ctx = pulsefeedback_build_ctx($entry);

$rendered_header = runFreeMarkerEvaluator($header_tpl, $ctx);
$rendered_name = runFreeMarkerEvaluator($entry['name'], $ctx);
$rendered_company = runFreeMarkerEvaluator($entry['company'], $ctx);
$rendered_comments = runFreeMarkerEvaluator($comments_tpl, $ctx);
$rendered_body = runFreeMarkerEvaluator($settings['receipt_body'], $ctx);

pulsefeedback_render_head('Receipt ' . $entry['id']);
pulsefeedback_render_header('responses');
?>

<main class="pf-container">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
        <a href="responses.php" class="pf-btn" style="padding: 5px 11px; font-size: 13px;">&larr; All Responses</a>
        <button type="button" onclick="window.print()" class="pf-btn" style="padding: 5px 11px; font-size: 13px;">
            <i class="bi bi-printer"></i> Print
        </button>
    </div>

    <div class="pf-card pf-receipt-top">
        <div class="pf-card-head">
            <div>
                <div style="font-size: 12px; color: var(--pf-dim);">Survey Confirmation Receipt</div>
                <h1 style="font-size: 19px; font-weight: 700; margin: 2px 0 0;"><?= $rendered_header ?></h1>
            </div>
            <span class="font-mono" style="font-size: 12px; color: var(--pf-dim);"><?= htmlspecialchars($entry['id']) ?></span>
        </div>

        <div class="pf-card-body">
            <div class="pf-receipt-meta">
                <div>
                    <div class="pf-receipt-meta-label">Respondent</div>
                    <div><strong><?= $rendered_name ?></strong></div>
                    <div style="font-size: 12px; color: var(--pf-dim);"><?= htmlspecialchars($entry['email']) ?></div>
                </div>
                <div>
                    <div class="pf-receipt-meta-label">Company &amp; Plan</div>
                    <div><?= $rendered_company ?></div>
                    <div style="font-size: 12px; color: var(--pf-dim);"><?= htmlspecialchars($entry['product']) ?></div>
                </div>
                <div>
                    <div class="pf-receipt-meta-label">Score &amp; Date</div>
                    <div><span class="pf-score-pill"><?= (int) $entry['score'] ?> / 10</span></div>
                    <div style="font-size: 12px; color: var(--pf-dim); margin-top: 2px;"><?= htmlspecialchars($entry['submitted_at']) ?></div>
                </div>
            </div>

            <?php if (trim($comments_tpl) !== ''): ?>
                <div class="pf-quote-box">
                    <?= $rendered_comments ?>
                </div>
            <?php endif; ?>

            <div style="font-size: 14px; color: var(--pf-muted); margin-top: 14px;">
                <?= $rendered_body ?>
            </div>
        </div>
    </div>
</main>

<?php pulsefeedback_render_footer(); ?>
