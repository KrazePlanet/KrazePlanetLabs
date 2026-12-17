(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('pricefeed_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('pricefeed_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>P</i> Pricefeed</div>' +
      (authed
        ? '<nav class="nav"><a href="#products">Products</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Live product pricing,<br>powered by partners.</h1>' +
      '<p>Pricefeed syncs your store prices from trusted pricing partners in real time.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Partner sync</h3><p>Pull live prices from your preferred partner catalog with one click.</p></div>' +
      '<div class="card"><h3>Promo labels</h3><p>Display partner-sourced promotional labels directly on your storefront.</p></div>' +
      '<div class="card"><h3>Bulk catalog</h3><p>Manage hundreds of SKUs without manual updates.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Pricefeed</p>' +
      '<label>Email</label><input id="em" type="email" placeholder="you@example.com">' +
      '<label>Password</label><input id="pw" type="password" placeholder="••••••••">' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" style="width:100%;margin-top:14px" onclick="doLogin()">Sign in</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">No account? <a href="#signup">Sign up</a></p></div>';
    window.doLogin = function() {
      var em = document.getElementById('em').value, pw = document.getElementById('pw').value;
      api('POST','/api/v1/auth/login',{email:em,password:pw}).then(function(d){
        if (d.error) { document.getElementById('err').textContent = d.error.message; return; }
        token = d.token; user = d.user;
        localStorage.setItem('pricefeed_token', token);
        localStorage.setItem('pricefeed_user', JSON.stringify(user));
        location.hash = '#products';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Pricefeed today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Chen">' +
      '<label>Email</label><input id="em" type="email" placeholder="you@example.com">' +
      '<label>Password</label><input id="pw" type="password" placeholder="8+ characters">' +
      '<div class="err" id="err"></div>' +
      '<button class="btn" style="width:100%;margin-top:14px" onclick="doSignup()">Create account</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">Already have one? <a href="#login">Sign in</a></p></div>';
    window.doSignup = function() {
      var nm = document.getElementById('nm').value, em = document.getElementById('em').value, pw = document.getElementById('pw').value;
      api('POST','/api/v1/auth/signup',{name:nm,email:em,password:pw}).then(function(d){
        if (d.error) { document.getElementById('err').textContent = d.error.message; return; }
        token = d.token; user = d.user;
        localStorage.setItem('pricefeed_token', token);
        localStorage.setItem('pricefeed_user', JSON.stringify(user));
        location.hash = '#products';
      });
    };
  }

  function renderProducts() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px">' +
      '<h2 style="margin:0">Product Catalog</h2>' +
      '<button class="btn sm" onclick="doSync()">Sync from partner</button></div>' +
      '<div class="card" id="plist"><p class="muted">Loading...</p></div>' +
      '<div class="ok" id="sync-ok"></div></div>';
    loadProducts();
    window.doSync = function() {
      document.getElementById('sync-ok').textContent = 'Syncing...';
      api('POST','/api/v1/sync').then(function(d){
        if (d.error) { document.getElementById('sync-ok').textContent = d.error.message; return; }
        document.getElementById('sync-ok').textContent = 'Synced ' + d.synced + ' products.';
        loadProducts();
      });
    };
  }

  function loadProducts() {
    api('GET','/api/v1/products').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var prods = d.products || [];
      if (!prods.length) { document.getElementById('plist').innerHTML = '<p class="muted">No products yet.</p>'; return; }
      var html = '';
      prods.forEach(function(p) {
        html += '<div class="prod-row">' +
          '<div class="prod-icon">' + (p.sku || 'P').charAt(0) + '</div>' +
          '<div class="prod-info"><strong>' + p.name + '</strong>' +
          '<div><span class="price-tag">$' + (p.price || '0.00') + '</span>' +
          // promo_label rendered as innerHTML (intentionally vulnerable to stored XSS)
          '<span class="promo" id="promo-' + p.id + '"></span></div>' +
          '<div class="muted" style="margin-top:4px">' + (p.description || '') + '</div></div></div>';
      });
      document.getElementById('plist').innerHTML = html;
      // Set promo labels as innerHTML (vulnerable step)
      prods.forEach(function(p) {
        var el = document.getElementById('promo-' + p.id);
        if (el && p.promo_label) el.innerHTML = p.promo_label;
      });
    });
  }

  function route() {
    var h = location.hash;
    if (h === '#login') return renderLogin();
    if (h === '#signup') return renderSignup();
    if (h === '#products') return token ? renderProducts() : renderLogin();
    renderHome();
  }

  window.addEventListener('hashchange', route);
  route();
})();
