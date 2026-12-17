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
    top.appendChild(el('div', { cls: 'logo' }, [el('i', { text: '🐛' }), el('span', { text: 'Debugly' })]));
    if (user) {
      var nav = el('nav', { cls: 'nav' });
      var a = el('a', { href: '#/tasks', text: 'Tasks' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/tasks'); }); nav.appendChild(a);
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
        el('h1', { text: 'Ship tasks, not bugs' }),
        el('p', { text: 'Lightweight task tracking for engineering teams. Prioritise, assign, and ship without the ceremony.' }),
        (function () { var a = el('a', { href: '#/signup', cls: 'btn', text: 'Get started' }); a.addEventListener('click', function (e) { e.preventDefault(); route('/signup'); }); return a; })(),
      ]),
      el('div', { cls: 'feat' }, [
        el('div', { cls: 'card' }, [el('h3', { text: 'Priority levels' }), el('p', { text: 'Mark tasks low, medium, or high to focus on what matters.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Status tracking' }), el('p', { text: 'Move work from open to in-progress to done.' })]),
        el('div', { cls: 'card' }, [el('h3', { text: 'Simple API' }), el('p', { text: 'Integrate with any CI pipeline or automation tool.' })]),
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
        if (d.token) { token = d.token; localStorage.setItem('token', token); route('/tasks'); }
        else errP.textContent = (d.error && d.error.message) || 'Error';
      });
    });
    var alt = el('p', { cls: 'muted', text: '', style: 'margin-top:14px;text-align:center;' });
    var altA = el('a', { href: '#', text: isLogin ? 'Create an account' : 'Log in instead' });
    altA.addEventListener('click', function (e) { e.preventDefault(); route(isLogin ? '/signup' : '/login'); });
    alt.appendChild(altA);
    var card = el('div', { cls: 'card auth' }, [
      el('h1', { text: isLogin ? 'Log in' : 'Create account' }),
      el('p', { cls: 'sub', text: isLogin ? 'Welcome back to Debugly.' : 'Start shipping tasks today.' }),
      nameField,
      el('label', { text: 'Email' }), emailF,
      el('label', { text: 'Password' }), passF,
      errP, btn, alt,
    ].filter(Boolean));
    main.appendChild(card);
  }

  function badgeClass(status) {
    if (status === 'done') return 'badge badge-done';
    if (status === 'in_progress') return 'badge badge-prog';
    return 'badge badge-open';
  }

  function tasksPage() {
    req('GET', '/api/v1/tasks').then(function (d) {
      if (d.error) { route('/login'); return; }
      renderNav({ name: 'user' });
      var main = document.getElementById('main');
      main.innerHTML = '';
      var tasks = d.tasks || [];
      var rows = tasks.length ? tasks.map(function (t) {
        return el('div', { cls: 'task-row' }, [
          el('div', {}, [
            el('div', { text: t.title, style: 'font-weight:600;' }),
            el('div', { cls: 'priority', text: t.priority }),
          ]),
          el('span', { cls: badgeClass(t.status), text: t.status }),
        ]);
      }) : [el('p', { cls: 'muted', text: 'No tasks yet.' })];
      var titleF = el('input', { type: 'text', placeholder: 'Task title', style: 'margin-bottom:8px;' });
      var addBtn = el('button', { cls: 'btn', text: 'Add task' });
      var errP = el('p', { cls: 'err', text: '' });
      addBtn.addEventListener('click', function () {
        req('POST', '/api/v1/tasks', { title: titleF.value }).then(function (d2) {
          if (d2.task) tasksPage();
          else errP.textContent = (d2.error && d2.error.message) || 'Error';
        });
      });
      main.appendChild(el('div', { cls: 'wrap' }, [
        el('h2', { text: 'Tasks' }),
        el('div', { cls: 'card' }, rows),
        el('div', { cls: 'card' }, [el('h2', { text: 'New task' }), titleF, addBtn, errP]),
      ]));
    });
  }

  function route(path) {
    path = path || '/';
    if (path === '/') renderHome();
    else if (path === '/login') authPage('login');
    else if (path === '/signup') authPage('signup');
    else if (path === '/tasks') tasksPage();
    else renderHome();
  }

  window.addEventListener('popstate', function () { route(location.pathname); });
  history.replaceState({}, '', location.pathname);
  route(location.pathname);
})();
