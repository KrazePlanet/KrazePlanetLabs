/* Streamly web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'streamly_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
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
  function planPill() { return '<span class="pill ' + (me.premium ? 'prem' : 'free') + '">' + (me.premium ? 'Premium' : 'Free') + '</span>'; }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/watch' : '/') + '"><i>S</i> Streamly</a><nav class="nav">';
    h += me
      ? '<a href="/watch">Browse</a><a href="/account">Account</a>' + planPill() + '<a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn" href="/signup">Join free</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Streamly'; header(); $main.innerHTML = html; }

  function home() {
    page('Stream it all',
      '<section class="hero"><h1>Thousands of titles.<br>One subscription.</h1>' +
      '<p>Streamly brings movies and shows to every screen. Start free, then go Premium for 4K and the latest releases.</p>' +
      '<a class="btn" href="' + (me ? '/watch' : '/signup') + '">Start watching</a> <a class="btn ghost" href="/login" style="margin-left:8px">Log in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Free to join</h3><p>A rotating selection of titles, no card required.</p></div>' +
      '<div class="card"><h3>Premium 4K</h3><p>New releases in 4K HDR for Premium members.</p></div>' +
      '<div class="card"><h3>Any screen</h3><p>Phone, tablet, laptop or TV — pick up where you left off.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/watch');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="auth card"><h1>' + (signup ? 'Join Streamly' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create a free account and start watching.' : 'Log in to keep watching.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="display_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create free account' : 'Log in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Streamly? <a href="/signup">Join free</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup ? { display_name: f.get('display_name'), email: f.get('email'), password: f.get('password') } : { email: f.get('email'), password: f.get('password') };
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/watch'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function watch() {
    if (!me) return go('/login');
    page('Browse',
      '<div class="wrap"><h2>Browse</h2><p class="muted" style="margin-bottom:6px">Tap a title to play. Premium titles need a Premium account.</p>' +
      '<div class="rail"><h3>Included with Free</h3><div class="shelf" id="freeShelf"></div>' +
      '<h3>Premium <span class="pill prem" style="vertical-align:middle">Premium</span></h3><div class="shelf" id="premShelf"></div></div>' +
      '<div class="card" id="playerCard" style="display:none;margin-top:22px"><h3 id="playerTitle">Now playing</h3><div class="player" id="player"></div></div></div>');
    function tile(t) {
      return '<div class="tile"><div class="poster">🎬' + (t.playable ? '' : '<span class="lock">🔒</span>') + '</div>' +
        '<div class="meta"><div class="tn">' + esc(t.title) + '</div><div class="tm">' + t.year + ' · ' + esc(t.genre) + '</div>' +
        '<button class="btn sm ' + (t.playable ? '' : 'ghost') + '" data-play="' + t.id + '" style="width:100%">' + (t.playable ? '▶ Play' : '🔒 Premium') + '</button></div></div>';
    }
    function play(id) {
      var card = document.getElementById('playerCard');
      var box = document.getElementById('player');
      api('/api/v1/titles/' + id + '/stream')
        .then(function (r) {
          document.getElementById('playerTitle').textContent = 'Now playing · ' + r.title;
          box.textContent = JSON.stringify(r.stream, null, 2);
          card.style.display = 'block'; card.scrollIntoView({ behavior: 'smooth' });
        })
        .catch(function (err) {
          document.getElementById('playerTitle').textContent = 'Playback blocked';
          box.textContent = err.message; card.style.display = 'block';
        });
    }
    api('/api/v1/titles').then(function (d) {
      document.getElementById('freeShelf').innerHTML = d.titles.filter(function (t) { return !t.premium; }).map(tile).join('');
      document.getElementById('premShelf').innerHTML = d.titles.filter(function (t) { return t.premium; }).map(tile).join('');
      [].forEach.call(document.querySelectorAll('[data-play]'), function (b) { b.addEventListener('click', function () { play(b.dataset.play); }); });
    });
  }

  function account() {
    if (!me) return go('/login');
    page('Account',
      '<div class="wrap" style="max-width:560px"><h2>Account</h2><p class="muted" style="margin-bottom:18px">Your plan is ' + planPill() + '. ' +
      (me.premium ? 'Enjoy 4K and every new release.' : 'Upgrade to unlock Premium titles.') + '</p>' +
      '<form class="card" id="pf"><label>Display name</label><input name="display_name" value="' + esc(me.display_name) + '">' +
      '<label>Avatar (one emoji)</label><input name="avatar" maxlength="8" placeholder="🍿" value="' + esc(me.avatar) + '">' +
      '<div class="toast" id="msg"></div><button class="btn" style="margin-top:14px">Save profile</button></form>' +
      '<div class="card"><h3>Streamly Premium</h3><p class="muted" style="margin:0 0 14px">4K HDR, new releases, downloads. Billed monthly.</p>' +
      '<button class="btn gold" id="upgrade"' + (me.premium ? ' disabled' : '') + '>' + (me.premium ? 'You are Premium' : 'Upgrade — $12.99/mo') + '</button>' +
      '<div class="toast" id="upmsg"></div></div></div>');
    document.getElementById('pf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var msg = document.getElementById('msg');
      api('/api/v1/profile', { method: 'PUT', body: { display_name: f.get('display_name'), avatar: f.get('avatar') } })
        .then(function () { msg.className = 'toast ok'; msg.textContent = 'Saved.'; })
        .catch(function (err) { msg.className = 'toast bad'; msg.textContent = err.message; });
    });
    document.getElementById('upgrade').addEventListener('click', function () {
      var m = document.getElementById('upmsg');
      m.className = 'toast bad'; m.textContent = 'Billing is temporarily unavailable. Premium can only be activated through checkout.';
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/watch') return watch();
    if (p === '/account') return account();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Streamly</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
