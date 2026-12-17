'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({ database: 'syncly' });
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
    CREATE TABLE IF NOT EXISTS contacts (
      id BIGSERIAL PRIMARY KEY,
      owner_id BIGINT REFERENCES users(id),
      name TEXT NOT NULL,
      email TEXT,
      department TEXT,
      phone TEXT,
      synced BOOLEAN DEFAULT false,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS partner_contacts (
      id INT PRIMARY KEY DEFAULT 1,
      contact_list JSONB NOT NULL DEFAULT '[]'
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const h1 = await bcrypt.hash('alicesync99', 10);
    const h2 = await bcrypt.hash('bobsync88', 10);
    const r1 = await db.one('INSERT INTO users (name,email,password_hash,role) VALUES ($1,$2,$3,$4) RETURNING id', ['Alice Reyes', 'alice@syncly.example', h1, 'admin']);
    const r2 = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id', ['Bob Nkrumah', 'bob@syncly.example', h2]);
    await db.query('INSERT INTO contacts (owner_id,name,email,department,synced) VALUES ($1,$2,$3,$4,false)', [r1.id, 'Carol Smith', 'carol@syncly.example', 'Engineering']);
    await db.query('INSERT INTO contacts (owner_id,name,email,department,synced) VALUES ($1,$2,$3,$4,false)', [r2.id, 'Dan Osei', 'dan@syncly.example', 'Sales']);
    await db.query(`INSERT INTO partner_contacts (id, contact_list) VALUES (1, '[{"name":"HR Bot","email":"hr@partner.example","department":"HR"},{"name":"Finance Bot","email":"finance@partner.example","department":"Finance"}]') ON CONFLICT DO NOTHING`);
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

  // ---- Mock HR partner API -----------------------------------------------------
  app.get('/partner/contacts', async (req, res) => {
    const cfg = await db.one('SELECT contact_list FROM partner_contacts WHERE id=1');
    res.json({ contacts: cfg ? cfg.contact_list : [] });
  });

  app.post('/partner/contacts/configure', async (req, res) => {
    const { contacts } = req.body || {};
    if (!Array.isArray(contacts)) return fail(res, 400, 'contacts must be an array', 'validation');
    await db.query('UPDATE partner_contacts SET contact_list=$1 WHERE id=1', [JSON.stringify(contacts)]);
    res.json({ ok: true, contacts });
  });

  // ---- App endpoints -----------------------------------------------------------
  app.post('/api/v1/auth/signup', async (req, res) => {
    const { name, email, password } = req.body || {};
    if (!name || !email || !password || password.length < 8) return fail(res, 400, 'name, email, password (8+) required', 'validation');
    const hash = await bcrypt.hash(password, 10);
    const u = await db.one('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3) RETURNING id,name,email,role,created_at', [name, email, hash]);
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

  app.get('/api/v1/contacts', auth, async (req, res) => {
    const contacts = await db.all('SELECT * FROM contacts WHERE owner_id=$1 ORDER BY created_at DESC', [req.claims.sub]);
    res.json({ contacts });
  });

  // Safe import: parameterized inserts store partner data
  app.post('/api/v1/contacts/sync', auth, async (req, res) => {
    const http = require('http');
    const partnerData = await new Promise((resolve, reject) => {
      http.get('http://localhost:3000/partner/contacts', (r) => {
        let d = '';
        r.on('data', c => d += c);
        r.on('end', () => { try { resolve(JSON.parse(d)); } catch (e) { reject(e); } });
      }).on('error', reject);
    });

    let imported = 0;
    for (const c of (partnerData.contacts || [])) {
      // Safe: parameterized INSERT — the name is stored correctly here
      await db.query(
        'INSERT INTO contacts (owner_id,name,email,department,synced) VALUES ($1,$2,$3,$4,true) ON CONFLICT DO NOTHING',
        [req.claims.sub, c.name, c.email || null, c.department || null]
      );
      imported++;
    }
    res.json({ imported });
  });

  // VULNERABLE: report query uses stored contact names via string interpolation.
  // The name was stored safely (parameterized), but the REPORT query trusts it,
  // enabling second-order SQL injection.
  app.get('/api/v1/contacts/report', auth, async (req, res) => {
    const synced = await db.all(
      'SELECT name FROM contacts WHERE owner_id=$1 AND synced=true',
      [req.claims.sub]
    );
    if (!synced.length) return res.json({ report: [], message: 'No synced contacts — run /contacts/sync first' });

    // Build an IN-list from stored partner names (simulates "shared directory lookup")
    const nameList = synced.map(c => `'${c.name}'`).join(',');
    const result = await db.pool.query(
      `SELECT id, name, email, department FROM contacts WHERE name IN (${nameList})`
    );
    res.json({ report: result.rows });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/contacts', '/settings']);
  lab.listen();
})();
