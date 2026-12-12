/* Folio web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'folio_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function kb(n) { return n < 1024 ? n + ' B' : (n / 1024).toFixed(1) + ' KB'; }
  function go(p) { location.assign(p); }
  function headers(json) {
    var h = {};
    if (json) h['Content-Type'] = 'application/json';
    if (token) h.Authorization = 'Bearer ' + token;
    return h;
  }
  function check(res) {
    if (res.status === 204) return {};
    return res.json().catch(function () { return {}; }).then(function (data) {
      if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
      return data;
    });
  }
  function api(path, opts) {
    opts = opts || {};
    return fetch(path, { method: opts.method || 'GET', headers: headers(true), body: opts.body ? JSON.stringify(opts.body) : undefined }).then(check);
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/files' : '/') + '"><i>F</i> Folio</a><nav class="nav">';
    h += me
      ? '<a href="/files">Files</a><span class="muted">' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Start free</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Folio'; header(); $main.innerHTML = html; }

  function home() {
    if (me) return go('/files');
    page('Your freelance paperwork',
      '<section class="hero"><h1>All your freelance<br>paperwork, private.</h1>' +
      '<p>Folio keeps contracts, invoices and client notes in one secure vault. Only you can open your files.</p>' +
      '<a class="btn" href="/signup">Start free</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Contracts</h3><p>Every client agreement in one place, ready when you need it.</p></div>' +
      '<div class="card"><h3>Invoices</h3><p>Upload CSV or PDF invoices and download them anywhere.</p></div>' +
      '<div class="card"><h3>Private vault</h3><p>Your folder is yours alone. Nobody else can browse it.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/files');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Create your Folio' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Free for your first 30 files.' : 'Sign in to your vault.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Folio? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.full_name = f.get('full_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/files'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function download(p) {
    return fetch('/api/v1/files/download?path=' + encodeURIComponent(p), { headers: headers(false) }).then(function (res) {
      if (!res.ok) return check(res);
      return res.blob();
    });
  }

  function files() {
    if (!me) return go('/login');
    page('Files', '<div class="wrap"><div class="head"><div><h2>Your files</h2><div class="muted" id="root"></div></div></div>' +
      '<form class="card upl" id="uf"><div><label>Upload a file</label><input type="file" name="file" accept=".txt,.csv,.pdf,.png,.jpg,.jpeg" required></div>' +
      '<div style="max-width:180px"><label>Folder</label><select name="folder"><option value="">(root)</option><option>invoices</option><option>contracts</option></select></div>' +
      '<button class="btn">Upload</button><div class="toast" id="um" style="width:100%"></div></form>' +
      '<div class="card"><table><thead><tr><th>Name</th><th>Folder</th><th class="sz">Size</th><th></th></tr></thead><tbody id="list"><tr><td class="muted">Loading…</td></tr></tbody></table>' +
      '<div id="view"></div></div></div>');

    function load() {
      api('/api/v1/files').then(function (d) {
        document.getElementById('root').textContent = 'Stored in ' + d.root;
        document.getElementById('list').innerHTML = d.files.length ? d.files.map(function (f) {
          return '<tr><td class="nm">' + esc(f.name) + '<span>' + esc(f.path) + '</span></td><td>' + (f.folder ? '<span class="tag">' + esc(f.folder) + '</span>' : '') + '</td>' +
            '<td class="sz">' + kb(f.size) + '</td><td style="text-align:right;white-space:nowrap">' +
            (/^text\//.test(f.content_type) ? '<button class="btn ghost sm" data-open="' + esc(f.path) + '">Open</button> ' : '') +
            '<button class="btn ghost sm" data-dl="' + esc(f.path) + '">Download</button> <button class="btn link sm" data-del="' + esc(f.path) + '">Delete</button></td></tr>';
        }).join('') : '<tr><td class="muted">No files yet.</td></tr>';
        bind();
      });
    }
    function bind() {
      [].forEach.call(document.querySelectorAll('[data-open]'), function (b) {
        b.addEventListener('click', function () {
          download(b.dataset.open).then(function (blob) { return blob.text(); }).then(function (t) {
            document.getElementById('view').innerHTML = '<div class="viewer"></div>';
            document.querySelector('.viewer').textContent = t;
          }).catch(function (err) { alert(err.message); });
        });
      });
      [].forEach.call(document.querySelectorAll('[data-dl]'), function (b) {
        b.addEventListener('click', function () {
          download(b.dataset.dl).then(function (blob) {
            var a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = b.dataset.dl.split('/').pop();
            a.click();
            setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
          }).catch(function (err) { alert(err.message); });
        });
      });
      [].forEach.call(document.querySelectorAll('[data-del]'), function (b) {
        b.addEventListener('click', function () {
          if (!confirm('Delete ' + b.dataset.del.split('/').pop() + '?')) return;
          api('/api/v1/files?path=' + encodeURIComponent(b.dataset.del), { method: 'DELETE' }).then(load).catch(function (err) { alert(err.message); });
        });
      });
    }
    document.getElementById('uf').addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = document.getElementById('um');
      fetch('/api/v1/files', { method: 'POST', headers: headers(false), body: new FormData(e.target) }).then(check)
        .then(function () { e.target.reset(); msg.className = 'toast ok'; msg.textContent = 'Uploaded.'; load(); })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    load();
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/files') return files();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Folio</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
