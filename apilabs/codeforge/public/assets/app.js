/* Codeforge web app: renders each page from the JSON API (/api/v1/*).
   UI only — the API endpoints, payloads and routes are unchanged. */
(function () {
  'use strict';
  var KEY = 'codeforge_token';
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

  function header() {
    var h = '<a class="logo" href="' + (me ? '/dashboard' : '/') + '"><i>&lt;/&gt;</i> Codeforge</a><nav class="nav">';
    h += me
      ? '<a href="/dashboard">Dashboard</a><a href="/explore">Explore</a><span class="handle mono">@' + esc(me.handle) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Sign up</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Codeforge'; header(); $main.innerHTML = html; }

  function repoRow(r) {
    return '<div class="repo"><div class="rh"><a class="rname mono" href="/repo?id=' + r.id + '">◈ ' + esc(r.name) + '</a>' +
      '<span class="vis ' + esc(r.visibility) + '">' + esc(r.visibility) + '</span></div>' +
      '<div class="rd">' + esc(r.description || 'No description provided.') + '</div>' +
      '<div class="rmeta mono"><span>' + esc(r.full_name) + '</span><span>★ ' + r.stars + '</span><span>⑂ ' + esc(r.default_branch) + '</span></div></div>';
  }

  function home() {
    page('Host and ship code',
      '<section class="hero"><div class="term mono"><div class="tbar"><i></i><i></i><i></i><span>~/acme-platform</span></div>' +
      '<div class="tbody"><span class="c1">$</span> git push codeforge main<br><span class="dim">Enumerating objects: 24, done.</span><br>' +
      '<span class="dim">Writing objects: 100% (24/24), done.</span><br><span class="ok">→ deployed to sandbox in 3.1s</span></div></div>' +
      '<div class="herotext"><h1>Where your team<br>ships code.</h1>' +
      '<p>Codeforge hosts your repositories, reviews and releases — public or private — in one fast workspace.</p>' +
      '<div class="cta"><a class="btn" href="' + (me ? '/dashboard' : '/signup') + '">Open your dashboard</a><a class="btn ghost" href="/login">Sign in</a></div></div></section>' +
      '<div class="section"><div class="feat">' +
      '<div class="card"><div class="ic">◈</div><h3>Repositories</h3><p>Public and private repos with files, branches and stars.</p></div>' +
      '<div class="card"><div class="ic">◍</div><h3>Workspaces</h3><p>Everyone on the team can find and collaborate on repos.</p></div>' +
      '<div class="card"><div class="ic">⚡</div><h3>Free to start</h3><p>Unlimited public repos and your first private repo free.</p></div>' +
      '</div></div><div class="foot mono">codeforge · host and ship code · support@codeforge.example</div>');
  }

  function auth(signup) {
    if (me) return go('/dashboard');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="authcol"><div class="card authcard"><h1>' + (signup ? 'Join Codeforge' : 'Sign in to Codeforge') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create your free developer account.' : 'Welcome back.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="name" required autocomplete="name" placeholder="Dev Name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email" placeholder="you@email.com">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '" placeholder="At least 8 characters">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:14px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="alt">' + (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New here? <a href="/signup">Create an account</a>') + '</p></div></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup ? { name: f.get('name'), email: f.get('email'), password: f.get('password') } : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/dashboard'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function dashboard() {
    if (!me) return go('/login');
    page('Dashboard',
      '<div class="wrap"><div class="phead"><div><h2>Your repositories</h2><p class="muted">Owned by <span class="mono">@' + esc(me.handle) + '</span></p></div></div>' +
      '<div id="mine" class="repolist"></div>' +
      '<p class="muted" style="margin-top:22px">Looking for team repositories? <a href="/explore">Explore the acme-platform workspace →</a></p></div>');
    api('/api/v1/repos').then(function (d) {
      document.getElementById('mine').innerHTML = d.repos.length ? d.repos.map(repoRow).join('') : '<p class="muted">You have no repositories yet.</p>';
    });
  }

  function explore() {
    if (!me) return go('/login');
    page('Explore',
      '<div class="wrap"><div class="phead"><div><h2 class="mono">acme-platform</h2><p class="muted">Repositories in your team workspace.</p></div></div>' +
      '<div id="ws" class="repolist"></div></div>');
    api('/api/v1/workspace/repos').then(function (d) { document.getElementById('ws').innerHTML = d.repos.map(repoRow).join(''); });
  }

  function repo() {
    if (!me) return go('/login');
    var id = new URLSearchParams(location.search).get('id') || '';
    page('Repository',
      '<div class="wrap"><div id="head"></div><div id="files"></div>' +
      '<div class="card settings" style="margin-top:18px"><h3>⚙ Repository settings</h3>' +
      '<p class="muted" style="margin:0 0 12px">You have write access to this workspace repository.</p><form id="settings">' +
      '<label>Repository name</label><input name="name" class="mono"><label>Description</label><input name="description">' +
      '<label>Default branch</label><input name="default_branch" class="mono"><div class="toast" id="msg"></div>' +
      '<button class="btn" style="margin-top:14px">Save settings</button></form></div></div>');
    function load() {
      api('/api/v1/repos/' + encodeURIComponent(id)).then(function (d) {
        var r = d.repo;
        document.getElementById('head').innerHTML = '<div class="card repohead"><div class="rname mono">◈ ' + esc(r.full_name) +
          ' <span class="vis ' + esc(r.visibility) + '">' + esc(r.visibility) + '</span></div>' +
          '<div class="rd muted" style="margin-top:6px">' + esc(r.description || 'No description provided.') + '</div>' +
          '<div class="rmeta mono" style="margin-top:10px"><span>★ ' + r.stars + '</span><span>⑂ ' + esc(r.default_branch) + '</span>' + (r.can_admin ? '<span class="owner">you own this</span>' : '') + '</div></div>';
        document.getElementById('files').innerHTML = r.files
          ? '<div class="files"><div class="fhead mono">Files</div>' + r.files.map(function (f) { return '<div class="f"><div class="fh mono">▸ ' + esc(f.path) + '</div><pre class="mono">' + esc(f.content) + '</pre></div>'; }).join('') + '</div>'
          : '<div class="locked">🔒 ' + esc(r.files_locked || 'Files are not available.') + '</div>';
        var f = document.getElementById('settings');
        ['name', 'description', 'default_branch'].forEach(function (k) { f[k].value = r[k] || ''; });
      }).catch(function (err) {
        document.getElementById('head').innerHTML = '<div class="locked">' + esc(err.message) + '</div>';
      });
    }
    document.getElementById('settings').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var msg = document.getElementById('msg');
      api('/api/v1/repos/' + encodeURIComponent(id), { method: 'PATCH', body: { name: f.get('name'), description: f.get('description'), default_branch: f.get('default_branch') } })
        .then(function () { msg.className = 'toast ok'; msg.textContent = 'Settings saved.'; load(); })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    load();
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/dashboard') return dashboard();
    if (p === '/explore') return explore();
    if (p === '/repo') return repo();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Codeforge</a></p></div>');
  }

  if (token) api('/api/v1/user').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
