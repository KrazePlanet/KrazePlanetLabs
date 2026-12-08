<?php
/* ══════════════════ MEDICORE — CLINICAL CONSOLE PAGES ══════════════════ */
/*
 * Intended permission model (from the "Role permissions" catalog):
 *   /patients ...... patients          /billing ....... billing
 *   /appointments .. appointments      /payments ...... view_payments
 *   /prescriptions . prescriptions     /integrations .. manage_integrations
 *   /lab-results ... lab_results        /staff ......... manage_staff
 *   /imaging ....... imaging            /permissions ... edit_permissions
 *   /messages ...... messages           /settings ...... manage_settings
 *   /reports ....... reports            /audit ......... view_audit
 *   /  , /profile .. (any staff)
 *
 * Every handler below calls require_login() ONLY — it never checks the matching
 * permission. The correct guard require_perm() exists in bootstrap.php but is
 * intentionally never called.
 */

function cfg(string $k, string $def = ''): string {
    static $c = null;
    if ($c === null) {
        $c = db()->query("SELECT config_key, config_value FROM practice_config")->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    return $c[$k] ?? $def;
}

/* ── AUTH ─────────────────────────────────────────────────── */

function page_login(): void {
    if (user()) redirect('');
    auth_open('Sign in');
    ?>
<div class="mc-auth-head">
  <h1>Sign in</h1>
  <p class="muted">Welcome back. Sign in to your MediCore workspace.</p>
</div>
<form method="POST" action="<?= url('login') ?>">
  <?= csrf_field() ?>
  <div class="form-row"><label class="l" for="mc-username">Email or username</label><input id="mc-username" class="in" name="username" required autofocus autocomplete="username" placeholder="you@medicore-clinic.test"></div>
  <div class="form-row">
    <div style="display:flex;justify-content:space-between;align-items:center"><label class="l" for="mc-password" style="margin:0">Password</label><a href="#" class="small" style="font-weight:600">Forgot?</a></div>
    <input id="mc-password" class="in" type="password" name="password" required autocomplete="current-password" style="margin-top:5px">
  </div>
  <button class="btn btn-p btn-block" style="padding:11px;margin-top:4px">Sign in</button>
</form>
<div class="mc-auth-alt">New to MediCore? <a href="<?= url('register') ?>">Create a staff account</a></div>
<div class="mc-demo">
  <div class="mc-demo-head"><?= icon('user', 13) ?> Demo workspace sign-in</div>
  <div class="mc-demo-row"><span class="tag t-teal">Admin</span><code>praman</code><span class="mc-demo-sep">·</span><code>MediCore@Admin2026</code></div>
  <div class="mc-demo-row"><span class="tag t-grey">Staff</span><code>mbell</code><span class="mc-demo-sep">·</span><code>MediCore@Staff2026</code></div>
  <div class="small muted" style="margin-top:7px">The <strong>mbell</strong> front-desk account is limited to Appointments &amp; Messages.</div>
</div>
<?php
    auth_close();
}

function action_login(): void {
    verify_csrf();
    $un = trim($_POST['username'] ?? '');
    $pw = (string)($_POST['password'] ?? '');
    $st = db()->prepare("SELECT * FROM staff WHERE username=? OR email=?");
    $st->execute([$un, $un]);
    $u = $st->fetch();
    if (!$u || $u['status'] !== 'active' || !password_verify($pw, $u['password_hash'])) {
        flash('error', 'Invalid email/username or password.');
        redirect('login');
    }
    session_regenerate_id(true);
    $_SESSION['mc_uid'] = (int)$u['id'];
    db()->prepare("UPDATE staff SET last_login_at=NOW() WHERE id=?")->execute([(int)$u['id']]);
    redirect('');
}

function page_register(): void {
    if (user()) redirect('');
    auth_open('Create staff account');
    ?>
<div class="mc-auth-head">
  <h1>Create your account</h1>
  <p class="muted">Join your practice's MediCore workspace. New staff start with basic scheduling access.</p>
</div>
<form method="POST" action="<?= url('register') ?>">
  <?= csrf_field() ?>
  <div class="grid g2" style="gap:12px">
    <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required value="<?= h($_POST['name'] ?? '') ?>"></div>
    <div class="form-row"><label class="l">Username</label><input class="in" name="username" required value="<?= h($_POST['username'] ?? '') ?>" placeholder="e.g. jsmith"></div>
  </div>
  <div class="form-row"><label class="l">Work email</label><input class="in" type="email" name="email" required value="<?= h($_POST['email'] ?? '') ?>"></div>
  <div class="form-row"><label class="l">Job title</label><input class="in" name="job_title" value="<?= h($_POST['job_title'] ?? '') ?>" placeholder="e.g. Medical Assistant"></div>
  <div class="grid g2" style="gap:12px">
    <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8"></div>
    <div class="form-row"><label class="l">Confirm password</label><input class="in" type="password" name="password2" required minlength="8"></div>
  </div>
  <button class="btn btn-p btn-block" style="padding:11px;margin-top:4px">Create account</button>
</form>
<div class="mc-auth-alt">Already have an account? <a href="<?= url('login') ?>">Sign in</a></div>
<?php
    auth_close();
}

function action_register(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $un    = strtolower(trim($_POST['username'] ?? ''));
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pw    = (string)($_POST['password'] ?? '');
    $pw2   = (string)($_POST['password2'] ?? '');
    $title = mb_substr(trim($_POST['job_title'] ?? ''), 0, 100) ?: 'Staff';

    if ($name === '' || $un === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        flash('error', 'Please enter a valid name, username and email.');
        redirect('register');
    }
    if (strlen($pw) < 8 || $pw !== $pw2) {
        flash('error', 'Passwords must match and be at least 8 characters.');
        redirect('register');
    }
    $exists = db()->prepare("SELECT 1 FROM staff WHERE username=? OR email=?");
    $exists->execute([$un, $email]);
    if ($exists->fetchColumn()) {
        flash('error', 'That username or email is already in use.');
        redirect('register');
    }
    // New staff get a basic permission set.
    $perms = json_encode(['appointments', 'messages']);
    db()->prepare("INSERT INTO staff(name,email,username,password_hash,is_admin,permissions,job_title) VALUES(?,?,?,?,0,?,?)")
        ->execute([$name, $email, $un, password_hash($pw, PASSWORD_DEFAULT), $perms, $title]);
    session_regenerate_id(true);
    $_SESSION['mc_uid'] = (int)db()->lastInsertId();
    flash('success', "Welcome to the team, $name. Your staff account is ready.");
    redirect('');
}

function action_logout(): void {
    verify_csrf();
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}

/* ── DASHBOARD (any staff) ────────────────────────────────── */

function page_dashboard(): void {
    $u = require_login();
    $pdo = db();
    $patients = (int)$pdo->query("SELECT COUNT(*) FROM patients")->fetchColumn();
    $today    = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE DATE(scheduled_at)='2026-12-08'")->fetchColumn();
    $openRx   = (int)$pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status='active'")->fetchColumn();
    $claims   = (int)$pdo->query("SELECT COUNT(*) FROM claims WHERE status IN('submitted','pending')")->fetchColumn();
    $upcoming = $pdo->query("SELECT * FROM appointments ORDER BY scheduled_at ASC LIMIT 6")->fetchAll();
    $alerts = $pdo->query("SELECT * FROM lab_results WHERE flag IN('high','low','critical') ORDER BY FIELD(flag,'critical','high','low'), collected_at DESC LIMIT 5")->fetchAll();
    $hour = (int)date('G');
    $greet = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    layout_open('Dashboard', 'home');
    ?>
    <div class="ph">
      <div><h1><?= $greet ?>, <?= h(explode(' ', str_replace('Dr. ', '', $u['name']))[0]) ?></h1><p class="small muted"><?= h(cfg('practice_name', 'MediCore Clinic')) ?> · <?= is_admin($u) ? 'Administrator' : h($u['job_title']) ?></p></div>
      <div class="small muted" style="text-align:right"><?= h(date('l, F j, Y')) ?></div>
    </div>
    <div class="grid g4" style="margin-bottom:20px">
      <div class="mc-stat"><div class="mc-stat-ic s-teal"><?= icon('clipboard', 18) ?></div><div><div class="mc-stat-v"><?= $patients ?></div><div class="mc-stat-k">Active patients</div></div></div>
      <div class="mc-stat"><div class="mc-stat-ic s-blue"><?= icon('calendar', 18) ?></div><div><div class="mc-stat-v"><?= $today ?></div><div class="mc-stat-k">Appointments today</div></div></div>
      <div class="mc-stat"><div class="mc-stat-ic s-green"><?= icon('pill', 18) ?></div><div><div class="mc-stat-v"><?= $openRx ?></div><div class="mc-stat-k">Active medications</div></div></div>
      <div class="mc-stat"><div class="mc-stat-ic s-amber"><?= icon('receipt', 18) ?></div><div><div class="mc-stat-v"><?= $claims ?></div><div class="mc-stat-k">Open claims</div></div></div>
    </div>
    <div class="mc-dash-grid">
      <div class="card tbl-wrap">
        <div class="card-hdr"><h2>Upcoming appointments</h2><a href="<?= url('appointments') ?>" class="small" style="font-weight:600">View schedule →</a></div>
        <table class="tbl">
          <thead><tr><th>When</th><th>Patient</th><th>Provider</th><th>Department</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($upcoming as $a): ?>
            <tr>
              <td class="small mono"><?= h(date('M j, g:i A', strtotime($a['scheduled_at']))) ?></td>
              <td style="font-weight:600"><?= h($a['patient_name']) ?></td>
              <td class="small"><?= h($a['provider']) ?></td>
              <td class="small muted"><?= h($a['department']) ?></td>
              <td><?= status_tag($a['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="card">
        <div class="card-hdr"><h2>Needs attention</h2><span class="tag t-red"><?= count($alerts) ?> flagged</span></div>
        <div style="padding:6px 8px">
          <?php foreach ($alerts as $a): ?>
          <div class="mc-alert">
            <div class="mc-alert-ic <?= $a['flag'] === 'critical' ? 'crit' : 'warn' ?>"><?= icon('alert', 15) ?></div>
            <div style="min-width:0;flex:1">
              <div style="font-weight:600;font-size:0.84rem"><?= h($a['patient_name']) ?> <span class="small muted mono">· <?= h($a['mrn']) ?></span></div>
              <div class="small muted"><?= h($a['panel']) ?> — <span class="mono"><?= h($a['result']) ?></span></div>
            </div>
            <?= flag_tag($a['flag']) ?>
          </div>
          <?php endforeach; ?>
          <?php if (!$alerts): ?><div class="empty">No flagged results.</div><?php endif; ?>
        </div>
      </div>
    </div>
<?php
    layout_close();
}

/* ── PATIENTS (intended: patients) ────────────────────────── */

function page_patients(): void {
    require_login();   // intended: requires "patients"
    $rows = db()->query("SELECT * FROM patients ORDER BY name")->fetchAll();
    layout_open('Patients', 'patients');
    ?>
    <div class="ph"><div><h1>Patient records</h1><p class="small muted">Demographics, contact details and insurance.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Patient list</h2><span class="small muted">Protected health information (PHI)</span></div>
      <table class="tbl">
        <thead><tr><th>MRN</th><th>Name</th><th>DOB</th><th>Sex</th><th>Contact</th><th>Address</th><th>Insurer</th><th>Member ID</th><th>Primary provider</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $p): ?>
          <tr>
            <td class="mono small" style="font-weight:600"><?= h($p['mrn']) ?></td>
            <td style="font-weight:600"><?= h($p['name']) ?></td>
            <td class="small mono"><?= h($p['dob']) ?></td>
            <td class="small"><?= h($p['sex']) ?></td>
            <td class="small"><?= h($p['phone']) ?><br><span class="muted"><?= h($p['email']) ?></span></td>
            <td class="small muted"><?= h($p['address']) ?><br><?= h($p['city']) ?>, <?= h($p['region']) ?></td>
            <td class="small"><?= h($p['insurer']) ?></td>
            <td class="small mono"><?= h($p['member_id']) ?></td>
            <td class="small muted"><?= h($p['primary_provider']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── APPOINTMENTS (intended: appointments) ────────────────── */

function page_appointments(): void {
    require_login();   // intended: requires "appointments"
    $rows = db()->query("SELECT * FROM appointments ORDER BY scheduled_at ASC")->fetchAll();
    layout_open('Appointments', 'appointments');
    ?>
    <div class="ph"><div><h1>Appointments &amp; scheduling</h1><p class="small muted">Clinic schedule across all providers.</p></div></div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>When</th><th>Patient</th><th>MRN</th><th>Provider</th><th>Department</th><th>Reason</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $a): ?>
          <tr>
            <td class="small mono"><?= h(date('M j, g:i A', strtotime($a['scheduled_at']))) ?></td>
            <td style="font-weight:600"><?= h($a['patient_name']) ?></td>
            <td class="small mono muted"><?= h($a['mrn']) ?></td>
            <td class="small"><?= h($a['provider']) ?></td>
            <td class="small muted"><?= h($a['department']) ?></td>
            <td class="small"><?= h($a['reason']) ?></td>
            <td><?= status_tag($a['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── PRESCRIPTIONS (intended: prescriptions) ──────────────── */

function page_prescriptions(): void {
    require_login();   // intended: requires "prescriptions"
    $rows = db()->query("SELECT * FROM prescriptions ORDER BY written_at DESC, id DESC")->fetchAll();
    layout_open('Prescriptions', 'prescriptions');
    ?>
    <div class="ph"><div><h1>Prescriptions &amp; medications</h1><p class="small muted">Active and historical medication orders.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Medication orders</h2><span class="small muted">Clinical — confidential</span></div>
      <table class="tbl">
        <thead><tr><th>Patient</th><th>MRN</th><th>Medication</th><th>Dose</th><th>Sig</th><th>Prescriber</th><th>Written</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td style="font-weight:600"><?= h($r['patient_name']) ?></td>
            <td class="small mono muted"><?= h($r['mrn']) ?></td>
            <td style="font-weight:600"><?= h($r['drug']) ?></td>
            <td class="small mono"><?= h($r['dosage']) ?></td>
            <td class="small"><?= h($r['sig']) ?></td>
            <td class="small"><?= h($r['prescriber']) ?></td>
            <td class="small mono muted"><?= h($r['written_at']) ?></td>
            <td><?= status_tag($r['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── LAB RESULTS (intended: lab_results) ──────────────────── */

function page_lab_results(): void {
    require_login();   // intended: requires "lab_results"
    $rows = db()->query("SELECT * FROM lab_results ORDER BY collected_at DESC, id DESC")->fetchAll();
    layout_open('Lab results', 'lab-results');
    ?>
    <div class="ph"><div><h1>Lab results</h1><p class="small muted">Resulted laboratory studies across the panel.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Resulted studies</h2><span class="small muted">Clinical — confidential</span></div>
      <table class="tbl">
        <thead><tr><th>Patient</th><th>MRN</th><th>Panel</th><th>Result</th><th>Flag</th><th>Collected</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td style="font-weight:600"><?= h($r['patient_name']) ?></td>
            <td class="small mono muted"><?= h($r['mrn']) ?></td>
            <td><?= h($r['panel']) ?></td>
            <td class="mono small"><?= h($r['result']) ?></td>
            <td><?= flag_tag($r['flag']) ?></td>
            <td class="small mono muted"><?= h($r['collected_at']) ?></td>
            <td><?= status_tag($r['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── IMAGING (intended: imaging) ──────────────────────────── */

function page_imaging(): void {
    require_login();   // intended: requires "imaging"
    $rows = db()->query("SELECT * FROM imaging ORDER BY performed_at DESC, id DESC")->fetchAll();
    layout_open('Imaging', 'imaging');
    ?>
    <div class="ph"><div><h1>Imaging &amp; radiology</h1><p class="small muted">Radiology studies and reported findings.</p></div></div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Studies</h2><span class="small muted">Clinical — confidential</span></div>
      <table class="tbl">
        <thead><tr><th>Patient</th><th>MRN</th><th>Study</th><th>Modality</th><th>Findings</th><th>Performed</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td style="font-weight:600"><?= h($r['patient_name']) ?></td>
            <td class="small mono muted"><?= h($r['mrn']) ?></td>
            <td><?= h($r['study']) ?></td>
            <td><span class="tag t-grey"><?= h($r['modality']) ?></span></td>
            <td class="small"><?= h($r['findings']) ?></td>
            <td class="small mono muted"><?= h($r['performed_at']) ?></td>
            <td><?= status_tag($r['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── MESSAGES (intended: messages) ────────────────────────── */

function page_messages(): void {
    require_login();   // intended: requires "messages"
    layout_open('Messages', 'messages');
    $threads = [
        ['Amelia Fletcher', 'MRN-20471', 'Re: medication refill', 'Thanks — is the lisinopril refill ready at the pharmacy?', '2026-12-07 15:40', 'unread'],
        ['Noah Beckett',    'MRN-20472', 'Lab results question',  'Can someone explain my vitamin D result?',               '2026-12-07 12:08', 'unread'],
        ['Hannah Kowalski', 'MRN-20477', 'Appointment reschedule', 'I need to move my Dec 9 visit to the afternoon.',       '2026-12-07 09:22', 'read'],
        ['Sofia Haddad',    'MRN-20475', 'Portal access',          'My login code never arrived, can you resend?',          '2026-12-06 17:55', 'read'],
    ];
    ?>
    <div class="ph"><div><h1>Patient messages</h1><p class="small muted">Secure messages from the patient portal.</p></div></div>
    <div class="card tbl-wrap"><table class="tbl">
      <thead><tr><th>Patient</th><th>MRN</th><th>Subject</th><th>Preview</th><th>Received</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($threads as [$name, $mrn, $subj, $prev, $when, $state]): ?>
        <tr>
          <td style="font-weight:600"><?= h($name) ?></td>
          <td class="small mono muted"><?= h($mrn) ?></td>
          <td><?= h($subj) ?></td>
          <td class="small muted"><?= h($prev) ?></td>
          <td class="small mono muted"><?= h($when) ?></td>
          <td><?= $state === 'unread' ? '<span class="tag t-amber">Unread</span>' : '<span class="tag t-grey">Read</span>' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
<?php
    layout_close();
}

/* ── REPORTS (intended: reports) ──────────────────────────── */

function page_reports(): void {
    require_login();   // intended: requires "reports"
    $pdo = db();
    $byDept = $pdo->query("SELECT department, COUNT(*) n FROM appointments GROUP BY department ORDER BY n DESC")->fetchAll();
    $byPayer = $pdo->query("SELECT payer, COUNT(*) n, COALESCE(SUM(amount),0) amt FROM claims GROUP BY payer ORDER BY amt DESC")->fetchAll();
    layout_open('Reports', 'reports');
    ?>
    <div class="ph"><div><h1>Reports &amp; analytics</h1><p class="small muted">Operational and revenue-cycle summaries.</p></div></div>
    <div class="grid g2" style="align-items:start">
      <div class="card tbl-wrap"><div class="card-hdr"><h2>Appointments by department</h2></div><table class="tbl">
        <thead><tr><th>Department</th><th>Visits</th></tr></thead>
        <tbody><?php foreach ($byDept as $d): ?><tr><td><?= h($d['department']) ?></td><td class="mono"><?= (int)$d['n'] ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
      <div class="card tbl-wrap"><div class="card-hdr"><h2>Claims by payer</h2></div><table class="tbl">
        <thead><tr><th>Payer</th><th>Claims</th><th>Billed</th></tr></thead>
        <tbody><?php foreach ($byPayer as $p): ?><tr><td><?= h($p['payer']) ?></td><td class="mono"><?= (int)$p['n'] ?></td><td class="mono"><?= money($p['amt']) ?></td></tr><?php endforeach; ?></tbody>
      </table></div>
    </div>
<?php
    layout_close();
}

/* ── BILLING & CLAIMS (intended: billing) ─────────────────── */

function page_billing(): void {
    require_login();   // intended: requires "billing"
    $rows = db()->query("SELECT * FROM claims ORDER BY service_date DESC, id DESC")->fetchAll();
    $pdo = db();
    $outstanding = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM claims WHERE status IN('submitted','pending','denied')")->fetchColumn();
    layout_open('Billing & claims', 'billing');
    ?>
    <div class="ph"><div><h1>Billing &amp; claims</h1><p class="small muted">Insurance claims and their adjudication status.</p></div></div>
    <div class="card pad" style="margin-bottom:16px">
      <div class="grid g3">
        <div><div class="small muted">Billing entity</div><strong><?= h(cfg('legal_name')) ?></strong></div>
        <div><div class="small muted">Tax ID / NPI</div><strong class="mono"><?= h(cfg('tax_id')) ?> · <?= h(cfg('npi')) ?></strong></div>
        <div><div class="small muted">Outstanding</div><strong class="mono" style="color:var(--mc-amber)"><?= money($outstanding) ?></strong></div>
      </div>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Claims</h2><span class="small muted">Confidential</span></div>
      <table class="tbl">
        <thead><tr><th>Claim</th><th>Patient</th><th>Payer</th><th>Service date</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $c): ?>
          <tr>
            <td class="mono small"><?= h($c['claim_no']) ?></td>
            <td style="font-weight:600"><?= h($c['patient_name']) ?></td>
            <td class="small"><?= h($c['payer']) ?></td>
            <td class="small mono muted"><?= h($c['service_date']) ?></td>
            <td class="mono"><?= money($c['amount']) ?></td>
            <td><?= status_tag($c['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── REMITTANCES / PAYMENTS (intended: view_payments) ─────── */

function page_payments(): void {
    require_login();   // intended: requires "view_payments"
    $rows = db()->query("SELECT * FROM payments ORDER BY payout_date DESC")->fetchAll();
    layout_open('Remittances', 'payments');
    ?>
    <div class="ph"><div><h1>Remittances &amp; payouts</h1><p class="small muted">Payer deposits to the practice's bank account.</p></div></div>
    <div class="card pad" style="margin-bottom:16px">
      <div class="grid g3">
        <div><div class="small muted">Deposit account</div><strong><?= h($rows[0]['bank_name'] ?? '—') ?></strong></div>
        <div><div class="small muted">Account</div><strong class="mono">••••&nbsp;••••&nbsp;<?= h($rows[0]['bank_last4'] ?? '----') ?></strong></div>
        <div><div class="small muted">Currency</div><strong><?= h(cfg('currency', 'USD')) ?></strong></div>
      </div>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Remittance history</h2><span class="small muted">Confidential — finance</span></div>
      <table class="tbl">
        <thead><tr><th>Date</th><th>Payer</th><th>Gross</th><th>Adjustments</th><th>Net deposit</th><th>Status</th><th>To account</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $p): ?>
          <tr>
            <td class="small mono"><?= h($p['payout_date']) ?></td>
            <td class="small"><?= h($p['payer']) ?></td>
            <td class="mono"><?= money($p['gross']) ?></td>
            <td class="mono muted">-<?= money($p['adjustments']) ?></td>
            <td class="mono" style="font-weight:700;color:var(--mc-green)"><?= money($p['net']) ?></td>
            <td><?= status_tag($p['status']) ?></td>
            <td class="small mono muted"><?= h($p['bank_name']) ?> ••<?= h($p['bank_last4']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

/* ── INTEGRATIONS (intended: manage_integrations) ─────────── */

function page_integrations(): void {
    require_login();   // intended: requires "manage_integrations"
    $connected = db()->query("SELECT * FROM integrations WHERE status='connected' ORDER BY name")->fetchAll();
    $available = db()->query("SELECT * FROM integrations WHERE status='available' ORDER BY name")->fetchAll();
    layout_open('Integrations', 'integrations');
    ?>
    <div class="ph"><div><h1>Integrations</h1><p class="small muted">Connected clinical and billing systems. Connecting a service may approve a recurring charge.</p></div></div>
    <div class="card tbl-wrap" style="margin-bottom:18px">
      <div class="card-hdr"><h2>Connected</h2></div>
      <table class="tbl">
        <thead><tr><th>Integration</th><th>Vendor</th><th>Access scope</th><th>Monthly</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($connected as $a): ?>
          <tr>
            <td style="font-weight:600"><?= h($a['name']) ?></td>
            <td class="small"><?= h($a['vendor']) ?></td>
            <td class="small mono muted"><?= h($a['scope']) ?></td>
            <td class="mono"><?= (float)$a['monthly_charge'] > 0 ? money($a['monthly_charge']) : '—' ?></td>
            <td style="text-align:right"><form method="POST" action="<?= url('integrations') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="op" value="disconnect"><input type="hidden" name="integration_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-o btn-sm">Disconnect</button></form></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Available to connect</h2></div>
      <table class="tbl">
        <thead><tr><th>Integration</th><th>Vendor</th><th>Access scope</th><th>Monthly</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($available as $a): ?>
          <tr>
            <td style="font-weight:600"><?= h($a['name']) ?></td>
            <td class="small"><?= h($a['vendor']) ?></td>
            <td class="small mono muted"><?= h($a['scope']) ?></td>
            <td class="mono"><?= (float)$a['monthly_charge'] > 0 ? money($a['monthly_charge']) . '/mo' : 'Free' ?></td>
            <td style="text-align:right"><form method="POST" action="<?= url('integrations') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="op" value="connect"><input type="hidden" name="integration_id" value="<?= (int)$a['id'] ?>"><button class="btn btn-p btn-sm">Connect<?= (float)$a['monthly_charge'] > 0 ? ' &amp; approve charge' : '' ?></button></form></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    layout_close();
}

function action_integrations(): void {
    verify_csrf();
    require_login();   // intended: requires "manage_integrations"
    $id = (int)($_POST['integration_id'] ?? 0);
    $op = $_POST['op'] ?? '';
    if ($id > 0 && in_array($op, ['connect', 'disconnect'], true)) {
        $new = $op === 'connect' ? 'connected' : 'available';
        db()->prepare("UPDATE integrations SET status=? WHERE id=?")->execute([$new, $id]);
        flash('success', $op === 'connect' ? 'Integration connected and charge approved.' : 'Integration disconnected.');
    }
    redirect('integrations');
}

/* ── STAFF (intended: manage_staff) ───────────────────────── */

function page_staff(): void {
    $me = require_login();   // intended: requires "manage_staff"
    $rows = db()->query("SELECT * FROM staff ORDER BY is_admin DESC, name")->fetchAll();
    layout_open('Staff', 'staff');
    ?>
    <div class="ph"><div><h1>Staff</h1><p class="small muted">Everyone with access to this practice.</p></div></div>
    <div class="card tbl-wrap" style="margin-bottom:18px">
      <table class="tbl">
        <thead><tr><th>Name</th><th>Email</th><th>Access</th><th>Permissions</th><th>Last login</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $s): $perms = staff_perms($s); ?>
          <tr>
            <td><div style="font-weight:600"><?= h($s['name']) ?></div><div class="small muted"><?= h($s['job_title']) ?></div></td>
            <td class="small"><?= h($s['email']) ?></td>
            <td><span class="tag <?= (int)$s['is_admin'] === 1 ? 't-teal' : 't-grey' ?>"><?= (int)$s['is_admin'] === 1 ? 'ADMIN' : 'STAFF' ?></span></td>
            <td class="small muted"><?= (int)$s['is_admin'] === 1 ? 'All' : count($perms) ?> · <a href="<?= url('permissions?id=' . (int)$s['id']) ?>">edit</a></td>
            <td class="small muted"><?= h($s['last_login_at'] ?: '—') ?></td>
            <td><?= status_tag($s['status']) ?></td>
            <td style="text-align:right">
              <?php if ((int)$s['is_admin'] !== 1 && (int)$s['id'] !== (int)$me['id']): ?>
              <form method="POST" action="<?= url('staff') ?>" style="margin:0"><?= csrf_field() ?><input type="hidden" name="op" value="remove"><input type="hidden" name="staff_id" value="<?= (int)$s['id'] ?>"><button class="btn btn-danger btn-sm">Remove</button></form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="card pad" style="max-width:620px">
      <h2 style="font-size:1rem;margin-bottom:12px">Add staff</h2>
      <form method="POST" action="<?= url('staff') ?>"><?= csrf_field() ?>
        <input type="hidden" name="op" value="add">
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Full name</label><input class="in" name="name" required></div>
          <div class="form-row"><label class="l">Username</label><input class="in" name="username" required></div>
        </div>
        <div class="form-row"><label class="l">Email</label><input class="in" type="email" name="email" required></div>
        <div class="form-row"><label class="l">Temporary password</label><input class="in" name="password" required minlength="8"></div>
        <button class="btn btn-p btn-sm">Add staff member</button>
      </form>
    </div>
<?php
    layout_close();
}

function action_staff(): void {
    verify_csrf();
    $me = require_login();   // intended: requires "manage_staff"
    $op = $_POST['op'] ?? '';
    if ($op === 'add') {
        $name  = trim($_POST['name'] ?? '');
        $un    = strtolower(trim($_POST['username'] ?? ''));
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw    = (string)($_POST['password'] ?? '');
        if ($name === '' || $un === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
            flash('error', 'Enter a valid name, username, email and 8+ char password.');
            redirect('staff');
        }
        $exists = db()->prepare("SELECT 1 FROM staff WHERE username=? OR email=?");
        $exists->execute([$un, $email]);
        if ($exists->fetchColumn()) { flash('error', 'Username or email already in use.'); redirect('staff'); }
        db()->prepare("INSERT INTO staff(name,email,username,password_hash,is_admin,permissions,job_title) VALUES(?,?,?,?,0,?, 'Staff')")
            ->execute([$name, $email, $un, password_hash($pw, PASSWORD_DEFAULT), json_encode(['appointments', 'messages'])]);
        flash('success', "Staff member $name added.");
    } elseif ($op === 'remove') {
        $id = (int)($_POST['staff_id'] ?? 0);
        if ($id > 0 && $id !== (int)$me['id']) {
            db()->prepare("UPDATE staff SET status='suspended' WHERE id=? AND is_admin=0")->execute([$id]);
            flash('info', 'Staff member removed.');
        }
    }
    redirect('staff');
}

/* ── PERMISSIONS (intended: edit_permissions) ─────────────── */
/* The privilege-escalation vector: no check that the editor holds
 * edit_permissions, and no enforcement of "you can only grant permissions you
 * already have" — so a staffer can grant themselves everything. */

function page_permissions(): void {
    $me = require_login();   // intended: requires "edit_permissions"
    $pdo = db();
    $targetId = (int)($_GET['id'] ?? $me['id']);
    $st = $pdo->prepare("SELECT * FROM staff WHERE id=?");
    $st->execute([$targetId]);
    $target = $st->fetch() ?: $me;
    $staffList = $pdo->query("SELECT id, name, is_admin FROM staff ORDER BY is_admin DESC, name")->fetchAll();
    $held = staff_perms($target);

    // Group the permission catalog like the practice's Role permissions screen.
    $byGroup = [];
    foreach (MC_PERMS as $key => [$label, $group]) { $byGroup[$group][$key] = $label; }

    layout_open('Permissions', 'permissions');
    ?>
    <div class="ph"><div><h1>Edit staff permissions</h1><p class="small muted">Control exactly what each staff member can do.</p></div></div>
    <div class="card pad" style="margin-bottom:16px">
      <form method="GET" action="<?= url('permissions') ?>" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
        <div class="form-row" style="margin:0"><label class="l">Staff member</label>
          <select name="id" class="in" style="min-width:240px" onchange="this.form.submit()">
            <?php foreach ($staffList as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= (int)$s['id'] === (int)$target['id'] ? 'selected' : '' ?>><?= h($s['name']) ?><?= (int)$s['is_admin'] === 1 ? ' (admin)' : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <noscript><button class="btn btn-o btn-sm">Load</button></noscript>
      </form>
    </div>
    <form method="POST" action="<?= url('permissions') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="staff_id" value="<?= (int)$target['id'] ?>">
      <div class="card pad">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;flex-wrap:wrap;gap:8px">
          <h2 style="font-size:1rem"><?= h($target['name']) ?> <span class="small muted">has <?= (int)$target['is_admin'] === 1 ? 'all' : count($held) ?> permissions</span></h2>
          <?php if ((int)$target['is_admin'] === 1): ?><span class="tag t-teal">Administrator — full access</span><?php endif; ?>
        </div>
        <div class="grid g2" style="align-items:start;gap:18px">
          <?php foreach ($byGroup as $group => $perms): ?>
          <div>
            <div class="mc-sect-label"><?= h($group) ?></div>
            <?php foreach ($perms as $key => $label): ?>
            <label style="display:flex;gap:8px;align-items:flex-start;padding:5px 0;font-size:0.85rem">
              <input type="checkbox" name="perms[]" value="<?= h($key) ?>" <?= in_array($key, $held, true) ? 'checked' : '' ?> <?= (int)$target['is_admin'] === 1 ? 'disabled' : '' ?>>
              <span><?= h($label) ?></span>
            </label>
            <?php endforeach; ?>
          </div>
          <?php endforeach; ?>
        </div>
        <?php if ((int)$target['is_admin'] !== 1): ?>
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--mc-border)">
          <button class="btn btn-p btn-sm">Save permissions</button>
        </div>
        <?php endif; ?>
      </div>
    </form>
<?php
    layout_close();
}

function action_permissions(): void {
    verify_csrf();
    require_login();   // intended: requires "edit_permissions"
    $id = (int)($_POST['staff_id'] ?? 0);
    $perms = array_values(array_intersect(mc_perm_keys(), (array)($_POST['perms'] ?? [])));
    if ($id > 0) {
        // No check that the editor holds edit_permissions, and no "can only
        // grant what you already have" rule — whatever is posted is saved.
        db()->prepare("UPDATE staff SET permissions=? WHERE id=? AND is_admin=0")
            ->execute([json_encode($perms), $id]);
        flash('success', 'Permissions updated.');
    }
    redirect('permissions?id=' . $id);
}

/* ── PRACTICE SETTINGS (intended: manage_settings) ────────── */

function page_settings(): void {
    require_login();   // intended: requires "manage_settings"
    layout_open('Practice settings', 'settings');
    ?>
    <div class="ph"><div><h1>Practice settings</h1><p class="small muted">General practice configuration.</p></div></div>
    <form class="card pad" method="POST" action="<?= url('settings') ?>" style="max-width:580px"><?= csrf_field() ?>
      <div class="form-row"><label class="l">Practice name</label><input class="in" name="practice_name" value="<?= h(cfg('practice_name')) ?>"></div>
      <div class="grid g2" style="gap:10px">
        <div class="form-row"><label class="l">Legal name</label><input class="in" name="legal_name" value="<?= h(cfg('legal_name')) ?>"></div>
        <div class="form-row"><label class="l">Domain</label><input class="in" name="domain" value="<?= h(cfg('domain')) ?>"></div>
      </div>
      <div class="grid g2" style="gap:10px">
        <div class="form-row"><label class="l">NPI</label><input class="in" name="npi" value="<?= h(cfg('npi')) ?>"></div>
        <div class="form-row"><label class="l">Tax ID</label><input class="in" name="tax_id" value="<?= h(cfg('tax_id')) ?>"></div>
      </div>
      <div class="grid g2" style="gap:10px">
        <div class="form-row"><label class="l">Support email</label><input class="in" name="support_email" value="<?= h(cfg('support_email')) ?>"></div>
        <div class="form-row"><label class="l">Currency</label><input class="in" name="currency" value="<?= h(cfg('currency')) ?>"></div>
      </div>
      <button class="btn btn-p btn-sm">Save settings</button>
    </form>
<?php
    layout_close();
}

function action_settings(): void {
    verify_csrf();
    require_login();   // intended: requires "manage_settings"
    $up = db()->prepare("INSERT INTO practice_config(config_key, config_value) VALUES(?, ?) ON DUPLICATE KEY UPDATE config_value=VALUES(config_value)");
    foreach (['practice_name', 'legal_name', 'domain', 'npi', 'tax_id', 'support_email', 'currency'] as $k) {
        if (isset($_POST[$k])) {
            $up->execute([$k, mb_substr(trim($_POST[$k]), 0, 200)]);
        }
    }
    flash('success', 'Settings saved.');
    redirect('settings');
}

/* ── AUDIT LOG (intended: view_audit) ─────────────────────── */

function page_audit(): void {
    require_login();   // intended: requires "view_audit"
    layout_open('Audit log', 'audit');
    $events = [
        ['2026-12-07 15:42', 'praman',     'patient.view',       'Opened chart MRN-20471 (Amelia Fletcher)'],
        ['2026-12-07 15:40', 'esokolova',  'prescription.write', 'e-Prescribed Lisinopril 10mg — MRN-20471'],
        ['2026-12-07 14:12', 'mbell',      'auth.login',         'Front desk sign-in from 10.0.4.22'],
        ['2026-12-07 11:03', 'goduya',     'claim.submit',       'Submitted CLM-50231 to Medicare Part B'],
        ['2026-12-06 16:31', 'praman',     'permissions.update', 'Updated permissions for Grace Oduya'],
        ['2026-12-06 09:18', 'esokolova',  'lab.view',           'Viewed Basic Metabolic Panel — MRN-20478 (critical)'],
    ];
    ?>
    <div class="ph"><div><h1>Audit log</h1><p class="small muted">Recent security and access events.</p></div></div>
    <div class="card tbl-wrap"><table class="tbl">
      <thead><tr><th>Timestamp</th><th>Actor</th><th>Event</th><th>Detail</th></tr></thead>
      <tbody>
        <?php foreach ($events as [$ts, $actor, $ev, $detail]): ?>
        <tr><td class="small mono muted"><?= h($ts) ?></td><td class="small mono"><?= h($actor) ?></td><td><span class="tag t-grey mono"><?= h($ev) ?></span></td><td class="small"><?= h($detail) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
<?php
    layout_close();
}

/* ── MY ACCOUNT (any staff) ───────────────────────────────── */

function page_profile(): void {
    $u = require_login();
    $held = staff_perms($u);
    layout_open('My account', 'profile');
    ?>
    <div class="ph"><div><h1>My account</h1><p class="small muted">Your profile, password and current permissions.</p></div></div>
    <div class="card pad" style="margin-bottom:18px">
      <div class="grid g4">
        <div><div class="small muted">Name</div><strong><?= h($u['name']) ?></strong></div>
        <div><div class="small muted">Username</div><strong class="mono"><?= h($u['username']) ?></strong></div>
        <div><div class="small muted">Access</div><strong><?= is_admin($u) ? 'Administrator' : 'Staff' ?></strong></div>
        <div><div class="small muted">Permissions</div><strong><?= is_admin($u) ? 'All' : count($held) ?></strong></div>
      </div>
      <?php if (!is_admin($u)): ?>
      <div style="margin-top:12px"><div class="small muted" style="margin-bottom:5px">Granted</div>
        <?php foreach ($held as $k): ?><span class="tag t-grey" style="margin:0 4px 4px 0"><?= h(MC_PERMS[$k][0] ?? $k) ?></span><?php endforeach; ?>
        <?php if (!$held): ?><span class="small muted">None</span><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="grid g2" style="align-items:start">
      <form class="card pad" method="POST" action="<?= url('profile') ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="info">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Profile</h2>
        <div class="form-row"><label class="l">Full name</label><input class="in" name="name" value="<?= h($u['name']) ?>" maxlength="100"></div>
        <div class="form-row"><label class="l">Job title</label><input class="in" name="job_title" value="<?= h($u['job_title']) ?>" maxlength="100"></div>
        <button class="btn btn-p btn-sm">Save</button>
      </form>
      <form class="card pad" method="POST" action="<?= url('profile') ?>"><?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2 style="font-size:0.96rem;margin-bottom:12px">Change password</h2>
        <div class="form-row"><label class="l">Current password</label><input class="in" type="password" name="current_password" required></div>
        <div class="form-row"><label class="l">New password</label><input class="in" type="password" name="new_password" required minlength="8"></div>
        <button class="btn btn-o btn-sm">Update password</button>
      </form>
    </div>
<?php
    layout_close();
}

function action_profile(): void {
    verify_csrf();
    $u = require_login();
    $act = $_POST['action'] ?? '';
    if ($act === 'info') {
        db()->prepare("UPDATE staff SET name=?, job_title=? WHERE id=?")->execute([
            mb_substr(trim($_POST['name'] ?? ''), 0, 100) ?: $u['name'],
            mb_substr(trim($_POST['job_title'] ?? ''), 0, 100) ?: $u['job_title'],
            (int)$u['id'],
        ]);
        flash('success', 'Profile updated.');
    } elseif ($act === 'password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        if (!password_verify($cur, $u['password_hash']) || strlen($new) < 8) {
            flash('error', 'Current password incorrect or new password too short.');
            redirect('profile');
        }
        db()->prepare("UPDATE staff SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
        flash('success', 'Password updated.');
    }
    redirect('profile');
}
