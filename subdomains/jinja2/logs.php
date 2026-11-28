<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$session_subject = $_SESSION['template_data']['subject'] ?? 'Payment Receipt: Order #ORD-89412-X';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Logs & Activity &mdash; SendFlow</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --sidebar-bg: #0b1120;
            --workspace-bg: #070b14;
            --surface-bg: #0f172a;
            --border-color: #1e293b;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--workspace-bg);
            color: #f1f5f9;
            margin: 0;
            display: flex;
            height: 100vh;
        }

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
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid var(--border-color);
            color: #ffffff;
        }

        .brand-icon {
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

        .app-workspace {
            flex-grow: 1;
            overflow-y: auto;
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
        }

        .log-table {
            background: var(--surface-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            overflow: hidden;
        }

        .log-table th {
            background: #0a1122;
            color: var(--text-muted);
            font-size: 11px;
            text-transform: uppercase;
            padding: 12px 18px;
            border-bottom: 1px solid var(--border-color);
        }

        .log-table td {
            padding: 14px 18px;
            border-bottom: 1px solid var(--border-color);
            font-size: 13px;
        }
    </style>
</head>
<body>
    <aside class="app-sidebar">
        <div class="sidebar-brand">
            <div class="brand-icon"><i class="bi bi-send-fill"></i></div>
            <div>SendFlow</div>
        </div>
        <div class="sidebar-menu">
            <div class="nav-header">Communication Engine</div>
            <a href="index.php" class="nav-item"><i class="bi bi-file-earmark-code"></i> Templates Studio</a>
            <a href="preview.php" class="nav-item"><i class="bi bi-window-fullscreen"></i> Web Preview</a>
            <a href="logs.php" class="nav-item active"><i class="bi bi-activity"></i> Delivery Logs</a>
            <div class="nav-header mt-3">Platform & Config</div>
            <a href="compliance.php" class="nav-item"><i class="bi bi-shield-check"></i> DNS & Deliverability</a>
            <a href="settings.php" class="nav-item"><i class="bi bi-key"></i> API Keys & Webhooks</a>
        </div>
    </aside>

    <main class="app-workspace">
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-activity text-info"></i>
                <h1 class="fs-6 fw-bold mb-0">Delivery Logs & Activity Telemetry</h1>
            </div>
            <a href="index.php" class="btn btn-sm btn-outline-info">&larr; Back to Template Studio</a>
        </header>

        <div class="p-4" style="max-width: 1050px;">
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <div class="p-3 bg-dark border border-secondary border-opacity-25 rounded-3">
                        <div class="text-muted small">Sent (Last 24h)</div>
                        <div class="fs-4 fw-bold text-white mt-1">2,841</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 bg-dark border border-secondary border-opacity-25 rounded-3">
                        <div class="text-muted small">Delivery Rate</div>
                        <div class="fs-4 fw-bold text-success mt-1">99.82%</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 bg-dark border border-secondary border-opacity-25 rounded-3">
                        <div class="text-muted small">Bounce Rate</div>
                        <div class="fs-4 fw-bold text-info mt-1">0.14%</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="p-3 bg-dark border border-secondary border-opacity-25 rounded-3">
                        <div class="text-muted small">Spam Complaints</div>
                        <div class="fs-4 fw-bold text-white mt-1">0.00%</div>
                    </div>
                </div>
            </div>

            <div class="log-table">
                <table class="table table-dark table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Recipient</th>
                            <th>Template / Subject</th>
                            <th>Timestamp</th>
                            <th>Delivery ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25">250 OK Delivered</span></td>
                            <td>alex.mercer@enterprise.internal</td>
                            <td><span class="text-white"><?= htmlspecialchars($session_subject) ?></span></td>
                            <td class="text-muted small">Just now</td>
                            <td class="font-monospace text-secondary small">dsp_8a92f01</td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25">250 OK Delivered</span></td>
                            <td>sarah.jenkins@fintech.io</td>
                            <td><span class="text-white">Workspace Onboarding & Welcome</span></td>
                            <td class="text-muted small">12 mins ago</td>
                            <td class="font-monospace text-secondary small">dsp_8a91b42</td>
                        </tr>
                        <tr>
                            <td><span class="badge bg-success bg-opacity-20 text-success border border-success border-opacity-25">250 OK Delivered</span></td>
                            <td>devops-lead@cloudnet.org</td>
                            <td><span class="text-white">Security Notice: New session established</span></td>
                            <td class="text-muted small">45 mins ago</td>
                            <td class="font-monospace text-secondary small">dsp_8a89e17</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</body>
</html>
