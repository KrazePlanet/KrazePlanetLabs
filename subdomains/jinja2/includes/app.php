<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sendflow_init_state() {
    if (isset($_SESSION['sendflow']) && is_array($_SESSION['sendflow']) && ($_SESSION['sendflow']['schema_v'] ?? 0) === 2) {
        return;
    }

    $templates = [
        'order_receipt' => [
            'id' => 'tpl_invoice_receipt',
            'key' => 'order_receipt',
            'name' => 'Monthly Billing Receipt',
            'category' => 'Billing',
            'status' => 'Active',
            'sender_name' => 'Northstar Billing',
            'sender_email' => 'billing@northstarpayroll.com',
            'subject' => 'Receipt for {{company.name}} (#{{order.reference_id}})',
            'preheader' => 'Payment of {{order.total_amount}} confirmed for {{customer.company}}.',
            'updated_at' => 'Nov 30, 17:14',
            'sent_count' => 12480,
            'open_rate' => '68.4%',
            'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; color: #111827; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;">
  <div style="padding: 24px 28px; border-bottom: 1px solid #f3f4f6; display: flex; justify-content: space-between; align-items: center;">
    <div style="font-weight: 700; font-size: 16px; color: #111827;">{{company.name}}</div>
    <span style="background: #ecfdf5; color: #047857; font-size: 12px; font-weight: 600; padding: 3px 10px; border-radius: 999px;">{{order.status}}</span>
  </div>
  <div style="padding: 28px;">
    <p style="margin: 0 0 12px; font-size: 14.5px; color: #374151;">Hi {{customer.first_name}},</p>
    <p style="margin: 0 0 22px; font-size: 14px; line-height: 1.6; color: #4b5563;">Thanks for your payment. Attached below is the billing summary for <strong>{{customer.company}}</strong> ({{customer.tier}} Plan).</p>
    <table style="width: 100%; border-collapse: collapse; margin-bottom: 22px; font-size: 13.5px;">
      <thead>
        <tr style="border-bottom: 1px solid #e5e7eb; color: #6b7280; font-size: 11.5px; text-transform: uppercase;">
          <th style="padding: 9px 0; text-align: left;">Description</th>
          <th style="padding: 9px 0; text-align: right;">Amount</th>
        </tr>
      </thead>
      <tbody>
        <tr style="border-bottom: 1px solid #f3f4f6;">
          <td style="padding: 12px 0; font-weight: 500; color: #111827;">{{order.item_name}}</td>
          <td style="padding: 12px 0; text-align: right; color: #111827;">{{order.subtotal}}</td>
        </tr>
        <tr style="border-bottom: 1px solid #f3f4f6;">
          <td style="padding: 10px 0; color: #6b7280;">Estimated Tax</td>
          <td style="padding: 10px 0; text-align: right; color: #6b7280;">{{order.tax}}</td>
        </tr>
        <tr>
          <td style="padding: 14px 0 0; font-weight: 700; font-size: 14.5px;">Total Paid</td>
          <td style="padding: 14px 0 0; font-weight: 700; font-size: 15.5px; text-align: right; color: #111827;">{{order.total_amount}}</td>
        </tr>
      </tbody>
    </table>
    <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px; font-size: 12.5px; color: #4b5563;">
      Payment method: <strong>{{order.payment_method}}</strong> &middot; Invoice <strong>#{{order.reference_id}}</strong>
    </div>
  </div>
</div>'
        ],
        'welcome_invite' => [
            'id' => 'tpl_team_invite',
            'key' => 'welcome_invite',
            'name' => 'Workspace Member Invitation',
            'category' => 'Onboarding',
            'status' => 'Active',
            'sender_name' => 'Northstar Payroll',
            'sender_email' => 'team@northstarpayroll.com',
            'subject' => 'You\'ve been invited to {{customer.company}} on {{company.name}}',
            'preheader' => 'Accept your invitation to set up your account.',
            'updated_at' => 'Nov 29, 09:40',
            'sent_count' => 3912,
            'open_rate' => '74.2%',
            'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; color: #111827; border: 1px solid #e5e7eb; border-radius: 8px; padding: 28px;">
  <div style="font-weight: 700; font-size: 16px; color: #111827; margin-bottom: 18px;">{{company.name}}</div>
  <h2 style="margin: 0 0 10px; font-size: 19px; font-weight: 700; color: #111827;">Welcome, {{customer.first_name}}</h2>
  <p style="margin: 0 0 20px; font-size: 14px; line-height: 1.6; color: #4b5563;">Your administrator has provisioned your access for <strong>{{customer.company}}</strong> ({{customer.tier}} tier).</p>
  <div style="margin: 22px 0;">
    <a href="#" style="display: inline-block; background: #18181b; color: #ffffff; text-decoration: none; font-weight: 600; font-size: 13.5px; padding: 10px 20px; border-radius: 6px;">Accept Invitation</a>
  </div>
  <p style="margin: 0; font-size: 12.5px; color: #6b7280;">Questions? Reply directly or reach out to <a href="mailto:{{company.support_email}}" style="color: #047857;">{{company.support_email}}</a>.</p>
</div>'
        ],
        'security_alert' => [
            'id' => 'tpl_login_alert',
            'key' => 'security_alert',
            'name' => 'New Device Sign-In Alert',
            'category' => 'Security',
            'status' => 'Active',
            'sender_name' => 'Northstar Security',
            'sender_email' => 'security@northstarpayroll.com',
            'subject' => 'New sign-in to {{customer.email}}',
            'preheader' => 'Sign-in detected from {{auth.location}}.',
            'updated_at' => 'Nov 27, 14:05',
            'sent_count' => 8420,
            'open_rate' => '81.5%',
            'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; color: #111827; border: 1px solid #fecaca; border-radius: 8px; padding: 28px;">
  <span style="display: inline-block; background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 5px; margin-bottom: 14px;">SECURITY ALERT</span>
  <h2 style="margin: 0 0 10px; font-size: 18px; font-weight: 700; color: #111827;">New sign-in detected</h2>
  <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #4b5563;">Hi {{customer.first_name}}, we noticed a sign-in to your <strong>{{company.name}}</strong> account ({{customer.email}}).</p>
  <div style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px; font-size: 13px; color: #374151; margin-bottom: 18px;">
    <div><strong>Device:</strong> {{auth.device}}</div>
    <div style="margin-top: 5px;"><strong>Location:</strong> {{auth.location}} ({{auth.ip_address}})</div>
  </div>
  <p style="margin: 0; font-size: 12.5px; color: #6b7280;">If this wasn\'t you, reset your password immediately or contact {{company.support_email}}.</p>
</div>'
        ],
        'password_reset' => [
            'id' => 'tpl_password_reset',
            'key' => 'password_reset',
            'name' => 'Password Reset Verification',
            'category' => 'Authentication',
            'status' => 'Active',
            'sender_name' => 'Northstar Accounts',
            'sender_email' => 'no-reply@northstarpayroll.com',
            'subject' => 'Your {{company.name}} verification code: {{auth.reset_code}}',
            'preheader' => 'This code expires in {{auth.expires_in}}.',
            'updated_at' => 'Nov 24, 11:22',
            'sent_count' => 5104,
            'open_rate' => '91.0%',
            'body' => '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif; max-width: 580px; margin: 0 auto; background: #ffffff; color: #111827; border: 1px solid #e5e7eb; border-radius: 8px; padding: 28px;">
  <h2 style="margin: 0 0 10px; font-size: 19px; font-weight: 700;">Reset your password</h2>
  <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #4b5563;">Hi {{customer.first_name}}, enter the verification code below to reset your password. This code expires in <strong>{{auth.expires_in}}</strong>.</p>
  <div style="background: #f3f4f6; border-radius: 6px; padding: 16px; text-align: center; font-family: monospace; font-size: 26px; font-weight: 700; letter-spacing: 5px; color: #111827; margin-bottom: 18px;">{{auth.reset_code}}</div>
  <p style="margin: 0; font-size: 12.5px; color: #6b7280;">If you did not request a password reset, you can safely ignore this email.</p>
</div>'
        ]
    ];

    $contacts = [
        [
            'id' => 'cus_948102',
            'name' => 'David Kowalski',
            'first_name' => 'David',
            'last_name' => 'Kowalski',
            'email' => 'david.kowalski@briarwoodlogistics.com',
            'company' => 'Briarwood Logistics',
            'tier' => 'Business',
            'balance' => '$2,450.00',
            'role' => 'Operations Manager',
            'status' => 'Subscribed'
        ],
        [
            'id' => 'cus_831204',
            'name' => 'Rachel Kim',
            'first_name' => 'Rachel',
            'last_name' => 'Kim',
            'email' => 'rachel@pinecresthealth.org',
            'company' => 'Pinecrest Health',
            'tier' => 'Enterprise',
            'balance' => '$6,800.00',
            'role' => 'IT Director',
            'status' => 'Subscribed'
        ],
        [
            'id' => 'cus_719441',
            'name' => 'Tomás Herrera',
            'first_name' => 'Tomás',
            'last_name' => 'Herrera',
            'email' => 'tomas.herrera@harborlinefreight.co',
            'company' => 'Harborline Freight',
            'tier' => 'Growth',
            'balance' => '$890.00',
            'role' => 'Finance Lead',
            'status' => 'Subscribed'
        ],
        [
            'id' => 'cus_602918',
            'name' => 'Claire Bennett',
            'first_name' => 'Claire',
            'last_name' => 'Bennett',
            'email' => 'c.bennett@vermontcraft.com',
            'company' => 'Vermont Craft Co.',
            'tier' => 'Starter',
            'balance' => '$149.00',
            'role' => 'Owner',
            'status' => 'Subscribed'
        ],
        [
            'id' => 'cus_514087',
            'name' => 'Samir Patel',
            'first_name' => 'Samir',
            'last_name' => 'Patel',
            'email' => 'samir@oakridgeaccounting.com',
            'company' => 'Oakridge Accounting',
            'tier' => 'Business',
            'balance' => '$1,920.00',
            'role' => 'Managing Partner',
            'status' => 'Subscribed'
        ]
    ];

    $workspace = [
        'name' => 'Northstar Payroll',
        'domain' => 'northstarpayroll.com',
        'support_email' => 'support@northstarpayroll.com',
        'address' => '210 Congress Ave, Suite 1400, Austin, TX 78701',
        'footer_template' => 'Sent by {{company.name}} &middot; {{company.address}} &middot; <a href="#" style="color:#6b7280;">Unsubscribe</a>',
        'webhook_url' => 'https://hooks.northstarpayroll.com/sendflow/events',
        'api_key_live' => 'sf_live_7K9mP2xQ4vL8nR3wT6yB1zC5',
        'api_key_test' => 'sf_test_3M8nV5cX2bZ9qW4eR7tY1uI6'
    ];

    $logs = [
        [
            'id' => 'msg_01J9X8K2M4',
            'message_id' => '<010101937a4b2c10-8e9f1a2b@us-west-2.sendflow.net>',
            'template_key' => 'order_receipt',
            'template_name' => 'Monthly Billing Receipt',
            'to' => 'david.kowalski@briarwoodlogistics.com',
            'from' => 'Northstar Billing <billing@northstarpayroll.com>',
            'subject' => 'Receipt for Northstar Payroll (#INV-2026-4819)',
            'status' => 'Delivered',
            'smtp_response' => '250 2.0.0 OK: queued as 9F4C21A08B',
            'latency' => '112 ms',
            'timestamp' => 'Nov 30, 19:42 UTC',
            'html' => '<p style="font-family:sans-serif;color:#374151;">Hi David, thanks for your payment of <strong>$1,215.00</strong> for Briarwood Logistics (Invoice #INV-2026-4819).</p>'
        ],
        [
            'id' => 'msg_01J9X8H9P1',
            'message_id' => '<010101937a4901d4-3c1b7e8a@us-west-2.sendflow.net>',
            'template_key' => 'security_alert',
            'template_name' => 'New Device Sign-In Alert',
            'to' => 'rachel@pinecresthealth.org',
            'from' => 'Northstar Security <security@northstarpayroll.com>',
            'subject' => 'New sign-in to rachel@pinecresthealth.org',
            'status' => 'Opened',
            'smtp_response' => '250 2.0.0 OK: queued as 4D18E902C1',
            'latency' => '94 ms',
            'timestamp' => 'Nov 30, 19:21 UTC',
            'html' => '<p style="font-family:sans-serif;color:#374151;">Hi Rachel, a new sign-in was detected from Chicago, IL, US (Chrome 131 on macOS).</p>'
        ],
        [
            'id' => 'msg_01J9X7W4Q8',
            'message_id' => '<010101937a4118f0-6a2d4f9c@us-west-2.sendflow.net>',
            'template_key' => 'welcome_invite',
            'template_name' => 'Workspace Member Invitation',
            'to' => 'tomas.herrera@harborlinefreight.co',
            'from' => 'Northstar Payroll <team@northstarpayroll.com>',
            'subject' => 'You\'ve been invited to Harborline Freight on Northstar Payroll',
            'status' => 'Delivered',
            'smtp_response' => '250 2.0.0 OK: queued as 7A03B412E9',
            'latency' => '128 ms',
            'timestamp' => 'Nov 30, 18:15 UTC',
            'html' => '<p style="font-family:sans-serif;color:#374151;">Welcome, Tomás. Your access for Harborline Freight (Growth tier) is ready.</p>'
        ],
        [
            'id' => 'msg_01J9X6T2L0',
            'message_id' => '<010101937a3802a1-1f5e9c3d@us-west-2.sendflow.net>',
            'template_key' => 'password_reset',
            'template_name' => 'Password Reset Verification',
            'to' => 'c.bennett@vermontcraft.com',
            'from' => 'Northstar Accounts <no-reply@northstarpayroll.com>',
            'subject' => 'Your Northstar Payroll verification code: 849-210',
            'status' => 'Delivered',
            'smtp_response' => '250 2.0.0 OK: queued as 2C81F774A0',
            'latency' => '86 ms',
            'timestamp' => 'Nov 30, 16:48 UTC',
            'html' => '<p style="font-family:sans-serif;color:#374151;">Hi Claire, your verification code is <strong>849-210</strong>. It expires in 15 minutes.</p>'
        ]
    ];

    $_SESSION['sendflow'] = [
        'schema_v' => 2,
        'templates' => $templates,
        'contacts' => $contacts,
        'workspace' => $workspace,
        'logs' => $logs
    ];
}

