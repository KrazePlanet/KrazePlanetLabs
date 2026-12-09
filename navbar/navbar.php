<?php
// navbar.php - KrazePlanet header: brand, menu links and the account menu
require_once __DIR__ . '/../config/sso.php';
require_once __DIR__ . '/../config/labs.php'; // KRAZE_LAB_TRACKS for the "Labs" menu
startKrazeSession();

$current_page = basename($_SERVER['PHP_SELF']);
// Which lab track the home page is showing (highlights it in the "Labs" menu)
$navTrack = $current_page === 'index.php' ? krazeCurrentTrack() : null;

// Account details come from the session (filled at sign-in from the central login server).
$user_email_display = $_SESSION['user_email'] ?? 'trainee@krazeplanet.com';
$user_avatar = !empty($_SESSION['avatar']) ? $_SESSION['avatar'] : ('https://api.dicebear.com/7.x/adventurer/svg?seed=' . urlencode($_SESSION['username'] ?? 'User'));

$baseDomain = getKrazeBaseDomain();
?>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<style>
  /* The off-screen slide-in menu drawer must not create horizontal page scroll.
     overflow-x: clip prevents the scrollbar without breaking the sticky navbar. */
  html { overflow-x: clip; }

  /* Unified platform background: every page that includes this navbar matches the home page.
     Explicit ellipse size so the top glow looks the same at every screen width. */
  body {
    background: radial-gradient(ellipse 1400px 760px at 50% 0%, #1e293b 0%, #0f172a 58%, #090d16 100%) !important;
    background-attachment: fixed !important;
    background-color: #090d16 !important;
  }

  /* Brand lockup (matches programs.krazeplanet.com): logo + Kraze<em>Planet</em> + tagline */
  .kp-brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: #f1f5f9;
    flex-shrink: 0;
  }

  .kp-brand:hover {
    color: #f1f5f9;
  }

  /* The logo PNG has generous transparent padding, so let it overflow its box */
  .kp-brand-logo {
    position: relative;
    flex-shrink: 0;
    width: 44px;
    height: 44px;
  }

  .kp-brand-logo img {
    position: absolute;
    inset: -12px;
    width: 68px;
    height: 68px;
    max-width: none;
    filter: drop-shadow(0 0 8px rgba(139, 124, 246, 0.25));
    transition: transform 0.4s ease;
  }

  .kp-brand:hover .kp-brand-logo img {
    transform: rotate(-8deg) scale(1.05);
  }

  .kp-brand-text {
    display: flex;
    flex-direction: column;
    line-height: 1.15;
  }

  .kp-brand-name {
    font-family: 'Space Grotesk', 'Inter', -apple-system, 'Segoe UI', Arial, sans-serif;
    font-size: 21px;
    font-weight: 700;
    letter-spacing: -0.01em;
  }

  .kp-brand-name em {
    font-style: normal;
    background: linear-gradient(135deg, #8b7cf6 0%, #b3a8ff 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
  }

  .kp-brand-tag {
    margin-top: 3px;
    font-size: 11px;
    letter-spacing: 0.02em;
    color: #8d94a1;
  }

  @media (max-width: 400px) {
    .kp-brand-tag {
      display: none;
    }
    .kp-brand-name {
      font-size: 18px;
    }
  }

  /* Authoritative navbar look for every page (the nav element uses .vexium-navbar) */
  .krazeplanet-navbar,
  .vexium-navbar.navbar {
    background: rgba(15, 23, 42, 0.92) !important;
    backdrop-filter: blur(20px) !important;
    -webkit-backdrop-filter: blur(20px) !important;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
    border-top: none !important;
    padding: 0.75rem 0 !important;
    z-index: 1030;
  }
  /* Strip any page-specific decoration (e.g. gradient top line) from the shared navbar */
  .vexium-navbar.navbar::before,
  .vexium-navbar.navbar::after {
    display: none !important;
  }

  /* Plain text links: no box, background or border */
  .nav-pill-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }

  .nav-pill-link {
    color: #cbd5e1 !important;
    font-size: 0.95rem;
    font-weight: 500;
    padding: 6px 14px !important;
    border-radius: 0;
    text-decoration: none;
    transition: color 0.2s ease-in-out;
    display: inline-flex;
    align-items: center;
  }

  .nav-pill-link:hover {
    color: #ffffff !important;
  }

  .nav-pill-link.active {
    color: #ffffff !important;
    font-weight: 600;
  }

  /* Login looks like the other plain-text navbar links */
  .btn-vexium-login {
    background: none !important;
    border: none !important;
    box-shadow: none !important;
    color: #cbd5e1 !important;
    font-family: inherit;
    font-weight: 500;
    font-size: 0.95rem;
    line-height: inherit;
    padding: 6px 14px !important;
    border-radius: 0;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: color 0.2s ease-in-out;
    cursor: pointer;
    user-select: none;
  }

  .btn-vexium-login:hover,
  .btn-vexium-login:focus {
    color: #ffffff !important;
  }

  /* Visitors: one "Login" button (the login page also has "Create an account") */
  .btn-nav-login {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #0284c7;
    color: #ffffff !important;
    font-weight: 600;
    font-size: 0.92rem;
    padding: 7px 16px;
    border-radius: 9px;
    text-decoration: none;
    white-space: nowrap;
    transition: background 0.15s ease;
  }

  .btn-nav-login:hover,
  .btn-nav-login:focus {
    background: #0ea5e9;
  }

  /* Profile Avatar Trigger Button */
  .btn-avatar-nav-trigger {
    background: transparent;
    border: none;
    padding: 0;
    position: relative;
    cursor: pointer;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.2s ease;
  }

  .btn-avatar-nav-trigger:hover, .btn-avatar-nav-trigger[aria-expanded="true"] {
    transform: scale(1.08);
  }

  .navbar-user-avatar {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    object-fit: cover;
    background: #1e293b;
    border: 2px solid rgba(56, 189, 248, 0.45);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.5), 0 0 12px rgba(56, 189, 248, 0.3);
    transition: all 0.2s ease;
  }

  .btn-avatar-nav-trigger:hover .navbar-user-avatar {
    border-color: #38bdf8;
    box-shadow: 0 0 16px rgba(56, 189, 248, 0.6);
  }

  /* Dropdown Menus matching Screenshot 1 */
  .custom-nav-dropdown {
    background: #0f172a !important;
    border: 1px solid rgba(255, 255, 255, 0.12) !important;
    border-radius: 14px !important;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.75), 0 0 0 1px rgba(56, 189, 248, 0.06) !important;
    padding: 6px !important;
    min-width: 240px !important;
    margin-top: 10px !important;
  }

  /* Who is signed in, at the top of the avatar menu */
  .nav-menu-user { display: flex; align-items: center; gap: 12px; padding: 10px 10px 12px; margin-bottom: 4px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); }
  .nav-menu-user img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: #1e293b; border: 2px solid rgba(56, 189, 248, 0.5); flex-shrink: 0; }
  .nav-menu-user .nm-name { color: #fff; font-weight: 700; font-size: 14.5px; line-height: 1.25; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .nav-menu-user .nm-sub { color: #64748b; font-size: 12px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 170px; }
  .nav-menu-user > div { min-width: 0; }
  .custom-nav-dropdown .dropdown-divider { border-color: rgba(255, 255, 255, 0.08) !important; opacity: 1; margin: 6px 4px !important; }

  .custom-nav-dropdown .dropdown-item {
    color: #cbd5e1 !important;
    font-size: 14px !important;
    font-weight: 500 !important;
    padding: 9px 12px !important;
    border-radius: 9px !important;
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    transition: all 0.15s ease !important;
  }

  .custom-nav-dropdown .dropdown-item i {
    font-size: 16px !important;
    color: #94a3b8 !important;
    width: 18px !important;
    text-align: center !important;
    transition: color 0.15s ease !important;
  }

  .custom-nav-dropdown .dropdown-item:hover {
    background: rgba(56, 189, 248, 0.12) !important;
    color: #ffffff !important;
  }

  .custom-nav-dropdown .dropdown-item:hover i {
    color: #38bdf8 !important;
  }

  .custom-nav-dropdown .dropdown-item.text-danger:hover {
    background: rgba(239, 68, 68, 0.15) !important;
    color: #f87171 !important;
  }

  .custom-nav-dropdown .dropdown-item.text-danger:hover i {
    color: #f87171 !important;
  }

  /* "Labs" menu: Web App Security / API Security */
  .nav-labs-toggle { background: none; border: none; cursor: pointer; gap: 6px; }
  .nav-labs-toggle .bi-chevron-down { font-size: 0.7rem; transition: transform 0.2s ease; }
  .nav-labs-toggle[aria-expanded="true"] .bi-chevron-down { transform: rotate(180deg); }
  .nav-labs-menu { min-width: 370px !important; padding: 8px !important; }
  .nav-labs-menu .nl-head { padding: 6px 10px 8px; font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: #64748b; }
  .nav-labs-menu li + li { margin-top: 4px; }
  /* Each track has its own accent (--acc), set inline from KRAZE_LAB_TRACKS */
  .nav-labs-menu .dropdown-item.nl-item {
    display: flex !important; align-items: center !important; gap: 14px !important;
    padding: 10px 12px 10px 10px !important; border-radius: 12px !important;
    border: 1px solid transparent; white-space: normal;
  }
  .nav-labs-menu .nl-icon {
    width: 40px; height: 40px; flex-shrink: 0; border-radius: 11px; display: grid; place-items: center;
    background: color-mix(in srgb, var(--acc) 14%, transparent);
    border: 1px solid color-mix(in srgb, var(--acc) 30%, transparent);
    transition: background 0.15s ease;
  }
  .nav-labs-menu .nl-item .nl-icon i,
  .nav-labs-menu .nl-item:hover .nl-icon i { color: var(--acc) !important; font-size: 18px !important; width: auto !important; }
  .nav-labs-menu .nl-text { flex: 1; min-width: 0; }
  .nav-labs-menu .nl-name { display: block; color: #e2e8f0; font-size: 14.5px; font-weight: 600; line-height: 1.3; }
  .nav-labs-menu .nl-desc { display: block; color: #7c8798; font-size: 12.5px; font-weight: 400; margin-top: 2px; }
  .nav-labs-menu .nl-count {
    flex-shrink: 0; font-size: 11.5px; font-weight: 600; color: #94a3b8; font-variant-numeric: tabular-nums;
    padding: 3px 9px; border-radius: 999px; background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.08);
  }
  .nav-labs-menu .nl-item:hover { background: rgba(255, 255, 255, 0.045) !important; }
  .nav-labs-menu .nl-item:hover .nl-name { color: #fff; }
  .nav-labs-menu .nl-item:hover .nl-icon { background: color-mix(in srgb, var(--acc) 22%, transparent); }
  /* The track you're on */
  .nav-labs-menu .nl-item.active,
  .nav-labs-menu .nl-item.active:hover {
    background: color-mix(in srgb, var(--acc) 8%, transparent) !important;
    border-color: color-mix(in srgb, var(--acc) 28%, transparent);
  }
  .nav-labs-menu .nl-item.active .nl-name { color: #fff; }
  .nav-labs-menu .nl-item.active .nl-count {
    color: var(--acc); background: color-mix(in srgb, var(--acc) 12%, transparent); border-color: color-mix(in srgb, var(--acc) 30%, transparent);
  }
  /* Invisible bridge over the gap above the menu, so moving the mouse down to it doesn't close it */
  .nav-labs-menu::before { content: ''; position: absolute; left: 0; right: 0; top: -14px; height: 14px; }

  @media (max-width: 1199.98px) {
    .nav-labs-toggle { width: 100%; justify-content: space-between; }
    .nav-labs-menu { position: static !important; transform: none !important; margin: 4px 0 6px !important; min-width: 0 !important; box-shadow: none !important; }
  }

  /* Below 1200px the menu is a drawer that slides in from the right */
  .vexium-navbar .navbar-toggler {
    border-radius: 0;
  }

  .vexium-navbar .navbar-toggler:focus {
    box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.45);
  }

  .nav-drawer-header,
  .nav-drawer-backdrop {
    display: none;
  }

  @media (max-width: 1199.98px) {
    /* backdrop-filter would trap the fixed drawer inside the navbar box.
       Same selector as the desktop rule above so this one actually wins. */
    .vexium-navbar,
    .vexium-navbar.navbar {
      backdrop-filter: none !important;
      -webkit-backdrop-filter: none !important;
      background: rgba(15, 23, 42, 0.97) !important;
    }

    body.nav-drawer-open .vexium-navbar {
      z-index: 1050;
    }

    body.nav-drawer-open {
      overflow: hidden;
    }

    .nav-drawer-backdrop {
      display: block;
      position: fixed;
      inset: 0;
      background: rgba(3, 7, 15, 0.6);
      backdrop-filter: blur(2px);
      -webkit-backdrop-filter: blur(2px);
      opacity: 0;
      visibility: hidden;
      transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    body.nav-drawer-open .nav-drawer-backdrop {
      opacity: 1;
      visibility: visible;
    }

    .vexium-navbar .navbar-collapse {
      display: flex !important;
      flex-direction: column;
      align-items: stretch;
      position: fixed;
      top: 0;
      right: 0;
      bottom: 0;
      width: min(300px, 85vw);
      padding: 0 14px 20px;
      background: rgba(11, 19, 36, 0.99);
      border-left: 1px solid rgba(255, 255, 255, 0.08);
      box-shadow: -8px 0 30px rgba(0, 0, 0, 0.55);
      overflow-y: auto;
      transform: translateX(105%);
      visibility: hidden;
      transition: transform 0.28s ease, visibility 0.28s ease;
    }

    .vexium-navbar .navbar-collapse.show {
      transform: translateX(0);
      visibility: visible;
    }

    /* No slide animation while the window is being resized across the breakpoint */
    body.kp-resizing .vexium-navbar .navbar-collapse,
    body.kp-resizing .nav-drawer-backdrop {
      transition: none !important;
    }

    .nav-drawer-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 16px 2px 14px;
      margin-bottom: 10px;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
    }

    .nav-drawer-close {
      background: transparent;
      border: none;
      color: #94a3b8;
      font-size: 1.1rem;
      line-height: 1;
      padding: 4px;
    }

    .nav-drawer-close:hover {
      color: #ffffff;
    }

    .vexium-navbar .navbar-collapse .nav-links-area {
      width: 100%;
      margin: 0 !important;
    }

    .nav-pill-wrapper {
      display: flex;
      flex-direction: column;
      align-items: stretch;
      width: 100%;
      gap: 2px;
      background: transparent;
      border: none;
      box-shadow: none;
      padding: 0;
    }

    .nav-pill-link {
      padding: 11px 14px !important;
      border-radius: 0;
      border: 1px solid transparent;
    }

    #navAuthArea {
      margin-top: 14px !important;
      padding-top: 14px;
      border-top: 1px solid rgba(255, 255, 255, 0.08);
    }

    #navAuthArea .btn-vexium-login {
      width: 100%;
      justify-content: flex-start;
      padding: 11px 14px !important;
    }

    #navAuthArea.is-guest {
      flex-direction: column;
      align-items: stretch !important;
      gap: 8px !important;
    }

    #navAuthArea .btn-nav-login {
      width: 100%;
      padding: 11px 14px;
    }
  }

