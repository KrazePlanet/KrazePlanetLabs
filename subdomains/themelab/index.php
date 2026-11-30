<?php
// Lab: RCE via PHP eval() in CMS Theme Editor
// Vulnerability: User-supplied PHP code is passed directly to eval()
// Goal: Inject PHP code that executes system commands

$eval_output = '';
$eval_error  = '';
$ran         = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['php_code'])) {
    $code = $_POST['php_code'];
    $ran  = true;
    ob_start();
    try {
        eval($code);
    } catch (Throwable $t) {
        echo 'Error: ' . $t->getMessage();
    }
    $eval_output = ob_get_clean();
    if ($eval_output === '' || $eval_output === false) {
        $eval_output = '(no output)';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ThemeForge CMS — Design Studio</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bg-side: #111318;
    --bg-main: #15171e;
    --bg-card: #1c1f29;
    --bg-input: #111318;
    --border: #282c3a;
    --text: #e2e4f0;
    --text-dim: #7a8099;
    --accent: #a78bfa;
    --accent2: #7c3aed;
    --green: #34d399;
    --red: #f87171;
    --radius: 8px;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background:var(--bg-main); color:var(--text); display:flex; min-height:100vh; font-size:14px; }

.side { width:230px; background:var(--bg-side); border-right:1px solid var(--border); display:flex; flex-direction:column; position:fixed; height:100vh; overflow-y:auto; }
.side-logo { padding:18px 18px 16px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:10px; }
.logo-mark { width:32px; height:32px; border-radius:8px; background:linear-gradient(135deg,#7c3aed,#a78bfa); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:900; font-size:14px; }
.logo-name { font-weight:700; font-size:15px; }
.logo-name span { color:var(--accent); }
.side-nav { list-style:none; padding:8px 0; }
.side-nav .section { padding:12px 18px 4px; font-size:11px; font-weight:700; color:var(--text-dim); letter-spacing:.7px; text-transform:uppercase; }
.side-nav li a { display:flex; align-items:center; gap:10px; padding:9px 18px; color:var(--text-dim); text-decoration:none; font-size:13px; transition:all .15s; border-left:2px solid transparent; }
.side-nav li a:hover { background:rgba(167,139,250,.07); color:var(--text); }
.side-nav li a.active { background:rgba(167,139,250,.12); color:var(--accent); border-left-color:var(--accent); }
.side-nav li a i { width:16px; text-align:center; }

.main { margin-left:230px; flex:1; }
.topbar { background:var(--bg-side); border-bottom:1px solid var(--border); padding:0 24px; height:52px; display:flex; align-items:center; gap:14px; }
.topbar h1 { font-size:15px; font-weight:600; flex:1; }
.badge { background:rgba(167,139,250,.15); color:var(--accent); border:1px solid rgba(167,139,250,.2); border-radius:12px; padding:3px 10px; font-size:11px; font-weight:600; }

.content { padding:24px; }

.two-col { display:grid; grid-template-columns:1fr 1fr; gap:20px; align-items:start; }
.card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; }
.card-hd { font-size:13px; font-weight:700; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
.card-hd i { color:var(--accent); }
.card-sub { font-size:12px; color:var(--text-dim); margin-bottom:14px; line-height:1.6; }

textarea.code-editor {
    width:100%; height:220px; background:var(--bg-input); border:1px solid var(--border);
    color:#a5f3fc; font-family:'Courier New',Courier,monospace; font-size:12.5px;
    padding:12px 14px; border-radius:var(--radius); resize:vertical; outline:none;
    line-height:1.6; tab-size:4;
}
textarea.code-editor:focus { border-color:var(--accent); }

.btn { background:linear-gradient(135deg,var(--accent2),var(--accent)); color:#fff; border:none; padding:9px 20px; border-radius:var(--radius); font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:opacity .15s; }
.btn:hover { opacity:.85; }

.output-wrap { margin-top:14px; }
.output-label { font-size:11px; font-weight:600; color:var(--text-dim); text-transform:uppercase; letter-spacing:.5px; margin-bottom:6px; }
.output-box { background:#010409; border:1px solid var(--border); border-radius:var(--radius); padding:14px 16px; font-family:'Courier New',monospace; font-size:12px; color:var(--green); white-space:pre-wrap; word-break:break-all; min-height:100px; line-height:1.6; }
.output-box.empty { color:var(--text-dim); font-style:italic; font-family:inherit; }

.info-box { background:rgba(167,139,250,.05); border:1px solid rgba(167,139,250,.12); border-radius:var(--radius); padding:14px; font-size:12px; color:var(--text-dim); line-height:1.7; margin-top:14px; }
.info-box strong { color:var(--accent); }
.info-box code { background:rgba(255,255,255,.06); padding:1px 5px; border-radius:3px; font-family:monospace; font-size:11px; color:var(--text); }

.snippet-row { display:flex; align-items:center; justify-content:space-between; padding:10px 0; border-bottom:1px solid var(--border); font-size:13px; }
.snippet-row:last-child { border-bottom:none; }
.snippet-name { font-weight:600; }
.snippet-desc { font-size:12px; color:var(--text-dim); margin-top:2px; }
.btn-sm { padding:5px 12px; font-size:12px; }

@media(max-width:900px) { .two-col { grid-template-columns:1fr; } .side { display:none; } .main { margin-left:0; } }
</style>
</head>
<body>

<nav class="side">
    <div class="side-logo">
        <div class="logo-mark">T</div>
        <div class="logo-name">Theme<span>Forge</span></div>
    </div>
    <ul class="side-nav">
        <div class="section">Site</div>
        <li><a href="#"><i class="fas fa-th-large"></i> Dashboard</a></li>
        <li><a href="#"><i class="fas fa-file-alt"></i> Pages</a></li>
        <li><a href="#"><i class="fas fa-blog"></i> Posts</a></li>
        <li><a href="#"><i class="fas fa-images"></i> Media</a></li>
        <div class="section">Design</div>
        <li><a href="#" class="active"><i class="fas fa-paint-brush"></i> Theme Editor</a></li>
        <li><a href="#"><i class="fas fa-puzzle-piece"></i> Widgets</a></li>
        <li><a href="#"><i class="fas fa-palette"></i> Customizer</a></li>
        <div class="section">System</div>
        <li><a href="#"><i class="fas fa-plug"></i> Plugins</a></li>
        <li><a href="#"><i class="fas fa-users"></i> Users</a></li>
        <li><a href="#"><i class="fas fa-cog"></i> Settings</a></li>
    </ul>
</nav>

<div class="main">
    <div class="topbar">
        <h1><i class="fas fa-code" style="color:var(--accent);margin-right:8px;"></i> Theme Editor — Custom PHP Snippets</h1>
        <span class="badge"><i class="fas fa-shield-alt"></i> Admin</span>
    </div>

    <div class="content">

        <div class="two-col">
            <!-- Editor -->
            <div>
                <div class="card">
                    <div class="card-hd"><i class="fas fa-code"></i> PHP Snippet Editor</div>
                    <div class="card-sub">
                        Write a PHP snippet to inject into your site's <code>&lt;head&gt;</code> or footer.
                        Code runs server-side on every page load. Use <code>echo</code> or <code>print</code> to output content.
                    </div>
                    <form method="POST">
                        <textarea class="code-editor" name="php_code" spellcheck="false" autocomplete="off"><?= htmlspecialchars($_POST['php_code'] ?? "// Example: output the server date\necho date('Y-m-d H:i:s');", ENT_QUOTES) ?></textarea>
                        <div style="margin-top:12px;display:flex;align-items:center;gap:10px;">
                            <button type="submit" class="btn"><i class="fas fa-play"></i> Run &amp; Preview</button>
                            <span style="font-size:12px;color:var(--text-dim);">Changes apply instantly</span>
                        </div>
                    </form>

                    <?php if ($ran): ?>
                        <div class="output-wrap">
                            <div class="output-label">Output</div>
                            <div class="output-box"><?= htmlspecialchars($eval_output) ?></div>
                        </div>
                    <?php else: ?>
                        <div class="output-wrap">
                            <div class="output-label">Output</div>
                            <div class="output-box empty">Run your snippet to see output here...</div>
                        </div>
                    <?php endif; ?>

                    <div class="info-box">
                        <strong>Tip:</strong> PHP snippets run via <code>eval()</code> and have full access to the server environment.
                        You can call any PHP function: <code>phpinfo()</code>, <code>shell_exec()</code>, <code>system()</code>, <code>file_get_contents()</code>, etc.
                        This is a powerful feature — treat it as server-side code execution.
                    </div>
                </div>
            </div>

            <!-- Snippet Library -->
            <div>
                <div class="card">
                    <div class="card-hd"><i class="fas fa-book"></i> Snippet Library</div>
                    <div class="snippet-row">
                        <div>
                            <div class="snippet-name">Google Analytics</div>
                            <div class="snippet-desc">Inject GA tracking code into head</div>
                        </div>
                        <button class="btn btn-sm" onclick="document.querySelector('textarea').value=&quot;echo '&lt;script async src=\'https://www.googletagmanager.com/gtag/js\'&gt;&lt;/script&gt;';&quot;">Load</button>
                    </div>
                    <div class="snippet-row">
                        <div>
                            <div class="snippet-name">Server Info</div>
                            <div class="snippet-desc">Display PHP and server version</div>
                        </div>
                        <button class="btn btn-sm" onclick="document.querySelector('textarea').value=&quot;echo 'PHP: ' . PHP_VERSION . '\nServer: ' . php_uname();&quot;">Load</button>
                    </div>
                    <div class="snippet-row">
                        <div>
                            <div class="snippet-name">Cache Buster</div>
                            <div class="snippet-desc">Output a versioned timestamp</div>
                        </div>
                        <button class="btn btn-sm" onclick="document.querySelector('textarea').value=&quot;echo 'v=' . filemtime(__FILE__);&quot;">Load</button>
                    </div>
                    <div class="snippet-row">
                        <div>
                            <div class="snippet-name">Maintenance Mode</div>
                            <div class="snippet-desc">Redirect non-admin visitors</div>
                        </div>
                        <button class="btn btn-sm" onclick="document.querySelector('textarea').value=&quot;// if (!is_admin()) header('Location: /maintenance.html');&quot;">Load</button>
                    </div>
                </div>

                <div class="card" style="margin-top:16px;">
                    <div class="card-hd"><i class="fas fa-history"></i> Active Snippets</div>
                    <div class="snippet-row">
                        <div><div class="snippet-name">SEO Meta Tags</div><div class="snippet-desc">Head injection — enabled</div></div>
                        <span style="color:var(--green);font-size:12px;">● Active</span>
                    </div>
                    <div class="snippet-row">
                        <div><div class="snippet-name">Cookie Notice</div><div class="snippet-desc">Footer injection — enabled</div></div>
                        <span style="color:var(--green);font-size:12px;">● Active</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

</body>
</html>
