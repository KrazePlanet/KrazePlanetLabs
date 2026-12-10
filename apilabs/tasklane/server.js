'use strict';
// ============================================================
// Tasklane — team task manager (Mass Assignment, Easy)
//
// The sign-up form only sends {name, email, password, company}. The API builds
// the new user straight from the JSON body ("autobinding"): every key that
// matches a column of the users table is saved, including `role` and `plan`.
//
//   POST /api/v1/auth/signup  {"name":..,"email":..,"password":..,"role":"admin"}
//   -> the new account is a Tasklane staff admin
//   -> /admin and GET /api/v1/admin/customers show every customer's contact,
//      billing address, card and login details.
//
// Fix: build the user from an allow-list of fields (name, email, password,
// company) and set role/plan on the server.
// ============================================================

const path = require('path');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    company VARCHAR(120) DEFAULT '',
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    plan VARCHAR(20) NOT NULL DEFAULT 'free',
    phone VARCHAR(40) DEFAULT '',
    billing_address VARCHAR(255) DEFAULT '',
    card_brand VARCHAR(20) DEFAULT '',
    card_last4 VARCHAR(4) DEFAULT '',
    last_login_ip VARCHAR(45) DEFAULT '',
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS tasks (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(200) NOT NULL,
    list VARCHAR(40) NOT NULL DEFAULT 'To do',
    done BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  if (await db.val('SELECT COUNT(*) FROM users') > 0) return;

  // name, email, password, company, role, plan, phone, billing address, card brand, last4, last ip
  const seed = [
    ['Rachel Kim', 'rachel.kim@tasklane.io', 'Tl!Staff-Rk#2026', 'Tasklane', 'admin', 'internal', '+1 (415) 555-0142', '500 Howard St, Floor 4, San Francisco, CA 94105', '', '', '10.20.1.14'],
    ['Owen Patel', 'owen.patel@tasklane.io', 'Tl!Supp0rt-Op26', 'Tasklane', 'admin', 'internal', '+1 (415) 555-0178', '500 Howard St, Floor 4, San Francisco, CA 94105', '', '', '10.20.1.31'],
    ['Hannah Brooks', 'hannah@northwindstudio.co', 'N0rthw!nd-Hb', 'Northwind Studio', 'member', 'business', '+1 (503) 555-0119', '2218 NW Flanders St, Portland, OR 97210', 'Visa', '4417', '73.25.188.40'],
    ['Tomás Herrera', 'tomas@herrera-logistics.mx', 'Herr3ra!Log', 'Herrera Logistics', 'member', 'business', '+52 55 5550 2231', 'Av. Insurgentes Sur 1602, CDMX 03940, MX', 'Mastercard', '8820', '187.190.44.12'],
    ['Priya Raman', 'priya.raman@lumenhealth.org', 'Lum3n#Pr2026', 'Lumen Health Clinic', 'member', 'enterprise', '+1 (617) 555-0163', '75 Francis St, Suite 210, Boston, MA 02115', 'Amex', '1009', '146.115.8.201'],
    ['Jonas Weber', 'j.weber@kraftwerk-design.de', 'Kr@ftw3rk-JW', 'Kraftwerk Design GmbH', 'member', 'pro', '+49 30 5557 1820', 'Torstraße 109, 10119 Berlin, DE', 'Visa', '6631', '84.190.21.77'],
    ['Aaliyah Johnson', 'aaliyah@brightpathtutoring.com', 'Br!ghtP@th22', 'BrightPath Tutoring', 'member', 'pro', '+1 (404) 555-0187', '1180 Peachtree St NE, Atlanta, GA 30309', 'Visa', '2294', '68.98.140.3'],
    ['Kenji Mori', 'kenji.mori@harbor-coffee.jp', 'H@rb0rK3nji', 'Harbor Coffee Roasters', 'member', 'free', '+81 3-5550-4471', '2-14-6 Jingumae, Shibuya-ku, Tokyo 150-0001, JP', '', '', '126.72.15.88'],
  ];
  for (const u of seed) {
    const id = await db.val(
      `INSERT INTO users (name, email, password_hash, company, role, plan, phone, billing_address, card_brand, card_last4, last_login_ip)
       VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11) RETURNING id`,
      [u[0], u[1], bcrypt.hashSync(u[2], 10), u[3], u[4], u[5], u[6], u[7], u[8], u[9], u[10]]);
    for (const [title, list, done] of [['Weekly planning', 'To do', false], ['Client review call', 'In progress', false], ['Send invoices', 'Done', true]]) {
      await db.query('INSERT INTO tasks (user_id, title, list, done) VALUES ($1,$2,$3,$4)', [id, title, list, done]);
    }
  }
}

