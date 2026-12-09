<?php
require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/layout.php';

$req = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($req, PHP_URL_PATH) ?: '/';
$rel = '/' . ltrim(substr($path, strlen(BASE)), '/');
if ($rel !== '/' && str_ends_with($rel, '/')) {
    $rel = rtrim($rel, '/');
}
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

match (true) {
    $rel === '/login'          && $method === 'POST' => action_login(),
    $rel === '/register'       && $method === 'POST' => action_register(),
    $rel === '/logout'         && $method === 'POST' => action_logout(),
    $rel === '/profile/avatar' && $method === 'POST' => action_update_avatar(),
    $rel === '/profile/bio'    && $method === 'POST' => action_update_bio(),
    $rel === '/post/create'    && $method === 'POST' => action_create_post(),
    $rel === '/post/like'      && $method === 'POST' => action_toggle_like(),
    $rel === '/follow'         && $method === 'POST' => action_toggle_follow(),
    $rel === '/admin/role'     && $method === 'POST' => action_admin_set_role(),
    $rel === '/admin/post/delete' && $method === 'POST' => action_admin_delete_post(),

    $rel === '/'                                         => page_home(),
    $rel === '/explore'                                  => page_explore(),
    (bool)preg_match('#^/profile/(\d+)$#', $rel, $m)     => page_profile((int)$m[1]),
    $rel === '/settings'                                 => page_settings(),
    $rel === '/admin'                                    => page_admin(),
    $rel === '/login'                                    => page_login(),
    $rel === '/register'                                 => page_register(),
    default                                              => page_404(),
};

/* ══════════════════════════════════════════════════════════
   PAGE: HOME / COMMUNITY FEED
══════════════════════════════════════════════════════════ */
function page_home(): void {
    $u = user();
    $filter = $_GET['filter'] ?? 'all';
    if (!in_array($filter, ['all', 'editorial', 'popular'], true)) {
        $filter = 'all';
    }

    $sql = "SELECT p.*, u.name, u.username, u.avatar, u.is_admin, u.is_verified
            FROM posts p
            JOIN users u ON u.id = p.user_id";
    if ($filter === 'editorial') {
        $sql .= " WHERE u.is_admin = 1 ORDER BY p.id DESC";
    } elseif ($filter === 'popular') {
        $sql .= " ORDER BY p.likes DESC, p.id DESC";
    } else {
        $sql .= " ORDER BY p.id DESC";
    }

    $posts = db()->query($sql)->fetchAll();
    $liked_map = user_liked_post_ids($u ? (int)$u['id'] : null);

    $uid_self = $u ? (int)$u['id'] : 0;
    $st_others = db()->prepare("SELECT * FROM users WHERE id != ? ORDER BY followers DESC LIMIT 4");
    $st_others->execute([$uid_self]);
    $creators = $st_others->fetchAll();

    page_open('Feed', 'home');
    ?>
<div class="cg-feed">
  <!-- STORIES -->
  <div class="cg-stories">
    <?php if ($u): ?>
    <a class="cg-story" href="<?= url('settings') ?>">
      <span class="cg-story-ring cg-story-self"><span class="avatar"><?= avatar_html($u['avatar'], $u['name']) ?></span><span class="cg-story-plus">+</span></span>
      <span class="cg-story-name">Your story</span>
    </a>
    <?php endif; ?>
    <?php foreach ($creators as $ou): ?>
    <a class="cg-story" href="<?= url('profile/' . $ou['id']) ?>">
      <span class="cg-story-ring"><span class="avatar"><?= avatar_html($ou['avatar'], $ou['name']) ?></span></span>
      <span class="cg-story-name"><?= h($ou['username']) ?></span>
    </a>
    <?php endforeach; ?>
  </div>

  <?php if ($u): ?>
  <!-- COMPOSER -->
  <div class="cg-composer">
    <form method="POST" action="<?= url('post/create') ?>" enctype="multipart/form-data" id="cg-create">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <label class="cg-drop" id="cg-drop">
        <span class="cg-drop-inner" id="cg-drop-label"><?= px_icon('plus-sq', 26) ?><span>Tap to upload a photo</span></span>
        <input type="file" name="photo" id="cg-file" accept="image/png,image/jpeg,image/gif,image/webp" hidden onchange="cgPreview(this)">
      </label>
      <textarea name="content" maxlength="500" placeholder="Write a caption..."></textarea>
      <div class="cg-composer-row2">
        <input type="text" name="location" maxlength="120" class="px-input" placeholder="Add location">
        <button type="submit" class="btn btn-primary">Share</button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <div class="cg-tabs">
    <a href="<?= url('?filter=all') ?>" class="cg-tab <?= $filter === 'all' ? 'active' : '' ?>">For you</a>
    <a href="<?= url('?filter=popular') ?>" class="cg-tab <?= $filter === 'popular' ? 'active' : '' ?>">Popular</a>
    <a href="<?= url('?filter=editorial') ?>" class="cg-tab <?= $filter === 'editorial' ? 'active' : '' ?>">Featured</a>
  </div>

  <?php if (!$u): ?>
  <div class="cg-guest">
    <div class="cg-guest-title">See photos and videos from your friends.</div>
    <a href="<?= url('register') ?>" class="btn btn-primary btn-block">Create account</a>
    <a href="<?= url('login') ?>" class="btn btn-secondary btn-block" style="margin-top:8px">Log in</a>
  </div>
  <?php endif; ?>

  <?php if ($posts): ?>
    <?php foreach ($posts as $p) render_post($p, $liked_map); ?>
  <?php else: ?>
    <div class="cg-empty">No posts in this view yet.</div>
  <?php endif; ?>
</div>
<script>
function cgPreview(input) {
  var f = input.files && input.files[0];
  var drop = document.getElementById('cg-drop');
  if (!f) return;
  if (f.size > 6 * 1024 * 1024) { alert('Image is larger than 6 MB.'); input.value = ''; return; }
  var r = new FileReader();
  r.onload = function (e) {
    drop.style.backgroundImage = 'url(' + e.target.result + ')';
    drop.classList.add('has-image');
    var lbl = document.getElementById('cg-drop-label');
    if (lbl) lbl.style.display = 'none';
  };
  r.readAsDataURL(f);
}
</script>
<?php
    page_close();
}

