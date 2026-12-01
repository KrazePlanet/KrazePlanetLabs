<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$templates = &$_SESSION['sendflow']['templates'];
$contacts = $_SESSION['sendflow']['contacts'];
$ws = $_SESSION['sendflow']['workspace'];

$flash_msg = '';
$flash_type = 'success';

// Handle creating a new template
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create_template') {
    $name = trim($_POST['new_name'] ?? 'Untitled Notification');
    $category = trim($_POST['new_category'] ?? 'General');
    $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $name));
    $slug = trim($slug, '_') ?: 'tpl_' . time();
    if (isset($templates[$slug])) {
        $slug .= '_' . substr(md5((string)microtime(true)), 0, 4);
    }

    $templates[$slug] = [
        'id' => 'tpl_' . $slug,
        'key' => $slug,
        'name' => $name,
        'category' => $category,
        'status' => 'Draft',
        'sender_name' => $ws['name'],
        'sender_email' => 'notifications@' . $ws['domain'],
        'subject' => trim($_POST['new_subject'] ?? 'Update from {{company.name}}'),
        'preheader' => 'Important notification for {{customer.first_name}}.',
        'updated_at' => 'Just now',
        'sent_count' => 0,
        'open_rate' => '0.0%',
        'body' => "<div style=\"font-family: Inter, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 32px;\">\n  <h2 style=\"margin: 0 0 12px; font-size: 18px;\">Hello {{customer.first_name}},</h2>\n  <p style=\"color: #475569; font-size: 14px; line-height: 1.6;\">This is a transactional notification from <strong>{{company.name}}</strong>.</p>\n</div>"
    ];
    header('Location: templates.php?edit=' . urlencode($slug));
    exit;
}

$edit_key = $_GET['edit'] ?? null;
if ($edit_key !== null && !isset($templates[$edit_key])) {
    $edit_key = null;
}