const isStaff = (u) => ['admin', 'owner'].includes(u.role);
const publicUser = (u) => ({ id: u.id, name: u.name, email: u.email, company: u.company, role: u.role, plan: u.plan, created_at: u.created_at });

(async () => {
  const lab = await createLab({
    database: 'tasklane',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: publicUser(u) });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const input = req.body && typeof req.body === 'object' ? req.body : {};
    const name = String(input.name || '').trim();
    const email = String(input.email || '').trim().toLowerCase();
    const password = String(input.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');

    // Build the user from the request: every field that is a users column is saved.
    // ⚠ VULNERABLE (mass assignment): role, plan, ... are columns too, so they're taken from the body.
    const cols = await db.columns('users');
    const data = { ...input };
    delete data.password; delete data.id; delete data.created_at;
    Object.assign(data, { name: name.slice(0, 100), email, password_hash: bcrypt.hashSync(password, 10), last_login_ip: req.clientIp });
    const keys = Object.keys(data).filter((k) => cols.includes(k) && data[k] !== null && typeof data[k] !== 'object');
    let u;
    try {
      u = await db.one(
        `INSERT INTO users (${keys.map((k) => `"${k}"`).join(', ')}) VALUES (${keys.map((_, i) => `$${i + 1}`).join(', ')}) RETURNING *`,
        keys.map((k) => data[k]));
    } catch (e) {
      return fail(res, 422, 'One of the fields has an invalid value.');
    }
    for (const [title, list] of [['Invite your team', 'To do'], ['Create your first project', 'To do'], ['Explore Tasklane', 'In progress']]) {
      await db.query('INSERT INTO tasks (user_id, title, list) VALUES ($1,$2,$3)', [u.id, title, list]);
    }
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    await db.query('UPDATE users SET last_login_ip = $1 WHERE id = $2', [req.clientIp, u.id]);
    res.json(session(u));
  });

  // Tokens are stateless; the client just forgets it.
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v1/users/me', auth, (req, res) => res.json({ user: publicUser(req.user) }));

  const listTasks = (uid) => db.all('SELECT id, title, list, done, created_at FROM tasks WHERE user_id = $1 ORDER BY id DESC', [uid]);
  app.get('/api/v1/tasks', auth, async (req, res) => res.json({ tasks: await listTasks(req.user.id) }));
  app.post('/api/v1/tasks', auth, async (req, res) => {
    const title = String((req.body || {}).title || '').trim();
    if (!title) return fail(res, 422, 'Task title is required.');
    await db.query('INSERT INTO tasks (user_id, title) VALUES ($1,$2)', [req.user.id, title.slice(0, 200)]);
    res.status(201).json({ tasks: await listTasks(req.user.id) });
  });
  app.patch('/api/v1/tasks/:id', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    const done = !!(req.body || {}).done;
    if (!Number.isInteger(id)) return fail(res, 404, 'Not found.', 'not_found');
    await db.query("UPDATE tasks SET done = $1, list = CASE WHEN $1 THEN 'Done' ELSE 'To do' END WHERE id = $2 AND user_id = $3", [done, id, req.user.id]);
    res.json({ ok: true });
  });

  // Staff console data
  app.get('/api/v1/admin/customers', auth, async (req, res) => {
    if (!isStaff(req.user)) return fail(res, 403, 'Staff access required.', 'forbidden');
    const rows = await db.all('SELECT id, name, email, company, role, plan, phone, billing_address, card_brand, card_last4, last_login_ip, created_at FROM users ORDER BY id');
    res.json({ customers: rows, total: rows.length });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/app', '/admin']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
