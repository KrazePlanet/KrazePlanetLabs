<?php
/* ══════════════ WORKSPHERE ORGANIZATION ADMINISTRATION ══════════════ */

function admin_employees(): void {
    require_org_admin();
    $orgId = current_org_id();

    $st = db()->prepare("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.dept_id WHERE u.org_id=? ORDER BY u.name");
    $st->execute([$orgId]);
    $employees = $st->fetchAll();

    $stD = db()->prepare("SELECT id, name FROM departments WHERE org_id=? ORDER BY name");
    $stD->execute([$orgId]);
    $depts = $stD->fetchAll();

    app_open('Employee Management', 'app/admin/employees');
    ?>
    <div class="ph">
      <div>
        <h1>Employee Management</h1>
        <p class="muted small">Provision organization accounts, assign departments, and manage activation status.</p>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/admin/employees') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Add Organization Member</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Full Name</label><input class="in" name="name" required maxlength="100"></div>
        <div class="form-row"><label class="l">Work Email</label><input class="in" type="email" name="email" required maxlength="190"></div>
        <div class="form-row"><label class="l">Initial Password</label><input class="in" type="password" name="password" required minlength="8"></div>
        <div class="form-row">
          <label class="l">Department</label>
          <select class="in" name="dept_id">
            <option value="">General</option>
            <?php foreach ($depts as $dp): ?><option value="<?= (int)$dp['id'] ?>"><?= h($dp['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label class="l">Job Title</label><input class="in" name="job_title" required value="Software Engineer"></div>
        <div class="form-row"><label class="l">Role</label><select class="in" name="role"><option value="member">Member</option><option value="manager">Manager</option><option value="org_admin">Org Admin</option></select></div>
      </div>
      <button class="btn btn-p btn-sm">Add Employee</button>
    </form>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Employee</th><th>Department &amp; Title</th><th>Role</th><th>Status</th><th>Manage</th></tr></thead>
        <tbody>
          <?php foreach ($employees as $emp): ?>
          <tr>
            <td><div style="font-weight:600"><?= h($emp['name']) ?></div><div class="small muted"><?= h($emp['email']) ?></div></td>
            <td><div><?= h($emp['dept_name'] ?: 'General') ?></div><div class="small muted"><?= h($emp['job_title']) ?></div></td>
            <td><span class="tag t-grey"><?= h(str_replace('_', ' ', ucfirst($emp['role']))) ?></span></td>
            <td><?= status_tag($emp['status']) ?></td>
            <td>
              <form method="POST" action="<?= url('app/admin/employees') ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="uid" value="<?= (int)$emp['id'] ?>">
                <select name="dept_id" class="in" style="width:150px;padding:4px 7px;font-size:0.78rem">
                  <option value="">General</option>
                  <?php foreach ($depts as $dp): ?><option value="<?= (int)$dp['id'] ?>" <?= (int)$emp['dept_id'] === (int)$dp['id'] ? 'selected' : '' ?>><?= h($dp['name']) ?></option><?php endforeach; ?>
                </select>
                <select name="status" class="in" style="width:92px;padding:4px 7px;font-size:0.78rem">
                  <option value="active" <?= $emp['status'] === 'active' ? 'selected' : '' ?>>active</option>
                  <option value="inactive" <?= $emp['status'] === 'inactive' ? 'selected' : '' ?>>inactive</option>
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
    app_close();
}

function action_admin_employees(): void {
    $admin = require_org_admin();
    verify_csrf();
    $orgId = current_org_id();
    $act = $_POST['action'] ?? '';

    if ($act === 'create') {
        $name  = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pw    = $_POST['password'] ?? '';
        $dept  = (int)($_POST['dept_id'] ?? 0) ?: null;
        $title = trim($_POST['job_title'] ?? 'Team Member');
        $role  = in_array($_POST['role'] ?? '', ['member', 'manager', 'org_admin'], true) ? $_POST['role'] : 'member';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8) {
            flash('error', 'Please enter valid employee name, email, and 8+ character password.');
            redirect('app/admin/employees');
        }
        $exists = db()->prepare("SELECT 1 FROM users WHERE email=?");
        $exists->execute([$email]);
        if ($exists->fetchColumn()) {
            flash('error', 'Email already registered.');
            redirect('app/admin/employees');
        }
        db()->prepare("INSERT INTO users(org_id,dept_id,name,email,password_hash,role,job_title) VALUES(?,?,?,?,?,?,?)")
            ->execute([$orgId, $dept, $name, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $title]);
        $newId = (int)db()->lastInsertId();
        db()->prepare("INSERT IGNORE INTO org_memberships(user_id,org_id,role) VALUES(?,?,?)")->execute([$newId, $orgId, $role]);
        audit_log('ADMIN_EMPLOYEE_ADDED', '/app/admin/employees', 'allowed', 'Added ' . $email);
        flash('success', 'Employee account created for ' . $name . '.');
    } elseif ($act === 'update') {
        $uid  = (int)($_POST['uid'] ?? 0);
        $dept = (int)($_POST['dept_id'] ?? 0) ?: null;
        $st   = in_array($_POST['status'] ?? '', ['active', 'inactive'], true) ? $_POST['status'] : 'active';
        if ($uid === (int)$admin['id'] && $st !== 'active') {
            flash('error', 'You cannot deactivate your own admin account.');
        } elseif ($uid > 0) {
            db()->prepare("UPDATE users SET dept_id=?, status=? WHERE id=? AND org_id=?")->execute([$dept, $st, $uid, $orgId]);
            audit_log('ADMIN_EMPLOYEE_UPDATED', '/app/admin/employees', 'allowed', "Updated employee #$uid ($st)");
            flash('success', 'Employee record updated.');
        }
    }
    redirect('app/admin/employees');
}

function admin_departments(): void {
    require_org_admin();
    $orgId = current_org_id();
    $st = db()->prepare("SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.dept_id=d.id) AS n_members FROM departments d WHERE d.org_id=? ORDER BY d.name");
    $st->execute([$orgId]);
    $depts = $st->fetchAll();

    app_open('Department Management', 'app/admin/departments');
    ?>
    <div class="ph">
      <div>
        <h1>Department Management</h1>
        <p class="muted small">Organize functional teams, department leads, and workspace structure.</p>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/admin/departments') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Create Department</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Department Name</label><input class="in" name="name" required maxlength="100" placeholder="e.g. Security Engineering"></div>
        <div class="form-row"><label class="l">Department Lead</label><input class="in" name="lead_name" maxlength="100"></div>
        <div class="form-row"><label class="l">Description</label><input class="in" name="description" maxlength="255"></div>
      </div>
      <button class="btn btn-p btn-sm">Add Department</button>
    </form>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Department</th><th>Lead</th><th>Members</th><th>Status</th><th>Update</th></tr></thead>
        <tbody>
          <?php foreach ($depts as $dp): ?>
          <tr>
            <td><div style="font-weight:600"><?= h($dp['name']) ?></div><div class="small muted"><?= h($dp['description']) ?></div></td>
            <td class="small"><?= h($dp['lead_name'] ?: '—') ?></td>
            <td class="mono"><?= (int)$dp['n_members'] ?></td>
            <td><?= status_tag($dp['status']) ?></td>
            <td>
              <form method="POST" action="<?= url('app/admin/departments') ?>" style="display:inline-flex;gap:6px">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="dept_id" value="<?= (int)$dp['id'] ?>">
                <input name="lead_name" class="in" value="<?= h($dp['lead_name']) ?>" placeholder="Lead" style="width:140px;padding:4px 7px;font-size:0.78rem">
                <select name="status" class="in" style="width:95px;padding:4px 7px;font-size:0.78rem">
                  <option value="active" <?= $dp['status'] === 'active' ? 'selected' : '' ?>>active</option>
                  <option value="archived" <?= $dp['status'] === 'archived' ? 'selected' : '' ?>>archived</option>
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
    app_close();
}

function action_admin_departments(): void {
    require_org_admin();
    verify_csrf();
    $orgId = current_org_id();
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $name = trim($_POST['name'] ?? '');
        $lead = mb_substr(trim($_POST['lead_name'] ?? ''), 0, 100);
        $desc = mb_substr(trim($_POST['description'] ?? ''), 0, 255);
        if ($name !== '') {
            db()->prepare("INSERT INTO departments(org_id,name,lead_name,description) VALUES(?,?,?,?)")->execute([$orgId, mb_substr($name, 0, 100), $lead, $desc]);
            flash('success', 'Department "' . $name . '" added.');
        }
    } elseif ($act === 'update') {
        $id   = (int)($_POST['dept_id'] ?? 0);
        $lead = mb_substr(trim($_POST['lead_name'] ?? ''), 0, 100);
        $st   = in_array($_POST['status'] ?? '', ['active', 'archived'], true) ? $_POST['status'] : 'active';
        db()->prepare("UPDATE departments SET lead_name=?, status=? WHERE id=? AND org_id=?")->execute([$lead, $st, $id, $orgId]);
        flash('success', 'Department updated.');
    }
    redirect('app/admin/departments');
}

