<?php
// Lab: RCE via File Upload Extension Blacklist Bypass
// Vulnerability: Blacklist blocks .php* but misses .phar, .phtml, .php7, .shtml
// Goal: Upload a .phar or .phtml webshell and execute commands

$upload_error   = '';
$upload_success = '';
$apply_error    = '';
$apply_success  = '';

$uploads_dir = __DIR__ . '/uploads/';
if (!is_dir($uploads_dir)) {
    mkdir($uploads_dir, 0755, true);
}

// Application form submit (no file — just stores applicant info)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'apply') {
    if (empty($_POST['name']) || empty($_POST['email']) || empty($_POST['position'])) {
        $apply_error = 'Please fill in all required fields.';
    } else {
        $apply_success = 'Application submitted! We will review your profile shortly.';
    }
}

// File upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
    $file    = $_FILES['resume'];
    $origname = basename($file['name']);
    $ext     = strtolower(pathinfo($origname, PATHINFO_EXTENSION));

    // Blacklist — intentionally incomplete
    $blocked = ['php', 'php3', 'php4', 'php5', 'php6', 'pht', 'exe', 'sh', 'bat', 'cmd', 'py', 'rb', 'pl'];

    if (in_array($ext, $blocked)) {
        $upload_error = "File type '.$ext' is not permitted. Please upload a PDF, DOC, DOCX, or image file.";
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $upload_error = 'File exceeds the 10MB size limit.';
    } else {
        $dest = $uploads_dir . $origname;
        if (move_uploaded_file($file['tmp_name'], $dest)) {
            $upload_success = "Resume uploaded successfully: <a href='uploads/" . htmlspecialchars($origname, ENT_QUOTES) . "' style='color:#34d399;'>" . htmlspecialchars($origname, ENT_QUOTES) . "</a>";
        } else {
            $upload_error = 'Upload failed. Please try again.';
        }
    }
}

