'use strict';
// ============================================================
// Peoplify - HR & payroll portal (Broken Object Level Authorization, Easy)
//
// Brightline Freight runs its HR on Peoplify. Every employee can open "My
// profile", which loads their own record from
//     GET /api/v1/users/{id}/profile
// using the id from /api/v1/me. That record holds sensitive PII: date of birth,
// home address, national ID, bank account, salary, emergency contact.
//
// The endpoint checks that the caller is logged in, but never checks that {id}
// is the caller's own id. Employee ids are small sequential numbers: the CEO is
// user 1, the next hire is 2, and so on. A new hire who signs up becomes the
// next number in the sequence (employee 13, 14, ...), so the obvious attack is
// to count DOWN from your own id and read every colleague's full HR record just
// by changing the number in the URL:
//
//   GET /api/v1/users/1/profile   (as employee 13) -> the CEO's SSN, bank, salary
//
// The write path (PUT /api/v1/users/{id}/profile) IS checked, which is what
// makes the read path look safe at a glance.
//
// Fix: authorize the object, not just the session: if the id is not req.user.id
// (and the caller is not HR), return 403/404. Better still, expose
// /api/v1/me/profile and never take the id from the client at all.
// ============================================================

const path = require('path');
const bcrypt = require('bcryptjs');
const crypto = require('crypto');
const { createLab } = require('../_shared/lab');
const openapi = require('./openapi');

// Brightline Freight's existing staff (fictional people, fictional data).
const STAFF = [
  [1, 'Margaret Ellison', 'margaret.ellison', 'Chief Executive Officer', 'Executive', 'Chicago, IL', '1971-03-14', '+1 312-555-0148', '1820 N Lincoln Park W, Apt 12B, Chicago, IL 60614', '912-48-3305', 'First Lakeshore Bank', '4417 2093 8814', 'USD 412,000', 'Robert Ellison (spouse) +1 312-555-0191', '#0f766e'],
  [2, 'Daniel Okafor', 'daniel.okafor', 'Chief Financial Officer', 'Finance', 'Chicago, IL', '1978-09-02', '+1 312-555-0172', '45 E Cedar St, Chicago, IL 60611', '934-71-2268', 'Midwest Commerce Bank', '6630 1185 2207', 'USD 298,500', 'Ada Okafor (sister) +1 773-555-0123', '#7c3aed'],
  [3, 'Priya Raman', 'priya.raman', 'Head of People', 'People Operations', 'Chicago, IL', '1985-06-21', '+1 773-555-0136', '2245 W Belmont Ave, Unit 3, Chicago, IL 60618', '921-05-7741', 'First Lakeshore Bank', '4417 5520 3391', 'USD 176,000', 'Arun Raman (husband) +1 773-555-0158', '#db2777'],
  [4, 'Tomás Herrera', 'tomas.herrera', 'Fleet Operations Manager', 'Operations', 'Joliet, IL', '1982-11-30', '+1 815-555-0119', '608 Cass St, Joliet, IL 60432', '947-33-1904', 'Prairie State Credit Union', '2208 7731 0045', 'USD 104,200', 'Lucia Herrera (wife) +1 815-555-0164', '#ea580c'],
  [5, 'Hannah Kowalski', 'hannah.kowalski', 'Senior Payroll Specialist', 'Finance', 'Chicago, IL', '1990-02-08', '+1 312-555-0187', '3319 S Morgan St, Chicago, IL 60608', '958-62-4417', 'Midwest Commerce Bank', '6630 9042 7718', 'USD 88,900', 'Jan Kowalski (father) +1 708-555-0102', '#2563eb'],
  [6, 'Marcus Bell', 'marcus.bell', 'Dispatch Lead', 'Operations', 'Gary, IN', '1988-07-17', '+1 219-555-0143', '771 Taft St, Gary, IN 46404', '963-18-5520', 'Hoosier Federal Savings', '8150 3326 9071', 'USD 71,400', 'Denise Bell (mother) +1 219-555-0177', '#16a34a'],
  [7, 'Aiko Tanaka', 'aiko.tanaka', 'Staff Software Engineer', 'Engineering', 'Remote (Seattle, WA)', '1992-04-25', '+1 206-555-0129', '1412 NE 65th St, Seattle, WA 98115', '975-44-0816', 'Cascade Mutual Bank', '3091 4478 6625', 'USD 189,000', 'Kenji Tanaka (brother) +1 206-555-0186', '#0891b2'],
  [8, 'Samuel Reyes', 'samuel.reyes', 'Warehouse Supervisor', 'Operations', 'Joliet, IL', '1986-12-03', '+1 815-555-0160', '1290 Plainfield Rd, Joliet, IL 60435', '982-27-6639', 'Prairie State Credit Union', '2208 1149 3380', 'USD 67,800', 'Maria Reyes (wife) +1 815-555-0138', '#ca8a04'],
  [9, 'Olivia Brandt', 'olivia.brandt', 'Legal Counsel', 'Legal', 'Chicago, IL', '1983-08-19', '+1 312-555-0115', '900 N Lake Shore Dr, Apt 2207, Chicago, IL 60611', '916-90-3352', 'First Lakeshore Bank', '4417 8806 1129', 'USD 205,000', 'Peter Brandt (husband) +1 312-555-0133', '#9333ea'],
  [10, 'Kwame Asante', 'kwame.asante', 'IT Systems Administrator', 'Engineering', 'Chicago, IL', '1991-01-11', '+1 773-555-0171', '5047 N Kenmore Ave, Chicago, IL 60640', '939-56-8823', 'Midwest Commerce Bank', '6630 4471 5506', 'USD 96,300', 'Efua Asante (mother) +1 773-555-0109', '#4f46e5'],
  [11, 'Rachel Nguyen', 'rachel.nguyen', 'HR Business Partner', 'People Operations', 'Chicago, IL', '1994-05-29', '+1 312-555-0154', '1530 S State St, Unit 818, Chicago, IL 60605', '927-81-4460', 'First Lakeshore Bank', '4417 3364 2290', 'USD 82,000', 'Linh Nguyen (mother) +1 312-555-0182', '#be123c'],
  [12, 'Ethan Walsh', 'ethan.walsh', 'Account Executive', 'Sales', 'Milwaukee, WI', '1993-10-07', '+1 414-555-0126', '2216 N Prospect Ave, Milwaukee, WI 53202', '951-09-2277', 'Lakefront Trust', '7702 5518 4403', 'USD 74,500 + commission', 'Claire Walsh (partner) +1 414-555-0147', '#059669'],
];
const DOMAIN = 'brightlinefreight.io';
const COLORS = ['#0f766e', '#7c3aed', '#db2777', '#ea580c', '#2563eb', '#16a34a', '#0891b2', '#ca8a04'];

