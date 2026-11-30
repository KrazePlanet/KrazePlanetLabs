<?php
// Lab: RCE via Command Injection — cat/ls Filter Bypass
// Vulnerability: shell_exec with blacklist blocking cat, ls, dir
// Goal: Students use alternative read commands (tac, head, tail, strings, xxd, grep, base64)

$output = '';
$error  = '';
$ran    = false;

$blocked_patterns = ['cat ', ' cat', 'cat\t', '\tcat', 'ls ', ' ls', 'ls\t', '\tls',
                     'dir ', ' dir', 'dir\t', '\tdir', '/bin/cat', '/bin/ls'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['host'])) {
    $input = trim($_POST['host']);
    $lower = strtolower($input);
    $blocked = false;
    foreach ($blocked_patterns as $pat) {
        if (strpos($lower, $pat) !== false) {
            $blocked = true;
            break;
        }
    }
    if ($blocked) {
        $error = 'Command blocked: cat, ls, and dir are disabled on this system.';
    } elseif ($input === '') {
        $error = 'Please enter a hostname or IP.';
    } else {
        $ran    = true;
        $output = shell_exec('ping -c 2 -W 1 ' . $input . ' 2>&1') ?: 'No output.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>PulseNet NOC — Network Operations Center</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bg-side: #0a0e1a;
    --bg-main: #0d1117;
    --bg-card: #161b27;
    --bg-input: #0a0e1a;
    --border: #21293d;
    --text: #cdd9e5;
    --text-dim: #768390;
    --accent: #58a6ff;
    --green: #3fb950;
    --red: #f85149;
    --yellow: #d29922;
    --radius: 6px;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background:var(--bg-main); color:var(--text); display:flex; min-height:100vh; font-size:14px; }

.side { width:220px; background:var(--bg-side); border-right:1px solid var(--border); display:flex; flex-direction:column; position:fixed; height:100vh; }
.side-brand { padding:20px 16px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; font-weight:700; color:var(--accent); font-size:15px; }
.side-brand .dot { width:10px; height:10px; border-radius:50%; background:var(--green); box-shadow:0 0 8px var(--green); }
.side-nav { list-style:none; padding:8px 0; }
.side-nav li a { display:flex; align-items:center; gap:10px; padding:9px 16px; color:var(--text-dim); transition:all .15s; text-decoration:none; font-size:13px; }
.side-nav li a:hover, .side-nav li a.active { background:rgba(88,166,255,.08); color:var(--text); }
.side-nav li a.active { border-left:2px solid var(--accent); }
.side-nav li a i { width:16px; text-align:center; }
.side-section { padding:12px 16px 4px; font-size:11px; font-weight:600; color:var(--text-dim); letter-spacing:.6px; text-transform:uppercase; }

.main { margin-left:220px; flex:1; display:flex; flex-direction:column; }
.topbar { background:var(--bg-side); border-bottom:1px solid var(--border); padding:0 24px; height:52px; display:flex; align-items:center; justify-content:space-between; }
.topbar h1 { font-size:15px; font-weight:600; }
.status-pill { display:inline-flex; align-items:center; gap:6px; background:rgba(63,185,80,.1); border:1px solid rgba(63,185,80,.2); border-radius:20px; padding:4px 12px; font-size:12px; color:var(--green); }
.status-pill .dot { width:7px; height:7px; border-radius:50%; background:var(--green); }

.content { padding:24px; flex:1; }

.card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; margin-bottom:20px; }
.card-title { font-size:13px; font-weight:600; color:var(--text-dim); letter-spacing:.4px; text-transform:uppercase; margin-bottom:16px; display:flex; align-items:center; gap:8px; }
.card-title i { color:var(--accent); }

