(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('deprecly_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('deprecly_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>D</i> Deprecly</div>' +
      (authed
        ? '<nav class="nav"><a href="#reports">Reports</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Financial reports<br>your team can trust.</h1>' +
      '<p>Deprecly turns raw financial data into clear, auditable reports for stakeholders.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Period reports</h3><p>Quarterly and annual summaries with revenue, expenses and net figures.</p></div>' +
      '<div class="card"><h3>Analyst access</h3><p>Role-gated access ensures only authorized analysts can read reports.</p></div>' +
      '<div class="card"><h3>Audit trail</h3><p>Full change history for every report for compliance and review.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Deprecly</p>' +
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
        localStorage.setItem('deprecly_token', token);
        localStorage.setItem('deprecly_user', JSON.stringify(user));
        location.hash = '#reports';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Get started with Deprecly</p>' +
      '<label>Name</label><input id="nm" placeholder="Bob Sharma">' +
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
        localStorage.setItem('deprecly_token', token);
        localStorage.setItem('deprecly_user', JSON.stringify(user));
        location.hash = '#reports';
      });
    };
  }

  function renderReports() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><h2>Financial Reports</h2><div class="card" id="rlist"><p class="muted">Loading...</p></div></div>';
    api('GET','/api/v2/reports').then(function(d){
      if (d.error) {
        document.getElementById('rlist').innerHTML = '<p class="err">' + d.error.message + '</p>';
        return;
      }
      var rows = (d.reports||[]).map(function(r){
        return '<div class="rep-row"><div><strong>' + r.title + '</strong><br><span class="muted">' + r.period + '</span></div>' +
          '<div style="text-align:right"><span class="badge">net $' + parseFloat(r.net||0).toLocaleString() + '</span></div></div>';
      }).join('');
      document.getElementById('rlist').innerHTML = rows || '<p class="muted">No reports yet.</p>';
    });
  }

  function route() {
    var h = location.hash.replace('#','') || '';
    if (h === 'login') return renderLogin();
    if (h === 'signup') return renderSignup();
    if (h === 'reports') return token ? renderReports() : renderLogin();
    renderHome();
  }
  window.addEventListener('hashchange', route);
  route();
})();
