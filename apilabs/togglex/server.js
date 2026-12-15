'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const DANGEROUS_FLAGS = ['kill_billing', 'maintenance_mode', 'disable_auth', 'force_logout_all'];

(async () => {
  const lab = await createLab({
    database: 'togglex',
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
    CREATE TABLE IF NOT EXISTS flags (
      id BIGSERIAL PRIMARY KEY,
      key TEXT UNIQUE NOT NULL,
      description TEXT,
      enabled BOOLEAN DEFAULT false,
      environment TEXT DEFAULT 'production',
      owner TEXT,
      updated_by BIGINT,
      updated_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS flag_history (
      id BIGSERIAL PRIMARY KEY,
      flag_id BIGINT REFERENCES flags(id),
      changed_by BIGINT,
      old_value BOOLEAN,
      new_value BOOLEAN,
      changed_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Platform Admin', email: 'admin@togglex.example', password: 'Admin#Togglex24', role: 'admin' },
      { name: 'Ops Admin', email: 'ops@togglex.example', password: 'Ops!Secure99', role: 'admin' },
      { name: 'Dev User', email: 'dev@togglex.example', password: 'devpassword123', role: 'user' },
      { name: 'QA User', email: 'qa@togglex.example', password: 'qapassword123', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, u.role]);
    }
    const FLAGS = [
      { key: 'new_dashboard_ui', desc: 'Enable the redesigned dashboard for all users', enabled: true, env: 'production', owner: 'product-team' },
      { key: 'beta_api_v2', desc: 'Route traffic to the v2 API endpoints', enabled: false, env: 'production', owner: 'platform-team' },
      { key: 'kill_billing', desc: 'Emergency kill switch — disables all billing processing', enabled: false, env: 'production', owner: 'billing-team' },
      { key: 'maintenance_mode', desc: 'Puts the application into read-only maintenance mode', enabled: false, env: 'production', owner: 'ops-team' },
      { key: 'dark_mode_default', desc: 'Set dark mode as the default theme for new users', enabled: true, env: 'production', owner: 'design-team' },
      { key: 'disable_auth', desc: 'DANGER: bypasses all authentication checks', enabled: false, env: 'production', owner: 'security-team' },
      { key: 'force_logout_all', desc: 'Force all active sessions to expire immediately', enabled: false, env: 'production', owner: 'security-team' },
      { key: 'csv_export', desc: 'Enable CSV export on all data tables', enabled: true, env: 'production', owner: 'product-team' },
    ];
    for (const f of FLAGS) {
      await db.query('INSERT INTO flags (key,description,enabled,environment,owner,updated_by) VALUES ($1,$2,$3,$4,$5,1)', [f.key, f.desc, f.enabled, f.env, f.owner]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('flags_id_seq', 1000, false)");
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

  app.get('/api/v1/flags', auth, async (req, res) => {
    const flags = await db.all('SELECT * FROM flags ORDER BY id', []);
    res.json({ flags });
  });

  app.get('/api/v1/flags/:id', auth, async (req, res) => {
    const flag = await db.one('SELECT * FROM flags WHERE id=$1', [req.params.id]);
    if (!flag) return fail(res, 404, 'Flag not found', 'not_found');
    const history = await db.all('SELECT h.*,u.name AS changed_by_name FROM flag_history h LEFT JOIN users u ON u.id=h.changed_by WHERE h.flag_id=$1 ORDER BY h.changed_at DESC LIMIT 10', [flag.id]);
    res.json({ flag, history });
  });

  // VULNERABLE: auth only — no adminOnly check
  app.put('/api/v1/flags/:id', auth, async (req, res) => {
    const flag = await db.one('SELECT * FROM flags WHERE id=$1', [req.params.id]);
    if (!flag) return fail(res, 404, 'Flag not found', 'not_found');
    const { enabled } = req.body || {};
    if (typeof enabled !== 'boolean') return fail(res, 400, 'enabled (boolean) required', 'validation');
    await db.query('INSERT INTO flag_history (flag_id,changed_by,old_value,new_value) VALUES ($1,$2,$3,$4)', [flag.id, req.claims.sub, flag.enabled, enabled]);
    await db.query('UPDATE flags SET enabled=$1,updated_by=$2,updated_at=now() WHERE id=$3', [enabled, req.claims.sub, flag.id]);
    const updated = await db.one('SELECT * FROM flags WHERE id=$1', [flag.id]);
    const dangerous = DANGEROUS_FLAGS.includes(updated.key);
    res.json({ flag: updated, warning: dangerous ? 'This is a critical production flag.' : null });
  });

  app.get('/api/v1/admin/flag-history', auth, adminOnly, async (req, res) => {
    const history = await db.all('SELECT h.*,f.key AS flag_key,u.name AS changed_by_name FROM flag_history h LEFT JOIN flags f ON f.id=h.flag_id LEFT JOIN users u ON u.id=h.changed_by ORDER BY h.changed_at DESC LIMIT 100', []);
    res.json({ history });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/flags', '/settings']);
  lab.listen();
})();