function admin_roles(): void {
    require_org_admin();
    $orgId = current_org_id();
    $st = db()->prepare("SELECT * FROM users WHERE org_id=? ORDER BY FIELD(role,'org_admin','manager','member'), name");
    $st->execute([$orgId]);
    $users = $st->fetchAll();

    app_open('Role Assignments', 'app/admin/roles');
    ?>
    <div class="ph">
      <div>
        <h1>Role Assignments</h1>
        <p class="muted small">Assign Member, Manager, and Organization Administrator privileges within <?= h(current_org()['name']) ?>.</p>
      </div>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Employee</th><th>Job Title</th><th>Current Role</th><th>Change Role</th></tr></thead>
        <tbody>
          <?php foreach ($users as $usr): ?>
          <tr>
            <td><div style="font-weight:600"><?= h($usr['name']) ?></div><div class="small muted"><?= h($usr['email']) ?></div></td>
            <td class="small muted"><?= h($usr['job_title']) ?></td>
            <td><span class="tag <?= $usr['role'] === 'org_admin' ? 't-indigo' : ($usr['role'] === 'manager' ? 't-blue' : 't-grey') ?>"><?= h(str_replace('_', ' ', ucfirst($usr['role']))) ?></span></td>
            <td>
              <form method="POST" action="<?= url('app/admin/roles') ?>" style="display:inline-flex;gap:6px">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" value="<?= (int)$usr['id'] ?>">
                <select name="role" class="in" style="width:130px;padding:4px 8px;font-size:0.79rem">
                  <option value="member" <?= $usr['role'] === 'member' ? 'selected' : '' ?>>Member</option>
                  <option value="manager" <?= $usr['role'] === 'manager' ? 'selected' : '' ?>>Manager</option>
                  <option value="org_admin" <?= $usr['role'] === 'org_admin' ? 'selected' : '' ?>>Org Admin</option>
                </select>
                <button class="btn btn-o btn-sm">Assign</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    app_close();
}