async function installSchema(db) {
  await db.query(`CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    job_title VARCHAR(100) NOT NULL DEFAULT 'New hire',
    department VARCHAR(60) NOT NULL DEFAULT 'Onboarding',
    location VARCHAR(80) NOT NULL DEFAULT '',
    date_of_birth VARCHAR(10) NOT NULL DEFAULT '',
    phone VARCHAR(40) NOT NULL DEFAULT '',
    home_address VARCHAR(190) NOT NULL DEFAULT '',
    national_id VARCHAR(20) NOT NULL DEFAULT '',
    bank_name VARCHAR(80) NOT NULL DEFAULT '',
    bank_account VARCHAR(40) NOT NULL DEFAULT '',
    salary VARCHAR(40) NOT NULL DEFAULT '',
    emergency_contact VARCHAR(160) NOT NULL DEFAULT '',
    avatar_color VARCHAR(9) NOT NULL DEFAULT '#0f766e',
    is_staff BOOLEAN NOT NULL DEFAULT false,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
  )`);
  if (await db.val('SELECT count(*) FROM users') > 0) return;
  await db.tx(async (c) => {
    for (const s of STAFF) {
      await c.query(`INSERT INTO users (id, full_name, email, password_hash, job_title, department, location, date_of_birth, phone,
                       home_address, national_id, bank_name, bank_account, salary, emergency_contact, avatar_color, is_staff, created_at)
                     VALUES ($1,$2,$3,$4,$5,$6,$7,$8,$9,$10,$11,$12,$13,$14,$15,$16,true, now() - ($17 || ' days')::interval)`,
      [s[0], s[1], `${s[2]}@${DOMAIN}`, bcrypt.hashSync(crypto.randomBytes(18).toString('hex'), 8), s[3], s[4], s[5], s[6], s[7],
        s[8], s[9], s[10], s[11], s[12], s[13], s[14], String((13 - s[0]) * 180 + 400)]);
    }
    await c.query(`SELECT setval(pg_get_serial_sequence('users','id'), (SELECT max(id) FROM users))`);
  });
}

