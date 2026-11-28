<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function runPythonEvaluator($template_str) {
    $script = __DIR__ . '/evaluator.py';
    $b64 = base64_encode($template_str);
    
    $interpreters = ['python3', 'python', 'py'];
    $output = '';
    
    foreach ($interpreters as $bin) {
        $cmd = sprintf('%s %s %s 2>&1', $bin, escapeshellarg($script), escapeshellarg($b64));
        $res = shell_exec($cmd);
        if ($res !== null && 
            strpos($res, 'not found') === false && 
            strpos($res, 'is not recognized') === false && 
            strpos($res, 'Python was not found') === false &&
            strpos($res, 'The system cannot find the file') === false) {
            $output = $res;
            break;
        }
    }
    return $output;
}

$default_subject = 'Payment Receipt: Order #{{order.reference_id}} - {{order.item_name}}';
$default_body = '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #ffffff; color: #1e293b; border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">' . "\n" .
'<div style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); padding: 28px 32px; color: #ffffff;">' . "\n" .
'  <h2 style="margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -0.5px;">Acme Cloud Services</h2>' . "\n" .
'  <p style="margin: 6px 0 0; font-size: 14px; opacity: 0.9;">Official Transaction Receipt</p>' . "\n" .
'</div>' . "\n" .
'<div style="padding: 32px;">' . "\n" .
'  <p style="font-size: 16px; margin: 0 0 16px; color: #334155;">Hello <strong>{{customer.first_name}}</strong>,</p>' . "\n" .
'  <p style="font-size: 14px; line-height: 1.6; margin: 0 0 24px; color: #475569;">Thank you for your business. We have successfully processed your payment for invoice <strong>#{{order.reference_id}}</strong> on behalf of <strong>{{customer.company}}</strong>.</p>' . "\n" .
'  <table style="width: 100%; border-collapse: collapse; margin-bottom: 24px; font-size: 14px;">' . "\n" .
'    <thead>' . "\n" .
'      <tr style="border-bottom: 2px solid #e2e8f0; text-align: left; color: #64748b; font-size: 12px; text-transform: uppercase;">' . "\n" .
'        <th style="padding: 10px 0;">Item Description</th>' . "\n" .
'        <th style="padding: 10px 0; text-align: center;">Qty</th>' . "\n" .
'        <th style="padding: 10px 0; text-align: right;">Amount</th>' . "\n" .
'      </tr>' . "\n" .
'    </thead>' . "\n" .
'    <tbody>' . "\n" .
'      <tr style="border-bottom: 1px solid #f1f5f9;">' . "\n" .
'        <td style="padding: 12px 0; font-weight: 600; color: #0f172a;">{{order.item_name}}</td>' . "\n" .
'        <td style="padding: 12px 0; text-align: center; color: #64748b;">1</td>' . "\n" .
'        <td style="padding: 12px 0; text-align: right; font-weight: 600;">{{order.subtotal}}</td>' . "\n" .
'      </tr>' . "\n" .
'      <tr>' . "\n" .
'        <td style="padding: 14px 0 0; font-size: 16px; font-weight: 700; color: #0f172a;">Total Paid</td>' . "\n" .
'        <td style="padding: 14px 0 0;"></td>' . "\n" .
'        <td style="padding: 14px 0 0; font-size: 18px; font-weight: 800; text-align: right; color: #0284c7;">{{order.total_amount}}</td>' . "\n" .
'      </tr>' . "\n" .
'    </tbody>' . "\n" .
'  </table>' . "\n" .
'</div>' . "\n" .
'</div>';

// Support GET parameters for direct URL testing as well as session data
$session_data = $_SESSION['template_data'] ?? [];
$subject_raw = $_GET['subject'] ?? ($session_data['subject'] ?? $default_subject);
$body_raw = $_GET['body'] ?? ($session_data['body'] ?? $default_body);
$sender = $_GET['sender'] ?? ($session_data['sender_name'] ?? 'Acme Billing Operations');

$rendered_subject = runPythonEvaluator($subject_raw);
$rendered_body = runPythonEvaluator($body_raw);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= strip_tags($rendered_subject) ?> &mdash; SendFlow Online View</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #0b1120;
            color: #f1f5f9;
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
        }

        .view-header {
            background: #070b14;
            border-bottom: 1px solid #1e293b;
            padding: 14px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .view-content-wrapper {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 40px 20px;
        }

        .email-meta-card {
            width: 100%;
            max-width: 640px;
            background: #0f172a;
            border: 1px solid #1e293b;
            border-radius: 10px;
            padding: 16px 20px;
            margin-bottom: 24px;
            font-size: 13px;
        }

        .rendered-canvas {
            width: 100%;
            max-width: 640px;
            word-break: break-word;
        }
    </style>
</head>
<body>

    <header class="view-header">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-send-fill text-info fs-5"></i>
            <span class="fw-bold fs-6 text-white">SendFlow</span>
            <span class="text-secondary small ms-2">/ Online Message Viewer</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <a href="index.php" class="btn btn-sm btn-outline-info">
                <i class="bi bi-pencil-square me-1"></i> Return to Studio
            </a>
        </div>
    </header>

    <main class="view-content-wrapper">
        <div class="email-meta-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small">TRANSACTIONAL DISPATCH</span>
                <span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25">Delivered</span>
            </div>
            <div class="text-white fw-bold fs-6 mb-1"><?= $rendered_subject ?></div>
            <div class="text-muted small">Sent by <?= htmlspecialchars($sender) ?> &bull; Recipient: alex.mercer@enterprise.internal</div>
        </div>

        <div class="rendered-canvas">
            <?= $rendered_body ?>
        </div>
    </main>

</body>
</html>
