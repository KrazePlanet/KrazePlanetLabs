<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Keys & Webhooks &mdash; SendFlow</title>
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

        .setting-box {
            background: var(--surface-bg);
            border: 1px solid var(--border-color);
            border-radius: 10px;
            padding: 24px;
            margin-bottom: 20px;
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
            <a href="logs.php" class="nav-item"><i class="bi bi-activity"></i> Delivery Logs</a>
            <div class="nav-header mt-3">Platform & Config</div>
            <a href="compliance.php" class="nav-item"><i class="bi bi-shield-check"></i> DNS & Deliverability</a>
            <a href="settings.php" class="nav-item active"><i class="bi bi-key"></i> API Keys & Webhooks</a>
        </div>
    </aside>

    <main class="app-workspace">
        <header class="top-navbar">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-key text-info"></i>
                <h1 class="fs-6 fw-bold mb-0">API Credentials & Inbound Webhooks</h1>
            </div>
            <a href="index.php" class="btn btn-sm btn-outline-info">&larr; Back to Template Studio</a>
        </header>

        <div class="p-4" style="max-width: 900px;">
            <div class="setting-box">
                <h5 class="fw-bold text-white mb-2">Live REST API Secret Key</h5>
                <p class="text-secondary small mb-3">Use this secret key to authenticate template compilation and dispatch requests via the SendFlow REST SDK.</p>
                <div class="input-group">
                    <input type="password" class="form-control bg-dark text-white border-secondary font-monospace" value="sf_live_948f29c48b2910fae8293d" readonly>
                    <button class="btn btn-outline-secondary" type="button" onclick="this.previousElementSibling.type = this.previousElementSibling.type === 'password' ? 'text' : 'password';"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <div class="setting-box">
                <h5 class="fw-bold text-white mb-2">SMTP Relay Configuration</h5>
                <p class="text-secondary small mb-3">Authenticate external applications directly over standard SMTP TLS connections.</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small text-muted">SMTP Host</label>
                        <input type="text" class="form-control bg-dark text-white border-secondary font-monospace" value="smtp.sendflow-internal.net" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">TLS Port</label>
                        <input type="text" class="form-control bg-dark text-white border-secondary font-monospace" value="587" readonly>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small text-muted">Username</label>
                        <input type="text" class="form-control bg-dark text-white border-secondary font-monospace" value="api" readonly>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