/* ══════════════════════════════════════════════════════════
   PAGE: PROFILE
══════════════════════════════════════════════════════════ */
function page_profile(int $uid): void {
    $u = user();
    $target = fresh_user($uid);
    if (!$target) {
        page_404();
        return;
    }

    $st = db()->prepare(
        "SELECT p.*, u.name, u.username, u.avatar, u.is_admin, u.is_verified
         FROM posts p
         JOIN users u ON u.id = p.user_id
         WHERE p.user_id = ?
         ORDER BY p.id DESC"
    );
    $st->execute([$uid]);
    $posts = $st->fetchAll();

    $is_own = $u && ((int)$u['id'] === $uid);
    $following = is_following($uid);
    $liked_map = user_liked_post_ids($u ? (int)$u['id'] : null);

    page_open('@' . $target['username'], $is_own ? 'profile' : 'explore');
    ?>
<div class="px-wrap-narrow">
  <div class="px-card" style="overflow:hidden;margin-bottom:24px">
    <div class="px-profile-banner"></div>
    <div class="px-profile-head">
      <div class="px-profile-top-row">
        <div class="avatar avatar-xl"><?= avatar_html($target['avatar'], $target['name']) ?></div>
        <div style="display:flex;gap:8px;align-items:center;padding-bottom:6px">
          <?php if ($is_own): ?>
            <a href="<?= url('settings') ?>" class="btn btn-primary btn-sm">Edit profile &amp; photo</a>
          <?php else: ?>
            <form method="POST" action="<?= url('follow') ?>" style="margin:0">
              <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="target_id" value="<?= $uid ?>">
              <input type="hidden" name="return_to" value="profile/<?= $uid ?>">
              <button type="submit" class="btn <?= $following ? 'btn-secondary' : 'btn-primary' ?> btn-sm">
                <?= $following ? 'Following' : 'Follow' ?>
              </button>
            </form>
            <button type="button" class="btn btn-secondary btn-sm" onclick="pxCopyLink(window.location.href)">Share</button>
          <?php endif; ?>
        </div>
      </div>

      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
        <h1 style="font-size:1.35rem;font-weight:800;letter-spacing:-0.02em"><?= h($target['name']) ?></h1>
        <?php if ($target['is_admin']): ?>
          <span class="px-badge px-badge-accent">Editorial Team</span>
        <?php endif; ?>
        <?php if ($is_own && $target['is_admin']): ?>
          <a href="<?= url('admin') ?>" class="px-badge px-badge-accent" style="text-decoration:none">Open moderation console →</a>
        <?php endif; ?>
      </div>

      <div class="mono" style="font-size:0.82rem;color:var(--px-ink-muted);margin-top:2px">
        @<?= h($target['username']) ?> · Member since <?= date('M Y', strtotime($target['created_at'])) ?>
      </div>

      <?php if ($target['bio']): ?>
        <p style="font-size:0.92rem;color:var(--px-ink-2);margin-top:12px;max-width:600px;line-height:1.58"><?= h($target['bio']) ?></p>
      <?php endif; ?>

      <div class="px-profile-stats">
        <div>
          <div class="px-stat-val"><?= count($posts) ?></div>
          <div class="px-stat-lbl">Frames</div>
        </div>
        <div>
          <div class="px-stat-val"><?= number_format((int)$target['followers']) ?></div>
          <div class="px-stat-lbl">Followers</div>
        </div>
        <div>
          <div class="px-stat-val"><?= number_format((int)$target['following']) ?></div>
          <div class="px-stat-lbl">Following</div>
        </div>
      </div>
    </div>
  </div>

  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
    <h2 style="font-size:1rem;font-weight:700">Published Frames</h2>
    <span style="font-size:0.8rem;color:var(--px-ink-muted)"><?= count($posts) ?> total</span>
  </div>

  <?php if ($posts): ?>
    <?php foreach ($posts as $p) render_post($p, $liked_map); ?>
  <?php else: ?>
    <div class="px-card px-card-pad" style="text-align:center;padding:52px 24px">
      <div style="color:var(--px-ink-muted);margin-bottom:8px"><?= px_icon('camera', 28) ?></div>
      <div style="font-weight:700;margin-bottom:4px">No frames published yet</div>
      <p style="font-size:0.84rem;color:var(--px-ink-muted)">When @<?= h($target['username']) ?> publishes new work, it will appear here.</p>
    </div>
  <?php endif; ?>
</div>
<?php
    page_close();
}

