(function () {
  'use strict';
  var API = '';
  var token = localStorage.getItem('token');

  function el(tag, props, children) {
    var e = document.createElement(tag);
    if (props) Object.keys(props).forEach(function (k) {
      if (k === 'cls') e.className = props[k];
      else if (k === 'html') e.innerHTML = props[k];
      else if (k === 'text') e.textContent = props[k];
      else e.setAttribute(k, props[k]);
    });
    if (children) children.forEach(function (c) { if (c) e.appendChild(c); });
    return e;
  }

  function req(method, path, body) {
    var opts = { method: method, headers: { 'Content-Type': 'application/json' } };
    if (token) opts.headers['Authorization'] = 'Bearer ' + token;
    if (body) opts.body = JSON.stringify(body);
    return fetch(API + path, opts).then(function (r) { return r.json(); });
  }

  function renderNav(user) {
    var top = document.getElementById('top');
    top.innerHTML = '';
    top.appendChild(el('div', { cls: 'logo' }, [el('i', { text: '🧾' }), el('span', { text: 'Swaggerly' })]));
    if (user) {
      var nav = el('nav', { cls: 'nav' });
      var a = el('a', { href: '#/invoices', text: 'Invoices' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/invoices'); }); nav.appendChild(a);
      var apiA = el('a', { href: '/api-docs', text: 'API Docs' }); nav.appendChild(apiA);
      var btn = el('button', { cls: 'btn sm ghost', text: 'Log out' }); btn.addEventListener('click', function () { localStorage.removeItem('token'); token = null; route('/'); }); nav.appendChild(btn);
      top.appendChild(nav);
    } else {
      var nav2 = el('nav', { cls: 'nav' });
      var la = el('a', { href: '#/login', text: 'Log in' }); la.addEventListener('click', function (e) { e.preventDefault(); route('/login'); }); nav2.appendChild(la);
      var sa = el('a', { href: '#/signup', cls: 'btn', text: 'Sign up' }); sa.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); nav2.appendChild(sa);
      var apiA2 = el('a', { href: '/api-docs', text: 'API Docs', style: 'color:var(--muted);font-weight:600;font-size:14px;' }); nav2.appendChild(apiA2);
      top.appendChild(nav2);
    }
  }

  function renderHome() {
    renderNav(null);
    var main = document.getElementById('main');
    main.innerHTML = '';
    main.appendChild(el('div', { cls: 'wrap' }, [
      el('div', { cls: 'hero' }, [
        el('h1', { text: 'Professional invoicing' }),
        el('p', { text: 'Create, send, and track invoices. Get paid faster with automated reminders and real-time status updates.' }),
        (function () { var a = el('a', { href: '#/signup', cls: 'btn', text: 'Start invoicing' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); return a; })(),
      ]),
      el('div', { cls: 'feat' }, [
        el('div', { cls: 'card' }, [el('h3', { text: 'One-click sending' }), el('p', { text: 'Send branded invoices directly from the dashboard.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Payment tracking' }), el('p', { text: 'Know exactly when invoices are viewed and paid.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Developer API' }), el('p', { text: 'Full REST API with OpenAPI docs.' })]),
      ]),
    ]));
  }

  function authPage(mode) {
    renderNav(null);
    var main = document.getElementById('main');
    main.innerHTML = '';
    var isLogin = mode === 'login';
    var nameField = isLogin ? null : el('div', {}, [el('label', { text: 'Full name' }), el('input', { id: 'fname', type: 'text', placeholder: 'Alice Smith' })]);
    var emailF = el('input', { id: 'femail', type: 'email', placeholder: 'you@example.com' });
    var passF = el('input', { id: 'fpass', type: 'password', placeholder: isLogin ? 'Password' : 'At least 8 characters' });
    var errP = el('p', { cls: 'err', text: '' });
    var btn = el('button', { cls: 'btn', text: isLogin ? 'Log in' : 'Create account' });
    btn.style.width = '100%'; btn.style.marginTop = '16px';
    btn.addEventListener('click', function () {
      var body = { email: emailF.value, password: passF.value };
      if (!isLogin) body.name = document.getElementById('fname').value;
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), body).then(function (d) {
        if (d.token) { token = d.token; localStorage.setItem('token', token); route('/invoices'); }
        else errP.textContent = (d.error && d.error.message) || 'Error';
      });
    });
    var alt = el('p', { cls: 'muted', text: '', style: 'margin-top:14px;text-align:center;' });
    var altA = el('a', { href: '#', text: isLogin ? 'Create an account' : 'Log in instead' });
    altA.addEventListener('click', function (e) { e.preventDefault(); route(isLogin ? '/signup' : '/login'); });
    alt.appendChild(altA);
    var card = el('div', { cls: 'card auth' }, [
      el('h1', { text: isLogin ? 'Log in' : 'Create account' }),
      el('p', { cls: 'sub', text: isLogin ? 'Welcome back to Swaggerly.' : 'Get paid faster with Swaggerly.' }),
      nameField,
      el('label', { text: 'Email' }), emailF,
      el('label', { text: 'Password' }), passF,
      errP, btn, alt,
    ].filter(Boolean));
    main.appendChild(card);
  }

  function badgeClass(status) {
    if (status === 'paid') return 'badge badge-paid';
    if (status === 'sent') return 'badge badge-sent';
    return 'badge badge-draft';
  }

  function invoicesPage() {
    req('GET', '/api/v1/invoices').then(function (d) {
      if (d.error) { route('/login'); return; }
      renderNav({ name: 'user' });
      var main = document.getElementById('main');
      main.innerHTML = '';
      var invoices = d.invoices || [];
      var rows = invoices.length ? invoices.map(function (inv) {
        return el('div', { cls: 'inv-row' }, [
          el('div', {}, [
            el('div', { cls: 'inv-client', text: inv.client_name }),
            el('div', { cls: 'muted', text: inv.due_date ? 'Due ' + inv.due_date : '' }),
          ]),
          el('div', { style: 'display:flex;gap:8px;align-items:center;' }, [
            el('span', { cls: badgeClass(inv.status), text: inv.status }),
            el('span', { cls: 'inv-amount', text: '$' + Number(inv.amount).toFixed(2) }),
          ]),
        ]);
      }) : [el('p', { cls: 'muted', text: 'No invoices yet.' })];
      var clientF = el('input', { type: 'text', placeholder: 'Client name', style: 'margin-bottom:8px;' });
      var amountF = el('input', { type: 'number', placeholder: 'Amount', style: 'margin-bottom:8px;' });
      var addBtn = el('button', { cls: 'btn', text: 'Create invoice' });
      var errP = el('p', { cls: 'err', text: '' });
      addBtn.addEventListener('click', function () {
        req('POST', '/api/v1/invoices', { client_name: clientF.value, amount: parseFloat(amountF.value) }).then(function (d2) {
          if (d2.invoice) invoicesPage();
          else errP.textContent = (d2.error && d2.error.message) || 'Error';
        });
      });
      main.appendChild(el('div', { cls: 'wrap' }, [
        el('h2', { text: 'Invoices' }),
        el('div', { cls: 'card' }, rows),
        el('div', { cls: 'card' }, [el('h2', { text: 'New invoice' }), clientF, amountF, addBtn, errP]),
      ]));
    });
  }

  function route(path) {
    path = path || '/';
    if (path === '/') renderHome();
    else if (path === '/login') authPage('login');
    else if (path === '/signup') authPage('signup');
    else if (path === '/invoices') invoicesPage();
    else renderHome();
  }

  window.addEventListener('popstate', function () { route(location.pathname); });
  history.replaceState({}, '', location.pathname);
  route(location.pathname);
})();
