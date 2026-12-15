(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('sr_token');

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
      ? '<a href="/products">Shop</a><a href="/orders">Orders</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127381;</i> Stockrun</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('sr_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to shop.' : 'Join Stockrun.') + '</p>' +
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
        token = d.token; localStorage.setItem('sr_token', token); go('/products');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Flash sales.<br>No limits enforced.</h1>' +
      '<p>Score limited-edition tech at deep discounts. While stocks last.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Start shopping</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Flash Sales</h3><p>Limited stock, massive discounts. Act fast before it sells out.</p></div>' +
      '<div class="card"><h3>500 Credits</h3><p>Every new account starts with 500 credits to spend.</p></div>' +
      '<div class="card"><h3>Instant Orders</h3><p>Your orders are confirmed immediately. No wait time.</p></div>' +
      '</div></div>';
  }

  function renderProducts() {
    if (!token) return go('/login');
    nav('/products');
    el('main').innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Products</h2><span id="credit-badge" class="muted"></span></div>' +
      '<div id="product-list"><p class="muted">Loading...</p></div>' +
      '<div id="buy-msg"></div></div>';

    req('GET', '/api/v1/me').then(function (d) {
      if (d.user) el('credit-badge').innerHTML = '<span class="tag">' + d.user.credits + ' credits</span>';
    });

    req('GET', '/api/v1/products').then(function (d) {
      var products = d.products || [];
      if (!products.length) { el('product-list').innerHTML = '<p class="muted">No products available.</p>'; return; }
      el('product-list').innerHTML = '<div class="product-grid">' + products.map(function (p) {
        return '<div class="product-card">' +
          '<span class="badge ' + h(p.sale_type) + '">' + (p.sale_type === 'flash' ? '&#9889; Flash Sale' : 'Regular') + '</span>' +
          '<h3>' + h(p.name) + '</h3>' +
          '<p style="color:var(--muted);font-size:13px;margin:0 0 8px">' + h(p.description) + '</p>' +
          '<div class="price">' + p.price + ' credits</div>' +
          '<div class="stock">' + p.stock + ' in stock' + (p.max_per_user ? ' · Max ' + p.max_per_user + ' per customer' : '') + '</div>' +
          '<button class="btn sm" data-id="' + p.id + '">Buy now</button>' +
          '</div>';
      }).join('') + '</div>';
      document.querySelectorAll('button[data-id]').forEach(function (btn) {
        btn.onclick = function () {
          var id = btn.getAttribute('data-id');
          btn.disabled = true; btn.textContent = 'Buying…';
          req('POST', '/api/v1/products/' + id + '/buy').then(function (d) {
            btn.disabled = false; btn.textContent = 'Buy now';
            if (d.error) { el('buy-msg').innerHTML = '<p class="err">' + h(d.error.message) + '</p>'; return; }
            el('buy-msg').innerHTML = '<p style="color:#16a34a;font-size:14px">Bought! ' + h(d.product_name) + ' — ' + d.credits_remaining + ' credits left.</p>';
            req('GET', '/api/v1/me').then(function (m) { if (m.user) el('credit-badge').innerHTML = '<span class="tag">' + m.user.credits + ' credits</span>'; });
          });
        };
      });
    });
  }

  function renderOrders() {
    if (!token) return go('/login');
    nav('/orders');
    el('main').innerHTML = '<div class="wrap"><h2>Your Orders</h2><div id="order-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/orders').then(function (d) {
      var orders = d.orders || [];
      if (!orders.length) { el('order-list').innerHTML = '<p class="muted">No orders yet.</p>'; return; }
      el('order-list').innerHTML = orders.map(function (o) {
        return '<div class="card"><div class="row" style="justify-content:space-between">' +
          '<div><div style="font-weight:600">' + h(o.product_name) + '</div><div class="muted">' + (o.ordered_at ? new Date(o.ordered_at).toLocaleDateString() : '') + '</div></div>' +
          '<div style="font-weight:800;color:var(--brand)">' + o.unit_price + ' credits</div>' +
          '</div></div>';
      }).join('');
    });
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name || '') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email || '') + '" readonly></label>' +
        '<label>Credits<input value="' + (u.credits || 0) + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/products': renderProducts,
    '/orders': renderOrders,
    '/settings': renderSettings,
  };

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
