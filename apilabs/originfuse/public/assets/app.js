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
    top.appendChild(el('div', { cls: 'logo' }, [el('i', { text: '🏦' }), el('span', { text: 'Originfuse' })]));
    if (user) {
      var nav = el('nav', { cls: 'nav' });
      var a = el('a', { href: '#/accounts', text: 'Accounts' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/accounts'); }); nav.appendChild(a);
      var btn = el('button', { cls: 'btn sm ghost', text: 'Log out' }); btn.addEventListener('click', function () { localStorage.removeItem('token'); token = null; route('/'); }); nav.appendChild(btn);
      top.appendChild(nav);
    } else {
      var nav2 = el('nav', { cls: 'nav' });
      var la = el('a', { href: '#/login', text: 'Log in' }); la.addEventListener('click', function (e) { e.preventDefault(); route('/login'); }); nav2.appendChild(la);
      var sa = el('a', { href: '#/signup', cls: 'btn', text: 'Open account' }); sa.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); nav2.appendChild(sa);
      top.appendChild(nav2);
    }
  }

  function renderHome() {
    renderNav(null);
    var main = document.getElementById('main');
    main.innerHTML = '';
    main.appendChild(el('div', { cls: 'wrap' }, [
      el('div', { cls: 'hero' }, [
        el('h1', { text: 'Banking built for developers' }),
        el('p', { text: 'Manage accounts, automate transfers, and integrate payments — all through a single API.' }),
        (function () { var a = el('a', { href: '#/signup', cls: 'btn', text: 'Open an account' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); return a; })(),
      ]),
      el('div', { cls: 'feat' }, [
        el('div', { cls: 'card' }, [el('h3', { text: 'Multi-currency' }), el('p', { text: 'Hold balances in USD, EUR, GBP and more.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Instant transfers' }), el('p', { text: 'Move money between accounts in real time.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'CORS-enabled API' }), el('p', { text: 'Integrate with your web app from allowed origins.' })]),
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
    var btn = el('button', { cls: 'btn', text: isLogin ? 'Log in' : 'Open account' });
    btn.style.width = '100%'; btn.style.marginTop = '16px';
    btn.addEventListener('click', function () {
      var body = { email: emailF.value, password: passF.value };
      if (!isLogin) body.name = document.getElementById('fname').value;
      req('POST', '/api/v1/auth/' + (isLogin ? 'login' : 'signup'), body).then(function (d) {
        if (d.token) { token = d.token; localStorage.setItem('token', token); route('/accounts'); }
        else errP.textContent = (d.error && d.error.message) || 'Error';
      });
    });
    var alt = el('p', { cls: 'muted', text: '', style: 'margin-top:14px;text-align:center;' });
    var altA = el('a', { href: '#', text: isLogin ? 'Open an account' : 'Log in instead' });
    altA.addEventListener('click', function (e) { e.preventDefault(); route(isLogin ? '/signup' : '/login'); });
    alt.appendChild(altA);
    var card = el('div', { cls: 'card auth' }, [
      el('h1', { text: isLogin ? 'Log in' : 'Open account' }),
      el('p', { cls: 'sub', text: isLogin ? 'Welcome back to Originfuse.' : 'Start banking with Originfuse.' }),
      nameField,
      el('label', { text: 'Email' }), emailF,
      el('label', { text: 'Password' }), passF,
      errP, btn, alt,
    ].filter(Boolean));
    main.appendChild(card);
  }

  function accountsPage() {
    req('GET', '/api/v1/accounts').then(function (d) {
      if (d.error) { route('/login'); return; }
      renderNav({ name: 'user' });
      var main = document.getElementById('main');
      main.innerHTML = '';
      var accounts = d.accounts || [];
      var cards = accounts.length ? accounts.map(function (acc) {
        return el('div', { cls: 'acc-card' }, [
          el('div', { cls: 'acc-name', text: acc.account_name }),
          el('div', { cls: 'acc-num', text: acc.account_number }),
          el('div', { cls: 'acc-bal', text: '$' + Number(acc.balance).toLocaleString('en-US', { minimumFractionDigits: 2 }) }),
          el('div', { cls: 'acc-currency', text: acc.currency }),
        ]);
      }) : [el('p', { cls: 'muted', text: 'No accounts found.' })];
      main.appendChild(el('div', { cls: 'wrap' }, [el('h2', { text: 'Your Accounts' })].concat(cards)));
    });
  }

  function route(path) {
    path = path || '/';
    if (path === '/') renderHome();
    else if (path === '/login') authPage('login');
    else if (path === '/signup') authPage('signup');
    else if (path === '/accounts') accountsPage();
    else renderHome();
  }

  window.addEventListener('popstate', function () { route(location.pathname); });
  history.replaceState({}, '', location.pathname);
  route(location.pathname);
})();
