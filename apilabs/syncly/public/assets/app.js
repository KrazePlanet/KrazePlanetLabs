(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('syncly_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('syncly_user')); } catch(e){}

  function api(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>S</i> Syncly</div>' +
      (authed
        ? '<nav class="nav"><a href="#contacts">Contacts</a><a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Your contacts, in sync<br>with every system.</h1>' +
      '<p>Syncly imports contacts from your HR partner and keeps your directory always up to date.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Partner sync</h3><p>Import contacts from your HR platform with a single click.</p></div>' +
      '<div class="card"><h3>Smart reports</h3><p>Search and filter your directory by department or name.</p></div>' +
      '<div class="card"><h3>Team directory</h3><p>Always-fresh org chart your whole team can rely on.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Syncly</p>' +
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
        localStorage.setItem('syncly_token', token);
        localStorage.setItem('syncly_user', JSON.stringify(user));
        location.hash = '#contacts';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Syncly today</p>' +
      '<label>Name</label><input id="nm" placeholder="Alice Reyes">' +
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
        localStorage.setItem('syncly_token', token);
        localStorage.setItem('syncly_user', JSON.stringify(user));
        location.hash = '#contacts';
      });
    };
  }

  function renderContacts() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:16px">' +
      '<h2 style="margin:0">Contacts</h2>' +
      '<div class="row"><button class="btn sm ghost" onclick="doReport()">Run report</button>' +
      '<button class="btn sm" onclick="doSync()">Sync from partner</button></div></div>' +
      '<div class="ok" id="msg"></div>' +
      '<div class="card" id="clist"><p class="muted">Loading...</p></div>' +
      '<div id="report-out"></div></div>';
    loadContacts();
    window.doSync = function() {
      document.getElementById('msg').textContent = 'Syncing from HR partner...';
      api('POST','/api/v1/contacts/sync').then(function(d){
        if (d.error) { document.getElementById('msg').textContent = d.error.message; return; }
        document.getElementById('msg').textContent = 'Imported ' + d.imported + ' contacts.';
        loadContacts();
      });
    };
    window.doReport = function() {
      document.getElementById('msg').textContent = 'Running report...';
      api('GET','/api/v1/contacts/report').then(function(d){
        if (d.error) { document.getElementById('msg').textContent = d.error.message; return; }
        document.getElementById('msg').textContent = '';
        var rows = d.report || [];
        var html = '<div class="card"><h3>Contact Report (' + rows.length + ' rows)</h3>';
        if (d.message) html += '<p class="muted">' + d.message + '</p>';
        rows.forEach(function(r) {
          html += '<div class="contact-row">' +
            '<div class="avatar">' + (r.name||'?').charAt(0).toUpperCase() + '</div>' +
            '<div class="contact-info"><strong>' + (r.name||'') + '</strong>' +
            '<div class="muted">' + (r.email||'') + (r.department ? ' · ' + r.department : '') + '</div></div></div>';
        });
        document.getElementById('report-out').innerHTML = html + '</div>';
      });
    };
  }

  function loadContacts() {
    api('GET','/api/v1/contacts').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var cs = d.contacts || [];
      if (!cs.length) { document.getElementById('clist').innerHTML = '<p class="muted">No contacts yet. Click "Sync from partner" to import.</p>'; return; }
      var html = '';
      cs.forEach(function(c) {
        html += '<div class="contact-row">' +
          '<div class="avatar">' + (c.name||'?').charAt(0).toUpperCase() + '</div>' +
          '<div class="contact-info"><strong>' + (c.name||'') + '</strong>' +
          '<div class="muted">' + (c.email||'') + (c.department ? ' · ' + c.department : '') + '</div>' +
          (c.synced ? '<span class="badge">partner</span>' : '') + '</div></div>';
      });
      document.getElementById('clist').innerHTML = html;
    });
  }

  function route() {
    var h = location.hash;
    if (h === '#login') return renderLogin();
    if (h === '#signup') return renderSignup();
    if (h === '#contacts') return token ? renderContacts() : renderLogin();
    renderHome();
  }

  window.addEventListener('hashchange', route);
  route();
})();
