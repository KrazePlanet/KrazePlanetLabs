(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('betaboard_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('betaboard_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>B</i> Betaboard</div>' +
      (authed
        ? '<nav class="nav"><a href="#invoices">Invoices</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Invoicing built for<br>modern freelancers.</h1>' +
      '<p>Betaboard makes it fast to send, track and get paid on professional invoices.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Start free</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Smart invoices</h3><p>Auto-fill client details and payment terms with a single click.</p></div>' +
      '<div class="card"><h3>Payment tracking</h3><p>Know exactly when invoices are opened, due and paid.</p></div>' +
      '<div class="card"><h3>Beta features</h3><p>Early access to bulk invoicing, analytics and more.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Betaboard</p>' +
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
        localStorage.setItem('betaboard_token', token);
        localStorage.setItem('betaboard_user', JSON.stringify(user));
        location.hash = '#invoices';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Betaboard today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Volkov">' +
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
        localStorage.setItem('betaboard_token', token);
        localStorage.setItem('betaboard_user', JSON.stringify(user));
        location.hash = '#invoices';
      });
    };
  }

  function renderInvoices() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Invoices</h2><button class="btn sm" onclick="doNew()">+ New invoice</button></div><div class="card" id="ilist"><p class="muted">Loading...</p></div></div>';
    function load() {
      api('GET','/api/v1/invoices').then(function(d){
        if (d.error) { location.hash='#login'; return; }
        var rows = (d.invoices||[]).map(function(i){
          return '<div class="inv-row"><span>' + i.client_name + '</span>' +
            '<div style="display:flex;gap:10px;align-items:center"><span class="badge">' + i.status + '</span><span class="amount">$' + parseFloat(i.amount).toFixed(2) + '</span></div></div>';
        }).join('');
        document.getElementById('ilist').innerHTML = rows || '<p class="muted">No invoices yet.</p>';
      });
    }
    load();
    window.doNew = function(){
      var client = prompt('Client name?');
      var amount = prompt('Amount ($)?');
      if (!client || !amount) return;
      api('POST','/api/v1/invoices',{client_name:client,amount:parseFloat(amount)}).then(load);
    };
  }

  function route() {
    var h = location.hash.replace('#','') || '';
    if (h === 'login') return renderLogin();
    if (h === 'signup') return renderSignup();
    if (h === 'invoices') return token ? renderInvoices() : renderLogin();
    renderHome();
  }
  window.addEventListener('hashchange', route);
  route();
})();
