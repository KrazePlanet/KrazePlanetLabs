<?php
/* ══════════════ CLINICIAN EHR WORKSPACE & CLINICAL APIs ══════════════ */

function clinician_is_scoped(array $u): bool {
    return is_secure_mode() && $u['role'] === 'doctor';
}

function clinician_patient_options(array $u): array {
    if (clinician_is_scoped($u)) {
        $st = db()->prepare("SELECT id, name FROM users WHERE role='patient' AND assigned_doctor_id=? ORDER BY name");
        $st->execute([(int)$u['id']]);
        return $st->fetchAll();
    }
    return db()->query("SELECT id, name FROM users WHERE role='patient' ORDER BY name")->fetchAll();
}

function clinician_home(): void {
    $u = authorize_clinician_access();
    $pdo = db();
    $scoped = clinician_is_scoped($u);
    $docId = (int)$u['id'];

    if ($scoped) {
        $stPat = $pdo->prepare("SELECT COUNT(*) FROM users WHERE role='patient' AND assigned_doctor_id=?");
        $stPat->execute([$docId]);
        $nPatients = (int)$stPat->fetchColumn();

        $stAppt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id=? AND status='scheduled'");
        $stAppt->execute([$docId]);
        $nAppts = (int)$stAppt->fetchColumn();

        $stLabs = $pdo->prepare("SELECT COUNT(*) FROM reports WHERE ordered_by=? AND status='ready'");
        $stLabs->execute([$docId]);
        $nLabs = (int)$stLabs->fetchColumn();

        $stDiag = $pdo->prepare("SELECT COUNT(*) FROM diagnoses WHERE doctor_id=? AND clinical_status='active'");
        $stDiag->execute([$docId]);
        $nDiag = (int)$stDiag->fetchColumn();

        $stApptRows = $pdo->prepare(
            "SELECT a.*, p.name AS patient_name
             FROM appointments a
             JOIN users p ON p.id = a.patient_id
             WHERE a.doctor_id=? AND a.status='scheduled'
             ORDER BY a.appointment_date ASC, a.id ASC LIMIT 5"
        );
        $stApptRows->execute([$docId]);
        $upcomingAppts = $stApptRows->fetchAll();

        $stLabRows = $pdo->prepare(
            "SELECT r.*, p.name AS patient_name
             FROM reports r
             JOIN users p ON p.id = r.patient_id
             WHERE r.ordered_by=? AND r.status='ready'
             ORDER BY r.collected_at DESC LIMIT 5"
        );
        $stLabRows->execute([$docId]);
        $pendingLabs = $stLabRows->fetchAll();

        $stNotes = $pdo->prepare(
            "SELECT cn.*, p.name AS patient_name, a.name AS author_name
             FROM clinical_notes cn
             JOIN users p ON p.id = cn.patient_id
             JOIN users a ON a.id = cn.author_id
             WHERE p.assigned_doctor_id=? OR cn.author_id=?
             ORDER BY cn.id DESC LIMIT 6"
        );
        $stNotes->execute([$docId, $docId]);
        $recentNotes = $stNotes->fetchAll();
    } else {
        $nPatients = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='patient'")->fetchColumn();
        $nAppts    = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE status='scheduled'")->fetchColumn();
        $nLabs     = (int)$pdo->query("SELECT COUNT(*) FROM reports WHERE status='ready'")->fetchColumn();
        $nDiag     = (int)$pdo->query("SELECT COUNT(*) FROM diagnoses WHERE clinical_status='active'")->fetchColumn();

        $upcomingAppts = $pdo->query(
            "SELECT a.*, p.name AS patient_name
             FROM appointments a
             JOIN users p ON p.id = a.patient_id
             WHERE a.status='scheduled'
             ORDER BY a.appointment_date ASC, a.id ASC LIMIT 5"
        )->fetchAll();

        $pendingLabs = $pdo->query(
            "SELECT r.*, p.name AS patient_name
             FROM reports r
             JOIN users p ON p.id = r.patient_id
             WHERE r.status='ready'
             ORDER BY r.collected_at DESC LIMIT 5"
        )->fetchAll();

        $recentNotes = $pdo->query(
            "SELECT cn.*, p.name AS patient_name, a.name AS author_name
             FROM clinical_notes cn
             JOIN users p ON p.id = cn.patient_id
             JOIN users a ON a.id = cn.author_id
             ORDER BY cn.id DESC LIMIT 6"
        )->fetchAll();
    }

    portal_open('Clinical Dashboard', 'portal/clinician');
    ?>
    <div class="ph">
      <div>
        <h1>Clinical Dashboard</h1>
        <p class="muted small">
          <?= h($u['name']) ?> · <?= h($u['department'] ?: 'Medical Staff') ?>
          <?= $scoped ? ' · Assigned Care Panel' : '' ?>
        </p>
      </div>
      <form method="GET" action="<?= url('portal/clinician/patients') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" placeholder="Find patient by name or MRN (/)" style="width:240px">
        <button class="btn btn-p btn-sm"><?= icon('search', 14) ?> Search Chart</button>
      </form>
    </div>

    <div class="mc-summary-strip">
      <div class="mc-summary-cell">
        <div class="k"><?= $scoped ? 'Care Panel Patients' : 'Patient Registry' ?></div>
        <div class="v"><?= $nPatients ?></div>
        <div class="sub"><a href="<?= url('portal/clinician/patients') ?>">Open patient directory</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Scheduled Visits</div>
        <div class="v"><?= $nAppts ?></div>
        <div class="sub"><a href="<?= url('portal/clinician/appointments') ?>">Outpatient schedule</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Pending Lab Reviews</div>
        <div class="v"><?= $nLabs ?></div>
        <div class="sub"><a href="<?= url('portal/clinician/labs?status=ready') ?>">Review queue</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Active Diagnoses</div>
        <div class="v"><?= $nDiag ?></div>
        <div class="sub"><a href="<?= url('portal/clinician/diagnoses') ?>">Diagnoses registry</a></div>
      </div>
    </div>

    <div class="grid g2" style="margin-bottom:18px;align-items:start">
      <div class="card">
        <div class="card-hdr">
          <h2>Scheduled Consultations</h2>
          <a href="<?= url('portal/clinician/appointments') ?>" class="small" style="font-weight:600">Full schedule →</a>
        </div>
        <?php if (!$upcomingAppts): ?>
          <div class="empty">No scheduled appointments in queue.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Date &amp; Time</th><th>Patient</th><th>Visit</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($upcomingAppts as $a): ?>
                <tr>
                  <td><div style="font-weight:600"><?= date('d M', strtotime($a['appointment_date'])) ?></div><div class="small muted mono"><?= h($a['appointment_time']) ?></div></td>
                  <td>
                    <a href="<?= url('portal/clinician/patients/view?id=' . (int)$a['patient_id']) ?>" style="font-weight:600"><?= h($a['patient_name']) ?></a>
                    <div class="small muted"><?= h($a['reason']) ?></div>
                  </td>
                  <td><span class="tag t-grey"><?= h($a['visit_type'] ?? 'In-Person') ?></span></td>
                  <td style="text-align:right"><a href="<?= url('portal/clinician/patients/view?id=' . (int)$a['patient_id']) ?>" class="btn btn-o btn-sm">Chart</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hdr">
          <h2>Pending Laboratory Reviews</h2>
          <a href="<?= url('portal/clinician/labs?status=ready') ?>" class="small" style="font-weight:600">All labs →</a>
        </div>
        <?php if (!$pendingLabs): ?>
          <div class="empty">All ordered laboratory reports have been reviewed.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Report</th><th>Patient</th><th>Result Note</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($pendingLabs as $lb): ?>
                <tr>
                  <td class="mono small">#<?= (int)$lb['id'] ?></td>
                  <td>
                    <a href="<?= url('portal/clinician/patients/view?id=' . (int)$lb['patient_id'] . '&tab=labs') ?>" style="font-weight:600"><?= h($lb['patient_name']) ?></a>
                    <div class="small muted"><?= h($lb['test_type']) ?></div>
                  </td>
                  <td class="small muted"><?= h(mb_strimwidth($lb['result_summary'], 0, 56, '…')) ?></td>
                  <td style="text-align:right"><a href="<?= url('portal/reports/view?id=' . (int)$lb['id']) ?>" class="btn btn-o btn-sm">Review</a></td>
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
        <h2>Recent Consultation Records &amp; Clinical Notes</h2>
        <a href="<?= url('portal/clinician/consultations') ?>" class="small" style="font-weight:600">All consultations →</a>
      </div>
      <?php if (!$recentNotes): ?>
        <div class="empty">No clinical notes recorded.</div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Patient</th><th>Type</th><th class="hide-sm">Vitals</th><th class="hide-sm">Assessment</th><th class="hide-sm">Author</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($recentNotes as $cn): ?>
              <tr>
                <td style="font-weight:600"><?= h($cn['patient_name']) ?></td>
                <td><span class="tag t-blue"><?= h($cn['note_type']) ?></span></td>
                <td class="hide-sm mono small muted"><?= h($cn['vitals_bp'] ? $cn['vitals_bp'] . ($cn['vitals_hr'] ? ' · ' . $cn['vitals_hr'] : '') : '—') ?></td>
                <td class="hide-sm small muted"><?= h(mb_strimwidth($cn['assessment'], 0, 68, '…')) ?></td>
                <td class="hide-sm small muted"><?= h($cn['author_name']) ?></td>
                <td style="text-align:right"><a class="btn btn-o btn-sm" href="<?= url('portal/clinician/patients/view?id=' . (int)$cn['patient_id'] . '&tab=notes') ?>">Open chart</a></td>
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

function clinician_patients(): void {
    $u = authorize_clinician_access();
    $q  = trim($_GET['q'] ?? '');
    $bg = trim($_GET['bg'] ?? '');
    $stFilter = trim($_GET['status'] ?? '');
    $like = '%' . $q . '%';

    $where = "u.role='patient' AND (?='' OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR CONCAT('MC', LPAD(u.id,8,'0')) LIKE ?)";
    $params = [$q, $like, $like, $like, $like];

    if ($bg !== '') {
        $where .= " AND u.blood_group=?";
        $params[] = $bg;
    }
    if (in_array($stFilter, ['active', 'inactive'], true)) {
        $where .= " AND u.status=?";
        $params[] = $stFilter;
    }
    if (clinician_is_scoped($u)) {
        $where .= " AND u.assigned_doctor_id=?";
        $params[] = (int)$u['id'];
    }

    $st = db()->prepare(
        "SELECT u.*, d.name AS assigned_doc,
                (SELECT COUNT(*) FROM reports r WHERE r.patient_id=u.id) AS n_reports,
                (SELECT COUNT(*) FROM diagnoses dg WHERE dg.patient_id=u.id AND dg.clinical_status='active') AS n_diag,
                (SELECT MAX(collected_at) FROM reports r WHERE r.patient_id=u.id) AS last_test
         FROM users u
         LEFT JOIN users d ON d.id = u.assigned_doctor_id
         WHERE $where
         ORDER BY u.id"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    portal_open('Patient Directory', 'portal/clinician/patients');
    ?>
    <div class="ph">
      <div>
        <h1>Patient Directory</h1>
        <p class="muted small">Electronic Health Record registry · <?= count($rows) ?> patient chart<?= count($rows) === 1 ? '' : 's' ?></p>
      </div>
      <form method="GET" action="<?= url('portal/clinician/patients') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search name, MRN, phone, email" style="width:230px">
        <select name="bg" class="in" style="width:115px" onchange="this.form.submit()">
          <option value="">All Blood</option>
          <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $b): ?>
          <option value="<?= $b ?>" <?= $bg === $b ? 'selected' : '' ?>><?= $b ?></option>
          <?php endforeach; ?>
        </select>
        <select name="status" class="in" style="width:115px" onchange="this.form.submit()">
          <option value="">All Status</option>
          <option value="active" <?= $stFilter === 'active' ? 'selected' : '' ?>>Active</option>
          <option value="inactive" <?= $stFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
        </select>
        <button class="btn btn-p btn-sm">Search</button>
        <?php if ($q !== '' || $bg !== '' || $stFilter !== ''): ?><a href="<?= url('portal/clinician/patients') ?>" class="btn btn-o btn-sm">Clear</a><?php endif; ?>
      </form>
    </div>

    <div class="card tbl-wrap">
      <?php if (!$rows): ?>
        <div class="empty"><?= icon('users', 28) ?><div>No matching patient charts found.</div></div>
      <?php else: ?>
        <table class="tbl">
          <thead>
            <tr>
              <th>MRN</th>
              <th>Patient</th>
              <th class="hide-sm">Blood / Allergies</th>
              <th class="hide-sm">Primary Clinician</th>
              <th>Active Dx</th>
              <th>Labs</th>
              <th class="hide-sm">Last Lab</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $p): ?>
            <tr>
              <td class="mono muted"><?= mrn((int)$p['id']) ?></td>
              <td>
                <div style="font-weight:600"><?= h($p['name']) ?></div>
                <div class="small muted"><?= age($p['dob']) ?> yrs · <?= sex($p['gender']) ?> · <?= h($p['phone'] ?: $p['email']) ?></div>
              </td>
              <td class="hide-sm">
                <span class="tag t-grey"><?= h($p['blood_group'] ?: '—') ?></span>
                <div class="small" style="margin-top:3px;<?= strcasecmp($p['allergies'], 'None known') !== 0 ? 'color:var(--mc-red);font-weight:500' : 'color:var(--mc-muted)' ?>">
                  <?= h($p['allergies']) ?>
                </div>
              </td>
              <td class="hide-sm small muted"><?= h($p['assigned_doc'] ?: 'Unassigned') ?></td>
              <td class="mono"><?= (int)$p['n_diag'] ?></td>
              <td class="mono"><?= (int)$p['n_reports'] ?></td>
              <td class="hide-sm muted"><?= $p['last_test'] ? date('d M Y', strtotime($p['last_test'])) : '—' ?></td>
              <td style="text-align:right">
                <a class="btn btn-o btn-sm" href="<?= url('portal/clinician/patients/view?id=' . (int)$p['id']) ?>">Open Chart</a>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function clinician_chart(): void {
    $pid = (int)($_GET['id'] ?? 0);
    $u = authorize_clinician_access($pid);
    $tab = $_GET['tab'] ?? 'overview';
    $validTabs = ['overview', 'notes', 'diagnoses', 'history', 'prescriptions', 'labs', 'documents'];
    if (!in_array($tab, $validTabs, true)) $tab = 'overview';

    $st = db()->prepare("SELECT u.*, d.name AS assigned_doc, d.department AS assigned_dept FROM users u LEFT JOIN users d ON d.id=u.assigned_doctor_id WHERE u.id=? AND u.role='patient'");
    $st->execute([$pid]);
    $p = $st->fetch();
    if (!$p) {
        page_404('Patient chart not found.');
        return;
    }

    $pdo = db();
    $reports = $pdo->prepare('SELECT r.*, d.name AS doctor FROM reports r JOIN users d ON d.id=r.ordered_by WHERE r.patient_id=? ORDER BY r.collected_at DESC');
    $reports->execute([$pid]);
    $reports = $reports->fetchAll();

    $appts = $pdo->prepare('SELECT a.*, d.name AS doctor FROM appointments a JOIN users d ON d.id=a.doctor_id WHERE a.patient_id=? ORDER BY a.appointment_date DESC');
    $appts->execute([$pid]);
    $appts = $appts->fetchAll();

    $rxs = $pdo->prepare('SELECT rx.*, d.name AS doctor FROM prescriptions rx JOIN users d ON d.id=rx.doctor_id WHERE rx.patient_id=? ORDER BY rx.prescribed_date DESC, rx.id DESC');
    $rxs->execute([$pid]);
    $rxs = $rxs->fetchAll();

    $hist = $pdo->prepare('SELECT * FROM medical_history WHERE patient_id=? ORDER BY diagnosed_date DESC, id DESC');
    $hist->execute([$pid]);
    $hist = $hist->fetchAll();

    $diags = $pdo->prepare('SELECT dg.*, d.name AS doctor FROM diagnoses dg JOIN users d ON d.id=dg.doctor_id WHERE dg.patient_id=? ORDER BY dg.onset_date DESC, dg.id DESC');
    $diags->execute([$pid]);
    $diags = $diags->fetchAll();

    $notes = $pdo->prepare('SELECT cn.*, a.name AS author FROM clinical_notes cn JOIN users a ON a.id=cn.author_id WHERE cn.patient_id=? ORDER BY cn.id DESC');
    $notes->execute([$pid]);
    $notes = $notes->fetchAll();

    $docs = $pdo->prepare('SELECT doc.*, a.name AS author FROM documents doc JOIN users a ON a.id=doc.author_id WHERE doc.patient_id=? ORDER BY doc.issued_date DESC, doc.id DESC');
    $docs->execute([$pid]);
    $docs = $docs->fetchAll();

    $chartBase = 'portal/clinician/patients/view?id=' . $pid;
    $hasAllergy = strcasecmp($p['allergies'], 'None known') !== 0;

    portal_open($p['name'] . ' — EHR Chart', 'portal/clinician/patients');
    ?>
    <div style="margin-bottom:10px">
      <a href="<?= url('portal/clinician/patients') ?>" class="small">← Back to Patient Directory</a>
    </div>

    <div class="mc-patient-banner">
      <div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
          <h1 style="font-size:1.28rem;font-weight:700"><?= h($p['name']) ?></h1>
          <span class="mono tag t-grey"><?= mrn((int)$p['id']) ?></span>
          <?= status_tag($p['status'] ?? 'active') ?>
        </div>
        <div class="small muted" style="margin-top:4px">
          <?= age($p['dob']) ?> yrs · <?= sex($p['gender']) ?> · DOB <?= $p['dob'] ? date('d M Y', strtotime($p['dob'])) : '—' ?> · Primary Clinician: <strong><?= h($p['assigned_doc'] ?: 'Unassigned') ?></strong>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <span class="tag <?= $hasAllergy ? 't-red' : 't-grey' ?>">Allergies: <?= h($p['allergies']) ?></span>
        <span class="tag t-teal">Blood: <?= h($p['blood_group'] ?: 'Unknown') ?></span>
      </div>
    </div>

    <nav class="mc-ehr-tabs" aria-label="Patient Chart Sections">
      <a href="<?= url($chartBase . '&tab=overview') ?>" class="mc-ehr-tab <?= $tab === 'overview' ? 'on' : '' ?>">Overview &amp; Demographics</a>
      <a href="<?= url($chartBase . '&tab=notes') ?>" class="mc-ehr-tab <?= $tab === 'notes' ? 'on' : '' ?>">Consultations &amp; Notes (<?= count($notes) ?>)</a>
      <a href="<?= url($chartBase . '&tab=diagnoses') ?>" class="mc-ehr-tab <?= $tab === 'diagnoses' ? 'on' : '' ?>">Diagnoses (<?= count($diags) ?>)</a>
      <a href="<?= url($chartBase . '&tab=history') ?>" class="mc-ehr-tab <?= $tab === 'history' ? 'on' : '' ?>">Medical History (<?= count($hist) ?>)</a>
      <a href="<?= url($chartBase . '&tab=prescriptions') ?>" class="mc-ehr-tab <?= $tab === 'prescriptions' ? 'on' : '' ?>">Prescriptions (<?= count($rxs) ?>)</a>
      <a href="<?= url($chartBase . '&tab=labs') ?>" class="mc-ehr-tab <?= $tab === 'labs' ? 'on' : '' ?>">Lab Results (<?= count($reports) ?>)</a>
      <a href="<?= url($chartBase . '&tab=documents') ?>" class="mc-ehr-tab <?= $tab === 'documents' ? 'on' : '' ?>">Documents &amp; Visits (<?= count($docs) + count($appts) ?>)</a>
    </nav>

    <?php if ($tab === 'overview'): ?>
      <div class="card pad" style="margin-bottom:18px">
        <h2 style="font-size:0.96rem;margin-bottom:14px">Patient Demographics &amp; Coverage</h2>
        <div class="mc-kv-grid" style="margin-bottom:16px">
          <div><div class="mc-kv-label">Email</div><div class="mc-kv-val"><?= h($p['email']) ?></div></div>
          <div><div class="mc-kv-label">Mobile</div><div class="mc-kv-val"><?= h($p['phone'] ?: '—') ?></div></div>
          <div><div class="mc-kv-label">City</div><div class="mc-kv-val"><?= h($p['city'] ?: '—') ?></div></div>
          <div><div class="mc-kv-label">Residential Address</div><div class="small"><?= h($p['address'] ?: '—') ?></div></div>
          <div><div class="mc-kv-label">Emergency Contact</div><div class="mc-kv-val"><?= h($p['emergency_contact'] ?: '—') ?></div></div>
          <div><div class="mc-kv-label">Insurance / Plan</div><div class="small"><?= h($p['insurance_provider'] ?: 'Self-pay') ?><?= !empty($p['policy_number']) ? ' · ' . h($p['policy_number']) : '' ?></div></div>
        </div>

        <form method="POST" action="<?= url('portal/clinician/patient-update') ?>" style="padding-top:14px;border-top:1px solid var(--mc-border);display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
          <?= csrf_field() ?>
          <input type="hidden" name="patient_id" value="<?= $pid ?>">
          <div style="min-width:130px">
            <label class="l">Blood Group</label>
            <select name="blood_group" class="in">
              <option value="">Unknown</option>
              <?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $b): ?>
              <option <?= $p['blood_group'] === $b ? 'selected' : '' ?>><?= $b ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div style="flex:1;min-width:240px">
            <label class="l">Allergy Summary</label>
            <input name="allergies" class="in" value="<?= h($p['allergies']) ?>" maxlength="200">
          </div>
          <button type="submit" class="btn btn-p btn-sm">Save Baseline</button>
        </form>
      </div>

      <div class="grid g2" style="align-items:start">
        <div class="card">
          <div class="card-hdr">
            <h2>Active Diagnoses</h2>
            <a href="<?= url($chartBase . '&tab=diagnoses') ?>" class="small" style="font-weight:600">Manage →</a>
          </div>
          <?php if (!$diags): ?>
            <div class="empty">No diagnoses recorded.</div>
          <?php else: ?>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr><th>Code</th><th>Diagnosis</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($diags, 0, 5) as $dg): ?>
                  <tr>
                    <td class="mono small muted"><?= h($dg['icd_code'] ?: '—') ?></td>
                    <td style="font-weight:600"><?= h($dg['title']) ?></td>
                    <td><?= status_tag($dg['clinical_status']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>

        <div class="card">
          <div class="card-hdr">
            <h2>Current Medications</h2>
            <a href="<?= url($chartBase . '&tab=prescriptions') ?>" class="small" style="font-weight:600">Manage →</a>
          </div>
          <?php if (!$rxs): ?>
            <div class="empty">No prescriptions on file.</div>
          <?php else: ?>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr><th>Medication</th><th>Dose</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach (array_slice($rxs, 0, 5) as $rx): ?>
                  <tr>
                    <td><div style="font-weight:600"><?= h($rx['medication']) ?></div><div class="small muted"><?= h($rx['frequency']) ?></div></td>
                    <td class="mono small"><?= h($rx['dosage']) ?></td>
                    <td><?= status_tag($rx['status']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

    <?php elseif ($tab === 'notes'): ?>
      <div class="grid g2" style="align-items:start">
        <form class="card pad" method="POST" action="<?= url('portal/clinician/notes') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="patient_id" value="<?= $pid ?>">
          <h2 style="font-size:0.98rem;margin-bottom:12px">Record Consultation / SOAP Note</h2>
          <div class="grid g2" style="gap:10px">
            <div class="form-row">
              <label class="l">Encounter Type</label>
              <select name="note_type" class="in"><option>Consultation</option><option>Progress</option><option>Lab Review</option><option>Follow-up</option></select>
            </div>
            <div class="form-row">
              <label class="l">Encounter Date</label>
              <input type="date" name="encounter_date" class="in" value="<?= date('Y-m-d') ?>">
            </div>
          </div>
          <div class="grid g4" style="gap:8px;margin-bottom:12px">
            <div><label class="l">BP</label><input name="vitals_bp" class="in" placeholder="120/80"></div>
            <div><label class="l">HR</label><input name="vitals_hr" class="in" placeholder="72 bpm"></div>
            <div><label class="l">Temp</label><input name="vitals_temp" class="in" placeholder="98.4 °F"></div>
            <div><label class="l">SpO2</label><input name="vitals_spo2" class="in" placeholder="99%"></div>
          </div>
          <div class="form-row"><label class="l">Subjective (Chief Complaint &amp; HPI)</label><textarea class="in" name="subjective" rows="2" required></textarea></div>
          <div class="form-row"><label class="l">Objective (Physical Exam)</label><textarea class="in" name="objective" rows="2"></textarea></div>
          <div class="form-row"><label class="l">Assessment</label><textarea class="in" name="assessment" rows="2" required></textarea></div>
          <div class="form-row"><label class="l">Plan</label><textarea class="in" name="plan" rows="2" required></textarea></div>
          <button type="submit" class="btn btn-p btn-block">Sign &amp; Save Clinical Note</button>
        </form>

        <div class="card">
          <div class="card-hdr"><h2>Consultation Timeline</h2><span class="small muted"><?= count($notes) ?> notes</span></div>
          <div class="pad">
            <?php if (!$notes): ?>
              <p class="small muted">No consultation notes recorded yet.</p>
            <?php else: foreach ($notes as $n): ?>
              <div style="margin-bottom:16px;padding-bottom:14px;border-bottom:1px solid var(--mc-border)">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap">
                  <span class="tag t-blue"><?= h($n['note_type']) ?></span>
                  <span class="small muted"><?= h($n['author']) ?> · <?= h($n['encounter_date'] ? date('d M Y', strtotime($n['encounter_date'])) : date('d M Y', strtotime($n['created_at']))) ?></span>
                </div>
                <?php if ($n['vitals_bp'] || $n['vitals_hr'] || $n['vitals_temp'] || $n['vitals_spo2']): ?>
                  <div class="mono small" style="background:var(--mc-surface-2);border:1px solid var(--mc-border);padding:5px 8px;border-radius:var(--mc-radius-sm);margin-bottom:8px">
                    Vitals: BP <?= h($n['vitals_bp'] ?: '—') ?> · HR <?= h($n['vitals_hr'] ?: '—') ?> · Temp <?= h($n['vitals_temp'] ?: '—') ?> · SpO2 <?= h($n['vitals_spo2'] ?: '—') ?>
                  </div>
                <?php endif; ?>
                <div class="small" style="margin-bottom:3px"><strong>S:</strong> <?= h($n['subjective']) ?></div>
                <?php if (!empty($n['objective'])): ?><div class="small" style="margin-bottom:3px"><strong>O:</strong> <?= h($n['objective']) ?></div><?php endif; ?>
                <div class="small" style="margin-bottom:3px"><strong>A:</strong> <?= h($n['assessment']) ?></div>
                <div class="small"><strong>P:</strong> <?= h($n['plan']) ?></div>
              </div>
            <?php endforeach; endif; ?>
          </div>
        </div>
      </div>

    <?php elseif ($tab === 'diagnoses'): ?>
      <div class="grid g2" style="align-items:start">
        <form class="card pad" method="POST" action="<?= url('portal/clinician/diagnoses') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="patient_id" value="<?= $pid ?>">
          <input type="hidden" name="redirect_to" value="chart">
          <h2 style="font-size:0.98rem;margin-bottom:12px">Add Diagnosis</h2>
          <div class="grid g2" style="gap:10px">
            <div class="form-row"><label class="l">ICD-10 Code</label><input name="icd_code" class="in" placeholder="e.g. I10"></div>
            <div class="form-row"><label class="l">Onset Date</label><input type="date" name="onset_date" class="in" value="<?= date('Y-m-d') ?>"></div>
          </div>
          <div class="form-row"><label class="l">Diagnosis Title</label><input name="title" class="in" required placeholder="e.g. Essential Hypertension"></div>
          <div class="grid g2" style="gap:10px">
            <div class="form-row"><label class="l">Severity</label><select name="severity" class="in"><option value="mild">Mild</option><option value="moderate" selected>Moderate</option><option value="severe">Severe</option><option value="chronic">Chronic</option></select></div>
            <div class="form-row"><label class="l">Clinical Status</label><select name="clinical_status" class="in"><option value="active">Active</option><option value="managed">Managed</option><option value="resolved">Resolved</option></select></div>
          </div>
          <div class="form-row"><label class="l">Clinical Notes</label><textarea name="notes" class="in" rows="2"></textarea></div>
          <button class="btn btn-p btn-block">Record Diagnosis</button>
        </form>

        <div class="card">
          <div class="card-hdr"><h2>Problem &amp; Diagnosis List</h2><span class="small muted"><?= count($diags) ?></span></div>
          <?php if (!$diags): ?>
            <div class="empty">No diagnoses recorded for this patient.</div>
          <?php else: ?>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr><th>Code</th><th>Diagnosis</th><th>Severity</th><th>Status</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($diags as $dg): ?>
                  <tr>
                    <td class="mono small muted"><?= h($dg['icd_code'] ?: '—') ?></td>
                    <td>
                      <div style="font-weight:600"><?= h($dg['title']) ?></div>
                      <div class="small muted"><?= h($dg['doctor']) ?><?= $dg['notes'] ? ' · ' . h($dg['notes']) : '' ?></div>
                    </td>
                    <td><?= status_tag($dg['severity']) ?></td>
                    <td><?= status_tag($dg['clinical_status']) ?></td>
                    <td style="text-align:right">
                      <form method="POST" action="<?= url('portal/clinician/diagnoses') ?>" style="display:inline-flex;gap:4px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="diag_id" value="<?= (int)$dg['id'] ?>">
                        <input type="hidden" name="patient_id" value="<?= $pid ?>">
                        <input type="hidden" name="redirect_to" value="chart">
                        <select name="clinical_status" class="in" style="width:100px;padding:4px 6px;font-size:0.75rem" onchange="this.form.submit()">
                          <?php foreach (['active', 'managed', 'resolved'] as $stOpt): ?>
                          <option value="<?= $stOpt ?>" <?= $dg['clinical_status'] === $stOpt ? 'selected' : '' ?>><?= ucfirst($stOpt) ?></option>
                          <?php endforeach; ?>
                        </select>
                      </form>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

    <?php elseif ($tab === 'history'): ?>
      <div class="grid g2" style="align-items:start">
        <form class="card pad" method="POST" action="<?= url('portal/clinician/history') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="patient_id" value="<?= $pid ?>">
          <h2 style="font-size:0.98rem;margin-bottom:12px">Add Medical History Item</h2>
          <div class="grid g2" style="gap:10px">
            <div class="form-row"><label class="l">Category</label><select name="category" class="in"><option value="condition">Condition</option><option value="procedure">Procedure</option><option value="immunization">Immunization</option><option value="family">Family History</option></select></div>
            <div class="form-row"><label class="l">Date</label><input type="date" name="diagnosed_date" class="in" value="<?= date('Y-m-d') ?>"></div>
          </div>
          <div class="form-row"><label class="l">Title</label><input name="title" class="in" required placeholder="e.g. Appendectomy / Influenza Vaccine"></div>
          <div class="form-row"><label class="l">Status</label><select name="clinical_status" class="in"><option value="active">Active</option><option value="managed">Managed</option><option value="resolved">Resolved</option></select></div>
          <div class="form-row"><label class="l">Notes</label><textarea name="notes" class="in" rows="2"></textarea></div>
          <button class="btn btn-p btn-block">Add History Entry</button>
        </form>

        <div class="card">
          <div class="card-hdr"><h2>Medical History Timeline</h2><span class="small muted"><?= count($hist) ?></span></div>
          <?php if (!$hist): ?>
            <div class="empty">No medical history entries recorded.</div>
          <?php else: ?>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr><th>Category</th><th>Title</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                  <?php foreach ($hist as $hi): ?>
                  <tr>
                    <td><span class="tag t-grey"><?= h(ucfirst($hi['category'])) ?></span></td>
                    <td><div style="font-weight:600"><?= h($hi['title']) ?></div><div class="small muted"><?= h($hi['notes']) ?></div></td>
                    <td class="small muted"><?= $hi['diagnosed_date'] ? date('d M Y', strtotime($hi['diagnosed_date'])) : '—' ?></td>
                    <td><?= status_tag($hi['clinical_status']) ?></td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

    <?php elseif ($tab === 'prescriptions'): ?>
      <div class="grid g2" style="align-items:start">
        <form class="card pad" method="POST" action="<?= url('portal/clinician/prescriptions') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="issue">
          <input type="hidden" name="patient_id" value="<?= $pid ?>">
          <input type="hidden" name="redirect_to" value="chart">
          <h2 style="font-size:0.98rem;margin-bottom:12px">Prescribe Medication</h2>
          <div class="form-row"><label class="l">Medication</label><input class="in" name="medication" required placeholder="e.g. Rosuvastatin"></div>
          <div class="grid g2" style="gap:10px">
            <div class="form-row"><label class="l">Dosage</label><input class="in" name="dosage" required placeholder="e.g. 10 mg"></div>
            <div class="form-row"><label class="l">Frequency</label><input class="in" name="frequency" required placeholder="Once daily at night"></div>
          </div>
          <div class="grid g2" style="gap:10px">
            <div class="form-row"><label class="l">Duration</label><input class="in" name="duration" required placeholder="30 days"></div>
            <div class="form-row"><label class="l">Instructions</label><input class="in" name="instructions" placeholder="Take after food"></div>
          </div>
          <button class="btn btn-p btn-block">Issue Prescription</button>
        </form>

        <div class="card">
          <div class="card-hdr"><h2>Patient Prescriptions</h2><span class="small muted"><?= count($rxs) ?></span></div>
          <?php if (!$rxs): ?>
            <div class="empty">No prescriptions recorded.</div>
          <?php else: ?>
            <div class="tbl-wrap">
              <table class="tbl">
                <thead><tr><th>Medication</th><th>Regimen</th><th>Status</th><th></th></tr></thead>
                <tbody>
                  <?php foreach ($rxs as $rx): ?>
                  <tr>
                    <td><div style="font-weight:600"><?= h($rx['medication']) ?></div><div class="small muted"><?= h($rx['doctor']) ?> · <?= date('d M Y', strtotime($rx['prescribed_date'])) ?></div></td>
                    <td><div class="mono small"><?= h($rx['dosage']) ?> · <?= h($rx['frequency']) ?></div><div class="small muted"><?= h($rx['duration']) ?></div></td>
                    <td><?= status_tag($rx['status']) ?></td>
                    <td style="text-align:right">
                      <?php if ($rx['status'] === 'active'): ?>
                      <form method="POST" action="<?= url('portal/clinician/prescriptions') ?>" style="margin:0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="discontinue">
                        <input type="hidden" name="rx_id" value="<?= (int)$rx['id'] ?>">
                        <input type="hidden" name="patient_id" value="<?= $pid ?>">
                        <input type="hidden" name="redirect_to" value="chart">
                        <button class="btn btn-o btn-sm">Discontinue</button>
                      </form>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

    <?php elseif ($tab === 'labs'): ?>
      <form class="card pad" method="POST" action="<?= url('portal/clinician/labs') ?>" style="margin-bottom:18px">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="order">
        <input type="hidden" name="patient_id" value="<?= $pid ?>">
        <input type="hidden" name="redirect_to" value="chart">
        <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
          <div style="flex:1;min-width:240px">
            <label class="l">Order Investigation for <?= h($p['name']) ?></label>
            <select name="test" class="in">
              <?php foreach (TESTS as $c => [$n]): ?><option value="<?= h($c) ?>"><?= h($n) ?></option><?php endforeach; ?>
            </select>
          </div>
          <button class="btn btn-p btn-sm">Order Laboratory Panel</button>
        </div>
      </form>

      <?php if (!$reports): ?>
        <div class="card empty">No laboratory results on file for this patient.</div>
      <?php else: foreach ($reports as $r): $d = json_decode($r['result_detail'], true) ?: []; ?>
        <div class="card" style="margin-bottom:14px;overflow:hidden">
          <div class="card-hdr">
            <div>
              <strong><?= h($r['test_type']) ?></strong>
              <div class="small muted">Report #<span class="mono"><?= (int)$r['id'] ?></span> · <?= date('d M Y', strtotime($r['collected_at'])) ?> · Ordered by <?= h($r['doctor']) ?></div>
            </div>
            <div style="display:flex;gap:8px;align-items:center">
              <?= status_tag($r['status']) ?>
              <?php if ($r['status'] === 'ready'): ?>
              <form method="POST" action="<?= url('portal/clinician/labs') ?>" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
                <input type="hidden" name="patient_id" value="<?= $pid ?>">
                <input type="hidden" name="redirect_to" value="chart">
                <button class="btn btn-p btn-sm">Mark Reviewed</button>
              </form>
              <?php endif; ?>
              <a href="<?= url('portal/reports/view?id=' . (int)$r['id']) ?>" class="btn btn-o btn-sm">Open / Print</a>
            </div>
          </div>
          <div class="tbl-wrap"><?= result_table($d) ?></div>
        </div>
      <?php endforeach; endif; ?>

    <?php elseif ($tab === 'documents'): ?>
      <div class="grid g2" style="align-items:start">
        <form class="card pad" method="POST" action="<?= url('portal/clinician/documents') ?>">
          <?= csrf_field() ?>
          <input type="hidden" name="patient_id" value="<?= $pid ?>">
          <h2 style="font-size:0.98rem;margin-bottom:12px">Create Clinical Document</h2>
          <div class="grid g2" style="gap:10px">
            <div class="form-row"><label class="l">Document Type</label><select name="doc_type" class="in"><option>Referral Letter</option><option>Imaging Report</option><option>Discharge Summary</option><option>Vaccination Record</option></select></div>
            <div class="form-row"><label class="l">Issued Date</label><input type="date" name="issued_date" class="in" value="<?= date('Y-m-d') ?>"></div>
          </div>
          <div class="form-row"><label class="l">Title</label><input name="title" class="in" required placeholder="e.g. Cardiology Consultation Summary"></div>
          <div class="form-row"><label class="l">Summary</label><input name="summary" class="in" required placeholder="One-line clinical summary"></div>
          <div class="form-row"><label class="l">Document Content</label><textarea name="content" class="in" rows="4" required></textarea></div>
          <button class="btn btn-p btn-block">Publish to Patient Chart</button>
        </form>

        <div style="display:flex;flex-direction:column;gap:16px">
          <div class="card">
            <div class="card-hdr"><h2>Clinical Documents</h2><span class="small muted"><?= count($docs) ?></span></div>
            <?php if (!$docs): ?>
              <div class="empty">No documents issued.</div>
            <?php else: ?>
              <div class="tbl-wrap">
                <table class="tbl">
                  <thead><tr><th>Type</th><th>Title</th><th></th></tr></thead>
                  <tbody>
                    <?php foreach ($docs as $doc): ?>
                    <tr>
                      <td><span class="tag t-blue"><?= h($doc['doc_type']) ?></span></td>
                      <td><div style="font-weight:600"><?= h($doc['title']) ?></div><div class="small muted"><?= date('d M Y', strtotime($doc['issued_date'])) ?></div></td>
                      <td style="text-align:right"><a class="btn btn-o btn-sm" href="<?= url('portal/documents/view?id=' . (int)$doc['id']) ?>">Open</a></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>

          <div class="card">
            <div class="card-hdr"><h2>Patient Appointments</h2><span class="small muted"><?= count($appts) ?></span></div>
            <?php if (!$appts): ?>
              <div class="empty">No appointments on file.</div>
            <?php else: ?>
              <div class="tbl-wrap">
                <table class="tbl">
                  <thead><tr><th>Date</th><th>Clinician</th><th>Reason</th><th>Status</th></tr></thead>
                  <tbody>
                    <?php foreach ($appts as $a): ?>
                    <tr>
                      <td><?= date('d M Y', strtotime($a['appointment_date'])) ?></td>
                      <td><?= h($a['doctor']) ?></td>
                      <td class="small muted"><?= h($a['reason']) ?></td>
                      <td><?= status_tag($a['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
<?php
    portal_close();
}

function clinician_consultations(): void {
    $u = authorize_clinician_access();
    $q = trim($_GET['q'] ?? '');
    $where = "1=1";
    $params = [];
    if (clinician_is_scoped($u)) {
        $where .= " AND (p.assigned_doctor_id=? OR cn.author_id=?)";
        $params[] = (int)$u['id'];
        $params[] = (int)$u['id'];
    }
    if ($q !== '') {
        $where .= " AND (p.name LIKE ? OR cn.assessment LIKE ? OR cn.subjective LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }

    $st = db()->prepare(
        "SELECT cn.*, p.name AS patient_name, a.name AS author_name
         FROM clinical_notes cn
         JOIN users p ON p.id = cn.patient_id
         JOIN users a ON a.id = cn.author_id
         WHERE $where
         ORDER BY cn.id DESC"
    );
    $st->execute($params);
    $notes = $st->fetchAll();

    portal_open('Consultation Notes', 'portal/clinician/consultations');
    ?>
    <div class="ph">
      <div>
        <h1>Consultation Records &amp; Clinical Notes</h1>
        <p class="muted small">Chronological SOAP encounter records across outpatient clinics.</p>
      </div>
      <form method="GET" action="<?= url('portal/clinician/consultations') ?>" style="display:flex;gap:8px">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search patient or assessment" style="width:230px">
        <button class="btn btn-p btn-sm">Filter</button>
      </form>
    </div>

    <div class="card tbl-wrap">
      <?php if (!$notes): ?>
        <div class="empty">No consultation notes found.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Date</th><th>Patient</th><th>Type</th><th class="hide-sm">Vitals</th><th>Assessment &amp; Plan</th><th class="hide-sm">Clinician</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($notes as $cn): ?>
            <tr>
              <td class="small muted" style="white-space:nowrap"><?= date('d M Y', strtotime($cn['encounter_date'] ?: $cn['created_at'])) ?></td>
              <td><a href="<?= url('portal/clinician/patients/view?id=' . (int)$cn['patient_id'] . '&tab=notes') ?>" style="font-weight:600"><?= h($cn['patient_name']) ?></a></td>
              <td><span class="tag t-blue"><?= h($cn['note_type']) ?></span></td>
              <td class="hide-sm mono small muted"><?= h($cn['vitals_bp'] ?: '—') ?></td>
              <td>
                <div class="small" style="font-weight:500"><?= h(mb_strimwidth($cn['assessment'], 0, 70, '…')) ?></div>
                <div class="small muted"><?= h(mb_strimwidth($cn['plan'], 0, 70, '…')) ?></div>
              </td>
              <td class="hide-sm small muted"><?= h($cn['author_name']) ?></td>
              <td style="text-align:right"><a href="<?= url('portal/clinician/patients/view?id=' . (int)$cn['patient_id'] . '&tab=notes') ?>" class="btn btn-o btn-sm">Open Chart</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function clinician_diagnoses(): void {
    $u = authorize_clinician_access();
    $status = trim($_GET['status'] ?? '');
    $where = "1=1";
    $params = [];
    if (clinician_is_scoped($u)) {
        $where .= " AND (p.assigned_doctor_id=? OR dg.doctor_id=?)";
        $params[] = (int)$u['id'];
        $params[] = (int)$u['id'];
    }
    if (in_array($status, ['active', 'managed', 'resolved'], true)) {
        $where .= " AND dg.clinical_status=?";
        $params[] = $status;
    }

    $st = db()->prepare(
        "SELECT dg.*, p.name AS patient_name, d.name AS doctor
         FROM diagnoses dg
         JOIN users p ON p.id = dg.patient_id
         JOIN users d ON d.id = dg.doctor_id
         WHERE $where
         ORDER BY dg.onset_date DESC, dg.id DESC"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    portal_open('Diagnoses Registry', 'portal/clinician/diagnoses');
    ?>
    <div class="ph">
      <div>
        <h1>Diagnoses Registry</h1>
        <p class="muted small">Active, managed, and resolved clinical diagnoses across patient charts.</p>
      </div>
      <div class="mc-tabs">
        <a href="<?= url('portal/clinician/diagnoses') ?>" class="mc-tab <?= $status === '' ? 'on' : '' ?>">All</a>
        <a href="<?= url('portal/clinician/diagnoses?status=active') ?>" class="mc-tab <?= $status === 'active' ? 'on' : '' ?>">Active</a>
        <a href="<?= url('portal/clinician/diagnoses?status=managed') ?>" class="mc-tab <?= $status === 'managed' ? 'on' : '' ?>">Managed</a>
        <a href="<?= url('portal/clinician/diagnoses?status=resolved') ?>" class="mc-tab <?= $status === 'resolved' ? 'on' : '' ?>">Resolved</a>
      </div>
    </div>

    <div class="card tbl-wrap">
      <?php if (!$rows): ?>
        <div class="empty">No diagnoses match the selected filter.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>ICD</th><th>Diagnosis</th><th>Patient</th><th class="hide-sm">Clinician</th><th>Severity</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($rows as $dg): ?>
            <tr>
              <td class="mono small muted"><?= h($dg['icd_code'] ?: '—') ?></td>
              <td><div style="font-weight:600"><?= h($dg['title']) ?></div><div class="small muted"><?= h($dg['notes']) ?></div></td>
              <td><a href="<?= url('portal/clinician/patients/view?id=' . (int)$dg['patient_id'] . '&tab=diagnoses') ?>" style="font-weight:600"><?= h($dg['patient_name']) ?></a></td>
              <td class="hide-sm small muted"><?= h($dg['doctor']) ?></td>
              <td><?= status_tag($dg['severity']) ?></td>
              <td><?= status_tag($dg['clinical_status']) ?></td>
              <td style="text-align:right"><a href="<?= url('portal/clinician/patients/view?id=' . (int)$dg['patient_id'] . '&tab=diagnoses') ?>" class="btn btn-o btn-sm">Chart</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}

function action_clinician_diagnosis(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    $u = authorize_clinician_access($pid);
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'add' && $pid > 0) {
        $title = trim($_POST['title'] ?? '');
        $icd   = mb_substr(trim($_POST['icd_code'] ?? ''), 0, 20);
        $sev   = in_array($_POST['severity'] ?? '', ['mild', 'moderate', 'severe', 'chronic'], true) ? $_POST['severity'] : 'moderate';
        $st    = in_array($_POST['clinical_status'] ?? '', ['active', 'managed', 'resolved'], true) ? $_POST['clinical_status'] : 'active';
        $onset = $_POST['onset_date'] ?: date('Y-m-d');
        $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 500);
        if ($title !== '') {
            db()->prepare('INSERT INTO diagnoses(patient_id,doctor_id,icd_code,title,severity,clinical_status,onset_date,notes) VALUES(?,?,?,?,?,?,?,?)')
                ->execute([$pid, (int)$u['id'], $icd, mb_substr($title, 0, 180), $sev, $st, $onset, $notes]);
            flash('success', 'Diagnosis recorded to patient chart.');
        }
    } elseif ($act === 'status') {
        $did = (int)($_POST['diag_id'] ?? 0);
        $st  = in_array($_POST['clinical_status'] ?? '', ['active', 'managed', 'resolved'], true) ? $_POST['clinical_status'] : 'active';
        if ($did > 0) {
            db()->prepare('UPDATE diagnoses SET clinical_status=? WHERE id=? AND patient_id=?')->execute([$st, $did, $pid]);
            flash('success', 'Diagnosis status updated.');
        }
    }
    redirect('portal/clinician/patients/view?id=' . $pid . '&tab=diagnoses');
}

function action_clinician_history(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    authorize_clinician_access($pid);
    verify_csrf();
    $cat   = in_array($_POST['category'] ?? '', ['condition', 'procedure', 'immunization', 'family'], true) ? $_POST['category'] : 'condition';
    $title = trim($_POST['title'] ?? '');
    $dt    = $_POST['diagnosed_date'] ?: null;
    $st    = in_array($_POST['clinical_status'] ?? '', ['active', 'resolved', 'managed'], true) ? $_POST['clinical_status'] : 'active';
    $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 255);
    if ($pid > 0 && $title !== '') {
        db()->prepare('INSERT INTO medical_history(patient_id,category,title,diagnosed_date,clinical_status,notes) VALUES(?,?,?,?,?,?)')
            ->execute([$pid, $cat, mb_substr($title, 0, 150), $dt, $st, $notes]);
        flash('success', 'Medical history entry added.');
    }
    redirect('portal/clinician/patients/view?id=' . $pid . '&tab=history');
}

function action_clinician_document(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    $u = authorize_clinician_access($pid);
    verify_csrf();
    $type    = in_array($_POST['doc_type'] ?? '', ['Discharge Summary', 'Imaging Report', 'Referral Letter', 'Vaccination Record'], true) ? $_POST['doc_type'] : 'Referral Letter';
    $title   = trim($_POST['title'] ?? '');
    $summary = trim($_POST['summary'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $dt      = $_POST['issued_date'] ?: date('Y-m-d');
    if ($pid > 0 && $title !== '' && $content !== '') {
        db()->prepare('INSERT INTO documents(patient_id,author_id,doc_type,title,summary,content,issued_date) VALUES(?,?,?,?,?,?,?)')
            ->execute([$pid, (int)$u['id'], $type, mb_substr($title, 0, 160), mb_substr($summary, 0, 255), $content, $dt]);
        flash('success', 'Clinical document published to patient chart.');
    }
    redirect('portal/clinician/patients/view?id=' . $pid . '&tab=documents');
}

function clinician_appointments(): void {
    $u = authorize_clinician_access();
    $statusFilter = trim($_GET['status'] ?? '');
    $conds = [];
    $params = [];
    if (clinician_is_scoped($u)) {
        $conds[] = 'a.doctor_id = ?';
        $params[] = (int)$u['id'];
    }
    if (in_array($statusFilter, ['scheduled', 'completed', 'cancelled'], true)) {
        $conds[] = 'a.status = ?';
        $params[] = $statusFilter;
    }
    $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

    $st = db()->prepare(
        "SELECT a.*, d.name AS doctor, p.name AS patient
         FROM appointments a
         JOIN users d ON d.id = a.doctor_id
         JOIN users p ON p.id = a.patient_id
         $where
         ORDER BY a.appointment_date DESC, a.id DESC"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    $calParam = $_GET['cal'] ?? date('Y-m');
    if (preg_match('/^(\d{4})-(\d{2})$/', $calParam, $cm)) {
        $year = (int)$cm[1];
        $month = max(1, min(12, (int)$cm[2]));
    } else {
        $year = (int)date('Y');
        $month = (int)date('m');
    }

    portal_open('Outpatient Schedule', 'portal/clinician/appointments');
    ?>
    <div class="ph">
      <div>
        <h1>Appointment Management</h1>
        <p class="muted small">Outpatient schedule, consultation status, and visit notes.</p>
      </div>
      <div class="mc-tabs">
        <a href="<?= url('portal/clinician/appointments') ?>" class="mc-tab <?= $statusFilter === '' ? 'on' : '' ?>">All</a>
        <a href="<?= url('portal/clinician/appointments?status=scheduled') ?>" class="mc-tab <?= $statusFilter === 'scheduled' ? 'on' : '' ?>">Scheduled</a>
        <a href="<?= url('portal/clinician/appointments?status=completed') ?>" class="mc-tab <?= $statusFilter === 'completed' ? 'on' : '' ?>">Completed</a>
        <a href="<?= url('portal/clinician/appointments?status=cancelled') ?>" class="mc-tab <?= $statusFilter === 'cancelled' ? 'on' : '' ?>">Cancelled</a>
      </div>
    </div>

    <div style="margin-bottom:18px"><?= render_calendar($rows, $month, $year) ?></div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Date &amp; Time</th><th>Patient</th><th class="hide-sm">Clinician</th><th class="hide-sm">Reason &amp; Notes</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $a): ?>
          <tr>
            <td><div><?= date('d M Y', strtotime($a['appointment_date'])) ?></div><div class="small muted mono"><?= h($a['appointment_time']) ?></div></td>
            <td><a href="<?= url('portal/clinician/patients/view?id=' . (int)$a['patient_id']) ?>" style="font-weight:600"><?= h($a['patient']) ?></a></td>
            <td class="hide-sm muted"><?= h($a['doctor']) ?></td>
            <td class="hide-sm small">
              <div><?= h($a['reason']) ?></div>
              <?php if ($a['notes']): ?><div class="muted"><?= h($a['notes']) ?></div><?php endif; ?>
            </td>
            <td><?= status_tag($a['status']) ?></td>
            <td style="text-align:right">
              <?php if ($a['status'] === 'scheduled'): ?>
              <form method="POST" action="<?= url('portal/clinician/appointments') ?>" style="display:inline-flex;gap:6px;align-items:center">
                <?= csrf_field() ?>
                <input type="hidden" name="appt_id" value="<?= (int)$a['id'] ?>">
                <input name="notes" class="in" placeholder="Visit note" style="width:130px;padding:4px 8px;font-size:0.76rem">
                <button name="status" value="completed" class="btn btn-p btn-sm">Complete</button>
                <button name="status" value="cancelled" class="btn btn-o btn-sm">Cancel</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function action_clinician_appt_status(): void {
    authorize_clinician_access();
    verify_csrf();
    $aid = (int)($_POST['appt_id'] ?? 0);
    $status = in_array($_POST['status'] ?? '', ['completed', 'cancelled'], true) ? $_POST['status'] : '';
    $notes = mb_substr(trim($_POST['notes'] ?? ''), 0, 255);
    if ($aid > 0 && $status !== '') {
        if ($notes !== '') {
            db()->prepare("UPDATE appointments SET status=?, notes=? WHERE id=?")->execute([$status, $notes, $aid]);
        } else {
            db()->prepare("UPDATE appointments SET status=? WHERE id=?")->execute([$status, $aid]);
        }
        flash('success', 'Appointment marked as ' . $status . '.');
    }
    redirect('portal/clinician/appointments');
}

function clinician_labs(): void {
    $u = authorize_clinician_access();
    $statusFilter = trim($_GET['status'] ?? '');
    $conds = [];
    $params = [];
    if (clinician_is_scoped($u)) {
        $conds[] = 'r.ordered_by = ?';
        $params[] = (int)$u['id'];
    }
    if (in_array($statusFilter, ['ready', 'reviewed', 'processing'], true)) {
        $conds[] = 'r.status = ?';
        $params[] = $statusFilter;
    }
    $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

    $st = db()->prepare(
        "SELECT r.*, p.name AS patient_name, d.name AS doctor
         FROM reports r
         JOIN users p ON p.id = r.patient_id
         JOIN users d ON d.id = r.ordered_by
         $where
         ORDER BY r.collected_at DESC"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    $patients = clinician_patient_options($u);

    portal_open('Laboratory Results', 'portal/clinician/labs');
    ?>
    <div class="ph">
      <div>
        <h1>Laboratory Results Queue</h1>
        <p class="muted small">Order pathology investigations and sign off on completed laboratory panels.</p>
      </div>
      <div class="mc-tabs">
        <a href="<?= url('portal/clinician/labs') ?>" class="mc-tab <?= $statusFilter === '' ? 'on' : '' ?>">All</a>
        <a href="<?= url('portal/clinician/labs?status=ready') ?>" class="mc-tab <?= $statusFilter === 'ready' ? 'on' : '' ?>">Pending Review</a>
        <a href="<?= url('portal/clinician/labs?status=reviewed') ?>" class="mc-tab <?= $statusFilter === 'reviewed' ? 'on' : '' ?>">Reviewed</a>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('portal/clinician/labs') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="order">
      <div style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
        <div style="flex:1;min-width:200px">
          <label class="l">Patient</label>
          <select name="patient_id" class="in">
            <?php foreach ($patients as $pt): ?><option value="<?= (int)$pt['id'] ?>"><?= h($pt['name']) ?> (<?= mrn((int)$pt['id']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div style="flex:1;min-width:200px">
          <label class="l">Investigation</label>
          <select name="test" class="in">
            <?php foreach (TESTS as $c => [$n]): ?><option value="<?= h($c) ?>"><?= h($n) ?></option><?php endforeach; ?>
          </select>
        </div>
        <button class="btn btn-p btn-sm">Order Investigation</button>
      </div>
    </form>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Report #</th><th>Patient</th><th>Investigation</th><th class="hide-sm">Summary</th><th class="hide-sm">Ordering Clinician</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td class="mono muted"><?= (int)$r['id'] ?></td>
            <td><a href="<?= url('portal/clinician/patients/view?id=' . (int)$r['patient_id'] . '&tab=labs') ?>" style="font-weight:600"><?= h($r['patient_name']) ?></a></td>
            <td><?= h($r['test_type']) ?></td>
            <td class="hide-sm small muted"><?= h(mb_strimwidth($r['result_summary'], 0, 58, '…')) ?></td>
            <td class="hide-sm muted"><?= h($r['doctor']) ?></td>
            <td><?= status_tag($r['status']) ?></td>
            <td style="text-align:right;white-space:nowrap">
              <a class="btn btn-o btn-sm" href="<?= url('portal/reports/view?id=' . (int)$r['id']) ?>">View</a>
              <?php if ($r['status'] === 'ready'): ?>
              <form method="POST" action="<?= url('portal/clinician/labs') ?>" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="review">
                <input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-p btn-sm">Sign Off</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function action_clinician_labs(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    $u = authorize_clinician_access($pid > 0 ? $pid : null);
    verify_csrf();
    $act = $_POST['action'] ?? '';
    $redir = (($_POST['redirect_to'] ?? '') === 'chart' && $pid > 0)
        ? 'portal/clinician/patients/view?id=' . $pid . '&tab=labs'
        : 'portal/clinician/labs';

    if ($act === 'review') {
        $rid = (int)($_POST['report_id'] ?? 0);
        db()->prepare("UPDATE reports SET status='reviewed' WHERE id=?")->execute([$rid]);
        flash('success', 'Report #' . $rid . ' marked as reviewed.');
    } elseif ($act === 'order') {
        $code = $_POST['test'] ?? '';
        if ($pid > 0 && isset(TESTS[$code])) {
            $id = insert_report(db(), $pid, (int)$u['id'], $code, time() - 3600, 'ready');
            flash('success', 'Ordered investigation — Report #' . $id . ' generated.');
        }
    }
    redirect($redir);
}

function clinician_prescriptions(): void {
    $u = authorize_clinician_access();
    $statusFilter = trim($_GET['status'] ?? '');
    $conds = [];
    $params = [];
    if (clinician_is_scoped($u)) {
        $conds[] = '(p.assigned_doctor_id = ? OR rx.doctor_id = ?)';
        $params[] = (int)$u['id'];
        $params[] = (int)$u['id'];
    }
    if (in_array($statusFilter, ['active', 'completed', 'discontinued'], true)) {
        $conds[] = 'rx.status = ?';
        $params[] = $statusFilter;
    }
    $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

    $st = db()->prepare(
        "SELECT rx.*, p.name AS patient_name, d.name AS doctor
         FROM prescriptions rx
         JOIN users p ON p.id = rx.patient_id
         JOIN users d ON d.id = rx.doctor_id
         $where
         ORDER BY rx.prescribed_date DESC, rx.id DESC"
    );
    $st->execute($params);
    $rows = $st->fetchAll();

    $patients = clinician_patient_options($u);

    portal_open('Prescriptions', 'portal/clinician/prescriptions');
    ?>
    <div class="ph">
      <div>
        <h1>Prescription Management</h1>
        <p class="muted small">Issue outpatient prescriptions and manage active medication regimens.</p>
      </div>
      <div class="mc-tabs">
        <a href="<?= url('portal/clinician/prescriptions') ?>" class="mc-tab <?= $statusFilter === '' ? 'on' : '' ?>">All</a>
        <a href="<?= url('portal/clinician/prescriptions?status=active') ?>" class="mc-tab <?= $statusFilter === 'active' ? 'on' : '' ?>">Active</a>
        <a href="<?= url('portal/clinician/prescriptions?status=completed') ?>" class="mc-tab <?= $statusFilter === 'completed' ? 'on' : '' ?>">Completed</a>
        <a href="<?= url('portal/clinician/prescriptions?status=discontinued') ?>" class="mc-tab <?= $statusFilter === 'discontinued' ? 'on' : '' ?>">Discontinued</a>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('portal/clinician/prescriptions') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="issue">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Issue New Prescription</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Patient</label><select name="patient_id" class="in"><?php foreach ($patients as $pt): ?><option value="<?= (int)$pt['id'] ?>"><?= h($pt['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label class="l">Medication</label><input class="in" name="medication" required placeholder="e.g. Rosuvastatin"></div>
        <div class="form-row"><label class="l">Dosage</label><input class="in" name="dosage" required placeholder="e.g. 10 mg"></div>
        <div class="form-row"><label class="l">Frequency</label><input class="in" name="frequency" required placeholder="e.g. Once daily at night"></div>
        <div class="form-row"><label class="l">Duration</label><input class="in" name="duration" required placeholder="e.g. 30 days"></div>
        <div class="form-row"><label class="l">Instructions</label><input class="in" name="instructions" placeholder="Take after food"></div>
      </div>
      <button class="btn btn-p btn-sm">Issue Prescription</button>
    </form>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Patient</th><th>Medication &amp; Dose</th><th class="hide-sm">Prescriber</th><th class="hide-sm">Issued</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($rows as $rx): ?>
          <tr>
            <td><a href="<?= url('portal/clinician/patients/view?id=' . (int)$rx['patient_id'] . '&tab=prescriptions') ?>" style="font-weight:600"><?= h($rx['patient_name']) ?></a></td>
            <td><div><strong><?= h($rx['medication']) ?></strong> <span class="mono small muted"><?= h($rx['dosage']) ?></span></div><div class="small muted"><?= h($rx['frequency']) ?> · <?= h($rx['duration']) ?></div></td>
            <td class="hide-sm muted"><?= h($rx['doctor']) ?></td>
            <td class="hide-sm muted"><?= date('d M Y', strtotime($rx['prescribed_date'])) ?></td>
            <td><?= status_tag($rx['status']) ?></td>
            <td style="text-align:right">
              <?php if ($rx['status'] === 'active'): ?>
              <form method="POST" action="<?= url('portal/clinician/prescriptions') ?>" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="discontinue">
                <input type="hidden" name="rx_id" value="<?= (int)$rx['id'] ?>">
                <button class="btn btn-o btn-sm">Discontinue</button>
              </form>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function action_clinician_rx(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    $u = authorize_clinician_access($pid > 0 ? $pid : null);
    verify_csrf();
    $act = $_POST['action'] ?? '';
    $redir = (($_POST['redirect_to'] ?? '') === 'chart' && $pid > 0)
        ? 'portal/clinician/patients/view?id=' . $pid . '&tab=prescriptions'
        : 'portal/clinician/prescriptions';

    if ($act === 'discontinue') {
        $id = (int)($_POST['rx_id'] ?? 0);
        db()->prepare("UPDATE prescriptions SET status='discontinued' WHERE id=?")->execute([$id]);
        flash('info', 'Prescription discontinued.');
    } elseif ($act === 'issue') {
        $med = trim($_POST['medication'] ?? '');
        $dos = trim($_POST['dosage'] ?? '');
        $frq = trim($_POST['frequency'] ?? '');
        $dur = trim($_POST['duration'] ?? '');
        $ins = trim($_POST['instructions'] ?? '');
        if ($pid > 0 && $med !== '' && $dos !== '' && $frq !== '' && $dur !== '') {
            db()->prepare('INSERT INTO prescriptions(patient_id,doctor_id,medication,dosage,frequency,duration,instructions,prescribed_date) VALUES(?,?,?,?,?,?,?,CURDATE())')
                ->execute([$pid, (int)$u['id'], $med, $dos, $frq, $dur, $ins]);
            flash('success', 'Prescription issued.');
        }
    }
    redirect($redir);
}

function action_clinician_note(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    $u = authorize_clinician_access($pid);
    verify_csrf();
    $type = in_array($_POST['note_type'] ?? '', ['Consultation','Progress','Lab Review','Follow-up'], true) ? $_POST['note_type'] : 'Consultation';
    $dt   = $_POST['encounter_date'] ?: date('Y-m-d');
    $bp   = mb_substr(trim($_POST['vitals_bp'] ?? ''), 0, 30);
    $hr   = mb_substr(trim($_POST['vitals_hr'] ?? ''), 0, 20);
    $tmp  = mb_substr(trim($_POST['vitals_temp'] ?? ''), 0, 20);
    $spo2 = mb_substr(trim($_POST['vitals_spo2'] ?? ''), 0, 20);
    $subj = trim($_POST['subjective'] ?? '');
    $obj  = trim($_POST['objective'] ?? '');
    $asse = trim($_POST['assessment'] ?? '');
    $plan = trim($_POST['plan'] ?? '');
    if ($pid > 0 && $subj !== '' && $asse !== '' && $plan !== '') {
        db()->prepare('INSERT INTO clinical_notes(patient_id,author_id,note_type,encounter_date,vitals_bp,vitals_hr,vitals_temp,vitals_spo2,subjective,objective,assessment,plan) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$pid, (int)$u['id'], $type, $dt, $bp, $hr, $tmp, $spo2, $subj, $obj, $asse, $plan]);
        flash('success', 'Clinical SOAP note saved to patient chart.');
    }
    redirect('portal/clinician/patients/view?id=' . $pid . '&tab=notes');
}

function action_clinician_patient_update(): void {
    $pid = (int)($_POST['patient_id'] ?? 0);
    authorize_clinician_access($pid);
    verify_csrf();
    $bg  = in_array($_POST['blood_group'] ?? '', ['A+','A-','B+','B-','AB+','AB-','O+','O-'], true) ? $_POST['blood_group'] : null;
    $alg = mb_substr(trim($_POST['allergies'] ?? '') ?: 'None known', 0, 200);
    db()->prepare("UPDATE users SET blood_group=?, allergies=? WHERE id=? AND role='patient'")->execute([$bg, $alg, $pid]);
    flash('success', 'Patient clinical baseline updated.');
    redirect('portal/clinician/patients/view?id=' . $pid);
}

/* ── CLINICIAN JSON APIs ── */
function api_clinician_patients(): void {
    $u = authorize_clinician_access(null, true);
    $where = clinician_is_scoped($u) ? "AND assigned_doctor_id=" . (int)$u['id'] : "";
    $rows = db()->query("SELECT id, name, email, gender, dob, blood_group, allergies, phone, city FROM users WHERE role='patient' $where ORDER BY id")->fetchAll();
    foreach ($rows as &$r) {
        $r['mrn'] = mrn((int)$r['id']);
    }
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['auth_mode' => auth_mode(), 'count' => count($rows), 'patients' => $rows], JSON_PRETTY_PRINT);
}

function api_clinician_patient(): void {
    $pid = (int)($_GET['id'] ?? 0);
    authorize_clinician_access($pid, true);
    $st = db()->prepare("SELECT id, name, email, gender, dob, blood_group, allergies, phone, city, emergency_contact FROM users WHERE id=? AND role='patient'");
    $st->execute([$pid]);
    $p = $st->fetch();
    if (!$p) {
        http_response_code(404);
        header('Content-Type: application/json; charset=UTF-8');
        exit(json_encode(['error' => 'Patient not found']));
    }
    $p['mrn'] = mrn((int)$p['id']);
    $rep = db()->prepare("SELECT id, test_type, collected_at, status, result_summary FROM reports WHERE patient_id=?");
    $rep->execute([$pid]);
    $p['reports'] = $rep->fetchAll();

    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['auth_mode' => auth_mode(), 'patient' => $p], JSON_PRETTY_PRINT);
}
