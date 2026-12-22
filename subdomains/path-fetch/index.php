<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"] ?? '', ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"] ?? '', ENT_QUOTES);
}

// Extract current URL path unencoded to trigger Path-based XSS
$raw_uri = $_SERVER['REQUEST_URI'] ?? '/path-fetch/';
$path = urldecode(parse_url($raw_uri, PHP_URL_PATH) ?? '');
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Departures from Harlow Cross | Vale &amp; Coast Railway</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%23d5121e'/%3E%3Cpath d='M5 9l7 14 7-14M27 12a6 6 0 1 0 0 8' fill='none' stroke='%23fff' stroke-width='4'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=B612+Mono:wght@700&family=Barlow+Condensed:ital,wght@0,600;0,700;1,700;1,800&family=Barlow:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --red: #d5121e; --hall: #131518; --flap: #272a30; --amber: #ffcb2e; --ink: #17191c; --soft: #5b626b; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 17px/1.5 Barlow, "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3 { margin: 0; font-family: "Barlow Condensed", "Arial Narrow", sans-serif; font-weight: 700; line-height: 1; }
    .wrap { max-width: 1340px; margin: 0 auto; padding: 0 30px; }

    .top { background: var(--red); color: #fff; }
    .top .wrap { display: flex; align-items: center; gap: 36px; height: 78px; }
    .brand { font: italic 800 36px/1 "Barlow Condensed", "Arial Narrow", sans-serif; text-decoration: none; letter-spacing: -.01em; margin-right: auto; display: flex; align-items: center; gap: 13px; }
    .brand::before { content: ""; width: 44px; height: 24px; background: linear-gradient(#fff 0 5px, #0000 0 9.5px, #fff 0 14.5px, #0000 0 19px, #fff 0); transform: skewX(-18deg); }
    .top nav { display: flex; gap: 30px; font-weight: 600; font-size: 18px; }
    .top nav a { text-decoration: none; }
    .top nav a:hover { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 6px; }

    .hall { background: var(--hall); color: #fff; padding: 34px 0 46px; }
    .hall .wrap { display: grid; grid-template-columns: minmax(0, 1fr) 344px; gap: 52px; align-items: start; }
    .title { display: flex; align-items: end; justify-content: space-between; margin-bottom: 20px; }
    .title h1 { font-size: 66px; letter-spacing: -.01em; }
    .flap { --t: calc(1ch + .32em); position: relative; display: block; width: calc(var(--n) * var(--t) - 3px); overflow: hidden; white-space: pre; font: 700 25px/42px "B612 Mono", Consolas, monospace; letter-spacing: .32em; text-indent: .1em; color: #fbfaf5; background: repeating-linear-gradient(90deg, var(--flap) 0 calc(var(--t) - 3px), var(--hall) 0 var(--t)); }
    .flap::after { content: ""; position: absolute; inset: 0; background: linear-gradient(rgba(255, 255, 255, .06) 50%, rgba(0, 0, 0, .72) 0 calc(50% + 1px), #0000 0); }
    .clock { font-size: 34px; line-height: 56px; }
    .cols, .row { display: grid; justify-content: space-between; grid-template-columns: repeat(5, auto); }
    .cols { color: #a9b0b9; font-weight: 500; font-size: 16px; padding-bottom: 6px; }
    .cols span { --t: calc(1ch + .32em); width: calc(var(--n) * var(--t) - 3px); font: 700 25px/1 "B612 Mono", Consolas, monospace; }
    .cols b { display: block; font: 500 16px/1.4 Barlow, "Segoe UI", sans-serif; white-space: nowrap; }
    .row { padding: 4px 0; text-decoration: none; }
    .row em { display: none; }
    .row:hover .flap { --flap: #3b4048; }
    .late { color: var(--amber); }
    .hall small { display: block; margin-top: 16px; font-size: 16px; color: #a9b0b9; }

    .sign { background: #fff; color: var(--ink); border-radius: 12px; padding: 7px; }
    .sign > div { border: 4px solid var(--red); border-radius: 7px; padding: 0 20px 20px; }
    .sign h2 { background: var(--red); color: #fff; font-size: 33px; margin: 0 -20px 16px; padding: 13px 20px 15px; }
    .sign p { margin: 0 0 14px; line-height: 1.4; }
    label { display: block; font-weight: 600; margin-bottom: 4px; }
    .field { width: 100%; height: 48px; border: 2px solid #8b929b; border-radius: 4px; padding: 0 12px; margin-bottom: 14px; background: #fff; color: var(--ink); font: 500 18px Barlow, "Segoe UI", sans-serif; }
    .field::placeholder { color: #9aa1aa; }
    .field:focus { outline: 4px solid var(--amber); border-color: var(--ink); }
    .go { width: 100%; height: 50px; border: 0; border-radius: 4px; background: var(--ink); color: #fff; font: 600 18px Barlow, "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: var(--red); }
    :focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }
    .none { display: none; margin: 14px 0 0 !important; font-weight: 600; }
    .sign:has(#fname:not([value=""])) .none, .sign:has(#lname:not([value=""])) .none { display: block; }

    .view { position: relative; height: 540px; background: #46606a url("https://images.unsplash.com/photo-1442570468985-f63ed5de9086?auto=format&fit=crop&w=2000&h=900&q=75") center 62% / cover; }
    .view div { position: absolute; left: 0; bottom: 0; background: var(--amber); padding: 30px 46px 34px max(30px, calc(50vw - 640px)); max-width: 760px; }
    .view h2 { font: italic 800 58px/.95 "Barlow Condensed", "Arial Narrow", sans-serif; }
    .view p { margin: 12px 0 0; font-size: 19px; font-weight: 500; max-width: 31em; }

    .out { padding: 66px 0 74px; }
    .out h2 { font-size: 46px; margin-bottom: 24px; }
    .out ul { list-style: none; margin: 0; padding: 0; display: grid; grid-template-columns: 1.3fr 1fr 1fr; gap: 26px; }
    .out a { text-decoration: none; }
    .out img { display: block; width: 100%; height: 310px; object-fit: cover; background: #ccd2d8; }
    .out h3 { font-size: 32px; margin: 15px 0 5px; }
    .out p { margin: 0; color: var(--soft); }
    .out b { color: var(--red); font-weight: 700; }
    .out a:hover h3 { text-decoration: underline; text-decoration-thickness: 3px; text-underline-offset: 4px; }

    .know { background: #eceff2; padding: 50px 0 56px; }
    .know .wrap { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 36px; }
    .know h3 { font-size: 27px; margin-bottom: 7px; }
    .know p { margin: 0 0 7px; }
    .know a { font-weight: 600; color: var(--red); text-underline-offset: 4px; }

    footer { background: var(--hall); color: #b7bdc6; padding: 28px 0; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 8px 26px; }
    footer span { margin-right: auto; }

    @media (max-width: 1240px) {
      .hall .wrap { gap: 34px; grid-template-columns: minmax(0, 1fr) 300px; }
      .flap, .cols span { font-size: 19px; line-height: 34px; }
      .clock { font-size: 26px; line-height: 46px; }
      .title h1 { font-size: 52px; }
    }
    @media (max-width: 980px) {
      .hall .wrap { grid-template-columns: minmax(0, 1fr); }
      .know .wrap { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 700px) {
      .wrap { padding: 0 16px; }
      .top .wrap { height: 64px; }
      .top nav a:nth-child(n+2) { display: none; }
      .brand { font-size: 28px; gap: 10px; }
      .brand::before { width: 34px; }
      .hall { padding: 22px 0 32px; }
      .title { margin-bottom: 14px; }
      .title h1 { font-size: 42px; }
      .clock { font-size: 20px; line-height: 38px; }
      .cols { display: none; }
      .flap { font-size: 16px; line-height: 30px; }
      .flap::after { opacity: .45; }
      .row { grid-template-columns: auto auto 1fr; align-items: center; gap: 6px 10px; padding: 9px 0; border-bottom: 1px solid #2c3037; }
      .row .flap:nth-child(3) { display: none; }
      .row .flap:nth-child(1) { grid-column: 1 / 3; }
      .row .flap:nth-child(2), .row .flap:nth-child(6) { justify-self: end; }
      .row em { display: block; font-style: normal; color: #c3c9d1; }
      .view { height: auto; background: var(--amber); }
      .view::before { content: ""; display: block; height: 240px; background: url("https://images.unsplash.com/photo-1442570468985-f63ed5de9086?auto=format&fit=crop&w=900&h=560&q=75") center / cover; }
      .view div { position: static; padding: 24px 16px 30px; }
      .view h2 { font-size: 43px; }
      .view p { font-size: 17px; }
      .out { padding: 42px 0 46px; }
      .out h2 { font-size: 36px; }
      .out ul { grid-template-columns: minmax(0, 1fr); }
      .out img { height: 210px; }
      .know .wrap { grid-template-columns: minmax(0, 1fr); gap: 24px; }
    }
  </style>
</head>

<body>
  <header class="top">
    <div class="wrap">
      <a class="brand" href="/">Vale &amp; Coast</a>
      <nav aria-label="Main">
        <a href="/tickets">Buy tickets</a>
        <a href="/trains">Live trains</a>
        <a href="/stations">Stations</a>
        <a href="/days-out">Days out</a>
        <a href="/help">Help</a>
      </nav>
    </div>
  </header>

  <main>
    <section class="hall">
      <div class="wrap">
        <div>
          <div class="title">
            <h1>Harlow Cross</h1>
            <span class="flap clock" style="--n:5">10:19</span>
          </div>
          <div class="cols" aria-hidden="true">
            <span style="--n:5"><b>Time</b></span><span style="--n:13"><b>To</b></span><span style="--n:5"><b>Train</b></span><span style="--n:1"><b>Plat</b></span><span style="--n:8"><b>Status</b></span>
          </div>
          <a class="row" href="/trains/vc-204" aria-label="10:26 to Salt Harbour, platform 3, on time"><span class="flap" style="--n:5">10:26</span><span class="flap" style="--n:13">SALT HARBOUR</span><span class="flap" style="--n:5">VC204</span><em>Platform</em><span class="flap" style="--n:1">3</span><span class="flap" style="--n:8">ON TIME</span></a>
          <a class="row" href="/trains/vc-118" aria-label="10:41 to Fenwick, platform 1, on time"><span class="flap" style="--n:5">10:41</span><span class="flap" style="--n:13">FENWICK</span><span class="flap" style="--n:5">VC118</span><em>Platform</em><span class="flap" style="--n:1">1</span><span class="flap" style="--n:8">ON TIME</span></a>
          <a class="row" href="/trains/vc-206" aria-label="10:52 to Marlow Bay, platform 5, six minutes late"><span class="flap" style="--n:5">10:52</span><span class="flap" style="--n:13">MARLOW BAY</span><span class="flap" style="--n:5">VC206</span><em>Platform</em><span class="flap" style="--n:1">5</span><span class="flap late" style="--n:8">6 LATE</span></a>
          <a class="row" href="/trains/vc-731" aria-label="11:04 to Eastmere, platform 2, on time"><span class="flap" style="--n:5">11:04</span><span class="flap" style="--n:13">EASTMERE</span><span class="flap" style="--n:5">VC731</span><em>Platform</em><span class="flap" style="--n:1">2</span><span class="flap" style="--n:8">ON TIME</span></a>
          <a class="row" href="/trains/vc-120" aria-label="11:17 to Port Ellery, platform 1, on time"><span class="flap" style="--n:5">11:17</span><span class="flap" style="--n:13">PORT ELLERY</span><span class="flap" style="--n:5">VC120</span><em>Platform</em><span class="flap" style="--n:1">1</span><span class="flap" style="--n:8">ON TIME</span></a>
          <a class="row" href="/trains/vc-208" aria-label="11:26 to Salt Harbour, platform 3, bus from stop B"><span class="flap" style="--n:5">11:26</span><span class="flap" style="--n:13">SALT HARBOUR</span><span class="flap" style="--n:5">VC208</span><em>Bus stop</em><span class="flap" style="--n:1">B</span><span class="flap late" style="--n:8">BUS</span></a>
          <small>Tuesday 22 December. The 11:26 is a bus because of the storm at Fenwick tunnel, and your train ticket is fine on it.</small>
        </div>

        <div class="sign">
          <div>
            <h2>Find my booking</h2>
            <p>Use the name you booked with. Your seats and platform come up straight away.</p>
            <form action="<?php echo $path; ?>" method="get">
              <label for="fname">First name</label>
              <input class="field" type="text" id="fname" placeholder="Ottoline" name="fname" value="<?php echo $fname; ?>">
              <label for="lname">Last name</label>
              <input class="field" type="text" id="lname" placeholder="Pryce" name="lname" value="<?php echo $lname; ?>">
              <button class="go" type="submit">Find it</button>
            </form>
            <p class="none" role="status">No trips under that name in the next 30 days. Try the name on the card you paid with.</p>
          </div>
        </div>
      </div>
    </section>

    <section class="view">
      <div>
        <h2>Sit on the left going south</h2>
        <p>The sea turns up two minutes after Fenwick tunnel and stays with you nearly all the way to Salt Harbour.</p>
      </div>
    </section>

    <section class="out">
      <div class="wrap">
        <h2>Back in time for dinner</h2>
        <ul>
          <li><a href="/days-out/ashcombe-viaduct"><img src="https://images.unsplash.com/photo-1527684651001-731c474bbb5a?auto=format&fit=crop&w=900&q=75" alt="A steam train on a stone viaduct"><h3>Ashcombe Viaduct</h3><p>Walk under it, then ride over it. <b>From $14</b></p></a></li>
          <li><a href="/days-out/hollow-wood"><img src="https://images.unsplash.com/photo-1541427468627-a89a96e5ca1d?auto=format&fit=crop&w=800&q=75" alt="A train passing through autumn woods"><h3>Hollow Wood</h3><p>A request stop, so wave. <b>From $9</b></p></a></li>
          <li><a href="/stations/harlow-cross"><img src="https://images.unsplash.com/photo-1532105956626-9569c03602f6?auto=format&fit=crop&w=800&q=75" alt="Inside a large railway station"><h3>Harlow Cross itself</h3><p>Free roof tour on Saturdays. <b>Free</b></p></a></li>
        </ul>
      </div>
    </section>

    <section class="know">
      <div class="wrap">
        <div><h3>Bringing a bike</h3><p>Six spaces a train, in the last coach. They're free but you'll need to book.</p><a href="/help/bikes">Book a bike space</a></div>
        <div><h3>Help getting on</h3><p>Tell us two hours before and someone will meet you with a ramp.</p><a href="/help/assistance">Ask for help</a></div>
        <div><h3>Late train, money back</h3><p>Half back after 30 minutes and all of it after an hour.</p><a href="/help/refunds">Claim it</a></div>
        <div><h3>Left something behind</h3><p>Lost property lives at Harlow Cross, platform 1, for 90 days.</p><a href="/help/lost-property">Describe it</a></div>
      </div>
    </section>
  </main>

  <footer>
    <div class="wrap">
      <span>© 2026 Vale &amp; Coast Railway</span>
      <a href="/help/accessibility">Accessibility</a>
      <a href="/help/privacy">Privacy</a>
      <a href="/help/contact">Contact</a>
    </div>
  </footer>

  <script>
    (function () {
      if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      var set = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
      [].forEach.call(document.querySelectorAll('.row .flap'), function (el, r) {
        var end = el.textContent, start = performance.now() + Math.floor(r / 5) * 110;
        (function tick() {
          var k = (performance.now() - start) / 34, out = '';
          for (var i = 0; i < end.length; i++) out += k > i * 1.2 + 7 || end[i] === ' ' ? end[i] : k < 0 ? ' ' : set[Math.random() * set.length | 0];
          el.textContent = out;
          if (k < end.length * 1.2 + 8) setTimeout(tick, 50);
        })();
      });
    })();
  </script>
</body>

</html>
