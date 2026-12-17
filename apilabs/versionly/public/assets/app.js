(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('versionly_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('versionly_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>V</i> Versionly</div>' +
      (authed
        ? '<nav class="nav"><a href="#profile">Profile</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Your professional profile,<br>always up to date.</h1>' +
      '<p>Versionly keeps your work history and contact details in sync across every platform.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Versioned profiles</h3><p>Every change is tracked so recruiters always see your freshest info.</p></div>' +
      '<div class="card"><h3>Contact sharing</h3><p>Share a single link that always points to your current details.</p></div>' +
      '<div class="card"><h3>API access</h3><p>Integrate your profile data with any third-party app.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Versionly</p>' +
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
        localStorage.setItem('versionly_token', token);
        localStorage.setItem('versionly_user', JSON.stringify(user));
        location.hash = '#profile';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Versionly today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Mercer">' +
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
        localStorage.setItem('versionly_token', token);
        localStorage.setItem('versionly_user', JSON.stringify(user));
        location.hash = '#profile';
      });
    };
  }

  function renderProfile() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><h2>My Profile</h2><div class="card" id="pcard"><p class="muted">Loading...</p></div></div>';
    api('GET','/api/v1/me').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var u = d.user;
      document.getElementById('pcard').innerHTML =
        '<div style="display:flex;gap:16px;align-items:center;margin-bottom:16px">' +
        '<div class="avatar">' + (u.name||'?').charAt(0) + '</div>' +
        '<div><strong>' + (u.name||'') + '</strong><br><span class="muted">' + (u.email||'') + '</span></div></div>' +
        '<div class="row" style="flex-wrap:wrap;gap:8px;font-size:14px">' +
        (u.company ? '<span class="pill">' + u.company + '</span>' : '') +
        (u.phone ? '<span class="pill">' + u.phone + '</span>' : '') +
        '</div>' +
        (u.address ? '<p style="margin:12px 0 0;font-size:14px;color:var(--muted)">' + u.address + '</p>' : '') +
        (u.bio ? '<p style="margin:10px 0 0;font-size:14px">' + u.bio + '</p>' : '');
    });
  }

  function route() {
    var h = location.hash.replace('#','') || '';
    if (h === 'login') return renderLogin();
    if (h === 'signup') return renderSignup();
    if (h === 'profile') return token ? renderProfile() : renderLogin();
    renderHome();
  }
  window.addEventListener('hashchange', route);
  route();
})();
