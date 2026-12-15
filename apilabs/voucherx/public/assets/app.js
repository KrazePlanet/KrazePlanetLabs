(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('vx_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }
  function fmt(n) { return '$' + parseFloat(n).toFixed(2); }

  function nav(active) {
    var right = token
      ? '<a href="/coupons">Coupons</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127381;</i> VoucherX</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('vx_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Access your coupons.' : 'Join VoucherX.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('vx_token', token); go('/coupons');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Exclusive coupons.<br>Big discounts.</h1>' +
      '<p>Redeem coupon codes and add credit to your account balance.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Instant Credit</h3><p>Coupon balances are added to your account instantly on redemption.</p></div>' +
      '<div class="card"><h3>Welcome Offer</h3><p>New users get a welcome voucher on their first sign-in.</p></div>' +
      '<div class="card"><h3>Flash Promotions</h3><p>Limited-use codes released periodically. First come, first served.</p></div>' +
      '</div></div>';
  }

  function renderCoupons() {
    if (!token) return go('/login');
    nav('/coupons');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Coupons</h2><span id="balance-badge"></span></div>' +
      '<div id="coupon-list"><p class="muted">Loading...</p></div>' +
      '<div id="redeem-msg"></div>' +
      '<div class="card" style="margin-top:20px"><h3 style="margin:0 0 12px">Redemption History</h3><div id="redemption-list"><p class="muted">Loading...</p></div></div>' +
      '</div>';

    req('GET', '/api/v1/me').then(function (d) {
      if (d.user) el('balance-badge').innerHTML = '<span class="balance-pill">Balance: ' + fmt(d.user.balance) + '</span>';
    });

    req('GET', '/api/v1/coupons').then(function (d) {
      var coupons = d.coupons || [];
      if (!coupons.length) { el('coupon-list').innerHTML = '<p class="muted">No coupons available.</p>'; return; }
      el('coupon-list').innerHTML = coupons.map(function (c) {
        var avail = c.max_uses - c.usage_count;
        return '<div class="coupon-row">' +
          '<div><div class="coupon-code">' + h(c.code) + '</div>' +
          '<div class="coupon-meta">' + h(c.description) + ' · ' + avail + '/' + c.max_uses + ' uses left</div></div>' +
          '<div style="display:flex;align-items:center;gap:12px"><span style="font-weight:800;color:var(--brand)">' + fmt(c.discount_amount) + '</span>' +
          '<button class="btn sm" data-code="' + h(c.code) + '"' + (avail <= 0 ? ' disabled style="opacity:0.4"' : '') + '>Redeem</button></div>' +
          '</div>';
      }).join('');
      document.querySelectorAll('button[data-code]').forEach(function (btn) {
        btn.onclick = function () {
          var code = btn.getAttribute('data-code');
          btn.disabled = true; btn.textContent = '…';
          req('POST', '/api/v1/coupons/' + encodeURIComponent(code) + '/redeem').then(function (d) {
            btn.disabled = false; btn.textContent = 'Redeem';
            if (d.error) { el('redeem-msg').innerHTML = '<p class="err">' + h(d.error.message) + '</p>'; return; }
            el('redeem-msg').innerHTML = '<p style="color:#16a34a;font-size:14px">Redeemed ' + h(d.coupon_code) + ' for ' + fmt(d.amount) + '! New balance: ' + fmt(d.new_balance) + '</p>';
            el('balance-badge').innerHTML = '<span class="balance-pill">Balance: ' + fmt(d.new_balance) + '</span>';
            loadRedemptions();
          });
        };
      });
    });

    function loadRedemptions() {
      req('GET', '/api/v1/redemptions').then(function (d) {
        var list = d.redemptions || [];
        if (!list.length) { el('redemption-list').innerHTML = '<p class="muted">No redemptions yet.</p>'; return; }
        el('redemption-list').innerHTML = list.map(function (r) {
          return '<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--line)">' +
            '<div style="font-weight:600">' + h(r.code || '') + '</div>' +
            '<div style="color:var(--brand);font-weight:700">' + fmt(r.amount) + '</div>' +
            '</div>';
        }).join('');
      });
    }
    loadRedemptions();
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name || '') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email || '') + '" readonly></label>' +
        '<label>Balance<input value="' + fmt(u.balance || 0) + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/coupons': renderCoupons,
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
