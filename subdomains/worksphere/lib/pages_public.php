<?php
/* ══════════════ WORKSPHERE PUBLIC WEBSITE & AUTHENTICATION ══════════════ */

function page_home(): void {
    public_open('', '');
    ?>
<section class="ws-hero">
  <div class="container ws-hero-grid">
    <div>
      <div class="small mono" style="color:var(--ws-accent);font-weight:600;text-transform:uppercase;letter-spacing:0.06em;margin-bottom:8px">
        Enterprise Workspace Platform
      </div>
      <h1 style="font-size:2rem;font-weight:700;letter-spacing:-0.03em;margin-bottom:14px">
        Run projects, tasks, and internal knowledge in one structured company workspace.
      </h1>
      <p style="color:var(--ws-ink-2);font-size:0.97rem;max-width:550px;margin-bottom:24px;line-height:1.65">
        WorkSphere unifies Kanban project boards, departmental task workflows, business document libraries, and organization governance for modern distributed teams.
      </p>
      <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="<?= url('register') ?>" class="btn btn-p btn-lg">Create Organization Workspace</a>
        <a href="<?= url('login') ?>" class="btn btn-o btn-lg">Sign In</a>
      </div>
      <div style="display:flex;gap:20px;margin-top:22px;padding-top:16px;border-top:1px solid var(--ws-border);flex-wrap:wrap;font-size:0.81rem;color:var(--ws-muted)">
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('layers', 14) ?> Multi-department structure</span>
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('check-sq', 14) ?> Project boards &amp; task queues</span>
        <span style="display:inline-flex;align-items:center;gap:6px"><?= icon('shield', 14) ?> Role &amp; audit controls</span>
      </div>
    </div>

    <div class="card pad" style="padding:20px">
      <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:12px;border-bottom:1px solid var(--ws-border);margin-bottom:14px">
        <div>
          <div style="font-weight:700;font-size:0.95rem">Platform Engineering · Active Sprint</div>
          <div class="small muted">3 active projects · 14 tasks in progress</div>
        </div>
        <span class="tag t-green">On Track</span>
      </div>
      <div style="display:flex;flex-direction:column;gap:10px">
        <?php foreach ([
            ['Cloud Identity Migration', 'In Progress', 't-indigo', 68],
            ['Customer Portal v4 Refresh', 'Review', 't-blue', 88],
            ['Vendor SLA Standardization', 'Planning', 't-grey', 25],
        ] as [$name, $st, $cls, $pct]): ?>
        <div style="padding:10px 12px;border:1px solid var(--ws-border);border-radius:var(--ws-radius-sm)">
          <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.85rem">
            <strong><?= h($name) ?></strong>
            <span class="tag <?= $cls ?>"><?= h($st) ?></span>
          </div>
          <div class="ws-bar"><div class="ws-bar-fill" style="width:<?= $pct ?>%"></div></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="ph">
      <div>
        <h2 class="sec-title">Built for Cross-Functional Delivery</h2>
        <p class="muted small">Everything teams need to plan initiatives, document decisions, and govern access.</p>
      </div>
      <a href="<?= url('features') ?>" class="btn btn-o btn-sm">Explore all features <?= icon('arrow', 13) ?></a>
    </div>

    <div class="grid g3">
      <div class="card pad">
        <div style="color:var(--ws-accent);margin-bottom:10px"><?= icon('folder', 22) ?></div>
        <h3 style="font-size:1rem;margin-bottom:6px">Project Boards &amp; Tasks</h3>
        <p class="small muted">Switch effortlessly between Kanban project boards and structured task tables with priority, owner, and deadline tracking.</p>
      </div>
      <div class="card pad">
        <div style="color:var(--ws-accent);margin-bottom:10px"><?= icon('file', 22) ?></div>
        <h3 style="font-size:1rem;margin-bottom:6px">Business Document Library</h3>
        <p class="small muted">Maintain engineering specs, product roadmaps, financial memos, and legal policies organized by classification level.</p>
      </div>
      <div class="card pad">
        <div style="color:var(--ws-accent);margin-bottom:10px"><?= icon('building', 22) ?></div>
        <h3 style="font-size:1rem;margin-bottom:6px">Organization Governance</h3>
        <p class="small muted">Manage departments, employee roles, project visibility rules, and searchable workspace audit history in one admin console.</p>
      </div>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_features(): void {
    public_open('Features', 'features');
    ?>
<section class="ws-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--ws-accent);font-weight:600;margin-bottom:4px">PRODUCT CAPABILITIES</div>
    <h1>Platform Features</h1>
    <p class="muted" style="max-width:680px">Structured project execution, internal knowledge management, and organization-level administration.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="margin-bottom:24px">
      <?php foreach ([
          ['Project Management Boards', 'Organize company initiatives across Planning, In Progress, Review, and Completed stages with budget and ownership metadata.'],
          ['Departmental Task Queues', 'Assign tasks across engineering, product, operations, and advisory teams with priority tiers and due-date tracking.'],
          ['Team Collaboration Threads', 'Discuss deliverables directly inside project contexts so status updates and decisions stay attached to work.'],
          ['Classified Document Library', 'Publish strategy, engineering, finance, and legal documents with Internal, Confidential, and Restricted tags.'],
          ['Business Analytics', 'Monitor project completion rates, task velocity, and departmental workload distribution without external BI tools.'],
          ['Organization Administration', 'Configure departments, role assignments, employee lifecycle, project permissions, and activity audit logs.'],
      ] as [$title, $desc]): ?>
      <div class="card pad">
        <h2 style="font-size:1rem;margin-bottom:6px"><?= h($title) ?></h2>
        <p class="small muted" style="line-height:1.65"><?= h($desc) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_pricing(): void {
    public_open('Pricing', 'pricing');
    ?>
<section class="ws-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--ws-accent);font-weight:600;margin-bottom:4px">PLANS &amp; LICENSING</div>
    <h1>Simple Per-Seat Pricing</h1>
    <p class="muted">Transparent plans that scale from growing teams to multi-department enterprises.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g3">
      <?php foreach ([
          ['Starter',    '$12', 'per user / month', 'Essential project boards, tasks, and shared documents for small teams.', ['Up to 25 team members', 'Unlimited tasks & comments', 'Internal document library', 'Standard activity history'], false],
          ['Business',   '$24', 'per user / month', 'Cross-department workflows, business analytics, and granular project permissions.', ['Unlimited members & departments', 'Kanban boards & task tables', 'Document classification labels', 'Priority workspace support'], true],
          ['Enterprise', '$42', 'per user / month', 'Dedicated governance controls, organization audit logs, and custom policy rules.', ['Dedicated organization governance', 'Full security & audit logs', 'Project visibility controls', 'Custom workspace administration'], false],
      ] as [$name, $price, $unit, $desc, $items, $featured]): ?>
      <div class="card pad" style="display:flex;flex-direction:column;justify-content:space-between;<?= $featured ? 'border-color:var(--ws-accent)' : '' ?>">
        <div>
          <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">
            <h2 style="font-size:1.08rem;font-weight:700"><?= h($name) ?></h2>
            <?php if ($featured): ?><span class="tag t-indigo">Most Popular</span><?php endif; ?>
          </div>
          <div style="font-size:1.8rem;font-weight:700;margin-bottom:2px"><?= h($price) ?> <span class="small muted" style="font-weight:400"><?= h($unit) ?></span></div>
          <p class="small muted" style="margin:8px 0 16px"><?= h($desc) ?></p>
          <ul style="list-style:none;font-size:0.84rem;color:var(--ws-ink-2);line-height:1.9;margin-bottom:18px">
            <?php foreach ($items as $it): ?>
            <li style="display:flex;gap:8px;align-items:center"><span style="color:var(--ws-accent)"><?= icon('check', 14) ?></span> <?= h($it) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <a href="<?= url('register') ?>" class="btn <?= $featured ? 'btn-p' : 'btn-o' ?> btn-block">Get Started</a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_about(): void {
    public_open('About WorkSphere', 'about');
    ?>
<section class="ws-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--ws-accent);font-weight:600;margin-bottom:4px">OUR COMPANY</div>
    <h1>About WorkSphere</h1>
    <p class="muted" style="max-width:680px">Designing calm, structured operational software for organizations that value clarity and accountability.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2">
      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:10px">Built Around Organization Workspaces</h2>
        <p class="small muted" style="line-height:1.7">
          WorkSphere isolates every company's projects, tasks, employee directories, and internal business documents inside dedicated organization workspaces. Teams collaborate quickly across departments while leadership retains visibility into progress and budgets.
        </p>
      </div>
      <div class="card pad">
        <h2 style="font-size:1.05rem;margin-bottom:10px">Governance &amp; Operational Transparency</h2>
        <p class="small muted" style="line-height:1.7">
          Organization administrators configure departments, manage employee roles, review project permissions, and track workspace activity through structured audit logs.
        </p>
      </div>
    </div>
  </div>
</section>
<?php
    public_close();
}

function page_contact(): void {
    public_open('Contact Us', 'contact');
    ?>
<section class="ws-page-band">
  <div class="container">
    <div class="small mono" style="color:var(--ws-accent);font-weight:600;margin-bottom:4px">SALES &amp; SUPPORT</div>
    <h1>Contact Us</h1>
    <p class="muted">Reach our enterprise onboarding and customer success team.</p>
  </div>
</section>

<section class="sec">
  <div class="container">
    <div class="grid g2" style="align-items:start;gap:24px">
      <div class="card pad">
        <h2 style="font-size:1rem;margin-bottom:12px">WorkSphere Offices</h2>
        <div class="small muted" style="line-height:1.85">
          <div><strong>San Francisco HQ:</strong> 450 Mission Commons, San Francisco, CA 94105</div>
          <div><strong>Sales &amp; Onboarding:</strong> hello@worksphere.example</div>
          <div><strong>Phone:</strong> +1 (415) 555-0190 (Mon – Fri, 8:00 AM – 6:00 PM PT)</div>
        </div>
      </div>

      <form class="card pad" method="POST" action="<?= url('contact') ?>">
        <?= csrf_field() ?>
        <h2 style="font-size:1rem;margin-bottom:14px">Send a Message</h2>
        <div class="grid g2" style="gap:12px">
          <div class="form-row"><label class="l">Full Name</label><input class="in" name="name" required maxlength="120"></div>
          <div class="form-row"><label class="l">Company</label><input class="in" name="company" maxlength="120"></div>
        </div>
        <div class="form-row"><label class="l">Work Email</label><input class="in" type="email" name="email" required maxlength="190"></div>
        <div class="form-row"><label class="l">Message</label><textarea class="in" name="message" rows="4" required maxlength="2000"></textarea></div>
        <button class="btn btn-p">Submit Inquiry</button>
      </form>
    </div>
  </div>
</section>
<?php
    public_close();
}

function action_contact(): void {
    verify_csrf();
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $comp  = trim($_POST['company'] ?? '');
    $msg   = trim($_POST['message'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $msg === '') {
        flash('error', 'Please enter your name, a valid email, and your message.');
        redirect('contact');
    }
    db()->prepare("INSERT INTO contact_inquiries(name,email,company,message) VALUES(?,?,?,?)")
        ->execute([mb_substr($name, 0, 120), mb_substr($email, 0, 190), mb_substr($comp, 0, 120), mb_substr($msg, 0, 2000)]);
    flash('success', 'Thank you. Our team will respond within one business day.');
    redirect('contact');
}

/* ══════════════ AUTHENTICATION ══════════════ */
function auth_box_open(string $title, string $sub): void {
    public_open($title);
    ?>
<div class="container" style="max-width:440px;padding:46px 20px">
  <div class="card pad" style="padding:26px">
    <h1 style="font-size:1.3rem;font-weight:700;margin-bottom:4px"><?= h($title) ?></h1>
    <p class="muted small" style="margin-bottom:20px"><?= h($sub) ?></p>
<?php
}

function auth_box_close(): void {
    echo "  </div>\n</div>\n";
    public_close();
}

function page_login(): void {
    if (user()) redirect('app');
    auth_box_open('Sign in to WorkSphere', 'Enter your organization work email and password.');
    ?>
    <form method="POST" action="<?= url('login') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l" for="ws-email">Work Email</label><input id="ws-email" class="in" type="email" name="email" required autofocus autocomplete="username"></div>
      <div class="form-row"><label class="l" for="ws-pass">Password</label><input id="ws-pass" class="in" type="password" name="password" required autocomplete="current-password"></div>
      <div style="text-align:right;margin:-4px 0 16px" class="small"><a href="<?= url('forgot-password') ?>">Forgot password?</a></div>
      <button class="btn btn-p btn-block btn-lg">Sign in</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px">New organization? <a href="<?= url('register') ?>">Create a workspace</a></p>
<?php
    auth_box_close();
}

function action_login(): void {
    verify_csrf();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $st = db()->prepare("SELECT * FROM users WHERE email=?");
    $st->execute([$email]);
    $u = $st->fetch();

    if (!$u || ($u['status'] ?? 'active') !== 'active' || !password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        audit_log('LOGIN_FAILED', '/login', 'denied', 'Failed sign-in for ' . $email);
        flash('error', 'Incorrect email or password, or account inactive.');
        redirect('login');
    }

    session_regenerate_id(true);
    $_SESSION['ws_uid'] = (int)$u['id'];
    $_SESSION['ws_org_id'] = (int)$u['org_id'];
    audit_log('LOGIN_SUCCESS', '/login', 'allowed', 'Org #' . $u['org_id'] . ' · role ' . $u['role']);

    $next = $_SESSION['after_login'] ?? '';
    unset($_SESSION['after_login']);
    if (is_string($next) && preg_match('#^' . preg_quote(BASE, '#') . '/app(/[A-Za-z0-9/_-]*)?(\?[A-Za-z0-9=&_-]*)?$#', $next)) {
        header('Location: ' . $next);
        exit;
    }
    redirect('app');
}

function page_register(): void {
    if (user()) redirect('app');
    auth_box_open('Create Organization Workspace', 'Set up a new WorkSphere company workspace and administrator account.');
    ?>
    <form method="POST" action="<?= url('register') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l">Organization Name</label><input class="in" name="org_name" required maxlength="120" placeholder="e.g. Summit Systems"></div>
      <div class="form-row"><label class="l">Industry</label><input class="in" name="industry" maxlength="100" value="Software & Technology"></div>
      <div class="form-row"><label class="l">Your Full Name</label><input class="in" name="name" required maxlength="100"></div>
      <div class="form-row"><label class="l">Work Email</label><input class="in" type="email" name="email" required maxlength="190"></div>
      <div class="form-row"><label class="l">Password</label><input class="in" type="password" name="password" required minlength="8"></div>
      <div class="form-row"><label class="l">Confirm Password</label><input class="in" type="password" name="password2" required minlength="8"></div>
      <button class="btn btn-p btn-block btn-lg">Create Workspace</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px">Already have an account? <a href="<?= url('login') ?>">Sign in</a></p>
<?php
    auth_box_close();
}

function action_register(): void {
    verify_csrf();
    $orgName = trim($_POST['org_name'] ?? '');
    $ind     = trim($_POST['industry'] ?? 'Technology') ?: 'Technology';
    $name    = trim($_POST['name'] ?? '');
    $email   = strtolower(trim($_POST['email'] ?? ''));
    $pw      = $_POST['password'] ?? '';

    if ($orgName === '' || $name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8 || $pw !== ($_POST['password2'] ?? '')) {
        flash('error', 'Please complete all fields with a valid email and matching 8+ character password.');
        redirect('register');
    }

    $st = db()->prepare("SELECT 1 FROM users WHERE email=?");
    $st->execute([$email]);
    if ($st->fetchColumn()) {
        flash('error', 'An account with this email already exists.');
        redirect('register');
    }

    $pdo = db();
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($orgName)), '-') . '-' . mt_rand(10, 99);
    $pdo->prepare("INSERT INTO organizations(slug,name,industry,domain,plan,hq_location,description) VALUES(?,?,?,'workspace.example','Business','Remote','New enterprise workspace')")
        ->execute([$slug, mb_substr($orgName, 0, 120), mb_substr($ind, 0, 100)]);
    $orgId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO departments(org_id,name,lead_name,description) VALUES(?,'Operations',?,'Initial workspace operations department')")
        ->execute([$orgId, $name]);
    $deptId = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO users(org_id,dept_id,name,email,password_hash,role,job_title) VALUES(?,?,?,?,?,'org_admin','Workspace Administrator')")
        ->execute([$orgId, $deptId, $name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
    $uid = (int)$pdo->lastInsertId();

    $pdo->prepare("INSERT INTO org_memberships(user_id,org_id,role) VALUES(?,?,'org_admin')")->execute([$uid, $orgId]);

    session_regenerate_id(true);
    $_SESSION['ws_uid'] = $uid;
    $_SESSION['ws_org_id'] = $orgId;
    audit_log('ORG_CREATED', '/register', 'allowed', 'Created org ' . $orgName);
    flash('success', 'Workspace "' . $orgName . '" created.');
    redirect('app');
}

function page_forgot(): void {
    auth_box_open('Reset Password', 'Enter your work email to receive password recovery instructions.');
    ?>
    <form method="POST" action="<?= url('forgot-password') ?>">
      <?= csrf_field() ?>
      <div class="form-row"><label class="l">Work Email</label><input class="in" type="email" name="email" required></div>
      <button class="btn btn-p btn-block">Send reset link</button>
    </form>
    <p class="small muted" style="text-align:center;margin-top:16px"><a href="<?= url('login') ?>">Back to sign in</a></p>
<?php
    auth_box_close();
}

function action_forgot(): void {
    verify_csrf();
    flash('info', 'If an account matches that address, recovery instructions have been sent.');
    redirect('login');
}

function action_logout(): void {
    verify_csrf();
    audit_log('LOGOUT', '/logout', 'info', 'Session ended');
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}