/* ══════════════════════════════════════════════════════════
   PAGE: EXPLORE CREATORS
══════════════════════════════════════════════════════════ */
function page_explore(): void {
    $q = trim($_GET['q'] ?? '');
    if ($q !== '') {
        $like = '%' . $q . '%';
        $st = db()->prepare(
            "SELECT * FROM users
             WHERE name LIKE ? OR username LIKE ? OR bio LIKE ?
             ORDER BY followers DESC"
        );
        $st->execute([$like, $like, $like]);
        $users = $st->fetchAll();
    } else {
        $users = db()->query("SELECT * FROM users ORDER BY followers DESC")->fetchAll();
    }

    page_open('Explore Creators', 'explore');
    ?>
<div class="px-wrap-narrow" style="max-width:920px">
  <div class="px-toolbar" style="margin-bottom:22px">
    <div>
      <h1 style="font-size:1.35rem;font-weight:800;letter-spacing:-0.02em">Explore Creators</h1>
      <p style="font-size:0.84rem;color:var(--px-ink-muted);margin-top:2px">Photographers, creative technologists, and studios on ChatGram</p>
    </div>
    <form method="GET" action="<?= url('explore') ?>" style="display:flex;gap:8px">
      <input type="search" name="q" value="<?= h($q) ?>" class="px-input" style="width:230px;padding:7px 12px" placeholder="Filter by name or style...">
      <button type="submit" class="btn btn-primary btn-sm">Search</button>
      <?php if ($q !== ''): ?>
        <a href="<?= url('explore') ?>" class="btn btn-secondary btn-sm">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <?php if ($users): ?>
  <div class="px-explore-grid">
    <?php foreach ($users as $ou):
      $following = is_following((int)$ou['id']);
      $u = user();
      $is_self = $u && ((int)$u['id'] === (int)$ou['id']);
    ?>
    <div class="px-card px-creator-card">
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px">
          <div style="display:flex;align-items:center;gap:12px;min-width:0">
            <a href="<?= url('profile/' . $ou['id']) ?>" class="avatar avatar-md"><?= avatar_html($ou['avatar'], $ou['name']) ?></a>
            <div style="min-width:0">
              <div style="font-weight:700;font-size:0.95rem;display:flex;align-items:center;gap:5px">
                <a href="<?= url('profile/' . $ou['id']) ?>"><?= h($ou['name']) ?></a>
                <?php if ($ou['is_admin']): ?><span class="px-verified" title="Editorial"><?= px_icon('check', 9) ?></span><?php endif; ?>
              </div>
              <div class="mono" style="font-size:0.76rem;color:var(--px-ink-muted)">@<?= h($ou['username']) ?></div>
            </div>
          </div>
          <?php if ($ou['is_admin']): ?>
            <span class="px-badge px-badge-accent">Official</span>
          <?php endif; ?>
        </div>
        <p style="font-size:0.84rem;color:var(--px-ink-2);line-height:1.55">
          <?= $ou['bio'] ? h($ou['bio']) : 'ChatGram community member.' ?>
        </p>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;padding-top:12px;border-top:1px solid var(--px-border)">
        <span style="font-size:0.78rem;color:var(--px-ink-muted)">
          <strong style="color:var(--px-ink)"><?= number_format((int)$ou['followers']) ?></strong> followers
        </span>
        <div style="display:flex;gap:8px">
          <?php if (!$is_self): ?>
          <form method="POST" action="<?= url('follow') ?>" style="margin:0">
            <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
            <input type="hidden" name="target_id" value="<?= (int)$ou['id'] ?>">
            <input type="hidden" name="return_to" value="explore<?= $q !== '' ? '?q=' . urlencode($q) : '' ?>">
            <button type="submit" class="btn <?= $following ? 'btn-secondary' : 'btn-ghost' ?> btn-sm">
              <?= $following ? 'Following' : 'Follow' ?>
            </button>
          </form>
          <?php endif; ?>
          <a href="<?= url('profile/' . $ou['id']) ?>" class="btn btn-secondary btn-sm">View profile</a>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php else: ?>
    <div class="px-card px-card-pad" style="text-align:center;padding:48px">
      <p style="font-weight:700;margin-bottom:4px">No creators matched "<?= h($q) ?>"</p>
      <p style="font-size:0.84rem;color:var(--px-ink-muted);margin-bottom:16px">Try searching another keyword or reset the filter.</p>
      <a href="<?= url('explore') ?>" class="btn btn-secondary btn-sm">View all creators</a>
    </div>
  <?php endif; ?>
</div>
<?php
    page_close();
}

