<?php
function px_icon(string $name, int $size = 16): string {
    $s = $size;
    return match ($name) {
        'aperture' => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><circle cx=\"12\" cy=\"12\" r=\"9\"/><line x1=\"14.31\" y1=\"8\" x2=\"20.05\" y2=\"17.94\"/><line x1=\"9.69\" y1=\"8\" x2=\"21.17\" y2=\"8\"/><line x1=\"7.38\" y1=\"12\" x2=\"13.12\" y2=\"2.06\"/><line x1=\"9.69\" y1=\"16\" x2=\"3.95\" y2=\"6.06\"/><line x1=\"14.31\" y1=\"16\" x2=\"2.83\" y2=\"16\"/><line x1=\"16.62\" y1=\"12\" x2=\"10.88\" y2=\"21.94\"/></svg>",
        'feed'     => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"3\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/></svg>",
        'compass'  => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><circle cx=\"12\" cy=\"12\" r=\"10\"/><polygon points=\"16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76\"/></svg>",
        'user'     => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2\"/><circle cx=\"12\" cy=\"7\" r=\"4\"/></svg>",
        'settings' => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><circle cx=\"12\" cy=\"12\" r=\"3\"/><path d=\"M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.604.852.997 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z\"/></svg>",
        'search'   => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><circle cx=\"11\" cy=\"11\" r=\"8\"/><line x1=\"21\" y1=\"21\" x2=\"16.65\" y2=\"16.65\"/></svg>",
        'heart'    => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z\"/></svg>",
        'heart-filled' => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"currentColor\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z\"/></svg>",
        'share'    => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8\"/><polyline points=\"16 6 12 2 8 6\"/><line x1=\"12\" y1=\"2\" x2=\"12\" y2=\"15\"/></svg>",
        'upload'   => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4\"/><polyline points=\"17 8 12 3 7 8\"/><line x1=\"12\" y1=\"3\" x2=\"12\" y2=\"15\"/></svg>",
        'check'    => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"2.6\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><polyline points=\"20 6 9 17 4 12\"/></svg>",
        'shield'   => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z\"/></svg>",
        'camera'   => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z\"/><circle cx=\"12\" cy=\"13\" r=\"4\"/></svg>",
        'logout'   => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.8\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4\"/><polyline points=\"16 17 21 12 16 7\"/><line x1=\"21\" y1=\"12\" x2=\"9\" y2=\"12\"/></svg>",
        'comment'  => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M21 11.5a8.38 8.38 0 0 1-8.5 8.5 8.5 8.5 0 0 1-3.9-.9L3 21l1.9-5.6A8.5 8.5 0 0 1 12.5 3 8.38 8.38 0 0 1 21 11.5z\"/></svg>",
        'send'     => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><line x1=\"22\" y1=\"2\" x2=\"11\" y2=\"13\"/><polygon points=\"22 2 15 22 11 13 2 9 22 2\"/></svg>",
        'bookmark' => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z\"/></svg>",
        'plus-sq'  => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><rect x=\"3\" y=\"3\" width=\"18\" height=\"18\" rx=\"5\"/><line x1=\"12\" y1=\"8\" x2=\"12\" y2=\"16\"/><line x1=\"8\" y1=\"12\" x2=\"16\" y2=\"12\"/></svg>",
        'home'     => "<svg width=\"$s\" height=\"$s\" viewBox=\"0 0 24 24\" fill=\"none\" stroke=\"currentColor\" stroke-width=\"1.9\" stroke-linecap=\"round\" stroke-linejoin=\"round\"><path d=\"M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z\"/></svg>",
        default    => '',
    };
}

