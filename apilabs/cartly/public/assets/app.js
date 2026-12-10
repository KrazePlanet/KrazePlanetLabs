/* Cartly web store: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'cartly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function money(n) { return '$' + Number(n).toFixed(2); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/shop' : '/') + '"><i>C</i> Cartly</a><nav class="nav">';
    h += me
      ? '<a href="/shop">Shop</a><a href="/orders">Orders</a><span class="muted">' + esc(me.name) + '</span><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn accent" href="/signup">Create account</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Cartly'; header(); $main.innerHTML = html; }

  function home() {
    page('Gear you actually want',
      '<section class="hero"><h1>Tech, delivered.<br>Pay with store credit.</h1>' +
      '<p>Cartly is the simplest way to shop gadgets. Every new account gets $50 of store credit to spend right away.</p>' +
      '<a class="btn accent" href="' + (me ? '/shop' : '/signup') + '">Start shopping</a> <a class="btn ghost" href="/login" style="margin-left:8px">Log in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>$50 to start</h3><p>New accounts get $50 of store credit on the house.</p></div>' +
      '<div class="card"><h3>Fast checkout</h3><p>One tap from cart to confirmation. No card needed yet.</p></div>' +
      '<div class="card"><h3>Curated gear</h3><p>A tight catalog of things worth buying.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/shop');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="auth card"><h1>' + (signup ? 'Create your Cartly account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Get $50 of store credit to start.' : 'Log in to keep shopping.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn accent" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Cartly? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup ? { name: f.get('name'), email: f.get('email'), password: f.get('password') } : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/shop'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function shop() {
    if (!me) return go('/login');
    page('Shop',
      '<div class="wrap"><h2>Shop</h2><p class="muted" style="margin-bottom:20px">Add gear to your cart and check out with store credit.</p>' +
      '<div class="grid"><div><div class="shelf" id="shelf"></div></div><div>' +
      '<div class="card credit"><div class="lbl">Store credit</div><div class="bal" id="bal">—</div></div>' +
      '<div class="card"><h3>Your cart</h3><div class="cart" id="cart"><p class="muted">Your cart is empty.</p></div>' +
      '<div class="total" id="totalRow" style="display:none"><span>Total</span><span id="total">$0.00</span></div>' +
      '<div class="toast" id="msg"></div><button class="btn accent" id="checkout" style="width:100%;margin-top:12px" disabled>Checkout</button></div></div></div></div>');
    var PRODUCTS = [];
    var cart = {};
    function loadMe() { api('/api/v1/me').then(function (d) { document.getElementById('bal').textContent = money(d.user.store_credit); }); }
    function renderCart() {
      var ids = Object.keys(cart).filter(function (id) { return cart[id] > 0; });
      var box = document.getElementById('cart');
      if (!ids.length) {
        box.innerHTML = '<p class="muted">Your cart is empty.</p>';
        document.getElementById('totalRow').style.display = 'none';
        document.getElementById('checkout').disabled = true;
        return;
      }
      var total = 0;
      box.innerHTML = ids.map(function (id) {
        var p = PRODUCTS.filter(function (x) { return x.id === Number(id); })[0];
        var q = cart[id];
        total += p.price * q;
        return '<div class="row"><div><div>' + esc(p.name) + '</div><div class="qty">' + money(p.price) + ' × ' + q + '</div></div>' +
          '<div><button class="btn ghost sm" data-del="' + id + '">✕</button></div></div>';
      }).join('');
      document.getElementById('total').textContent = money(total);
      document.getElementById('totalRow').style.display = 'flex';
      document.getElementById('checkout').disabled = false;
      [].forEach.call(box.querySelectorAll('[data-del]'), function (b) { b.addEventListener('click', function () { delete cart[b.dataset.del]; renderCart(); }); });
    }
    api('/api/v1/products').then(function (d) {
      PRODUCTS = d.products;
      document.getElementById('shelf').innerHTML = PRODUCTS.map(function (p) {
        return '<div class="prod"><div class="thumb">▣</div><div class="tag">' + esc(p.tag) + '</div><div class="pn">' + esc(p.name) + '</div>' +
          '<div class="pb">' + esc(p.blurb) + '</div><div class="pr"><span class="price">' + money(p.price) + '</span><button class="btn sm" data-add="' + p.id + '">Add</button></div></div>';
      }).join('');
      [].forEach.call(document.querySelectorAll('[data-add]'), function (b) {
        b.addEventListener('click', function () { var id = Number(b.dataset.add); cart[id] = (cart[id] || 0) + 1; renderCart(); });
      });
    });
    document.getElementById('checkout').addEventListener('click', function () {
      var msg = document.getElementById('msg');
      var items = Object.keys(cart).filter(function (id) { return cart[id] > 0; }).map(function (id) { return { product_id: Number(id), quantity: cart[id] }; });
      api('/api/v1/checkout', { method: 'POST', body: { items: items } })
        .then(function (r) {
          msg.className = 'toast ok'; msg.textContent = 'Order ' + r.order.reference + ' placed — ' + money(r.order.total) + ' charged.';
          cart = {}; renderCart(); loadMe();
        })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    loadMe();
  }

  function orders() {
    if (!me) return go('/login');
    page('Orders', '<div class="wrap" style="max-width:640px"><h2>Your orders</h2><p class="muted" style="margin-bottom:18px">Everything you\'ve bought with store credit.</p><div id="list"><p class="muted">Loading…</p></div></div>');
    api('/api/v1/orders').then(function (d) {
      document.getElementById('list').innerHTML = d.orders.length ? d.orders.map(function (o) {
        return '<div class="card"><div style="display:flex;justify-content:space-between"><strong>' + esc(o.reference) + '</strong><strong>' + money(o.total) + '</strong></div>' +
          '<div class="muted" style="margin:6px 0 10px">' + esc(new Date(o.created_at).toLocaleString()) + '</div>' +
          o.items.map(function (i) { return '<div class="cart"><div class="row"><div>' + esc(i.name) + ' <span class="qty">× ' + i.quantity + '</span></div><div>' + money(i.price) + '</div></div></div>'; }).join('') +
          '</div>';
      }).join('') : '<p class="muted">No orders yet.</p>';
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/shop') return shop();
    if (p === '/orders') return orders();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Cartly</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