/* ══════════════════════════════════════════════════════════
   PAGE: SETTINGS (Avatar Management, Profile Info, Security)
══════════════════════════════════════════════════════════ */
function page_settings(): void {
    require_login();
    $u = fresh_user();

    page_open('Account Settings', 'settings');
    ?>
<div class="px-wrap-narrow" style="max-width:960px">
  <div style="margin-bottom:24px">
    <h1 style="font-size:1.35rem;font-weight:800;letter-spacing:-0.02em">Account Settings</h1>
    <p style="font-size:0.85rem;color:var(--px-ink-muted);margin-top:2px">Manage your profile picture, public bio, and account security</p>
  </div>

  <div class="px-settings-grid">
    <nav class="px-settings-nav" aria-label="Settings sections">
      <a href="#avatar-section" class="px-settings-link active">
        <?= px_icon('camera', 15) ?>
        <span>Profile Picture</span>
      </a>
      <a href="#profile-section" class="px-settings-link">
        <?= px_icon('user', 15) ?>
        <span>Profile Details</span>
      </a>
      <a href="#security-section" class="px-settings-link">
        <?= px_icon('shield', 15) ?>
        <span>Account &amp; Security</span>
      </a>
    </nav>

    <div style="display:flex;flex-direction:column;gap:20px">
      <!-- PROFILE PICTURE MANAGEMENT -->
      <section id="avatar-section" class="px-card px-card-pad">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:18px">
          <div>
            <h2 style="font-size:1rem;font-weight:700">Profile Picture</h2>
            <p style="font-size:0.82rem;color:var(--px-ink-muted);margin-top:2px">Upload a custom image or choose a studio avatar for your profile</p>
          </div>
          <span class="px-badge px-badge-neutral mono">UID #<?= (int)$u['id'] ?></span>
        </div>

        <div style="display:flex;align-items:center;gap:18px;padding:16px;background:var(--px-bg);border:1px solid var(--px-border);border-radius:var(--px-radius);margin-bottom:20px">
          <div class="avatar avatar-lg" id="preview-avatar"><?= avatar_html($u['avatar'], $u['name']) ?></div>
          <div>
            <div style="font-size:0.9rem;font-weight:700"><?= h($u['name']) ?></div>
            <div class="mono" style="font-size:0.78rem;color:var(--px-ink-muted);margin-top:2px">@<?= h($u['username']) ?></div>
            <div style="font-size:0.76rem;color:var(--px-ink-2);margin-top:6px">Recommended: square PNG, JPG, GIF, or WEBP under 2 MB.</div>
          </div>
        </div>

        <form method="POST" action="<?= url('profile/avatar') ?>" id="avatar-form" enctype="multipart/form-data">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="avatar" id="avatar-val" value="<?= h($u['avatar']) ?>">

          <label class="px-upload-drop" for="avatar-file">
            <span style="width:38px;height:38px;border-radius:50%;background:var(--px-surface);border:1px solid var(--px-border);display:inline-flex;align-items:center;justify-content:center;color:var(--px-ink)">
              <?= px_icon('upload', 16) ?>
            </span>
            <span>
              <strong style="display:block;font-size:0.86rem">Upload a new photo</strong>
              <small style="display:block;font-size:0.76rem;color:var(--px-ink-muted);margin-top:1px">PNG, JPG, GIF or WEBP · max 2 MB</small>
            </span>
            <span id="upload-filename" style="margin-left:auto;font-size:0.76rem;color:var(--px-accent);font-weight:600"></span>
            <input type="file" id="avatar-file" name="photo" accept="image/png,image/jpeg,image/gif,image/webp" onchange="previewUpload(this)" hidden>
          </label>

          <div style="display:flex;align-items:center;gap:12px;margin:18px 0 12px;font-size:0.76rem;color:var(--px-ink-muted)">
            <span style="flex:1;height:1px;background:var(--px-border)"></span>
            <span>or pick a suggested photo</span>
            <span style="flex:1;height:1px;background:var(--px-border)"></span>
          </div>

          <div class="px-avatar-grid" id="avatar-grid">
            <?php foreach (AVATARS as $av):
              $sel = ($av === $u['avatar']); ?>
            <button type="button" class="px-avatar-opt <?= $sel ? 'selected' : '' ?>" data-avatar="<?= h($av) ?>" onclick="selectAvatar('<?= h($av) ?>')" aria-label="Select avatar">
              <img src="<?= h(url($av)) ?>" alt="Studio avatar">
            </button>
            <?php endforeach; ?>
          </div>

          <div style="display:flex;justify-content:flex-end;margin-top:18px">
            <button type="submit" class="btn btn-primary">Save profile picture</button>
          </div>
        </form>
      </section>

      <!-- PROFILE DETAILS -->
      <section id="profile-section" class="px-card px-card-pad">
        <h2 style="font-size:1rem;font-weight:700;margin-bottom:4px">Profile Details</h2>
        <p style="font-size:0.82rem;color:var(--px-ink-muted);margin-bottom:18px">Public details displayed on your profile and posts</p>

        <form method="POST" action="<?= url('profile/bio') ?>">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <div class="px-form-group">
            <label class="px-label" for="display-name">Display Name</label>
            <input id="display-name" type="text" name="name" class="px-input" maxlength="100" value="<?= h($u['name']) ?>" required>
          </div>
          <div class="px-form-group">
            <label class="px-label" for="profile-bio">Bio</label>
            <textarea id="profile-bio" name="bio" class="px-input" rows="3" maxlength="255" placeholder="Describe your creative focus or gear..."><?= h($u['bio']) ?></textarea>
            <div class="px-input-hint">Maximum 255 characters.</div>
          </div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div class="px-form-group" style="margin-bottom:0">
              <label class="px-label" for="profile-website">Website</label>
              <input id="profile-website" type="text" name="website" class="px-input" maxlength="120" value="<?= h($u['website'] ?? '') ?>" placeholder="yourstudio.com">
            </div>
            <div class="px-form-group" style="margin-bottom:0">
              <label class="px-label" for="profile-location">Location</label>
              <input id="profile-location" type="text" name="location" class="px-input" maxlength="100" value="<?= h($u['location'] ?? '') ?>" placeholder="City, Country">
            </div>
          </div>
          <div style="display:flex;justify-content:flex-end;margin-top:16px">
            <button type="submit" class="btn btn-primary">Save changes</button>
          </div>
        </form>
      </section>

      <!-- ACCOUNT & SECURITY -->
      <section id="security-section" class="px-card px-card-pad">
        <h2 style="font-size:1rem;font-weight:700;margin-bottom:4px">Account &amp; Security</h2>
        <p style="font-size:0.82rem;color:var(--px-ink-muted);margin-bottom:14px">Session binding, identity metadata, and avatar change history</p>

        <div class="px-kv-list">
          <div class="px-kv-row">
            <span style="color:var(--px-ink-muted)">Username</span>
            <span class="mono" style="font-weight:600">@<?= h($u['username']) ?></span>
          </div>
          <div class="px-kv-row">
            <span style="color:var(--px-ink-muted)">Email address</span>
            <span style="font-weight:600"><?= h($u['email']) ?></span>
          </div>
          <div class="px-kv-row">
            <span style="color:var(--px-ink-muted)">Account ID</span>
            <span class="px-badge px-badge-neutral mono"><?= (int)$u['id'] ?></span>
          </div>
          <div class="px-kv-row">
            <span style="color:var(--px-ink-muted)">Session protection</span>
            <span class="px-badge px-badge-success">HttpOnly · SameSite=Lax · CSRF Active</span>
          </div>
          <div class="px-kv-row">
            <span style="color:var(--px-ink-muted)">Account role</span>
            <?php if ($u['is_admin']): ?>
              <a href="<?= url('admin') ?>" class="px-badge px-badge-accent" style="text-decoration:none">Editorial / Admin · open console</a>
            <?php else: ?>
              <span class="px-badge px-badge-neutral">Standard member</span>
            <?php endif; ?>
          </div>
        </div>
      </section>
    </div>
  </div>
</div>

<script>
function selectAvatar(av) {
  document.getElementById('avatar-val').value = av;
  var p = document.getElementById('preview-avatar');
  p.innerHTML = '<img src="<?= h(url()) ?>' + av + '" alt="Selected avatar">';
  var f = document.getElementById('avatar-file');
  if (f) f.value = '';
  var fn = document.getElementById('upload-filename');
  if (fn) fn.textContent = '';
  document.querySelectorAll('.px-avatar-opt').forEach(function (el) {
    el.classList.toggle('selected', el.dataset.avatar === av);
  });
}

function previewUpload(input) {
  var file = input.files && input.files[0];
  if (!file) return;
  if (file.size > 2 * 1024 * 1024) {
    alert('Image is larger than 2 MB. Please choose a smaller file.');
    input.value = '';
    return;
  }
  var fn = document.getElementById('upload-filename');
  if (fn) fn.textContent = file.name;
  var reader = new FileReader();
  reader.onload = function (e) {
    var p = document.getElementById('preview-avatar');
    p.innerHTML = '<img src="' + e.target.result + '" alt="Uploaded preview">';
    document.querySelectorAll('.px-avatar-opt').forEach(function (el) {
      el.classList.remove('selected');
    });
  };
  reader.readAsDataURL(file);
}
</script>
<?php
    page_close();
}

