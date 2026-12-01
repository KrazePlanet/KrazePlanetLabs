<?php
function pagecraft_render_head($title) {
    $safe = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$safe} - PageCraft</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
HTML;
}

function pagecraft_render_topbar($active = 'customizer', $show_device_toggle = false) {
    $site = $_SESSION['pagecraft']['site'];
    $domain = htmlspecialchars($site['domain'], ENT_QUOTES, 'UTF-8');
    ?>
    <header class="pc-topbar">
        <div class="pc-topbar-left">
            <a href="index.php" class="pc-brand">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="color: #1b4332;">
                    <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                    <line x1="3" y1="9" x2="21" y2="9"></line>
                    <line x1="9" y1="21" x2="9" y2="9"></line>
                </svg>
                <span>PageCraft</span>
            </a>
            <span class="pc-domain-tag"><?= $domain ?></span>

            <nav class="pc-nav">
                <a href="index.php" class="pc-nav-link <?= $active === 'customizer' ? 'active' : '' ?>">Site Editor</a>
                <a href="modules.php" class="pc-nav-link <?= $active === 'modules' ? 'active' : '' ?>">Sections</a>
                <a href="campaigns.php" class="pc-nav-link <?= $active === 'campaigns' ? 'active' : '' ?>">Offers</a>
                <a href="settings.php" class="pc-nav-link <?= $active === 'settings' ? 'active' : '' ?>">Settings</a>
            </nav>
        </div>

        <div class="pc-topbar-right">
            <?php if ($show_device_toggle): ?>
                <div class="pc-device-switch" role="group" aria-label="Preview size">
                    <button type="button" class="pc-device-btn active" id="btnDesktop" onclick="setPreviewDevice('desktop')" title="Desktop view">
                        <i class="bi bi-display"></i>
                    </button>
                    <button type="button" class="pc-device-btn" id="btnMobile" onclick="setPreviewDevice('mobile')" title="Mobile view">
                        <i class="bi bi-phone"></i>
                    </button>
                </div>
            <?php endif; ?>

            <a href="landing.php" target="_blank" class="pc-btn">
                <i class="bi bi-box-arrow-up-right"></i> Live Site
            </a>

            <div class="pc-user" title="Diane Kowalski (diane@fieldworkapp.com)">
                <span class="pc-avatar">DK</span>
                <span class="d-none d-md-inline">Diane</span>
            </div>
        </div>
    </header>
    <?php
}

function pagecraft_render_public_site($rendered_announcement, $rendered_headline, $rendered_tagline, $rendered_layout, $rendered_testimonial, $rendered_pricing, $rendered_footer, $brand_name) {
    $safe_brand = htmlspecialchars($brand_name, ENT_QUOTES, 'UTF-8');
    $initial = strtoupper(substr($brand_name, 0, 1)) ?: 'F';
    ?>
    <div class="fw-site">
        <?php if ($rendered_announcement !== ''): ?>
            <div class="fw-announcement">
                <?= $rendered_announcement ?>
            </div>
        <?php endif; ?>

        <nav class="fw-nav">
            <a href="landing.php" class="fw-logo">
                <span class="fw-logo-mark"><?= htmlspecialchars($initial) ?></span>
                <span><?= $safe_brand ?></span>
            </a>
            <div class="fw-nav-links">
                <a href="#features">Features</a>
                <a href="#pricing">Pricing</a>
                <a href="#customers">Customers</a>
                <a href="#login" style="color: #1b4332; font-weight: 600;">Sign in</a>
            </div>
        </nav>

        <section class="fw-hero">
            <h1><?= $rendered_headline ?></h1>
            <p class="fw-hero-sub"><?= $rendered_tagline ?></p>
            <div><?= $rendered_layout ?></div>
        </section>

        <section id="features" class="fw-features">
            <div class="fw-feature">
                <h3>Drag-and-drop dispatch</h3>
                <p>Assign jobs to available techs by zip code and skill, and push route updates straight to their phones.</p>
            </div>
            <div class="fw-feature">
                <h3>Same-day invoicing</h3>
                <p>Techs capture customer signatures and card or ACH payments on site before leaving the driveway.</p>
            </div>
            <div class="fw-feature">
                <h3>QuickBooks two-way sync</h3>
                <p>Invoices, line items, and tax rates sync to QuickBooks Online automatically without manual CSV exports.</p>
            </div>
        </section>

        <?php if ($rendered_testimonial !== ''): ?>
            <section id="customers" class="fw-quote-band">
                <?= $rendered_testimonial ?>
            </section>
        <?php endif; ?>

        <?php if ($rendered_pricing !== ''): ?>
            <section id="pricing" class="fw-pricing-wrap">
                <?= $rendered_pricing ?>
            </section>
        <?php endif; ?>

        <footer class="fw-footer">
            <div><?= $rendered_footer ?></div>
            <div style="display: flex; gap: 16px;">
                <a href="#privacy" style="color: inherit; text-decoration: none;">Privacy</a>
                <a href="#terms" style="color: inherit; text-decoration: none;">Terms</a>
                <a href="#status" style="color: inherit; text-decoration: none;">Status</a>
            </div>
        </footer>
    </div>
    <?php
}

function pagecraft_render_footer() {
    echo "</body>\n</html>";
}
