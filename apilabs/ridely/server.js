'use strict';
// ============================================================
// Ridely - ride hailing
// (Broken Object Property Level Authorization: excessive data exposure, Medium)
//
// Booking, ride details and ride history all embed a small, safe driver card:
// first name, rating, car and plate. Riders call drivers through a masked
// proxy number. But while a ride is live, the ride page polls
//     GET /api/v1/rides/{id}/track
// and that endpoint embeds the driver as row_to_json(d): the full driver
// record, with legal name, personal phone, home address, date of birth,
// licence number, payout account, background check and complaint history.
// The ride is the rider's own (owner-checked), so no ID tampering is needed;
// the student only has to book a ride and watch the live-tracking calls.
//
// Fix: build the tracking payload from driverCard() like every other endpoint.
// ============================================================

const path = require('path');
const crypto = require('crypto');
const bcrypt = require('bcryptjs');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Fictional drivers, the same fleet for every rider.
const DRIVERS = [
  ['Daniel', 'Daniel James Okoro', 4.92, 3184, 'Toyota', 'Prius', 'Silver', 'LK21 XRT', '+44 7700 900315', '27 Cranbrook Road, Ilford IG1 4PU', '1987-05-19', 'OKORO805197DJ9XK', 'Barclays ****4417', 'clear', [], 'Top 5% for rider rating in 2026.'],
  ['Sofia', 'Sofia Elena Marin', 4.97, 5210, 'Kia', 'Niro EV', 'White', 'YD70 KPB', '+44 7700 900742', 'Flat 12, 88 Lordship Lane, London SE22 8HF', '1991-10-03', 'MARIN910031SE8PQ', 'Monzo ****0926', 'clear', [], ''],
  ['Imran', 'Imran Ali Chaudhry', 4.71, 1890, 'Skoda', 'Octavia', 'Black', 'BV19 HWM', '+44 7700 900588', '5 Fernhill Close, Slough SL3 7JD', '1979-02-27', 'CHAUD702279IA4LM', 'HSBC ****3381', 'clear',
    [{ date: '2026-09-14', category: 'route', summary: 'Rider says longer route was taken; fare partially refunded.' }], 'Second route complaint in 6 months, monitor.'],
  ['Grace', 'Grace Wanjiru Kamau', 4.88, 2675, 'Tesla', 'Model 3', 'Blue', 'EF22 TLA', '+44 7700 900164', '19 Albion Street, Croydon CR0 2RN', '1994-07-08', 'KAMAU947088GW2RT', 'Starling ****7750', 'clear', [], ''],
  ['Pawel', 'Pawel Marek Nowak', 4.63, 940, 'Ford', 'Galaxy', 'Grey', 'MA68 PNW', '+44 7700 900803', '63 Garratt Lane, London SW18 4DU', '1983-12-15', 'NOWAK812153PM7ZY', 'Santander ****2208', 'consider',
    [{ date: '2026-07-02', category: 'conduct', summary: 'Rider reported rude behaviour after a cancelled stop.' }, { date: '2026-11-21', category: 'vehicle', summary: 'Air conditioning not working, rider uncomfortable.' }],
    'Background check returned "consider" (old speeding conviction) - approved by ops lead.'],
];
const PLACES = [
  { id: 'home', name: 'Home', address: '22 Example Street, London N1 7AA' },
  { id: 'office', name: 'Office', address: '1 Canal Side Walk, London N1C 4AQ' },
  { id: 'kings-cross', name: "King's Cross Station", address: 'Euston Road, London N1 9AL' },
  { id: 'heathrow-t5', name: 'Heathrow Terminal 5', address: 'Wallis Road, Hounslow TW6 2GA' },
  { id: 'gym', name: 'Gym', address: '200 Pentonville Road, London N1 9JP' },
  { id: 'southbank', name: 'Southbank Centre', address: 'Belvedere Road, London SE1 8XX' },
];
const FARES = { 'heathrow-t5': 46.5 };
// Ride timeline (seconds after booking).
const ARRIVING = 45;
const STARTED = 90;
const DONE = 240;

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS drivers (
    id SERIAL PRIMARY KEY,
    first_name VARCHAR(40) NOT NULL,
    legal_name VARCHAR(100) NOT NULL,
    rating NUMERIC(3,2) NOT NULL,
    trips_completed INT NOT NULL,
    vehicle_make VARCHAR(40) NOT NULL,
    vehicle_model VARCHAR(40) NOT NULL,
    vehicle_colour VARCHAR(20) NOT NULL,
    plate VARCHAR(12) NOT NULL,
    personal_phone VARCHAR(30) NOT NULL,
    home_address VARCHAR(200) NOT NULL,
    date_of_birth DATE NOT NULL,
    licence_number VARCHAR(20) NOT NULL,
    payout_account VARCHAR(40) NOT NULL,
    background_check VARCHAR(12) NOT NULL,
    complaints JSONB NOT NULL DEFAULT '[]',
    ops_notes VARCHAR(300) NOT NULL DEFAULT '',
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  await db.query(`CREATE TABLE IF NOT EXISTS rides (
    id SERIAL PRIMARY KEY,
    rider_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    driver_id INT NOT NULL REFERENCES drivers(id),
    pickup VARCHAR(30) NOT NULL,
    dropoff VARCHAR(30) NOT NULL,
    fare NUMERIC(8,2) NOT NULL,
    requested_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    cancelled_at TIMESTAMPTZ,
    rating INT
  )`);
  if (!await db.val('SELECT count(*) FROM drivers')) {
    if (await db.val('SELECT last_value FROM drivers_id_seq') < 700) await db.query(`SELECT setval('drivers_id_seq', 700 + floor(random() * 200)::int)`);
    for (const [i, d] of DRIVERS.entries()) {
      await db.query(`INSERT INTO drivers (first_name, legal_name, rating, trips_completed, vehicle_make, vehicle_model, vehicle_colour, plate, personal_phone,
          home_address, date_of_birth, licence_number, payout_account, background_check, complaints, ops_notes, created_at)
        VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16, now() - ($17 || ' days')::interval)`,
      [...d.slice(0, 14), JSON.stringify(d[14]), d[15], String(400 + i * 133)]);
    }
  }
  if (await db.val('SELECT last_value FROM rides_id_seq') < 88000) await db.query(`SELECT setval('rides_id_seq', 88000 + floor(random() * 2000)::int)`);
}

