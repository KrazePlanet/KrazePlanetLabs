<?php
// Lab: RCE via PHP Object Deserialization
// Vulnerability: unserialize() on user-controlled base64 input
// Gadget: CommandRunner::__wakeup() calls system($this->cmd)
//
// Attack: Craft serialized payload:
//   O:13:"CommandRunner":1:{s:3:"cmd";s:2:"id";}
//   Base64: Tzo...
//   Or use PHP: base64_encode(serialize(new CommandRunner('id')))

// Gadget class — source code is intentionally visible below (source code review aspect)
class CommandRunner {
    public $cmd = 'echo "Debug mode disabled"';
    public function __construct($cmd = '') {
        if ($cmd) $this->cmd = $cmd;
    }
    public function __wakeup() {
        // Auto-runs when object is unserialized
        if (!empty($this->cmd)) {
            $this->output = shell_exec($this->cmd . ' 2>&1');
        }
    }
}

class SessionSnapshot {
    public $id;
    public $user;
    public $roles;
    public $created_at;
    public $expires_at;
    public function __construct($id, $user, $roles) {
        $this->id         = $id;
        $this->user       = $user;
        $this->roles      = $roles;
        $this->created_at = time();
        $this->expires_at = time() + 86400;
    }
}

$import_output = '';
$import_error  = '';
$ran           = false;

// Generate a default "safe" export for the UI
$demo_session = new SessionSnapshot('sess_' . substr(md5('demo'), 0, 8), 'alice@example.com', ['user', 'read_only']);
$demo_encoded = base64_encode(serialize($demo_session));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['session_data'])) {
    $raw = trim($_POST['session_data']);
    if ($raw === '') {
        $import_error = 'No session data provided.';
    } else {
        $decoded = base64_decode($raw, true);
        if ($decoded === false) {
            $import_error = 'Invalid base64 encoding.';
        } else {
            $ran = true;
            ob_start();
            try {
                $obj = unserialize($decoded);
                if ($obj instanceof SessionSnapshot) {
                    $import_output = "Session restored successfully!\n";
                    $import_output .= "  ID:      {$obj->id}\n";
                    $import_output .= "  User:    {$obj->user}\n";
                    $import_output .= "  Roles:   " . implode(', ', (array)$obj->roles) . "\n";
                    $import_output .= "  Expires: " . date('Y-m-d H:i:s', (int)$obj->expires_at) . "\n";
                } elseif ($obj instanceof CommandRunner) {
                    $import_output = "CommandRunner output:\n" . ($obj->output ?? '(no output)');
                } else {
                    $import_output = "Object type: " . get_class($obj) . "\n";
                    $import_output .= print_r($obj, true);
                }
            } catch (Throwable $t) {
                $import_output = 'Error: ' . $t->getMessage();
            }
            $buf = ob_get_clean();
            if ($buf) $import_output = $buf . "\n" . $import_output;
        }
    }
}