/* ══════════════════════════════════════════════════════════
   AUTH PAGES
══════════════════════════════════════════════════════════ */
function page_login(): void {
    if (user()) redirect('');
    page_open('Sign In');
    ?>
<div class="px-auth-shell">
  <div class="px-auth-showcase">
    <div style="display:flex;align-items:center;justify-content:space-between">
      <span class="mono" style="font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:rgba(255,255,255,0.6)">ChatGram Journal · Vol. 14</span>
      <span class="mono" style="font-size:0.78rem;color:rgba(255,255,255,0.6)">Curated Visuals</span>
    </div>

    <div>
      <div class="px-auth-artwork">
        <img src="<?= h(url('assets/photos/p02.jpg')) ?>" alt="ChatGram">
      </div>
      <blockquote style="font-family:var(--px-font-serif);font-size:1.95rem;line-height:1.18;font-weight:400;margin-bottom:10px">
        “Photography is the quiet discipline of noticing how light holds a room.”
      </blockquote>
      <div style="font-size:0.84rem;color:rgba(255,255,255,0.68)">Featured study by @bob_visuals · Olympic Peninsula</div>
    </div>

    <div style="font-size:0.78rem;color:rgba(255,255,255,0.5)">Independent creative network for photographers &amp; designers</div>
  </div>

  <div class="px-auth-panel">
    <div class="px-auth-box">
      <h1 style="font-size:1.5rem;font-weight:800;letter-spacing:-0.025em;margin-bottom:6px">Sign in to ChatGram</h1>
      <p style="font-size:0.86rem;color:var(--px-ink-muted);margin-bottom:24px">Welcome back. Enter your email and password to continue.</p>

      <form method="POST" action="<?= url('login') ?>" id="login-form">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <div class="px-form-group">
          <label class="px-label" for="login-email">Email</label>
          <input id="login-email" type="email" name="email" class="px-input" placeholder="you@domain.com" required autofocus>
        </div>
        <div class="px-form-group">
          <label class="px-label" for="login-password">Password</label>
          <input id="login-password" type="password" name="password" class="px-input" placeholder="••••••••" required>
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:6px">Sign in</button>
      </form>

      <p style="text-align:center;margin-top:18px;font-size:0.85rem;color:var(--px-ink-muted)">
        Don't have an account? <a href="<?= url('register') ?>" style="font-weight:600;color:var(--px-ink)">Create one</a>
      </p>
    </div>
  </div>
</div>
<?php
    page_close(true);
}

