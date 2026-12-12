'use strict';
// ============================================================
// Tallybook - invoicing for small businesses (Broken Object Level Authorization, Medium)
//
// Single invoices are checked properly:
//     GET  /api/v1/invoices/312            (not yours) -> 404
// The bulk export started life as a single-invoice export. When it grew an
// array, the permission check kept looking at one id - the first one:
//     POST /api/v1/invoices/export {"invoice_ids":[<yours>, 312, 313]}
//        -> 200, every invoice in the list, including other businesses'
// Put one of your own ids first and anything after it is exported unchecked.
//
// Fix: authorize EVERY id: fetch WHERE id = ANY($1) AND owner_id = <caller>
// and reject the request (or drop the ids) when the counts differ.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Other small businesses in every student's copy (fictional names; .example
// domains only).
const BUSINESSES = [
  { name: 'Hollow Oak Joinery', invoices: [
    ['Fernbrook Developments', 'accounts@fernbrook.example', [['Kitchen units - plot 14', 1, 6200], ['Oak staircase', 1, 4850]], 'overdue', 'Second reminder sent. Director says cash flow is tight until the March sale.'],
    ['Mrs. J. Whitcombe', 'j.whitcombe@mailbox.example', [['Bespoke wardrobes', 2, 1350]], 'paid', ''],
  ] },
  { name: 'Lumen Studio', invoices: [
    ['Arcadia Fitness', 'finance@arcadiafit.example', [['Brand video (3 min)', 1, 7800], ['Social cut-downs', 6, 250]], 'sent', 'Agreed 20% discount if paid within 7 days - do not offer to other clients.'],
  ] },
  { name: 'Brightside Cleaning Co', invoices: [
    ['Kestrel Offices Ltd', 'facilities@kestreloffices.example', [['Office cleaning - November', 22, 95], ['Deep clean (kitchen)', 1, 340]], 'paid', ''],
    ['Harbour View Dental', 'manager@harbourviewdental.example', [['Surgery cleaning - November', 20, 110]], 'overdue', 'Practice manager disputes 3 visits. Keep the key-log as evidence.'],
  ] },
  { name: 'Nova Bookkeeping', invoices: [
    ['Tidewater Cafe', 'owner@tidewatercafe.example', [['Year-end accounts', 1, 1450], ['VAT return Q3', 1, 280]], 'sent', 'Owner asked to show lower profit this year. Declined - flag if it comes up again.'],
  ] },
];
const MINE = [
  ['Acme Web Co', 'billing@acmeweb.example', [['Website maintenance - November', 1, 450]], 'paid'],
  ['Juniper Florists', 'hello@juniperflorists.example', [['Logo refresh', 1, 900], ['Business cards (500)', 1, 85]], 'sent'],
  ['Pinecrest Physio', 'admin@pinecrestphysio.example', [['Booking page', 1, 1200]], 'draft'],
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    business_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255),
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS invoices (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    client_name VARCHAR(120) NOT NULL,
    client_email VARCHAR(190) NOT NULL,
    items JSONB NOT NULL,
    total NUMERIC(10,2) NOT NULL,
    status VARCHAR(12) NOT NULL,
    private_note VARCHAR(400) NOT NULL DEFAULT '',
    issued_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    due_at TIMESTAMPTZ NOT NULL DEFAULT now() + interval '14 days'
  )`);
  if (await db.val('SELECT last_value FROM invoices_id_seq') < 300) {
    await db.query(`SELECT setval('invoices_id_seq', 300 + floor(random() * 40)::int)`);
  }
}

const number = (id) => `INV-${String(id).padStart(5, '0')}`;
const invView = (i, from) => ({
  id: i.id, number: number(i.id), from: from || undefined, client: { name: i.client_name, email: i.client_email },
  items: i.items.map((x) => ({ description: x[0], quantity: x[1], unit_price: x[2], amount: x[1] * x[2] })),
  total: Number(i.total), status: i.status, private_note: i.private_note, issued_at: i.issued_at, due_at: i.due_at,
});
const totalOf = (items) => items.reduce((s, x) => s + x[1] * x[2], 0);
const csvCell = (v) => {
  const s = String(v == null ? '' : v);
  return /[",\n]/.test(s) || /^[=+\-@]/.test(s) ? `"${s.replace(/"/g, '""').replace(/^([=+\-@])/, "'$1")}"` : s;
};

