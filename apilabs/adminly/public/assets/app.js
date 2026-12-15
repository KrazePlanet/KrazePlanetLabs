(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('adm_token');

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
      ? '<a href="/users">Users</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128100;</i> Adminly</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('adm_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to Adminly.' : 'Create your Adminly account.') + '</p>' +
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
        token = d.token; localStorage.setItem('adm_token', token); go('/users');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>User management.<br>All in one place.</h1>' +
      '<p>Manage your organisation\'s users, roles and account status from a central dashboard.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Role-based access</h3><p>Assign admin and user roles to control platform access.</p></div>' +
      '<div class="card"><h3>Account control</h3><p>Suspend or delete user accounts and track activity in the audit log.</p></div>' +
      '<div class="card"><h3>Audit trail</h3><p>Every admin action is logged with timestamps and actor information.</p></div>' +
      '</div></div>';
  }

  function renderUsers() {
    if (!token) return go('/login');
    nav('/users');
    el('main').innerHTML = '<div class="wrap"><h2>Users</h2><div id="user-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/users').then(function (d) {
      var users = d.users || [];
      if (!users.length) { el('user-list').innerHTML = '<p class="muted">No users found.</p>'; return; }
      el('user-list').innerHTML = '<table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th></th></tr></thead><tbody>' +
        users.map(function (u) {
          return '<tr>' +
            '<td><strong>' + h(u.name) + '</strong></td>' +
            '<td class="muted">' + h(u.email) + '</td>' +
            '<td><span class="badge ' + h(u.role) + '">' + h(u.role) + '</span></td>' +
            '<td><span class="badge ' + h(u.status) + '">' + h(u.status) + '</span></td>' +
            '<td><button class="btn sm danger" data-del="' + u.id + '">Delete</button></td></tr>';
        }).join('') + '</tbody></table>';
      document.querySelectorAll('[data-del]').forEach(function (btn) {
        btn.onclick = function () {
          var id = btn.getAttribute('data-del');
          if (!confirm('Delete this user?')) return;
          req('DELETE', '/api/v1/users/' + id).then(function (d) {
            if (d.error) return alert(d.error.message);
            go('/users');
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

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/users': renderUsers, '/settings': renderSettings };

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
