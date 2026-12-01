<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function devwiki_init_state() {
    if (isset($_SESSION['devwiki']) && is_array($_SESSION['devwiki']) && ($_SESSION['devwiki']['schema_v'] ?? 0) === 5) {
        return;
    }

    $site = [
        'title' => 'DevWiki',
        'org' => 'Redwood Software',
        'domain' => 'wiki.redwood.internal',
        'git_remote' => 'git@git.redwood.internal:eng/wiki.git',
        'default_space' => 'Onboarding',
        'notice_banner' => '',
        'footer_note' => 'Redwood Engineering · wiki.redwood.internal'
    ];

    $pages = [
        'home' => [
            'slug' => 'home',
            'title' => 'Engineering Wiki',
            'space' => 'Onboarding',
            'author' => 'Rachel Kim',
            'author_email' => 'rkim@redwood.internal',
            'updated_at' => 'Nov 28, 2026',
            'revision' => 'r14',
            'tags' => ['index', 'onboarding'],
            'content' => '<p>Internal notes and docs for Redwood engineering.</p>

<h2>Start Here</h2>
<ul>
    <li><a href="article.php?slug=local-dev-setup">Local Dev Setup</a> &mdash; Docker, Postgres, and running tests</li>
    <li><a href="article.php?slug=git-workflow">Git &amp; PR Workflow</a> &mdash; Branching and review rules</li>
    <li><a href="article.php?slug=prod-deployments">Production Deployments</a> &mdash; ArgoCD sync and rollbacks</li>
    <li><a href="article.php?slug=db-migrations">Database Migrations</a> &mdash; Alembic guidelines</li>
    <li><a href="article.php?slug=on-call-handover">On-Call Handover</a> &mdash; Escalation contacts</li>
    <li><a href="article.php?slug=service-auth">Service Auth</a> &mdash; Internal tokens and local dev</li>
</ul>

<h2>Channels</h2>
<ul>
    <li><code>#eng-help</code> &mdash; Setup and CI questions</li>
    <li><code>#ops-deploys</code> &mdash; Release notices</li>
    <li><code>#incidents</code> &mdash; Active incidents</li>
</ul>',
            'comments' => [
                ['author' => 'Tom Henderson', 'time' => 'Nov 26, 2026', 'body' => 'Linked the updated Alembic migration guide.']
            ]
        ],
        'local-dev-setup' => [
            'slug' => 'local-dev-setup',
            'title' => 'Local Dev Setup',
            'space' => 'Onboarding',
            'author' => 'Rachel Kim',
            'author_email' => 'rkim@redwood.internal',
            'updated_at' => 'Nov 27, 2026',
            'revision' => 'r22',
            'tags' => ['docker', 'postgres'],
            'content' => '<h2>Requirements</h2>
<ul>
    <li>Docker Desktop 4.30+ (enable VirtioFS on macOS) or OrbStack</li>
    <li>Python 3.12+ with <code>uv</code></li>
    <li>Node.js 20 LTS</li>
</ul>

<h2>Bootstrap</h2>
<pre><code>git clone git@git.redwood.internal:eng/core-platform.git
cd core-platform
cp .env.example .env.local
docker compose up -d postgres redis mailhog</code></pre>

<h2>Run API &amp; Tests</h2>
<pre><code>uv sync --dev
uv run alembic upgrade head
uv run python scripts/seed_dev_db.py
uv run uvicorn app.main:app --reload --port 8000</code></pre>

<p>Local dev login: <code>dev@redwood.internal</code> / <code>redwood-dev</code>.</p>',
            'comments' => [
                ['author' => 'Nadia Patel', 'time' => 'Nov 25, 2026', 'body' => 'Tested on OrbStack v1.7 (M3 Pro), no issues.']
            ]
        ],
        'git-workflow' => [
            'slug' => 'git-workflow',
            'title' => 'Git & PR Workflow',
            'space' => 'Onboarding',
            'author' => 'Tom Henderson',
            'author_email' => 'thenderson@redwood.internal',
            'updated_at' => 'Nov 21, 2026',
            'revision' => 'r9',
            'tags' => ['git', 'ci'],
            'content' => '<ul>
    <li>Branch off <code>main</code> (e.g. <code>rk/fix-webhook-retry</code>).</li>
    <li>Require 1 CODEOWNERS approval + green CI (<code>lint</code>, <code>pytest</code>).</li>
    <li>Squash and merge when ready.</li>
</ul>

<pre><code>git checkout -b eng-1420-webhook-retry</code></pre>',
            'comments' => []
        ],
        'prod-deployments' => [
            'slug' => 'prod-deployments',
            'title' => 'Production Deployments',
            'space' => 'Infrastructure',
            'author' => 'David Miller',
            'author_email' => 'dmiller@redwood.internal',
            'updated_at' => 'Nov 29, 2026',
            'revision' => 'r19',
            'tags' => ['deploy', 'argocd', 'k8s'],
            'content' => '<p>Merges to <code>main</code> auto-deploy to staging. Production is synced manually via ArgoCD.</p>

<h2>Deploy</h2>
<pre><code>argocd app get core-api-prod
argocd app sync core-api-prod --revision main</code></pre>

<h2>Rollback</h2>
<pre><code>kubectl -n prod rollout undo deployment/core-api
kubectl -n prod rollout status deployment/core-api</code></pre>',
            'comments' => []
        ],
        'db-migrations' => [
            'slug' => 'db-migrations',
            'title' => 'Database Migrations',
            'space' => 'Infrastructure',
            'author' => 'Nadia Patel',
            'author_email' => 'npatel@redwood.internal',
            'updated_at' => 'Nov 24, 2026',
            'revision' => 'r11',
            'tags' => ['postgres', 'alembic'],
            'content' => '<ul>
    <li>Always set <code>SET lock_timeout = \'2s\';</code> in DDL scripts.</li>
    <li>Create indexes with <code>postgresql_concurrently=True</code>.</li>
    <li>Drop columns in a second release after code stops referencing them.</li>
</ul>

<pre><code>uv run alembic revision --autogenerate -m "add_webhook_timeout"</code></pre>',
            'comments' => []
        ],
        'on-call-handover' => [
            'slug' => 'on-call-handover',
            'title' => 'On-Call Handover',
            'space' => 'Infrastructure',
            'author' => 'David Miller',
            'author_email' => 'dmiller@redwood.internal',
            'updated_at' => 'Nov 25, 2026',
            'revision' => 'r7',
            'tags' => ['on-call', 'pagerduty'],
            'content' => '<p>Rotations switch Tuesdays at 10:00 EST in PagerDuty.</p>

<table>
    <thead>
        <tr>
            <th>Area</th>
            <th>Channel</th>
            <th>Contact</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>API</td>
            <td><code>#incidents</code></td>
            <td>Rachel Kim</td>
        </tr>
        <tr>
            <td>Infra / K8s</td>
            <td><code>#ops-infra</code></td>
            <td>David Miller</td>
        </tr>
        <tr>
            <td>Database</td>
            <td><code>#db-reviews</code></td>
            <td>Nadia Patel</td>
        </tr>
    </tbody>
</table>',
            'comments' => []
        ],
        'service-auth' => [
            'slug' => 'service-auth',
            'title' => 'Service Auth',
            'space' => 'Architecture',
            'author' => 'Chris Okafor',
            'author_email' => 'cokafor@redwood.internal',
            'updated_at' => 'Nov 19, 2026',
            'revision' => 'r8',
            'tags' => ['auth', 'hmac'],
            'content' => '<p>Service-to-service calls use mTLS in production and HMAC headers locally.</p>

<pre><code>curl -H "X-Redwood-Service: billing-worker" \
     -H "X-Redwood-Signature: t=1732920000,v1=..." \
     http://localhost:8000/internal/v1/health</code></pre>

<pre><code>vault read -field=token secret/staging/internal-api</code></pre>',
            'comments' => []
        ]
    ];

    $revisions = [
        ['slug' => 'prod-deployments', 'title' => 'Production Deployments', 'rev' => 'r19', 'author' => 'David Miller', 'summary' => 'Updated rollback command', 'time' => 'Nov 29, 2026'],
        ['slug' => 'home', 'title' => 'Engineering Wiki', 'rev' => 'r14', 'author' => 'Rachel Kim', 'summary' => 'Cleaned up home links', 'time' => 'Nov 28, 2026'],
        ['slug' => 'local-dev-setup', 'title' => 'Local Dev Setup', 'rev' => 'r22', 'author' => 'Rachel Kim', 'summary' => 'Updated seed credentials', 'time' => 'Nov 27, 2026'],
        ['slug' => 'on-call-handover', 'title' => 'On-Call Handover', 'rev' => 'r7', 'author' => 'David Miller', 'summary' => 'Updated contacts table', 'time' => 'Nov 25, 2026'],
        ['slug' => 'db-migrations', 'title' => 'Database Migrations', 'rev' => 'r11', 'author' => 'Nadia Patel', 'summary' => 'Added lock_timeout note', 'time' => 'Nov 24, 2026']
    ];

    $_SESSION['devwiki'] = [
        'schema_v' => 5,
        'site' => $site,
        'pages' => $pages,
        'revisions' => $revisions
    ];
}

