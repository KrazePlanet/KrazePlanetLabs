(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('tb_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(links, extra) {
    var right = token
      ? '<a href="/packages">Packages</a><a href="/billing">Billing</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128242;</i> Textblast</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('tb_token'); go('/'); };
    if (links) links.forEach(function (l) { var a = document.querySelector('.nav a[href="'+l+'"]'); if (a) a.style.color = 'var(--ink)'; });
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back to Textblast.' : 'Start tracking packages instantly.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Already have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('tb_token', token); go('/packages');
      });
    };
  }

  function statusBadge(s) {
    var map = { in_transit: 'transit', out_for_delivery: 'out', delayed: 'delayed', delivered: 'delivered' };
    var labels = { in_transit: 'In Transit', out_for_delivery: 'Out for Delivery', delayed: 'Delayed', delivered: 'Delivered' };
    return '<span class="badge ' + (map[s] || 'transit') + '">' + (labels[s] || s) + '</span>';
  }

  function renderHome() {
    nav([]);
    el('main').innerHTML = '<div class="hero"><h1>Delivery notifications<br>at your fingertips.</h1>' +
      '<p>Track parcels, alert recipients, and manage your carrier spend — all in one dashboard.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Real-time SMS</h3><p>Trigger delivery alerts via carrier gateway the moment a package status changes.</p></div>' +
      '<div class="card"><h3>Cost tracking</h3><p>Every SMS is logged at £0.08. See spend in the billing dashboard.</p></div>' +
      '<div class="card"><h3>Multi-carrier</h3><p>Works with Royal Mail, DPD, Hermes, Evri and more carriers.</p></div>' +
      '</div></div>';
  }

  function renderPackages() {
    nav(['/packages']);
    el('main').innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:20px"><h2 style="margin:0">Packages</h2></div><div id="pkg-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/packages').then(function (d) {
      var pkgs = d.packages || [];
      if (!pkgs.length) { el('pkg-list').innerHTML = '<p class="muted">No packages.</p>'; return; }
      el('pkg-list').innerHTML = pkgs.map(function (p) {
        return '<div class="pkg-row" id="pkg-'+p.id+'">' +
          '<div class="pkg-info"><div class="track">' + h(p.tracking_number) + '</div>' +
          '<div class="addr">' + h(p.recipient_name) + ' · ' + h(p.delivery_address) + '</div>' +
          '<div style="margin-top:5px">' + statusBadge(p.status) + ' <span class="muted" style="font-size:12px;margin-left:6px">' + h(p.carrier) + '</span></div></div>' +
          '<button class="btn sm" data-id="' + p.id + '" data-name="' + h(p.recipient_name) + '">Notify</button></div>';
      }).join('');
      document.querySelectorAll('[data-id]').forEach(function (btn) {
        btn.onclick = function () {
          var id = btn.getAttribute('data-id');
          btn.disabled = true; btn.textContent = 'Sending…';
          req('POST', '/api/v1/packages/' + id + '/notify', {}).then(function (d) {
            btn.disabled = false;
            if (d.error) { btn.textContent = 'Error'; setTimeout(function(){btn.textContent='Notify';}, 2000); return; }
            btn.textContent = 'Sent! (£0.08)';
            setTimeout(function(){ btn.textContent = 'Notify'; }, 2500);
          });
        };
      });
    });
  }

  function renderBilling() {
    nav(['/billing']);
    el('main').innerHTML = '<div class="wrap"><h2>Billing</h2><div class="card" id="billing-card"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/billing').then(function (d) {
      if (d.error) { el('billing-card').innerHTML = '<p class="muted">' + h(d.error.message) + '</p>'; return; }
      el('billing-card').innerHTML = '<div style="display:flex;gap:24px;margin-bottom:16px">' +
        '<div><div class="muted">Total spend</div><div style="font-size:28px;font-weight:800;color:var(--brand-2)">£' + Number(d.total_cost).toFixed(2) + '</div></div>' +
        '<div><div class="muted">SMS sent</div><div style="font-size:28px;font-weight:800">' + d.sms_count + '</div></div>' +
        '<div><div class="muted">Cost per SMS</div><div style="font-size:28px;font-weight:800">£' + Number(d.cost_per_sms).toFixed(2) + '</div></div>' +
        '</div>' +
        (d.recent || []).map(function (c) {
          return '<div class="cost-row"><span>' + h(c.package_tracking || 'Package') + '</span><span style="color:var(--bad)">-£' + Number(c.cost).toFixed(2) + '</span></div>';
        }).join('');
    });
  }

  function renderSettings() {
    nav(['/settings']);
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Settings</h2><div class="card"><h3 style="margin:0 0 14px">Account</h3>' +
        '<label>Name<input id="s-name" value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input id="s-email" value="' + h(u.email||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav([]); authForm('login');}, '/signup': function(){nav([]); authForm('signup');}, '/packages': renderPackages, '/billing': renderBilling, '/settings': renderSettings };

  function go(path) {
    history.pushState({}, '', path);
    render();
  }

  function render() {
    var fn = routes[location.pathname] || renderHome;
    fn();
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) { e.preventDefault(); go(href); }
  });

  window.addEventListener('popstate', render);
  render();
})();
