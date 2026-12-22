<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = urlencode($_GET["lname"]);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sales this quarter | Quarterdeck</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='4' fill='%230f1c3f'/%3E%3Cpath d='M8 5v23' stroke='%23fff' stroke-width='2.5'/%3E%3Cpath d='M9 7h17v12H9z' fill='%23ffd100'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Albert+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --ink: #0f1c3f; --soft: #5c678a; --rule: #d9deeb; --sea: #e6ecfa; --blue: #1f4fbf; --yellow: #ffd100; --red: #d4202c; }
    *, ::before, ::after { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 16px/1.5 "Albert Sans", "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, p, dl, dd, ul { margin: 0; padding: 0; }
    h1, h2 { font-weight: 800; letter-spacing: -.03em; line-height: 1.08; }
    h2 { font-size: 25px; }
    .wrap { max-width: 1360px; margin: 0 auto; padding: 0 32px; }
    .flag { display: block; width: 30px; height: 23px; flex: none; }
    :focus-visible { outline: 3px solid var(--blue); outline-offset: 2px; }

    .deck { background: var(--ink); color: #fff; }
    .top { display: flex; align-items: center; gap: 30px; height: 64px; }
    .brand { display: flex; align-items: center; gap: 0; font-weight: 800; font-size: 20px; letter-spacing: -.03em; text-decoration: none; }
    .brand svg { width: 34px; height: 30px; margin-right: 8px; }
    .top nav { display: flex; gap: 4px; margin-right: auto; font-weight: 500; }
    .top nav a { text-decoration: none; padding: 7px 14px; border-radius: 6px; color: #c5cde4; }
    .top nav a:hover { color: #fff; }
    .top nav a[aria-current] { background: #26376b; color: #fff; }
    .top > span { color: #c5cde4; font-size: 15px; }
    .say { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 40px; align-items: end; padding: 24px 0 30px; }
    .say h1 { font-size: 50px; letter-spacing: -.04em; }
    .say p { color: #c5cde4; margin-top: 8px; font-size: 17px; }
    .say form { display: grid; grid-template-columns: 172px 172px auto; gap: 10px; align-items: end; }
    label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 5px; }
    .field { width: 100%; height: 44px; border: 0; border-radius: 6px; background: #fff; color: var(--ink); padding: 0 13px; font: 500 16px "Albert Sans", "Segoe UI", sans-serif; }
    .field::placeholder { color: #929bb6; font-weight: 400; }
    .field:focus { outline: 3px solid var(--yellow); }
    .go { height: 44px; border: 0; border-radius: 6px; background: var(--yellow); color: var(--ink); padding: 0 20px; font: 700 16px "Albert Sans", "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: #ffe066; }

    .nums { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); border-bottom: 1px solid var(--rule); }
    .nums.wrap { padding: 0; width: calc(100% - 64px); max-width: 1296px; }
    .nums div { padding: 20px 24px 19px; border-left: 1px solid var(--rule); }
    .nums div:first-child { padding-left: 0; border: 0; }
    .nums dt { font-size: 15px; color: var(--soft); }
    .nums dd { font-size: 33px; font-weight: 700; letter-spacing: -.035em; line-height: 1.15; }
    .nums small { display: block; font-size: 15px; color: var(--soft); }
    .up { color: #0b7a43; font-weight: 600; }
    .down { color: #b3141f; font-weight: 600; }

    .row { display: grid; grid-template-columns: minmax(0, 1fr) 420px; gap: 56px; padding-top: 34px; padding-bottom: 40px; }
    .plot { position: relative; margin-top: 14px; }
    .plot svg { display: block; width: 100%; height: auto; overflow: visible; font: 500 14px "Albert Sans", "Segoe UI", sans-serif; }
    .plot .tip { position: absolute; top: 0; left: 0; background: var(--ink); color: #fff; border-radius: 6px; padding: 9px 13px; font-size: 14px; line-height: 1.5; white-space: pre; pointer-events: none; visibility: hidden; }
    details { margin-top: 10px; font-size: 15px; }
    summary { cursor: pointer; color: var(--blue); font-weight: 600; width: max-content; }
    .weeks { border-collapse: collapse; margin-top: 10px; font-variant-numeric: tabular-nums; width: 100%; max-width: 480px; }
    .weeks th, .weeks td { text-align: right; padding: 4px 0; border-bottom: 1px solid var(--rule); font-weight: 400; }
    .weeks th:first-child { text-align: left; }
    .weeks thead th { font-weight: 600; }
    .land { list-style: none; margin-top: 6px; }
    .land li { display: grid; grid-template-columns: 30px minmax(0, 1fr) auto; gap: 3px 14px; align-items: center; padding: 13px 0; border-bottom: 1px solid var(--rule); }
    .land b { font-weight: 700; font-size: 17px; }
    .land .amt { font-size: 21px; font-weight: 700; letter-spacing: -.03em; }
    .land span:not(.amt) { grid-column: 2 / -1; color: var(--soft); font-size: 15px; }

    .crew { background: var(--sea); padding: 40px 0 46px; }
    .crew .head { display: flex; flex-wrap: wrap; gap: 6px 24px; align-items: baseline; margin-bottom: 14px; }
    #found { color: var(--soft); }
    .reps { width: 100%; border-collapse: collapse; background: #fff; }
    .reps th, .reps td { text-align: left; padding: 11px 18px; border-bottom: 1px solid var(--rule); font-weight: 400; }
    .reps thead th { font-size: 15px; color: var(--soft); }
    .reps .n { text-align: right; font-variant-numeric: tabular-nums; }
    .reps tbody th { font-weight: 700; font-size: 17px; }
    .reps tbody th span { display: flex; align-items: center; gap: 14px; }
    .reps tbody tr:hover { background: #f7f9fe; }
    .meter { display: grid; grid-template-columns: minmax(0, 1fr) 52px; gap: 14px; align-items: center; }
    .meter i { position: relative; display: block; height: 12px; background: #e2e7f3; }
    .meter i::before { content: ""; position: absolute; inset: 0 auto 0 0; width: calc(var(--p) / 1.3 * 1%); background: var(--blue); border-radius: 0 3px 3px 0; }
    .meter i::after { content: ""; position: absolute; left: calc(100% / 1.3); top: -5px; bottom: -5px; width: 2px; background: var(--ink); }
    .meter b { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }

    .pipe { padding-top: 42px; padding-bottom: 60px; }
    .pipe ul { list-style: none; margin-top: 16px; }
    .pipe li { display: grid; grid-template-columns: 150px minmax(0, 1fr); gap: 20px; align-items: center; padding: 6px 0; font-size: 17px; }
    .pipe li b { font-weight: 600; }
    .pipe .bar { display: flex; align-items: center; gap: 14px; white-space: nowrap; }
    .pipe .bar i { height: 34px; width: calc(var(--v) / 612 * (100% - 190px)); background: var(--blue); border-radius: 0 4px 4px 0; }
    .pipe .bar span { color: var(--soft); }

    footer { border-top: 1px solid var(--rule); padding: 22px 0; color: var(--soft); font-size: 15px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 6px 24px; }
    footer span { margin-right: auto; }

    @media (max-width: 1140px) {
      .say { grid-template-columns: minmax(0, 1fr); gap: 22px; }
      .row { grid-template-columns: minmax(0, 1fr); gap: 34px; }
      .nums dd { font-size: 27px; }
      .nums div { padding: 16px 16px; }
    }
    @media (max-width: 760px) {
      .wrap { padding: 0 16px; }
      .top { gap: 12px; height: 58px; }
      .top nav, .top > span { display: none; }
      .brand { margin-right: auto; }
      .say { padding: 14px 0 22px; }
      .say h1 { font-size: 36px; }
      .say p { font-size: 16px; }
      .say form { grid-template-columns: 1fr 1fr; }
      .go { grid-column: 1 / -1; }
      .nums.wrap { grid-template-columns: 1fr 1fr; width: calc(100% - 32px); }
      .nums div, .nums div:first-child { padding: 13px 12px 13px 0; border: 0; border-bottom: 1px solid var(--rule); }
      .nums div:last-child { grid-column: 1 / -1; border: 0; }
      .row { padding-top: 26px; padding-bottom: 30px; }
      .plot { overflow-x: auto; margin-right: -16px; }
      .plot svg { width: 640px; }
      .crew { padding: 30px 0 34px; }
      .reps thead, .reps .hide { display: none; }
      .reps, .reps tbody { display: block; }
      .reps tr:not([hidden]) { display: grid; grid-template-columns: minmax(0, 1fr) auto; border-bottom: 1px solid var(--rule); padding: 9px 14px 11px; }
      .reps th, .reps td { border: 0; padding: 3px 0; }
      .reps .m { grid-column: 1 / -1; }
      .pipe li { grid-template-columns: minmax(0, 1fr); gap: 3px; }
      .pipe .bar i { width: calc(var(--v) / 612 * (100% - 150px)); height: 28px; }
    }
  </style>
</head>

<body>
  <div class="deck">
    <div class="wrap">
      <header class="top">
        <a class="brand" href="/"><svg viewBox="0 0 34 30" aria-hidden="true"><path d="M4 1v28" stroke="#fff" stroke-width="2.5" stroke-linecap="round" /><path d="M6 3h26v17H6z" fill="#ffd100" /></svg>Quarterdeck</a>
        <nav aria-label="Main">
          <a href="/" aria-current="page">This quarter</a>
          <a href="#land">Deals</a>
          <a href="#crew">People</a>
          <a href="#pipe">Pipeline</a>
        </nav>
        <span>Tuesday 22 December, updated 9:30</span>
      </header>
      <div class="say">
        <div>
          <h1>$34k to go, nine days left</h1>
          <p>You've booked $1,066k of the $1,100k target, and you're a little ahead of pace.</p>
        </div>
        <form action="" method="get">
          <div>
            <label for="fname">Rep's first name</label>
            <input class="field" type="text" id="fname" placeholder="Ingrid" name="fname" value="<?php echo $fname; ?>">
          </div>
          <div>
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="Solano" name="lname" value="<?php echo $lname; ?>">
          </div>
          <button class="go" type="submit">Show rep</button>
        </form>
      </div>
    </div>
  </div>

  <main>
    <dl class="nums wrap">
      <div><dt>Booked</dt><dd>$1,066k</dd><small><span class="up">Up 18%</span> on last quarter</small></div>
      <div><dt>Deals won</dt><dd>47</dd><small><span class="up">Up 6</span></small></div>
      <div><dt>Average deal</dt><dd>$22.7k</dd><small><span class="up">Up $1.2k</span></small></div>
      <div><dt>Win rate</dt><dd>31%</dd><small><span class="down">Down 2 points</span></small></div>
      <div><dt>Days to close</dt><dd>38</dd><small><span class="up">4 days faster</span></small></div>
    </dl>

    <div class="wrap row">
      <section>
        <h2>Bookings against target</h2>
        <div class="plot" id="plot"><div class="tip" id="tip"></div></div>
        <details>
          <summary>See it as a table</summary>
          <table class="weeks" id="weeks"><thead><tr><th>Week</th><th>Booked that week</th><th>Total so far</th></tr></thead><tbody></tbody></table>
        </details>
      </section>
      <section id="land">
        <h2>Any two of these gets you there</h2>
        <ul class="land">
          <li><svg class="flag" viewBox="0 0 30 23"><use href="#t" /></svg><b>Halden Bikes</b><span class="amt">$18.4k</span><span>Contract's with their lawyer, back Wednesday</span></li>
          <li><svg class="flag" viewBox="0 0 30 23"><use href="#i" /></svg><b>Bramwell Hospital</b><span class="amt">$26k</span><span>Needs one more signature</span></li>
          <li><svg class="flag" viewBox="0 0 30 23"><use href="#p" /></svg><b>Stolborg</b><span class="amt">$21.5k</span><span>Said yes on the phone, nothing in writing</span></li>
          <li><svg class="flag" viewBox="0 0 30 23"><use href="#y" /></svg><b>Larkfield Energy</b><span class="amt">$17k</span><span>Demo tomorrow at two</span></li>
          <li><svg class="flag" viewBox="0 0 30 23"><use href="#b" /></svg><b>Ticketyard</b><span class="amt">$19.8k</span><span>Wants a longer trial, might slip to January</span></li>
        </ul>
      </section>
    </div>

    <section class="crew" id="crew">
      <div class="wrap">
        <div class="head"><h2>Who's booked what</h2><span id="found">The upright line is each rep's full target</span></div>
        <table class="reps" id="reps">
          <thead><tr><th>Rep</th><th class="n">Deals</th><th class="n">Booked</th><th class="n">Target</th><th style="width:42%">Share of target</th></tr></thead>
          <tbody>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#i" /></svg>Ingrid Solano</span></th><td class="n hide">9</td><td class="n">$214k</td><td class="n hide">$180k</td><td class="m"><div class="meter"><i style="--p:119"></i><b>119%</b></div></td></tr>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#t" /></svg>Tobias Achterberg</span></th><td class="n hide">8</td><td class="n">$187k</td><td class="n hide">$170k</td><td class="m"><div class="meter"><i style="--p:110"></i><b>110%</b></div></td></tr>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#p" /></svg>Priya Raman</span></th><td class="n hide">7</td><td class="n">$171k</td><td class="n hide">$165k</td><td class="m"><div class="meter"><i style="--p:104"></i><b>104%</b></div></td></tr>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#m" /></svg>Marcus Delacroix</span></th><td class="n hide">7</td><td class="n">$158k</td><td class="n hide">$160k</td><td class="m"><div class="meter"><i style="--p:99"></i><b>99%</b></div></td></tr>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#y" /></svg>Yuki Harada</span></th><td class="n hide">6</td><td class="n">$131k</td><td class="n hide">$150k</td><td class="m"><div class="meter"><i style="--p:87"></i><b>87%</b></div></td></tr>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#o" /></svg>Omar Farouk</span></th><td class="n hide">5</td><td class="n">$112k</td><td class="n hide">$145k</td><td class="m"><div class="meter"><i style="--p:77"></i><b>77%</b></div></td></tr>
            <tr><th><span><svg class="flag" viewBox="0 0 30 23"><use href="#b" /></svg>Bridget Nwosu</span></th><td class="n hide">5</td><td class="n">$93k</td><td class="n hide">$130k</td><td class="m"><div class="meter"><i style="--p:72"></i><b>72%</b></div></td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <section class="wrap pipe" id="pipe">
      <h2>What's still open</h2>
      <ul>
        <li><b>First call</b><div class="bar"><i style="--v:612"></i>$612k<span>64 deals</span></div></li>
        <li><b>Demo booked</b><div class="bar"><i style="--v:438"></i>$438k<span>39 deals</span></div></li>
        <li><b>Quote sent</b><div class="bar"><i style="--v:297"></i>$297k<span>21 deals</span></div></li>
        <li><b>Contract out</b><div class="bar"><i style="--v:103"></i>$103k<span>5 deals</span></div></li>
      </ul>
    </section>
  </main>

  <footer>
    <div class="wrap"><span>Every rep flies the signal flag for their initial</span><a href="#crew">Export to a spreadsheet</a><a href="#pipe">Change targets</a></div>
  </footer>

  <svg width="0" height="0" style="position:absolute" aria-hidden="true">
    <defs>
      <symbol id="i" viewBox="0 0 30 23"><path d="M0 0h30v23H0z" fill="#ffd100" /><circle cx="15" cy="11.5" r="5.5" fill="#0f1c3f" /></symbol>
      <symbol id="t" viewBox="0 0 30 23"><path d="M0 0h10v23H0z" fill="#d4202c" /><path d="M10 0h10v23H10z" fill="#eef1f8" /><path d="M20 0h10v23H20z" fill="#1f4fbf" /></symbol>
      <symbol id="p" viewBox="0 0 30 23"><path d="M0 0h30v23H0z" fill="#1f4fbf" /><path d="M10 7.5h10v8H10z" fill="#fff" /></symbol>
      <symbol id="m" viewBox="0 0 30 23"><path d="M0 0h30v23H0z" fill="#1f4fbf" /><path d="M0 0l30 23M30 0L0 23" stroke="#fff" stroke-width="5" /></symbol>
      <symbol id="y" viewBox="0 0 30 23"><path d="M0 0h30v23H0z" fill="#ffd100" /><path d="M-4 10L10-4M-4 21L21-4M2 26L32-4M13 26L34 5M24 26l10-10" stroke="#d4202c" stroke-width="3.9" /></symbol>
      <symbol id="o" viewBox="0 0 30 23"><path d="M0 0h30v23H0z" fill="#ffd100" /><path d="M0 0h30v23z" fill="#d4202c" /></symbol>
      <symbol id="b" viewBox="0 0 30 23"><path d="M0 0h30l-8 11.5 8 11.5H0z" fill="#d4202c" /></symbol>
    </defs>
  </svg>

  <script>
    (function () {
      var week = [62, 71, 58, 84, 93, 77, 102, 88, 110, 96, 121, 104], goal = 1100, sum = 0;
      var total = week.map(function (w) { return sum += w; });
      var ns = 'http://www.w3.org/2000/svg', box = document.getElementById('plot'), tip = document.getElementById('tip');
      function add(tag, set, text, to) { var el = document.createElementNS(ns, tag); for (var k in set) el.setAttribute(k, set[k]); if (text) el.textContent = text; (to || svg).appendChild(el); return el; }
      function X(i) { return 52 + i * 60; }
      function Y(v) { return 306 - v / 1200 * 288; }
      var svg = document.createElementNS(ns, 'svg');
      svg.setAttribute('viewBox', '0 0 840 336'); svg.setAttribute('role', 'img');
      svg.setAttribute('aria-label', 'Bookings reached $1,066k by week 12, just above the line needed for $1,100k by week 13');
      box.insertBefore(svg, tip);
      [0, 300, 600, 900, 1200].forEach(function (v) { add('path', { d: 'M52 ' + Y(v) + 'H772', stroke: v ? '#e3e7f1' : '#8d97b5' }); add('text', { x: 42, y: Y(v) + 5, 'text-anchor': 'end', fill: '#5c678a' }, '$' + v.toLocaleString('en-US') + 'k'); });
      for (var i = 0; i < 13; i += 2) add('text', { x: X(i), y: 329, 'text-anchor': 'middle', fill: '#5c678a' }, i ? String(i + 1) : 'Week 1');
      add('path', { d: 'M' + total.map(function (v, i) { return X(i) + ' ' + Y(v); }).join('L') + 'L' + X(11) + ' 306L52 306Z', fill: '#1f4fbf', 'fill-opacity': '.1' });
      add('path', { d: 'M' + X(0) + ' ' + Y(goal / 13) + 'L' + X(12) + ' ' + Y(goal), stroke: '#7a849f', 'stroke-width': 2, fill: 'none' });
      add('path', { d: 'M' + total.map(function (v, i) { return X(i) + ' ' + Y(v); }).join('L'), stroke: '#1f4fbf', 'stroke-width': 3, fill: 'none', 'stroke-linejoin': 'round' });
      add('circle', { cx: X(12), cy: Y(goal), r: 5, fill: '#fff', stroke: '#7a849f', 'stroke-width': 2 });
      add('circle', { cx: X(11), cy: Y(1066), r: 6, fill: '#1f4fbf', stroke: '#fff', 'stroke-width': 2 });
      add('text', { x: X(12) + 12, y: Y(goal) + 5, fill: '#0f1c3f' }, 'Target');
      add('text', { x: X(11) - 14, y: Y(1066) - 9, 'text-anchor': 'end', fill: '#0f1c3f', 'font-weight': 700, 'font-size': 16 }, 'Booked, $1,066k');
      var hair = add('path', { stroke: '#0f1c3f', visibility: 'hidden' }), dot = add('circle', { r: 5, fill: '#1f4fbf', stroke: '#fff', 'stroke-width': 2, visibility: 'hidden' });
      svg.addEventListener('pointermove', function (e) {
        var r = svg.getBoundingClientRect(), s = r.width / 840, i = Math.max(0, Math.min(11, Math.round(((e.clientX - r.left) / s - 52) / 60))), gap = Math.round(total[i] - goal / 13 * (i + 1));
        hair.setAttribute('d', 'M' + X(i) + ' 18V306'); dot.setAttribute('cx', X(i)); dot.setAttribute('cy', Y(total[i]));
        hair.setAttribute('visibility', 'visible'); dot.setAttribute('visibility', 'visible');
        tip.textContent = 'Week ' + (i + 1) + '\n$' + total[i].toLocaleString('en-US') + 'k booked\n$' + Math.abs(gap) + 'k ' + (gap < 0 ? 'behind' : 'ahead');
        tip.style.visibility = 'visible';
        tip.style.transform = 'translate(' + (X(i) * s + (i > 6 ? -tip.offsetWidth - 14 : 14)) + 'px,' + Math.max(0, Y(total[i]) * s - 90 + (i > 6 ? 120 : 0)) + 'px)';
      });
      svg.addEventListener('pointerleave', function () { hair.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); tip.style.visibility = 'hidden'; });
      var body = document.querySelector('#weeks tbody');
      week.forEach(function (w, i) { var tr = body.insertRow(); ['Week ' + (i + 1), '$' + w + 'k', '$' + total[i].toLocaleString('en-US') + 'k'].forEach(function (t, c) { var td = document.createElement(c ? 'td' : 'th'); td.textContent = t; tr.appendChild(td); }); });

      var want = (document.getElementById('fname').value + ' ' + document.getElementById('lname').value).trim().toLowerCase();
      if (want) {
        var hits = 0;
        [].forEach.call(document.querySelectorAll('#reps tbody tr'), function (tr) { var ok = tr.cells[0].textContent.toLowerCase().indexOf(want) > -1; tr.hidden = !ok; hits += ok; });
        document.getElementById('found').textContent = hits ? 'Showing the rep you asked for' : 'Nobody by that name has a target this quarter';
      }
    })();
  </script>
</body>

</html>
