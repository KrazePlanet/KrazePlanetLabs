<?php
// Pixora — Visual Creative & Photography Community Platform
$_px_req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$_px_host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

// When served from a dedicated subdomain host (e.g. pixora.pwnedbox.localhost:8080),
// keep URLs clean at root (/) rather than /subdomains/pixora/...
if (str_starts_with($_px_host, 'pixora.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && str_starts_with($_px_req_path, '/subdomains/pixora')) {
    $_px_clean = substr($_px_req_path, strlen('/subdomains/pixora')) ?: '/';
    $_px_qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ' . $_px_clean . $_px_qs, true, 302);
    exit;
}

define('BASE', str_starts_with($_px_req_path, '/subdomains/pixora') ? '/subdomains/pixora' : '');

const AVATARS = [
    'assets/avatars/av-01.svg',
    'assets/avatars/av-02.svg',
    'assets/avatars/av-03.svg',
    'assets/avatars/av-04.svg',
    'assets/avatars/av-05.svg',
    'assets/avatars/av-06.svg',
    'assets/avatars/av-07.svg',
    'assets/avatars/av-08.svg',
    'assets/avatars/av-09.svg',
    'assets/avatars/av-10.svg',
    'assets/avatars/av-11.svg',
    'assets/avatars/av-12.svg',
];

const SHOT_CATALOG = [
    's01' => ['src' => 'assets/shots/s01.svg', 'label' => 'Olympic Dusk',        'meta' => 'Leica Q2 · 28mm f/1.7 · ISO 200'],
    's02' => ['src' => 'assets/shots/s02.svg', 'label' => 'East Courtyard',      'meta' => 'Hasselblad X2D · 55mm f/2.5 · ISO 64'],
    's03' => ['src' => 'assets/shots/s03.svg', 'label' => 'Pipeline Telemetry',  'meta' => 'Open Source · Media Router v2.4'],
    's04' => ['src' => 'assets/shots/s04.svg', 'label' => 'Tottori Dunes',       'meta' => 'Fujifilm GFX 50R · 63mm f/4 · ISO 100'],
    's05' => ['src' => 'assets/shots/s05.svg', 'label' => 'Darkroom Optics',     'meta' => 'Nikon FM2 · 50mm f/1.4 · Portra 400'],
    's06' => ['src' => 'assets/shots/s06.svg', 'label' => 'Cascade Ridge Fog',   'meta' => 'Sony A7R V · 85mm f/1.8 · ISO 400'],
    's07' => ['src' => 'assets/shots/s07.svg', 'label' => 'Stoneware Vessel',    'meta' => 'Canon EOS R5 · 50mm f/1.2 · Natural Light'],
    's08' => ['src' => 'assets/shots/s08.svg', 'label' => 'Bezier Timing Study', 'meta' => 'Motion & Type · 60fps Spec'],
    's09' => ['src' => 'assets/shots/s09.svg', 'label' => 'Conservatory Glass',  'meta' => 'Ricoh GR III · 28mm f/2.8 · ISO 160'],
    's10' => ['src' => 'assets/shots/s10.svg', 'label' => 'Print Annual 14',     'meta' => 'Editorial Print · Archival Study'],
];

// Retire any legacy session cookie from earlier revisions before starting the session.
if (isset($_COOKIE['PIXORASID'])) {
    foreach ([BASE, '/'] as $legacyPath) {
        setcookie('PIXORASID', '', ['expires' => time() - 3600, 'path' => $legacyPath]);
    }
}
session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_name('PXSESSID');
session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $host = '127.0.0.1';
    $user = 'root';
    $pass = '';
    $name = 'pixora_lab';
    $opt = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $opt);
        upgrade_legacy_seed($pdo);
    } catch (PDOException $e) {
        if ((int)$e->getCode() !== 1049) throw $e;
        $r = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, $opt);
        $r->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $opt);
        install_schema($pdo);
    }
    return $pdo;
}

