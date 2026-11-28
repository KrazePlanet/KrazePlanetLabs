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

// Default presets
$presets = [
    'order_receipt' => [
        'name' => 'Order Confirmation & Payment Receipt',
        'sender_name' => 'Acme Billing Operations',
        'sender_email' => 'billing@notifications.acme-corp.internal',
        'subject' => 'Payment Receipt: Order #{{order.reference_id}} - {{order.item_name}}',
        'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #ffffff; color: #1e293b; border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);">' . "\n" .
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
'      <tr style="border-bottom: 1px solid #f1f5f9;">' . "\n" .
'        <td style="padding: 8px 0; color: #64748b;">Applicable State & Regional Tax</td>' . "\n" .
'        <td style="padding: 8px 0; text-align: center; color: #64748b;">-</td>' . "\n" .
'        <td style="padding: 8px 0; text-align: right; color: #64748b;">{{order.tax}}</td>' . "\n" .
'      </tr>' . "\n" .
'      <tr>' . "\n" .
'        <td style="padding: 14px 0 0; font-size: 16px; font-weight: 700; color: #0f172a;">Total Paid</td>' . "\n" .
'        <td style="padding: 14px 0 0;"></td>' . "\n" .
'        <td style="padding: 14px 0 0; font-size: 18px; font-weight: 800; text-align: right; color: #0284c7;">{{order.total_amount}}</td>' . "\n" .
'      </tr>' . "\n" .
'    </tbody>' . "\n" .
'  </table>' . "\n" .
'  <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 18px; margin-bottom: 24px; font-size: 13px; color: #64748b;">' . "\n" .
'    Payment Method: <strong>{{order.payment_method}}</strong> &bull; Status: <span style="color: #16a34a; font-weight: 600;">{{order.status}}</span>' . "\n" .
'  </div>' . "\n" .
'  <div style="text-align: center; margin-top: 28px;">' . "\n" .
'    <a href="#" style="background: #0284c7; color: #ffffff; text-decoration: none; padding: 12px 24px; font-size: 14px; font-weight: 600; border-radius: 6px; display: inline-block;">Download Tax Invoice PDF</a>' . "\n" .
'  </div>' . "\n" .
'</div>' . "\n" .
'<div style="background: #f1f5f9; padding: 20px 32px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; text-align: center;">' . "\n" .
'  Questions? Contact our team at <a href="mailto:{{company.support_email}}" style="color: #0284c7; text-decoration: none;">{{company.support_email}}</a><br>' . "\n" .
'  &copy; 2026 {{company.name}}. All rights reserved.' . "\n" .
'</div>' . "\n" .
'</div>'
    ],
    'welcome_invite' => [
        'name' => 'Workspace Onboarding & Welcome',
        'sender_name' => 'Acme Security Cloud',
        'sender_email' => 'onboarding@notifications.acme-corp.internal',
        'subject' => 'Welcome to {{company.name}}, {{customer.first_name}}! Confirm your workspace',
        'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; max-width: 600px; margin: 0 auto; background: #ffffff; color: #1e293b; border-radius: 8px; border: 1px solid #e2e8f0; padding: 32px;">' . "\n" .
'<h2 style="color: #0f172a; margin-top: 0;">Welcome aboard, {{customer.name}}!</h2>' . "\n" .
'<p style="color: #475569; font-size: 14px; line-height: 1.6;">Your enterprise administrator has provisioned your credentials for <strong>{{customer.company}}</strong> under the <strong>{{customer.tier}}</strong> subscription tier.</p>' . "\n" .
'<div style="margin: 24px 0; text-align: center;">' . "\n" .
'  <a href="#" style="background: #0284c7; color: #ffffff; text-decoration: none; padding: 12px 28px; border-radius: 6px; font-weight: 600; display: inline-block;">Activate Your Workspace Account</a>' . "\n" .
'</div>' . "\n" .
'<p style="color: #64748b; font-size: 13px;">If you did not request this invitation, reach out to <a href="mailto:{{company.support_email}}">{{company.support_email}}</a>.</p>' . "\n" .
'</div>'
    ],
    'security_alert' => [
        'name' => 'Urgent: Security & Session Alert',
        'sender_name' => 'Acme Automated Security Sentinel',
        'sender_email' => 'alerts@security.acme-corp.internal',
        'subject' => 'Security Notice: New session established for {{customer.email}}',
        'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; max-width: 600px; margin: 0 auto; background: #ffffff; color: #1e293b; border-radius: 8px; border: 1px solid #fee2e2; padding: 32px;">' . "\n" .
'<div style="display: inline-block; background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; border-radius: 4px; padding: 4px 10px; font-size: 12px; font-weight: 700; margin-bottom: 16px;">NEW LOGIN DETECTED</div>' . "\n" .
'<h3 style="color: #0f172a; margin-top: 0;">Security Verification Required</h3>' . "\n" .
'<p style="color: #475569; font-size: 14px; line-height: 1.6;">Hello {{customer.first_name}}, a new authorization session was recorded for your account associated with <strong>{{customer.company}}</strong>.</p>' . "\n" .
'<p style="color: #64748b; font-size: 13px;">If this was you, no action is needed. If you did not authorize this, revoke access immediately.</p>' . "\n" .
'</div>'
    ]
];