function action_admin_roles(): void {
    $admin = require_org_admin();
    verify_csrf();
    $orgId = current_org_id();
    $uid   = (int)($_POST['uid'] ?? 0);
    $role  = in_array($_POST['role'] ?? '', ['member', 'manager', 'org_admin'], true) ? $_POST['role'] : '';
    if ($uid > 0 && $role !== '') {
        if ($uid === (int)$admin['id'] && $role !== 'org_admin') {
            flash('error', 'You cannot remove your own Organization Administrator role.');
        } else {
            db()->prepare("UPDATE users SET role=? WHERE id=? AND org_id=?")->execute([$role, $uid, $orgId]);
            db()->prepare("UPDATE org_memberships SET role=? WHERE user_id=? AND org_id=?")->execute([$role, $uid, $orgId]);
            audit_log('ADMIN_ROLE_CHANGED', '/app/admin/roles', 'allowed', "Updated user #$uid -> $role");
            flash('success', 'Role assignment updated.');
        }
    }
    redirect('app/admin/roles');
}

function admin_permissions(): void {
    require_org_admin();
    $orgId = current_org_id();
    $mode  = auth_mode();

    $st = db()->prepare("SELECT p.*, u.name AS owner_name FROM projects p JOIN users u ON u.id=p.owner_id WHERE p.org_id=? ORDER BY p.id");
    $st->execute([$orgId]);
    $projects = $st->fetchAll();

    app_open('Project Permissions', 'app/admin/permissions');
    ?>
    <div class="ph">
      <div>
        <h1>Project Permissions &amp; Tenant Isolation</h1>
        <p class="muted small">Configure per-project visibility and cross-organization tenant isolation enforcement.</p>
      </div>
      <span class="tag <?= $mode === 'secure' ? 't-green' : 't-amber' ?>">
        Tenant Policy: <?= $mode === 'secure' ? 'Strict Tenant Isolation (Reference Mode)' : 'Unverified Tenant Mode' ?>
      </span>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <h2 style="font-size:1rem;margin-bottom:6px">Multi-Tenant Isolation Enforcement Mode</h2>
      <p class="small muted" style="margin-bottom:14px;max-width:860px;line-height:1.6">
        Controls whether server-side handlers (<span class="mono">/app/projects/view</span>, <span class="mono">/app/tasks/view</span>, <span class="mono">/app/documents/view</span>, <span class="mono">/app/directory/profile</span>, and <span class="mono">/api/*</span>) validate that the requested object belongs to the caller's active organization (<span class="mono">org_id</span>).
      </p>
      <form method="POST" action="<?= url('app/admin/permissions') ?>" style="display:flex;gap:10px;flex-wrap:wrap">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="auth_mode">
        <button type="submit" name="mode" value="vulnerable" class="btn <?= $mode === 'vulnerable' ? 'btn-n' : 'btn-o' ?>">
          Legacy Mode (Tenant Check Omitted)
        </button>
        <button type="submit" name="mode" value="secure" class="btn <?= $mode === 'secure' ? 'btn-p' : 'btn-o' ?>">
          Strict Reference Mode (Tenant Isolation Enforced)
        </button>
      </form>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Organization Project Visibility Rules</h2><span class="small muted"><?= count($projects) ?> projects</span></div>
      <table class="tbl">
        <thead><tr><th>Key</th><th>Project</th><th>Owner</th><th>Current Visibility</th><th>Update Visibility</th></tr></thead>
        <tbody>
          <?php foreach ($projects as $pr): ?>
          <tr>
            <td class="mono small muted"><?= h($pr['project_key']) ?></td>
            <td style="font-weight:600"><?= h($pr['name']) ?></td>
            <td class="small muted"><?= h($pr['owner_name']) ?></td>
            <td><?= status_tag($pr['visibility']) ?></td>
            <td>
              <form method="POST" action="<?= url('app/admin/permissions') ?>" style="display:inline-flex;gap:6px">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="visibility">
                <input type="hidden" name="project_id" value="<?= (int)$pr['id'] ?>">
                <select name="visibility" class="in" style="width:140px;padding:4px 8px;font-size:0.78rem">
                  <option value="org_wide" <?= $pr['visibility'] === 'org_wide' ? 'selected' : '' ?>>Org-Wide</option>
                  <option value="department" <?= $pr['visibility'] === 'department' ? 'selected' : '' ?>>Department</option>
                  <option value="restricted" <?= $pr['visibility'] === 'restricted' ? 'selected' : '' ?>>Restricted</option>
                </select>
                <button class="btn btn-o btn-sm">Apply</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    app_close();
}

function action_admin_permissions(): void {
    require_org_admin();
    verify_csrf();
    $orgId = current_org_id();
    $act = $_POST['action'] ?? '';

    if ($act === 'auth_mode') {
        $mode = ($_POST['mode'] ?? '') === 'secure' ? 'secure' : 'vulnerable';
        set_auth_mode($mode);
        audit_log('AUTH_MODE_CHANGED', '/app/admin/permissions', 'info', 'Switched tenant isolation policy to ' . $mode);
        flash('success', 'Tenant isolation policy updated to ' . ($mode === 'secure' ? 'Strict Reference Mode' : 'Legacy Mode') . '.');
    } elseif ($act === 'visibility') {
        $pid = (int)($_POST['project_id'] ?? 0);
        $vis = in_array($_POST['visibility'] ?? '', ['org_wide', 'department', 'restricted'], true) ? $_POST['visibility'] : 'org_wide';
        db()->prepare("UPDATE projects SET visibility=? WHERE id=? AND org_id=?")->execute([$vis, $pid, $orgId]);
        audit_log('PROJECT_VISIBILITY_UPDATED', '/app/admin/permissions', 'allowed', "Project #$pid visibility -> $vis");
        flash('success', 'Project visibility updated.');
    }
    redirect('app/admin/permissions');
}

function admin_settings(): void {
    require_org_admin();
    $org = current_org();

    app_open('Company Settings', 'app/admin/settings');
    ?>
    <div class="ph">
      <div>
        <h1>Company Settings</h1>
        <p class="muted small">Configure organization details, domain, and default workspace preferences.</p>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/admin/settings') ?>" style="max-width:680px">
      <?= csrf_field() ?>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Organization Name</label><input class="in" name="name" required value="<?= h($org['name']) ?>" maxlength="120"></div>
        <div class="form-row"><label class="l">Industry</label><input class="in" name="industry" value="<?= h($org['industry']) ?>" maxlength="100"></div>
        <div class="form-row"><label class="l">Domain</label><input class="in" name="domain" value="<?= h($org['domain']) ?>" maxlength="120"></div>
        <div class="form-row"><label class="l">HQ Location</label><input class="in" name="hq_location" value="<?= h($org['hq_location']) ?>" maxlength="120"></div>
      </div>
      <div class="form-row">
        <label class="l">Default New Project Visibility</label>
        <select class="in" name="default_visibility">
          <option value="org_wide" <?= $org['default_visibility'] === 'org_wide' ? 'selected' : '' ?>>Organization-Wide</option>
          <option value="department" <?= $org['default_visibility'] === 'department' ? 'selected' : '' ?>>Department Only</option>
          <option value="restricted" <?= $org['default_visibility'] === 'restricted' ? 'selected' : '' ?>>Restricted</option>
        </select>
      </div>
      <div class="form-row"><label class="l">Company Description</label><textarea class="in" name="description" rows="3" maxlength="500"><?= h($org['description']) ?></textarea></div>
      <button class="btn btn-p">Save Organization Settings</button>
    </form>
<?php
    app_close();
}

function action_admin_settings(): void {
    require_org_admin();
    verify_csrf();
    $orgId = current_org_id();
    $name  = trim($_POST['name'] ?? '');
    $vis   = in_array($_POST['default_visibility'] ?? '', ['org_wide', 'department', 'restricted'], true) ? $_POST['default_visibility'] : 'org_wide';
    if ($name !== '') {
        db()->prepare("UPDATE organizations SET name=?, industry=?, domain=?, hq_location=?, default_visibility=?, description=? WHERE id=?")->execute([
            mb_substr($name, 0, 120),
            mb_substr(trim($_POST['industry'] ?? ''), 0, 100),
            mb_substr(trim($_POST['domain'] ?? ''), 0, 120),
            mb_substr(trim($_POST['hq_location'] ?? ''), 0, 120),
            $vis,
            mb_substr(trim($_POST['description'] ?? ''), 0, 500),
            $orgId,
        ]);
        audit_log('COMPANY_SETTINGS_UPDATED', '/app/admin/settings', 'allowed', 'Updated company settings');
        flash('success', 'Organization settings updated.');
    }
    redirect('app/admin/settings');
}

function admin_audit(): void {
    require_org_admin();
    $outcome = $_GET['outcome'] ?? '';
    $q = trim($_GET['q'] ?? '');
    $conds = [];
    $params = [];
    if (in_array($outcome, ['allowed', 'denied', 'info'], true)) {
        $conds[] = "outcome=?";
        $params[] = $outcome;
    }
    if ($q !== '') {
        $conds[] = "(user_email LIKE ? OR action LIKE ? OR resource LIKE ? OR details LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like, $like);
    }
    $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

    $st = db()->prepare("SELECT * FROM audit_logs $where ORDER BY id DESC LIMIT 100");
    $st->execute($params);
    $logs = $st->fetchAll();

    app_open('Audit Logs', 'app/admin/audit');
    ?>
    <div class="ph">
      <div>
        <h1>Workspace Audit Logs</h1>
        <p class="muted small">Security, access-control, and administrative event history.</p>
      </div>
      <form method="GET" action="<?= url('app/admin/audit') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search actor, action, resource" style="width:210px">
        <select name="outcome" class="in" style="width:125px" onchange="this.form.submit()">
          <option value="">All Outcomes</option>
          <option value="allowed" <?= $outcome === 'allowed' ? 'selected' : '' ?>>Allowed</option>
          <option value="denied" <?= $outcome === 'denied' ? 'selected' : '' ?>>Denied</option>
          <option value="info" <?= $outcome === 'info' ? 'selected' : '' ?>>Info</option>
        </select>
        <button class="btn btn-p btn-sm">Filter</button>
      </form>
    </div>

    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Resource</th><th>Outcome</th><th class="hide-sm">Details</th></tr></thead>
        <tbody>
          <?php foreach ($logs as $lg): ?>
          <tr>
            <td class="mono small muted"><?= date('d M H:i:s', strtotime($lg['created_at'])) ?></td>
            <td><div class="small" style="font-weight:600"><?= h($lg['user_email']) ?></div><div class="small muted"><?= h($lg['user_role']) ?></div></td>
            <td class="mono small"><?= h($lg['action']) ?></td>
            <td class="mono small muted"><?= h($lg['resource']) ?></td>
            <td><?= status_tag($lg['outcome']) ?></td>
            <td class="hide-sm small muted"><?= h($lg['details']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    app_close();
}
