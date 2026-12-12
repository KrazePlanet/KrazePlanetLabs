/* Inkwell web app: every page is rendered from the JSON API (/api/v1/*). */
(function () {
  'use strict';
  var KEY = 'inkwell_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');
  var COLORS = ['#ffffff', '#fde68a', '#bbf7d0', '#bfdbfe', '#fecaca', '#e9d5ff'];

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function go(p) { location.assign(p); }
  function ago(d) {
    var s = (Date.now() - new Date(d).getTime()) / 1000;
    if (s < 60) return 'just now';
    if (s < 3600) return Math.floor(s / 60) + 'm ago';
    if (s < 86400) return Math.floor(s / 3600) + 'h ago';
    return new Date(d).toLocaleDateString();
  }
  function api(path, opts) {
    opts = opts || {};
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers.Authorization = 'Bearer ' + token;
    return fetch(path, { method: opts.method || 'GET', headers: headers, body: opts.body ? JSON.stringify(opts.body) : undefined })
      .then(function (res) {
        if (res.status === 204) return {};
        return res.json().catch(function () { return {}; }).then(function (data) {
          if (!res.ok) throw new Error((data.error && data.error.message) || 'Something went wrong.');
          return data;
        });
      });
  }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem(KEY, t); else localStorage.removeItem(KEY); }

  function header() {
    var h = '<a class="logo" href="' + (me ? '/notes' : '/') + '"><i>I</i> Inkwell</a><nav class="nav">';
    h += me
      ? '<a href="/notes">Notes</a><span class="muted">' + esc(me.full_name) + '</span><a href="#" id="logout">Sign out</a>'
      : '<a href="/login">Sign in</a><a class="btn" href="/signup">Get Inkwell free</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v1/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Inkwell'; header(); $main.innerHTML = html; }

  function home() {
    if (me) return go('/notes');
    page('Private notes',
      '<section class="hero"><h1>Your thoughts,<br>for your eyes only.</h1>' +
      '<p>Inkwell is a calm, private place for notes, lists and journals. Synced everywhere, visible to no one but you.</p>' +
      '<a class="btn" href="/signup">Get Inkwell free</a> <a class="btn ghost" href="/login" style="margin-left:8px">Sign in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Private by default</h3><p>Every note is locked to your account. No sharing, no leaks.</p></div>' +
      '<div class="card"><h3>Autosave</h3><p>Changes save as you type, on every device.</p></div>' +
      '<div class="card"><h3>Pins &amp; colours</h3><p>Keep what matters on top and colour-code the rest.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/notes');
    page(signup ? 'Create your account' : 'Sign in',
      '<div class="auth card"><h1>' + (signup ? 'Start writing' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create your free Inkwell account.' : 'Sign in to your notes.') + '</p><form id="f">' +
      (signup ? '<label>Name</label><input name="full_name" required autocomplete="name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Sign in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Sign in</a>' : 'New to Inkwell? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = { email: f.get('email'), password: f.get('password') };
      if (signup) payload.full_name = f.get('full_name');
      api('/api/v1/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/notes'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function notes() {
    if (!me) return go('/login');
    page('Notes', '<div class="wrap"><div class="head"><div><h2>Notes</h2><div class="muted" id="count"></div></div>' +
      '<button class="btn" id="new">+ New note</button></div><div class="board" id="board"><p class="muted">Loading…</p></div></div><div id="modal"></div>');

    function load() {
      api('/api/v1/notes').then(function (d) {
        document.getElementById('count').textContent = d.notes.length + (d.notes.length === 1 ? ' note' : ' notes');
        document.getElementById('board').innerHTML = d.notes.length ? d.notes.map(function (n) {
          return '<div class="note" data-id="' + n.id + '" style="background:' + esc(n.color) + '">' +
            '<div class="nt"><span>' + (esc(n.title) || '<span class="muted">Untitled</span>') + '</span>' + (n.pinned ? '<span class="pin">📌</span>' : '') + '</div>' +
            '<div class="nb">' + esc(n.body) + '</div><div class="nd">Edited ' + ago(n.updated_at) + '</div></div>';
        }).join('') : '<p class="muted">No notes yet. Create your first one.</p>';
        [].forEach.call(document.querySelectorAll('.note'), function (el) { el.addEventListener('click', function () { open(Number(el.dataset.id)); }); });
      });
    }

    function open(id) {
      api('/api/v1/notes/' + id).then(function (d) { editor(d.note); }).catch(function (err) { alert(err.message); });
    }

    function editor(n) {
      var m = document.getElementById('modal');
      m.innerHTML = '<div class="modal"><div class="editor" style="background:' + esc(n.color) + '">' +
        '<input class="t" id="et" placeholder="Title" value="' + esc(n.title) + '">' +
        '<textarea id="eb" placeholder="Write something…">' + esc(n.body) + '</textarea>' +
        '<div class="bar">' + COLORS.map(function (c) { return '<span class="sw' + (c === n.color ? ' on' : '') + '" data-c="' + c + '" style="background:' + c + '"></span>'; }).join('') +
        '<button class="btn ghost sm" id="pin">' + (n.pinned ? 'Unpin' : 'Pin') + '</button><button class="btn danger sm" id="del">Delete</button>' +
        '<span class="status" id="st">Saved</span><button class="btn sm" id="done">Done</button></div></div></div>';
      var timer = null;
      var st = document.getElementById('st');
      function save(patch) {
        st.textContent = 'Saving…';
        return api('/api/v1/notes/' + n.id, { method: 'PATCH', body: patch })
          .then(function (d) { n = d.note; st.textContent = 'Saved'; })
          .catch(function (err) { st.textContent = err.message; });
      }
      function queue() { st.textContent = 'Editing…'; clearTimeout(timer); timer = setTimeout(function () { save({ title: document.getElementById('et').value, body: document.getElementById('eb').value }); }, 600); }
      document.getElementById('et').addEventListener('input', queue);
      document.getElementById('eb').addEventListener('input', queue);
      [].forEach.call(m.querySelectorAll('.sw'), function (s) {
        s.addEventListener('click', function () {
          save({ color: s.dataset.c }).then(function () {
            m.querySelector('.editor').style.background = n.color;
            [].forEach.call(m.querySelectorAll('.sw'), function (x) { x.classList.toggle('on', x.dataset.c === n.color); });
          });
        });
      });
      document.getElementById('pin').addEventListener('click', function (e) {
        save({ pinned: !n.pinned }).then(function () { e.target.textContent = n.pinned ? 'Unpin' : 'Pin'; });
      });
      document.getElementById('del').addEventListener('click', function () {
        if (!confirm('Delete this note? This cannot be undone.')) return;
        api('/api/v1/notes/' + n.id, { method: 'DELETE' }).then(function () { m.innerHTML = ''; load(); });
      });
      function close() {
        clearTimeout(timer);
        var t = document.getElementById('et').value;
        var b = document.getElementById('eb').value;
        var p = (t !== n.title || b !== n.body) ? save({ title: t, body: b }) : Promise.resolve();
        p.then(function () { m.innerHTML = ''; load(); });
      }
      document.getElementById('done').addEventListener('click', close);
      m.querySelector('.modal').addEventListener('click', function (e) { if (e.target === e.currentTarget) close(); });
      document.getElementById('eb').focus();
    }

    document.getElementById('new').addEventListener('click', function () {
      api('/api/v1/notes', { method: 'POST', body: { title: '', body: '' } }).then(function (d) { load(); editor(d.note); });
    });
    load();
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/notes') return notes();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Inkwell</a></p></div>');
  }

  if (token) api('/api/v1/me').then(function (d) { me = d.user; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
