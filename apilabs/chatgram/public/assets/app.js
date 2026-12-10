/* ChatGram SPA — talks only to the JSON REST API at /api/*.
 * Full feature set: stories, feed, composer w/ upload, explore+search,
 * profiles w/ follow + stats, settings (avatar picker/upload), admin console. */
(function () {
  'use strict';
  var API = '/api';
  var token = localStorage.getItem('cg_token') || '';
  var me = null;
  var FACES = ['assets/faces/f01.jpg', 'assets/faces/f02.jpg', 'assets/faces/f03.jpg', 'assets/faces/f04.jpg', 'assets/faces/f05.jpg', 'assets/faces/f06.jpg'];

  var ICON = {
    heart: '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>',
    heartF: '<svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor" stroke="currentColor" stroke-width="1.5"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1a5.5 5.5 0 1 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8z"/></svg>',
    comment: '<svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.9-.9L3 21l1.9-5.6A8.5 8.5 0 0 1 12.5 3 8.4 8.4 0 0 1 21 11.5z"/></svg>',
    share: '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>',
    bookmark: '<svg viewBox="0 0 24 24" width="23" height="23" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>',
    check: '<svg viewBox="0 0 24 24" width="8" height="8" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>'
  };

  /* ── API helpers ───────────────────────────────────── */
  function api(method, path, body) {
    var headers = { 'Content-Type': 'application/json' };
    if (token) headers['Authorization'] = 'Bearer ' + token;
    return fetch(API + path, { method: method, headers: headers, body: body ? JSON.stringify(body) : undefined })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { status: r.status, ok: r.ok, data: d }; }); });
  }
  function apiUpload(file) {
    var fd = new FormData(); fd.append('image', file);
    var headers = {}; if (token) headers['Authorization'] = 'Bearer ' + token;
    return fetch(API + '/upload', { method: 'POST', headers: headers, body: fd })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { status: r.status, ok: r.ok, data: d }; }); });
  }

  /* ── utils ─────────────────────────────────────────── */
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function img(src) { src = src || ''; if (!src) return '/assets/faces/f06.jpg'; if (/^https?:|^\//.test(src)) return src; return '/' + src; }
  function nfmt(n) { n = +n || 0; return n >= 1000 ? (n / 1000).toFixed(n >= 10000 ? 0 : 1).replace(/\.0$/, '') + 'k' : '' + n; }
  // Real page navigation (full request to the server) so every page URL —
  // /, /explore, /login, /register, /profile/x, /settings, /admin — shows up as
  // its own GET in proxies like Burp. Data still flows through /api/* via fetch.
  function navigate(path) { window.location.assign(path); }
  function setToken(t) { token = t || ''; if (t) localStorage.setItem('cg_token', t); else localStorage.removeItem('cg_token'); }
  function verifiedBadge(on) { return on ? '<span class="cg-verified" title="Verified">' + ICON.check + '</span>' : ''; }

  // data-link anchors navigate natively (no pushState interception).

  /* ── nav ───────────────────────────────────────────── */
  function nav() {
    var links = '<a data-link href="/" class="px-nav-link">Feed</a>' +
      '<a data-link href="/explore" class="px-nav-link">Explore</a>';
    if (token) {
      links += '<a data-link href="/profile/' + esc(me ? me.username : '') + '" class="px-nav-link">Profile</a>' +
        '<a data-link href="/settings" class="px-nav-link">Settings</a>' +
        (me && me.role === 'admin' ? '<a data-link href="/admin" class="px-nav-link">Console</a>' : '') +
        '<a href="#" id="cg-logout" class="btn btn-secondary btn-sm">Log out</a>';
    } else {
      links += '<a data-link href="/login" class="btn btn-secondary btn-sm">Sign in</a>' +
        '<a data-link href="/register" class="btn btn-primary btn-sm">Get started</a>';
    }
    return '<header class="px-nav cg-nav"><div class="px-nav-inner">' +
      '<a data-link href="/" class="px-brand cg-brand"><span>ChatGram</span></a>' +
      '<nav class="px-nav-links">' + links + '</nav></div></header>';
  }
  function mount(html, cls) {
    document.getElementById('app').innerHTML = nav() + '<div class="cg-feed ' + (cls || '') + '">' + html + '</div>';
    var lo = document.getElementById('cg-logout');
    if (lo) lo.addEventListener('click', function (e) { e.preventDefault(); setToken(''); me = null; navigate('/'); });
  }

  /* ── post card ─────────────────────────────────────── */
  function postCard(p) {
    return '<article class="cg-post" data-id="' + p.id + '">' +
      '<header class="cg-post-head"><a data-link href="/profile/' + esc(p.username) + '" class="cg-post-author">' +
      '<span class="cg-ring"><span class="avatar avatar-sm"><img src="' + esc(img(p.profile_picture)) + '" alt=""></span></span>' +
      '<span class="cg-post-id"><span class="cg-uname">' + esc(p.username) + verifiedBadge(p.is_verified) + '</span>' +
      (p.location ? '<span class="cg-loc">' + esc(p.location) + '</span>' : '') + '</span></a>' +
      '<button class="cg-more" aria-label="More">&#8943;</button></header>' +
      '<div class="cg-post-media" data-like="' + p.id + '"><img src="' + esc(img(p.image_url)) + '" alt="" loading="lazy"></div>' +
      '<div class="cg-actions"><div class="cg-actions-left">' +
      '<button class="cg-icon-btn cg-like ' + (p.liked ? 'liked' : '') + '" data-id="' + p.id + '" aria-label="Like">' + (p.liked ? ICON.heartF : ICON.heart) + '</button>' +
      '<span class="cg-icon-btn">' + ICON.comment + '</span>' +
      '<button class="cg-icon-btn cg-share" data-user="' + esc(p.username) + '" aria-label="Share">' + ICON.share + '</button></div>' +
      '<span class="cg-icon-btn">' + ICON.bookmark + '</span></div>' +
      '<div class="cg-post-body"><div class="cg-likes"><span class="cg-lc-' + p.id + '">' + nfmt(p.likes) + '</span> likes</div>' +
      '<p class="cg-caption"><a data-link href="/profile/' + esc(p.username) + '" class="cg-caption-user">' + esc(p.username) + '</a> ' + esc(p.caption) + '</p></div></article>';
  }

  function bindPostActions() {
    [].forEach.call(document.querySelectorAll('.cg-like'), function (b) {
      b.addEventListener('click', function () { toggleLike(b.getAttribute('data-id'), b); });
    });
    [].forEach.call(document.querySelectorAll('.cg-post-media[data-like]'), function (m) {
      m.addEventListener('dblclick', function () {
        var id = m.getAttribute('data-like');
        var b = document.querySelector('.cg-like[data-id="' + id + '"]');
        if (b && !b.classList.contains('liked')) toggleLike(id, b);
        heartPop(m);
      });
    });
    [].forEach.call(document.querySelectorAll('.cg-share'), function (b) {
      b.addEventListener('click', function () {
        var u = location.origin + '/profile/' + b.getAttribute('data-user');
        if (navigator.clipboard) navigator.clipboard.writeText(u);
        b.textContent = '✓';
      });
    });
  }
  function toggleLike(id, btn) {
    if (!token) return navigate('/login');
    api('POST', '/posts/' + id + '/like').then(function (res) {
      if (!res.ok) return;
      var c = document.querySelector('.cg-lc-' + id); if (c) c.textContent = nfmt(res.data.likes);
      btn.classList.toggle('liked', !!res.data.liked);
      btn.innerHTML = res.data.liked ? ICON.heartF : ICON.heart;
    });
  }
  function heartPop(media) {
    var h = document.createElement('div'); h.className = 'cg-heart-pop'; h.innerHTML = ICON.heartF;
    media.appendChild(h); setTimeout(function () { h.remove(); }, 900);
  }

  /* ── guest gate (data requires login) ──────────────── */
  function guestGate(sub) {
    mount('<div class="cg-guest cg-guest-wall">' +
      '<div class="cg-guest-brand">ChatGram</div>' +
      '<div class="cg-guest-title">' + esc(sub || 'Log in to see photos and videos from your friends.') + '</div>' +
      '<a data-link href="/login" class="btn btn-primary btn-block">Log in</a>' +
      '<a data-link href="/register" class="btn btn-secondary btn-block" style="margin-top:8px">Create account</a></div>');
  }

  /* ── FEED ──────────────────────────────────────────── */
  function pageFeed() {
    if (!token) return guestGate();
    api('GET', '/posts').then(function (res) {
      var posts = (res.data && res.data.posts) || [];
      var filter = new URLSearchParams(location.search).get('filter') || 'all';
      var shown = posts.slice();
      if (filter === 'popular') shown.sort(function (a, b) { return b.likes - a.likes; });
      if (filter === 'featured') shown = shown.filter(function (p) { return p.is_verified; });

      // Stories come from your timeline (you + people you follow), not a global list.
      var seen = {}, creators = [];
      posts.forEach(function (p) { if (!me || p.user_id !== me.id) { if (!seen[p.username]) { seen[p.username] = 1; creators.push(p); } } });
      var stories = '<div class="cg-stories">';
      if (me) stories += storyEl('/settings', me.profile_picture, 'Your story', true);
      creators.forEach(function (c) { stories += storyEl('/profile/' + c.username, c.profile_picture, c.username, false); });
      stories += '</div>';

      var composer = token
        ? '<div class="cg-composer"><form id="cg-new">' +
          '<label class="cg-drop" id="cg-drop"><span class="cg-drop-inner" id="cg-drop-label">+ Tap to upload a photo</span>' +
          '<input type="file" id="np-file" accept="image/*" hidden></label>' +
          '<textarea id="np-cap" placeholder="Write a caption..."></textarea>' +
          '<div class="cg-composer-row2"><input class="px-input" id="np-loc" placeholder="Add location"><button class="btn btn-primary">Share</button></div>' +
          '<div id="np-msg" style="font-size:.8rem;color:#ed4956;margin-top:6px"></div></form></div>'
        : '<div class="cg-guest"><div class="cg-guest-title">See photos and videos from the community.</div>' +
          '<a data-link href="/register" class="btn btn-primary btn-block">Create account</a>' +
          '<a data-link href="/login" class="btn btn-secondary btn-block" style="margin-top:8px">Log in</a></div>';

      var tabs = '<div class="cg-tabs">' +
        tabEl('all', filter, 'For you') + tabEl('popular', filter, 'Popular') + tabEl('featured', filter, 'Featured') + '</div>';

      var feed = shown.map(postCard).join('') ||
        '<div class="cg-empty"><b>Your feed is quiet.</b><br>Follow creators to see their posts here.<br>' +
        '<a data-link href="/explore" class="btn btn-primary btn-sm" style="margin-top:12px">Explore creators</a></div>';
      mount(stories + composer + tabs + feed);
      bindPostActions();
      bindComposer();
    });
  }
  function storyEl(href, pic, name, self) {
    return '<a data-link href="' + href + '" class="cg-story"><span class="cg-story-ring ' + (self ? 'cg-story-self' : '') + '">' +
      '<span class="avatar"><img src="' + esc(img(pic)) + '" alt=""></span>' + (self ? '<span class="cg-story-plus">+</span>' : '') +
      '</span><span class="cg-story-name">' + esc(name) + '</span></a>';
  }
  function tabEl(key, cur, label) { return '<a data-link href="/?filter=' + key + '" class="cg-tab ' + (cur === key ? 'active' : '') + '">' + label + '</a>'; }
  function bindComposer() {
    var f = document.getElementById('cg-new'); if (!f) return;
    var fileInput = document.getElementById('np-file'), drop = document.getElementById('cg-drop'), picked = null;
    drop.addEventListener('click', function () { fileInput.click(); });
    fileInput.addEventListener('change', function () {
      picked = fileInput.files[0]; if (!picked) return;
      var rd = new FileReader(); rd.onload = function (e) { drop.style.backgroundImage = 'url(' + e.target.result + ')'; drop.classList.add('has-image'); document.getElementById('cg-drop-label').style.display = 'none'; };
      rd.readAsDataURL(picked);
    });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var cap = document.getElementById('np-cap').value, loc = document.getElementById('np-loc').value, msg = document.getElementById('np-msg');
      if (!picked) { msg.textContent = 'Please choose a photo.'; return; }
      msg.textContent = 'Uploading…';
      apiUpload(picked).then(function (up) {
        if (!up.ok) { msg.textContent = (up.data && up.data.message) || 'Upload failed'; return; }
        api('POST', '/posts', { caption: cap, location: loc, image_url: up.data.url }).then(function () { navigate('/'); });
      });
    });
  }

  /* ── EXPLORE ───────────────────────────────────────── */
  function pageExplore() {
    if (!token) return guestGate('Log in to explore creators and photos.');
    var q = new URLSearchParams(location.search).get('q') || '';
    Promise.all([api('GET', '/posts?scope=explore'), api('GET', '/users' + (q ? '?q=' + encodeURIComponent(q) : ''))]).then(function (r) {
      var posts = (r[0].data && r[0].data.posts) || [];
      var users = (r[1].data && r[1].data.users) || [];
      var people = '<div class="cg-card"><div class="cg-card-h">' + (q ? 'Results for “' + esc(q) + '”' : 'Discover creators') + '</div>' +
        (users.map(function (u) {
          return '<a data-link href="/profile/' + esc(u.username) + '" class="cg-creator">' +
            '<span class="cg-ring"><span class="avatar avatar-sm"><img src="' + esc(img(u.profile_picture)) + '" alt=""></span></span>' +
            '<span style="flex:1"><b>' + esc(u.username) + '</b> ' + verifiedBadge(u.is_verified) +
            '<br><span style="color:#8e8e8e;font-size:.8rem">' + esc(u.full_name) + ' · ' + nfmt(u.followers) + ' followers</span></span>' +
            '<span class="btn btn-secondary btn-sm">View</span></a>';
        }).join('') || '<div class="cg-empty">No people found.</div>') + '</div>';
      var grid = q ? '' : '<div class="cg-card-h" style="margin:4px 2px 8px">Explore photos</div><div class="cg-grid">' + posts.map(function (p) {
        return '<a data-link href="/profile/' + esc(p.username) + '" class="cg-grid-cell"><img src="' + esc(img(p.image_url)) + '" alt=""></a>';
      }).join('') + '</div>';
      mount('<form id="cg-search" class="cg-searchbar"><input class="px-input" id="sq" placeholder="Search creators…" value="' + esc(q) + '"><button class="btn btn-primary">Search</button></form>' + people + grid);
      document.getElementById('cg-search').addEventListener('submit', function (e) { e.preventDefault(); navigate('/explore?q=' + encodeURIComponent(document.getElementById('sq').value)); });
    });
  }

  /* ── AUTH ──────────────────────────────────────────── */
  function pageLogin() {
    mount('<div class="cg-composer"><h2 class="cg-h2">Sign in</h2>' +
      '<form id="cg-login"><input class="px-input cg-mb" id="li-id" placeholder="Email or username">' +
      '<input class="px-input cg-mb" id="li-pw" type="password" placeholder="Password">' +
      '<button class="btn btn-primary btn-block">Log in</button><p id="li-err" class="cg-err"></p></form>' +
      '<p class="cg-sub">No account? <a data-link href="/register">Create one</a></p></div>');
    document.getElementById('cg-login').addEventListener('submit', function (e) {
      e.preventDefault();
      api('POST', '/login', { email: val('li-id'), password: val('li-pw') }).then(function (res) {
        if (res.ok && res.data.token) { setToken(res.data.token); me = res.data.user; navigate('/'); }
        else document.getElementById('li-err').textContent = (res.data && res.data.message) || 'Login failed';
      });
    });
  }
  function pageRegister() {
    mount('<div class="cg-composer"><h2 class="cg-h2">Create your account</h2>' +
      '<form id="cg-reg"><input class="px-input cg-mb" id="r-full" placeholder="Full name">' +
      '<input class="px-input cg-mb" id="r-user" placeholder="Username">' +
      '<input class="px-input cg-mb" id="r-email" placeholder="Email">' +
      '<input class="px-input cg-mb" id="r-pw" type="password" placeholder="Password (min 6)">' +
      '<button class="btn btn-primary btn-block">Create account</button><p id="r-err" class="cg-err"></p></form>' +
      '<p class="cg-sub">Have an account? <a data-link href="/login">Sign in</a></p></div>');
    document.getElementById('cg-reg').addEventListener('submit', function (e) {
      e.preventDefault();
      api('POST', '/register', { full_name: val('r-full'), username: val('r-user'), email: val('r-email'), password: val('r-pw') }).then(function (res) {
        if (res.ok && res.data.token) { setToken(res.data.token); me = res.data.user; navigate('/'); }
        else document.getElementById('r-err').textContent = (res.data && res.data.message) || 'Registration failed';
      });
    });
  }
  function val(id) { return document.getElementById(id).value; }

  /* ── PROFILE ───────────────────────────────────────── */
  function pageProfile(username) {
    if (!token) return guestGate('Log in to view profiles on ChatGram.');
    api('GET', '/profile/' + encodeURIComponent(username)).then(function (res) {
      if (!res.ok) return mount('<div class="cg-empty">User not found.</div>');
      var u = res.data.user, posts = res.data.posts || [];
      var action = u.is_me
        ? '<a data-link href="/settings" class="btn btn-secondary btn-sm">Edit profile</a>'
        : (token ? '<button id="cg-follow" class="btn ' + (u.is_following ? 'btn-secondary' : 'btn-primary') + ' btn-sm">' + (u.is_following ? 'Following' : 'Follow') + '</button>' : '');
      var meta = (u.website ? '<a href="#" class="cg-link">' + esc(u.website) + '</a> ' : '') + (u.location ? '<span style="color:#8e8e8e">📍 ' + esc(u.location) + '</span>' : '');
      var grid = posts.map(function (p) {
        return '<div class="cg-grid-cell"><img src="' + esc(img(p.image_url)) + '" alt=""></div>';
      }).join('') || '<div class="cg-empty">No posts yet.</div>';
      mount('<div class="cg-profile-head">' +
        '<span class="cg-ring"><span class="avatar avatar-lg"><img src="' + esc(img(u.profile_picture)) + '" alt=""></span></span>' +
        '<div style="flex:1"><div class="cg-profile-name">' + esc(u.full_name || u.username) + verifiedBadge(u.is_verified) +
        ' <span class="cg-role-pill">' + esc(u.role) + '</span></div>' +
        '<div class="cg-profile-handle">@' + esc(u.username) + '</div>' +
        '<div class="cg-stats"><span><b>' + posts.length + '</b> posts</span><span><b>' + nfmt(u.followers) + '</b> followers</span><span><b>' + nfmt(u.following) + '</b> following</span></div>' +
        (u.bio ? '<p class="cg-profile-bio">' + esc(u.bio) + '</p>' : '') +
        '<div class="cg-profile-meta">' + meta + '</div>' +
        '<div style="margin-top:10px">' + action + '</div></div></div>' +
        '<div class="cg-grid">' + grid + '</div>');
      var fb = document.getElementById('cg-follow');
      if (fb) fb.addEventListener('click', function () {
        var following = fb.textContent === 'Following';
        api(following ? 'DELETE' : 'POST', '/users/' + u.id + '/follow').then(function (res) {
          if (!res.ok) return;
          fb.textContent = res.data.following ? 'Following' : 'Follow';
          fb.className = 'btn ' + (res.data.following ? 'btn-secondary' : 'btn-primary') + ' btn-sm';
        });
      });
    });
  }

  /* ── SETTINGS ──────────────────────────────────────── */
  function pageSettings() {
    if (!token) return navigate('/login');
    api('GET', '/me').then(function (res) {
      if (!res.ok) { setToken(''); return navigate('/login'); }
      me = res.data.user;
      var faces = FACES.map(function (f) {
        return '<button type="button" class="cg-face ' + (me.profile_picture === f ? 'sel' : '') + '" data-face="' + f + '"><img src="/' + f + '" alt=""></button>';
      }).join('');
      mount('<div class="cg-composer"><h2 class="cg-h2">Profile picture</h2>' +
        '<div class="cg-avatar-row"><span class="avatar avatar-lg" id="s-ava"><img src="' + esc(img(me.profile_picture)) + '" alt=""></span>' +
        '<label class="btn btn-secondary btn-sm">Upload photo<input type="file" id="s-file" accept="image/*" hidden></label></div>' +
        '<div class="cg-face-grid">' + faces + '</div></div>' +
        '<div class="cg-composer"><h2 class="cg-h2">Edit profile</h2>' +
        '<p class="cg-sub" style="margin-top:0">Saved via <code>PUT /api/profile</code>.</p>' +
        '<label class="cg-lbl">Full name</label><input class="px-input cg-mb" id="s-full" value="' + esc(me.full_name) + '">' +
        '<label class="cg-lbl">Bio</label><textarea id="s-bio" class="cg-mb">' + esc(me.bio) + '</textarea>' +
        '<label class="cg-lbl">Website</label><input class="px-input cg-mb" id="s-web" value="' + esc(me.website) + '">' +
        '<label class="cg-lbl">Location</label><input class="px-input cg-mb" id="s-loc" value="' + esc(me.location) + '">' +
        '<button id="s-save" class="btn btn-primary">Save changes</button> <span id="s-msg" class="cg-ok"></span></div>');

      document.getElementById('s-save').addEventListener('click', function () {
        api('PUT', '/profile', { full_name: val('s-full'), bio: val('s-bio'), website: val('s-web'), location: val('s-loc') })
          .then(function (res) { document.getElementById('s-msg').textContent = (res.data && res.data.message) || 'Saved'; });
      });
      [].forEach.call(document.querySelectorAll('.cg-face'), function (b) {
        b.addEventListener('click', function () {
          var f = b.getAttribute('data-face');
          api('PUT', '/profile', { profile_picture: f }).then(function () {
            document.getElementById('s-ava').innerHTML = '<img src="/' + f + '" alt="">';
            [].forEach.call(document.querySelectorAll('.cg-face'), function (x) { x.classList.remove('sel'); });
            b.classList.add('sel'); me.profile_picture = f;
          });
        });
      });
      document.getElementById('s-file').addEventListener('change', function (e) {
        var file = e.target.files[0]; if (!file) return;
        apiUpload(file).then(function (up) {
          if (!up.ok) return;
          api('PUT', '/profile', { profile_picture: up.data.url }).then(function () {
            document.getElementById('s-ava').innerHTML = '<img src="' + up.data.url + '" alt="">'; me.profile_picture = up.data.url;
          });
        });
      });
    });
  }

  /* ── ADMIN ─────────────────────────────────────────── */
  function pageAdmin() {
    Promise.all([api('GET', '/admin/stats'), api('GET', '/admin/users')]).then(function (r) {
      if (r[1].status === 403) return mount('<div class="cg-empty"><b>403 — Admin access required.</b><br>This console is staff-only.</div>');
      var s = (r[0].data && r[0].data.stats) || {};
      var users = (r[1].data && r[1].data.users) || [];
      var cards = '<div class="cg-stat-cards">' +
        statCard(s.users, 'Members') + statCard(s.posts, 'Posts') + statCard(s.admins, 'Admins') + statCard(s.likes, 'Likes') + '</div>';
      var rows = users.map(function (u) {
        var btn = u.role === 'admin'
          ? '<button class="btn btn-secondary btn-sm cg-role" data-id="' + u.id + '" data-role="user">Revoke</button>'
          : '<button class="btn btn-primary btn-sm cg-role" data-id="' + u.id + '" data-role="admin">Grant admin</button>';
        return '<tr><td>' + u.id + '</td><td>@' + esc(u.username) + '</td><td>' + esc(u.full_name) + '</td><td>' + esc(u.email) + '</td><td>' + esc(u.role) + '</td><td>' + btn + '</td></tr>';
      }).join('');
      mount('<h2 class="cg-h2">Moderation Console</h2>' + cards +
        '<div class="cg-card"><table class="cg-admin"><thead><tr><th>ID</th><th>User</th><th>Name</th><th>Email</th><th>Role</th><th></th></tr></thead><tbody>' + rows + '</tbody></table></div>', 'cg-wide');
      [].forEach.call(document.querySelectorAll('.cg-role'), function (b) {
        b.addEventListener('click', function () {
          api('PUT', '/admin/users/' + b.getAttribute('data-id') + '/role', { role: b.getAttribute('data-role') }).then(function () { pageAdmin(); });
        });
      });
    });
  }
  function statCard(v, l) { return '<div class="cg-stat"><div class="cg-stat-v">' + nfmt(v || 0) + '</div><div class="cg-stat-l">' + l + '</div></div>'; }

  /* ── router ─────────────────────────────────────────── */
  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/' || p === '') return pageFeed();
    if (p === '/explore') return pageExplore();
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
      api('GET', '/me').then(function (res) { if (res.ok) me = res.data.user; else setToken(''); route(); });
    } else { route(); }
  }
  render();
})();