// Full HR record (everything except the password hash).
const profileView = (u) => ({
  id: u.id, full_name: u.full_name, email: u.email, job_title: u.job_title, department: u.department, location: u.location,
  date_of_birth: u.date_of_birth, phone: u.phone, home_address: u.home_address, national_id: u.national_id,
  bank_name: u.bank_name, bank_account: u.bank_account, salary: u.salary, emergency_contact: u.emergency_contact,
  avatar_color: u.avatar_color, start_date: u.created_at.toISOString().slice(0, 10),
});
// What the company directory is allowed to show.
const cardView = (u) => ({ id: u.id, full_name: u.full_name, job_title: u.job_title, department: u.department, location: u.location, avatar_color: u.avatar_color });
const EDITABLE = { phone: 40, home_address: 190, emergency_contact: 160, bank_name: 80, bank_account: 40, date_of_birth: 10, location: 80 };

(async () => {
  const lab = await createLab({
    database: 'peoplify',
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
  const session = (u) => ({ token: tokens.sign({ sub: u.id }), user: { id: u.id, full_name: u.full_name, email: u.email } });

  app.post('/api/v1/auth/signup', async (req, res) => {
    const b = req.body || {};
    const name = String(b.full_name || b.name || '').trim();
    const email = String(b.email || '').trim().toLowerCase();
    const password = String(b.password || '');
    if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return fail(res, 422, 'Full name and a valid email are required.');
    if (password.length < 8) return fail(res, 422, 'Password must be at least 8 characters.');
    if (await db.one('SELECT 1 FROM users WHERE email = $1', [email])) return fail(res, 409, 'An account with this email already exists.');
    const u = await db.one(`INSERT INTO users (full_name, email, password_hash, avatar_color) VALUES ($1,$2,$3,$4) RETURNING *`,
      [name.slice(0, 100), email, bcrypt.hashSync(password, 10), COLORS[crypto.randomInt(COLORS.length)]]);
    res.status(201).json(session(u));
  });

  app.post('/api/v1/auth/login', async (req, res) => {
    const b = req.body || {};
    const u = await db.one('SELECT * FROM users WHERE email = $1', [String(b.email || '').trim().toLowerCase()]);
    if (!u || !bcrypt.compareSync(String(b.password || ''), u.password_hash)) return fail(res, 401, 'Incorrect email or password.', 'unauthorized');
    res.json(session(u));
  });

  app.post('/api/v1/auth/logout', (req, res) => res.json({ ok: true }));

  app.get('/api/v1/me', auth, (req, res) => res.json({ user: { id: req.user.id, full_name: req.user.full_name, email: req.user.email, job_title: req.user.job_title, department: req.user.department, avatar_color: req.user.avatar_color } }));

  // Company directory: public fields only (this part is fine).
  app.get('/api/v1/directory', auth, async (req, res) => {
    const rows = await db.all('SELECT * FROM users WHERE is_staff OR id = $1 ORDER BY full_name', [req.user.id]);
    res.json({ company: 'Brightline Freight', employees: rows.map(cardView) });
  });

  // Full HR profile.
  // ⚠ VULNERABLE (BOLA): any logged-in user can read ANY user's profile, because
  //    the id comes from the URL and is never compared with req.user.id. Employee
  //    ids are sequential from 1, so an attacker counts down from their own id
  //    and harvests every colleague's SSN, bank account and salary.
  //    (Only genuinely non-existent ids return 404 — existence is the ONLY gate.)
  app.get('/api/v1/users/:id/profile', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    if (!Number.isSafeInteger(id) || id < 1 || String(id) !== req.params.id) return fail(res, 400, 'User id must be a number.');
    const u = await db.one('SELECT * FROM users WHERE id = $1', [id]);
    if (!u) return fail(res, 404, 'User not found.', 'not_found');
    res.json({ profile: profileView(u) });
  });

  // Update your own profile. This one checks ownership correctly.
  app.put('/api/v1/users/:id/profile', auth, async (req, res) => {
    const id = Number.parseInt(req.params.id, 10);
    if (id !== req.user.id) return fail(res, 403, 'You can only edit your own profile.', 'forbidden');
    const b = req.body && typeof req.body === 'object' ? req.body : {};
    const set = [];
    const vals = [];
    for (const [k, max] of Object.entries(EDITABLE)) {
      if (b[k] === undefined) continue;
      vals.push(String(b[k] ?? '').trim().slice(0, max));
      set.push(`${k} = $${vals.length}`);
    }
    if (set.length) {
      vals.push(id);
      await db.query(`UPDATE users SET ${set.join(', ')} WHERE id = $${vals.length}`, vals);
    }
    res.json({ profile: profileView(await db.one('SELECT * FROM users WHERE id = $1', [id])) });
  });

  lab.spa(path.join(__dirname, 'public'), ['/', '/signup', '/login', '/home', '/profile', '/directory']);
  lab.listen();
})().catch((e) => { console.error(e); process.exit(1); });
