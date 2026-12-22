/* Hirely web app: renders each page from the JSON API (/api/v2/*).
   UI only — the API endpoints, payloads and routes are unchanged. */
(function () {
  'use strict';
  var KEY = 'hirely_token';
  var token = localStorage.getItem(KEY) || '';
  var me = null;
  var $main = document.getElementById('main');

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  function go(p) { location.assign(p); }
  function initials(n) { return String(n || '?').trim().split(/\s+/).map(function (w) { return w[0]; }).slice(0, 2).join('').toUpperCase(); }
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
    var h = '<a class="logo" href="' + (me ? '/jobs' : '/') + '"><i>⬡</i> Hirely</a><nav class="nav">';
    h += me
      ? '<a href="/jobs">Find work</a><a href="/profile">My profile</a><a href="#" id="logout">Log out</a>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Join as freelancer</a>';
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
      '<section class="hero"><span class="eyebrow">2,400+ open projects this week</span>' +
      '<h1>Find freelance work<br>you\'ll actually enjoy.</h1>' +
      '<p>Hirely connects freelancers with clients posting real projects. Build your profile, get verified, and start sending proposals today.</p>' +
      '<div class="cta"><a class="btn" href="' + (me ? '/jobs' : '/signup') + '">Browse open jobs</a><a class="btn ghost" href="/login">Log in</a></div></section>' +
      '<div class="section"><div class="feat">' +
      '<div class="card"><div class="ic">◴</div><h3>Real projects</h3><p>Browse open jobs from clients across design, dev and data.</p></div>' +
      '<div class="card"><div class="ic">✔</div><h3>Get verified</h3><p>Pass a quick identity check to unlock client contact details.</p></div>' +
      '<div class="card"><div class="ic">◎</div><h3>Keep 100%</h3><p>No platform fees on your first three contracts.</p></div>' +
      '</div></div><div class="foot">© Hirely · Freelance work, done right · hello@hirely.example</div>');
  }

  function auth(signup) {
    if (me) return go('/jobs');
    page(signup ? 'Create your account' : 'Log in',
      '<div class="authcol"><h1>' + (signup ? 'Join Hirely' : 'Welcome back') + '</h1>' +
      '<p class="sub">' + (signup ? 'Create your freelancer account — it\'s free.' : 'Log in to your Hirely account.') + '</p><form class="card" id="f">' +
      (signup ? '<label>Full name</label><input name="name" required autocomplete="name" placeholder="Sam Carter">' +
        '<label>Country</label><input name="country" autocomplete="country-name" placeholder="United Kingdom">' : '') +
      '<label>Email</label><input name="email" type="email" required autocomplete="email" placeholder="you@email.com">' +
      '<label>Password</label><input name="password" type="password" required minlength="8" autocomplete="' + (signup ? 'new-password' : 'current-password') + '" placeholder="At least 8 characters">' +
      '<div class="err" id="err"></div><button class="btn" style="width:100%;margin-top:14px">' + (signup ? 'Create account' : 'Log in') + '</button></form>' +
      '<p class="alt">' + (signup ? 'Already have an account? <a href="/login">Log in</a>' : 'New to Hirely? <a href="/signup">Create an account</a>') + '</p></div>');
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
      '<div class="profgrid"><aside><div class="card pcard">' +
      '<div class="ava">' + esc(initials(me.name)) + '</div><h3>' + esc(me.name) + '</h3>' +
      '<div class="hl" id="phl">' + esc(me.headline || 'Freelancer') + '</div>' +
      '<div id="pbadge"></div>' +
      '<div class="pstat"><span class="muted">Hourly rate</span><b id="prate">—</b></div>' +
      '<div class="pstat"><span class="muted">Country</span><b id="pcountry">—</b></div>' +
      '</div></aside><section><div id="kyc"></div>' +
      '<form class="card" id="pf"><h3 style="margin:0 0 14px;font-size:16px">Edit profile</h3>' +
      '<label>Display name</label><input name="name"><label>Headline</label><input name="headline" placeholder="e.g. Front-end developer">' +
      '<label>Skills</label><input name="skills" placeholder="e.g. React, CSS, Figma">' +
      '<label>Hourly rate (USD)</label><input name="hourly_rate" type="number" min="0" step="1">' +
      '<label>Country</label><input name="country"><label>Bio</label><textarea name="bio" rows="3"></textarea>' +
      '<div class="err" id="err"></div><button class="btn" style="margin-top:14px">Save profile</button></form></section></div>');
    function kycBox(p) {
      if (p.verified) return '<div class="kycbox yes"><div class="k">✔ Identity verified</div>You can see client contact details on every job.</div>';
      if (p.kyc_status === 'pending_review') return '<div class="kycbox pending"><div class="k">⏳ Verification pending</div>Your ID document is under review. Client contact details stay hidden until you\'re verified.</div>';
      return '<div class="kycbox no"><div class="k">Identity not verified</div>Submit an ID document to unlock client contact details. <a href="#" id="kycbtn" style="text-decoration:underline;font-weight:700">Submit an ID document</a></div>';
    }
    function load() {
      api('/api/v2/profile').then(function (d) {
        var p = d.freelancer; me = p;
        document.getElementById('phl').textContent = p.headline || 'Freelancer';
        document.getElementById('prate').textContent = p.hourly_rate ? '$' + Number(p.hourly_rate) + '/hr' : '—';
        document.getElementById('pcountry').textContent = p.country || '—';
        document.getElementById('pbadge').innerHTML = p.verified
          ? '<span class="vbadge yes">✔ Verified</span>' : '<span class="vbadge no">● Unverified</span>';
        document.getElementById('kyc').innerHTML = kycBox(p);
        var f = document.getElementById('pf');
        ['name', 'headline', 'skills', 'country'].forEach(function (k) { f[k].value = p[k] || ''; });
        f.hourly_rate.value = p.hourly_rate || '';
        f.bio.value = p.bio || '';
        var kb = document.getElementById('kycbtn');
        if (kb) kb.addEventListener('click', function (e) { e.preventDefault(); api('/api/v2/kyc/submit', { method: 'POST' }).then(load); });
      });
    }
    document.getElementById('pf').addEventListener('submit', function (e) {
      e.preventDefault();
      var f = new FormData(e.target);
      var err = document.getElementById('err');
      var payload = { name: f.get('name'), headline: f.get('headline'), skills: f.get('skills'),
        hourly_rate: Number(f.get('hourly_rate')) || 0, country: f.get('country'), bio: f.get('bio') };
      api('/api/v2/profile', { method: 'PUT', body: payload })
        .then(function () { err.style.color = '#0b6b4f'; err.textContent = 'Saved.'; load(); })
        .catch(function (x) { err.style.color = '#d4453e'; err.textContent = x.message; });
    });
    load();
  }

  function jobs() {
    if (!me) return go('/login');
    page('Find work',
      '<div class="layout"><aside class="rail">' +
      '<div class="card"><h4>Categories</h4><div class="chips"><span>Development</span><span>Design</span><span>Data</span><span>Writing</span><span>Marketing</span></div></div>' +
      '<div id="vstatus"></div></aside>' +
      '<section class="colmain"><h2>Open jobs</h2><p class="muted">Client contact details are shown once your identity is verified.</p>' +
      '<div class="searchbar"><input id="q" placeholder="Search jobs by title or skill"></div><div id="list"></div></section></div>');
    var ALL = [];
    function contactBlock(j) {
      if (j.client_contact) {
        var c = j.client_contact;
        return '<div class="contact"><div class="row"><b>Contact:</b> ' + esc(c.name) + '</div><div class="row"><b>Email:</b> ' + esc(c.email) + '</div>' +
          '<div class="row"><b>Phone:</b> ' + esc(c.phone) + '</div><div class="row"><b>Address:</b> ' + esc(c.address) + '</div></div>';
      }
      return '<div class="contact locked">🔒 ' + esc(j.contact_locked || 'Verify your identity to view client contact details.') + '</div>';
    }
    function jobCard(j) {
      return '<div class="job"><h3>' + esc(j.title) + '</h3><div class="meta"><span class="budget">' + esc(j.budget) + '</span>' +
        '<span>' + esc(j.client_company) + '</span><span>· ' + esc(j.client_location) + '</span><span>· ' + esc(j.job_type) + '</span><span>· ' + j.proposals + ' proposals</span></div>' +
        '<p>' + esc(j.description) + '</p><div class="tags">' + String(j.skills).split(',').map(function (s) { return '<span>' + esc(s.trim()) + '</span>'; }).join('') + '</div>' +
        contactBlock(j) + '</div>';
    }
    function render(q) {
      q = (q || '').toLowerCase();
      var rows = ALL.filter(function (j) { return !q || (j.title + ' ' + j.skills).toLowerCase().indexOf(q) >= 0; });
      document.getElementById('list').innerHTML = rows.length ? rows.map(jobCard).join('') : '<p class="muted">No jobs match your search.</p>';
    }
    api('/api/v2/jobs').then(function (d) {
      ALL = d.jobs;
      document.getElementById('vstatus').innerHTML = d.verified
        ? '<div class="card verifycard"><div class="k">✔ Verified</div><span class="muted" style="font-size:13px">Client contact details are visible on every job.</span></div>'
        : '<div class="card verifycard locked"><div class="k">● Not verified</div><span class="muted" style="font-size:13px">Verify your identity to see client contact details.</span><br><a class="btn sm" style="margin-top:10px" href="/profile">Verify now</a></div>';
      render('');
    });
    document.getElementById('q').addEventListener('input', function (e) { render(e.target.value); });
  }

  function route() {
    var p = location.pathname.replace(/\/+$/, '') || '/';
    if (p === '/') return home();
    if (p === '/signup') return auth(true);
    if (p === '/login') return auth(false);
    if (p === '/profile') return profile();
    if (p === '/jobs') return jobs();
    page('Not found', '<div class="authcol center"><h2>Page not found</h2><p class="muted"><a href="/">Back to Hirely</a></p></div>');
  }

  if (token) api('/api/v2/profile').then(function (d) { me = d.freelancer; }).catch(function () { setToken(''); }).then(route);
  else route();
})();
