'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'stagegate',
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
    CREATE TABLE IF NOT EXISTS projects (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      description TEXT,
      secret_key TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Nkosi', email: 'alice@stagegate.example', password: 'alicestage99', role: 'admin' },
      { name: 'Bob Laurent', email: 'bob@stagegate.example', password: 'bobstage88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      const key = 'sg_' + Math.random().toString(36).slice(2, 18);
      await db.query("INSERT INTO projects (owner_id,name,description,secret_key) VALUES ($1,'Main Project','Production project','" + key + "')", [r.id]);
    }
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

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  // Normal login
  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: { id: u.id, name: u.name, email: u.email, role: u.role } });
  });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  // VULNERABLE: debug login shortcut added for staging, never removed before go-live.
  // POST /api/v1/auth/login?debug=1 with just {"email": "..."} issues a valid JWT — no password required.
  app.post('/api/v1/auth/dev-login', async (req, res) => {
    if (req.query.debug !== '1') return fail(res, 404, 'Not found', 'not_found');
    const { email } = req.body || {};
    if (!email) return fail(res, 400, 'email required', 'validation');
    const u = await db.one('SELECT id,name,email,role FROM users WHERE email=$1', [email]);
    if (!u) return fail(res, 404, 'User not found', 'not_found');
    res.json({ token: tokens.sign({ sub: u.id, role: u.role }), user: u, debug: true });
  });

  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/projects', auth, async (req, res) => {
    const projects = await db.all('SELECT id,name,description,created_at FROM projects WHERE owner_id=$1', [req.claims.sub]);
    res.json({ projects });
  });

  app.get('/api/v1/projects/:id', auth, async (req, res) => {
    const p = await db.one('SELECT * FROM projects WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!p) return fail(res, 404, 'Project not found', 'not_found');
    res.json({ project: p });
  });

  app.post('/api/v1/projects', auth, async (req, res) => {
    const { name, description } = req.body || {};
    if (!name) return fail(res, 400, 'name required', 'validation');
    const key = 'sg_' + Math.random().toString(36).slice(2, 18);
    const p = await db.one('INSERT INTO projects (owner_id,name,description,secret_key) VALUES ($1,$2,$3,$4) RETURNING *', [req.claims.sub, name, description || null, key]);
    res.status(201).json({ project: p });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/projects', '/settings']);
  lab.listen();
})();
