(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('imp_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/contacts">Contacts</a><a href="/import">Import</a><a href="/settings">Account</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128197;</i> Importly</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('imp_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="' + active + '"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Access your contacts.' : 'Manage and import contacts.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('imp_token', token); go('/contacts');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>CRM contacts,<br>effortlessly imported.</h1>' +
      '<p>Manage your contact list and import from any remote CSV URL.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get started</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Contact Management</h3><p>Store names, emails, phones, and companies in one place.</p></div>' +
      '<div class="card"><h3>CSV Import</h3><p>Import contacts from any public or internal URL.</p></div>' +
      '<div class="card"><h3>Import History</h3><p>Review past imports including raw previews for debugging.</p></div>' +
      '</div></div>';
  }

  function renderContacts() {
    if (!token) return go('/login');
    nav('/contacts');
    el('main').innerHTML = '<div class="wrap">' +
      '<div class="row" style="justify-content:space-between;margin-bottom:16px"><h2 style="margin:0">Contacts</h2><a class="btn sm" href="/import">Import CSV</a></div>' +
      '<div id="contact-list"><p class="muted">Loading…</p></div></div>';
    req('GET', '/api/v1/contacts').then(function (d) {
      var contacts = d.contacts || [];
      if (!contacts.length) { el('contact-list').innerHTML = '<p class="muted">No contacts. <a href="/import">Import some.</a></p>'; return; }
      el('contact-list').innerHTML = '<div class="card">' +
        '<div class="contact-row" style="font-weight:700;font-size:13px;color:var(--muted)"><span>Name / Email</span><span>Company</span><span>Phone</span></div>' +
        contacts.map(function (c) {
          return '<div class="contact-row">' +
            '<div><div style="font-weight:600">' + h((c.first_name || '') + ' ' + (c.last_name || '')) + '</div><div class="muted">' + h(c.email || '') + '</div></div>' +
            '<div class="muted" style="font-size:13px">' + h(c.company || '—') + '</div>' +
            '<div class="muted" style="font-size:13px">' + h(c.phone || '—') + '</div>' +
            '</div>';
        }).join('') + '</div>';
    });
  }

  function renderImport() {
    if (!token) return go('/import');
    if (!token) return go('/login');
    nav('/import');
    el('main').innerHTML = '<div class="wrap"><h2>Import Contacts</h2>' +
      '<div class="card"><p class="muted" style="margin-top:0">Enter a URL to a CSV file. The file must have an <code>email</code> column.</p>' +
      '<label>Source URL<input id="src-url" type="text" placeholder="https://cdn.example.com/contacts.csv"></label>' +
      '<div class="err" id="imp-err"></div>' +
      '<button class="btn" style="margin-top:12px" id="imp-btn">Import</button>' +
      '<div id="imp-result" style="margin-top:14px"></div>' +
      '</div>' +
      '<h2 style="margin-top:24px">Import History</h2>' +
      '<div id="imp-history"><p class="muted">Loading…</p></div>' +
      '</div>';

    function loadHistory() {
      req('GET', '/api/v1/imports').then(function (d) {
        var jobs = d.jobs || [];
        if (!jobs.length) { el('imp-history').innerHTML = '<p class="muted">No imports yet.</p>'; return; }
        el('imp-history').innerHTML = jobs.map(function (j) {
          var bc = j.status === 'completed' ? 'badge-ok' : 'badge-fail';
          return '<div class="card" style="margin-bottom:10px">' +
            '<div class="row" style="justify-content:space-between">' +
            '<div style="font-size:13px;word-break:break-all;flex:1">' + h(j.source_url) + '</div>' +
            '<span class="badge ' + bc + '" style="margin-left:12px">' + h(j.status) + '</span></div>' +
            (j.rows_imported ? '<div class="muted" style="font-size:12px;margin-top:4px">' + j.rows_imported + ' rows imported</div>' : '') +
            (j.error ? '<div class="err" style="font-size:12px;margin-top:4px">' + h(j.error) + '</div>' : '') +
            (j.raw_preview ? '<div class="import-preview">' + h(j.raw_preview) + '</div>' : '') +
            '</div>';
        }).join('');
      });
    }
    loadHistory();

    el('imp-btn').onclick = function () {
      var url = el('src-url').value.trim();
      if (!url) return el('imp-err').textContent = 'Enter a URL';
      el('imp-btn').disabled = true; el('imp-btn').textContent = 'Importing…';
      req('POST', '/api/v1/contacts/import', { source_url: url }).then(function (d) {
        el('imp-btn').disabled = false; el('imp-btn').textContent = 'Import';
        el('imp-err').textContent = '';
        el('imp-result').innerHTML = '';
        if (d.error) {
          el('imp-err').textContent = d.error.message;
          if (d.raw_preview) {
            el('imp-result').innerHTML = '<div style="margin-top:8px"><div style="font-size:13px;font-weight:600;color:var(--muted)">Raw preview (fetched content):</div><div class="import-preview">' + h(d.raw_preview) + '</div></div>';
          }
        } else {
          el('imp-result').innerHTML = '<div class="ok">Imported ' + (d.rows_imported || 0) + ' contacts.</div>' +
            (d.raw_preview ? '<div style="margin-top:6px"><div class="muted">Raw preview:</div><div class="import-preview">' + h(d.raw_preview) + '</div></div>' : '');
        }
        loadHistory();
      });
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Account</h2><div class="card">' +
        '<div style="font-weight:700">' + h(u.name) + '</div><div class="muted">' + h(u.email) + '</div></div></div>';
    });
  }

  var ROUTES = {
    '/': renderHome,
    '/login': function () { nav(null); authForm('login'); },
    '/signup': function () { nav(null); authForm('signup'); },
    '/contacts': renderContacts,
    '/import': renderImport,
    '/settings': renderSettings,
  };

  function go(path) { history.pushState({}, '', path); route(); }
  function route() {
    var fn = ROUTES[location.pathname];
    if (fn) fn(); else { el('main').innerHTML = '<div class="center"><h2>404</h2><p class="muted">Page not found.</p><a class="btn" href="/">Home</a></div>'; }
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href');
    if (href && href.startsWith('/') && !href.startsWith('//')) { e.preventDefault(); go(href); }
  });
  window.addEventListener('popstate', route);
  route();
})();
