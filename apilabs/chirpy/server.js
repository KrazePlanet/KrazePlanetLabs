'use strict';
// ============================================================
// Chirpy - neighbourhood community board
// (Broken Object Property Level Authorization: excessive data exposure, Easy)
//
// The feed and post endpoints return a small public author object
// (username, display name, avatar colour). The comments endpoint does not:
//     GET /api/v1/posts/{id}/comments
// joins users and serializes the whole row with row_to_json(u), so every
// comment carries its author's email, phone, date of birth, password hash,
// last login IP ... The web page only draws the name, so nothing looks wrong
// until you read the raw JSON. No ID tampering is needed: these are comments
// every member is allowed to read.
//
// Fix: build the author object from an allow-list of public fields, the same
// publicUser() the feed already uses.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Fictional neighbours created in every student's own community.
const NEIGHBOURS = [
  { username: 'maya.r', name: 'Maya Robinson', email: 'maya.robinson@mailbox.example', phone: '+44 7700 900412', dob: '1988-04-17', ip: '81.2.69.142', role: 'moderator' },
  { username: 'dev_patel', name: 'Dev Patel', email: 'devpatel84@inboxly.example', phone: '+44 7700 900876', dob: '1984-11-02', ip: '86.14.201.33', role: 'member' },
  { username: 'oldtownjoe', name: 'Joe Hartley', email: 'joe.hartley@postbox.example', phone: '+44 7700 900129', dob: '1957-02-28', ip: '92.40.176.8', role: 'member' },
  { username: 'lena_bakes', name: 'Lena Novak', email: 'lena.novak@mailbox.example', phone: '+44 7700 900553', dob: '1993-07-09', ip: '109.150.22.71', role: 'member' },
  { username: 'sam.k', name: 'Samira Khan', email: 'samira.k@inboxly.example', phone: '+44 7700 900690', dob: '2001-01-23', ip: '82.132.214.5', role: 'member' },
];
// [author index, body, hours ago, comments: [author index, body]]
const POSTS = [
  [0, 'Reminder: the Elm Street summer fair is this Saturday from 11am. We still need two volunteers for the cake stall!', 30, [
    [3, 'I can do the morning shift and bring two trays of brownies.'],
    [4, 'Count me in for the afternoon.'],
    [2, 'Will the road be closed again? Need to get the car out by 10.'],
    [0, 'Closed from 10:30, Joe - you should be fine.'],
  ]],
  [1, 'Has anyone else lost their internet this morning? Whole street seems to be down.', 20, [
    [2, 'Same here. The engineer van is outside number 14.'],
    [4, 'Back up for me now.'],
  ]],
  [3, 'Free sourdough starter to a good home - message me and I will leave a jar on the porch.', 12, [
    [1, 'Yes please! I have killed three of these already...'],
    [0, 'Lena you are a star.'],
  ]],
  [2, 'Lost cat: grey tabby called Pickles, last seen near the allotments. Very friendly, wearing a red collar.', 7, [
    [4, 'I think I saw a grey cat by the bus stop around 8pm.'],
    [3, 'Sharing with the school parents group now.'],
    [1, 'Will keep an eye out on my run tomorrow.'],
  ]],
  [4, 'Looking for a reliable plumber, ideally someone who has done work on the older terraces. Recommendations?', 3, [
    [2, 'Hartley & Sons, my nephew. Tell him I sent you.'],
    [0, 'We used FlowRight last year, very tidy work.'],
  ]],
];
const COLOURS = ['#f97316', '#0ea5e9', '#22c55e', '#a855f7', '#e11d48', '#eab308', '#14b8a6'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    community_id INT,
    username VARCHAR(40) NOT NULL,
    display_name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(30),
    date_of_birth DATE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'member',
    avatar_color VARCHAR(9) NOT NULL DEFAULT '#f97316',
    bio VARCHAR(200) NOT NULL DEFAULT '',
    last_login_ip VARCHAR(45),
    last_login_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  // A login account is the owner of its own community (community_id = id).
  await db.query('CREATE UNIQUE INDEX IF NOT EXISTS users_login_email ON users (email) WHERE community_id = id');
  await db.query(`CREATE TABLE IF NOT EXISTS posts (
    id SERIAL PRIMARY KEY,
    community_id INT NOT NULL,
    author_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body VARCHAR(1000) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS comments (
    id SERIAL PRIMARY KEY,
    post_id INT NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    author_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    body VARCHAR(500) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT last_value FROM users_id_seq') < 1000) await db.query(`SELECT setval('users_id_seq', 1000 + floor(random() * 80)::int)`);
  if (await db.val('SELECT last_value FROM posts_id_seq') < 300) await db.query(`SELECT setval('posts_id_seq', 300 + floor(random() * 40)::int)`);
}

const publicUser = (u) => ({ id: u.id, username: u.username, display_name: u.display_name, avatar_color: u.avatar_color });

(async () => {
  const lab = await createLab({
    database: 'chirpy',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  // Neighbours get real-looking bcrypt hashes of random passwords (computed once).
  const neighbourHashes = NEIGHBOURS.map(() => bcrypt.hashSync(crypto.randomBytes(12).toString('base64'), 10));

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1 AND community_id = id', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const meView = (u) => ({ id: u.id, username: u.username, display_name: u.display_name, email: u.email, avatar_color: u.avatar_color, bio: u.bio });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });

  async function createAccount(c, { username, name, email, hash, ip }) {
    const colour = COLOURS[crypto.randomInt(COLOURS.length)];
    const me = (await c.query(`INSERT INTO users (username, display_name, email, password_hash, avatar_color, last_login_ip, last_login_at)
      VALUES ($1,$2,$3,$4,$5,$6, now()) RETURNING *`, [username, name, email, hash, colour, ip])).rows[0];
    await c.query('UPDATE users SET community_id = id WHERE id = $1', [me.id]);
    me.community_id = me.id;
    const box = me.id;
    const ids = [];
    for (const [i, n] of NEIGHBOURS.entries()) {
      ids.push((await c.query(`INSERT INTO users (community_id, username, display_name, email, phone, date_of_birth, password_hash, role, avatar_color, last_login_ip, last_login_at, created_at)
        VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10, now() - ($11 || ' hours')::interval, now() - ($12 || ' days')::interval) RETURNING id`,
      [box, n.username, n.name, n.email, n.phone, n.dob, neighbourHashes[i], n.role, COLOURS[i], n.ip, String(1 + crypto.randomInt(40)), String(200 + i * 61)])).rows[0].id);
    }
    for (const [author, body, hoursAgo, comments] of POSTS) {
      const pid = (await c.query("INSERT INTO posts (community_id, author_id, body, created_at) VALUES ($1,$2,$3, now() - ($4 || ' hours')::interval) RETURNING id",
        [box, ids[author], body, String(hoursAgo)])).rows[0].id;
      for (const [k, [ca, cbody]] of comments.entries()) {
        await c.query("INSERT INTO comments (post_id, author_id, body, created_at) VALUES ($1,$2,$3, now() - ($4 || ' minutes')::interval)",
          [pid, ids[ca], cbody, String(hoursAgo * 60 - (k + 1) * 17)]);
      }
    }
    return me;
  }

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.display_name || b.name || '').trim();
    const username = String(b.username || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Display name and a valid email are required.');
    if (!/^[A-Za-z0-9._]{3,30}$/.test(username)) return fail(res, 422, 'Username must be 3-30 letters, numbers, dots or underscores.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1 AND community_id = id', [email])) return fail(res, 409, 'An account with this email already exists.');
    const me = await db.tx((c) => createAccount(c, { username, name: name.slice(0, 80), email, hash: bcrypt.hashSync(password, 10), ip: req.clientIp.slice(0, 45) }));
    res.status(201).json(session(me));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1 AND community_id = id', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    await db.query('UPDATE users SET last_login_ip = $1, last_login_at = now() WHERE id = $2', [req.clientIp.slice(0, 45), u.id]);
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));
  app.patch('/api/v1/me', auth, async (req, res) => {
    const b = req.body || {};
    const name = b.display_name === undefined ? req.user.display_name : String(b.display_name).trim().slice(0, 80);
    const bio = b.bio === undefined ? req.user.bio : String(b.bio).slice(0, 200);
    if (!name) return fail(res, 422, 'Display name cannot be empty.');
    const u = await db.one('UPDATE users SET display_name = $1, bio = $2 WHERE id = $3 RETURNING *', [name, bio, req.user.id]);
    res.json({ user: meView(u) });
  });

  const toId = (v) => (/^\d{1,9}$/.test(String(v)) ? Number(v) : null);
  const postView = (p) => ({
    id: p.id, body: p.body, created_at: p.created_at, comment_count: Number(p.comment_count || 0),
    author: publicUser({ id: p.author_id, username: p.username, display_name: p.display_name, avatar_color: p.avatar_color }),
  });
  const POST_SQL = `SELECT p.*, u.username, u.display_name, u.avatar_color,
      (SELECT count(*) FROM comments c WHERE c.post_id = p.id) AS comment_count
    FROM posts p JOIN users u ON u.id = p.author_id`;

  // Feed: safe author object.
  app.get('/api/v1/posts', auth, async (req, res) => {
    const rows = await db.all(`${POST_SQL} WHERE p.community_id = $1 ORDER BY p.created_at DESC LIMIT 50`, [req.user.community_id]);
    res.json({ posts: rows.map(postView) });
  });
  app.post('/api/v1/posts', auth, async (req, res) => {
    const body = String((req.body || {}).body || '').trim();
    if (!body) return fail(res, 422, 'Write something first.');
    if (body.length > 1000) return fail(res, 422, 'Posts are limited to 1000 characters.');
    if (await db.val('SELECT count(*) FROM posts WHERE author_id = $1', [req.user.id]) >= 30) return fail(res, 422, 'Post limit reached (30).');
    const p = await db.one('INSERT INTO posts (community_id, author_id, body) VALUES ($1,$2,$3) RETURNING id', [req.user.community_id, req.user.id, body]);
    res.status(201).json({ post: postView(await db.one(`${POST_SQL} WHERE p.id = $1`, [p.id])) });
  });
  app.get('/api/v1/posts/:id', auth, async (req, res) => {
    const id = toId(req.params.id);
    const p = id && await db.one(`${POST_SQL} WHERE p.id = $1 AND p.community_id = $2`, [id, req.user.community_id]);
    if (!p) return fail(res, 404, 'Post not found.', 'not_found');
    res.json({ post: postView(p) });
  });

  // Comments on a post.
  // ⚠ VULNERABLE (BOPLA / excessive data exposure): the author is the whole
  //    users row (row_to_json(u)) instead of publicUser(). The page only shows
  //    display_name and avatar_color; the JSON carries everything.
  app.get('/api/v1/posts/:id/comments', auth, async (req, res) => {
    const id = toId(req.params.id);
    const p = id && await db.one('SELECT id FROM posts WHERE id = $1 AND community_id = $2', [id, req.user.community_id]);
    if (!p) return fail(res, 404, 'Post not found.', 'not_found');
    const rows = await db.all(`SELECT c.id, c.post_id, c.body, c.created_at, row_to_json(u) AS author
      FROM comments c JOIN users u ON u.id = c.author_id WHERE c.post_id = $1 ORDER BY c.created_at, c.id`, [p.id]);
    res.json({ comments: rows });
  });
  app.post('/api/v1/posts/:id/comments', auth, async (req, res) => {
    const id = toId(req.params.id);
    const p = id && await db.one('SELECT id FROM posts WHERE id = $1 AND community_id = $2', [id, req.user.community_id]);
    if (!p) return fail(res, 404, 'Post not found.', 'not_found');
    const body = String((req.body || {}).body || '').trim();
    if (!body) return fail(res, 422, 'Write a comment first.');
    if (body.length > 500) return fail(res, 422, 'Comments are limited to 500 characters.');
    if (await db.val('SELECT count(*) FROM comments WHERE author_id = $1', [req.user.id]) >= 100) return fail(res, 422, 'Comment limit reached.');
    const c = await db.one('INSERT INTO comments (post_id, author_id, body) VALUES ($1,$2,$3) RETURNING id, post_id, body, created_at', [p.id, req.user.id, body]);
    res.status(201).json({ comment: { ...c, author: publicUser(req.user) } });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/feed', '/post', '/settings']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
