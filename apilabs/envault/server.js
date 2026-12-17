'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'envault',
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
    CREATE TABLE IF NOT EXISTS secrets (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      value TEXT NOT NULL,
      description TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Park', email: 'alice@envault.example', password: 'aliceenv99', role: 'admin' },
      { name: 'Bob Tanaka', email: 'bob@envault.example', password: 'bobenv88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      await db.query('INSERT INTO secrets (owner_id,name,value,description) VALUES ($1,$2,$3,$4)',
        [r.id, 'DATABASE_URL', 'postgres://app:hunter2@db.internal:5432/appdb', 'Production database']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('secrets_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  // VULNERABLE: actuator endpoints expose all environment variables — no auth required
  // /actuator/env returns JWT_SECRET, PGPASSWORD, PGUSER, PGHOST etc.
  app.get('/actuator/health', (req, res) => {
    res.json({ status: 'UP', db: 'UP', uptime: process.uptime(), timestamp: new Date().toISOString() });
  });

  app.get('/actuator/env', (req, res) => {
    res.json({
      activeProfiles: ['production'],
      propertySources: [
        {
          name: 'systemEnvironment',
          properties: Object.fromEntries(
            Object.entries(process.env).map(([k, v]) => [k, { value: v }])
          ),
        },
        {
          name: 'applicationConfig',
          properties: {
            'server.port': { value: 3000 },
            'spring.datasource.url': { value: `jdbc:postgresql://${process.env.PGHOST}:5432/${process.env.PGDATABASE}` },
            'spring.datasource.username': { value: process.env.PGUSER },
            'spring.datasource.password': { value: process.env.PGPASSWORD },
            'jwt.secret': { value: process.env.JWT_SECRET },
          },
        },
      ],
    });
  });

  app.get('/actuator/info', (req, res) => {
    res.json({ app: { name: 'Envault', version: '2.1.4', description: 'Secret management service' }, build: { time: '2026-11-01T12:00:00Z' } });
  });

  // The admin-only endpoint — accessible with the JWT secret from /actuator/env
  app.get('/actuator/dump', auth, async (req, res) => {
    const u = await db.one('SELECT role FROM users WHERE id=$1', [req.claims.sub]);
    if (!u || u.role !== 'admin') return fail(res, 403, 'Admin only', 'forbidden');
    const users = await db.all('SELECT id,name,email,role,password_hash FROM users ORDER BY id');
    const secrets = await db.all('SELECT * FROM secrets ORDER BY id');
    res.json({ users, secrets, env: process.env });
  });

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, role: u.role } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,role,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  app.get('/api/v1/secrets', auth, async (req, res) => {
    const secrets = await db.all('SELECT id,name,description,created_at FROM secrets WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ secrets });
  });

  app.post('/api/v1/secrets', auth, async (req, res) => {
    const { name, value, description } = req.body || {};
    if (!name || !value) return fail(res, 400, 'name and value required', 'validation');
    const s = await db.one('INSERT INTO secrets (owner_id,name,value,description) VALUES ($1,$2,$3,$4) RETURNING *',
      [req.claims.sub, name, value, description || null]);
    res.status(201).json({ secret: s });
  });

  app.get('/api/v1/secrets/:id', auth, async (req, res) => {
    const s = await db.one('SELECT * FROM secrets WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!s) return fail(res, 404, 'Secret not found', 'not_found');
    res.json({ secret: s });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/secrets', '/settings']);
  lab.listen();
})();
