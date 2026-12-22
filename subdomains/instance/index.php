<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>web-prod-07 | Instances | Cumulo Cloud</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230b4350'/%3E%3Cpath d='M9 22a5 5 0 0 1 0-10 7 7 0 0 1 13-1 5.5 5.5 0 0 1 1 11z' fill='%23fff'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700&family=Roboto+Mono:wght@400;500&display=swap" rel="stylesheet">
  <style>
    :root { --bar: #0b4350; --ink: #152a30; --soft: #5a7078; --rule: #cfdade; --canvas: #eaf0f1; --act: #c2410c; --link: #0a6b83; --in: #0082ab; --out: #e8590c; --ok: #14804a; --mono: "Roboto Mono", Consolas, monospace; }
    *, ::before, ::after { box-sizing: border-box; }
    body { margin: 0; background: var(--canvas); color: var(--ink); font: 400 13px/1.5 "Open Sans", "Segoe UI", sans-serif; }
    a { color: var(--link); text-decoration: none; }
    a:hover { text-decoration: underline; }
    h1, h2, p, dl, dd { margin: 0; }
    h2 { font-size: 15px; font-weight: 700; }
    code, .mono { font: 400 13px/1.5 var(--mono); }

    .top { display: flex; align-items: center; height: 46px; background: var(--bar); color: #fff; padding: 0 16px; gap: 6px; }
    .top a { color: #fff; }
    .brand { display: flex; align-items: center; gap: 8px; font-size: 16px; font-weight: 700; margin-right: 14px; }
    .brand svg { width: 26px; fill: #fff; }
    .pick { border: 1px solid #3f7682; border-radius: 3px; padding: 4px 26px 4px 10px; background: linear-gradient(#fff, #fff) right 13px center / 1.5px 0 no-repeat; position: relative; }
    .pick::after { content: ""; position: absolute; right: 10px; top: 10px; border: 4px solid transparent; border-top: 5px solid #fff; border-bottom: 0; }
    .find { flex: 1; max-width: 460px; height: 30px; margin: 0 auto; background: #083640; border-radius: 3px; display: flex; align-items: center; padding: 0 11px; color: #a9c6cd; }
    .find kbd { margin-left: auto; font: 12px var(--mono); border: 1px solid #3f7682; border-radius: 3px; padding: 0 6px; }
    .top nav { display: flex; gap: 20px; margin-left: 12px; }

    .shell { display: grid; grid-template-columns: 228px minmax(0, 1fr); min-height: calc(100vh - 46px); }
    .tree { background: #fff; border-right: 1px solid var(--rule); padding: 12px 0; }
    .tree h2 { padding: 4px 16px 7px; display: flex; justify-content: space-between; }
    .tree h2 span { font-weight: 400; color: var(--soft); }
    .tree a { display: flex; align-items: center; gap: 9px; padding: 5px 16px; color: var(--ink); font: 13px/1.5 var(--mono); }
    .tree a::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: var(--ok); }
    .tree .off::before { background: #fff; border: 2px solid #93a4aa; }
    .tree .warn::before { border-radius: 1px; background: #d18700; }
    .tree a:hover { background: var(--canvas); text-decoration: none; }
    .tree a[aria-current] { background: var(--bar); color: #fff; }
    .tree a[aria-current]::before { background: #6be3a4; }
    .tree .svc { font: 13px/1.5 "Open Sans", "Segoe UI", sans-serif; }
    .tree .svc::before { display: none; }
    .tree hr { border: 0; border-top: 1px solid var(--rule); margin: 12px 0; }

    main { min-width: 0; padding: 14px 20px 24px; }
    .crumb { color: var(--soft); }
    .head { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; margin: 3px 0 12px; }
    .head h1 { font: 500 25px/1.2 var(--mono); letter-spacing: -.03em; }
    .state { display: flex; align-items: center; gap: 7px; color: var(--ok); font-weight: 700; margin-right: auto; }
    .state::before { content: ""; width: 9px; height: 9px; border-radius: 50%; background: var(--ok); }
    .btn { border: 1px solid #8fa3aa; border-radius: 3px; background: #fff; color: var(--ink); padding: 5px 14px; font: 600 13px/1.5 "Open Sans", "Segoe UI", sans-serif; cursor: pointer; }
    .btn:hover { background: #f4f7f8; border-color: var(--ink); text-decoration: none; }
    .btn.main { background: var(--act); border-color: var(--act); color: #fff; }
    .btn.main:hover { background: #9a3209; }
    :focus-visible { outline: 2px solid var(--in); outline-offset: 2px; }

    .cols { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 12px; }
    .box { background: #fff; border: 1px solid var(--rule); }
    .box > h2, .box > .bar { padding: 9px 14px; border-bottom: 1px solid var(--rule); }
    .bar { display: flex; align-items: center; gap: 16px; }
    .bar h2 { margin-right: auto; }
    .bar b { font-weight: 600; }
    .facts dl { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .facts dl div { padding: 9px 14px 10px; border-bottom: 1px solid #e7edef; }
    .facts dl div:nth-last-child(-n+3) { border: 0; }
    .facts dt { color: var(--soft); }
    .facts dd { overflow-wrap: anywhere; }
    .owner form { padding: 12px 14px 14px; }
    .owner p { margin-bottom: 11px; }
    label { display: block; font-weight: 600; margin-bottom: 3px; }
    .field { width: 100%; height: 32px; border: 1px solid #8fa3aa; border-radius: 3px; padding: 0 9px; margin-bottom: 10px; background: #fff; color: var(--ink); font: 400 13px "Open Sans", "Segoe UI", sans-serif; }
    .field::placeholder { color: #8b9ca2; }
    .field:focus { outline: 2px solid var(--in); outline-offset: 0; border-color: var(--in); }
    .ok { display: none; margin: 10px 0 0 !important; color: var(--ok); font-weight: 600; }
    .owner:has(#fname:not([value=""])) .ok, .owner:has(#lname:not([value=""])) .ok { display: block; }

    .mon { margin-top: 12px; }
    .three { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .plot { padding: 11px 14px 10px; border-right: 1px solid var(--rule); }
    .plot:last-child { border: 0; }
    .plot h3 { margin: 0; font-size: 13px; font-weight: 600; display: flex; flex-wrap: wrap; justify-content: space-between; }
    .plot output { font: 13px/1.5 var(--mono); }
    .key { display: inline-flex; align-items: center; gap: 5px; margin-left: 10px; font-weight: 400; }
    .key::before { content: ""; width: 12px; height: 3px; background: var(--c); }
    .plot .area { position: relative; margin: 6px 0 0 32px; }
    .plot svg { display: block; width: 100%; height: 112px; overflow: visible; }
    .plot svg path { fill: none; stroke-width: 2; vector-effect: non-scaling-stroke; stroke-linejoin: round; }
    .plot .grid { stroke: #dde5e8; stroke-width: 1; }
    .plot .hair { stroke: var(--ink); stroke-width: 1; visibility: hidden; }
    .plot .area:hover .hair { visibility: visible; }
    .plot .y { position: absolute; left: -32px; font-size: 12px; line-height: 1; color: var(--soft); transform: translateY(-50%); }
    .plot .x { display: flex; justify-content: space-between; color: var(--soft); font-size: 12px; margin: 3px 0 0 32px; }

    .term { margin-top: 12px; background: #0f1b1f; color: #d5e4e7; border: 0; }
    .term .bar { border-color: #274149; padding: 7px 14px; }
    .term .bar span { color: #8fb0b8; }
    .term pre { margin: 0; padding: 12px 14px 16px; font: 400 13px/1.62 var(--mono); overflow-x: auto; scrollbar-width: thin; scrollbar-color: #35545d #0f1b1f; }
    .term i { font-style: normal; color: #6be3a4; }
    .term u { display: inline-block; width: 8px; height: 16px; background: #d5e4e7; vertical-align: -3px; animation: blink 1.1s steps(1) infinite; }
    @keyframes blink { 50% { opacity: 0; } }
    @media (prefers-reduced-motion: reduce) { .term u { animation: none; } }

    @media (max-width: 1100px) {
      .cols { grid-template-columns: minmax(0, 1fr); }
      .three { grid-template-columns: minmax(0, 1fr); }
      .plot { border-right: 0; border-bottom: 1px solid var(--rule); }
      .top nav { display: none; }
    }
    @media (max-width: 760px) {
      body, .field, .btn, label { font-size: 15px; }
      .find, .pick { display: none; }
      .shell { grid-template-columns: minmax(0, 1fr); }
      .tree { order: 2; border: 0; border-top: 1px solid var(--rule); }
      .tree a { padding: 9px 16px; }
      main { padding: 12px 12px 20px; }
      .head h1 { font-size: 23px; }
      .state { margin-right: 40%; }
      .btn { padding: 7px 14px; }
      .facts dl { grid-template-columns: 1fr 1fr; }
      .facts dl div:nth-last-child(3) { border-bottom: 1px solid #e7edef; }
      .field { height: 42px; font-size: 16px; }
      .bar { flex-wrap: wrap; gap: 2px 14px; }
      .bar h2 { width: 100%; }
    }
  </style>
</head>

<body>
  <header class="top">
    <a class="brand" href="/"><svg viewBox="0 0 26 18" aria-hidden="true"><path d="M6 17A5.5 5.5 0 0 1 6 6a7.5 7.5 0 0 1 14-1.5A6.3 6.3 0 0 1 20 17z" /></svg>Cumulo</a>
    <a class="pick" href="#instances">Fernhill Studio</a>
    <a class="pick" href="#instances">North 2</a>
    <div class="find">Search instances, addresses, tags<kbd>/</kbd></div>
    <nav aria-label="Account"><a href="#cost">Billing</a><a href="#help">Support</a><a href="#help">dana@fernhill.example</a></nav>
  </header>

  <div class="shell">
    <aside class="tree" id="instances">
      <h2>Instances <span>8 running</span></h2>
      <nav aria-label="Instances">
        <a href="#instances">web-prod-05</a>
        <a href="#instances">web-prod-06</a>
        <a href="/" aria-current="page">web-prod-07</a>
        <a href="#instances">web-prod-08</a>
        <a class="warn" href="#instances">worker-01</a>
        <a href="#instances">worker-02</a>
        <a href="#instances">db-primary</a>
        <a href="#instances">db-replica</a>
        <a class="off" href="#instances">staging-old</a>
      </nav>
      <hr>
      <nav aria-label="Services">
        <a class="svc" href="#disks">Volumes and snapshots</a>
        <a class="svc" href="#network">Load balancers</a>
        <a class="svc" href="#network">Firewall rules</a>
        <a class="svc" href="#network">DNS zones</a>
        <a class="svc" href="#disks">Object storage</a>
        <a class="svc" href="#help">Access keys</a>
        <a class="svc" href="#help">Audit log</a>
      </nav>
    </aside>

    <main>
      <div class="crumb"><a href="#instances">Compute</a> / <a href="#instances">Instances</a> / web-prod-07</div>
      <div class="head">
        <h1>web-prod-07</h1>
        <span class="state">Running for 84 days</span>
        <a class="btn" href="#shell">Restart</a>
        <a class="btn" href="#shell">Stop</a>
        <a class="btn" href="#disks">Resize</a>
        <a class="btn main" href="#shell">Connect</a>
      </div>

      <div class="cols">
        <section class="box facts" id="disks">
          <h2>Details</h2>
          <dl>
            <div><dt>Instance ID</dt><dd class="mono">i-07c4e19ab2f0</dd></div>
            <div><dt>Size</dt><dd>c3.large, 4 vCPU, 8 GB</dd></div>
            <div><dt>Image</dt><dd>Debian 13, patched 3 days ago</dd></div>
            <div><dt>Public address</dt><dd class="mono">203.0.113.48</dd></div>
            <div><dt>Private address</dt><dd class="mono">10.20.4.17</dd></div>
            <div><dt>Hostname</dt><dd class="mono">web-prod-07.fernhill.example</dd></div>
            <div><dt>Boot disk</dt><dd>40 GB, 51% full</dd></div>
            <div><dt>Data disk</dt><dd>200 GB at <code>/srv</code>, 59% full</dd></div>
            <div><dt>Last snapshot</dt><dd>Today at 03:00</dd></div>
            <div id="network"><dt>Load balancer</dt><dd><a href="#network">public-web</a>, healthy</dd></div>
            <div><dt>Firewall</dt><dd><a href="#network">web-only</a>, 4 rules</dd></div>
            <div id="cost"><dt>Cost this month</dt><dd>$43.12, about $61 by the 31st</dd></div>
          </dl>
        </section>

        <section class="box owner">
          <h2>Who gets the call</h2>
          <form action="" method="get">
            <p>If this instance stops answering for five minutes, we'll ring this person.</p>
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="Dana" name="fname" value="<?php echo $fname; ?>">
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="Mercer" name="lname" value="<?php echo $lname; ?>">
            <button class="btn main" type="submit">Save contact</button>
            <p class="ok" role="status">Contact saved for web-prod-07.</p>
          </form>
        </section>
      </div>

      <section class="box mon">
        <div class="bar"><h2>Last hour</h2><span>1 minute average</span><a href="#logs">Set an alert</a></div>
        <div class="three">
          <div class="plot" id="cpu"><h3>CPU <output></output></h3></div>
          <div class="plot" id="mem"><h3>Memory <output></output></h3></div>
          <div class="plot" id="net"><h3><span>Network<span class="key" style="--c:var(--in)">In</span><span class="key" style="--c:var(--out)">Out</span></span> <output></output></h3></div>
        </div>
      </section>

      <section class="box term" id="shell">
        <div class="bar"><h2>Shell</h2><span>connected as dana</span></div>
        <pre id="logs"><i>dana@web-prod-07:~$</i> uptime
 09:41:07 up 84 days,  3:12,  1 user,  load average: 0.42, 0.38, 0.35
<i>dana@web-prod-07:~$</i> df -h /srv
Filesystem      Size  Used Avail Use% Mounted on
/dev/nvme1n1    200G  118G   82G  59% /srv
<i>dana@web-prod-07:~$</i> sudo journalctl -u nginx --since "09:20" | tail -3
Dec 22 09:22:14 web-prod-07 systemd[1]: Reloading nginx.service
Dec 22 09:22:14 web-prod-07 nginx[812]: signal process started
Dec 22 09:22:14 web-prod-07 systemd[1]: Reloaded nginx.service
<i>dana@web-prod-07:~$</i> <u></u></pre>
      </section>
    </main>
  </div>

  <script>
    (function () {
      var ns = 'http://www.w3.org/2000/svg', n = 61;
      function wave(base, a, b, bump, at) {
        var out = [];
        for (var i = 0; i < n; i++) out.push(base + a * Math.sin(i / 5.3) + b * Math.sin(i * 1.9 + base) + b * .6 * Math.sin(i * 3.7) + bump * Math.exp(-(i - at) * (i - at) / 7));
        return out;
      }
      function clock(i) { var m = 8 * 60 + 41 + i; return ('0' + (m / 60 | 0)).slice(-2) + ':' + ('0' + m % 60).slice(-2); }
      function make(tag, cls, box) { var el = document.createElementNS(ns, tag); if (cls) el.setAttribute('class', cls); box.appendChild(el); return el; }
      function plot(id, top, lines, say) {
        var box = document.getElementById(id), out = box.querySelector('output'), area = document.createElement('div');
        area.className = 'area'; box.appendChild(area);
        var svg = make('svg', '', area);
        svg.setAttribute('viewBox', '0 0 600 112'); svg.setAttribute('preserveAspectRatio', 'none');
        [0, .5, 1].forEach(function (k) {
          make('path', 'grid', svg).setAttribute('d', 'M0 ' + (110 - k * 104) + 'H600');
          if (k) { var y = document.createElement('span'); y.className = 'y'; y.style.top = 110 - k * 104 + 'px'; y.textContent = top * k; area.appendChild(y); }
        });
        lines.forEach(function (l) {
          var p = make('path', '', svg);
          p.setAttribute('d', 'M' + l.data.map(function (v, i) { return (i * 10).toFixed(1) + ' ' + (110 - v / top * 104).toFixed(1); }).join('L'));
          p.style.stroke = l.color;
        });
        var hair = make('path', 'hair', svg);
        function read(i) { out.textContent = (i < n - 1 ? clock(i) + '  ' : '') + say(lines.map(function (l) { return l.data[i]; })); hair.setAttribute('d', 'M' + i * 10 + ' 0V110'); }
        area.addEventListener('pointermove', function (e) { var r = area.getBoundingClientRect(); read(Math.max(0, Math.min(n - 1, Math.round((e.clientX - r.left) / r.width * (n - 1))))); });
        area.addEventListener('pointerleave', function () { read(n - 1); });
        var x = document.createElement('div'); x.className = 'x';
        [0, 20, 40, 60].forEach(function (i) { var s = document.createElement('span'); s.textContent = clock(i); x.appendChild(s); });
        box.appendChild(x); read(n - 1);
      }
      plot('cpu', 100, [{ data: wave(24, 5, 3, 44, 41), color: 'var(--in)' }], function (v) { return Math.round(v[0]) + '%'; });
      plot('mem', 100, [{ data: wave(57, 3, .6, 6, 43), color: 'var(--in)' }], function (v) { return Math.round(v[0]) + '%'; });
      plot('net', 40, [{ data: wave(8, 2, 1, 7, 41), color: 'var(--in)' }, { data: wave(21, 4, 1.5, 11, 41), color: 'var(--out)' }], function (v) { return v[0].toFixed(1) + ' / ' + v[1].toFixed(1) + ' MB/s'; });
    })();
  </script>
</body>

</html>
