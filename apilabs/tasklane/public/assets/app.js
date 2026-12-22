/* Tasklane web app: renders each page from the JSON API (/api/v1/*).
   UI only — the API endpoints, payloads and routes are unchanged. */
(function () {
  'use strict';
  var KEY = 'tasklane_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function go(p) { location.assign(p); }
  function initials(n) { return String(n || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase(); }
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
    var h;
    if (me) {
      h = '<a class="logo" href="/app"><i>✓</i> Tasklane</a><nav class="nav">' +
        '<span class="muted">' + esc(me.company || 'Workspace') + '</span>' +
        '<a href="#" id="logout">Log out</a></nav>';
    } else {
      h = '<a class="logo" href="/"><i>✓</i> Tasklane</a><nav class="nav">' +
        '<a href="/#features">Features</a><a href="/#pricing">Pricing</a>' +
        '<a href="/login">Log in</a><a class="btn" href="/signup">Start free</a></nav>';
    }
    document.getElementById('top').innerHTML = h;
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Tasklane'; header(); $main.innerHTML = html; }

  function shell(active, inner) {
    var link = function (href, key, label) { return '<a href="' + href + '" class="' + (active === key ? 'on' : '') + '">' + label + '</a>'; };
    return '<div class="app"><aside class="side">' +
      '<div class="me"><div class="ava">' + esc(initials(me.name)) + '</div><div><b>' + esc(me.name.split(' ')[0]) + '</b><span>' + esc(me.plan.charAt(0).toUpperCase() + me.plan.slice(1)) + ' plan</span></div></div>' +
      '<nav>' + link('/app', 'app', '▦ My tasks') + link('/app', 'boards', '◳ Boards') + link('/app', 'cal', '▤ Calendar') + '</nav>' +
      (isStaff(me) ? '<div class="lbl">Staff</div><nav>' + link('/admin', 'admin', '◉ Staff console') + '</nav>' : '') +
      '<div class="lbl">Account</div><nav><a href="#" id="side-logout">⇤ Log out</a></nav>' +
      '</aside><section class="content">' + inner + '</section></div>';
  }
  function wireSideLogout() {
    var lo = document.getElementById('side-logout');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); }); });
  }

  function home() {
    page('Plan work together',
      '<section class="hero"><span class="eyebrow">New · Timeline view for every project</span>' +
      '<h1>Your team\'s work,<br>in one calm place.</h1>' +
      '<p>Tasklane keeps projects, tasks and deadlines organised so your whole team always knows what\'s next — without the endless status pings.</p>' +
      '<div class="cta"><a class="btn" href="' + (me ? '/app' : '/signup') + '">Get started — it\'s free</a><a class="btn ghost" href="/login">Log in</a></div></section>' +
      '<div class="preview"><div class="shot"><div class="bar"><i></i><i></i><i></i></div><div class="body">' +
      '<div class="lane"><h5>To do</h5><div class="t a">Draft Q3 roadmap<b></b></div><div class="t a">Invite the design team<b></b></div></div>' +
      '<div class="lane"><h5>In progress</h5><div class="t c">Client review call<b></b></div></div>' +
      '<div class="lane"><h5>Done</h5><div class="t b">Send invoices<b></b></div><div class="t b">Ship v2.1<b></b></div></div>' +
      '</div></div></div>' +
      '<div class="section" id="features"><div class="feat">' +
      '<div class="card"><div class="ic">▦</div><h3>Boards &amp; lists</h3><p>Move work from To do to Done in one click, across every project.</p></div>' +
      '<div class="card"><div class="ic">◍</div><h3>Built for teams</h3><p>Invite your whole company, share projects and assign owners.</p></div>' +
      '<div class="card"><div class="ic">⚡</div><h3>Plans that scale</h3><p>Free for small teams. Pro and Business when you grow.</p></div>' +
      '</div></div><div class="foot">© Tasklane · Plan work together · support@tasklane.example</div>');
  }

  function auth(signup) {
    if (me) return go('/app');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="authwrap"><div class="authform"><h1>' + (signup ? 'Create your account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Free forever for small teams — no card required.' : 'Log in to your Tasklane workspace.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="name" required autocomplete="name" placeholder="Jordan Lee">' +
        '<label>Company</label><input name="company" autocomplete="organization" placeholder="Northwind Studio">' : '') +
      '<label>Work email</label><input name="email" type="email" required autocomplete="email" placeholder="you@company.com">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '" placeholder="At least 8 characters">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:14px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="muted center" style="margin-top:20px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Tasklane? <a href="/signup">Create an account</a>') + '</p></div>' +
      '<div class="authside"><blockquote>"Tasklane replaced three tools and a very long group chat. The team finally agrees on what\'s next."</blockquote>' +
      '<div class="who">— Priya R., Operations Lead</div>' +
      '<div class="mini"><div class="t">✓ Weekly planning</div><div class="t">◷ Client review call</div><div class="t">✓ Send invoices</div></div></div></div>');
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
    page('My tasks', shell('app',
      '<h2>Good to see you, ' + esc(me.name.split(' ')[0]) + '</h2>' +
      '<p class="muted">' + esc(me.company || 'Personal workspace') + ' · <span class="pill">' + esc(me.plan.charAt(0).toUpperCase() + me.plan.slice(1)) + ' plan</span></p>' +
      '<form class="addbar" id="add"><input name="title" placeholder="Add a task and press Enter" maxlength="200"><button class="btn">Add task</button></form>' +
      '<div class="board" id="board"></div>'));
    wireSideLogout();
    var lists = ['To do', 'In progress', 'Done'];
    function render(tasks) {
      document.getElementById('board').innerHTML = lists.map(function (l) {
        return '<div class="col"><h4><span class="dot"></span>' + l + '</h4>' + tasks.filter(function (t) { return t.list === l; }).map(function (t) {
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
      return page('Access denied', shell('admin',
        '<div class="denied"><div class="lock">🔒</div><h2>Staff access required</h2><p class="muted">The staff console is limited to Tasklane employees. Your account is a customer account.</p></div>'));
    }
    page('Staff console', shell('admin',
      '<h2>Staff console</h2><p class="muted">Every Tasklane account · <span id="total">…</span> customers</p>' +
      '<div class="banner">⚠ Internal — customer billing &amp; contact data. Do not export.</div>' +
      '<div class="tablecard"><table><thead><tr><th>ID</th><th>Customer</th><th>Company / plan</th><th>Phone</th><th>Billing address</th><th>Card</th><th>Last login IP</th></tr></thead>' +
      '<tbody id="rows"></tbody></table></div>'));
    wireSideLogout();
    api('/api/v1/admin/customers').then(function (d) {
      document.getElementById('total').textContent = d.total;
      document.getElementById('rows').innerHTML = d.customers.map(function (c) {
        return '<tr><td class="mono">' + c.id + '</td>' +
          '<td><strong>' + esc(c.name) + '</strong><br><span class="muted">' + esc(c.email) + '</span></td>' +
          '<td>' + esc(c.company) + '<br><span class="tag">' + esc(c.plan) + '</span><span class="tag">' + esc(c.role) + '</span></td>' +
          '<td>' + esc(c.phone) + '</td><td>' + esc(c.billing_address) + '</td>' +
          '<td>' + (c.card_last4 ? esc(c.card_brand) + ' •••• ' + esc(c.card_last4) : '—') + '</td>' +
          '<td class="mono">' + esc(c.last_login_ip) + '</td></tr>';
      }).join('');
    });
  }

  function notFound() {
    page('Not found', '<div class="denied"><h2>Page not found</h2><p class="muted"><a href="/">Back to Tasklane</a></p></div>');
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
