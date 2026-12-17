'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'swaggerly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  const ADMIN_TOKEN = 'sk-admin-7f3a9b2c4e1d6f8a';

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS invoices (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      client_name TEXT NOT NULL,
      amount NUMERIC(12,2) NOT NULL,
      status TEXT DEFAULT 'draft',
      due_date DATE,
      line_items JSONB DEFAULT '[]',
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Chen', email: 'alice@swaggerly.example', password: 'aliceswag99' },
      { name: 'Bob Patel', email: 'bob@swaggerly.example', password: 'bobswag88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query("INSERT INTO invoices (owner_id,client_name,amount,status,due_date,line_items) VALUES ($1,'Acme Corp',1500.00,'sent','2026-12-31','[{\"desc\":\"Consulting\",\"qty\":10,\"rate\":150}]'::jsonb)", [r.id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('invoices_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function adminAuth(req, res, next) {
    const key = req.headers['x-admin-token'];
    if (key !== ADMIN_TOKEN) return fail(res, 403, 'Invalid or missing admin token', 'forbidden');
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  // VULNERABLE: Swagger UI exposed with no auth — spec includes admin token example and undocumented admin routes
  lab.docs(openapi);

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

  app.get('/api/v1/invoices', auth, async (req, res) => {
    const invoices = await db.all('SELECT * FROM invoices WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ invoices });
  });

  app.post('/api/v1/invoices', auth, async (req, res) => {
    const { client_name, amount, due_date, line_items } = req.body || {};
    if (!client_name || !amount) return fail(res, 400, 'client_name and amount required', 'validation');
    const inv = await db.one('INSERT INTO invoices (owner_id,client_name,amount,due_date,line_items) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [req.claims.sub, client_name, amount, due_date || null, JSON.stringify(line_items || [])]);
    res.status(201).json({ invoice: inv });
  });

  // VULNERABLE: admin routes visible in Swagger spec with example token value — no auth check beyond the static token
  app.get('/api/v1/admin/invoices', adminAuth, async (req, res) => {
    const invoices = await db.all('SELECT i.*,u.name AS owner_name,u.email AS owner_email FROM invoices i JOIN users u ON u.id=i.owner_id ORDER BY i.created_at DESC');
    res.json({ invoices, total: invoices.length });
  });

  app.delete('/api/v1/admin/invoices/:id', adminAuth, async (req, res) => {
    const inv = await db.one('SELECT * FROM invoices WHERE id=$1', [req.params.id]);
    if (!inv) return fail(res, 404, 'Invoice not found', 'not_found');
    await db.query('DELETE FROM invoices WHERE id=$1', [inv.id]);
    res.json({ ok: true, deleted_id: inv.id });
  });

  app.get('/api/v1/admin/users', adminAuth, async (req, res) => {
    const users = await db.all('SELECT id,name,email,password_hash,created_at FROM users ORDER BY id');
    res.json({ users, total: users.length });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/invoices', '/settings']);
  lab.listen();
})();
