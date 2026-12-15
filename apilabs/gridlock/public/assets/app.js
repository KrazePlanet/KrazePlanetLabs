(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('glk_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/keys">API Keys</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128273;</i> Gridlock</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('glk_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to Gridlock.' : 'Create your Gridlock account.') + '</p>' +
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
        token = d.token; localStorage.setItem('glk_token', token); go('/keys');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>API key management.<br>Simple and secure.</h1>' +
      '<p>Create, manage and revoke API keys for your integrations. Scoped access, full audit trail.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Scoped keys</h3><p>Create keys with read or write scopes to limit what each integration can do.</p></div>' +
      '<div class="card"><h3>Instant revocation</h3><p>Revoke a compromised key immediately from the dashboard.</p></div>' +
      '<div class="card"><h3>Usage tracking</h3><p>See when each key was last used and what it accessed.</p></div>' +
      '</div></div>';
  }

  function renderKeys() {
    if (!token) return go('/login');
    nav('/keys');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">API Keys</h2><button class="btn sm" id="new-btn">+ New key</button></div>' +
      '<div id="key-list"><p class="muted">Loading...</p></div>' +
      '<div id="key-form" class="card" style="display:none">' +
      '<h3 style="margin:0 0 14px">Create API Key</h3>' +
      '<label>Key name<input id="k-name" placeholder="e.g. CI pipeline key"></label>' +
      '<label style="margin-top:12px">Scopes</label>' +
      '<div class="row" style="margin-top:4px"><label style="margin:0;font-weight:400"><input type="checkbox" id="k-read" checked> read</label>' +
      '<label style="margin:0;font-weight:400"><input type="checkbox" id="k-write"> write</label></div>' +
      '<div class="err" id="k-err"></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="k-save">Create</button><button class="btn ghost" id="k-cancel">Cancel</button></div>' +
      '</div>' +
      '<div id="raw-key-box" class="card" style="display:none">' +
      '<h4 style="margin:0 0 8px;color:#059669">Key created</h4>' +
      '<p class="muted" style="font-size:13px;margin:0 0 8px">Copy this key now — it will not be shown again.</p>' +
      '<div class="raw-key" id="raw-key-val"></div>' +
      '<button class="btn sm ghost" id="raw-close" style="margin-top:10px">Done</button>' +
      '</div></div>';
    el('new-btn').onclick = function () { el('key-form').style.display = el('key-form').style.display === 'none' ? '' : 'none'; };
    el('k-cancel').onclick = function () { el('key-form').style.display = 'none'; };
    el('raw-close').onclick = function () { el('raw-key-box').style.display = 'none'; };
    el('k-save').onclick = function () {
      var name = el('k-name').value.trim();
      if (!name) return el('k-err').textContent = 'Key name required';
      var scopes = [];
      if (el('k-read').checked) scopes.push('read');
      if (el('k-write').checked) scopes.push('write');
      req('POST', '/api/v1/keys', { name: name, scopes: scopes }).then(function (d) {
        if (d.error) return el('k-err').textContent = d.error.message;
        el('key-form').style.display = 'none'; el('k-name').value = '';
        el('raw-key-val').textContent = d.key.raw_key;
        el('raw-key-box').style.display = '';
        loadKeys();
      });
    };
    loadKeys();
  }

  function loadKeys() {
    req('GET', '/api/v1/keys').then(function (d) {
      var keys = d.keys || [];
      if (!keys.length) { el('key-list').innerHTML = '<p class="muted">No API keys yet.</p>'; return; }
      el('key-list').innerHTML = keys.map(function (k) {
        return '<div class="key-row">' +
          '<div class="key-info">' +
          '<div class="kname">' + h(k.name) + '</div>' +
          '<div class="kmeta"><span class="key-prefix">' + h(k.key_prefix) + '…</span> · ' +
          k.scopes.map(function(s){ return '<span class="badge ' + h(s) + '">' + h(s) + '</span>'; }).join(' ') + '</div>' +
          '</div>' +
          '<button class="btn sm danger" data-revoke="' + k.id + '">Revoke</button>' +
          '</div>';
      }).join('');
      document.querySelectorAll('[data-revoke]').forEach(function (btn) {
        btn.onclick = function () {
          var id = btn.getAttribute('data-revoke');
          if (!confirm('Revoke this key?')) return;
          req('DELETE', '/api/v1/keys/' + id).then(function (d) {
            if (d.error) return alert(d.error.message);
            loadKeys();
          });
        };
      });
    });
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email||'') + '" readonly></label>' +
        '<label>Role<input value="' + h(u.role||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/keys': renderKeys, '/settings': renderSettings };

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