// Current selection
$selected_preset_key = $_POST['preset_key'] ?? ($_GET['template'] ?? 'order_receipt');
if (!isset($presets[$selected_preset_key])) {
    $selected_preset_key = 'order_receipt';
}
$current_preset = $presets[$selected_preset_key];

$sender_name = $_POST['sender_name'] ?? $current_preset['sender_name'];
$sender_email = $_POST['sender_email'] ?? $current_preset['sender_email'];
$subject_template = $_POST['subject'] ?? $current_preset['subject'];
$body_template = $_POST['body'] ?? $current_preset['body'];

// Store in session for preview.php
$_SESSION['template_data'] = [
    'sender_name' => $sender_name,
    'sender_email' => $sender_email,
    'subject' => $subject_template,
    'body' => $body_template
];

// Compile templates
$start_time = microtime(true);
$rendered_subject = runPythonEvaluator($subject_template);
$rendered_body = runPythonEvaluator($body_template);
$render_duration = round((microtime(true) - $start_time) * 1000, 2);

$test_dispatched = false;
$dispatch_recipient = '';
if (isset($_POST['action']) && $_POST['action'] === 'test_dispatch') {
    $test_dispatched = true;
    $dispatch_recipient = trim($_POST['test_recipient'] ?? 'alex.mercer@enterprise.internal');
    if (empty($dispatch_recipient)) {
        $dispatch_recipient = 'alex.mercer@enterprise.internal';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SendFlow &mdash; Transactional Email & Notification Studio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #0284c7;
            --brand-primary-hover: #0369a1;
            --brand-accent: #38bdf8;
            --sidebar-bg: #0b1120;
            --workspace-bg: #070b14;
            --surface-bg: #0f172a;
            --surface-card: #131d33;
            --border-color: #1e293b;
            --border-light: #334155;
            --text-main: #f8fafc;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--workspace-bg);
            color: var(--text-main);
            margin: 0;
            padding: 0;
            display: flex;
            height: 100vh;
            overflow: hidden;
        }

        /* Sidebar Styling */
        .app-sidebar {
            width: 250px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .sidebar-brand {
            padding: 18px 22px;
            font-size: 18px;
            font-weight: 800;
            letter-spacing: -0.5px;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            color: #ffffff;
        }

        .sidebar-brand .brand-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, #0284c7 0%, #38bdf8 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ffffff;
            font-size: 16px;
        }

        .sidebar-menu {
            padding: 16px 12px;
            flex-grow: 1;
            overflow-y: auto;
        }

        .nav-header {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: var(--text-muted);
            padding: 10px 12px 6px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 9px 12px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 500;
            margin-bottom: 4px;
            transition: all 0.15s ease;
        }

        .nav-item:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.04);
        }

        .nav-item.active {
            color: #ffffff;
            background: rgba(2, 132, 199, 0.18);
            border: 1px solid rgba(56, 189, 248, 0.3);
            font-weight: 600;
        }

        .sidebar-footer {
            padding: 16px 20px;
            border-top: 1px solid var(--border-color);
            background: #080d1a;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .org-badge {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background: #1e293b;
            border: 1px solid #334155;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            color: #38bdf8;
        }

        /* Workspace Main Layout */
        .app-workspace {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            background: var(--workspace-bg);
        }

        .top-navbar {
            height: 60px;
            background: var(--sidebar-bg);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            flex-shrink: 0;
        }

        .breadcrumbs {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
        }

        .studio-container {
            flex-grow: 1;
            display: flex;
            overflow: hidden;
            padding: 18px 20px;
            gap: 18px;
        }

        /* Editor Panel */
        .editor-container {
            flex: 1.15;
            background: var(--surface-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
        }

        .panel-heading {
            padding: 14px 20px;
            border-bottom: 1px solid var(--border-color);
            background: #0a1122;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
        }

        .code-textarea {
            width: 100%;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            background: #060913;
            color: #e2e8f0;
            font-family: 'JetBrains Mono', monospace;
            font-size: 12.5px;
            line-height: 1.6;
            padding: 14px;
            outline: none;
            resize: vertical;
            min-height: 280px;
            transition: border-color 0.15s ease;
        }

        .code-textarea:focus {
            border-color: var(--brand-accent);
            box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.2);
        }

        /* Preview Panel */
        .preview-container {
            flex: 1;
            background: var(--surface-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
        }

        .mail-client-window {
            flex-grow: 1;
            background: #060a14;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .mail-client-header {
            background: #0e1629;
            border-bottom: 1px solid var(--border-color);
            padding: 12px 18px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            font-size: 13px;
        }

        .mail-client-header .field-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .mail-client-header .label {
            color: var(--text-muted);
            width: 60px;
            font-size: 12px;
            font-weight: 600;
        }

        .mail-client-body {
            flex-grow: 1;
            overflow-y: auto;
            padding: 24px;
            background: #0a0f1d;
            display: flex;
            justify-content: center;
        }

        .rendered-email-canvas {
            width: 100%;
            max-width: 640px;
            margin: 0 auto;
            word-break: break-word;
        }

        .merge-tag-chip {
            background: #111d36;
            color: #38bdf8;
            border: 1px solid #1e3a5f;
            border-radius: 6px;
            padding: 3px 8px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            cursor: pointer;
            transition: all 0.15s;
            display: inline-block;
            margin: 2px;
        }

        .merge-tag-chip:hover {
            background: #0284c7;
            color: #ffffff;
            border-color: #38bdf8;
        }

        .device-pill {
            cursor: pointer;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 6px;
            color: var(--text-secondary);
            border: 1px solid transparent;
        }

        .device-pill.active {
            background: #1e293b;
            color: #ffffff;
            border-color: #334155;
        }
    </style>
</head>
<body>

    <!-- Left Navigation Bar -->
    <aside class="app-sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon">
                <i class="bi bi-send-fill"></i>
            </div>
            <div>SendFlow</div>
        </div>

        <div class="sidebar-menu">
            <div class="nav-header">Communication Engine</div>
            <a href="index.php" class="nav-item active">
                <i class="bi bi-file-earmark-code"></i> Templates Studio
            </a>
            <a href="preview.php" class="nav-item">
                <i class="bi bi-window-fullscreen"></i> Web Preview
            </a>
            <a href="logs.php" class="nav-item">
                <i class="bi bi-activity"></i> Delivery Logs
            </a>

            <div class="nav-header mt-3">Platform & Config</div>
            <a href="compliance.php" class="nav-item">
                <i class="bi bi-shield-check"></i> DNS & Deliverability
            </a>
            <a href="settings.php" class="nav-item">
                <i class="bi bi-key"></i> API Keys & Webhooks
            </a>
        </div>

        <div class="sidebar-footer">
            <div class="org-badge">AG</div>
            <div style="overflow: hidden;">
                <div class="text-white fw-bold small text-truncate">Acme Global Inc.</div>
                <div class="text-muted small text-truncate" style="font-size: 11px;">Production Tier</div>
            </div>
        </div>
    </aside>

    <!-- Main Workspace -->
    <main class="app-workspace">
        
        <!-- Top App Navigation -->
        <header class="top-navbar">
            <div class="breadcrumbs">
                <span class="text-muted">Transactional</span>
                <span class="text-muted">/</span>
                <span class="text-muted">Notification Templates</span>
                <span class="text-muted">/</span>
                <span class="text-white fw-bold"><?= htmlspecialchars($current_preset['name']) ?></span>
                <span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25 ms-2" style="font-size: 11px;">
                    <i class="bi bi-check-circle-fill me-1"></i> Live
                </span>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="preview.php" target="_blank" class="btn btn-sm btn-outline-secondary d-flex align-items-center gap-2" style="font-size: 12.5px;">
                    <i class="bi bi-box-arrow-up-right"></i> Open Web View
                </a>
                <button type="button" class="btn btn-sm btn-outline-info d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#testDispatchModal" style="font-size: 12.5px;">
                    <i class="bi bi-send-check"></i> Send Test Email
                </button>
                <button type="submit" form="templateForm" name="action" value="save" class="btn btn-sm btn-primary d-flex align-items-center gap-2 px-3 fw-bold" style="background: var(--brand-primary); border: none; font-size: 12.5px;">
                    <i class="bi bi-floppy"></i> Save & Compile
                </button>
            </div>
        </header>

        <!-- Studio Body -->
        <div class="studio-container">
            
            <!-- Left Panel: Template Configuration -->
            <div class="editor-container">
                <div class="panel-heading">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-sliders2 text-info"></i>
                        <span class="fw-bold small text-white">Template Configuration</span>
                    </div>

                    <!-- Template Preset Selector -->
                    <form method="GET" action="index.php" id="presetForm" class="d-flex align-items-center gap-2 m-0">
                        <span class="small text-muted" style="font-size: 12px;">Select Template:</span>
                        <select name="template" class="form-select form-select-sm bg-dark text-white border-secondary" style="font-size: 12px; width: auto;" onchange="document.getElementById('presetForm').submit();">
                            <?php foreach ($presets as $key => $p): ?>
                                <option value="<?= htmlspecialchars($key) ?>" <?= $key === $selected_preset_key ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <form id="templateForm" method="POST" action="index.php" class="p-4 d-flex flex-column gap-3">
                    <input type="hidden" name="preset_key" value="<?= htmlspecialchars($selected_preset_key) ?>">

                    <?php if ($test_dispatched): ?>
                        <div class="alert alert-success d-flex align-items-center justify-content-between p-3 border-0 bg-success bg-opacity-15 text-success mb-2" role="alert">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill fs-5"></i>
                                <div>
                                    <strong>Test Email Dispatched!</strong>
                                    <div class="small" style="font-size: 12px;">Successfully rendered and transmitted test payload to <code><?= htmlspecialchars($dispatch_recipient) ?></code>.</div>
                                </div>
                            </div>
                            <a href="logs.php" class="btn btn-sm btn-outline-success">View in Delivery Logs</a>
                        </div>
                    <?php endif; ?>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">Sender Name / Alias</label>
                            <input type="text" name="sender_name" class="form-control bg-dark text-white border-secondary form-control-sm" value="<?= htmlspecialchars($sender_name) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">From Email Address</label>
                            <input type="email" name="sender_email" class="form-control bg-dark text-white border-secondary form-control-sm" value="<?= htmlspecialchars($sender_email) ?>" required>
                        </div>
                    </div>

                    <!-- Email Subject Line -->
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted mb-0">
                                <i class="bi bi-chat-left-text me-1 text-info"></i> Email Subject Line
                            </label>
                            <span class="small text-muted" style="font-size: 11px;">Supports dynamic customer & order merge variables</span>
                        </div>
                        <input type="text" name="subject" id="subjectInput" class="form-control bg-dark text-white border-secondary font-monospace form-control-sm" value="<?= htmlspecialchars($subject_template) ?>" placeholder="e.g. Order Confirmation: #{{order.reference_id}}">
                    </div>

                    <!-- Personalization Variables Accordion / Docs -->
                    <div class="border border-secondary border-opacity-25 rounded-3 p-3 bg-dark bg-opacity-50">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <div class="small fw-bold text-white d-flex align-items-center gap-2">
                                <i class="bi bi-braces text-info"></i> Available Dynamic Personalization Tags
                            </div>
                            <span class="small text-muted" style="font-size: 11px;">Click tag to insert into template body</span>
                        </div>
                        <div class="d-flex flex-wrap gap-1">
                            <span class="merge-tag-chip" onclick="insertTag('{{customer.name}}')">{{customer.name}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{customer.first_name}}')">{{customer.first_name}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{customer.email}}')">{{customer.email}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{customer.company}}')">{{customer.company}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{order.reference_id}}')">{{order.reference_id}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{order.item_name}}')">{{order.item_name}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{order.total_amount}}')">{{order.total_amount}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{company.name}}')">{{company.name}}</span>
                            <span class="merge-tag-chip" onclick="insertTag('{{company.support_email}}')">{{company.support_email}}</span>
                        </div>
                    </div>

                    <!-- Email Body Template Editor -->
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-muted mb-0">
                                <i class="bi bi-code-square me-1 text-info"></i> Responsive Email HTML & Layout Template
                            </label>
                            <span class="small text-muted" style="font-size: 11px;">HTML & variable interpolation enabled</span>
                        </div>
                        <textarea name="body" id="bodyInput" class="code-textarea" placeholder="Paste or edit responsive HTML email markup..."><?= htmlspecialchars($body_template) ?></textarea>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary border-opacity-25">
                        <a href="index.php?template=<?= htmlspecialchars($selected_preset_key) ?>" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-arrow-counterclockwise me-1"></i> Revert Changes
                        </a>
                        <button type="submit" name="action" value="save" class="btn btn-sm btn-primary px-4 fw-bold" style="background: var(--brand-primary); border: none;">
                            <i class="bi bi-arrow-repeat me-1"></i> Compile & Preview
                        </button>
                    </div>
                </form>
            </div>

            <!-- Right Panel: Live Rendered Email Sandbox -->
            <div class="preview-container">
                <div class="panel-heading">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-eye text-info"></i>
                        <span class="fw-bold small text-white">Live Rendered Sandbox</span>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <span class="small text-muted font-monospace" style="font-size: 11px;">
                            <i class="bi bi-clock me-1"></i> <?= $render_duration ?> ms
                        </span>
                        <div class="d-flex bg-dark rounded border border-secondary border-opacity-50 p-1">
                            <span class="device-pill active" id="desktopToggle" onclick="setDeviceView('desktop')"><i class="bi bi-display me-1"></i> Desktop</span>
                            <span class="device-pill" id="mobileToggle" onclick="setDeviceView('mobile')"><i class="bi bi-phone me-1"></i> Mobile</span>
                        </div>
                    </div>
                </div>

                <div class="mail-client-window">
                    
                    <!-- Simulated Email Client Header -->
                    <div class="mail-client-header">
                        <div class="field-row">
                            <span class="label">From:</span>
                            <span class="text-white fw-bold"><?= htmlspecialchars($sender_name) ?></span>
                            <span class="text-muted font-monospace small">&lt;<?= htmlspecialchars($sender_email) ?>&gt;</span>
                        </div>
                        <div class="field-row">
                            <span class="label">To:</span>
                            <span class="text-white">Alex Mercer</span>
                            <span class="text-muted font-monospace small">&lt;alex.mercer@enterprise.internal&gt;</span>
                        </div>
                        <div class="field-row">
                            <span class="label">Subject:</span>
                            <span class="text-info fw-bold" id="previewSubjectDisplay"><?= $rendered_subject ?></span>
                        </div>
                    </div>

                    <!-- Email Client Body Canvas -->
                    <div class="mail-client-body" id="mailClientCanvas">
                        <div class="rendered-email-canvas" id="canvasFrame">
                            <?= $rendered_body ?>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </main>

    <!-- Test Dispatch Modal -->
    <div class="modal fade" id="testDispatchModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark text-white border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title fs-6 fw-bold"><i class="bi bi-send-check text-info me-2"></i>Send Test Notification Dispatch</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">
                        Simulate transactional message generation by compiling the current template with recipient context and transmitting it to a test mailbox.
                    </p>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-muted">Test Recipient Email</label>
                        <input type="email" class="form-control bg-dark text-white border-secondary" id="modalRecipient" value="alex.mercer@enterprise.internal" required>
                    </div>
                    <div class="small text-muted">
                        <i class="bi bi-info-circle me-1 text-info"></i> The compiled email will be recorded in the <a href="logs.php" class="text-info text-decoration-none">Delivery Logs</a>.
                    </div>
                </div>
                <div class="modal-footer border-secondary">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm btn-primary fw-bold" onclick="triggerTestDispatch()" style="background: var(--brand-primary); border: none;">
                        Dispatch Test Email
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function insertTag(tag) {
            const textarea = document.getElementById('bodyInput');
            const start = textarea.selectionStart;
            const end = textarea.selectionEnd;
            const text = textarea.value;
            textarea.value = text.substring(0, start) + tag + text.substring(end);
            textarea.focus();
            textarea.selectionStart = textarea.selectionEnd = start + tag.length;
        }

        function setDeviceView(mode) {
            const canvas = document.getElementById('canvasFrame');
            const dBtn = document.getElementById('desktopToggle');
            const mBtn = document.getElementById('mobileToggle');
            if (mode === 'mobile') {
                canvas.style.maxWidth = '380px';
                mBtn.classList.add('active');
                dBtn.classList.remove('active');
            } else {
                canvas.style.maxWidth = '640px';
                dBtn.classList.add('active');
                mBtn.classList.remove('active');
            }
        }

        function triggerTestDispatch() {
            const email = document.getElementById('modalRecipient').value;
            const form = document.getElementById('templateForm');
            
            let actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'test_dispatch';
            form.appendChild(actionInput);

            let recipientInput = document.createElement('input');
            recipientInput.type = 'hidden';
            recipientInput.name = 'test_recipient';
            recipientInput.value = email;
            form.appendChild(recipientInput);

            form.submit();
        }
    </script>
</body>
</html>