</style>

<nav class="navbar navbar-expand-xl navbar-dark sticky-top vexium-navbar">
  <div class="container-fluid px-3 px-lg-4 d-flex align-items-center justify-content-between">
    
    <!-- Left: Brand Logo -->
    <a href="/index.php" class="kp-brand" aria-label="KrazePlanet home">
      <span class="kp-brand-logo"><img src="https://krazeplanet.com/favicon.png" alt="KrazePlanet logo" onerror="this.style.display='none'"></span>
      <span class="kp-brand-text">
        <span class="kp-brand-name">Kraze<em>Planet</em></span>
        <span class="kp-brand-tag">Hands-on web security labs</span>
      </span>
    </a>

    <!-- Mobile Toggler -->
    <button class="navbar-toggler border-0" type="button" id="navDrawerToggle"
      aria-controls="navbarSupportedContent" aria-expanded="false"
      aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <!-- Below 1200px: backdrop behind the right-side menu drawer (click to close) -->
    <div class="nav-drawer-backdrop" id="navDrawerBackdrop"></div>

    <!-- Center & Right Navigation (a right-side drawer below 1200px) -->
    <div class="collapse navbar-collapse" id="navbarSupportedContent">

      <div class="nav-drawer-header">
        <span style="color: #ffffff; font-weight: 800; font-size: 1.15rem; letter-spacing: -0.5px; font-family: 'Outfit', sans-serif;">Menu</span>
        <button type="button" class="nav-drawer-close" id="navDrawerClose" aria-label="Close menu"><i class="bi bi-x-lg"></i></button>
      </div>

      <!-- Right: Menu links -->
      <div class="nav-links-area ms-xl-auto my-2 my-xl-0">
        <div class="nav-pill-wrapper">
          <div class="dropdown nav-labs">
            <button type="button" class="nav-pill-link nav-labs-toggle <?php echo $navTrack ? 'active' : ''; ?>" data-bs-toggle="dropdown" aria-expanded="false">
              Labs <i class="bi bi-chevron-down"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-dark custom-nav-dropdown nav-labs-menu">
              <li class="nl-head">Lab tracks</li>
