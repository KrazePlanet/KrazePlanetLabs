(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('al_token');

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
      ? '<a href="/monitors">Monitors</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128276;</i> Alertify</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('al_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Monitor your services.' : 'Get alerted the moment something goes down.') + '</p>' +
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
        token = d.token; localStorage.setItem('al_token', token); go('/monitors');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Uptime monitoring<br>that never sleeps.</h1>' +
      '<p>Add any URL — the system checks it and alerts you with detailed error codes.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Any URL</h3><p>Monitor any HTTP endpoint including internal services.</p></div>' +
      '<div class="card"><h3>Error Codes</h3><p>Distinct codes: ECONNREFUSED, ETIMEDOUT, ENOTFOUND — per check.</p></div>' +
      '<div class="card"><h3>Check History</h3><p>Full history of every check with response times.</p></div>' +
      '</div></div>';
  }

  var checkResults = {};

  function renderMonitors() {
    if (!token) return go('/login');
    nav('/monitors');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Monitors</h2><button class="btn sm" id="add-btn">+ Add Monitor</button></div>' +
      '<div id="add-form" class="card" style="display:none">' +
      '<h3 style="margin:0 0 12px">New Monitor</h3>' +
      '<label>Name<input id="am-name" placeholder="My API"></label>' +
      '<label>Check URL<input id="am-url" type="text" placeholder="https://api.example.com/health"></label>' +
      '<div class="err" id="am-err"></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="am-save">Save</button><button class="btn ghost" id="am-cancel">Cancel</button></div>' +
      '</div>' +
      '<div id="mon-list"><p class="muted">Loading…</p></div>' +
      '</div>';

    el('add-btn').onclick = function () { el('add-form').style.display = 'block'; };
    el('am-cancel').onclick = function () { el('add-form').style.display = 'none'; };
    el('am-save').onclick = function () {
      var name = el('am-name').value.trim(), url = el('am-url').value.trim();
      if (!name || !url) return el('am-err').textContent = 'Name and URL required';
      req('POST', '/api/v1/monitors', { name: name, check_url: url }).then(function (d) {
        if (d.error) return el('am-err').textContent = d.error.message;
        el('add-form').style.display = 'none'; el('am-name').value = ''; el('am-url').value = '';
        loadMonitors();
      });
    };

    function loadMonitors() {
      req('GET', '/api/v1/monitors').then(function (d) {
        var monitors = d.monitors || [];
        if (!monitors.length) { el('mon-list').innerHTML = '<p class="muted">No monitors yet.</p>'; return; }
        el('mon-list').innerHTML = monitors.map(function (m) {
          var statusBadge = m.last_status ? '<span class="badge badge-' + (m.last_status === 'up' ? 'up' : 'down') + '">' + h(m.last_status) + '</span>' : '<span class="badge" style="background:#f1f5f9;color:var(--muted)">unknown</span>';
          return '<div class="mon-card" id="mon-' + m.id + '">' +
            '<div class="row" style="justify-content:space-between;margin-bottom:8px">' +
            '<div><div class="mon-name">' + h(m.name) + ' ' + statusBadge + '</div>' +
            '<div class="mon-url">' + h(m.check_url) + '</div></div>' +
            '<div class="row">' +
            '<button class="btn sm" data-check="' + m.id + '">Check now</button>' +
            '<button class="btn sm ghost" data-delete="' + m.id + '">Delete</button>' +
            '</div></div>' +
            '<div id="result-' + m.id + '" class="muted" style="font-size:13px"></div>' +
            '</div>';
        }).join('');

        document.querySelectorAll('button[data-check]').forEach(function (btn) {
          btn.onclick = function () {
            var id = btn.getAttribute('data-check');
            btn.disabled = true; btn.textContent = '…';
            req('POST', '/api/v1/monitors/' + id + '/check').then(function (d) {
              btn.disabled = false; btn.textContent = 'Check now';
              if (!d.result) return;
              var r = d.result;
              var col = r.status === 'up' ? '#15803d' : '#dc2626';
              el('result-' + id).innerHTML =
                'Status: <strong style="color:' + col + '">' + h(r.status) + '</strong>' +
                (r.response_code ? ' · HTTP <span class="code-pill">' + r.response_code + '</span>' : '') +
                (r.error_code ? ' · <span class="code-pill">' + h(r.error_code) + '</span>' : '') +
                ' · ' + (r.response_time_ms || 0) + 'ms';
              loadMonitors();
            });
          };
        });

        document.querySelectorAll('button[data-delete]').forEach(function (btn) {
          btn.onclick = function () {
            var id = btn.getAttribute('data-delete');
            req('DELETE', '/api/v1/monitors/' + id).then(function () { loadMonitors(); });
          };
        });
      });
    }
    loadMonitors();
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
    '/monitors': renderMonitors,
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
