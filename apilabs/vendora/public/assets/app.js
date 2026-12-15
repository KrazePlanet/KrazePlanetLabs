(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('vdr_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }
  function fmtMoney(n) { return '$' + Number(n).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }

  function nav(active) {
    var right = token
      ? '<a href="/invoices">Invoices</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128196;</i> Vendora</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('vdr_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Register as vendor') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to Vendora.' : 'Register your company to submit invoices.') + '</p>' +
      (isLogin ? '' : '<label>Contact name<input id="f-name" placeholder="Your name"></label><label>Company<input id="f-company" placeholder="Company name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Register') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'Not registered? <a href="/signup">Register</a>' : 'Already registered? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) { payload.name = el('f-name').value.trim(); payload.company = el('f-company').value.trim(); }
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('vdr_token', token); go('/invoices');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Supplier invoices.<br>Processed faster.</h1>' +
      '<p>Submit, track and manage your invoices through a secure vendor portal. Instant status updates.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Register as vendor</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Submit invoices</h3><p>Upload invoices directly through the portal for fast processing.</p></div>' +
      '<div class="card"><h3>Real-time status</h3><p>Track whether your invoice is pending, approved or rejected.</p></div>' +
      '<div class="card"><h3>Secure portal</h3><p>All invoices are protected and only visible to you and our finance team.</p></div>' +
      '</div></div>';
  }

  function renderInvoices() {
    if (!token) return go('/login');
    nav('/invoices');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Invoices</h2><button class="btn sm" id="new-btn">+ Submit invoice</button></div>' +
      '<div id="invoice-list"><p class="muted">Loading...</p></div>' +
      '<div id="inv-form" class="card" style="display:none">' +
      '<h3 style="margin:0 0 14px">Submit New Invoice</h3>' +
      '<label>Amount (USD)<input id="inv-amount" type="number" step="0.01" placeholder="1250.00"></label>' +
      '<label>Description<textarea id="inv-desc" placeholder="Description of goods or services provided"></textarea></label>' +
      '<div class="err" id="inv-err"></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="inv-save">Submit</button><button class="btn ghost" id="inv-cancel">Cancel</button></div>' +
      '</div>' +
      '</div>';
    el('new-btn').onclick = function () { el('inv-form').style.display = el('inv-form').style.display === 'none' ? '' : 'none'; };
    el('inv-cancel').onclick = function () { el('inv-form').style.display = 'none'; };
    el('inv-save').onclick = function () {
      var amount = el('inv-amount').value, desc = el('inv-desc').value.trim();
      if (!amount) return el('inv-err').textContent = 'Amount required';
      req('POST', '/api/v1/invoices', { amount: parseFloat(amount), description: desc }).then(function (d) {
        if (d.error) return el('inv-err').textContent = d.error.message;
        el('inv-form').style.display = 'none'; el('inv-amount').value = ''; el('inv-desc').value = '';
        loadInvoices();
      });
    };
    loadInvoices();
  }

  function loadInvoices() {
    req('GET', '/api/v1/invoices').then(function (d) {
      var invs = d.invoices || [];
      if (!invs.length) { el('invoice-list').innerHTML = '<p class="muted">No invoices yet.</p>'; return; }
      el('invoice-list').innerHTML = invs.map(function (inv) {
        var canApprove = inv.status === 'pending';
        return '<div class="inv-row">' +
          '<div class="inv-info">' +
          '<div class="inum">' + h(inv.invoice_number) + '</div>' +
          '<div class="imeta">' + h(inv.description||'') + '</div>' +
          '</div>' +
          '<div class="row">' +
          '<div class="inv-amount">' + fmtMoney(inv.amount) + '</div>' +
          '<span class="badge ' + h(inv.status) + '">' + h(inv.status) + '</span>' +
          (canApprove ? '<button class="btn sm" data-approve="' + inv.id + '">Approve</button>' : '') +
          '</div></div>';
      }).join('');
      document.querySelectorAll('[data-approve]').forEach(function (btn) {
        btn.onclick = function () {
          var id = btn.getAttribute('data-approve');
          req('POST', '/api/v1/invoices/' + id + '/approve').then(function (d) {
            if (d.error) return alert(d.error.message);
            loadInvoices();
          });
        };
      });
    });
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email||'') + '" readonly></label>' +
        '<label>Company<input value="' + h(u.company||'') + '" readonly></label>' +
        '<label>Role<input value="' + h(u.role||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/invoices': renderInvoices, '/settings': renderSettings };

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
