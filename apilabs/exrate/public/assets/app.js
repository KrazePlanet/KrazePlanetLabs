(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('exrate_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('exrate_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>X</i> Exrate</div>' +
      (authed
        ? '<nav class="nav"><a href="#rates">Rates</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Currency rates,<br>always current.</h1>' +
      '<p>Exrate pulls live exchange rates from your partner feeds and makes them available via API.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Partner sync</h3><p>Import rates from any currency data partner with one request.</p></div>' +
      '<div class="card"><h3>Rate analysis</h3><p>Analyze trends across base currencies over any time range.</p></div>' +
      '<div class="card"><h3>Instant conversion</h3><p>Convert any amount between supported currency pairs.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Exrate</p>' +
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
        localStorage.setItem('exrate_token', token);
        localStorage.setItem('exrate_user', JSON.stringify(user));
        location.hash = '#rates';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Exrate today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Vasquez">' +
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
        localStorage.setItem('exrate_token', token);
        localStorage.setItem('exrate_user', JSON.stringify(user));
        location.hash = '#rates';
      });
    };
  }

  function renderRates() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px">' +
      '<h2 style="margin:0">Exchange Rates</h2>' +
      '<div class="row"><button class="btn sm ghost" onclick="doAnalyze()">Analyze</button>' +
      '<button class="btn sm" onclick="doSync()">Sync from partner</button></div></div>' +
      '<div class="ok" id="msg"></div>' +
      '<div class="card" id="rlist"><p class="muted">Loading...</p></div>' +
      '<div id="analysis-out"></div></div>';
    loadRates();
    window.doSync = function() {
      document.getElementById('msg').textContent = 'Syncing rates from partner...';
      api('POST','/api/v1/rates/sync').then(function(d){
        if (d.error) { document.getElementById('msg').textContent = d.error.message; return; }
        document.getElementById('msg').textContent = 'Synced ' + d.synced + ' rate(s).';
        loadRates();
      });
    };
    window.doAnalyze = function() {
      document.getElementById('msg').textContent = 'Running analysis...';
      api('GET','/api/v1/rates/analyze').then(function(d){
        if (d.error) { document.getElementById('msg').textContent = d.error.message; return; }
        document.getElementById('msg').textContent = '';
        var rows = d.analysis || [];
        var html = '<div class="card"><h3>Analysis — base: ' + (d.base_used || '') + ' (' + rows.length + ' rows)</h3>';
        if (d.message) html += '<p class="muted">' + d.message + '</p>';
        if (rows.length) {
          html += '<table><thead><tr><th>Base</th><th>Target</th><th>Rate</th><th>Synced</th></tr></thead><tbody>';
          rows.forEach(function(r) {
            html += '<tr><td>' + (r.base_currency||'') + '</td><td>' + (r.target_currency||'') + '</td><td>' + (r.rate||'') + '</td><td class="muted">' + (r.synced_at ? new Date(r.synced_at).toLocaleString() : '') + '</td></tr>';
          });
          html += '</tbody></table>';
        }
        document.getElementById('analysis-out').innerHTML = html + '</div>';
      });
    };
  }

  function loadRates() {
    api('GET','/api/v1/rates').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var rates = d.rates || [];
      if (!rates.length) { document.getElementById('rlist').innerHTML = '<p class="muted">No rates yet. Click "Sync from partner" to import.</p>'; return; }
      var html = '';
      rates.forEach(function(r) {
        html += '<div class="rate-row"><span class="pair">' + r.base_currency + ' → ' + r.target_currency + '</span>' +
          '<span class="rate-val">' + parseFloat(r.rate).toFixed(4) + '</span>' +
          '<span class="synced">' + (r.synced_at ? new Date(r.synced_at).toLocaleString() : '') + '</span></div>';
      });
      document.getElementById('rlist').innerHTML = html;
    });
  }

  function route() {
    var h = location.hash;
    if (h === '#login') return renderLogin();
    if (h === '#signup') return renderSignup();
    if (h === '#rates') return token ? renderRates() : renderLogin();
    renderHome();
  }

  window.addEventListener('hashchange', route);
  route();
})();
