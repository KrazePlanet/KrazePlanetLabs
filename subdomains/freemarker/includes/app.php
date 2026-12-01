<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function pulsefeedback_init_state() {
    if (isset($_SESSION['pulsefeedback']) && is_array($_SESSION['pulsefeedback']) && ($_SESSION['pulsefeedback']['schema_v'] ?? 0) === 2) {
        return;
    }

    $_SESSION['pulsefeedback'] = [
        'schema_v' => 2,
        'settings' => [
            'org_name' => 'Northbridge Logistics',
            'survey_title' => 'Onboarding Check-in',
            'support_email' => 'support@pulsefeedback.io',
            'receipt_header' => 'Feedback Receipt &mdash; ${user.company}',
            'receipt_body' => '<p>Thanks for sharing your onboarding notes for <strong>${survey.product}</strong>.</p>
<p>Rating recorded: <strong>${survey.score}</strong></p>
<p>If anything comes up while your team gets settled in, reply to ${company.supportEmail}.</p>'
        ],
        'responses' => [
            'FBK-2026-9042' => [
                'id' => 'FBK-2026-9042',
                'name' => 'Jordan Hayes',
                'email' => 'jhayes@northbridgefreight.com',
                'company' => 'Northbridge Freight',
                'product' => 'Team Workspace',
                'score' => 10,
                'comments' => 'CSV import and role permissions worked out of the box for our dispatchers.',
                'submitted_at' => 'Nov 29, 2026'
            ],
            'FBK-2026-9038' => [
                'id' => 'FBK-2026-9038',
                'name' => 'Samantha Ortiz',
                'email' => 'sortiz@harborlineretail.com',
                'company' => 'Harborline Retail',
                'product' => 'Growth Plan',
                'score' => 9,
                'comments' => 'SAML SSO setup took about 20 minutes with the Okta guide.',
                'submitted_at' => 'Nov 27, 2026'
            ],
            'FBK-2026-9031' => [
                'id' => 'FBK-2026-9031',
                'name' => 'Ben Sato',
                'email' => 'bsato@meridianclinics.org',
                'company' => 'Meridian Clinics',
                'product' => 'Enterprise',
                'score' => 8,
                'comments' => 'Audit log exports are great. Would love Slack alerts for failed webhooks.',
                'submitted_at' => 'Nov 24, 2026'
            ]
        ]
    ];
}

pulsefeedback_init_state();

function pulsefeedback_build_ctx($entry) {
    $s = $_SESSION['pulsefeedback']['settings'];
    $name = $entry['name'] ?? 'Jordan Hayes';
    $parts = explode(' ', trim($name), 2);
    return [
        'user.name' => $name,
        'user.firstName' => $parts[0] ?: $name,
        'user.lastName' => $parts[1] ?? '',
        'user.email' => $entry['email'] ?? '',
        'user.company' => $entry['company'] ?? '',
        'survey.id' => $entry['id'] ?? 'FBK-2026-9042',
        'survey.product' => $entry['product'] ?? 'Team Workspace',
        'survey.score' => ($entry['score'] ?? 10) . '/10',
        'survey.submittedAt' => $entry['submitted_at'] ?? date('M d, Y'),
        'company.name' => $s['org_name'],
        'company.supportEmail' => $s['support_email']
    ];
}

function runFreeMarkerEvaluator($template_str, $ctx = null) {
    if ($template_str === '' || $template_str === null) {
        return '';
    }

    $dir = dirname(__DIR__);
    $jar = $dir . DIRECTORY_SEPARATOR . 'freemarker.jar';
    $sep = (DIRECTORY_SEPARATOR === '\\') ? ';' : ':';
    $cp = $dir . $sep . $jar;

    $b64_tpl = base64_encode($template_str);
    $ctx_flag = '';
    if (is_array($ctx) && !empty($ctx)) {
        $ctx_flag = ' --ctx ' . escapeshellarg(base64_encode(json_encode($ctx)));
    }

    if (DIRECTORY_SEPARATOR === '\\') {
        $cmd = sprintf('java -cp %s FreeMarkerEvaluator --base64 %s%s 2>&1',
            escapeshellarg($cp),
            escapeshellarg($b64_tpl),
            $ctx_flag
        );
        return (string) shell_exec($cmd);
    }

    $cmd = sprintf('env -u LD_LIBRARY_PATH java -cp %s FreeMarkerEvaluator --base64 %s%s 2>&1',
        escapeshellarg($cp),
        escapeshellarg($b64_tpl),
        $ctx_flag
    );
    $res = shell_exec($cmd);
    if ($res === null || strpos($res, 'not found') !== false) {
        $cmd2 = sprintf('java -cp %s FreeMarkerEvaluator --base64 %s%s 2>&1',
            escapeshellarg($cp),
            escapeshellarg($b64_tpl),
            $ctx_flag
        );
        $res = shell_exec($cmd2);
    }
    return (string) $res;
}
