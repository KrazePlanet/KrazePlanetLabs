/* Vaultly frontend */
(function () {
  'use strict';
  var KEY = 'vaultly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function ago(d) { var s = Math.max(1, Math.round((Date.now() - new Date(d)) / 1000)); if (s < 60) return 'just now'; if (s < 3600) return Math.round(s / 60) + 'm ago'; if (s < 86400) return Math.round(s / 3600) + 'h ago'; return Math.round(s / 86400) + 'd ago'; }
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
    var h = '<a class="logo" href="' + (me ? '/notes' : '/') + '"><i>V</i> Vaultly</a><nav class="nav">';
    h += me
      ? '<a href="/notes">My Vault</a><a href="/settings">' + esc(me.name) + '</a><a href="#" id="lo">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get started</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('lo');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); api('/api/v1/auth/logout', {method:'POST'}).catch(function(){}); setToken(''); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Vaultly'; header(); $main.innerHTML = html; }

  function requireAuth(then) {
    if (!token) return go('/login');
    api('/api/v1/me').then(function (d) { me = d.user; then(); }).catch(function () { setToken(''); go('/login'); });
  }

  function home() {
    if (me) return go('/notes');
    page('Secure personal vault',
      '<section class="hero"><h1>Your secrets,<br>locked away.</h1>' +
      '<p>Vaultly stores your most sensitive notes — credentials, PINs, recovery codes — behind a secure account.</p>' +
      '<a class="btn" href="/signup">Create your vault</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>End-to-end encrypted</h3><p>Notes are stored encrypted. Only you can read them.</p></div>' +
      '<div class="card"><h3>No ads, no tracking</h3><p>Your data is never sold or shared.</p></div>' +
      '<div class="card"><h3>Team export</h3><p>Admins can export the full vault for compliance audits.</p></div>' +
      '</div></div>');
  }

  function authPage(isLogin) {
    if (token) { api('/api/v1/me').then(function (d) { me = d.user; go('/notes'); }).catch(function() {}); return; }
    var title = isLogin ? 'Sign in' : 'Create your vault';
    page(title,
      '<div class="wrap auth card"><h1>' + title + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back.' : 'Store your first secret in seconds.') + '</p>' +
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
      var url = isLogin ? '/api/v1/auth/login' : '/api/v1/auth/signup';
      api(url, { method: 'POST', body: body }).then(function (d) {
        setToken(d.token); me = d.user; go('/notes');
      }).catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function notesPage() {
    requireAuth(function () {
      api('/api/v1/notes').then(function (d) {
        var rows = d.notes.length ? d.notes.map(function (n) {
          return '<div class="note-row" data-id="' + n.id + '"><span class="title">' + esc(n.title) + '</span><span class="ts">' + ago(n.updated_at) + '</span></div>';
        }).join('') : '<p class="muted">No notes yet. Add one below.</p>';
        page('My Vault',
          '<div class="wrap"><h2>My Vault</h2>' + rows +
          '<div class="card" style="margin-top:20px"><h3 style="margin:0 0 12px">New note</h3>' +
          '<label>Title<input id="ntitle" placeholder="e.g. WiFi password"></label>' +
          '<label>Body<textarea id="nbody" placeholder="Secret content..."></textarea></label>' +
          '<div class="err" id="nerr"></div>' +
          '<button class="btn sm" id="nadd" style="margin-top:10px">Save note</button></div></div>');
        document.querySelectorAll('.note-row').forEach(function (el) {
          el.addEventListener('click', function () {
            var id = el.getAttribute('data-id');
            var n = d.notes.find(function (x) { return String(x.id) === id; });
            if (!n) return;
            el.innerHTML = '<div style="width:100%"><b>' + esc(n.title) + '</b><div class="note-body">' + esc(n.body) + '</div>' +
              '<button class="btn sm danger" style="margin-top:8px" data-del="' + n.id + '">Delete</button></div>';
            el.style.cursor = 'default';
            el.querySelector('[data-del]').addEventListener('click', function (e) {
              e.stopPropagation();
              api('/api/v1/notes/' + n.id, { method: 'DELETE' }).then(function () { notesPage(); }).catch(function (err) { alert(err.message); });
            });
          });
        });
        document.getElementById('nadd').addEventListener('click', function () {
          api('/api/v1/notes', { method: 'POST', body: { title: document.getElementById('ntitle').value, body: document.getElementById('nbody').value } })
            .then(function () { notesPage(); }).catch(function (e) { document.getElementById('nerr').textContent = e.message; });
        });
      }).catch(function (e) { $main.innerHTML = '<div class="wrap center"><p>' + esc(e.message) + '</p></div>'; });
    });
  }

  function settingsPage() {
    requireAuth(function () {
      page('Settings',
        '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<p><b>Name:</b> ' + esc(me.name) + '</p>' +
        '<p><b>Email:</b> ' + esc(me.email) + '</p>' +
        '<p><b>Role:</b> <span class="tag">' + esc(me.role) + '</span></p>' +
        '</div><div class="card"><h3 style="margin:0 0 8px">Team directory</h3>' +
        '<p class="muted">Admins have access to <code>GET /api/v1/admin/notes</code> to export all vault records.</p>' +
        '<button class="btn sm ghost" id="loadteam">Load team</button><div id="teamlist"></div></div></div>');
      document.getElementById('loadteam').addEventListener('click', function () {
        api('/api/v1/team').then(function (d) {
          document.getElementById('teamlist').innerHTML = '<table style="width:100%;font-size:14px;border-collapse:collapse;margin-top:10px">' +
            '<tr><th style="text-align:left;padding:6px 8px">ID</th><th style="text-align:left;padding:6px 8px">Name</th><th style="text-align:left;padding:6px 8px">Email</th><th style="text-align:left;padding:6px 8px">Role</th></tr>' +
            d.team.map(function (u) {
              return '<tr><td style="padding:6px 8px;font-family:monospace">' + u.id + '</td><td style="padding:6px 8px">' + esc(u.name) + '</td><td style="padding:6px 8px">' + esc(u.email) + '</td><td style="padding:6px 8px"><span class="tag">' + esc(u.role) + '</span></td></tr>';
            }).join('') + '</table>';
        });
      });
    });
  }

  function route() {
    var p = location.pathname;
    if (p === '/' || p === '') return home();
    if (p === '/login') return authPage(true);
    if (p === '/signup') return authPage(false);
    if (p === '/notes') return notesPage();
    if (p === '/settings') return settingsPage();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p><a href="/">Home</a></p></div>');
  }
  route();
})();
