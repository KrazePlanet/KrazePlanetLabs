'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const DEPARTMENTS = ['Engineering', 'Marketing', 'Sales', 'HR', 'Finance', 'Operations', 'Legal', 'Product'];
const JOB_TITLES = { Engineering: ['Software Engineer', 'Senior Engineer', 'Staff Engineer', 'DevOps Engineer'], Marketing: ['Marketing Manager', 'Content Strategist', 'SEO Specialist', 'Brand Designer'], Sales: ['Account Executive', 'Sales Manager', 'BDR', 'Solutions Consultant'], HR: ['HR Business Partner', 'Recruiter', 'People Ops Manager', 'HR Coordinator'], Finance: ['Financial Analyst', 'Controller', 'Accounts Payable', 'CFO'], Operations: ['Operations Manager', 'Logistics Coordinator', 'Supply Chain Analyst', 'COO'], Legal: ['Legal Counsel', 'Compliance Officer', 'Contract Manager', 'General Counsel'], Product: ['Product Manager', 'Product Designer', 'UX Researcher', 'VP Product'] };
const FIRST_NAMES = ['Alice','Bob','Carol','David','Eve','Frank','Grace','Hank','Iris','Jack','Karen','Leo','Mia','Noah','Olivia','Paul','Quinn','Rita','Sam','Tina','Uma','Victor','Wendy','Xander','Yara','Zack'];
const LAST_NAMES = ['Smith','Johnson','Williams','Brown','Jones','Garcia','Miller','Davis','Wilson','Moore','Taylor','Anderson','Thomas','Jackson','White','Harris','Martin','Thompson','Robinson','Clark'];
const STREETS = ['High Street','Park Lane','Victoria Road','Church Lane','King Street','Queen Street','Station Road','Mill Lane','Oak Avenue','Cedar Close'];
const TOWNS = ['London','Manchester','Birmingham','Leeds','Sheffield','Bristol','Liverpool','Edinburgh','Cardiff','Newcastle'];
const NI_PREFIXES = ['AB','CD','EF','GH','JK','LM','NP','QR','ST','WX'];

function padNI(i) { return NI_PREFIXES[i % NI_PREFIXES.length] + String(100000 + (i * 7 % 899999)).padStart(6, '0') + 'A'; }
function rnd(arr) { return arr[Math.floor(Math.random() * arr.length)]; }
function rndInt(lo, hi) { return lo + Math.floor(Math.random() * (hi - lo + 1)); }

(async () => {
  const lab = await createLab({
    database: 'dumpster',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS employees (
      id BIGSERIAL PRIMARY KEY,
      employee_number TEXT UNIQUE NOT NULL,
      full_name TEXT NOT NULL,
      email TEXT NOT NULL,
      department TEXT NOT NULL,
      job_title TEXT NOT NULL,
      annual_salary INTEGER NOT NULL,
      home_address TEXT NOT NULL,
      national_insurance TEXT NOT NULL,
      date_of_birth DATE NOT NULL,
      bank_sort_code TEXT NOT NULL,
      bank_account TEXT NOT NULL,
      start_date DATE NOT NULL
    );
  `);

  const empCount = await db.val('SELECT COUNT(*) FROM employees');
  if (Number(empCount) === 0) {
    for (let i = 0; i < 500; i++) {
      const dept = DEPARTMENTS[i % DEPARTMENTS.length];
      const titles = JOB_TITLES[dept];
      const fname = FIRST_NAMES[i % FIRST_NAMES.length];
      const lname = LAST_NAMES[Math.floor(i / FIRST_NAMES.length) % LAST_NAMES.length];
      const empNum = 'EMP' + String(1000 + i).padStart(5, '0');
      const email = fname.toLowerCase() + '.' + lname.toLowerCase() + i + '@acme.internal';
      const salary = rndInt(32000, 120000);
      const dob = new Date(1970 + rndInt(0, 35), rndInt(0, 11), rndInt(1, 28));
      const start = new Date(2015 + rndInt(0, 9), rndInt(0, 11), rndInt(1, 28));
      const address = rndInt(1, 200) + ' ' + rnd(STREETS) + ', ' + rnd(TOWNS);
      const sortCode = String(rndInt(10, 99)) + '-' + String(rndInt(10, 99)) + '-' + String(rndInt(10, 99));
      const bankAcc = String(rndInt(10000000, 99999999));
      await db.query(
        'INSERT INTO employees (employee_number,full_name,email,department,job_title,annual_salary,home_address,national_insurance,date_of_birth,bank_sort_code,bank_account,start_date) VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12)',
        [empNum, fname + ' ' + lname, email, dept, titles[i % titles.length], salary, address, padNI(i), dob.toISOString().slice(0,10), sortCode, bankAcc, start.toISOString().slice(0,10)]
      );
    }
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  // VULNERABLE: limit param passed directly to LIMIT — no server-side cap
  app.get('/api/v1/employees', auth, async (req, res) => {
    const limit = parseInt(req.query.limit, 10) || 20;
    const offset = parseInt(req.query.offset, 10) || 0;
    const search = req.query.search || '';
    const dept = req.query.department || '';
    let where = '1=1';
    const params = [];
    if (search) { params.push('%' + search + '%'); where += ' AND (full_name ILIKE $' + params.length + ' OR email ILIKE $' + params.length + ')'; }
    if (dept) { params.push(dept); where += ' AND department=$' + params.length; }
    const total = await db.val('SELECT COUNT(*) FROM employees WHERE ' + where, params);
    params.push(limit, offset);
    const employees = await db.all('SELECT * FROM employees WHERE ' + where + ' ORDER BY id LIMIT $' + (params.length - 1) + ' OFFSET $' + params.length, params);
    res.json({ employees, total: Number(total), limit, offset, page_size_note: 'Maximum page size: 100 records' });
  });

  app.get('/api/v1/employees/:id', auth, async (req, res) => {
    const emp = await db.one('SELECT * FROM employees WHERE id=$1', [req.params.id]);
    if (!emp) return fail(res, 404, 'Employee not found', 'not_found');
    res.json({ employee: emp });
  });

  app.get('/api/v1/departments', auth, async (req, res) => {
    const rows = await db.all('SELECT DISTINCT department FROM employees ORDER BY department', []);
    res.json({ departments: rows.map(r => r.department) });
  });
  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/employees', '/settings']);
  lab.listen();
})();



