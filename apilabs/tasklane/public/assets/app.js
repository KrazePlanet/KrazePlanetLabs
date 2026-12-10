/* Tasklane web app: renders each page from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'tasklane_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) { var e = new Error((data.error && data.error.message) || 'Something went wrong.'); e.status = res.status; throw e; }
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }
  function isStaff(u) { return u && (u.role === 'admin' || u.role === 'owner'); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/app' : '/') + '"><i>✓</i> Tasklane</a><nav class="nav">';
    if (me) {
      h += '<a href="/app">My tasks</a>' + (isStaff(me) ? '<a href="/admin">Staff console</a>' : '') +
        '<span class="muted">' + esc(me.name) + '</span><a href="#" id="logout">Log out</a>';
    } else {
      h += '<a href="/login">Log in</a><a class="btn" href="/signup">Start free</a>';
    }
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Tasklane'; header(); $main.innerHTML = html; }

  function home() {
    page('Plan work together',
      '<section class="hero"><h1>Your team\'s work,<br>in one calm place.</h1>' +
      '<p>Tasklane keeps projects, tasks and deadlines organised so your team always knows what\'s next.</p>' +
      '<a class="btn" href="' + (me ? '/app' : '/signup') + '">Get started for free</a> ' +
      '<a class="btn ghost" href="/login" style="margin-left:8px">Log in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Boards &amp; lists</h3><p>Move tasks from To do to Done in one click.</p></div>' +
      '<div class="card"><h3>Built for teams</h3><p>Invite your whole company and share projects.</p></div>' +
      '<div class="card"><h3>Plans that scale</h3><p>Free for small teams. Pro and Business when you grow.</p></div>' +
      '</div></div>');
  }

  function auth(signup) {
    if (me) return go('/app');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="auth card"><h1>' + (signup ? 'Create your account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Free forever for small teams.' : 'Log in to your Tasklane workspace.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="name" required autocomplete="name">' +
        '<label>Company</label><input name="company" autocomplete="organization">' : '') +
      '<label>Work email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Tasklane? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup
        ? { name: f.get('name'), company: f.get('company'), email: f.get('email'), password: f.get('password') }
        : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/app'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function board() {
    if (!me) return go('/login');
    page('My tasks',
      '<div class="wrap"><h2>Good to see you, ' + esc(me.name.split(' ')[0]) + '</h2>' +
      '<p class="muted" style="margin-bottom:22px">' + esc(me.company || 'Personal workspace') + ' · <span class="pill">' +
      esc(me.plan.charAt(0).toUpperCase() + me.plan.slice(1)) + ' plan</span></p>' +
      '<form class="row" id="add"><input name="title" placeholder="Add a task and press Enter" maxlength="200"><button class="btn">Add task</button></form>' +
      '<div class="board" id="board"></div></div>');
    var lists = ['To do', 'In progress', 'Done'];
    function render(tasks) {
      document.getElementById('board').innerHTML = lists.map(function (l) {
        return '<div class="col"><h4>' + l + '</h4>' + tasks.filter(function (t) { return t.list === l; }).map(function (t) {
          return '<label class="task' + (t.done ? ' done' : '') + '"><input type="checkbox" data-id="' + t.id + '"' + (t.done ? ' checked' : '') + '><span>' + esc(t.title) + '</span></label>';
        }).join('') + '</div>';
      }).join('');
    }
    function load() { api('/api/v1/tasks').then(function (d) { render(d.tasks); }); }
    document.getElementById('board').addEventListener('change', function (e) {
      if (!e.target.dataset.id) return;
      api('/api/v1/tasks/' + e.target.dataset.id, { method: 'PATCH', body: { done: e.target.checked } }).then(load);
    });
    document.getElementById('add').addEventListener('submit', function (e) {
      e.preventDefault();
      var title = e.target.title.value.trim();
      if (!title) return;
      api('/api/v1/tasks', { method: 'POST', body: { title: title } }).then(function (d) { render(d.tasks); e.target.reset(); });
    });
    load();
  }

  function admin() {
    if (!me) return go('/login');
    if (!isStaff(me)) {
      return page('Access denied', '<div class="wrap center"><h2>403 · Staff only</h2><p class="muted">The staff console is limited to Tasklane employees.</p></div>');
    }
    page('Staff console',
      '<div class="wrap" style="max-width:1280px"><h2>Staff console</h2>' +
      '<p class="muted" style="margin-bottom:18px">All Tasklane accounts · <span id="total">…</span> customers</p>' +
      '<div class="card" style="padding:0;overflow:hidden"><table><thead><tr><th>ID</th><th>Customer</th><th>Company / plan</th><th>Phone</th><th>Billing address</th><th>Card</th><th>Last login IP</th></tr></thead>' +
      '<tbody id="rows"></tbody></table></div></div>');
    api('/api/v1/admin/customers').then(function (d) {
      document.getElementById('total').textContent = d.total;
      document.getElementById('rows').innerHTML = d.customers.map(function (c) {
        return '<tr><td class="mono">' + c.id + '</td>' +
          '<td><strong>' + esc(c.name) + '</strong><br><span class="muted">' + esc(c.email) + '</span></td>' +
          '<td>' + esc(c.company) + '<br><span class="pill">' + esc(c.plan) + '</span> <span class="pill">' + esc(c.role) + '</span></td>' +
          '<td>' + esc(c.phone) + '</td><td>' + esc(c.billing_address) + '</td>' +
          '<td>' + (c.card_last4 ? esc(c.card_brand) + ' •••• ' + esc(c.card_last4) : '—') + '</td>' +
          '<td class="mono">' + esc(c.last_login_ip) + '</td></tr>';
      }).join('');
    });
  }

  function notFound() {
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Tasklane</a></p></div>');
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/app') return board();
    if (p === '/admin') return admin();
    notFound();
  }

  if (token) {
    api('/api/v1/users/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  } else {
    route();
  }
})();
