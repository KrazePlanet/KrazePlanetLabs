<?php
/* ══════════════ WORKSPHERE COMPANY WORKSPACE & APIs ══════════════ */

function action_org_switch(): void {
    $u = require_login();
    verify_csrf();
    $targetOrg = (int)($_POST['org_id'] ?? 0);

    $st = db()->prepare("SELECT 1 FROM org_memberships WHERE user_id=? AND org_id=?");
    $st->execute([(int)$u['id'], $targetOrg]);
    $isMember = (bool)$st->fetchColumn();

    if (!$isMember && is_secure_mode()) {
        audit_log('ORG_SWITCH_DENIED', '/app/org/switch', 'denied', "User #{$u['id']} attempted switching to non-member Org #$targetOrg");
        page_403('You are not a member of that organization workspace.');
        exit;
    }

    $exists = db()->prepare("SELECT name FROM organizations WHERE id=?");
    $exists->execute([$targetOrg]);
    $orgName = $exists->fetchColumn();
    if ($orgName !== false) {
        $_SESSION['ws_org_id'] = $targetOrg;
        if (!$isMember) {
            audit_log('CROSS_TENANT_ORG_SWITCH', '/app/org/switch', 'allowed', "Switched session into Org #$targetOrg without membership");
        }
        flash('info', 'Active workspace switched to ' . $orgName . '.');
    }
    redirect('app');
}

function app_dashboard(): void {
    $u = require_login();
    $orgId = current_org_id();
    $org = current_org();
    $pdo = db();

    $stProj = $pdo->prepare("SELECT p.*, (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS n_tasks, (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS n_done FROM projects p WHERE p.org_id=? ORDER BY p.id DESC");
    $stProj->execute([$orgId]);
    $projects = $stProj->fetchAll();

    $stTasks = $pdo->prepare("SELECT t.*, p.name AS project_name, u.name AS assignee_name FROM tasks t JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.assignee_id WHERE t.org_id=? AND t.status != 'done' ORDER BY FIELD(t.priority,'urgent','high','medium','low'), t.due_date ASC LIMIT 6");
    $stTasks->execute([$orgId]);
    $openTasks = $stTasks->fetchAll();

    $stAct = $pdo->prepare("SELECT a.*, u.name AS actor_name FROM activity_logs a JOIN users u ON u.id=a.user_id WHERE a.org_id=? ORDER BY a.id DESC LIMIT 6");
    $stAct->execute([$orgId]);
    $activities = $stAct->fetchAll();

    $stDocs = $pdo->prepare("SELECT COUNT(*) FROM documents WHERE org_id=?");
    $stDocs->execute([$orgId]);
    $nDocs = (int)$stDocs->fetchColumn();

    $stEmp = $pdo->prepare("SELECT COUNT(*) FROM users WHERE org_id=? AND status='active'");
    $stEmp->execute([$orgId]);
    $nEmployees = (int)$stEmp->fetchColumn();

    $stDone = $pdo->prepare("SELECT COUNT(*) FROM tasks WHERE org_id=? AND status='done'");
    $stDone->execute([$orgId]);
    $nDoneTasks = (int)$stDone->fetchColumn();

    app_open('Company Dashboard', 'app');
    ?>
    <div class="ph">
      <div>
        <h1><?= h($org['name']) ?> Workspace</h1>
        <p class="muted small"><?= h($org['industry']) ?> · <?= h($org['hq_location']) ?></p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <a href="<?= url('app/tasks') ?>" class="btn btn-o btn-sm"><?= icon('check-sq', 14) ?> Task Queue</a>
        <a href="<?= url('app/projects') ?>" class="btn btn-p btn-sm"><?= icon('plus', 14) ?> New Project</a>
      </div>
    </div>

    <div class="ws-summary-strip">
      <div class="ws-summary-cell">
        <div class="k">Active Projects</div>
        <div class="v"><?= count($projects) ?></div>
        <div class="sub"><a href="<?= url('app/projects') ?>">View project board</a></div>
      </div>
      <div class="ws-summary-cell">
        <div class="k">Open Tasks</div>
        <div class="v"><?= count($openTasks) ?></div>
        <div class="sub"><?= $nDoneTasks ?> completed</div>
      </div>
      <div class="ws-summary-cell">
        <div class="k">Business Documents</div>
        <div class="v"><?= $nDocs ?></div>
        <div class="sub"><a href="<?= url('app/documents') ?>">Open library</a></div>
      </div>
      <div class="ws-summary-cell">
        <div class="k">Active Employees</div>
        <div class="v"><?= $nEmployees ?></div>
        <div class="sub"><a href="<?= url('app/directory') ?>">Employee directory</a></div>
      </div>
    </div>

    <div class="grid g2" style="margin-bottom:18px;align-items:start">
      <div class="card">
        <div class="card-hdr">
          <h2>Organization Projects</h2>
          <a href="<?= url('app/projects') ?>" class="small" style="font-weight:600">All projects →</a>
        </div>
        <?php if (!$projects): ?>
          <div class="empty">No projects created yet.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Project</th><th>Status</th><th>Progress</th><th></th></tr></thead>
              <tbody>
                <?php foreach (array_slice($projects, 0, 5) as $pr):
                  $pct = $pr['n_tasks'] > 0 ? round(($pr['n_done'] / $pr['n_tasks']) * 100) : 0;
                ?>
                <tr>
                  <td>
                    <div style="font-weight:600"><?= h($pr['name']) ?></div>
                    <div class="small mono muted"><?= h($pr['project_key']) ?></div>
                  </td>
                  <td><?= status_tag($pr['status']) ?></td>
                  <td style="min-width:110px">
                    <div class="small muted"><?= (int)$pr['n_done'] ?>/<?= (int)$pr['n_tasks'] ?> tasks</div>
                    <div class="ws-bar"><div class="ws-bar-fill" style="width:<?= $pct ?>%"></div></div>
                  </td>
                  <td style="text-align:right"><a href="<?= url('app/projects/view?id=' . (int)$pr['id']) ?>" class="btn btn-o btn-sm">Open</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hdr">
          <h2>Priority Tasks</h2>
          <a href="<?= url('app/tasks') ?>" class="small" style="font-weight:600">All tasks →</a>
        </div>
        <?php if (!$openTasks): ?>
          <div class="empty">All tasks are completed.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Task</th><th>Assignee</th><th>Priority</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($openTasks as $t): ?>
                <tr>
                  <td>
                    <div style="font-weight:600"><?= h($t['title']) ?></div>
                    <div class="small muted"><?= h($t['project_name']) ?></div>
                  </td>
                  <td class="small muted"><?= h($t['assignee_name'] ?: 'Unassigned') ?></td>
                  <td><?= status_tag($t['priority']) ?></td>
                  <td style="text-align:right"><a href="<?= url('app/tasks/view?id=' . (int)$t['id']) ?>" class="btn btn-o btn-sm">View</a></td>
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
        <h2>Recent Team Activity</h2>
        <a href="<?= url('app/activity') ?>" class="small" style="font-weight:600">Full activity log →</a>
      </div>
      <?php if (!$activities): ?>
        <div class="empty">No workspace activity recorded yet.</div>
      <?php else: ?>
        <div class="tbl-wrap">
          <table class="tbl">
            <thead><tr><th>Member</th><th>Event</th><th>Summary</th><th>Time</th></tr></thead>
            <tbody>
              <?php foreach ($activities as $ac): ?>
              <tr>
                <td style="font-weight:600"><?= h($ac['actor_name']) ?></td>
                <td class="mono small muted"><?= h($ac['action']) ?></td>
                <td class="small"><?= h($ac['summary']) ?></td>
                <td class="small muted"><?= date('d M, H:i', strtotime($ac['created_at'])) ?></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
<?php
    app_close();
}

