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
    $rel === '/install'        && $method === 'POST' => action_install(),

    $rel === '/'                                         => page_home(),
    $rel === '/explore'                                  => page_explore(),
    (bool)preg_match('#^/profile/(\d+)$#', $rel, $m)     => page_profile((int)$m[1]),
    $rel === '/settings'                                 => page_settings(),
    $rel === '/login'                                    => page_login(),
    $rel === '/register'                                 => page_register(),
    $rel === '/install'                                  => page_install(),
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

    $sql = "SELECT p.*, u.name, u.username, u.avatar, u.is_admin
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
<div class="px-wrap">
  <div class="px-feed-grid">
    <!-- PRIMARY FEED -->
    <div>
      <div class="px-toolbar">
        <div>
          <h1 style="font-size:1.25rem;font-weight:800;letter-spacing:-0.02em">Community Stream</h1>
          <p style="font-size:0.82rem;color:var(--px-ink-muted);margin-top:2px">Curated photography, visual studies, and studio notes</p>
        </div>
        <div class="px-tabs" role="tablist">
          <a href="<?= url('?filter=all') ?>" class="px-tab <?= $filter === 'all' ? 'active' : '' ?>">Recent</a>
          <a href="<?= url('?filter=editorial') ?>" class="px-tab <?= $filter === 'editorial' ? 'active' : '' ?>">Editorial</a>
          <a href="<?= url('?filter=popular') ?>" class="px-tab <?= $filter === 'popular' ? 'active' : '' ?>">Popular</a>
        </div>
      </div>

      <?php if ($u): ?>
      <div class="px-card px-composer">
        <form method="POST" action="<?= url('post/create') ?>">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <div class="px-composer-row">
            <span class="avatar avatar-sm"><?= avatar_html($u['avatar'], $u['name']) ?></span>
            <div style="flex:1">
              <textarea name="content" maxlength="500" placeholder="Share a studio note, camera study, or work in progress..." required></textarea>
              <div class="px-composer-footer">
                <div style="display:flex;align-items:center;gap:8px">
                  <label for="shot-select" style="font-size:0.76rem;font-weight:600;color:var(--px-ink-muted)">Frame:</label>
                  <select id="shot-select" name="shot" class="px-input" style="width:auto;padding:5px 10px;font-size:0.8rem">
                    <?php foreach (SHOT_CATALOG as $k => $meta): ?>
                    <option value="<?= h($k) ?>"><?= h($meta['label']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Publish frame</button>
              </div>
            </div>
          </div>
        </form>
      </div>
      <?php endif; ?>

      <?php if ($posts): ?>
        <?php foreach ($posts as $p) render_post($p, $liked_map); ?>
      <?php else: ?>
        <div class="px-card px-card-pad" style="text-align:center;padding:48px 24px">
          <p style="font-weight:600;margin-bottom:4px">No frames in this view yet</p>
          <p style="font-size:0.85rem;color:var(--px-ink-muted)">Switch tabs or explore creators to see more work.</p>
        </div>
      <?php endif; ?>
    </div>

    <!-- RIGHT SIDEBAR -->
    <aside class="px-sidebar">
      <?php if ($u): ?>
      <div class="px-card px-card-pad">
        <div style="display:flex;align-items:center;gap:14px">
          <a href="<?= url('profile/' . $u['id']) ?>" class="avatar avatar-lg"><?= avatar_html($u['avatar'], $u['name']) ?></a>
          <div style="min-width:0">
            <div style="font-weight:800;font-size:1rem;display:flex;align-items:center;gap:5px">
              <span><?= h($u['name']) ?></span>
              <?php if ($u['is_admin']): ?><span class="px-verified"><?= px_icon('check', 9) ?></span><?php endif; ?>
            </div>
            <div style="font-size:0.8rem;color:var(--px-ink-muted)">@<?= h($u['username']) ?></div>
          </div>
        </div>
        <?php if ($u['bio']): ?>
        <p style="font-size:0.82rem;color:var(--px-ink-2);margin-top:12px;line-height:1.5"><?= h($u['bio']) ?></p>
        <?php endif; ?>
        <div class="px-stat-strip">
          <div>
            <div class="px-stat-val"><?= number_format((int)$u['followers']) ?></div>
            <div class="px-stat-lbl">Followers</div>
          </div>
          <div>
            <div class="px-stat-val"><?= number_format((int)$u['following']) ?></div>
            <div class="px-stat-lbl">Following</div>
          </div>
        </div>
        <div style="display:flex;gap:8px;margin-top:16px">
          <a href="<?= url('profile/' . $u['id']) ?>" class="btn btn-secondary btn-sm" style="flex:1">View profile</a>
          <a href="<?= url('settings') ?>" class="btn btn-primary btn-sm" style="flex:1">Edit photo</a>
        </div>
      </div>
      <?php else: ?>
      <div class="px-card px-card-pad">
        <div style="font-family:var(--px-font-serif);font-size:1.5rem;line-height:1.2;margin-bottom:8px">A quieter place for visual work.</div>
        <p style="font-size:0.84rem;color:var(--px-ink-2);margin-bottom:16px">Sign in to publish frames, manage your studio profile, and connect with photographers and designers.</p>
        <div style="display:flex;flex-direction:column;gap:8px">
          <a href="<?= url('login') ?>" class="btn btn-primary btn-block">Sign in</a>
          <a href="<?= url('register') ?>" class="btn btn-secondary btn-block">Create account</a>
        </div>
      </div>
      <?php endif; ?>

      <div class="px-card">
        <div class="px-card-header">
          <span class="px-card-title">Featured Creators</span>
          <a href="<?= url('explore') ?>" style="font-size:0.78rem;color:var(--px-ink-muted)">See all</a>
        </div>
        <?php foreach ($creators as $ou): ?>
        <div class="px-creator-row">
          <a href="<?= url('profile/' . $ou['id']) ?>" class="avatar avatar-sm"><?= avatar_html($ou['avatar'], $ou['name']) ?></a>
          <div style="flex:1;min-width:0">
            <div style="font-weight:600;font-size:0.84rem;display:flex;align-items:center;gap:4px">
              <a href="<?= url('profile/' . $ou['id']) ?>" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= h($ou['name']) ?></a>
              <?php if ($ou['is_admin']): ?><span class="px-verified"><?= px_icon('check', 9) ?></span><?php endif; ?>
            </div>
            <div style="font-size:0.74rem;color:var(--px-ink-muted)">@<?= h($ou['username']) ?> · <?= number_format((int)$ou['followers']) ?></div>
          </div>
          <a href="<?= url('profile/' . $ou['id']) ?>" class="btn btn-secondary btn-sm">View</a>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="px-card">
        <div class="px-card-header">
          <span class="px-card-title">Disciplines</span>
        </div>
        <div class="px-tag-cloud">
          <a href="<?= url('explore?q=architectural') ?>" class="px-tag-pill">Architecture</a>
          <a href="<?= url('explore?q=35mm') ?>" class="px-tag-pill">35mm Film</a>
          <a href="<?= url('explore?q=minimal') ?>" class="px-tag-pill">Minimalism</a>
          <a href="<?= url('explore?q=typographic') ?>" class="px-tag-pill">Typography</a>
          <a href="<?= url('explore?q=shader') ?>" class="px-tag-pill">Creative Code</a>
        </div>
      </div>
    </aside>
  </div>
</div>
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
        "SELECT p.*, u.name, u.username, u.avatar, u.is_admin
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

    $changed_by = null;
    if (!empty($target['avatar_changed_by']) && (int)$target['avatar_changed_by'] !== (int)$target['id']) {
        $changed_by = fresh_user((int)$target['avatar_changed_by']);
    }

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
        <?php if ($changed_by): ?>
          <span class="px-badge px-badge-warning" title="Avatar was modified by a different user session">
            Photo updated by @<?= h($changed_by['username']) ?>
          </span>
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
      <p style="font-size:0.84rem;color:var(--px-ink-muted);margin-top:2px">Photographers, creative technologists, and studios on Pixora</p>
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
          <?= $ou['bio'] ? h($ou['bio']) : 'Pixora community member.' ?>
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

    $changed_by_user = null;
    if (!empty($u['avatar_changed_by'])) {
        $changed_by_user = fresh_user((int)$u['avatar_changed_by']);
    }
    $external_change = $changed_by_user && ((int)$changed_by_user['id'] !== (int)$u['id']);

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
          <input type="hidden" name="user_id" id="avatar-uid" value="<?= (int)$u['id'] ?>">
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
            <span>or choose a studio avatar</span>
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
          <div style="display:flex;justify-content:flex-end">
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
            <span style="color:var(--px-ink-muted)">Last avatar update</span>
            <?php if ($external_change): ?>
              <span class="px-badge px-badge-warning">Modified by @<?= h($changed_by_user['username']) ?> (ID #<?= (int)$changed_by_user['id'] ?>)</span>
            <?php elseif ($changed_by_user): ?>
              <span class="px-badge px-badge-success">Verified owner (@<?= h($changed_by_user['username']) ?>)</span>
            <?php else: ?>
              <span class="px-badge px-badge-neutral">Default studio avatar</span>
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
      <span class="mono" style="font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:rgba(255,255,255,0.6)">Pixora Journal · Vol. 14</span>
      <span class="mono" style="font-size:0.78rem;color:rgba(255,255,255,0.6)">Curated Visuals</span>
    </div>

    <div>
      <div class="px-auth-artwork">
        <img src="<?= h(url('assets/shots/s01.svg')) ?>" alt="Olympic Dusk">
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
      <h1 style="font-size:1.5rem;font-weight:800;letter-spacing:-0.025em;margin-bottom:6px">Sign in to Pixora</h1>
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

      <div class="px-sandbox-note">
        <div>
          <div style="font-weight:600;color:var(--px-ink)">Member sandbox</div>
          <div class="mono" style="font-size:0.73rem;color:var(--px-ink-muted)">student@pixora.lab / student123</div>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" onclick="fillStudentCreds()">Auto-fill</button>
      </div>
    </div>
  </div>
</div>
<script>
function fillStudentCreds() {
  document.getElementById('login-email').value = 'student@pixora.lab';
  document.getElementById('login-password').value = 'student123';
}
</script>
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
      <span class="mono" style="font-size:0.78rem;letter-spacing:0.06em;text-transform:uppercase;color:rgba(255,255,255,0.6)">Pixora Studio</span>
      <span class="mono" style="font-size:0.78rem;color:rgba(255,255,255,0.6)">Join Community</span>
    </div>

    <div>
      <div class="px-auth-artwork">
        <img src="<?= h(url('assets/shots/s02.svg')) ?>" alt="Architectural Courtyard">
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
      <p style="font-size:0.86rem;color:var(--px-ink-muted);margin-bottom:22px">Set up your Pixora profile in a few seconds.</p>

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

function page_install(): void {
    page_open('Reset Environment');
    ?>
<div class="px-wrap-narrow" style="max-width:440px;padding-top:56px">
  <div class="px-card px-card-pad" style="text-align:center">
    <h1 style="font-size:1.15rem;font-weight:800;margin-bottom:8px">Reset Environment Data</h1>
    <p style="color:var(--px-ink-muted);margin-bottom:22px;font-size:0.86rem">
      Restores the initial user accounts, profile pictures, and community posts to a clean default state.
    </p>
    <form method="POST" action="<?= url('install') ?>">
      <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
      <button type="submit" class="btn btn-danger btn-lg btn-block">Reset database</button>
    </form>
    <a href="<?= url() ?>" class="btn btn-secondary btn-block" style="margin-top:10px">Cancel</a>
  </div>
</div>
<?php
    page_close();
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
        flash('success', 'Welcome to Pixora, ' . $name . '.');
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
 * POST /profile/avatar — params: user_id, avatar/photo, _csrf
 *
 * INTENTIONAL LAB VULNERABILITY (CWE-639 / Improper Access Control):
 * Although authentication (require_login) and CSRF protection (verify_csrf) are enforced,
 * $target_uid is read from the client-submitted POST body without checking ownership:
 *
 *   if ($target_uid !== (int)$u['id']) { http_response_code(403); die('Forbidden'); }
 *
 * Properly enforcing authorization requires either verifying $target_uid === (int)$u['id']
 * or ignoring $_POST['user_id'] and deriving the target strictly from $_SESSION['uid'].
 */
function action_update_avatar(): void {
    $u = require_login();
    verify_csrf();

    $target_uid = (int)($_POST['user_id'] ?? 0);
    $avatar = (string)($_POST['avatar'] ?? '');
    $legacy_avatars = ['🐱','🐻','🦊','🐼','🦁','🐸','🦄','🐺','🐯','🦋','🌟','🔥','👾','🎭','🌈','💎'];

    if (!empty($_FILES['photo']['name']) && (int)($_FILES['photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $avatar = save_avatar_upload($_FILES['photo']);
        if ($avatar === '') {
            flash('error', 'Please upload a valid image (PNG, JPG, GIF, or WEBP up to 2 MB).');
            redirect('settings');
        }
    } elseif (!in_array($avatar, AVATARS, true) && !in_array($avatar, $legacy_avatars, true)) {
        flash('error', 'Invalid avatar selection.');
        redirect('settings');
    }

    $st = db()->prepare("SELECT id, name FROM users WHERE id=?");
    $st->execute([$target_uid]);
    $target = $st->fetch();
    if (!$target) {
        flash('error', 'Target user not found.');
        redirect('settings');
    }

    db()->prepare("UPDATE users SET avatar=?, avatar_changed_by=? WHERE id=?")
        ->execute([$avatar, (int)$u['id'], $target_uid]);

    flash('success', 'Profile picture updated.');
    redirect('settings');
}

/*
 * POST /profile/bio — Properly authorized update bound strictly to session user $u['id'].
 */
function action_update_bio(): void {
    $u = require_login();
    verify_csrf();

    $name = trim($_POST['name'] ?? $u['name']);
    $bio = trim($_POST['bio'] ?? '');
    if ($name === '' || strlen($name) > 100) {
        flash('error', 'Display name must be between 1 and 100 characters.');
        redirect('settings');
    }
    if (strlen($bio) > 255) {
        flash('error', 'Bio cannot exceed 255 characters.');
        redirect('settings');
    }

    db()->prepare("UPDATE users SET name=?, bio=? WHERE id=?")
        ->execute([$name, $bio, (int)$u['id']]);
    flash('success', 'Profile details updated.');
    redirect('settings');
}

function action_create_post(): void {
    $u = require_login();
    verify_csrf();

    $content = trim($_POST['content'] ?? '');
    $shot = (string)($_POST['shot'] ?? 's01');
    if ($content === '' || strlen($content) > 500) {
        flash('error', 'Post caption must be between 1 and 500 characters.');
        redirect('');
    }
    if (!isset(SHOT_CATALOG[$shot])) {
        $shot = 's01';
    }

    db()->prepare("INSERT INTO posts(user_id, content, image_emoji, likes) VALUES(?,?,?,0)")
        ->execute([(int)$u['id'], $content, $shot]);

    flash('success', 'Frame published to the feed.');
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

function action_install(): void {
    install_schema(db(), true);
    $_SESSION = [];
    flash('success', 'Environment database reset to clean defaults.');
    redirect('login');
}
