(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('rf_token');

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
      ? '<a href="/invoices">Invoices</a><a href="/credits">Credits</a><a href="/settings">Settings</a><button class="btn sm ghost" id="logout-btn">Log out</button>'
      : '<a href="/login">Log in</a><a class="btn sm" href="/signup">Sign up</a>';
    el('top').innerHTML = '<a class="logo" href="/"><i>&#128196;</i> Renderfly</a><nav class="nav">' + right + '</nav>';
    if (el('logout-btn')) el('logout-btn').onclick = function () { token = null; localStorage.removeItem('rf_token'); go('/'); };
    if (active) { var a = document.querySelector('.nav a[href="'+active+'"]'); if (a) a.style.color = 'var(--ink)'; }
  }

  function authForm(mode) {
    var isLogin = mode === 'login';
    el('main').innerHTML = '<div class="auth card"><h1>' + (isLogin ? 'Sign in' : 'Create account') + '</h1>' +
      '<p class="sub">' + (isLogin ? 'Sign in to manage your invoices.' : 'Start sending beautiful invoices.') + '</p>' +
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
        token = d.token; localStorage.setItem('rf_token', token); go('/invoices');
      });
    };
  }

  function renderHome() {
    nav(null);
    el('main').innerHTML = '<div class="hero"><h1>Beautiful invoices,<br>rendered to PDF.</h1>' +
      '<p>Create invoices, render them to PDF in one click, and send to clients. Pay-as-you-go at £0.08 per render.</p>' +
      '<div class="row" style="justify-content:center"><a class="btn" href="/signup">Start free</a><a class="btn ghost" href="/login">Sign in</a></div></div>' +
      '<div class="wrap"><div class="feat">' +
      '<div class="card"><h3>Instant PDF</h3><p>Hit Render and get a professional PDF in seconds, powered by our cloud renderer.</p></div>' +
      '<div class="card"><h3>Pay per render</h3><p>No subscription. Each render costs £0.08 from your shared credit pool.</p></div>' +
      '<div class="card"><h3>Client-ready</h3><p>Download or share a link. All invoices stored securely in your account.</p></div>' +
      '</div></div>';
  }

  function renderInvoices() {
    if (!token) return go('/login');
    nav('/invoices');
    el('main').innerHTML = '<div class="wrap"><div class="row" style="justify-content:space-between;margin-bottom:20px"><h2 style="margin:0">Invoices</h2><button class="btn sm" id="new-inv-btn">+ New Invoice</button></div>' +
      '<div id="inv-list"><p class="muted">Loading...</p></div>' +
      '<div id="inv-modal" style="display:none" class="card"><h3 style="margin:0 0 14px">New Invoice</h3>' +
      '<label>Client name<input id="ni-client" placeholder="Acme Corp"></label>' +
      '<label>Amount (£)<input id="ni-amount" type="number" step="0.01" placeholder="1250.00"></label>' +
      '<label>Description<textarea id="ni-desc" placeholder="Services rendered…"></textarea></label>' +
      '<div class="err" id="ni-err"></div>' +
      '<div class="row" style="margin-top:12px"><button class="btn" id="ni-save">Create</button><button class="btn ghost" id="ni-cancel">Cancel</button></div>' +
      '</div></div>';

    el('new-inv-btn').onclick = function () { el('inv-modal').style.display = 'block'; };
    el('ni-cancel').onclick = function () { el('inv-modal').style.display = 'none'; };
    el('ni-save').onclick = function () {
      var c = el('ni-client').value.trim(), a = el('ni-amount').value;
      if (!c || !a) return el('ni-err').textContent = 'Client and amount required';
      req('POST', '/api/v1/invoices', { client_name: c, amount: parseFloat(a), description: el('ni-desc').value }).then(function (d) {
        if (d.error) return el('ni-err').textContent = d.error.message;
        el('inv-modal').style.display = 'none';
        loadInvoices();
      });
    };

    function loadInvoices() {
      req('GET', '/api/v1/invoices').then(function (d) {
        var invs = d.invoices || [];
        if (!invs.length) { el('inv-list').innerHTML = '<p class="muted">No invoices yet.</p>'; return; }
        el('inv-list').innerHTML = invs.map(function (inv) {
          return '<div class="inv-row">' +
            '<div class="inv-info"><div class="num">' + h(inv.invoice_number) + '</div>' +
            '<div class="client">' + h(inv.client_name) + '</div>' +
            (inv.description ? '<div class="desc">' + h(inv.description) + '</div>' : '') +
            '</div>' +
            '<div style="text-align:right">' +
            '<div class="inv-amount">£' + Number(inv.amount).toFixed(2) + '</div>' +
            '<span class="badge ' + (inv.status === 'paid' ? 'paid' : 'unpaid') + '">' + h(inv.status) + '</span>' +
            '<div style="margin-top:8px"><button class="btn sm" data-id="' + inv.id + '">Render PDF</button></div>' +
            '</div></div>';
        }).join('');
        document.querySelectorAll('[data-id]').forEach(function (btn) {
          btn.onclick = function () {
            var id = btn.getAttribute('data-id');
            btn.disabled = true; btn.textContent = 'Rendering…';
            req('POST', '/api/v1/invoices/' + id + '/render', {}).then(function (d) {
              btn.disabled = false;
              if (d.error) { btn.textContent = d.error.type === 'insufficient_credits' ? 'No credits!' : 'Error'; setTimeout(function(){btn.textContent='Render PDF';}, 3000); return; }
              btn.textContent = '✓ Done (£' + d.cost + ')';
              setTimeout(function(){ btn.textContent = 'Render PDF'; }, 3000);
            });
          };
        });
      });
    }
    loadInvoices();
  }

  function renderCredits() {
    if (!token) return go('/login');
    nav('/credits');
    el('main').innerHTML = '<div class="wrap"><h2>Credits</h2><div id="credit-content"><p class="muted">Loading...</p></div></div>';
    req('GET', '/api/v1/credits').then(function (d) {
      if (d.error) { el('credit-content').innerHTML = '<p class="muted">' + h(d.error.message) + '</p>'; return; }
      var pct = Math.min(100, (d.credit_balance / 10) * 100);
      el('credit-content').innerHTML = '<div class="credit-box">' +
        '<div><div class="amount">£' + Number(d.credit_balance).toFixed(2) + '</div><div class="label">remaining</div></div>' +
        '<div style="flex:1"><div class="muted">Shared render pool</div>' +
        '<div class="storage-bar" style="margin-top:6px"><div class="fill" style="width:' + pct + '%"></div></div>' +
        '</div></div>' +
        '<div class="card"><div class="cost-row" style="font-weight:600"><span>Renders completed</span><span>' + (d.total_renders||0) + '</span></div>' +
        '<div class="cost-row"><span>Total spend</span><span>£' + Number(d.total_spend||0).toFixed(2) + '</span></div>' +
        '<div class="cost-row"><span>Cost per render</span><span>£' + Number(d.cost_per_render).toFixed(2) + '</span></div></div>';
    });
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

  var routes = { '/': renderHome, '/login': function(){nav(null); authForm('login');}, '/signup': function(){nav(null); authForm('signup');}, '/invoices': renderInvoices, '/credits': renderCredits, '/settings': renderSettings };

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
