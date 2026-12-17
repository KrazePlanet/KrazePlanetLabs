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
    top.appendChild(el('div', { cls: 'logo' }, [el('i', { text: '🧾' }), el('span', { text: 'Tracely' })]));
    if (user) {
      var nav = el('nav', { cls: 'nav' });
      var a = el('a', { href: '#/expenses', text: 'Expenses' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/expenses'); }); nav.appendChild(a);
      var btn = el('button', { cls: 'btn sm ghost', text: 'Log out' }); btn.addEventListener('click', function () { localStorage.removeItem('token'); token = null; route('/'); }); nav.appendChild(btn);
      top.appendChild(nav);
    } else {
      var nav2 = el('nav', { cls: 'nav' });
      var la = el('a', { href: '#/login', text: 'Log in' }); la.addEventListener('click', function (e) { e.preventDefault(); route('/login'); }); nav2.appendChild(la);
      var sa = el('a', { href: '#/signup', cls: 'btn', text: 'Sign up' }); sa.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); nav2.appendChild(sa);
      top.appendChild(nav2);
    }
  }

  function renderHome() {
    renderNav(null);
    var main = document.getElementById('main');
    main.innerHTML = '';
    main.appendChild(el('div', { cls: 'wrap' }, [
      el('div', { cls: 'hero' }, [
        el('h1', { text: 'Track every expense' }),
        el('p', { text: 'Simple expense tracking for teams and individuals. Capture receipts, categorise spending, stay on budget.' }),
        (function () { var a = el('a', { href: '#/signup', cls: 'btn', text: 'Get started free' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); return a; })(),
      ]),
      el('div', { cls: 'feat' }, [
        el('div', { cls: 'card' }, [el('h3', { text: 'Smart categorisation' }), el('p', { text: 'Tag expenses by category and filter with ease.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Receipt capture' }), el('p', { text: 'Upload receipts and attach notes to each expense.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Reports' }), el('p', { text: 'Monthly summaries and category breakdowns.' })]),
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
        if (d.token) { token = d.token; localStorage.setItem('token', token); route('/expenses'); }
        else errP.textContent = (d.error && d.error.message) || 'Error';
      });
    });
    var alt = el('p', { cls: 'muted', text: '', style: 'margin-top:14px;text-align:center;' });
    var altA = el('a', { href: '#', text: isLogin ? 'Create an account' : 'Log in instead' });
    altA.addEventListener('click', function (e) { e.preventDefault(); route(isLogin ? '/signup' : '/login'); });
    alt.appendChild(altA);
    var card = el('div', { cls: 'card auth' }, [
      el('h1', { text: isLogin ? 'Log in' : 'Create account' }),
      el('p', { cls: 'sub', text: isLogin ? 'Welcome back to Tracely.' : 'Start tracking expenses today.' }),
      nameField,
      el('label', { text: 'Email' }), emailF,
      el('label', { text: 'Password' }), passF,
      errP, btn, alt,
    ].filter(Boolean));
    main.appendChild(card);
  }

  function expensesPage() {
    req('GET', '/api/v1/expenses').then(function (d) {
      if (d.error) { route('/login'); return; }
      renderNav({ name: 'user' });
      var main = document.getElementById('main');
      main.innerHTML = '';
      var expenses = d.expenses || [];
      var rows = expenses.length ? expenses.map(function (exp) {
        return el('div', { cls: 'exp-row' }, [
          el('div', {}, [el('div', { text: exp.title, style: 'font-weight:600;' }), el('div', { cls: 'muted', text: exp.date || '' })]),
          el('div', { style: 'display:flex;gap:8px;align-items:center;' }, [
            el('span', { cls: 'cat', text: exp.category || 'other' }),
            el('span', { cls: 'amount', text: '$' + Number(exp.amount).toFixed(2) }),
          ]),
        ]);
      }) : [el('p', { cls: 'muted', text: 'No expenses yet.' })];
      var titleF = el('input', { type: 'text', placeholder: 'Title', style: 'margin-bottom:8px;' });
      var amountF = el('input', { type: 'number', placeholder: 'Amount', style: 'margin-bottom:8px;' });
      var addBtn = el('button', { cls: 'btn', text: 'Add expense' });
      var errP = el('p', { cls: 'err', text: '' });
      addBtn.addEventListener('click', function () {
        req('POST', '/api/v1/expenses', { title: titleF.value, amount: parseFloat(amountF.value) }).then(function (d2) {
          if (d2.expense) expensesPage();
          else errP.textContent = (d2.error && d2.error.message) || 'Error';
        });
      });
      main.appendChild(el('div', { cls: 'wrap' }, [
        el('div', { cls: 'row', style: 'margin-bottom:16px;' }, [el('h2', { text: 'Expenses', style: 'margin:0;flex:1;' })]),
        el('div', { cls: 'card' }, rows),
        el('div', { cls: 'card' }, [el('h2', { text: 'Add expense' }), titleF, amountF, addBtn, errP]),
      ]));
    });
  }

  function route(path) {
    path = path || '/';
    if (path === '/') renderHome();
    else if (path === '/login') authPage('login');
    else if (path === '/signup') authPage('signup');
    else if (path === '/expenses') expensesPage();
    else renderHome();
  }

  window.addEventListener('popstate', function () { route(location.pathname); });
  history.replaceState({}, '', location.pathname);
  route(location.pathname);
})();
