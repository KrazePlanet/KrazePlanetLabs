'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'alertify',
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
    CREATE TABLE IF NOT EXISTS monitors (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      check_url TEXT NOT NULL,
      alert_webhook_url TEXT,
      interval_minutes INTEGER DEFAULT 5,
      last_status TEXT,
      last_checked_at TIMESTAMPTZ,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS check_results (
      id BIGSERIAL PRIMARY KEY,
      monitor_id BIGINT REFERENCES monitors(id),
      check_url TEXT NOT NULL,
      status TEXT,
      response_code INTEGER,
      error_code TEXT,
      response_time_ms INTEGER,
      checked_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Hoffmann', email: 'alice@alertify.example', password: 'alicealert99' },
      { name: 'Bob Okafor', email: 'bob@alertify.example', password: 'bobalert88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query('INSERT INTO monitors (owner_id,name,check_url) VALUES ($1,$2,$3)',
        [r.id, 'My API', 'https://api.example.com/health']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('monitors_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  // VULNERABLE: performs HTTP check against any check_url — no SSRF protection
  // Returns 4 distinct error codes usable as a port-scan oracle
  async function runCheck(monitor) {
    const start = Date.now();
    let status = 'down', responseCode = null, errorCode = null;
    try {
      const ctrl = new AbortController();
      setTimeout(() => ctrl.abort(), 6000);
      const r = await fetch(monitor.check_url, {
        method: 'GET',
        headers: { 'User-Agent': 'Alertify-Monitor/1.0' },
        signal: ctrl.signal,
        redirect: 'follow',
      });
      responseCode = r.status;
      status = r.ok ? 'up' : 'down';
    } catch (err) {
      const causeCode = (err.cause && err.cause.code) || '';
      const causeMsg = (err.cause && err.cause.message) || '';
      const msg = String(err.message || '') + causeCode + causeMsg;
      if (causeCode === 'ECONNREFUSED' || msg.includes('ECONNREFUSED') || msg.includes('connection refused')) errorCode = 'ECONNREFUSED';
      else if (causeCode === 'ENOTFOUND' || msg.includes('ENOTFOUND') || msg.includes('getaddrinfo') || msg.includes('resolve')) errorCode = 'ENOTFOUND';
      else if (msg.includes('abort') || causeCode === 'ETIMEDOUT' || msg.includes('ETIMEDOUT') || msg.includes('timed out')) errorCode = 'ETIMEDOUT';
      else errorCode = 'ERROR';
      status = 'down';
    }
    const ms = Date.now() - start;
    const result = await db.one('INSERT INTO check_results (monitor_id,check_url,status,response_code,error_code,response_time_ms) VALUES ($1,$2,$3,$4,$5,$6) RETURNING *',
      [monitor.id, monitor.check_url, status, responseCode, errorCode, ms]);
    await db.query('UPDATE monitors SET last_status=$1,last_checked_at=now() WHERE id=$2', [status, monitor.id]);
    return result;
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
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

  app.get('/api/v1/monitors', auth, async (req, res) => {
    const monitors = await db.all('SELECT * FROM monitors WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ monitors });
  });

  app.post('/api/v1/monitors', auth, async (req, res) => {
    const { name, check_url, alert_webhook_url, interval_minutes } = req.body || {};
    if (!name || !check_url) return fail(res, 400, 'name and check_url required', 'validation');
    const m = await db.one('INSERT INTO monitors (owner_id,name,check_url,alert_webhook_url,interval_minutes) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [req.claims.sub, name, check_url, alert_webhook_url || null, interval_minutes || 5]);
    res.status(201).json({ monitor: m });
  });

  app.put('/api/v1/monitors/:id', auth, async (req, res) => {
    const { name, check_url, alert_webhook_url, interval_minutes } = req.body || {};
    const m = await db.one('SELECT * FROM monitors WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!m) return fail(res, 404, 'Monitor not found', 'not_found');
    const updated = await db.one('UPDATE monitors SET name=COALESCE($1,name),check_url=COALESCE($2,check_url),alert_webhook_url=COALESCE($3,alert_webhook_url),interval_minutes=COALESCE($4,interval_minutes) WHERE id=$5 RETURNING *',
      [name || null, check_url || null, alert_webhook_url || null, interval_minutes || null, m.id]);
    res.json({ monitor: updated });
  });

  app.delete('/api/v1/monitors/:id', auth, async (req, res) => {
    const m = await db.one('SELECT * FROM monitors WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!m) return fail(res, 404, 'Monitor not found', 'not_found');
    await db.query('DELETE FROM check_results WHERE monitor_id=$1', [m.id]);
    await db.query('DELETE FROM monitors WHERE id=$1', [m.id]);
    res.json({ ok: true });
  });

  app.post('/api/v1/monitors/:id/check', auth, async (req, res) => {
    const m = await db.one('SELECT * FROM monitors WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!m) return fail(res, 404, 'Monitor not found', 'not_found');
    const result = await runCheck(m);
    res.json({ result });
  });

  app.get('/api/v1/monitors/:id/results', auth, async (req, res) => {
    const m = await db.one('SELECT id FROM monitors WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!m) return fail(res, 404, 'Monitor not found', 'not_found');
    const results = await db.all('SELECT * FROM check_results WHERE monitor_id=$1 ORDER BY checked_at DESC LIMIT 50', [m.id]);
    res.json({ results });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/monitors', '/settings']);
  lab.listen();
})();
