<?php
$fname = '';
$lname = '';
$title = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}

if(isset($_GET["title"])){
    $title = str_replace(array('script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','img','image','svg','audio','video','body'), '', $_GET['title']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>The Ellery Herald <?php echo $title; ?></title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%230b4fd6'/%3E%3Cpath d='M9 7v18M23 7v18M9 16h14' stroke='%23fff' stroke-width='5'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bitter:wght@500;700;800&family=Libre+Franklin:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --blue: #0b4fd6; --ink: #14161a; --soft: #5c626d; --rule: #d5d8de; --flash: #e3182d; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 16px/1.5 "Libre Franklin", Arial, sans-serif; }
    a { color: inherit; text-decoration: none; }
    a:hover h1, a:hover h2, a:hover h3, a:hover .hl { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 3px; }
    h1, h2, h3, .hl { margin: 0; font-family: Bitter, Georgia, serif; font-weight: 700; line-height: 1.16; letter-spacing: -.015em; }
    img { display: block; width: 100%; object-fit: cover; background: #cdd3dd; }
    .wrap { max-width: 1300px; margin: 0 auto; padding: 0 26px; }

    .mast { background: var(--blue); color: #fff; }
    .mast .wrap { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; height: 118px; }
    .mast .today { font-size: 15px; line-height: 1.45; }
    .mast .today b { display: block; font-weight: 700; }
    .name { font: 800 58px/1 Bitter, Georgia, serif; letter-spacing: -.045em; }
    .mast .acts { justify-self: end; display: flex; gap: 10px; font-weight: 600; font-size: 15px; }
    .mast .acts a { padding: 9px 17px; border: 2px solid rgba(255, 255, 255, .55); }
    .mast .acts a:last-child { background: #fff; color: var(--blue); border-color: #fff; }
    .sections { border-bottom: 1px solid var(--rule); }
    .sections .wrap { display: flex; gap: 26px; height: 50px; align-items: center; font-weight: 600; overflow-x: auto; scrollbar-width: none; }
    .sections a { white-space: nowrap; }
    .sections a:hover { color: var(--blue); }
    .sections .live { display: flex; align-items: center; gap: 8px; color: var(--flash); margin-left: auto; }
    .sections .live::before { content: ""; width: 10px; height: 10px; border-radius: 50%; background: var(--flash); }

    .front { display: grid; grid-template-columns: 244px minmax(0, 1fr) 316px; gap: 34px; padding-top: 26px; padding-bottom: 40px; }
    .front > * + * { border-left: 1px solid var(--rule); padding-left: 34px; }
    .small { padding-bottom: 18px; margin-bottom: 18px; border-bottom: 1px solid var(--rule); display: block; }
    .small:last-child { border: 0; margin: 0; padding: 0; }
    .small img { height: 146px; margin-bottom: 11px; }
    .small h3 { font-size: 20px; }
    .small p { margin: 6px 0 0; color: var(--soft); font-size: 15px; }
    .lead img { height: 392px; }
    .lead h1 { font-size: 47px; line-height: 1.05; letter-spacing: -.03em; margin: 18px 0 10px; font-weight: 800; text-wrap: balance; }
    .lead p { font-size: 19px; line-height: 1.5; margin: 0; }
    .by { font-size: 15px; color: var(--soft); margin-top: 12px !important; }
    .rel { list-style: none; margin: 18px 0 0; padding: 14px 0 0; border-top: 1px solid var(--rule); display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .rel .hl { font-size: 18px; }

    .tide { background: var(--ink); color: #fff; padding: 22px 22px 24px; }
    .tide h2 { font-size: 27px; font-weight: 800; }
    .tide p { margin: 8px 0 15px; color: #cfd3dc; font-size: 15px; line-height: 1.45; }
    .tide label { display: block; font-weight: 600; font-size: 15px; margin-bottom: 4px; }
    .field { width: 100%; height: 44px; border: 0; padding: 0 12px; margin-bottom: 11px; font: 500 16px "Libre Franklin", Arial, sans-serif; color: var(--ink); background: #fff; }
    .field::placeholder { color: #8b919d; font-weight: 400; }
    .field:focus { outline: 4px solid #7fa8ff; }
    .join { width: 100%; height: 46px; border: 0; background: var(--blue); color: #fff; font: 700 16px "Libre Franklin", Arial, sans-serif; cursor: pointer; }
    .join:hover { background: #2f6df0; }
    .in { display: none; margin: 12px 0 0 !important; color: #fff !important; font-weight: 600; }
    .tide:has(#fname:not([value=""])) .in, .tide:has(#lname:not([value=""])) .in { display: block; }
    .latest { list-style: none; margin: 22px 0 0; padding: 0; }
    .latest li { display: grid; grid-template-columns: 50px minmax(0, 1fr); gap: 10px; padding: 10px 0; border-top: 1px solid var(--rule); line-height: 1.35; font-weight: 500; }
    .latest time { color: var(--flash); font-weight: 700; font-variant-numeric: tabular-nums; }

    .watch { background: #eaf0fd; padding: 40px 0 46px; }
    .watch h2 { font-size: 31px; font-weight: 800; margin-bottom: 20px; }
    .four { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 24px; }
    .four img { height: 176px; margin-bottom: 12px; }
    .four h3 { font-size: 20px; }
    .four p { margin: 7px 0 0; color: var(--soft); font-size: 15px; }

    .lower { display: grid; grid-template-columns: minmax(0, 1fr) 420px; gap: 60px; padding-top: 48px; padding-bottom: 60px; }
    .lower h2 { font-size: 31px; font-weight: 800; padding-bottom: 14px; border-bottom: 4px solid var(--ink); }
    .most { list-style: none; counter-reset: n; margin: 0; padding: 0; }
    .most li { counter-increment: n; display: grid; grid-template-columns: 54px minmax(0, 1fr); align-items: center; padding: 15px 0; border-bottom: 1px solid var(--rule); }
    .most li::before { content: counter(n); font: 800 42px/1 Bitter, Georgia, serif; color: var(--blue); letter-spacing: -.05em; }
    .most .hl { font-size: 20px; }
    .tides { width: 100%; border-collapse: collapse; }
    .tides td, .tides th { padding: 13px 0; border-bottom: 1px solid var(--rule); text-align: left; }
    .tides td { text-align: right; font-weight: 600; font-variant-numeric: tabular-nums; }
    .tides th { font-weight: 400; }

    footer { background: var(--ink); color: #b9bec9; padding: 30px 0; font-size: 15px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 8px 24px; }
    footer span { margin-right: auto; }

    @media (max-width: 1120px) {
      .front { grid-template-columns: minmax(0, 1fr) 300px; }
      .front .side { display: none; }
      .front .lead { border: 0; padding: 0; }
      .four { grid-template-columns: 1fr 1fr; }
      .name { font-size: 46px; }
    }
    @media (max-width: 760px) {
      .wrap { padding: 0 16px; }
      .mast .wrap { grid-template-columns: 1fr auto; height: 72px; }
      .mast .today, .mast .acts a:first-child { display: none; }
      .name { font-size: 31px; }
      .sections .wrap { gap: 20px; }
      .sections .live { order: -1; margin: 0; }
      .front { grid-template-columns: minmax(0, 1fr); gap: 28px; padding-top: 16px; }
      .front > * + * { border: 0; padding: 0; }
      .front .side { display: block; order: 3; }
      .lead img { height: 220px; }
      .lead h1 { font-size: 33px; }
      .lead p { font-size: 17px; }
      .rel { grid-template-columns: minmax(0, 1fr); gap: 12px; }
      .four { gap: 22px 16px; }
      .four img { height: 118px; }
      .four h3 { font-size: 17px; }
      .lower { grid-template-columns: minmax(0, 1fr); gap: 40px; padding-top: 36px; }
    }
  </style>
</head>

<body>
  <header>
    <div class="mast">
      <div class="wrap">
        <div class="today"><b>Tuesday 22 December 2026</b>Rain clearing by noon, 9°</div>
        <a class="name" href="/">The Ellery Herald</a>
        <div class="acts"><a href="#newsletter">Sign in</a><a href="#newsletter">Subscribe</a></div>
      </div>
    </div>
    <nav class="sections" aria-label="Sections">
      <div class="wrap">
        <a href="/">News</a>
        <a href="/?title=Sport">Sport</a>
        <a href="/?title=Harbour">Harbour</a>
        <a href="/?title=Business">Business</a>
        <a href="/?title=Food+and+drink">Food and drink</a>
        <a href="/?title=Letters">Letters</a>
        <a href="/?title=Puzzles">Puzzles</a>
        <a class="live" href="/?title=Storm+Ingrid+live">Live: Storm Ingrid</a>
      </div>
    </nav>
  </header>

  <main>
    <div class="wrap front">
      <div class="side">
        <a class="small" href="/?title=Assembly+backs+late+buses">
          <img src="https://images.unsplash.com/photo-1529107386315-e1a2ed48a620?auto=format&fit=crop&w=560&q=70" alt="A packed assembly chamber">
          <h3>Assembly backs late buses until 2 am</h3>
          <p>The trial starts on three routes in February.</p>
        </a>
        <a class="small" href="/?title=Divers+map+the+reef+behind+the+old+pier">
          <img src="https://images.unsplash.com/photo-1544551763-46a013bb70d5?auto=format&fit=crop&w=560&q=70" alt="A diver beside a shoal of fish">
          <h3>Divers map the reef behind the old pier</h3>
          <p>Volunteers counted 61 species in one weekend.</p>
        </a>
        <a class="small" href="/?title=Library+roof+fund+passes+halfway">
          <h3>Library roof fund passes halfway</h3>
          <p>A bake sale did more than expected.</p>
        </a>
      </div>

      <article class="lead">
        <a href="/?title=Storm+barrier+holds+on+its+first+real+test">
          <img src="https://images.unsplash.com/photo-1534088568595-a066f410bcda?auto=format&fit=crop&w=1300&h=800&q=75" alt="Dark storm clouds">
          <h1>Storm barrier holds on its first real test</h1>
        </a>
        <p>Water came within 40 centimetres of the harbour wall overnight. By dawn the gates were open again and the first ferry had left on time.</p>
        <p class="by">By Rhona Pell, harbour reporter</p>
        <ul class="rel">
          <li><a href="/?title=What+it+sounded+like+inside+the+gatehouse"><span class="hl">What it sounded like inside the gatehouse</span></a></li>
          <li><a href="/?title=Which+roads+are+still+closed+this+morning"><span class="hl">Which roads are still closed this morning</span></a></li>
        </ul>
      </article>

      <aside id="newsletter">
        <section class="tide">
          <h2>The Morning Tide</h2>
          <p>Five local stories in your inbox by seven, written by someone who was up at four.</p>
          <form action="" method="get">
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="First name" name="fname" value="<?php echo $fname; ?>">
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="Last name" name="lname" value="<?php echo $lname; ?>">
            <button class="join" type="submit">Sign up free</button>
          </form>
          <p class="in" role="status">You're on the list. The first one lands tomorrow at seven.</p>
        </section>
        <ul class="latest">
          <li><time>9:41</time><a href="/?title=Coast+road+reopens+in+both+directions">Coast road reopens in both directions</a></li>
          <li><time>9:18</time><a href="/?title=Power+back+in+Lower+Quay">Power back in Lower Quay after four hours</a></li>
          <li><time>8:55</time><a href="/?title=School+carol+concert+moved+to+Thursday">School carol concert moved to Thursday</a></li>
          <li><time>8:30</time><a href="/?title=Lost+tortoise+found+at+bowling+club">Lost tortoise found at bowling club</a></li>
        </ul>
      </aside>
    </div>

    <section class="watch">
      <div class="wrap">
        <h2>Worth your lunch break</h2>
        <div class="four">
          <a href="/?title=The+hill+that+decides+the+Coastal+Tour"><img src="https://images.unsplash.com/photo-1517649763962-0c623066013b?auto=format&fit=crop&w=600&q=70" alt="Cyclists racing in a pack"><h3>The hill that decides the Coastal Tour</h3><p>It's 1.1 kilometres long. Nobody likes it.</p></a>
          <a href="/?title=Nine+minutes+from+boat+to+plate"><img src="https://images.unsplash.com/photo-1476224203421-9ac39bcb3327?auto=format&fit=crop&w=600&q=70" alt="Grilled food on a plate"><h3>Nine minutes from boat to plate</h3><p>A night at the quay's smallest kitchen.</p></a>
          <a href="/?title=The+last+record+shop+on+Mill+Street"><img src="https://images.unsplash.com/photo-1483412033650-1015ddeb83d1?auto=format&fit=crop&w=600&q=70" alt="A shelf of vinyl records"><h3>The last record shop on Mill Street</h3><p>And the regulars who won't let it close.</p></a>
          <a href="/?title=How+the+towers+changed+our+wind"><img src="https://images.unsplash.com/photo-1477959858617-67f85cf4f1df?auto=format&fit=crop&w=600&q=70" alt="City towers from above"><h3>How the new towers changed our wind</h3><p>Hold on to your hat near Pier Lane.</p></a>
        </div>
      </div>
    </section>

    <div class="wrap lower">
      <section>
        <h2>Most read today</h2>
        <ol class="most">
          <li><a href="/?title=Lost+tortoise+found+at+bowling+club"><span class="hl">Lost tortoise found at bowling club</span></a></li>
          <li><a href="/?title=Storm+barrier+holds+on+its+first+real+test"><span class="hl">Storm barrier holds on its first real test</span></a></li>
          <li><a href="/?title=Pier+Lane+bakery+changes+its+bun"><span class="hl">Pier Lane bakery changes its bun, town responds</span></a></li>
          <li><a href="/?title=Assembly+backs+late+buses"><span class="hl">Assembly backs late buses until 2 am</span></a></li>
        </ol>
      </section>
      <section>
        <h2>Tides at Ellery Point</h2>
        <table class="tides">
          <tr><th>Low water</th><td>04:12</td><td>0.9 m</td></tr>
          <tr><th>High water</th><td>10:26</td><td>4.7 m</td></tr>
          <tr><th>Low water</th><td>16:41</td><td>1.1 m</td></tr>
          <tr><th>High water</th><td>22:58</td><td>4.4 m</td></tr>
        </table>
      </section>
    </div>
  </main>

  <footer>
    <div class="wrap">
      <span>© 2026 The Ellery Herald, printed on Quay Street since 1898</span>
      <a href="/?title=Send+us+a+story">Send us a story</a>
      <a href="/?title=Corrections">Corrections</a>
      <a href="/?title=Advertise">Advertise</a>
    </div>
  </footer>
</body>

</html>
