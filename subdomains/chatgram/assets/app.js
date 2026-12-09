/* ChatGram SPA — talks only to the JSON REST API at /api/*.
 * Every page load and action produces /api/* JSON traffic (visible in Burp). */
(function () {
  'use strict';
  var API = '/api';
  var token = localStorage.getItem('cg_token') || '';
  var me = null;

  /* ── API helper ─────────────────────────────────────── */
  function api(method, path, body) {
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers['Authorization'] = 'Bearer ' + token;
    return fetch(API + path, {
      method: method,
      headers: headers,
      body: body ? JSON.stringify(body) : undefined
    }).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (data) {
        return { status: r.status, ok: r.ok, data: data };
      });
    });
  }

  /* ── helpers ────────────────────────────────────────── */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function img(src) { src = src || ''; if (!src) return '/assets/faces/f06.jpg'; if (/^https?:|^\//.test(src)) return src; return '/' + src; }
  function navigate(path) { history.pushState({}, '', path); render(); }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem('cg_token', t); else localStorage.removeItem('cg_token'); }

  // Intercept internal link clicks for client-side routing
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-link]') : null;
    if (!a) return;
    e.preventDefault();
    navigate(a.getAttribute('href'));
  });
  window.addEventListener('popstate', render);

  /* ── nav ────────────────────────────────────────────── */
  function nav() {
    var right = token
      ? '<a data-link href="/profile/' + esc(me ? me.username : '') + '" class="px-nav-link">Profile</a>' +
        '<a data-link href="/settings" class="px-nav-link">Settings</a>' +
        (me && me.role === 'admin' ? '<a data-link href="/admin" class="px-nav-link">Console</a>' : '') +
        '<a href="#" id="cg-logout" class="btn btn-secondary btn-sm">Log out</a>'
      : '<a data-link href="/login" class="btn btn-secondary btn-sm">Sign in</a>' +
        '<a data-link href="/register" class="btn btn-primary btn-sm">Get started</a>';
    return '<header class="px-nav cg-nav"><div class="px-nav-inner">' +
      '<a data-link href="/" class="px-brand cg-brand"><span>ChatGram</span></a>' +
      '<nav class="px-nav-links">' +
      '<a data-link href="/" class="px-nav-link">Feed</a>' + right +
      '</nav></div></header>';
  }

  function mount(html) {
    document.getElementById('app').innerHTML = nav() + '<div class="cg-feed">' + html + '</div>';
    var lo = document.getElementById('cg-logout');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); setToken(''); me = null; navigate('/'); });
  }

  /* ── pages ──────────────────────────────────────────── */
  function pageFeed() {
    api('GET', '/posts').then(function (res) {
      var posts = (res.data && res.data.posts) || [];
      var composer = token
        ? '<div class="cg-composer"><form id="cg-new">' +
          '<input class="px-input" id="np-img" placeholder="Image URL (e.g. /assets/photos/p03.jpg)" style="margin-bottom:8px">' +
          '<textarea id="np-cap" placeholder="Write a caption..."></textarea>' +
          '<div class="cg-composer-row2"><span style="flex:1"></span><button class="btn btn-primary">Share</button></div>' +
          '</form></div>'
        : '<div class="cg-guest"><div class="cg-guest-title">See photos from the community.</div>' +
          '<a data-link href="/register" class="btn btn-primary btn-block">Create account</a>' +
          '<a data-link href="/login" class="btn btn-secondary btn-block" style="margin-top:8px">Log in</a></div>';
      var feed = posts.map(postCard).join('') || '<div class="cg-empty">No posts yet.</div>';
      mount(composer + feed);
      var f = document.getElementById('cg-new');
      if (f) f.addEventListener('submit', function (e) {
        e.preventDefault();
        api('POST', '/posts', { caption: document.getElementById('np-cap').value, image_url: document.getElementById('np-img').value })
          .then(function () { pageFeed(); });
      });
      bindLikes();
    });
  }

  function postCard(p) {
    return '<article class="cg-post" data-id="' + p.id + '">' +
      '<header class="cg-post-head"><a data-link href="/profile/' + esc(p.username) + '" class="cg-post-author">' +
      '<span class="cg-ring"><span class="avatar avatar-sm"><img src="' + esc(img(p.profile_picture)) + '" alt=""></span></span>' +
      '<span class="cg-post-id"><span class="cg-uname">' + esc(p.username) + '</span></span></a></header>' +
      '<div class="cg-post-media"><img src="' + esc(img(p.image_url)) + '" alt="" loading="lazy"></div>' +
      '<div class="cg-actions"><div class="cg-actions-left">' +
      '<button class="cg-icon-btn cg-like" data-id="' + p.id + '" aria-label="Like">♥</button></div></div>' +
      '<div class="cg-post-body"><div class="cg-likes"><span class="cg-lc-' + p.id + '">' + (p.likes || 0) + '</span> likes</div>' +
      '<p class="cg-caption"><a data-link href="/profile/' + esc(p.username) + '" class="cg-caption-user">' + esc(p.username) + '</a> ' + esc(p.caption) + '</p></div>' +
      '</article>';
  }

  function bindLikes() {
    [].forEach.call(document.querySelectorAll('.cg-like'), function (b) {
      b.addEventListener('click', function () {
        if (!token) return navigate('/login');
        var id = b.getAttribute('data-id');
        api('POST', '/posts/' + id + '/like').then(function (res) {
          if (res.data && typeof res.data.likes !== 'undefined') {
            var c = document.querySelector('.cg-lc-' + id);
            if (c) c.textContent = res.data.likes;
            b.classList.add('liked');
          }
        });
      });
    });
  }

  function pageLogin() {
    mount('<div class="cg-composer"><h2 style="margin:0 0 12px">Sign in</h2>' +
      '<form id="cg-login"><input class="px-input" id="li-id" placeholder="Email or username" style="margin-bottom:8px">' +
      '<input class="px-input" id="li-pw" type="password" placeholder="Password" style="margin-bottom:12px">' +
      '<button class="btn btn-primary btn-block">Log in</button>' +
      '<p id="li-err" style="color:#ed4956;font-size:.85rem;margin-top:10px"></p></form>' +
      '<p style="margin-top:10px;font-size:.85rem">No account? <a data-link href="/register">Create one</a></p></div>');
    document.getElementById('cg-login').addEventListener('submit', function (e) {
      e.preventDefault();
      api('POST', '/login', { email: document.getElementById('li-id').value, password: document.getElementById('li-pw').value })
        .then(function (res) {
          if (res.ok && res.data.token) { setToken(res.data.token); me = res.data.user; navigate('/'); }
          else document.getElementById('li-err').textContent = (res.data && res.data.message) || 'Login failed';
        });
    });
  }

  function pageRegister() {
    mount('<div class="cg-composer"><h2 style="margin:0 0 12px">Create your account</h2>' +
      '<form id="cg-reg"><input class="px-input" id="r-full" placeholder="Full name" style="margin-bottom:8px">' +
      '<input class="px-input" id="r-user" placeholder="Username" style="margin-bottom:8px">' +
      '<input class="px-input" id="r-email" placeholder="Email" style="margin-bottom:8px">' +
      '<input class="px-input" id="r-pw" type="password" placeholder="Password (min 6)" style="margin-bottom:12px">' +
      '<button class="btn btn-primary btn-block">Create account</button>' +
      '<p id="r-err" style="color:#ed4956;font-size:.85rem;margin-top:10px"></p></form></div>');
    document.getElementById('cg-reg').addEventListener('submit', function (e) {
      e.preventDefault();
      api('POST', '/register', {
        full_name: document.getElementById('r-full').value,
        username: document.getElementById('r-user').value,
        email: document.getElementById('r-email').value,
        password: document.getElementById('r-pw').value
      }).then(function (res) {
        if (res.ok && res.data.token) { setToken(res.data.token); me = res.data.user; navigate('/'); }
        else document.getElementById('r-err').textContent = (res.data && res.data.message) || 'Registration failed';
      });
    });
  }

  function pageProfile(username) {
    api('GET', '/profile/' + encodeURIComponent(username)).then(function (res) {
      if (!res.ok) return mount('<div class="cg-empty">User not found.</div>');
      var u = res.data.user, posts = res.data.posts || [];
      var badge = u.role === 'admin' ? ' <span class="cg-verified" title="admin">A</span>' : '';
      var grid = posts.map(function (p) {
        return '<div class="cg-grid-cell"><img src="' + esc(img(p.image_url)) + '" alt=""></div>';
      }).join('') || '<div class="cg-empty">No posts yet.</div>';
      mount('<div class="cg-profile">' +
        '<div class="cg-profile-head"><span class="cg-ring"><span class="avatar avatar-lg"><img src="' + esc(img(u.profile_picture)) + '" alt=""></span></span>' +
        '<div><div class="cg-profile-name">' + esc(u.full_name || u.username) + badge + '</div>' +
        '<div class="cg-profile-handle">@' + esc(u.username) + ' · <span style="color:#8e8e8e">' + esc(u.role) + '</span></div>' +
        '<div class="cg-profile-email">' + esc(u.email) + '</div>' +
        '<p class="cg-profile-bio">' + esc(u.bio) + '</p></div></div>' +
        '<div class="cg-grid">' + grid + '</div></div>');
    });
  }

  function pageSettings() {
    if (!token) return navigate('/login');
    api('GET', '/me').then(function (res) {
      if (!res.ok) { setToken(''); return navigate('/login'); }
      me = res.data.user;
      mount('<div class="cg-composer"><h2 style="margin:0 0 4px">Edit profile</h2>' +
        '<p style="font-size:.82rem;color:#8e8e8e;margin:0 0 14px">Saved via <code>PUT /api/profile</code>.</p>' +
        '<form id="cg-set"><label style="font-size:.8rem;font-weight:600">Full name</label>' +
        '<input class="px-input" id="s-full" value="' + esc(me.full_name) + '" style="margin:4px 0 10px">' +
        '<label style="font-size:.8rem;font-weight:600">Bio</label>' +
        '<textarea id="s-bio" style="margin:4px 0 12px">' + esc(me.bio) + '</textarea>' +
        '<button class="btn btn-primary">Save changes</button>' +
        '<span id="s-msg" style="margin-left:10px;font-size:.85rem;color:#0095f6"></span></form></div>');
      document.getElementById('cg-set').addEventListener('submit', function (e) {
        e.preventDefault();
        api('PUT', '/profile', { full_name: document.getElementById('s-full').value, bio: document.getElementById('s-bio').value })
          .then(function (res) {
            document.getElementById('s-msg').textContent = (res.data && res.data.message) || 'Saved';
          });
      });
    });
  }

  function pageAdmin() {
    api('GET', '/admin/users').then(function (res) {
      if (res.status === 403) return mount('<div class="cg-empty"><b>403 — Admin access required.</b><br>This console is staff-only.</div>');
      if (!res.ok) return mount('<div class="cg-empty">Error.</div>');
      var rows = (res.data.users || []).map(function (u) {
        return '<tr><td>' + u.id + '</td><td>@' + esc(u.username) + '</td><td>' + esc(u.full_name) + '</td><td>' + esc(u.email) + '</td><td>' + esc(u.role) + '</td></tr>';
      }).join('');
      mount('<div class="cg-composer"><h2 style="margin:0 0 12px">Moderation Console</h2>' +
        '<table class="cg-admin"><thead><tr><th>ID</th><th>User</th><th>Name</th><th>Email</th><th>Role</th></tr></thead><tbody>' + rows + '</tbody></table></div>');
    });
  }

  /* ── router ─────────────────────────────────────────── */
  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/' || p === '') return pageFeed();
    if (p === '/login') return pageLogin();
    if (p === '/register') return pageRegister();
    if (p === '/settings') return pageSettings();
    if (p === '/admin') return pageAdmin();
    var m = p.match(/^\/profile\/([^/]+)$/);
    if (m) return pageProfile(decodeURIComponent(m[1]));
    mount('<div class="cg-empty">Page not found.</div>');
  }

  function render() {
    if (token && !me) {
      api('GET', '/me').then(function (res) {
        if (res.ok) me = res.data.user; else setToken('');
        route();
      });
    } else {
      route();
    }
  }

  render();
})();
