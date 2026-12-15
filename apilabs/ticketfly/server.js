'use strict';
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

(async () => {
  const lab = await createLab({
    database: 'ticketfly',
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
    CREATE TABLE IF NOT EXISTS events (
      id BIGSERIAL PRIMARY KEY,
      name TEXT NOT NULL,
      venue TEXT NOT NULL,
      city TEXT,
      event_date TIMESTAMPTZ NOT NULL,
      total_tickets INTEGER NOT NULL,
      tickets_available INTEGER NOT NULL,
      price_gbp NUMERIC(8,2) NOT NULL,
      description TEXT,
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS tickets (
      id BIGSERIAL PRIMARY KEY,
      event_id BIGINT REFERENCES events(id),
      seat_ref TEXT NOT NULL,
      status TEXT DEFAULT 'available',
      created_at TIMESTAMPTZ DEFAULT now()
    );
    CREATE TABLE IF NOT EXISTS reservations (
      id BIGSERIAL PRIMARY KEY,
      ticket_id BIGINT REFERENCES tickets(id),
      user_id BIGINT REFERENCES users(id),
      status TEXT DEFAULT 'held',
      expires_at TIMESTAMPTZ NOT NULL,
      created_at TIMESTAMPTZ DEFAULT now()
    );
  `);

  const userCount = await db.val('SELECT COUNT(*) FROM users');
  if (Number(userCount) === 0) {
    const SEEDS = [
      { name: 'Amy Clarke', email: 'amy@ticketfly.example', password: 'amyticket99' },
      { name: 'Ben Foster', email: 'ben@ticketfly.example', password: 'benticket88' },
      { name: 'Cleo Marsh', email: 'cleo@ticketfly.example', password: 'cleoticket77' },
    ];
    for (const u of SEEDS) {
      const hash = await bcrypt.hash(u.password, 10);
      await db.query('INSERT INTO users (name,email,password_hash) VALUES ($1,$2,$3)', [u.name, u.email, hash]);
    }
    const EVENTS = [
      { name: 'Neon Drift — UK Tour 2025', venue: 'O2 Arena', city: 'London', date: '2025-08-15T19:00:00Z', total: 100, price: 65.00, desc: 'Neon Drift performs their headline UK tour. Standing and seated available.' },
      { name: 'JavaConf 2025', venue: 'ExCeL London', city: 'London', date: '2025-09-10T09:00:00Z', total: 200, price: 299.00, desc: 'Annual Java developer conference. All sessions included.' },
      { name: 'Midnight Circuit — Club Night', venue: 'Fabric', city: 'London', date: '2025-07-20T23:00:00Z', total: 60, price: 20.00, desc: 'Underground electronic music. Doors at 11pm.' },
    ];
    for (const ev of EVENTS) {
      const e = await db.one('INSERT INTO events (name,venue,city,event_date,total_tickets,tickets_available,price_gbp,description) VALUES ($1,$2,$3,$4,$5,$6,$7,$8) RETURNING id', [ev.name, ev.venue, ev.city, ev.date, ev.total, ev.total, ev.price, ev.desc]);
      for (let i = 1; i <= ev.total; i++) {
        const row = i <= Math.floor(ev.total / 10) ? 'A' : i <= Math.floor(ev.total / 5) ? 'B' : 'GA';
        await db.query('INSERT INTO tickets (event_id,seat_ref,status) VALUES ($1,$2,$3)', [e.id, row + String(i).padStart(3, '0'), 'available']);
      }
    }
    await db.query("SELECT setval('users_id_seq', 1000, false)");
    await db.query("SELECT setval('events_id_seq', 1000, false)");
    await db.query("SELECT setval('tickets_id_seq', 1000, false)");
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

  app.get('/api/v1/events', async (req, res) => {
    const events = await db.all('SELECT * FROM events ORDER BY event_date', []);
    res.json({ events });
  });

  app.get('/api/v1/events/:id/tickets', async (req, res) => {
    const event = await db.one('SELECT * FROM events WHERE id=$1', [req.params.id]);
    if (!event) return fail(res, 404, 'Event not found', 'not_found');
    const tickets = await db.all("SELECT * FROM tickets WHERE event_id=$1 AND status='available' LIMIT 20", [event.id]);
    res.json({ event, tickets });
  });

  // VULNERABLE: no per-user reservation cap — a scalper can call this in a loop
  // across all ticket IDs, holding the whole venue with no payment required
  app.post('/api/v1/tickets/:id/reserve', auth, async (req, res) => {
    const ticket = await db.one("SELECT * FROM tickets WHERE id=$1 AND status='available'", [req.params.id]);
    if (!ticket) return fail(res, 409, 'Ticket not available', 'conflict');

    // No per-user limit check here — only checks the ticket itself is available
    await db.query("UPDATE tickets SET status='reserved' WHERE id=$1", [ticket.id]);
    await db.query('UPDATE events SET tickets_available=tickets_available-1 WHERE id=$1', [ticket.event_id]);
    const expiresAt = new Date(Date.now() + 15 * 60 * 1000);
    const reservation = await db.one('INSERT INTO reservations (ticket_id,user_id,status,expires_at) VALUES ($1,$2,$3,$4) RETURNING *', [ticket.id, req.claims.sub, 'held', expiresAt]);
    res.status(201).json({ reservation, ticket, expires_at: expiresAt });
  });

  app.get('/api/v1/reservations', auth, async (req, res) => {
    const reservations = await db.all('SELECT r.*,t.seat_ref,t.event_id,e.name AS event_name,e.price_gbp FROM reservations r LEFT JOIN tickets t ON t.id=r.ticket_id LEFT JOIN events e ON e.id=t.event_id WHERE r.user_id=$1 ORDER BY r.created_at DESC', [req.claims.sub]);
    res.json({ reservations });
  });

  app.delete('/api/v1/reservations/:id', auth, async (req, res) => {
    const r = await db.one('SELECT * FROM reservations WHERE id=$1 AND user_id=$2', [req.params.id, req.claims.sub]);
    if (!r) return fail(res, 404, 'Reservation not found', 'not_found');
    await db.query("UPDATE tickets SET status='available' WHERE id=$1", [r.ticket_id]);
    await db.query('UPDATE events SET tickets_available=tickets_available+1 WHERE id=(SELECT event_id FROM tickets WHERE id=$1)', [r.ticket_id]);
    await db.query('DELETE FROM reservations WHERE id=$1', [r.id]);
    res.json({ ok: true });
  });

  lab.spa(`${__dirname}/public`, ['/', '/login', '/signup', '/events', '/reservations', '/settings']);
  lab.listen();
})();