sendflow_init_state();

function runJinjaEvaluator($template_str, $context = null) {
    $script = dirname(__DIR__) . '/evaluator.py';
    if ($context !== null) {
        $payload = json_encode(['template' => $template_str, 'context' => $context]);
    } else {
        $payload = $template_str;
    }
    $b64 = base64_encode($payload);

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

function sendflow_build_context($contact = null) {
    $ws = $_SESSION['sendflow']['workspace'];
    $ctx = [
        'company' => [
            'name' => $ws['name'],
            'domain' => $ws['domain'],
            'support_email' => $ws['support_email'],
            'address' => $ws['address']
        ]
    ];
    if ($contact) {
        $ctx['customer'] = $contact;
    }
    return $ctx;
}

function sendflow_render_full_email($subject_tpl, $body_tpl, $contact = null, $include_footer = true) {
    $ctx = sendflow_build_context($contact);
    $ws = $_SESSION['sendflow']['workspace'];

    $rendered_subject = runJinjaEvaluator($subject_tpl, $ctx);
    $rendered_body = runJinjaEvaluator($body_tpl, $ctx);

    if ($include_footer && !empty($ws['footer_template'])) {
        $rendered_footer = runJinjaEvaluator($ws['footer_template'], $ctx);
        $rendered_body .= '<div style="max-width:580px;margin:16px auto 0;text-align:center;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',sans-serif;font-size:12px;color:#6b7280;">' . $rendered_footer . '</div>';
    }

    return [
        'subject' => $rendered_subject,
        'body' => $rendered_body
    ];
}
