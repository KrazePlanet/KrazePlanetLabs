(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('legacyapi_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('legacyapi_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>L</i> LegacyAPI</div>' +
      (authed
        ? '<nav class="nav"><a href="#orders">My Orders</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Simple e-commerce,<br>powerful API.</h1>' +
      '<p>LegacyAPI gives developers a straightforward REST interface for orders and products.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Order tracking</h3><p>Real-time status updates from pending through delivered.</p></div>' +
      '<div class="card"><h3>REST API v1</h3><p>Clean, versioned endpoints with full OpenAPI documentation.</p></div>' +
      '<div class="card"><h3>Admin portal</h3><p>Role-gated admin routes for managing users and orders.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back</p>' +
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
        localStorage.setItem('legacyapi_token', token);
        localStorage.setItem('legacyapi_user', JSON.stringify(user));
        location.hash = '#orders';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Start using LegacyAPI</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Ferreira">' +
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
        localStorage.setItem('legacyapi_token', token);
        localStorage.setItem('legacyapi_user', JSON.stringify(user));
        location.hash = '#orders';
      });
    };
  }

  function renderOrders() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><h2>My Orders</h2><div class="card" id="olist"><p class="muted">Loading...</p></div></div>';
    api('GET','/api/v1/orders').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var rows = (d.orders||[]).map(function(o){
        return '<div class="order-row"><span>' + o.product + ' × ' + o.quantity + '</span>' +
          '<div style="display:flex;gap:10px;align-items:center"><span class="badge">' + o.status + '</span><strong>$' + parseFloat(o.total).toFixed(2) + '</strong></div></div>';
      }).join('');
      document.getElementById('olist').innerHTML = rows || '<p class="muted">No orders yet.</p>';
    });
  }

  function route() {
    var h = location.hash.replace('#','') || '';
    if (h === 'login') return renderLogin();
    if (h === 'signup') return renderSignup();
    if (h === 'orders') return token ? renderOrders() : renderLogin();
    renderHome();
  }
  window.addEventListener('hashchange', route);
  route();
})();