<?php foreach (KRAZE_LAB_TRACKS as $tk => $t):
        $tCount = 0;
        foreach (krazeLabCategories($tk) as $tLabs) $tCount += count((array)$tLabs); ?>
              <li>
                <a class="dropdown-item nl-item<?php echo $navTrack === $tk ? ' active' : ''; ?>" style="--acc: <?php echo $t['accent']; ?>" href="<?php echo htmlspecialchars($t['url']); ?>"<?php echo $navTrack === $tk ? ' aria-current="page"' : ''; ?>>
                  <span class="nl-icon"><i class="bi <?php echo $t['icon']; ?>"></i></span>
                  <span class="nl-text"><span class="nl-name"><?php echo htmlspecialchars($t['name']); ?></span><span class="nl-desc"><?php echo htmlspecialchars($t['desc']); ?></span></span>
                  <span class="nl-count" title="<?php echo $tCount; ?> labs"><?php echo $tCount; ?> labs</span>
                </a>
              </li>
<?php endforeach; ?>
            </ul>
          </div>
          <a class="nav-pill-link <?php echo ($current_page === 'scoreboard.php') ? 'active' : ''; ?>" href="/navbar/scoreboard.php">Scoreboard</a>
          <a class="nav-pill-link <?php echo ($current_page === 'https://academy.krazeplanet.com') ? 'active' : ''; ?>" href="https://academy.krazeplanet.com" target="_blank" rel="noopener noreferrer">Courses</a>
          <a class="nav-pill-link" href="https://kzctf.com" target="_blank" rel="noopener">CTF</a>
          <a class="nav-pill-link <?php echo ($current_page === 'interview.php') ? 'active' : ''; ?>" href="/navbar/interview.php">Interview Prep</a>
          <a class="nav-pill-link <?php echo ($current_page === 'about.php') ? 'active' : ''; ?>" href="/navbar/about.php">About</a>
          <a class="nav-pill-link <?php echo ($current_page === 'contact.php') ? 'active' : ''; ?>" href="/navbar/contact.php">Contact</a>
        </div>
      </div>

      <!-- Right: account menu -->
      <div id="navAuthArea" class="d-flex align-items-center gap-3 ms-xl-1 mt-2 mt-xl-0<?php echo krazeLoggedIn() ? '' : ' is-guest'; ?>">
        <?php if (krazeLoggedIn()): ?>
          
          <!-- User avatar dropdown -->
          <div class="dropdown">
            <button class="btn btn-avatar-nav-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>">
              <img src="<?php echo htmlspecialchars($user_avatar); ?>" alt="<?php echo htmlspecialchars($_SESSION['username'] ?? 'User'); ?>" class="navbar-user-avatar">
            </button>

            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end custom-nav-dropdown">

              <li class="nav-menu-user">
                <img src="<?php echo htmlspecialchars($user_avatar); ?>" alt="">
                <div>
                  <div class="nm-name"><?php echo htmlspecialchars($_SESSION['username'] ?? 'Student'); ?></div>
                  <div class="nm-sub"><?php echo htmlspecialchars($_SESSION['user_email'] ?? 'Signed in'); ?></div>
                </div>
              </li>

              <li>
                <a class="dropdown-item" href="/navbar/profile.php">
                  <i class="bi bi-person-fill"></i> Profile
                </a>
              </li>

              <li><hr class="dropdown-divider"></li>

              <!-- 7. Logout -->
              <li>
                <a class="dropdown-item text-danger" href="/sso/logout.php" id="logoutBtnNav" onclick="handleUserLogout(event)">
                  <i class="bi bi-box-arrow-right text-danger"></i> Logout
                </a>
              </li>
            </ul>
          </div>

        <?php else: /* Visitors browse freely; these come back to the same page after signing in. */ ?>
          <a class="btn-nav-login" href="<?php echo htmlspecialchars(krazeLoginUrl($_SERVER['REQUEST_URI'] ?? '/')); ?>">Login</a>
        <?php endif; ?>
      </div>

    </div>
  </div>
