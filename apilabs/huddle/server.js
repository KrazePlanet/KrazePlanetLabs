'use strict';
// ============================================================
// Huddle - team chat
// (Broken Object Property Level Authorization: excessive data exposure, Easy-Medium)
//
// The People directory respects each member's privacy setting: if
// phone_visibility is "private", GET /api/v1/members leaves the phone out.
// The @mention autocomplete does not. Typing "@" in the message box calls
//     GET /api/v1/users/search?q=<text>
// which returns `SELECT *` rows: private phone numbers, personal email,
// date of birth, home address, last IP and the password hash, for everyone in
// the workspace. The dropdown only shows name and job title.
// No ID tampering: searching your own workspace is a normal feature.
//
// Fix: return memberView() from the search too (one serializer for every
// endpoint that returns another member).
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const TEAM = [
  { u: 'priya', name: 'Priya Desai', title: 'Head of Product', email: 'priya@{ws}.example', personal: 'priya.desai.home@mailbox.example', phone: '+44 7700 900231', vis: 'private', dob: '1986-03-14', addr: '14 Larch Road, Bristol BS6 5RT', status: '🎧 Deep work', admin: true },
  { u: 'tom', name: 'Tom Becker', title: 'Senior Engineer', email: 'tom@{ws}.example', personal: 'tbecker91@inboxly.example', phone: '+44 7700 900874', vis: 'private', dob: '1991-09-30', addr: 'Flat 3, 22 Canal Street, Manchester M1 3HE', status: '', admin: false },
  { u: 'aisha', name: 'Aisha Mensah', title: 'Designer', email: 'aisha@{ws}.example', personal: 'aisha.m.design@postbox.example', phone: '+44 7700 900518', vis: 'everyone', dob: '1995-12-05', addr: '7 Holly Mews, London E8 2PL', status: '🌴 Back Monday', admin: false },
  { u: 'liam', name: "Liam O'Connor", title: 'Customer Success', email: 'liam@{ws}.example', personal: 'liamoc@mailbox.example', phone: '+44 7700 900362', vis: 'private', dob: '1989-06-21', addr: '41 Abbey Road, Leeds LS5 3HF', status: '', admin: false },
  { u: 'mei', name: 'Mei Tanaka', title: 'Finance Manager', email: 'mei@{ws}.example', personal: 'mei.tanaka.uk@inboxly.example', phone: '+44 7700 900947', vis: 'private', dob: '1982-01-11', addr: '9 Orchard Close, Reading RG4 7AA', status: '📊 Month end', admin: false },
  { u: 'marco', name: 'Marco Rossi', title: 'Engineer', email: 'marco@{ws}.example', personal: 'marco.rossi.dev@postbox.example', phone: '+44 7700 900105', vis: 'everyone', dob: '1997-08-17', addr: '3 Station Approach, Brighton BN1 3XP', status: '', admin: false },
  { u: 'hannah', name: 'Hannah Brooks', title: 'People & Ops', email: 'hannah@{ws}.example', personal: 'hannahbrooks@mailbox.example', phone: '+44 7700 900689', vis: 'private', dob: '1979-04-02', addr: '58 Kingsway, Cardiff CF10 3AN', status: '', admin: true },
];
const CHANNELS = [
  ['general', 'Company-wide announcements and chatter', [
    [6, 'Morning all! Reminder that the office is closed on Friday for the deep clean.'],
    [0, 'Roadmap review moved to Thursday 2pm. @Tom Becker can you bring the API latency numbers?'],
    [1, 'Will do. p95 is down to 180ms since the cache change.'],
    [2, 'New brand colours are in Figma, feedback welcome before Wednesday 🎨'],
    [4, 'Expense reports for this month are due by the 28th please.'],
  ]],
  ['engineering', 'Builds, deploys and code reviews', [
    [1, 'Deploying the billing fix now, shout if anything looks odd.'],
    [5, 'Looks good on staging. @Priya Desai the export bug is fixed too.'],
    [0, 'Amazing, thank you both.'],
  ]],
  ['random', 'Non-work banter', [
    [3, 'Who keeps taking the good mug from the kitchen?'],
    [2, 'No comment.'],
    [5, 'Pub quiz team needs one more person on Thursday!'],
  ]],
];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    workspace_id INT,
    workspace_name VARCHAR(80),
    username VARCHAR(40) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    job_title VARCHAR(80) NOT NULL DEFAULT 'Team member',
    email VARCHAR(190) NOT NULL,
    personal_email VARCHAR(190),
    phone VARCHAR(30),
    phone_visibility VARCHAR(10) NOT NULL DEFAULT 'private',
    date_of_birth DATE,
    home_address VARCHAR(200),
    status_text VARCHAR(80) NOT NULL DEFAULT '',
    is_admin BOOLEAN NOT NULL DEFAULT false,
    password_hash VARCHAR(255) NOT NULL,
    last_seen_ip VARCHAR(45),
    last_seen_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  // A login account is the creator of its own workspace (workspace_id = id).
  await db.query('CREATE UNIQUE INDEX IF NOT EXISTS users_login_email ON users (email) WHERE workspace_id = id');
  await db.query(`CREATE TABLE IF NOT EXISTS channels (
    id SERIAL PRIMARY KEY,
    workspace_id INT NOT NULL,
    name VARCHAR(40) NOT NULL,
    topic VARCHAR(160) NOT NULL DEFAULT ''
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS messages (
    id SERIAL PRIMARY KEY,
    channel_id INT NOT NULL REFERENCES channels(id) ON DELETE CASCADE,
    author_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body VARCHAR(2000) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') < 2000) await db.query(`SELECT setval('users_id_seq', 2000 + floor(random() * 90)::int)`);
}

// The one safe view of another member (privacy setting honoured).
const memberView = (u) => ({
  id: u.id, username: u.username, full_name: u.full_name, job_title: u.job_title, email: u.email,
  phone: u.phone_visibility === 'everyone' ? u.phone : null, status_text: u.status_text, is_admin: u.is_admin,
});
const authorView = (u) => ({ id: u.id, full_name: u.full_name, username: u.username });

(async () => {
  const lab = await createLab({
    database: 'huddle',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);
  const teamHashes = TEAM.map(() => bcrypt.hashSync(crypto.randomBytes(12).toString('base64'), 10));

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1 AND workspace_id = id', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    db.query('UPDATE users SET last_seen_ip = $1, last_seen_at = now() WHERE id = $2', [req.clientIp.slice(0, 45), u.id]).catch(() => {});
    next();
  }
  const meView = (u) => ({
    id: u.id, username: u.username, full_name: u.full_name, job_title: u.job_title, email: u.email,
    phone: u.phone, phone_visibility: u.phone_visibility, status_text: u.status_text, workspace: u.workspace_name,
  });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });

  async function createAccount(c, { name, email, hash, company, ip }) {
    const slug = company.toLowerCase().replace(/[^a-z0-9]+/g, '').slice(0, 20) || 'team';
    const username = email.split('@')[0].replace(/[^a-z0-9._]/g, '').slice(0, 40) || 'me';
    const me = (await c.query(`INSERT INTO users (workspace_name, username, full_name, job_title, email, password_hash, is_admin, last_seen_ip, last_seen_at)
      VALUES ($1,$2,$3,'Founder',$4,$5,true,$6, now()) RETURNING *`, [company, username, name, email, hash, ip])).rows[0];
    await c.query('UPDATE users SET workspace_id = id WHERE id = $1', [me.id]);
    me.workspace_id = me.id;
    const ws = me.id;
    const ids = [];
    for (const [i, t] of TEAM.entries()) {
      ids.push((await c.query(`INSERT INTO users (workspace_id, workspace_name, username, full_name, job_title, email, personal_email, phone, phone_visibility,
          date_of_birth, home_address, status_text, is_admin, password_hash, last_seen_ip, last_seen_at, created_at)
        VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15, now() - ($16 || ' minutes')::interval, now() - ($17 || ' days')::interval) RETURNING id`,
      [ws, company, t.u, t.name, t.title, t.email.replace('{ws}', slug), t.personal, t.phone, t.vis, t.dob, t.addr, t.status, t.admin, teamHashes[i],
        `${81 + i}.${crypto.randomInt(1, 255)}.${crypto.randomInt(1, 255)}.${crypto.randomInt(1, 255)}`, String(5 + crypto.randomInt(300)), String(300 + i * 47)])).rows[0].id);
    }
    for (const [ci, [cname, topic, msgs]] of CHANNELS.entries()) {
      const cid = (await c.query('INSERT INTO channels (workspace_id, name, topic) VALUES ($1,$2,$3) RETURNING id', [ws, cname, topic])).rows[0].id;
      for (const [k, [author, body]] of msgs.entries()) {
        await c.query("INSERT INTO messages (channel_id, author_id, body, created_at) VALUES ($1,$2,$3, now() - ($4 || ' minutes')::interval)",
          [cid, ids[author], body, String((ci + 1) * 200 - k * 23)]);
      }
    }
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const company = String(b.workspace || b.company || '').trim();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid work email are required.');
    if (!company) return fail(res, 422, 'Workspace name is required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1 AND workspace_id = id', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createAccount(c, { name: name.slice(0, 100), email, hash: bcrypt.hashSync(password, 10), company: company.slice(0, 80), ip: req.clientIp.slice(0, 45) }));
    res.status(201).json(session(me));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1 AND workspace_id = id', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));
  app.patch('/api/v1/me', auth, async (req, res) => {
    const b = req.body || {};
    const u = req.user;
    const name = b.full_name === undefined ? u.full_name : String(b.full_name).trim().slice(0, 100);
    const title = b.job_title === undefined ? u.job_title : String(b.job_title).trim().slice(0, 80);
    const phone = b.phone === undefined ? u.phone : (String(b.phone).trim().slice(0, 30) || null);
    const vis = b.phone_visibility === undefined ? u.phone_visibility : String(b.phone_visibility);
    const status = b.status_text === undefined ? u.status_text : String(b.status_text).slice(0, 80);
    if (!name || !title) return fail(res, 422, 'Name and job title cannot be empty.');
    if (!['everyone', 'private'].includes(vis)) return fail(res, 422, 'phone_visibility must be "everyone" or "private".');
    if (phone && !/^[+0-9 ()-]{6,30}$/.test(phone)) return fail(res, 422, 'That does not look like a phone number.');
    const out = await db.one('UPDATE users SET full_name=$1, job_title=$2, phone=$3, phone_visibility=$4, status_text=$5 WHERE id=$6 RETURNING *', [name, title, phone, vis, status, u.id]);
    res.json({ user: meView(out) });
  });

  const toId = (v) => (/^\d{1,9}$/.test(String(v)) ? Number(v) : null);

  // People directory: safe view, private phones hidden.
  app.get('/api/v1/members', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM users WHERE workspace_id = $1 ORDER BY full_name', [req.user.workspace_id]);
    res.json({ members: rows.map(memberView) });
  });
  app.get('/api/v1/members/:id', auth, async (req, res) => {
    const id = toId(req.params.id);
    const u = id && await db.one('SELECT * FROM users WHERE id = $1 AND workspace_id = $2', [id, req.user.workspace_id]);
    if (!u) return fail(res, 404, 'Member not found.', 'not_found');
    res.json({ member: memberView(u) });
  });

  // @mention autocomplete.
  // ⚠ VULNERABLE (BOPLA / excessive data exposure): returns raw users rows
  //    (SELECT *) instead of memberView(), ignoring phone_visibility and
  //    leaking every private column. The UI only reads full_name/job_title.
  app.get('/api/v1/users/search', auth, async (req, res) => {
    const q = String(req.query.q || '').trim();
    if (!q) return fail(res, 422, 'q is required.');
    if (q.length > 50) return fail(res, 422, 'q is too long.');
    const like = '%' + q.replace(/[\\%_]/g, (c) => '\\' + c) + '%';
    const rows = await db.all(`SELECT * FROM users WHERE workspace_id = $1 AND (full_name ILIKE $2 OR username ILIKE $2)
      ORDER BY full_name LIMIT 8`, [req.user.workspace_id, like]);
    res.json({ users: rows });
  });

  app.get('/api/v1/channels', auth, async (req, res) => {
    const rows = await db.all(`SELECT ch.*, (SELECT count(*) FROM messages m WHERE m.channel_id = ch.id) AS message_count
      FROM channels ch WHERE ch.workspace_id = $1 ORDER BY ch.id`, [req.user.workspace_id]);
    res.json({ channels: rows.map((c) => ({ id: c.id, name: c.name, topic: c.topic, message_count: c.message_count })) });
  });
  async function channel(req, res, next) {
    const id = toId(req.params.id);
    const c = id && await db.one('SELECT * FROM channels WHERE id = $1 AND workspace_id = $2', [id, req.user.workspace_id]);
    if (!c) return fail(res, 404, 'Channel not found.', 'not_found');
    req.channel = c;
    next();
  }
  const msgView = (m) => ({ id: m.id, channel_id: m.channel_id, body: m.body, created_at: m.created_at, author: authorView({ id: m.author_id, full_name: m.full_name, username: m.username }) });
  app.get('/api/v1/channels/:id/messages', auth, channel, async (req, res) => {
    const rows = await db.all(`SELECT m.*, u.full_name, u.username FROM messages m JOIN users u ON u.id = m.author_id
      WHERE m.channel_id = $1 ORDER BY m.created_at DESC, m.id DESC LIMIT 100`, [req.channel.id]);
    res.json({ channel: { id: req.channel.id, name: req.channel.name, topic: req.channel.topic }, messages: rows.reverse().map(msgView) });
  });
  app.post('/api/v1/channels/:id/messages', auth, channel, async (req, res) => {
    const body = String((req.body || {}).body || '').trim();
    if (!body) return fail(res, 422, 'Message cannot be empty.');
    if (body.length > 2000) return fail(res, 422, 'Messages are limited to 2000 characters.');
    if (await db.val('SELECT count(*) FROM messages WHERE author_id = $1', [req.user.id]) >= 300) return fail(res, 422, 'Message limit reached.');
    const m = await db.one('INSERT INTO messages (channel_id, author_id, body) VALUES ($1,$2,$3) RETURNING *', [req.channel.id, req.user.id, body]);
    res.status(201).json({ message: msgView({ ...m, full_name: req.user.full_name, username: req.user.username }) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/chat', '/people', '/profile']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
