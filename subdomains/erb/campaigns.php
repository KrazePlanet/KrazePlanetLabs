<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$campaigns = &$_SESSION['pagecraft']['campaigns'];
$flash_msg = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'activate') {
        $target_code = $_POST['code'] ?? '';
        foreach ($campaigns as &$c) {
            $c['active'] = ($c['code'] === $target_code);
        }
        unset($c);
        $flash_msg = 'Active offer updated.';
    } elseif ($action === 'add') {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $discount = trim($_POST['discount'] ?? '');
        $expiry = trim($_POST['expiry'] ?? '');
        $tier = trim($_POST['tier'] ?? 'Team Plan');
        if ($code !== '' && $discount !== '') {
            foreach ($campaigns as &$c) {
                $c['active'] = false;
            }
            unset($c);
            array_unshift($campaigns, [
                'code' => $code,
                'discount' => $discount,
                'expiry' => $expiry !== '' ? $expiry : 'Dec 31, 2026',
                'tier' => $tier,
                'active' => true
            ]);
            $flash_msg = 'Offer added and set active.';
        }
    }
}

pagecraft_render_head('Offers');
pagecraft_render_topbar('campaigns', false);
?>

<main class="pc-page-wrap">
    <h1 style="font-size: 20px; font-weight: 700; margin: 0 0 16px;">Promotional Offers</h1>

    <?php if ($flash_msg): ?>
        <div class="pc-alert"><?= htmlspecialchars($flash_msg) ?></div>
    <?php endif; ?>

    <div class="pc-card">
        <div class="pc-card-head">
            <span>Configured Offers</span>
        </div>
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13.5px;">
                <thead>
                    <tr style="background: #fafafa; border-bottom: 1px solid var(--pc-border); text-align: left; color: var(--pc-muted); font-size: 12px;">
                        <th style="padding: 10px 16px;">Code</th>
                        <th style="padding: 10px 16px;">Discount</th>
                        <th style="padding: 10px 16px;">Plan</th>
                        <th style="padding: 10px 16px;">Expires</th>
                        <th style="padding: 10px 16px; text-align: right;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($campaigns as $c): ?>
                        <tr style="border-bottom: 1px solid var(--pc-border);">
                            <td style="padding: 11px 16px;" class="font-mono"><strong><?= htmlspecialchars($c['code']) ?></strong></td>
                            <td style="padding: 11px 16px;"><?= htmlspecialchars($c['discount']) ?></td>
                            <td style="padding: 11px 16px; color: var(--pc-muted);"><?= htmlspecialchars($c['tier']) ?></td>
                            <td style="padding: 11px 16px; color: var(--pc-muted);"><?= htmlspecialchars($c['expiry']) ?></td>
                            <td style="padding: 11px 16px; text-align: right;">
                                <?php if (!empty($c['active'])): ?>
                                    <span style="font-size: 12px; font-weight: 600; color: #065f46; background: #ecfdf5; border: 1px solid #a7f3d0; padding: 2px 8px; border-radius: 999px;">Active</span>
                                <?php else: ?>
                                    <form method="POST" action="campaigns.php" style="display: inline;">
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="code" value="<?= htmlspecialchars($c['code']) ?>">
                                        <button type="submit" class="pc-btn" style="padding: 3px 9px; font-size: 12px;">Set Active</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="pc-card">
        <div class="pc-card-head">New Offer</div>
        <div class="pc-card-body">
            <form method="POST" action="campaigns.php" style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; align-items: end;">
                <input type="hidden" name="action" value="add">
                <div>
                    <label class="pc-field-label">Code</label>
                    <input type="text" name="code" class="pc-input font-mono" placeholder="SPRING25" required>
                </div>
                <div>
                    <label class="pc-field-label">Discount Text</label>
                    <input type="text" name="discount" class="pc-input" placeholder="25% off first year" required>
                </div>
                <div>
                    <label class="pc-field-label">Expiry</label>
                    <input type="text" name="expiry" class="pc-input" placeholder="Mar 31, 2027">
                </div>
                <div>
                    <button type="submit" class="pc-btn pc-btn-primary" style="width: 100%;">Add &amp; Activate</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php pagecraft_render_footer(); ?>
