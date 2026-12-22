<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){;
    $fname = str_replace(array('script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','img','image', 'svg'), '', $_GET['fname']);
    $lname = str_replace(array('script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','img','image', 'svg'), '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Find a doctor | Bramwell Hospital</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Cpath d='M16 4v24' stroke='%231769d2' stroke-width='8' stroke-linecap='round'/%3E%3Cpath d='M4 16h24' stroke='%23f0503c' stroke-width='8' stroke-linecap='round'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --ink: #0c2a35; --soft: #546b75; --rule: #d8e0e3; --red: #ee4b3a; --yellow: #f7b900; --blue: #1769d2; --cyan: #10a3c2; --purple: #7b4fd1; --green: #1a9a57; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 16px/1.55 "Public Sans", "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3 { margin: 0; line-height: 1.1; letter-spacing: -.025em; font-weight: 800; }
    .wrap { max-width: 1260px; margin: 0 auto; padding: 0 30px; }

    .util { background: var(--ink); color: #dbe6ea; font-size: 15px; }
    .util .wrap { display: flex; gap: 26px; align-items: center; height: 42px; }
    .util b { color: #fff; margin-right: auto; font-weight: 600; }
    .util a { text-decoration: none; }
    .util a:hover { text-decoration: underline; }
    .bar { display: flex; align-items: center; gap: 34px; height: 82px; }
    .brand { display: flex; align-items: center; gap: 12px; font-weight: 800; font-size: 23px; letter-spacing: -.03em; line-height: 1.05; text-decoration: none; margin-right: auto; }
    .brand svg { width: 38px; }
    .bar nav { display: flex; gap: 28px; font-weight: 600; }
    .bar nav a { text-decoration: none; padding: 8px 0; }
    .bar nav a:hover, .bar nav a[aria-current] { box-shadow: inset 0 -3px var(--red); }

    .find { overflow: hidden; border-top: 1px solid var(--rule); }
    .find h1 { font-size: 56px; margin: 42px 0 22px; letter-spacing: -.04em; }
    .find form { display: grid; grid-template-columns: 1fr 1fr auto; border: 2.5px solid var(--ink); border-radius: 14px; background: #fff; max-width: 880px; }
    .find form div { padding: 11px 20px 10px; border-right: 1.5px solid var(--rule); }
    .find label { display: block; font-size: 14px; font-weight: 700; }
    .field { width: 100%; border: 0; padding: 2px 0; background: none; font: 500 20px "Public Sans", "Segoe UI", sans-serif; color: var(--ink); }
    .field::placeholder { color: #93a5ac; font-weight: 400; }
    .field:focus { outline: 0; }
    .find form div:focus-within { box-shadow: inset 0 -4px var(--blue); }
    .go { margin: 8px; border: 0; border-radius: 9px; background: var(--ink); color: #fff; padding: 0 28px; font: 700 17px "Public Sans", "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: #17475a; }
    :focus-visible { outline: 3px solid var(--blue); outline-offset: 3px; }
    .lines { margin-top: 34px; }
    .lines svg { display: block; width: 100%; height: 178px; overflow: visible; }
    .lines path { fill: none; stroke-width: 13; vector-effect: non-scaling-stroke; }
    .depts { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); padding-bottom: 40px; }
    .depts a { position: relative; text-align: center; text-decoration: none; padding: 25px 6px 0; font-weight: 700; font-size: 18px; line-height: 1.25; }
    .depts a::before { content: ""; position: absolute; top: -2px; left: 50%; transform: translateX(-50%); border: 17px solid transparent; border-top-color: var(--c); border-bottom: 0; }
    .depts span { display: block; font-size: 15px; font-weight: 400; color: var(--soft); }
    .depts a:hover { text-decoration: underline; text-underline-offset: 4px; }

    .list { background: #eef3f5; padding: 50px 0 70px; }
    .head { display: flex; flex-wrap: wrap; align-items: end; justify-content: space-between; gap: 18px 40px; margin-bottom: 20px; }
    .head h2 { font-size: 33px; }
    .head .match { display: none; }
    body:has(#fname:not([value=""])) .head .match, body:has(#lname:not([value=""])) .head .match { display: block; }
    body:has(#fname:not([value=""])) .head .all, body:has(#lname:not([value=""])) .head .all { display: none; }
    .abc { display: flex; flex-wrap: wrap; font-weight: 600; font-size: 15px; margin: 0 -7px; }
    .abc a { padding: 4px 7px; text-decoration: none; border-radius: 6px; }
    .abc a:hover { background: var(--ink); color: #fff; }
    .abc .none { color: #a3b3b9; pointer-events: none; }
    .doc { display: grid; grid-template-columns: 116px minmax(0, 1fr) 330px; gap: 26px; align-items: center; background: #fff; border-radius: 14px; overflow: hidden; margin-bottom: 12px; padding-right: 26px; }
    .doc img { display: block; width: 116px; height: 132px; object-fit: cover; object-position: center 18%; background: #cfdade; }
    .doc h3 { font-size: 21px; letter-spacing: -.02em; }
    .doc p { margin: 3px 0 0; color: var(--soft); }
    .doc .way { display: inline-flex; align-items: center; gap: 10px; color: var(--ink); font-weight: 600; font-size: 15px; margin-top: 9px; }
    .doc .way::before { content: ""; width: 34px; height: 9px; background: var(--c); border-radius: 0 5px 5px 0; }
    .times { border-left: 1.5px solid var(--rule); padding-left: 26px; }
    .times b { display: block; font-size: 15px; margin-bottom: 8px; }
    .times a { display: inline-block; border: 1.5px solid var(--ink); border-radius: 8px; padding: 6px 13px; font-weight: 600; text-decoration: none; margin: 0 6px 6px 0; font-variant-numeric: tabular-nums; }
    .times a:hover { background: var(--ink); color: #fff; }
    .more { display: inline-block; margin-top: 16px; font-weight: 700; text-underline-offset: 5px; }

    .visit { padding: 66px 0 72px; }
    .visit .wrap { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 46px; }
    .visit h2 { grid-column: 1 / -1; font-size: 33px; margin-bottom: -14px; }
    .visit h3 { font-size: 20px; margin-bottom: 8px; }
    .visit p { margin: 0; }

    footer { background: var(--ink); color: #c3d3d9; padding: 30px 0; font-size: 15px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 10px 26px; }
    footer span { margin-right: auto; }
    .stripes { height: 24px; background: linear-gradient(var(--red) 0 4px, var(--yellow) 0 8px, var(--blue) 0 12px, var(--cyan) 0 16px, var(--purple) 0 20px, var(--green) 0); }

    @media (max-width: 1000px) {
      .bar nav { display: none; }
      .doc { grid-template-columns: 116px minmax(0, 1fr); padding-right: 18px; }
      .times { grid-column: 1 / -1; border: 0; padding: 0 0 14px 18px; }
      .depts a { font-size: 16px; }
    }
    @media (max-width: 720px) {
      .wrap { padding: 0 18px; }
      .util .wrap { gap: 16px; font-size: 14px; }
      .util a:nth-of-type(n+2) { display: none; }
      .bar { height: 68px; }
      .find h1 { font-size: 39px; margin: 28px 0 18px; }
      .find form { grid-template-columns: minmax(0, 1fr); }
      .find form div { border-right: 0; border-bottom: 1.5px solid var(--rule); }
      .go { height: 50px; }
      .lines { margin-top: 26px; }
      .lines svg { display: none; }
      .depts { grid-template-columns: minmax(0, 1fr); padding-bottom: 28px; }
      .depts a { text-align: left; display: flex; justify-content: space-between; align-items: center; padding: 12px 0 12px 74px; font-size: 18px; }
      .depts a::before { transform: none; left: -18px; top: calc(50% - 6px); width: 76px; height: 12px; border: 0; background: var(--c); border-radius: 0 6px 6px 0; }
      .list { padding: 36px 0 46px; }
      .head h2, .visit h2 { font-size: 27px; }
      .abc a { padding: 5px 8px; }
      .doc { grid-template-columns: 92px minmax(0, 1fr); gap: 16px; }
      .doc img { width: 92px; height: 100%; min-height: 128px; }
      .doc > div:nth-child(2) { padding: 14px 0 0; }
      .visit .wrap { grid-template-columns: minmax(0, 1fr); gap: 26px; }
      .visit h2 { margin: 0; }
    }
  </style>
</head>

<body>
  <div class="util">
    <div class="wrap">
      <b>Emergency? Call 555 0199</b>
      <a href="#visit">Patient portal</a>
      <a href="#visit">Pay a bill</a>
      <a href="#visit">Interpreters</a>
    </div>
  </div>
  <header class="wrap bar">
    <a class="brand" href="/">
      <svg viewBox="0 0 38 38" aria-hidden="true"><path d="M19 5v28" stroke="#1769d2" stroke-width="10" stroke-linecap="round" /><path d="M5 19h28" stroke="#ee4b3a" stroke-width="10" stroke-linecap="round" /></svg>
      Bramwell<br>Hospital
    </a>
    <nav aria-label="Main">
      <a href="#departments">Departments</a>
      <a href="/" aria-current="page">Doctors</a>
      <a href="#visit">Visiting</a>
      <a href="#visit">Careers</a>
    </nav>
  </header>

  <main>
    <section class="find">
      <div class="wrap">
        <h1>Who are you here to see?</h1>
        <form action="" method="get">
          <div>
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="Helen" name="fname" value="<?php echo $fname; ?>">
          </div>
          <div>
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="Marsh" name="lname" value="<?php echo $lname; ?>">
          </div>
          <button class="go" type="submit">Find a doctor</button>
        </form>

        <div class="lines" id="departments">
          <svg viewBox="0 0 1200 178" preserveAspectRatio="none" aria-hidden="true">
            <path stroke="#1a9a57" d="M-3000 10H1070Q1100 10 1100 40V178" />
            <path stroke="#7b4fd1" d="M-3000 33H870Q900 33 900 63V178" />
            <path stroke="#10a3c2" d="M-3000 56H670Q700 56 700 86V178" />
            <path stroke="#1769d2" d="M-3000 79H470Q500 79 500 109V178" />
            <path stroke="#f7b900" d="M-3000 102H270Q300 102 300 132V178" />
            <path stroke="#ee4b3a" d="M-3000 125H70Q100 125 100 155V178" />
          </svg>
          <nav class="depts" aria-label="Departments">
            <a href="#doctors" style="--c:var(--red)">Heart<span>Floor 3</span></a>
            <a href="#doctors" style="--c:var(--yellow)">Children<span>Ground floor</span></a>
            <a href="#doctors" style="--c:var(--blue)">Bones and joints<span>Floor 2</span></a>
            <a href="#doctors" style="--c:var(--cyan)">Eyes<span>Floor 4</span></a>
            <a href="#doctors" style="--c:var(--purple)">Skin<span>Floor 4</span></a>
            <a href="#doctors" style="--c:var(--green)">Family medicine<span>Floor 1</span></a>
          </nav>
        </div>
      </div>
    </section>

    <section class="list" id="doctors">
      <div class="wrap">
        <div class="head">
          <h2 class="all">Doctors taking new patients</h2>
          <h2 class="match">Closest matches for that name</h2>
          <nav class="abc" aria-label="Browse by last name">
            <a href="#doctors">A</a><a href="#doctors">B</a><a href="#doctors">C</a><a href="#doctors">D</a><a href="#doctors">E</a><a href="#doctors">F</a><a href="#doctors">G</a><a href="#doctors">H</a><a class="none">I</a><a href="#doctors">J</a><a href="#doctors">K</a><a href="#doctors">L</a><a href="#doctors">M</a><a href="#doctors">N</a><a href="#doctors">O</a><a href="#doctors">P</a><a href="#doctors">Q</a><a href="#doctors">R</a><a href="#doctors">S</a><a href="#doctors">T</a><a class="none">U</a><a href="#doctors">V</a><a href="#doctors">W</a><a class="none">X</a><a href="#doctors">Y</a><a href="#doctors">Z</a>
          </nav>
        </div>

        <article class="doc">
          <img src="https://images.unsplash.com/photo-1559839734-2b71ea197ec2?auto=format&fit=crop&w=300&h=340&q=75" alt="Dr Helen Marsh">
          <div><h3>Dr Helen Marsh</h3><p>Cardiologist. Speaks English and Polish.</p><span class="way" style="--c:var(--red)">Follow red to floor 3</span></div>
          <div class="times"><b>Tuesday 5 January</b><a href="#visit">9:20</a><a href="#visit">11:00</a><a href="#visit">14:40</a></div>
        </article>
        <article class="doc">
          <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?auto=format&fit=crop&w=300&h=340&crop=faces&q=75" alt="Dr Andre Baptiste">
          <div><h3>Dr Andre Baptiste</h3><p>Paediatrician. Speaks English and French.</p><span class="way" style="--c:var(--yellow)">Follow yellow, ground floor</span></div>
          <div class="times"><b>Monday 4 January</b><a href="#visit">8:30</a><a href="#visit">8:50</a><a href="#visit">13:10</a></div>
        </article>
        <article class="doc">
          <img src="https://images.unsplash.com/photo-1612349317150-e413f6a5b16d?auto=format&fit=crop&w=300&h=340&crop=faces&q=75" alt="Dr Sameer Qureshi">
          <div><h3>Dr Sameer Qureshi</h3><p>Knee and hip surgeon. Speaks English and Urdu.</p><span class="way" style="--c:var(--blue)">Follow blue to floor 2</span></div>
          <div class="times"><b>Thursday 7 January</b><a href="#visit">10:20</a><a href="#visit">15:30</a></div>
        </article>
        <article class="doc">
          <img src="https://images.unsplash.com/photo-1594824476967-48c8b964273f?auto=format&fit=crop&w=300&h=340&crop=faces&q=75" alt="Dr Noor Haddad">
          <div><h3>Dr Noor Haddad</h3><p>Dermatologist. Speaks English and Arabic.</p><span class="way" style="--c:var(--purple)">Follow purple to floor 4</span></div>
          <div class="times"><b>Wednesday 6 January</b><a href="#visit">9:00</a><a href="#visit">9:40</a><a href="#visit">16:20</a></div>
        </article>
        <a class="more" href="#doctors">Show all 184 doctors</a>
      </div>
    </section>

    <section class="visit" id="visit">
      <div class="wrap">
        <h2>Before you come in</h2>
        <div><h3>Pick up your line</h3><p>Coloured lines start at the main entrance desk. Your appointment letter says which one to follow.</p></div>
        <div><h3>Bring these</h3><p>Photo ID, your insurance card and a list of anything you take, including vitamins.</p></div>
        <div><h3>Park in Lot B</h3><p>It's the closest to the main entrance, and the first two hours are free with a stamped ticket.</p></div>
      </div>
    </section>
  </main>

  <div class="stripes"></div>
  <footer>
    <div class="wrap">
      <span>© 2026 Bramwell Hospital, 40 Infirmary Road</span>
      <a href="#visit">Privacy</a>
      <a href="#visit">Accessibility</a>
      <a href="#visit">Complaints and thanks</a>
    </div>
  </footer>
</body>

</html>
