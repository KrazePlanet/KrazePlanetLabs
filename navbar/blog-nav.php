<?php
/*
 * blog-nav.php — the shared KrazePlanet navbar as a standalone fragment for the
 * Hugo blog (served statically under /blogs/). The blog fetches this at runtime
 * and injects it at the top of the page, so the account menu / login state is
 * the student's real session. Self-contained: it ships a tiny shim for the few
 * Bootstrap classes the markup uses plus its own dropdown toggle, so the blog
 * never has to load Bootstrap (which would fight the PaperMod theme).
 */

// Keep the "Blogs" link highlighted and send "Login" back to the page the
// student is actually reading. Only same-origin /blogs paths are accepted.
$path = $_GET['path'] ?? '/blogs/';
if (!is_string($path)
    || strpos($path, '/blogs') !== 0      // must be a blog path
    || strpos($path, '//') === 0           // no protocol-relative
    || strpos($path, '://') !== false) {   // no absolute URL
    $path = '/blogs/';
}
$_SERVER['REQUEST_URI'] = $path;

// Embed mode: navbar.php skips the Bootstrap-modal partials; we provide the
// dropdown behaviour and a class shim below instead.
$KP_NAV_EMBED = true;
require __DIR__ . '/navbar.php';
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
  /* Minimal shim for the Bootstrap layout/dropdown classes the navbar markup
     relies on — scoped to the mount so it can never touch the blog's styles. */
  #kp-labs-nav *{box-sizing:border-box;}
  #kp-labs-nav .sticky-top{position:sticky;top:0;}
  #kp-labs-nav .d-flex{display:flex;}
  #kp-labs-nav .align-items-center{align-items:center;}
  #kp-labs-nav .justify-content-between{justify-content:space-between;}
  #kp-labs-nav .container-fluid{width:100%;margin:0 auto;padding-right:.75rem;padding-left:.75rem;}
  #kp-labs-nav .px-3{padding-right:.75rem;padding-left:.75rem;}
  #kp-labs-nav .gap-3{gap:1rem;}
  #kp-labs-nav .navbar-toggler{padding:.25rem .6rem;background:transparent;border:0;border-radius:6px;cursor:pointer;line-height:1;}
  #kp-labs-nav .navbar-toggler-icon{display:inline-block;width:1.5em;height:1.5em;vertical-align:middle;background-repeat:no-repeat;background-position:center;background-size:100%;background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba%28255,255,255,0.75%29' stroke-width='2' stroke-linecap='round' stroke-miterlimit='10' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");}
  #kp-labs-nav .dropdown{position:relative;}
  #kp-labs-nav .dropdown-menu{position:absolute;top:100%;z-index:1000;display:none;min-width:240px;margin:0;padding:0;list-style:none;}
  #kp-labs-nav .dropdown-menu-end{right:0;left:auto;}
  #kp-labs-nav .dropdown-menu.show{display:block;}
  #kp-labs-nav ul.dropdown-menu{margin-block:0;padding-inline:0;}
  #kp-labs-nav .dropdown-item{display:flex;width:100%;text-align:inherit;background:transparent;border:0;cursor:pointer;}
  #kp-labs-nav .dropdown-divider{list-style:none;height:0;margin:.3rem 0;border-top:1px solid;overflow:hidden;}
  @media (min-width:1200px){
    #kp-labs-nav .navbar-collapse{display:flex!important;flex-basis:auto;align-items:center;flex-grow:1;}
    #kp-labs-nav .navbar-toggler{display:none;}
    #kp-labs-nav .ms-xl-auto{margin-left:auto!important;}
    #kp-labs-nav .ms-xl-1{margin-left:.25rem!important;}
    #kp-labs-nav .my-xl-0{margin-top:0!important;margin-bottom:0!important;}
  }
</style>
<script>
/* Avatar dropdown — stands in for Bootstrap's data-bs-toggle on the blog. */
(function () {
  var root = document.getElementById('kp-labs-nav');
  if (!root) return;
  var trigger = root.querySelector('.btn-avatar-nav-trigger');
  var menu = trigger && trigger.parentElement.querySelector('.dropdown-menu');
  if (!trigger || !menu) return;
  trigger.addEventListener('click', function (e) {
    e.stopPropagation();
    var open = menu.classList.toggle('show');
    trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  document.addEventListener('click', function (e) {
    if (!menu.contains(e.target) && e.target !== trigger) menu.classList.remove('show');
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') menu.classList.remove('show');
  });
})();
</script>
