(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('wh_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }
  function ts(d) { return d ? new Date(d).toLocaleString() : '—'; }

  function nav(active) {
    var right = token
      ? '<a href="/dashboard">Dashboard</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127381;</i> Webhookr</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('wh_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Access your store.' : 'Start receiving order webhooks.') + '</p>' +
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
        token = d.token; localStorage.setItem('wh_token', token); go('/dashboard');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Webhook delivery<br>for your store.</h1>' +
      '<p>Register a webhook URL and get real-time order events delivered to any endpoint.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Any Endpoint</h3><p>Register any URL — your server, Slack, Zapier, or anywhere else.</p></div>' +
      '<div class="card"><h3>Delivery Logs</h3><p>See every delivery attempt with status and error codes.</p></div>' +
      '<div class="card"><h3>Test Orders</h3><p>Fire a test order anytime to verify your endpoint is working.</p></div>' +
      '</div></div>';
  }

  function renderDashboard() {
    if (!token) return go('/login');
    nav('/dashboard');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Dashboard</h2><a class="btn sm" href="/settings">Configure webhook</a></div>' +
      '<div id="store-info" class="card"><p class="muted">Loading store…</p></div>' +
      '<h2 style="margin:20px 0 12px">Recent Deliveries</h2>' +
      '<div id="delivery-list"><p class="muted">Loading…</p></div>' +
      '<div style="margin-top:16px"><button class="btn sm ghost" id="test-order-btn">Place test order</button></div>' +
      '<div class="err" id="order-err"></div><div class="ok" id="order-ok"></div>' +
      '</div>';

    req('GET', '/api/v1/store').then(function (d) {
      if (!d.store) return;
      var s = d.store;
      el('store-info').innerHTML = '<div class="row" style="justify-content:space-between">' +
        '<div><div style="font-weight:700;font-size:16px">' + h(s.name) + '</div>' +
        '<div class="muted" style="font-size:13px;margin-top:4px">Webhook: ' + (s.webhook_url ? '<code>' + h(s.webhook_url) + '</code>' : '<em>Not set</em>') + '</div></div>' +
        '</div>';
    });

    function loadDeliveries() {
      req('GET', '/api/v1/deliveries').then(function (d) {
        var deliveries = d.deliveries || [];
        if (!deliveries.length) { el('delivery-list').innerHTML = '<p class="muted">No deliveries yet. Place a test order.</p>'; return; }
        el('delivery-list').innerHTML = '<div class="card">' + deliveries.map(function (d) {
          var badgeClass = d.status === 'delivered' ? 'badge-up' : 'badge-down';
          var errPart = d.error_code ? '<span class="badge badge-err">' + h(d.error_code) + '</span>' : (d.response_code ? '<span class="badge badge-ref">HTTP ' + d.response_code + '</span>' : '');
          return '<div class="delivery-row">' +
            '<div><div style="font-size:13px;font-weight:600">' + h(d.target_url || '') + '</div><div class="muted" style="font-size:12px">' + ts(d.delivered_at) + ' · ' + (d.response_time_ms || 0) + 'ms</div></div>' +
            errPart +
            '<span class="badge ' + badgeClass + '">' + h(d.status) + '</span>' +
            '</div>';
        }).join('') + '</div>';
      });
    }
    loadDeliveries();

    el('test-order-btn').onclick = function () {
      el('test-order-btn').disabled = true; el('test-order-btn').textContent = '…';
      req('POST', '/api/v1/orders', { product: 'Test Product', amount: 9.99, customer_email: 'test@example.com' }).then(function (d) {
        el('test-order-btn').disabled = false; el('test-order-btn').textContent = 'Place test order';
        if (d.error) return el('order-err').textContent = d.error.message;
        el('order-err').textContent = '';
        var wh = d.webhook_delivery;
        if (wh) {
          el('order-ok').textContent = 'Order placed. Delivery status: ' + wh.status + (wh.error_code ? ' (' + wh.error_code + ')' : '') + (wh.response_code ? ' HTTP ' + wh.response_code : '');
        } else {
          el('order-ok').textContent = 'Order placed. No webhook configured.';
        }
        loadDeliveries();
      });
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    el('main').innerHTML = '<div class="wrap"><h2>Store Settings</h2>' +
      '<div class="card" id="settings-card"><p class="muted">Loading…</p></div></div>';

    req('GET', '/api/v1/store').then(function (d) {
      var s = d.store || {};
      el('settings-card').innerHTML =
        '<label>Webhook URL<input id="wh-url" type="url" placeholder="https://your-server.example/webhook" value="' + h(s.webhook_url || '') + '"></label>' +
        '<div class="muted" style="margin-top:6px">The server will POST order events to this URL. No validation applied.</div>' +
        '<div class="err" id="set-err"></div>' +
        '<button class="btn" style="margin-top:14px" id="save-btn">Save</button>';
      el('save-btn').onclick = function () {
        var url = el('wh-url').value.trim();
        req('PUT', '/api/v1/store/webhook', { webhook_url: url }).then(function (d) {
          if (d.error) return el('set-err').textContent = d.error.message;
          el('set-err').style.color = '#16a34a';
          el('set-err').textContent = 'Saved!';
          setTimeout(function () { el('set-err').textContent = ''; el('set-err').style.color = ''; }, 2000);
        });
      };
    });
  }

  var ROUTES = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/dashboard': renderDashboard,
    '/settings': renderSettings,
  };

  function go(path) {
    history.pushState({}, '', path);
    route();
  }

  function route() {
    var path = location.pathname;
    var fn = ROUTES[path];
    if (fn) fn(); else { el('main').innerHTML = '<div class="center"><h2>404</h2><p class="muted">Page not found.</p><a class="btn" href="/">Home</a></div>'; }
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) {
      e.preventDefault(); go(href);
    }
  });
  window.addEventListener('popstate', route);
  route();
})();
