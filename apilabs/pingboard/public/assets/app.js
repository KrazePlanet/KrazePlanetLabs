/* Pingboard frontend */
(function () {
  'use strict';
  var KEY = 'pingboard_token';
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
    var h = '<a class="logo" href="' + (me ? '/schedule' : '/') + '"><i>P</i> Pingboard</a><nav class="nav">';
    h += me
      ? '<a href="/schedule">Schedule</a><a href="/incidents">Incidents</a><a href="/settings">' + esc(me.name) + '</a><a href="#" id="lo">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get started</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('lo');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); api('/api/v1/auth/logout', {method:'POST'}).catch(function(){}); setToken(''); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Pingboard'; header(); $main.innerHTML = html; }

  function requireAuth(then) {
    if (!token) return go('/login');
    api('/api/v1/me').then(function (d) { me = d.user; then(); }).catch(function () { setToken(''); go('/login'); });
  }

  function home() {
    if (token) { api('/api/v1/me').then(function (d) { me = d.user; go('/schedule'); }).catch(function () {}); return; }
    page('On-call rotation & incident tracker',
      '<section class="hero"><h1>Always know who\'s on call.</h1>' +
      '<p>Pingboard tracks your on-call schedule and gives the right people access to critical incident runbooks.</p>' +
      '<a class="btn" href="/signup">Join your team</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>PIN-based access</h3><p>Quick 4-digit PIN authentication for field engineers who need fast access.</p></div>' +
      '<div class="card"><h3>Role-gated runbooks</h3><p>On-call engineers get full runbook access. Members see summaries only.</p></div>' +
      '<div class="card"><h3>Incident history</h3><p>Full audit trail of every incident and its resolution notes.</p></div>' +
      '</div></div>');
  }

  function authPage(isLogin) {
    var title = isLogin ? 'Sign in' : 'Join your team';
    page(title,
      '<div class="wrap auth card"><h1>' + title + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back.' : 'Create your account to access the schedule and incidents.') + '</p>' +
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
        .then(function (d) { setToken(d.token); me = d.user; go('/schedule'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function schedulePage() {
    requireAuth(function () {
      api('/api/v1/team').then(function (d) {
        var rows = d.team.map(function (m) {
          var init = esc(m.name.charAt(0).toUpperCase());
          return '<div class="member-row">' +
            '<div class="av">' + init + '</div>' +
            '<div class="info"><b>' + esc(m.name) + '</b><span>' + esc(m.email) + '</span></div>' +
            '<span class="role-badge ' + esc(m.role) + '">' + esc(m.role === 'oncall' ? 'On-call' : 'Member') + '</span>' +
            (me && me.id === m.id ? ' <span class="muted" style="font-size:12px">Your PIN: ' + esc(m.pin) + '</span>' : '') +
            '</div>';
        }).join('');
        page('Schedule',
          '<div class="wrap"><h2>On-call Schedule</h2><div class="card">' + rows + '</div>' +
          '<div class="card" style="margin-top:20px"><h3 style="margin:0 0 8px">PIN Login</h3>' +
          '<p class="muted">On-call engineers can authenticate with their 4-digit PIN using <code>POST /api/v1/auth/pin</code>.</p>' +
          '<label>Email<input id="pemail" placeholder="engineer@example.com"></label>' +
          '<label>PIN<input id="ppin" placeholder="0000" maxlength="4" style="width:100px"></label>' +
          '<div class="err" id="perr"></div>' +
          '<button class="btn sm" id="plogin" style="margin-top:10px">PIN Login</button></div></div>');
        document.getElementById('plogin').addEventListener('click', function () {
          api('/api/v1/auth/pin', { method: 'POST', body: { email: document.getElementById('pemail').value, pin: document.getElementById('ppin').value } })
            .then(function (d) { setToken(d.token); go('/incidents'); })
            .catch(function (e) { document.getElementById('perr').textContent = e.message; });
        });
      });
    });
  }

  function incidentsPage() {
    requireAuth(function () {
      api('/api/v1/incidents').then(function (d) {
        var rows = d.incidents.map(function (inc) {
          return '<div class="inc-row" data-id="' + inc.id + '">' +
            '<span class="sev ' + esc(inc.severity) + '">' + esc(inc.severity) + '</span> ' +
            '<h3 style="display:inline">' + esc(inc.title) + '</h3>' +
            '<p>' + esc(inc.description) + '</p></div>';
        }).join('');
        page('Incidents',
          '<div class="wrap"><h2>Incidents</h2><div class="card">' + rows + '</div></div>');
        document.querySelectorAll('.inc-row').forEach(function (el) {
          el.addEventListener('click', function () {
            var id = el.getAttribute('data-id');
            api('/api/v1/incidents/' + id).then(function (d) {
              var inc = d.incident;
              var rb = inc.runbook
                ? '<div class="runbook">' + esc(inc.runbook) + '</div>'
                : '<p class="muted" style="font-size:13px"><em>Runbook access requires on-call role.</em></p>';
              el.insertAdjacentHTML('afterend', '<div class="card">' +
                '<b>' + esc(inc.title) + '</b>' + rb + '</div>');
              el.style.cursor = 'default';
              el.onclick = null;
            }).catch(function (e) { alert(e.message); });
          });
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
        '<p><b>Role:</b> <span class="role-badge ' + esc(me.role) + '">' + esc(me.role) + '</span></p>' +
        '<p><b>Your PIN:</b> <code>' + esc(me.pin) + '</code></p>' +
        '</div></div>');
    });
  }

  function route() {
    var p = location.pathname;
    if (p === '/' || p === '') return home();
    if (p === '/login') return authPage(true);
    if (p === '/signup') return authPage(false);
    if (p === '/schedule') return schedulePage();
    if (p === '/incidents') return incidentsPage();
    if (p === '/settings') return settingsPage();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p><a href="/">Home</a></p></div>');
  }
  route();
})();
