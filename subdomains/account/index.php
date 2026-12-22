<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = str_replace(array('alert','confirm','prompt','script'), '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>My account | Larkfield Energy</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='9' fill='%2317224f'/%3E%3Cpath d='M18 4L8 18h7l-2 10 11-15h-7z' fill='%23fff'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root { --night: #17224f; --day: #2176ae; --dusk: #c4503a; --ink: #17224f; --soft: #5d678c; --rule: #dde1ee; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 500 16px/1.6 "Plus Jakarta Sans", "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3 { margin: 0; letter-spacing: -.03em; line-height: 1.1; font-weight: 800; }
    .wrap { max-width: 1240px; margin: 0 auto; padding: 0 32px; }

    .day { color: #fff; background: radial-gradient(ellipse 25% 78% at 30% 100%, #dd6a3f, rgba(190, 72, 98, .72) 42%, rgba(120, 72, 140, 0)), radial-gradient(ellipse 25% 84% at 74% 100%, #dc5f3d, rgba(178, 62, 104, .74) 42%, rgba(96, 60, 140, 0)), linear-gradient(90deg, #111a44 0, #1d2a68 20%, #2b62a6 36%, #2480bd 48%, #2480bd 58%, #2b5ba0 68%, #2a2f72 84%, #111a44 100%); }
    .day { overflow-x: clip; }
    .bar { display: flex; align-items: center; gap: 30px; height: 80px; }
    .brand { display: flex; align-items: center; gap: 10px; font-weight: 800; font-size: 22px; letter-spacing: -.04em; text-decoration: none; }
    .brand svg { width: 22px; fill: #fff; }
    .bar nav { display: flex; gap: 4px; margin: 0 auto 0 8px; font-weight: 600; }
    .bar nav a { text-decoration: none; padding: 8px 15px; border-radius: 99px; }
    .bar nav a:hover { background: rgba(255, 255, 255, .14); }
    .bar nav a[aria-current] { background: #fff; color: var(--night); }
    .acct { font-weight: 600; font-size: 15px; text-align: right; line-height: 1.35; }
    .day h1 { font-size: 54px; max-width: 13em; margin-top: 22px; letter-spacing: -.045em; }
    .day .say { font-size: 18px; max-width: 34em; margin: 14px 0 0; }

    .chart { position: relative; margin-top: 6px; }
    .bars { display: grid; grid-template-columns: repeat(24, minmax(0, 1fr)); gap: 5px; align-items: end; height: 176px; padding: 0 14px; border-bottom: 2px solid rgba(255, 255, 255, .75); }
    .bars i { position: relative; display: block; height: 100%; font-style: normal; }
    .bars i::before { content: ""; position: absolute; left: 0; right: 0; bottom: 0; height: calc(var(--k) / 2.36 * 100%); background: rgba(255, 255, 255, .88); border-radius: 5px 5px 0 0; }
    .bars i:hover::before, .bars i:focus-visible::before { background: #ffe9a8; }
    .bars i::after { content: attr(data-t); position: absolute; left: 50%; bottom: calc(var(--k) / 2.36 * 100% + 8px); transform: translateX(-50%); background: #fff; color: var(--ink); font: 700 14px/1 "Plus Jakarta Sans", "Segoe UI", sans-serif; padding: 8px 11px; border-radius: 9px; white-space: nowrap; opacity: 0; pointer-events: none; z-index: 3; }
    .bars i:hover::after, .bars i:focus-visible::after, .bars:not(:hover) .peak::after { opacity: 1; }
    .bars i:nth-child(-n+2)::after { left: 0; transform: none; }
    .bars i:nth-last-child(-n+2)::after { left: auto; right: 0; transform: none; }
    .bars i:focus { outline: 0; }
    .hours { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); padding: 9px 14px 16px; font-size: 14px; font-weight: 600; }

    .body { display: grid; grid-template-columns: minmax(0, 1fr) 400px; gap: 72px; padding-top: 50px; padding-bottom: 70px; align-items: start; }
    .body h2 { font-size: 30px; }
    .rows { margin-top: 22px; border-top: 1.5px solid var(--rule); }
    .line { display: grid; grid-template-columns: 170px minmax(0, 1fr) auto; gap: 20px; align-items: center; padding: 15px 0; border-bottom: 1.5px solid var(--rule); }
    .line b { font-weight: 700; }
    .line a { font-weight: 700; color: var(--day); text-underline-offset: 4px; }
    .line .two { grid-column: 2 / -1; display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    label { font-size: 14px; font-weight: 600; color: var(--soft); }
    .field { display: block; width: 100%; height: 50px; margin-top: 5px; border: 2px solid #b9c0d8; border-radius: 13px; padding: 0 15px; background: #fff; color: var(--ink); font: 600 17px "Plus Jakarta Sans", "Segoe UI", sans-serif; }
    .field::placeholder { color: #99a1bd; font-weight: 500; }
    .field:focus { outline: 4px solid #cfe5f5; border-color: var(--day); }
    .act { display: flex; align-items: center; gap: 18px; margin-top: 24px; }
    .save { height: 52px; border: 0; border-radius: 99px; background: var(--night); color: #fff; padding: 0 30px; font: 700 16px "Plus Jakarta Sans", "Segoe UI", sans-serif; cursor: pointer; }
    .save:hover { background: var(--day); }
    :focus-visible { outline: 3px solid var(--dusk); outline-offset: 3px; }
    .done { display: none; font-weight: 700; color: #1b7a4b; }
    form:has(#fname:not([value=""])) .done, form:has(#lname:not([value=""])) .done { display: inline; }

    .bill { background: var(--night); color: #fff; border-radius: 26px; padding: 30px 32px 32px; }
    .bill .amount { font-size: 64px; font-weight: 800; letter-spacing: -.055em; line-height: 1; margin: 14px 0 6px; }
    .bill p { margin: 0; color: #cdd3ea; }
    .bill dl { display: grid; grid-template-columns: 1fr auto; gap: 9px 0; margin: 22px 0 24px; padding: 18px 0; border: solid #3b467a; border-width: 1.5px 0; font-variant-numeric: tabular-nums; }
    .bill dd { margin: 0; text-align: right; font-weight: 700; }
    .bill a { display: block; text-align: center; background: #fff; color: var(--night); border-radius: 99px; padding: 13px; font-weight: 700; text-decoration: none; }
    .bill a:hover { background: #ffe9a8; }

    .wind { position: relative; color: #fff; background: #1b5d8a url("https://images.unsplash.com/photo-1548337138-e87d889cc369?auto=format&fit=crop&w=1900&h=760&q=75") center 40% / cover; }
    .wind .wrap { padding-top: 88px; padding-bottom: 88px; }
    .wind .wrap::before { content: ""; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(14, 42, 84, .86), rgba(14, 42, 84, .3) 60%, rgba(14, 42, 84, 0)); }
    .wind h2, .wind p, .wind a { position: relative; }
    .wind h2 { font-size: 44px; max-width: 13em; }
    .wind p { font-size: 18px; max-width: 32em; margin: 14px 0 22px; }
    .wind a { font-weight: 700; text-underline-offset: 6px; }

    footer { padding: 30px 0; font-size: 15px; color: var(--soft); }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 8px 26px; }
    footer span { margin-right: auto; }

    @media (max-width: 980px) {
      .bar nav { display: none; }
      .brand { margin-right: auto; }
      .body { grid-template-columns: minmax(0, 1fr); gap: 44px; }
      .day h1 { font-size: 44px; }
    }
    @media (max-width: 640px) {
      .wrap { padding: 0 18px; }
      .bar { height: 66px; }
      .acct { font-size: 13px; }
      .day h1 { font-size: 35px; margin-top: 10px; }
      .day .say { font-size: 16px; margin-top: 10px; }
      .bars { gap: 2px; height: 150px; padding: 0 10px; margin-top: 58px; }
      .bars i:nth-child(-n+8)::after { left: 0; transform: none; }
      .bars i:nth-last-child(-n+8)::after { left: auto; right: 0; transform: none; }
      .bars i::before { border-radius: 3px 3px 0 0; }
      .hours { padding: 8px 10px 14px; font-size: 12px; }
      .body { padding-top: 34px; padding-bottom: 44px; }
      .body h2 { font-size: 26px; }
      .line { grid-template-columns: minmax(0, 1fr) auto; gap: 2px 14px; }
      .line > span { grid-column: 1; }
      .line > a { grid-column: 2; grid-row: 1; }
      .line .two { grid-column: 1 / -1; margin-top: 8px; gap: 12px; }
      .act { flex-wrap: wrap; }
      .bill { padding: 26px 22px; border-radius: 22px; }
      .bill .amount { font-size: 54px; }
      .wind .wrap { padding-top: 56px; padding-bottom: 56px; }
      .wind h2 { font-size: 33px; }
    }
  </style>
</head>

<body>
  <section class="day">
    <div class="wrap">
      <header class="bar">
        <a class="brand" href="/"><svg viewBox="0 0 20 28" aria-hidden="true"><path d="M12 0L0 16h8L5 28 20 10h-9z" /></svg>Larkfield</a>
        <nav aria-label="Account">
          <a href="/" aria-current="page">Account</a>
          <a href="#usage">Usage</a>
          <a href="#bill">Bills</a>
          <a href="#help">Moving home</a>
          <a href="#help">Help</a>
        </nav>
        <div class="acct">Account 4402 118<br>9 Quarry Lane</div>
      </header>
      <h1>You used 15.3 kWh yesterday</h1>
      <p class="say">Almost half of it went between five and nine in the evening. Starting the dishwasher at ten instead would have saved you about 30 cents.</p>
    </div>
    <div class="chart" id="usage" role="img" aria-label="Electricity use by hour. Lowest overnight at 0.18 kWh, highest at 6 pm with 2.36 kWh.">
      <div class="bars">
        <i style="--k:.21" data-t="12 am: 0.21 kWh"></i><i style="--k:.19" data-t="1 am: 0.19 kWh"></i><i style="--k:.18" data-t="2 am: 0.18 kWh"></i><i style="--k:.18" data-t="3 am: 0.18 kWh"></i><i style="--k:.19" data-t="4 am: 0.19 kWh"></i><i style="--k:.24" data-t="5 am: 0.24 kWh"></i>
        <i style="--k:.46" data-t="6 am: 0.46 kWh"></i><i style="--k:.92" data-t="7 am: 0.92 kWh"></i><i style="--k:.78" data-t="8 am: 0.78 kWh"></i><i style="--k:.41" data-t="9 am: 0.41 kWh"></i><i style="--k:.36" data-t="10 am: 0.36 kWh"></i><i style="--k:.38" data-t="11 am: 0.38 kWh"></i>
        <i style="--k:.62" data-t="12 pm: 0.62 kWh"></i><i style="--k:.44" data-t="1 pm: 0.44 kWh"></i><i style="--k:.35" data-t="2 pm: 0.35 kWh"></i><i style="--k:.39" data-t="3 pm: 0.39 kWh"></i><i style="--k:.71" data-t="4 pm: 0.71 kWh"></i><i style="--k:1.28" data-t="5 pm: 1.28 kWh"></i>
        <i class="peak" style="--k:2.36" data-t="6 pm: 2.36 kWh"></i><i style="--k:1.84" data-t="7 pm: 1.84 kWh"></i><i style="--k:1.12" data-t="8 pm: 1.12 kWh"></i><i style="--k:.86" data-t="9 pm: 0.86 kWh"></i><i style="--k:.54" data-t="10 pm: 0.54 kWh"></i><i style="--k:.31" data-t="11 pm: 0.31 kWh"></i>
      </div>
      <div class="hours"><span>12 am</span><span>3 am</span><span>6 am</span><span>9 am</span><span>12 pm</span><span>3 pm</span><span>6 pm</span><span>9 pm</span></div>
    </div>
  </section>

  <main class="wrap body">
    <section>
      <h2>Your details</h2>
      <form action="" method="get">
        <div class="rows">
          <div class="line">
            <b>Account holder</b>
            <div class="two">
              <label for="fname">First name
                <input class="field" type="text" id="fname" placeholder="Rosa" name="fname" value="<?php echo $fname; ?>">
              </label>
              <label for="lname">Last name
                <input class="field" type="text" id="lname" placeholder="Whitlow" name="lname" value="<?php echo $lname; ?>">
              </label>
            </div>
          </div>
          <div class="line"><b>Supply address</b><span>9 Quarry Lane, Fenwick</span><a href="#help">Moving?</a></div>
          <div class="line"><b>Paying by</b><span>Monthly direct debit, on the 9th</span><a href="#bill">Change</a></div>
          <div class="line"><b>Meter</b><span>Smart meter, last read today at 6:00 am</span><a href="#usage">Check it</a></div>
        </div>
        <div class="act">
          <button class="save" type="submit">Save my details</button>
          <span class="done" role="status">Saved. We'll use this on your next bill.</span>
        </div>
      </form>
    </section>

    <aside class="bill" id="bill">
      <h2>Next bill</h2>
      <div class="amount">$84.18</div>
      <p>Leaves your account on 9 January</p>
      <dl>
        <dt>312 kWh at 24 cents</dt><dd>$74.88</dd>
        <dt>31 days of supply at 30 cents</dt><dd>$9.30</dd>
      </dl>
      <a href="#bill">See the full bill</a>
    </aside>
  </main>

  <section class="wind" id="help">
    <div class="wrap">
      <h2>Tonight's kettle is mostly wind</h2>
      <p>When the turbines off Fenwick Point are busy, we drop the night rate to 11 cents. Turn on alerts and we'll text you an hour before.</p>
      <a href="#help">Turn on cheap hour alerts</a>
    </div>
  </section>

  <footer>
    <div class="wrap">
      <span>© 2026 Larkfield Energy</span>
      <a href="#help">Power cut? 555 0110</a>
      <a href="#help">Help paying</a>
      <a href="#help">Privacy</a>
    </div>
  </footer>
</body>

</html>
