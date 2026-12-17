'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'shadowroute',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  // Static service token meant to be changed before production — it wasn't.
  // Visible in the /ms/health response as a hint.
  const SERVICE_TOKEN = 'internal-only';

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT DEFAULT 'user',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS jobs (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      status TEXT DEFAULT 'queued',
      output TEXT,
      error_msg TEXT,
      created_at TIMESTAMPTZ DEFAULT now(),
      completed_at TIMESTAMPTZ
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Osei', email: 'alice@shadowroute.example', password: 'aliceshadow99', role: 'admin' },
      { name: 'Bob Erikson', email: 'bob@shadowroute.example', password: 'bobshadow88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      await db.query("INSERT INTO jobs (user_id,name,status,output) VALUES ($1,'Daily backup','completed','Backup completed: 2.3 GB written to s3://backups-internal/2026-12-16/')", [r.id]);
      await db.query("INSERT INTO jobs (user_id,name,status) VALUES ($1,'Nightly report','queued')", [r.id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('jobs_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  function serviceAuth(req, res, next) {
    const tok = req.headers['x-service-token'];
    if (!tok) {
      return res.status(401).json({
        error: { type: 'unauthorized', message: 'X-Service-Token header required' },
        hint: 'See /ms/health for integration documentation',
      });
    }
    if (tok !== SERVICE_TOKEN) return fail(res, 403, 'Invalid service token', 'forbidden');
    next();
  }

  // VULNERABLE: internal microservice routes exposed publicly.
  // /ms/health leaks the default token value — never changed before production.
  app.get('/ms/health', (req, res) => {
    res.json({
      status: 'ok',
      service: 'shadowroute-worker',
      version: '1.4.2',
      auth: {
        header: 'X-Service-Token',
        default_token: SERVICE_TOKEN,
        note: 'TODO: rotate before production deployment',
      },
      endpoints: ['/ms/health', '/ms/jobs', '/ms/jobs/:id', '/ms/users'],
    });
  });

  // Lists ALL jobs from ALL users — no user filter
  app.get('/ms/jobs', serviceAuth, async (req, res) => {
    const jobs = await db.all('SELECT j.*,u.name AS user_name,u.email AS user_email FROM jobs j JOIN users u ON u.id=j.user_id ORDER BY j.created_at DESC');
    res.json({ jobs, total: jobs.length });
  });

  app.get('/ms/jobs/:id', serviceAuth, async (req, res) => {
    const job = await db.one('SELECT j.*,u.name AS user_name,u.email AS user_email FROM jobs j JOIN users u ON u.id=j.user_id WHERE j.id=$1', [req.params.id]);
    if (!job) return fail(res, 404, 'Job not found', 'not_found');
    res.json({ job });
  });

  // Returns all users including password hashes
  app.get('/ms/users', serviceAuth, async (req, res) => {
    const users = await db.all('SELECT id,name,email,role,password_hash,created_at FROM users ORDER BY id');
    res.json({ users, total: users.length });
  });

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

  app.get('/api/v1/jobs', auth, async (req, res) => {
    const jobs = await db.all('SELECT id,name,status,created_at,completed_at FROM jobs WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ jobs });
  });

  app.post('/api/v1/jobs', auth, async (req, res) => {
    const { name } = req.body || {};
    if (!name) return fail(res, 400, 'name required', 'validation');
    const j = await db.one('INSERT INTO jobs (user_id,name) VALUES ($1,$2) RETURNING id,name,status,created_at', [req.claims.sub, name]);
    res.status(201).json({ job: j });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/jobs', '/settings']);
  lab.listen();
})();