function install_schema(PDO $pdo, bool $reset = false): void {
    if ($reset) {
        foreach (['likes', 'posts', 'users'] as $t) {
            $pdo->exec("DROP TABLE IF EXISTS $t");
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        username VARCHAR(50) NOT NULL UNIQUE,
        email VARCHAR(190) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        bio VARCHAR(255) DEFAULT '',
        avatar VARCHAR(255) DEFAULT 'assets/avatars/av-04.svg',
        avatar_changed_by INT NULL,
        followers INT DEFAULT 0,
        following INT DEFAULT 0,
        is_admin TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        content TEXT NOT NULL,
        image_emoji VARCHAR(8) DEFAULT 's01',
        likes INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(user_id) REFERENCES users(id)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        post_id INT NOT NULL,
        UNIQUE KEY uq_lp(user_id, post_id),
        FOREIGN KEY(user_id) REFERENCES users(id),
        FOREIGN KEY(post_id) REFERENCES posts(id)
    )");

    if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
        $seed_users = [
            [
                'Pixora Editorial',
                'pixora_official',
                'admin@pixora.app',
                'admin123',
                'Curating visual essays, analog photography, and independent design studios from around the world.',
                'assets/avatars/av-01.svg',
                18420,
                312,
                1,
            ],
            [
                'Alice Chen',
                'alice_dev',
                'alice@pixora.app',
                'alice123',
                'Creative technologist & 35mm photographer in Seattle. Building open-source imaging tools and shader studies.',
                'assets/avatars/av-02.svg',
                3218,
                412,
                0,
            ],
            [
                'Bob Mercer',
                'bob_visuals',
                'bob@pixora.app',
                'bob123',
                'Architectural photographer & art director. Brutalist concrete, morning fog, and quiet interiors.',
                'assets/avatars/av-03.svg',
                1894,
                289,
                0,
            ],
            [
                'Jordan Reed',
                'you',
                'student@pixora.lab',
                'student123',
                'Visual designer documenting daily light studies and typographic experiments.',
                'assets/avatars/av-04.svg',
                14,
                38,
                0,
            ],
        ];

        $ui = $pdo->prepare(
            "INSERT INTO users(name,username,email,password_hash,bio,avatar,followers,following,is_admin) VALUES(?,?,?,?,?,?,?,?,?)"
        );
        foreach ($seed_users as $u) {
            $ui->execute([
                $u[0], $u[1], $u[2],
                password_hash($u[3], PASSWORD_DEFAULT),
                $u[4], $u[5], $u[6], $u[7], $u[8],
            ]);
        }

        $ids = [];
        foreach (['admin@pixora.app', 'alice@pixora.app', 'bob@pixora.app', 'student@pixora.lab'] as $e) {
            $st = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $st->execute([$e]);
            $ids[] = (int)$st->fetchColumn();
        }
        [$admin, $alice, $bob, $student] = $ids;

        $seed_posts = [
            [$admin,   'Evening light settling over the Olympic Peninsula. Selected from this week\'s coastal study submissions.', 's01', 412],
            [$admin,   'Issue 14 of the Pixora Print Annual is now open for curation. Submit high-contrast architectural or editorial studies before Friday.', 's10', 287],
            [$alice,   'Shipped v2.4 of our lightweight PHP media router and color-profile pipeline today. Cleaner EXIF handling on upload and zero external dependencies.', 's03', 198],
            [$alice,   'Testing cubic-bezier timing curves for subtle gallery transitions. Less motion, tighter frame pacing.', 's08', 143],
            [$alice,   'Shot a test roll on the Nikon FM2 in misty morning light. Nothing beats a fully mechanical shutter feel.', 's05', 312],
            [$bob,     'Morning geometry in the east courtyard before the museum opened. Hard shadow lines lasted less than twenty minutes.', 's02', 267],
            [$bob,     'Warm afternoon wind across the dunes. Kept exposure one-third stop under to hold the ochre highlights.', 's04', 189],
            [$bob,     'Finished a lookbook series for a small Kyoto ceramics studio — unglazed stoneware against raw linen.', 's07', 124],
            [$bob,     'High-altitude fog rolling through the north pass at 06:15. Shot handheld at 1/250s.', 's06', 94],
            [$student, 'First light inside the botanical conservatory. Working on balancing greens without oversaturating.', 's09', 19],
        ];

        $pi = $pdo->prepare("INSERT INTO posts(user_id,content,image_emoji,likes) VALUES(?,?,?,?)");
        foreach ($seed_posts as $p) {
            $pi->execute($p);
        }
    }
}