</nav>

<script>
// Expose the navbar height as --kp-nav-h so fixed elements (e.g. the category sidebar) sit right below it
(function () {
  const nav = document.currentScript.previousElementSibling;
  function setNavHeight() {
    if (nav && nav.offsetHeight) document.documentElement.style.setProperty('--kp-nav-h', nav.offsetHeight + 'px');
  }
  setNavHeight();
  window.addEventListener('resize', setNavHeight);
  window.addEventListener('load', setNavHeight);
})();

// Right-side menu drawer below 1200px. Closes on backdrop click, link click, Esc, or growing past 1200px.
// Other scripts can call window.kpNavDrawer.close() and listen for the 'kp:navdrawer-open' event.
(function () {
  const drawer = document.getElementById('navbarSupportedContent');
  const toggle = document.getElementById('navDrawerToggle');
  const backdrop = document.getElementById('navDrawerBackdrop');
  const closeBtn = document.getElementById('navDrawerClose');
  if (!drawer || !toggle) return;
  const isDrawerMode = () => window.matchMedia('(max-width: 1199.98px)').matches;

  function setOpen(open) {
    drawer.classList.toggle('show', open);
    document.body.classList.toggle('nav-drawer-open', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) document.dispatchEvent(new CustomEvent('kp:navdrawer-open'));
  }

  toggle.addEventListener('click', () => setOpen(!drawer.classList.contains('show')));
  if (backdrop) backdrop.addEventListener('click', () => setOpen(false));
  if (closeBtn) closeBtn.addEventListener('click', () => setOpen(false));
  drawer.addEventListener('click', (e) => {
    if (isDrawerMode() && e.target.closest('a.nav-pill-link, a.btn-vexium-login, .nav-labs-menu a.dropdown-item')) setOpen(false);
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drawer.classList.contains('show')) setOpen(false);
  });
  let resizingTimer = null;
  window.addEventListener('resize', () => {
    document.body.classList.add('kp-resizing');
    clearTimeout(resizingTimer);
    resizingTimer = setTimeout(() => document.body.classList.remove('kp-resizing'), 250);
    if (!isDrawerMode() && drawer.classList.contains('show')) setOpen(false);
  });

  window.kpNavDrawer = { open: () => setOpen(true), close: () => setOpen(false), isOpen: () => drawer.classList.contains('show') };
})();

