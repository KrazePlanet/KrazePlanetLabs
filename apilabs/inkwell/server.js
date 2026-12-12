'use strict';
// ============================================================
// Inkwell - private notes app (Broken Object Level Authorization, Easy)
//
// Notes are private. Opening someone else's note is correctly refused:
//     GET    /api/v1/notes/2041   -> 403 "You don't have access to this note."
// But the owner check was only wired onto the GET route. The other methods on
// the very same URL look the note up by id alone:
//     PATCH  /api/v1/notes/2041 {"pinned": true}  -> 200 + the FULL note (title + body)
//     DELETE /api/v1/notes/2041                   -> 204, someone else's note is gone
// So the 403 on GET tells you the note exists, and switching the method both
// reads (the PATCH response echoes the note) and tampers with it.
//
// Fix: authorize per object in ONE place for every method, e.g.
//     router.use('/notes/:id', requireOwner)
// instead of attaching requireOwner to individual routes.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Every student gets their own copy of these other users (fictional people,
// fictional data). The lab's targets are always these, never another student.
const NEIGHBOURS = [
  { name: 'Leah Montgomery', notes: [
    ['Wi-Fi + door codes', 'Home Wi-Fi: MontyNet-5G / password: sunflower-Harbor-2291\nGarage keypad: 4187#\nAlarm disarm: 0614\nSpare key is in the blue planter by the side gate.', '#fde68a', true],
    ['Dentist on Thursday', 'Dr. Patel, 3:40pm. Bring the insurance card. Ask about the night guard.', '#ffffff', false],
  ] },
  { name: 'Marcus Feld', notes: [
    ['Draft - resignation', 'Dear Karen,\n\nPlease accept this letter as notice of my resignation from Halvorsen & Pike, effective two weeks from today. I have accepted an offer from Northgate Capital...\n\n(do NOT send before the bonus lands on the 28th)', '#ffffff', true],
    ['Groceries', 'oat milk, eggs, lemons, coffee beans, dish soap', '#bbf7d0', false],
  ] },
  { name: 'Priyanka Rao', notes: [
    ['2FA backup codes - work email', 'Backup codes for p.rao@orbitline-health.io\n8812-4471  3390-1268  7754-0093\n1186-5520  9043-7718  2267-3301\nUsed: none', '#fecaca', true],
    ['Journal - 9 Dec', "Couldn't sleep again. Told Dr. Lindqvist the new dose isn't helping with the anxiety. She wants to try something else in January. Haven't told mum yet.", '#e9d5ff', false],
  ] },
  { name: 'Tom Ashby', notes: [
    ['Landlord dispute - evidence', 'Photos of the mould: shared album. Deposit £1,450 paid 02/03 to Pinecrest Lettings, ref PCL-77120.\nTenancy deposit scheme ID: DPS-4410-92817.\nCall Citizens Advice Monday.', '#bfdbfe', false],
  ] },
];
const COLORS = ['#ffffff', '#fde68a', '#bbf7d0', '#bfdbfe', '#fecaca', '#e9d5ff'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255),
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS notes (
    id SERIAL PRIMARY KEY,
    owner_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    title VARCHAR(160) NOT NULL DEFAULT '',
    body TEXT NOT NULL DEFAULT '',
    color VARCHAR(9) NOT NULL DEFAULT '#ffffff',
    pinned BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM notes_id_seq') < 2000) {
    await db.query(`SELECT setval('notes_id_seq', 2000 + floor(random() * 40)::int)`);
    await db.query(`SELECT setval('users_id_seq', 500 + floor(random() * 40)::int)`);
  }
}

const noteView = (n) => ({
  id: n.id, title: n.title, body: n.body, color: n.color, pinned: n.pinned,
  owner_id: n.owner_id, created_at: n.created_at, updated_at: n.updated_at,
});

function cleanNote(b) {
  const out = {};
  if (b.title !== undefined) {
    if (typeof b.title !== 'string') return { error: 'title must be a string.' };
    if (b.title.length > 160) return { error: 'title is too long (max 160).' };
    out.title = b.title;
  }
  if (b.body !== undefined) {
    if (typeof b.body !== 'string') return { error: 'body must be a string.' };
    if (b.body.length > 20000) return { error: 'body is too long (max 20000).' };
    out.body = b.body;
  }
  if (b.color !== undefined) {
    if (!COLORS.includes(b.color)) return { error: `color must be one of ${COLORS.join(', ')}.` };
    out.color = b.color;
  }
  if (b.pinned !== undefined) {
    if (typeof b.pinned !== 'boolean') return { error: 'pinned must be true or false.' };
    out.pinned = b.pinned;
  }
  return { fields: out };
}