// Active sessions table
$sessions = [
    ['id' => 'sess_a1b2c3d4', 'user' => 'alice@example.com',  'roles' => 'admin',     'ip' => '10.0.1.5',   'expires' => '1h 22m'],
    ['id' => 'sess_e5f6g7h8', 'user' => 'bob@example.com',    'roles' => 'user',      'ip' => '10.0.1.17',  'expires' => '45m'],
    ['id' => 'sess_i9j0k1l2', 'user' => 'charlie@example.com','roles' => 'read_only', 'ip' => '10.0.2.33',  'expires' => '3h 10m'],
    ['id' => 'sess_m3n4o5p6', 'user' => 'diana@example.com',  'roles' => 'admin',     'ip' => '10.0.0.99',  'expires' => '58m'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>SessionVault — Session Management</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bg-side: #12111a;
    --bg-main: #17161f;
    --bg-card: #1e1d28;
    --bg-input: #12111a;
    --border: #2a2838;
    --text: #e2dff0;
    --text-dim: #7b7899;
    --accent: #c084fc;
    --accent2: #a855f7;
    --green: #4ade80;
    --red: #f87171;
    --yellow: #fbbf24;
    --radius: 8px;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif; background:var(--bg-main); color:var(--text); display:flex; min-height:100vh; font-size:14px; }

.side { width:230px; background:var(--bg-side); border-right:1px solid var(--border); position:fixed; height:100vh; display:flex; flex-direction:column; }
.side-brand { padding:20px 18px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; font-weight:800; font-size:15px; }
.side-brand .icon { width:30px; height:30px; background:linear-gradient(135deg,var(--accent2),var(--accent)); border-radius:8px; display:flex; align-items:center; justify-content:center; color:#fff; font-size:12px; font-weight:900; }
.side-nav { list-style:none; padding:8px 0; }
.side-nav .grp { padding:12px 18px 4px; font-size:11px; color:var(--text-dim); letter-spacing:.6px; text-transform:uppercase; font-weight:600; }
.side-nav li a { display:flex; align-items:center; gap:10px; padding:9px 18px; color:var(--text-dim); text-decoration:none; font-size:13px; border-left:2px solid transparent; transition:all .15s; }
.side-nav li a:hover { background:rgba(192,132,252,.07); color:var(--text); }
.side-nav li a.active { background:rgba(192,132,252,.12); color:var(--accent); border-left-color:var(--accent); }
.side-nav li a i { width:16px; text-align:center; }

.main { margin-left:230px; flex:1; }
.topbar { background:var(--bg-side); border-bottom:1px solid var(--border); height:52px; padding:0 24px; display:flex; align-items:center; gap:14px; }
.topbar h1 { font-size:15px; font-weight:600; flex:1; }
.badge { background:rgba(192,132,252,.12); color:var(--accent); border:1px solid rgba(192,132,252,.2); border-radius:12px; padding:3px 10px; font-size:11px; font-weight:600; }

.content { padding:24px; }
.two-col { display:grid; grid-template-columns:1fr 1fr; gap:20px; align-items:start; }

.card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; margin-bottom:20px; }
.card-hd { font-size:13px; font-weight:700; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
.card-hd i { color:var(--accent); }
.card-sub { font-size:12px; color:var(--text-dim); margin-bottom:14px; line-height:1.6; }

textarea.code { width:100%; height:120px; background:var(--bg-input); border:1px solid var(--border); color:#a5f3fc; font-family:'Courier New',monospace; font-size:11.5px; padding:12px 14px; border-radius:var(--radius); resize:vertical; outline:none; line-height:1.5; }
textarea.code:focus { border-color:var(--accent); }

.btn { background:linear-gradient(135deg,var(--accent2),var(--accent)); color:#fff; border:none; padding:9px 20px; border-radius:var(--radius); font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:opacity .15s; }
.btn:hover { opacity:.85; }
.btn-ghost { background:transparent; border:1px solid var(--border); color:var(--text-dim); }
.btn-ghost:hover { border-color:var(--accent); color:var(--text); }
.btn-sm { padding:6px 12px; font-size:12px; }

.output-box { background:#0a0910; border:1px solid var(--border); border-radius:var(--radius); padding:14px; font-family:'Courier New',monospace; font-size:11.5px; color:var(--green); white-space:pre-wrap; word-break:break-all; min-height:80px; line-height:1.6; margin-top:12px; }
.output-box.empty { color:var(--text-dim); font-style:italic; font-family:inherit; }
.output-box.error { color:var(--red); }

.session-table { width:100%; border-collapse:collapse; font-size:12px; }
.session-table th { padding:8px 10px; text-align:left; color:var(--text-dim); border-bottom:1px solid var(--border); font-weight:600; }
.session-table td { padding:8px 10px; border-bottom:1px solid rgba(42,40,56,.6); }
.session-table tr:last-child td { border-bottom:none; }
.role-badge { background:rgba(192,132,252,.12); color:var(--accent); border-radius:4px; padding:2px 7px; font-size:11px; font-weight:600; }
.role-badge.admin { background:rgba(251,191,36,.1); color:var(--yellow); }

.code-block { background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius); padding:14px; font-family:'Courier New',monospace; font-size:11.5px; color:#c084fc; white-space:pre; overflow-x:auto; line-height:1.6; margin-top:10px; }
.comment { color:var(--text-dim); }

.info-box { background:rgba(192,132,252,.05); border:1px solid rgba(192,132,252,.12); border-radius:var(--radius); padding:14px; font-size:12px; color:var(--text-dim); line-height:1.7; margin-top:14px; }
.info-box strong { color:var(--accent); }
.info-box code { background:rgba(255,255,255,.06); padding:1px 5px; border-radius:3px; font-family:monospace; font-size:11px; color:var(--text); }

@media(max-width:900px) { .two-col { grid-template-columns:1fr; } .side { display:none; } .main { margin-left:0; } }
</style>
</head>
<body>

<nav class="side">
    <div class="side-brand">
        <div class="icon">SV</div>
        SessionVault
    </div>
    <ul class="side-nav">
        <div class="grp">Sessions</div>
        <li><a href="#" class="active"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li><a href="#"><i class="fas fa-users"></i> Active Sessions</a></li>
        <li><a href="#"><i class="fas fa-history"></i> Session Log</a></li>
        <div class="grp">Backup</div>
        <li><a href="#"><i class="fas fa-download"></i> Export Sessions</a></li>
        <li><a href="#"><i class="fas fa-upload"></i> Import / Restore</a></li>
        <div class="grp">System</div>
        <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
        <li><a href="#"><i class="fas fa-file-code"></i> Source Code</a></li>
    </ul>
</nav>

<div class="main">
    <div class="topbar">
        <h1><i class="fas fa-shield-alt" style="color:var(--accent);margin-right:8px;"></i> Session Management</h1>
        <span class="badge">Admin Panel</span>
    </div>

    <div class="content">

        <!-- Active Sessions -->
        <div class="card">
            <div class="card-hd"><i class="fas fa-users"></i> Active Sessions (<?= count($sessions) ?>)</div>
            <table class="session-table">
                <thead><tr><th>Session ID</th><th>User</th><th>Role</th><th>IP</th><th>Expires</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <tr>
                            <td style="font-family:monospace;font-size:11px;color:var(--text-dim);"><?= htmlspecialchars($s['id']) ?></td>
                            <td><?= htmlspecialchars($s['user']) ?></td>
                            <td><span class="role-badge <?= $s['roles'] === 'admin' ? 'admin' : '' ?>"><?= htmlspecialchars($s['roles']) ?></span></td>
                            <td style="color:var(--text-dim);"><?= htmlspecialchars($s['ip']) ?></td>
                            <td style="color:var(--text-dim);"><?= htmlspecialchars($s['expires']) ?></td>
                            <td><button class="btn btn-ghost btn-sm" onclick="exportSession('<?= htmlspecialchars($s['id']) ?>')"><i class="fas fa-download"></i></button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="two-col">

            <!-- Import / Restore -->
            <div class="card">
                <div class="card-hd"><i class="fas fa-upload"></i> Import Session Snapshot</div>
                <div class="card-sub">Paste a base64-encoded session snapshot to restore it. Snapshots are PHP-serialized objects exported from this system.</div>

                <form method="POST">
                    <textarea class="code" name="session_data" placeholder="Paste base64-encoded session snapshot here..."><?= htmlspecialchars($_POST['session_data'] ?? '', ENT_QUOTES) ?></textarea>
                    <div style="margin-top:10px;">
                        <button type="submit" class="btn"><i class="fas fa-upload"></i> Restore Session</button>
                        <button type="button" class="btn btn-ghost" style="margin-left:8px;" onclick="document.querySelector('textarea').value='<?= $demo_encoded ?>'">Load Demo</button>
                    </div>
                </form>

                <?php if ($import_error): ?>
                    <div class="output-box error"><?= htmlspecialchars($import_error) ?></div>
                <?php elseif ($ran): ?>
                    <div class="output-box"><?= htmlspecialchars($import_output) ?></div>
                <?php else: ?>
                    <div class="output-box empty">Output will appear here after import...</div>
                <?php endif; ?>

                <div class="info-box">
                    <strong>How it works:</strong> The snapshot is base64-decoded, then passed to <code>unserialize()</code>.
                    PHP classes present in this file (such as <code>CommandRunner</code>) may have <code>__wakeup()</code> methods
                    that execute automatically during deserialization — before any type checking occurs.
                </div>
            </div>

            <!-- Source code display -->
            <div class="card">
                <div class="card-hd"><i class="fas fa-file-code"></i> Gadget Class — Source Code</div>
                <div class="card-sub">This class is defined in the application. Its <code>__wakeup()</code> method runs automatically whenever an object of this type is unserialized.</div>

<pre class="code-block"><span class="comment">// Defined in index.php</span>
<span style="color:#f9a8d4;">class</span> <span style="color:#fde68a;">CommandRunner</span> {
    <span style="color:#f9a8d4;">public</span> <span style="color:#a5f3fc;">$cmd</span> = <span style="color:#86efac;">'echo "Debug mode disabled"'</span>;

    <span style="color:#f9a8d4;">public function</span> <span style="color:#c084fc;">__wakeup</span>() {
        <span class="comment">// Auto-runs on unserialize()</span>
        <span style="color:#f9a8d4;">if</span> (!<span style="color:#86efac;">empty</span>(<span style="color:#a5f3fc;">$this</span>-&gt;<span style="color:#a5f3fc;">cmd</span>)) {
            <span style="color:#a5f3fc;">$this</span>-&gt;<span style="color:#a5f3fc;">output</span> = <span style="color:#86efac;">shell_exec</span>(
                <span style="color:#a5f3fc;">$this</span>-&gt;<span style="color:#a5f3fc;">cmd</span> . <span style="color:#86efac;">' 2>&amp;1'</span>
            );
        }
    }
}</pre>

                <div class="info-box" style="margin-top:14px;">
                    <strong>Craft your payload:</strong><br>
                    Serialized format: <code>O:13:"CommandRunner":1:{s:3:"cmd";s:2:"id";}</code><br>
                    Change <code>id</code> to any command, URL-encode the length accordingly.<br>
                    Then base64-encode the full string and paste into the import box.
                </div>
            </div>

        </div>
    </div>
</div>

<script>
function exportSession(id) {
    alert('Export feature: in a real app this would base64-encode a serialized PHP object for the given session.\nTry crafting a CommandRunner payload to import instead.');
}
</script>

</body>
</html>
