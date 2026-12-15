/* Keysmith frontend */
(function () {
  'use strict';
  var KEY = 'keysmith_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) { return res.json().catch(function () { return {}; }).then(function (d) { if (!res.ok) throw new Error((d.error && d.error.message) || 'Error'); return d; }); });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/dashboard' : '/') + '"><i>K</i> Keysmith</a><nav class="nav">';
    h += me
      ? '<a href="/dashboard">Keys</a><a href="/settings">' + esc(me.name) + '</a><a href="#" id="lo">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get started</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('lo');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); api('/api/v1/auth/logout', {method:'POST'}).catch(function(){}); setToken(''); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Keysmith'; header(); $main.innerHTML = html; }

  function requireAuth(then) {
    if (!token) return go('/login');
    api('/api/v1/me').then(function (d) { me = d.user; then(); }).catch(function () { setToken(''); go('/login'); });
  }

  function home() {
    if (token) { api('/api/v1/me').then(function (d) { me = d.user; go('/dashboard'); }).catch(function () {}); return; }
    page('API key vault for teams',
      '<section class="hero"><h1>All your API keys,<br>one place.</h1>' +
      '<p>Store, share and audit API keys across your team. Access controls keep the right keys with the right people.</p>' +
      '<a class="btn" href="/signup">Start for free</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Team sharing</h3><p>Grant colleagues access to exactly the keys they need.</p></div>' +
      '<div class="card"><h3>Audit trail</h3><p>See who accessed which key and when.</p></div>' +
      '<div class="card"><h3>Service tagging</h3><p>Label every key by service for quick filtering.</p></div>' +
      '</div></div>');
  }

  function authPage(isLogin) {
    var title = isLogin ? 'Sign in' : 'Create account';
    page(title,
      '<div class="wrap auth card"><h1>' + title + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back.' : 'Start securing your API keys today.') + '</p>' +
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
        .then(function (d) { setToken(d.token); me = d.user; go('/dashboard'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function dashboardPage() {
    requireAuth(function () {
      Promise.all([api('/api/v1/keys'), api('/api/v1/members')]).then(function (results) {
        var keys = results[0].keys;
        var members = results[1].members;
        var keyRows = keys.length ? keys.map(function (k) {
          return '<div class="key-row"><div class="kinfo"><b>' + esc(k.title) + '</b>' +
            '<span>' + esc(k.key_prefix) + '...</span></div>' +
            '<span class="svc-badge">' + esc(k.service) + '</span>' +
            '<button class="btn sm ghost" data-kid="' + k.id + '">View</button></div>';
        }).join('') : '<p class="muted">No keys stored yet.</p>';
        var memberRows = members.map(function (m) {
          return '<div class="member-row"><span class="mid">' + m.id + '</span><b>' + esc(m.name) + '</b>' +
            '<span style="flex:1;color:var(--muted);font-size:12px">' + esc(m.email) + '</span>' +
            '<span class="svc-badge" style="font-size:11px">' + esc(m.role) + '</span></div>';
        }).join('');
        page('Dashboard',
          '<div class="wrap"><div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start">' +
          '<div><h2>Your API Keys</h2>' + keyRows +
          '<div class="card" style="margin-top:16px"><h3 style="margin:0 0 12px">Add a key</h3>' +
          '<label>Title<input id="ktitle" placeholder="Stripe live secret"></label>' +
          '<label>Service<input id="kservice" placeholder="Stripe"></label>' +
          '<label>Secret value<input id="ksecret" placeholder="sk_live_..."></label>' +
          '<div class="err" id="kerr"></div>' +
          '<button class="btn sm" id="kadd" style="margin-top:10px">Save key</button></div></div>' +
          '<div><div class="card"><h3 style="margin:0 0 8px">Team members</h3>' + memberRows + '</div></div>' +
          '</div></div>');
        document.querySelectorAll('[data-kid]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var id = btn.getAttribute('data-kid');
            api('/api/v1/keys/' + id).then(function (d) {
              var k = d.key;
              btn.closest('.key-row').insertAdjacentHTML('afterend',
                '<div class="card" style="margin-bottom:8px"><b>' + esc(k.title) + '</b>' +
                '<div class="secret-box">' + esc(k.secret_value) + '</div></div>');
              btn.remove();
            }).catch(function (e) { alert(e.message); });
          });
        });
        document.getElementById('kadd').addEventListener('click', function () {
          api('/api/v1/keys', { method: 'POST', body: { title: document.getElementById('ktitle').value, service: document.getElementById('kservice').value, secret_value: document.getElementById('ksecret').value } })
            .then(function () { dashboardPage(); }).catch(function (e) { document.getElementById('kerr').textContent = e.message; });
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
        '<p><b>Role:</b> <span class="svc-badge">' + esc(me.role) + '</span></p>' +
        '<p class="muted" style="font-size:13px">Token: <code>' + (localStorage.getItem(KEY) || '').slice(0, 40) + '...</code></p>' +
        '</div></div>');
    });
  }

  function route() {
    var p = location.pathname;
    if (p === '/' || p === '') return home();
    if (p === '/login') return authPage(true);
    if (p === '/signup') return authPage(false);
    if (p === '/dashboard') return dashboardPage();
    if (p === '/settings') return settingsPage();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p><a href="/">Home</a></p></div>');
  }
  route();
})();
