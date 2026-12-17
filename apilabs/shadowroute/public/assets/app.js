(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('shadowroute_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('shadowroute_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>S</i> Shadowroute</div>' +
      (authed
        ? '<nav class="nav"><a href="#jobs">Jobs</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Background jobs,<br>beautifully simple.</h1>' +
      '<p>Shadowroute schedules and runs your background tasks reliably at any scale.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Get started</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Job queuing</h3><p>Submit tasks and monitor them from queued through completed.</p></div>' +
      '<div class="card"><h3>Worker fleet</h3><p>Autoscaling worker pool processes your jobs with low latency.</p></div>' +
      '<div class="card"><h3>Observability</h3><p>Full logs and metrics for every job run, queryable via API.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Shadowroute</p>' +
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
        localStorage.setItem('shadowroute_token', token);
        localStorage.setItem('shadowroute_user', JSON.stringify(user));
        location.hash = '#jobs';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Start automating with Shadowroute</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Osei">' +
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
        localStorage.setItem('shadowroute_token', token);
        localStorage.setItem('shadowroute_user', JSON.stringify(user));
        location.hash = '#jobs';
      });
    };
  }

  function renderJobs() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">My Jobs</h2><button class="btn sm" onclick="doQueue()">+ Queue job</button></div><div class="card" id="jlist"><p class="muted">Loading...</p></div></div>';
    function load() {
      api('GET','/api/v1/jobs').then(function(d){
        if (d.error) { location.hash='#login'; return; }
        var rows = (d.jobs||[]).map(function(j){
          return '<div class="job-row"><span>' + j.name + '</span><span class="status ' + j.status + '">' + j.status + '</span></div>';
        }).join('');
        document.getElementById('jlist').innerHTML = rows || '<p class="muted">No jobs yet.</p>';
      });
    }
    load();
    window.doQueue = function(){
      var name = prompt('Job name?');
      if (!name) return;
      api('POST','/api/v1/jobs',{name:name}).then(load);
    };
  }

  function route() {
    var h = location.hash.replace('#','') || '';
    if (h === 'login') return renderLogin();
    if (h === 'signup') return renderSignup();
    if (h === 'jobs') return token ? renderJobs() : renderLogin();
    renderHome();
  }
  window.addEventListener('hashchange', route);
  route();
})();
