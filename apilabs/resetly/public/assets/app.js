/* Resetly frontend */
(function () {
  'use strict';
  var KEY = 'resetly_token';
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
    var h = '<a class="logo" href="' + (me ? '/projects' : '/') + '"><i>R</i> Resetly</a><nav class="nav">';
    h += me
      ? '<a href="/projects">Projects</a><a href="/settings">' + esc(me.name) + '</a><a href="#" id="lo">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get started</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('lo');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); api('/api/v1/auth/logout', {method:'POST'}).catch(function(){}); setToken(''); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Resetly'; header(); $main.innerHTML = html; }

  function requireAuth(then) {
    if (!token) return go('/login');
    api('/api/v1/me').then(function (d) { me = d.user; then(); }).catch(function () { setToken(''); go('/login'); });
  }

  function home() {
    if (token) { api('/api/v1/me').then(function (d) { me = d.user; go('/projects'); }).catch(function () {}); return; }
    page('Project & task tracker',
      '<section class="hero"><h1>Projects and tasks,<br>beautifully simple.</h1>' +
      '<p>Resetly keeps your projects and tasks organized. Private projects stay private — only you and your team can see them.</p>' +
      '<a class="btn" href="/signup">Start for free</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Private projects</h3><p>Keep sensitive work private. Share only what you choose.</p></div>' +
      '<div class="card"><h3>Task tracking</h3><p>Track tasks from todo to done with a clean, minimal interface.</p></div>' +
      '<div class="card"><h3>Team collaboration</h3><p>Invite teammates to shared projects and work together in real time.</p></div>' +
      '</div></div>');
  }

  function authPage(isLogin) {
    var title = isLogin ? 'Sign in' : 'Create account';
    page(title,
      '<div class="wrap auth card"><h1>' + title + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back.' : 'Start organizing your projects today.') + '</p>' +
      (isLogin ? '' : '<label>Full name<input id="name" placeholder="Ada Lovelace"></label>') +
      '<label>Email<input id="email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="pwd" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">' + title + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' +
      (isLogin ? 'No account? <a href="/signup">Get started</a> · <a href="/forgot">Forgot password?</a>' : 'Already have one? <a href="/login">Sign in</a>') + '</p></div>');
    document.getElementById('sub').addEventListener('click', function () {
      var body = { email: document.getElementById('email').value, password: document.getElementById('pwd').value };
      if (!isLogin) body.name = document.getElementById('name').value;
      api(isLogin ? '/api/v1/auth/login' : '/api/v1/auth/signup', { method: 'POST', body: body })
        .then(function (d) { setToken(d.token); me = d.user; go('/projects'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function forgotPage() {
    page('Reset your password',
      '<div class="wrap auth card"><h1>Forgot password</h1>' +
      '<p class="sub">Enter your email and we\'ll send a reset token.</p>' +
      '<label>Email<input id="email" type="email" placeholder="you@example.com"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">Send reset token</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px"><a href="/login">Back to sign in</a></p>' +
      '<div id="result"></div></div>');
    document.getElementById('sub').addEventListener('click', function () {
      api('/api/v1/auth/forgot', { method: 'POST', body: { email: document.getElementById('email').value } })
        .then(function (d) {
          document.getElementById('result').innerHTML =
            '<div style="margin-top:16px;padding:12px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;font-size:14px">' +
            '<b>Reset email sent.</b> Token generated at: <code>' + esc(d.sent_at) + '</code>' +
            '<br><small style="color:var(--muted)">Use the numeric token at <a href="/reset">/reset</a>.</small></div>';
        }).catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function resetPage() {
    page('Set new password',
      '<div class="wrap auth card"><h1>Set new password</h1>' +
      '<p class="sub">Enter your email, the numeric reset token, and your new password.</p>' +
      '<label>Email<input id="email" type="email" placeholder="you@example.com"></label>' +
      '<label>Reset token<input id="rtoken" placeholder="e.g. 1718000000" type="number"></label>' +
      '<label>New password<input id="pwd" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">Reset password</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px"><a href="/login">Back to sign in</a></p></div>');
    document.getElementById('sub').addEventListener('click', function () {
      api('/api/v1/auth/reset', { method: 'POST', body: { email: document.getElementById('email').value, token: parseInt(document.getElementById('rtoken').value, 10), new_password: document.getElementById('pwd').value } })
        .then(function () { go('/login'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function projectsPage() {
    requireAuth(function () {
      Promise.all([api('/api/v1/projects'), api('/api/v1/members')]).then(function (results) {
        var projects = results[0].projects;
        var members = results[1].members;
        var rows = projects.length ? projects.map(function (p) {
          return '<div class="proj-row" data-id="' + p.id + '">' +
            '<span class="pname">' + esc(p.name) + '</span>' +
            '<span class="vis-badge ' + esc(p.visibility) + '">' + esc(p.visibility) + '</span></div>';
        }).join('') : '<p class="muted">No projects yet.</p>';
        var memberList = members.map(function (m) {
          return '<div style="font-size:13px;padding:4px 0;border-bottom:1px solid var(--line)">' +
            esc(m.name) + ' — <span style="color:var(--muted)">' + esc(m.email) + '</span></div>';
        }).join('');
        page('Projects',
          '<div class="wrap"><div style="display:grid;grid-template-columns:1fr 260px;gap:20px;align-items:start">' +
          '<div><h2>Projects</h2>' + rows +
          '<div class="card" style="margin-top:16px"><h3 style="margin:0 0 10px">New project</h3>' +
          '<label>Name<input id="pname" placeholder="Project name"></label>' +
          '<label>Visibility<select id="pvis" style="width:100%;padding:10px;border:1px solid #bfdbfe;border-radius:10px;font-size:15px"><option value="private">Private</option><option value="shared">Shared</option></select></label>' +
          '<div class="err" id="perr"></div>' +
          '<button class="btn sm" id="padd" style="margin-top:10px">Create</button></div></div>' +
          '<div><div class="card"><h3 style="margin:0 0 8px">Team members</h3>' + memberList + '</div></div>' +
          '</div></div>');
        document.querySelectorAll('.proj-row').forEach(function (el) {
          el.addEventListener('click', function () {
            var id = el.getAttribute('data-id');
            api('/api/v1/projects/' + id).then(function (d) {
              var tasks = d.tasks.length ? d.tasks.map(function (t) {
                return '<div class="task-row"><span class="status ' + esc(t.status) + '">' + esc(t.status) + '</span> ' + esc(t.title) + '</div>';
              }).join('') : '<p class="muted" style="font-size:14px">No tasks yet.</p>';
              el.insertAdjacentHTML('afterend',
                '<div class="card">' + tasks +
                '<label style="margin-top:10px">New task<input id="ttitle_' + id + '" placeholder="Task title"></label>' +
                '<button class="btn sm" data-padd="' + id + '" style="margin-top:8px">Add task</button></div>');
              el.style.cursor = 'default'; el.onclick = null;
              document.querySelector('[data-padd="' + id + '"]').addEventListener('click', function () {
                api('/api/v1/projects/' + id + '/tasks', { method: 'POST', body: { title: document.getElementById('ttitle_' + id).value } })
                  .then(function () { projectsPage(); }).catch(function (e) { alert(e.message); });
              });
            }).catch(function (e) { alert(e.message); });
          });
        });
        document.getElementById('padd').addEventListener('click', function () {
          api('/api/v1/projects', { method: 'POST', body: { name: document.getElementById('pname').value, visibility: document.getElementById('pvis').value } })
            .then(function () { projectsPage(); }).catch(function (e) { document.getElementById('perr').textContent = e.message; });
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
        '<p class="muted" style="font-size:13px">Forgot your password? <a href="/forgot">Reset it here</a>.</p>' +
        '</div></div>');
    });
  }

  function route() {
    var p = location.pathname;
    if (p === '/' || p === '') return home();
    if (p === '/login') return authPage(true);
    if (p === '/signup') return authPage(false);
    if (p === '/forgot') return forgotPage();
    if (p === '/reset') return resetPage();
    if (p === '/projects') return projectsPage();
    if (p === '/settings') return settingsPage();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p><a href="/">Home</a></p></div>');
  }
  route();
})();
