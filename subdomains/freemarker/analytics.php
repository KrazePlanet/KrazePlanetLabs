<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$responses = $_SESSION['pulsefeedback']['responses'];
$total = count($responses);
$sum = 0;
$promoters = 0;
$passives = 0;
$detractors = 0;

foreach ($responses as $r) {
    $sc = (int) $r['score'];
    $sum += $sc;
    if ($sc >= 9) $promoters++;
    elseif ($sc >= 7) $passives++;
    else $detractors++;
}

$avg = $total > 0 ? round($sum / $total, 1) : 0;
$nps = $total > 0 ? round((($promoters - $detractors) / $total) * 100) : 0;

pulsefeedback_render_head('Summary');
pulsefeedback_render_header('analytics');
?>

<main class="pf-container wide">
    <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 16px;">Response Summary</h1>

    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 14px; margin-bottom: 18px;">
        <div class="pf-card" style="margin-bottom: 0;">
            <div class="pf-card-body">
                <div style="font-size: 12.5px; color: var(--pf-dim);">Total Submissions</div>
                <div style="font-size: 26px; font-weight: 700; margin-top: 4px;"><?= $total ?></div>
            </div>
        </div>
        <div class="pf-card" style="margin-bottom: 0;">
            <div class="pf-card-body">
                <div style="font-size: 12.5px; color: var(--pf-dim);">Average Rating</div>
                <div style="font-size: 26px; font-weight: 700; margin-top: 4px;"><?= $avg ?> / 10</div>
            </div>
        </div>
        <div class="pf-card" style="margin-bottom: 0;">
            <div class="pf-card-body">
                <div style="font-size: 12.5px; color: var(--pf-dim);">Net Promoter Score</div>
                <div style="font-size: 26px; font-weight: 700; margin-top: 4px;"><?= $nps ?></div>
            </div>
        </div>
    </div>

    <div class="pf-card">
        <div class="pf-card-head">
            <span>Score Breakdown</span>
        </div>
        <div class="pf-card-body">
            <div style="display: flex; flex-direction: column; gap: 12px; font-size: 13.5px;">
                <div style="display: flex; justify-content: space-between;">
                    <span>Promoters (9&ndash;10)</span>
                    <strong><?= $promoters ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Passives (7&ndash;8)</span>
                    <strong><?= $passives ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between;">
                    <span>Detractors (0&ndash;6)</span>
                    <strong><?= $detractors ?></strong>
                </div>
            </div>
        </div>
    </div>
</main>

<?php pulsefeedback_render_footer(); ?>