const PROXY = '+44 20 3870 1100';
const driverCard = (d) => ({
  id: d.id, first_name: d.first_name, rating: Number(d.rating), trips_completed: d.trips_completed,
  vehicle: { make: d.vehicle_make, model: d.vehicle_model, colour: d.vehicle_colour, plate: d.plate },
  contact_number: PROXY,
});
function stage(r) {
  if (r.cancelled_at) return 'cancelled';
  const s = (Date.now() - new Date(r.requested_at).getTime()) / 1000;
  if (s < ARRIVING) return 'driver_assigned';
  if (s < STARTED) return 'arriving';
  if (s < DONE) return 'in_progress';
  return 'completed';
}
const place = (id) => PLACES.find((p) => p.id === id);
function rideView(r, driver) {
  return {
    id: r.id, status: stage(r), pickup: place(r.pickup), dropoff: place(r.dropoff), fare: Number(r.fare), currency: 'GBP',
    requested_at: r.requested_at, rating: r.rating, driver,
  };
}

(async () => {
  const lab = await createLab({
    database: 'ridely',
    error: (status, message, type = 'invalid_request') => ({ error: { type, message } }),
  });
  const { app, db, tokens, fail } = lab;
  await installSchema(db);

  app.use('/api', (req, res, next) => { res.set('Cache-Control', 'no-store'); next(); });
  lab.docs(openapi);

  async function auth(req, res, next) {
    const claims = tokens.verify(lab.bearer(req) || '');
    const u = claims && claims.sub ? await db.one('SELECT * FROM users WHERE id = $1', [claims.sub]) : null;
    if (!u) return fail(res, 401, 'Sign in first.', 'unauthorized');
    req.user = u;
    next();
  }
  const meView = (u) => ({ id: u.id, full_name: u.full_name, email: u.email });
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: meView(u) });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one('INSERT INTO users (full_name, email, password_hash) VALUES ($1,$2,$3) RETURNING *', [name.slice(0, 100), email, bcrypt.hashSync(password, 10)]);
    res.status(201).json(session(u));
  });
  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });
  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));
  app.get('/api/v1/me', auth, (req, res) => res.json({ user: meView(req.user) }));

  const toId = (v) => (/^\d{1,9}$/.test(String(v)) ? Number(v) : null);
  const fareFor = (a, b) => FARES[a] || FARES[b] || Number((9.5 + ((a.length * 7 + b.length * 3) % 9) * 1.35).toFixed(2));

  app.get('/api/v1/places', auth, (req, res) => res.json({ places: PLACES }));
  app.get('/api/v1/quote', auth, (req, res) => {
    const a = String(req.query.pickup || '');
    const b = String(req.query.dropoff || '');
    if (!place(a) || !place(b) || a === b) return fail(res, 422, 'Choose two different places.');
    res.json({ fare: fareFor(a, b), currency: 'GBP', eta_minutes: 3 });
  });

  async function activeRide(userId) {
    const rows = await db.all("SELECT * FROM rides WHERE rider_id = $1 AND cancelled_at IS NULL AND requested_at > now() - ($2 || ' seconds')::interval ORDER BY id DESC", [userId, String(DONE)]);
    return rows[0] || null;
  }

  app.post('/api/v1/rides', auth, async (req, res) => {
    const b = req.body || {};
    const a = String(b.pickup || '');
    const d = String(b.dropoff || '');
    if (!place(a) || !place(d) || a === d) return fail(res, 422, 'Choose two different places.');
    if (await activeRide(req.user.id)) return fail(res, 409, 'You already have a ride in progress.', 'conflict');
    if (await db.val("SELECT count(*) FROM rides WHERE rider_id = $1 AND requested_at > now() - interval '1 day'", [req.user.id]) >= 40) return fail(res, 429, 'Daily ride limit reached.', 'rate_limited');
    // Rotate through the fleet so each new ride gets a different driver.
    const n = await db.val('SELECT count(*) FROM rides WHERE rider_id = $1', [req.user.id]);
    const driver = await db.one('SELECT * FROM drivers ORDER BY id OFFSET $1 LIMIT 1', [(n + req.user.id) % DRIVERS.length]);
    const r = await db.one('INSERT INTO rides (rider_id, driver_id, pickup, dropoff, fare) VALUES ($1,$2,$3,$4,$5) RETURNING *', [req.user.id, driver.id, a, d, fareFor(a, d)]);
    res.status(201).json({ ride: rideView(r, driverCard(driver)) });
  });

  app.get('/api/v1/rides', auth, async (req, res) => {
    const rows = await db.all('SELECT r.*, row_to_json(d) AS d FROM rides r JOIN drivers d ON d.id = r.driver_id WHERE r.rider_id = $1 ORDER BY r.id DESC LIMIT 50', [req.user.id]);
    res.json({ rides: rows.map((r) => rideView(r, driverCard(r.d))) });
  });

  async function ownRide(req, res, next) {
    const id = toId(req.params.id);
    const r = id && await db.one('SELECT r.*, row_to_json(d) AS d FROM rides r JOIN drivers d ON d.id = r.driver_id WHERE r.id = $1 AND r.rider_id = $2', [id, req.user.id]);
    if (!r) return fail(res, 404, 'Ride not found.', 'not_found');
    req.ride = r;
    next();
  }
  app.get('/api/v1/rides/:id', auth, ownRide, (req, res) => res.json({ ride: rideView(req.ride, driverCard(req.ride.d)) }));

  // Live tracking, polled by the ride page while the ride is active.
  // ⚠ VULNERABLE (BOPLA / excessive data exposure): `driver` is the whole
  //    drivers row (row_to_json) instead of driverCard().
  app.get('/api/v1/rides/:id/track', auth, ownRide, (req, res) => {
    const r = req.ride;
    const st = stage(r);
    if (st === 'completed' || st === 'cancelled') return fail(res, 409, `This ride is ${st}; live tracking has ended.`, 'conflict');
    const s = (Date.now() - new Date(r.requested_at).getTime()) / 1000;
    const eta = st === 'in_progress' ? Math.max(1, Math.ceil((DONE - s) / 30)) : Math.max(1, Math.ceil((STARTED - s) / 30));
    const t = Math.min(1, s / DONE);
    res.json({
      ride_id: r.id, status: st, eta_minutes: eta,
      driver_location: { lat: Number((51.5308 + t * 0.012).toFixed(5)), lng: Number((-0.1238 - t * 0.018).toFixed(5)), heading: Math.round(200 + t * 70) },
      driver: r.d,
      updated_at: new Date().toISOString(),
    });
  });

  app.post('/api/v1/rides/:id/cancel', auth, ownRide, async (req, res) => {
    const st = stage(req.ride);
    if (st === 'in_progress' || st === 'completed' || st === 'cancelled') return fail(res, 409, `A ride that is ${st.replace('_', ' ')} cannot be cancelled.`, 'conflict');
    const r = await db.one('UPDATE rides SET cancelled_at = now() WHERE id = $1 RETURNING *', [req.ride.id]);
    res.json({ ride: rideView(r, driverCard(req.ride.d)) });
  });
  app.post('/api/v1/rides/:id/rate', auth, ownRide, async (req, res) => {
    const stars = Number((req.body || {}).stars);
    if (stage(req.ride) !== 'completed') return fail(res, 409, 'You can rate a ride once it is completed.', 'conflict');
    if (!Number.isInteger(stars) || stars < 1 || stars > 5) return fail(res, 422, 'stars must be 1 to 5.');
    const r = await db.one('UPDATE rides SET rating = $1 WHERE id = $2 RETURNING *', [stars, req.ride.id]);
    res.json({ ride: rideView(r, driverCard(req.ride.d)) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/book', '/ride', '/trips']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
