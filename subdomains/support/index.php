<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = str_replace(array('script','img'), '', $_GET['fname']);
    $lname = str_replace(array('script','img'), '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Help with your bike | Halden</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23231151'/%3E%3Cpath d='M9 7v18M23 7v18M9 16h14' stroke='%23c9b8ff' stroke-width='4' stroke-linecap='round'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --lilac: #cbbcff; --pale: #e9e3ff; --ink: #231151; --soft: #665a8a; --orange: #ff6b1a; --white: #fff; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 300 17px/1.6 Lexend, "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3 { margin: 0; line-height: 1.1; font-weight: 600; letter-spacing: -.03em; text-wrap: balance; }
    b { font-weight: 500; }
    .wrap { max-width: 1340px; margin: 0 auto; padding: 0 36px; }

    .hero { background: var(--lilac); }
    .bar { display: flex; align-items: center; gap: 32px; height: 84px; }
    .brand { font-weight: 700; font-size: 26px; letter-spacing: -.05em; text-decoration: none; }
    .bar nav { display: flex; gap: 26px; margin-right: auto; font-weight: 400; }
    .bar nav a { text-decoration: none; }
    .bar nav a:hover, .bar nav a[aria-current] { text-decoration: underline; text-decoration-thickness: 2px; text-underline-offset: 7px; }
    .mine { display: flex; align-items: center; gap: 10px; font-weight: 400; text-decoration: none; background: var(--ink); color: #fff; padding: 10px 18px; border-radius: 99px; }

    .desk { display: grid; grid-template-columns: minmax(0, 1fr) 412px; gap: 40px; padding-top: 14px; padding-bottom: 48px; align-items: start; }
    .desk h1 { font-size: 58px; max-width: 11em; }
    .desk .lead { font-size: 19px; margin: 14px 0 0; }
    .bike { position: relative; margin-top: 8px; }
    .bike svg { display: block; width: 100%; height: auto; overflow: visible; }
    .part { position: absolute; background: #fff; border-radius: 99px; padding: 8px 17px; font-weight: 500; font-size: 16px; line-height: 1.3; text-decoration: none; white-space: nowrap; box-shadow: 0 3px 0 rgba(35, 17, 81, .16); transform: translate(-50%, -50%); }
    .part:hover { background: var(--orange); color: #fff; }

    .chat { background: #fff; border-radius: 28px; overflow: hidden; box-shadow: 0 30px 60px -28px rgba(35, 17, 81, .6); }
    .agent { display: flex; align-items: center; gap: 14px; background: var(--ink); color: #fff; padding: 18px 22px; }
    .agent img { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; }
    .agent b { display: block; font-size: 18px; line-height: 1.3; }
    .agent span { font-size: 14px; color: #cfc4f3; }
    .agent span::before { content: ""; display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: #45e08c; margin-right: 7px; }
    .talk { padding: 22px; }
    .msg { max-width: 88%; background: var(--pale); border-radius: 20px 20px 20px 5px; padding: 12px 17px; margin: 0 0 10px; line-height: 1.45; }
    .talk form { background: #fff; border: 2px solid var(--pale); border-radius: 20px 20px 20px 5px; padding: 17px 17px 19px; }
    .talk label { display: block; font-weight: 500; font-size: 15px; margin-bottom: 5px; }
    .field { width: 100%; height: 50px; border: 2px solid #b8a9ea; border-radius: 14px; padding: 0 15px; margin-bottom: 13px; font: 400 17px Lexend, "Segoe UI", sans-serif; color: var(--ink); background: #fff; }
    .field::placeholder { color: #a097bd; font-weight: 300; }
    .field:focus { outline: 0; border-color: var(--ink); box-shadow: 0 0 0 4px var(--pale); }
    .go { width: 100%; height: 54px; border: 0; border-radius: 14px; background: var(--orange); color: #2a0f00; font: 600 18px Lexend, "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: #ff8440; }
    :focus-visible { outline: 3px solid var(--ink); outline-offset: 3px; }
    .queue { display: none; margin-top: 10px; }
    .talk:has(#fname:not([value=""])) .queue, .talk:has(#lname:not([value=""])) .queue { display: block; }
    .other { margin: 16px 0 0; font-size: 15px; color: var(--soft); text-align: center; }

    .recall { background: var(--orange); color: #2a0f00; }
    .recall .wrap { display: flex; align-items: center; gap: 18px; padding-top: 16px; padding-bottom: 16px; font-weight: 400; }
    .recall svg { flex: none; width: 30px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
    .recall a { margin-left: auto; font-weight: 600; white-space: nowrap; }

    .fix { padding-top: 78px; padding-bottom: 84px; display: grid; grid-template-columns: 1fr 1.6fr; gap: 72px; }
    .fix h2, .shop h2 { font-size: 42px; }
    .fix .first p { margin: 14px 0 0; max-width: 26em; }
    .guide { display: grid; grid-template-columns: 104px minmax(0, 1fr) auto; align-items: center; gap: 24px; padding: 18px 0; border-bottom: 2px solid var(--pale); text-decoration: none; }
    .guide:first-child { padding-top: 0; }
    .guide .code { font-weight: 600; font-size: 27px; letter-spacing: -.03em; background: var(--ink); color: #ffd23c; border-radius: 12px; text-align: center; line-height: 58px; }
    .guide h3 { font-size: 21px; font-weight: 500; line-height: 1.3; }
    .guide p { margin: 3px 0 0; color: var(--soft); }
    .guide:hover h3 { text-decoration: underline; text-underline-offset: 5px; }
    .guide span:last-child { color: var(--soft); white-space: nowrap; }

    .shop { background: var(--pale); }
    .shop .wrap { display: grid; grid-template-columns: 1fr 1fr; gap: 64px; align-items: center; padding-top: 70px; padding-bottom: 70px; }
    .shop img { display: block; width: 100%; height: 380px; object-fit: cover; border-radius: 28px; background: #cfc5ee; }
    .shop p { max-width: 30em; }
    .shop dl { display: grid; grid-template-columns: auto 1fr; gap: 6px 26px; margin: 20px 0 0; }
    .shop dt { font-weight: 500; }
    .shop dd { margin: 0; }

    footer { background: var(--ink); color: #d8cff5; padding: 34px 0; font-size: 15px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 10px 26px; align-items: center; }
    footer .brand { color: #fff; margin-right: auto; }

    @media (max-width: 1120px) {
      .desk { grid-template-columns: minmax(0, 1fr); }
      .chat { max-width: 520px; width: 100%; }
      .desk h1 { font-size: 48px; }
    }
    @media (max-width: 760px) {
      .wrap { padding: 0 18px; }
      .bar { height: 66px; gap: 14px; }
      .bar nav { display: none; }
      .brand { margin-right: auto; }
      .mine { font-size: 15px; padding: 8px 15px; }
      .desk { gap: 20px; padding-bottom: 32px; padding-top: 4px; }
      .desk h1 { font-size: 37px; }
      .desk .lead { font-size: 17px; margin-top: 10px; }
      .part { font-size: 13px; padding: 5px 11px; }
      .bike { margin: 12px 0 4px; }
      .chat { border-radius: 22px; }
      .talk { padding: 16px; }
      .recall .wrap { display: grid; grid-template-columns: 30px minmax(0, 1fr); align-items: start; font-size: 15px; gap: 8px 12px; }
      .recall a { grid-column: 2; margin: 0; }
      .fix, .shop .wrap { grid-template-columns: minmax(0, 1fr); gap: 30px; padding-top: 48px; padding-bottom: 48px; }
      .fix h2, .shop h2 { font-size: 33px; }
      .guide { grid-template-columns: 74px minmax(0, 1fr); gap: 16px; }
      .guide .code { font-size: 21px; line-height: 46px; }
      .guide h3 { font-size: 18px; }
      .guide span:last-child { display: none; }
      .shop img { height: 230px; }
    }
    .recall p { margin: 0; }
  </style>
</head>

<body>
  <div class="hero">
    <header class="wrap bar">
      <a class="brand" href="/">halden</a>
      <nav aria-label="Main">
        <a href="#fix">Bikes</a>
        <a href="#fix">Batteries</a>
        <a href="#workshop">Workshops</a>
        <a href="/" aria-current="page">Help</a>
      </nav>
      <a class="mine" href="#fix">My bike: City S</a>
    </header>

    <main class="wrap desk">
      <div>
        <h1>What's your bike doing?</h1>
        <p class="lead">Tap the part that's playing up, or tell Jonas and he'll look at it with you.</p>
        <div class="bike">
          <svg viewBox="0 0 860 470" aria-hidden="true" fill="none" stroke-linecap="round" stroke-linejoin="round">
            <ellipse cx="430" cy="452" rx="370" ry="13" fill="#b3a1f3" />
            <g stroke="#231151">
              <circle cx="222" cy="322" r="122" stroke-width="15" />
              <circle cx="642" cy="322" r="122" stroke-width="15" />
              <circle cx="222" cy="322" r="106" stroke-width="3" />
              <circle cx="642" cy="322" r="106" stroke-width="3" />
              <path stroke-width="1.6" d="M222 216v212M116 322h212M147 247l150 150M297 247L147 397M181 224l82 196M263 224l-82 196M124 281l196 82M320 281l-196 82M642 216v212M536 322h212M567 247l150 150M717 247L567 397M601 224l82 196M683 224l-82 196M544 281l196 82M740 281l-196 82" />
            </g>
            <path d="M96 292a130 130 0 0 1 236-38" stroke="#fff" stroke-width="9" />
            <path d="M548 232a130 130 0 0 1 218 48" stroke="#fff" stroke-width="9" />
            <path d="M186 182h158M206 184l18 134" stroke="#231151" stroke-width="7" />
            <rect x="152" y="196" width="92" height="96" rx="12" fill="#ffb98f" stroke="#231151" stroke-width="5" />
            <path d="M152 226h92M186 226v16h24v-16" stroke="#231151" stroke-width="5" />
            <g stroke="#ff6b1a">
              <path d="M222 322l172 14M222 322l122-146" stroke-width="13" />
              <path d="M394 336L336 146" stroke-width="20" />
              <path d="M364 236c70 8 130-16 196-74" stroke-width="18" />
              <path d="M396 332L566 188" stroke-width="34" />
              <path d="M552 120l28 86" stroke-width="22" />
              <path d="M580 206c14 40 40 80 62 116" stroke-width="14" />
            </g>
            <path d="M432 302L538 212" stroke="#231151" stroke-width="22" />
            <path d="M462 276l12-10M482 259l12-10M502 242l12-10" stroke="#45e08c" stroke-width="7" />
            <path d="M336 146l-7-24" stroke="#231151" stroke-width="10" />
            <path d="M276 108c24-10 72-8 100 2 6 8-8 14-26 14-34 0-58 10-74 4-8-4-8-16 0-20z" fill="#231151" stroke="#231151" stroke-width="4" />
            <path d="M552 120l-10-40c-22-8-46-6-64 4" stroke="#231151" stroke-width="10" />
            <path d="M478 84l-34 6" stroke="#231151" stroke-width="17" />
            <rect x="528" y="54" width="42" height="26" rx="6" fill="#fff" stroke="#231151" stroke-width="5" transform="rotate(12 549 67)" />
            <path d="M590 178l30 4" stroke="#231151" stroke-width="8" />
            <circle cx="626" cy="184" r="14" fill="#ffd23c" stroke="#231151" stroke-width="5" />
            <path d="M622 290l-26 22" stroke="#231151" stroke-width="12" />
            <circle cx="642" cy="322" r="26" fill="#cbbcff" stroke="#231151" stroke-width="5" />
            <circle cx="222" cy="322" r="18" fill="#231151" />
            <path d="M222 304l172-6M222 340l172 34" stroke="#231151" stroke-width="4" />
            <circle cx="394" cy="336" r="40" fill="#231151" />
            <circle cx="394" cy="336" r="23" fill="#cbbcff" />
            <path d="M394 336l32 66" stroke="#fff" stroke-width="10" />
            <path d="M410 404h34" stroke="#231151" stroke-width="13" />
            <g stroke="#231151" stroke-width="2.5">
              <path d="M485 254L640 96" />
              <path d="M544 58L494 24" />
              <path d="M642 322L790 372" />
              <path d="M394 366L468 440" />
              <path d="M140 408L84 436" />
              <path d="M300 212L250 74" />
            </g>
            <g fill="#fff" stroke="#231151" stroke-width="3">
              <circle cx="485" cy="254" r="7" /><circle cx="544" cy="62" r="6" /><circle cx="642" cy="322" r="7" /><circle cx="394" cy="362" r="7" /><circle cx="140" cy="408" r="7" /><circle cx="300" cy="212" r="7" />
            </g>
          </svg>
          <a class="part" href="#fix" style="left:77%;top:18%">Battery</a>
          <a class="part" href="#fix" style="left:54%;top:4%">Display</a>
          <a class="part" href="#fix" style="left:90%;top:80%">Brakes</a>
          <a class="part" href="#fix" style="left:55%;top:95%">Motor</a>
          <a class="part" href="#fix" style="left:9%;top:94%">Tyres</a>
          <a class="part" href="#fix" style="left:28%;top:14%">Lock and key</a>
        </div>
      </div>

      <section class="chat" aria-label="Chat with Halden">
        <div class="agent">
          <img src="https://images.unsplash.com/photo-1535713875002-d1d0cf377fde?auto=format&fit=crop&w=130&h=130&q=80" alt="">
          <div><b>Jonas, bike mechanic</b><span>Replies in about 3 minutes</span></div>
        </div>
        <div class="talk">
          <p class="msg">Hi! I can see a City S on your account.</p>
          <p class="msg">Before we start, what's your name?</p>
          <form action="" method="get">
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="First name" name="fname" value="<?php echo $fname; ?>">
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="Last name" name="lname" value="<?php echo $lname; ?>">
            <button class="go" type="submit">Start chatting</button>
          </form>
          <p class="msg queue" role="status">Thanks! You're second in line. What's the bike doing?</p>
          <p class="other">Rather talk? Call 555 0142, 8am to 8pm.</p>
        </div>
      </section>
    </main>
  </div>

  <div class="recall">
    <div class="wrap">
      <svg viewBox="0 0 30 30" aria-hidden="true"><path d="M15 4l12 21H3zM15 12v6M15 21.5v.2" /></svg>
      <p>Safety check: City S bikes sold before March 2025 need a new front mudguard bracket. It's free and takes ten minutes.</p>
      <a href="#workshop">Book yours</a>
    </div>
  </div>

  <section class="wrap fix" id="fix">
    <div class="first">
      <h2>Code on the display?</h2>
      <p>These are the ones people ask about most. Turn the bike off, wait ten seconds, turn it back on. If the code returns, follow the steps.</p>
    </div>
    <div>
      <a class="guide" href="#fix"><span class="code">E07</span><div><h3>Speed sensor can't see the wheel</h3><p>Usually a magnet that has slipped round on its spoke.</p></div><span>4 min fix</span></a>
      <a class="guide" href="#fix"><span class="code">E12</span><div><h3>Battery isn't seated</h3><p>Lift it out, wipe the contacts, push until it clicks twice.</p></div><span>2 min fix</span></a>
      <a class="guide" href="#fix"><span class="code">E21</span><div><h3>Motor is too warm</h3><p>Let it rest in the shade. Long climbs in Turbo can cause this.</p></div><span>20 min wait</span></a>
      <a class="guide" href="#fix"><span class="code">E30</span><div><h3>Brake lever switch is stuck</h3><p>Squeeze both levers a few times. If it stays, don't ride it.</p></div><span>Needs a workshop</span></a>
    </div>
  </section>

  <section class="shop" id="workshop">
    <div class="wrap">
      <img src="https://images.unsplash.com/photo-1507035895480-2b3156c31fc8?auto=format&fit=crop&w=1100&q=75" alt="A bike with orange wheels against a white wall">
      <div>
        <h2>Bring it in, ride it home the same day</h2>
        <p>Drop off before 11 and we'll have most repairs done by closing. We'll lend you a bike while you wait.</p>
        <dl>
          <dt>Quayside</dt><dd>12 Tannery Row, Monday to Saturday</dd>
          <dt>North Mill</dt><dd>Unit 4, Mill Lane, Tuesday to Sunday</dd>
          <dt>Van service</dt><dd>We come to you, from $35</dd>
        </dl>
      </div>
    </div>
  </section>

  <footer>
    <div class="wrap">
      <span class="brand">halden</span>
      <a href="#fix">Manuals</a>
      <a href="#fix">Warranty</a>
      <a href="#workshop">Workshops</a>
      <span>© 2026 Halden Bikes</span>
    </div>
  </footer>
</body>

</html>
