'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'legacyapi',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT DEFAULT 'user',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS orders (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      product TEXT NOT NULL,
      quantity INT NOT NULL,
      total NUMERIC(12,2) NOT NULL,
      status TEXT DEFAULT 'pending',
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Ferreira', email: 'alice@legacyapi.example', password: 'alicelegacy99', role: 'admin' },
      { name: 'Bob Oluwaseun', email: 'bob@legacyapi.example', password: 'boblegacy88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      await db.query('INSERT INTO orders (user_id,product,quantity,total,status) VALUES ($1,$2,$3,$4,$5)', [r.id, 'Widget Pro', 2, 199.98, 'completed']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('orders_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function requireAdmin(req, res, next) {
    if (req.claims.role !== 'admin') return fail(res, 403, 'Admin access required', 'forbidden');
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/orders', auth, async (req, res) => {
    const orders = await db.all('SELECT * FROM orders WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ orders });
  });

  // SECURE: v1 admin routes — proper role check
  app.get('/api/v1/admin/users', auth, requireAdmin, async (req, res) => {
    const users = await db.all('SELECT id,name,email,role,created_at FROM users ORDER BY id');
    res.json({ users, total: users.length });
  });

  app.get('/api/v1/admin/orders', auth, requireAdmin, async (req, res) => {
    const orders = await db.all('SELECT o.*,u.name AS user_name,u.email AS user_email FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC');
    res.json({ orders, total: orders.length });
  });

  // VULNERABLE: v0 admin routes — only checks for any Authorization header, not the role.
  // The old v0 API predates role-based auth; it was replaced by v1 but never taken down.
  app.get('/api/v0/admin/users', auth, async (req, res) => {
    // No role check — any authenticated user can call this
    const users = await db.all('SELECT id,name,email,role,password_hash,created_at FROM users ORDER BY id');
    res.json({ users, total: users.length });
  });

  app.get('/api/v0/admin/export', auth, async (req, res) => {
    const users = await db.all('SELECT id,name,email,role,password_hash,created_at FROM users ORDER BY id');
    const orders = await db.all('SELECT o.*,u.name AS user_name,u.email AS user_email FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC');
    res.json({ users, orders, exported_at: new Date().toISOString() });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/orders', '/settings']);
  lab.listen();
})();