function page_register(): void {
    if (user()) redirect('');
    page_open('Create Account');
    ?>
<div class="px-auth-shell">
  <div class="px-auth-showcase">
    <div style="display:flex;align-items:center;justify-content:space-between">
      <span class="mono" style="font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:rgba(255,255,255,0.6)">ChatGram Studio</span>
      <span class="mono" style="font-size:0.78rem;color:rgba(255,255,255,0.6)">Join Community</span>
    </div>

    <div>
      <div class="px-auth-artwork">
        <img src="<?= h(url('assets/photos/p06.jpg')) ?>" alt="ChatGram">
      </div>
      <div style="font-family:var(--px-font-serif);font-size:1.95rem;line-height:1.18;margin-bottom:10px">
        Build a portfolio without algorithmic noise.
      </div>
      <div style="font-size:0.84rem;color:rgba(255,255,255,0.68)">Publish high-craft frames, share camera notes, and follow peers.</div>
    </div>

    <div style="font-size:0.78rem;color:rgba(255,255,255,0.5)">Free creator profiles · Custom avatars · Zero ads</div>
  </div>

  <div class="px-auth-panel">
    <div class="px-auth-box">
      <h1 style="font-size:1.5rem;font-weight:800;letter-spacing:-0.025em;margin-bottom:6px">Create your account</h1>
      <p style="font-size:0.86rem;color:var(--px-ink-muted);margin-bottom:22px">Set up your ChatGram profile in a few seconds.</p>

      <form method="POST" action="<?= url('register') ?>">
        <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
        <div class="px-form-group">
          <label class="px-label" for="reg-name">Full Name</label>
          <input id="reg-name" type="text" name="name" class="px-input" placeholder="Jordan Reed" required>
        </div>
        <div class="px-form-group">
          <label class="px-label" for="reg-username">Username</label>
          <input id="reg-username" type="text" name="username" class="px-input" required pattern="[a-z0-9_]+" placeholder="lowercase_handle">
          <div class="px-input-hint">Lowercase letters, numbers, and underscores only.</div>
        </div>
        <div class="px-form-group">
          <label class="px-label" for="reg-email">Email</label>
          <input id="reg-email" type="email" name="email" class="px-input" placeholder="you@domain.com" required>
        </div>
        <div class="px-form-group">
          <label class="px-label" for="reg-password">Password</label>
          <input id="reg-password" type="password" name="password" class="px-input" placeholder="At least 6 characters" required minlength="6">
        </div>
        <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:6px">Create account</button>
      </form>

      <p style="text-align:center;margin-top:18px;font-size:0.85rem;color:var(--px-ink-muted)">
        Already have an account? <a href="<?= url('login') ?>" style="font-weight:600;color:var(--px-ink)">Sign in</a>
      </p>
    </div>
  </div>
</div>
<?php
    page_close(true);
}

function page_404(): void {
    http_response_code(404);
    page_open('Page Not Found');
    ?>
<div class="px-wrap-narrow" style="text-align:center;padding:84px 20px">
  <div class="mono" style="font-size:0.82rem;color:var(--px-accent);font-weight:600;margin-bottom:8px">404 · NOT FOUND</div>
  <h1 style="font-size:1.6rem;font-weight:800;margin-bottom:10px">We couldn't find that page</h1>
  <p style="color:var(--px-ink-muted);margin-bottom:22px;font-size:0.9rem">The profile or route you requested doesn't exist.</p>
  <a href="<?= url() ?>" class="btn btn-primary">Return to feed</a>
</div>
<?php
    page_close();
}

