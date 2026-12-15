(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('px_token');

  function req(method, path, body, extraHeaders) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (extraHeaders) Object.keys(extraHeaders).forEach(function(k){ opts.headers[k] = extraHeaders[k]; });
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/links">My Links</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128279;</i> Proxify</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('px_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to manage your links.' : 'Create a Proxify account.') + '</p>' +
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
        token = d.token; localStorage.setItem('px_token', token); go('/links');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Shorten links.<br>Track every click.</h1>' +
      '<p>Create branded short URLs in seconds. Detailed analytics. Rate-limited API for fair use.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Start for free</a><a class="btn ghost" href="/links">Browse links</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Instant shortening</h3><p>Turn any URL into a clean short link you can share anywhere.</p></div>' +
      '<div class="card"><h3>Click analytics</h3><p>Track clicks with timestamps, referrers and geographic data.</p></div>' +
      '<div class="card"><h3>Rate-limited</h3><p>5 login attempts per minute per IP. Fair use enforced by API.</p></div>' +
      '</div></div>';
  }

  function renderLinks() {
    nav('/links');
    var wrap = '<div class="wrap"><h2>All short links</h2><div id="links-list"><p class="muted">Loading...</p></div>';
    if (token) wrap += '<div class="card" style="margin-top:16px"><h3 style="margin:0 0 12px">New link</h3>' +
      '<label>Destination URL<input id="new-url" placeholder="https://example.com/long-path"></label>' +
      '<label>Label (optional)<input id="new-label" placeholder="My campaign"></label>' +
      '<div class="err" id="new-err"></div>' +
      '<button class="btn sm" style="margin-top:10px" id="new-btn">Create</button></div>';
    wrap += '</div>';
    el('main').innerHTML = wrap;

    req('GET', '/api/v1/links').then(function (d) {
      var links = d.links || [];
      if (!links.length) { el('links-list').innerHTML = '<p class="muted">No links yet.</p>'; return; }
      el('links-list').innerHTML = links.map(function (l) {
        return '<div class="link-row">' +
          '<div class="link-info">' +
          '<div class="slug">/r/' + h(l.slug) + '</div>' +
          '<div class="url">' + h(l.original_url) + '</div>' +
          '<div class="owner">Owner: ' + h(l.owner_email || l.owner_name || '') + ' &nbsp;·&nbsp; ' + (l.click_count || 0) + ' clicks</div>' +
          '</div>' +
          (l.label ? '<span class="tag">' + h(l.label) + '</span>' : '') +
          '</div>';
      }).join('');
    });

    if (token && el('new-btn')) {
      el('new-btn').onclick = function () {
        var url = el('new-url').value.trim(), label = el('new-label').value.trim();
        if (!url) return el('new-err').textContent = 'URL required';
        req('POST', '/api/v1/links', { original_url: url, label: label || undefined }).then(function (d) {
          if (d.error) return el('new-err').textContent = d.error.message;
          go('/links');
        });
      };
    }
  }

  function renderSettings() {
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/links': renderLinks, '/settings': renderSettings };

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
