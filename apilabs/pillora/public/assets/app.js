/* Pillora web app: every page is rendered from the JSON API. */
(function () {
  'use strict';
  // Web + iOS are on v3. v1 stays up for Android builds < 4.2 until the sunset date.
  var API = '/api/v3';
  var KEY = 'pillora_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var STEPS = ['processing', 'dispatched', 'delivered'];

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function gbp(n) { return '£' + Number(n).toFixed(2); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(API + path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/orders' : '/') + '"><i>✚</i> Pillora</a><nav class="nav">';
    h += me
      ? '<a href="/orders">My orders</a><span class="muted">' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Create account</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Pillora'; header(); $main.innerHTML = html; }

  function home() {
    if (me) return go('/orders');
    page('Your online pharmacy',
      '<section class="hero"><h1>Your prescriptions,<br>delivered discreetly.</h1>' +
      '<p>Pillora is a registered UK online pharmacy. Order repeat prescriptions and everyday medicines, delivered in plain packaging.</p>' +
      '<a class="btn" href="/signup">Create account</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Discreet delivery</h3><p>Plain, unbranded packaging. Nobody knows what is inside.</p></div>' +
      '<div class="card"><h3>Repeat prescriptions</h3><p>We contact your GP for you and send it as soon as it is approved.</p></div>' +
      '<div class="card"><h3>Confidential</h3><p>Your medical information is only ever visible to you and our pharmacists.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/orders');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Create your Pillora account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Order medicines and track deliveries.' : 'Sign in to track your orders.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Pillora? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.full_name = f.get('full_name');
      api('/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/orders'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function orders() {
    if (!me) return go('/login');
    page('My orders', '<div class="wrap"><h2>My orders</h2><p class="muted" style="margin-bottom:18px">Track your deliveries and see past orders.</p><div id="list"><p class="muted">Loading…</p></div></div>');
    api('/orders').then(function (d) {
      document.getElementById('list').innerHTML = d.orders.length ? d.orders.map(function (o) {
        return '<a class="card order" href="/order?id=' + o.id + '"><div><div class="ref">' + esc(o.reference) + '<span class="pill ' + esc(o.status) + '">' + esc(o.status) + '</span></div>' +
          '<div class="it">' + o.items.map(function (i) { return esc(i.name); }).join(', ') + '</div></div>' +
          '<div class="amt">' + gbp(o.total) + '<div class="muted" style="font-weight:400;font-size:12.5px">' + esc(new Date(o.placed_at).toLocaleDateString()) + '</div></div></a>';
      }).join('') : '<p class="muted">No orders yet.</p>';
    });
  }

  function order() {
    if (!me) return go('/login');
    var id = new URLSearchParams(location.search).get('id') || '';
    page('Order', '<div class="wrap" id="ov"><p class="muted">Loading…</p></div>');
    api('/orders/' + encodeURIComponent(id)).then(function (d) {
      var o = d.order;
      var at = STEPS.indexOf(o.status);
      document.getElementById('ov').innerHTML =
        '<p><a href="/orders">← My orders</a></p><h2>Order ' + esc(o.reference) + '<span class="pill ' + esc(o.status) + '">' + esc(o.status) + '</span></h2>' +
        '<p class="muted">Placed ' + esc(new Date(o.placed_at).toLocaleString()) + '</p>' +
        '<div class="card"><h3>Delivery progress</h3><div class="steps">' + STEPS.map(function (s, i) { return '<span class="' + (i <= at ? 'on' : '') + '"></span>'; }).join('') + '</div>' +
        '<div class="muted" style="display:flex;justify-content:space-between;margin-top:6px;font-size:12.5px"><span>Processing</span><span>Dispatched</span><span>Delivered</span></div></div>' +
        '<div class="card"><h3>Items</h3><table>' + o.items.map(function (i) { return '<tr><td>' + esc(i.name) + ' <span class="muted">×' + i.quantity + '</span></td><td>' + (i.price ? gbp(i.price) : 'NHS / free') + '</td></tr>'; }).join('') +
        '<tr class="tot"><td>Total</td><td>' + gbp(o.total) + '</td></tr></table></div>' +
        '<div class="grid2"><div class="card"><h3>Delivering to</h3><div>' + esc(o.delivery.name) + '<br>' + esc(o.delivery.line1) + '<br>' + esc(o.delivery.city) + ' ' + esc(o.delivery.postcode) + '</div></div>' +
        '<div class="card"><h3>Payment</h3><div>' + esc(o.payment.brand) + ' ending ' + esc(o.payment.last4) + '</div></div></div>';
    }).catch(function (err) {
      document.getElementById('ov').innerHTML = '<p><a href="/orders">← My orders</a></p><div class="card center" style="padding:40px"><h2>' + esc(err.message) + '</h2></div>';
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/orders') return orders();
    if (p === '/order') return order();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Pillora</a></p></div>');
  }

  if (token) api('/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
