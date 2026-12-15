'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const QUOTA_BYTES = 5 * 1024 * 1024;

(async () => {
  const lab = await createLab({
    database: 'storehaus',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, bearer, fail } = lab;

  await db.query(`
    CREATE TABLE IF NOT EXISTS users (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      email TEXT UNIQUE NOT NULL,
      password_hash TEXT NOT NULL,
      storage_used BIGINT DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS files (
      id BIGSERIAL PRIMARY KEY,
      user_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      mime_type TEXT NOT NULL DEFAULT 'application/octet-stream',
      content TEXT NOT NULL DEFAULT '',
      size_bytes BIGINT DEFAULT 0,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const hash = await bcrypt.hash('SecureVault2024!', 10);
    const u = await db.one("INSERT INTO users (name,email,password_hash) VALUES ('Morgan Blake','morgan.blake@storehaus.example',$1) RETURNING id", [hash]);
    const SEED_FILES = [
      { name: 'q3-financial-report.pdf', mime: 'application/pdf', content: 'CONFIDENTIAL — Q3 2024 Financial Report\nRevenue: £4,820,000\nEBITDA: £1,240,000\nNet profit: £890,000\nForecast Q4: £5.1M (see appendix)', size_kb: 248 },
      { name: 'api-credentials.txt', mime: 'text/plain', content: 'Production API Keys\n====================\nStripe: sk_live_51Hb...REDACTED\nSendGrid: SG.aBc...REDACTED\nTwilio Auth Token: 8f3d...REDACTED\nAWS Secret: wJalr...REDACTED', size_kb: 2 },
      { name: 'employee-data-backup.csv', mime: 'text/csv', content: 'EmployeeID,Name,Email,Salary,NI\nEMP001,Alice Johnson,alice.j@acme.internal,£68000,AB123456A\nEMP002,Bob Smith,bob.s@acme.internal,£54000,CD234567B', size_kb: 42 },
    ];
    for (const f of SEED_FILES) {
      const size = f.size_kb * 1024;
      await db.query('INSERT INTO files (user_id,name,mime_type,content,size_bytes) VALUES ($1,$2,$3,$4,$5)', [u.id, f.name, f.mime, f.content, size]);
      await db.query('UPDATE users SET storage_used=storage_used+$1 WHERE id=$2', [size, u.id]);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('files_id_seq', 1000, false)");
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
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,storage_used,created_at', [name, email, hash]);
    res.status(201).json({ token: tokens.sign({ sub: u.id }), user: u });
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const { email, password } = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email=$1', [email]);
    if (!u || !await bcrypt.compare(password, u.password_hash)) return fail(res, 401, 'Wrong email or password', 'unauthorized');
    res.json({ token: tokens.sign({ sub: u.id }), user: { id: u.id, name: u.name, email: u.email, storage_used: u.storage_used } });
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, async (req, res) => {
    const u = await db.one('SELECT id,name,email,storage_used,created_at FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ user: { ...u, storage_quota_bytes: QUOTA_BYTES, storage_quota_mb: QUOTA_BYTES / 1048576 } });
  });

  app.get('/api/v1/files', auth, async (req, res) => {
    const files = await db.all('SELECT id,name,mime_type,size_bytes,created_at FROM files WHERE user_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    const user = await db.one('SELECT storage_used FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ files, storage_used_bytes: Number(user.storage_used), storage_quota_bytes: QUOTA_BYTES });
  });

  // VULNERABLE: no Content-Length check, no quota enforcement
  app.post('/api/v1/files', auth, async (req, res) => {
    const { name, content, mime_type } = req.body || {};
    if (!name) return fail(res, 400, 'name required', 'validation');
    const data = content || '';
    const size = Buffer.byteLength(data, 'utf8');
    // ⚠️ No quota check — the documented 5 MB limit is never enforced
    const file = await db.one(
      'INSERT INTO files (user_id,name,mime_type,content,size_bytes) VALUES ($1,$2,$3,$4,$5) RETURNING id,name,mime_type,size_bytes,created_at',
      [req.claims.sub, name, mime_type || 'application/octet-stream', data, size]
    );
    await db.query('UPDATE users SET storage_used=storage_used+$1 WHERE id=$2', [size, req.claims.sub]);
    res.status(201).json({ file });
  });

  app.get('/api/v1/files/:id', auth, async (req, res) => {
    const file = await db.one('SELECT * FROM files WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!file) return fail(res, 404, 'File not found', 'not_found');
    res.json({ file });
  });

  app.delete('/api/v1/files/:id', auth, async (req, res) => {
    const file = await db.one('SELECT * FROM files WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!file) return fail(res, 404, 'File not found', 'not_found');
    await db.query('DELETE FROM files WHERE id=$1', [file.id]);
    await db.query('UPDATE users SET storage_used=GREATEST(0,storage_used-$1) WHERE id=$2', [file.size_bytes, req.claims.sub]);
    res.json({ ok: true });
  });

  app.get('/api/v1/storage', auth, async (req, res) => {
    const u = await db.one('SELECT storage_used FROM users WHERE id=$1', [req.claims.sub]);
    res.json({ storage_used_bytes: Number(u.storage_used), storage_used_mb: (Number(u.storage_used) / 1048576).toFixed(3), storage_quota_bytes: QUOTA_BYTES, storage_quota_mb: QUOTA_BYTES / 1048576, note: 'Maximum file size: 5 MB. Maximum total storage: 5 MB.' });
  });
  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/files', '/settings']);
  lab.listen();
})();



