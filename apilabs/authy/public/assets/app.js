/* Authy frontend */
(function () {
  'use strict';
  var KEY = 'authy_token';
  var SESS = 'authy_session';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) { return res.json().catch(function () { return {}; }).then(function (d) { if (!res.ok) throw new Error((d.error && d.error.message) || 'Error'); return d; }); });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }
  function fmt(v) { return (v < 0 ? '-' : '+') + '£' + Math.abs(v).toFixed(2); }
  function fmtDate(d) { return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' }); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/accounts' : '/') + '"><i>A</i> Authy</a><nav class="nav">';
    h += me
      ? '<a href="/accounts">Accounts</a><a href="/settings">' + esc(me.name) + '</a><a href="#" id="lo">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Open account</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('lo');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); setToken(''); localStorage.removeItem(SESS); go('/'); });
  }
  function page(title, html) { document.title = title + ' · Authy'; header(); $main.innerHTML = html; }

  function requireAuth(then) {
    if (!token) return go('/login');
    api('/api/v1/me').then(function (d) { me = d.user; then(); }).catch(function () { setToken(''); go('/login'); });
  }

  function home() {
    if (token) { api('/api/v1/me').then(function (d) { me = d.user; go('/accounts'); }).catch(function () {}); return; }
    page('Secure personal banking',
      '<section class="hero"><h1>Bank with confidence.</h1>' +
      '<p>Authy protects your accounts with two-step login — your password, then a one-time code sent to your email.</p>' +
      '<a class="btn" href="/signup">Open a free account</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Two-step login</h3><p>Enter your password, then verify your identity with a one-time code.</p></div>' +
      '<div class="card"><h3>Instant balance</h3><p>View your Checking and Savings balances at a glance.</p></div>' +
      '<div class="card"><h3>Full history</h3><p>Browse every transaction going back to account opening.</p></div>' +
      '</div></div>');
  }

  function signupPage() {
    page('Open an account',
      '<div class="wrap auth card"><h1>Open a free account</h1>' +
      '<p class="sub">We\'ll set up a Checking and Savings account for you instantly.</p>' +
      '<label>Full name<input id="name" placeholder="Ada Lovelace"></label>' +
      '<label>Email<input id="email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="pwd" type="password" placeholder="Choose a secure password"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">Create account</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">Already have one? <a href="/login">Sign in</a></p></div>');
    document.getElementById('sub').addEventListener('click', function () {
      api('/api/v1/auth/signup', { method: 'POST', body: { name: document.getElementById('name').value, email: document.getElementById('email').value, password: document.getElementById('pwd').value } })
        .then(function () { go('/login'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function loginPage() {
    page('Sign in',
      '<div class="wrap auth card"><h1>Sign in</h1>' +
      '<p class="sub">Step 1 of 2 — enter your password.</p>' +
      '<label>Email<input id="email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="pwd" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">Continue</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">No account? <a href="/signup">Open one</a></p></div>');
    document.getElementById('sub').addEventListener('click', function () {
      api('/api/v1/auth/login', { method: 'POST', body: { email: document.getElementById('email').value, password: document.getElementById('pwd').value } })
        .then(function (d) { localStorage.setItem(SESS, d.session_token); go('/verify'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function verifyPage() {
    var sess = localStorage.getItem(SESS);
    if (!sess) return go('/login');
    page('Verify your identity',
      '<div class="wrap auth card"><h1>Enter your code</h1>' +
      '<p class="sub">Step 2 of 2 — a 4-digit code has been sent to your email.</p>' +
      '<label>One-time code<input id="otp" class="otp-input" placeholder="0000" maxlength="4" autocomplete="one-time-code"></label>' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" id="sub" style="width:100%;margin-top:12px">Verify</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px"><a href="/login">Start over</a></p></div>');
    document.getElementById('sub').addEventListener('click', function () {
      api('/api/v1/auth/verify', { method: 'POST', body: { session_token: sess, otp: document.getElementById('otp').value } })
        .then(function (d) { setToken(d.token); localStorage.removeItem(SESS); me = d.user; go('/accounts'); })
        .catch(function (e) { document.getElementById('err').textContent = e.message; });
    });
  }

  function accountsPage() {
    requireAuth(function () {
      api('/api/v1/accounts').then(function (d) {
        var cards = d.accounts.map(function (a) {
          return '<div class="acct-card" data-aid="' + a.id + '">' +
            '<div class="actype">' + esc(a.account_type) + ' · ' + esc(a.sort_code) + '</div>' +
            '<div class="balance">£' + Number(a.balance).toFixed(2) + '</div>' +
            '<div class="acnum">•••• •••• ' + esc(a.account_number.slice(-4)) + '</div>' +
            '</div>';
        }).join('');
        page('Accounts',
          '<div class="wrap"><h2>Your accounts</h2>' + cards +
          '<div id="txarea"></div></div>');
        document.querySelectorAll('.acct-card').forEach(function (el) {
          el.addEventListener('click', function () {
            var aid = el.getAttribute('data-aid');
            api('/api/v1/accounts/' + aid + '/transactions').then(function (d) {
              var txs = d.transactions.map(function (t) {
                var pos = Number(t.amount) >= 0;
                return '<div class="tx-row"><div><div class="desc">' + esc(t.description) + '</div>' +
                  '<div class="ts">' + fmtDate(t.created_at) + '</div></div>' +
                  '<div class="amt ' + (pos ? 'pos' : 'neg') + '">' + fmt(Number(t.amount)) + '</div></div>';
              }).join('');
              document.getElementById('txarea').innerHTML =
                '<div class="card"><h3 style="margin:0 0 12px">' + esc(d.account.name) + ' — Transactions</h3>' + txs + '</div>';
            });
          });
        });
      });
    });
  }

  function settingsPage() {
    requireAuth(function () {
      page('Settings',
        '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<p><b>Name:</b> ' + esc(me.name) + '</p>' +
        '<p><b>Email:</b> ' + esc(me.email) + '</p>' +
        '<p class="muted" style="font-size:13px">Two-step login is active on this account.</p>' +
        '</div></div>');
    });
  }

  function route() {
    var p = location.pathname;
    if (p === '/' || p === '') return home();
    if (p === '/login') return loginPage();
    if (p === '/signup') return signupPage();
    if (p === '/verify') return verifyPage();
    if (p === '/accounts') return accountsPage();
    if (p === '/settings') return settingsPage();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p><a href="/">Home</a></p></div>');
  }
  route();
})();
