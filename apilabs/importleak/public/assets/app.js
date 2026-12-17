(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('importleak_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('importleak_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>I</i> Importleak</div>' +
      (authed
        ? '<nav class="nav"><a href="#orders">Orders</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Marketplace orders,<br>imported automatically.</h1>' +
      '<p>Importleak pulls order data from your marketplace partner and stores receipts for instant access.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Partner import</h3><p>Sync new orders from any marketplace with a single request.</p></div>' +
      '<div class="card"><h3>Receipt access</h3><p>Download detailed receipts for any order in your history.</p></div>' +
      '<div class="card"><h3>Order tracking</h3><p>Monitor status and quantities across all channels.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Importleak</p>' +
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
        localStorage.setItem('importleak_token', token);
        localStorage.setItem('importleak_user', JSON.stringify(user));
        location.hash = '#orders';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Importleak today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Nwosu">' +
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
        localStorage.setItem('importleak_token', token);
        localStorage.setItem('importleak_user', JSON.stringify(user));
        location.hash = '#orders';
      });
    };
  }

  function renderOrders() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px">' +
      '<h2 style="margin:0">My Orders</h2>' +
      '<button class="btn sm" onclick="doImport()">Import from marketplace</button></div>' +
      '<div class="ok" id="msg"></div>' +
      '<div class="card" id="olist"><p class="muted">Loading...</p></div>' +
      '<div id="receipt-out"></div></div>';
    loadOrders();
    window.doImport = function() {
      document.getElementById('msg').textContent = 'Importing from partner...';
      api('POST','/api/v1/orders/import').then(function(d){
        if (d.error) { document.getElementById('msg').textContent = d.error.message; return; }
        document.getElementById('msg').textContent = 'Imported ' + d.imported + ' order(s).';
        loadOrders();
      });
    };
    window.viewReceipt = function(id) {
      document.getElementById('receipt-out').innerHTML = '<p class="muted">Loading receipt...</p>';
      api('GET','/api/v1/receipts/' + id).then(function(d){
        if (d.error) { document.getElementById('receipt-out').innerHTML = '<p class="err">' + d.error.message + '</p>'; return; }
        document.getElementById('receipt-out').innerHTML = '<div class="card"><h3>Receipt — ' + (d.order_ref||'') + '</h3><pre>' + (d.receipt||'') + '</pre></div>';
      });
    };
  }

  function loadOrders() {
    api('GET','/api/v1/orders').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var ords = d.orders || [];
      if (!ords.length) { document.getElementById('olist').innerHTML = '<p class="muted">No orders yet. Click "Import from marketplace" to sync.</p>'; return; }
      var html = '';
      ords.forEach(function(o) {
        html += '<div class="order-row">' +
          '<div class="order-icon">#</div>' +
          '<div class="order-info"><strong>' + (o.product||'Order') + '</strong>' +
          '<div>Ref: <span class="ref">' + (o.order_ref||'') + '</span></div>' +
          '<div class="muted">Qty: ' + (o.quantity||1) + (o.total ? ' · $'+parseFloat(o.total).toFixed(2) : '') + '</div></div>' +
          '<button class="btn sm ghost" onclick="viewReceipt(' + o.id + ')">View receipt</button></div>';
      });
      document.getElementById('olist').innerHTML = html;
    });
  }

  function route() {
    var h = location.hash;
    if (h === '#login') return renderLogin();
    if (h === '#signup') return renderSignup();
    if (h === '#orders') return token ? renderOrders() : renderLogin();
    renderHome();
  }

  window.addEventListener('hashchange', route);
  route();
})();
