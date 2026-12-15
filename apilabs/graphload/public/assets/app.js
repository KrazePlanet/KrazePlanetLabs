(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('gl_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function gql(query, variables) {
    return req('POST', '/graphql', { query: query, variables: variables || {} });
  }

  function h(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }
  function initials(name) { return (name||'?').split(' ').map(function(w){return w[0];}).join('').toUpperCase().slice(0,2); }

  function nav(active) {
    var right = token
      ? '<a href="/feed">Feed</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#127760;</i> Graphload</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('gl_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Welcome back to Graphload.' : 'Join the Graphload network.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Already have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      if (isLogin) {
        gql('mutation Login($e:String!,$p:String!){login(email:$e,password:$p){token error}}', { e: email, p: pass }).then(function (d) {
          var r = d.data && d.data.login;
          if (!r || r.error) return el('f-err').textContent = (r && r.error) || 'Error';
          token = r.token; localStorage.setItem('gl_token', token); go('/feed');
        });
      } else {
        var name = el('f-name').value.trim();
        gql('mutation Signup($n:String!,$e:String!,$p:String!){signup(name:$n,email:$e,password:$p){token error}}', { n: name, e: email, p: pass }).then(function (d) {
          var r = d.data && d.data.signup;
          if (!r || r.error) return el('f-err').textContent = (r && r.error) || 'Error';
          token = r.token; localStorage.setItem('gl_token', token); go('/feed');
        });
      }
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Connect. Post. Follow.<br>All via GraphQL.</h1>' +
      '<p>A social network powered by a GraphQL API. Rate-limited access with batched query support.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Join now</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>GraphQL API</h3><p>All data is available via a flexible GraphQL endpoint at <code>/graphql</code>.</p></div>' +
      '<div class="card"><h3>Rate limited</h3><p>10 HTTP requests per minute per IP. Applies to the entire request, not individual operations.</p></div>' +
      '<div class="card"><h3>Batch support</h3><p>Send an array of operations in one request. The rate limit counts each HTTP request once.</p></div>' +
      '</div></div>';
  }

  function renderFeed() {
    nav('/feed');
    el('main').innerHTML = '<div class="wrap"><h2>Feed</h2><div id="feed-list"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/feed').then(function (d) {
      var posts = d.posts || [];
      if (!posts.length) { el('feed-list').innerHTML = '<p class="muted">No posts yet.</p>'; return; }
      el('feed-list').innerHTML = posts.map(function (p) {
        var aName = (p.author && p.author.name) ? p.author.name : 'Unknown';
        var ts = p.created_at ? new Date(p.created_at).toLocaleDateString() : '';
        return '<div class="post-card">' +
          '<div class="author"><div class="avatar">' + h(initials(aName)) + '</div>' +
          '<div><div class="name">' + h(aName) + '</div><div class="time">' + h(ts) + '</div></div></div>' +
          '<div class="content">' + h(p.content) + '</div>' +
          '</div>';
      }).join('');
    });
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    gql('{me{id name email bio follower_count}}').then(function (d) {
      var u = (d.data && d.data.me) || {};
      el('main').innerHTML = '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email||'') + '" readonly></label>' +
        (u.bio ? '<label>Bio<textarea readonly>' + h(u.bio) + '</textarea></label>' : '') +
        '<label>Followers<input value="' + (u.follower_count||0) + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/feed': renderFeed, '/settings': renderSettings };

  function go(path) { history.pushState({}, '', path); render(); }
  function render() { (routes[location.pathname] || renderHome)(); }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) { e.preventDefault(); go(href); }
  });

  window.addEventListener('popstate', render);
  render();
})();
