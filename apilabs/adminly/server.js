'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'adminly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'user',
      status TEXT NOT NULL DEFAULT 'active',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS audit_log (
      id BIGSERIAL PRIMARY KEY,
      actor_id BIGINT,
      action TEXT NOT NULL,
      target_id BIGINT,
      detail TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Admin Alice', email: 'alice.admin@adminly.example', password: 'Admin@2024!', role: 'admin' },
      { name: 'Admin Bob', email: 'bob.admin@adminly.example', password: 'B0b_secure99', role: 'admin' },
      { name: 'Carol Reeves', email: 'carol.reeves@adminly.example', password: 'springtime88', role: 'user' },
      { name: 'David Kim', email: 'david.kim@adminly.example', password: 'soccer2024', role: 'user' },
      { name: 'Eve Patel', email: 'eve.patel@adminly.example', password: 'monday123', role: 'user' },
      { name: 'Frank Osei', email: 'frank.osei@adminly.example', password: 'letmein77', role: 'user' },
      { name: 'Grace Liu', email: 'grace.liu@adminly.example', password: 'GraceLiu99', role: 'user' },
      { name: 'Hector Vidal', email: 'hector.vidal@adminly.example', password: 'hector1234', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, u.role]);
    }
    await db.query("INSERT INTO audit_log (actor_id,action,target_id,detail) VALUES (1,'user.created',3,'New user registered'),(1,'user.suspended',4,'Violation of ToS'),(2,'user.unsuspended',4,'Reviewed and cleared')");
    await db.query("SELECT setval('users_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function adminOnly(req, res, next) {
    if (req.claims.role !== 'admin') return fail(res, 403, 'Admin access required', 'forbidden');
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id,name,email,role,status,created_at', [name, email, hash, 'user']);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    if (u.status === 'suspended') return fail(res, 403, 'Account suspended', 'forbidden');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role, status: u.status } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,status,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/users', auth, async (req, res) => {
    const users = await db.all('SELECT id,name,email,role,status,created_at FROM users ORDER BY id', []);
    res.json({ users });
  });

  app.get('/api/v1/users/:id', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,status,created_at FROM users WHERE id=$1', [req.params.id]);
    if (!u) return fail(res, 404, 'User not found', 'not_found');
    res.json({ user: u });
  });

  // VULNERABLE: auth only — no adminOnly check
  app.delete('/api/v1/users/:id', auth, async (req, res) => {
    const u = await db.one('SELECT * FROM users WHERE id=$1', [req.params.id]);
    if (!u) return fail(res, 404, 'User not found', 'not_found');
    await db.query('DELETE FROM users WHERE id=$1', [u.id]);
    await db.query('INSERT INTO audit_log (actor_id,action,target_id,detail) VALUES ($1,$2,$3,$4)', [req.claims.sub, 'user.deleted', u.id, u.email]);
    res.json({ ok: true, deleted: u.email });
  });

  app.post('/api/v1/admin/users/:id/suspend', auth, adminOnly, async (req, res) => {
    const u = await db.one('SELECT * FROM users WHERE id=$1', [req.params.id]);
    if (!u) return fail(res, 404, 'User not found', 'not_found');
    await db.query("UPDATE users SET status='suspended' WHERE id=$1", [u.id]);
    await db.query('INSERT INTO audit_log (actor_id,action,target_id) VALUES ($1,$2,$3)', [req.claims.sub, 'user.suspended', u.id]);
    res.json({ ok: true });
  });

  app.get('/api/v1/admin/stats', auth, adminOnly, async (req, res) => {
    const total = await db.val('SELECT COUNT(*) FROM users');
    const admins = await db.val("SELECT COUNT(*) FROM users WHERE role='admin'");
    const suspended = await db.val("SELECT COUNT(*) FROM users WHERE status='suspended'");
    res.json({ total_users: Number(total), admin_count: Number(admins), suspended_count: Number(suspended) });
  });

  app.get('/api/v1/audit-log', auth, adminOnly, async (req, res) => {
    const logs = await db.all('SELECT a.*,u.name AS actor_name FROM audit_log a LEFT JOIN users u ON u.id=a.actor_id ORDER BY a.created_at DESC LIMIT 50', []);
    res.json({ logs });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/users', '/settings']);
  lab.listen();
})();
