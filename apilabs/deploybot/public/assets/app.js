(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('dbt_token');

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
      ? '<a href="/pipelines">Pipelines</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128640;</i> Deploybot</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('dbt_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to Deploybot.' : 'Create your developer account.') + '</p>' +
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
        token = d.token; localStorage.setItem('dbt_token', token); go('/pipelines');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>CI/CD pipelines.<br>Deploy with confidence.</h1>' +
      '<p>Manage your deployment pipelines, trigger builds and promote services to production.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Build pipelines</h3><p>Connect your repositories and define build, test and deploy steps.</p></div>' +
      '<div class="card"><h3>Environment promotion</h3><p>Promote builds from staging to production with a single click.</p></div>' +
      '<div class="card"><h3>Deployment logs</h3><p>Full deployment history with build logs and health check results.</p></div>' +
      '</div></div>';
  }

  function renderPipelines() {
    if (!token) return go('/login');
    nav('/pipelines');
    el('main').innerHTML = '<div class="wrap"><h2>Pipelines</h2><div id="pipe-list"><p class="muted">Loading...</p></div>' +
      '<div id="pipe-detail" style="display:none" class="card"><button class="btn sm ghost" id="back-btn" style="margin-bottom:12px">← Back</button><div id="detail-body"></div></div>' +
      '</div>';
    el('back-btn').onclick = function () { el('pipe-list').style.display = ''; el('pipe-detail').style.display = 'none'; };
    loadPipelines();
  }

  function loadPipelines() {
    req('GET', '/api/v1/pipelines').then(function (d) {
      var pipes = d.pipelines || [];
      if (!pipes.length) { el('pipe-list').innerHTML = '<p class="muted">No pipelines found.</p>'; return; }
      el('pipe-list').innerHTML = pipes.map(function (p) {
        return '<div class="pipe-row" data-id="' + p.id + '">' +
          '<div class="pipe-info">' +
          '<div class="pname">' + h(p.repo_name||'Pipeline') + ' <span style="font-weight:400;color:var(--muted)">#' + p.id + '</span></div>' +
          '<div class="pmeta">' + h(p.branch) + ' · ' + h(p.owner_name||'') + '</div>' +
          '</div>' +
          '<div class="row">' +
          '<span class="badge ' + h(p.environment) + '">' + h(p.environment) + '</span>' +
          '<span class="badge ' + h(p.status) + '">' + h(p.status) + '</span>' +
          '</div></div>';
      }).join('');
      document.querySelectorAll('.pipe-row[data-id]').forEach(function (row) {
        row.onclick = function () { showPipeline(row.getAttribute('data-id')); };
      });
    });
  }

  function showPipeline(id) {
    req('GET', '/api/v1/pipelines/' + id).then(function (d) {
      if (d.error) return alert(d.error.message);
      var p = d.pipeline, deps = d.deployments || [];
      el('pipe-list').style.display = 'none';
      el('detail-body').innerHTML = '<h3 style="margin:0 0 8px">' + h(p.repo_name||'Pipeline') + ' — ' + h(p.branch) + '</h3>' +
        '<div class="row" style="margin-bottom:14px">' +
        '<span class="badge ' + h(p.environment) + '">' + h(p.environment) + '</span>' +
        '<span class="badge ' + h(p.status) + '">' + h(p.status) + '</span>' +
        '</div>' +
        '<div class="row" style="margin-bottom:16px">' +
        '<button class="btn sm" data-trigger="' + p.id + '">▶ Trigger</button>' +
        (p.environment !== 'production' ? '<button class="btn sm" style="background:#dc2626" data-promote="' + p.id + '">⬆ Promote to production</button>' : '') +
        '</div>' +
        '<h4 style="margin:0 0 8px">Deployment history</h4>' +
        (deps.length ? deps.map(function(dep){
          return '<div class="card" style="padding:12px 14px;margin-bottom:8px">' +
            '<div class="row" style="justify-content:space-between">' +
            '<span class="badge ' + h(dep.status) + '">' + h(dep.status) + '</span>' +
            '<span class="muted" style="font-size:12px">' + h(dep.environment) + ' · ' + h(dep.triggered_by_name||'unknown') + '</span>' +
            '</div>' +
            '<div class="build-log" style="margin-top:8px">' + h(dep.build_log||'') + '</div>' +
            '</div>';
        }).join('') : '<p class="muted" style="font-size:13px">No deployments yet.</p>');
      el('pipe-detail').style.display = '';
      var trigBtn = document.querySelector('[data-trigger]');
      if (trigBtn) trigBtn.onclick = function () {
        req('POST', '/api/v1/pipelines/' + p.id + '/trigger').then(function (r) {
          if (r.error) return alert(r.error.message);
          alert('Pipeline triggered! Deployment #' + r.deployment_id);
          showPipeline(id);
        });
      };
      var promBtn = document.querySelector('[data-promote]');
      if (promBtn) promBtn.onclick = function () {
        if (!confirm('Promote to production?')) return;
        req('POST', '/api/v1/pipelines/' + p.id + '/promote').then(function (r) {
          if (r.error) return alert(r.error.message);
          alert('Promoted to production! Deployment #' + r.deployment_id);
          showPipeline(id);
        });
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
        '<label>Role<input value="' + h(u.role||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/pipelines': renderPipelines, '/settings': renderSettings };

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
