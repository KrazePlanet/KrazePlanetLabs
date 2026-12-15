'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'proxify',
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
    CREATE TABLE IF NOT EXISTS short_links (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      slug TEXT UNIQUE NOT NULL,
      original_url TEXT NOT NULL,
      label TEXT,
      click_count INTEGER DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS link_clicks (
      id BIGSERIAL PRIMARY KEY,
      link_id BIGINT REFERENCES short_links(id),
      clicked_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEED_USERS = [
      { name: 'Charlie Moss', email: 'charlie.moss@proxify.example', password: 'sunshine2024' },
      { name: 'Dana Yuen', email: 'dana.yuen@proxify.example', password: 'letmein99' },
      { name: 'Eve Torres', email: 'eve.torres@proxify.example', password: 'Pr0xify!2024' },
    ];
    const ids = [];
    for (const u of SEED_USERS) {
      const hash = await bcrypt.hash(u.password, 10);
      const row = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      ids.push(row.id);
    }
    const SEED_LINKS = [
      { user: 0, slug: 'q3report', url: 'https://docs.internal.proxify.example/reports/q3-2024-financial', label: 'Q3 Report', clicks: 42 },
      { user: 1, slug: 'teamdeck', url: 'https://app.proxify.example/deck-2024-rebrand', label: 'Rebrand deck', clicks: 17 },
      { user: 0, slug: 'onboarding', url: 'https://wiki.internal.proxify.example/onboarding/new-hire', label: 'Onboarding doc', clicks: 88 },
    ];
    for (const l of SEED_LINKS) {
      await db.query('INSERT INTO short_links (user_id,slug,original_url,label,click_count) VALUES ($1,$2,$3,$4,$5)',
        [ids[l.user], l.slug, l.url, l.label, l.clicks]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('short_links_id_seq', 1000, false)");
  }

  const rlStore = new Map();

  // VULNERABLE: reads IP from X-Forwarded-For without validation
  function clientIP(req) {
    return (req.headers['x-forwarded-for'] || '').split(',')[0].trim() || req.socket.remoteAddress || '127.0.0.1';
  }

  function rateLimit(max, windowMs) {
    return function (req, res, next) {
      const ip = clientIP(req);
      const now = Date.now();
      let e = rlStore.get(ip) || { count: 0, reset: now + windowMs };
      if (now > e.reset) e = { count: 0, reset: now + windowMs };
      e.count++;
      rlStore.set(ip, e);
      res.set('X-RateLimit-Limit', max);
      res.set('X-RateLimit-Remaining', Math.max(0, max - e.count));
      res.set('X-RateLimit-Reset', Math.ceil(e.reset / 1000));
      if (e.count > max) return fail(res, 429, 'Too many requests. Limit: ' + max + ' per minute per IP.', 'rate_limited');
      next();
    };
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  // VULNERABLE: rate limit uses X-Forwarded-For header without validation
  app.post('/api/v1/auth/login', rateLimit(5, 60000), async (req, res) => {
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

  // Public endpoint that exposes owner emails
  app.get('/api/v1/links', async (req, res) => {
    const links = await db.all(`
      SELECT l.*, u.name AS owner_name, u.email AS owner_email
      FROM short_links l LEFT JOIN users u ON u.id=l.user_id
      ORDER BY l.click_count DESC`, []);
    res.json({ links });
  });

  app.post('/api/v1/links', auth, async (req, res) => {
    const { original_url, label } = req.body || {};
    if (!original_url) return fail(res, 400, 'original_url required', 'validation');
    const slug = Math.random().toString(36).slice(2, 8);
    const link = await db.one('INSERT INTO short_links (user_id,slug,original_url,label) VALUES ($1,$2,$3,$4) RETURNING *',
      [req.claims.sub, slug, original_url, label || null]);
    res.status(201).json({ link });
  });

  app.get('/api/v1/links/:id/analytics', rateLimit(10, 60000), auth, async (req, res) => {
    const link = await db.one('SELECT * FROM short_links WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!link) return fail(res, 404, 'Link not found', 'not_found');
    const clicks = await db.all('SELECT * FROM link_clicks WHERE link_id=$1 ORDER BY clicked_at DESC LIMIT 50', [link.id]);
    res.json({ link, clicks });
  });

  app.delete('/api/v1/links/:id', auth, async (req, res) => {
    const link = await db.one('SELECT * FROM short_links WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!link) return fail(res, 404, 'Link not found', 'not_found');
    await db.query('DELETE FROM short_links WHERE id=$1', [link.id]);
    res.json({ ok: true });
  });

  app.get('/r/:slug', rateLimit(30, 60000), async (req, res) => {
    const link = await db.one('SELECT * FROM short_links WHERE slug=$1', [req.params.slug]);
    if (!link) return fail(res, 404, 'Short link not found', 'not_found');
    await db.query('UPDATE short_links SET click_count=click_count+1 WHERE id=$1', [link.id]);
    await db.query('INSERT INTO link_clicks (link_id) VALUES ($1)', [link.id]);
    res.redirect(302, link.original_url);
  });
  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/links', '/settings']);
  lab.listen();
})();



