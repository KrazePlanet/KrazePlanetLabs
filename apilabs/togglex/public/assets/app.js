(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('tgx_token');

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
      ? '<a href="/flags">Flags</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#9881;</i> Togglex</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('tgx_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to Togglex.' : 'Create your Togglex account.') + '</p>' +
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
        token = d.token; localStorage.setItem('tgx_token', token); go('/flags');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Feature flags.<br>Under control.</h1>' +
      '<p>Manage production feature flags safely. Control rollouts, kill switches, and environment settings.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Instant toggles</h3><p>Enable or disable any feature in production without a deploy.</p></div>' +
      '<div class="card"><h3>Change history</h3><p>Every flag change is logged with who made it and when.</p></div>' +
      '<div class="card"><h3>Critical flags</h3><p>Kill switches, maintenance mode, and billing controls — all in one place.</p></div>' +
      '</div></div>';
  }

  function renderFlags() {
    if (!token) return go('/login');
    nav('/flags');
    el('main').innerHTML = '<div class="wrap"><h2>Feature Flags</h2><div id="flag-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/flags').then(function (d) {
      var flags = d.flags || [];
      if (!flags.length) { el('flag-list').innerHTML = '<p class="muted">No flags found.</p>'; return; }
      el('flag-list').innerHTML = flags.map(function (f) {
        var warn = ['kill_billing','maintenance_mode','disable_auth','force_logout_all'].indexOf(f.key) !== -1;
        return '<div class="flag-row">' +
          '<div class="flag-info">' +
          '<div class="fname">' + h(f.key) + (warn ? ' <span class="badge warn">critical</span>' : '') + '</div>' +
          '<div class="fmeta">' + h(f.description || '') + ' · <em>' + h(f.owner||'') + '</em></div>' +
          '</div>' +
          '<label class="toggle"><input type="checkbox" data-id="' + f.id + '"' + (f.enabled ? ' checked' : '') + '><span class="slider"></span></label>' +
          '</div>';
      }).join('');
      document.querySelectorAll('input[data-id]').forEach(function (chk) {
        chk.onchange = function () {
          var id = chk.getAttribute('data-id');
          req('PUT', '/api/v1/flags/' + id, { enabled: chk.checked }).then(function (d) {
            if (d.error) { chk.checked = !chk.checked; return alert(d.error.message); }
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

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/flags': renderFlags, '/settings': renderSettings };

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