function app_organization(): void {
    require_login();
    $org = current_org();
    $orgId = (int)$org['id'];
    $stDepts = db()->prepare("SELECT d.*, (SELECT COUNT(*) FROM users u WHERE u.dept_id=d.id AND u.status='active') AS member_count FROM departments d WHERE d.org_id=? ORDER BY d.name");
    $stDepts->execute([$orgId]);
    $depts = $stDepts->fetchAll();

    app_open('Organization Profile', 'app/organization');
    ?>
    <div class="ph">
      <div>
        <h1>Organization Profile</h1>
        <p class="muted small">Company workspace overview, industry metadata, and active departments.</p>
      </div>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <div class="ws-kv-grid" style="margin-bottom:14px">
        <div><div class="ws-kv-label">Organization Name</div><div class="ws-kv-val"><?= h($org['name']) ?></div></div>
        <div><div class="ws-kv-label">Workspace Domain</div><div class="ws-kv-val mono"><?= h($org['domain']) ?></div></div>
        <div><div class="ws-kv-label">Industry</div><div class="ws-kv-val"><?= h($org['industry']) ?></div></div>
        <div><div class="ws-kv-label">Plan Tier</div><div><span class="tag t-indigo"><?= h($org['plan']) ?></span></div></div>
        <div><div class="ws-kv-label">Headquarters</div><div class="ws-kv-val"><?= h($org['hq_location']) ?></div></div>
        <div><div class="ws-kv-label">Default Project Visibility</div><div><?= status_tag($org['default_visibility']) ?></div></div>
      </div>
      <p class="small muted" style="padding-top:12px;border-top:1px solid var(--ws-border)"><?= h($org['description']) ?></p>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Departments</h2><span class="small muted"><?= count($depts) ?> departments</span></div>
      <table class="tbl">
        <thead><tr><th>Department</th><th>Lead</th><th>Description</th><th>Members</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($depts as $dp): ?>
          <tr>
            <td style="font-weight:600"><?= h($dp['name']) ?></td>
            <td class="small"><?= h($dp['lead_name'] ?: '—') ?></td>
            <td class="small muted"><?= h($dp['description']) ?></td>
            <td class="mono"><?= (int)$dp['member_count'] ?></td>
            <td><?= status_tag($dp['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    app_close();
}

function app_directory(): void {
    require_login();
    $orgId = current_org_id();
    $q = trim($_GET['q'] ?? '');
    $deptId = (int)($_GET['dept'] ?? 0);

    $where = "u.org_id=?";
    $params = [$orgId];
    if ($deptId > 0) {
        $where .= " AND u.dept_id=?";
        $params[] = $deptId;
    }
    if ($q !== '') {
        $where .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.job_title LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }

    $st = db()->prepare("SELECT u.*, d.name AS dept_name FROM users u LEFT JOIN departments d ON d.id=u.dept_id WHERE $where ORDER BY u.name");
    $st->execute($params);
    $employees = $st->fetchAll();

    $stD = db()->prepare("SELECT id, name FROM departments WHERE org_id=? ORDER BY name");
    $stD->execute([$orgId]);
    $depts = $stD->fetchAll();

    app_open('Employee Directory', 'app/directory');
    ?>
    <div class="ph">
      <div>
        <h1>Employee Directory</h1>
        <p class="muted small"><?= count($employees) ?> team members in <?= h(current_org()['name']) ?>.</p>
      </div>
      <form method="GET" action="<?= url('app/directory') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search name, title, email" style="width:220px">
        <select name="dept" class="in" style="width:180px" onchange="this.form.submit()">
          <option value="0">All Departments</option>
          <?php foreach ($depts as $dp): ?>
          <option value="<?= (int)$dp['id'] ?>" <?= $deptId === (int)$dp['id'] ? 'selected' : '' ?>><?= h($dp['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-p btn-sm">Filter</button>
      </form>
    </div>

    <div class="grid g3">
      <?php foreach ($employees as $emp): ?>
      <div class="card pad" style="display:flex;flex-direction:column;justify-content:space-between;gap:12px">
        <div>
          <div style="display:flex;gap:12px;align-items:center;margin-bottom:10px">
            <div class="ws-avatar"><?= h(initials($emp['name'])) ?></div>
            <div>
              <div style="font-weight:700;font-size:0.95rem"><?= h($emp['name']) ?></div>
              <div class="small muted"><?= h($emp['job_title']) ?></div>
            </div>
          </div>
          <div class="small muted" style="margin-bottom:6px"><?= h($emp['dept_name'] ?: 'General') ?> · <?= h($emp['location'] ?: 'Remote') ?></div>
          <div class="small mono muted"><?= h($emp['email']) ?></div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:10px;border-top:1px solid var(--ws-border)">
          <span class="tag t-grey"><?= h(str_replace('_', ' ', ucfirst($emp['role']))) ?></span>
          <a href="<?= url('app/directory/profile?id=' . (int)$emp['id']) ?>" class="btn btn-o btn-sm">View Profile</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
<?php
    app_close();
}

function app_employee_profile(): void {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT u.*, o.name AS org_name, d.name AS dept_name FROM users u JOIN organizations o ON o.id=u.org_id LEFT JOIN departments d ON d.id=u.dept_id WHERE u.id=?");
    $st->execute([$id]);
    $emp = $st->fetch();
    if (!$emp) {
        require_login();
        page_404('Employee profile not found.');
        return;
    }

    authorize_tenant_object((int)$emp['org_id'], 'employee_profile', $id);

    $stTasks = db()->prepare("SELECT t.*, p.name AS project_name FROM tasks t JOIN projects p ON p.id=t.project_id WHERE t.assignee_id=? ORDER BY t.id DESC LIMIT 10");
    $stTasks->execute([$id]);
    $tasks = $stTasks->fetchAll();

    app_open($emp['name'] . ' — Employee Profile', 'app/directory');
    ?>
    <div style="margin-bottom:10px"><a href="<?= url('app/directory') ?>" class="small">← Back to Directory</a></div>
    <div class="card pad" style="margin-bottom:18px">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:14px;flex-wrap:wrap;margin-bottom:16px">
        <div style="display:flex;gap:14px;align-items:center">
          <div class="ws-avatar" style="width:48px;height:48px;font-size:0.95rem"><?= h(initials($emp['name'])) ?></div>
          <div>
            <h1 style="font-size:1.28rem"><?= h($emp['name']) ?></h1>
            <div class="small muted"><?= h($emp['job_title']) ?> · <?= h($emp['org_name']) ?></div>
          </div>
        </div>
        <?= status_tag($emp['status']) ?>
      </div>
      <div class="ws-kv-grid">
        <div><div class="ws-kv-label">Email</div><div class="ws-kv-val mono small"><?= h($emp['email']) ?></div></div>
        <div><div class="ws-kv-label">Department</div><div class="ws-kv-val"><?= h($emp['dept_name'] ?: 'General') ?></div></div>
        <div><div class="ws-kv-label">Phone</div><div class="ws-kv-val"><?= h($emp['phone'] ?: '—') ?></div></div>
        <div><div class="ws-kv-label">Location</div><div class="ws-kv-val"><?= h($emp['location'] ?: '—') ?></div></div>
      </div>
      <?php if ($emp['bio']): ?><p class="small muted" style="margin-top:12px;padding-top:12px;border-top:1px solid var(--ws-border)"><?= h($emp['bio']) ?></p><?php endif; ?>
    </div>

    <div class="card tbl-wrap">
      <div class="card-hdr"><h2>Assigned Tasks</h2><span class="small muted"><?= count($tasks) ?></span></div>
      <?php if (!$tasks): ?>
        <div class="empty">No tasks currently assigned.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Task</th><th>Project</th><th>Priority</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($tasks as $t): ?>
            <tr>
              <td style="font-weight:600"><?= h($t['title']) ?></td>
              <td class="small muted"><?= h($t['project_name']) ?></td>
              <td><?= status_tag($t['priority']) ?></td>
              <td><?= status_tag($t['status']) ?></td>
              <td style="text-align:right"><a href="<?= url('app/tasks/view?id=' . (int)$t['id']) ?>" class="btn btn-o btn-sm">Open</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
<?php
    app_close();
}

function app_projects(): void {
    $u = require_login();
    $orgId = current_org_id();
    $view  = ($_GET['view'] ?? 'board') === 'list' ? 'list' : 'board';
    $q     = trim($_GET['q'] ?? '');

    $where = "p.org_id=?";
    $params = [$orgId];
    if ($q !== '') {
        $where .= " AND (p.name LIKE ? OR p.project_key LIKE ? OR p.summary LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }

    $st = db()->prepare(
        "SELECT p.*, o.name AS owner_name, d.name AS dept_name,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id) AS n_tasks,
                (SELECT COUNT(*) FROM tasks t WHERE t.project_id=p.id AND t.status='done') AS n_done
         FROM projects p
         JOIN users o ON o.id=p.owner_id
         LEFT JOIN departments d ON d.id=p.dept_id
         WHERE $where
         ORDER BY p.id DESC"
    );
    $st->execute($params);
    $projects = $st->fetchAll();

    $stD = db()->prepare("SELECT id, name FROM departments WHERE org_id=? ORDER BY name");
    $stD->execute([$orgId]);
    $depts = $stD->fetchAll();

    app_open('Projects', 'app/projects');
    ?>
    <div class="ph">
      <div>
        <h1>Projects</h1>
        <p class="muted small">Manage organizational initiatives across Kanban stages and delivery timelines.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
        <form method="GET" action="<?= url('app/projects') ?>" style="display:flex;gap:6px">
          <input type="hidden" name="view" value="<?= h($view) ?>">
          <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search projects..." style="width:190px">
          <button class="btn btn-o btn-sm">Search</button>
        </form>
        <div class="ws-tabs">
          <a href="<?= url('app/projects?view=board') ?>" class="ws-tab <?= $view === 'board' ? 'on' : '' ?>">Board</a>
          <a href="<?= url('app/projects?view=list') ?>" class="ws-tab <?= $view === 'list' ? 'on' : '' ?>">Table</a>
        </div>
      </div>
    </div>

    <?php if ($view === 'board'): ?>
      <div class="ws-board" style="margin-bottom:22px">
        <?php foreach ([
            'planning'    => 'Planning',
            'in_progress' => 'In Progress',
            'review'      => 'Review',
            'completed'   => 'Completed',
        ] as $stKey => $stLabel):
          $colItems = array_values(array_filter($projects, fn($p) => $p['status'] === $stKey));
        ?>
        <div class="ws-col">
          <div class="ws-col-hdr">
            <span><?= h($stLabel) ?></span>
            <span class="tag t-grey"><?= count($colItems) ?></span>
          </div>
          <?php if (!$colItems): ?>
            <div class="small muted" style="padding:12px 4px;text-align:center">No projects</div>
          <?php else: foreach ($colItems as $pr): ?>
            <a href="<?= url('app/projects/view?id=' . (int)$pr['id']) ?>" class="ws-board-card">
              <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px">
                <span class="mono small muted"><?= h($pr['project_key']) ?></span>
                <?= status_tag($pr['priority']) ?>
              </div>
              <div style="font-weight:600;font-size:0.9rem;margin-bottom:4px"><?= h($pr['name']) ?></div>
              <div class="small muted" style="margin-bottom:8px"><?= h(mb_strimwidth($pr['summary'], 0, 72, '…')) ?></div>
              <div style="display:flex;justify-content:space-between;font-size:0.75rem;color:var(--ws-muted)">
                <span><?= h($pr['owner_name']) ?></span>
                <span><?= (int)$pr['n_done'] ?>/<?= (int)$pr['n_tasks'] ?> tasks</span>
              </div>
            </a>
          <?php endforeach; endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="card tbl-wrap" style="margin-bottom:22px">
        <table class="tbl">
          <thead><tr><th>Key</th><th>Project</th><th class="hide-sm">Department</th><th>Owner</th><th>Priority</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($projects as $pr): ?>
            <tr>
              <td class="mono small muted"><?= h($pr['project_key']) ?></td>
              <td><div style="font-weight:600"><?= h($pr['name']) ?></div><div class="small muted"><?= h(mb_strimwidth($pr['summary'], 0, 70, '…')) ?></div></td>
              <td class="hide-sm small muted"><?= h($pr['dept_name'] ?: '—') ?></td>
              <td class="small"><?= h($pr['owner_name']) ?></td>
              <td><?= status_tag($pr['priority']) ?></td>
              <td><?= status_tag($pr['status']) ?></td>
              <td style="text-align:right"><a href="<?= url('app/projects/view?id=' . (int)$pr['id']) ?>" class="btn btn-o btn-sm">Open</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <form class="card pad" method="POST" action="<?= url('app/projects') ?>">
      <?= csrf_field() ?>
      <h2 style="font-size:0.98rem;margin-bottom:12px">Create New Project</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Project Name</label><input class="in" name="name" required maxlength="160" placeholder="e.g. Zero-Trust Network Upgrade"></div>
        <div class="form-row">
          <label class="l">Department</label>
          <select class="in" name="dept_id">
            <option value="">General</option>
            <?php foreach ($depts as $dp): ?><option value="<?= (int)$dp['id'] ?>"><?= h($dp['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row"><label class="l">Priority</label><select class="in" name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="critical">Critical</option></select></div>
        <div class="form-row"><label class="l">Visibility</label><select class="in" name="visibility"><option value="org_wide">Org-Wide</option><option value="department">Department Only</option><option value="restricted">Restricted</option></select></div>
        <div class="form-row"><label class="l">Target Due Date</label><input class="in" type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
        <div class="form-row"><label class="l">Budget (USD)</label><input class="in" type="number" step="500" min="0" name="budget_usd" value="25000"></div>
      </div>
      <div class="form-row"><label class="l">Summary</label><input class="in" name="summary" required maxlength="500" placeholder="Project objectives and deliverables"></div>
      <button class="btn btn-p btn-sm">Create Project</button>
    </form>
<?php
    app_close();
}

function action_create_project(): void {
    $u = require_login();
    verify_csrf();
    $orgId = current_org_id();
    $name  = trim($_POST['name'] ?? '');
    $sum   = trim($_POST['summary'] ?? '');
    $dept  = (int)($_POST['dept_id'] ?? 0) ?: null;
    $prio  = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high', 'critical'], true) ? $_POST['priority'] : 'medium';
    $vis   = in_array($_POST['visibility'] ?? '', ['org_wide', 'department', 'restricted'], true) ? $_POST['visibility'] : 'org_wide';
    $due   = $_POST['due_date'] ?: null;
    $bud   = max(0, (float)($_POST['budget_usd'] ?? 0));

    if ($name === '' || $sum === '') {
        flash('error', 'Please enter project name and summary.');
        redirect('app/projects');
    }

    $key = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', current_org()['slug']), 0, 4)) . '-' . mt_rand(200, 999);
    db()->prepare("INSERT INTO projects(org_id,dept_id,owner_id,project_key,name,summary,status,priority,visibility,due_date,budget_usd) VALUES(?,?,?,?,?,?,'planning',?,?,?,?)")
        ->execute([$orgId, $dept, (int)$u['id'], $key, mb_substr($name, 0, 160), mb_substr($sum, 0, 500), $prio, $vis, $due, $bud]);
    $pid = (int)db()->lastInsertId();
    log_activity('PROJECT_CREATED', 'project', $pid, 'Created project ' . $name);
    flash('success', 'Project "' . $name . '" (' . $key . ') created.');
    redirect('app/projects/view?id=' . $pid);
}

function app_project_view(): void {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT p.*, o.name AS org_name, u.name AS owner_name, d.name AS dept_name FROM projects p JOIN organizations o ON o.id=p.org_id JOIN users u ON u.id=p.owner_id LEFT JOIN departments d ON d.id=p.dept_id WHERE p.id=?");
    $st->execute([$id]);
    $pr = $st->fetch();
    if (!$pr) {
        require_login();
        page_404('Project not found.');
        return;
    }

    authorize_tenant_object((int)$pr['org_id'], 'project', $id);

    $pdo = db();
    $stTasks = $pdo->prepare("SELECT t.*, u.name AS assignee_name FROM tasks t LEFT JOIN users u ON u.id=t.assignee_id WHERE t.project_id=? ORDER BY t.id DESC");
    $stTasks->execute([$id]);
    $tasks = $stTasks->fetchAll();

    $stDocs = $pdo->prepare("SELECT d.*, u.name AS author_name FROM documents d JOIN users u ON u.id=d.author_id WHERE d.project_id=? ORDER BY d.id DESC");
    $stDocs->execute([$id]);
    $docs = $stDocs->fetchAll();

    $stCom = $pdo->prepare("SELECT c.*, u.name AS author_name, u.job_title FROM project_comments c JOIN users u ON u.id=c.author_id WHERE c.project_id=? ORDER BY c.id DESC");
    $stCom->execute([$id]);
    $comments = $stCom->fetchAll();

    app_open($pr['name'], 'app/projects');
    ?>
    <div style="margin-bottom:10px"><a href="<?= url('app/projects') ?>" class="small">← Back to Projects</a></div>
    <div class="ph">
      <div>
        <div class="small mono muted"><?= h($pr['project_key']) ?> · <?= h($pr['org_name']) ?></div>
        <h1><?= h($pr['name']) ?></h1>
        <p class="muted small"><?= h($pr['summary']) ?></p>
      </div>
      <div style="display:flex;gap:8px">
        <?= status_tag($pr['priority']) ?>
        <?= status_tag($pr['status']) ?>
        <?= status_tag($pr['visibility']) ?>
      </div>
    </div>

    <div class="card pad" style="margin-bottom:18px">
      <div class="ws-kv-grid">
        <div><div class="ws-kv-label">Project Lead</div><div class="ws-kv-val"><?= h($pr['owner_name']) ?></div></div>
        <div><div class="ws-kv-label">Department</div><div class="ws-kv-val"><?= h($pr['dept_name'] ?: 'Cross-functional') ?></div></div>
        <div><div class="ws-kv-label">Target Date</div><div class="ws-kv-val"><?= $pr['due_date'] ? date('d M Y', strtotime($pr['due_date'])) : '—' ?></div></div>
        <div><div class="ws-kv-label">Allocated Budget</div><div class="ws-kv-val mono">$<?= number_format((float)$pr['budget_usd'], 2) ?></div></div>
      </div>
    </div>

    <div class="grid g2" style="align-items:start;margin-bottom:18px">
      <div class="card">
        <div class="card-hdr"><h2>Project Tasks</h2><span class="small muted"><?= count($tasks) ?></span></div>
        <?php if (!$tasks): ?>
          <div class="empty">No tasks linked to this project.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Task</th><th>Assignee</th><th>Status</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($tasks as $t): ?>
                <tr>
                  <td style="font-weight:600"><?= h($t['title']) ?></td>
                  <td class="small muted"><?= h($t['assignee_name'] ?: 'Unassigned') ?></td>
                  <td><?= status_tag($t['status']) ?></td>
                  <td style="text-align:right"><a href="<?= url('app/tasks/view?id=' . (int)$t['id']) ?>" class="btn btn-o btn-sm">Open</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>

      <div class="card">
        <div class="card-hdr"><h2>Linked Business Documents</h2><span class="small muted"><?= count($docs) ?></span></div>
        <?php if (!$docs): ?>
          <div class="empty">No documents attached to this project.</div>
        <?php else: ?>
          <div class="tbl-wrap">
            <table class="tbl">
              <thead><tr><th>Title</th><th>Classification</th><th></th></tr></thead>
              <tbody>
                <?php foreach ($docs as $d): ?>
                <tr>
                  <td><div style="font-weight:600"><?= h($d['title']) ?></div><div class="small muted"><?= h($d['author_name']) ?></div></td>
                  <td><?= status_tag($d['classification']) ?></td>
                  <td style="text-align:right"><a href="<?= url('app/documents/view?id=' . (int)$d['id']) ?>" class="btn btn-o btn-sm">Read</a></td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="card pad">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Team Discussion</h2>
      <form method="POST" action="<?= url('app/projects/comment') ?>" style="display:flex;gap:10px;margin-bottom:16px">
        <?= csrf_field() ?>
        <input type="hidden" name="project_id" value="<?= (int)$pr['id'] ?>">
        <input class="in" name="body" required maxlength="1000" placeholder="Post a project update or comment...">
        <button class="btn btn-p btn-sm">Post</button>
      </form>
      <?php if (!$comments): ?>
        <p class="small muted">No comments yet.</p>
      <?php else: foreach ($comments as $cm): ?>
        <div style="padding:10px 0;border-top:1px solid var(--ws-border)">
          <div style="display:flex;justify-content:space-between;font-size:0.82rem;margin-bottom:3px">
            <strong><?= h($cm['author_name']) ?> <span class="muted" style="font-weight:400">· <?= h($cm['job_title']) ?></span></strong>
            <span class="muted"><?= date('d M Y, H:i', strtotime($cm['created_at'])) ?></span>
          </div>
          <div class="small"><?= h($cm['body']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
<?php
    app_close();
}

function action_project_comment(): void {
    $pid = (int)($_POST['project_id'] ?? 0);
    $st = db()->prepare("SELECT org_id, name FROM projects WHERE id=?");
    $st->execute([$pid]);
    $pr = $st->fetch();
    if (!$pr) {
        require_login();
        redirect('app/projects');
    }
    $u = authorize_tenant_object((int)$pr['org_id'], 'project', $pid);
    verify_csrf();
    $body = trim($_POST['body'] ?? '');
    if ($body !== '') {
        db()->prepare("INSERT INTO project_comments(org_id,project_id,author_id,body) VALUES(?,?,?,?)")
            ->execute([(int)$pr['org_id'], $pid, (int)$u['id'], $body]);
        log_activity('COMMENT_POSTED', 'project', $pid, 'Commented on ' . $pr['name']);
        flash('success', 'Comment posted.');
    }
    redirect('app/projects/view?id=' . $pid);
}

function app_tasks(): void {
    $u = require_login();
    $orgId = current_org_id();
    $q = trim($_GET['q'] ?? '');
    $stFilter = $_GET['status'] ?? '';

    $where = "t.org_id=?";
    $params = [$orgId];
    if (in_array($stFilter, ['todo', 'in_progress', 'review', 'done'], true)) {
        $where .= " AND t.status=?";
        $params[] = $stFilter;
    }
    if ($q !== '') {
        $where .= " AND (t.title LIKE ? OR p.name LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like);
    }

    $st = db()->prepare(
        "SELECT t.*, p.name AS project_name, u.name AS assignee_name
         FROM tasks t
         JOIN projects p ON p.id=t.project_id
         LEFT JOIN users u ON u.id=t.assignee_id
         WHERE $where
         ORDER BY FIELD(t.status,'in_progress','todo','review','done'), t.id DESC"
    );
    $st->execute($params);
    $tasks = $st->fetchAll();

    $stP = db()->prepare("SELECT id, name FROM projects WHERE org_id=? ORDER BY name");
    $stP->execute([$orgId]);
    $projects = $stP->fetchAll();

    $stU = db()->prepare("SELECT id, name FROM users WHERE org_id=? AND status='active' ORDER BY name");
    $stU->execute([$orgId]);
    $members = $stU->fetchAll();

    app_open('Tasks', 'app/tasks');
    ?>
    <div class="ph">
      <div>
        <h1>Task Management</h1>
        <p class="muted small">Track departmental deliverables, priorities, and completion status.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="GET" action="<?= url('app/tasks') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
          <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search tasks..." style="width:190px">
          <select name="status" class="in" style="width:130px" onchange="this.form.submit()">
            <option value="">All Status</option>
            <option value="todo" <?= $stFilter === 'todo' ? 'selected' : '' ?>>To Do</option>
            <option value="in_progress" <?= $stFilter === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
            <option value="review" <?= $stFilter === 'review' ? 'selected' : '' ?>>Review</option>
            <option value="done" <?= $stFilter === 'done' ? 'selected' : '' ?>>Done</option>
          </select>
          <button class="btn btn-o btn-sm">Filter</button>
        </form>
      </div>
    </div>

    <div class="card tbl-wrap" style="margin-bottom:20px">
      <?php if (!$tasks): ?>
        <div class="empty">No tasks match your criteria.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Task</th><th>Project</th><th class="hide-sm">Assignee</th><th>Priority</th><th>Status</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($tasks as $t): ?>
            <tr>
              <td><a href="<?= url('app/tasks/view?id=' . (int)$t['id']) ?>" style="font-weight:600"><?= h($t['title']) ?></a><div class="small muted"><?= $t['due_date'] ? 'Due ' . date('d M', strtotime($t['due_date'])) : 'No due date' ?></div></td>
              <td class="small muted"><?= h($t['project_name']) ?></td>
              <td class="hide-sm small"><?= h($t['assignee_name'] ?: 'Unassigned') ?></td>
              <td><?= status_tag($t['priority']) ?></td>
              <td>
                <form method="POST" action="<?= url('app/tasks') ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="status">
                  <input type="hidden" name="task_id" value="<?= (int)$t['id'] ?>">
                  <select name="status" class="in" style="width:120px;padding:4px 7px;font-size:0.78rem" onchange="this.form.submit()">
                    <?php foreach (['todo' => 'To Do', 'in_progress' => 'In Progress', 'review' => 'Review', 'done' => 'Done'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $t['status'] === $k ? 'selected' : '' ?>><?= $v ?></option>
                    <?php endforeach; ?>
                  </select>
                </form>
              </td>
              <td style="text-align:right"><a href="<?= url('app/tasks/view?id=' . (int)$t['id']) ?>" class="btn btn-o btn-sm">View</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/tasks') ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="create">
      <h2 style="font-size:0.98rem;margin-bottom:12px">Create Task</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Task Title</label><input class="in" name="title" required maxlength="180"></div>
        <div class="form-row"><label class="l">Project</label><select class="in" name="project_id"><?php foreach ($projects as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= h($pr['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label class="l">Assignee</label><select class="in" name="assignee_id"><option value="">Unassigned</option><?php foreach ($members as $m): ?><option value="<?= (int)$m['id'] ?>"><?= h($m['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label class="l">Priority</label><select class="in" name="priority"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        <div class="form-row"><label class="l">Due Date</label><input class="in" type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>"></div>
      </div>
      <div class="form-row"><label class="l">Description</label><textarea class="in" name="description" rows="2" required></textarea></div>
      <button class="btn btn-p btn-sm">Add Task</button>
    </form>
<?php
    app_close();
}

function action_tasks(): void {
    $u = require_login();
    verify_csrf();
    $orgId = current_org_id();
    $act = $_POST['action'] ?? '';

    if ($act === 'create') {
        $pid   = (int)($_POST['project_id'] ?? 0);
        $aid   = (int)($_POST['assignee_id'] ?? 0) ?: null;
        $title = trim($_POST['title'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        $prio  = in_array($_POST['priority'] ?? '', ['low', 'medium', 'high', 'urgent'], true) ? $_POST['priority'] : 'medium';
        $due   = $_POST['due_date'] ?: null;
        if ($pid > 0 && $title !== '') {
            db()->prepare("INSERT INTO tasks(org_id,project_id,assignee_id,created_by,title,description,status,priority,due_date) VALUES(?,?,?,?,?,?,'todo',?,?)")
                ->execute([$orgId, $pid, $aid, (int)$u['id'], mb_substr($title, 0, 180), $desc, $prio, $due]);
            $tid = (int)db()->lastInsertId();
            log_activity('TASK_CREATED', 'task', $tid, 'Created task ' . $title);
            flash('success', 'Task created.');
        }
    } elseif ($act === 'status') {
        $tid = (int)($_POST['task_id'] ?? 0);
        $st  = in_array($_POST['status'] ?? '', ['todo', 'in_progress', 'review', 'done'], true) ? $_POST['status'] : '';
        if ($tid > 0 && $st !== '') {
            $row = db()->prepare("SELECT org_id, title FROM tasks WHERE id=?");
            $row->execute([$tid]);
            $t = $row->fetch();
            if ($t) {
                authorize_tenant_object((int)$t['org_id'], 'task', $tid);
                db()->prepare("UPDATE tasks SET status=? WHERE id=?")->execute([$st, $tid]);
                log_activity('TASK_UPDATED', 'task', $tid, 'Moved "' . $t['title'] . '" to ' . $st);
                flash('success', 'Task status updated.');
            }
        }
    }
    redirect('app/tasks');
}

function app_task_view(): void {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT t.*, o.name AS org_name, p.name AS project_name, u.name AS assignee_name, c.name AS creator_name FROM tasks t JOIN organizations o ON o.id=t.org_id JOIN projects p ON p.id=t.project_id LEFT JOIN users u ON u.id=t.assignee_id JOIN users c ON c.id=t.created_by WHERE t.id=?");
    $st->execute([$id]);
    $t = $st->fetch();
    if (!$t) {
        require_login();
        page_404('Task not found.');
        return;
    }

    authorize_tenant_object((int)$t['org_id'], 'task', $id);

    app_open($t['title'], 'app/tasks');
    ?>
    <div style="margin-bottom:10px"><a href="<?= url('app/tasks') ?>" class="small">← Back to Tasks</a></div>
    <div style="max-width:740px">
      <div class="card pad" style="padding:24px">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;margin-bottom:14px">
          <div>
            <div class="small mono muted"><?= h($t['org_name']) ?> · Task #<?= (int)$t['id'] ?></div>
            <h1 style="font-size:1.3rem;margin-top:4px"><?= h($t['title']) ?></h1>
          </div>
          <div style="display:flex;gap:6px"><?= status_tag($t['priority']) ?> <?= status_tag($t['status']) ?></div>
        </div>
        <div class="ws-kv-grid" style="padding:12px 0;border-top:1px solid var(--ws-border);border-bottom:1px solid var(--ws-border);margin-bottom:14px">
          <div><div class="ws-kv-label">Project</div><div class="ws-kv-val"><a href="<?= url('app/projects/view?id=' . (int)$t['project_id']) ?>"><?= h($t['project_name']) ?></a></div></div>
          <div><div class="ws-kv-label">Assignee</div><div class="ws-kv-val"><?= h($t['assignee_name'] ?: 'Unassigned') ?></div></div>
          <div><div class="ws-kv-label">Created By</div><div class="ws-kv-val"><?= h($t['creator_name']) ?></div></div>
          <div><div class="ws-kv-label">Due Date</div><div class="ws-kv-val"><?= $t['due_date'] ? date('d M Y', strtotime($t['due_date'])) : '—' ?></div></div>
        </div>
        <div class="small" style="line-height:1.7;color:var(--ws-ink-2)"><?= nl2br(h($t['description'])) ?></div>
      </div>
    </div>
<?php
    app_close();
}

function app_collaboration(): void {
    require_login();
    $orgId = current_org_id();
    $st = db()->prepare("SELECT c.*, p.name AS project_name, u.name AS author_name, u.job_title FROM project_comments c JOIN projects p ON p.id=c.project_id JOIN users u ON u.id=c.author_id WHERE c.org_id=? ORDER BY c.id DESC");
    $st->execute([$orgId]);
    $feed = $st->fetchAll();

    $stP = db()->prepare("SELECT id, name FROM projects WHERE org_id=? ORDER BY name");
    $stP->execute([$orgId]);
    $projects = $stP->fetchAll();

    app_open('Team Collaboration', 'app/collaboration');
    ?>
    <div class="ph">
      <div>
        <h1>Team Collaboration</h1>
        <p class="muted small">Cross-project team discussions, status updates, and engineering notes.</p>
      </div>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/projects/comment') ?>" style="margin-bottom:18px">
      <?= csrf_field() ?>
      <div class="grid g3" style="gap:12px;align-items:end">
        <div class="form-row" style="margin-bottom:0">
          <label class="l">Project Channel</label>
          <select class="in" name="project_id">
            <?php foreach ($projects as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= h($pr['name']) ?></option><?php endforeach; ?>
          </select>
        </div>
        <div class="form-row" style="margin-bottom:0;grid-column:span 2">
          <label class="l">Update Message</label>
          <div style="display:flex;gap:8px">
            <input class="in" name="body" required maxlength="1000" placeholder="Share an update with your team...">
            <button class="btn btn-p btn-sm">Post Update</button>
          </div>
        </div>
      </div>
    </form>

    <div class="card">
      <div class="card-hdr"><h2>Workspace Discussion Feed</h2><span class="small muted"><?= count($feed) ?> updates</span></div>
      <?php if (!$feed): ?>
        <div class="empty">No discussion messages yet.</div>
      <?php else: foreach ($feed as $i => $f): ?>
        <div style="padding:14px 18px;<?= $i > 0 ? 'border-top:1px solid var(--ws-border);' : '' ?>">
          <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px">
            <div><strong><?= h($f['author_name']) ?></strong> <span class="small muted">· <?= h($f['job_title']) ?> in <a href="<?= url('app/projects/view?id=' . (int)$f['project_id']) ?>"><?= h($f['project_name']) ?></a></span></div>
            <span class="small muted"><?= date('d M Y, H:i', strtotime($f['created_at'])) ?></span>
          </div>
          <div class="small" style="color:var(--ws-ink-2)"><?= h($f['body']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
<?php
    app_close();
}

function app_documents(): void {
    $u = require_login();
    $orgId = current_org_id();
    $cat = trim($_GET['cat'] ?? '');
    $q   = trim($_GET['q'] ?? '');

    $where = "d.org_id=?";
    $params = [$orgId];
    if (in_array($cat, ['Strategy', 'Engineering', 'Finance', 'Legal', 'HR'], true)) {
        $where .= " AND d.category=?";
        $params[] = $cat;
    }
    if ($q !== '') {
        $where .= " AND (d.title LIKE ? OR d.summary LIKE ?)";
        $like = '%' . $q . '%';
        array_push($params, $like, $like);
    }

    $st = db()->prepare("SELECT d.*, u.name AS author_name, p.name AS project_name FROM documents d JOIN users u ON u.id=d.author_id LEFT JOIN projects p ON p.id=d.project_id WHERE $where ORDER BY d.updated_at DESC, d.id DESC");
    $st->execute($params);
    $docs = $st->fetchAll();

    $stP = db()->prepare("SELECT id, name FROM projects WHERE org_id=? ORDER BY name");
    $stP->execute([$orgId]);
    $projects = $stP->fetchAll();

    app_open('Business Documents', 'app/documents');
    ?>
    <div class="ph">
      <div>
        <h1>Business Documents</h1>
        <p class="muted small">Internal specifications, financial memos, legal policies, and project briefs.</p>
      </div>
      <form method="GET" action="<?= url('app/documents') ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input class="in" name="q" value="<?= h($q) ?>" placeholder="Search documents..." style="width:190px">
        <select name="cat" class="in" style="width:140px" onchange="this.form.submit()">
          <option value="">All Categories</option>
          <?php foreach (['Strategy', 'Engineering', 'Finance', 'Legal', 'HR'] as $c): ?>
          <option value="<?= $c ?>" <?= $cat === $c ? 'selected' : '' ?>><?= $c ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-o btn-sm">Filter</button>
      </form>
    </div>

    <div class="card tbl-wrap" style="margin-bottom:20px">
      <?php if (!$docs): ?>
        <div class="empty">No documents match your filter.</div>
      <?php else: ?>
        <table class="tbl">
          <thead><tr><th>Title</th><th>Category</th><th class="hide-sm">Project</th><th>Classification</th><th class="hide-sm">Updated</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($docs as $d): ?>
            <tr>
              <td><div style="font-weight:600"><?= h($d['title']) ?></div><div class="small muted"><?= h($d['summary']) ?></div></td>
              <td><span class="tag t-grey"><?= h($d['category']) ?></span></td>
              <td class="hide-sm small muted"><?= h($d['project_name'] ?: 'General') ?></td>
              <td><?= status_tag($d['classification']) ?></td>
              <td class="hide-sm small muted"><?= date('d M Y', strtotime($d['updated_at'])) ?></td>
              <td style="text-align:right"><a href="<?= url('app/documents/view?id=' . (int)$d['id']) ?>" class="btn btn-o btn-sm">Open</a></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>

    <form class="card pad" method="POST" action="<?= url('app/documents') ?>">
      <?= csrf_field() ?>
      <h2 style="font-size:0.98rem;margin-bottom:12px">Publish Business Document</h2>
      <div class="grid g3" style="gap:12px">
        <div class="form-row"><label class="l">Document Title</label><input class="in" name="title" required maxlength="180"></div>
        <div class="form-row"><label class="l">Category</label><select class="in" name="category"><option>Engineering</option><option>Strategy</option><option>Finance</option><option>Legal</option><option>HR</option></select></div>
        <div class="form-row"><label class="l">Classification</label><select class="in" name="classification"><option>Internal</option><option>Confidential</option><option>Restricted</option></select></div>
      </div>
      <div class="grid g2" style="gap:12px">
        <div class="form-row"><label class="l">Summary</label><input class="in" name="summary" required maxlength="255"></div>
        <div class="form-row"><label class="l">Linked Project (Optional)</label><select class="in" name="project_id"><option value="">None</option><?php foreach ($projects as $pr): ?><option value="<?= (int)$pr['id'] ?>"><?= h($pr['name']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-row"><label class="l">Document Content</label><textarea class="in" name="content" rows="4" required></textarea></div>
      <button class="btn btn-p btn-sm">Publish Document</button>
    </form>
<?php
    app_close();
}

function action_create_document(): void {
    $u = require_login();
    verify_csrf();
    $orgId = current_org_id();
    $title = trim($_POST['title'] ?? '');
    $sum   = trim($_POST['summary'] ?? '');
    $body  = trim($_POST['content'] ?? '');
    $cat   = in_array($_POST['category'] ?? '', ['Strategy', 'Engineering', 'Finance', 'Legal', 'HR'], true) ? $_POST['category'] : 'Engineering';
    $cls   = in_array($_POST['classification'] ?? '', ['Internal', 'Confidential', 'Restricted'], true) ? $_POST['classification'] : 'Internal';
    $pid   = (int)($_POST['project_id'] ?? 0) ?: null;

    if ($title !== '' && $sum !== '' && $body !== '') {
        db()->prepare("INSERT INTO documents(org_id,project_id,author_id,category,classification,title,summary,content,updated_at) VALUES(?,?,?,?,?,?,?,?,NOW())")
            ->execute([$orgId, $pid, (int)$u['id'], $cat, $cls, mb_substr($title, 0, 180), mb_substr($sum, 0, 255), $body]);
        $did = (int)db()->lastInsertId();
        log_activity('DOC_PUBLISHED', 'document', $did, 'Published "' . $title . '"');
        flash('success', 'Document published.');
        redirect('app/documents/view?id=' . $did);
    }
    redirect('app/documents');
}

function app_document_view(): void {
    $id = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT d.*, o.name AS org_name, u.name AS author_name, p.name AS project_name FROM documents d JOIN organizations o ON o.id=d.org_id JOIN users u ON u.id=d.author_id LEFT JOIN projects p ON p.id=d.project_id WHERE d.id=?");
    $st->execute([$id]);
    $doc = $st->fetch();
    if (!$doc) {
        require_login();
        page_404('Document not found.');
        return;
    }

    authorize_tenant_object((int)$doc['org_id'], 'document', $id);

    app_open($doc['title'], 'app/documents');
    ?>
    <div style="margin-bottom:10px"><a href="<?= url('app/documents') ?>" class="small">← Back to Document Library</a></div>
    <div class="ph">
      <div>
        <div class="small mono muted"><?= h($doc['org_name']) ?> · Doc #<?= (int)$doc['id'] ?></div>
        <h1><?= h($doc['title']) ?></h1>
        <p class="muted small"><?= h($doc['category']) ?> · Author: <?= h($doc['author_name']) ?> · Updated <?= date('d M Y', strtotime($doc['updated_at'])) ?></p>
      </div>
      <div style="display:flex;gap:8px;align-items:center">
        <?= status_tag($doc['classification']) ?>
        <button type="button" class="btn btn-o btn-sm" onclick="window.print()"><?= icon('print', 14) ?> Print</button>
      </div>
    </div>
    <div class="card pad" style="padding:24px">
      <div class="small muted" style="margin-bottom:12px;padding-bottom:10px;border-bottom:1px solid var(--ws-border)"><?= h($doc['summary']) ?></div>
      <pre style="white-space:pre-wrap;font-family:var(--ws-sans);font-size:0.91rem;line-height:1.7;color:var(--ws-ink-2)"><?= h($doc['content']) ?></pre>
    </div>
<?php
    app_close();
}

function app_analytics(): void {
    require_login();
    $orgId = current_org_id();
    $pdo = db();

    $stProj = $pdo->prepare("SELECT status, COUNT(*) AS c FROM projects WHERE org_id=? GROUP BY status");
    $stProj->execute([$orgId]);
    $projCounts = $stProj->fetchAll(PDO::FETCH_KEY_PAIR);

    $stTask = $pdo->prepare("SELECT status, COUNT(*) AS c FROM tasks WHERE org_id=? GROUP BY status");
    $stTask->execute([$orgId]);
    $taskCounts = $stTask->fetchAll(PDO::FETCH_KEY_PAIR);

    $stBud = $pdo->prepare("SELECT name, budget_usd, status FROM projects WHERE org_id=? ORDER BY budget_usd DESC");
    $stBud->execute([$orgId]);
    $budgets = $stBud->fetchAll();

    $totalBudget = array_sum(array_map(fn($b) => (float)$b['budget_usd'], $budgets));

    app_open('Business Analytics', 'app/analytics');
    ?>
    <div class="ph">
      <div>
        <h1>Business Analytics</h1>
        <p class="muted small">Portfolio health, task throughput, and departmental budget allocation for <?= h(current_org()['name']) ?>.</p>
      </div>
    </div>

    <div class="ws-summary-strip">
      <div class="ws-summary-cell"><div class="k">Total Portfolio Budget</div><div class="v">$<?= number_format($totalBudget) ?></div><div class="sub">Allocated across projects</div></div>
      <div class="ws-summary-cell"><div class="k">Projects In Progress</div><div class="v"><?= (int)($projCounts['in_progress'] ?? 0) ?></div><div class="sub"><?= (int)($projCounts['completed'] ?? 0) ?> completed</div></div>
      <div class="ws-summary-cell"><div class="k">Tasks Completed</div><div class="v"><?= (int)($taskCounts['done'] ?? 0) ?></div><div class="sub"><?= (int)($taskCounts['in_progress'] ?? 0) ?> active</div></div>
      <div class="ws-summary-cell"><div class="k">Pending Review</div><div class="v"><?= (int)($taskCounts['review'] ?? 0) ?></div><div class="sub">Awaiting sign-off</div></div>
    </div>

    <div class="grid g2" style="align-items:start">
      <div class="card pad">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Task Distribution by Stage</h2>
        <?php
        $totalTasks = max(1, array_sum(array_map('intval', $taskCounts)));
        foreach (['todo' => 'To Do', 'in_progress' => 'In Progress', 'review' => 'In Review', 'done' => 'Completed'] as $k => $lbl):
          $c = (int)($taskCounts[$k] ?? 0);
          $pct = round(($c / $totalTasks) * 100);
        ?>
        <div style="margin-bottom:12px">
          <div style="display:flex;justify-content:space-between;font-size:0.84rem">
            <span><?= h($lbl) ?></span>
            <span class="mono muted"><?= $c ?> (<?= $pct ?>%)</span>
          </div>
          <div class="ws-bar"><div class="ws-bar-fill" style="width:<?= $pct ?>%"></div></div>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="card pad">
        <h2 style="font-size:0.98rem;margin-bottom:14px">Project Budget Allocation</h2>
        <?php
        $maxB = max(1.0, $budgets ? max(array_map(fn($b) => (float)$b['budget_usd'], $budgets)) : 1.0);
        foreach ($budgets as $b):
          $pct = round(((float)$b['budget_usd'] / $maxB) * 100);
        ?>
        <div style="margin-bottom:12px">
          <div style="display:flex;justify-content:space-between;font-size:0.84rem">
            <strong><?= h($b['name']) ?></strong>
            <span class="mono">$<?= number_format((float)$b['budget_usd']) ?></span>
          </div>
          <div class="ws-bar"><div class="ws-bar-fill" style="width:<?= $pct ?>%;background:#0EA5E9"></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
<?php
    app_close();
}

function app_activity(): void {
    require_login();
    $st = db()->prepare("SELECT a.*, u.name AS actor_name, u.job_title FROM activity_logs a JOIN users u ON u.id=a.user_id WHERE a.org_id=? ORDER BY a.id DESC LIMIT 80");
    $st->execute([current_org_id()]);
    $rows = $st->fetchAll();

    app_open('Activity History', 'app/activity');
    ?>
    <div class="ph">
      <div>
        <h1>Activity History</h1>
        <p class="muted small">Chronological record of project, task, and document updates in <?= h(current_org()['name']) ?>.</p>
      </div>
    </div>
    <div class="card tbl-wrap">
      <table class="tbl">
        <thead><tr><th>Timestamp</th><th>Member</th><th>Action</th><th>Summary</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $r): ?>
          <tr>
            <td class="mono small muted"><?= date('d M H:i', strtotime($r['created_at'])) ?></td>
            <td><div style="font-weight:600"><?= h($r['actor_name']) ?></div><div class="small muted"><?= h($r['job_title']) ?></div></td>
            <td class="mono small"><?= h($r['action']) ?></td>
            <td class="small"><?= h($r['summary']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
<?php
    app_close();
}

function app_notifications(): void {
    $u = require_login();
    $st = db()->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC, id DESC");
    $st->execute([(int)$u['id']]);
    $items = $st->fetchAll();

    app_open('Notifications', 'app/notifications');
    ?>
    <div class="ph">
      <div>
        <h1>Notifications</h1>
        <p class="muted small">Task assignments, project mentions, and workspace updates.</p>
      </div>
      <?php if ($items): ?>
      <form method="POST" action="<?= url('app/notifications') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button class="btn btn-o btn-sm">Mark all read</button>
      </form>
      <?php endif; ?>
    </div>
    <div class="card">
      <?php if (!$items): ?>
        <div class="empty">No notifications right now.</div>
      <?php else: foreach ($items as $i => $n): ?>
        <div style="padding:14px 18px;<?= $i > 0 ? 'border-top:1px solid var(--ws-border);' : '' ?><?= !$n['is_read'] ? 'background:#F5F7FF;' : '' ?>">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:3px">
            <span class="tag t-indigo"><?= h(ucfirst($n['category'])) ?></span>
            <strong><?= h($n['title']) ?></strong>
            <?php if (!$n['is_read']): ?><span class="tag t-blue">New</span><?php endif; ?>
          </div>
          <div class="small muted"><?= h($n['message']) ?></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
<?php
    app_close();
}

function action_notifications(): void {
    $u = require_login();
    verify_csrf();
    db()->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([(int)$u['id']]);
    flash('info', 'All notifications marked as read.');
    redirect('app/notifications');
}

/* ── WORKSPACE JSON APIs (Tenant Isolation Demonstration) ── */
function api_projects(): void {
    $u = require_login(true);
    $orgId = (int)($_GET['org_id'] ?? current_org_id());
    authorize_tenant_object($orgId, 'organization_projects', $orgId, true);

    $st = db()->prepare("SELECT id, org_id, project_key, name, summary, status, priority, visibility, due_date, budget_usd FROM projects WHERE org_id=? ORDER BY id DESC");
    $st->execute([$orgId]);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['org_id' => $orgId, 'projects' => $st->fetchAll()], JSON_PRETTY_PRINT);
}

function api_project(): void {
    $pid = (int)($_GET['id'] ?? 0);
    $st = db()->prepare("SELECT * FROM projects WHERE id=?");
    $st->execute([$pid]);
    $pr = $st->fetch();
    if (!$pr) {
        require_login(true);
        http_response_code(404);
        header('Content-Type: application/json; charset=UTF-8');
        exit(json_encode(['error' => 'Project not found']));
    }
    authorize_tenant_object((int)$pr['org_id'], 'project', $pid, true);

    $t = db()->prepare("SELECT id, title, status, priority, due_date FROM tasks WHERE project_id=?");
    $t->execute([$pid]);
    $pr['tasks'] = $t->fetchAll();

    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['project' => $pr], JSON_PRETTY_PRINT);
}

function api_documents(): void {
    require_login(true);
    $orgId = (int)($_GET['org_id'] ?? current_org_id());
    authorize_tenant_object($orgId, 'organization_documents', $orgId, true);

    $st = db()->prepare("SELECT id, org_id, category, classification, title, summary, updated_at FROM documents WHERE org_id=? ORDER BY id DESC");
    $st->execute([$orgId]);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode(['org_id' => $orgId, 'documents' => $st->fetchAll()], JSON_PRETTY_PRINT);
}
