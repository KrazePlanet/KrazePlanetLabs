<?php
// ChatGram — Photo sharing community
$_px_req_path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$_px_host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));

// When served from a dedicated subdomain host (e.g. chatgram.pwnedbox.localhost:8080),
// keep URLs clean at root (/) rather than /subdomains/chatgram/...
if (str_starts_with($_px_host, 'chatgram.') && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && str_starts_with($_px_req_path, '/subdomains/chatgram')) {
    $_px_clean = substr($_px_req_path, strlen('/subdomains/chatgram')) ?: '/';
    $_px_qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
    header('Location: ' . $_px_clean . $_px_qs, true, 302);
    exit;
}

define('BASE', str_starts_with($_px_req_path, '/subdomains/chatgram') ? '/subdomains/chatgram' : '');

// Profile-photo presets offered in the avatar picker (real portrait photos).
const AVATARS = [
    'assets/faces/f01.jpg',
    'assets/faces/f02.jpg',
    'assets/faces/f03.jpg',
    'assets/faces/f04.jpg',
    'assets/faces/f05.jpg',
    'assets/faces/f06.jpg',
];
const DEFAULT_AVATAR = 'assets/faces/f06.jpg';

session_set_cookie_params(['path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_name('CGSESSID');
session_start();

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $host = '127.0.0.1';
    $user = 'root';
    $pass = '';
    $name = 'chatgram_lab';
    $opt = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $opt);
    } catch (PDOException $e) {
        if ((int)$e->getCode() !== 1049) throw $e;
        $r = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, $opt);
        $r->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
        $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, $opt);
    }
    install_schema($pdo);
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
        full_name VARCHAR(100) DEFAULT '',
        bio VARCHAR(255) DEFAULT '',
        website VARCHAR(120) DEFAULT '',
        location VARCHAR(100) DEFAULT '',
        avatar VARCHAR(255) DEFAULT 'assets/faces/f06.jpg',
        profile_picture VARCHAR(255) DEFAULT NULL,
        followers INT DEFAULT 0,
        following INT DEFAULT 0,
        is_admin TINYINT(1) DEFAULT 0,
        is_verified TINYINT(1) DEFAULT 0,
        role VARCHAR(20) DEFAULT 'user',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // `image` holds a real image path: a seeded photo under assets/photos/ or a
    // user upload under uploads/.
    $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        content TEXT NOT NULL,
        image VARCHAR(255) NOT NULL DEFAULT '',
        location VARCHAR(120) DEFAULT '',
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

    $pdo->exec("CREATE TABLE IF NOT EXISTS follows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        follower_id INT NOT NULL,
        following_id INT NOT NULL,
        UNIQUE KEY uq_ff(follower_id, following_id),
        FOREIGN KEY(follower_id) REFERENCES users(id),
        FOREIGN KEY(following_id) REFERENCES users(id)
    )");

    if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
        // name, username, email, password, bio, website, location, avatar, followers, following, is_admin, is_verified
        $seed_users = [
            ['ChatGram', 'chatgram', 'team@chatgram.app', 'Ch@tGr4m!Adm1n#2026',
             'The official ChatGram account. Sharing the best of the community every week. 📷',
             'chatgram.app', 'San Francisco, CA', 'assets/faces/f01.jpg', 182400, 48, 1, 1],
            ['Lena Frost', 'lena.frost', 'lena.frost@fastmail.com', 'Wint3rLight!22',
             'Landscape & travel photographer chasing light since 2015. PNW based. 🏔️',
             'lenafrost.photo', 'Seattle, WA', 'assets/faces/f02.jpg', 32180, 412, 0, 1],
            ['Marco Reyes', 'marco.reyes', 'marco.reyes@gmail.com', 'C@lleViv@99',
             'Street & 35mm film. Shot on a Nikon FM2. Mornings in CDMX.',
             '', 'Mexico City, MX', 'assets/faces/f03.jpg', 18940, 289, 0, 0],
            ['Aisha Khan', 'aisha.k', 'aisha.khan@outlook.com', 'K@rachiSun7',
             'Food stories & slow mornings. Recipes in highlights. ☕',
             'aishaeats.co', 'Karachi, PK', 'assets/faces/f04.jpg', 12420, 196, 0, 0],
            ['Daniel Ward', 'danwild', 'daniel.ward@proton.me', 'Tr@ilhead_04',
             'Weekend hikes, mostly mud and dogs. 🐕 Available light only.',
             '', 'Lake District, UK', 'assets/faces/f05.jpg', 7640, 338, 0, 0],
        ];

        $ui = $pdo->prepare(
            "INSERT INTO users(name,username,email,password_hash,bio,website,location,avatar,followers,following,is_admin,is_verified)
             VALUES(?,?,?,?,?,?,?,?,?,?,?,?)"
        );
        foreach ($seed_users as $u) {
            $ui->execute([
                $u[0], $u[1], $u[2],
                password_hash($u[3], PASSWORD_DEFAULT),
                $u[4], $u[5], $u[6], $u[7], $u[8], $u[9], $u[10], $u[11],
            ]);
        }

        // Mirror the REST-API field names (full_name / profile_picture / role)
        // onto the seed rows so the /api layer and the HTML UI share one dataset.
        $pdo->exec("UPDATE users SET full_name = name, profile_picture = avatar, role = IF(is_admin = 1, 'admin', 'user')");

        $ids = [];
        foreach (['team@chatgram.app', 'lena.frost@fastmail.com', 'marco.reyes@gmail.com', 'aisha.khan@outlook.com', 'daniel.ward@proton.me'] as $e) {
            $st = $pdo->prepare("SELECT id FROM users WHERE email=?");
            $st->execute([$e]);
            $ids[] = (int)$st->fetchColumn();
        }
        [$official, $lena, $marco, $aisha, $dan] = $ids;

        // user, image, caption, location, likes
        $seed_posts = [
            [$official, 'Featured shot of the week from the ChatGram community. Tag #chatgram for a chance to be featured ✨', 'assets/photos/p01.jpg', 'San Francisco, CA', 24120],
            [$lena,     'first light on the ridge — worth the 4am alarm 🏔️', 'assets/photos/p02.jpg', 'Mount Rainier, WA', 8760],
            [$lena,     'mirror morning. no wind, no people, just steam off the water.', 'assets/photos/p03.jpg', 'Diablo Lake, WA', 6543],
            [$marco,    'blue hour, last frame on the roll 🎞️', 'assets/photos/p04.jpg', 'Roma Norte, CDMX', 5320],
            [$marco,    'morning geometry before the crowds showed up.', 'assets/photos/p05.jpg', 'Mexico City, MX', 3988],
            [$aisha,    'slow sunday ☕ cardamom bun + a flat white', 'assets/photos/p06.jpg', 'Karachi, PK', 7102],
            [$aisha,    'kitchen light doing all the work today.', 'assets/photos/p07.jpg', 'Karachi, PK', 4760],
            [$dan,      'he found every puddle on the fell today 🐾', 'assets/photos/p08.jpg', 'Lake District, UK', 3654],
            [$dan,      'fog rolling through the pass at 6am. handheld.', 'assets/photos/p09.jpg', 'Scafell Pike, UK', 2432],
            [$official, 'Community spotlight: submissions for the autumn gallery are open through Friday.', 'assets/photos/p10.jpg', 'Online', 19870],
        ];

        $pi = $pdo->prepare("INSERT INTO posts(user_id,content,image,location,likes) VALUES(?,?,?,?,?)");
        foreach ($seed_posts as $p) {
            $pi->execute($p);
        }

        // Seeded likes so counts aren't flat.
        $like_pairs = [[$marco, 1], [$aisha, 1], [$dan, 1], [$lena, 4], [$aisha, 4], [$marco, 6], [$dan, 2], [$lena, 8], [$official, 9]];
        $li = $pdo->prepare("INSERT IGNORE INTO likes(user_id,post_id) VALUES(?,?)");
        foreach ($like_pairs as [$uid, $pid]) {
            if ($uid > 0) $li->execute([$uid, $pid]);
        }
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
    if (strncmp($a, 'uploads/', 8) === 0 || strncmp($a, 'assets/', 7) === 0) {
        return '<img src="' . h(url($a)) . '" alt="' . h($name) . '">';
    }
    $parts = preg_split('/\s+/', trim($name)) ?: ['U'];
    $initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : ''));
    return '<span>' . h($initials ?: 'U') . '</span>';
}

