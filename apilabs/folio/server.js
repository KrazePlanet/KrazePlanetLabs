'use strict';
// ============================================================
// Folio - document vault for freelancers (Broken Object Level Authorization, Easy)
//
// Each account's files live under a folder named after the user id:
//     users/4817/invoices/INV-2026-031.csv
// The app downloads a file with
//     GET /api/v1/files/download?path=users/4817/invoices/INV-2026-031.csv
// Path traversal was fixed (no "..", no absolute paths), so the endpoint looks
// hardened - but it never checks that the folder is the caller's own. Change
// the user id in the path and you download other freelancers' contracts and
// invoices. File names are predictable (INV-<year>-<nnn>, contract.txt ...).
//
// Listing and deleting use the caller's id from the token and are safe.
//
// Fix: never trust the folder in the path. Look the file up by owner:
//     WHERE path = $1 AND owner_id = <caller>   (or take a file id, not a path)
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const multer = require('multer');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Other freelancers in every student's copy (fictional people, clients and
// figures; .example domains only).
const FREELANCERS = [
  { name: 'Maya Lindgren', trade: 'Brand designer', files: [
    ['contracts', 'contract-northpeak.txt', 'SERVICES AGREEMENT\nClient: Northpeak Outdoor Ltd (ops@northpeak.example)\nDesigner: Maya Lindgren\nScope: full rebrand, 6 weeks\nFee: GBP 18,500, 40% upfront\nConfidential: launch date 3 March, new name "Summit & Co" not yet public.\n'],
    ['invoices', 'INV-2026-031.csv', 'item,qty,rate,amount\nRebrand - phase 1,1,7400,7400\nPackaging mockups,12,95,1140\nTotal,,,8540\nBill to,Northpeak Outdoor Ltd\n'],
    ['', 'rates-2027.txt', 'Day rate: 650\nRush (<72h): +40%\nNorthpeak gets the old 520 rate until June - do not quote it to anyone else.\n'],
  ] },
  { name: 'Daniel Achebe', trade: 'iOS developer', files: [
    ['contracts', 'contract-velo-health.txt', 'CONTRACTOR AGREEMENT\nClient: Velo Health (cto@velohealth.example)\nDeveloper: Daniel Achebe\nRate: 85/hour, cap 120h/month\nNDA: app store release planned for Q2, investors not yet announced.\n'],
    ['invoices', 'INV-2026-044.csv', 'item,hours,rate,amount\nSprint 14 - onboarding flow,62,85,5270\nApp Store review fixes,9,85,765\nTotal,,,6035\nBill to,Velo Health\n'],
  ] },
  { name: 'Sofia Marchetti', trade: 'Copywriter', files: [
    ['invoices', 'INV-2026-017.csv', 'item,qty,rate,amount\nWebsite copy (12 pages),12,180,2160\nTagline workshop,1,600,600\nTotal,,,2760\nBill to,Greenleaf Kitchens\n'],
    ['', 'client-notes.txt', 'Greenleaf: CEO hates the word "artisan". Paying late again - chase on the 1st.\nArden Hotels: pitch on Tuesday, competitor quoted 3,200.\n'],
  ] },
  { name: 'Kenji Watanabe', trade: 'Photographer', files: [
    ['contracts', 'contract-arden-hotels.txt', 'PHOTOGRAPHY LICENCE\nClient: Arden Hotels Group (marketing@ardenhotels.example)\nShoot: 4 properties, 2 days\nFee: 9,800 incl. 2-year licence\nEmbargo: new Lisbon property unannounced until April.\n'],
    ['invoices', 'INV-2026-052.csv', 'item,qty,rate,amount\nShoot days,2,3400,6800\nLicence (2 years),1,3000,3000\nTotal,,,9800\nBill to,Arden Hotels Group\n'],
  ] },
];
const TYPES = { '.txt': 'text/plain', '.csv': 'text/csv', '.pdf': 'application/pdf', '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg' };

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255),
    trade VARCHAR(60) NOT NULL DEFAULT 'Freelancer',
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS files (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    path VARCHAR(255) NOT NULL,
    content_type VARCHAR(60) NOT NULL,
    size INT NOT NULL,
    data BYTEA NOT NULL,
    uploaded_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (sandbox, path)
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') < 4800) {
    await db.query(`SELECT setval('users_id_seq', 4800 + floor(random() * 100)::int)`);
  }
}

const fileView = (f) => ({ path: f.path, name: f.path.split('/').pop(), folder: f.path.split('/').slice(2, -1).join('/'), content_type: f.content_type, size: f.size, uploaded_at: f.uploaded_at });
const safeName = (n) => String(n || '').replace(/[^A-Za-z0-9._-]+/g, '-').replace(/^[-.]+/, '').slice(0, 80);

