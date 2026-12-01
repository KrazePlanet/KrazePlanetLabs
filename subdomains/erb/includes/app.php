<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function pagecraft_init_state() {
    if (isset($_SESSION['pagecraft']) && is_array($_SESSION['pagecraft']) && ($_SESSION['pagecraft']['schema_v'] ?? 0) === 2) {
        return;
    }

    $_SESSION['pagecraft'] = [
        'schema_v' => 2,
        'site' => [
            'name' => 'Fieldwork',
            'domain' => 'fieldworkapp.com',
            'support_email' => 'support@fieldworkapp.com',
            'announcement' => 'Save <%= campaign.discount %> with code <%= campaign.code %> on annual team plans.',
            'footer_html' => '&copy; 2026 <%= brand.name %> Software, Inc. &middot; Portland, OR'
        ],
        'hero' => [
            'headline' => 'Dispatch, schedule, and invoice from one place.',
            'tagline' => 'Built for HVAC, plumbing, and electrical contractors running 5 to 100 trucks.',
            'cta_text' => 'Start 14-day free trial',
            'layout_body' => '<div class="fw-hero-actions">
    <a href="#trial" class="fw-btn-primary"><%= campaign.cta_text %></a>
    <a href="#walkthrough" class="fw-btn-secondary">Book a 15-min walkthrough</a>
</div>
<div class="fw-hero-meta">
    No credit card required &middot; <%= metrics.customers_count %> trade teams &middot; Setup in <%= metrics.avg_setup %>
</div>'
        ],
        'blocks' => [
            'testimonial' => [
                'id' => 'testimonial',
                'name' => 'Customer Quote',
                'updated_at' => 'Nov 24, 2026',
                'html' => '<blockquote class="fw-quote">
    "We cut morning dispatch calls in half the first week. Our techs pull up job history and collect card payments right from the driveway."
</blockquote>
<div class="fw-quote-author">Greg Alvarez &mdash; Operations Manager, Alvarez Mechanical (28 trucks)</div>'
            ],
            'pricing_banner' => [
                'id' => 'pricing_banner',
                'name' => 'Pricing Callout',
                'updated_at' => 'Nov 20, 2026',
                'html' => '<div class="fw-pricing-strip">
    <div>
        <strong>Simple per-truck pricing</strong> &mdash; $49/month per active technician. Office dispatchers are always free.
    </div>
    <a href="#pricing" class="fw-link">Compare plans &rarr;</a>
</div>'
            ]
        ],
        'campaigns' => [
            [
                'code' => 'ANNUAL20',
                'discount' => '20% off annual plans',
                'expiry' => 'Dec 31, 2026',
                'tier' => 'Team Plan',
                'active' => true
            ],
            [
                'code' => 'WINTER15',
                'discount' => '15% off first 6 months',
                'expiry' => 'Feb 15, 2027',
                'tier' => 'Starter Plan',
                'active' => false
            ]
        ]
    ];
}

pagecraft_init_state();

function pagecraft_build_context() {
    $s = $_SESSION['pagecraft']['site'];
    $h = $_SESSION['pagecraft']['hero'];
    $active_campaign = $_SESSION['pagecraft']['campaigns'][0];

    foreach ($_SESSION['pagecraft']['campaigns'] as $c) {
        if (!empty($c['active'])) {
            $active_campaign = $c;
            break;
        }
    }

    return [
        'brand' => [
            'name' => $s['name'],
            'domain' => $s['domain'],
            'support_email' => $s['support_email']
        ],
        'campaign' => [
            'code' => $active_campaign['code'],
            'discount' => $active_campaign['discount'],
            'expiry' => $active_campaign['expiry'],
            'tier' => $active_campaign['tier'],
            'cta_text' => $h['cta_text']
        ],
        'site' => [
            'name' => $s['name'],
            'domain' => $s['domain']
        ]
    ];
}

function runErbEvaluator($template_str, $context = null) {
    if ($template_str === '' || $template_str === null) {
        return '';
    }

    $script = dirname(__DIR__) . '/evaluator.rb';
    if ($context !== null) {
        $payload = json_encode(['template' => $template_str, 'context' => $context]);
    } else {
        $payload = $template_str;
    }
    $b64 = base64_encode($payload);

    $bins = ['ruby', '/usr/bin/ruby', '/usr/local/bin/ruby'];
    $output = '';

    foreach ($bins as $bin) {
        $cmd = sprintf('%s %s %s 2>&1', $bin, escapeshellarg($script), escapeshellarg($b64));
        $res = shell_exec($cmd);
        if ($res !== null &&
            strpos($res, 'not found') === false &&
            strpos($res, 'is not recognized') === false &&
            strpos($res, 'No such file') === false) {
            $output = $res;
            break;
        }
    }

    return $output;
}
