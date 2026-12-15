(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('dp_token');

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body !== undefined) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function h(s) { return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function el(id) { return document.getElementById(id); }

  function nav(active) {
    var right = token
      ? '<a href="/employees">Directory</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128188;</i> Dumpster HR</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('dp_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to access the HR directory.' : 'Request access to Dumpster HR.') + '</p>' +
      (isLogin ? '' : '<label>Name<input id="f-name" placeholder="Your name"></label>') +
      '<label>Email<input id="f-email" type="email" placeholder="you@example.com"></label>' +
      '<label>Password<input id="f-pass" type="password" placeholder="••••••••"></label>' +
      '<div class="err" id="f-err"></div>' +
      '<button class="btn" style="width:100%;margin-top:12px" id="f-btn">' + (isLogin ? 'Sign in' : 'Create account') + '</button>' +
      '<p class="muted" style="text-align:center;margin-top:14px">' + (isLogin ? 'No account? <a href="/signup">Sign up</a>' : 'Already have one? <a href="/login">Log in</a>') + '</p></div>';
    el('f-btn').onclick = function () {
      var email = el('f-email').value.trim(), pass = el('f-pass').value;
      var payload = { email: email, password: pass };
      if (!isLogin) payload.name = el('f-name').value.trim();
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), payload).then(function (d) {
        if (d.error) return el('f-err').textContent = d.error.message || 'Error';
        token = d.token; localStorage.setItem('dp_token', token); go('/employees');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Employee directory<br>for the whole org.</h1>' +
      '<p>Search, filter and export employee data. Paginated API with configurable page size.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Get access</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Full directory</h3><p>Browse 500+ employees across all departments with rich profile data.</p></div>' +
      '<div class="card"><h3>Powerful search</h3><p>Filter by name, email, department or job title.</p></div>' +
      '<div class="card"><h3>Paginated API</h3><p>Use the <code>limit</code> and <code>offset</code> params to fetch exactly what you need.</p></div>' +
      '</div></div>';
  }

  function renderEmployees() {
    if (!token) return go('/login');
    nav('/employees');
    el('main').innerHTML = '<div class="wrap"><h2>Employee Directory</h2>' +
      '<div class="filters">' +
      '<input id="f-search" placeholder="Search name or email…">' +
      '<select id="f-dept"><option value="">All departments</option></select>' +
      '</div>' +
      '<div id="emp-table"></div>' +
      '<div class="pagination" id="pagination"></div>' +
      '</div>';

    var offset = 0, limit = 20, search = '', dept = '';

    function load() {
      var q = '/api/v1/employees?limit=' + limit + '&offset=' + offset;
      if (search) q += '&search=' + encodeURIComponent(search);
      if (dept) q += '&department=' + encodeURIComponent(dept);
      req('GET', q).then(function (d) {
        var emps = d.employees || [];
        if (!d._deps_loaded) {
          req('GET', '/api/v1/departments').then(function (dd) {
            var deptEl = el('f-dept');
            (dd.departments || []).forEach(function (name) {
              var o = document.createElement('option'); o.value = name; o.textContent = name; deptEl.appendChild(o);
            });
            d._deps_loaded = true;
          });
        }
        if (!emps.length) { el('emp-table').innerHTML = '<p class="muted">No results.</p>'; el('pagination').innerHTML = ''; return; }
        el('emp-table').innerHTML = '<table><thead><tr><th>Name</th><th>Department</th><th>Job Title</th><th>Email</th><th>Salary</th></tr></thead><tbody>' +
          emps.map(function (e) {
            return '<tr><td>' + h(e.full_name) + '</td><td>' + h(e.department) + '</td><td>' + h(e.job_title) + '</td><td>' + h(e.email) + '</td><td>£' + Number(e.annual_salary||0).toLocaleString() + '</td></tr>';
          }).join('') + '</tbody></table>';
        var total = d.total || 0;
        el('pagination').innerHTML = '<span class="muted" style="font-size:13px">' + (offset+1) + '–' + Math.min(offset+emps.length, total) + ' of ' + total + '</span>' +
          (offset > 0 ? '<button class="btn sm ghost" id="prev-btn">← Prev</button>' : '') +
          (offset + emps.length < total ? '<button class="btn sm" id="next-btn">Next →</button>' : '');
        if (el('prev-btn')) el('prev-btn').onclick = function () { offset = Math.max(0, offset - limit); load(); };
        if (el('next-btn')) el('next-btn').onclick = function () { offset += limit; load(); };
      });
    }

    load();
    req('GET', '/api/v1/departments').then(function (d) {
      var deptEl = el('f-dept');
      (d.departments || []).forEach(function (name) {
        var o = document.createElement('option'); o.value = name; o.textContent = name; deptEl.appendChild(o);
      });
      deptEl.onchange = function () { dept = deptEl.value; offset = 0; load(); };
    });

    var searchTimer;
    el('f-search').oninput = function () {
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function () { search = el('f-search').value.trim(); offset = 0; load(); }, 300);
    };
  }

  function renderSettings() {
    if (!token) return go('/login');
    nav('/settings');
    req('GET', '/api/v1/me').then(function (d) {
      var u = d.user || {};
      el('main').innerHTML = '<div class="wrap"><h2>Settings</h2><div class="card">' +
        '<label>Name<input value="' + h(u.name||'') + '" readonly></label>' +
        '<label>Email<input value="' + h(u.email||'') + '" readonly></label>' +
        '</div></div>';
    });
  }

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/employees': renderEmployees, '/settings': renderSettings };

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
