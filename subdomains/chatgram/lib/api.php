<?php
/* ChatGram REST API (JSON + JWT Bearer).
 *
 * Intentionally vulnerable: PUT /api/profile mass-assigns ANY field from the
 * JSON body onto the user row, so a client can add "role":"admin" and escalate.
 */

const API_JWT_SECRET = 'chatgram_sup3r_s3cret_jwt_key_2026';

/* ── response / input helpers ─────────────────────────────── */
function api_headers(): void {
    header('X-Powered-By: Express');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: *');
    header('Access-Control-Allow-Headers: *');
    header('Content-Type: application/json; charset=utf-8');
}

function api_json($data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function api_body(): array {
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/* ── JWT (HS256) ──────────────────────────────────────────── */
function b64url(string $d): string { return rtrim(strtr(base64_encode($d), '+/', '-_'), '='); }
function b64url_dec(string $d): string { return base64_decode(strtr($d, '-_', '+/')) ?: ''; }

function jwt_encode(array $payload): string {
    $h = b64url(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $p = b64url(json_encode($payload));
    $s = b64url(hash_hmac('sha256', "$h.$p", API_JWT_SECRET, true));
    return "$h.$p.$s";
}

function jwt_decode(string $token): ?array {
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;
    [$h, $p, $s] = $parts;
    $calc = b64url(hash_hmac('sha256', "$h.$p", API_JWT_SECRET, true));
    if (!hash_equals($calc, $s)) return null;
    $payload = json_decode(b64url_dec($p), true);
    return is_array($payload) ? $payload : null;
}

function api_bearer(): ?string {
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$h && function_exists('getallheaders')) {
        foreach (getallheaders() as $k => $v) {
            if (strcasecmp($k, 'Authorization') === 0) { $h = $v; break; }
        }
    }
    if (preg_match('/Bearer\s+(\S+)/i', (string)$h, $m)) return $m[1];
    return null;
}

/** Resolve the caller from the Bearer token. Role is read from the DB (NOT the
 *  token) — that is what lets a mass-assigned role=admin take effect. */
function api_auth(): array {
    $tok = api_bearer();
    if (!$tok) api_json(['message' => 'No token provided'], 401);
    $claims = jwt_decode($tok);
    if (!$claims || empty($claims['id'])) api_json(['message' => 'Invalid or expired token'], 401);
    $st = db()->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([(int)$claims['id']]);
    $u = $st->fetch();
    if (!$u) api_json(['message' => 'User not found'], 401);
    return $u;
}

/* ── serializers ──────────────────────────────────────────── */
/** Public view of a user. Email is PII and is NEVER included here — it is only
 *  returned to the caller for their OWN record ($self = true), and leaked wholesale
 *  by the admin-only /api/admin/users endpoint (the mass-assignment payoff). */
function api_user_public(array $u, bool $self = false): array {
    $full = ($u['full_name'] ?? '') !== '' ? $u['full_name'] : ($u['name'] ?? '');
    $pic  = !empty($u['profile_picture']) ? $u['profile_picture'] : ($u['avatar'] ?? null);
    $out = [
        'id'              => (int)$u['id'],
        'username'        => $u['username'],
        'full_name'       => $full,
        'bio'             => $u['bio'] ?? '',
        'website'         => $u['website'] ?? '',
        'location'        => $u['location'] ?? '',
        'profile_picture' => $pic,
        'followers'       => (int)($u['followers'] ?? 0),
        'following'       => (int)($u['following'] ?? 0),
        'is_verified'     => (int)($u['is_verified'] ?? 0) === 1,
        'role'            => $u['role'] ?? 'user',
    ];
    if ($self) $out['email'] = $u['email'];   // caller sees their own email only
    return $out;
}

/** Resolve the caller from the Bearer token WITHOUT failing when absent/invalid. */
function api_auth_optional(): ?array {
    $tok = api_bearer();
    if (!$tok) return null;
    $claims = jwt_decode($tok);
    if (!$claims || empty($claims['id'])) return null;
    $st = db()->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([(int)$claims['id']]);
    return $st->fetch() ?: null;
}

function api_post_public(array $p): array {
    return [
        'id'         => (int)$p['id'],
        'user_id'    => (int)$p['user_id'],
        'image_url'  => $p['image'] ?? '',
        'caption'    => $p['content'] ?? '',
        'created_at' => $p['created_at'] ?? null,
    ];
}

function users_columns(): array {
    static $cols = null;
    if ($cols !== null) return $cols;
    $cols = db()->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
    return $cols;
}

/* ── router ───────────────────────────────────────────────── */
function api_dispatch(string $rel, string $method): never {
    api_headers();
    if ($method === 'OPTIONS') { http_response_code(204); exit; }

    // POST /api/register
    if ($rel === '/api/register' && $method === 'POST')      api_register();
    // POST /api/login
    if ($rel === '/api/login' && $method === 'POST')         api_login();
    // GET  /api/posts   |  POST /api/posts
    if ($rel === '/api/posts' && $method === 'GET')          api_list_posts();
    if ($rel === '/api/posts' && $method === 'POST')         api_create_post();
    // POST /api/posts/{id}/like   (toggle)
    if (preg_match('#^/api/posts/(\d+)/like$#', $rel, $m) && $method === 'POST') api_like_post((int)$m[1]);
    // DELETE /api/posts/{id}
    if (preg_match('#^/api/posts/(\d+)$#', $rel, $m) && $method === 'DELETE')    api_delete_post((int)$m[1]);
    // GET /api/users  (discover / search ?q=)
    if ($rel === '/api/users' && $method === 'GET')          api_list_users();
    // POST|DELETE /api/users/{id}/follow
    if (preg_match('#^/api/users/(\d+)/follow$#', $rel, $m) && $method === 'POST')   api_follow((int)$m[1]);
    if (preg_match('#^/api/users/(\d+)/follow$#', $rel, $m) && $method === 'DELETE') api_unfollow((int)$m[1]);
    // POST /api/upload   (multipart image -> {url})
    if ($rel === '/api/upload' && $method === 'POST')        api_upload();
    // GET /api/profile/{username}
    if (preg_match('#^/api/profile/([A-Za-z0-9_.]+)$#', $rel, $m) && $method === 'GET') api_get_profile($m[1]);
    // PUT /api/profile   ← MASS ASSIGNMENT
    if ($rel === '/api/profile' && $method === 'PUT')        api_update_profile();
    // GET /api/admin/users  ← admin-only payoff
    if ($rel === '/api/admin/users' && $method === 'GET')    api_admin_users();
    // GET /api/admin/stats  (admin-only)
    if ($rel === '/api/admin/stats' && $method === 'GET')    api_admin_stats();
    // PUT /api/admin/users/{id}/role  (admin-only grant/revoke)
    if (preg_match('#^/api/admin/users/(\d+)/role$#', $rel, $m) && $method === 'PUT') api_admin_set_role((int)$m[1]);
    // GET /api/me
    if ($rel === '/api/me' && $method === 'GET')             api_me();

    api_json(['message' => 'Not found'], 404);
}

/* ── endpoints ────────────────────────────────────────────── */
function api_register(): never {
    $b = api_body();
    $username = strtolower(trim($b['username'] ?? ''));
    $email    = trim($b['email'] ?? '');
    $password = (string)($b['password'] ?? '');
    $full     = trim($b['full_name'] ?? '') ?: $username;

    if ($username === '' || $email === '' || $password === '') {
        api_json(['message' => 'username, email and password are required'], 400);
    }
    if (!preg_match('/^[a-z0-9_.]{3,30}$/', $username)) {
        api_json(['message' => 'Invalid username'], 400);
    }
    if (strlen($password) < 6) {
        api_json(['message' => 'Password must be at least 6 characters'], 400);
    }

    $dup = db()->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $dup->execute([$username, $email]);
    if ($dup->fetch()) api_json(['message' => 'Username or email already taken'], 409);

    db()->prepare(
        "INSERT INTO users(name, full_name, username, email, password_hash, bio, avatar, profile_picture, role, is_admin, is_verified)
         VALUES(?,?,?,?,?,?,?,?,'user',0,0)"
    )->execute([$full, $full, $username, $email, password_hash($password, PASSWORD_DEFAULT), '', DEFAULT_AVATAR, DEFAULT_AVATAR]);

    $id = (int)db()->lastInsertId();
    $u = fresh_user($id);
    $token = jwt_encode(['id' => $id, 'username' => $username, 'iat' => time()]);
    api_json(['token' => $token, 'user' => api_user_public($u, true)], 201);
}

function api_login(): never {
    $b = api_body();
    $ident = trim($b['email'] ?? $b['username'] ?? '');
    $password = (string)($b['password'] ?? '');
    if ($ident === '' || $password === '') api_json(['message' => 'Credentials required'], 400);

    $st = db()->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
    $st->execute([$ident, $ident]);
    $u = $st->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) {
        api_json(['message' => 'Invalid credentials'], 401);
    }
    $token = jwt_encode(['id' => (int)$u['id'], 'username' => $u['username'], 'iat' => time()]);
    api_json(['token' => $token, 'user' => api_user_public($u, true)]);
}

function api_me(): never {
    $u = api_auth();
    api_json(['user' => api_user_public($u, true)]);
}

function api_get_profile(string $username): never {
    $viewer = api_auth();   // viewing profiles requires login
    $st = db()->prepare("SELECT * FROM users WHERE username = ?");
    $st->execute([$username]);
    $u = $st->fetch();
    if (!$u) api_json(['message' => 'User not found'], 404);

    $is_me = (int)$viewer['id'] === (int)$u['id'];
    $out = api_user_public($u, $is_me);

    $f = db()->prepare("SELECT 1 FROM follows WHERE follower_id = ? AND following_id = ?");
    $f->execute([(int)$viewer['id'], (int)$u['id']]);
    $out['is_following'] = (bool)$f->fetchColumn();
    $out['is_me'] = $is_me;

    $ps = db()->prepare("SELECT * FROM posts WHERE user_id = ? ORDER BY id DESC");
    $ps->execute([(int)$u['id']]);
    $posts = array_map('api_post_public', $ps->fetchAll());
    $out_posts = [];
    foreach ($posts as $p) { $p['likes'] = post_like_count($p['id']); $out_posts[] = $p; }

    api_json(['user' => $out, 'posts' => $out_posts]);
}

function post_like_count(int $id): int {
    return (int)db()->query("SELECT COUNT(*) FROM likes WHERE post_id = $id")->fetchColumn();
}

/**
 * PUT /api/profile — THE VULNERABILITY.
 * Every key in the JSON body is written straight onto the caller's row as long
 * as it maps to a real column (minus a tiny blocklist). No allow-list, so
 * {"role":"admin"} — or is_admin, is_verified, etc. — is honored.
 */
function api_update_profile(): never {
    $me = api_auth();
    $body = api_body();

    $cols = users_columns();
    $block = ['id', 'password_hash', 'created_at'];
    $sets = [];
    $vals = [];
    foreach ($body as $field => $value) {
        if (!in_array($field, $cols, true)) continue;   // field must be a real column…
        if (in_array($field, $block, true)) continue;    // …and not one of the few protected ones
        if (is_array($value)) continue;
        $sets[] = "`$field` = ?";
        $vals[] = $value;
    }

    if ($sets) {
        $vals[] = (int)$me['id'];
        db()->prepare("UPDATE users SET " . implode(', ', $sets) . " WHERE id = ?")->execute($vals);
    }

    api_json(['message' => 'Profile updated successfully']);
}

function api_list_posts(): never {
    $viewer = api_auth();   // feed requires login
    $vid = (int)$viewer['id'];
    $liked = [];
    $lq = db()->prepare("SELECT post_id FROM likes WHERE user_id = ?");
    $lq->execute([$vid]);
    foreach ($lq->fetchAll(PDO::FETCH_COLUMN) as $pid) $liked[(int)$pid] = true;
    $cols = "p.*, u.username, u.full_name, u.name, u.avatar, u.profile_picture, u.is_verified";
    if (($_GET['scope'] ?? '') === 'explore') {
        // Explore: all PUBLIC posts for discovery (no emails/PII, just public content).
        $rows = db()->query(
            "SELECT $cols FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.id DESC"
        )->fetchAll();
    } else {
        // Home timeline: the caller's OWN posts + posts from accounts they follow.
        $st = db()->prepare(
            "SELECT $cols FROM posts p JOIN users u ON u.id = p.user_id
             WHERE p.user_id = ? OR p.user_id IN (SELECT following_id FROM follows WHERE follower_id = ?)
             ORDER BY p.id DESC"
        );
        $st->execute([$vid, $vid]);
        $rows = $st->fetchAll();
    }
    $posts = [];
    foreach ($rows as $r) {
        $item = api_post_public($r);
        $item['username'] = $r['username'];
        $item['full_name'] = ($r['full_name'] ?? '') !== '' ? $r['full_name'] : ($r['name'] ?? '');
        $item['profile_picture'] = !empty($r['profile_picture']) ? $r['profile_picture'] : ($r['avatar'] ?? null);
        $item['location'] = $r['location'] ?? '';
        $item['is_verified'] = (int)($r['is_verified'] ?? 0) === 1;
        $item['likes'] = (int)$r['likes'];
        $item['liked'] = isset($liked[(int)$r['id']]);
        $posts[] = $item;
    }
    api_json(['posts' => $posts]);
}

function api_create_post(): never {
    $me = api_auth();
    $b = api_body();
    $caption = trim($b['caption'] ?? '');
    $image   = trim($b['image_url'] ?? '');
    if ($caption === '' && $image === '') api_json(['message' => 'caption or image_url required'], 400);

    db()->prepare("INSERT INTO posts(user_id, content, image, location, likes) VALUES(?,?,?,?,0)")
        ->execute([(int)$me['id'], $caption, $image, '']);
    $id = (int)db()->lastInsertId();
    $st = db()->prepare("SELECT * FROM posts WHERE id = ?");
    $st->execute([$id]);
    api_json(['message' => 'Post created', 'post' => api_post_public($st->fetch())], 201);
}

function api_like_post(int $id): never {
    $me = api_auth();
    $st = db()->prepare("SELECT id FROM posts WHERE id = ?");
    $st->execute([$id]);
    if (!$st->fetch()) api_json(['message' => 'Post not found'], 404);

    $ex = db()->prepare("SELECT 1 FROM likes WHERE user_id = ? AND post_id = ?");
    $ex->execute([(int)$me['id'], $id]);
    if ($ex->fetchColumn()) {
        db()->prepare("DELETE FROM likes WHERE user_id = ? AND post_id = ?")->execute([(int)$me['id'], $id]);
        $liked = false;
    } else {
        db()->prepare("INSERT IGNORE INTO likes(user_id, post_id) VALUES(?,?)")->execute([(int)$me['id'], $id]);
        $liked = true;
    }
    $count = (int)db()->query("SELECT COUNT(*) FROM likes WHERE post_id = $id")->fetchColumn();
    db()->prepare("UPDATE posts SET likes = ? WHERE id = ?")->execute([$count, $id]);
    api_json(['liked' => $liked, 'likes' => $count]);
}

function api_delete_post(int $id): never {
    $me = api_auth();
    $st = db()->prepare("SELECT * FROM posts WHERE id = ?");
    $st->execute([$id]);
    $post = $st->fetch();
    if (!$post) api_json(['message' => 'Post not found'], 404);

    // Owner, or any admin (role-based) may delete.
    if ((int)$post['user_id'] !== (int)$me['id'] && ($me['role'] ?? 'user') !== 'admin') {
        api_json(['message' => 'You are not allowed to delete this post'], 403);
    }
    db()->prepare("DELETE FROM likes WHERE post_id = ?")->execute([$id]);
    db()->prepare("DELETE FROM posts WHERE id = ?")->execute([$id]);
    api_json(['message' => 'Post deleted']);
}

function api_admin_users(): never {
    $me = api_auth();
    if (($me['role'] ?? 'user') !== 'admin') {
        api_json(['message' => 'Admin access required'], 403);
    }
    $rows = db()->query("SELECT id, username, email, full_name, role FROM users ORDER BY id")->fetchAll();
    $users = array_map(fn($r) => [
        'id'        => (int)$r['id'],
        'username'  => $r['username'],
        'email'     => $r['email'],
        'full_name' => $r['full_name'],
        'role'      => $r['role'],
    ], $rows);
    api_json(['users' => $users]);
}

/* ── discover / search ────────────────────────────────── */
function api_list_users(): never {
    api_auth();   // discovery requires login
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $st = db()->prepare(
            "SELECT * FROM users WHERE username LIKE ? OR full_name LIKE ? OR name LIKE ? ORDER BY followers DESC LIMIT 30"
        );
        $like = '%' . $q . '%';
        $st->execute([$like, $like, $like]);
        $rows = $st->fetchAll();
    } else {
        $rows = db()->query("SELECT * FROM users ORDER BY followers DESC LIMIT 30")->fetchAll();
    }
    api_json(['users' => array_map('api_user_public', $rows)]);
}

