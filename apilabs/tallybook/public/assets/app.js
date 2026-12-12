/* Tallybook web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'tallybook_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function money(n) { return '£' + Number(n).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
  function day(d) { return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }); }
  function go(p) { location.assign(p); }
  function hdrs() { var h = { 'Content-Type': 'application/json' }; if (token) h.Authorization = 'Bearer ' + token; return h; }
  function check(res) {
    return res.json().catch(function () { return {}; }).then(function (data) {
      if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
      return data;
    });
  }
  function api(path, opts) {
    opts = opts || {};
    return fetch(path, { method: opts.method || 'GET', headers: hdrs(), body: opts.body ? JSON.stringify(opts.body) : undefined }).then(check);
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/invoices' : '/') + '"><i>T</i> Tallybook</a><nav class="nav">';
    h += me
      ? '<a href="/invoices">Invoices</a><span class="muted">' + esc(me.business_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Start free</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Tallybook'; header(); $main.innerHTML = html; }

  function home() {
    if (me) return go('/invoices');
    page('Invoicing for small businesses',
      '<section class="hero"><h1>Get paid faster,<br>without the spreadsheet.</h1>' +
      '<p>Tallybook sends, tracks and exports your invoices. Built for tradespeople, studios and freelancers.</p>' +
      '<a class="btn" href="/signup">Start free</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Track every invoice</h3><p>Draft, sent, paid or overdue at a glance.</p></div>' +
      '<div class="card"><h3>Bulk export</h3><p>Send your accountant a CSV of any invoices in one click.</p></div>' +
      '<div class="card"><h3>Private notes</h3><p>Keep notes on each client only your business can see.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/invoices');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Start with Tallybook' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Free for up to 20 invoices a month.' : 'Sign in to your business.') + '</p><form id="f">' +
      (signup ? '<label>Business name</label><input name="business_name" required autocomplete="organization">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Tallybook? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.business_name = f.get('business_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/invoices'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function invoices() {
    if (!me) return go('/login');
    page('Invoices', '<div class="wrap"><div class="head"><div><h2>Invoices</h2><div class="muted">Tick invoices to export them for your accountant.</div></div>' +
      '<div class="tools"><select id="fmt"><option value="csv">CSV</option><option value="json">JSON</option></select>' +
      '<button class="btn" id="exp" disabled>Export selected</button></div></div>' +
      '<div class="card"><table><thead><tr><th><input type="checkbox" id="all"></th><th>Number</th><th>Client</th><th class="hide-m">Due</th><th>Status</th><th class="r">Total</th></tr></thead>' +
      '<tbody id="list"><tr><td colspan="6" class="muted">Loading…</td></tr></tbody></table></div><div id="detail"></div><div class="err" id="xerr"></div></div>');

    function picked() { return [].map.call(document.querySelectorAll('.pick:checked'), function (c) { return Number(c.value); }); }
    function sync() { document.getElementById('exp').disabled = !picked().length; }

    api('/api/v1/invoices').then(function (d) {
      document.getElementById('list').innerHTML = d.invoices.map(function (i) {
        return '<tr class="row" data-id="' + i.id + '"><td><input type="checkbox" class="pick" value="' + i.id + '"></td><td class="num">' + esc(i.number) + '</td>' +
          '<td>' + esc(i.client.name) + '</td><td class="hide-m">' + day(i.due_at) + '</td><td><span class="st ' + esc(i.status) + '">' + esc(i.status) + '</span></td>' +
          '<td class="r">' + money(i.total) + '</td></tr>';
      }).join('') || '<tr><td colspan="6" class="muted">No invoices yet.</td></tr>';
      [].forEach.call(document.querySelectorAll('.pick'), function (c) {
        c.addEventListener('click', function (e) { e.stopPropagation(); });
        c.addEventListener('change', sync);
      });
      [].forEach.call(document.querySelectorAll('tr.row'), function (r) { r.addEventListener('click', function () { show(r.dataset.id); }); });
    });
    document.getElementById('all').addEventListener('change', function (e) {
      [].forEach.call(document.querySelectorAll('.pick'), function (c) { c.checked = e.target.checked; });
      sync();
    });

    function show(id) {
      api('/api/v1/invoices/' + id).then(function (d) {
        var i = d.invoice;
        document.getElementById('detail').innerHTML = '<div class="card detail"><h3>' + esc(i.number) + ' · ' + esc(i.client.name) + '</h3>' +
          '<div class="muted">' + esc(i.client.email) + ' · issued ' + day(i.issued_at) + ' · due ' + day(i.due_at) + '</div>' +
          '<table><thead><tr><th>Item</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th></tr></thead><tbody>' +
          i.items.map(function (x) { return '<tr><td>' + esc(x.description) + '</td><td class="r">' + x.quantity + '</td><td class="r">' + money(x.unit_price) + '</td><td class="r">' + money(x.amount) + '</td></tr>'; }).join('') +
          '<tr><td colspan="3"><b>Total</b></td><td class="r"><b>' + money(i.total) + '</b></td></tr></tbody></table>' +
          (i.private_note ? '<p class="muted"><b>Private note:</b> ' + esc(i.private_note) + '</p>' : '') + '</div>';
      });
    }

    document.getElementById('exp').addEventListener('click', function () {
      var fmt = document.getElementById('fmt').value;
      var xerr = document.getElementById('xerr');
      xerr.textContent = '';
      fetch('/api/v1/invoices/export', { method: 'POST', headers: hdrs(), body: JSON.stringify({ invoice_ids: picked(), format: fmt }) })
        .then(function (res) { return res.ok ? res.blob() : check(res); })
        .then(function (blob) {
          var a = document.createElement('a');
          a.href = URL.createObjectURL(blob);
          a.download = 'tallybook-export.' + fmt;
          a.click();
          setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
        })
        .catch(function (err) { xerr.textContent = err.message; });
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/invoices') return invoices();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Tallybook</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
