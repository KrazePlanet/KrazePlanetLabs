(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('lp_token');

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
      ? '<a href="/bookmarks">Bookmarks</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128279;</i> LinkPeek</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('lp_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Back to your bookmarks.' : 'Save and preview links.') + '</p>' +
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
        token = d.token; localStorage.setItem('lp_token', token); go('/bookmarks');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Preview any link<br>before you click.</h1>' +
      '<p>Paste a URL, get the title, description, and a body preview — instantly.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Title &amp; Meta</h3><p>Fetches the page title and og:description for every link.</p></div>' +
      '<div class="card"><h3>Body Preview</h3><p>See the first 3000 characters of the page response.</p></div>' +
      '<div class="card"><h3>Bookmarks</h3><p>All previewed URLs are saved to your personal library.</p></div>' +
      '</div></div>';
  }

  function renderBookmarks() {
    if (!token) return go('/login');
    nav('/bookmarks');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Bookmarks</h2></div>' +
      '<div class="card"><label>URL to preview<input id="url-input" type="text" placeholder="https://example.com"></label>' +
      '<div class="err" id="prev-err"></div>' +
      '<button class="btn" style="margin-top:10px" id="preview-btn">Preview &amp; Save</button></div>' +
      '<div id="bm-list"><p class="muted">Loading…</p></div>' +
      '</div>';

    function loadBm() {
      req('GET', '/api/v1/bookmarks').then(function (d) {
        var bms = d.bookmarks || [];
        if (!bms.length) { el('bm-list').innerHTML = '<p class="muted">No bookmarks yet.</p>'; return; }
        el('bm-list').innerHTML = bms.map(function (b) {
          return '<div class="bm-card" id="bm-' + b.id + '">' +
            '<div class="row" style="justify-content:space-between;align-items:flex-start">' +
            '<div style="flex:1;min-width:0"><div class="bm-title">' + h(b.title || b.url) + '</div>' +
            '<div class="bm-url">' + h(b.url) + '</div>' +
            (b.description ? '<div class="bm-desc">' + h(b.description) + '</div>' : '') +
            (b.body_preview ? '<div class="bm-preview">' + h(b.body_preview) + '</div>' : '') +
            '</div>' +
            '<button class="btn sm ghost" style="margin-left:12px;flex-shrink:0" data-bmid="' + b.id + '">Delete</button>' +
            '</div></div>';
        }).join('');
        document.querySelectorAll('button[data-bmid]').forEach(function (btn) {
          btn.onclick = function () {
            var id = btn.getAttribute('data-bmid');
            req('DELETE', '/api/v1/bookmarks/' + id).then(function () { loadBm(); });
          };
        });
      });
    }
    loadBm();

    el('preview-btn').onclick = function () {
      var url = el('url-input').value.trim();
      if (!url) return el('prev-err').textContent = 'Enter a URL';
      el('preview-btn').disabled = true; el('preview-btn').textContent = 'Fetching…';
      req('POST', '/api/v1/preview', { url: url }).then(function (d) {
        el('preview-btn').disabled = false; el('preview-btn').textContent = 'Preview & Save';
        if (d.error) return el('prev-err').textContent = d.error.message;
        el('prev-err').textContent = '';
        el('url-input').value = '';
        loadBm();
      });
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<div style="font-weight:700">' + h(u.name) + '</div>' +
        '<div class="muted">' + h(u.email) + '</div>' +
        (u.role === 'admin' ? '<div style="margin-top:8px"><span class="badge" style="background:var(--soft);color:var(--brand-2)">Admin</span></div>' : '') +
        '</div></div>';
    });
  }

  var ROUTES = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/bookmarks': renderBookmarks,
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
