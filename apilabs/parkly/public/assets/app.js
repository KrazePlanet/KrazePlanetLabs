/* Parkly web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'parkly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function money(n) { return '$' + Number(n).toFixed(2); }
  function go(p) { location.assign(p); }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/app' : '/') + '"><i>P</i> Parkly</a><nav class="nav">';
    h += me
      ? '<a href="/app">Park</a><a href="/settings">Settings</a><span class="muted">' + esc(me.display_name) + '</span><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn" href="/signup">Get the app</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Parkly'; header(); $main.innerHTML = html; }

  function home() {
    page('Pay for parking in seconds',
      '<section class="hero"><h1>Parking, paid<br>from your phone.</h1>' +
      '<p>Top up your Parkly wallet once, then start and stop parking sessions anywhere in the city - no coins, no tickets.</p>' +
      '<a class="btn" href="' + (me ? '/app' : '/signup') + '">Start parking</a> <a class="btn ghost" href="/login" style="margin-left:8px">Log in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>One wallet</h3><p>Top up once and park across every zone in the city.</p></div>' +
      '<div class="card"><h3>By the hour</h3><p>Pay only for the time you park. Extend from your phone.</p></div>' +
      '<div class="card"><h3>$5 to start</h3><p>New accounts get $5 of promo credit to try it out.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/app');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="auth card"><h1>' + (signup ? 'Create your Parkly account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Get $5 of promo credit to start.' : 'Log in to your Parkly wallet.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="display_name" required autocomplete="name">' +
        '<label>Vehicle plate</label><input name="vehicle_plate" placeholder="e.g. TEST-001">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Parkly? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup
        ? { display_name: f.get('display_name'), vehicle_plate: f.get('vehicle_plate'), email: f.get('email'), password: f.get('password') }
        : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/app'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function park() {
    if (!me) return go('/login');
    page('Park',
      '<div class="wrap"><h2>Hi, ' + esc(me.display_name.split(' ')[0]) + '</h2>' +
      '<p class="muted" style="margin-bottom:20px">Start a parking session from your wallet.</p><div class="grid"><div>' +
      '<div class="card"><h3>Start a parking session</h3><form id="startf"><label>Zone</label><select name="zone_id" id="zoneSel"></select>' +
      '<label>Hours</label><input name="hours" type="number" min="1" max="72" value="2"><div class="toast" id="startMsg"></div>' +
      '<button class="btn" style="margin-top:12px">Start session · <span id="costPreview">—</span></button></form></div>' +
      '<div class="card"><h3>Recent sessions</h3><div class="led" id="sessions"><p class="muted">No sessions yet.</p></div></div></div>' +
      '<div><div class="card wallet"><div class="lbl">Wallet balance</div><div class="bal" id="bal">—</div>' +
      '<div class="plate">Plate · ' + esc(me.vehicle_plate || 'not set') + '</div></div>' +
      '<div class="card"><h3>Wallet activity</h3><div class="led" id="ledger"><p class="muted">Loading…</p></div></div></div></div></div>');
    var ZONES = [];
    var hoursEl = document.querySelector('[name=hours]');
    function updateCost() {
      var id = Number(document.getElementById('zoneSel').value);
      var z = ZONES.filter(function (x) { return x.id === id; })[0];
      document.getElementById('costPreview').textContent = z ? money(z.rate * (Number(hoursEl.value) || 0)) : '—';
    }
    function loadWallet() {
      api('/api/v1/wallet').then(function (w) {
        document.getElementById('bal').textContent = money(w.wallet_balance);
        document.getElementById('ledger').innerHTML = w.ledger.length ? w.ledger.map(function (l) {
          var a = Number(l.amount);
          return '<div class="row"><span>' + esc(l.label) + '</span><span class="' + (a < 0 ? 'neg' : 'pos') + '">' + (a < 0 ? '-' : '+') + money(Math.abs(a)) + '</span></div>';
        }).join('') : '<p class="muted">No activity.</p>';
      });
    }
    function loadSessions() {
      api('/api/v1/sessions').then(function (d) {
        document.getElementById('sessions').innerHTML = d.sessions.length ? d.sessions.map(function (x) {
          return '<div class="row"><span>' + esc(x.zone) + ' · ' + x.hours + 'h</span><span class="neg">' + money(x.cost) + '</span></div>';
        }).join('') : '<p class="muted">No sessions yet.</p>';
      });
    }
    api('/api/v1/zones').then(function (d) {
      ZONES = d.zones;
      document.getElementById('zoneSel').innerHTML = ZONES.map(function (z) { return '<option value="' + z.id + '">' + esc(z.name) + ' — ' + money(z.rate) + '/hr</option>'; }).join('');
      updateCost();
    });
    document.getElementById('zoneSel').addEventListener('change', updateCost);
    hoursEl.addEventListener('input', updateCost);
    document.getElementById('startf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var msg = document.getElementById('startMsg');
      api('/api/v1/sessions', { method: 'POST', body: { zone_id: Number(f.get('zone_id')), hours: Number(f.get('hours')) } })
        .then(function (r) {
          msg.className = 'toast ok';
          msg.textContent = 'Parked. Ticket ' + r.ticket + ', charged ' + money(r.charged) + '.';
          loadWallet(); loadSessions();
        })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    loadWallet(); loadSessions();
  }

  function settings() {
    if (!me) return go('/login');
    page('Settings',
      '<div class="wrap" style="max-width:560px"><h2>Account settings</h2>' +
      '<p class="muted" style="margin-bottom:18px">Update your name, vehicle plate and phone number.</p>' +
      '<form class="card" id="sf"><label>Display name</label><input name="display_name">' +
      '<label>Vehicle plate</label><input name="vehicle_plate" placeholder="e.g. TEST-001">' +
      '<label>Phone</label><input name="phone" placeholder="e.g. +1 555-0100">' +
      '<div class="toast" id="msg"></div><button class="btn" style="margin-top:14px">Save changes</button></form></div>');
    var f = document.getElementById('sf');
    ['display_name', 'vehicle_plate', 'phone'].forEach(function (k) { f[k].value = me[k] || ''; });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var d = new FormData(e.target);
      var msg = document.getElementById('msg');
      api('/api/v1/account', { method: 'PUT', body: { display_name: d.get('display_name'), vehicle_plate: d.get('vehicle_plate'), phone: d.get('phone') } })
        .then(function (r) { me = r.account; header(); msg.className = 'toast ok'; msg.textContent = 'Saved.'; })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/app') return park();
    if (p === '/settings') return settings();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Parkly</a></p></div>');
  }

  if (token) api('/api/v1/account').then(function (d) { me = d.account; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
