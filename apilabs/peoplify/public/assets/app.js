/* Peoplify employee portal: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'peoplify_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function initials(n) { return String(n || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(function (w) { return w[0].toUpperCase(); }).join(''); }
  function avatar(u, cls) { return '<div class="av ' + (cls || '') + '" style="background:' + esc(u.avatar_color || '#0f766e') + '">' + esc(initials(u.full_name)) + '</div>'; }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header(active) {
    var h = '<a class="logo" href="' + (me ? '/home' : '/') + '"><i>P</i> Peoplify</a><nav class="nav">';
    h += me
      ? ['home:Home', 'directory:Directory', 'profile:My profile'].map(function (x) { var p = x.split(':'); return '<a href="/' + p[0] + '"' + (active === p[0] ? ' class="on"' : '') + '>' + p[1] + '</a>'; }).join('') +
        '<a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Create account</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, active, html) { document.title = title + ' · Peoplify'; header(active); $main.innerHTML = html; }

  function home() {
    if (me) return dashboard();
    page('HR for growing teams', '',
      '<section class="hero"><h1>Your people,<br>all in one place.</h1>' +
      '<p>Peoplify keeps payroll, profiles and the company directory in one secure portal. Brightline Freight employees sign in with their work account.</p>' +
      '<a class="btn" href="/signup">Create account</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Self-service profile</h3><p>Keep your address, bank details and emergency contact up to date.</p></div>' +
      '<div class="card"><h3>Payroll ready</h3><p>Payroll reads straight from your HR record. No forms, no email.</p></div>' +
      '<div class="card"><h3>Private by design</h3><p>Your personal details are visible only to you and People Operations.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/home');
    page(signup ? 'Create your account' : 'Sign in', '',
      '<div class="auth card"><h1>' + (signup ? 'Join Brightline on Peoplify' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'New hire? Create your employee account to finish onboarding.' : 'Sign in with your work email.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Work email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New hire? <a href="/signup">Create your account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup ? { full_name: f.get('full_name'), email: f.get('email'), password: f.get('password') } : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/home'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function dashboard() {
    page('Home', 'home',
      '<div class="wrap"><div class="card welcome">' + avatar(me, 'lg') +
      '<div><h2>Hi, ' + esc(me.full_name.split(' ')[0]) + '</h2><div class="muted">' + esc(me.job_title) + ' · ' + esc(me.department) + ' · Brightline Freight</div></div></div>' +
      '<div class="tiles">' +
      '<a class="tile" href="/profile"><b>My profile</b><span>Check your personal, bank and emergency details before the next payroll run.</span></a>' +
      '<a class="tile" href="/directory"><b>Company directory</b><span>Find colleagues across Brightline teams and offices.</span></a>' +
      '<div class="tile"><b>Next payroll</b><span>Runs on the 28th. Changes to bank details must be in 3 working days before.</span></div>' +
      '</div></div>');
  }

  var FIELDS = [
    ['full_name', 'Full name'], ['email', 'Work email'], ['job_title', 'Job title'], ['department', 'Department'],
    ['location', 'Location', 1], ['start_date', 'Start date'], ['date_of_birth', 'Date of birth', 1], ['phone', 'Phone', 1],
    ['home_address', 'Home address', 1], ['emergency_contact', 'Emergency contact', 1],
    ['national_id', 'National ID (SSN)', 0, 1], ['bank_name', 'Bank', 1, 1], ['bank_account', 'Bank account', 1, 1], ['salary', 'Annual salary', 0, 1],
  ];

  function profile() {
    if (!me) return go('/login');
    page('My profile', 'profile', '<div class="wrap" style="max-width:820px"><div id="pv"><p class="muted">Loading…</p></div></div>');
    api('/api/v1/users/' + me.id + '/profile').then(function (d) {
      var p = d.profile;
      var dl = function (sens) {
        return FIELDS.filter(function (f) { return !!f[3] === sens; }).map(function (f) {
          return '<dl class="kv"><dt>' + f[1] + '</dt><dd>' + (p[f[0]] ? esc(p[f[0]]) : '<span class="muted">Not set</span>') + '</dd></dl>';
        }).join('');
      };
      document.getElementById('pv').innerHTML =
        '<div class="card welcome">' + avatar(p, 'lg') + '<div><h2>' + esc(p.full_name) + '</h2><div class="muted">' + esc(p.job_title) + ' · ' + esc(p.department) + '</div></div></div>' +
        '<div class="card"><h3>Personal details</h3><div class="grid2">' + dl(false) + '</div></div>' +
        '<div class="card sens"><h3>Payroll & identity</h3><div class="grid2">' + dl(true) + '</div></div>' +
        '<form class="card" id="ef"><h3>Update your details</h3><div class="grid2">' +
        FIELDS.filter(function (f) { return f[2]; }).map(function (f) {
          return '<div><label>' + f[1] + '</label><input name="' + f[0] + '" value="' + esc(p[f[0]]) + '"' + (f[0] === 'date_of_birth' ? ' placeholder="YYYY-MM-DD"' : '') + '></div>';
        }).join('') +
        '</div><div class="toast" id="msg"></div><button class="btn" style="margin-top:12px">Save changes</button></form>';
      document.getElementById('ef').addEventListener('submit', function (e) {
        e.preventDefault();
        var body = {};
        new FormData(e.target).forEach(function (v, k) { body[k] = v; });
        var msg = document.getElementById('msg');
        api('/api/v1/users/' + me.id + '/profile', { method: 'PUT', body: body })
          .then(function () { msg.className = 'toast ok'; msg.textContent = 'Saved. Payroll will use your new details.'; setTimeout(function () { go('/profile'); }, 700); })
          .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
      });
    }).catch(function (err) { document.getElementById('pv').innerHTML = '<p class="muted">' + esc(err.message) + '</p>'; });
  }

  function directory() {
    if (!me) return go('/login');
    page('Directory', 'directory',
      '<div class="wrap"><h2>Company directory</h2><p class="muted" style="margin-bottom:16px">Everyone at Brightline Freight.</p>' +
      '<input class="search" id="q" placeholder="Search by name, team or city"><div class="people" id="people"><p class="muted">Loading…</p></div></div>');
    var all = [];
    function render() {
      var q = document.getElementById('q').value.trim().toLowerCase();
      var list = all.filter(function (e) { return !q || (e.full_name + ' ' + e.department + ' ' + e.job_title + ' ' + e.location).toLowerCase().indexOf(q) !== -1; });
      document.getElementById('people').innerHTML = list.length ? list.map(function (e) {
        return '<div class="person">' + avatar(e) + '<div><div class="pn">' + esc(e.full_name) + (e.id === me.id ? ' <span class="muted">(you)</span>' : '') + '</div>' +
          '<div class="pt">' + esc(e.job_title) + (e.location ? ' · ' + esc(e.location) : '') + '</div><span class="tag">' + esc(e.department) + '</span></div></div>';
      }).join('') : '<p class="muted">No one matches that search.</p>';
    }
    api('/api/v1/directory').then(function (d) { all = d.employees; render(); });
    document.getElementById('q').addEventListener('input', render);
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/home') return me ? dashboard() : go('/login');
    if (p === '/profile') return profile();
    if (p === '/directory') return directory();
    page('Not found', '', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Peoplify</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
