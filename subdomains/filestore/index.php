<?php
// Lab: RCE via File Upload + .htaccess Override
// Vulnerability: File manager allows uploading .htaccess
// Attack: Upload .htaccess with "AddType application/x-httpd-php .jpg",
//         then upload a .jpg containing PHP code → Apache executes it as PHP
//
// Works because: AllowOverride All in the lab's Apache config

$error   = '';
$success = '';

$uploads_dir  = __DIR__ . '/uploads/';
$uploads_url  = 'uploads/';

if (!is_dir($uploads_dir)) {
    mkdir($uploads_dir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
    $file     = $_FILES['file'];
    $origname = basename($file['name']);
    $ext      = strtolower(pathinfo($origname, PATHINFO_EXTENSION));

    // Blacklist: blocks executable scripts — but NOT .htaccess (no extension)
    $blocked = ['php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'phar', 'asp', 'aspx', 'cgi', 'pl', 'py', 'rb', 'sh', 'exe', 'bat'];

    if (in_array($ext, $blocked)) {
        $error = "File type '.$ext' is not allowed.";
    } elseif ($file['size'] > 20 * 1024 * 1024) {
        $error = 'File too large (max 20MB).';
    } elseif (!preg_match('/^[a-zA-Z0-9._\-]+$/', $origname)) {
        $error = 'Invalid filename characters.';
    } else {
        $dest = $uploads_dir . $origname;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $success = "Uploaded: <a href='" . htmlspecialchars($uploads_url . $origname, ENT_QUOTES) . "' target='_blank' style='color:#34d399;'>" . htmlspecialchars($origname, ENT_QUOTES) . "</a>";
        } else {
            $error = 'Upload failed. Check permissions.';
        }
    }
}

// Delete file
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    $del = basename($_POST['delete']);
    $path = $uploads_dir . $del;
    if (file_exists($path) && is_file($path)) {
        unlink($path);
        $success = "Deleted: $del";
    }
}

// List uploads
$files = [];
foreach (glob($uploads_dir . '*') as $f) {
    $files[] = [
        'name' => basename($f),
        'size' => filesize($f),
        'mtime' => filemtime($f),
        'ext'  => strtolower(pathinfo($f, PATHINFO_EXTENSION)),
    ];
}
usort($files, fn($a, $b) => $b['mtime'] - $a['mtime']);

function fmt_size($b) {
    if ($b < 1024) return $b . ' B';
    if ($b < 1024*1024) return round($b/1024,1) . ' KB';
    return round($b/1024/1024,2) . ' MB';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CloudDrive — File Manager</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bg: #f1f5f9;
    --bg-card: #fff;
    --border: #e2e8f0;
    --text: #1e293b;
    --text-dim: #64748b;
    --accent: #6366f1;
    --accent-dark: #4f46e5;
    --green: #059669;
    --red: #dc2626;
    --yellow: #d97706;
    --radius: 8px;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif; background:var(--bg); color:var(--text); font-size:14px; }

