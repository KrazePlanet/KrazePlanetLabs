/* Ridely web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'ridely_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var LABEL = { driver_assigned: 'Driver assigned', arriving: 'Driver arriving', in_progress: 'On your way', completed: 'Arrived', cancelled: 'Cancelled' };

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function money(n) { return '£' + Number(n).toFixed(2); }
  function stamp(d) { return new Date(d).toLocaleString('en-GB', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }); }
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
    var h = '<a class="logo" href="' + (me ? '/book' : '/') + '"><i>R</i> Ridely</a><nav class="nav">';
    h += me
      ? '<a href="/book">Ride</a><a href="/trips">Trips</a><span>' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Sign up</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Ridely'; header(); $main.innerHTML = html; }
  function fatal(err) { $main.innerHTML = '<div class="wrap center"><h2>' + esc(err.message) + '</h2><p><a href="/book">Book a ride</a></p></div>'; }

  function home() {
    if (me) return go('/book');
    page('Get there',
      '<section class="hero"><h1>Get there.<br>Your way.</h1>' +
      '<p>Request a ride, watch your driver arrive in real time and pay in the app.</p>' +
      '<a class="btn" href="/signup">Sign up to ride</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Live tracking</h3><p>See your driver on the map until pickup.</p></div>' +
      '<div class="card"><h3>Safety first</h3><p>Calls go through a masked number. Your number and your driver\'s stay private.</p></div>' +
      '<div class="card"><h3>Upfront prices</h3><p>Know the fare before you book.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/book');
    page(signup ? 'Sign up' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Sign up to ride' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Your first ride is minutes away.' : 'Sign in to book a ride.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:6px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Ridely? <a href="/signup">Sign up</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.full_name = f.get('full_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/book'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function book() {
    if (!me) return go('/login');
    page('Book a ride', '<div class="wrap"><div class="card"><h2>Where to?</h2><form id="bf">' +
      '<label>Pickup</label><select name="pickup" id="pu"></select><label>Drop-off</label><select name="dropoff" id="do"></select>' +
      '<div class="quote"><div><div class="muted">Ridely Standard · about 3 min away</div><b id="fare">-</b></div><button class="btn green" id="go">Request ride</button></div>' +
      '<div class="err" id="berr"></div></form></div></div>');
    api('/api/v1/places').then(function (d) {
      var opts = d.places.map(function (p) { return '<option value="' + esc(p.id) + '">' + esc(p.name) + ' - ' + esc(p.address) + '</option>'; }).join('');
      document.getElementById('pu').innerHTML = opts;
      document.getElementById('do').innerHTML = opts;
      document.getElementById('do').selectedIndex = 1;
      quote();
    }).catch(fatal);
    function quote() {
      var a = document.getElementById('pu').value, b = document.getElementById('do').value;
      document.getElementById('berr').textContent = '';
      if (a === b) { document.getElementById('fare').textContent = '-'; return; }
      api('/api/v1/quote?pickup=' + encodeURIComponent(a) + '&dropoff=' + encodeURIComponent(b)).then(function (q) { document.getElementById('fare').textContent = money(q.fare); });
    }
    document.getElementById('pu').addEventListener('change', quote);
    document.getElementById('do').addEventListener('change', quote);
    document.getElementById('bf').addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = document.getElementById('go');
      btn.disabled = true;
      api('/api/v1/rides', { method: 'POST', body: { pickup: document.getElementById('pu').value, dropoff: document.getElementById('do').value } })
        .then(function (d) { go('/ride?id=' + d.ride.id); })
        .catch(function (err) {
          btn.disabled = false;
          document.getElementById('berr').innerHTML = esc(err.message) + (err.status === 409 ? ' <a href="/trips">See your trips</a>' : '');
        });
    });
  }

  function ride() {
    if (!me) return go('/login');
    var id = Number(new URLSearchParams(location.search).get('id')) || 0;
    page('Your ride', '<div class="wrap"><div class="map" id="map"><div class="pin"></div><div class="car" id="car" style="left:12%;top:18%">🚗</div></div><div class="card" id="rc"><p class="muted">Loading...</p></div></div>');
    var timer = null;
    function draw(r) {
      var d = r.driver;
      var live = r.status === 'driver_assigned' || r.status === 'arriving' || r.status === 'in_progress';
      document.getElementById('rc').innerHTML = '<div class="status" id="st">' + esc(LABEL[r.status] || r.status) + '</div><div class="eta" id="eta"></div>' +
        '<div class="route" style="margin-top:12px"><span>From</span> ' + esc(r.pickup.name) + ' · ' + esc(r.pickup.address) + '<br><span>To</span> ' + esc(r.dropoff.name) + ' · ' + esc(r.dropoff.address) + '</div>' +
        '<div class="driver"><div class="ph">' + esc(d.first_name.charAt(0)) + '</div><div style="flex:1"><b>' + esc(d.first_name) + '</b> · ★ ' + Number(d.rating).toFixed(2) + '<br>' +
        '<span class="muted">' + esc(d.vehicle.colour) + ' ' + esc(d.vehicle.make) + ' ' + esc(d.vehicle.model) + '</span><span class="plate">' + esc(d.vehicle.plate) + '</span></div>' +
        '<a class="btn ghost" href="tel:' + esc(d.contact_number.replace(/\s/g, '')) + '">Call</a></div>' +
        '<div class="quote"><span class="muted">Fare</span><b>' + money(r.fare) + '</b></div>' +
        (r.status === 'driver_assigned' || r.status === 'arriving' ? '<button class="btn ghost" id="cx">Cancel ride</button>' : '') +
        (r.status === 'completed' ? '<div id="rate"></div>' : '') + '<div class="err" id="rerr"></div>';
      var cx = document.getElementById('cx');
      if (cx) cx.addEventListener('click', function () {
        if (!confirm('Cancel this ride?')) return;
        api('/api/v1/rides/' + id + '/cancel', { method: 'POST' }).then(function () { load(); }).catch(function (err) { document.getElementById('rerr').textContent = err.message; });
      });
      if (r.status === 'completed') stars(r);
      if (live && !timer) { track(); timer = setInterval(track, 3000); }
      if (!live && timer) { clearInterval(timer); timer = null; }
    }
    function stars(r) {
      var box = document.getElementById('rate');
      box.innerHTML = '<p class="muted" style="margin:14px 0 4px">' + (r.rating ? 'You rated this ride' : 'How was your ride?') + '</p><div class="stars">' +
        [1, 2, 3, 4, 5].map(function (n) { return '<button data-n="' + n + '"' + (r.rating >= n ? ' class="on"' : '') + '>★</button>'; }).join('') + '</div>';
      [].forEach.call(box.querySelectorAll('button'), function (b) {
        b.addEventListener('click', function () {
          api('/api/v1/rides/' + id + '/rate', { method: 'POST', body: { stars: Number(b.dataset.n) } }).then(function (d) { stars(d.ride); });
        });
      });
    }
    function track() {
      api('/api/v1/rides/' + id + '/track').then(function (t) {
        var st = document.getElementById('st');
        if (st) st.textContent = LABEL[t.status] || t.status;
        var eta = document.getElementById('eta');
        if (eta) eta.textContent = (t.status === 'in_progress' ? 'Arriving at destination in ' : 'Pickup in ') + t.eta_minutes + ' min';
        var car = document.getElementById('car');
        var x = (t.driver_location.lng + 0.1238) / -0.018;
        var y = (t.driver_location.lat - 51.5308) / 0.012;
        car.style.left = (12 + Math.min(1, x) * 64) + '%';
        car.style.top = (18 + Math.min(1, y) * 50) + '%';
      }).catch(function () { clearInterval(timer); timer = null; load(); });
    }
    function load() { api('/api/v1/rides/' + id).then(function (d) { draw(d.ride); }).catch(fatal); }
    load();
  }

  function trips() {
    if (!me) return go('/login');
    page('Trips', '<div class="wrap"><h2>Your trips</h2><div class="card"><table><thead><tr><th>When</th><th>Route</th><th>Driver</th><th>Fare</th><th>Status</th></tr></thead><tbody id="tb"></tbody></table></div></div>');
    api('/api/v1/rides').then(function (d) {
      document.getElementById('tb').innerHTML = d.rides.map(function (r) {
        return '<tr><td><a href="/ride?id=' + r.id + '">' + stamp(r.requested_at) + '</a></td><td>' + esc(r.pickup.name) + ' → ' + esc(r.dropoff.name) + '</td><td>' + esc(r.driver.first_name) + '</td>' +
          '<td>' + money(r.fare) + '</td><td><span class="pill' + (r.status === 'cancelled' ? ' off' : '') + '">' + esc(LABEL[r.status] || r.status) + '</span></td></tr>';
      }).join('') || '<tr><td colspan="5" class="muted">No trips yet. <a href="/book">Book your first ride</a></td></tr>';
    }).catch(fatal);
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/book') return book();
    if (p === '/ride') return ride();
    if (p === '/trips') return trips();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Ridely</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
