'use strict';
// ============================================================
// Codeforge - code hosting / git platform (Mass Assignment, Medium)
//
// Repos belong to the "acme-platform" workspace. Every member can SEE the repo
// list (including private repo names) and has write access to edit a repo's
// settings - but the FILES of a private repo are only returned to its owner.
//
// The "repo settings" form only sends {name, description, default_branch}, yet
// PATCH /api/v1/repos/{id} builds the update straight from the JSON body
// ("autobinding"). owner_id is a column too, so a member can reassign any repo
// to themselves and then read its private files.
//
//   GET   /api/v1/workspace/repos          -> every repo's metadata (find the id)
//   GET   /api/v1/repos/{id}               -> metadata, but files are owner-only
//   PATCH /api/v1/repos/{id} {"owner_id": me} -> you are now the owner
//   GET   /api/v1/repos/{id}               -> files + their (fake) secrets
//
// This is the 2012 GitHub mass-assignment bug: a write you are allowed to make
// carries a field (owner_id) that silently escalates it to a takeover.
//
// Every new member gets their own copy of the acme-platform workspace repos, so
// one student taking a repo over never spoils the lab for the others.
// All secrets in the seeded files are obviously-fake placeholders.
//
// Fix: build the settings update from an allow-list (name, description,
// default_branch). owner_id only changes through an explicit transfer flow that
// checks the current owner.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const WORKSPACE = 'acme-platform';
// The acme-platform workspace repos (owned by the workspace bot account).
const WORKSPACE_REPOS = [
  {
    name: 'docs', description: 'Public developer documentation for the acme-platform APIs.', visibility: 'public', stars: 128,
    files: [
      ['README.md', '# acme-platform docs\n\nPublic documentation. Start at /guides/quickstart.\n'],
      ['guides/quickstart.md', '# Quickstart\n\n1. Create an API client.\n2. Get a sandbox token.\n3. Call the API.\n'],
    ],
  },
  {
    name: 'payments-service', description: 'Internal payments microservice. Do not share outside the team.', visibility: 'private', stars: 0,
    files: [
      ['README.md', '# payments-service\n\nInternal service. Config lives in `.env`. Deploy notes in `DEPLOY.md`.\n'],
      ['.env', [
        '# PLACEHOLDER / FAKE values for a training lab - not real credentials',
        'DATABASE_URL=postgres://demo_user:demo_pass@db.example.internal:5432/payments',
        'STRIPE_SECRET_KEY=sk_test_EXAMPLE0000000000000000',
        'JWT_SIGNING_KEY=example-signing-key-do-not-use-0000',
        'INTERNAL_WEBHOOK_TOKEN=whk_example_111122223333',
      ].join('\n') + '\n'],
      ['DEPLOY.md', '# Deploy\n\nCI deploys `main` to the sandbox cluster `cluster-a.example.internal`.\nRotate the `.env` secrets every 90 days (placeholder values here).\n'],
    ],
  },
  {
    name: 'infra-terraform', description: 'Terraform for the sandbox environment.', visibility: 'private', stars: 0,
    files: [
      ['README.md', '# infra-terraform\n\nSandbox infrastructure as code (placeholder).\n'],
      ['main.tf', '# placeholder terraform\nprovider "example" {\n  region = "example-west-1"\n}\n'],
    ],
  },
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    handle VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS repos (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL,
    name VARCHAR(120) NOT NULL,
    description VARCHAR(255) DEFAULT '',
    visibility VARCHAR(20) NOT NULL DEFAULT 'private',
    default_branch VARCHAR(60) NOT NULL DEFAULT 'main',
    stars INT NOT NULL DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS repo_files (
    id SERIAL PRIMARY KEY,
    repo_id INT NOT NULL REFERENCES repos(id) ON DELETE CASCADE,
    path VARCHAR(160) NOT NULL,
    content TEXT NOT NULL
  )`);
  // Which workspace repos a member can see (their own copy of acme-platform).
  await db.query(`CREATE TABLE IF NOT EXISTS workspace_members (
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    repo_id INT NOT NULL REFERENCES repos(id) ON DELETE CASCADE,
    PRIMARY KEY (user_id, repo_id)
  )`);
  if (await db.val('SELECT COUNT(*) FROM users') > 0) return;
  // Workspace owner bot account (id 1). Members sign up as id >= 2.
  await db.query('INSERT INTO users (name, handle, email, password_hash) VALUES ($1,$1,$2,$3)',
    [WORKSPACE, 'bot@acme.example', bcrypt.hashSync(`Not-A-Login-${crypto.randomBytes(8).toString('hex')}`, 10)]);
}

(async () => {
  const lab = await createLab({
    database: 'codeforge',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);
  const BOT_ID = await db.val('SELECT id FROM users WHERE handle = $1', [WORKSPACE]);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const userView = (u) => ({ id: u.id, name: u.name, handle: u.handle, email: u.email });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: userView(u) });

  async function repoMeta(r) {
    const handle = (await db.val('SELECT handle FROM users WHERE id = $1', [r.owner_id])) || 'unknown';
    return {
      id: r.id, name: r.name, full_name: `${handle}/${r.name}`, owner_id: r.owner_id, description: r.description,
      visibility: r.visibility, default_branch: r.default_branch, stars: r.stars,
    };
  }
  // A repo is reachable if you own it or it is in your workspace.
  const findRepo = (id, uid) => db.one(
    `SELECT r.* FROM repos r WHERE r.id = $1 AND (r.owner_id = $2 OR EXISTS (SELECT 1 FROM workspace_members w WHERE w.repo_id = r.id AND w.user_id = $2))`,
    [id, uid]);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const slug = name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40) || 'dev';
    const handle = `${slug}-${crypto.randomBytes(2).toString('hex').slice(0, 3)}`;
    const u = await db.tx(async (c) => {
      const user = (await c.query('INSERT INTO users (name, handle, email, password_hash) VALUES ($1,$2,$3,$4) RETURNING *',
        [name.slice(0, 100), handle, email, bcrypt.hashSync(password, 10)])).rows[0];
      // Give the new member a starter repo of their own...
      await c.query('INSERT INTO repos (owner_id, name, description, visibility) VALUES ($1,$2,$3,$4)',
        [user.id, 'hello-world', 'My first Codeforge repository.', 'private']);
      // ...and add them to the acme-platform workspace.
      for (const t of WORKSPACE_REPOS) {
        const rid = (await c.query('INSERT INTO repos (owner_id, name, description, visibility, stars) VALUES ($1,$2,$3,$4,$5) RETURNING id',
          [BOT_ID, t.name, t.description, t.visibility, t.stars])).rows[0].id;
        for (const [p, content] of t.files) await c.query('INSERT INTO repo_files (repo_id, path, content) VALUES ($1,$2,$3)', [rid, p, content]);
        await c.query('INSERT INTO workspace_members (user_id, repo_id) VALUES ($1,$2)', [user.id, rid]);
      }
      return user;
    });
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/user', auth, (req, res) => res.json({ user: userView(req.user) }));

  // My repos
  app.get('/api/v1/repos', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM repos WHERE owner_id = $1 ORDER BY id', [req.user.id]);
    res.json({ repos: await Promise.all(rows.map(repoMeta)) });
  });

  // Workspace repo list: every member sees the metadata of every repo (public + private).
  app.get('/api/v1/workspace/repos', auth, async (req, res) => {
    const rows = await db.all('SELECT r.* FROM repos r JOIN workspace_members w ON w.repo_id = r.id WHERE w.user_id = $1 ORDER BY r.id', [req.user.id]);
    res.json({ workspace: WORKSPACE, repos: await Promise.all(rows.map(repoMeta)) });
  });

  app.get('/api/v1/repos/:id', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    const r = Number.isInteger(id) ? await findRepo(id, req.user.id) : null;
    if (!r) return fail(res, 404, 'Repository not found.', 'not_found');
    const meta = await repoMeta(r);
    const isOwner = r.owner_id === req.user.id;
    // Files are returned for a public repo, or to the repo's owner. A private
    // repo you don't own shows metadata only.
    if (r.visibility === 'public' || isOwner) {
      meta.files = await db.all('SELECT path, content FROM repo_files WHERE repo_id = $1 ORDER BY path', [r.id]);
    } else {
      meta.files = null;
      meta.files_locked = 'This repository is private. Only its owner can view the files.';
    }
    meta.can_admin = isOwner;
    res.json({ repo: meta });
  });

  // Any workspace member has write access and can edit a repo's settings.
  // ⚠ VULNERABLE (mass assignment): the body is bound straight onto the repo,
  //    and owner_id is a column - so a member can set owner_id and take the repo.
  //    A correct update would allow only name / description / default_branch.
  async function updateRepo(req, res) {
    const id = Number.parseInt(req.params.id, 10);
    const r = Number.isInteger(id) ? await findRepo(id, req.user.id) : null;
    if (!r) return fail(res, 404, 'Repository not found.', 'not_found');
    const input = req.body && typeof req.body === 'object' ? req.body : {};
    const cols = await db.columns('repos');
    const skip = ['id', 'created_at', 'stars'];
    const sets = [];
    const vals = [];
    for (const [k, v] of Object.entries(input)) {
      if (skip.includes(k) || !cols.includes(k) || v === null || typeof v === 'object') continue;
      vals.push(v);
      sets.push(`"${k}" = $${vals.length}`);
    }
    if (sets.length) {
      vals.push(r.id);
      try {
        await db.query(`UPDATE repos SET ${sets.join(', ')} WHERE id = $${vals.length}`, vals);
      } catch (e) {
        return fail(res, 422, 'One of the fields has an invalid value.');
      }
    }
    res.json({ repo: await repoMeta(await db.one('SELECT * FROM repos WHERE id = $1', [r.id])) });
  }
  app.patch('/api/v1/repos/:id', auth, updateRepo);
  app.put('/api/v1/repos/:id', auth, updateRepo);
  app.all('/api/v1/repos/:id', (req, res) => fail(res, 405, 'Method not allowed.'));

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/dashboard', '/explore', '/repo']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