$positions = ['Senior Backend Engineer', 'Frontend Developer', 'DevOps Engineer', 'Security Engineer', 'Product Manager', 'Data Scientist'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TalentBridge — Careers Portal</title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<style>
:root {
    --bg: #f8fafc;
    --bg-card: #ffffff;
    --border: #e2e8f0;
    --text: #1e293b;
    --text-dim: #64748b;
    --accent: #0ea5e9;
    --accent-dark: #0284c7;
    --green: #059669;
    --red: #dc2626;
    --radius: 10px;
}
* { margin:0; padding:0; box-sizing:border-box; }
body { font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif; background:var(--bg); color:var(--text); font-size:14px; }

.header { background:#fff; border-bottom:1px solid var(--border); padding:0 32px; height:60px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:10; box-shadow:0 1px 3px rgba(0,0,0,.04); }
.header-brand { display:flex; align-items:center; gap:10px; font-weight:800; font-size:18px; color:var(--accent-dark); }
.header-brand .icon { width:34px; height:34px; background:linear-gradient(135deg,#0ea5e9,#38bdf8); border-radius:9px; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:900; font-size:14px; }
.header-nav a { color:var(--text-dim); text-decoration:none; font-size:13px; font-weight:500; margin-left:24px; }
.header-nav a:hover { color:var(--accent); }

.hero { background:linear-gradient(135deg,#0284c7,#0ea5e9); color:#fff; padding:48px 32px; text-align:center; }
.hero h1 { font-size:30px; font-weight:800; margin-bottom:10px; }
.hero p { font-size:15px; opacity:.85; }

.container { max-width:900px; margin:0 auto; padding:32px 20px; }
.two-col { display:grid; grid-template-columns:1fr 1.3fr; gap:24px; align-items:start; }

.card { background:var(--bg-card); border:1px solid var(--border); border-radius:var(--radius); padding:24px; }
.card-title { font-size:16px; font-weight:700; margin-bottom:6px; display:flex; align-items:center; gap:8px; }
.card-title i { color:var(--accent); }
.card-sub { font-size:13px; color:var(--text-dim); margin-bottom:20px; }

.form-group { margin-bottom:14px; }
.form-group label { display:block; font-size:12px; font-weight:600; color:var(--text-dim); margin-bottom:5px; letter-spacing:.3px; text-transform:uppercase; }
.form-group input, .form-group select { width:100%; padding:9px 12px; border:1px solid var(--border); border-radius:7px; font-size:13px; color:var(--text); background:#fff; outline:none; font-family:inherit; }
.form-group input:focus, .form-group select:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(14,165,233,.1); }

.upload-zone { border:2px dashed var(--border); border-radius:8px; padding:20px; text-align:center; cursor:pointer; transition:border-color .2s; }
.upload-zone:hover { border-color:var(--accent); }
.upload-zone i { font-size:28px; color:var(--accent); margin-bottom:8px; }
.upload-zone p { font-size:13px; color:var(--text-dim); }
.upload-zone .allowed { font-size:11px; color:var(--text-dim); margin-top:6px; }
input[type=file] { display:none; }

.btn { background:var(--accent); color:#fff; border:none; padding:10px 22px; border-radius:7px; font-weight:600; font-size:13px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; transition:background .15s; width:100%; justify-content:center; margin-top:8px; }
.btn:hover { background:var(--accent-dark); }

.msg { padding:10px 14px; border-radius:7px; font-size:13px; margin-bottom:14px; display:flex; align-items:flex-start; gap:8px; }
.msg-error { background:#fef2f2; border:1px solid #fecaca; color:var(--red); }
.msg-success { background:#f0fdf4; border:1px solid #bbf7d0; color:var(--green); }
.msg i { margin-top:1px; flex-shrink:0; }

.job-card { border:1px solid var(--border); border-radius:8px; padding:16px; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between; transition:border-color .15s; }
.job-card:hover { border-color:var(--accent); }
.job-dept { font-size:11px; font-weight:600; color:var(--accent); text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
.job-title { font-weight:600; font-size:14px; }
.job-meta { font-size:12px; color:var(--text-dim); margin-top:3px; }
.btn-outline { background:transparent; border:1px solid var(--border); color:var(--text-dim); padding:7px 14px; border-radius:6px; font-size:12px; cursor:pointer; white-space:nowrap; width:auto; margin-top:0; transition:border-color .15s; }
.btn-outline:hover { border-color:var(--accent); color:var(--accent); }

.note-box { background:#f0f9ff; border:1px solid #bae6fd; border-radius:7px; padding:12px 14px; font-size:12px; color:#0369a1; margin-top:12px; line-height:1.6; }
.note-box strong { color:var(--accent-dark); }
.note-box code { background:rgba(14,165,233,.1); padding:1px 5px; border-radius:3px; font-family:monospace; font-size:11px; }

@media(max-width:700px) { .two-col { grid-template-columns:1fr; } }
</style>
</head>
<body>

<div class="header">
    <div class="header-brand">
        <div class="icon">T</div>
        TalentBridge
    </div>
    <nav class="header-nav">
        <a href="#">Home</a>
        <a href="#">Jobs</a>
        <a href="#">About</a>
        <a href="#">Contact</a>
    </nav>
</div>

<div class="hero">
    <h1>Find Your Next Opportunity</h1>
    <p>Join 500+ companies hiring on TalentBridge. Upload your resume to apply instantly.</p>
</div>

<div class="container">
    <div class="two-col">

        <!-- Application Form -->
        <div class="card">
            <div class="card-title"><i class="fas fa-paper-plane"></i> Quick Apply</div>
            <div class="card-sub">Fill in your details and upload your CV to apply.</div>

            <?php if ($apply_error): ?>
                <div class="msg msg-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($apply_error) ?></div>
            <?php endif; ?>
            <?php if ($apply_success): ?>
                <div class="msg msg-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($apply_success) ?></div>
            <?php endif; ?>
            <?php if ($upload_error): ?>
                <div class="msg msg-error"><i class="fas fa-ban"></i> <?= htmlspecialchars($upload_error) ?></div>
            <?php endif; ?>
            <?php if ($upload_success): ?>
                <div class="msg msg-success"><i class="fas fa-check-circle"></i> <?= $upload_success ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="apply">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" name="name" placeholder="Jane Doe" value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES) ?>">
                </div>
                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email" name="email" placeholder="jane@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>">
                </div>
                <div class="form-group">
                    <label>Position *</label>
                    <select name="position">
                        <option value="">Select a position...</option>
                        <?php foreach ($positions as $p): ?>
                            <option value="<?= htmlspecialchars($p, ENT_QUOTES) ?>"><?= htmlspecialchars($p) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-top:16px;">
                    <label>Resume / CV</label>
                    <label for="resume-upload" class="upload-zone" id="drop-zone">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p id="file-label">Click to upload or drag and drop</p>
                        <div class="allowed">Accepted: PDF, DOC, DOCX — Max 10MB</div>
                    </label>
                    <input type="file" id="resume-upload" name="resume">
                </div>

                <button type="submit" class="btn"><i class="fas fa-paper-plane"></i> Submit Application</button>

                <div class="note-box" style="margin-top:14px;">
                    <strong>File upload policy:</strong> We block <code>.php</code>, <code>.exe</code>, <code>.sh</code> and other executable types.
                    Your resume should be a standard document format. The uploaded file is accessible at <code>uploads/&lt;filename&gt;</code>.
                </div>
            </form>
        </div>

        <!-- Job Listings -->
        <div>
            <div class="card">
                <div class="card-title"><i class="fas fa-briefcase"></i> Open Positions</div>
                <div class="card-sub">We're hiring across all departments.</div>

                <div class="job-card">
                    <div>
                        <div class="job-dept">Engineering</div>
                        <div class="job-title">Senior Backend Engineer</div>
                        <div class="job-meta">Remote · Full-time · $130k–$160k</div>
                    </div>
                    <button class="btn-outline">View</button>
                </div>
                <div class="job-card">
                    <div>
                        <div class="job-dept">Security</div>
                        <div class="job-title">Security Engineer</div>
                        <div class="job-meta">Remote · Full-time · $120k–$150k</div>
                    </div>
                    <button class="btn-outline">View</button>
                </div>
                <div class="job-card">
                    <div>
                        <div class="job-dept">Engineering</div>
                        <div class="job-title">DevOps Engineer</div>
                        <div class="job-meta">Hybrid · Full-time · $110k–$140k</div>
                    </div>
                    <button class="btn-outline">View</button>
                </div>
                <div class="job-card">
                    <div>
                        <div class="job-dept">Product</div>
                        <div class="job-title">Product Manager</div>
                        <div class="job-meta">On-site · Full-time · $100k–$130k</div>
                    </div>
                    <button class="btn-outline">View</button>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const fileInput = document.getElementById('resume-upload');
const fileLabel = document.getElementById('file-label');
fileInput.addEventListener('change', () => {
    fileLabel.textContent = fileInput.files[0] ? fileInput.files[0].name : 'Click to upload or drag and drop';
});
</script>

</body>
</html>
