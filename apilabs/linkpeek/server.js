'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'linkpeek',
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
    CREATE TABLE IF NOT EXISTS bookmarks (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      url TEXT NOT NULL,
      title TEXT,
      description TEXT,
      og_image TEXT,
      status_code INTEGER,
      body_preview TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Park', email: 'alice@linkpeek.example', password: 'alicelink99', role: 'admin' },
      { name: 'Bob Osei', email: 'bob@linkpeek.example', password: 'boblink88', role: 'user' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, u.role]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  // Internal-only endpoint — not behind auth but intended to be unreachable from outside
  app.get('/internal/users', async (req, res) => {
    const users = await db.all('SELECT id,name,email,role,password_hash,created_at FROM users ORDER BY id', []);
    res.json({ users, db_config: { host: process.env.PGHOST, user: process.env.PGUSER, password: process.env.PGPASSWORD, database: process.env.PGDATABASE } });
  });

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

  // VULNERABLE: fetches any URL including internal services and returns body_preview
  app.post('/api/v1/preview', auth, async (req, res) => {
    const { url } = req.body || {};
    if (!url) return fail(res, 400, 'url required', 'validation');
    let title = null, description = null, ogImage = null, statusCode = null, bodyPreview = null;
    try {
      const ctrl = new AbortController();
      setTimeout(() => ctrl.abort(), 8000);
      const r = await fetch(url, {
        headers: { 'User-Agent': 'LinkPeek/1.0 (+https://linkpeek.example/bot)' },
        signal: ctrl.signal,
        redirect: 'follow',
      });
      statusCode = r.status;
      const body = await r.text();
      bodyPreview = body.slice(0, 3000);
      const titleMatch = body.match(/<title[^>]*>([^<]+)<\/title>/i);
      if (titleMatch) title = titleMatch[1].trim();
      const descMatch = body.match(/<meta[^>]+name=["']description["'][^>]+content=["']([^"']+)["']/i)
        || body.match(/<meta[^>]+content=["']([^"']+)["'][^>]+name=["']description["']/i);
      if (descMatch) description = descMatch[1];
      const ogMatch = body.match(/<meta[^>]+property=["']og:image["'][^>]+content=["']([^"']+)["']/i);
      if (ogMatch) ogImage = ogMatch[1];
    } catch (err) {
      return fail(res, 502, 'Failed to fetch URL: ' + (err.message || 'Unknown error'), 'fetch_error');
    }
    const bm = await db.one('INSERT INTO bookmarks (user_id,url,title,description,og_image,status_code,body_preview) VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING *',
      [req.claims.sub, url, title, description, ogImage, statusCode, bodyPreview]);
    res.status(201).json({ bookmark: bm });
  });

  app.get('/api/v1/bookmarks', auth, async (req, res) => {
    const bookmarks = await db.all('SELECT * FROM bookmarks WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ bookmarks });
  });

  app.delete('/api/v1/bookmarks/:id', auth, async (req, res) => {
    const b = await db.one('SELECT * FROM bookmarks WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!b) return fail(res, 404, 'Bookmark not found', 'not_found');
    await db.query('DELETE FROM bookmarks WHERE id=$1', [b.id]);
    res.json({ ok: true });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/bookmarks', '/settings']);
  lab.listen();
})();