function page_open(string $title, string $active = '', string $extra = ''): void {
    $u = user();
    $fl = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    $q_val = isset($_GET['q']) ? h($_GET['q']) : '';
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= h($title) ?> — ChatGram</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Grand+Hotel&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= h(url('assets/styles.css')) ?>">
  <link rel="stylesheet" href="<?= h(url('assets/chatgram.css')) ?>">
  <?= $extra ?>
</head>
<body>
<header class="px-nav cg-nav">
  <div class="px-nav-inner">
    <a href="<?= url() ?>" class="px-brand cg-brand">
      <span>ChatGram</span>
    </a>

    <nav class="px-nav-links" aria-label="Primary">
      <a href="<?= url() ?>" class="px-nav-link <?= $active === 'home' ? 'active' : '' ?>">
        <?= px_icon('feed', 15) ?>
        <span>Feed</span>
      </a>
      <a href="<?= url('explore') ?>" class="px-nav-link <?= $active === 'explore' ? 'active' : '' ?>">
        <?= px_icon('compass', 15) ?>
        <span>Explore</span>
      </a>
      <?php if ($u): ?>
      <a href="<?= url('profile/' . $u['id']) ?>" class="px-nav-link <?= $active === 'profile' ? 'active' : '' ?>">
        <?= px_icon('user', 15) ?>
        <span>Profile</span>
      </a>
      <a href="<?= url('settings') ?>" class="px-nav-link <?= $active === 'settings' ? 'active' : '' ?>">
        <?= px_icon('settings', 15) ?>
        <span>Settings</span>
      </a>
      <?php if (!empty($u['is_admin'])): ?>
      <a href="<?= url('admin') ?>" class="px-nav-link <?= $active === 'admin' ? 'active' : '' ?>">
        <?= px_icon('shield', 15) ?>
        <span>Console</span>
      </a>
      <?php endif; ?>
      <?php endif; ?>
    </nav>

    <form action="<?= url('explore') ?>" method="GET" class="px-nav-search">
      <?= px_icon('search', 14) ?>
      <input type="search" name="q" value="<?= $q_val ?>" placeholder="Search creators or styles..." aria-label="Search creators">
    </form>

    <div class="px-nav-actions">
      <?php if ($u): ?>
        <a href="<?= url('profile/' . $u['id']) ?>" class="px-user-chip" title="Signed in as @<?= h($u['username']) ?>">
          <span class="avatar avatar-xs"><?= avatar_html($u['avatar'], $u['name']) ?></span>
          <span>@<?= h($u['username']) ?></span>
        </a>
        <form method="POST" action="<?= url('logout') ?>" style="margin:0">
          <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
          <button type="submit" class="btn btn-secondary btn-sm" title="Sign out">
            <?= px_icon('logout', 14) ?>
            <span>Sign out</span>
          </button>
        </form>
      <?php else: ?>
        <a href="<?= url('login') ?>" class="btn btn-ghost btn-sm">Sign in</a>
        <a href="<?= url('register') ?>" class="btn btn-primary btn-sm">Get started</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main class="px-main">
<?php if ($fl): ?>
<div class="px-flash-wrap">
  <?php foreach ($fl as [$t, $m]): ?>
  <div class="px-flash px-flash-<?= h($t) ?>">
    <span><?= h($m) ?></span>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
<?php
}

function page_close(bool $minimal_footer = false): void {
    ?>
</main>
<?php if (!$minimal_footer): ?>
<footer class="px-footer">
  <div class="px-footer-inner">
    <div style="display:flex;align-items:center;gap:10px">
      <span style="font-weight:700;color:var(--px-ink)">ChatGram</span>
      <span>·</span>
      <span>Visual Stories &amp; Creative Portfolios</span>
    </div>
    <div class="px-footer-links">
      <a href="<?= url() ?>">Feed</a>
      <a href="<?= url('explore') ?>">Creators</a>
      <a href="<?= url('settings') ?>">Account Settings</a>
    </div>
  </div>
</footer>
<?php endif; ?>
<div id="px-toast" class="px-toast" role="status" aria-live="polite"></div>
<script>
function pxToast(msg) {
  var el = document.getElementById('px-toast');
  if (!el) return;
  el.textContent = msg;
  el.classList.add('show');
  clearTimeout(window._pxToastT);
  window._pxToastT = setTimeout(function () { el.classList.remove('show'); }, 2400);
}

function pxCopyLink(url) {
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(url).then(function () { pxToast('Profile link copied to clipboard'); });
  } else {
    pxToast('Link ready: ' + url);
  }
}

var CG_HEART_FILLED = '<?= addslashes(px_icon('heart-filled', 24)) ?>';
var CG_HEART = '<?= addslashes(px_icon('heart', 24)) ?>';

