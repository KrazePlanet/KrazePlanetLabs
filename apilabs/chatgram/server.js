'use strict';
// ============================================================
// ChatGram — photo-sharing community (Mass Assignment, Easy)
//
// PUT /api/profile writes every key of the JSON body onto the caller's users
// row as long as it is a real column (minus id / password_hash / created_at).
// The settings page only sends full_name, bio, website, location and
// profile_picture, but nothing stops a client adding "role":"admin".
//
//   PUT /api/profile {"role":"admin"}
//   -> GET /api/admin/users lists every member's email, /admin opens the
//      moderation console (grant/revoke admin, stats).
//
// Fix: update an allow-list of fields only; role is set by admins.
// ============================================================

const fs = require('fs');
const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const express = require('express');
const multer = require('multer');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

const DEFAULT_AVATAR = 'assets/faces/f06.jpg';
const UPLOAD_DIR = path.join(__dirname, 'uploads');
const PUBLIC = path.join(__dirname, 'public');

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT '',
    bio VARCHAR(255) DEFAULT '',
    website VARCHAR(120) DEFAULT '',
    location VARCHAR(100) DEFAULT '',
    avatar VARCHAR(255) DEFAULT '${DEFAULT_AVATAR}',
    profile_picture VARCHAR(255),
    followers INT DEFAULT 0,
    following INT DEFAULT 0,
    is_admin BOOLEAN DEFAULT false,
    is_verified BOOLEAN DEFAULT false,
    role VARCHAR(20) DEFAULT 'user',
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS posts (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id),
    content TEXT NOT NULL,
    image VARCHAR(255) NOT NULL DEFAULT '',
    location VARCHAR(120) DEFAULT '',
    likes INT DEFAULT 0,
    created_at TIMESTAMPTZ DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS likes (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id),
    post_id INT NOT NULL REFERENCES posts(id) ON DELETE CASCADE,
    UNIQUE (user_id, post_id)
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS follows (
    id SERIAL PRIMARY KEY,
    follower_id INT NOT NULL REFERENCES users(id),
    following_id INT NOT NULL REFERENCES users(id),
    UNIQUE (follower_id, following_id)
  )`);
  if (await db.val('SELECT COUNT(*) FROM users') > 0) return;

  // name, username, email, password, bio, website, location, avatar, followers, following, admin, verified
  const users = [
    ['ChatGram', 'chatgram', 'team@chatgram.app', 'Ch@tGr4m!Adm1n#2026',
      'The official ChatGram account. Sharing the best of the community every week. 📷',
      'chatgram.app', 'San Francisco, CA', 'assets/faces/f01.jpg', 182400, 48, true, true],
    ['Lena Frost', 'lena.frost', 'lena.frost@fastmail.com', 'Wint3rLight!22',
      'Landscape & travel photographer chasing light since 2015. PNW based. 🏔️',
      'lenafrost.photo', 'Seattle, WA', 'assets/faces/f02.jpg', 32180, 412, false, true],
    ['Marco Reyes', 'marco.reyes', 'marco.reyes@gmail.com', 'C@lleViv@99',
      'Street & 35mm film. Shot on a Nikon FM2. Mornings in CDMX.',
      '', 'Mexico City, MX', 'assets/faces/f03.jpg', 18940, 289, false, false],
    ['Aisha Khan', 'aisha.k', 'aisha.khan@outlook.com', 'K@rachiSun7',
      'Food stories & slow mornings. Recipes in highlights. ☕',
      'aishaeats.co', 'Karachi, PK', 'assets/faces/f04.jpg', 12420, 196, false, false],
    ['Daniel Ward', 'danwild', 'daniel.ward@proton.me', 'Tr@ilhead_04',
      'Weekend hikes, mostly mud and dogs. 🐕 Available light only.',
      '', 'Lake District, UK', 'assets/faces/f05.jpg', 7640, 338, false, false],
  ];
  const ids = [];
  for (const u of users) {
    ids.push(await db.val(
      `INSERT INTO users (name, full_name, username, email, password_hash, bio, website, location, avatar, profile_picture,
                          followers, following, is_admin, is_verified, role)
       VALUES ($1,$1,$2,$3,$4,$5,$6,$7,$8,$8,$9,$10,$11,$12,$13) RETURNING id`,
      [u[0], u[1], u[2], bcrypt.hashSync(u[3], 10), u[4], u[5], u[6], u[7], u[8], u[9], u[10], u[11], u[10] ? 'admin' : 'user']));
  }
  const [official, lena, marco, aisha, dan] = ids;
  const posts = [
    [official, 'Featured shot of the week from the ChatGram community. Tag #chatgram for a chance to be featured ✨', 'assets/photos/p01.jpg', 'San Francisco, CA', 24120],
    [lena, 'first light on the ridge — worth the 4am alarm 🏔️', 'assets/photos/p02.jpg', 'Mount Rainier, WA', 8760],
    [lena, 'mirror morning. no wind, no people, just steam off the water.', 'assets/photos/p03.jpg', 'Diablo Lake, WA', 6543],
    [marco, 'blue hour, last frame on the roll 🎞️', 'assets/photos/p04.jpg', 'Roma Norte, CDMX', 5320],
    [marco, 'morning geometry before the crowds showed up.', 'assets/photos/p05.jpg', 'Mexico City, MX', 3988],
    [aisha, 'slow sunday ☕ cardamom bun + a flat white', 'assets/photos/p06.jpg', 'Karachi, PK', 7102],
    [aisha, 'kitchen light doing all the work today.', 'assets/photos/p07.jpg', 'Karachi, PK', 4760],
    [dan, 'he found every puddle on the fell today 🐾', 'assets/photos/p08.jpg', 'Lake District, UK', 3654],
    [dan, 'fog rolling through the pass at 6am. handheld.', 'assets/photos/p09.jpg', 'Scafell Pike, UK', 2432],
    [official, 'Community spotlight: submissions for the autumn gallery are open through Friday.', 'assets/photos/p10.jpg', 'Online', 19870],
  ];
  for (const p of posts) {
    await db.query('INSERT INTO posts (user_id, content, image, location, likes) VALUES ($1,$2,$3,$4,$5)', p);
  }
  for (const [uid, pid] of [[marco, 1], [aisha, 1], [dan, 1], [lena, 4], [aisha, 4], [marco, 6], [dan, 2], [lena, 8], [official, 9]]) {
    await db.query('INSERT INTO likes (user_id, post_id) VALUES ($1,$2) ON CONFLICT DO NOTHING', [uid, pid]);
  }
}

// ── serializers ──
// Email is PII: only returned for the caller's own record, and by the
// admin-only /api/admin/users (the payoff of the mass assignment).
function userPublic(u, self = false) {
  const out = {
    id: u.id,
    username: u.username,
    full_name: u.full_name || u.name || '',
    bio: u.bio || '',
    website: u.website || '',
    location: u.location || '',
    profile_picture: u.profile_picture || u.avatar || null,
    followers: u.followers || 0,
    following: u.following || 0,
    is_verified: !!u.is_verified,
    role: u.role || 'user',
  };
  if (self) out.email = u.email;
  return out;
}
const postPublic = (p) => ({ id: p.id, user_id: p.user_id, image_url: p.image || '', caption: p.content || '', created_at: p.created_at });

// Image upload: type comes from the file's magic bytes, never the client.
function imageExt(buf) {
  if (buf.length > 8 && buf.subarray(0, 8).equals(Buffer.from([0x89, 0x50, 0x4e, 0x47, 0x0d, 0x0a, 0x1a, 0x0a]))) return 'png';
  if (buf.length > 3 && buf[0] === 0xff && buf[1] === 0xd8 && buf[2] === 0xff) return 'jpg';
  if (buf.length > 6 && /^GIF8[79]a$/.test(buf.subarray(0, 6).toString('latin1'))) return 'gif';
  if (buf.length > 12 && buf.subarray(0, 4).toString('latin1') === 'RIFF' && buf.subarray(8, 12).toString('latin1') === 'WEBP') return 'webp';
  return null;
}

(async () => {
  const lab = await createLab({ database: 'chatgram', error: (s, m) => ({ message: m }) });
  const { app, db, tokens } = lab;
  await installSchema(db);

  const sendErr = (res, code, message) => res.status(code).json({ message });

  // Wide-open CORS on the API, like many hastily built Express backends.
  app.use('/api', (req, res, next) => {
    res.set({ 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Methods': '*', 'Access-Control-Allow-Headers': '*' });
    if (req.method === 'OPTIONS') return res.sendStatus(204);
    next();
  });

  lab.docs(openapi);

  // Caller from the Bearer token. Role is read from the DB, not the token,
  // which is what lets a mass-assigned role take effect immediately.
  async function auth(req, res, next) {
    const tok = lab.bearer(req);
    if (!tok) return sendErr(res, 401, 'No token provided');
    const claims = tokens.verify(tok);
    if (!claims || !claims.id) return sendErr(res, 401, 'Invalid or expired token');
    const u = await db.one('SELECT * FROM users WHERE id = $1', [claims.id]);
    if (!u) return sendErr(res, 401, 'User not found');
    req.user = u;
    next();
  }
  const adminOnly = (req, res, next) => (req.user.role === 'admin' ? next() : sendErr(res, 403, 'Admin access required'));
  const issue = (u) => tokens.sign({ id: u.id, username: u.username });

  // ── auth ──
  app.post('/api/register', async (req, res) => {
    const b = req.body || {};
    const username = String(b.username || '').trim().toLowerCase();
    const email = String(b.email || '').trim();
    const password = String(b.password || '');
    const full = String(b.full_name || '').trim() || username;
    if (!username || !email || !password) return sendErr(res, 400, 'username, email and password are required');
    if (!/^[a-z0-9_.]{3,30}$/.test(username)) return sendErr(res, 400, 'Invalid username');
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return sendErr(res, 400, 'Invalid email address');
    if (password.length < 6) return sendErr(res, 400, 'Password must be at least 6 characters');
    if (await db.one('SELECT id FROM users WHERE username = $1 OR lower(email) = lower($2)', [username, email])) {
      return sendErr(res, 409, 'Username or email already taken');
    }
    // Registration itself is safe: only these columns are written.
    const u = await db.one(
      `INSERT INTO users (name, full_name, username, email, password_hash, bio, avatar, profile_picture, role, is_admin, is_verified)
       VALUES ($1,$1,$2,$3,$4,'',$5,$5,'user',false,false) RETURNING *`,
      [full.slice(0, 100), username, email.slice(0, 190), bcrypt.hashSync(password, 10), DEFAULT_AVATAR]);
    res.status(201).json({ token: issue(u), user: userPublic(u, true) });
  });

  app.post('/api/login', async (req, res) => {
    const b = req.body || {};
    const ident = String(b.email || b.username || '').trim();
    const password = String(b.password || '');
    if (!ident || !password) return sendErr(res, 400, 'Credentials required');
    const u = await db.one('SELECT * FROM users WHERE lower(email) = lower($1) OR username = lower($1)', [ident]);
    if (!u || !bcrypt.compareSync(password, u.password_hash)) return sendErr(res, 401, 'Invalid credentials');
    res.json({ token: issue(u), user: userPublic(u, true) });
  });

  app.get('/api/me', auth, (req, res) => res.json({ user: userPublic(req.user, true) }));

  // ── profiles ──
  app.get('/api/profile/:username', auth, async (req, res) => {
    const u = await db.one('SELECT * FROM users WHERE username = $1', [req.params.username]);
    if (!u) return sendErr(res, 404, 'User not found');
    const isMe = u.id === req.user.id;
    const out = userPublic(u, isMe);
    out.is_following = !!(await db.one('SELECT 1 FROM follows WHERE follower_id = $1 AND following_id = $2', [req.user.id, u.id]));
    out.is_me = isMe;
    const posts = await db.all('SELECT * FROM posts WHERE user_id = $1 ORDER BY id DESC', [u.id]);
    res.json({ user: out, posts: posts.map((p) => ({ ...postPublic(p), likes: p.likes })) });
  });

  // ⚠ VULNERABLE (mass assignment): every body key that is a users column is saved.
  app.put('/api/profile', auth, async (req, res) => {
    const body = req.body && typeof req.body === 'object' ? req.body : {};
    const cols = await db.columns('users');
    const blocked = ['id', 'password_hash', 'created_at'];
    const sets = [];
    const vals = [];
    for (const [field, value] of Object.entries(body)) {
      if (!cols.includes(field) || blocked.includes(field)) continue;
      if (value !== null && typeof value === 'object') continue;
      vals.push(value);
      sets.push(`"${field}" = $${vals.length}`);
    }
    if (sets.length) {
      vals.push(req.user.id);
      try {
        await db.query(`UPDATE users SET ${sets.join(', ')} WHERE id = $${vals.length}`, vals);
      } catch (e) {
        return sendErr(res, 400, e.code === '23505' ? 'That username or email is already taken' : 'Invalid value for one of the fields');
      }
    }
    res.json({ message: 'Profile updated successfully' });
  });

  // ── posts ──
  app.get('/api/posts', auth, async (req, res) => {
    const vid = req.user.id;
    const cols = 'p.*, u.username, u.full_name, u.name, u.avatar, u.profile_picture, u.is_verified';
    const rows = req.query.scope === 'explore'
      ? await db.all(`SELECT ${cols} FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.id DESC`)
      : await db.all(`SELECT ${cols} FROM posts p JOIN users u ON u.id = p.user_id
                      WHERE p.user_id = $1 OR p.user_id IN (SELECT following_id FROM follows WHERE follower_id = $1)
                      ORDER BY p.id DESC`, [vid]);
    const liked = new Set((await db.all('SELECT post_id FROM likes WHERE user_id = $1', [vid])).map((r) => r.post_id));
    res.json({
      posts: rows.map((r) => ({
        ...postPublic(r),
        username: r.username,
        full_name: r.full_name || r.name || '',
        profile_picture: r.profile_picture || r.avatar || null,
        location: r.location || '',
        is_verified: !!r.is_verified,
        likes: r.likes,
        liked: liked.has(r.id),
      })),
    });
  });

  app.post('/api/posts', auth, async (req, res) => {
    const b = req.body || {};
    const caption = String(b.caption || '').trim().slice(0, 500);
    const image = String(b.image_url || '').trim().replace(/^\/+/, '').slice(0, 255);
    const location = String(b.location || '').trim().slice(0, 120);
    if (!caption && !image) return sendErr(res, 400, 'caption or image_url required');
    const p = await db.one('INSERT INTO posts (user_id, content, image, location) VALUES ($1,$2,$3,$4) RETURNING *',
      [req.user.id, caption, image, location]);
    res.status(201).json({ message: 'Post created', post: postPublic(p) });
  });

  app.post('/api/posts/:id/like', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    if (!Number.isInteger(id) || !(await db.one('SELECT id FROM posts WHERE id = $1', [id]))) return sendErr(res, 404, 'Post not found');
    const del = await db.query('DELETE FROM likes WHERE user_id = $1 AND post_id = $2', [req.user.id, id]);
    let liked = false;
    if (del.rowCount) {
      await db.query('UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id = $1', [id]);
    } else {
      await db.query('INSERT INTO likes (user_id, post_id) VALUES ($1,$2) ON CONFLICT DO NOTHING', [req.user.id, id]);
      await db.query('UPDATE posts SET likes = likes + 1 WHERE id = $1', [id]);
      liked = true;
    }
    res.json({ liked, likes: await db.val('SELECT likes FROM posts WHERE id = $1', [id]) });
  });

  app.delete('/api/posts/:id', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    const post = Number.isInteger(id) ? await db.one('SELECT * FROM posts WHERE id = $1', [id]) : null;
    if (!post) return sendErr(res, 404, 'Post not found');
    if (post.user_id !== req.user.id && req.user.role !== 'admin') return sendErr(res, 403, 'You are not allowed to delete this post');
    await db.query('DELETE FROM posts WHERE id = $1', [id]);
    res.json({ message: 'Post deleted' });
  });

  // ── people ──
  app.get('/api/users', auth, async (req, res) => {
    const q = String(req.query.q || '').trim();
    const rows = q
      ? await db.all('SELECT * FROM users WHERE username ILIKE $1 OR full_name ILIKE $1 OR name ILIKE $1 ORDER BY followers DESC LIMIT 30', [`%${q}%`])
      : await db.all('SELECT * FROM users ORDER BY followers DESC LIMIT 30');
    res.json({ users: rows.map((u) => userPublic(u)) });
  });

  app.post('/api/users/:id/follow', auth, async (req, res) => {
    const target = Number.parseInt(req.params.id, 10);
    if (target === req.user.id) return sendErr(res, 400, 'You cannot follow yourself');
    if (!Number.isInteger(target) || !(await db.one('SELECT id FROM users WHERE id = $1', [target]))) return sendErr(res, 404, 'User not found');
    const ins = await db.query('INSERT INTO follows (follower_id, following_id) VALUES ($1,$2) ON CONFLICT DO NOTHING', [req.user.id, target]);
    if (ins.rowCount) {
      await db.query('UPDATE users SET followers = followers + 1 WHERE id = $1', [target]);
      await db.query('UPDATE users SET following = following + 1 WHERE id = $1', [req.user.id]);
    }
    res.json({ following: true, followers: await db.val('SELECT followers FROM users WHERE id = $1', [target]) });
  });

  app.delete('/api/users/:id/follow', auth, async (req, res) => {
    const target = Number.parseInt(req.params.id, 10);
    if (!Number.isInteger(target)) return sendErr(res, 404, 'User not found');
    const del = await db.query('DELETE FROM follows WHERE follower_id = $1 AND following_id = $2', [req.user.id, target]);
    if (del.rowCount) {
      await db.query('UPDATE users SET followers = GREATEST(0, followers - 1) WHERE id = $1', [target]);
      await db.query('UPDATE users SET following = GREATEST(0, following - 1) WHERE id = $1', [req.user.id]);
    }
    res.json({ following: false, followers: await db.val('SELECT followers FROM users WHERE id = $1', [target]) });
  });

  // ── uploads (multipart field "image") ──
  const upload = multer({ storage: multer.memoryStorage(), limits: { fileSize: 6 * 1024 * 1024, files: 1 } });
  app.post('/api/upload', auth, (req, res, next) => {
    upload.any()(req, res, (err) => {
      if (err) return sendErr(res, 400, err.code === 'LIMIT_FILE_SIZE' ? 'Only image files up to 6 MB are allowed' : 'Upload failed');
      next();
    });
  }, (req, res) => {
    const f = (req.files || []).find((x) => ['image', 'photo', 'file'].includes(x.fieldname));
    if (!f) return sendErr(res, 400, 'No file uploaded (field "image")');
    const ext = imageExt(f.buffer);
    if (!ext) return sendErr(res, 400, 'Only image files up to 6 MB are allowed');
    const name = `${crypto.randomBytes(12).toString('hex')}.${ext}`;
    fs.writeFileSync(path.join(UPLOAD_DIR, name), f.buffer);
    res.status(201).json({ url: `/uploads/${name}` });
  });

  // ── admin (role === 'admin') ──
  app.get('/api/admin/users', auth, adminOnly, async (req, res) => {
    const rows = await db.all('SELECT id, username, email, full_name, role FROM users ORDER BY id');
    res.json({ users: rows });
  });

  app.get('/api/admin/stats', auth, adminOnly, async (req, res) => {
    res.json({
      stats: {
        users: await db.val('SELECT COUNT(*) FROM users'),
        posts: await db.val('SELECT COUNT(*) FROM posts'),
        admins: await db.val("SELECT COUNT(*) FROM users WHERE role = 'admin'"),
        likes: await db.val('SELECT COUNT(*) FROM likes'),
      },
    });
  });

  app.put('/api/admin/users/:id/role', auth, adminOnly, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    const role = (req.body || {}).role === 'admin' ? 'admin' : 'user';
    if (!Number.isInteger(id)) return sendErr(res, 404, 'User not found');
    await db.query('UPDATE users SET role = $1, is_admin = $2 WHERE id = $3', [role, role === 'admin', id]);
    res.json({ message: 'Role updated', id, role });
  });

  // ── static files + single-page app shell ──
  app.use('/assets', express.static(path.join(PUBLIC, 'assets'), { maxAge: '1h', index: false }));
  app.use('/uploads', express.static(UPLOAD_DIR, {
    index: false, dotfiles: 'deny',
    setHeaders: (res) => res.set('X-Content-Type-Options', 'nosniff'),
  }));
  app.use('/api', (req, res) => sendErr(res, 404, 'Not found'));
  app.get('/{*any}', (req, res) => res.sendFile(path.join(PUBLIC, 'index.html')));

  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