.header { background:#fff; border-bottom:1px solid var(--border); padding:0 24px; height:58px; display:flex; align-items:center; justify-content:space-between; box-shadow:0 1px 2px rgba(0,0,0,.04); }
.brand { display:flex; align-items:center; gap:10px; font-weight:800; font-size:17px; color:var(--accent-dark); }
.brand .mark { width:33px; height:33px; background:linear-gradient(135deg,var(--accent-dark),var(--accent)); border-radius:9px; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:900; font-size:14px; }
.header-right { display:flex; align-items:center; gap:14px; font-size:13px; color:var(--text-dim); }
.avatar { width:30px; height:30px; border-radius:50%; background:linear-gradient(135deg,var(--accent),#8b5cf6); display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:12px; }

.layout { display:flex; min-height:calc(100vh - 58px); }
.sidebar { width:200px; background:#fff; border-right:1px solid var(--border); padding:12px 0; flex-shrink:0; }
.sidebar .section { padding:8px 16px 4px; font-size:11px; font-weight:700; color:var(--text-dim); letter-spacing:.5px; text-transform:uppercase; }
.sidebar a { display:flex; align-items:center; gap:9px; padding:8px 16px; color:var(--text-dim); text-decoration:none; font-size:13px; border-left:2px solid transparent; transition:all .15s; }
.sidebar a:hover { background:#f8fafc; color:var(--text); }
.sidebar a.active { background:#eef2ff; color:var(--accent-dark); border-left-color:var(--accent); font-weight:600; }
.sidebar a i { width:16px; text-align:center; }

.main { flex:1; padding:24px; overflow:auto; }

.toolbar { display:flex; align-items:center; gap:10px; margin-bottom:20px; }
.toolbar h2 { font-size:16px; font-weight:700; flex:1; }
.btn { background:var(--accent); color:#fff; border:none; padding:8px 18px; border-radius:var(--radius); font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:7px; transition:background .15s; }
.btn:hover { background:var(--accent-dark); }
.btn-ghost { background:transparent; border:1px solid var(--border); color:var(--text-dim); }
.btn-ghost:hover { border-color:var(--accent); color:var(--accent); background:#eef2ff; }
.btn-sm { padding:5px 10px; font-size:12px; }
.btn-danger { background:#fef2f2; color:var(--red); border:1px solid #fecaca; }
.btn-danger:hover { background:#fee2e2; }

.card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:20px; margin-bottom:20px; }
.card-title { font-size:14px; font-weight:700; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
.card-title i { color:var(--accent); }

.upload-area { border:2px dashed var(--border); border-radius:var(--radius); padding:28px; text-align:center; cursor:pointer; transition:border-color .2s; }
.upload-area:hover { border-color:var(--accent); background:#fafbff; }
.upload-area i { font-size:32px; color:var(--accent); margin-bottom:8px; }
.upload-area p { font-size:13px; color:var(--text-dim); }
.upload-area .types { font-size:11px; color:var(--text-dim); margin-top:4px; }
input[type=file] { display:none; }
.btn-upload { margin-top:12px; width:100%; justify-content:center; }

.msg { padding:10px 14px; border-radius:var(--radius); font-size:13px; margin-bottom:14px; display:flex; align-items:flex-start; gap:8px; }
.msg-error { background:#fef2f2; border:1px solid #fecaca; color:var(--red); }
.msg-success { background:#f0fdf4; border:1px solid #bbf7d0; color:var(--green); }

.file-table { width:100%; border-collapse:collapse; font-size:13px; }
.file-table th { padding:9px 12px; text-align:left; color:var(--text-dim); font-weight:600; border-bottom:1px solid var(--border); font-size:12px; letter-spacing:.3px; }
.file-table td { padding:9px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
.file-table tr:hover td { background:#fafbff; }
.file-icon { color:var(--accent); width:28px; height:28px; display:inline-flex; align-items:center; justify-content:center; border-radius:6px; background:#eef2ff; font-size:13px; }
.file-name { font-weight:500; }
.file-name a { color:var(--text); text-decoration:none; }
.file-name a:hover { color:var(--accent); text-decoration:underline; }

.note { background:#fffbeb; border:1px solid #fde68a; border-radius:var(--radius); padding:12px 14px; font-size:12px; color:#92400e; margin-top:14px; line-height:1.7; }
.note strong { color:#b45309; }
.note code { background:#fef3c7; padding:1px 5px; border-radius:3px; font-family:monospace; font-size:11px; }

@media(max-width:700px) { .sidebar { display:none; } }
</style>
</head>
<body>

<div class="header">
    <div class="brand"><div class="mark">C</div> CloudDrive</div>
    <div class="header-right">
        <span><i class="fas fa-hdd"></i> 2.4 GB / 10 GB</span>
        <div class="avatar">JD</div>
    </div>
</div>

<div class="layout">
    <nav class="sidebar">
        <div class="section">Storage</div>
        <a href="#" class="active"><i class="fas fa-folder"></i> My Files</a>
        <a href="#"><i class="fas fa-share-alt"></i> Shared</a>
        <a href="#"><i class="fas fa-star"></i> Starred</a>
        <a href="#"><i class="fas fa-trash"></i> Trash</a>
        <div class="section">Quick Access</div>
        <a href="#"><i class="fas fa-image"></i> Images</a>
        <a href="#"><i class="fas fa-film"></i> Videos</a>
        <a href="#"><i class="fas fa-file-pdf"></i> Documents</a>
    </nav>

    <div class="main">
        <div class="toolbar">
            <h2><i class="fas fa-folder-open" style="color:var(--accent);margin-right:8px;"></i> uploads/</h2>
        </div>

        <?php if ($error): ?>
            <div class="msg msg-error"><i class="fas fa-ban"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="msg msg-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>

        <!-- Upload -->
        <div class="card">
            <div class="card-title"><i class="fas fa-cloud-upload-alt"></i> Upload Files</div>
            <form method="POST" enctype="multipart/form-data">
                <label for="file-input" class="upload-area" id="drop-zone">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p id="file-label">Click to browse, or drag &amp; drop</p>
                    <div class="types">Any file type · Max 20MB per file</div>
                </label>
                <input type="file" id="file-input" name="file" required>
                <button type="submit" class="btn btn-upload"><i class="fas fa-upload"></i> Upload</button>
            </form>
            <div class="note">
                <strong>Security policy:</strong> Executable scripts (<code>.php</code>, <code>.py</code>, <code>.sh</code>, etc.) are blocked.
                All other file types — images, documents, archives, config files — are permitted.
                Uploaded files are served directly from <code>uploads/</code>.
            </div>
        </div>

        <!-- File list -->
        <div class="card">
            <div class="card-title"><i class="fas fa-list"></i> Files (<?= count($files) ?>)</div>
            <?php if (empty($files)): ?>
                <p style="color:var(--text-dim);font-size:13px;">No files uploaded yet.</p>
            <?php else: ?>
                <table class="file-table">
                    <thead><tr><th>Name</th><th>Size</th><th>Modified</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($files as $f): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <span class="file-icon"><i class="fas fa-file"></i></span>
                                        <div class="file-name">
                                            <a href="<?= htmlspecialchars($uploads_url . $f['name'], ENT_QUOTES) ?>" target="_blank"><?= htmlspecialchars($f['name']) ?></a>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--text-dim);"><?= fmt_size($f['size']) ?></td>
                                <td style="color:var(--text-dim);"><?= date('d M Y H:i', $f['mtime']) ?></td>
                                <td>
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="delete" value="<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>">
                                        <button class="btn btn-danger btn-sm" onclick="return confirm('Delete <?= htmlspecialchars(addslashes($f['name'])) ?>?')"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const fileInput = document.getElementById('file-input');
const fileLabel = document.getElementById('file-label');
fileInput.addEventListener('change', () => {
    fileLabel.textContent = fileInput.files[0] ? fileInput.files[0].name : 'Click to browse, or drag & drop';
});
</script>

</body>
</html>
