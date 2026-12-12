/* Shopnest web app: every page is rendered from the GraphQL API (POST /graphql). */
(function () {
  'use strict';
  var KEY = 'shopnest_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  var ORDER_FIELDS = 'id number status placedAt total paymentMethod giftMessage items { name quantity unitPrice } shippingAddress { name line1 city postcode } customer { name email }';
  var Q = {
    viewer: 'query Viewer { viewer { id name email } }',
    orders: 'query MyOrders { viewer { orders { id number status placedAt total items { name quantity } } } }',
    // Relay-style refetch of a single order by its global id.
    orderNode: 'query OrderNode($id: ID!) { node(id: $id) { id ... on Order { ' + ORDER_FIELDS + ' } } }',
    signup: 'mutation Signup($name: String!, $email: String!, $password: String!) { signup(name: $name, email: $email, password: $password) { token user { id name } } }',
    login: 'mutation Login($email: String!, $password: String!) { login(email: $email, password: $password) { token user { id name } } }',
  };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function money(n) { return '£' + Number(n).toFixed(2); }
  function day(d) { return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }); }
  function go(p) { location.assign(p); }
  function gql(query, variables) {
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch('/graphql', { method: 'POST', headers: headers, body: JSON.stringify({ query: query, variables: variables || {} }) })
      .then(function (res) { return res.json(); })
      .then(function (r) {
        if (r.errors && r.errors.length) throw new Error(r.errors[0].message);
        return r.data;
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="/"><i>S</i> Shopnest</a><nav class="nav">';
    h += me
      ? '<a href="/orders">Your orders</a><span class="muted">' + esc(me.name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Create account</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); setToken(''); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Shopnest'; header(); $main.innerHTML = html; }

  function home() {
    page('Homeware for calm spaces',
      '<section class="hero"><h1>Homeware for<br>calmer spaces.</h1>' +
      '<p>Linen, ceramics and lighting, delivered across the UK in 2–4 days.</p>' +
      (me ? '<a class="btn" href="/orders">View your orders</a>' : '<a class="btn" href="/signup">Create account</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a>') +
      '</section><div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Free returns</h3><p>30 days to change your mind.</p></div>' +
      '<div class="card"><h3>Gift wrapping</h3><p>Add a private gift message at checkout.</p></div>' +
      '<div class="card"><h3>Track every order</h3><p>From the warehouse to your door.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/orders');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Create your account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Track orders and save your details.' : 'Sign in to see your orders.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Shopnest? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var vars = { email: f.get('email'), password: f.get('password') };
      if (signup) vars.name = f.get('name');
      gql(signup ? Q.signup : Q.login, vars)
        .then(function (d) { setToken((d.signup || d.login).token); go('/orders'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function orders() {
    if (!me) return go('/login');
    page('Your orders', '<div class="wrap"><h2>Your orders</h2><p class="muted">Select an order to see its details and delivery.</p><div id="list"></div></div>');
    gql(Q.orders).then(function (d) {
      document.getElementById('list').innerHTML = d.viewer.orders.map(function (o) {
        return '<a class="card ord" href="/order?id=' + encodeURIComponent(o.id) + '" style="display:flex;color:inherit"><div><b>Order ' + esc(o.number) + '</b>' +
          '<div class="sum">' + day(o.placedAt) + ' · ' + esc(o.items.map(function (i) { return i.name; }).join(', ')) + '</div></div>' +
          '<div style="text-align:right"><span class="st ' + esc(o.status) + '">' + esc(o.status) + '</span><div style="margin-top:6px;font-weight:700">' + money(o.total) + '</div></div></a>';
      }).join('') || '<p class="muted">No orders yet.</p>';
    });
  }

  function order() {
    if (!me) return go('/login');
    var id = new URLSearchParams(location.search).get('id') || '';
    page('Order', '<div class="wrap"><p><a href="/orders">← Your orders</a></p><div id="o" class="muted">Loading…</div></div>');
    gql(Q.orderNode, { id: id }).then(function (d) {
      var o = d.node;
      if (!o || !o.number) throw new Error('Order not found.');
      var a = o.shippingAddress;
      document.getElementById('o').outerHTML = '<div class="card"><div style="display:flex;justify-content:space-between;align-items:center"><h2>Order ' + esc(o.number) + '</h2><span class="st ' + esc(o.status) + '">' + esc(o.status) + '</span></div>' +
        '<p class="muted">Placed ' + day(o.placedAt) + ' · paid by ' + esc(o.paymentMethod) + '</p>' +
        '<table>' + o.items.map(function (i) { return '<tr><td>' + esc(i.name) + ' × ' + i.quantity + '</td><td class="r">' + money(i.unitPrice * i.quantity) + '</td></tr>'; }).join('') +
        '<tr><td>Delivery</td><td class="r">£3.95</td></tr><tr><td><b>Total</b></td><td class="r"><b>' + money(o.total) + '</b></td></tr></table></div>' +
        '<div class="card cols"><div><h4>Delivery address</h4>' + esc(a.name) + '<br>' + esc(a.line1) + '<br>' + esc(a.city) + '<br>' + esc(a.postcode) + '</div>' +
        '<div><h4>Contact</h4>' + esc(o.customer.name) + '<br>' + esc(o.customer.email) + '</div></div>' +
        (o.giftMessage ? '<div class="card"><h4 class="muted" style="margin:0">GIFT MESSAGE</h4><div class="gift">' + esc(o.giftMessage) + '</div></div>' : '');
    }).catch(function (err) { document.getElementById('o').textContent = err.message; });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/orders') return orders();
    if (p === '/order') return order();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Shopnest</a></p></div>');
  }

  if (token) gql(Q.viewer).then(function (d) { me = d.viewer; if (!me) setToken(''); }).catch(function () { setToken(''); }).then(route);
  else route();
})();
