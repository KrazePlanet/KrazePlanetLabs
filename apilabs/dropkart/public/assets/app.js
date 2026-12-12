/* Dropkart customer web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'dropkart_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var ICONS = { Home: '🏠', Office: '🏢', Work: '🏢' };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function inr(n) { return '₹' + Number(n).toLocaleString('en-IN'); }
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

  function header(active) {
    var h = '<a class="logo" href="' + (me ? '/orders' : '/') + '"><i>D</i> Dropkart</a><nav class="nav">';
    h += me
      ? '<a href="/orders"' + (active === 'orders' ? ' class="on"' : '') + '>Orders</a><a href="/addresses"' + (active === 'addresses' ? ' class="on"' : '') + '>Addresses</a>' +
        '<span class="muted">' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Sign up</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, active, html) { document.title = title + ' · Dropkart'; header(active); $main.innerHTML = html; }

  function home() {
    if (me) return go('/orders');
    page('Groceries in 20 minutes', '',
      '<section class="hero"><h1>Groceries at your door<br>in 20 minutes.</h1>' +
      '<p>Fresh produce, daily essentials and electronics, delivered across Mumbai, Pune and Bengaluru. Save your addresses once and check out in a tap.</p>' +
      '<a class="btn" href="/signup">Get started</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>20-minute delivery</h3><p>Dark stores in every neighbourhood we serve.</p></div>' +
      '<div class="card"><h3>Saved addresses</h3><p>Home, office, parents — switch where it goes at checkout.</p></div>' +
      '<div class="card"><h3>Live re-routing</h3><p>Moved? Edit your address and orders on the way follow you.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/orders');
    page(signup ? 'Sign up' : 'Sign in', '',
      '<div class="auth card"><h1>' + (signup ? 'Create your Dropkart account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Your first order ships free.' : 'Sign in to track your orders.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name"><label>Mobile number</label><input name="phone" required placeholder="+91 98XXX XXXXX" autocomplete="tel">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Dropkart? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) { payload.full_name = f.get('full_name'); payload.phone = f.get('phone'); }
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/orders'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  var STATUS = { out_for_delivery: ['Out for delivery', 'amber'], packed: ['Packed', 'amber'], delivered: ['Delivered', 'grey'] };
  function orders() {
    if (!me) return go('/login');
    page('Orders', 'orders', '<div class="wrap"><div class="head"><div><h2>Your orders</h2><div class="muted">Track deliveries and past orders.</div></div></div><div id="list"><p class="muted">Loading…</p></div></div>');
    api('/api/v1/orders').then(function (d) {
      document.getElementById('list').innerHTML = d.orders.length ? d.orders.map(function (o) {
        var st = STATUS[o.status] || [o.status, 'grey'];
        var to = o.deliver_to;
        return '<div class="card order"><div><div class="ref">' + esc(o.reference) + '<span class="pill ' + st[1] + '">' + st[0] + '</span></div>' +
          '<div class="it">' + esc(o.items) + '</div>' +
          '<div class="to">Deliver to: ' + (to ? esc(to.label) + ' · ' + esc(to.line1) + (to.line2 ? ', ' + esc(to.line2) : '') + ', ' + esc(to.city) + ' ' + esc(to.pincode) : 'address removed') + '</div></div>' +
          '<div class="amt">' + inr(o.total) + '<div class="muted" style="font-weight:400;font-size:12.5px">' + esc(new Date(o.placed_at).toLocaleString()) + '</div></div></div>';
      }).join('') : '<p class="muted">No orders yet.</p>';
    });
  }

  var FORM = [['label', 'Label (Home, Office…)'], ['recipient', 'Recipient name'], ['phone', 'Phone'], ['line1', 'Flat / house, building'], ['line2', 'Street & area'], ['landmark', 'Landmark'], ['city', 'City'], ['state', 'State'], ['pincode', 'PIN code']];
  function formHtml(a) {
    return '<div class="grid2">' + FORM.map(function (f) {
      return '<div><label>' + f[1] + '</label><input name="' + f[0] + '" value="' + esc(a ? a[f[0]] : '') + '"></div>';
    }).join('') + '</div>';
  }
  function readForm(form) { var b = {}; new FormData(form).forEach(function (v, k) { b[k] = v; }); return b; }

  function addresses() {
    if (!me) return go('/login');
    page('Addresses', 'addresses',
      '<div class="wrap"><div class="head"><div><h2>Saved addresses</h2><div class="muted">Orders on the way follow the address you edit.</div></div>' +
      '<button class="btn" id="addBtn">+ Add address</button></div>' +
      '<form class="card" id="addForm" style="display:none"><h3>New address</h3>' + formHtml(null) +
      '<div class="toast" id="addMsg"></div><button class="btn" style="margin-top:10px">Save address</button> <button type="button" class="btn ghost" id="addCancel">Cancel</button></form>' +
      '<div id="list"><p class="muted">Loading…</p></div></div>');
    var cache = [];
    function load() {
      api('/api/v1/addresses').then(function (d) {
        cache = d.addresses;
        document.getElementById('list').innerHTML = cache.map(function (a) {
          return '<div class="card" id="a' + a.address_id + '"><div class="addr"><div class="ic">' + (ICONS[a.label] || '📍') + '</div><div class="body">' +
            '<div class="nm">' + esc(a.label) + (a.is_default ? '<span class="pill">Default</span>' : '') + '</div>' +
            '<div class="ln">' + esc(a.recipient) + ' · ' + esc(a.phone) + '<br>' + esc(a.line1) + (a.line2 ? ', ' + esc(a.line2) : '') +
            (a.landmark ? '<br>' + esc(a.landmark) : '') + '<br>' + esc(a.city) + ', ' + esc(a.state) + ' ' + esc(a.pincode) + '</div></div>' +
            '<div class="acts"><button class="btn ghost sm" data-edit="' + a.address_id + '">Edit</button>' +
            (a.is_default ? '' : '<button class="btn ghost sm" data-def="' + a.address_id + '">Make default</button><button class="btn link sm" data-del="' + a.address_id + '">Delete</button>') +
            '</div></div><div class="slot"></div></div>';
        }).join('') || '<p class="muted">No saved addresses.</p>';
        bind();
      });
    }
    function bind() {
      [].forEach.call(document.querySelectorAll('[data-edit]'), function (b) { b.addEventListener('click', function () { edit(Number(b.dataset.edit)); }); });
      [].forEach.call(document.querySelectorAll('[data-def]'), function (b) {
        b.addEventListener('click', function () { api('/api/v1/addresses/default', { method: 'POST', body: { address_id: Number(b.dataset.def) } }).then(load); });
      });
      [].forEach.call(document.querySelectorAll('[data-del]'), function (b) {
        b.addEventListener('click', function () {
          if (!confirm('Delete this address?')) return;
          api('/api/v1/addresses/delete', { method: 'POST', body: { address_id: Number(b.dataset.del) } }).then(load).catch(function (err) { alert(err.message); });
        });
      });
    }
    function edit(id) {
      var a = cache.filter(function (x) { return x.address_id === id; })[0];
      var slot = document.querySelector('#a' + id + ' .slot');
      if (slot.innerHTML) { slot.innerHTML = ''; return; }
      slot.innerHTML = '<form style="margin-top:14px;border-top:1px solid var(--line);padding-top:6px">' + formHtml(a) +
        '<div class="toast"></div><button class="btn" style="margin-top:10px">Save changes</button></form>';
      var form = slot.querySelector('form');
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var body = readForm(form);
        body.address_id = id;
        var msg = form.querySelector('.toast');
        api('/api/v1/addresses/update', { method: 'PUT', body: body })
          .then(function (r) {
            msg.className = 'toast ok';
            msg.textContent = 'Address updated.' + (r.orders_rerouted ? ' ' + r.orders_rerouted + ' order on the way will be delivered here.' : '');
            setTimeout(load, 1200);
          })
          .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
      });
    }
    var addForm = document.getElementById('addForm');
    document.getElementById('addBtn').addEventListener('click', function () { addForm.style.display = 'block'; });
    document.getElementById('addCancel').addEventListener('click', function () { addForm.style.display = 'none'; });
    addForm.addEventListener('submit', function (e) {
      e.preventDefault();
      var msg = document.getElementById('addMsg');
      api('/api/v1/addresses', { method: 'POST', body: readForm(addForm) })
        .then(function () { addForm.reset(); addForm.style.display = 'none'; load(); })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    load();
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/orders') return orders();
    if (p === '/addresses') return addresses();
    page('Not found', '', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Dropkart</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