/**
 * Silently upgrades legacy emoji-era seed records in an existing database
 * without overwriting user-uploaded avatars or newly registered accounts.
 */
function upgrade_legacy_seed(PDO $pdo): void {
    static $checked = false;
    if ($checked) return;
    $checked = true;

    try {
        $legacyPost = $pdo->query("SELECT COUNT(*) FROM posts WHERE content LIKE '%Welcome to Pixora! Update your profile picture%'")->fetchColumn();
        if ((int)$legacyPost === 0) return;

        $legacyUserUpdates = [
            ['admin@pixora.app',  'Pixora Editorial', 'Curating visual essays, analog photography, and independent design studios from around the world.', 'assets/avatars/av-01.svg', '🌟'],
            ['alice@pixora.app',  'Alice Chen',       'Creative technologist & 35mm photographer in Seattle. Building open-source imaging tools and shader studies.', 'assets/avatars/av-02.svg', '🐱'],
            ['bob@pixora.app',    'Bob Mercer',       'Architectural photographer & art director. Brutalist concrete, morning fog, and quiet interiors.', 'assets/avatars/av-03.svg', '🎭'],
            ['student@pixora.lab','Jordan Reed',      'Visual designer documenting daily light studies and typographic experiments.', 'assets/avatars/av-04.svg', '🦊'],
        ];
        $uu = $pdo->prepare("UPDATE users SET name=?, bio=?, avatar=? WHERE email=? AND avatar=?");
        foreach ($legacyUserUpdates as [$email, $name, $bio, $newAv, $oldAv]) {
            $uu->execute([$name, $bio, $newAv, $email, $oldAv]);
        }

        $pdo->exec("DELETE FROM likes");
        $pdo->exec("DELETE FROM posts");

        $ids = [];
        foreach (['admin@pixora.app', 'alice@pixora.app', 'bob@pixora.app', 'student@pixora.lab'] as $e) {
            $st = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $st->execute([$e]);
            $ids[] = (int)$st->fetchColumn();
        }
        if (count($ids) === 4 && !in_array(0, $ids, true)) {
            [$admin, $alice, $bob, $student] = $ids;
            $seed_posts = [
                [$admin,   'Evening light settling over the Olympic Peninsula. Selected from this week\'s coastal study submissions.', 's01', 412],
                [$admin,   'Issue 14 of the Pixora Print Annual is now open for curation. Submit high-contrast architectural or editorial studies before Friday.', 's10', 287],
                [$alice,   'Shipped v2.4 of our lightweight PHP media router and color-profile pipeline today. Cleaner EXIF handling on upload and zero external dependencies.', 's03', 198],
                [$alice,   'Testing cubic-bezier timing curves for subtle gallery transitions. Less motion, tighter frame pacing.', 's08', 143],
                [$alice,   'Shot a test roll on the Nikon FM2 in misty morning light. Nothing beats a fully mechanical shutter feel.', 's05', 312],
                [$bob,     'Morning geometry in the east courtyard before the museum opened. Hard shadow lines lasted less than twenty minutes.', 's02', 267],
                [$bob,     'Warm afternoon wind across the dunes. Kept exposure one-third stop under to hold the ochre highlights.', 's04', 189],
                [$bob,     'Finished a lookbook series for a small Kyoto ceramics studio — unglazed stoneware against raw linen.', 's07', 124],
                [$bob,     'High-altitude fog rolling through the north pass at 06:15. Shot handheld at 1/250s.', 's06', 94],
                [$student, 'First light inside the botanical conservatory. Working on balancing greens without oversaturating.', 's09', 19],
            ];
            $pi = $pdo->prepare("INSERT INTO posts(user_id,content,image_emoji,likes) VALUES(?,?,?,?)");
            foreach ($seed_posts as $p) {
                $pi->execute($p);
            }
        }
    } catch (Throwable) {
        // Ignore if schema differs
    }
}

