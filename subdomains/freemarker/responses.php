<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$responses = $_SESSION['pulsefeedback']['responses'];

pulsefeedback_render_head('Responses');
pulsefeedback_render_header('responses');
?>

<main class="pf-container wide">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">
        <h1 style="font-size: 20px; font-weight: 700; margin: 0;">Survey Responses</h1>
        <a href="index.php" class="pf-btn pf-btn-primary">New Response</a>
    </div>

    <div class="pf-card">
        <div style="overflow-x: auto;">
            <table class="pf-table">
                <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Respondent</th>
                        <th>Company</th>
                        <th>Plan</th>
                        <th>Score</th>
                        <th>Date</th>
                        <th style="text-align: right;">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($responses as $id => $r): ?>
                        <tr>
                            <td class="font-mono" style="font-size: 12.5px; color: var(--pf-dim);"><?= htmlspecialchars($id) ?></td>
                            <td><strong><?= htmlspecialchars($r['name']) ?></strong></td>
                            <td><?= htmlspecialchars($r['company']) ?></td>
                            <td style="color: var(--pf-muted);"><?= htmlspecialchars($r['product']) ?></td>
                            <td><span class="pf-score-pill"><?= (int) $r['score'] ?> / 10</span></td>
                            <td style="color: var(--pf-dim);"><?= htmlspecialchars($r['submitted_at']) ?></td>
                            <td style="text-align: right;">
                                <a href="receipt.php?id=<?= urlencode($id) ?>" class="pf-btn" style="padding: 4px 10px; font-size: 12.5px;">View Receipt</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php pulsefeedback_render_footer(); ?>
