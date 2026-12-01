<?php
/* ══════════════ STAFF ADMINISTRATION & CLINICAL GOVERNANCE ══════════════ */

function admin_users(): void {
    require_role(['admin']);
    $roleFilter = $_GET['role'] ?? '';
    $q = trim($_GET['q'] ?? '');
    $like = '%' . $q . '%';

    $where = "1=1";
    $params = [];
    if (in_array($roleFilter, ['patient', 'doctor', 'admin'], true)) {
        $where .= " AND role=?";
        $params[] = $roleFilter;
    }
    if ($q !== '') {
        $where .= " AND (name LIKE ? OR email LIKE ? OR CONCAT('MC', LPAD(id,8,'0')) LIKE ?)";
        array_push($params, $like, $like, $like);
    }

    $st = db()->prepare("SELECT * FROM users WHERE $where ORDER BY FIELD(role,'admin','doctor','patient'), id");
    $st->execute($params);
    $rows = $st->fetchAll();

    $counts = db()->query("SELECT role, COUNT(*) AS c FROM users GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);

    portal_open('Role Management', 'portal/admin/users');
    ?>
    <div class="ph">
      <div>
        <h1>Role Management</h1>
        <p class="muted small">Manage system user roles, account activation status, and identity assignments.</p>
      </div>
      <form method="GET" action="<?= url('portal/admin/users') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search name, MRN, or email" style="width:220px">
        <select name="role" class="in" style="width:140px" onchange="this.form.submit()">
          <option value="">All Roles</option>
          <option value="patient" <?= $roleFilter === 'patient' ? 'selected' : '' ?>>Patient</option>
          <option value="doctor" <?= $roleFilter === 'doctor' ? 'selected' : '' ?>>Clinician</option>
          <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Administrator</option>
        </select>
        <button class="btn btn-p btn-sm">Filter</button>
      </form>
    </div>

    <div class="mc-summary-strip">
      <div class="mc-summary-cell">
        <div class="k">Total Accounts</div>
        <div class="v"><?= array_sum(array_map('intval', $counts)) ?></div>
        <div class="sub">Active &amp; inactive users</div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Patients</div>
        <div class="v"><?= (int)($counts['patient'] ?? 0) ?></div>
        <div class="sub"><a href="<?= url('portal/admin/patients') ?>">Manage patients</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Clinicians</div>
        <div class="v"><?= (int)($counts['doctor'] ?? 0) ?></div>
        <div class="sub"><a href="<?= url('portal/admin/clinicians') ?>">Manage clinicians</a></div>
      </div>
      <div class="mc-summary-cell">
        <div class="k">Administrators</div>
        <div class="v"><?= (int)($counts['admin'] ?? 0) ?></div>
        <div class="sub"><a href="<?= url('portal/admin/permissions') ?>">Access policy</a></div>
      </div>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>User</th><th>Role</th><th class="hide-sm">Department / MRN</th><th>Status</th><th>Role &amp; Status Assignment</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $usr): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= h($usr['name']) ?></div>
              <div class="small muted"><?= h($usr['email']) ?></div>
            </td>
            <td>
              <span class="tag <?= $usr['role'] === 'admin' ? 't-blue' : ($usr['role'] === 'doctor' ? 't-teal' : 't-grey') ?>">
                <?= h($usr['role'] === 'doctor' ? 'Clinician' : ucfirst($usr['role'])) ?>
              </span>
            </td>
            <td class="hide-sm small muted">
              <?= $usr['role'] === 'patient' ? '<span class="mono">' . mrn((int)$usr['id']) . '</span>' : h($usr['department'] ?: '—') ?>
            </td>
            <td><?= status_tag($usr['status'] ?? 'active') ?></td>
            <td>
              <form method="POST" action="<?= url('portal/admin/users') ?>" style="display:inline-flex;gap:6px;align-items:center">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" value="<?= (int)$usr['id'] ?>">
                <select name="role" class="in" style="width:115px;padding:4px 8px;font-size:0.78rem">
                  <option value="patient" <?= $usr['role'] === 'patient' ? 'selected' : '' ?>>patient</option>
                  <option value="doctor" <?= $usr['role'] === 'doctor' ? 'selected' : '' ?>>doctor</option>
                  <option value="admin" <?= $usr['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                </select>
                <select name="status" class="in" style="width:95px;padding:4px 8px;font-size:0.78rem">
                  <option value="active" <?= ($usr['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>active</option>
                  <option value="inactive" <?= ($usr['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>inactive</option>
                </select>
                <button class="btn btn-o btn-sm">Update</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function action_admin_user_role(): void {
    $admin = require_role(['admin']);
    verify_csrf();
    $uid = (int)($_POST['uid'] ?? 0);
    $role = in_array($_POST['role'] ?? '', ['patient', 'doctor', 'admin'], true) ? $_POST['role'] : '';
    $status = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : '';

    if ($uid > 0 && $role !== '' && $status !== '') {
        if ($uid === (int)$admin['id'] && ($role !== 'admin' || $status !== 'active')) {
            flash('error', 'You cannot demote or deactivate your own active administrator account.');
        } else {
            db()->prepare("UPDATE users SET role=?, status=? WHERE id=?")->execute([$role, $status, $uid]);
            audit_log('ADMIN_ROLE_UPDATE', '/portal/admin/users', 'allowed', "Updated user #$uid -> role=$role, status=$status");
            flash('success', 'User role and status updated.');
        }
    }
    redirect('portal/admin/users');
}

function admin_staff(): void {
    require_role(['admin']);
    $deptFilter = trim($_GET['dept'] ?? '');
    $q = trim($_GET['q'] ?? '');

    $where = "u.role IN ('doctor', 'admin')";
    $params = [];
    if ($deptFilter !== '') {
        $where .= " AND u.department=?";
        $params[] = $deptFilter;
    }
    if ($q !== '') {
        $where .= " AND (u.name LIKE ? OR u.email LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like);
    }

    $st = db()->prepare(
        "SELECT u.*, (SELECT COUNT(*) FROM users p WHERE p.role='patient' AND p.assigned_doctor_id=u.id) AS panel_size
         FROM users u
         WHERE $where
         ORDER BY FIELD(u.role,'admin','doctor'), u.department, u.name"
    );
    $st->execute($params);
    $staff = $st->fetchAll();
    $depts = get_departments(false);

    portal_open('Staff Directory', 'portal/admin/staff');
    ?>
    <div class="ph">
      <div>
        <h1>Staff Directory</h1>
        <p class="muted small">Attending clinicians, pathology specialists, and administrative staff.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="GET" action="<?= url('portal/admin/staff') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
          <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search staff..." style="width:180px">
          <select name="dept" class="in" style="width:190px" onchange="this.form.submit()">
            <option value="">All Departments</option>
            <?php foreach ($depts as $dp): ?>
            <option value="<?= h($dp['name']) ?>" <?= $deptFilter === $dp['name'] ? 'selected' : '' ?>><?= h($dp['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <button class="btn btn-o btn-sm">Filter</button>
        </form>
        <a href="<?= url('portal/admin/clinicians') ?>" class="btn btn-p btn-sm"><?= icon('plus', 14) ?> Manage Clinicians</a>
      </div>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Staff Member</th><th>Role</th><th>Department</th><th class="hide-sm">Credentials &amp; Hours</th><th>Care Panel</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($staff as $s): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= h($s['name']) ?></div>
              <div class="small muted"><?= h($s['email']) ?><?= $s['phone'] ? ' · ' . h($s['phone']) : '' ?></div>
            </td>
            <td><span class="tag <?= $s['role'] === 'admin' ? 't-blue' : 't-teal' ?>"><?= h($s['role'] === 'doctor' ? 'Clinician' : 'Administrator') ?></span></td>
            <td><?= h($s['department'] ?: '—') ?></td>
            <td class="hide-sm small muted">
              <div><?= h($s['qualification'] ?: '—') ?></div>
              <div><?= h($s['consultation_hours'] ?: '') ?></div>
            </td>
            <td class="mono"><?= $s['role'] === 'doctor' ? (int)$s['panel_size'] . ' patients' : '—' ?></td>
            <td><?= status_tag($s['status'] ?? 'active') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function admin_clinicians(): void {
    require_role(['admin']);
    $clinicians = db()->query(
        "SELECT u.*, (SELECT COUNT(*) FROM users p WHERE p.role='patient' AND p.assigned_doctor_id=u.id) AS panel_size
         FROM users u
         WHERE u.role='doctor'
         ORDER BY u.department, u.name"
    )->fetchAll();
    $depts = get_departments(false);

    portal_open('Clinician Accounts', 'portal/admin/clinicians');
    ?>
    <div class="ph">
      <div>
        <h1>Clinician Account Management</h1>
        <p class="muted small">Provision clinician accounts, update clinical departments, and manage OPD schedules.</p>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('portal/admin/clinicians') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Provision New Clinician Account</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Full Name</label><input class="in" name="name" required placeholder="e.g. Dr. M. Deshmukh"></div>
        <div class="form-row"><label class="l">Staff Email</label><input class="in" type="email" name="email" required placeholder="name@staff.example.com"></div>
        <div class="form-row"><label class="l">Initial Password</label><input class="in" type="password" name="password" required minlength="8"></div>
        <div class="form-row">
          <label class="l">Department</label>
          <select class="in" name="department" required>
            <?php foreach ($depts as $dp): ?>
            <option value="<?= h($dp['name']) ?>"><?= h($dp['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label class="l">Qualifications</label><input class="in" name="qualification" placeholder="MBBS, MD"></div>
        <div class="form-row"><label class="l">Consultation Hours</label><input class="in" name="consultation_hours" placeholder="Mon – Fri, 10:00 AM – 03:00 PM"></div>
      </div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Years of Experience</label><input class="in" type="number" name="experience_years" min="0" max="60" value="5"></div>
        <div class="form-row"><label class="l">Clinical Profile Summary</label><input class="in" name="bio" maxlength="500" placeholder="Short specialty focus for public Find a Doctor directory"></div>
      </div>
      <button class="btn btn-p btn-sm">Create Clinician Account</button>
    </form>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Clinician</th><th>Department</th><th class="hide-sm">Schedule &amp; Qualifications</th><th>Panel</th><th>Status</th><th>Update</th></tr></thead>
        <tbody>
          <?php foreach ($clinicians as $c): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= h($c['name']) ?></div>
              <div class="small muted"><?= h($c['email']) ?></div>
            </td>
            <td><?= h($c['department'] ?: '—') ?></td>
            <td class="hide-sm small muted">
              <div><?= h($c['qualification'] ?: '—') ?></div>
              <div><?= h($c['consultation_hours'] ?: '—') ?></div>
            </td>
            <td class="mono"><?= (int)$c['panel_size'] ?></td>
            <td><?= status_tag($c['status'] ?? 'active') ?></td>
            <td>
              <form method="POST" action="<?= url('portal/admin/clinicians') ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="uid" value="<?= (int)$c['id'] ?>">
                <select name="department" class="in" style="width:155px;padding:4px 7px;font-size:0.78rem">
                  <?php foreach ($depts as $dp): ?>
                  <option value="<?= h($dp['name']) ?>" <?= $c['department'] === $dp['name'] ? 'selected' : '' ?>><?= h($dp['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <input name="consultation_hours" class="in" value="<?= h($c['consultation_hours'] ?? '') ?>" placeholder="OPD hours" style="width:165px;padding:4px 7px;font-size:0.78rem">
                <select name="status" class="in" style="width:90px;padding:4px 7px;font-size:0.78rem">
                  <option value="active" <?= ($c['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>active</option>
                  <option value="inactive" <?= ($c['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>inactive</option>
                </select>
                <button class="btn btn-o btn-sm">Save</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function action_admin_clinicians(): void {
    require_role(['admin']);
    verify_csrf();
    $act = $_POST['action'] ?? '';

    if ($act === 'create') {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw    = $_POST['password'] ?? '';
        $dept  = trim($_POST['department'] ?? '');
        $qual  = mb_substr(trim($_POST['qualification'] ?? ''), 0, 140);
        $hrs   = mb_substr(trim($_POST['consultation_hours'] ?? ''), 0, 140);
        $exp   = max(0, (int)($_POST['experience_years'] ?? 0));
        $bio   = mb_substr(trim($_POST['bio'] ?? ''), 0, 500);

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8 || $dept === '') {
            flash('error', 'Please provide valid clinician name, email, department, and password (8+ chars).');
            redirect('portal/admin/clinicians');
        }
        $exists = db()->prepare("SELECT 1 FROM users WHERE email=?");
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            flash('error', 'An account with that email already exists.');
            redirect('portal/admin/clinicians');
        }
        db()->prepare(
            "INSERT INTO users(name,email,password_hash,role,department,qualification,consultation_hours,experience_years,bio,city)
             VALUES(?,?,?,'doctor',?,?,?,?,?,'Mumbai')"
        )->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT), $dept, $qual, $hrs, $exp, $bio]);
        audit_log('ADMIN_CLINICIAN_CREATED', '/portal/admin/clinicians', 'allowed', 'Created clinician ' . $email);
        flash('success', 'Clinician account provisioned for ' . $name . '.');
    } elseif ($act === 'update') {
        $uid  = (int)($_POST['uid'] ?? 0);
        $dept = trim($_POST['department'] ?? '');
        $hrs  = mb_substr(trim($_POST['consultation_hours'] ?? ''), 0, 140);
        $st   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($uid > 0 && $dept !== '') {
            db()->prepare("UPDATE users SET department=?, consultation_hours=?, status=? WHERE id=? AND role='doctor'")
                ->execute([$dept, $hrs, $st, $uid]);
            audit_log('ADMIN_CLINICIAN_UPDATED', '/portal/admin/clinicians', 'allowed', "Updated clinician #$uid ($dept, $st)");
            flash('success', 'Clinician account updated.');
        }
    }
    redirect('portal/admin/clinicians');
}

function admin_patients(): void {
    require_role(['admin']);
    $q = trim($_GET['q'] ?? '');
    $where = "u.role='patient'";
    $params = [];
    if ($q !== '') {
        $where .= " AND (u.name LIKE ? OR u.email LIKE ? OR CONCAT('MC', LPAD(u.id,8,'0')) LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }

    $st = db()->prepare(
        "SELECT u.*, d.name AS doc_name
         FROM users u
         LEFT JOIN users d ON d.id = u.assigned_doctor_id
         WHERE $where
         ORDER BY u.id"
    );
    $st->execute($params);
    $patients = $st->fetchAll();
    $docs = get_clinicians(true);

    $requests = db()->query(
        "SELECT r.*, d.name AS doc_name
         FROM appointment_requests r
         LEFT JOIN users d ON d.id = r.doctor_id
         ORDER BY r.id DESC LIMIT 20"
    )->fetchAll();

    portal_open('Patient Accounts', 'portal/admin/patients');
    ?>
    <div class="ph">
      <div>
        <h1>Patient Account Management</h1>
        <p class="muted small">Manage patient portal registrations, care-panel clinician assignments, and public appointment requests.</p>
      </div>
      <form method="GET" action="<?= url('portal/admin/patients') ?>" style="display:flex;gap:8px">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search patient or MRN" style="width:210px">
        <button class="btn btn-p btn-sm">Search</button>
      </form>
    </div>

    <div class="card tbl-wrap" style="margin-bottom:20px">
      <table class="tbl">
        <thead><tr><th>MRN</th><th>Patient</th><th class="hide-sm">Contact</th><th>Care-Panel Clinician &amp; Status</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($patients as $p): ?>
          <tr>
            <td class="mono muted"><?= mrn((int)$p['id']) ?></td>
            <td><div style="font-weight:600"><?= h($p['name']) ?></div><div class="small muted"><?= age($p['dob']) ?> yrs · <?= sex($p['gender']) ?></div></td>
            <td class="hide-sm small muted"><div><?= h($p['email']) ?></div><div><?= h($p['phone']) ?></div></td>
            <td>
              <form method="POST" action="<?= url('portal/admin/patients') ?>" style="display:inline-flex;gap:6px;flex-wrap:wrap;align-items:center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="assign">
                <input type="hidden" name="patient_id" value="<?= (int)$p['id'] ?>">
                <select name="doctor_id" class="in" style="width:210px;padding:4px 8px;font-size:0.79rem">
                  <option value="">Unassigned</option>
                  <?php foreach ($docs as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (int)$p['assigned_doctor_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?> (<?= h($d['department']) ?>)</option>
                  <?php endforeach; ?>
                </select>
                <select name="status" class="in" style="width:92px;padding:4px 8px;font-size:0.79rem">
                  <option value="active" <?= ($p['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>active</option>
                  <option value="inactive" <?= ($p['status'] ?? 'active') === 'inactive' ? 'selected' : '' ?>>inactive</option>
                </select>
                <button class="btn btn-o btn-sm">Save</button>
              </form>
            </td>
            <td><?= status_tag($p['status'] ?? 'active') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="card">
      <div class="card-hdr">
        <h2>Public Appointment Requests</h2>
        <span class="small muted"><?= count($requests) ?> recent</span>
      </div>
      <?php if (!$requests): ?>
        <div class="empty">No public appointment requests pending review.</div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Patient</th><th>Department / Doctor</th><th>Requested Date</th><th>Status</th><th></th></tr></thead>
            <tbody>
              <?php foreach ($requests as $rq): ?>
              <tr>
                <td><div style="font-weight:600"><?= h($rq['patient_name']) ?></div><div class="small muted"><?= h($rq['email']) ?> · <?= h($rq['phone']) ?></div></td>
                <td><div><?= h($rq['department']) ?></div><div class="small muted"><?= h($rq['doc_name'] ?: 'First available') ?> · <?= h($rq['reason']) ?></div></td>
                <td class="small"><?= date('d M Y', strtotime($rq['preferred_date'])) ?><div class="muted"><?= h($rq['preferred_slot']) ?></div></td>
                <td><?= status_tag($rq['status']) ?></td>
                <td style="text-align:right">
                  <?php if ($rq['status'] === 'pending'): ?>
                  <form method="POST" action="<?= url('portal/admin/patients') ?>" style="display:inline-flex;gap:6px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="req_status">
                    <input type="hidden" name="req_id" value="<?= (int)$rq['id'] ?>">
                    <button name="req_status" value="confirmed" class="btn btn-p btn-sm">Confirm</button>
                    <button name="req_status" value="cancelled" class="btn btn-o btn-sm">Decline</button>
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
<?php
    portal_close();
}

function action_admin_patients(): void {
    require_role(['admin']);
    verify_csrf();
    $act = $_POST['action'] ?? 'assign';
    if ($act === 'assign') {
        $pid = (int)($_POST['patient_id'] ?? 0);
        $did = (int)($_POST['doctor_id'] ?? 0);
        $st  = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        db()->prepare("UPDATE users SET assigned_doctor_id=?, status=? WHERE id=? AND role='patient'")
            ->execute([$did > 0 ? $did : null, $st, $pid]);
        audit_log('ADMIN_PANEL_ASSIGN', '/portal/admin/patients', 'allowed', "Patient #$pid assigned to clinician #$did ($st)");
        flash('success', 'Patient account assignment updated.');
    } elseif ($act === 'req_status') {
        $rid = (int)($_POST['req_id'] ?? 0);
        $st  = in_array($_POST['req_status'] ?? '', ['confirmed', 'cancelled'], true) ? $_POST['req_status'] : '';
        if ($rid > 0 && $st !== '') {
            db()->prepare("UPDATE appointment_requests SET status=? WHERE id=?")->execute([$st, $rid]);
            flash('success', 'Appointment request #' . $rid . ' marked as ' . $st . '.');
        }
    }
    redirect('portal/admin/patients');
}

function admin_departments(): void {
    require_role(['admin']);
    $depts = get_departments(false);
    $docs  = get_clinicians(false);

    portal_open('Department Management', 'portal/admin/departments');
    ?>
    <div class="ph">
      <div>
        <h1>Department Management</h1>
        <p class="muted small">Configure clinical departments, department leads, outpatient hours, and campus locations.</p>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('portal/admin/departments') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Add Clinical Department</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Department Name</label><input class="in" name="name" required placeholder="e.g. Pulmonology"></div>
        <div class="form-row"><label class="l">OPD Hours</label><input class="in" name="opd_hours" value="Mon – Sat, 09:00 AM – 05:00 PM"></div>
        <div class="form-row"><label class="l">Campus Location</label><input class="in" name="location" placeholder="Outpatient Wing B, Level 3"></div>
      </div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Clinical Description</label><input class="in" name="description" required placeholder="Scope of outpatient services"></div>
        <div class="form-row"><label class="l">Services Offered</label><input class="in" name="services" placeholder="Comma-separated services"></div>
      </div>
      <div class="grid g2" style="gap:12px;align-items:end">
        <div class="form-row" style="margin-bottom:0">
          <label class="l">Department Lead (Optional)</label>
          <select class="in" name="head_doctor_id">
            <option value="">None assigned</option>
            <?php foreach ($docs as $d): ?><option value="<?= (int)$d['id'] ?>"><?= h($d['name']) ?> (<?= h($d['department']) ?>)</option><?php endforeach; ?>
          </select>
        </div>
        <div><button class="btn btn-p btn-sm">Add Department</button></div>
      </div>
    </form>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Department</th><th class="hide-sm">Lead &amp; Location</th><th>Clinicians</th><th>Status</th><th>Manage</th></tr></thead>
        <tbody>
          <?php foreach ($depts as $dp): ?>
          <tr>
            <td>
              <div style="font-weight:600"><?= h($dp['name']) ?></div>
              <div class="small muted"><?= h(mb_strimwidth($dp['description'], 0, 75, '…')) ?></div>
            </td>
            <td class="hide-sm small muted">
              <div><?= h($dp['head_name'] ?: 'Unassigned') ?></div>
              <div><?= h($dp['location']) ?> · <?= h($dp['opd_hours']) ?></div>
            </td>
            <td class="mono"><?= (int)$dp['doctor_count'] ?></td>
            <td><?= status_tag($dp['status']) ?></td>
            <td>
              <form method="POST" action="<?= url('portal/admin/departments') ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="dept_id" value="<?= (int)$dp['id'] ?>">
                <select name="head_doctor_id" class="in" style="width:145px;padding:4px 7px;font-size:0.78rem">
                  <option value="">No lead</option>
                  <?php foreach ($docs as $d): ?>
                  <option value="<?= (int)$d['id'] ?>" <?= (int)$dp['head_doctor_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= h($d['name']) ?></option>
                  <?php endforeach; ?>
                </select>
                <input name="opd_hours" class="in" value="<?= h($dp['opd_hours']) ?>" style="width:160px;padding:4px 7px;font-size:0.78rem">
                <select name="status" class="in" style="width:90px;padding:4px 7px;font-size:0.78rem">
                  <option value="active" <?= $dp['status'] === 'active' ? 'selected' : '' ?>>active</option>
                  <option value="inactive" <?= $dp['status'] === 'inactive' ? 'selected' : '' ?>>inactive</option>
                </select>
                <button class="btn btn-o btn-sm">Save</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    portal_close();
}

function action_admin_departments(): void {
    require_role(['admin']);
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $name = trim($_POST['name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $svc  = mb_substr(trim($_POST['services'] ?? ''), 0, 500);
        $hrs  = mb_substr(trim($_POST['opd_hours'] ?? 'Mon – Sat, 09:00 AM – 05:00 PM'), 0, 120);
        $loc  = mb_substr(trim($_POST['location'] ?? ''), 0, 120);
        $head = (int)($_POST['head_doctor_id'] ?? 0) ?: null;
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');

        if ($name !== '' && $desc !== '' && $slug !== '') {
            db()->prepare('INSERT INTO departments(slug,name,description,services,opd_hours,location,head_doctor_id) VALUES(?,?,?,?,?,?,?)')
                ->execute([$slug, mb_substr($name, 0, 100), $desc, $svc, $hrs, $loc, $head]);
            audit_log('ADMIN_DEPT_CREATED', '/portal/admin/departments', 'allowed', 'Added department ' . $name);
            flash('success', 'Department "' . $name . '" added.');
        }
    } elseif ($act === 'update') {
        $id   = (int)($_POST['dept_id'] ?? 0);
        $head = (int)($_POST['head_doctor_id'] ?? 0) ?: null;
        $hrs  = mb_substr(trim($_POST['opd_hours'] ?? ''), 0, 120);
        $st   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($id > 0) {
            db()->prepare('UPDATE departments SET head_doctor_id=?, opd_hours=?, status=? WHERE id=?')
                ->execute([$head, $hrs, $st, $id]);
            audit_log('ADMIN_DEPT_UPDATED', '/portal/admin/departments', 'allowed', "Updated department #$id ($st)");
            flash('success', 'Department updated.');
        }
    }
    redirect('portal/admin/departments');
}

function admin_permissions(): void {
    require_role(['admin']);
    $mode = auth_mode();

    portal_open('Permission Management', 'portal/admin/permissions');
    ?>
    <div class="ph">
      <div>
        <h1>Permission Management &amp; Access Policy</h1>
        <p class="muted small">Role-based access control matrix and server-side authorization enforcement policy.</p>
      </div>
      <span class="tag <?= $mode === 'secure' ? 't-green' : 't-amber' ?>">
        Active Policy: <?= $mode === 'secure' ? 'Strict Reference Mode (RBAC Enforced)' : 'Permissive Legacy Mode' ?>
      </span>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <h2 style="font-size:1rem;margin-bottom:6px">Server-Side Authorization Enforcement Mode</h2>
      <p class="small muted" style="margin-bottom:14px;max-width:860px;line-height:1.6">
        Select how clinician workspace endpoints (<span class="mono">/portal/clinician/*</span> and <span class="mono">/api/clinician/*</span>) enforce authorization. In <strong>Permissive Legacy Mode</strong>, routes verify login state only without server-side role or care-panel validation. In <strong>Strict Reference Mode</strong>, every request requires a verified <span class="mono">doctor</span> or <span class="mono">admin</span> role and enforces clinician-to-patient panel assignment.
      </p>
      <form method="POST" action="<?= url('portal/admin/permissions') ?>" style="display:flex;gap:10px;flex-wrap:wrap">
        <?= csrf_field() ?>
        <button type="submit" name="mode" value="vulnerable" class="btn <?= $mode === 'vulnerable' ? 'btn-n' : 'btn-o' ?>">
          Permissive Legacy Mode
        </button>
        <button type="submit" name="mode" value="secure" class="btn <?= $mode === 'secure' ? 'btn-p' : 'btn-o' ?>">
          Strict Reference Mode (Enforced RBAC)
        </button>
      </form>
    </div>

    <div class="card" style="margin-bottom:18px">
      <div class="card-hdr">
        <h2>Role-Based Permission Matrix</h2>
        <span class="small muted">Permitted vs. Prohibited Access Boundaries</span>
      </div>
      <div class="tbl-wrap">
        <table class="tbl">
          <thead><tr><th>Application Module / Endpoint</th><th>Patient</th><th>Clinician (Doctor)</th><th>Administrator</th></tr></thead>
          <tbody>
            <tr>
              <td class="mono small">/portal, /portal/appointments, /portal/history, /portal/settings</td>
              <td><span class="tag t-green">Permitted (Own Records)</span></td>
              <td><span class="tag t-grey">Redirected to EHR</span></td>
              <td><span class="tag t-grey">Redirected to Admin</span></td>
            </tr>
            <tr>
              <td class="mono small">/portal/reports/view, /portal/documents/view</td>
              <td><span class="tag t-green">Permitted (Owner Verified)</span></td>
              <td><span class="tag t-teal">Permitted (Clinical)</span></td>
              <td><span class="tag t-blue">Permitted</span></td>
            </tr>
            <tr>
              <td class="mono small">/portal/clinician/* &amp; /api/clinician/*</td>
              <td><?= $mode === 'secure' ? '<span class="tag t-red">Prohibited (HTTP 403)</span>' : '<span class="tag t-amber">Unrestricted (Missing Role Check)</span>' ?></td>
              <td><span class="tag t-green"><?= $mode === 'secure' ? 'Assigned Care Panel Only' : 'All Patient Charts' ?></span></td>
              <td><span class="tag t-blue">Full Clinical Audit</span></td>
            </tr>
            <tr>
              <td class="mono small">/portal/admin/*</td>
              <td><span class="tag t-red">Prohibited (HTTP 403)</span></td>
              <td><span class="tag t-red">Prohibited (HTTP 403)</span></td>
              <td><span class="tag t-green">Permitted</span></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card pad">
      <h2 style="font-size:0.98rem;margin-bottom:8px">Authorization Verification Summary</h2>
      <div class="grid g2" style="gap:14px">
        <div style="padding:12px;border:1px solid var(--mc-border);border-radius:var(--mc-radius-sm);background:var(--mc-surface-2)">
          <div style="font-weight:600;font-size:0.86rem;margin-bottom:4px">Permitted Access</div>
          <p class="small muted">Patients view and manage only their own appointments, reports, prescriptions, and documents. Clinicians access charts, SOAP notes, diagnoses, and labs for patients assigned to their care panel.</p>
        </div>
        <div style="padding:12px;border:1px solid var(--mc-border);border-radius:var(--mc-radius-sm);background:var(--mc-surface-2)">
          <div style="font-weight:600;font-size:0.86rem;margin-bottom:4px">Prohibited Access (Enforced in Reference Mode)</div>
          <p class="small muted">Patients requesting clinician EHR pages or <span class="mono">/api/clinician/*</span> receive <span class="mono">HTTP 403</span>, and clinicians requesting unassigned patient charts receive <span class="mono">HTTP 403</span> with events logged to Audit History.</p>
        </div>
      </div>
    </div>
<?php
    portal_close();
}

function action_admin_auth_mode(): void {
    require_role(['admin']);
    verify_csrf();
    $mode = ($_POST['mode'] ?? '') === 'secure' ? 'secure' : 'vulnerable';
    set_auth_mode($mode);
    audit_log('AUTH_MODE_CHANGED', '/portal/admin/permissions', 'info', 'Switched authorization policy to ' . $mode);
    flash('success', 'Access policy updated to ' . ($mode === 'secure' ? 'Strict Reference Mode (RBAC Enforced)' : 'Permissive Legacy Mode') . '.');
    redirect('portal/admin/permissions');
}

function admin_audit(): void {
    require_role(['admin']);
    $outcome = $_GET['outcome'] ?? '';
    $role    = $_GET['role'] ?? '';
    $q       = trim($_GET['q'] ?? '');

    $conds = [];
    $params = [];
    if (in_array($outcome, ['allowed', 'denied', 'info'], true)) {
        $conds[] = "outcome=?";
        $params[] = $outcome;
    }
    if (in_array($role, ['patient', 'doctor', 'admin', 'guest'], true)) {
        $conds[] = "user_role=?";
        $params[] = $role;
    }
    if ($q !== '') {
        $conds[] = "(user_email LIKE ? OR action LIKE ? OR resource LIKE ? OR details LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

    $st = db()->prepare("SELECT * FROM audit_logs $where ORDER BY id DESC LIMIT 120");
    $st->execute($params);
    $logs = $st->fetchAll();

    portal_open('Audit History', 'portal/admin/audit');
    ?>
    <div class="ph">
      <div>
        <h1>Audit History</h1>
        <p class="muted small">Chronological log of authentication events, chart reads, policy updates, and denied requests.</p>
      </div>
      <form method="GET" action="<?= url('portal/admin/audit') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search actor, action, resource" style="width:210px">
        <select name="role" class="in" style="width:120px" onchange="this.form.submit()">
          <option value="">All Roles</option>
          <option value="patient" <?= $role === 'patient' ? 'selected' : '' ?>>patient</option>
          <option value="doctor" <?= $role === 'doctor' ? 'selected' : '' ?>>doctor</option>
          <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>admin</option>
          <option value="guest" <?= $role === 'guest' ? 'selected' : '' ?>>guest</option>
        </select>
        <select name="outcome" class="in" style="width:120px" onchange="this.form.submit()">
          <option value="">All Outcomes</option>
          <option value="allowed" <?= $outcome === 'allowed' ? 'selected' : '' ?>>Allowed</option>
          <option value="denied" <?= $outcome === 'denied' ? 'selected' : '' ?>>Denied</option>
          <option value="info" <?= $outcome === 'info' ? 'selected' : '' ?>>Info</option>
        </select>
        <button class="btn btn-p btn-sm">Filter</button>
      </form>
    </div>

    <div class="card tbl-wrap">
      <?php if (!$logs): ?>
        <div class="empty">No audit records match your filter.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Resource</th><th>Outcome</th><th class="hide-sm">Details</th></tr></thead>
          <tbody>
            <?php foreach ($logs as $lg): ?>
            <tr>
              <td class="mono small muted" style="white-space:nowrap"><?= date('d M H:i:s', strtotime($lg['created_at'])) ?></td>
              <td>
                <div class="small" style="font-weight:600"><?= h($lg['user_email']) ?></div>
                <div class="small muted"><?= h($lg['user_role']) ?> · <span class="mono"><?= h($lg['ip_addr']) ?></span></div>
              </td>
              <td class="mono small"><?= h($lg['action']) ?></td>
              <td class="mono small muted"><?= h($lg['resource']) ?></td>
              <td><?= status_tag($lg['outcome']) ?></td>
              <td class="hide-sm small muted"><?= h($lg['details']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    portal_close();
}