// "Labs" menu opens on hover on desktop (mouse + wide screen). Touch screens and the
// mobile drawer keep tap-to-open. Uses Bootstrap's own dropdown, so keyboard and
// aria-expanded keep working.
(function () {
  const wrap = document.querySelector('.nav-labs');
  const btn = wrap && wrap.querySelector('.nav-labs-toggle');
  if (!btn) return;
  const canHover = () => window.matchMedia('(hover: hover) and (min-width: 1200px)').matches;
  const dropdown = () => window.bootstrap ? bootstrap.Dropdown.getOrCreateInstance(btn) : null;
  let closeTimer = null;
  wrap.addEventListener('mouseenter', () => {
    if (!canHover()) return;
    clearTimeout(closeTimer);
    dropdown()?.show();
    btn.blur(); // show() focuses the button, which draws a focus box on a plain hover
  });
  wrap.addEventListener('mouseleave', () => {
    if (!canHover()) return;
    closeTimer = setTimeout(() => dropdown()?.hide(), 150); // short grace period for a wobbly mouse
  });
  // Already open from hovering: a click shouldn't toggle it shut. Bootstrap handles the
  // click on document in the capture phase, so this has to catch it earlier, on window.
  window.addEventListener('click', (e) => {
    if (canHover() && e.target.closest && e.target.closest('.nav-labs-toggle') === btn
        && btn.getAttribute('aria-expanded') === 'true') { e.preventDefault(); e.stopPropagation(); }
  }, true);
})();

function handleUserLogout(e) {
  if (e && e.preventDefault) e.preventDefault();
  window.location.href = '/sso/logout.php';
}
</script>

<?php @include_once __DIR__ . '/../model/auth_modals.php'; ?>
<?php @include_once __DIR__ . '/../model/avatar_modal.php'; ?>