/* ── HELPERS ──────────────────────────────────────────────── */
function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function url(string $p = ''): string {
    return BASE . '/' . ltrim($p, '/');
}

function avatar_html(?string $avatar, string $name = 'User'): string {
    $a = (string)$avatar;
    if (strncmp($a, 'uploads/', 8) === 0 || strncmp($a, 'assets/avatars/', 15) === 0) {
        return '<img src="' . h(url($a)) . '" alt="' . h($name) . '">';
    }
    if ($a !== '' && preg_match('/[\x{1F300}-\x{1FAFF}]/u', $a)) {
        return '<span style="font-size:1.35em;line-height:1">' . h($a) . '</span>';
    }
    $parts = preg_split('/\s+/', trim($name)) ?: ['U'];
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    return '<span>' . h($initials ?: 'U') . '</span>';
}

function post_media_meta(string $key): array {
    if (isset(SHOT_CATALOG[$key])) {
        return SHOT_CATALOG[$key];
    }
    $keys = array_keys(SHOT_CATALOG);
    $idx = abs(crc32($key)) % count($keys);
    return SHOT_CATALOG[$keys[$idx]];
}

/**
 * Validate and store an uploaded avatar image. Returns "uploads/<file>" or '' on failure.
 * Extension is derived from the verified image MIME/type, and PHP execution is disabled in uploads/.
 */
function save_avatar_upload(array $f): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return '';
    if (($f['size'] ?? 0) <= 0 || $f['size'] > 2 * 1024 * 1024) return '';
    $info = @getimagesize($f['tmp_name']);
    if ($info === false) return '';
    $map = [
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_GIF  => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    $ext = $map[$info[2] ?? 0] ?? null;
    if ($ext === null) return '';

    $dir = __DIR__ . '/../uploads';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents(
            $ht,
            "php_flag engine off\nRemoveHandler .php .phtml .php3 .php4 .php5 .php7 .phps\nRemoveType .php .phtml\nSetHandler none\nOptions -ExecCGI\n"
        );
    }

    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) return '';
    return 'uploads/' . $name;
}

function flash(string $t, string $m): void {
    $_SESSION['flash'][] = [$t, $m];
}

function redirect(string $p): never {
    header('Location: ' . url($p));
    exit;
}

function user(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $st = db()->prepare("SELECT * FROM users WHERE id=?");
        $st->execute([$_SESSION['uid']]);
        $u = $st->fetch() ?: null;
    }
    return $u;
}

function fresh_user(?int $id = null): ?array {
    $id = $id ?? ($_SESSION['uid'] ?? null);
    if (!$id) return null;
    $st = db()->prepare("SELECT * FROM users WHERE id=?");
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function require_login(): array {
    $u = user();
    if (!$u) {
        flash('info', 'Sign in to access your Pixora account and settings.');
        redirect('login');
    }
    return $u;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['_csrf'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

function user_liked_post_ids(?int $uid): array {
    if (!$uid) return [];
    $st = db()->prepare("SELECT post_id FROM likes WHERE user_id=?");
    $st->execute([$uid]);
    $out = [];
    foreach ($st->fetchAll() as $row) {
        $out[(int)$row['post_id']] = true;
    }
    return $out;
}

function is_following(int $target_uid): bool {
    return !empty($_SESSION['following_ids'][$target_uid]);
}

function time_ago(string $ts): string {
    $diff = time() - strtotime($ts);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . 'm ago';
    if ($diff < 86400) return floor($diff / 3600) . 'h ago';
    return date('M j, Y', strtotime($ts));
}

db();
