'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'pdfcraft',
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
    CREATE TABLE IF NOT EXISTS documents (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      title TEXT NOT NULL,
      body TEXT,
      cover_image_url TEXT,
      cover_data TEXT,
      template TEXT DEFAULT 'default',
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Alice Morrow', email: 'alice@pdfcraft.example', password: 'alicepdf99' },
      { name: 'Bob Lindqvist', email: 'bob@pdfcraft.example', password: 'bobpdf88' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      const r = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', [u.name, u.email, hash]);
      await db.query("INSERT INTO documents (owner_id,title,body,template) VALUES ($1,$2,$3,$4)",
        [r.id, 'Welcome to PdfCraft', 'This is your first document. Edit it and export it as a PDF.', 'default']);
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('documents_id_seq', 1000, false)");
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

  app.get('/api/v1/documents', auth, async (req, res) => {
    const docs = await db.all('SELECT id,title,template,created_at FROM documents WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ documents: docs });
  });

  app.post('/api/v1/documents', auth, async (req, res) => {
    const { title, body, cover_image_url, template } = req.body || {};
    if (!title) return fail(res, 400, 'title required', 'validation');
    const doc = await db.one('INSERT INTO documents (owner_id,title,body,cover_image_url,template) VALUES ($1,$2,$3,$4,$5) RETURNING *',
      [req.claims.sub, title, body || '', cover_image_url || null, template || 'default']);
    res.status(201).json({ document: doc });
  });

  app.put('/api/v1/documents/:id', auth, async (req, res) => {
    const { title, body, cover_image_url, template } = req.body || {};
    const doc = await db.one('SELECT * FROM documents WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!doc) return fail(res, 404, 'Document not found', 'not_found');
    const updated = await db.one('UPDATE documents SET title=COALESCE($1,title),body=COALESCE($2,body),cover_image_url=COALESCE($3,cover_image_url),template=COALESCE($4,template) WHERE id=$5 RETURNING *',
      [title || null, body || null, cover_image_url || null, template || null, doc.id]);
    res.json({ document: updated });
  });

  // VULNERABLE: exports document to "PDF" — fetches cover_image_url with no validation
  // The base64-encoded response body of the fetched URL is returned in cover_data
  app.get('/api/v1/documents/:id/export', auth, async (req, res) => {
    const doc = await db.one('SELECT * FROM documents WHERE id=$1 AND owner_id=$2', [req.params.id, req.claims.sub]);
    if (!doc) return fail(res, 404, 'Document not found', 'not_found');

    let coverData = null;
    let coverContentType = null;
    if (doc.cover_image_url) {
      try {
        const ctrl = new AbortController();
        setTimeout(() => ctrl.abort(), 8000);
        const r = await fetch(doc.cover_image_url, { signal: ctrl.signal, redirect: 'follow' });
        const buf = await r.arrayBuffer();
        coverData = Buffer.from(buf).toString('base64');
        coverContentType = r.headers.get('content-type') || 'application/octet-stream';
      } catch (err) {
        coverData = null;
        coverContentType = null;
      }
    }

    // "PDF" export — in a real app this would be a rendered PDF binary
    // Here we return the structured export data including the fetched cover content
    const exportPayload = {
      format: 'pdf',
      version: '1.0',
      document: {
        id: doc.id,
        title: doc.title,
        body: doc.body,
        template: doc.template,
        created_at: doc.created_at,
      },
      cover: coverData ? {
        content_type: coverContentType,
        data: coverData,
      } : null,
      exported_at: new Date().toISOString(),
    };

    await db.query('UPDATE documents SET cover_data=$1 WHERE id=$2', [coverData, doc.id]);
    res.json(exportPayload);
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/documents', '/settings']);
  lab.listen();
})();
