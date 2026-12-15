'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'patchwork',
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
    CREATE TABLE IF NOT EXISTS projects (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      description TEXT,
      owner_id BIGINT REFERENCES users(id),
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS issues (
      id BIGSERIAL PRIMARY KEY,
      project_id BIGINT REFERENCES projects(id),
      title TEXT NOT NULL,
      body TEXT,
      status TEXT DEFAULT 'open',
      priority TEXT DEFAULT 'medium',
      reporter_id BIGINT REFERENCES users(id),
      assignee_id BIGINT REFERENCES users(id),
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS comments (
      id BIGSERIAL PRIMARY KEY,
      issue_id BIGINT REFERENCES issues(id),
      author_id BIGINT REFERENCES users(id),
      body TEXT NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Project Admin', email: 'admin@patchwork.example', password: 'Admin#Patch24', role: 'admin' },
      { name: 'Dev Alice', email: 'alice@patchwork.example', password: 'alicepatch99', role: 'user' },
      { name: 'Dev Bob', email: 'bob@patchwork.example', password: 'bobpatch88', role: 'user' },
      { name: 'QA Charlie', email: 'charlie@patchwork.example', password: 'charliepatch77', role: 'user' },
    ];
    const ids = [];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', [u.name, u.email, hash, u.role]);
      ids.push(r.id);
    }
    const p1 = await db.one("INSERT INTO projects (name,description,owner_id) VALUES ('Atlas Backend','Core API service and infrastructure',1) RETURNING id");
    const p2 = await db.one("INSERT INTO projects (name,description,owner_id) VALUES ('Atlas Frontend','React dashboard and UI components',2) RETURNING id");
    const ISSUES = [
      { proj: p1.id, title: 'SQL injection in search endpoint', body: 'The /api/search endpoint passes user input directly to the query.', status: 'open', priority: 'critical', reporter: ids[1], assignee: ids[0] },
      { proj: p1.id, title: 'JWT secret rotation needed', body: 'The signing secret has not been rotated in 18 months.', status: 'open', priority: 'high', reporter: ids[0], assignee: ids[0] },
      { proj: p1.id, title: 'Rate limiting missing on /auth/login', body: 'No rate limit allows brute-force attacks.', status: 'in_progress', priority: 'high', reporter: ids[2], assignee: ids[1] },
      { proj: p2.id, title: 'XSS in user profile bio field', body: 'Bio field renders unsanitised HTML.', status: 'open', priority: 'medium', reporter: ids[3], assignee: ids[2] },
      { proj: p2.id, title: 'Dark mode contrast fails WCAG AA', body: 'Several text colours fail minimum contrast ratio.', status: 'open', priority: 'low', reporter: ids[3], assignee: null },
    ];
    for (const i of ISSUES) {
      await db.query('INSERT INTO issues (project_id,title,body,status,priority,reporter_id,assignee_id) VALUES ($1,$2,$3,$4,$5,$6,$7)', [i.proj, i.title, i.body, i.status, i.priority, i.reporter, i.assignee || null]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('issues_id_seq', 1000, false)");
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

  app.get('/api/v1/projects', auth, async (req, res) => {
    const projects = await db.all('SELECT p.*,u.name AS owner_name FROM projects p LEFT JOIN users u ON u.id=p.owner_id ORDER BY p.id', []);
    res.json({ projects });
  });

  app.get('/api/v1/issues', auth, async (req, res) => {
    const projectId = req.query.project_id;
    let q = 'SELECT i.*,u.name AS reporter_name FROM issues i LEFT JOIN users u ON u.id=i.reporter_id';
    const params = [];
    if (projectId) { params.push(projectId); q += ' WHERE i.project_id=$1'; }
    const issues = await db.all(q + ' ORDER BY i.created_at DESC', params);
    res.json({ issues });
  });

  // VULNERABLE: HTTP method override — GET /api/v1/issues/:id with X-HTTP-Method-Override: DELETE
  // routes to the same handler; that handler only checks auth, not adminOnly
  app.get('/api/v1/issues/:id', auth, async (req, res, next) => {
    const override = req.headers['x-http-method-override'] || req.headers['x-method-override'];
    if (override && override.toUpperCase() === 'DELETE') {
      return deleteIssue(req, res);
    }
    const issue = await db.one('SELECT i.*,u.name AS reporter_name FROM issues i LEFT JOIN users u ON u.id=i.reporter_id WHERE i.id=$1', [req.params.id]);
    if (!issue) return fail(res, 404, 'Issue not found', 'not_found');
    const comments = await db.all('SELECT c.*,u.name AS author_name FROM comments c LEFT JOIN users u ON u.id=c.author_id WHERE c.issue_id=$1 ORDER BY c.created_at', [issue.id]);
    res.json({ issue, comments });
  });

  // Real DELETE — requires admin, BUT the override route above bypasses this check
  app.delete('/api/v1/issues/:id', auth, adminOnly, async (req, res) => {
    return deleteIssue(req, res);
  });

  async function deleteIssue(req, res) {
    const issue = await db.one('SELECT * FROM issues WHERE id=$1', [req.params.id]);
    if (!issue) return fail(res, 404, 'Issue not found', 'not_found');
    await db.query('DELETE FROM comments WHERE issue_id=$1', [issue.id]);
    await db.query('DELETE FROM issues WHERE id=$1', [issue.id]);
    res.json({ ok: true, deleted_issue: issue.title });
  }

  app.post('/api/v1/issues', auth, async (req, res) => {
    const { project_id, title, body, priority } = req.body || {};
    if (!project_id || !title) return fail(res, 400, 'project_id and title required', 'validation');
    const issue = await db.one('INSERT INTO issues (project_id,title,body,priority,reporter_id) VALUES ($1,$2,$3,$4,$5) RETURNING *', [project_id, title, body || null, priority || 'medium', req.claims.sub]);
    res.status(201).json({ issue });
  });

  app.patch('/api/v1/issues/:id', auth, async (req, res) => {
    const issue = await db.one('SELECT * FROM issues WHERE id=$1', [req.params.id]);
    if (!issue) return fail(res, 404, 'Issue not found', 'not_found');
    const { status, priority, assignee_id } = req.body || {};
    const updated = await db.one('UPDATE issues SET status=COALESCE($1,status),priority=COALESCE($2,priority),assignee_id=COALESCE($3,assignee_id) WHERE id=$4 RETURNING *', [status || null, priority || null, assignee_id || null, issue.id]);
    res.json({ issue: updated });
  });

  app.post('/api/v1/issues/:id/comments', auth, async (req, res) => {
    const { body } = req.body || {};
    if (!body) return fail(res, 400, 'body required', 'validation');
    const issue = await db.one('SELECT * FROM issues WHERE id=$1', [req.params.id]);
    if (!issue) return fail(res, 404, 'Issue not found', 'not_found');
    const comment = await db.one('INSERT INTO comments (issue_id,author_id,body) VALUES ($1,$2,$3) RETURNING *', [issue.id, req.claims.sub, body]);
    res.status(201).json({ comment });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/issues', '/settings']);
  lab.listen();
})();
