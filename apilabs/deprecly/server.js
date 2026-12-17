'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'deprecly',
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
    CREATE TABLE IF NOT EXISTS reports (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      title TEXT NOT NULL,
      period TEXT NOT NULL,
      revenue NUMERIC(16,2),
      expenses NUMERIC(16,2),
      net NUMERIC(16,2),
      internal_margin NUMERIC(5,2),
      vendor_rate NUMERIC(5,2),
      forecast_adjustment TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Brennan', email: 'alice@deprecly.example', password: 'alicedep99', role: 'analyst' },
      { name: 'Bob Sharma', email: 'bob@deprecly.example', password: 'bobdep88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      await db.query('INSERT INTO reports (owner_id,title,period,revenue,expenses,net,internal_margin,vendor_rate,forecast_adjustment) VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9)',
        [r.id, 'Q4 2026 Financial Summary', 'Q4-2026', 1200000.00, 840000.00, 360000.00, 30.00, 12.50, 'Upward revision +8% based on pipeline']);
      await db.query('INSERT INTO reports (owner_id,title,period,revenue,expenses,net,internal_margin,vendor_rate,forecast_adjustment) VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9)',
        [r.id, 'Q3 2026 Financial Summary', 'Q3-2026', 1050000.00, 756000.00, 294000.00, 28.00, 11.80, 'Forecast met']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('reports_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function requireAnalyst(req, res, next) {
    if (req.claims.role !== 'analyst' && req.claims.role !== 'admin') return fail(res, 403, 'Analyst role required', 'forbidden');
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

  // SECURE: v2 — requires analyst role, returns only public financial fields
  app.get('/api/v2/reports', auth, requireAnalyst, async (req, res) => {
    const reports = await db.all('SELECT id,title,period,revenue,expenses,net,created_at FROM reports WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ reports });
  });

  app.get('/api/v2/reports/:id', auth, requireAnalyst, async (req, res) => {
    const r = await db.one('SELECT id,title,period,revenue,expenses,net,created_at FROM reports WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!r) return fail(res, 404, 'Report not found', 'not_found');
    res.json({ report: r });
  });

  // VULNERABLE: v1 — only checks that the token is valid (no role check).
  // Returns ALL reports from ALL users (no owner filter) plus sensitive internal fields
  // stripped from v2 for compliance: internal_margin, vendor_rate, forecast_adjustment.
  app.get('/api/v1/reports', auth, async (req, res) => {
    const reports = await db.all('SELECT * FROM reports ORDER BY created_at DESC');
    res.json({ reports });
  });

  app.get('/api/v1/reports/:id', auth, async (req, res) => {
    const r = await db.one('SELECT * FROM reports WHERE id=$1', [req.params.id]);
    if (!r) return fail(res, 404, 'Report not found', 'not_found');
    res.json({ report: r });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/reports', '/settings']);
  lab.listen();
})();