devwiki_init_state();

function runTornadoEvaluator($template_str, $context = null) {
    if ($template_str === '' || $template_str === null) {
        return '';
    }

    $script = dirname(__DIR__) . '/evaluator.py';
    if ($context !== null) {
        $payload = json_encode(['template' => $template_str, 'context' => $context]);
    } else {
        $payload = $template_str;
    }
    $b64 = base64_encode($payload);

    $interpreters = ['python3', 'python', 'py'];
    $output = '';

    foreach ($interpreters as $bin) {
        $cmd = sprintf('%s %s %s 2>&1', $bin, escapeshellarg($script), escapeshellarg($b64));
        $res = shell_exec($cmd);
        if ($res !== null &&
            strpos($res, 'not found') === false &&
            strpos($res, 'is not recognized') === false &&
            strpos($res, 'Python was not found') === false &&
            strpos($res, 'The system cannot find the file') === false) {
            $output = $res;
            break;
        }
    }
    return $output;
}

function devwiki_build_context($page_or_slug) {
    $site = $_SESSION['devwiki']['site'];
    $page = null;

    if (is_array($page_or_slug)) {
        $page = $page_or_slug;
    } elseif (isset($_SESSION['devwiki']['pages'][$page_or_slug])) {
        $page = $_SESSION['devwiki']['pages'][$page_or_slug];
    }

    if (!$page) {
        return null;
    }

    return [
        'page' => [
            'slug' => $page['slug'] ?? 'page',
            'title' => $page['title'] ?? 'Untitled',
            'space' => $page['space'] ?? 'Onboarding',
            'author' => $page['author'] ?? 'David Miller',
            'updated' => $page['updated_at'] ?? 'Nov 28, 2026',
            'revision' => $page['revision'] ?? 'r1'
        ],
        'wiki' => [
            'name' => $site['title'],
            'org' => $site['org'],
            'space' => $page['space'] ?? 'Onboarding',
            'title' => $page['title'] ?? 'Untitled',
            'version' => $page['revision'] ?? 'r1',
            'last_updated' => $page['updated_at'] ?? 'Nov 28, 2026'
        ],
        'author' => [
            'name' => $page['author'] ?? 'David Miller',
            'email' => $page['author_email'] ?? 'dmiller@redwood.internal',
            'role' => 'Software Engineer',
            'team' => 'Platform Engineering'
        ],
        'site' => [
            'name' => $site['org'],
            'domain' => $site['domain'],
            'env' => 'internal-prod',
            'branch' => 'main'
        ]
    ];
}
