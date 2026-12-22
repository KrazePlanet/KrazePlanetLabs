<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = str_replace(array('alert','confirm','prompt','script','img','image','onfocus', 'onerror', 'onload'), '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Paper Satellites at Foundry Hall | Ticketyard</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cpath d='M2 8h28v5a3 3 0 0 0 0 6v5H2v-5a3 3 0 0 0 0-6z' fill='%23ff5a8a'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Anton&family=Archivo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --stage: #150d2b; --deep: #0e081f; --pink: #ff5a8a; --aqua: #2fd3e0; --lemon: #ffe14d; --ink: #1b0b22; --soft: #b8accf; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--stage); color: #fff; font: 500 16px/1.5 Archivo, "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3 { margin: 0; font-family: Anton, Impact, sans-serif; font-weight: 400; line-height: 1; text-transform: uppercase; }
    .wrap { max-width: 1280px; margin: 0 auto; padding: 0 30px; }

    .show { position: relative; background: var(--stage); isolation: isolate; }
    .show::before { content: ""; position: absolute; inset: 0 0 auto; height: 560px; z-index: -1; background: linear-gradient(rgba(21, 13, 43, .5), rgba(21, 13, 43, .12) 40%, var(--stage)), url("https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=1900&h=760&q=75") center 45% / cover; }
    .bar { display: flex; align-items: center; gap: 30px; height: 78px; font-weight: 600; }
    .brand { font: 400 27px/1 Anton, Impact, sans-serif; text-transform: uppercase; text-decoration: none; }
    .bar nav { display: flex; gap: 24px; margin-right: auto; }
    .bar nav a { text-decoration: none; }
    .bar nav a:hover { text-decoration: underline; text-decoration-color: var(--pink); text-decoration-thickness: 3px; text-underline-offset: 7px; }
    .hold { background: var(--deep); border-radius: 8px; padding: 9px 15px; font-variant-numeric: tabular-nums; }
    .hold b { color: var(--lemon); }

    .ticket { --cut: 396px; display: grid; grid-template-columns: minmax(0, 1fr) var(--cut); margin-top: 118px; background: var(--pink); color: var(--ink); -webkit-mask: radial-gradient(circle 19px at calc(100% - var(--cut)) 0, #0000 97%, #000) top / 100% 51% no-repeat, radial-gradient(circle 19px at calc(100% - var(--cut)) 100%, #0000 97%, #000) bottom / 100% 51% no-repeat; mask: radial-gradient(circle 19px at calc(100% - var(--cut)) 0, #0000 97%, #000) top / 100% 51% no-repeat, radial-gradient(circle 19px at calc(100% - var(--cut)) 100%, #0000 97%, #000) bottom / 100% 51% no-repeat; border-radius: 10px; }
    .front { position: relative; padding: 34px 40px 34px; display: flex; flex-direction: column; }
    .front > :not(.art) { position: relative; }
    .art { position: absolute; right: 26px; top: 14px; width: min(320px, 38%); }
    .front h1 { font-size: clamp(64px, 9vw, 132px); line-height: .92; letter-spacing: -.01em; }
    .front p { margin: 12px 0 0; font-weight: 700; font-size: 20px; }
    .where { display: grid; grid-template-columns: repeat(5, auto); gap: 0 34px; margin: auto 0 0; padding-top: 34px; justify-content: space-between; }
    .where div { border-top: 4px solid var(--ink); padding-top: 9px; flex: 1; }
    .where dt { font-weight: 600; font-size: 15px; }
    .where dd { margin: 0; font: 400 31px/1.1 Anton, Impact, sans-serif; text-transform: uppercase; }
    .stub { position: relative; padding: 34px 34px 30px 38px; }
    .stub::before { content: ""; position: absolute; left: -2px; top: 26px; bottom: 26px; border-left: 4px dotted var(--ink); }
    .stub h2 { font-size: 31px; }
    .stub > p { margin: 7px 0 18px; font-weight: 600; line-height: 1.35; }
    label { display: block; font-weight: 700; margin-bottom: 4px; }
    .field { width: 100%; height: 50px; border: 3px solid var(--ink); border-radius: 6px; background: #fff; padding: 0 13px; margin-bottom: 13px; color: var(--ink); font: 700 18px Archivo, "Segoe UI", sans-serif; }
    .field::placeholder { color: #ab94a6; font-weight: 500; }
    .field:focus { outline: 4px solid var(--lemon); }
    .go { width: 100%; height: 56px; border: 0; border-radius: 6px; background: var(--ink); color: #fff; font: 400 22px/1 Anton, Impact, sans-serif; text-transform: uppercase; letter-spacing: .02em; cursor: pointer; }
    .go:hover { background: #3b1a49; }
    :focus-visible { outline: 3px solid var(--lemon); outline-offset: 3px; }
    .bars { height: 40px; margin-top: 20px; background: repeating-linear-gradient(90deg, var(--ink) 0 3px, #0000 3px 5px, var(--ink) 5px 10px, #0000 10px 12px, var(--ink) 12px 13px, #0000 13px 17px, var(--ink) 17px 20px, #0000 20px 25px); }
    .ok { display: none; margin: 14px 0 0; background: var(--lemon); border-radius: 6px; padding: 11px 14px; font-weight: 700; line-height: 1.35; }
    .stub:has(#fname:not([value=""])) .ok, .stub:has(#lname:not([value=""])) .ok { display: block; }

    .seats { display: grid; grid-template-columns: minmax(0, 1fr) var(--side, 396px); gap: 64px; padding-top: 74px; padding-bottom: 84px; align-items: start; }
    .seats h2 { font-size: 44px; margin-bottom: 22px; }
    .map { background: var(--deep); border-radius: 10px; padding: 26px 20px 12px; }
    .map svg { display: block; width: 100%; max-width: 720px; margin: 0 auto; }
    .map path { fill: none; }
    .map text { font: 700 14px Archivo, "Segoe UI", sans-serif; fill: var(--ink); text-anchor: middle; }
    .price { list-style: none; margin: 0; padding: 0; }
    .price li { display: grid; grid-template-columns: 18px 1fr auto; gap: 14px; align-items: center; padding: 15px 0; border-bottom: 1px solid #3a2c5c; font-weight: 600; font-size: 17px; }
    .price li::before { content: ""; width: 18px; height: 18px; border-radius: 50%; background: var(--c); }
    .price small { display: block; font-size: 15px; font-weight: 400; color: var(--soft); }
    .sum { display: grid; grid-template-columns: 1fr auto; gap: 7px; margin: 28px 0 0; font-variant-numeric: tabular-nums; }
    .sum dt, .sum dd { margin: 0; }
    .sum .total { font: 400 34px/1.2 Anton, Impact, sans-serif; text-transform: uppercase; padding-top: 10px; }

    .also { background: var(--lemon); color: var(--ink); padding: 62px 0 70px; }
    .also h2 { font-size: 44px; margin-bottom: 26px; }
    .gigs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 24px; }
    .gig { text-decoration: none; }
    .gig img { display: block; width: 100%; height: 230px; object-fit: cover; border-radius: 6px; background: #3b1a49; }
    .gig h3 { font-size: 27px; margin: 14px 0 4px; }
    .gig p { margin: 0; font-weight: 600; }
    .gig:hover h3 { text-decoration: underline; text-decoration-thickness: 3px; }

    footer { background: var(--deep); padding: 28px 0; color: var(--soft); font-size: 15px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 8px 24px; }
    footer span { margin-right: auto; }

    @media (max-width: 1060px) {
      .ticket { --cut: 340px; margin-top: 90px; }
      .front { padding: 28px; }
      .where { grid-template-columns: repeat(3, auto); gap: 14px 24px; }
      .seats { --side: 300px; gap: 36px; }
    }
    @media (max-width: 800px) {
      .wrap { padding: 0 16px; }
      .bar { height: 64px; gap: 14px; }
      .bar nav { display: none; }
      .brand { margin-right: auto; font-size: 24px; }
      .hold { font-size: 14px; padding: 7px 11px; }
      .ticket { grid-template-columns: minmax(0, 1fr); -webkit-mask: none; mask: none; margin-top: 74px; }
      .front { padding: 24px 20px 28px; }
      .front p { font-size: 17px; }
      .where { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px 14px; padding-top: 24px; }
      .where dd { font-size: 23px; }
      .stub { padding: 30px 20px 24px; }
      .stub::before { left: 24px; right: 24px; top: -2px; bottom: auto; border-left: 0; border-top: 4px dotted var(--ink); }
      .stub::after { content: ""; position: absolute; top: -16px; left: -16px; right: -16px; height: 32px; background: radial-gradient(circle 16px at 16px 50%, var(--stage) 97%, #0000), radial-gradient(circle 16px at calc(100% - 16px) 50%, var(--stage) 97%, #0000); pointer-events: none; }
      .seats { grid-template-columns: minmax(0, 1fr); gap: 32px; padding-top: 48px; padding-bottom: 52px; }
      .seats h2, .also h2 { font-size: 34px; }
      .map { padding: 18px 8px 6px; }
      .map text { font-size: 23px; }
      .gigs { grid-template-columns: minmax(0, 1fr); }
      .gig img { height: 190px; }
    }
  </style>
</head>

<body>
  <section class="show">
    <div class="wrap">
      <header class="bar">
        <a class="brand" href="/">Ticketyard</a>
        <nav aria-label="Main">
          <a href="#also">Concerts</a>
          <a href="#also">Theatre</a>
          <a href="#also">Festivals</a>
          <a href="#seats">Resale</a>
        </nav>
        <span class="hold">We're holding your seats for <b>8:42</b></span>
      </header>

      <main class="ticket">
        <div class="front">
          <svg class="art" viewBox="0 0 320 320" aria-hidden="true">
            <circle cx="170" cy="170" r="112" fill="#ff8fb0" />
            <path d="M94 88a112 112 0 0 0 150 164A112 112 0 0 1 94 88z" fill="#e63c70" />
            <ellipse cx="170" cy="170" rx="164" ry="38" transform="rotate(-24 170 170)" fill="none" stroke="#ffe14d" stroke-width="9" />
            <path d="M68 132a112 112 0 0 1 200-22l-198 90z" fill="#ff8fb0" />
            <g transform="translate(214 62) rotate(28)">
              <path d="M-70-20l38 6v30l-38 6zM32-14l38-6v42l-38-6z" fill="#2fd3e0" />
              <path d="M-51-17v36M51-17v36M-70 1h38M32 1h38" stroke="#1b0b22" stroke-width="3" />
              <path d="M-32 1h64" stroke="#1b0b22" stroke-width="6" />
              <path d="M-20-22l20-10 20 10v44L0 32l-20-10z" fill="#fff" />
              <path d="M0-32v64l20-10v-44z" fill="#d9cfe8" />
            </g>
          </svg>
          <h1>Paper Satellites</h1>
          <p>World's Smallest Stadium Tour, with Moth Parade</p>
          <dl class="where">
            <div><dt>Foundry Hall</dt><dd>Sat 13 Feb</dd></div>
            <div><dt>Doors</dt><dd>7 pm</dd></div>
            <div><dt>Section</dt><dd>104</dd></div>
            <div><dt>Row</dt><dd>F</dd></div>
            <div><dt>Seats</dt><dd>14, 15</dd></div>
          </dl>
        </div>
        <div class="stub">
          <h2>Name on the tickets</h2>
          <p>It has to match the photo ID you'll show at the door.</p>
          <form action="" method="get">
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="As on your ID" name="fname" value="<?php echo $fname; ?>">
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="As on your ID" name="lname" value="<?php echo $lname; ?>">
            <button class="go" type="submit">Print my name</button>
          </form>
          <p class="ok" role="status">Name added to both tickets. You can change it until 6 February.</p>
          <div class="bars" aria-hidden="true"></div>
        </div>
      </main>
    </div>
  </section>

  <section class="wrap seats" id="seats">
    <div>
      <h2>Where you're sitting</h2>
      <div class="map">
        <svg viewBox="0 0 720 430" role="img" aria-label="Seat map. Your seats are in section 104, just right of centre in the lower bowl.">
          <rect x="235" y="8" width="250" height="54" rx="8" fill="#fff" />
          <text x="360" y="41">Stage</text>
          <rect x="262" y="82" width="196" height="92" rx="8" fill="#2fd3e0" />
          <text x="360" y="133">Floor, standing</text>
          <g stroke-width="58">
            <path d="M175.8 90A200 200 0 0 0 238.6 218.7" stroke="#a78bfa" />
            <path d="M243.9 223.1A200 200 0 0 0 356.5 267" stroke="#a78bfa" />
            <path d="M363.5 267A200 200 0 0 0 476.1 223.1" stroke="#ff5a8a" />
            <path d="M481.4 218.7A200 200 0 0 0 544.2 90" stroke="#a78bfa" />
          </g>
          <g stroke-width="62">
            <path d="M82 84A282 282 0 0 0 134.5 236" stroke="#6d5a9e" />
            <path d="M138.9 242A282 282 0 0 0 247.3 325.4" stroke="#6d5a9e" />
            <path d="M254.1 328.3A282 282 0 0 0 356.3 349" stroke="#6d5a9e" />
            <path d="M363.7 349A282 282 0 0 0 465.9 328.3" stroke="#6d5a9e" />
            <path d="M472.7 325.4A282 282 0 0 0 581.1 242" stroke="#6d5a9e" />
            <path d="M585.5 236A282 282 0 0 0 638 84" stroke="#6d5a9e" />
          </g>
          <text x="193" y="164">101</text><text x="297" y="254">102</text><text x="423" y="254" font-size="16">104</text><text x="527" y="164">105</text>
          <g style="fill:#fff"><text x="98" y="170" fill="#fff" style="fill:#fff">201</text><text x="187" y="291" style="fill:#fff">202</text><text x="304" y="347" style="fill:#fff">203</text><text x="446" y="339" style="fill:#fff">204</text><text x="533" y="291" style="fill:#fff">205</text><text x="622" y="170" style="fill:#fff">206</text></g>
          <path d="M423 268l0 118" stroke="#ff5a8a" stroke-width="3" />
          <rect x="352" y="384" width="142" height="38" rx="8" fill="#ff5a8a" /><text x="423" y="408">You, row F</text>
        </svg>
      </div>
    </div>
    <div>
      <h2>Your order</h2>
      <ul class="price">
        <li style="--c:var(--aqua)"><span>Floor<small>Standing, near the stage</small></span>$89</li>
        <li style="--c:var(--pink)"><span>Lower bowl<small>Sections 101 to 105, yours</small></span>$64</li>
        <li style="--c:#6d5a9e"><span>Upper bowl<small>Sections 201 to 206</small></span>$38</li>
      </ul>
      <dl class="sum">
        <dt>2 lower bowl at $64</dt><dd>$128.00</dd>
        <dt>Booking fee</dt><dd>$9.50</dd>
        <dt class="total">Total</dt><dd class="total">$137.50</dd>
      </dl>
    </div>
  </section>

  <section class="also" id="also">
    <div class="wrap">
      <h2>Also at Foundry Hall</h2>
      <div class="gigs">
        <a class="gig" href="#also"><img src="https://images.unsplash.com/photo-1498038432885-c6f3f1b912ee?auto=format&fit=crop&w=700&q=75" alt="Guitarist on stage"><h3>Dry County Choir</h3><p>Friday 19 February, from $32</p></a>
        <a class="gig" href="#also"><img src="https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?auto=format&fit=crop&w=700&q=75" alt="Singer with one arm raised in smoke"><h3>Leo Marchetti</h3><p>Thursday 4 March, from $45</p></a>
        <a class="gig" href="#also"><img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=700&q=75" alt="DJ mixing under purple light"><h3>All Night Laundry</h3><p>Saturday 13 March, from $28</p></a>
      </div>
    </div>
  </section>

  <footer>
    <div class="wrap">
      <span>© 2026 Ticketyard</span>
      <a href="#seats">Refunds and swaps</a>
      <a href="#seats">Access seats</a>
      <a href="#seats">Privacy</a>
    </div>
  </footer>
</body>

</html>
