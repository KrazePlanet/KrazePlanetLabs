/* Feastly web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'feastly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var PROMO_RATES = { WELCOME5: 5 };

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
    var h = '<a class="logo" href="' + (me ? '/order' : '/') + '"><i>F</i> Feastly</a><nav class="nav">';
    h += me
      ? '<a href="/order">Order</a><a href="/orders">My orders</a><span class="muted">' + esc(me.name) + '</span><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn" href="/signup">Sign up</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Feastly'; header(); $main.innerHTML = html; }

  function home() {
    page('Food, fast',
      '<section class="hero"><h1>Hungry?<br>Feastly delivers.</h1>' +
      '<p>Order from local kitchens and pay from your Feastly wallet. New accounts start with $25 to spend.</p>' +
      '<a class="btn" href="' + (me ? '/order' : '/signup') + '">Order now</a> <a class="btn ghost" href="/login" style="margin-left:8px">Log in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>$25 to start</h3><p>New accounts get $25 of wallet credit.</p></div>' +
      '<div class="card"><h3>Local kitchens</h3><p>Pizza, burgers, bowls and more, delivered hot.</p></div>' +
      '<div class="card"><h3>Promo codes</h3><p>Use <strong>WELCOME5</strong> for 5% off your first order.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/order');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="auth card"><h1>' + (signup ? 'Create your Feastly account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Get $25 of wallet credit to start.' : 'Log in to order food.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Feastly? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup ? { name: f.get('name'), email: f.get('email'), password: f.get('password') } : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/order'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function order() {
    if (!me) return go('/login');
    page('Order',
      '<div class="wrap"><h2>Order food</h2><p class="muted" style="margin-bottom:20px">Add dishes to your basket and check out with your wallet.</p>' +
      '<div class="grid"><div><div id="menu"></div></div><div>' +
      '<div class="card wallet"><div class="lbl">Wallet balance</div><div class="bal" id="bal">—</div></div>' +
      '<div class="card"><h3>Your basket</h3><div class="cart" id="cart"><p class="muted">Your basket is empty.</p></div>' +
      '<label style="margin-top:12px">Promo code</label><input id="promo" placeholder="e.g. WELCOME5" style="text-transform:uppercase">' +
      '<div class="sumrow"><span>Subtotal</span><span id="sub">$0.00</span></div>' +
      '<div class="sumrow" id="discRow" style="display:none;color:var(--ok)"><span>Discount</span><span id="disc">-$0.00</span></div>' +
      '<div class="total"><span>Total</span><span id="total">$0.00</span></div><div class="toast" id="msg"></div>' +
      '<button class="btn" id="place" style="width:100%;margin-top:12px" disabled>Place order</button></div></div></div></div>');
    var MENU = [];
    var basket = {};
    function loadMe() { api('/api/v1/me').then(function (d) { document.getElementById('bal').textContent = money(d.user.wallet); }); }
    function render() {
      var ids = Object.keys(basket).filter(function (id) { return basket[id] > 0; });
      var box = document.getElementById('cart');
      var sub = 0;
      if (!ids.length) {
        box.innerHTML = '<p class="muted">Your basket is empty.</p>';
      } else {
        box.innerHTML = ids.map(function (id) {
          var m = MENU.filter(function (x) { return x.id === Number(id); })[0];
          var q = basket[id];
          sub += m.price * q;
          return '<div class="row"><div><div>' + esc(m.name) + '</div><div class="qty">' + money(m.price) + ' × ' + q + '</div></div>' +
            '<button class="btn ghost sm" data-del="' + id + '">✕</button></div>';
        }).join('');
        [].forEach.call(box.querySelectorAll('[data-del]'), function (b) { b.addEventListener('click', function () { delete basket[b.dataset.del]; render(); }); });
      }
      var rate = PROMO_RATES[document.getElementById('promo').value.trim().toUpperCase()] || 0;
      var disc = sub * rate / 100;
      document.getElementById('sub').textContent = money(sub);
      document.getElementById('discRow').style.display = rate ? 'flex' : 'none';
      document.getElementById('disc').textContent = '-' + money(disc);
      document.getElementById('total').textContent = money(sub - disc);
      document.getElementById('place').disabled = !ids.length;
    }
    api('/api/v1/menu').then(function (d) {
      MENU = d.menu;
      document.getElementById('menu').innerHTML = MENU.map(function (m) {
        return '<div class="dish"><div class="em">' + m.emoji + '</div><div><div class="dn">' + esc(m.name) + '</div><div class="dk">' + esc(m.kitchen) + '</div></div>' +
          '<div class="dp"><div class="price">' + money(m.price) + '</div><button class="btn sm" data-add="' + m.id + '" style="margin-top:6px">Add</button></div></div>';
      }).join('');
      [].forEach.call(document.querySelectorAll('[data-add]'), function (b) {
        b.addEventListener('click', function () { var id = Number(b.dataset.add); basket[id] = (basket[id] || 0) + 1; render(); });
      });
    });
    document.getElementById('promo').addEventListener('input', render);
    document.getElementById('place').addEventListener('click', function () {
      var msg = document.getElementById('msg');
      var items = Object.keys(basket).filter(function (id) { return basket[id] > 0; }).map(function (id) { return { item_id: Number(id), quantity: basket[id] }; });
      var promo = document.getElementById('promo').value.trim().toUpperCase();
      api('/api/v1/orders', { method: 'POST', body: { items: items, promo_code: promo } })
        .then(function (r) {
          msg.className = 'toast ok'; msg.textContent = 'Order ' + r.order.reference + ' placed — ' + money(r.order.total) + ' charged.';
          basket = {}; document.getElementById('promo').value = ''; render(); loadMe();
        })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    loadMe();
  }

  function orders() {
    if (!me) return go('/login');
    page('My orders', '<div class="wrap" style="max-width:640px"><h2>My orders</h2><p class="muted" style="margin-bottom:18px">Your recent Feastly orders.</p><div id="list"><p class="muted">Loading…</p></div></div>');
    api('/api/v1/orders').then(function (d) {
      document.getElementById('list').innerHTML = d.orders.length ? d.orders.map(function (o) {
        return '<div class="card"><div style="display:flex;justify-content:space-between"><strong>' + esc(o.reference) + '</strong><strong>' + money(o.total) + '</strong></div>' +
          '<div class="muted" style="margin:6px 0 10px">' + esc(new Date(o.created_at).toLocaleString()) +
          (Number(o.discount_percent) ? ' · ' + o.discount_percent + '% off' + (o.promo_code ? ' (' + esc(o.promo_code) + ')' : '') : '') + '</div>' +
          (o.items || []).map(function (i) { return '<div class="cart"><div class="row"><div>' + esc(i.name) + ' <span class="qty">× ' + i.quantity + '</span></div><div>' + money(i.price) + '</div></div></div>'; }).join('') +
          '</div>';
      }).join('') : '<p class="muted">No orders yet.</p>';
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/order') return order();
    if (p === '/orders') return orders();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Feastly</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
