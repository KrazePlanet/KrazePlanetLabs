(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('tl_token');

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
      ? '<a href="/marketplace">Market</a><a href="/inventory">Inventory</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128260;</i> TradeLoop</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('tl_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Access the marketplace.' : 'Join TradeLoop with $50 starting wallet.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Apex Trader"></label>') +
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
        token = d.token; localStorage.setItem('tl_token', token); go('/marketplace');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Trade rare items.<br>P2P marketplace.</h1>' +
      '<p>Buy and sell in-game items directly with other players. Every account starts with $50.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Start trading</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>P2P Trading</h3><p>List your items and buy from other players directly.</p></div>' +
      '<div class="card"><h3>6 Rarity Tiers</h3><p>Common, Uncommon, Rare, Epic, Legendary items trade at market value.</p></div>' +
      '<div class="card"><h3>$50 Starting Wallet</h3><p>All new accounts start with $50 in their wallet.</p></div>' +
      '</div></div>';
  }

  function renderMarketplace() {
    if (!token) return go('/login');
    nav('/marketplace');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Marketplace</h2><span id="wallet-badge"></span></div>' +
      '<div id="trade-list"><p class="muted">Loading...</p></div>' +
      '<div class="err" id="buy-err"></div><div id="buy-ok"></div>' +
      '</div>';

    req('GET', '/api/v1/me').then(function (d) {
      if (d.user) el('wallet-badge').innerHTML = '<span class="wallet-pill">Wallet: ' + fmt(d.user.wallet_balance) + '</span>';
    });

    req('GET', '/api/v1/marketplace').then(function (d) {
      var trades = d.trades || [];
      if (!trades.length) { el('trade-list').innerHTML = '<p class="muted">No listings yet.</p>'; return; }
      el('trade-list').innerHTML = trades.map(function (t) {
        return '<div class="trade-card">' +
          '<div class="item-name">' + h(t.item_name || '') + '<span class="rarity-' + h(t.rarity || 'common') + '">' + (t.rarity || 'common') + '</span></div>' +
          '<div class="seller">Seller: ' + h(t.seller_name || '') + '</div>' +
          '<p style="margin:0 0 12px;color:var(--muted);font-size:13px">' + h(t.description || '') + '</p>' +
          '<div class="row" style="justify-content:space-between">' +
          '<span class="price-tag">' + fmt(t.price) + '</span>' +
          '<button class="btn sm" data-tid="' + t.id + '">Buy</button>' +
          '</div></div>';
      }).join('');
      document.querySelectorAll('button[data-tid]').forEach(function (btn) {
        btn.onclick = function () {
          var tid = btn.getAttribute('data-tid');
          btn.disabled = true; btn.textContent = '…';
          req('POST', '/api/v1/trades/' + tid + '/accept').then(function (d) {
            btn.disabled = false; btn.textContent = 'Buy';
            el('buy-err').textContent = '';
            if (d.error) { el('buy-err').textContent = d.error.message; return; }
            el('buy-ok').innerHTML = '<p style="color:#16a34a;font-size:14px">Bought ' + h(d.item) + ' for ' + fmt(d.price) + '! Wallet: ' + fmt(d.new_balance) + '</p>';
            el('wallet-badge').innerHTML = '<span class="wallet-pill">Wallet: ' + fmt(d.new_balance) + '</span>';
            renderMarketplace();
          });
        };
      });
    });
  }

  function renderInventory() {
    if (!token) return go('/inventory');
    nav('/inventory');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Your Inventory</h2></div>' +
      '<div id="inv-list"><p class="muted">Loading...</p></div>' +
      '<div class="card" style="margin-top:20px"><h3 style="margin:0 0 12px">List an item for sale</h3>' +
      '<label>Item ID<input id="sell-id" placeholder="123" type="number"></label>' +
      '<label>Price ($)<input id="sell-price" placeholder="10.00" type="number" step="0.01"></label>' +
      '<div class="err" id="sell-err"></div>' +
      '<button class="btn sm" id="sell-btn" style="margin-top:12px">List for sale</button>' +
      '</div></div>';

    req('GET', '/api/v1/items').then(function (d) {
      var items = d.items || [];
      if (!items.length) { el('inv-list').innerHTML = '<p class="muted">No items in inventory.</p>'; return; }
      el('inv-list').innerHTML = items.map(function (it) {
        return '<div class="card" style="display:flex;justify-content:space-between;align-items:center;padding:14px 18px;margin-bottom:8px">' +
          '<div><div style="font-weight:700">' + h(it.name) + '<span class="rarity-' + h(it.rarity) + '" style="margin-left:8px;font-size:12px;font-weight:700">' + h(it.rarity) + '</span></div>' +
          '<div class="muted" style="font-size:12px">ID: ' + it.id + '</div></div>' +
          '</div>';
      }).join('');
    });

    el('sell-btn').onclick = function () {
      var itemId = el('sell-id').value;
      var price = el('sell-price').value;
      if (!itemId || !price) return el('sell-err').textContent = 'Item ID and price required';
      req('POST', '/api/v1/trades', { item_id: parseInt(itemId), price: parseFloat(price) }).then(function (d) {
        if (d.error) { el('sell-err').textContent = d.error.message; return; }
        el('sell-err').textContent = '';
        el('sell-id').value = ''; el('sell-price').value = '';
        el('inv-list').innerHTML = '<p style="color:#16a34a;font-size:14px">Listed successfully!</p>';
      });
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name || '') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email || '') + '" readonly></label>' +
        '<label>Wallet Balance<input value="' + fmt(u.wallet_balance) + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/marketplace': renderMarketplace,
    '/inventory': renderInventory,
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
