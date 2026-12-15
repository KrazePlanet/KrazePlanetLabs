(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('sh_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }
  function fmtBytes(b) { if (b < 1024) return b + ' B'; if (b < 1048576) return (b/1024).toFixed(1) + ' KB'; return (b/1048576).toFixed(2) + ' MB'; }
  function fileIcon(mime) {
    if (!mime) return '📄';
    if (mime.startsWith('image/')) return '🖼️';
    if (mime.includes('pdf')) return '📋';
    if (mime.includes('csv') || mime.includes('spreadsheet')) return '📊';
    if (mime.startsWith('text/')) return '📝';
    if (mime.includes('zip') || mime.includes('tar') || mime.includes('gzip')) return '📦';
    return '📄';
  }

  function nav(active) {
    var right = token
      ? '<a href="/files">Files</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128230;</i> Storehaus</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('sh_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to your vault.' : 'Create a Storehaus vault.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Already have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('sh_token', token); go('/files');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Your cloud vault.<br>Files, safe and simple.</h1>' +
      '<p>Store documents, images and archives. 5 MB per file. 5 MB total storage per account.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Create vault</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Any file type</h3><p>Upload PDFs, images, CSVs, text files and more. Up to 5 MB per file.</p></div>' +
      '<div class="card"><h3>5 MB quota</h3><p>Each account gets 5 MB of free storage. Upgrade for more space.</p></div>' +
      '<div class="card"><h3>Instant access</h3><p>Files are stored securely and available via API or the web vault.</p></div>' +
      '</div></div>';
  }

  function renderFiles() {
    if (!token) return go('/login');
    nav('/files');
    el('main').innerHTML = '<div class="wrap">' +
      '<div id="storage-bar-wrap"></div>' +
      '<div class="row" style="justify-content:space-between;margin:16px 0 12px"><h2 style="margin:0">Your Files</h2><button class="btn sm" id="upload-btn">+ Upload</button></div>' +
      '<div id="file-list"><p class="muted">Loading...</p></div>' +
      '<div id="upload-panel" style="display:none" class="card">' +
      '<h3 style="margin:0 0 12px">Upload a file</h3>' +
      '<label>File name<input id="up-name" placeholder="report.pdf"></label>' +
      '<label>Content<textarea id="up-content" placeholder="Paste file content here…" style="min-height:120px"></textarea></label>' +
      '<label>MIME type<input id="up-mime" placeholder="text/plain"></label>' +
      '<div class="err" id="up-err"></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="up-save">Upload</button><button class="btn ghost" id="up-cancel">Cancel</button></div>' +
      '</div>' +
      '<div id="file-preview" style="display:none" class="card">' +
      '<div class="row" style="margin-bottom:12px"><h3 style="margin:0;flex:1" id="fp-name"></h3><button class="btn sm ghost" id="fp-close">✕</button></div>' +
      '<pre id="fp-content" style="font-size:13px;overflow:auto;max-height:300px;background:var(--bg);border-radius:8px;padding:12px;margin:0;border:1px solid var(--line)"></pre>' +
      '<div class="row" style="margin-top:12px"><button class="btn sm danger" id="fp-delete">Delete</button></div>' +
      '</div></div>';

    el('upload-btn').onclick = function () { el('upload-panel').style.display = 'block'; };
    el('up-cancel').onclick = function () { el('upload-panel').style.display = 'none'; };
    el('fp-close').onclick = function () { el('file-preview').style.display = 'none'; };

    el('up-save').onclick = function () {
      var name = el('up-name').value.trim(), content = el('up-content').value, mime = el('up-mime').value.trim() || 'text/plain';
      if (!name) return el('up-err').textContent = 'File name required';
      req('POST', '/api/v1/files', { name: name, content: content, mime_type: mime }).then(function (d) {
        if (d.error) return el('up-err').textContent = d.error.message;
        el('upload-panel').style.display = 'none'; el('up-name').value = ''; el('up-content').value = ''; el('up-mime').value = '';
        loadFiles();
      });
    };

    function loadFiles() {
      req('GET', '/api/v1/files').then(function (d) {
        var files = d.files || [];
        var used = d.storage_used_bytes || 0, quota = d.storage_quota_bytes || 5242880;
        var pct = Math.min(100, (used / quota) * 100);
        el('storage-bar-wrap').innerHTML = '<div class="card" style="padding:14px 16px;margin-bottom:4px">' +
          '<div class="row" style="justify-content:space-between"><span class="muted" style="font-size:13px">Storage used</span>' +
          '<span class="muted" style="font-size:13px">' + fmtBytes(used) + ' / ' + fmtBytes(quota) + '</span></div>' +
          '<div class="storage-bar" style="margin-top:8px"><div class="fill" style="width:' + pct + '%;background:' + (pct > 90 ? '#dc2626' : 'var(--brand)') + '"></div></div></div>';
        if (!files.length) { el('file-list').innerHTML = '<p class="muted">No files yet. Upload your first file!</p>'; return; }
        el('file-list').innerHTML = files.map(function (f) {
          return '<div class="file-row" data-id="' + f.id + '">' +
            '<div class="file-icon">' + fileIcon(f.mime_type) + '</div>' +
            '<div class="file-info">' +
            '<div class="fname">' + h(f.name) + '</div>' +
            '<div class="fmeta">' + h(f.mime_type) + ' · ' + fmtBytes(f.size_bytes) + '</div>' +
            '</div></div>';
        }).join('');
        document.querySelectorAll('.file-row[data-id]').forEach(function (row) {
          row.onclick = function () {
            var id = row.getAttribute('data-id');
            req('GET', '/api/v1/files/' + id).then(function (d) {
              if (d.error || !d.file) return;
              var f = d.file;
              el('fp-name').textContent = f.name;
              el('fp-content').textContent = f.content || '(empty)';
              el('file-preview').style.display = 'block';
              el('fp-delete').onclick = function () {
                req('DELETE', '/api/v1/files/' + id).then(function () { el('file-preview').style.display = 'none'; loadFiles(); });
              };
            });
          };
        });
      });
    }
    loadFiles();
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/files': renderFiles, '/settings': renderSettings };

  function go(path) { history.pushState({}, '', path); render(); }
  function render() { (routes[location.pathname] || renderHome)(); }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) { e.preventDefault(); go(href); }
  });

  window.addEventListener('popstate', render);
  render();
})();
