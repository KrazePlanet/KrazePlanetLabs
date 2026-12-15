/* Chirpy web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'chirpy_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function ago(d) {
    var s = Math.max(1, Math.round((Date.now() - new Date(d)) / 1000));
    if (s < 60) return 'just now';
    if (s < 3600) return Math.round(s / 60) + 'm ago';
    if (s < 86400) return Math.round(s / 3600) + 'h ago';
    return Math.round(s / 86400) + 'd ago';
  }
  function av(u, sm) {
    var n = String(u.display_name || '?').split(/\s+/).map(function (x) { return x.charAt(0); }).join('').slice(0, 2).toUpperCase();
    return '<div class="av' + (sm ? ' sm' : '') + '" style="background:' + esc(/^#[0-9a-f]{3,8}$/i.test(u.avatar_color) ? u.avatar_color : '#f97316') + '">' + esc(n) + '</div>';
  }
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
    var h = '<a class="logo" href="' + (me ? '/feed' : '/') + '"><i>C</i> Chirpy</a><nav class="nav">';
    h += me
      ? '<a href="/feed">Neighbourhood</a><a href="/settings">' + esc(me.display_name) + '</a><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Join</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Chirpy'; header(); $main.innerHTML = html; }
  function fatal(err) { $main.innerHTML = '<div class="wrap center"><h2>' + esc(err.message) + '</h2><p><a href="/feed">Back to the feed</a></p></div>'; }

  function home() {
    if (me) return go('/feed');
    page('Your neighbourhood board',
      '<section class="hero"><h1>Know your<br>neighbours.</h1>' +
      '<p>Chirpy is the friendly board for your street: lost cats, spare sourdough, the summer fair and who to call for a leaky tap.</p>' +
      '<a class="btn" href="/signup">Join your neighbourhood</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Local first</h3><p>Only people on your board see what you post.</p></div>' +
      '<div class="card"><h3>Your details stay private</h3><p>Neighbours see your name, never your email or number.</p></div>' +
      '<div class="card"><h3>Free forever</h3><p>No ads, no algorithm, just your street.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/feed');
    page(signup ? 'Join Chirpy' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Join your neighbourhood' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'It takes less than a minute.' : 'Sign in to see what is happening nearby.') + '</p><form id="f">' +
      (signup ? '<label>Display name</label><input name="display_name" required maxlength="80" autocomplete="name">' +
        '<label>Username</label><input name="username" required pattern="[A-Za-z0-9._]{3,30}" autocomplete="username">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:6px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already a member? <a href="/login">Sign in</a>' : 'New here? <a href="/signup">Join Chirpy</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) { payload.display_name = f.get('display_name'); payload.username = f.get('username'); }
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/feed'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function feed() {
    if (!me) return go('/login');
    page('Neighbourhood', '<div class="wrap"><form class="card" id="pf"><div class="compose">' + av(me) +
      '<textarea name="body" maxlength="1000" placeholder="Share something with your neighbours..." required></textarea><button class="btn sm">Post</button></div><div class="err" id="perr"></div></form>' +
      '<div id="list"><p class="muted">Loading...</p></div></div>');
    api('/api/v1/posts').then(function (d) {
      document.getElementById('list').innerHTML = d.posts.map(function (p) {
        return '<div class="card post" data-id="' + p.id + '"><div class="who">' + av(p.author) + '<div><b>' + esc(p.author.display_name) + '</b><span>@' + esc(p.author.username) + ' · ' + ago(p.created_at) + '</span></div></div>' +
          '<p>' + esc(p.body) + '</p><div class="meta">' + p.comment_count + ' comment' + (p.comment_count === 1 ? '' : 's') + '</div></div>';
      }).join('') || '<p class="muted">Nothing here yet.</p>';
      [].forEach.call(document.querySelectorAll('.post'), function (el) { el.addEventListener('click', function () { go('/post?id=' + el.dataset.id); }); });
    }).catch(fatal);
    document.getElementById('pf').addEventListener('submit', function (e) {
      e.preventDefault();
      api('/api/v1/posts', { method: 'POST', body: { body: new FormData(e.target).get('body') } })
        .then(function () { feed(); })
        .catch(function (err) { document.getElementById('perr').textContent = err.message; });
    });
  }

  function post() {
    if (!me) return go('/login');
    var id = Number(new URLSearchParams(location.search).get('id')) || 0;
    page('Post', '<div class="wrap"><p><a href="/feed">← Back to the feed</a></p><div id="p"></div>' +
      '<div class="card"><div id="cms"><p class="muted">Loading comments...</p></div></div>' +
      '<form class="card" id="cf"><div class="compose">' + av(me, true) + '<textarea name="body" maxlength="500" placeholder="Write a reply..." required></textarea><button class="btn sm">Reply</button></div><div class="err" id="cerr"></div></form></div>');
    api('/api/v1/posts/' + id).then(function (d) {
      var p = d.post;
      document.getElementById('p').innerHTML = '<div class="card single"><div class="who">' + av(p.author) + '<div><b>' + esc(p.author.display_name) + '</b><span>@' + esc(p.author.username) + ' · ' + ago(p.created_at) + '</span></div></div><p>' + esc(p.body) + '</p></div>';
      load();
    }).catch(fatal);
    function load() {
      api('/api/v1/posts/' + id + '/comments').then(function (d) {
        document.getElementById('cms').innerHTML = d.comments.map(function (c) {
          return '<div class="cm">' + av(c.author, true) + '<div class="bub"><b>' + esc(c.author.display_name) + '</b><span>' + ago(c.created_at) + '</span><p>' + esc(c.body) + '</p></div></div>';
        }).join('') || '<p class="muted">No comments yet. Be the first!</p>';
      });
    }
    document.getElementById('cf').addEventListener('submit', function (e) {
      e.preventDefault();
      api('/api/v1/posts/' + id + '/comments', { method: 'POST', body: { body: new FormData(e.target).get('body') } })
        .then(function () { e.target.reset(); document.getElementById('cerr').textContent = ''; load(); })
        .catch(function (err) { document.getElementById('cerr').textContent = err.message; });
    });
  }

  function settings() {
    if (!me) return go('/login');
    page('Your profile', '<div class="wrap"><div class="card"><h2>Your profile</h2><form id="sf">' +
      '<label>Display name</label><input name="display_name" maxlength="80" required value="' + esc(me.display_name) + '">' +
      '<label>Bio</label><textarea name="bio" maxlength="200">' + esc(me.bio) + '</textarea>' +
      '<label>Email</label><input value="' + esc(me.email) + '" disabled>' +
      '<p class="muted">Your email is only used to sign in. Neighbours never see it.</p>' +
      '<div class="err" id="serr"></div><button class="btn">Save</button></form></div></div>');
    document.getElementById('sf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      api('/api/v1/me', { method: 'PATCH', body: { display_name: f.get('display_name'), bio: f.get('bio') } })
        .then(function (d) { me = d.user; header(); document.getElementById('serr').textContent = 'Saved.'; })
        .catch(function (err) { document.getElementById('serr').textContent = err.message; });
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/feed') return feed();
    if (p === '/post') return post();
    if (p === '/settings') return settings();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Chirpy</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
