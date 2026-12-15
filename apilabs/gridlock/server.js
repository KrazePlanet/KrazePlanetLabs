'use strict';
const bcrypt = require('bcryptjs');
const crypto = require('crypto');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'gridlock',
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
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS api_keys (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      key_prefix TEXT NOT NULL,
      key_hash TEXT NOT NULL,
      scopes TEXT[] DEFAULT ARRAY['read'],
      last_used_at TIMESTAMPTZ,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS access_logs (
      id BIGSERIAL PRIMARY KEY,
      key_id BIGINT REFERENCES api_keys(id),
      endpoint TEXT,
      status INTEGER,
      logged_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Platform Admin', email: 'admin@gridlock.example', password: 'Admin#Grid2024', role: 'admin' },
      { name: 'Ops Admin', email: 'ops@gridlock.example', password: 'Ops!Grid2024', role: 'admin' },
      { name: 'Dev Alice', email: 'alice@gridlock.example', password: 'alicegrid99', role: 'user' },
      { name: 'Dev Bob', email: 'bob@gridlock.example', password: 'bobgrid88', role: 'user' },
      { name: 'Dev Carol', email: 'carol@gridlock.example', password: 'carolgrid77', role: 'user' },
    ];
    const KEYS = [
      { user: 0, name: 'Admin Master Key', scopes: ['read', 'write', 'admin'] },
      { user: 0, name: 'Monitoring Key', scopes: ['read'] },
      { user: 1, name: 'Ops Deploy Key', scopes: ['read', 'write'] },
      { user: 2, name: 'Alice Dev Key', scopes: ['read', 'write'] },
      { user: 2, name: 'Alice CI Key', scopes: ['read'] },
      { user: 3, name: 'Bob Dev Key', scopes: ['read', 'write'] },
      { user: 4, name: 'Carol Read Key', scopes: ['read'] },
    ];
    const ids = [];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      ids.push(r.id);
    }
    for (const k of KEYS) {
      const rawKey = 'glk_' + crypto.randomBytes(24).toString('hex');
      const prefix = rawKey.substring(0, 12);
      const keyHash = crypto.createHash('sha256').update(rawKey).digest('hex');
      await db.query('INSERT INTO api_keys (user_id,name,key_prefix,key_hash,scopes) VALUES ($1,$2,$3,$4,$5)', [ids[k.user], k.name, prefix, keyHash, k.scopes]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('api_keys_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id,name,email,role,created_at', [name, email, hash, 'user']);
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

  app.get('/api/v1/keys', auth, async (req, res) => {
    const keys = await db.all('SELECT id,name,key_prefix,scopes,last_used_at,created_at FROM api_keys WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ keys });
  });

  app.post('/api/v1/keys', auth, async (req, res) => {
    const { name, scopes } = req.body || {};
    if (!name) return fail(res, 400, 'name required', 'validation');
    const rawKey = 'glk_' + crypto.randomBytes(24).toString('hex');
    const prefix = rawKey.substring(0, 12);
    const keyHash = crypto.createHash('sha256').update(rawKey).digest('hex');
    const allowedScopes = Array.isArray(scopes) ? scopes.filter(s => ['read', 'write'].includes(s)) : ['read'];
    const key = await db.one('INSERT INTO api_keys (user_id,name,key_prefix,key_hash,scopes) VALUES ($1,$2,$3,$4,$5) RETURNING id,name,key_prefix,scopes,created_at', [req.claims.sub, name, prefix, keyHash, allowedScopes]);
    res.status(201).json({ key: { ...key, raw_key: rawKey, warning: 'Store this key securely — it will not be shown again.' } });
  });

  app.delete('/api/v1/keys/:id', auth, async (req, res) => {
    const key = await db.one('SELECT * FROM api_keys WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!key) return fail(res, 404, 'Key not found', 'not_found');
    await db.query('DELETE FROM api_keys WHERE id=$1', [key.id]);
    res.json({ ok: true });
  });

  // VULNERABLE: no auth at all — returns all users' keys with prefixes
  app.get('/api/v1/admin/keys', async (req, res) => {
    const keys = await db.all('SELECT k.*,u.name AS owner_name,u.email AS owner_email FROM api_keys k LEFT JOIN users u ON u.id=k.user_id ORDER BY k.created_at DESC', []);
    res.json({ keys, total: keys.length });
  });

  app.get('/api/v1/admin/users', auth, adminOnly, async (req, res) => {
    const users = await db.all('SELECT u.*,(SELECT COUNT(*) FROM api_keys k WHERE k.user_id=u.id) AS key_count FROM users u ORDER BY u.id', []);
    res.json({ users });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/keys', '/settings']);
  lab.listen();
})();