function cgToggleLike(postId, forceLike) {
  var proxy = document.querySelector('.js-like-proxy[data-post="' + postId + '"]');
  var form = document.getElementById('likeform-' + postId);
  if (!proxy || !form) return;
  if (forceLike && proxy.classList.contains('liked')) { cgHeartPop(postId); return; }
  var article = proxy.closest('.cg-post');
  var countEl = article ? article.querySelector('.js-like-count') : null;
  var iconEl = proxy.querySelector('.js-like-icon');
  fetch(form.action, {
    method: 'POST',
    body: new FormData(form),
    headers: { 'X-Requested-With': 'fetch' }
  }).then(function (r) { return r.json(); }).then(function (data) {
    if (data.redirect) { window.location.href = data.redirect; return; }
    if (!data.ok) return;
    proxy.classList.toggle('liked', !!data.liked);
    if (countEl) countEl.textContent = Number(data.likes).toLocaleString();
    if (iconEl) iconEl.innerHTML = data.liked ? CG_HEART_FILLED : CG_HEART;
    if (data.liked) cgHeartPop(postId);
  }).catch(function () {});
}

function cgQuickLike(postId) { cgToggleLike(postId, true); }

function cgHeartPop(postId) {
  var proxy = document.querySelector('.js-like-proxy[data-post="' + postId + '"]');
  var media = proxy ? proxy.closest('.cg-post').querySelector('.cg-post-media') : null;
  if (!media) return;
  var h = document.createElement('div');
  h.className = 'cg-heart-pop';
  h.innerHTML = CG_HEART_FILLED;
  media.appendChild(h);
  setTimeout(function () { h.remove(); }, 900);
}

document.addEventListener('click', function (e) {
  var b = e.target.closest ? e.target.closest('.js-like-proxy') : null;
  if (!b) return;
  e.preventDefault();
  cgToggleLike(parseInt(b.dataset.post, 10), false);
});
</script>
</body>
</html>
<?php
}

function render_post(array $p, array $liked_map = []): void {
    $is_liked = !empty($liked_map[(int)$p['id']]);
    $profile_url = url('profile/' . (int)$p['user_id']);
    $loc = trim((string)($p['location'] ?? ''));
    ?>
<article class="cg-post">
  <header class="cg-post-head">
    <a href="<?= $profile_url ?>" class="cg-post-author">
      <span class="cg-ring"><span class="avatar avatar-sm"><?= avatar_html($p['avatar'], $p['name']) ?></span></span>
      <span class="cg-post-id">
        <span class="cg-uname">
          <?= h($p['username']) ?>
          <?php if (!empty($p['is_verified']) || !empty($p['is_admin'])): ?><span class="cg-verified" title="Verified"><?= px_icon('check', 8) ?></span><?php endif; ?>
        </span>
        <?php if ($loc !== ''): ?><span class="cg-loc"><?= h($loc) ?></span><?php endif; ?>
      </span>
    </a>
    <button type="button" class="cg-more" aria-label="More">&#8943;</button>
  </header>

  <div class="cg-post-media" ondblclick="cgQuickLike(<?= (int)$p['id'] ?>)">
    <img src="<?= h(post_image_url((string)($p['image'] ?? ''))) ?>" alt="Post by @<?= h($p['username']) ?>" loading="lazy">
  </div>

  <form method="POST" action="<?= url('post/like') ?>" class="js-like-form cg-like-form" id="likeform-<?= (int)$p['id'] ?>" style="margin:0">
    <input type="hidden" name="_csrf" value="<?= h(csrf_token()) ?>">
    <input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>">
  </form>

  <div class="cg-actions">
    <div class="cg-actions-left">
      <button type="button" class="cg-icon-btn js-like-proxy <?= $is_liked ? 'liked' : '' ?>" data-post="<?= (int)$p['id'] ?>" aria-label="Like">
        <span class="js-like-icon"><?= px_icon($is_liked ? 'heart-filled' : 'heart', 24) ?></span>
      </button>
      <a href="<?= $profile_url ?>" class="cg-icon-btn" aria-label="Comment"><?= px_icon('comment', 23) ?></a>
      <button type="button" class="cg-icon-btn" aria-label="Share" onclick="pxCopyLink(window.location.origin + '<?= h($profile_url) ?>')"><?= px_icon('send', 22) ?></button>
    </div>
    <button type="button" class="cg-icon-btn" aria-label="Save"><?= px_icon('bookmark', 23) ?></button>
  </div>

  <div class="cg-post-body">
    <div class="cg-likes"><span class="js-like-count"><?= number_format((int)$p['likes']) ?></span> likes</div>
    <p class="cg-caption"><a href="<?= $profile_url ?>" class="cg-caption-user"><?= h($p['username']) ?></a> <?= h($p['content']) ?></p>
    <div class="cg-time"><?= h(time_ago($p['created_at'])) ?> ago</div>
  </div>
</article>
<?php
}
