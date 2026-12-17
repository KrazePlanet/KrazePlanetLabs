(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('stagegate_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('stagegate_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>S</i> Stagegate</div>' +
      (authed
        ? '<nav class="nav"><a href="#projects">Projects</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Manage your projects<br>from idea to launch.</h1>' +
      '<p>Stagegate gives teams a single place to track, plan and ship software projects.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Start for free</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Project keys</h3><p>Each project gets a secret API key for CI and webhook integrations.</p></div>' +
      '<div class="card"><h3>Stage tracking</h3><p>Move your work through stages with full audit history.</p></div>' +
      '<div class="card"><h3>Team access</h3><p>Invite collaborators and control what each role can see and do.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Stagegate</p>' +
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
        localStorage.setItem('stagegate_token', token);
        localStorage.setItem('stagegate_user', JSON.stringify(user));
        location.hash = '#projects';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Get started with Stagegate</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Nkosi">' +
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
        localStorage.setItem('stagegate_token', token);
        localStorage.setItem('stagegate_user', JSON.stringify(user));
        location.hash = '#projects';
      });
    };
  }

  function renderProjects() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Projects</h2><button class="btn sm" onclick="doNew()">+ New project</button></div><div class="card" id="plist"><p class="muted">Loading...</p></div></div>';
    function load() {
      api('GET','/api/v1/projects').then(function(d){
        if (d.error) { location.hash='#login'; return; }
        var rows = (d.projects||[]).map(function(p){
          return '<div class="proj-row"><span>' + p.name + '</span><span class="muted" style="font-size:12px">' + new Date(p.created_at).toLocaleDateString() + '</span></div>';
        }).join('');
        document.getElementById('plist').innerHTML = rows || '<p class="muted">No projects yet.</p>';
      });
    }
    load();
    window.doNew = function(){
      var name = prompt('Project name?');
      if (!name) return;
      api('POST','/api/v1/projects',{name:name}).then(load);
    };
  }

  function route() {
    var h = location.hash.replace('#','') || '';
    if (h === 'login') return renderLogin();
    if (h === 'signup') return renderSignup();
    if (h === 'projects') return token ? renderProjects() : renderLogin();
    renderHome();
  }
  window.addEventListener('hashchange', route);
  route();
})();
