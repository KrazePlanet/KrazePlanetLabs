/* Murmur web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'murmur_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function initial(n) { return esc(String(n || '?').charAt(0).toUpperCase()); }
  function time(d) { return new Date(d).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }); }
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
    var h = '<a class="logo" href="' + (me ? '/inbox' : '/') + '"><i>M</i> Murmur</a><nav class="nav">';
    h += me
      ? '<button class="bell" id="bell" title="Notifications">🔔<b id="badge" style="display:none"></b></button><div class="drop" id="drop" style="display:none"></div>' +
        '<span class="muted">' + esc(me.display_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get Murmur</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
    if (me) notifications();
  }

  // Notification bell: unread ids, then previews in one batch request.
  function notifications() {
    var badge = document.getElementById('badge');
    var drop = document.getElementById('drop');
    var previews = [];
    api('/api/v1/notifications').then(function (d) {
      var unread = d.unread_message_ids.length;
      badge.style.display = unread ? 'block' : 'none';
      badge.textContent = unread;
      if (!d.message_ids.length) return;
      return api('/api/v1/messages/batch', { method: 'POST', body: { ids: d.message_ids } }).then(function (r) { previews = r.messages.reverse(); });
    });
    document.getElementById('bell').addEventListener('click', function () {
      drop.style.display = drop.style.display === 'none' ? 'block' : 'none';
      drop.innerHTML = previews.length ? previews.map(function (m) {
        return '<div class="it" data-conv="' + m.conversation_id + '"><b>' + esc(m.sender.display_name) + '</b>' + esc(m.body) + '</div>';
      }).join('') : '<div class="it muted">You are all caught up.</div>';
      [].forEach.call(drop.querySelectorAll('[data-conv]'), function (el) { el.addEventListener('click', function () { go('/inbox?c=' + el.dataset.conv); }); });
    });
  }

  function page(title, html) { document.title = title + ' · Murmur'; header(); $main.innerHTML = html; }

  function home() {
    if (me) return go('/inbox');
    page('Private messaging',
      '<section class="hero"><h1>Say it quietly.</h1>' +
      '<p>Murmur is private one-to-one messaging for friends and teams. Your conversations are visible only to the people in them.</p>' +
      '<a class="btn" href="/signup">Get Murmur</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Private by default</h3><p>Only the two people in a chat can read it.</p></div>' +
      '<div class="card"><h3>Instant previews</h3><p>See new messages from the notification bell.</p></div>' +
      '<div class="card"><h3>Every device</h3><p>Web, iOS and Android, always in sync.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/inbox');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Join Murmur' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create your free account.' : 'Sign in to your messages.') + '</p><form id="f">' +
      (signup ? '<label>Display name</label><input name="display_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Murmur? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.display_name = f.get('display_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/inbox'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function inbox() {
    if (!me) return go('/login');
    page('Inbox', '<div class="app"><aside class="side"><h3>Chats</h3><div id="convs"></div></aside><section class="thread" id="thread"><div class="empty">Pick a chat</div></section></div>');
    var active = Number(new URLSearchParams(location.search).get('c')) || 0;
    function loadConvs() {
      return api('/api/v1/conversations').then(function (d) {
        document.getElementById('convs').innerHTML = d.conversations.map(function (c) {
          var w = c.with_user || { display_name: 'Unknown' };
          return '<div class="conv' + (c.id === active ? ' on' : '') + '" data-id="' + c.id + '"><div class="av">' + initial(w.display_name) + '</div>' +
            '<div><div class="cn">' + esc(w.display_name) + '</div><div class="cl">' + esc(c.last_message ? c.last_message.body : '') + '</div></div>' +
            (Number(c.unread) ? '<span class="un">' + c.unread + '</span>' : '') + '</div>';
        }).join('');
        [].forEach.call(document.querySelectorAll('.conv'), function (el) { el.addEventListener('click', function () { go('/inbox?c=' + el.dataset.id); }); });
        if (!active && d.conversations.length) go('/inbox?c=' + d.conversations[0].id);
      });
    }
    function openThread() {
      api('/api/v1/conversations/' + active + '/messages').then(function (d) {
        var t = document.getElementById('thread');
        t.innerHTML = '<div class="msgs" id="msgs">' + d.messages.map(function (m) {
          return '<div class="bub' + (m.sender.id === me.id ? ' me' : '') + '">' + esc(m.body) + '<small>' + time(m.created_at) + '</small></div>';
        }).join('') + '</div><form class="compose" id="cf"><input id="ci" placeholder="Write a message…" autocomplete="off"><button class="btn">Send</button></form>';
        var box = document.getElementById('msgs'); box.scrollTop = box.scrollHeight;
        document.getElementById('cf').addEventListener('submit', function (e) {
          e.preventDefault();
          var v = document.getElementById('ci').value.trim();
          if (!v) return;
          api('/api/v1/conversations/' + active + '/messages', { method: 'POST', body: { body: v } }).then(openThread);
        });
      }).catch(function (err) { document.getElementById('thread').innerHTML = '<div class="empty">' + esc(err.message) + '</div>'; });
    }
    loadConvs().then(function () { if (active) openThread(); });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/inbox') return inbox();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Murmur</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