if ($edit_key !== null) {
    $tpl = &$templates[$edit_key];
    $selected_contact_idx = (int)($_POST['contact_idx'] ?? 0);
    if (!isset($contacts[$selected_contact_idx])) {
        $selected_contact_idx = 0;
    }
    $active_contact = $contacts[$selected_contact_idx];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['save_preview', 'send_test'], true)) {
        $tpl['sender_name'] = $_POST['sender_name'] ?? $tpl['sender_name'];
        $tpl['sender_email'] = $_POST['sender_email'] ?? $tpl['sender_email'];
        $tpl['subject'] = $_POST['subject'] ?? $tpl['subject'];
        $tpl['preheader'] = $_POST['preheader'] ?? $tpl['preheader'];
        $tpl['body'] = $_POST['body'] ?? $tpl['body'];
        $tpl['updated_at'] = 'Just now';

        $rendered = sendflow_render_full_email($tpl['subject'], $tpl['body'], $active_contact, true);
        $rendered_sender = runJinjaEvaluator($tpl['sender_name'], sendflow_build_context($active_contact));
        $rendered_preheader = runJinjaEvaluator($tpl['preheader'], sendflow_build_context($active_contact));

        if ($_POST['action'] === 'send_test') {
            $test_to = trim($_POST['test_recipient'] ?? '');
            if ($test_to === '') {
                $test_to = $active_contact['email'];
            }
            $msg_id = 'msg_' . strtoupper(substr(md5((string)microtime(true)), 0, 10));
            array_unshift($_SESSION['sendflow']['logs'], [
                'id' => $msg_id,
                'template_key' => $edit_key,
                'template_name' => $tpl['name'],
                'to' => $test_to,
                'from' => $rendered_sender . ' <' . $tpl['sender_email'] . '>',
                'subject' => $rendered['subject'],
                'status' => 'Delivered',
                'latency' => rand(75, 145) . ' ms',
                'timestamp' => 'Just now',
                'html' => $rendered['body']
            ]);
            $tpl['sent_count'] = (int)$tpl['sent_count'] + 1;
            $flash_msg = 'Test email dispatched to <strong>' . htmlspecialchars($test_to) . '</strong>. <a href="logs.php?inspect=' . urlencode($msg_id) . '" class="alert-link">Inspect in Delivery Logs &rarr;</a>';
        } else {
            $flash_msg = 'Template saved and preview updated.';
        }
    } else {
        $rendered = sendflow_render_full_email($tpl['subject'], $tpl['body'], $active_contact, true);
        $rendered_sender = runJinjaEvaluator($tpl['sender_name'], sendflow_build_context($active_contact));
        $rendered_preheader = runJinjaEvaluator($tpl['preheader'], sendflow_build_context($active_contact));
    }

    $_SESSION['template_data'] = [
        'sender_name' => $tpl['sender_name'],
        'sender_email' => $tpl['sender_email'],
        'subject' => $tpl['subject'],
        'body' => $tpl['body']
    ];

    sendflow_render_head('Edit: ' . $tpl['name']);
    sendflow_render_sidebar('templates');
    sendflow_render_topbar('Template Studio', '
        <a href="templates.php" class="btn btn-sf-outline btn-sm"><i class="bi bi-arrow-left me-1"></i>All Templates</a>
        <a href="preview.php?template=' . urlencode($edit_key) . '" target="_blank" class="btn btn-sf-outline btn-sm"><i class="bi bi-box-arrow-up-right me-1"></i>Browser Preview</a>
    ');
    ?>
    <main class="sf-content">
        <?php if ($flash_msg): ?>
            <div class="alert alert-<?= $flash_type ?> alert-dismissible fade show py-2 px-3 mb-3" style="font-size: 13.5px;">
                <i class="bi bi-check-circle-fill me-2"></i><?= $flash_msg ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <form method="POST" action="templates.php?edit=<?= urlencode($edit_key) ?>" id="studioForm">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                <div>
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="h5 fw-bold mb-0"><?= htmlspecialchars($tpl['name']) ?></h2>
                        <span class="sf-badge <?= $tpl['status'] === 'Active' ? 'sf-badge-success' : 'sf-badge-warning' ?>"><?= htmlspecialchars($tpl['status']) ?></span>
                    </div>
                    <div class="text-muted font-mono mt-1" style="font-size: 12px;">
                        ID: <?= htmlspecialchars($tpl['id']) ?> &middot; Last saved <?= htmlspecialchars($tpl['updated_at']) ?>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="submit" name="action" value="save_preview" class="btn btn-sf-outline">
                        <i class="bi bi-play-fill me-1"></i>Save &amp; Render Preview
                    </button>
                    <button type="button" class="btn btn-sf-primary" data-bs-toggle="modal" data-bs-target="#sendTestModal">
                        <i class="bi bi-send me-1"></i>Send Test Email
                    </button>
                </div>
            </div>

            <div class="row g-4">
                <!-- Editor Pane -->
                <div class="col-lg-6">
                    <div class="sf-card p-3 mb-3">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-medium mb-1" style="font-size: 12.5px;">Sender Name</label>
                                <input type="text" name="sender_name" class="form-control form-control-sm" value="<?= htmlspecialchars($tpl['sender_name']) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-medium mb-1" style="font-size: 12.5px;">From Email</label>
                                <input type="email" name="sender_email" class="form-control form-control-sm font-mono" value="<?= htmlspecialchars($tpl['sender_email']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium mb-1" style="font-size: 12.5px;">Subject Line</label>
                                <input type="text" name="subject" class="form-control form-control-sm font-mono" value="<?= htmlspecialchars($tpl['subject']) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-medium mb-1" style="font-size: 12.5px;">Preheader Text</label>
                                <input type="text" name="preheader" class="form-control form-control-sm" value="<?= htmlspecialchars($tpl['preheader']) ?>">
                            </div>
                        </div>
                    </div>

                    <div class="sf-card p-3">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="form-label fw-semibold mb-0" style="font-size: 13px;">HTML Template Body</label>
                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0" data-bs-toggle="collapse" data-bs-target="#varRef" style="font-size: 12px;">
                                <i class="bi bi-braces me-1"></i>Variables Reference
                            </button>
                        </div>

                        <div class="collapse mb-2" id="varRef">
                            <div class="p-2 rounded border bg-light font-mono" style="font-size: 11.5px; color: #334155;">
                                {{customer.first_name}}, {{customer.name}}, {{customer.email}}, {{customer.company}}, {{customer.tier}},
                                {{order.reference_id}}, {{order.item_name}}, {{order.total_amount}}, {{company.name}}, {{company.support_email}}, {{auth.reset_code}}
                            </div>
                        </div>

                        <textarea name="body" rows="16" class="form-control sf-code-editor"><?= htmlspecialchars($tpl['body']) ?></textarea>
                    </div>
                </div>

                <!-- Live Preview Pane -->
                <div class="col-lg-6">
                    <div class="sf-card p-3 h-100">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold" style="font-size: 13.5px;">Live Render Preview</span>
                                <span class="sf-badge sf-badge-primary">Server-Rendered</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <label class="text-muted mb-0" style="font-size: 12px;">Test Contact:</label>
                                <select name="contact_idx" class="form-select form-select-sm" style="width: auto; font-size: 12px;" onchange="document.getElementById('studioForm').submit();">
                                    <?php foreach ($contacts as $idx => $c): ?>
                                        <option value="<?= $idx ?>" <?= $idx === $selected_contact_idx ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($c['name']) ?> (<?= htmlspecialchars($c['company']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="sf-email-preview-frame">
                            <div class="sf-email-client-bar">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 14px;"><?= $rendered['subject'] ?></div>
                                        <div class="text-muted mt-1" style="font-size: 12px;">
                                            <strong>From:</strong> <?= $rendered_sender ?> &lt;<?= htmlspecialchars($tpl['sender_email']) ?>&gt;<br>
                                            <strong>To:</strong> <?= htmlspecialchars($active_contact['email']) ?>
                                        </div>
                                        <?php if ($rendered_preheader !== ''): ?>
                                            <div class="text-secondary mt-1" style="font-size: 12px; font-style: italic;"><?= $rendered_preheader ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="rendered-email-body">
                                <?= $rendered['body'] ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Send Test Email Modal -->
            <div class="modal fade" id="sendTestModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title h6 fw-bold">Send Test Email</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-secondary" style="font-size: 13.5px;">
                                Render this template with the selected contact context and dispatch a test message to the Delivery Logs sandbox.
                            </p>
                            <label class="form-label fw-medium" style="font-size: 13px;">Recipient Email</label>
                            <input type="email" name="test_recipient" class="form-control" value="<?= htmlspecialchars($active_contact['email']) ?>" placeholder="recipient@company.com">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-sf-outline" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" name="action" value="send_test" class="btn btn-sf-primary">
                                <i class="bi bi-send me-1"></i>Dispatch Test
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </main>
    <?php
} else {
    sendflow_render_head('Templates');
    sendflow_render_sidebar('templates');
    sendflow_render_topbar('Templates', '
        <button class="btn btn-sf-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newTemplateModal">
            <i class="bi bi-plus-lg me-1"></i>New Template
        </button>
    ');
    ?>
    <main class="sf-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="h4 fw-bold mb-1">Email Templates</h2>
                <p class="text-secondary mb-0" style="font-size: 13.5px;">Manage transactional notification templates, subjects, and dynamic variables.</p>
            </div>
        </div>

        <div class="sf-card">
            <div class="table-responsive">
                <table class="sf-table">
                    <thead>
                        <tr>
                            <th>Template Name</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Sent (30d)</th>
                            <th>Open Rate</th>
                            <th>Updated</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($templates as $key => $tpl): ?>
                        <tr>
                            <td>
                                <a href="templates.php?edit=<?= urlencode($key) ?>" class="fw-semibold text-dark text-decoration-none">
                                    <?= htmlspecialchars($tpl['name']) ?>
                                </a>
                                <div class="text-muted font-mono" style="font-size: 11.5px;"><?= htmlspecialchars($tpl['id']) ?></div>
                            </td>
                            <td><span class="sf-badge sf-badge-neutral"><?= htmlspecialchars($tpl['category']) ?></span></td>
                            <td>
                                <span class="sf-badge <?= $tpl['status'] === 'Active' ? 'sf-badge-success' : 'sf-badge-warning' ?>">
                                    <?= htmlspecialchars($tpl['status']) ?>
                                </span>
                            </td>
                            <td><?= number_format((int)$tpl['sent_count']) ?></td>
                            <td><?= htmlspecialchars($tpl['open_rate']) ?></td>
                            <td class="text-muted"><?= htmlspecialchars($tpl['updated_at']) ?></td>
                            <td class="text-end">
                                <a href="templates.php?edit=<?= urlencode($key) ?>" class="btn btn-sf-outline btn-sm">Open Studio</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- New Template Modal -->
        <div class="modal fade" id="newTemplateModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="templates.php" class="modal-content">
                    <input type="hidden" name="action" value="create_template">
                    <div class="modal-header">
                        <h5 class="modal-title h6 fw-bold">Create Transactional Template</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-medium" style="font-size: 13px;">Template Name</label>
                            <input type="text" name="new_name" class="form-control" placeholder="e.g. Subscription Renewal Notice" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-medium" style="font-size: 13px;">Category</label>
                            <select name="new_category" class="form-select">
                                <option value="Billing">Billing</option>
                                <option value="Onboarding">Onboarding</option>
                                <option value="Security">Security</option>
                                <option value="Lifecycle">Lifecycle</option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label fw-medium" style="font-size: 13px;">Default Subject</label>
                            <input type="text" name="new_subject" class="form-control font-mono" value="Action required for {{customer.company}}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-sf-outline" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sf-primary">Create &amp; Edit</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <?php
}

sendflow_render_footer();
