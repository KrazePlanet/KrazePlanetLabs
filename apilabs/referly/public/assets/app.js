(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('ref_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }
  function fmt(n) { return '$' + parseFloat(n || 0).toFixed(2); }

  function nav(active) {
    var right = token
      ? '<a href="/referrals">Referrals</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128279;</i> Referly</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('ref_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to your account.' : 'Join Referly and earn credit.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      (isLogin ? '' : '<label>Referral code (optional)<input id="f-ref" placeholder="e.g. ALICE123"></label>') +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) {
        payload.name = el('f-name').value.trim();
        var ref = el('f-ref').value.trim();
        if (ref) payload.referral_code = ref;
      }
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('ref_token', token); go('/referrals');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Refer friends.<br>Earn credit.</h1>' +
      '<p>Share your referral code. When a friend signs up and claims their reward, you both earn credit.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Join now</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Share your code</h3><p>Every account gets a unique referral code to share with friends.</p></div>' +
      '<div class="card"><h3>Earn $10</h3><p>Get $10 credit for each friend who signs up with your code and claims their reward.</p></div>' +
      '<div class="card"><h3>Friend earns $5</h3><p>Your referred friend also earns $5 credit when they claim their referral bonus.</p></div>' +
      '</div></div>';
  }

  function renderReferrals() {
    if (!token) return go('/login');
    nav('/referrals');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Referrals</h2><span id="balance-badge"></span></div>' +
      '<div id="ref-code-wrap"></div>' +
      '<div id="claim-wrap"></div>' +
      '<h3 style="margin:20px 0 10px">People you referred</h3>' +
      '<div id="ref-list"><p class="muted">Loading...</p></div>' +
      '</div>';

    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('balance-badge').innerHTML = '<span class="balance-pill">Balance: ' + fmt(u.credit_balance) + '</span>';
      if (u.referral_code) {
        el('ref-code-wrap').innerHTML = '<div class="ref-code-box"><div class="label">Your referral code</div><div class="code">' + h(u.referral_code) + '</div></div>';
      }
    });

    req('GET', '/api/v1/referrals').then(function (d) {
      var list = d.referrals || [];
      var claimSection = '<div class="card" style="margin-bottom:16px"><p style="margin:0 0 10px;font-weight:600">Claim your referral reward</p>' +
        '<p class="muted" style="margin:0 0 12px;font-size:13px">If you signed up with someone\'s referral code, click below to claim your bonus.</p>' +
        '<button class="btn sm" id="claim-btn">Claim reward</button><div class="err" id="claim-err"></div><div class="ok" id="claim-ok"></div></div>';
      el('claim-wrap').innerHTML = claimSection;
      el('claim-btn').onclick = function () {
        el('claim-btn').disabled = true; el('claim-btn').textContent = '…';
        req('POST', '/api/v1/referrals/claim').then(function (d) {
          el('claim-btn').disabled = false; el('claim-btn').textContent = 'Claim reward';
          if (d.error) { el('claim-err').textContent = d.error.message; return; }
          el('claim-ok').textContent = 'Claimed! You earned ' + fmt(d.your_credit) + '. New balance: ' + fmt(d.new_balance);
          req('GET', '/api/v1/me').then(function (m) {
            if (m.user) el('balance-badge').innerHTML = '<span class="balance-pill">Balance: ' + fmt(m.user.credit_balance) + '</span>';
          });
        });
      };
      if (!list.length) { el('ref-list').innerHTML = '<p class="muted">No referrals yet. Share your code!</p>'; return; }
      el('ref-list').innerHTML = list.map(function (r) {
        return '<div class="ref-row"><div><div class="name">' + h(r.referee_name || '') + '</div><div class="meta">' + h(r.referee_email || '') + ' · ' + (r.status || '') + '</div></div>' +
          '<div style="color:var(--brand);font-weight:700">+' + fmt(r.referrer_credit) + '</div></div>';
      }).join('');
    });
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name || '') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email || '') + '" readonly></label>' +
        '<label>Credit Balance<input value="' + fmt(u.credit_balance) + '" readonly></label>' +
        '<label>Your Referral Code<input value="' + h(u.referral_code || '') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/referrals': renderReferrals,
    '/settings': renderSettings,
  };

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
