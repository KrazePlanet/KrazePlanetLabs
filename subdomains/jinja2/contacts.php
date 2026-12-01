<?php
require_once __DIR__ . '/includes/app.php';
require_once __DIR__ . '/includes/layout.php';

$contacts = &$_SESSION['sendflow']['contacts'];
$flash_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_contact') {
        $full_name = trim($_POST['name'] ?? 'New Customer');
        $parts = explode(' ', $full_name, 2);
        $new_contact = [
            'id' => 'cus_' . rand(100000, 999999),
            'name' => $full_name,
            'first_name' => $parts[0] ?: 'Customer',
            'last_name' => $parts[1] ?? '',
            'email' => trim($_POST['email'] ?? 'user@example.com'),
            'company' => trim($_POST['company'] ?? 'Acme Partner'),
            'tier' => trim($_POST['tier'] ?? 'Starter'),
            'balance' => '$0.00',
            'role' => trim($_POST['role'] ?? 'Member'),
            'status' => 'Subscribed'
        ];
        array_unshift($contacts, $new_contact);
        $flash_msg = 'Contact <strong>' . htmlspecialchars($full_name) . '</strong> added to directory.';
    } elseif ($action === 'send_quick') {
        $idx = (int)($_POST['contact_idx'] ?? 0);
        $target = $contacts[$idx] ?? $contacts[0];
        $subj_tpl = $_POST['quick_subject'] ?? 'Message from {{company.name}}';
        $body_tpl = $_POST['quick_body'] ?? '<p>Hi {{customer.first_name}},</p>';

        $rendered = sendflow_render_full_email($subj_tpl, '<div style="font-family:Inter,sans-serif;max-width:580px;margin:0 auto;background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:28px;">' . $body_tpl . '</div>', $target, true);

        $msg_id = 'msg_' . strtoupper(substr(md5((string)microtime(true)), 0, 10));
        array_unshift($_SESSION['sendflow']['logs'], [
            'id' => $msg_id,
            'template_key' => 'custom_direct',
            'template_name' => 'Direct Notification',
            'to' => $target['email'],
            'from' => $_SESSION['sendflow']['workspace']['name'] . ' <notifications@' . $_SESSION['sendflow']['workspace']['domain'] . '>',
            'subject' => $rendered['subject'],
            'status' => 'Delivered',
            'latency' => rand(68, 130) . ' ms',
            'timestamp' => 'Just now',
            'html' => $rendered['body']
        ]);
        $flash_msg = 'Notification sent to <strong>' . htmlspecialchars($target['email']) . '</strong>. <a href="logs.php?inspect=' . urlencode($msg_id) . '" class="alert-link">View in Delivery Logs &rarr;</a>';
    }
}

sendflow_render_head('Contacts');
sendflow_render_sidebar('contacts');
sendflow_render_topbar('Contacts', '
    <button class="btn btn-sf-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addContactModal">
        <i class="bi bi-person-plus me-1"></i>Add Contact
    </button>
');
?>

<main class="sf-content">
    <?php if ($flash_msg): ?>
        <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3" style="font-size: 13.5px;">
            <i class="bi bi-check-circle-fill me-2"></i><?= $flash_msg ?>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Contacts &amp; Audiences</h2>
            <p class="text-secondary mb-0" style="font-size: 13.5px;">Customer profiles used for transactional notifications and template previews.</p>
        </div>
        <span class="sf-badge sf-badge-neutral"><?= count($contacts) ?> contacts</span>
    </div>

    <div class="sf-card">
        <div class="table-responsive">
            <table class="sf-table">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Company</th>
                        <th>Plan Tier</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($contacts as $idx => $c): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark"><?= htmlspecialchars($c['name']) ?></div>
                            <div class="text-muted font-mono" style="font-size: 12px;"><?= htmlspecialchars($c['email']) ?></div>
                        </td>
                        <td>
                            <div class="text-dark"><?= htmlspecialchars($c['company']) ?></div>
                            <div class="text-muted" style="font-size: 12px;"><?= htmlspecialchars($c['role']) ?></div>
                        </td>
                        <td><span class="sf-badge sf-badge-primary"><?= htmlspecialchars($c['tier']) ?></span></td>
                        <td><span class="sf-badge sf-badge-success"><?= htmlspecialchars($c['status']) ?></span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sf-outline btn-sm"
                                    data-bs-toggle="modal"
                                    data-bs-target="#quickNotifyModal"
                                    onclick="document.getElementById('qn_idx').value='<?= $idx ?>'; document.getElementById('qn_email').textContent='<?= htmlspecialchars($c['email'], ENT_QUOTES) ?>';">
                                <i class="bi bi-send me-1"></i>Send Notification
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Add Contact Modal -->
    <div class="modal fade" id="addContactModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="contacts.php" class="modal-content">
                <input type="hidden" name="action" value="add_contact">
                <div class="modal-header">
                    <h5 class="modal-title h6 fw-bold">Add Customer Contact</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="font-size: 13px;">Full Name</label>
                        <input type="text" name="name" class="form-control" placeholder="Jordan Taylor" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="font-size: 13px;">Email Address</label>
                        <input type="email" name="email" class="form-control" placeholder="jordan@acme.io" required>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fw-medium" style="font-size: 13px;">Company</label>
                            <input type="text" name="company" class="form-control" placeholder="Acme Partner">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-medium" style="font-size: 13px;">Plan Tier</label>
                            <select name="tier" class="form-select">
                                <option value="Enterprise">Enterprise</option>
                                <option value="Pro Growth">Pro Growth</option>
                                <option value="Starter">Starter</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sf-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sf-primary">Save Contact</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Quick Notification Modal -->
    <div class="modal fade" id="quickNotifyModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="contacts.php" class="modal-content">
                <input type="hidden" name="action" value="send_quick">
                <input type="hidden" name="contact_idx" id="qn_idx" value="0">
                <div class="modal-header">
                    <h5 class="modal-title h6 fw-bold">Send Direct Notification</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3 text-secondary" style="font-size: 13px;">
                        Recipient: <strong id="qn_email" class="text-dark font-mono"></strong>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-medium" style="font-size: 13px;">Subject</label>
                        <input type="text" name="quick_subject" class="form-control font-mono" value="Account update for {{customer.company}}">
                    </div>
                    <div>
                        <label class="form-label fw-medium" style="font-size: 13px;">Message Body</label>
                        <textarea name="quick_body" rows="5" class="form-control font-mono" style="font-size: 12.5px;">Hi {{customer.first_name}},

Your {{customer.tier}} workspace has been updated by an administrator.</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sf-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sf-primary"><i class="bi bi-send me-1"></i>Send Email</button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php sendflow_render_footer(); ?>
