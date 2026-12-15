'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Naive blocklist: checks the raw URL string with simple regex patterns.
// VULNERABLE: does not normalize the URL before checking, so decimal IP notation
// (e.g. 2130706433 for 127.0.0.1) bypasses all patterns.
const BLOCKED_PATTERNS = [
  /[/:@]localhost([:\/]|$)/i,
  /[/:@]::1([:\/]|$)/,
  /[/:@]0\.0\.0\.0([:\/]|$)/,
  /[/:@]127\./,
  /[/:@]10\./,
  /[/:@]172\.(1[6-9]|2\d|3[01])\./,
  /[/:@]192\.168\./,
  /[/:@]169\.254\./,
];

function validateUrl(urlStr) {
  let u;
  try { u = new URL(urlStr); } catch { return 'Invalid URL format'; }
  if (!['http:', 'https:'].includes(u.protocol)) return 'Only http and https URLs are allowed';
  // Check the raw URL string — NOT the normalized hostname — so numeric encodings pass through
  for (const pat of BLOCKED_PATTERNS) {
    if (pat.test(urlStr)) return 'Private, loopback and link-local addresses are blocked';
  }
  return null;
}

(async () => {
  const lab = await createLab({
    database: 'renderx',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      plan TEXT DEFAULT 'free',
      renders_this_month INTEGER DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS renders (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      url TEXT NOT NULL,
      final_url TEXT,
      status_code INTEGER,
      content_type TEXT,
      body TEXT,
      error TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Strand', email: 'alice@renderx.example', password: 'alicerx99', plan: 'pro' },
      { name: 'Bob Huang', email: 'bob@renderx.example', password: 'bobrx88', plan: 'free' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash,plan) VALUES ($1,$2,$3,$4)', [u.name, u.email, hash, u.plan]);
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

  // Internal-only endpoint simulating cloud instance metadata / internal config
  // Not behind auth — intended to be unreachable from outside the container
  app.get('/internal/config', (req, res) => {
    res.json({
      instance_id: 'i-0a1b2c3d4e5f67890',
      region: 'us-east-1',
      iam_role: 'renderx-prod-role',
      environment: process.env.NODE_ENV || 'production',
      db: {
        host: process.env.PGHOST,
        user: process.env.PGUSER,
        password: process.env.PGPASSWORD,
        database: process.env.PGDATABASE,
      },
      aws_credentials: {
        AccessKeyId: 'AKIAIOSFODNN7EXAMPLE',
        SecretAccessKey: 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY',
        SessionToken: 'AQoXnyc4lcK4w9d9Kx//////////wEaoAK2+mElAREWEWerXYZ...',
        Expiration: new Date(Date.now() + 3600000).toISOString(),
      },
    });
  });

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,plan,renders_this_month,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, plan: u.plan, renders_this_month: u.renders_this_month } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,plan,renders_this_month,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: u });
  });

  // VULNERABLE: validates initial URL but does NOT re-validate after redirects
  // Bypass: use decimal IP notation (e.g. 2130706433 = 127.0.0.1) which passes the string-based blocklist
  app.post('/api/v1/render', auth, async (req, res) => {
    const { url } = req.body || {};
    if (!url) return fail(res, 400, 'url required', 'validation');

    const validationError = validateUrl(url);
    if (validationError) return fail(res, 422, validationError, 'blocked_url');

    let finalUrl = url, statusCode = null, contentType = null, body = null, error = null;
    try {
      const ctrl = new AbortController();
      setTimeout(() => ctrl.abort(), 8000);
      // redirect:'follow' re-fetches without re-running validateUrl — SSRF bypass via redirect
      const r = await fetch(url, {
        headers: { 'User-Agent': 'RenderX-Bot/1.0' },
        signal: ctrl.signal,
        redirect: 'follow',
      });
      finalUrl = r.url;
      statusCode = r.status;
      contentType = r.headers.get('content-type') || 'text/plain';
      body = await r.text();
    } catch (err) {
      error = err.message;
    }

    await db.query('UPDATE users SET renders_this_month=renders_this_month+1 WHERE id=$1', [req.claims.sub]);
    const render = await db.one('INSERT INTO renders (user_id,url,final_url,status_code,content_type,body,error) VALUES ($1,$2,$3,$4,$5,$6,$7) RETURNING id,created_at',
      [req.claims.sub, url, finalUrl, statusCode, contentType, body ? body.slice(0, 10000) : null, error]);

    if (error) return fail(res, 502, 'Render failed: ' + error, 'render_error');
    res.json({ render_id: render.id, url, final_url: finalUrl, status_code: statusCode, content_type: contentType, body: body ? body.slice(0, 10000) : null });
  });

  app.get('/api/v1/renders', auth, async (req, res) => {
    const renders = await db.all('SELECT id,url,final_url,status_code,content_type,error,created_at FROM renders WHERE user_id=$1 ORDER BY created_at DESC LIMIT 50', [req.claims.sub]);
    res.json({ renders });
  });

  app.get('/api/v1/renders/:id', auth, async (req, res) => {
    const render = await db.one('SELECT * FROM renders WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!render) return fail(res, 404, 'Render not found', 'not_found');
    res.json({ render });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/renders', '/settings']);
  lab.listen();
})();