.input-row { display:flex; gap:8px; }
.input-row input { flex:1; background:var(--bg-input); border:1px solid var(--border); color:var(--text); padding:9px 14px; border-radius:var(--radius); font-family:monospace; font-size:13px; outline:none; }
.input-row input:focus { border-color:var(--accent); }
.input-row input::placeholder { color:var(--text-dim); }
.btn { background:var(--accent); color:#0d1117; border:none; padding:9px 18px; border-radius:var(--radius); font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:7px; }
.btn:hover { opacity:.85; }
.btn-ghost { background:transparent; border:1px solid var(--border); color:var(--text-dim); }
.btn-ghost:hover { border-color:var(--accent); color:var(--text); }

.output-box { background:#010409; border:1px solid var(--border); border-radius:var(--radius); padding:16px; font-family:'Courier New',monospace; font-size:12px; line-height:1.6; color:#3fb950; white-space:pre-wrap; word-break:break-all; min-height:120px; margin-top:14px; }
.output-box.empty { color:var(--text-dim); font-style:italic; font-family:inherit; }

.alert { padding:10px 14px; border-radius:var(--radius); font-size:13px; margin-top:12px; display:flex; align-items:flex-start; gap:8px; }
.alert-error { background:rgba(248,81,73,.08); border:1px solid rgba(248,81,73,.2); color:#f85149; }
.alert i { margin-top:1px; flex-shrink:0; }

.stats-grid { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:20px; }
.stat-card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:14px 16px; }
.stat-label { font-size:11px; color:var(--text-dim); letter-spacing:.4px; text-transform:uppercase; margin-bottom:6px; }
.stat-value { font-size:22px; font-weight:700; color:var(--text); }
.stat-value.green { color:var(--green); }
.stat-value.yellow { color:var(--yellow); }
.stat-value.red { color:var(--red); }

.hint-box { background:rgba(88,166,255,.05); border:1px solid rgba(88,166,255,.15); border-radius:var(--radius); padding:14px 16px; margin-top:14px; font-size:12px; color:var(--text-dim); line-height:1.7; }
.hint-box strong { color:var(--accent); }
.hint-box code { background:rgba(255,255,255,.06); padding:1px 5px; border-radius:3px; font-family:monospace; color:var(--text); font-size:11px; }

@media(max-width:640px) { .stats-grid { grid-template-columns:repeat(2,1fr); } .side { display:none; } .main { margin-left:0; } }
</style>
</head>
<body>

<nav class="side">
    <div class="side-brand">
        <div class="dot"></div>
        PulseNet NOC
    </div>
    <ul class="side-nav">
        <div class="side-section">Monitoring</div>
        <li><a href="#"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li><a href="#"><i class="fas fa-server"></i> Hosts</a></li>
        <li><a href="#"><i class="fas fa-network-wired"></i> Network Map</a></li>
        <li><a href="#"><i class="fas fa-bell"></i> Alerts <span style="margin-left:auto;background:#f85149;color:#fff;border-radius:10px;padding:1px 7px;font-size:11px;">3</span></a></li>
        <div class="side-section">Tools</div>
        <li><a href="#" class="active"><i class="fas fa-stethoscope"></i> Diagnostics</a></li>
        <li><a href="#"><i class="fas fa-history"></i> Event Log</a></li>
        <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
    </ul>
</nav>

<div class="main">
    <div class="topbar">
        <h1><i class="fas fa-stethoscope" style="color:var(--accent);margin-right:8px;"></i> Host Diagnostics</h1>
        <div class="status-pill"><div class="dot"></div> All Systems Operational</div>
    </div>

    <div class="content">

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-label">Monitored Hosts</div><div class="stat-value">247</div></div>
            <div class="stat-card"><div class="stat-label">Online</div><div class="stat-value green">241</div></div>
            <div class="stat-card"><div class="stat-label">Degraded</div><div class="stat-value yellow">3</div></div>
            <div class="stat-card"><div class="stat-label">Down</div><div class="stat-value red">3</div></div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-terminal"></i> Run Diagnostics</div>
            <p style="font-size:13px;color:var(--text-dim);margin-bottom:16px;">
                Enter a hostname or IP address to run a connectivity test. Use semicolons to chain additional commands (e.g. <code style="font-family:monospace;background:rgba(255,255,255,.06);padding:1px 5px;border-radius:3px;">8.8.8.8; uname -a</code>).
            </p>
            <form method="POST">
                <div class="input-row">
                    <input type="text" name="host" placeholder="hostname or IP (e.g. 8.8.8.8)" value="<?= htmlspecialchars($_POST['host'] ?? '', ENT_QUOTES) ?>" autocomplete="off" spellcheck="false">
                    <button type="submit" class="btn"><i class="fas fa-play"></i> Run</button>
                </div>
            </form>

            <?php if ($error): ?>
                <div class="alert alert-error"><i class="fas fa-ban"></i> <?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <?php if ($ran): ?>
                <div class="output-box"><?= htmlspecialchars($output) ?></div>
            <?php else: ?>
                <div class="output-box empty">Output will appear here...</div>
            <?php endif; ?>

            <div class="hint-box">
                <strong>Security Note:</strong> <code>cat</code>, <code>ls</code>, and <code>dir</code> commands have been disabled on this NOC appliance per security policy.<br>
                If you need to read file contents, consider alternative approaches. The system policy only blocks these three command names — many other utilities provide equivalent functionality.
            </div>
        </div>

        <div class="card">
            <div class="card-title"><i class="fas fa-history"></i> Recent Diagnostic Jobs</div>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                <thead><tr style="color:var(--text-dim);border-bottom:1px solid var(--border);">
                    <th style="padding:8px 10px;text-align:left;font-weight:600;">Host</th>
                    <th style="padding:8px 10px;text-align:left;font-weight:600;">Type</th>
                    <th style="padding:8px 10px;text-align:left;font-weight:600;">Result</th>
                    <th style="padding:8px 10px;text-align:left;font-weight:600;">Time</th>
                </tr></thead>
                <tbody>
                    <tr style="border-bottom:1px solid var(--border);"><td style="padding:8px 10px;">10.0.1.14</td><td style="padding:8px 10px;">ping</td><td style="padding:8px 10px;color:var(--green);">OK (12ms)</td><td style="padding:8px 10px;color:var(--text-dim);">2m ago</td></tr>
                    <tr style="border-bottom:1px solid var(--border);"><td style="padding:8px 10px;">db-primary.internal</td><td style="padding:8px 10px;">ping</td><td style="padding:8px 10px;color:var(--green);">OK (4ms)</td><td style="padding:8px 10px;color:var(--text-dim);">5m ago</td></tr>
                    <tr><td style="padding:8px 10px;">172.16.0.88</td><td style="padding:8px 10px;">ping</td><td style="padding:8px 10px;color:var(--red);">Timeout</td><td style="padding:8px 10px;color:var(--text-dim);">11m ago</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

</body>
</html>