(async () => {
  const lab = await createLab({
    database: 'inkwell',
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

  // Signup: the student's notes land between other users' notes, so the ids on
  // either side of theirs belong to someone else.
  async function createAccount(c, { name, email, hash }) {
    const me = (await c.query('INSERT INTO users (full_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await c.query('UPDATE users SET sandbox = id WHERE id = $1', [me.id]);
    const box = me.id;
    const addUser = async (n) => {
      const u = (await c.query("INSERT INTO users (full_name, sandbox, created_at) VALUES ($1,$2, now() - interval '300 days') RETURNING id", [n.name, box])).rows[0];
      for (const [i, x] of n.notes.entries()) {
        await c.query(`INSERT INTO notes (owner_id, sandbox, title, body, color, pinned, created_at, updated_at)
          VALUES ($1,$2,$3,$4,$5,$6, now() - ($7 || ' hours')::interval, now() - ($7 || ' hours')::interval)`,
        [u.id, box, x[0], x[1], x[2], x[3], String(30 + i * 7 + crypto.randomInt(20))]);
      }
    };
    const others = [...NEIGHBOURS].sort(() => crypto.randomInt(3) - 1);
    await addUser(others[0]);
    await addUser(others[1]);
    await c.query(`INSERT INTO notes (owner_id, sandbox, title, body, color, pinned) VALUES
      ($1,$2,'Welcome to Inkwell','Your notes are private to you. Pin the important ones, colour-code the rest.\n\nTry editing this note - changes save as you go.','#fde68a',true),
      ($1,$2,'Ideas','- \n- \n- ','#ffffff',false)`, [me.id, box]);
    for (const n of others.slice(2)) await addUser(n);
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

  app.get('/api/v1/notes', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM notes WHERE owner_id = $1 ORDER BY pinned DESC, updated_at DESC', [req.user.id]);
    res.json({ notes: rows.map(noteView) });
  });

  app.post('/api/v1/notes', auth, async (req, res) => {
    const { fields, error } = cleanNote(req.body || {});
    if (error) return fail(res, 422, error);
    if (await db.val('SELECT count(*) FROM notes WHERE owner_id = $1', [req.user.id]) >= 100) return fail(res, 422, 'Note limit reached (100).');
    const n = await db.one(`INSERT INTO notes (owner_id, sandbox, title, body, color, pinned) VALUES ($1,$2,$3,$4,$5,$6) RETURNING *`,
      [req.user.id, req.user.sandbox, fields.title || '', fields.body || '', fields.color || '#ffffff', fields.pinned || false]);
    res.status(201).json({ note: noteView(n) });
  });

  // Finds the note in the caller's lab sandbox (keeps students apart; this is
  // NOT the ownership check).
  async function loadNote(req, res, next) {
    if (!/^\d{1,9}$/.test(req.params.id)) return fail(res, 404, 'Note not found.', 'not_found');
    const n = await db.one('SELECT * FROM notes WHERE id = $1', [Number(req.params.id)]);
    if (!n || n.sandbox !== req.user.sandbox) return fail(res, 404, 'Note not found.', 'not_found');
    req.note = n;
    next();
  }
  // The ownership check.
  function requireOwner(req, res, next) {
    if (req.note.owner_id !== req.user.id) return fail(res, 403, "You don't have access to this note.", 'forbidden');
    next();
  }

  app.get('/api/v1/notes/:id', auth, loadNote, requireOwner, (req, res) => res.json({ note: noteView(req.note) }));

  // ⚠ VULNERABLE (BOLA): requireOwner was never added to these two routes.
  app.patch('/api/v1/notes/:id', auth, loadNote, async (req, res) => {
    const { fields, error } = cleanNote(req.body || {});
    if (error) return fail(res, 422, error);
    const keys = Object.keys(fields);
    let n = req.note;
    if (keys.length) {
      const set = keys.map((k, i) => `${k} = $${i + 1}`).join(', ');
      n = await db.one(`UPDATE notes SET ${set}, updated_at = now() WHERE id = $${keys.length + 1} RETURNING *`, [...keys.map((k) => fields[k]), n.id]);
    }
    res.json({ note: noteView(n) });
  });
  app.delete('/api/v1/notes/:id', auth, loadNote, async (req, res) => {
    await db.query('DELETE FROM notes WHERE id = $1', [req.note.id]);
    res.status(204).end();
  });
  app.all('/api/v1/notes/:id', auth, (req, res) => {
    res.set('Allow', 'GET, PATCH, DELETE');
    fail(res, 405, 'Method not allowed.', 'method_not_allowed');
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/notes']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
