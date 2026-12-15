/* Huddle web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'huddle_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var TINTS = ['#7c3aed', '#db2777', '#0891b2', '#16a34a', '#ea580c', '#4f46e5', '#ca8a04'];

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function initials(n) { return String(n || '?').split(/\s+/).map(function (x) { return x.charAt(0); }).join('').slice(0, 2).toUpperCase(); }
  function av(u) { return '<div class="av" style="background:' + TINTS[(u.id || 0) % TINTS.length] + '">' + esc(initials(u.full_name)) + '</div>'; }
  function time(d) { return new Date(d).toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' }); }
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

  function header(active) {
    var h = '<a class="logo" href="' + (me ? '/chat' : '/') + '"><i>H</i> Huddle</a><nav class="nav">';
    h += me
      ? '<a href="/chat"' + (active === 'chat' ? ' class="on"' : '') + '>Chat</a><a href="/people"' + (active === 'people' ? ' class="on"' : '') + '>People</a>' +
        '<a href="/profile"' + (active === 'profile' ? ' class="on"' : '') + '>' + esc(me.full_name) + '</a><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Start a workspace</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html, active) { document.title = title + ' · Huddle'; header(active); $main.innerHTML = html; }
  function fatal(err) { $main.innerHTML = '<div class="wrap center"><h2>' + esc(err.message) + '</h2><p><a href="/chat">Back to chat</a></p></div>'; }

  function home() {
    if (me) return go('/chat');
    page('Team chat that respects privacy',
      '<section class="hero"><h1>Your team,<br>in one place.</h1>' +
      '<p>Channels, mentions and a people directory for small teams. Everyone controls who can see their phone number.</p>' +
      '<a class="btn" href="/signup">Start a workspace</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Channels</h3><p>Keep conversations organised by topic.</p></div>' +
      '<div class="card"><h3>@mentions</h3><p>Pull the right person in with a quick @.</p></div>' +
      '<div class="card"><h3>Privacy controls</h3><p>Keep your number private and only share it when you choose.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/chat');
    page(signup ? 'Start a workspace' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Start your workspace' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Your team is already waiting inside.' : 'Sign in to your workspace.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="full_name" required autocomplete="name"><label>Workspace name</label><input name="workspace" required maxlength="80" placeholder="e.g. Northwind Studio">' : '') +
      '<label>Work email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:6px">' + (signup ? 'Create workspace' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already on Huddle? <a href="/login">Sign in</a>' : 'New to Huddle? <a href="/signup">Start a workspace</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) { payload.full_name = f.get('full_name'); payload.workspace = f.get('workspace'); }
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/chat'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function highlight(body) {
    return esc(body).replace(/@([A-Z][\w']*(?: [A-Z][\w']*)?)/g, '<span class="mention">@$1</span>');
  }

  function chat() {
    if (!me) return go('/login');
    page('Chat', '<div class="app"><aside class="side"><h4>' + esc(me.workspace) + '</h4><div class="lbl">Channels</div><div id="chs"></div></aside>' +
      '<section class="chan"><div class="head" id="head"></div><div class="msgs" id="msgs"></div>' +
      '<div class="composer"><div class="pop" id="pop"></div><form id="mf"><input id="box" name="body" autocomplete="off" maxlength="2000" placeholder="Message... (type @ to mention someone)"><button class="btn">Send</button></form><div class="err" id="merr"></div></div></section></div>', 'chat');
    var current = Number(new URLSearchParams(location.search).get('c')) || 0;
    api('/api/v1/channels').then(function (d) {
      if (!d.channels.length) return;
      if (!d.channels.some(function (c) { return c.id === current; })) current = d.channels[0].id;
      document.getElementById('chs').innerHTML = d.channels.map(function (c) {
        return '<a href="/chat?c=' + c.id + '"' + (c.id === current ? ' class="on"' : '') + '># ' + esc(c.name) + '</a>';
      }).join('');
      load();
    }).catch(fatal);

    function load() {
      api('/api/v1/channels/' + current + '/messages').then(function (d) {
        document.getElementById('head').innerHTML = '<b># ' + esc(d.channel.name) + '</b><span>' + esc(d.channel.topic) + '</span>';
        var box = document.getElementById('msgs');
        box.innerHTML = d.messages.map(function (m) {
          return '<div class="msg">' + av(m.author) + '<div><b>' + esc(m.author.full_name) + '</b><time>' + time(m.created_at) + '</time><p>' + highlight(m.body) + '</p></div></div>';
        }).join('') || '<p class="muted">No messages yet.</p>';
        box.scrollTop = box.scrollHeight;
      });
    }

    // @mention autocomplete.
    var input = document.getElementById('box');
    var pop = document.getElementById('pop');
    var items = [];
    var sel = 0;
    var seq = 0;
    function mentionQuery() {
      var upto = input.value.slice(0, input.selectionStart);
      var m = /(?:^|\s)@([\w' ]{0,30})$/.exec(upto);
      return m ? m[1] : null;
    }
    function close() { pop.style.display = 'none'; items = []; }
    function render() {
      pop.innerHTML = items.map(function (u, i) {
        return '<div data-i="' + i + '"' + (i === sel ? ' class="sel"' : '') + '><b>' + esc(u.full_name) + '</b><span>' + esc(u.job_title) + '</span></div>';
      }).join('');
      pop.style.display = items.length ? 'block' : 'none';
      [].forEach.call(pop.children, function (el) { el.addEventListener('mousedown', function (e) { e.preventDefault(); pick(Number(el.dataset.i)); }); });
    }
    function pick(i) {
      var u = items[i];
      if (!u) return;
      var pos = input.selectionStart;
      var before = input.value.slice(0, pos).replace(/@([\w' ]{0,30})$/, '@' + u.full_name + ' ');
      input.value = before + input.value.slice(pos);
      input.setSelectionRange(before.length, before.length);
      close();
      input.focus();
    }
    input.addEventListener('input', function () {
      var q = mentionQuery();
      if (q === null || !q.trim()) return close();
      var mine = ++seq;
      api('/api/v1/users/search?q=' + encodeURIComponent(q.trim())).then(function (d) {
        if (mine !== seq) return;
        items = d.users; sel = 0; render();
      }).catch(close);
    });
    input.addEventListener('keydown', function (e) {
      if (!items.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = (sel + 1) % items.length; render(); }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = (sel + items.length - 1) % items.length; render(); }
      else if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); pick(sel); }
      else if (e.key === 'Escape') close();
    });
    input.addEventListener('blur', function () { setTimeout(close, 150); });

    document.getElementById('mf').addEventListener('submit', function (e) {
      e.preventDefault();
      var body = input.value.trim();
      if (!body) return;
      api('/api/v1/channels/' + current + '/messages', { method: 'POST', body: { body: body } })
        .then(function () { input.value = ''; document.getElementById('merr').textContent = ''; load(); })
        .catch(function (err) { document.getElementById('merr').textContent = err.message; });
    });
  }

  function people() {
    if (!me) return go('/login');
    page('People', '<div class="wrap"><h2>People</h2><p class="muted">Everyone in ' + esc(me.workspace) + '. Phone numbers appear only for people who chose to share them.</p><div class="people" id="pp"></div></div>', 'people');
    api('/api/v1/members').then(function (d) {
      document.getElementById('pp').innerHTML = d.members.map(function (m) {
        return '<div class="card person"><div class="row">' + av(m) + '<div><b>' + esc(m.full_name) + (m.is_admin ? '<span class="tag">Admin</span>' : '') + '</b><span class="muted">' + esc(m.job_title) + '</span></div></div>' +
          '<dl><dt>Email</dt><dd>' + esc(m.email) + '</dd><dt>Phone</dt><dd>' + (m.phone ? esc(m.phone) : '<span class="muted">Private</span>') + '</dd>' +
          (m.status_text ? '<dt>Status</dt><dd>' + esc(m.status_text) + '</dd>' : '') + '</dl></div>';
      }).join('');
    }).catch(fatal);
  }

  function profile() {
    if (!me) return go('/login');
    page('Your profile', '<div class="wrap" style="max-width:560px"><div class="card"><h2>Your profile</h2><form id="pf">' +
      '<label>Full name</label><input name="full_name" required maxlength="100" value="' + esc(me.full_name) + '">' +
      '<label>Job title</label><input name="job_title" required maxlength="80" value="' + esc(me.job_title) + '">' +
      '<label>Status</label><input name="status_text" maxlength="80" value="' + esc(me.status_text) + '">' +
      '<label>Phone</label><input name="phone" maxlength="30" value="' + esc(me.phone || '') + '" placeholder="+44 7700 900000">' +
      '<label>Who can see my phone number?</label><select name="phone_visibility"><option value="private"' + (me.phone_visibility === 'private' ? ' selected' : '') + '>Only me</option>' +
      '<option value="everyone"' + (me.phone_visibility === 'everyone' ? ' selected' : '') + '>Everyone in the workspace</option></select>' +
      '<div class="err" id="perr"></div><button class="btn">Save</button></form></div></div>', 'profile');
    document.getElementById('pf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var out = document.getElementById('perr');
      api('/api/v1/me', { method: 'PATCH', body: { full_name: f.get('full_name'), job_title: f.get('job_title'), status_text: f.get('status_text'), phone: f.get('phone'), phone_visibility: f.get('phone_visibility') } })
        .then(function (d) { me = d.user; header('profile'); out.className = 'err okmsg'; out.textContent = 'Saved.'; })
        .catch(function (err) { out.className = 'err'; out.textContent = err.message; });
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/chat') return chat();
    if (p === '/people') return people();
    if (p === '/profile') return profile();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Huddle</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