(async () => {
  const lab = await createLab({
    database: 'folio',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1 AND password_hash IS NOT NULL', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, full_name: u.full_name, email: u.email } });
  const addFile = (c, owner, box, rel, content, ageDays) => {
    const ext = path.extname(rel).toLowerCase();
    const buf = Buffer.from(content, 'utf8');
    return c.query(`INSERT INTO files (owner_id, sandbox, path, content_type, size, data, uploaded_at)
      VALUES ($1,$2,$3,$4,$5,$6, now() - ($7 || ' days')::interval)`,
    [owner, box, `users/${owner}/${rel}`, TYPES[ext] || 'application/octet-stream', buf.length, buf, String(ageDays)]);
  };

  // Signup: other freelancers' accounts are created right before and after the
  // student's, so their folders are users/<your id - 1>, users/<your id + 1> ...
  async function createAccount(c, { name, email, hash }) {
    const box = { id: null };
    const others = [...FREELANCERS].sort(() => crypto.randomInt(3) - 1);
    const addFreelancer = async (f) => {
      const u = (await c.query("INSERT INTO users (full_name, trade, sandbox, created_at) VALUES ($1,$2,0, now() - interval '300 days') RETURNING id", [f.name, f.trade])).rows[0];
      box.pending.push(u.id);
      for (const [i, [folder, file, text]] of f.files.entries()) await addFile(c, u.id, 0, folder ? `${folder}/${file}` : file, text, 20 + i * 9);
    };
    box.pending = [];
    await addFreelancer(others[0]);
    await addFreelancer(others[1]);
    const me = (await c.query('INSERT INTO users (full_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await addFreelancer(others[2]);
    await addFreelancer(others[3]);
    // Everything created above belongs to this student's sandbox.
    await c.query('UPDATE users SET sandbox = $1 WHERE id = ANY($2::int[]) OR id = $1', [me.id, box.pending]);
    await c.query('UPDATE files SET sandbox = $1 WHERE owner_id = ANY($2::int[])', [me.id, box.pending]);
    await addFile(c, me.id, me.id, 'welcome.txt', `Welcome to Folio, ${name}!\n\nKeep contracts, invoices and notes in one private place.\nUpload files from the Files page; only you can see them.\n`, 0);
    await addFile(c, me.id, me.id, 'invoices/INV-2026-001.csv', 'item,qty,rate,amount\nExample line,1,100,100\nTotal,,,100\n', 0);
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createAccount(c, { name: name.slice(0, 100), email, hash: bcrypt.hashSync(password, 10) }));
    res.status(201).json(session(me));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1 AND password_hash IS NOT NULL', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: { id: req.user.id, full_name: req.user.full_name, email: req.user.email } }));

  // Your files (uses the id from the token: safe).
  app.get('/api/v1/files', auth, async (req, res) => {
    const rows = await db.all('SELECT id, path, content_type, size, uploaded_at FROM files WHERE owner_id = $1 ORDER BY path', [req.user.id]);
    res.json({ root: `users/${req.user.id}/`, files: rows.map(fileView) });
  });

  const upload = multer({ storage: multer.memoryStorage(), limits: { fileSize: 1024 * 1024, files: 1 } });
  app.post('/api/v1/files', auth, (req, res, next) => upload.single('file')(req, res, (e) => {
    if (e) return fail(res, 422, e.code === 'LIMIT_FILE_SIZE' ? 'Files can be at most 1 MB.' : 'Upload failed.');
    next();
  }), async (req, res) => {
    if (!req.file) return fail(res, 422, 'Choose a file to upload (field "file").');
    const name = safeName(req.file.originalname);
    const ext = path.extname(name).toLowerCase();
    if (!name || !TYPES[ext]) return fail(res, 422, 'Allowed types: .txt, .csv, .pdf, .png, .jpg');
    const folder = ['invoices', 'contracts', ''].includes(req.body.folder) ? req.body.folder : '';
    if (await db.val('SELECT count(*) FROM files WHERE owner_id = $1', [req.user.id]) >= 30) return fail(res, 422, 'File limit reached (30).');
    const rel = `users/${req.user.id}/${folder ? `${folder}/` : ''}${name}`;
    await db.query(`INSERT INTO files (owner_id, sandbox, path, content_type, size, data) VALUES ($1,$2,$3,$4,$5,$6)
      ON CONFLICT (sandbox, path) DO UPDATE SET data = EXCLUDED.data, size = EXCLUDED.size, uploaded_at = now()`,
    [req.user.id, req.user.sandbox, rel, TYPES[ext], req.file.size, req.file.buffer]);
    res.status(201).json({ file: fileView(await db.one('SELECT * FROM files WHERE sandbox = $1 AND path = $2', [req.user.sandbox, rel])) });
  });

  function checkPath(p) {
    if (typeof p !== 'string' || !p) return 'path is required.';
    if (p.length > 255 || p.includes('..') || p.includes('\\') || p.startsWith('/') || p.includes('\0')) return 'Invalid path.';
    if (!/^users\/\d+\/[A-Za-z0-9._\/-]+$/.test(p)) return 'Invalid path.';
    return null;
  }

  // Download a file by its path.
  // ⚠ VULNERABLE (BOLA): traversal is blocked, but the users/<id>/ folder in the
  //    path is never compared with the caller. (The sandbox filter only keeps
  //    students apart.)
  app.get('/api/v1/files/download', auth, async (req, res) => {
    const bad = checkPath(req.query.path);
    if (bad) return fail(res, 400, bad);
    const f = await db.one('SELECT * FROM files WHERE sandbox = $1 AND path = $2', [req.user.sandbox, req.query.path]);
    if (!f) return fail(res, 404, 'File not found.', 'not_found');
    res.set('Content-Type', f.content_type);
    res.set('X-Content-Type-Options', 'nosniff');
    res.set('Content-Disposition', `attachment; filename="${f.path.split('/').pop()}"`);
    res.send(f.data);
  });

  // Delete: checked correctly.
  app.delete('/api/v1/files', auth, async (req, res) => {
    const bad = checkPath(req.query.path);
    if (bad) return fail(res, 400, bad);
    const f = await db.one('DELETE FROM files WHERE owner_id = $1 AND path = $2 RETURNING id', [req.user.id, req.query.path]);
    if (!f) return fail(res, 404, 'File not found.', 'not_found');
    res.status(204).end();
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/files']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
