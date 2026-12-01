<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$settings = $_SESSION['pulsefeedback']['settings'];
$responses = &$_SESSION['pulsefeedback']['responses'];

$name_val = $_POST['name'] ?? 'Jordan Hayes';
$email_val = $_POST['email'] ?? 'jhayes@northbridgefreight.com';
$company_val = $_POST['company'] ?? 'Northbridge Freight';
$product_val = $_POST['product'] ?? 'Team Workspace';
$score_val = isset($_POST['score']) ? max(0, min(10, (int) $_POST['score'])) : 10;
$comments_val = $_POST['comments'] ?? 'CSV import and role permissions worked out of the box for our team.';

$submitted_receipt = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $new_id = 'FBK-' . date('Y') . '-' . rand(1000, 9999);
    $entry = [
        'id' => $new_id,
        'name' => trim($name_val) !== '' ? trim($name_val) : 'Customer',
        'email' => trim($email_val),
        'company' => trim($company_val) !== '' ? trim($company_val) : 'Account',
        'product' => $product_val,
        'score' => $score_val,
        'comments' => $comments_val,
        'submitted_at' => date('M d, Y')
    ];

    $responses = [$new_id => $entry] + $responses;

    $ctx = pulsefeedback_build_ctx($entry);
    $submitted_receipt = [
        'entry' => $entry,
        'rendered_header' => runFreeMarkerEvaluator($settings['receipt_header'], $ctx),
        'rendered_name' => runFreeMarkerEvaluator($entry['name'], $ctx),
        'rendered_company' => runFreeMarkerEvaluator($entry['company'], $ctx),
        'rendered_comments' => runFreeMarkerEvaluator($entry['comments'], $ctx),
        'rendered_body' => runFreeMarkerEvaluator($settings['receipt_body'], $ctx)
    ];
}

pulsefeedback_render_head($settings['survey_title']);
pulsefeedback_render_header('survey');
?>

<main class="pf-container">
    <?php if ($submitted_receipt): 
        $e = $submitted_receipt['entry'];
    ?>
        <div class="pf-card pf-receipt-top">
            <div class="pf-card-head">
                <div>
                    <div style="font-size: 12px; color: var(--pf-dim);">Confirmation Receipt</div>
                    <h1 style="font-size: 19px; font-weight: 700; margin: 2px 0 0;"><?= $submitted_receipt['rendered_header'] ?></h1>
                </div>
                <span class="font-mono" style="font-size: 12px; color: var(--pf-dim);"><?= htmlspecialchars($e['id']) ?></span>
            </div>

            <div class="pf-card-body">
                <div class="pf-receipt-meta">
                    <div>
                        <div class="pf-receipt-meta-label">Submitted By</div>
                        <div><strong><?= $submitted_receipt['rendered_name'] ?></strong></div>
                    </div>
                    <div>
                        <div class="pf-receipt-meta-label">Company</div>
                        <div><?= $submitted_receipt['rendered_company'] ?></div>
                    </div>
                    <div>
                        <div class="pf-receipt-meta-label">Rating</div>
                        <div><span class="pf-score-pill"><?= (int) $e['score'] ?> / 10</span></div>
                    </div>
                </div>

                <?php if (trim($e['comments']) !== ''): ?>
                    <div class="pf-quote-box">
                        <?= $submitted_receipt['rendered_comments'] ?>
                    </div>
                <?php endif; ?>

                <div style="font-size: 14px; color: var(--pf-muted); margin-top: 14px;">
                    <?= $submitted_receipt['rendered_body'] ?>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 22px; padding-top: 16px; border-top: 1px solid var(--pf-border);">
                    <a href="index.php" class="pf-btn">Submit another response</a>
                    <a href="receipt.php?id=<?= urlencode($e['id']) ?>" class="pf-btn pf-btn-primary">
                        <i class="bi bi-receipt"></i> Open Printable Receipt
                    </a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="pf-card">
            <div class="pf-card-head">
                <div>
                    <h1 style="font-size: 18px; font-weight: 700; margin: 0 0 2px;"><?= htmlspecialchars($settings['survey_title']) ?></h1>
                    <div style="font-size: 13px; color: var(--pf-dim);">Share how onboarding went for your team.</div>
                </div>
            </div>

            <form method="POST" action="index.php" class="pf-card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="pf-field">
                        <label class="pf-label" for="nameInput">Your Name</label>
                        <input type="text" id="nameInput" name="name" class="pf-input" value="<?= htmlspecialchars($name_val) ?>" required>
                    </div>
                    <div class="pf-field">
                        <label class="pf-label" for="emailInput">Work Email</label>
                        <input type="email" id="emailInput" name="email" class="pf-input" value="<?= htmlspecialchars($email_val) ?>" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                    <div class="pf-field">
                        <label class="pf-label" for="companyInput">Company</label>
                        <input type="text" id="companyInput" name="company" class="pf-input" value="<?= htmlspecialchars($company_val) ?>" required>
                    </div>
                    <div class="pf-field">
                        <label class="pf-label" for="productInput">Plan</label>
                        <select id="productInput" name="product" class="pf-select">
                            <option value="Team Workspace" <?= $product_val === 'Team Workspace' ? 'selected' : '' ?>>Team Workspace</option>
                            <option value="Growth Plan" <?= $product_val === 'Growth Plan' ? 'selected' : '' ?>>Growth Plan</option>
                            <option value="Enterprise" <?= $product_val === 'Enterprise' ? 'selected' : '' ?>>Enterprise</option>
                        </select>
                    </div>
                </div>

                <div class="pf-field">
                    <label class="pf-label">How likely are you to recommend us to a colleague?</label>
                    <input type="hidden" name="score" id="scoreInput" value="<?= (int) $score_val ?>">
                    <div class="pf-nps-grid" id="npsGrid">
                        <?php for ($i = 0; $i <= 10; $i++): ?>
                            <button type="button" class="pf-nps-btn <?= $score_val === $i ? 'active' : '' ?>" data-score="<?= $i ?>" onclick="selectScore(<?= $i ?>)"><?= $i ?></button>
                        <?php endfor; ?>
                    </div>
                    <div class="pf-nps-labels">
                        <span>Not likely</span>
                        <span>Very likely</span>
                    </div>
                </div>

                <div class="pf-field">
                    <label class="pf-label" for="commentsInput">What went well or could be clearer during setup?</label>
                    <textarea id="commentsInput" name="comments" class="pf-textarea" rows="4"><?= htmlspecialchars($comments_val) ?></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; padding-top: 6px;">
                    <button type="submit" class="pf-btn pf-btn-primary">Submit Feedback</button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</main>

<script>
function selectScore(val) {
    document.getElementById('scoreInput').value = val;
    document.querySelectorAll('#npsGrid .pf-nps-btn').forEach(function(btn) {
        if (parseInt(btn.getAttribute('data-score'), 10) === val) {
            btn.classList.add('active');
        } else {
            btn.classList.remove('active');
        }
    });
}
</script>

<?php pulsefeedback_render_footer(); ?>
