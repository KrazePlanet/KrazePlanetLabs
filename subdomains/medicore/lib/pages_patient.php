<?php
/* ══════════════ PATIENT PORTAL PAGES & HANDLERS ══════════════ */

function report_list(int $patient, int $limit = 0, string $statusFilter = '', string $q = ''): array {
    $where = 'r.patient_id = ?';
    $params = [$patient];
    if (in_array($statusFilter, ['processing', 'ready', 'reviewed'], true)) {
        $where .= ' AND r.status = ?';
        $params[] = $statusFilter;
    }
    if ($q !== '') {
        $where .= ' AND (r.test_type LIKE ? OR d.name LIKE ? OR CAST(r.id AS CHAR) LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    $sql = "SELECT r.id, r.test_type, r.sample_type, r.collected_at, r.reported_at, r.status, r.result_summary, d.name AS doctor
            FROM reports r
            JOIN users d ON d.id = r.ordered_by
            WHERE $where
            ORDER BY r.collected_at DESC" . ($limit > 0 ? " LIMIT " . (int)$limit : '');
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

function report_rows_html(array $rows): string {
    if (!$rows) {
        return '<div class="empty">' . icon('file', 28) . '<div>No laboratory reports match your criteria.</div><a href="' . url('portal/book-test') . '" class="btn btn-p btn-sm" style="margin-top:12px">Schedule a Lab Test</a></div>';
    }
    $o = '<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Report #</th><th>Investigation</th><th class="hide-sm">Collected</th><th class="hide-sm">Clinician</th><th>Status</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $o .= '<tr>'
            . '<td class="mono muted">' . (int)$r['id'] . '</td>'
            . '<td><div style="font-weight:600">' . h($r['test_type']) . '</div><div class="small muted">' . h($r['result_summary']) . '</div></td>'
            . '<td class="hide-sm muted" style="white-space:nowrap">' . date('d M Y', strtotime($r['collected_at'])) . '</td>'
            . '<td class="hide-sm muted">' . h($r['doctor']) . '</td>'
            . '<td>' . status_tag($r['status']) . '</td>'
            . '<td style="text-align:right;white-space:nowrap">'
            . '<a class="btn btn-o btn-sm" href="' . url('portal/reports/view?id=' . (int)$r['id']) . '">View</a>'
            . '</td></tr>';
    }
    return $o . '</tbody></table></div>';
}

function portal_home(): void {
    $u = require_login();
    if ($u['role'] === 'doctor') {
        redirect('portal/clinician');
    }
    if ($u['role'] === 'admin') {
        redirect('portal/admin/users');
    }

    $uid = (int)$u['id'];
    $pdo = db();
    $reports = report_list($uid, 5);

    $stCount = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE patient_id=?");
    $stCount->execute([$uid]);
    $nrep = (int)$stCount->fetchColumn();

    $stRxCount = $pdo->prepare("SELECT COUNT(*) FROM prescriptions WHERE patient_id=? AND status='active'");
    $stRxCount->execute([$uid]);
    $nrx = (int)$stRxCount->fetchColumn();

    $stDocCount = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE patient_id=?");
    $stDocCount->execute([$uid]);
    $ndoc = (int)$stDocCount->fetchColumn();

    $stUpcoming = $pdo->prepare(
        "SELECT a.*, d.name AS doctor, d.department
         FROM appointments a
         JOIN users d ON d.id = a.doctor_id
         WHERE a.patient_id = ? AND a.status = 'scheduled' AND a.appointment_date >= CURDATE()
         ORDER BY a.appointment_date ASC, a.id ASC LIMIT 4"
    );
    $stUpcoming->execute([$uid]);
    $upcoming = $stUpcoming->fetchAll();

    $stActiveRx = $pdo->prepare(
        "SELECT rx.*, d.name AS doctor
         FROM prescriptions rx
         JOIN users d ON d.id = rx.doctor_id
         WHERE rx.patient_id = ? AND rx.status = 'active'
         ORDER BY rx.prescribed_date DESC LIMIT 4"
    );
    $stActiveRx->execute([$uid]);
    $activeRx = $stActiveRx->fetchAll();

    $primaryDoc = null;
    if (!empty($u['assigned_doctor_id'])) {
        $stDoc = $pdo->prepare("SELECT name, department, qualification FROM users WHERE id=?");
        $stDoc->execute([(int)$u['assigned_doctor_id']]);
        $primaryDoc = $stDoc->fetch();
    }

    portal_open('Patient Dashboard', 'portal');
    ?>
    <div class="ph">
      <div>
        <h1>Welcome, <?= h(explode(' ', $u['name'])[0]) ?></h1>
        <p class="muted small">
          MRN <span class="mono"><?= mrn($uid) ?></span>
          <?php if ($primaryDoc): ?> · Primary Clinician: <strong><?= h($primaryDoc['name']) ?></strong> (<?= h($primaryDoc['department']) ?>)<?php endif; ?>
        </p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= url('portal/appointments') ?>" class="btn btn-o btn-sm"><?= icon('calendar', 14) ?> Appointments</a>
        <a href="<?= url('portal/book-test') ?>" class="btn btn-p btn-sm"><?= icon('plus', 14) ?> Book Lab Test</a>
      </div>
    </div>

    <div class="mc-patient-banner">
      <div class="mc-kv-grid" style="flex:1">
        <div>
          <div class="mc-kv-label">Age / Sex</div>
          <div class="mc-kv-val"><?= age($u['dob']) ?> yrs · <?= sex($u['gender']) ?></div>
        </div>
        <div>
          <div class="mc-kv-label">Blood Group</div>
          <div class="mc-kv-val"><?= h($u['blood_group'] ?: 'Not recorded') ?></div>
        </div>
        <div>
          <div class="mc-kv-label">Known Allergies</div>
          <div class="mc-kv-val" style="<?= strcasecmp($u['allergies'], 'None known') !== 0 ? 'color:var(--mc-red)' : '' ?>"><?= h($u['allergies']) ?></div>
        </div>
        <div>
          <div class="mc-kv-label">Emergency Contact</div>
          <div class="mc-kv-val"><?= h($u['emergency_contact'] ?: 'Not on file') ?></div>
        </div>
      </div>
      <a href="<?= url('portal/profile') ?>" class="btn btn-o btn-sm">Update Info</a>
    </div>

    <div class="mc-summary-strip">
      <div class="mc-summary-cell">
        <div class="k">Upcoming Visits</div>
        <div class="v"><?= count($upcoming) ?></div>
        <div class="sub"><a href="<?= url('portal/appointments') ?>">Manage schedule</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Lab Reports</div>
        <div class="v"><?= $nrep ?></div>
        <div class="sub"><a href="<?= url('portal/reports') ?>">View all results</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Active Medications</div>
        <div class="v"><?= $nrx ?></div>
        <div class="sub"><a href="<?= url('portal/prescriptions') ?>">Prescription list</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Medical Documents</div>
        <div class="v"><?= $ndoc ?></div>
        <div class="sub"><a href="<?= url('portal/documents') ?>">Open records</a></div>
      </div>
    </div>

    <div class="grid g2" style="margin-bottom:18px;align-items:start">
      <div class="card">
        <div class="card-hdr">
          <h2>Upcoming Appointments</h2>
          <a href="<?= url('portal/appointments') ?>" class="small" style="font-weight:600">All visits →</a>
        </div>
        <?php if (!$upcoming): ?>
          <div class="empty">
            <div>No upcoming appointments scheduled.</div>
            <a href="<?= url('portal/appointments') ?>" class="btn btn-o btn-sm" style="margin-top:10px">Book Consultation</a>
          </div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Date &amp; Time</th><th>Clinician</th><th>Type</th></tr></thead>
              <tbody>
                <?php foreach ($upcoming as $a): ?>
                <tr>
                  <td>
                    <div style="font-weight:600"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div>
                    <div class="small muted mono"><?= h($a['appointment_time']) ?></div>
                  </td>
                  <td>
                    <div style="font-weight:500"><?= h($a['doctor']) ?></div>
                    <div class="small muted"><?= h($a['department']) ?> · <?= h($a['reason']) ?></div>
                  </td>
                  <td><span class="tag t-teal"><?= h($a['visit_type'] ?? 'In-Person') ?></span></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hdr">
          <h2>Active Prescriptions</h2>
          <a href="<?= url('portal/prescriptions') ?>" class="small" style="font-weight:600">All medications →</a>
        </div>
        <?php if (!$activeRx): ?>
          <div class="empty">No active prescriptions on record.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Medication</th><th>Regimen</th><th class="hide-sm">Prescriber</th></tr></thead>
              <tbody>
                <?php foreach ($activeRx as $rx): ?>
                <tr>
                  <td>
                    <div style="font-weight:600"><?= h($rx['medication']) ?></div>
                    <div class="small muted"><?= h($rx['instructions'] ?: $rx['duration']) ?></div>
                  </td>
                  <td>
                    <div class="mono small"><?= h($rx['dosage']) ?></div>
                    <div class="small muted"><?= h($rx['frequency']) ?></div>
                  </td>
                  <td class="hide-sm small muted"><?= h($rx['doctor']) ?></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card">
      <div class="card-hdr">
        <h2>Recent Laboratory Reports</h2>
        <a href="<?= url('portal/reports') ?>" class="small" style="font-weight:600">View all reports →</a>
      </div>
      <?= report_rows_html($reports) ?>
    </div>
<?php
    portal_close();
}

function portal_reports(): void {
    $u = require_login();
    if ($u['role'] === 'doctor') redirect('portal/clinician/labs');
    $status = trim($_GET['status'] ?? '');
    $q      = trim($_GET['q'] ?? '');
    $rows   = report_list((int)$u['id'], 0, $status, $q);

    portal_open('Laboratory Reports', 'portal/reports');
    ?>
    <div class="ph">
      <div>
        <h1>Laboratory Reports</h1>
        <p class="muted small">Verified diagnostic results for MRN <span class="mono"><?= mrn((int)$u['id']) ?></span>.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <form method="GET" action="<?= url('portal/reports') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
          <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search test or report #" style="width:200px">
          <select name="status" class="in" style="width:130px" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="ready" <?= $status === 'ready' ? 'selected' : '' ?>>Ready</option>
            <option value="reviewed" <?= $status === 'reviewed' ? 'selected' : '' ?>>Reviewed</option>
            <option value="processing" <?= $status === 'processing' ? 'selected' : '' ?>>Processing</option>
          </select>
          <button class="btn btn-o btn-sm">Filter</button>
        </form>
        <a href="<?= url('portal/book-test') ?>" class="btn btn-p btn-sm"><?= icon('plus', 14) ?> Book Lab Test</a>
      </div>
    </div>
    <div class="card"><?= report_rows_html($rows) ?></div>
<?php
    portal_close();
}

function load_report(int $id): ?array {
    $st = db()->prepare(
        'SELECT r.*, d.name AS doctor, d.department, p.name AS patient_name, p.gender, p.dob, p.phone
         FROM reports r
         JOIN users d ON d.id = r.ordered_by
         JOIN users p ON p.id = r.patient_id
         WHERE r.id = ?'
    );
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function portal_report_view(): void {
    $u = require_login();
    $r = load_report((int)($_GET['id'] ?? 0));
    if (!$r || (!in_array($u['role'], ['doctor', 'admin'], true) && (int)$r['patient_id'] !== (int)$u['id'])) {
        audit_log('REPORT_ACCESS_DENIED', $_SERVER['REQUEST_URI'] ?? '/portal/reports/view', 'denied', 'Ownership check prevented cross-patient report read');
        page_404('We could not locate that laboratory report for your account.');
        return;
    }
    $detail = json_decode($r['result_detail'], true) ?: [];
    $isStaff = in_array($u['role'], ['doctor', 'admin'], true);
    portal_open($r['test_type'], $isStaff ? 'portal/clinician/labs' : 'portal/reports');
    ?>
    <div class="ph">
      <div>
        <a href="<?= url($isStaff ? 'portal/clinician/patients/view?id=' . (int)$r['patient_id'] : 'portal/reports') ?>" class="small">← Back</a>
        <h1 style="margin-top:4px"><?= h($r['test_type']) ?></h1>
        <p class="muted small">Report #<span class="mono"><?= (int)$r['id'] ?></span> · <?= status_tag($r['status']) ?></p>
      </div>
      <a href="<?= url('portal/reports/print?id=' . (int)$r['id']) ?>" target="_blank" class="btn btn-n btn-sm"><?= icon('print', 14) ?> Print / PDF</a>
    </div>
    <div class="card pad" style="margin-bottom:16px">
      <div class="mc-kv-grid">
        <div><div class="mc-kv-label">Patient</div><div class="mc-kv-val"><?= h($r['patient_name']) ?></div></div>
        <div><div class="mc-kv-label">Ordering Clinician</div><div class="mc-kv-val"><?= h($r['doctor']) ?></div></div>
        <div><div class="mc-kv-label">Specimen</div><div class="mc-kv-val"><?= h($r['sample_type']) ?></div></div>
        <div><div class="mc-kv-label">Collected</div><div class="mc-kv-val"><?= date('d M Y, h:i A', strtotime($r['collected_at'])) ?></div></div>
        <div><div class="mc-kv-label">Reported</div><div class="mc-kv-val"><?= date('d M Y, h:i A', strtotime($r['reported_at'])) ?></div></div>
      </div>
    </div>
    <div class="card tbl-wrap" style="margin-bottom:16px"><?= result_table($detail) ?></div>
    <div class="card pad small">
      <strong>Pathology Summary:</strong> <?= h($r['result_summary']) ?>
      <?php if (!empty($detail['remark'])): ?>
        <div class="muted" style="margin-top:4px"><?= h($detail['remark']) ?></div>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function portal_report_print(): void {
    $u = require_login();
    $r = load_report((int)($_GET['id'] ?? 0));
    if (!$r || (!in_array($u['role'], ['doctor', 'admin'], true) && (int)$r['patient_id'] !== (int)$u['id'])) {
        page_404('We could not locate that report.');
        return;
    }
    $detail = json_decode($r['result_detail'], true) ?: [];
    page_head('Report ' . $r['id']);
    ?>
<style>
  body { background: #E2E8F0; }
  .sheet { background: #fff; max-width: 820px; margin: 24px auto; padding: 38px 42px; box-shadow: 0 2px 14px rgba(15,23,42,.08); }
  .lh { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid var(--mc-teal); padding-bottom: 14px; margin-bottom: 18px; }
  .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 28px; font-size: .85rem; margin-bottom: 20px; }
  .meta span { color: var(--mc-muted); display: inline-block; width: 120px; }
  .bar { max-width: 820px; margin: 16px auto 0; display: flex; justify-content: flex-end; gap: 10px; padding: 0 4px; }
  @media print { body { background: #fff; } .bar { display: none; } .sheet { box-shadow: none; margin: 0; max-width: none; } }
</style>
<div class="bar"><button class="btn btn-n btn-sm" onclick="window.print()"><?= icon('print', 14) ?> Print / Save PDF</button></div>
<div class="sheet">
  <div class="lh">
    <div><?= logo() ?><div class="small muted" style="margin-top:8px">Department of Pathology &amp; Laboratory Medicine<br>Plot 14, Sector 8 Health Park, Andheri East, Mumbai</div></div>
    <div class="small muted" style="text-align:right">Report #<b class="mono" style="color:var(--mc-ink)"><?= (int)$r['id'] ?></b><br>Lab Desk: +91 (022) 5550-0142</div>
  </div>
  <div class="meta">
    <div><span>Patient Name</span><b><?= h($r['patient_name']) ?></b></div>
    <div><span>MRN</span><span class="mono"><?= mrn((int)$r['patient_id']) ?></span></div>
    <div><span>Age / Sex</span><?= age($r['dob']) ?> yrs / <?= sex($r['gender']) ?></div>
    <div><span>Mobile</span><?= h($r['phone'] ?: '—') ?></div>
    <div><span>Referred By</span><?= h($r['doctor']) ?></div>
    <div><span>Specimen</span><?= h($r['sample_type']) ?></div>
    <div><span>Collected</span><?= date('d M Y, h:i A', strtotime($r['collected_at'])) ?></div>
    <div><span>Reported</span><?= date('d M Y, h:i A', strtotime($r['reported_at'])) ?></div>
  </div>
  <h2 style="font-size:1rem;text-align:center;margin-bottom:12px;text-transform:uppercase;letter-spacing:0.8px"><?= h($r['test_type']) ?></h2>
  <?= result_table($detail) ?>
  <p class="small" style="margin-top:16px"><b>Interpretation:</b> <?= h($r['result_summary']) ?> <?= h($detail['remark'] ?? '') ?></p>
  <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:42px" class="small">
    <div class="muted">Verified electronic diagnostic report.</div>
    <div style="text-align:right"><b>Dr. S. Khan</b><br><span class="muted">MD (Pathology), Consultant Pathologist</span></div>
  </div>
</div>
</body></html>
<?php
}

function portal_book_test(): void {
    $u = require_login();
    if ($u['role'] !== 'patient') redirect('portal/clinician/labs');
    $preTest = trim($_GET['test'] ?? '');

    portal_open('Book a Lab Test', 'portal/book-test');
    ?>
    <div class="ph">
      <div>
        <h1>Schedule a Laboratory Test</h1>
        <p class="muted small">Arrange home sample collection or walk-in phlebotomy at the Diagnostic Centre.</p>
      </div>
    </div>
    <form class="card pad" method="POST" action="<?= url('portal/book-test') ?>" style="max-width:640px">
      <?= csrf_field() ?>
      <div class="form-row">
        <label class="l">Investigation</label>
        <select class="in" name="test">
          <?php foreach (TESTS as $c => [$n, $p, $s, $prep]): ?>
          <option value="<?= h($c) ?>" <?= $preTest === $c ? 'selected' : '' ?>><?= h($n) ?> — ₹<?= number_format($p) ?> (<?= h($prep) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-row">
        <label class="l">Collection Mode</label>
        <select class="in" name="mode">
          <option value="home">Home Sample Collection</option>
          <option value="walkin">Walk-in at Diagnostic Centre (Ground Floor)</option>
        </select>
      </div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Preferred Date</label><input class="in" type="date" name="date" required value="<?= date('Y-m-d') ?>" min="<?= date('Y-m-d') ?>"></div>
        <div class="form-row"><label class="l">Time Window</label><select class="in" name="slot"><option>07:00 – 08:00 AM</option><option>08:00 – 09:00 AM</option><option>09:00 – 10:00 AM</option><option>10:00 – 11:00 AM</option></select></div>
      </div>
      <button class="btn btn-p">Confirm Diagnostic Booking</button>
    </form>
<?php
    portal_close();
}

function action_book_test(): void {
    $u = require_login();
    verify_csrf();
    $code = $_POST['test'] ?? '';
    if (!isset(TESTS[$code]) || $u['role'] !== 'patient') {
        flash('error', 'Please select a valid laboratory panel.');
        redirect('portal/book-test');
    }
    $pathId = (int)db()->query("SELECT id FROM users WHERE role='doctor' AND department LIKE 'Pathology%' LIMIT 1")->fetchColumn();
    $id = insert_report(db(), (int)$u['id'], $pathId, $code, time() - 8 * 3600, 'ready');
    audit_log('LAB_BOOKED', '/portal/book-test', 'allowed', 'Report #' . $id . ' (' . $code . ')');
    flash('success', 'Your sample has been processed and Report #' . $id . ' is ready to view.');
    redirect('portal/reports/view?id=' . $id);
}

function portal_appointments(): void {
    $u = require_login();
    if ($u['role'] === 'doctor') redirect('portal/clinician/appointments');
    $uid = (int)$u['id'];

    $st = db()->prepare(
        "SELECT a.*, d.name AS doctor, COALESCE(NULLIF(a.department, ''), d.department) AS dept_name
         FROM appointments a
         JOIN users d ON d.id = a.doctor_id
         WHERE a.patient_id = ?
         ORDER BY a.appointment_date DESC, a.id DESC"
    );
    $st->execute([$uid]);
    $all = $st->fetchAll();

    $today = date('Y-m-d');
    $upcoming = array_values(array_filter($all, fn($a) => $a['status'] === 'scheduled' && $a['appointment_date'] >= $today));
    $history  = array_values(array_filter($all, fn($a) => !($a['status'] === 'scheduled' && $a['appointment_date'] >= $today)));

    $docs = get_clinicians(true);

    $calParam = $_GET['cal'] ?? date('Y-m');
    if (preg_match('/^(\d{4})-(\d{2})$/', $calParam, $cm)) {
        $year = (int)$cm[1];
        $month = max(1, min(12, (int)$cm[2]));
    } else {
        $year = (int)date('Y');
        $month = (int)date('m');
    }

    portal_open('Appointments', 'portal/appointments');
    ?>
    <div class="ph">
      <div>
        <h1>Appointments &amp; Visit History</h1>
        <p class="muted small">Schedule upcoming consultations, review clinic slots, and track past visits.</p>
      </div>
    </div>

    <div class="grid g2" style="margin-bottom:20px;align-items:start">
      <form class="card pad" method="POST" action="<?= url('portal/appointments') ?>">
        <?= csrf_field() ?>
        <h2 style="font-size:0.98rem;margin-bottom:14px">Schedule New Consultation</h2>
        <div class="form-row">
          <label class="l">Attending Clinician</label>
          <select class="in" name="doctor">
            <?php foreach ($docs as $d): ?>
            <option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?> — <?= h($d['department']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row">
            <label class="l">Visit Type</label>
            <select class="in" name="visit_type">
              <option value="In-Person">In-Person Outpatient</option>
              <option value="Follow-Up">Follow-Up Review</option>
              <option value="Teleconsult">Video Teleconsult</option>
            </select>
          </div>
          <div class="form-row">
            <label class="l">Preferred Date</label>
            <input class="in" type="date" name="date" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= date('Y-m-d', strtotime('+2 days')) ?>">
          </div>
        </div>
        <div class="grid g2" style="gap:12px">
          <div class="form-row">
            <label class="l">Time Slot</label>
            <select class="in" name="time">
              <?php foreach (['09:30 AM', '10:00 AM', '10:30 AM', '11:00 AM', '11:30 AM', '12:00 PM', '03:00 PM', '04:00 PM'] as $t): ?>
              <option><?= $t ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-row">
            <label class="l">Reason for Visit</label>
            <input class="in" name="reason" required maxlength="200" placeholder="e.g. Lab review">
          </div>
        </div>
        <button class="btn btn-p btn-block">Confirm Appointment</button>
      </form>

      <?= render_calendar($all, $month, $year) ?>
    </div>

    <div class="mc-ehr-tabs">
      <button type="button" class="mc-ehr-tab on" data-tab-group="appt" data-tab-btn="upcoming">Upcoming Appointments (<?= count($upcoming) ?>)</button>
      <button type="button" class="mc-ehr-tab" data-tab-group="appt" data-tab-btn="history">Appointment History (<?= count($history) ?>)</button>
    </div>

    <div class="card" data-tab-group="appt" data-tab-panel="upcoming">
      <?php if (!$upcoming): ?>
        <div class="empty"><?= icon('calendar', 28) ?><div>No upcoming appointments scheduled.</div></div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Date &amp; Time</th><th>Clinician</th><th>Visit Type</th><th class="hide-sm">Reason</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($upcoming as $a): ?>
              <tr>
                <td><div style="font-weight:600"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div><div class="small muted mono"><?= h($a['appointment_time']) ?></div></td>
                <td><div><?= h($a['doctor']) ?></div><div class="small muted"><?= h($a['dept_name']) ?></div></td>
                <td><span class="tag t-grey"><?= h($a['visit_type'] ?? 'In-Person') ?></span></td>
                <td class="hide-sm muted"><?= h($a['reason']) ?></td>
                <td><?= status_tag($a['status']) ?></td>
                <td style="text-align:right">
                  <form method="POST" action="<?= url('portal/appointments/cancel') ?>" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="appt_id" value="<?= (int)$a['id'] ?>">
                    <button type="submit" class="btn btn-o btn-sm">Cancel</button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <div class="card" data-tab-group="appt" data-tab-panel="history" style="display:none">
      <?php if (!$history): ?>
        <div class="empty"><?= icon('clock', 28) ?><div>No past appointments recorded.</div></div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Date &amp; Time</th><th>Clinician</th><th>Reason</th><th class="hide-sm">Visit Notes</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($history as $a): ?>
              <tr>
                <td><div style="font-weight:600"><?= date('d M Y', strtotime($a['appointment_date'])) ?></div><div class="small muted mono"><?= h($a['appointment_time']) ?></div></td>
                <td><div><?= h($a['doctor']) ?></div><div class="small muted"><?= h($a['dept_name']) ?></div></td>
                <td class="muted"><?= h($a['reason']) ?></td>
                <td class="hide-sm small muted"><?= h($a['notes'] ?: '—') ?></td>
                <td><?= status_tag($a['status']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function action_book_appointment(): void {
    $u = require_login();
    verify_csrf();
    $doc    = (int)($_POST['doctor'] ?? 0);
    $date   = $_POST['date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');
    $time   = $_POST['time'] ?? '';
    $vtype  = in_array($_POST['visit_type'] ?? '', ['In-Person', 'Follow-Up', 'Teleconsult'], true) ? $_POST['visit_type'] : 'In-Person';

    $st = db()->prepare("SELECT department FROM users WHERE id=? AND role='doctor' AND status='active'");
    $st->execute([$doc]);
    $dept = $st->fetchColumn();

    if ($u['role'] !== 'patient' || $dept === false || $reason === '' || !DateTime::createFromFormat('Y-m-d', $date) || $date <= date('Y-m-d') || !preg_match('/^\d\d:\d\d [AP]M$/', $time)) {
        flash('error', 'Please review the appointment date, clinician, and reason.');
        redirect('portal/appointments');
    }

    db()->prepare('INSERT INTO appointments(patient_id,doctor_id,appointment_date,appointment_time,visit_type,department,reason) VALUES(?,?,?,?,?,?,?)')
        ->execute([(int)$u['id'], $doc, $date, $time, $vtype, (string)$dept, mb_substr($reason, 0, 200)]);
    flash('success', 'Consultation scheduled for ' . date('d M Y', strtotime($date)) . ' at ' . $time . '.');
    redirect('portal/appointments');
}

function action_cancel_appointment(): void {
    $u = require_login();
    verify_csrf();
    $aid = (int)($_POST['appt_id'] ?? 0);
    $st = db()->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND patient_id=? AND status='scheduled'");
    $st->execute([$aid, (int)$u['id']]);
    flash($st->rowCount() > 0 ? 'info' : 'error', $st->rowCount() > 0 ? 'Appointment cancelled.' : 'Unable to cancel that appointment.');
    redirect('portal/appointments');
}

function portal_history(): void {
    $u = require_login();
    if ($u['role'] === 'doctor') redirect('portal/clinician/patients');
    $uid = (int)$u['id'];
    $cat = trim($_GET['cat'] ?? '');

    $stDiag = db()->prepare(
        "SELECT dg.*, d.name AS doctor
         FROM diagnoses dg
         JOIN users d ON d.id = dg.doctor_id
         WHERE dg.patient_id = ?
         ORDER BY dg.onset_date DESC, dg.id DESC"
    );
    $stDiag->execute([$uid]);
    $diagnoses = $stDiag->fetchAll();

    $where = "patient_id=?";
    $params = [$uid];
    if (in_array($cat, ['condition', 'procedure', 'immunization', 'family'], true)) {
        $where .= " AND category=?";
        $params[] = $cat;
    }
    $st = db()->prepare("SELECT * FROM medical_history WHERE $where ORDER BY diagnosed_date DESC, id DESC");
    $st->execute($params);
    $items = $st->fetchAll();

    portal_open('Medical History', 'portal/history');
    ?>
    <div class="ph">
      <div>
        <h1>Medical History</h1>
        <p class="muted small">Diagnoses, procedures, immunizations, and clinical baseline.</p>
      </div>
      <div class="mc-tabs">
        <a href="<?= url('portal/history') ?>" class="mc-tab <?= $cat === '' ? 'on' : '' ?>">All</a>
        <a href="<?= url('portal/history?cat=condition') ?>" class="mc-tab <?= $cat === 'condition' ? 'on' : '' ?>">Conditions</a>
        <a href="<?= url('portal/history?cat=procedure') ?>" class="mc-tab <?= $cat === 'procedure' ? 'on' : '' ?>">Procedures</a>
        <a href="<?= url('portal/history?cat=immunization') ?>" class="mc-tab <?= $cat === 'immunization' ? 'on' : '' ?>">Immunizations</a>
      </div>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <div class="mc-kv-grid">
        <div><div class="mc-kv-label">Blood Group</div><div class="mc-kv-val"><?= h($u['blood_group'] ?: 'Not recorded') ?></div></div>
        <div><div class="mc-kv-label">Known Allergies</div><div class="mc-kv-val" style="<?= strcasecmp($u['allergies'], 'None known') !== 0 ? 'color:var(--mc-red)' : '' ?>"><?= h($u['allergies']) ?></div></div>
        <div><div class="mc-kv-label">Emergency Contact</div><div class="mc-kv-val"><?= h($u['emergency_contact'] ?: 'Not recorded') ?></div></div>
      </div>
    </div>

    <?php if ($diagnoses): ?>
    <div class="card" style="margin-bottom:18px">
      <div class="card-hdr"><h2>Recorded Clinical Diagnoses</h2><span class="small muted"><?= count($diagnoses) ?> diagnoses</span></div>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead><tr><th>Code</th><th>Diagnosis</th><th class="hide-sm">Clinician</th><th class="hide-sm">Onset</th><th>Severity</th><th>Status</th></tr></thead>
          <tbody>
            <?php foreach ($diagnoses as $dg): ?>
            <tr>
              <td class="mono small muted"><?= h($dg['icd_code'] ?: '—') ?></td>
              <td>
                <div style="font-weight:600"><?= h($dg['title']) ?></div>
                <?php if ($dg['notes']): ?><div class="small muted"><?= h($dg['notes']) ?></div><?php endif; ?>
              </td>
              <td class="hide-sm small muted"><?= h($dg['doctor']) ?></td>
              <td class="hide-sm small muted"><?= $dg['onset_date'] ? date('d M Y', strtotime($dg['onset_date'])) : '—' ?></td>
              <td><?= status_tag($dg['severity']) ?></td>
              <td><?= status_tag($dg['clinical_status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <div class="card">
      <div class="card-hdr"><h2>Clinical History Timeline</h2><span class="small muted"><?= count($items) ?> entries</span></div>
      <?php if (!$items): ?>
        <div class="empty"><?= icon('clipboard', 28) ?><div>No medical history entries in this category.</div></div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Category</th><th>Condition / Procedure</th><th class="hide-sm">Date</th><th>Status</th><th class="hide-sm">Clinical Notes</th></tr></thead>
            <tbody>
              <?php foreach ($items as $it): ?>
              <tr>
                <td><span class="tag t-grey"><?= h(ucfirst($it['category'])) ?></span></td>
                <td style="font-weight:600"><?= h($it['title']) ?></td>
                <td class="hide-sm muted"><?= $it['diagnosed_date'] ? date('d M Y', strtotime($it['diagnosed_date'])) : '—' ?></td>
                <td><?= status_tag($it['clinical_status']) ?></td>
                <td class="hide-sm small muted"><?= h($it['notes']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function portal_prescriptions(): void {
    $u = require_login();
    if ($u['role'] === 'doctor') redirect('portal/clinician/prescriptions');
    $uid = (int)$u['id'];
    $status = trim($_GET['status'] ?? '');

    $where = "rx.patient_id = ?";
    $params = [$uid];
    if (in_array($status, ['active', 'completed', 'discontinued'], true)) {
        $where .= " AND rx.status = ?";
        $params[] = $status;
    }

    $st = db()->prepare(
        "SELECT rx.*, d.name AS doctor, d.department
         FROM prescriptions rx
         JOIN users d ON d.id = rx.doctor_id
         WHERE $where
         ORDER BY rx.prescribed_date DESC, rx.id DESC"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    portal_open('Prescriptions', 'portal/prescriptions');
    ?>
    <div class="ph">
      <div>
        <h1>Prescriptions &amp; Medications</h1>
        <p class="muted small">Active and historical outpatient prescriptions issued by your clinicians.</p>
      </div>
      <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <div class="mc-tabs">
          <a href="<?= url('portal/prescriptions') ?>" class="mc-tab <?= $status === '' ? 'on' : '' ?>">All</a>
          <a href="<?= url('portal/prescriptions?status=active') ?>" class="mc-tab <?= $status === 'active' ? 'on' : '' ?>">Active</a>
          <a href="<?= url('portal/prescriptions?status=completed') ?>" class="mc-tab <?= $status === 'completed' ? 'on' : '' ?>">Completed</a>
        </div>
        <button type="button" class="btn btn-o btn-sm" onclick="window.print()"><?= icon('print', 14) ?> Print List</button>
      </div>
    </div>
    <div class="card">
      <?php if (!$rows): ?>
        <div class="empty"><?= icon('pill', 28) ?><div>No prescriptions match this filter.</div></div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Medication</th><th>Dosage &amp; Regimen</th><th class="hide-sm">Prescriber</th><th class="hide-sm">Issued</th><th>Status</th></tr></thead>
            <tbody>
              <?php foreach ($rows as $rx): ?>
              <tr>
                <td>
                  <div style="font-weight:600"><?= h($rx['medication']) ?></div>
                  <?php if ($rx['instructions']): ?><div class="small muted"><?= h($rx['instructions']) ?></div><?php endif; ?>
                </td>
                <td>
                  <div class="mono small"><?= h($rx['dosage']) ?> · <?= h($rx['frequency']) ?></div>
                  <div class="small muted">Duration: <?= h($rx['duration']) ?></div>
                </td>
                <td class="hide-sm"><div><?= h($rx['doctor']) ?></div><div class="small muted"><?= h($rx['department']) ?></div></td>
                <td class="hide-sm muted"><?= date('d M Y', strtotime($rx['prescribed_date'])) ?></td>
                <td><?= status_tag($rx['status']) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function portal_documents(): void {
    $u = require_login();
    $uid = (int)$u['id'];
    $type = trim($_GET['type'] ?? '');
    $where = "doc.patient_id = ?";
    $params = [$uid];
    if (in_array($type, ['Discharge Summary', 'Imaging Report', 'Referral Letter', 'Vaccination Record'], true)) {
        $where .= " AND doc.doc_type = ?";
        $params[] = $type;
    }

    $st = db()->prepare(
        "SELECT doc.*, d.name AS author
         FROM documents doc
         JOIN users d ON d.id = doc.author_id
         WHERE $where
         ORDER BY doc.issued_date DESC"
    );
    $st->execute($params);
    $docs = $st->fetchAll();

    portal_open('Medical Documents', 'portal/documents');
    ?>
    <div class="ph">
      <div>
        <h1>Medical Documents</h1>
        <p class="muted small">Discharge summaries, imaging reports, referral letters, and vaccination certificates.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <input type="search" class="in" style="width:200px" placeholder="Filter documents..." data-filter-input="#mc-doc-rows tr">
        <form method="GET" action="<?= url('portal/documents') ?>">
          <select name="type" class="in" style="width:180px" onchange="this.form.submit()">
            <option value="">All Document Types</option>
            <?php foreach (['Discharge Summary', 'Imaging Report', 'Referral Letter', 'Vaccination Record'] as $dt): ?>
            <option value="<?= h($dt) ?>" <?= $type === $dt ? 'selected' : '' ?>><?= h($dt) ?></option>
            <?php endforeach; ?>
          </select>
        </form>
      </div>
    </div>
    <div class="card">
      <?php if (!$docs): ?>
        <div class="empty"><?= icon('folder', 28) ?><div>No clinical documents found.</div></div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Type</th><th>Title</th><th class="hide-sm">Issued By</th><th class="hide-sm">Date</th><th></th></tr></thead>
            <tbody id="mc-doc-rows">
              <?php foreach ($docs as $doc): ?>
              <tr>
                <td><span class="tag t-blue"><?= h($doc['doc_type']) ?></span></td>
                <td><div style="font-weight:600"><?= h($doc['title']) ?></div><div class="small muted"><?= h($doc['summary']) ?></div></td>
                <td class="hide-sm muted"><?= h($doc['author']) ?></td>
                <td class="hide-sm muted"><?= date('d M Y', strtotime($doc['issued_date'])) ?></td>
                <td style="text-align:right"><a href="<?= url('portal/documents/view?id=' . (int)$doc['id']) ?>" class="btn btn-o btn-sm">Open</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function portal_document_view(): void {
    $u = require_login();
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare(
        "SELECT doc.*, d.name AS author, p.name AS patient_name
         FROM documents doc
         JOIN users d ON d.id = doc.author_id
         JOIN users p ON p.id = doc.patient_id
         WHERE doc.id = ?"
    );
    $st->execute([$id]);
    $doc = $st->fetch();

    if (!$doc || (!in_array($u['role'], ['doctor', 'admin'], true) && (int)$doc['patient_id'] !== (int)$u['id'])) {
        audit_log('DOCUMENT_ACCESS_DENIED', $_SERVER['REQUEST_URI'] ?? '/portal/documents/view', 'denied', 'Ownership check blocked cross-patient document view');
        page_404('Document not found for your account.');
        return;
    }

    portal_open($doc['title'], 'portal/documents');
    ?>
    <div class="ph">
      <div>
        <a href="<?= url($u['role'] === 'patient' ? 'portal/documents' : 'portal/clinician/patients/view?id=' . (int)$doc['patient_id']) ?>" class="small">← Back</a>
        <h1 style="margin-top:4px"><?= h($doc['title']) ?></h1>
        <p class="muted small"><?= h($doc['doc_type']) ?> · Issued <?= date('d M Y', strtotime($doc['issued_date'])) ?> by <?= h($doc['author']) ?></p>
      </div>
      <button type="button" class="btn btn-o btn-sm" onclick="window.print()"><?= icon('print', 14) ?> Print</button>
    </div>
    <div class="card pad">
      <div class="small muted" style="margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--mc-border)">
        Patient: <strong style="color:var(--mc-ink)"><?= h($doc['patient_name']) ?></strong> (<span class="mono"><?= mrn((int)$doc['patient_id']) ?></span>)
      </div>
      <pre style="white-space:pre-wrap;font-family:var(--mc-sans);font-size:0.9rem;line-height:1.65;color:var(--mc-ink-2)"><?= h($doc['content']) ?></pre>
    </div>
<?php
    portal_close();
}

function portal_profile(): void {
    $u = require_login();
    $primaryDoc = null;
    if (!empty($u['assigned_doctor_id'])) {
        $stDoc = db()->prepare("SELECT name, department FROM users WHERE id=?");
        $stDoc->execute([(int)$u['assigned_doctor_id']]);
        $primaryDoc = $stDoc->fetch();
    }

    portal_open('Personal Information', 'portal/profile');
    ?>
    <div class="ph">
      <div>
        <h1>Personal Information</h1>
        <p class="muted small">Demographics, emergency contact, clinical baseline, and insurance details.</p>
      </div>
      <a href="<?= url('portal/settings') ?>" class="btn btn-o btn-sm"><?= icon('settings', 14) ?> Account Settings</a>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <div class="mc-kv-grid">
        <div><div class="mc-kv-label">Full Name</div><div class="mc-kv-val"><?= h($u['name']) ?></div></div>
        <div><div class="mc-kv-label">Email</div><div class="mc-kv-val"><?= h($u['email']) ?></div></div>
        <div><div class="mc-kv-label"><?= $u['role'] === 'patient' ? 'Medical Record No.' : 'Role / Dept' ?></div><div class="mc-kv-val mono"><?= $u['role'] === 'patient' ? mrn((int)$u['id']) : h(ucfirst($u['role']) . ' · ' . $u['department']) ?></div></div>
        <?php if ($u['role'] === 'patient'): ?>
        <div><div class="mc-kv-label">Date of Birth</div><div class="mc-kv-val"><?= $u['dob'] ? date('d M Y', strtotime($u['dob'])) . ' (' . age($u['dob']) . ' yrs)' : '—' ?></div></div>
        <div><div class="mc-kv-label">Sex</div><div class="mc-kv-val"><?= sex($u['gender']) ?></div></div>
        <div><div class="mc-kv-label">Primary Clinician</div><div class="mc-kv-val"><?= $primaryDoc ? h($primaryDoc['name'] . ' (' . $primaryDoc['department'] . ')') : 'Unassigned' ?></div></div>
        <?php endif; ?>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('portal/profile') ?>" style="max-width:740px">
      <?= csrf_field() ?>
      <h2 style="font-size:0.98rem;margin-bottom:14px">Contact, Emergency &amp; Coverage Details</h2>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Mobile Number</label><input class="in" name="phone" value="<?= h($u['phone']) ?>" maxlength="20"></div>
        <div class="form-row"><label class="l">City</label><input class="in" name="city" value="<?= h($u['city']) ?>" maxlength="80"></div>
      </div>
      <div class="form-row"><label class="l">Residential Address</label><input class="in" name="address" value="<?= h($u['address'] ?? '') ?>" maxlength="255" placeholder="Street address, apartment, postal code"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row">
          <label class="l">Blood Group</label>
          <select class="in" name="blood_group">
            <option value="">Not known</option>
            <?php foreach (['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'] as $b): ?>
            <option <?= $u['blood_group'] === $b ? 'selected' : '' ?>><?= $b ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label class="l">Known Allergies</label><input class="in" name="allergies" value="<?= h($u['allergies']) ?>" maxlength="200"></div>
      </div>
      <div class="form-row"><label class="l">Emergency Contact</label><input class="in" name="emergency_contact" value="<?= h($u['emergency_contact'] ?? '') ?>" maxlength="120" placeholder="Full name and phone number"></div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Health Plan / Insurer</label><input class="in" name="insurance_provider" value="<?= h($u['insurance_provider'] ?? '') ?>" maxlength="120" placeholder="Optional"></div>
        <div class="form-row"><label class="l">Policy Number</label><input class="in" name="policy_number" value="<?= h($u['policy_number'] ?? '') ?>" maxlength="80" placeholder="Optional"></div>
      </div>
      <button class="btn btn-p">Save Personal Information</button>
    </form>
<?php
    portal_close();
}

function action_profile(): void {
    $u = require_login();
    verify_csrf();
    $bg = in_array($_POST['blood_group'] ?? '', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], true) ? $_POST['blood_group'] : null;
    db()->prepare('UPDATE users SET phone=?,city=?,address=?,blood_group=?,allergies=?,emergency_contact=?,insurance_provider=?,policy_number=? WHERE id=?')->execute([
        mb_substr(trim($_POST['phone'] ?? ''), 0, 20),
        mb_substr(trim($_POST['city'] ?? ''), 0, 80),
        mb_substr(trim($_POST['address'] ?? ''), 0, 255),
        $bg,
        mb_substr(trim($_POST['allergies'] ?? '') ?: 'None known', 0, 200),
        mb_substr(trim($_POST['emergency_contact'] ?? ''), 0, 120),
        mb_substr(trim($_POST['insurance_provider'] ?? ''), 0, 120),
        mb_substr(trim($_POST['policy_number'] ?? ''), 0, 80),
        (int)$u['id'],
    ]);
    flash('success', 'Personal information updated.');
    redirect('portal/profile');
}

function portal_settings(): void {
    $u = require_login();
    $prefs = array_filter(explode(',', (string)($u['notification_prefs'] ?? 'email_reports,email_appts')));

    portal_open('Account Settings', 'portal/settings');
    ?>
    <div class="ph">
      <div>
        <h1>Account Settings</h1>
        <p class="muted small">Manage portal password, notification preferences, and session security.</p>
      </div>
    </div>

    <div class="grid g2" style="align-items:start;gap:20px">
      <form class="card pad" method="POST" action="<?= url('portal/settings') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Change Password</h2>
        <div class="form-row"><label class="l">Current Password</label><input class="in" type="password" name="current_password" required autocomplete="current-password"></div>
        <div class="form-row"><label class="l">New Password</label><input class="in" type="password" name="new_password" required minlength="8" autocomplete="new-password"></div>
        <div class="form-row"><label class="l">Confirm New Password</label><input class="in" type="password" name="confirm_password" required minlength="8" autocomplete="new-password"></div>
        <button class="btn btn-p">Update Password</button>
      </form>

      <div style="display:flex;flex-direction:column;gap:18px">
        <form class="card pad" method="POST" action="<?= url('portal/settings') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="prefs">
          <h2 style="font-size:0.98rem;margin-bottom:12px">Notification Preferences</h2>
          <label style="display:flex;gap:9px;align-items:flex-start;margin-bottom:10px;font-size:0.85rem">
            <input type="checkbox" name="prefs[]" value="email_reports" <?= in_array('email_reports', $prefs, true) ? 'checked' : '' ?> style="margin-top:3px">
            <span><strong>Laboratory Report Ready</strong><div class="small muted">Email notice when verified diagnostic reports are published.</div></span>
          </label>
          <label style="display:flex;gap:9px;align-items:flex-start;margin-bottom:10px;font-size:0.85rem">
            <input type="checkbox" name="prefs[]" value="email_appts" <?= in_array('email_appts', $prefs, true) ? 'checked' : '' ?> style="margin-top:3px">
            <span><strong>Appointment Reminders</strong><div class="small muted">Email confirmations and 24-hour consultation reminders.</div></span>
          </label>
          <label style="display:flex;gap:9px;align-items:flex-start;margin-bottom:14px;font-size:0.85rem">
            <input type="checkbox" name="prefs[]" value="sms_reminders" <?= in_array('sms_reminders', $prefs, true) ? 'checked' : '' ?> style="margin-top:3px">
            <span><strong>SMS Visit Alerts</strong><div class="small muted">Mobile alerts for clinic schedule changes or lab collection windows.</div></span>
          </label>
          <button class="btn btn-o btn-sm">Save Preferences</button>
        </form>

        <div class="card pad">
          <h2 style="font-size:0.98rem;margin-bottom:10px">Account Summary</h2>
          <div class="mc-kv-grid">
            <div><div class="mc-kv-label">Registered Email</div><div class="small" style="font-weight:600"><?= h($u['email']) ?></div></div>
            <div><div class="mc-kv-label">Account Status</div><div><?= status_tag($u['status'] ?? 'active') ?></div></div>
            <div><div class="mc-kv-label">Member Since</div><div class="small"><?= date('d M Y', strtotime($u['created_at'])) ?></div></div>
            <div><div class="mc-kv-label">Session Policy</div><div class="small muted">30 min inactivity timeout</div></div>
          </div>
        </div>
      </div>
    </div>
<?php
    portal_close();
}

function action_settings(): void {
    $u = require_login();
    verify_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'password') {
        $cur  = $_POST['current_password'] ?? '';
        $new  = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';

        if (!password_verify($cur, $u['password_hash'])) {
            flash('error', 'Current password is incorrect.');
            redirect('portal/settings');
        }
        if (strlen($new) < 8 || $new !== $conf) {
            flash('error', 'New password must be at least 8 characters and match confirmation.');
            redirect('portal/settings');
        }
        db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), (int)$u['id']]);
        audit_log('PASSWORD_CHANGED', '/portal/settings', 'allowed', 'User updated portal password');
        flash('success', 'Your account password has been updated.');
    } elseif ($act === 'prefs') {
        $allowed = ['email_reports', 'email_appts', 'sms_reminders'];
        $chosen = array_values(array_intersect($allowed, (array)($_POST['prefs'] ?? [])));
        db()->prepare('UPDATE users SET notification_prefs=? WHERE id=?')->execute([implode(',', $chosen), (int)$u['id']]);
        flash('success', 'Notification preferences saved.');
    }
    redirect('portal/settings');
}