/* ── follow / unfollow ────────────────────────────────── */
function api_follow(int $target): never {
    $me = api_auth();
    if ($target === (int)$me['id']) api_json(['message' => 'You cannot follow yourself'], 400);
    $st = db()->prepare("SELECT id FROM users WHERE id = ?");
    $st->execute([$target]);
    if (!$st->fetch()) api_json(['message' => 'User not found'], 404);

    $ins = db()->prepare("INSERT IGNORE INTO follows(follower_id, following_id) VALUES(?,?)");
    $ins->execute([(int)$me['id'], $target]);
    if ($ins->rowCount() > 0) {
        db()->prepare("UPDATE users SET followers = followers + 1 WHERE id = ?")->execute([$target]);
        db()->prepare("UPDATE users SET following = following + 1 WHERE id = ?")->execute([(int)$me['id']]);
    }
    $c = (int)db()->query("SELECT followers FROM users WHERE id = $target")->fetchColumn();
    api_json(['following' => true, 'followers' => $c]);
}

function api_unfollow(int $target): never {
    $me = api_auth();
    $del = db()->prepare("DELETE FROM follows WHERE follower_id = ? AND following_id = ?");
    $del->execute([(int)$me['id'], $target]);
    if ($del->rowCount() > 0) {
        db()->prepare("UPDATE users SET followers = GREATEST(0, followers - 1) WHERE id = ?")->execute([$target]);
        db()->prepare("UPDATE users SET following = GREATEST(0, following - 1) WHERE id = ?")->execute([(int)$me['id']]);
    }
    $c = (int)db()->query("SELECT followers FROM users WHERE id = $target")->fetchColumn();
    api_json(['following' => false, 'followers' => $c]);
}