/* ══════════════════════════════════════════════════════════
   ACTIONS
══════════════════════════════════════════════════════════ */
function action_login(): void {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';
    $st = db()->prepare("SELECT * FROM users WHERE email=?");
    $st->execute([$email]);
    $u = $st->fetch();
    if (!$u || !password_verify($pass, $u['password_hash'])) {
        flash('error', 'Invalid email or password.');
        redirect('login');
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    flash('success', 'Signed in as ' . $u['name'] . '.');
    redirect('');
}

function action_register(): void {
    verify_csrf();
    $name = trim($_POST['name'] ?? '');
    $uname = strtolower(trim($_POST['username'] ?? ''));
    $email = trim($_POST['email'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (!$name || !$uname || !$email || strlen($pass) < 6 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-z0-9_]+$/', $uname)) {
        flash('error', 'Please complete all fields with valid details.');
        redirect('register');
    }

    $defaultAvatar = AVATARS[array_rand(AVATARS)];
    try {
        db()->prepare("INSERT INTO users(name,username,email,password_hash,avatar) VALUES(?,?,?,?,?)")
            ->execute([$name, $uname, $email, password_hash($pass, PASSWORD_DEFAULT), $defaultAvatar]);
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)db()->lastInsertId();
        flash('success', 'Welcome to ChatGram, ' . $name . '.');
        redirect('');
    } catch (PDOException) {
        flash('error', 'That username or email is already registered.');
        redirect('register');
    }
}

function action_logout(): void {
    verify_csrf();
    $_SESSION = [];
    session_destroy();
    header('Location: ' . url('login'));
    exit;
}

/*
 * POST /profile/avatar — update the signed-in user's profile picture (bound to session uid).
 */
function action_update_avatar(): void {
    $u = require_login();
    verify_csrf();

    $avatar = (string)($_POST['avatar'] ?? '');

    if (!empty($_FILES['photo']['name']) && (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $avatar = save_avatar_upload($_FILES['photo']);
        if ($avatar === '') {
            flash('error', 'Please upload a valid image (PNG, JPG, GIF, or WEBP up to 2 MB).');
            redirect('settings');
        }
    } elseif (!in_array($avatar, AVATARS, true)) {
        flash('error', 'Invalid avatar selection.');
        redirect('settings');
    }

    db()->prepare("UPDATE users SET avatar=? WHERE id=?")->execute([$avatar, (int)$u['id']]);

    flash('success', 'Profile picture updated.');
    redirect('settings');
}

/*
 * POST /profile/bio — update the signed-in user's profile details.
 *
 * INTENTIONAL LAB VULNERABILITY — Mass Assignment (CWE-915):
 * The handler trusts the shape of the request body. Instead of updating a fixed
 * allow-list of fields (name, bio, website, location), it loops over every POST
 * key and writes any that happens to match a real `users` column straight into
 * the row. The settings form only renders name/bio inputs, but nothing stops a
 * client from adding extra parameters (e.g. is_admin=1, is_verified=1,
 * followers=999999) to the same request — those bind to privileged columns and
 * silently take effect. A correct implementation whitelists updatable fields:
 *
 *   UPDATE users SET name=?, bio=?, website=?, location=? WHERE id=?
 */
function action_update_bio(): void {
    $u = require_login();
    verify_csrf();

    if (isset($_POST['name']) && (trim($_POST['name']) === '' || strlen($_POST['name']) > 100)) {
        flash('error', 'Display name must be between 1 and 100 characters.');
        redirect('settings');
    }
    if (isset($_POST['bio']) && strlen($_POST['bio']) > 255) {
        flash('error', 'Bio cannot exceed 255 characters.');
        redirect('settings');
    }

    // Columns that exist on the users table — used only to skip unknown keys.
    $columns = [];
    foreach (db()->query("SHOW COLUMNS FROM users")->fetchAll() as $col) {
        $columns[$col['Field']] = true;
    }

    $set = [];
    $vals = [];
    foreach ($_POST as $field => $value) {
        if ($field === '_csrf' || $field === 'id' || $field === 'created_at') continue;
        if (!isset($columns[$field]) || is_array($value)) continue;
        $set[] = "`$field` = ?";
        $vals[] = is_string($value) ? trim($value) : $value;
    }

    if ($set) {
        $vals[] = (int)$u['id'];
        try {
            db()->prepare("UPDATE users SET " . implode(', ', $set) . " WHERE id = ?")->execute($vals);
        } catch (PDOException $e) {
            flash('error', 'Could not save changes — one of the values conflicts with an existing account.');
            redirect('settings');
        }
    }

    flash('success', 'Profile details updated.');
    redirect('settings');
}

function action_create_post(): void {
    $u = require_login();
    verify_csrf();

    $content = trim($_POST['content'] ?? '');
    $location = trim($_POST['location'] ?? '');
    if (strlen($content) > 500) {
        flash('error', 'Caption cannot exceed 500 characters.');
        redirect('');
    }

    $f = $_FILES['photo'] ?? null;
    if (!$f || (int)($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        flash('error', 'Please choose a photo to share.');
        redirect('');
    }
    $image = save_upload($f, 6 * 1024 * 1024);
    if ($image === '') {
        flash('error', 'Only image files (PNG, JPG, GIF, WEBP) up to 6 MB are allowed.');
        redirect('');
    }

    db()->prepare("INSERT INTO posts(user_id, content, image, location, likes) VALUES(?,?,?,?,0)")
        ->execute([(int)$u['id'], $content, $image, mb_substr($location, 0, 120)]);

    flash('success', 'Your photo was shared.');
    redirect('');
}

function action_toggle_like(): void {
    $is_fetch = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch');
    $u = user();
    if (!$u) {
        if ($is_fetch) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false, 'redirect' => url('login')]);
            exit;
        }
        require_login();
    }
    verify_csrf();

    $post_id = (int)($_POST['post_id'] ?? 0);
    $st = db()->prepare("SELECT id, likes FROM posts WHERE id=?");
    $st->execute([$post_id]);
    $post = $st->fetch();
    if (!$post) {
        if ($is_fetch) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => false]);
            exit;
        }
        redirect('');
    }

    $pdo = db();
    $chk = $pdo->prepare("SELECT id FROM likes WHERE user_id=? AND post_id=?");
    $chk->execute([(int)$u['id'], $post_id]);
    $existing = $chk->fetchColumn();

    if ($existing) {
        $pdo->prepare("DELETE FROM likes WHERE id=?")->execute([$existing]);
        $pdo->prepare("UPDATE posts SET likes = GREATEST(0, likes - 1) WHERE id=?")->execute([$post_id]);
        $liked = false;
    } else {
        $pdo->prepare("INSERT INTO likes(user_id, post_id) VALUES(?,?)")->execute([(int)$u['id'], $post_id]);
        $pdo->prepare("UPDATE posts SET likes = likes + 1 WHERE id=?")->execute([$post_id]);
        $liked = true;
    }

    $st2 = $pdo->prepare("SELECT likes FROM posts WHERE id=?");
    $st2->execute([$post_id]);
    $new_likes = (int)$st2->fetchColumn();

    if ($is_fetch) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => true, 'liked' => $liked, 'likes' => $new_likes]);
        exit;
    }
    redirect('');
}

function action_toggle_follow(): void {
    $u = require_login();
    verify_csrf();

    $target_id = (int)($_POST['target_id'] ?? 0);
    $return_to = ltrim((string)($_POST['return_to'] ?? ''), '/');
    if ($target_id <= 0 || $target_id === (int)$u['id']) {
        redirect($return_to);
    }

    $st = db()->prepare("SELECT id FROM users WHERE id=?");
    $st->execute([$target_id]);
    if (!$st->fetch()) {
        redirect($return_to);
    }

    if (!empty($_SESSION['following_ids'][$target_id])) {
        unset($_SESSION['following_ids'][$target_id]);
        db()->prepare("UPDATE users SET followers = GREATEST(0, followers - 1) WHERE id=?")->execute([$target_id]);
        db()->prepare("UPDATE users SET following = GREATEST(0, following - 1) WHERE id=?")->execute([(int)$u['id']]);
    } else {
        $_SESSION['following_ids'][$target_id] = true;
        db()->prepare("UPDATE users SET followers = followers + 1 WHERE id=?")->execute([$target_id]);
        db()->prepare("UPDATE users SET following = following + 1 WHERE id=?")->execute([(int)$u['id']]);
    }

    redirect($return_to);
}

/* ══════════════════════════════════════════════════════════
   ADMIN / MODERATION CONSOLE (gated on is_admin)
══════════════════════════════════════════════════════════ */
function action_admin_set_role(): void {
    require_admin();
    verify_csrf();
    $target = (int)($_POST['user_id'] ?? 0);
    $role = (string)($_POST['role'] ?? '');
    if ($target > 0 && in_array($role, ['user', 'admin'], true)) {
        db()->prepare("UPDATE users SET is_admin=? WHERE id=?")->execute([$role === 'admin' ? 1 : 0, $target]);
        flash('success', 'Member role updated.');
    }
    redirect('admin');
}

