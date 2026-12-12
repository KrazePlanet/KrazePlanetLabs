/* Roamly web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'roamly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var SYM = { GBP: '£', EUR: '€', USD: '$' };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function money(n, cur) { return (SYM[cur] || '') + Number(n).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function day(d) { return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        if (res.status === 204) return {};
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/trips' : '/') + '"><i>R</i> Roamly</a><nav class="nav">';
    h += me
      ? '<a href="/trips">Trips</a><span class="muted">' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get started</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Roamly'; header(); $main.innerHTML = html; }

  function home() {
    if (me) return go('/trips');
    page('Business travel expenses',
      '<section class="hero"><h1>Expenses that file<br>themselves.</h1>' +
      '<p>Roamly groups every receipt by trip, so expense reports take minutes instead of evenings.</p>' +
      '<a class="btn" href="/signup">Get started</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Organised by trip</h3><p>Flights, hotels and meals in one place per journey.</p></div>' +
      '<div class="card"><h3>Multi-currency</h3><p>Log receipts in pounds, euros or dollars.</p></div>' +
      '<div class="card"><h3>Private to you</h3><p>Only you can see your trips and receipts.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/trips');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Join your team on Roamly' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create your account to start logging trips.' : 'Sign in to your trips.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Work email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Roamly? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.full_name = f.get('full_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/trips'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function trips() {
    if (!me) return go('/login');
    page('Trips', '<div class="wrap"><h2>Your trips</h2><p class="muted">Open a trip to see and add its receipts.</p>' +
      '<form class="card" id="tf"><div class="row2" style="grid-template-columns:2fr 1.4fr auto"><div><label>New trip</label><input name="name" placeholder="e.g. Client visit - Paris" required></div>' +
      '<div><label>Destination</label><input name="destination" required></div><button class="btn">Add trip</button></div><div class="err" id="terr"></div></form>' +
      '<div class="grid" id="grid"></div></div>');
    api('/api/v1/trips').then(function (d) {
      document.getElementById('grid').innerHTML = d.trips.map(function (t) {
        return '<div class="card trip" data-id="' + t.id + '"><h3>' + esc(t.name) + '</h3><div class="muted">' + esc(t.destination) + ' · ' + day(t.starts_on) + '</div>' +
          '<div class="meta"><span>' + t.receipt_count + ' receipt' + (t.receipt_count === 1 ? '' : 's') + '</span><span class="st ' + esc(t.status) + '">' + esc(t.status) + '</span></div></div>';
      }).join('') || '<p class="muted">No trips yet.</p>';
      [].forEach.call(document.querySelectorAll('.trip'), function (el) { el.addEventListener('click', function () { go('/trip?id=' + el.dataset.id); }); });
    });
    document.getElementById('tf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      api('/api/v1/trips', { method: 'POST', body: { name: f.get('name'), destination: f.get('destination') } })
        .then(function (d) { go('/trip?id=' + d.trip.id); })
        .catch(function (err) { document.getElementById('terr').textContent = err.message; });
    });
  }

  function trip() {
    if (!me) return go('/login');
    var id = Number(new URLSearchParams(location.search).get('id')) || 0;
    page('Trip', '<div class="wrap"><p><a href="/trips">← All trips</a></p><div id="th"></div>' +
      '<div class="card"><table><thead><tr><th>Merchant</th><th>Category</th><th class="r">Amount</th><th></th></tr></thead><tbody id="list"></tbody></table></div>' +
      '<div id="detail"></div>' +
      '<form class="card" id="rf"><b>Add a receipt</b><div class="row2"><div><label>Merchant</label><input name="merchant" required></div>' +
      '<div><label>Category</label><select name="category"><option>lodging</option><option>flights</option><option>transport</option><option>meals</option><option>other</option></select></div>' +
      '<div><label>Amount</label><input name="amount" type="number" step="0.01" min="0.01" required></div>' +
      '<div><label>Currency</label><select name="currency"><option>GBP</option><option>EUR</option><option>USD</option></select></div></div>' +
      '<label>Note</label><input name="note" maxlength="400"><button class="btn" style="margin-top:12px">Add receipt</button><div class="err" id="rerr"></div></form></div>');

    api('/api/v1/trips/' + id).then(function (d) {
      var t = d.trip;
      document.getElementById('th').innerHTML = '<h2>' + esc(t.name) + '</h2><p class="muted">' + esc(t.destination) + ' · ' + day(t.starts_on) + ' · <span class="st ' + esc(t.status) + '">' + esc(t.status) + '</span></p>';
      load();
    }).catch(function (err) { $main.innerHTML = '<div class="wrap center"><h2>' + esc(err.message) + '</h2><p><a href="/trips">Back to trips</a></p></div>'; });

    function load() {
      api('/api/v1/trips/' + id + '/receipts').then(function (d) {
        document.getElementById('list').innerHTML = d.receipts.map(function (r) {
          return '<tr class="rc" data-r="' + r.id + '"><td>' + esc(r.merchant) + '</td><td>' + esc(r.category) + '</td><td class="r">' + money(r.amount, r.currency) + '</td>' +
            '<td class="r"><button class="btn link sm" data-del="' + r.id + '">Delete</button></td></tr>';
        }).join('') || '<tr><td colspan="4" class="muted">No receipts yet.</td></tr>';
        [].forEach.call(document.querySelectorAll('tr.rc'), function (tr) { tr.addEventListener('click', function () { show(tr.dataset.r); }); });
        [].forEach.call(document.querySelectorAll('[data-del]'), function (b) {
          b.addEventListener('click', function (e) {
            e.stopPropagation();
            if (!confirm('Delete this receipt?')) return;
            api('/api/v1/trips/' + id + '/receipts/' + b.dataset.del, { method: 'DELETE' }).then(function () { document.getElementById('detail').innerHTML = ''; load(); });
          });
        });
      });
    }
    function show(rid) {
      api('/api/v1/trips/' + id + '/receipts/' + rid).then(function (d) {
        var r = d.receipt;
        document.getElementById('detail').innerHTML = '<div class="card detail"><b>Receipt #' + r.id + '</b><dl>' +
          '<dt>Merchant</dt><dd>' + esc(r.merchant) + '</dd><dt>Category</dt><dd>' + esc(r.category) + '</dd>' +
          '<dt>Amount</dt><dd>' + money(r.amount, r.currency) + ' ' + esc(r.currency) + '</dd><dt>Added</dt><dd>' + day(r.created_at) + '</dd>' +
          '<dt>Note</dt><dd>' + (esc(r.note) || '<span class="muted">-</span>') + '</dd></dl></div>';
      });
    }
    document.getElementById('rf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      api('/api/v1/trips/' + id + '/receipts', { method: 'POST', body: { merchant: f.get('merchant'), category: f.get('category'), amount: Number(f.get('amount')), currency: f.get('currency'), note: f.get('note') } })
        .then(function () { e.target.reset(); document.getElementById('rerr').textContent = ''; load(); })
        .catch(function (err) { document.getElementById('rerr').textContent = err.message; });
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/trips') return trips();
    if (p === '/trip') return trip();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Roamly</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
