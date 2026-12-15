(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('rx_token');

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
      ? '<a href="/renders">Renders</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127802;</i> RenderX</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('rx_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Back to rendering.' : 'Fetch and render any URL.') + '</p>' +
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
        token = d.token; localStorage.setItem('rx_token', token); go('/renders');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Render any URL.<br>Get the content.</h1>' +
      '<p>Server-side URL fetcher with security validation. Returns full page content and metadata.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Full Content</h3><p>Returns HTTP status, content-type, and the full response body.</p></div>' +
      '<div class="card"><h3>Security Checks</h3><p>Validates URLs against a blocklist before fetching.</p></div>' +
      '<div class="card"><h3>Render History</h3><p>All renders are saved with their response bodies.</p></div>' +
      '</div></div>';
  }

  function renderRenders() {
    if (!token) return go('/login');
    nav('/renders');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Render URL</h2><span id="plan-badge"></span></div>' +
      '<div class="card">' +
      '<label>URL to render<input id="render-url" type="text" placeholder="https://example.com"></label>' +
      '<div class="muted" style="font-size:12px;margin-top:4px">The server validates the initial URL. Private IP ranges and loopback addresses are blocked.</div>' +
      '<div class="err" id="render-err"></div>' +
      '<button class="btn" style="margin-top:12px" id="render-btn">Render</button>' +
      '</div>' +
      '<div id="render-result" style="margin-top:14px"></div>' +
      '<h2 style="margin:24px 0 12px">Recent Renders</h2>' +
      '<div id="render-history"><p class="muted">Loading…</p></div>' +
      '</div>';

    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      if (el('plan-badge')) el('plan-badge').innerHTML = '<span class="plan-pill">Plan: ' + h(u.plan || 'free') + ' · ' + (u.renders_this_month || 0) + ' renders</span>';
    });

    function loadHistory() {
      req('GET', '/api/v1/renders').then(function (d) {
        var renders = d.renders || [];
        if (!renders.length) { el('render-history').innerHTML = '<p class="muted">No renders yet.</p>'; return; }
        el('render-history').innerHTML = renders.map(function (r) {
          return '<div class="render-row">' +
            '<div class="render-url">' + h(r.url) + '</div>' +
            '<div class="render-meta">' +
            (r.status_code ? 'HTTP ' + r.status_code + ' · ' : '') +
            (r.content_type ? h(r.content_type) + ' · ' : '') +
            new Date(r.created_at).toLocaleString() +
            (r.error ? ' · <span style="color:#dc2626">' + h(r.error) + '</span>' : '') +
            '</div></div>';
        }).join('');
      });
    }
    loadHistory();

    el('render-btn').onclick = function () {
      var url = el('render-url').value.trim();
      if (!url) return el('render-err').textContent = 'Enter a URL';
      el('render-btn').disabled = true; el('render-btn').textContent = 'Rendering…';
      req('POST', '/api/v1/render', { url: url }).then(function (d) {
        el('render-btn').disabled = false; el('render-btn').textContent = 'Render';
        el('render-err').textContent = '';
        el('render-result').innerHTML = '';
        if (d.error) {
          if (d.error.type === 'blocked_url') {
            el('render-result').innerHTML = '<div class="blocked">&#128683; ' + h(d.error.message) + '</div>';
          } else {
            el('render-err').textContent = d.error.message;
          }
          return;
        }
        el('render-result').innerHTML = '<div class="card">' +
          '<div style="font-weight:700;margin-bottom:6px">Render result</div>' +
          '<div class="muted" style="font-size:13px">URL: ' + h(d.url) + '</div>' +
          (d.final_url !== d.url ? '<div class="muted" style="font-size:13px">Final URL: ' + h(d.final_url) + '</div>' : '') +
          '<div class="muted" style="font-size:13px">Status: ' + (d.status_code || '—') + ' · ' + h(d.content_type || '—') + '</div>' +
          '<div style="font-size:12px;font-weight:600;margin:10px 0 4px">Response Body:</div>' +
          '<div class="body-box">' + h(d.body || '') + '</div>' +
          '</div>';
        loadHistory();
        req('GET', '/api/v1/me').then(function (d) {
          var u = d.user || {};
          if (el('plan-badge')) el('plan-badge').innerHTML = '<span class="plan-pill">Plan: ' + h(u.plan || 'free') + ' · ' + (u.renders_this_month || 0) + ' renders</span>';
        });
      });
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<div style="font-weight:700">' + h(u.name) + '</div><div class="muted">' + h(u.email) + '</div>' +
        '<div style="margin-top:8px"><span class="plan-pill">Plan: ' + h(u.plan || 'free') + '</span></div>' +
        '</div></div>';
    });
  }

  var ROUTES = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/renders': renderRenders,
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
