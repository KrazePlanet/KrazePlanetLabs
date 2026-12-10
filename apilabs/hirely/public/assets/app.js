/* Hirely web app: every page is rendered from the JSON API (/api/v2/*). */
(function () {
  'use strict';
  var KEY = 'hirely_token';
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

  function header() {
    var h = '<a class="logo" href="' + (me ? '/jobs' : '/') + '"><i>H</i> Hirely</a><nav class="nav">';
    h += me
      ? '<a href="/jobs">Find work</a><a href="/profile">My profile</a><span class="muted">' + esc(me.name) + '</span><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn" href="/signup">Join as freelancer</a>';
    document.getElementById('top').innerHTML = h + '</nav>';
    var lo = document.getElementById('logout');
    if (lo) lo.addEventListener('click', function (e) {
      e.preventDefault();
      api('/api/v2/auth/logout', { method: 'POST' }).catch(function () {}).then(function () { setToken(''); go('/'); });
    });
  }
  function page(title, html) { document.title = title + ' · Hirely'; header(); $main.innerHTML = html; }

  function home() {
    page('Hire freelancers, or find work',
      '<section class="hero"><h1>Find freelance work<br>you\'ll actually enjoy.</h1>' +
      '<p>Hirely connects freelancers with clients posting real projects. Build your profile, get verified, and start sending proposals.</p>' +
      '<a class="btn" href="' + (me ? '/jobs' : '/signup') + '">Browse open jobs</a> <a class="btn ghost" href="/login" style="margin-left:8px">Log in</a></section>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Real projects</h3><p>Browse open jobs from clients across design, dev and data.</p></div>' +
      '<div class="card"><h3>Get verified</h3><p>Pass a quick identity check to unlock client contact details.</p></div>' +
      '<div class="card"><h3>Keep 100%</h3><p>No fees on your first three contracts.</p></div></div></div>');
  }

  function auth(signup) {
    if (me) return go('/jobs');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="auth card"><h1>' + (signup ? 'Join Hirely' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create your freelancer account - it is free.' : 'Log in to your Hirely account.') + '</p><form id="f">' +
      (signup ? '<label>Full name</label><input name="name" required autocomplete="name">' +
        '<label>Country</label><input name="country" autocomplete="country-name">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:8px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="muted" style="text-align:center;margin-top:18px">' +
      (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Hirely? <a href="/signup">Create an account</a>') + '</p></div>');
    document.getElementById('f').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var payload = signup
        ? { name: f.get('name'), country: f.get('country'), email: f.get('email'), password: f.get('password') }
        : { email: f.get('email'), password: f.get('password') };
      api('/api/v2/auth/' + (signup ? 'signup' : 'login'), { method: 'POST', body: payload })
        .then(function (d) { setToken(d.token); go('/jobs'); })
        .catch(function (err) { document.getElementById('err').textContent = err.message; });
    });
  }

  function profile() {
    if (!me) return go('/login');
    page('My profile',
      '<div class="wrap" style="max-width:720px"><h2>My profile</h2>' +
      '<p class="muted" style="margin-bottom:20px">Keep your profile up to date so clients can find you.</p><div id="kyc"></div>' +
      '<form class="card" id="pf" style="margin-top:16px">' +
      '<label>Display name</label><input name="name"><label>Headline</label><input name="headline" placeholder="e.g. Front-end developer">' +
      '<label>Skills</label><input name="skills" placeholder="e.g. React, CSS, Figma">' +
      '<label>Hourly rate (USD)</label><input name="hourly_rate" type="number" min="0" step="1">' +
      '<label>Country</label><input name="country"><label>Bio</label><textarea name="bio" rows="3"></textarea>' +
      '<div class="err" id="err"></div><button class="btn" style="margin-top:14px">Save profile</button></form></div>');
    function kycBanner(p) {
      if (p.verified) return '<div class="banner ok">✔ Your identity is verified. You can see client contact details on every job.</div>';
      if (p.kyc_status === 'pending_review') return '<div class="banner warn">⏳ Your ID document is pending review. Client contact details stay hidden until you are verified.</div>';
      return '<div class="banner warn">Your account is not verified yet. <a href="#" id="kycbtn">Submit an ID document</a> to unlock client contact details.</div>';
    }
    function load() {
      api('/api/v2/profile').then(function (d) {
        var p = d.freelancer;
        document.getElementById('kyc').innerHTML = kycBanner(p);
        var f = document.getElementById('pf');
        ['name', 'headline', 'skills', 'country'].forEach(function (k) { f[k].value = p[k] || ''; });
        f.hourly_rate.value = p.hourly_rate || '';
        f.bio.value = p.bio || '';
        var kb = document.getElementById('kycbtn');
        if (kb) kb.addEventListener('click', function (e) {
          e.preventDefault();
          api('/api/v2/kyc/submit', { method: 'POST' }).then(load);
        });
      });
    }
    document.getElementById('pf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var err = document.getElementById('err');
      var payload = { name: f.get('name'), headline: f.get('headline'), skills: f.get('skills'),
        hourly_rate: Number(f.get('hourly_rate')) || 0, country: f.get('country'), bio: f.get('bio') };
      api('/api/v2/profile', { method: 'PUT', body: payload })
        .then(function () { err.style.color = '#0f766e'; err.textContent = 'Saved.'; load(); })
        .catch(function (x) { err.style.color = '#dc2626'; err.textContent = x.message; });
    });
    load();
  }

  function jobs() {
    if (!me) return go('/login');
    page('Find work',
      '<div class="wrap"><h2>Open jobs</h2><p class="muted" style="margin-bottom:18px">Client contact details are shown once your identity is verified.</p>' +
      '<div id="status"></div><div id="list"></div></div>');
    function contactBlock(j) {
      if (j.client_contact) {
        var c = j.client_contact;
        return '<div class="contact"><div class="row"><b>Contact:</b> ' + esc(c.name) + '</div><div class="row"><b>Email:</b> ' + esc(c.email) + '</div>' +
          '<div class="row"><b>Phone:</b> ' + esc(c.phone) + '</div><div class="row"><b>Address:</b> ' + esc(c.address) + '</div></div>';
      }
      return '<div class="contact locked">🔒 ' + esc(j.contact_locked || 'Verify your identity to view client contact details.') + '</div>';
    }
    api('/api/v2/jobs').then(function (d) {
      document.getElementById('status').innerHTML = d.verified
        ? '<div class="banner ok">✔ Verified — client contact details are visible below.</div>'
        : '<div class="banner warn">Your account is not verified.&nbsp;<a href="/profile">Verify your identity</a>&nbsp;to see client contact details.</div>';
      document.getElementById('list').innerHTML = d.jobs.map(function (j) {
        return '<div class="job"><h3>' + esc(j.title) + '</h3><div class="meta">' + esc(j.client_company) + ' · ' + esc(j.client_location) + ' · ' +
          esc(j.budget) + ' · ' + esc(j.job_type) + ' · ' + j.proposals + ' proposals</div><p>' + esc(j.description) + '</p>' +
          '<div class="tags">' + String(j.skills).split(',').map(function (s) { return '<span>' + esc(s.trim()) + '</span>'; }).join('') + '</div>' +
          contactBlock(j) + '</div>';
      }).join('');
    });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/profile') return profile();
    if (p === '/jobs') return jobs();
    page('Not found', '<div class="wrap center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Hirely</a></p></div>');
  }

  if (token) api('/api/v2/profile').then(function (d) { me = d.freelancer; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
