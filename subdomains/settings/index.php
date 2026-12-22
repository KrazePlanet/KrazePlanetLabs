<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}
elseif(isset($_GET["q"])){
    echo htmlspecialchars($_GET["q"], ENT_QUOTES);
}
elseif(isset($_GET["s"])){
    echo htmlspecialchars($_GET["s"], ENT_QUOTES);
}
elseif(isset($_GET["search"])){
    echo htmlspecialchars($_GET["search"], ENT_QUOTES);
}
elseif(isset($_GET["lang"])){
    echo htmlspecialchars($_GET["lang"], ENT_QUOTES);
}
elseif(isset($_GET["keyword"])){
    echo htmlspecialchars($_GET["keyword"], ENT_QUOTES);
}
elseif(isset($_GET["query"])){
    echo htmlspecialchars($_GET["query"], ENT_QUOTES);
}
elseif(isset($_GET["page"])){
    echo htmlspecialchars($_GET["page"], ENT_QUOTES);
}
elseif(isset($_GET["keywords"])){
    echo htmlspecialchars($_GET["keywords"], ENT_QUOTES);
}
elseif(isset($_GET["year"])){
    echo htmlspecialchars($_GET["year"], ENT_QUOTES);
}
elseif(isset($_GET["view"])){
    echo htmlspecialchars($_GET["view"], ENT_QUOTES);
}
elseif(isset($_GET["email"])){
    echo htmlspecialchars($_GET["email"], ENT_QUOTES);
}
elseif(isset($_GET["type"])){
    echo htmlspecialchars($_GET["type"], ENT_QUOTES);
}
elseif(isset($_GET["name"])){
    echo htmlspecialchars($_GET["name"], ENT_QUOTES);
}
elseif(isset($_GET["p"])){
    echo htmlspecialchars($_GET["p"], ENT_QUOTES);
}
elseif(isset($_GET["callback"])){
    echo htmlspecialchars($_GET["callback"], ENT_QUOTES);
}
elseif(isset($_GET["jsonp"])){
    echo htmlspecialchars($_GET["jsonp"], ENT_QUOTES);
}
elseif(isset($_GET["api_key"])){
    echo htmlspecialchars($_GET["api_key"], ENT_QUOTES);
}
elseif(isset($_GET["api"])){
    echo htmlspecialchars($_GET["api"], ENT_QUOTES);
}
elseif(isset($_GET["password"])){
    echo htmlspecialchars($_GET["password"], ENT_QUOTES);
}
elseif(isset($_GET["email"])){
    echo htmlspecialchars($_GET["email"], ENT_QUOTES);
}
elseif(isset($_GET["emailto"])){
    echo htmlspecialchars($_GET["emailto"], ENT_QUOTES);
}
elseif(isset($_GET["token"])){
    echo htmlspecialchars($_GET["token"], ENT_QUOTES);
}
elseif(isset($_GET["username"])){
    echo htmlspecialchars($_GET["username"], ENT_QUOTES);
}
elseif(isset($_GET["csrf_token"])){
    echo htmlspecialchars($_GET["csrf_token"], ENT_QUOTES);
}
elseif(isset($_GET["unsubscribe_token"])){
    echo htmlspecialchars($_GET["unsubscribe_token"], ENT_QUOTES);
}
elseif(isset($_GET["id"])){
    echo htmlspecialchars($_GET["id"], ENT_QUOTES);
}
elseif(isset($_GET["item"])){
    echo htmlspecialchars($_GET["item"], ENT_QUOTES);
}
elseif(isset($_GET["page_id"])){
    echo htmlspecialchars($_GET["page_id"], ENT_QUOTES);
}
elseif(isset($_GET["month"])){
    echo htmlspecialchars($_GET["month"], ENT_QUOTES);
}
elseif(isset($_GET["immagine"])){
    echo htmlspecialchars($_GET["immagine"], ENT_QUOTES);
}
elseif(isset($_GET["list_type"])){
    echo htmlspecialchars($_GET["list_type"], ENT_QUOTES);
}
elseif(isset($_GET["url"])){
    echo htmlspecialchars($_GET["url"], ENT_QUOTES);
}
elseif(isset($_GET["terms"])){
    echo htmlspecialchars($_GET["terms"], ENT_QUOTES);
}
elseif(isset($_GET["categoryid"])){
    echo htmlspecialchars($_GET["categoryid"], ENT_QUOTES);
}
elseif(isset($_GET["key"])){
    echo htmlspecialchars($_GET["key"], ENT_QUOTES);
}
elseif(isset($_GET["l"])){
    echo htmlspecialchars($_GET["l"], ENT_QUOTES);
}
elseif(isset($_GET["begindate"])){
    echo htmlspecialchars($_GET["begindate"], ENT_QUOTES);
}
elseif(isset($_GET["enddate"])){
    echo htmlspecialchars($_GET["enddate"], ENT_QUOTES);
}
elseif(isset($_GET["academy"])){
    $academy = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['academy']);
    echo $academy;
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Settings | Hihat</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='16' fill='%230a2327'/%3E%3Cpath d='M16 5v22' stroke='%23ffb08a' stroke-width='2.5'/%3E%3Cellipse cx='16' cy='13' rx='12' ry='3.4' fill='%23ffb08a'/%3E%3Cellipse cx='16' cy='20' rx='12' ry='3.4' fill='%2393e6d3'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@500;600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root { --pit: #0a2327; --deck: #12343a; --edge: #28545c; --peach: #ffb08a; --mint: #93e6d3; --text: #eef7f5; --soft: #a6c6c5; }
    *, ::before, ::after { box-sizing: border-box; }
    body { margin: 0; background: var(--mint); color: var(--pit); text-align: center; font: 700 16px/40px Urbanist, "Segoe UI", sans-serif; }
    .app { display: grid; grid-template-columns: 244px minmax(0, 1fr); grid-template-rows: minmax(calc(100vh - 84px), auto) 84px; background: var(--pit); color: var(--text); text-align: left; font-weight: 600; font-size: 17px; line-height: 1.45; }
    a { color: inherit; text-decoration: none; }
    h1, h2, p { margin: 0; }
    svg.ic { width: 21px; height: 21px; flex: none; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    :focus-visible { outline: 3px solid var(--mint); outline-offset: 3px; }

    .side { padding: 26px 16px; border-right: 1px solid var(--edge); }
    .brand { display: flex; align-items: center; gap: 11px; padding: 0 12px 24px; font-size: 29px; font-weight: 900; letter-spacing: -.045em; line-height: 1; }
    .brand svg { width: 38px; }
    .side nav a { display: flex; align-items: center; gap: 13px; white-space: nowrap; padding: 9px 13px; border-radius: 99px; color: var(--soft); font-weight: 700; }
    .side nav a:hover { background: var(--deck); color: var(--text); }
    .side nav a[aria-current] { background: var(--mint); color: var(--pit); }
    .side nav:last-child a { gap: 11px; padding: 7px 9px; font-size: 16px; }
    .side h2 { font-size: 15px; font-weight: 700; color: var(--soft); padding: 26px 13px 6px; }
    .side img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; }

    .me { position: relative; overflow: hidden; padding: 44px 48px 40px; }
    .who { position: relative; display: flex; align-items: center; gap: 26px; }
    .who img { width: 132px; height: 132px; border-radius: 50%; object-fit: cover; flex: none; background: var(--deck); }
    .who h1 { font-size: 80px; font-weight: 900; letter-spacing: -.055em; line-height: .95; color: var(--peach); max-width: 8.5em; overflow-wrap: anywhere; }
    .who p { color: var(--soft); margin-top: 10px; }
    .me form { position: relative; display: grid; grid-template-columns: 1fr 1fr auto; gap: 12px; align-items: end; margin-top: 30px; max-width: 690px; }
    .me label { display: block; font-size: 15px; padding: 0 0 5px 22px; color: var(--soft); }
    .field { display: block; width: 100%; height: 54px; border: 2px solid var(--edge); border-radius: 99px; background: var(--deck); color: var(--text); padding: 0 22px; font: 700 18px Urbanist, "Segoe UI", sans-serif; }
    .field::placeholder { color: #6f9497; font-weight: 600; }
    .field:focus { outline: 0; border-color: var(--mint); }
    .save { height: 54px; border: 0; border-radius: 99px; background: var(--peach); color: var(--pit); padding: 0 28px; font: 800 18px Urbanist, "Segoe UI", sans-serif; cursor: pointer; }
    .save:hover { background: #ffc6aa; }
    .ok { display: none; grid-column: 1 / -1; padding-left: 22px; color: var(--mint); }
    form:has(#fname:not([value=""])) .ok, form:has(#lname:not([value=""])) .ok { display: block; }
    .hat { position: absolute; right: -150px; top: 4px; width: 560px; transform: rotate(-9deg); }
    .hat .lid { transform-origin: 280px 140px; }
    .app.on .hat .lid { animation: tap .56s cubic-bezier(.3, 0, .4, 1) infinite; }
    @keyframes tap { 0%, 100% { transform: translateY(0); } 22% { transform: translateY(19px); } 60% { transform: translateY(0) rotate(.6deg); } }
    @media (prefers-reduced-motion: reduce) { .app.on .hat .lid { animation: none; } }

    .sets { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(0, 1fr); gap: 48px; padding: 0 48px 48px; align-items: start; }
    .sets h2 { font-size: 27px; font-weight: 800; letter-spacing: -.03em; line-height: 1.1; }
    .eq { background: var(--peach); color: var(--pit); border-radius: 36px; padding: 28px 32px 30px; }
    .eq .top { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
    .eq .top h2 { margin-right: auto; }
    .eq button { border: 0; border-radius: 99px; background: none; color: var(--pit); padding: 7px 14px; font: 700 16px Urbanist, "Segoe UI", sans-serif; cursor: pointer; }
    .eq button:hover { background: #ffc6aa; }
    .eq button[aria-pressed="true"] { background: var(--pit); color: var(--peach); }
    .desk { position: relative; display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); margin: 20px -10px 0; }
    .desk svg { position: absolute; left: 0; top: 0; width: 100%; height: 200px; overflow: visible; }
    .desk path { vector-effect: non-scaling-stroke; }
    .desk label { position: relative; text-align: center; font-size: 15px; font-weight: 700; }
    .desk input { appearance: none; -webkit-appearance: none; display: block; writing-mode: vertical-lr; direction: rtl; width: 24px; height: 200px; margin: 0 auto 8px; background: linear-gradient(90deg, #0000 11px, rgba(10, 35, 39, .28) 0 13px, #0000 0); cursor: grab; }
    .desk input::-webkit-slider-thumb { appearance: none; -webkit-appearance: none; width: 24px; height: 24px; border-radius: 50%; background: var(--pit); border: 6px solid var(--mint); }
    .desk input::-moz-range-thumb { width: 12px; height: 12px; border-radius: 50%; background: var(--pit); border: 6px solid var(--mint); }
    .desk input::-moz-range-track { background: none; }
    .sw { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 15px; font-weight: 700; cursor: pointer; }
    .sw:first-of-type { margin-top: 18px; }
    .sw input { appearance: none; -webkit-appearance: none; position: relative; flex: none; width: 54px; height: 30px; margin: 0; border-radius: 99px; background: rgba(10, 35, 39, .28); cursor: pointer; transition: background .15s; }
    .sw input::before { content: ""; position: absolute; left: 4px; top: 4px; width: 22px; height: 22px; border-radius: 50%; background: #fff; transition: transform .15s; }
    .sw input:checked { background: var(--pit); }
    .sw input:checked::before { transform: translateX(24px); background: var(--mint); }

    .opts > div + div { margin-top: 34px; }
    .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
    .chips a { border: 2px solid var(--edge); border-radius: 99px; padding: 6px 17px; font-weight: 700; }
    .chips a:hover { border-color: var(--mint); }
    .chips a[aria-current] { background: var(--mint); border-color: var(--mint); color: var(--pit); }
    .looks { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-top: 14px; }
    .looks a { font-weight: 700; }
    .looks svg { display: block; width: 100%; border-radius: 20px; background: var(--deck); border: 2px solid var(--edge); margin-bottom: 7px; }
    .looks a:hover svg, .looks a[aria-current] svg { border-color: var(--mint); }
    .kbps { margin-top: 8px; }
    .kbps a { display: flex; align-items: center; gap: 13px; padding: 9px 0; font-weight: 700; }
    .kbps a::before { content: ""; width: 20px; height: 20px; border-radius: 50%; border: 2px solid var(--soft); }
    .kbps a[aria-current]::before { border: 6px solid var(--mint); background: var(--pit); }
    .kbps a:hover { color: var(--mint); }
    .kbps small { margin-left: auto; font-size: 16px; font-weight: 600; color: var(--soft); }

    .player { grid-column: 1 / -1; position: sticky; bottom: 0; z-index: 2; display: grid; grid-template-columns: 1fr minmax(0, 560px) 1fr; align-items: center; gap: 24px; background: #06191c; border-top: 1px solid var(--edge); padding: 0 22px; }
    .now { display: flex; align-items: center; gap: 13px; line-height: 1.25; min-width: 0; }
    .now img { width: 54px; height: 54px; border-radius: 12px; object-fit: cover; }
    .now span { display: block; color: var(--soft); font-size: 15px; }
    .keys { display: flex; align-items: center; justify-content: center; gap: 20px; }
    .keys button { border: 0; background: none; color: var(--text); padding: 0; cursor: pointer; display: grid; place-items: center; }
    .keys svg { width: 20px; fill: currentColor; }
    .keys .go { width: 46px; height: 46px; border-radius: 50%; background: var(--text); color: var(--pit); flex: none; }
    .go .b { display: none; }
    .on .go .a { display: none; }
    .on .go .b { display: block; }
    .time { flex: 1; display: grid; grid-template-columns: auto 1fr auto; gap: 11px; align-items: center; font-size: 14px; color: var(--soft); font-variant-numeric: tabular-nums; }
    .time i { height: 5px; border-radius: 5px; background: linear-gradient(90deg, var(--peach) 47%, var(--edge) 0); }
    .vol { justify-self: end; display: flex; align-items: center; gap: 11px; color: var(--soft); }
    .vol i { width: 110px; height: 5px; border-radius: 5px; background: linear-gradient(90deg, var(--text) 70%, var(--edge) 0); }

    @media (max-width: 1180px) {
      .sets { grid-template-columns: minmax(0, 1fr); }
      .who h1 { font-size: 58px; }
      .hat { opacity: .3; }
    }
    @media (max-width: 760px) {
      .app { grid-template-columns: minmax(0, 1fr); grid-template-rows: auto auto 74px; }
      .side { border: 0; padding: 16px 0 0; }
      .brand { padding: 0 18px 12px; font-size: 25px; }
      .side nav { display: flex; overflow-x: auto; scrollbar-width: none; padding: 0 12px; }
      .side nav a { white-space: nowrap; padding: 7px 14px; }
      .side nav svg, .side h2, .side nav:last-child { display: none; }
      .me { padding: 26px 18px 30px; }
      .who { gap: 16px; }
      .who img { width: 84px; height: 84px; }
      .who h1 { font-size: 42px; }
      .who p { margin-top: 5px; font-size: 16px; }
      .me form { grid-template-columns: 1fr 1fr; gap: 12px 10px; margin-top: 22px; }
      .me form .save { grid-column: 1 / -1; }
      .me label { padding-left: 16px; }
      .field { padding: 0 16px; }
      .ok { padding: 0; }
      .hat { display: none; }
      .sets { padding: 0 18px 34px; gap: 36px; }
      .eq { padding: 24px 18px 26px; border-radius: 28px; margin: 0 -6px; }
      .eq .top h2 { width: 100%; }
      .eq button { padding: 7px 12px; }
      .desk { margin: 16px -8px 0; }
      .desk label { font-size: 13px; }
      .player { grid-template-columns: minmax(0, 1fr) auto; padding: 0 14px; gap: 12px; }
      .time, .vol { display: none; }
      .keys { gap: 14px; }
    }
  </style>
</head>

<body>
  <div class="app" id="app">
    <aside class="side">
      <a class="brand" href="/">
        <svg viewBox="0 0 40 32" aria-hidden="true"><path d="M20 0v32" stroke="#ffb08a" stroke-width="3" /><ellipse cx="20" cy="11" rx="19" ry="5" fill="#ffb08a" /><ellipse cx="20" cy="21" rx="19" ry="5" fill="#93e6d3" /></svg>
        Hihat
      </a>
      <nav aria-label="Main">
        <a href="/?page=home"><svg class="ic" viewBox="0 0 22 22"><path d="M3 10l8-7 8 7v9h-5v-5H8v5H3z" /></svg>Home</a>
        <a href="/?page=search"><svg class="ic" viewBox="0 0 22 22"><circle cx="10" cy="10" r="6.5" /><path d="M15 15l5 5" /></svg>Search</a>
        <a href="/?page=library"><svg class="ic" viewBox="0 0 22 22"><path d="M4 3v16M9 3v16M14 4l4 15" /></svg>Your library</a>
        <a href="/?page=academy"><svg class="ic" viewBox="0 0 22 22"><path d="M8 17V5l10-2v12" /><circle cx="5.5" cy="17" r="2.5" /><circle cx="15.5" cy="15" r="2.5" /></svg>Artist Academy</a>
        <a href="/" aria-current="page"><svg class="ic" viewBox="0 0 22 22"><path d="M3 6h10M17 6h2M3 16h2M9 16h10" /><circle cx="15" cy="6" r="2" /><circle cx="7" cy="16" r="2" /></svg>Settings</a>
      </nav>
      <h2>Playlists</h2>
      <nav aria-label="Playlists">
        <a href="/?id=311"><img src="https://images.unsplash.com/photo-1483412033650-1015ddeb83d1?auto=format&fit=crop&w=90&h=90&q=70" alt="">Sunday sweeping</a>
        <a href="/?id=298"><img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=90&h=90&q=70" alt="">Night bus home</a>
        <a href="/?id=274"><img src="https://images.unsplash.com/photo-1510915361894-db8b60106cb1?auto=format&fit=crop&w=90&h=90&q=70" alt="">Dad's van, 1998</a>
        <a href="/?id=260"><img src="https://images.unsplash.com/photo-1514320291840-2e0a9bf2a9ae?auto=format&fit=crop&w=90&h=90&q=70" alt="">Songs with claps</a>
      </nav>
    </aside>

    <main>
      <section class="me">
        <svg class="hat" viewBox="0 0 560 330" aria-hidden="true">
          <rect x="275" y="0" width="10" height="330" fill="#3b6a72" />
          <ellipse cx="280" cy="196" rx="272" ry="60" fill="#5fb7a6" />
          <ellipse cx="280" cy="190" rx="272" ry="60" fill="#93e6d3" />
          <g class="lid">
            <ellipse cx="280" cy="146" rx="272" ry="60" fill="#d97f55" />
            <ellipse cx="280" cy="140" rx="272" ry="60" fill="#ffb08a" />
            <g fill="none" stroke="#ec9468" stroke-width="2">
              <ellipse cx="280" cy="139" rx="238" ry="51" /><ellipse cx="280" cy="138" rx="204" ry="43" /><ellipse cx="280" cy="137" rx="170" ry="35" /><ellipse cx="280" cy="136" rx="136" ry="28" />
            </g>
            <path d="M206 134c14-44 134-44 148 0 0 22-148 22-148 0z" fill="#ffc9ae" />
            <path d="M262 108h36l-6-20h-24z" fill="#d97f55" />
          </g>
          <rect x="275" y="0" width="10" height="92" fill="#3b6a72" />
        </svg>
        <div class="who">
          <img src="https://images.unsplash.com/photo-1531746020798-e6953c6e8e04?auto=format&fit=crop&w=300&h=300&q=75" alt="Your photo">
          <div>
            <h1 id="who">Juno Okafor</h1>
            <p>@junebug, listening since 2019</p>
          </div>
        </div>
        <form action="" method="get">
          <div>
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="Juno" name="fname" value="<?php echo $fname; ?>">
          </div>
          <div>
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="Okafor" name="lname" value="<?php echo $lname; ?>">
          </div>
          <button class="save" type="submit">Save name</button>
          <p class="ok" role="status">Saved. Playlists you share will show it in a minute or two.</p>
        </form>
      </section>

      <div class="sets">
        <section class="eq">
          <div class="top">
            <h2>Sound</h2>
            <button type="button" data-set="0,0,0,0,0,0,0,0">Flat</button>
            <button type="button" data-set="8,6,3,-1,-2,1,4,5" aria-pressed="true">Kitchen speaker</button>
            <button type="button" data-set="-4,-2,1,5,6,4,1,-1">Voices</button>
            <button type="button" data-set="-9,-6,-2,1,2,0,-5,-8">Neighbours asleep</button>
          </div>
          <div class="desk">
            <svg viewBox="0 0 800 200" preserveAspectRatio="none" aria-hidden="true"><path id="wash" fill="#ff966a" /><path id="curve" fill="none" stroke="#0a2327" stroke-width="3" /></svg>
            <label><input type="range" min="-12" max="12" value="8" aria-label="60 hertz">60</label>
            <label><input type="range" min="-12" max="12" value="6" aria-label="150 hertz">150</label>
            <label><input type="range" min="-12" max="12" value="3" aria-label="400 hertz">400</label>
            <label><input type="range" min="-12" max="12" value="-1" aria-label="1 kilohertz">1k</label>
            <label><input type="range" min="-12" max="12" value="-2" aria-label="2.4 kilohertz">2.4k</label>
            <label><input type="range" min="-12" max="12" value="1" aria-label="6 kilohertz">6k</label>
            <label><input type="range" min="-12" max="12" value="4" aria-label="10 kilohertz">10k</label>
            <label><input type="range" min="-12" max="12" value="5" aria-label="15 kilohertz">15k</label>
          </div>
          <label class="sw">Keep every song at the same volume<input type="checkbox" checked></label>
          <label class="sw">Fade songs into each other<input type="checkbox"></label>
          <label class="sw">Keep playing when headphones come out<input type="checkbox"></label>
        </section>

        <section class="opts">
          <div>
            <h2>Language</h2>
            <div class="chips">
              <a href="/?lang=en" aria-current="true">English</a>
              <a href="/?lang=es">Español</a>
              <a href="/?lang=hi">हिन्दी</a>
              <a href="/?lang=pt">Português</a>
              <a href="/?lang=yo">Yorùbá</a>
              <a href="/?lang=ja">日本語</a>
            </div>
          </div>
          <div>
            <h2>Library view</h2>
            <div class="looks">
              <a href="/?view=covers" aria-current="true"><svg viewBox="0 0 160 84" aria-hidden="true"><g fill="#28545c"><rect x="14" y="14" width="38" height="38" rx="8" /><rect x="61" y="14" width="38" height="38" rx="8" fill="#ffb08a" /><rect x="108" y="14" width="38" height="38" rx="8" /><rect x="14" y="60" width="26" height="6" rx="3" /><rect x="61" y="60" width="30" height="6" rx="3" /><rect x="108" y="60" width="22" height="6" rx="3" /></g></svg>Covers</a>
              <a href="/?view=list"><svg viewBox="0 0 160 84" aria-hidden="true"><g fill="#28545c"><rect x="14" y="15" width="14" height="14" rx="4" fill="#ffb08a" /><rect x="36" y="19" width="84" height="6" rx="3" /><rect x="14" y="35" width="14" height="14" rx="4" /><rect x="36" y="39" width="104" height="6" rx="3" /><rect x="14" y="55" width="14" height="14" rx="4" /><rect x="36" y="59" width="70" height="6" rx="3" /></g></svg>List</a>
            </div>
          </div>
          <div>
            <h2>Download quality</h2>
            <div class="kbps">
              <a href="/?type=light">Light<small>24 MB an album</small></a>
              <a href="/?type=good" aria-current="true">Good<small>90 MB an album</small></a>
              <a href="/?type=lossless">Lossless<small>310 MB an album</small></a>
            </div>
          </div>
        </section>
      </div>
    </main>

    <footer class="player">
      <div class="now">
        <img src="https://images.unsplash.com/photo-1511379938547-c1f69419868d?auto=format&fit=crop&w=130&h=130&q=70" alt="">
        <div>Kettle Drum Heart<span>Odalys and the Lamps</span></div>
      </div>
      <div class="keys">
        <button type="button" aria-label="Previous"><svg viewBox="0 0 20 20"><path d="M3 3h3v14H3zM18 3v14L7 10z" /></svg></button>
        <button class="go" id="go" type="button" aria-label="Play or pause"><svg class="a" viewBox="0 0 20 20"><path d="M6 3l11 7-11 7z" /></svg><svg class="b" viewBox="0 0 20 20"><path d="M4 3h4v14H4zM12 3h4v14h-4z" /></svg></button>
        <button type="button" aria-label="Next"><svg viewBox="0 0 20 20"><path d="M14 3h3v14h-3zM2 3l11 7-11 7z" /></svg></button>
        <div class="time">1:41<i></i>3:36</div>
      </div>
      <div class="vol"><svg class="ic" viewBox="0 0 22 22" aria-hidden="true"><path d="M3 8v6h4l5 4V4L7 8zM16 8a4 4 0 0 1 0 6" /></svg><i></i></div>
    </footer>
  </div>

  <script>
    (function () {
      var first = document.getElementById('fname'), last = document.getElementById('lname'), who = document.getElementById('who');
      function name() { who.textContent = (first.value + ' ' + last.value).trim() || 'Juno Okafor'; }
      first.addEventListener('input', name); last.addEventListener('input', name); name();

      var bands = [].slice.call(document.querySelectorAll('.desk input')), sets = [].slice.call(document.querySelectorAll('.eq button'));
      function draw() {
        var p = bands.map(function (b, i) { return [(i + .5) * 100, 100 - b.value / 12 * 88]; });
        var d = 'M0 ' + p[0][1] + 'L' + p[0].join(' ');
        for (var i = 1; i < p.length; i++) d += 'C' + (p[i][0] - 50) + ' ' + p[i - 1][1] + ' ' + (p[i][0] - 50) + ' ' + p[i][1] + ' ' + p[i].join(' ');
        d += 'L800 ' + p[7][1];
        document.getElementById('curve').setAttribute('d', d);
        document.getElementById('wash').setAttribute('d', d + 'V200H0Z');
      }
      function press(which) { sets.forEach(function (s) { s.setAttribute('aria-pressed', s === which); }); }
      bands.forEach(function (b) { b.addEventListener('input', function () { press(); draw(); }); });
      sets.forEach(function (s) { s.addEventListener('click', function () { s.dataset.set.split(',').forEach(function (v, i) { bands[i].value = v; }); press(s); draw(); }); });
      draw();
      document.getElementById('go').addEventListener('click', function () { document.getElementById('app').classList.toggle('on'); });
    })();
  </script>
</body>

</html>
