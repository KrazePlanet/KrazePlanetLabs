(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('payhook_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('payhook_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>W</i> Payhook</div>' +
      (authed
        ? '<nav class="nav"><a href="#dashboard">Dashboard</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Payments, delivered<br>to your dashboard.</h1>' +
      '<p>Payhook receives payment events from your processors and shows them in real time.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Webhook receiver</h3><p>Accept payment events from any processor with a single endpoint.</p></div>' +
      '<div class="card"><h3>Live dashboard</h3><p>See every transaction the moment it arrives.</p></div>' +
      '<div class="card"><h3>Revenue analytics</h3><p>Track totals, currencies and customer activity over time.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Payhook</p>' +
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
        localStorage.setItem('payhook_token', token);
        localStorage.setItem('payhook_user', JSON.stringify(user));
        location.hash = '#dashboard';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Payhook today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Okafor">' +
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
        localStorage.setItem('payhook_token', token);
        localStorage.setItem('payhook_user', JSON.stringify(user));
        location.hash = '#dashboard';
      });
    };
  }

  function renderDashboard() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><h2>Payment Dashboard</h2>' +
      '<div class="stat-grid" id="stats"><div class="stat"><div class="num">—</div><div class="label">Total revenue</div></div>' +
      '<div class="stat"><div class="num">—</div><div class="label">Payments received</div></div></div>' +
      '<div class="card" id="plist"><p class="muted">Loading payments...</p></div></div>';
    api('GET','/api/v1/payments/stats').then(function(d){
      if (d.error) return;
      document.getElementById('stats').innerHTML =
        '<div class="stat"><div class="num">$' + parseFloat(d.total_revenue||0).toFixed(2) + '</div><div class="label">Total revenue</div></div>' +
        '<div class="stat"><div class="num">' + d.payment_count + '</div><div class="label">Payments received</div></div>';
    });
    api('GET','/api/v1/payments').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var pays = d.payments || [];
      if (!pays.length) { document.getElementById('plist').innerHTML = '<p class="muted">No payments yet. Send a webhook to <code>/webhooks/payment</code>.</p>'; return; }
      var html = '';
      pays.forEach(function(p) {
        html += '<div class="pay-row">' +
          '<div class="pay-icon">$</div>' +
          '<div class="pay-info">' +
          '<strong id="cname-' + p.id + '"></strong>' +
          '<div><span class="amount">' + p.currency + ' ' + parseFloat(p.amount).toFixed(2) + '</span>' +
          '<span class="status">' + (p.status || 'completed') + '</span></div>' +
          '<div class="muted">' + (p.payment_id || '') + (p.customer_email ? ' · ' + p.customer_email : '') + '</div>' +
          '</div></div>';
      });
      document.getElementById('plist').innerHTML = html;
      // customer_name rendered as innerHTML (intentionally vulnerable to stored XSS)
      pays.forEach(function(p) {
        var el = document.getElementById('cname-' + p.id);
        if (el) el.innerHTML = p.customer_name || 'Unknown';
      });
    });
  }

  function route() {
    var h = location.hash;
    if (h === '#login') return renderLogin();
    if (h === '#signup') return renderSignup();
    if (h === '#dashboard') return token ? renderDashboard() : renderLogin();
    renderHome();
  }

  window.addEventListener('hashchange', route);
  route();
})();
