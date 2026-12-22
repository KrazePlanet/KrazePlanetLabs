<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
  $fname = $_GET["fname"];
  $lname = $_GET["lname"];
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Search historical records | Hearthline</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%2312372f'/%3E%3Cpath d='M6 16h8m0-7v14m0-14h12M14 23h12' fill='none' stroke='%23f3b33d' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Alegreya:wght@700;800&family=Alegreya+Sans:wght@400;500;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --spruce: #12372f; --deep: #0b2620; --line: #7fb5a3; --ink: #17231e; --soft: #55665f; --wash: #edf4f1; --gold: #f3b33d; }
    * { box-sizing: border-box; }
    html { scroll-behavior: smooth; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 18px/1.5 "Alegreya Sans", "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3 { font-family: Alegreya, Georgia, serif; font-weight: 800; line-height: 1.05; margin: 0; text-wrap: balance; }
    img { display: block; max-width: 100%; }
    .wrap { max-width: 1320px; margin: 0 auto; padding: 0 32px; }

    .top { background: var(--spruce); color: #fff; }
    .bar { display: flex; align-items: center; gap: 36px; height: 76px; }
    .brand { display: flex; align-items: center; gap: 12px; font: 800 28px/1 Alegreya, Georgia, serif; text-decoration: none; }
    .brand svg { width: 34px; height: 34px; fill: none; stroke: var(--gold); stroke-width: 3; stroke-linecap: round; stroke-linejoin: round; }
    .bar nav { display: flex; gap: 4px; margin-right: auto; }
    .bar nav a { padding: 8px 14px; border-radius: 8px; text-decoration: none; font-weight: 500; color: #d5e6e0; }
    .bar nav a:hover, .bar nav a[aria-current] { color: #fff; background: rgba(255, 255, 255, .1); }
    .signin { font-weight: 700; text-decoration: none; padding: 9px 20px; border: 2px solid rgba(255, 255, 255, .4); border-radius: 8px; }
    .signin:hover { border-color: #fff; }

    .hero { background: var(--spruce); color: #fff; overflow: hidden; margin-top: -1px; }
    .pedigree { display: grid; grid-template-columns: 430px minmax(0, 1fr); padding-top: 34px; padding-bottom: 54px; }
    .pedigree h1 { grid-column: 1; font-size: 54px; letter-spacing: -.015em; margin-bottom: 26px; }
    .root { grid-column: 1; position: relative; background: #fff; color: var(--ink); border-radius: 16px; padding: 24px 26px 22px; box-shadow: 0 24px 50px -20px rgba(0, 0, 0, .55); }
    .row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    label { display: block; font-weight: 700; font-size: 16px; margin-bottom: 5px; }
    .field { width: 100%; height: 48px; padding: 0 13px; border: 1.5px solid #a9b9b2; border-radius: 9px; background: #fff; color: var(--ink); font: 500 18px "Alegreya Sans", "Segoe UI", sans-serif; }
    .field::placeholder { color: #93a39c; }
    .field:focus { outline: 3px solid var(--gold); outline-offset: 1px; border-color: var(--spruce); }
    .go { width: 100%; height: 54px; border: 0; border-radius: 9px; background: var(--gold); color: #24190a; font: 800 20px "Alegreya Sans", "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: #ffc559; }
    .go:focus-visible, a:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }
    .tips { display: flex; justify-content: space-between; margin: 14px 0 0; font-size: 16px; color: var(--soft); }
    .surnames { grid-column: 1; margin: 30px 0 0; font-size: 17px; color: #bfd6ce; }
    .surnames a { color: #fff; text-underline-offset: 4px; margin-right: 12px; white-space: nowrap; }

    .tree { grid-column: 2; grid-row: 2; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); margin: -118px 0 -72px; }
    .gen { display: flex; flex-direction: column; }
    .slot { flex: 1; position: relative; display: flex; align-items: center; padding-left: 52px; }
    .slot::before { content: ""; position: absolute; left: 26px; width: 26px; top: 50%; bottom: 0; border: solid var(--line); border-width: 2px 0 0 2px; border-top-left-radius: 12px; }
    .slot:nth-child(even)::before { top: 0; bottom: 50%; border-width: 0 0 2px 2px; border-radius: 0 0 0 12px; }
    .gen:not(:last-child) .slot::after, .root::after { content: ""; position: absolute; left: 100%; top: calc(50% - 1px); width: 27px; border-top: 2px solid var(--line); }
    .kin { position: relative; z-index: 1; flex: 1; min-width: 0; background: #1b4a40; border: 1.5px solid #3c7667; border-radius: 10px; padding: 9px 13px; line-height: 1.2; text-decoration: none; }
    .kin:hover { border-color: #fff; }
    .kin b { display: block; font: 700 19px/1.15 Alegreya, Georgia, serif; }
    .kin span { font-size: 15px; color: #bfd6ce; }
    .gen:first-child .kin { background: #f4fbf8; border-color: #fff; color: var(--ink); padding: 14px 16px; }
    .gen:first-child .kin span { color: var(--soft); }
    .gen:first-child .kin b { font-size: 22px; }
    .gen:last-child .kin { padding: 6px 12px; }
    .gen:last-child .kin b { font-size: 17px; }
    .gen:last-child .kin span { font-size: 14px; }
    .kin.unknown { background: none; border-style: dashed; border-color: var(--gold); }
    .kin.unknown span { color: var(--gold); font-weight: 700; }
    .kin.blank { background: none; border-style: dashed; color: #9cc0b4; }
    .kin.blank b { font-weight: 700; }

    .results { display: none; background: var(--wash); padding: 56px 0; }
    body:has(#fname:not([value=""])) .results, body:has(#lname:not([value=""])) .results { display: block; }
    .results h2 { font-size: 34px; margin-bottom: 22px; }
    .cols { display: grid; grid-template-columns: 270px minmax(0, 1fr); gap: 36px; align-items: start; }
    .facets { list-style: none; margin: 0; padding: 0; }
    .facets li { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #cfdcd6; }
    .facets li:first-child { font-weight: 800; }
    .hit { display: grid; grid-template-columns: 72px minmax(0, 1fr) auto; gap: 20px; align-items: center; background: #fff; border-radius: 12px; padding: 16px 20px; margin-bottom: 10px; }
    .scan { height: 86px; border-radius: 3px; background: repeating-linear-gradient(#fdfaf0 0 7px, #b9b29a 7px 8px); border: 1px solid #cfc8b0; border-left-width: 9px; }
    .hit h3 { font-size: 22px; }
    .hit p { margin: 4px 0 0; color: var(--soft); }
    .view { font-weight: 800; color: #0f6b54; white-space: nowrap; }

    .collections { padding: 84px 0; }
    .split { display: grid; grid-template-columns: 5fr 7fr; gap: 64px; align-items: stretch; }
    .drawer { position: relative; border-radius: 16px; overflow: hidden; min-height: 460px; background: #3a2b1c; }
    .drawer img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .collections h2, .story h2 { font-size: 44px; }
    .collections .lead { margin: 12px 0 22px; color: var(--soft); max-width: 56ch; }
    .set { display: grid; grid-template-columns: minmax(0, 1fr) 110px 120px; gap: 16px; align-items: baseline; padding: 15px 0; border-top: 1px solid #d3dfd9; text-decoration: none; }
    .set:hover b { text-decoration: underline; text-underline-offset: 4px; }
    .set b { font: 700 22px/1.2 Alegreya, Georgia, serif; }
    .set span { color: var(--soft); }
    .set span:last-child { text-align: right; color: var(--ink); font-weight: 700; font-variant-numeric: tabular-nums; }

    .story { background: var(--gold); color: #2a1c06; }
    .story .split { gap: 0; grid-template-columns: 1fr 1fr; }
    .story .copy { padding: 76px 64px 76px 0; }
    .story p { font-size: 20px; max-width: 48ch; }
    .story .pic { background: url("https://images.unsplash.com/photo-1447069387593-a5de0862481e?auto=format&fit=crop&w=1100&q=75") center/cover #4a3622; min-height: 400px; margin-right: calc(50% - 50vw); }
    .story a { font-weight: 800; text-underline-offset: 5px; }

    footer { background: var(--deep); color: #c3d8d1; padding: 52px 0 34px; font-size: 17px; }
    .foot { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 32px; }
    .foot a { display: block; text-decoration: none; padding: 4px 0; }
    .foot a:hover { color: #fff; text-decoration: underline; }
    .foot strong { display: block; color: #fff; font-size: 18px; margin-bottom: 8px; }
    .legal { border-top: 1px solid #23483f; margin-top: 34px; padding-top: 20px; font-size: 16px; }

    @media (max-width: 1180px) {
      .pedigree { grid-template-columns: 400px minmax(0, 1fr); }
      .tree { grid-template-columns: repeat(2, minmax(0, 1fr)); }
      .gen:last-child { display: none; }
      .gen:nth-child(2) .slot::after { display: none; }
    }
    @media (max-width: 860px) {
      .wrap { padding: 0 18px; }
      .bar { gap: 14px; height: 64px; }
      .bar nav { display: none; }
      .brand { margin-right: auto; font-size: 25px; }
      .pedigree { grid-template-columns: minmax(0, 1fr); padding-top: 18px; }
      .pedigree h1 { font-size: 39px; margin-bottom: 20px; }
      .root { padding: 20px 18px; }
      .root::after { display: none; }
      .tree { grid-column: 1; grid-row: auto; margin: 34px 0 0; min-height: 330px; }
      .gen:first-child .slot { padding-left: 0; }
      .gen:first-child .slot::before { display: none; }
      .gen:nth-child(2) .slot { padding-left: 36px; }
      .slot::before { left: 18px; width: 18px; }
      .gen:not(:last-child) .slot::after { width: 19px; }
      .gen:first-child .kin { padding: 11px 12px; }
      .gen:first-child .kin b { font-size: 19px; }
      .kin b { font-size: 17px; }
      .kin span { font-size: 14px; }
      .surnames { grid-row: 3; }
      .cols, .split, .story .split { grid-template-columns: minmax(0, 1fr); gap: 28px; }
      .hit { grid-template-columns: 52px minmax(0, 1fr); padding: 14px; }
      .view { grid-column: 2; }
      .collections { padding: 48px 0; }
      .collections h2, .story h2 { font-size: 34px; }
      .drawer { min-height: 230px; }
      .set { grid-template-columns: minmax(0, 1fr) auto; }
      .set span:nth-child(2) { grid-column: 1; grid-row: 2; }
      .set span:last-child { grid-column: 2; grid-row: 1; }
      .story .copy { padding: 44px 0 0; }
      .story .pic { min-height: 250px; margin: 0 -18px; }
      .foot { grid-template-columns: 1fr 1fr; }
    }
  </style>
</head>

<body>
  <header class="top">
    <div class="wrap bar">
      <a class="brand" href="/">
        <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M3 16h9m0-9v18m0-18h17M12 25h17" /></svg>
        Hearthline
      </a>
      <nav aria-label="Main">
        <a href="#records" aria-current="page">Records</a>
        <a href="#tree">Family trees</a>
        <a href="#collections">Collections</a>
        <a href="#stories">Stories</a>
        <a href="#help">Help</a>
      </nav>
      <a class="signin" href="#help">Sign in</a>
    </div>
  </header>

  <main>
    <section class="hero" id="records">
      <div class="wrap pedigree">
        <h1>Start with one name and work back</h1>

        <form class="root" action="" method="get">
          <div class="row">
            <div>
              <label for="fname">First name</label>
              <input class="field" type="text" id="fname" placeholder="Clara" name="fname" value="<?php echo $fname; ?>">
            </div>
            <div>
              <label for="lname">Last name</label>
              <input class="field" type="text" id="lname" placeholder="Thorsby" name="lname" value="<?php echo $lname; ?>">
            </div>
          </div>
          <div class="row">
            <div>
              <label for="place">Place they lived</label>
              <input class="field" type="text" id="place" placeholder="Town or county">
            </div>
            <div>
              <label for="born">Birth year</label>
              <input class="field" type="text" id="born" inputmode="numeric" placeholder="About 1899">
            </div>
          </div>
          <button class="go" type="submit">Search 1.4 billion records</button>
          <p class="tips"><a href="#collections">Browse by collection</a><a href="#help">Search tips</a></p>
        </form>

        <div class="tree" id="tree" aria-label="Example family tree">
          <div class="gen">
            <div class="slot"><a class="kin" href="#tree"><b>Edmund Averill</b><span>1894 to 1971, Halifax</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Clara Thorsby</b><span>1899 to 1983, Truro</span></a></div>
          </div>
          <div class="gen">
            <div class="slot"><a class="kin" href="#tree"><b>Josiah Averill</b><span>1861 to 1929</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Hannah Pike</b><span>1866 to 1941</span></a></div>
            <div class="slot"><a class="kin unknown" href="#tree"><b>Father unknown</b><span>3 possible matches</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Margit Thorsby</b><span>1870 to 1952</span></a></div>
          </div>
          <div class="gen">
            <div class="slot"><a class="kin" href="#tree"><b>Silas Averill</b><span>1830 to 1902</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Ruth Corbin</b><span>1834 to 1880</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Abel Pike</b><span>1829 to 1911</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Esther Loyd</b><span>1838 to 1899</span></a></div>
            <div class="slot"><a class="kin blank" href="#tree"><b>Add father</b></a></div>
            <div class="slot"><a class="kin blank" href="#tree"><b>Add mother</b></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Nils Thorsby</b><span>1841 to 1920</span></a></div>
            <div class="slot"><a class="kin" href="#tree"><b>Inge Dahl</b><span>1845 to 1926</span></a></div>
          </div>
        </div>

        <p class="surnames">Searched most this week:<br>
          <a href="/">Whitcombe</a> <a href="/">Okafor</a> <a href="/">Lindqvist</a> <a href="/">Mac Giolla</a>
        </p>
      </div>
    </section>

    <section class="results" aria-label="Search results">
      <div class="wrap">
        <h2>1,284 records match this name</h2>
        <div class="cols">
          <ul class="facets">
            <li><span>All records</span><span>1,284</span></li>
            <li><span>Census and electoral rolls</span><span>612</span></li>
            <li><span>Births, marriages, deaths</span><span>431</span></li>
            <li><span>Passenger lists</span><span>158</span></li>
            <li><span>Military service</span><span>83</span></li>
          </ul>
          <div>
            <article class="hit">
              <div class="scan"></div>
              <div><h3>Census household return, 1911</h3><p>Colchester County. Age 12, living with mother and two brothers.</p></div>
              <a class="view" href="#collections">View image</a>
            </article>
            <article class="hit">
              <div class="scan"></div>
              <div><h3>Marriage register, St Brendan's parish</h3><p>Signed 4 June 1921. Two witnesses named on the entry.</p></div>
              <a class="view" href="#collections">View image</a>
            </article>
            <article class="hit">
              <div class="scan"></div>
              <div><h3>Passenger list, SS Carmarthen</h3><p>Arrived 19 September 1887. Travelling with one trunk.</p></div>
              <a class="view" href="#collections">View image</a>
            </article>
          </div>
        </div>
      </div>
    </section>

    <section class="collections" id="collections">
      <div class="wrap split">
        <div class="drawer"><img src="https://images.unsplash.com/photo-1461360370896-922624d12aa1?auto=format&fit=crop&w=900&q=75" alt="A drawer of old photographs and index cards"></div>
        <div>
          <h2>Popular record collections</h2>
          <p class="lead">Scanned from parish chests, port offices and town halls, then transcribed by volunteers so you can search every name on the page.</p>
          <a class="set" href="#collections"><b>Atlantic passenger arrivals</b><span>1865 to 1935</span><span>38,210,400</span></a>
          <a class="set" href="#collections"><b>Parish baptisms and burials</b><span>1690 to 1900</span><span>112,906,118</span></a>
          <a class="set" href="#collections"><b>Household census returns</b><span>1851 to 1921</span><span>204,551,732</span></a>
          <a class="set" href="#collections"><b>Merchant navy crew cards</b><span>1918 to 1941</span><span>1,480,265</span></a>
          <a class="set" href="#collections"><b>Mill and factory wage books</b><span>1880 to 1939</span><span>6,072,840</span></a>
        </div>
      </div>
    </section>

    <section class="story" id="stories">
      <div class="wrap split">
        <div class="copy">
          <h2>Forty letters in a biscuit tin</h2>
          <p>Tomas Averill knew his grandmother's maiden name and nothing else. A return address on one envelope led to a boarding house, a ship's crew card, and a cousin living nine streets away.</p>
          <a href="#stories">Read how he traced her</a>
        </div>
        <div class="pic" role="img" aria-label="A bundle of old letters and photographs tied with string"></div>
      </div>
    </section>
  </main>

  <footer id="help">
    <div class="wrap">
      <div class="foot">
        <div><strong>Hearthline</strong>Family history records from 41 archives,<br>transcribed by 9,000 volunteers.</div>
        <div><strong>Records</strong><a href="#collections">Census</a><a href="#collections">Church</a><a href="#collections">Immigration</a></div>
        <div><strong>Help</strong><a href="#help">Getting started</a><a href="#help">Reading old handwriting</a><a href="#help">Contact an archivist</a></div>
        <div><strong>Company</strong><a href="#help">Volunteer</a><a href="#help">Privacy</a><a href="#help">Terms</a></div>
      </div>
      <p class="legal">© 2026 Hearthline Records Ltd.</p>
    </div>
  </footer>
</body>

</html>
