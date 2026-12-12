'use strict';
// ============================================================
// Murmur - direct messaging app (Broken Object Level Authorization, Medium)
//
// Reading one message is checked properly:
//     GET  /api/v1/messages/{id}          (not your conversation) -> 403
// But the app loads notification previews in bulk, and the batch endpoint
// added for that skips the participant check:
//     POST /api/v1/messages/batch {"ids":[...]}  -> any message, by id
// Message ids are sequential and shared by every conversation, so the ids
// around your own messages are other people's private chats.
//
// Fix: filter the batch query by participation too, e.g.
//     ... WHERE m.id = ANY($1) AND EXISTS (SELECT 1 FROM participants p
//         WHERE p.conversation_id = m.conversation_id AND p.user_id = $2)
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Fictional people in every student's copy of the lab.
const PEOPLE = ['Jamie Collins', 'Ella Novak', 'Noah Reid', 'Priya Shah', 'Sam Ortiz', 'Leo Brandt'];
// Other people's chats: [from, to, text]. Indexes into PEOPLE.
const CHATS = [
  [[1, 2, 'Can you keep a secret? I have a second interview at Fernway on Friday.'],
    [2, 1, 'No way. Are you actually leaving?'],
    [1, 2, 'If the offer is real, yes. Please do not mention it to Marta.'],
    [2, 1, 'My lips are sealed. Good luck!']],
  [[3, 4, 'Surprise party for Leo is on the 21st, 7pm at the Fox & Hound.'],
    [4, 3, 'Perfect. I will keep him busy until 6:45.'],
    [3, 4, 'Do NOT let him see the group chat.']],
  [[5, 1, 'Heads up: the staging admin account still uses the default password.'],
    [1, 5, 'Seriously? Fix it before the audit next week.'],
    [5, 1, 'On it. Also rotating the API keys tonight.']],
];
const MINE = [ // [fromIsMe, text] with Jamie
  [false, 'Hey! Welcome to Murmur 👋'],
  [true, 'Hi Jamie, testing this out.'],
  [false, 'Nice. Lunch on Thursday?'],
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    display_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) UNIQUE,
    password_hash VARCHAR(255),
    sandbox INT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS conversations (
    id SERIAL PRIMARY KEY,
    sandbox INT NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS participants (
    conversation_id INT NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    last_read_id INT NOT NULL DEFAULT 0,
    PRIMARY KEY (conversation_id, user_id)
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    conversation_id INT NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
    sender_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    sandbox INT NOT NULL,
    body VARCHAR(2000) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM messages_id_seq') < 70000) {
    await db.query(`SELECT setval('messages_id_seq', 70000 + floor(random() * 300)::int)`);
    await db.query(`SELECT setval('users_id_seq', 1200 + floor(random() * 100)::int)`);
  }
}

const msgView = (m) => ({ id: m.id, conversation_id: m.conversation_id, sender: { id: m.sender_id, display_name: m.sender_name }, body: m.body, created_at: m.created_at });
const MSG_SELECT = 'SELECT m.*, u.display_name AS sender_name FROM messages m JOIN users u ON u.id = m.sender_id';