// Resolve a post's image reference to a servable URL path.
function post_image_url(string $image): string {
    $image = trim($image);
    if ($image === '') return url('assets/photos/p01.jpg');
    if (strncmp($image, 'uploads/', 8) === 0 || strncmp($image, 'assets/', 7) === 0) return url($image);
    return url('assets/photos/p01.jpg');
}

/**
 * Validate and store an uploaded image. Returns "uploads/<file>" or '' on failure.
 * Extension is derived from the verified image type; PHP execution is disabled in uploads/.
 */
function save_upload(array $f, int $maxBytes): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return '';
    if (($f['size'] ?? 0) <= 0 || $f['size'] > $maxBytes) return '';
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

function save_avatar_upload(array $f): string { return save_upload($f, 2 * 1024 * 1024); }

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
        flash('info', 'Sign in to access your ChatGram account and settings.');
        redirect('login');
    }
    return $u;
}

function require_admin(): array {
    $u = require_login();
    if (empty($u['is_admin'])) {
        http_response_code(403);
        page_open('Access denied');
        echo '<div class="px-wrap-narrow" style="text-align:center;padding:84px 20px">'
           . '<div class="mono" style="font-size:0.82rem;color:var(--px-accent);font-weight:600;margin-bottom:8px">403 · FORBIDDEN</div>'
           . '<h1 style="font-size:1.6rem;font-weight:800;margin-bottom:10px">Moderation access required</h1>'
           . '<p style="color:var(--px-ink-muted);margin-bottom:22px;font-size:0.9rem">This console is limited to ChatGram staff.</p>'
           . '<a href="' . url() . '" class="btn btn-primary">Return to feed</a></div>';
        page_close();
        exit;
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
    if ($diff < 3600) return floor($diff / 60) . 'm';
    if ($diff < 86400) return floor($diff / 3600) . 'h';
    if ($diff < 604800) return floor($diff / 86400) . 'd';
    return date('M j', strtotime($ts));
}

db();
