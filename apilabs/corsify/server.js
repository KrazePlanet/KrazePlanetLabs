'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'corsify',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      plan TEXT DEFAULT 'free',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS events (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      properties JSONB DEFAULT '{}',
      session_id TEXT,
      ip TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS api_keys (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      key TEXT UNIQUE NOT NULL,
      label TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Rowe', email: 'alice@corsify.example', password: 'alicecors99', plan: 'pro' },
      { name: 'Bob Osei', email: 'bob@corsify.example', password: 'bobcors88', plan: 'free' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,plan) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.plan]);
      const key = 'cors_live_' + Math.random().toString(36).slice(2, 18) + Math.random().toString(36).slice(2, 18);
      await db.query('INSERT INTO api_keys (user_id,key,label) VALUES ($1,$2,$3)', [r.id, key, 'Default key']);
      await db.query("INSERT INTO events (user_id,name,properties,session_id,ip) VALUES ($1,'page_view','{}','sess_seed','10.0.0.1')", [r.id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
  }

  // VULNERABLE: reflects Origin header back and always sets credentials: true
  // Any origin can make credentialed cross-origin requests and read user data
  app.use((req, res, next) => {
    const origin = req.headers.origin;
    if (origin) {
      res.setHeader('Access-Control-Allow-Origin', origin);
      res.setHeader('Access-Control-Allow-Credentials', 'true');
      res.setHeader('Access-Control-Allow-Methods', 'GET,POST,PUT,DELETE,OPTIONS');
      res.setHeader('Access-Control-Allow-Headers', 'Content-Type,Authorization,X-Api-Key');
    }
    if (req.method === 'OPTIONS') return res.sendStatus(204);
    next();
  });

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function apiKeyAuth(req, res, next) {
    const key = req.headers['x-api-key'];
    if (!key) return next();
    db.one('SELECT user_id FROM api_keys WHERE key=$1', [key]).then(row => {
      if (row) req.apiUserId = row.user_id;
      next();
    }).catch(() => next());
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,plan,created_at', [name, email, hash]);
    const key = 'cors_live_' + Math.random().toString(36).slice(2, 18) + Math.random().toString(36).slice(2, 18);
    await db.query('INSERT INTO api_keys (user_id,key,label) VALUES ($1,$2,$3)', [u.id, key, 'Default key']);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u, api_key: key });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, plan: u.plan } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,plan,created_at FROM users WHERE id=$1', [req.claims.sub]);
    const keys = await db.all('SELECT id,key,label,created_at FROM api_keys WHERE user_id=$1', [u.id]);
    res.json({ user: u, api_keys: keys });
  });

  // Returns the authenticated user's private analytics — readable from any origin due to CORS bug
  app.get('/api/v1/analytics', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,plan FROM users WHERE id=$1', [req.claims.sub]);
    const keys = await db.all('SELECT id,key,label,created_at FROM api_keys WHERE user_id=$1', [u.id]);
    const events = await db.all('SELECT * FROM events WHERE user_id=$1 ORDER BY created_at DESC LIMIT 100', [u.id]);
    res.json({ user: u, api_keys: keys, events, total_events: events.length });
  });

  app.post('/api/v1/events', [auth, apiKeyAuth], async (req, res) => {
    const uid = req.claims ? req.claims.sub : req.apiUserId;
    if (!uid) return fail(res, 401, 'Authentication required', 'unauthorized');
    const { name, properties, session_id } = req.body || {};
    if (!name) return fail(res, 400, 'name required', 'validation');
    const ev = await db.one('INSERT INTO events (user_id,name,properties,session_id,ip) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [uid, name, JSON.stringify(properties || {}), session_id || null, req.ip || null]);
    res.status(201).json({ event: ev });
  });

  app.get('/api/v1/keys', auth, async (req, res) => {
    const keys = await db.all('SELECT id,key,label,created_at FROM api_keys WHERE user_id=$1', [req.claims.sub]);
    res.json({ api_keys: keys });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/dashboard', '/settings']);
  lab.listen();
})();
