<?php
require_once __DIR__ . '/includes/app.php';

$templates = $_SESSION['sendflow']['templates'];
$contacts = $_SESSION['sendflow']['contacts'];
$active_contact = $contacts[0] ?? null;

$tpl_key = $_GET['template'] ?? null;
if ($tpl_key && isset($templates[$tpl_key])) {
    $tpl = $templates[$tpl_key];
    $subject_raw = $_GET['subject'] ?? $tpl['subject'];
    $body_raw = $_GET['body'] ?? $tpl['body'];
    $sender = $_GET['sender'] ?? $tpl['sender_name'];
} else {
    $session_data = $_SESSION['template_data'] ?? $templates['order_receipt'];
    $subject_raw = $_GET['subject'] ?? $session_data['subject'];
    $body_raw = $_GET['body'] ?? $session_data['body'];
    $sender = $_GET['sender'] ?? $session_data['sender_name'];
}

$ctx = sendflow_build_context($active_contact);
$rendered_subject = runJinjaEvaluator($subject_raw, $ctx);
$rendered_sender = runJinjaEvaluator($sender, $ctx);
$rendered = sendflow_render_full_email($subject_raw, $body_raw, $active_contact, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars(strip_tags($rendered_subject)) ?> &mdash; View in Browser</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
        }
        .browser-bar {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
    </style>
</head>
<body>
    <header class="browser-bar">
        <div class="d-flex align-items-center gap-2">
            <span class="fw-bold" style="color: #4f46e5;"><i class="bi bi-send-fill me-1"></i>SendFlow</span>
            <span class="text-muted small">/ View Email in Browser</span>
        </div>
        <a href="templates.php<?= $tpl_key ? '?edit=' . urlencode($tpl_key) : '' ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Studio
        </a>
    </header>

    <main class="container py-4" style="max-width: 660px;">
        <div class="bg-white border rounded-3 p-3 mb-3 shadow-sm" style="font-size: 13px;">
            <div class="fw-bold fs-6 text-dark mb-1"><?= $rendered_subject ?></div>
            <div class="text-secondary">
                <strong>From:</strong> <?= $rendered_sender ?> &middot;
                <strong>To:</strong> <?= htmlspecialchars($active_contact['email'] ?? 'alex.mercer@nexus-tech.io') ?>
            </div>
        </div>
        <div>
            <?= $rendered['body'] ?>
        </div>
    </main>
</body>
</html>
