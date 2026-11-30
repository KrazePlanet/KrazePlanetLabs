<?php
// FastConnect Customer Portal — simple PHP landing page.
// The vulnerability is in the nginx ↔ php-fpm FastCGI wiring, not in this file.
header('X-Powered-By: PHP/' . PHP_VERSION);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FastConnect — Customer Portal</title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;background:#f8fafc;color:#1e293b;min-height:100vh;display:flex;align-items:center;justify-content:center}
.wrap{text-align:center;padding:40px 24px}
.icon{font-size:56px;margin-bottom:20px}
h1{font-size:28px;font-weight:800;margin-bottom:8px}
p{font-size:15px;color:#64748b;margin-bottom:28px;max-width:420px}
.meta{background:#f1f5f9;border:1px solid #e2e8f0;border-radius:8px;padding:14px 20px;font-size:12px;color:#64748b;text-align:left;display:inline-block}
.meta code{font-family:monospace;color:#0f172a}
.badge{display:inline-block;background:#ecfdf5;border:1px solid #bbf7d0;color:#059669;border-radius:20px;padding:4px 12px;font-size:12px;font-weight:600;margin-bottom:24px}
</style>
</head>
<body>
<div class="wrap">
  <div class="icon">⚡</div>
  <div class="badge">System Online</div>
  <h1>FastConnect Portal</h1>
  <p>High-performance connectivity management system. This node is accepting customer requests.</p>
  <div class="meta">
    <div>Server: <code>nginx/1.14 + PHP-FPM <?= PHP_VERSION ?></code></div>
    <div>Path: <code><?= htmlspecialchars($_SERVER['SCRIPT_FILENAME']) ?></code></div>
    <div>Path Info: <code><?= htmlspecialchars($_SERVER['PATH_INFO'] ?? '(none)') ?></code></div>
  </div>
</div>
</body>
</html>
