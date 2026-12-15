'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'deploybot',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      role TEXT NOT NULL DEFAULT 'developer',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS repositories (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      description TEXT,
      owner_id BIGINT REFERENCES users(id),
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS pipelines (
      id BIGSERIAL PRIMARY KEY,
      repo_id BIGINT REFERENCES repositories(id),
      owner_id BIGINT REFERENCES users(id),
      branch TEXT NOT NULL DEFAULT 'main',
      status TEXT DEFAULT 'idle',
      environment TEXT DEFAULT 'staging',
      last_commit TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS deployments (
      id BIGSERIAL PRIMARY KEY,
      pipeline_id BIGINT REFERENCES pipelines(id),
      triggered_by BIGINT REFERENCES users(id),
      environment TEXT NOT NULL,
      status TEXT DEFAULT 'pending',
      build_log TEXT,
      deployed_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Platform Admin', email: 'admin@deploybot.example', password: 'Admin#Deploy24', role: 'admin' },
      { name: 'Dev Alice', email: 'alice@deploybot.example', password: 'alicedeploy99', role: 'developer' },
      { name: 'Dev Bob', email: 'bob@deploybot.example', password: 'bobdeploy88', role: 'developer' },
      { name: 'Dev Carol', email: 'carol@deploybot.example', password: 'caroldeploy77', role: 'developer' },
    ];
    const ids = [];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      ids.push(r.id);
    }
    const REPOS = [
      { name: 'atlas-api', desc: 'Core API service (Node.js)', owner: 0 },
      { name: 'atlas-frontend', desc: 'React dashboard', owner: 1 },
      { name: 'atlas-payments', desc: 'Payment processing service (Stripe)', owner: 0 },
      { name: 'atlas-mailer', desc: 'Transactional email service', owner: 2 },
    ];
    const repoIds = [];
    for (const r of REPOS) {
      const rr = await db.one('INSERT INTO repositories (name,description,owner_id) VALUES ($1,$2,$3) RETURNING id', [r.name, r.desc, ids[r.owner]]);
      repoIds.push(rr.id);
    }
    const PIPELINES = [
      { repo: 0, owner: 1, branch: 'main', status: 'idle', env: 'staging', commit: 'a1b2c3d' },
      { repo: 0, owner: 0, branch: 'main', status: 'success', env: 'production', commit: 'a1b2c3d' },
      { repo: 1, owner: 1, branch: 'feature/new-ui', status: 'idle', env: 'staging', commit: 'e4f5g6h' },
      { repo: 2, owner: 0, branch: 'main', status: 'success', env: 'production', commit: 'x9y8z7w' },
      { repo: 3, owner: 2, branch: 'main', status: 'idle', env: 'staging', commit: 'p1q2r3s' },
    ];
    const pipeIds = [];
    for (const p of PIPELINES) {
      const pp = await db.one('INSERT INTO pipelines (repo_id,owner_id,branch,status,environment,last_commit) VALUES ($1,$2,$3,$4,$5,$6) RETURNING id', [repoIds[p.repo], ids[p.owner], p.branch, p.status, p.env, p.commit]);
      pipeIds.push(pp.id);
    }
    await db.query('INSERT INTO deployments (pipeline_id,triggered_by,environment,status,build_log) VALUES ($1,$2,$3,$4,$5)', [pipeIds[1], ids[0], 'production', 'success', 'Build 1.4.2: 143 tests passed. Deployed to prod. Health check OK.']);
    await db.query('INSERT INTO deployments (pipeline_id,triggered_by,environment,status,build_log) VALUES ($1,$2,$3,$4,$5)', [pipeIds[3], ids[0], 'production', 'success', 'Build 2.1.0: Stripe webhook handler updated. All smoke tests passed.']);
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('pipelines_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id,name,email,role,created_at', [name, email, hash, 'developer']);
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

  app.get('/api/v1/pipelines', auth, async (req, res) => {
    const isAdmin = req.claims.role === 'admin';
    const pipelines = isAdmin
      ? await db.all('SELECT p.*,r.name AS repo_name,u.name AS owner_name FROM pipelines p LEFT JOIN repositories r ON r.id=p.repo_id LEFT JOIN users u ON u.id=p.owner_id ORDER BY p.id', [])
      : await db.all('SELECT p.*,r.name AS repo_name,u.name AS owner_name FROM pipelines p LEFT JOIN repositories r ON r.id=p.repo_id LEFT JOIN users u ON u.id=p.owner_id WHERE p.owner_id=$1 ORDER BY p.id', [req.claims.sub]);
    res.json({ pipelines });
  });

  app.get('/api/v1/pipelines/:id', auth, async (req, res) => {
    const pipeline = await db.one('SELECT p.*,r.name AS repo_name FROM pipelines p LEFT JOIN repositories r ON r.id=p.repo_id WHERE p.id=$1', [req.params.id]);
    if (!pipeline) return fail(res, 404, 'Pipeline not found', 'not_found');
    if (req.claims.role !== 'admin' && pipeline.owner_id !== req.claims.sub) return fail(res, 403, 'Access denied', 'forbidden');
    const deployments = await db.all('SELECT d.*,u.name AS triggered_by_name FROM deployments d LEFT JOIN users u ON u.id=d.triggered_by WHERE d.pipeline_id=$1 ORDER BY d.deployed_at DESC LIMIT 10', [pipeline.id]);
    res.json({ pipeline, deployments });
  });

  app.post('/api/v1/pipelines/:id/trigger', auth, async (req, res) => {
    const pipeline = await db.one('SELECT * FROM pipelines WHERE id=$1', [req.params.id]);
    if (!pipeline) return fail(res, 404, 'Pipeline not found', 'not_found');
    if (req.claims.role !== 'admin' && pipeline.owner_id !== req.claims.sub) return fail(res, 403, 'You do not own this pipeline', 'forbidden');
    await db.query("UPDATE pipelines SET status='running' WHERE id=$1", [pipeline.id]);
    const dep = await db.one('INSERT INTO deployments (pipeline_id,triggered_by,environment,status,build_log) VALUES ($1,$2,$3,$4,$5) RETURNING *', [pipeline.id, req.claims.sub, pipeline.environment, 'pending', 'Build queued...']);
    setTimeout(async () => {
      await db.query("UPDATE pipelines SET status='success' WHERE id=$1", [pipeline.id]);
      await db.query("UPDATE deployments SET status='success',build_log='Build complete. Tests passed.' WHERE id=$1", [dep.id]);
    }, 2000);
    res.json({ ok: true, deployment_id: dep.id, environment: pipeline.environment });
  });

  // VULNERABLE: checks JWT (auth) but NOT ownership or adminOnly — any user can promote any pipeline
  app.post('/api/v1/pipelines/:id/promote', auth, async (req, res) => {
    const pipeline = await db.one('SELECT p.*,r.name AS repo_name FROM pipelines p LEFT JOIN repositories r ON r.id=p.repo_id WHERE p.id=$1', [req.params.id]);
    if (!pipeline) return fail(res, 404, 'Pipeline not found', 'not_found');
    if (pipeline.environment === 'production') return fail(res, 409, 'Pipeline is already in production', 'conflict');
    await db.query("UPDATE pipelines SET environment='production',status='running' WHERE id=$1", [pipeline.id]);
    const dep = await db.one('INSERT INTO deployments (pipeline_id,triggered_by,environment,status,build_log) VALUES ($1,$2,$3,$4,$5) RETURNING *', [pipeline.id, req.claims.sub, 'production', 'pending', 'Promoting to production...']);
    setTimeout(async () => {
      await db.query("UPDATE pipelines SET status='success' WHERE id=$1", [pipeline.id]);
      await db.query("UPDATE deployments SET status='success',build_log='Promoted to production. Health checks passed.' WHERE id=$1", [dep.id]);
    }, 2000);
    res.json({ ok: true, deployment_id: dep.id, environment: 'production', repo: pipeline.repo_name, warning: 'Pipeline promoted to production.' });
  });

  app.get('/api/v1/admin/deployments', auth, adminOnly, async (req, res) => {
    const deployments = await db.all('SELECT d.*,p.branch,p.environment,r.name AS repo_name,u.name AS triggered_by_name FROM deployments d LEFT JOIN pipelines p ON p.id=d.pipeline_id LEFT JOIN repositories r ON r.id=p.repo_id LEFT JOIN users u ON u.id=d.triggered_by ORDER BY d.deployed_at DESC LIMIT 50', []);
    res.json({ deployments });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/pipelines', '/settings']);
  lab.listen();
})();
