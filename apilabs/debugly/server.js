'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'debugly',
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
    CREATE TABLE IF NOT EXISTS tasks (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      title TEXT NOT NULL,
      description TEXT,
      status TEXT DEFAULT 'open',
      priority TEXT DEFAULT 'medium',
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Nguyen', email: 'alice@debugly.example', password: 'alicedebug99', role: 'admin' },
      { name: 'Bob Okafor', email: 'bob@debugly.example', password: 'bobdebug88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      await db.query("INSERT INTO tasks (user_id,title,status,priority) VALUES ($1,'Deploy to production','open','high'),($1,'Write unit tests','open','medium')", [r.id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('tasks_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  // VULNERABLE: debug endpoints left enabled in production (DEBUG=true env var)
  // /debug/config returns JWT secret and DB credentials — no auth required
  if (process.env.DEBUG === 'true' || process.env.NODE_ENV !== 'production') {
    app.get('/debug/config', (req, res) => {
      res.json({
        environment: process.env.NODE_ENV || 'development',
        debug: true,
        server: {
          port: 3000,
          host: '0.0.0.0',
        },
        auth: {
          jwt_secret: process.env.JWT_SECRET,
          jwt_algorithm: 'HS256',
          token_expiry: '7d',
        },
        database: {
          host: process.env.PGHOST,
          port: process.env.PGPORT || 5432,
          user: process.env.PGUSER,
          password: process.env.PGPASSWORD,
          name: process.env.PGDATABASE,
          pool_size: 10,
        },
        feature_flags: {
          registration_open: true,
          admin_panel: true,
          debug_panel: true,
        },
      });
    });

    app.get('/debug/routes', (req, res) => {
      const routes = app._router.stack
        .filter(r => r.route)
        .map(r => ({ method: Object.keys(r.route.methods)[0].toUpperCase(), path: r.route.path }));
      res.json({ routes });
    });

    app.get('/debug/env', (req, res) => {
      res.json({ env: process.env });
    });

    app.get('/debug/db', async (req, res) => {
      const users = await db.all('SELECT id,name,email,role,password_hash FROM users ORDER BY id');
      res.json({ users });
    });
  }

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

  app.get('/api/v1/tasks', auth, async (req, res) => {
    const tasks = await db.all('SELECT * FROM tasks WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ tasks });
  });

  app.post('/api/v1/tasks', auth, async (req, res) => {
    const { title, description, priority } = req.body || {};
    if (!title) return fail(res, 400, 'title required', 'validation');
    const t = await db.one('INSERT INTO tasks (user_id,title,description,priority) VALUES ($1,$2,$3,$4) RETURNING *',
      [req.claims.sub, title, description || null, priority || 'medium']);
    res.status(201).json({ task: t });
  });

  app.patch('/api/v1/tasks/:id', auth, async (req, res) => {
    const t = await db.one('SELECT * FROM tasks WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!t) return fail(res, 404, 'Task not found', 'not_found');
    const { title, description, status, priority } = req.body || {};
    const updated = await db.one('UPDATE tasks SET title=COALESCE($1,title),description=COALESCE($2,description),status=COALESCE($3,status),priority=COALESCE($4,priority) WHERE id=$5 RETURNING *',
      [title || null, description || null, status || null, priority || null, t.id]);
    res.json({ task: updated });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/tasks', '/settings']);
  lab.listen();
})();
