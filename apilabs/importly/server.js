'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

function parseCsv(text) {
  const lines = text.trim().split('\n');
  if (!lines.length) return [];
  const headers = lines[0].split(',').map(h => h.trim().replace(/^"|"$/g, ''));
  return lines.slice(1).map(line => {
    const vals = line.split(',').map(v => v.trim().replace(/^"|"$/g, ''));
    const row = {};
    headers.forEach((h, i) => { row[h] = vals[i] || ''; });
    return row;
  });
}

(async () => {
  const lab = await createLab({
    database: 'importly',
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
    CREATE TABLE IF NOT EXISTS contacts (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      first_name TEXT,
      last_name TEXT,
      email TEXT,
      phone TEXT,
      company TEXT,
      source TEXT DEFAULT 'manual',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS import_jobs (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      source_url TEXT NOT NULL,
      status TEXT DEFAULT 'pending',
      rows_imported INTEGER DEFAULT 0,
      raw_preview TEXT,
      error TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Ng', email: 'alice@importly.example', password: 'aliceimp99' },
      { name: 'Bob Ferreira', email: 'bob@importly.example', password: 'bobimp88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query('INSERT INTO contacts (owner_id,first_name,last_name,email,phone,company,source) VALUES ($1,$2,$3,$4,$5,$6,$7)',
        [r.id, 'Sample', 'Contact', 'sample@contact.example', '+1-555-0100', 'Acme Corp', 'seed']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('contacts_id_seq', 1000, false)");
  }

  function auth(req, res, next) {
    const t = bearer(req);
    if (!t) return fail(res, 401, 'Authentication required', 'unauthorized');
    const claims = tokens.verify(t);
    if (!claims) return fail(res, 401, 'Invalid or expired token', 'unauthorized');
    req.claims = claims;
    next();
  }

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email and password (8+ chars) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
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

  app.get('/api/v1/contacts', auth, async (req, res) => {
    const contacts = await db.all('SELECT * FROM contacts WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ contacts });
  });

  // VULNERABLE: fetches any source_url with no SSRF protection, raw content returned on parse failure
  app.post('/api/v1/contacts/import', auth, async (req, res) => {
    const { source_url } = req.body || {};
    if (!source_url) return fail(res, 400, 'source_url required', 'validation');

    const job = await db.one('INSERT INTO import_jobs (user_id,source_url,status) VALUES ($1,$2,$3) RETURNING *',
      [req.claims.sub, source_url, 'running']);

    let rawText = '';
    try {
      const ctrl = new AbortController();
      setTimeout(() => ctrl.abort(), 8000);
      const r = await fetch(source_url, { signal: ctrl.signal, redirect: 'follow' });
      rawText = await r.text();
    } catch (err) {
      await db.query('UPDATE import_jobs SET status=$1,error=$2,raw_preview=$3 WHERE id=$4', ['failed', err.message, rawText.slice(0, 2000), job.id]);
      return fail(res, 502, 'Failed to fetch source URL: ' + err.message, 'fetch_error');
    }

    let rows = [];
    let parseError = null;
    try {
      rows = parseCsv(rawText);
      if (!rows.length || !rows[0].email) throw new Error('No "email" column found in CSV');
    } catch (e) {
      parseError = e.message;
    }

    if (parseError) {
      // Raw preview always returned — this leaks the SSRF response
      await db.query('UPDATE import_jobs SET status=$1,error=$2,raw_preview=$3 WHERE id=$4', ['failed', parseError, rawText.slice(0, 2000), job.id]);
      return res.status(422).json({
        error: { type: 'csv_parse_error', message: parseError },
        raw_preview: rawText.slice(0, 2000),
        job_id: job.id,
      });
    }

    let imported = 0;
    for (const row of rows) {
      if (!row.email) continue;
      await db.query('INSERT INTO contacts (owner_id,first_name,last_name,email,phone,company,source) VALUES ($1,$2,$3,$4,$5,$6,$7)',
        [req.claims.sub, row.first_name || row.name || '', row.last_name || '', row.email, row.phone || '', row.company || '', 'import']);
      imported++;
    }

    await db.query('UPDATE import_jobs SET status=$1,rows_imported=$2,raw_preview=$3 WHERE id=$4', ['completed', imported, rawText.slice(0, 2000), job.id]);
    res.status(201).json({ job_id: job.id, rows_imported: imported, raw_preview: rawText.slice(0, 500) });
  });

  app.get('/api/v1/imports', auth, async (req, res) => {
    const jobs = await db.all('SELECT * FROM import_jobs WHERE user_id=$1 ORDER BY created_at DESC LIMIT 20', [req.claims.sub]);
    res.json({ jobs });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/contacts', '/import', '/settings']);
  lab.listen();
})();
