(function () {
  var top = document.getElementById('top');
  var main = document.getElementById('main');
  var token = localStorage.getItem('trustlink_token');
  var user = null;
  try { user = JSON.parse(localStorage.getItem('trustlink_user')); } catch(e){}

  function api(method, path, body, isJson) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(path, opts).then(function(r){ return r.json(); });
  }

  function renderNav(authed) {
    top.innerHTML = '<div class="logo"><i>T</i> Trustlink</div>' +
      (authed
        ? '<nav class="nav"><a href="#documents">Documents</a><a href="#settings">Settings</a>' +
          (user && user.role === 'admin' ? '<a href="#admin">Admin</a>' : '') +
          '<a href="#" onclick="localStorage.clear();location.hash=\'\';location.reload()">Sign out</a></nav>'
        : '<nav class="nav"><a href="#login">Sign in</a><a href="#signup" class="btn">Get started</a></nav>');
  }

  function renderHome() {
    renderNav(false);
    main.innerHTML = '<div class="hero"><h1>Documents secured<br>by partner identity.</h1>' +
      '<p>Trustlink lets you verify user identities through your trusted partner network before granting document access.</p>' +
      '<div class="row" style="justify-content:center;gap:12px"><a href="#signup" class="btn">Create free account</a><a href="#login" class="btn ghost">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Partner verification</h3><p>Confirm identities via your partner\'s OAuth endpoint automatically.</p></div>' +
      '<div class="card"><h3>Role-based access</h3><p>Admins see everything; regular users see only their own documents.</p></div>' +
      '<div class="card"><h3>Secure documents</h3><p>Store sensitive business documents with per-user access control.</p></div>' +
      '</div></div>';
  }

  function renderLogin() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Sign in</h1><p class="sub">Welcome back to Trustlink</p>' +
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
        localStorage.setItem('trustlink_token', token);
        localStorage.setItem('trustlink_user', JSON.stringify(user));
        location.hash = '#documents';
      });
    };
  }

  function renderSignup() {
    renderNav(false);
    main.innerHTML = '<div class="auth card"><h1>Create account</h1><p class="sub">Join Trustlink today</p>' +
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
        localStorage.setItem('trustlink_token', token);
        localStorage.setItem('trustlink_user', JSON.stringify(user));
        location.hash = '#documents';
      });
    };
  }

  function renderDocuments() {
    renderNav(true);
    main.innerHTML = '<div class="wrap"><h2>My Documents</h2>' +
      '<p class="muted">Role: <strong>' + (user && user.role || 'user') + '</strong>' +
      (user && user.partner_url ? ' · Partner: <code style="font-size:12px">' + user.partner_url + '</code>' : '') + '</p>' +
      '<div class="card" id="dlist"><p class="muted">Loading...</p></div></div>';
    api('GET','/api/v1/documents').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var docs = d.documents || [];
      if (!docs.length) { document.getElementById('dlist').innerHTML = '<p class="muted">No documents yet.</p>'; return; }
      var html = '';
      docs.forEach(function(doc) {
        html += '<div class="doc-row"><div class="doc-icon">📄</div>' +
          '<div class="doc-info"><strong>' + doc.title + '</strong>' +
          '<div class="muted" style="margin-top:4px">' + (doc.content ? doc.content.substring(0,100) : '') + (doc.content && doc.content.length > 100 ? '...' : '') + '</div></div></div>';
      });
      document.getElementById('dlist').innerHTML = html;
    });
  }

  function renderSettings() {
    renderNav(true);
    api('GET','/api/v1/me').then(function(d){
      if (d.error) { location.hash='#login'; return; }
      var u = d.user;
      user = u;
      localStorage.setItem('trustlink_user', JSON.stringify(u));
      main.innerHTML = '<div class="wrap"><h2>Account Settings</h2>' +
        '<div class="card">' +
        '<div class="section-title">Profile</div>' +
        '<p><strong>' + u.name + '</strong> · ' + u.email + ' · <span class="role-badge">' + u.role + '</span></p>' +
        '<div class="section-title">Partner Verification</div>' +
        '<p class="muted" style="margin:0 0 10px">Set a partner URL to verify your identity and potentially elevate your role.</p>' +
        '<label>Partner URL</label><input id="purl" value="' + (u.partner_url||'') + '" placeholder="http://localhost:3000/mock-partner">' +
        '<div class="row" style="margin-top:12px;gap:10px">' +
        '<button class="btn ghost sm" onclick="savePurl()">Save URL</button>' +
        '<button class="btn sm" onclick="doVerify()">Verify with partner</button></div>' +
        '<div class="ok" id="vmsg" style="margin-top:8px"></div></div></div>';
      window.savePurl = function() {
        var purl = document.getElementById('purl').value;
        api('PATCH','/api/v1/me',{partner_url:purl}).then(function(d){
          if (d.error) { document.getElementById('vmsg').textContent = d.error.message; return; }
          user = d.user;
          localStorage.setItem('trustlink_user', JSON.stringify(user));
          document.getElementById('vmsg').textContent = 'Partner URL saved.';
        });
      };
      window.doVerify = function() {
        document.getElementById('vmsg').textContent = 'Verifying with partner...';
        api('POST','/api/v1/auth/partner-verify').then(function(d){
          if (d.error) { document.getElementById('vmsg').textContent = d.error.message; return; }
          token = d.token; user = d.user;
          localStorage.setItem('trustlink_token', token);
          localStorage.setItem('trustlink_user', JSON.stringify(user));
          document.getElementById('vmsg').textContent = 'Verified! New role: ' + user.role;
          renderNav(true);
        });
      };
    });
  }

  function renderAdmin() {
    renderNav(true);
    if (!user || user.role !== 'admin') {
      main.innerHTML = '<div class="center"><h2>Access denied</h2><p class="muted">Admin role required.</p></div>';
      return;
    }
    main.innerHTML = '<div class="wrap"><h2>Admin Panel</h2><div class="card" id="alist"><p class="muted">Loading...</p></div></div>';
    api('GET','/api/v1/admin/documents').then(function(d){
      if (d.error) { document.getElementById('alist').innerHTML = '<p class="err">' + d.error.message + '</p>'; return; }
      var docs = d.documents || [];
      var html = '<h3 style="margin:0 0 14px">All Documents (' + docs.length + ')</h3>';
      docs.forEach(function(doc) {
        html += '<div class="doc-row"><div class="doc-icon">📄</div>' +
          '<div class="doc-info"><strong>' + doc.title + '</strong>' +
          '<div class="muted">' + (doc.owner_name||'') + ' · ' + (doc.owner_email||'') + '</div>' +
          '<div style="margin-top:4px;font-size:13px">' + (doc.content ? doc.content.substring(0,120) : '') + '</div></div></div>';
      });
      document.getElementById('alist').innerHTML = html;
    });
  }

  function route() {
    var h = location.hash;
    if (h === '#login') return renderLogin();
    if (h === '#signup') return renderSignup();
    if (h === '#documents') return token ? renderDocuments() : renderLogin();
    if (h === '#settings') return token ? renderSettings() : renderLogin();
    if (h === '#admin') return token ? renderAdmin() : renderLogin();
    renderHome();
  }

  window.addEventListener('hashchange', route);
  route();
})();