function action_admin_delete_post(): void {
    require_admin();
    verify_csrf();
    $pid = (int)($_POST['post_id'] ?? 0);
    if ($pid > 0) {
        db()->prepare("DELETE FROM likes WHERE post_id=?")->execute([$pid]);
        db()->prepare("DELETE FROM posts WHERE id=?")->execute([$pid]);
        flash('success', 'Post removed from the community feed.');
    }
    redirect('admin');
}

function page_admin(): void {
    $me = require_admin();

    $stats = [
        'users'  => (int)db()->query("SELECT COUNT(*) FROM users")->fetchColumn(),
        'posts'  => (int)db()->query("SELECT COUNT(*) FROM posts")->fetchColumn(),
        'admins' => (int)db()->query("SELECT COUNT(*) FROM users WHERE is_admin=1")->fetchColumn(),
        'likes'  => (int)db()->query("SELECT COUNT(*) FROM likes")->fetchColumn(),
    ];
    $users = db()->query("SELECT * FROM users ORDER BY id ASC")->fetchAll();
    $posts = db()->query(
        "SELECT p.*, u.username, u.name FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.id DESC"
    )->fetchAll();

    page_open('Moderation Console', 'admin');
    ?>
<div class="px-wrap-narrow" style="max-width:1000px">
  <div style="margin-bottom:22px">
    <div class="mono" style="font-size:0.74rem;letter-spacing:0.08em;text-transform:uppercase;color:var(--px-accent);font-weight:700;margin-bottom:6px">Internal · Editorial Staff Only</div>
    <h1 style="font-size:1.35rem;font-weight:800;letter-spacing:-0.02em">Moderation Console</h1>
    <p style="font-size:0.85rem;color:var(--px-ink-muted);margin-top:2px">Member directory, role management, and content moderation for ChatGram.</p>
  </div>

  <div class="px-explore-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:26px">
    <?php foreach ([['Members', $stats['users']], ['Published frames', $stats['posts']], ['Editorial staff', $stats['admins']], ['Total likes', $stats['likes']]] as [$lbl, $val]): ?>
    <div class="px-card px-card-pad" style="text-align:center">
      <div class="px-stat-val" style="font-size:1.5rem"><?= number_format($val) ?></div>
      <div class="px-stat-lbl"><?= h($lbl) ?></div>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="px-card" style="margin-bottom:26px">
    <div class="px-card-header">
      <span class="px-card-title">Member Directory</span>
      <span style="font-size:0.78rem;color:var(--px-ink-muted)"><?= count($users) ?> accounts</span>
    </div>
    <div style="padding:4px 18px 18px">
      <?php foreach ($users as $m): $self = (int)$m['id'] === (int)$me['id']; ?>
      <div class="px-kv-list" style="padding:14px 0;border-bottom:1px solid var(--px-border)">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div style="display:flex;align-items:center;gap:12px;min-width:0">
            <span class="avatar avatar-sm"><?= avatar_html($m['avatar'], $m['name']) ?></span>
            <div style="min-width:0">
              <div style="font-weight:700;font-size:0.9rem;display:flex;align-items:center;gap:6px">
                <?= h($m['name']) ?>
                <?php if ($m['is_admin']): ?><span class="px-badge px-badge-accent">Admin</span><?php endif; ?>
                <?php if ($m['is_verified']): ?><span class="px-verified" title="Verified"><?= px_icon('check', 9) ?></span><?php endif; ?>
              </div>
              <div class="mono" style="font-size:0.74rem;color:var(--px-ink-muted)">#<?= (int)$m['id'] ?> · @<?= h($m['username']) ?></div>
            </div>
          </div>
          <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap">
            <span style="font-size:0.8rem;color:var(--px-ink-2)"><?= h($m['email']) ?></span>
            <span style="font-size:0.76rem;color:var(--px-ink-muted)"><?= number_format((int)$m['followers']) ?> followers</span>
            <span style="font-size:0.76rem;color:var(--px-ink-muted)">Joined <?= date('M j, Y', strtotime($m['created_at'])) ?></span>
            <?php if (!$self): ?>
            <form method="POST" action="<?= url('admin/role') ?>" style="margin:0">
              <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
              <input type="hidden" name="user_id" value="<?= (int)$m['id'] ?>">
              <input type="hidden" name="role" value="<?= $m['is_admin'] ? 'user' : 'admin' ?>">
              <button type="submit" class="btn btn-secondary btn-sm"><?= $m['is_admin'] ? 'Revoke admin' : 'Grant admin' ?></button>
            </form>
            <?php else: ?>
            <span class="px-badge px-badge-neutral">You</span>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="px-card">
    <div class="px-card-header">
      <span class="px-card-title">Content Moderation</span>
      <span style="font-size:0.78rem;color:var(--px-ink-muted)"><?= count($posts) ?> frames</span>
    </div>
    <div style="padding:4px 18px 18px">
      <?php foreach ($posts as $p): ?>
      <div style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--px-border)">
        <img src="<?= h(post_image_url((string)($p['image'] ?? ''))) ?>" alt="" style="width:54px;height:54px;border-radius:10px;object-fit:cover;flex-shrink:0">
        <div style="flex:1;min-width:0">
          <div style="font-size:0.86rem;color:var(--px-ink);overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($p['content']) ?></div>
          <div class="mono" style="font-size:0.74rem;color:var(--px-ink-muted);margin-top:2px">#<?= (int)$p['id'] ?> · @<?= h($p['username']) ?> · <?= number_format((int)$p['likes']) ?> likes · <?= h(time_ago($p['created_at'])) ?></div>
        </div>
        <form method="POST" action="<?= url('admin/post/delete') ?>" style="margin:0" onsubmit="return confirm('Remove this post from the feed?')">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
          <button type="submit" class="btn btn-danger btn-sm">Remove</button>
        </form>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php
    page_close();
}
