'use strict';
// Resetly - project & task tracker
// (Broken Authentication: predictable password reset token, Easy)
//
// POST /api/v1/auth/forgot generates a reset token that is simply the
// current Unix timestamp in seconds: Math.floor(Date.now() / 1000).
// The response includes "sent_at" (the ISO timestamp of that moment).
//
// An attacker who requests a reset for a target's email can:
//   1. Convert sent_at to a Unix timestamp (Math.floor(new Date(sent_at)/1000))
//   2. Try that value ±2 as the token at POST /api/v1/auth/reset
//   3. Gain access to the target's account and all their private projects
//
// Fix: generate the token with crypto.randomBytes(32).toString('hex') and
// store a one-way hash. Never derive the token from time.

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const SEED_USERS = [
  {
    name: 'Lisa Grant', email: 'lisa.grant@resetly.example',
    projects: [
      {
        name: 'Q1 Pricing Revision', visibility: 'private',
        tasks: [
          { title: 'Draft proposal for 15% SaaS price increase', status: 'in_progress' },
          { title: 'Model churn impact at 3 price points', status: 'done' },
          { title: 'Get sign-off from CFO (Daniel Park — d.park@resetly.example)', status: 'todo' },
        ],
      },
      {
        name: 'Competitor Analysis — Rivio', visibility: 'private',
        tasks: [
          { title: 'Download Rivio pricing page (cached: rivio.io/pricing as of Dec 2026)', status: 'done' },
          { title: 'Compare feature matrix with internal roadmap v2.4', status: 'in_progress' },
          { title: 'Share findings with product team by 2026-12-20', status: 'todo' },
        ],
      },
    ],
  },
  {
    name: 'Dev Kumar', email: 'dev.kumar@resetly.example',
    projects: [
      {
        name: 'API v3 Migration', visibility: 'shared',
        tasks: [
          { title: 'Deprecate /api/v1/users endpoint', status: 'done' },
          { title: 'Write migration guide for partners', status: 'in_progress' },
        ],
      },
    ],
  },
  {
    name: 'Amara Diallo', email: 'amara.diallo@resetly.example',
    projects: [],
  },
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS reset_tokens (
    id SERIAL PRIMARY KEY,
    email VARCHAR(190) NOT NULL,
    token BIGINT NOT NULL,
    used BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at TIMESTAMPTZ NOT NULL DEFAULT now() + interval '15 minutes'
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS projects (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    name VARCHAR(120) NOT NULL,
    visibility VARCHAR(20) NOT NULL DEFAULT 'private',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS tasks (
    id SERIAL PRIMARY KEY,
    project_id INT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
    title VARCHAR(200) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'todo',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') > 10) return;
  for (const u of SEED_USERS) {
    const hash = bcrypt.hashSync(crypto.randomBytes(16).toString('hex'), 10);
    const row = await db.one('INSERT INTO users (name, email, password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
    for (const p of u.projects) {
      const proj = await db.one('INSERT INTO projects (owner_id, name, visibility) VALUES ($1,$2,$3) RETURNING id', [row.id, p.name, p.visibility]);
      for (const t of p.tasks) {
        await db.query('INSERT INTO tasks (project_id, title, status) VALUES ($1,$2,$3)', [proj.id, t.title, t.status]);
      }
    }
  }
  await db.query("SELECT setval('users_id_seq', 1000 + floor(random() * 100)::int)");
}

(async () => {
  const lab = await createLab({
    database: 'resetly',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }

  const meView = (u) => ({ id: u.id, name: u.name, email: u.email });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });
  const projectView = (p, tasks) => ({ id: p.id, name: p.name, visibility: p.visibility, created_at: p.created_at, tasks: tasks || undefined });
  const taskView = (t) => ({ id: t.id, project_id: t.project_id, title: t.title, status: t.status, created_at: t.created_at });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name.slice(0, 100), email, bcrypt.hashSync(password, 10)]);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  // ⚠ VULNERABLE: token = Unix timestamp in seconds. Predictable from sent_at.
  app.post('/api/v1/auth/forgot', async (req, res) => {
    const email = String((req.body || {}).email || '').trim().toLowerCase();
    if (!email) return fail(res, 422, 'Email is required.');
    // Always succeed even if email doesn't exist (don't leak account existence).
    const u = await db.one('SELECT id FROM users WHERE email = $1', [email]);
    const sent_at = new Date();
    if (u) {
      const token = Math.floor(sent_at.getTime() / 1000);
      await db.query('DELETE FROM reset_tokens WHERE email = $1', [email]);
      await db.query('INSERT INTO reset_tokens (email, token) VALUES ($1,$2)', [email, token]);
    }
    res.json({ ok: true, sent_at: sent_at.toISOString() });
  });

  app.post('/api/v1/auth/reset', async (req, res) => {
    const b = req.body || {};
    const email = String(b.email || '').trim().toLowerCase();
    const tokenVal = Number(b.token);
    const newPassword = String(b.new_password || b.password || '');
    if (!email || !tokenVal) return fail(res, 422, 'email and token are required.');
    if (newPassword.length < 8) return fail(res, 422, 'New password must be at least 8 characters.');
    const record = await db.one('SELECT * FROM reset_tokens WHERE email=$1 AND token=$2 AND used=false AND expires_at > now()', [email, tokenVal]);
    if (!record) return fail(res, 400, 'Invalid or expired reset token.', 'invalid_request');
    const u = await db.one('SELECT * FROM users WHERE email = $1', [email]);
    if (!u) return fail(res, 404, 'User not found.', 'not_found');
    await db.tx(async (c) => {
      await c.query('UPDATE users SET password_hash=$1 WHERE id=$2', [bcrypt.hashSync(newPassword, 10), u.id]);
      await c.query('UPDATE reset_tokens SET used=true WHERE id=$1', [record.id]);
    });
    res.json({ ok: true });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));

  // All registered users (name + email visible — needed to discover targets).
  app.get('/api/v1/members', auth, async (req, res) => {
    const rows = await db.all('SELECT id, name, email, created_at FROM users ORDER BY id');
    res.json({ members: rows });
  });

  app.get('/api/v1/projects', auth, async (req, res) => {
    // Logged-in user sees own projects; also sees other users' 'shared' projects.
    const rows = await db.all(
      "SELECT * FROM projects WHERE owner_id=$1 OR visibility='shared' ORDER BY created_at DESC", [req.user.id]);
    res.json({ projects: rows.map((p) => projectView(p)) });
  });
  app.get('/api/v1/projects/:id', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const p = id && await db.one("SELECT * FROM projects WHERE id=$1 AND (owner_id=$2 OR visibility='shared')", [id, req.user.id]);
    if (!p) return fail(res, 404, 'Project not found.', 'not_found');
    const tasks = await db.all('SELECT * FROM tasks WHERE project_id=$1 ORDER BY created_at', [p.id]);
    res.json({ project: projectView(p, tasks.map(taskView)) });
  });
  app.post('/api/v1/projects', auth, async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    if (!name) return fail(res, 422, 'Project name is required.');
    const vis = ['private', 'shared'].includes(b.visibility) ? b.visibility : 'private';
    const p = await db.one('INSERT INTO projects (owner_id, name, visibility) VALUES ($1,$2,$3) RETURNING *', [req.user.id, name.slice(0, 120), vis]);
    res.status(201).json({ project: projectView(p) });
  });
  app.post('/api/v1/projects/:id/tasks', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : null;
    const p = id && await db.one('SELECT * FROM projects WHERE id=$1 AND owner_id=$2', [id, req.user.id]);
    if (!p) return fail(res, 404, 'Project not found.', 'not_found');
    const title = String((req.body || {}).title || '').trim();
    if (!title) return fail(res, 422, 'Task title is required.');
    const t = await db.one('INSERT INTO tasks (project_id, title) VALUES ($1,$2) RETURNING *', [p.id, title.slice(0, 200)]);
    res.status(201).json({ task: taskView(t) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/login', '/signup', '/forgot', '/reset', '/projects', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
