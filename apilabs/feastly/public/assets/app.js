/* Feastly web app: renders each page from the JSON API (/api/v1/*).
   UI only — the API endpoints, payloads and routes are unchanged. */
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
          if (!res.ok) { var e = new Error((data.error && data.error.message) || 'Something went wrong.'); e.status = res.status; throw e; }
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/order' : '/') + '"><i>🍴</i> Feastly</a><nav class="nav">';
    h += me
      ? '<a href="/order">Order</a><a href="/orders">My orders</a><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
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
      '<section class="hero"><div><h1>Hungry?<br>Feastly delivers.</h1>' +
      '<p>Order from local kitchens and pay from your Feastly wallet. New accounts start with $25 to spend.</p>' +
      '<div class="cta"><a class="btn" href="' + (me ? '/order' : '/signup') + '">Order now</a><a class="btn ghost" href="/login">Log in</a></div></div>' +
      '<div class="herofan"><div class="fanplate">🍕</div><div class="fanplate">🍔</div><div class="fanplate">🍱</div></div></section>' +
      '<div class="section"><div class="feat">' +
      '<div class="card"><div class="ic">💳</div><h3>$25 to start</h3><p>New accounts get $25 of wallet credit, on us.</p></div>' +
      '<div class="card"><div class="ic">🍽️</div><h3>Local kitchens</h3><p>Pizza, burgers, bowls and more, delivered hot.</p></div>' +
      '<div class="card"><div class="ic">🎟️</div><h3>Promo codes</h3><p>Use <strong>WELCOME5</strong> for 5% off your first order.</p></div>' +
      '</div></div><div class="foot">© Feastly · Food, fast · hello@feastly.example</div>');
  }

  function auth(signup) {
    if (me) return go('/order');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="authcol"><h1>' + (signup ? 'Create your Feastly account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Get $25 of wallet credit to start.' : 'Log in to order food.') + '</p><form class="card" id="f">' +
      (signup ? '<label>Name</label><input name="name" required autocomplete="name" placeholder="Alex Rivera">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email" placeholder="you@email.com">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '" placeholder="At least 8 characters">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:14px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="alt">' + (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Feastly? <a href="/signup">Create an account</a>') + '</p></div>');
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
      '<div class="wrap"><h2>Order food</h2><p class="muted">Add dishes to your basket and check out with your wallet.</p>' +
      '<div class="orderlayout"><section id="menu"></section>' +
      '<aside class="basketside"><div class="wallet"><div class="l">Wallet balance</div><div class="v" id="bal">—</div></div>' +
      '<div class="card basketcard"><h3>Your basket</h3><div id="conf"></div><div id="cart"><p class="empty">Your basket is empty.</p></div>' +
      '<div class="promo"><label>Promo code</label><input id="promo" placeholder="e.g. WELCOME5"></div>' +
      '<div class="sumrow"><span>Subtotal</span><span id="sub">$0.00</span></div>' +
      '<div class="sumrow disc" id="discRow" style="display:none"><span>Discount</span><span id="disc">-$0.00</span></div>' +
      '<div class="total"><span>Total</span><span id="total">$0.00</span></div><div class="toast" id="msg"></div>' +
      '<button class="btn" id="place" style="width:100%;margin-top:6px" disabled>Place order</button></div></aside></div></div>');
    var MENU = [], basket = {};
    function loadMe() { api('/api/v1/me').then(function (d) { document.getElementById('bal').textContent = money(d.user.wallet); }); }
    function render() {
      var ids = Object.keys(basket).filter(function (id) { return basket[id] > 0; });
      var box = document.getElementById('cart'), sub = 0;
      if (!ids.length) { box.innerHTML = '<p class="empty">Your basket is empty.</p>'; }
      else {
        box.innerHTML = ids.map(function (id) {
          var m = MENU.filter(function (x) { return x.id === Number(id); })[0];
          var q = basket[id]; sub += m.price * q;
          return '<div class="bitem"><div><div class="nm">' + m.emoji + ' ' + esc(m.name) + '</div><div class="sub">' + money(m.price) + ' each</div></div>' +
            '<div class="qtyctl"><button data-dec="' + id + '">−</button><span>' + q + '</span><button data-inc="' + id + '">+</button></div></div>';
        }).join('');
        [].forEach.call(box.querySelectorAll('[data-inc]'), function (b) { b.onclick = function () { basket[b.dataset.inc] = (basket[b.dataset.inc] || 0) + 1; render(); }; });
        [].forEach.call(box.querySelectorAll('[data-dec]'), function (b) { b.onclick = function () { basket[b.dataset.dec] = (basket[b.dataset.dec] || 0) - 1; if (basket[b.dataset.dec] <= 0) delete basket[b.dataset.dec]; render(); }; });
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
      var kitchens = [];
      MENU.forEach(function (m) { if (kitchens.indexOf(m.kitchen) < 0) kitchens.push(m.kitchen); });
      document.getElementById('menu').innerHTML = kitchens.map(function (k) {
        var items = MENU.filter(function (m) { return m.kitchen === k; });
        return '<div class="kitchen"><div class="khead"><h3>' + esc(k) + '</h3><span class="pin">📍 25–35 min</span></div><div class="dishes">' +
          items.map(function (m) {
            return '<div class="dish"><div class="em">' + m.emoji + '</div><div class="dmid"><div class="dn">' + esc(m.name) + '</div><div class="dp">' + money(m.price) + '</div></div>' +
              '<div class="dadd"><button class="btn ghost sm" data-add="' + m.id + '">Add +</button></div></div>';
          }).join('') + '</div></div>';
      }).join('');
      [].forEach.call(document.querySelectorAll('[data-add]'), function (b) {
        b.onclick = function () { var id = Number(b.dataset.add); basket[id] = (basket[id] || 0) + 1; render(); };
      });
    });
    document.getElementById('promo').addEventListener('input', render);
    document.getElementById('place').addEventListener('click', function () {
      var msg = document.getElementById('msg');
      var items = Object.keys(basket).filter(function (id) { return basket[id] > 0; }).map(function (id) { return { item_id: Number(id), quantity: basket[id] }; });
      var promo = document.getElementById('promo').value.trim().toUpperCase();
      api('/api/v1/orders', { method: 'POST', body: { items: items, promo_code: promo } })
        .then(function (r) {
          document.getElementById('conf').innerHTML = '<div class="conf">✓ Order ' + esc(r.order.reference) + ' placed · ' + money(r.order.total) + ' charged</div>';
          msg.textContent = ''; basket = {}; document.getElementById('promo').value = ''; render(); loadMe();
        })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    loadMe();
  }

  function orders() {
    if (!me) return go('/login');
    page('My orders', '<div class="wrap" style="max-width:660px"><h2>My orders</h2><p class="muted">Your recent Feastly orders.</p><div id="list" style="margin-top:16px"><p class="muted">Loading…</p></div></div>');
    api('/api/v1/orders').then(function (d) {
      document.getElementById('list').innerHTML = d.orders.length ? d.orders.map(function (o) {
        return '<div class="card ocard"><div class="oh"><b>' + esc(o.reference) + '</b><b>' + money(o.total) + '</b></div>' +
          '<div class="muted" style="font-size:12px;margin:4px 0 6px">' + esc(new Date(o.created_at).toLocaleString()) +
          (Number(o.discount_percent) ? ' · ' + o.discount_percent + '% off' + (o.promo_code ? ' (' + esc(o.promo_code) + ')' : '') : '') + '</div>' +
          (o.items || []).map(function (i) { return '<div class="oline"><span>' + esc(i.name) + ' × ' + i.quantity + '</span><span>' + money(i.price) + '</span></div>'; }).join('') + '</div>';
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