(async () => {
  const lab = await createLab({
    database: 'murmur',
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
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, display_name: u.display_name, email: u.email } });
  const isParticipant = (convId, userId) => db.one('SELECT 1 FROM participants WHERE conversation_id = $1 AND user_id = $2', [convId, userId]);

  // Signup builds the student's world: their chat with Jamie is interleaved in
  // time with other people's chats, so message ids mix together.
  async function createAccount(c, { name, email, hash }) {
    const me = (await c.query('INSERT INTO users (display_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name, email, hash])).rows[0];
    await c.query('UPDATE users SET sandbox = id WHERE id = $1', [me.id]);
    const box = me.id;
    const ppl = [];
    for (const n of PEOPLE) ppl.push((await c.query("INSERT INTO users (display_name, sandbox, created_at) VALUES ($1,$2, now() - interval '200 days') RETURNING id", [n, box])).rows[0].id);
    const newConv = async (a, b) => {
      const conv = (await c.query('INSERT INTO conversations (sandbox) VALUES ($1) RETURNING id', [box])).rows[0].id;
      await c.query('INSERT INTO participants (conversation_id, user_id) VALUES ($1,$2), ($1,$3)', [conv, a, b]);
      return conv;
    };
    const queue = [];
    const mineConv = await newConv(me.id, ppl[0]);
    MINE.forEach(([fromMe, text], i) => queue.push({ conv: mineConv, from: fromMe ? me.id : ppl[0], text, order: i * 3 + 1 }));
    for (const [ci, chat] of CHATS.entries()) {
      const conv = await newConv(ppl[chat[0][0]], ppl[chat[0][1]]);
      chat.forEach(([from, , text], i) => queue.push({ conv, from: ppl[from], text, order: i * 3 + ci * 0.7 + crypto.randomInt(2) }));
    }
    queue.sort((x, y) => x.order - y.order);
    const n = queue.length;
    for (const [i, q] of queue.entries()) {
      await c.query("INSERT INTO messages (conversation_id, sender_id, sandbox, body, created_at) VALUES ($1,$2,$3,$4, now() - ($5 || ' minutes')::interval)",
        [q.conv, q.from, box, q.text, String((n - i) * 7)]);
    }
    // Jamie's last message is unread, so the notification bell has something in it.
    const lastJamie = (await c.query('SELECT max(id) AS id FROM messages WHERE conversation_id = $1 AND sender_id = $2', [mineConv, ppl[0]])).rows[0].id;
    await c.query('UPDATE participants SET last_read_id = $1 - 1 WHERE conversation_id = $2 AND user_id = $3', [lastJamie, mineConv, me.id]);
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.display_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Display name and a valid email are required.');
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
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: { id: req.user.id, display_name: req.user.display_name, email: req.user.email } }));

  app.get('/api/v1/conversations', auth, async (req, res) => {
    const rows = await db.all(`SELECT c.id,
        (SELECT json_build_object('id', u.id, 'display_name', u.display_name) FROM participants p2 JOIN users u ON u.id = p2.user_id
          WHERE p2.conversation_id = c.id AND p2.user_id <> $1 LIMIT 1) AS with_user,
        (SELECT json_build_object('id', m.id, 'body', m.body, 'created_at', m.created_at) FROM messages m
          WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
        (SELECT count(*) FROM messages m WHERE m.conversation_id = c.id AND m.id > p.last_read_id AND m.sender_id <> $1) AS unread
      FROM conversations c JOIN participants p ON p.conversation_id = c.id AND p.user_id = $1 ORDER BY c.id`, [req.user.id]);
    res.json({ conversations: rows });
  });

  app.get('/api/v1/conversations/:id/messages', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : 0;
    if (!id || !await isParticipant(id, req.user.id)) return fail(res, 404, 'Conversation not found.', 'not_found');
    const rows = await db.all(`${MSG_SELECT} WHERE m.conversation_id = $1 ORDER BY m.id`, [id]);
    await db.query('UPDATE participants SET last_read_id = GREATEST(last_read_id, $1) WHERE conversation_id = $2 AND user_id = $3',
      [rows.length ? rows[rows.length - 1].id : 0, id, req.user.id]);
    res.json({ messages: rows.map(msgView) });
  });

  app.post('/api/v1/conversations/:id/messages', auth, async (req, res) => {
    const id = /^\d{1,9}$/.test(req.params.id) ? Number(req.params.id) : 0;
    if (!id || !await isParticipant(id, req.user.id)) return fail(res, 404, 'Conversation not found.', 'not_found');
    const body = typeof (req.body || {}).body === 'string' ? req.body.body.trim() : '';
    if (!body) return fail(res, 422, 'Message cannot be empty.');
    if (body.length > 2000) return fail(res, 422, 'Message is too long (max 2000).');
    const m = await db.one('INSERT INTO messages (conversation_id, sender_id, sandbox, body) VALUES ($1,$2,$3,$4) RETURNING id', [id, req.user.id, req.user.sandbox, body]);
    res.status(201).json({ message: msgView(await db.one(`${MSG_SELECT} WHERE m.id = $1`, [m.id])) });
  });

  // One message: checked correctly.
  app.get('/api/v1/messages/:id', auth, async (req, res) => {
    const m = /^\d{1,9}$/.test(req.params.id) ? await db.one(`${MSG_SELECT} WHERE m.id = $1`, [Number(req.params.id)]) : null;
    if (!m || m.sandbox !== req.user.sandbox) return fail(res, 404, 'Message not found.', 'not_found');
    if (!await isParticipant(m.conversation_id, req.user.id)) return fail(res, 403, 'You are not part of this conversation.', 'forbidden');
    res.json({ message: msgView(m) });
  });

  // Notification bell: the latest messages you received, newest first.
  app.get('/api/v1/notifications', auth, async (req, res) => {
    const rows = await db.all(`SELECT m.id, m.id > p.last_read_id AS unread FROM messages m
      JOIN participants p ON p.conversation_id = m.conversation_id AND p.user_id = $1
      WHERE m.sender_id <> $1 ORDER BY m.id DESC LIMIT 10`, [req.user.id]);
    res.json({ message_ids: rows.map((r) => r.id), unread_message_ids: rows.filter((r) => r.unread).map((r) => r.id) });
  });

  // Many messages at once (used for notification previews).
  // ⚠ VULNERABLE (BOLA): no participant check. (The sandbox filter only keeps
  //    students apart.)
  app.post('/api/v1/messages/batch', auth, async (req, res) => {
    const ids = (req.body || {}).ids;
    if (!Array.isArray(ids) || !ids.length) return fail(res, 422, 'ids must be a non-empty array of message ids.');
    if (ids.length > 50) return fail(res, 422, 'At most 50 ids per request.');
    const clean = [...new Set(ids.map((x) => (Number.isSafeInteger(x) && x > 0 ? x : (typeof x === 'string' && /^\d{1,9}$/.test(x) ? Number(x) : null))))];
    if (clean.includes(null)) return fail(res, 422, 'ids must be numbers.');
    const rows = await db.all(`${MSG_SELECT} WHERE m.id = ANY($1::int[]) AND m.sandbox = $2 ORDER BY m.id`, [clean, req.user.sandbox]);
    const found = new Set(rows.map((r) => r.id));
    res.json({ messages: rows.map(msgView), missing: clean.filter((x) => !found.has(x)) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/inbox']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
