/* Parkly web app: renders each page from the JSON API (/api/v1/*).
   UI only — the API endpoints, payloads and routes are unchanged. */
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
          if (!res.ok) { var e = new Error((data.error && data.error.message) || 'Something went wrong.'); e.status = res.status; throw e; }
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/app' : '/') + '"><i>◐</i> Parkly</a><nav class="nav">';
    h += me
      ? '<a href="/app">Park</a><a href="/settings">Settings</a><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Get started</a>';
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
      '<section class="hero"><div><h1>Parking, paid<br>from your phone.</h1>' +
      '<p>Top up your Parkly wallet once, then start and stop sessions anywhere in the city — no coins, no paper tickets, no running back to the meter.</p>' +
      '<div class="cta"><a class="btn" href="' + (me ? '/app' : '/signup') + '">Start parking</a><a class="btn ghost" href="/login">Log in</a></div></div>' +
      '<div class="phone"><div class="screen"><div class="notch"></div>' +
      '<div class="wbox"><div class="l">Wallet balance</div><div class="v">$42.50</div></div>' +
      '<div class="zc"><span>Downtown · $3.50/hr</span><span>Riverside · $2.00/hr</span><span>Central Garage</span></div>' +
      '<div class="go">Start session →</div></div></div></section>' +
      '<div class="section"><div class="feat">' +
      '<div class="card"><div class="ic">◐</div><h3>One wallet</h3><p>Top up once and park across every zone in the city.</p></div>' +
      '<div class="card"><div class="ic">⏱</div><h3>By the hour</h3><p>Pay only for the time you park, and extend from your phone.</p></div>' +
      '<div class="card"><div class="ic">★</div><h3>$5 to start</h3><p>New accounts get $5 of promo credit to try it out.</p></div>' +
      '</div></div><div class="foot">© Parkly · Smarter city parking · help@parkly.example</div>');
  }

  function auth(signup) {
    if (me) return go('/app');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="authcol"><h1>' + (signup ? 'Create your Parkly account' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Get $5 of promo credit to start.' : 'Log in to your Parkly wallet.') + '</p>' +
      '<form class="card" id="f">' +
      (signup ? '<label>Name</label><input name="display_name" required autocomplete="name" placeholder="Alex Rivera">' +
        '<label>Vehicle plate</label><input name="vehicle_plate" placeholder="e.g. TEST-001">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email" placeholder="you@email.com">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '" placeholder="At least 8 characters">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:14px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="alt">' + (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Parkly? <a href="/signup">Create an account</a>') + '</p></div>');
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
      '<div class="appcol"><h2 class="hello">Hi, ' + esc(me.display_name.split(' ')[0]) + '</h2><p class="muted">Tap a zone and start parking from your wallet.</p>' +
      '<div class="wallet"><div class="l">Wallet balance</div><div class="bal" id="bal">—</div>' +
      '<div class="plate">▦ ' + esc(me.vehicle_plate || 'NO PLATE') + '</div></div>' +
      '<div class="block"><h3>Start a session</h3><div class="zones" id="zones"></div>' +
      '<div style="display:flex;align-items:center;gap:14px;margin-top:14px"><div class="stepper"><button type="button" id="minus">−</button>' +
      '<input id="hours" type="number" min="1" max="72" value="2"><button type="button" id="plus">+</button></div>' +
      '<span class="muted" style="font-size:13px">hours</span></div>' +
      '<button class="btn" id="start" style="width:100%;margin-top:14px">Start parking · <span id="cost">—</span></button>' +
      '<div class="toast" id="startMsg"></div></div>' +
      '<div class="block"><h3>Recent sessions</h3><div class="card" id="sessions"><p class="muted">No sessions yet.</p></div></div>' +
      '<div class="block"><h3>Wallet activity</h3><div class="card" id="ledger"><p class="muted">Loading…</p></div></div></div>');
    var ZONES = [], sel = null, hoursEl = document.getElementById('hours');
    function cost() { var z = ZONES.filter(function (x) { return x.id === sel; })[0]; document.getElementById('cost').textContent = z ? money(z.rate * (Number(hoursEl.value) || 0)) : '—'; }
    function drawZones() {
      document.getElementById('zones').innerHTML = ZONES.map(function (z) {
        return '<button type="button" class="zone' + (z.id === sel ? ' on' : '') + '" data-id="' + z.id + '"><b>' + esc(z.name) + '</b><span>' + esc(z.code) + ' · ' + money(z.rate) + '/hr</span></button>';
      }).join('');
    }
    function loadWallet() {
      api('/api/v1/wallet').then(function (w) {
        document.getElementById('bal').textContent = money(w.wallet_balance);
        document.getElementById('ledger').innerHTML = w.ledger.length ? w.ledger.map(function (l) {
          var a = Number(l.amount);
          return '<div class="rowline"><span>' + esc(l.label) + '</span><span class="' + (a < 0 ? 'neg' : 'pos') + '">' + (a < 0 ? '−' : '+') + money(Math.abs(a)) + '</span></div>';
        }).join('') : '<p class="muted">No activity.</p>';
      });
    }
    function loadSessions() {
      api('/api/v1/sessions').then(function (d) {
        document.getElementById('sessions').innerHTML = d.sessions.length ? d.sessions.map(function (x) {
          return '<div class="rowline"><span>' + esc(x.zone) + ' · ' + x.hours + 'h</span><span class="neg">' + money(x.cost) + '</span></div>';
        }).join('') : '<p class="muted">No sessions yet.</p>';
      });
    }
    api('/api/v1/zones').then(function (d) { ZONES = d.zones; sel = ZONES[0] ? ZONES[0].id : null; drawZones(); cost(); });
    document.getElementById('zones').addEventListener('click', function (e) {
      var b = e.target.closest('.zone'); if (!b) return;
      sel = Number(b.dataset.id); drawZones(); cost();
    });
    document.getElementById('minus').addEventListener('click', function () { hoursEl.value = Math.max(1, (Number(hoursEl.value) || 1) - 1); cost(); });
    document.getElementById('plus').addEventListener('click', function () { hoursEl.value = Math.min(72, (Number(hoursEl.value) || 0) + 1); cost(); });
    hoursEl.addEventListener('input', cost);
    document.getElementById('start').addEventListener('click', function () {
      var msg = document.getElementById('startMsg');
      if (!sel) { msg.className = 'toast bad'; msg.textContent = 'Pick a zone first.'; return; }
      api('/api/v1/sessions', { method: 'POST', body: { zone_id: sel, hours: Number(hoursEl.value) } })
        .then(function (r) { msg.className = 'toast'; msg.innerHTML = '<div class="ticket">✓ Parked · ticket ' + esc(r.ticket) + ' · charged ' + money(r.charged) + '</div>'; loadWallet(); loadSessions(); })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    loadWallet(); loadSessions();
  }

  function settings() {
    if (!me) return go('/login');
    page('Settings',
      '<div class="appcol"><h2 class="hello">Account settings</h2><p class="muted">Update your name, vehicle plate and phone number.</p>' +
      '<form class="card" id="sf"><label>Display name</label><input name="display_name">' +
      '<label>Vehicle plate</label><input name="vehicle_plate" placeholder="e.g. TEST-001">' +
      '<label>Phone</label><input name="phone" placeholder="e.g. +1 555-0100">' +
      '<div class="toast" id="msg"></div><button class="btn" style="width:100%;margin-top:14px">Save changes</button></form></div>');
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
    page('Not found', '<div class="appcol center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Parkly</a></p></div>');
  }

  if (token) api('/api/v1/account').then(function (d) { me = d.account; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
