/* Stashly frontend */
(function () {
  'use strict';
  var KEY = 'stashly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function fmtBytes(b) { if (b < 1024) return b + ' B'; if (b < 1048576) return (b / 1024).toFixed(1) + ' KB'; return (b / 1048576).toFixed(1) + ' MB'; }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) { return res.json().catch(function () { return {}; }).then(function (d) { if (!res.ok) throw new Error((d.error && d.error.message) || 'Error'); return d; }); });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }
  function fileIcon(mime) {
    if (!mime) return '📄';
    if (mime.includes('pdf')) return '📋';
    if (mime.includes('image')) return '🖼';
    if (mime.includes('word') || mime.includes('docx')) return '📝';
    return '📄';
  }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/files' : '/') + '"><i>S</i> Stashly</a><nav class="nav">';
    h += me
      ? '<a href="/files">Files</a><a href="/settings">' + esc(me.name) + '</a><a href="#" id="lo">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get started</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('lo');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); api('/api/v1/auth/logout', {method:'POST'}).catch(function(){}); setToken(''); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Stashly'; header(); $main.innerHTML = html; }

  function requireAuth(then) {
    if (!token) return go('/login');
    api('/api/v1/me').then(function (d) { me = d.user; then(); }).catch(function () { setToken(''); go('/login'); });
  }

  function home() {
    if (token) { api('/api/v1/me').then(function (d) { me = d.user; go('/files'); }).catch(function () {}); return; }
    page('Secure cloud file vault',
      '<section class="hero"><h1>Your files,<br>secured in the cloud.</h1>' +
      '<p>Stashly stores your most sensitive documents — passports, bank statements, contracts — with strong access controls.</p>' +
      '<a class="btn" href="/signup">Create your vault</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Private by default</h3><p>All files are private to you. No sharing without your explicit permission.</p></div>' +
      '<div class="card"><h3>Session revocation</h3><p>Revoke all active sessions instantly if you suspect unauthorized access.</p></div>' +
      '<div class="card"><h3>Secure transfer</h3><p>All files are transferred over TLS and stored encrypted at rest.</p></div>' +
      '</div></div>');
  }

  function authPage(isLogin) {
    var title = isLogin ? 'Sign in' : 'Create your vault';
    page(title,
      '<div class="wrap auth card"><h1>' + title + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back.' : 'Start securing your files today.') + '</p>' +
      (isLogin ? '' : '<label>Full name<input id="name" placeholder="Ada Lovelace"></label>') +
      '<label>Email<input id="email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="pwd" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">' + title + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' +
      (isLogin ? 'No account? <a href="/signup">Get started</a>' : 'Already have one? <a href="/login">Sign in</a>') + '</p></div>');
    document.getElementById('sub').addEventListener('click', function () {
      var body = { email: document.getElementById('email').value, password: document.getElementById('pwd').value };
      if (!isLogin) body.name = document.getElementById('name').value;
      api(isLogin ? '/api/v1/auth/login' : '/api/v1/auth/signup', { method: 'POST', body: body })
        .then(function (d) { setToken(d.token); me = d.user; go('/files'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function filesPage() {
    requireAuth(function () {
      api('/api/v1/files').then(function (d) {
        var rows = d.files.length ? d.files.map(function (f) {
          return '<div class="file-row" data-id="' + f.id + '">' +
            '<div class="ficon">' + fileIcon(f.mime_type) + '</div>' +
            '<div class="fname">' + esc(f.name) + '</div>' +
            '<div class="fsize">' + fmtBytes(f.size || 0) + '</div>' +
            '<button class="btn sm ghost" data-del="' + f.id + '" style="margin-left:8px">Delete</button>' +
            '</div>';
        }).join('') : '<p class="muted">No files yet.</p>';
        page('Files',
          '<div class="wrap"><h2>Your files</h2>' + rows +
          '<div class="card" style="margin-top:20px"><h3 style="margin:0 0 10px">Upload a file</h3>' +
          '<label>File name<input id="fname" placeholder="document.pdf"></label>' +
          '<label>MIME type<input id="fmime" placeholder="application/pdf" value="text/plain"></label>' +
          '<label>Content<textarea id="fcontent" placeholder="Paste file content here..." style="font-family:monospace;font-size:13px;min-height:100px"></textarea></label>' +
          '<div class="err" id="ferr"></div>' +
          '<button class="btn sm" id="fadd" style="margin-top:10px">Upload</button></div></div>');
        document.querySelectorAll('.file-row').forEach(function (el) {
          el.addEventListener('click', function (e) {
            if (e.target.closest('[data-del]')) return;
            var id = el.getAttribute('data-id');
            api('/api/v1/files/' + id).then(function (d) {
              el.insertAdjacentHTML('afterend',
                '<div class="card"><b>' + esc(d.file.name) + '</b>' +
                '<div class="file-content">' + esc(d.file.content || '') + '</div></div>');
              el.style.cursor = 'default'; el.onclick = null;
            }).catch(function (e) { alert(e.message); });
          });
        });
        document.querySelectorAll('[data-del]').forEach(function (btn) {
          btn.addEventListener('click', function (e) {
            e.stopPropagation();
            api('/api/v1/files/' + btn.getAttribute('data-del'), { method: 'DELETE' })
              .then(function () { filesPage(); }).catch(function (err) { alert(err.message); });
          });
        });
        document.getElementById('fadd').addEventListener('click', function () {
          api('/api/v1/files', { method: 'POST', body: { name: document.getElementById('fname').value, mime_type: document.getElementById('fmime').value, content: document.getElementById('fcontent').value } })
            .then(function () { filesPage(); }).catch(function (e) { document.getElementById('ferr').textContent = e.message; });
        });
      });
    });
  }

  function settingsPage() {
    requireAuth(function () {
      page('Settings',
        '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<p><b>Name:</b> ' + esc(me.name) + '</p>' +
        '<p><b>Email:</b> ' + esc(me.email) + '</p>' +
        (me.revoked_at ? '<div class="warn-box">Sessions were revoked at ' + esc(new Date(me.revoked_at).toLocaleString()) + '. Your current token is still active.</div>' : '') +
        '</div>' +
        '<div class="card"><h3 style="margin:0 0 8px">Change password</h3>' +
        '<label>Current password<input id="cpwd" type="password"></label>' +
        '<label>New password<input id="npwd" type="password"></label>' +
        '<div class="err" id="perr"></div>' +
        '<button class="btn sm" id="chpwd" style="margin-top:10px">Update password</button>' +
        '<p class="muted" style="font-size:13px;margin-top:8px">Note: changing your password does not invalidate existing active tokens.</p></div>' +
        '<div class="card"><h3 style="margin:0 0 8px">Session revocation</h3>' +
        '<p class="muted" style="font-size:13px">Marks your account as revoked. <em>Active tokens will continue to work.</em></p>' +
        '<div class="err" id="rerr"></div>' +
        '<button class="btn sm danger" id="revoke">Revoke all sessions</button></div></div>');
      document.getElementById('chpwd').addEventListener('click', function () {
        api('/api/v1/me/password', { method: 'PATCH', body: { current_password: document.getElementById('cpwd').value, new_password: document.getElementById('npwd').value } })
          .then(function () { document.getElementById('perr').textContent = 'Password updated.'; document.getElementById('perr').style.color = 'green'; })
          .catch(function (e) { document.getElementById('perr').textContent = e.message; });
      });
      document.getElementById('revoke').addEventListener('click', function () {
        api('/api/v1/auth/revoke', { method: 'POST' })
          .then(function (d) { document.getElementById('rerr').textContent = d.message; document.getElementById('rerr').style.color = 'green'; })
          .catch(function (e) { document.getElementById('rerr').textContent = e.message; });
      });
    });
  }

  function route() {
    var p = location.pathname;
    if (p === '/' || p === '') return home();
    if (p === '/login') return authPage(true);
    if (p === '/signup') return authPage(false);
    if (p === '/files') return filesPage();
    if (p === '/settings') return settingsPage();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p><a href="/">Home</a></p></div>');
  }
  route();
})();
