(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('pwk_token');

  function req(method, path, body, extraHeaders) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (extraHeaders) { for (var k in extraHeaders) opts.headers[k] = extraHeaders[k]; }
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/issues">Issues</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128736;</i> Patchwork</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('pwk_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to Patchwork.' : 'Join Patchwork to track issues.') + '</p>' +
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
        token = d.token; localStorage.setItem('pwk_token', token); go('/issues');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Bug tracking.<br>Built for teams.</h1>' +
      '<p>Track issues, bugs and tasks across all your projects. Comment, prioritise, and ship.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Issue tracking</h3><p>Log bugs and feature requests with priority levels and assignees.</p></div>' +
      '<div class="card"><h3>Comments</h3><p>Discuss issues with your team and keep all context in one place.</p></div>' +
      '<div class="card"><h3>REST API</h3><p>Full REST API with OpenAPI documentation for integrations.</p></div>' +
      '</div></div>';
  }

  function renderIssues() {
    if (!token) return go('/login');
    nav('/issues');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Issues</h2>' +
      '<button class="btn sm" id="new-btn">+ New issue</button></div>' +
      '<div id="issue-list"><p class="muted">Loading...</p></div>' +
      '<div id="issue-detail" style="display:none" class="card"><button class="btn sm ghost" id="back-btn" style="margin-bottom:12px">← Back</button><div id="detail-body"></div></div>' +
      '</div>';
    el('new-btn').onclick = showNewForm;
    loadIssues();
  }

  function showNewForm() {
    el('main').innerHTML = '<div class="wrap"><button class="btn sm ghost" id="back-btn2" style="margin-bottom:12px">← Back</button>' +
      '<div class="card"><h2 style="margin:0 0 16px">New Issue</h2>' +
      '<label>Title<input id="ni-title" placeholder="Short description of the issue"></label>' +
      '<label>Body<textarea id="ni-body" placeholder="Steps to reproduce, expected vs actual…"></textarea></label>' +
      '<div class="row" style="margin-top:14px"><button class="btn" id="ni-save">Create issue</button><button class="btn ghost" id="ni-cancel">Cancel</button></div>' +
      '<div class="err" id="ni-err"></div></div></div>';
    el('back-btn2').onclick = function () { go('/issues'); };
    el('ni-cancel').onclick = function () { go('/issues'); };
    el('ni-save').onclick = function () {
      var title = el('ni-title').value.trim(), body = el('ni-body').value.trim();
      if (!title) return el('ni-err').textContent = 'Title required';
      req('POST', '/api/v1/issues', { project_id: 1, title: title, body: body }).then(function (d) {
        if (d.error) return el('ni-err').textContent = d.error.message;
        go('/issues');
      });
    };
  }

  function loadIssues() {
    req('GET', '/api/v1/issues').then(function (d) {
      var issues = d.issues || [];
      if (!issues.length) { el('issue-list').innerHTML = '<p class="muted">No issues yet.</p>'; return; }
      el('issue-list').innerHTML = issues.map(function (i) {
        return '<div class="issue-row" data-id="' + i.id + '">' +
          '<div class="issue-dot ' + h(i.status) + '"></div>' +
          '<div class="issue-info">' +
          '<div class="ititle">' + h(i.title) + '</div>' +
          '<div class="imeta">#' + i.id + ' · <span class="badge ' + h(i.priority) + '">' + h(i.priority) + '</span> · ' + h(i.status) + '</div>' +
          '</div></div>';
      }).join('');
      document.querySelectorAll('.issue-row[data-id]').forEach(function (row) {
        row.onclick = function () { showIssue(row.getAttribute('data-id')); };
      });
    });
  }

  function showIssue(id) {
    req('GET', '/api/v1/issues/' + id).then(function (d) {
      if (d.error) return;
      var i = d.issue, comments = d.comments || [];
      el('issue-list').style.display = 'none';
      document.querySelector('#new-btn') && (document.querySelector('#new-btn').style.display = 'none');
      el('back-btn').onclick = function () { el('issue-list').style.display = ''; el('issue-detail').style.display = 'none'; document.querySelector('#new-btn') && (document.querySelector('#new-btn').style.display = ''); };
      el('detail-body').innerHTML = '<h3 style="margin:0 0 8px">' + h(i.title) + '</h3>' +
        '<div class="row" style="margin-bottom:12px">' +
        '<span class="badge ' + h(i.status) + '">' + h(i.status) + '</span>' +
        '<span class="badge ' + h(i.priority) + '">' + h(i.priority) + '</span>' +
        '</div>' +
        '<p style="color:var(--muted);font-size:14px;white-space:pre-wrap">' + h(i.body||'') + '</p>' +
        '<h4 style="margin:16px 0 8px">Comments (' + comments.length + ')</h4>' +
        (comments.length ? comments.map(function(c){ return '<div class="comment"><div class="author">' + h(c.author_name||'User') + '</div>' + h(c.body) + '</div>'; }).join('') : '<p class="muted" style="font-size:13px">No comments yet.</p>') +
        '<div style="margin-top:12px"><textarea id="new-comment" placeholder="Add a comment…" style="width:100%;border:1px solid var(--line);border-radius:10px;padding:10px;font-family:inherit;font-size:14px;resize:vertical"></textarea>' +
        '<button class="btn sm" style="margin-top:8px" id="post-comment">Post comment</button></div>';
      el('issue-detail').style.display = 'block';
      el('post-comment').onclick = function () {
        var body = el('new-comment').value.trim();
        if (!body) return;
        req('POST', '/api/v1/issues/' + id + '/comments', { body: body }).then(function () { showIssue(id); });
      };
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
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/issues': renderIssues, '/settings': renderSettings };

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