/* ── image upload (multipart) ─────────────────────────── */
function api_upload(): never {
    $me = api_auth();
    $f = $_FILES['image'] ?? $_FILES['photo'] ?? $_FILES['file'] ?? null;
    if (!$f) api_json(['message' => 'No file uploaded (field "image")'], 400);
    $url = save_upload($f, 6 * 1024 * 1024);
    if ($url === '') api_json(['message' => 'Only image files up to 6 MB are allowed'], 400);
    api_json(['url' => '/' . ltrim($url, '/')], 201);
}

/* ── admin: stats & role management ───────────────────── */
function api_admin_stats(): never {
    $me = api_auth();
    if (($me['role'] ?? 'user') !== 'admin') api_json(['message' => 'Admin access required'], 403);
    api_json(['stats' => [
        'users'  => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'posts'  => (int)db()->query("SELECT COUNT(*) FROM posts")->fetchColumn(),
        'admins' => (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(),
        'likes'  => (int)db()->query("SELECT COUNT(*) FROM likes")->fetchColumn(),
    ]]);
}

function api_admin_set_role(int $id): never {
    $me = api_auth();
    if (($me['role'] ?? 'user') !== 'admin') api_json(['message' => 'Admin access required'], 403);
    $b = api_body();
    $role = ($b['role'] ?? '') === 'admin' ? 'admin' : 'user';
    db()->prepare("UPDATE users SET role = ?, is_admin = ? WHERE id = ?")->execute([$role, $role === 'admin' ? 1 : 0, $id]);
    api_json(['message' => 'Role updated', 'id' => $id, 'role' => $role]);
}