(async () => {
  const lab = await createLab({
    database: 'tallybook',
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
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, business_name: u.business_name, email: u.email } });

  // Signup: the student's invoices are numbered in between other businesses'.
  async function createAccount(c, { name, email, hash }) {
    const me = (await c.query('INSERT INTO users (business_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await c.query('UPDATE users SET sandbox = id WHERE id = $1', [me.id]);
    const box = me.id;
    const owners = [];
    for (const b of BUSINESSES) owners.push((await c.query("INSERT INTO users (business_name, sandbox, created_at) VALUES ($1,$2, now() - interval '500 days') RETURNING id", [b.name, box])).rows[0].id);
    const queue = [];
    BUSINESSES.forEach((b, bi) => b.invoices.forEach((inv) => queue.push({ owner: owners[bi], inv })));
    MINE.forEach((m) => queue.push({ owner: me.id, inv: [...m, ''] }));
    // Shuffle, but keep the student's invoices away from the very ends.
    for (let i = queue.length - 1; i > 0; i--) { const j = crypto.randomInt(i + 1); [queue[i], queue[j]] = [queue[j], queue[i]]; }
    const n = queue.length;
    for (const [k, q] of queue.entries()) {
      const [client, mail, items, status, note] = q.inv;
      await c.query(`INSERT INTO invoices (owner_id, sandbox, client_name, client_email, items, total, status, private_note, issued_at, due_at)
        VALUES ($1,$2,$3,$4,$5,$6,$7,$8, now() - ($9 || ' days')::interval, now() - ($9 || ' days')::interval + interval '14 days')`,
      [q.owner, box, client, mail, JSON.stringify(items), totalOf(items), status, note, String((n - k) * 4)]);
    }
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.business_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Business name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createAccount(c, { name: name.slice(0, 120), email, hash: bcrypt.hashSync(password, 10) }));
    res.status(201).json(session(me));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1 AND password_hash IS NOT NULL', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: { id: req.user.id, business_name: req.user.business_name, email: req.user.email } }));

  app.get('/api/v1/invoices', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM invoices WHERE owner_id = $1 ORDER BY id DESC', [req.user.id]);
    res.json({ invoices: rows.map((i) => invView(i)) });
  });

  const readId = (v) => (Number.isSafeInteger(v) && v > 0 ? v : (typeof v === 'string' && /^\d{1,9}$/.test(v) ? Number(v) : null));
  const ownInvoice = (id, user) => db.one('SELECT * FROM invoices WHERE id = $1 AND owner_id = $2', [id, user.id]);

  app.get('/api/v1/invoices/:id', auth, async (req, res) => {
    const id = readId(req.params.id);
    const inv = id && await ownInvoice(id, req.user);
    if (!inv) return fail(res, 404, 'Invoice not found.', 'not_found');
    res.json({ invoice: invView(inv) });
  });

  app.patch('/api/v1/invoices/:id/status', auth, async (req, res) => {
    const id = readId(req.params.id);
    const inv = id && await ownInvoice(id, req.user);
    if (!inv) return fail(res, 404, 'Invoice not found.', 'not_found');
    const status = (req.body || {}).status;
    if (!['draft', 'sent', 'paid', 'overdue'].includes(status)) return fail(res, 422, 'status must be draft, sent, paid or overdue.');
    res.json({ invoice: invView(await db.one('UPDATE invoices SET status = $1 WHERE id = $2 RETURNING *', [status, id])) });
  });

  // Export several invoices (JSON or CSV).
  // ⚠ VULNERABLE (BOLA): only invoice_ids[0] is authorized; the rest are loaded
  //    by id alone. (The sandbox filter only keeps students apart.)
  app.post('/api/v1/invoices/export', auth, async (req, res) => {
    const b = req.body || {};
    if (!Array.isArray(b.invoice_ids) || !b.invoice_ids.length) return fail(res, 422, 'invoice_ids must be a non-empty array.');
    if (b.invoice_ids.length > 100) return fail(res, 422, 'You can export at most 100 invoices at once.');
    const ids = [...new Set(b.invoice_ids.map(readId))];
    if (ids.includes(null)) return fail(res, 422, 'invoice_ids must be numbers.');
    const format = b.format === undefined ? 'json' : b.format;
    if (!['json', 'csv'].includes(format)) return fail(res, 422, 'format must be json or csv.');

    if (!await ownInvoice(ids[0], req.user)) return fail(res, 403, 'You do not have permission to export these invoices.', 'forbidden');
    const rows = await db.all(`SELECT i.*, u.business_name FROM invoices i JOIN users u ON u.id = i.owner_id
      WHERE i.id = ANY($1::int[]) AND i.sandbox = $2 ORDER BY i.id`, [ids, req.user.sandbox]);

    if (format === 'csv') {
      const lines = ['number,from,client,client_email,status,issued,due,total,note'];
      for (const r of rows) {
        lines.push([number(r.id), r.business_name, r.client_name, r.client_email, r.status, r.issued_at.toISOString().slice(0, 10),
          r.due_at.toISOString().slice(0, 10), Number(r.total).toFixed(2), r.private_note].map(csvCell).join(','));
      }
      res.set('Content-Type', 'text/csv; charset=utf-8');
      res.set('Content-Disposition', 'attachment; filename="tallybook-export.csv"');
      return res.send(`${lines.join('\n')}\n`);
    }
    res.json({ exported_at: new Date().toISOString(), count: rows.length, invoices: rows.map((r) => invView(r, r.business_name)) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/invoices']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
