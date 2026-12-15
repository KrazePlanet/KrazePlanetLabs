(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('pc_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/documents">Documents</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128196;</i> PdfCraft</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('pc_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Back to your documents.' : 'Create beautiful documents.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('pc_token', token); go('/documents');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Beautiful PDFs<br>in seconds.</h1>' +
      '<p>Create professional documents with cover images and export them as PDF.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Cover Images</h3><p>Add any image URL as your document cover.</p></div>' +
      '<div class="card"><h3>PDF Export</h3><p>Export any document with cover, body, and metadata.</p></div>' +
      '<div class="card"><h3>Templates</h3><p>Choose from Default, Minimal, and Bold layouts.</p></div>' +
      '</div></div>';
  }

  function renderDocuments() {
    if (!token) return go('/login');
    nav('/documents');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Documents</h2><button class="btn sm" id="new-doc-btn">+ New Document</button></div>' +
      '<div id="doc-list"><p class="muted">Loading…</p></div>' +
      '<div id="new-doc-form" style="display:none" class="card" style="margin-top:14px">' +
      '<h3 style="margin:0 0 12px">New Document</h3>' +
      '<label>Title<input id="nd-title" placeholder="Document title"></label>' +
      '<label>Body<textarea id="nd-body" rows="3" placeholder="Document content…"></textarea></label>' +
      '<label>Cover Image URL<input id="nd-cover" type="text" placeholder="https://images.example.com/cover.jpg"></label>' +
      '<label>Template<select id="nd-template"><option value="default">Default</option><option value="minimal">Minimal</option><option value="bold">Bold</option></select></label>' +
      '<div class="err" id="nd-err"></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="nd-save">Create</button><button class="btn ghost" id="nd-cancel">Cancel</button></div>' +
      '</div>' +
      '<div id="export-result" style="margin-top:14px"></div>' +
      '</div>';

    el('nd-cancel') && (el('nd-cancel').onclick = function () { el('new-doc-form').style.display = 'none'; });

    function attachDocHandlers() {
      document.querySelectorAll('button[data-export]').forEach(function (btn) {
        btn.onclick = function () {
          var id = btn.getAttribute('data-export');
          btn.disabled = true; btn.textContent = 'Exporting…';
          req('GET', '/api/v1/documents/' + id + '/export').then(function (d) {
            btn.disabled = false; btn.textContent = 'Export PDF';
            if (d.error) { el('export-result').innerHTML = '<div class="err">' + h(d.error.message) + '</div>'; return; }
            var cover = d.cover;
            el('export-result').innerHTML = '<div class="card"><div style="font-weight:700;margin-bottom:8px">Export: ' + h(d.document.title) + '</div>' +
              (cover ? '<div class="muted" style="font-size:12px;margin-bottom:6px">cover.content_type: ' + h(cover.content_type) + '</div>' +
                '<div style="font-size:12px;margin-bottom:4px;font-weight:600">cover.data (base64):</div>' +
                '<div class="export-box">' + h((cover.data || '').slice(0, 1000)) + (cover.data && cover.data.length > 1000 ? '\n… (' + cover.data.length + ' chars total)' : '') + '</div>'
                : '<div class="muted">No cover image.</div>') +
              '</div>';
          });
        };
      });
    }

    function loadDocs() {
      req('GET', '/api/v1/documents').then(function (d) {
        var docs = d.documents || [];
        if (!docs.length) { el('doc-list').innerHTML = '<p class="muted">No documents yet.</p>'; return; }
        el('doc-list').innerHTML = docs.map(function (doc) {
          return '<div class="card doc-row">' +
            '<div><div class="doc-title">' + h(doc.title) + '</div><div class="muted" style="font-size:12px">' + h(doc.template) + ' · ' + new Date(doc.created_at).toLocaleDateString() + '</div></div>' +
            '<button class="btn sm" data-export="' + doc.id + '">Export PDF</button>' +
            '</div>';
        }).join('');
        attachDocHandlers();
      });
    }
    loadDocs();

    el('new-doc-btn').onclick = function () {
      el('new-doc-form').style.display = 'block';
    };

    el('nd-save').onclick = function () {
      var title = el('nd-title').value.trim();
      if (!title) return el('nd-err').textContent = 'Title required';
      req('POST', '/api/v1/documents', {
        title: title,
        body: el('nd-body').value,
        cover_image_url: el('nd-cover').value.trim() || undefined,
        template: el('nd-template').value,
      }).then(function (d) {
        if (d.error) return el('nd-err').textContent = d.error.message;
        el('new-doc-form').style.display = 'none';
        el('nd-title').value = ''; el('nd-body').value = ''; el('nd-cover').value = '';
        loadDocs();
      });
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<div style="font-weight:700">' + h(u.name) + '</div><div class="muted">' + h(u.email) + '</div></div></div>';
    });
  }

  var ROUTES = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/documents': renderDocuments,
    '/settings': renderSettings,
  };

  function go(path) { history.pushState({}, '', path); route(); }
  function route() {
    var fn = ROUTES[location.pathname];
    if (fn) fn(); else { el('main').innerHTML = '<div class="center"><h2>404</h2><p class="muted">Page not found.</p><a class="btn" href="/">Home</a></div>'; }
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) { e.preventDefault(); go(href); }
  });
  window.addEventListener('popstate', route);
  route();
})();
