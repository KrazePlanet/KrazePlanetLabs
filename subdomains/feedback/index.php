<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
  $fname = str_replace('script', '', $_GET['fname']);
  $lname = str_replace('script', '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tell us about your visit | Hot Hen</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23d61f1f'/%3E%3Ccircle cx='30' cy='36' r='17' fill='%23fff'/%3E%3Cpath d='M19 20c0-6 6-8 8-3 1-7 9-7 9 0 3-4 9-1 7 5' fill='%23fff'/%3E%3Ccircle cx='35' cy='33' r='3'/%3E%3Cpath d='M46 34l11 5-11 5z' fill='%23ffc51f'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Lilita+One&family=Nunito:wght@600;700;800;900&display=swap" rel="stylesheet">
  <style>
    :root { --yolk: #ffc51f; --red: #d61f1f; --ink: #26130e; --line: #26130e; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--yolk); color: var(--ink); font: 700 17px/1.45 Nunito, "Trebuchet MS", sans-serif; }
    a { color: inherit; }
    h1, h2, .brand, .btn { font-family: "Lilita One", "Arial Black", sans-serif; font-weight: 400; }
    .wrap { max-width: 1180px; margin: 0 auto; padding: 0 28px; }

    header { position: relative; z-index: 2; background: var(--red); color: #fff; }
    header::after { content: ""; display: block; height: 28px; background: conic-gradient(#fff 25%, var(--red) 0 50%, #fff 0 75%, var(--red) 0) 0 0 / 28px 28px; border-bottom: 5px solid var(--ink); }
    .bar { display: flex; align-items: center; gap: 30px; height: 88px; }
    .brand { display: flex; align-items: center; gap: 10px; font-size: 36px; text-decoration: none; }
    .brand svg { width: 62px; height: 62px; }
    header nav { display: flex; align-items: center; gap: 26px; margin-left: auto; font-size: 18px; font-weight: 800; }
    header nav a { text-decoration: none; }
    header nav a:hover { text-decoration: underline; text-decoration-thickness: 3px; text-underline-offset: 6px; }
    .btn { display: inline-block; border: 4px solid var(--ink); border-radius: 16px; background: var(--yolk); color: var(--ink); padding: 8px 20px; font-size: 21px; text-decoration: none; cursor: pointer; box-shadow: 0 5px 0 var(--ink); }
    .btn:hover { transform: translateY(2px); box-shadow: 0 3px 0 var(--ink); }
    .btn:active { transform: translateY(5px); box-shadow: none; }

    .counter { display: grid; grid-template-columns: 330px minmax(0, 1fr); gap: 62px; align-items: start; }
    .paper { filter: drop-shadow(0 18px 0 rgba(90, 40, 0, .16)); margin-top: -8px; transform: rotate(-2.5deg); transform-origin: top center; position: sticky; top: -8px; }
    .receipt { background: #fffdf6; padding: 46px 26px 46px; font: 600 15px/1.55 ui-monospace, Consolas, "Courier New", monospace; -webkit-mask: conic-gradient(from -45deg at bottom, #0000, #000 1deg 89deg, #0000 90deg) 50% / 22px 100%; mask: conic-gradient(from -45deg at bottom, #0000, #000 1deg 89deg, #0000 90deg) 50% / 22px 100%; }
    .receipt .shop { font-family: "Lilita One", "Arial Black", sans-serif; font-weight: 400; font-size: 34px; text-align: center; line-height: 1; margin: 0 0 6px; }
    .receipt p { margin: 0; text-align: center; }
    .receipt dl { margin: 16px 0; padding: 14px 0; border: dashed #b9a896; border-width: 2px 0; display: grid; grid-template-columns: 1fr auto; row-gap: 4px; }
    .receipt dd { margin: 0; text-align: right; }
    .receipt .sum { font-weight: 800; font-size: 19px; }
    .code { margin: 14px 0 10px !important; padding: 9px; border: 3px solid var(--ink); border-radius: 8px; font-size: 20px; font-weight: 800; }
    .bars { height: 54px; margin: 16px 10px 6px; background: repeating-linear-gradient(90deg, #26130e 0 3px, #0000 3px 5px, #26130e 5px 6px, #0000 6px 10px, #26130e 10px 14px, #0000 14px 17px); }

    .survey { padding: 54px 0 80px; }
    h1 { font-size: 72px; line-height: .95; margin: 0; letter-spacing: .3px; }
    .lead { font-size: 21px; margin: 14px 0 32px; max-width: 34em; }
    .card { background: #fff; border: 5px solid var(--ink); border-radius: 30px; padding: 34px 38px 40px; box-shadow: 0 12px 0 var(--ink); }
    fieldset { border: 0; margin: 0 0 32px; padding: 0; min-width: 0; }
    legend, .ask { padding: 0; margin: 0 0 14px; font-size: 22px; font-weight: 900; line-height: 1.25; }
    .eggs { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
    .eggs label { text-align: center; cursor: pointer; font-size: 16px; font-weight: 800; border-radius: 20px; padding: 10px 4px; }
    .eggs svg { display: block; width: 78px; max-width: 100%; margin: 0 auto 6px; fill: #fff6df; stroke: var(--ink); stroke-width: 2.6; stroke-linecap: round; stroke-linejoin: round; transition: transform .15s; }
    .eggs label:hover svg { transform: translateY(-5px) rotate(-3deg); }
    .eggs input, .scale input, .chips input { position: absolute; opacity: 0; pointer-events: none; }
    .eggs input:checked + svg { fill: var(--yolk); transform: scale(1.12); }
    .eggs label:has(input:focus-visible), .scale label:has(input:focus-visible), .chips label:has(input:focus-visible) { outline: 4px solid #1d6fe0; }
    .scale { display: grid; grid-template-columns: repeat(11, 1fr); border: 4px solid var(--ink); border-radius: 16px; overflow: hidden; }
    .scale label { text-align: center; padding: 11px 0; font-size: 19px; font-weight: 900; cursor: pointer; border-left: 3px solid var(--ink); }
    .scale label:first-child { border-left: 0; }
    .scale label:hover { background: #ffe9a6; }
    .scale label:has(:checked) { background: var(--red); color: #fff; }
    .ends { display: flex; justify-content: space-between; margin: 7px 2px 0; font-size: 15px; }
    .chips { display: flex; flex-wrap: wrap; gap: 10px; }
    .chips label { border: 3px solid var(--ink); border-radius: 99px; padding: 7px 17px; font-size: 16px; font-weight: 800; cursor: pointer; }
    .chips label:hover { background: #ffe9a6; }
    .chips label:has(:checked) { background: var(--ink); color: #fff; }

    form { border-top: 5px dotted #e7c98a; padding-top: 28px; }
    .pair { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; margin-bottom: 24px; }
    form label { display: block; margin-bottom: 6px; font-weight: 800; }
    .field { width: 100%; height: 58px; padding: 0 18px; border: 4px solid var(--ink); border-radius: 16px; background: #fffaf0; font: 800 19px Nunito, "Trebuchet MS", sans-serif; color: var(--ink); }
    .field::placeholder { color: #ad9685; font-weight: 700; }
    .field:focus { outline: 4px solid var(--yolk); background: #fff; }
    .send { background: var(--red); color: #fff; font-size: 27px; padding: 13px 32px; }
    .fine { margin: 24px 0 0; font-size: 15px; color: #75574a; }

    .thanks { display: none; background: var(--red); color: #fff; border: 5px solid var(--ink); border-radius: 24px; padding: 18px 24px; margin-bottom: 26px; align-items: center; gap: 22px; }
    .thanks b { font: 400 30px/1 "Lilita One", "Arial Black", sans-serif; display: block; margin-bottom: 5px; }
    .thanks svg { flex: none; width: 66px; }
    body:has(#fname:not([value=""])) .thanks, body:has(#lname:not([value=""])) .thanks { display: flex; }

    footer { background: var(--ink); color: #f3dfc4; padding: 28px 0; font-size: 16px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 10px 28px; align-items: center; }
    footer span { margin-right: auto; }

    @media (max-width: 960px) {
      .counter { grid-template-columns: minmax(0, 1fr); gap: 0; }
      .paper { position: static; order: 2; max-width: 330px; margin: 0 auto 60px; }
      .survey { padding: 36px 0 44px; }
      header nav a:not(.btn) { display: none; }
    }
    @media (max-width: 600px) {
      .wrap { padding: 0 16px; }
      .bar { height: 72px; }
      .brand { font-size: 28px; }
      .brand svg { width: 48px; height: 48px; }
      header nav .btn { font-size: 18px; padding: 6px 14px; }
      h1 { font-size: 47px; }
      .lead { font-size: 18px; margin-bottom: 24px; }
      .card { padding: 24px 16px 28px; border-radius: 24px; }
      .eggs { gap: 2px; }
      .eggs label { font-size: 13px; line-height: 1.15; }
      .scale label { font-size: 16px; padding: 10px 0; border-left-width: 2px; }
      .pair { grid-template-columns: minmax(0, 1fr); gap: 14px; }
      .send { width: 100%; font-size: 23px; padding: 12px 10px; }
    }
  </style>
</head>

<body>
  <header>
    <div class="wrap bar">
      <a class="brand" href="/">
        <svg viewBox="0 0 64 64" aria-hidden="true">
          <path d="M18 21c0-7 7-9 9-3 1-8 10-8 10 0 3-5 10-1 8 6z" fill="#ffc51f" stroke="#26130e" stroke-width="3" stroke-linejoin="round" />
          <circle cx="31" cy="37" r="18" fill="#fff" stroke="#26130e" stroke-width="3" />
          <path d="M47 34l13 5-13 6z" fill="#ffc51f" stroke="#26130e" stroke-width="3" stroke-linejoin="round" />
          <circle cx="37" cy="33" r="3.4" fill="#26130e" />
          <path d="M14 38c5 1 8 5 9 10" fill="none" stroke="#26130e" stroke-width="3" stroke-linecap="round" />
        </svg>
        Hot Hen
      </a>
      <nav aria-label="Main">
        <a href="#menu">Menu</a>
        <a href="#restaurants">Restaurants</a>
        <a href="#rewards">Rewards</a>
        <a class="btn" href="#menu">Order now</a>
      </nav>
    </div>
  </header>

  <main class="wrap counter">
    <div class="paper">
      <div class="receipt">
        <p class="shop">Hot Hen</p>
        <p>Store 214, Canal Street<br>19 Dec 2026, 12:47<br>Order 0482, eat in</p>
        <dl>
          <dt>1 Half hen, hot</dt><dd>13.50</dd>
          <dt>1 Loaded fries</dt><dd>5.25</dd>
          <dt>2 Lemonade</dt><dd>6.00</dd>
          <dt>Tax</dt><dd>1.98</dd>
          <dt class="sum">Total</dt><dd class="sum">26.73</dd>
        </dl>
        <p>Tell us how we did and your next fries are free.</p>
        <p class="code">7Q4 88K 2M1</p>
        <p>hothen.example/feedback</p>
        <div class="bars"></div>
        <p>0482 2140 1912 2026</p>
      </div>
    </div>

    <section class="survey">
      <h1>How was lunch?</h1>
      <p class="lead">Three quick taps and your name. It takes about a minute, and Dana, who runs the Canal Street kitchen, reads every one.</p>

      <div class="card">
        <div class="thanks" role="status">
          <svg viewBox="0 0 66 60" aria-hidden="true"><path d="M12 24l5 32h32l5-32z" fill="#ffc51f" stroke="#26130e" stroke-width="4" stroke-linejoin="round" /><path d="M17 24V8M26 24V3M35 24V6M44 24V2M52 24V10" stroke="#fff3c9" stroke-width="7" /></svg>
          <div><b>Thanks, that's really helpful!</b>Show this screen at the counter for your free fries.</div>
        </div>

        <fieldset>
          <legend>How was the food?</legend>
          <div class="eggs">
            <label><input type="radio" name="food"><svg viewBox="0 0 48 52"><path d="M24 3c9 0 18 15 18 27a18 18 0 0 1-36 0C6 18 15 3 24 3z" /><path d="M14 22l7 4M34 22l-7 4M16 40c3-6 13-6 16 0" fill="none" /></svg>Cracked</label>
            <label><input type="radio" name="food"><svg viewBox="0 0 48 52"><path d="M24 3c9 0 18 15 18 27a18 18 0 0 1-36 0C6 18 15 3 24 3z" /><path d="M17 26v1M31 26v1M17 39c3-4 11-4 14 0" fill="none" /></svg>A bit runny</label>
            <label><input type="radio" name="food"><svg viewBox="0 0 48 52"><path d="M24 3c9 0 18 15 18 27a18 18 0 0 1-36 0C6 18 15 3 24 3z" /><path d="M17 26v1M31 26v1M18 37h12" fill="none" /></svg>Fine</label>
            <label><input type="radio" name="food" checked><svg viewBox="0 0 48 52"><path d="M24 3c9 0 18 15 18 27a18 18 0 0 1-36 0C6 18 15 3 24 3z" /><path d="M17 26v1M31 26v1M16 35c4 5 12 5 16 0" fill="none" /></svg>Good</label>
            <label><input type="radio" name="food"><svg viewBox="0 0 48 52"><path d="M24 3c9 0 18 15 18 27a18 18 0 0 1-36 0C6 18 15 3 24 3z" /><path d="M14 27c1-4 6-4 7 0M27 27c1-4 6-4 7 0" fill="none" /><path d="M15 33h18c0 6-4 9-9 9s-9-3-9-9z" fill="#d61f1f" /></svg>Sunny side up</label>
          </div>
        </fieldset>

        <fieldset>
          <legend>Would you send a friend here?</legend>
          <div class="scale">
            <label><input type="radio" name="nps">0</label><label><input type="radio" name="nps">1</label><label><input type="radio" name="nps">2</label><label><input type="radio" name="nps">3</label><label><input type="radio" name="nps">4</label><label><input type="radio" name="nps">5</label><label><input type="radio" name="nps">6</label><label><input type="radio" name="nps">7</label><label><input type="radio" name="nps" checked>8</label><label><input type="radio" name="nps">9</label><label><input type="radio" name="nps">10</label>
          </div>
          <div class="ends"><span>No chance</span><span>Already have</span></div>
        </fieldset>

        <fieldset>
          <legend>What stood out?</legend>
          <div class="chips">
            <label><input type="checkbox" checked>Food came out hot</label>
            <label><input type="checkbox">Friendly team</label>
            <label><input type="checkbox">Clean tables</label>
            <label><input type="checkbox">Long wait</label>
            <label><input type="checkbox">Wrong order</label>
          </div>
        </fieldset>

        <form action="" method="get">
          <p class="ask">Who are the free fries for?</p>
          <div class="pair">
            <div>
              <label for="fname">First name</label>
              <input class="field" type="text" id="fname" placeholder="Your first name" name="fname" value="<?php echo $fname; ?>">
            </div>
            <div>
              <label for="lname">Last name</label>
              <input class="field" type="text" id="lname" placeholder="Your last name" name="lname" value="<?php echo $lname; ?>">
            </div>
          </div>
          <button class="btn send" type="submit">Send and get my fries</button>
          <p class="fine">One free regular fries per receipt, within 30 days of your visit.</p>
        </form>
      </div>
    </section>
  </main>

  <footer>
    <div class="wrap">
      <span>© 2026 Hot Hen Restaurants</span>
      <a href="#menu">Allergens</a>
      <a href="#restaurants">Find a restaurant</a>
      <a href="#rewards">Survey rules</a>
      <a href="#rewards">Privacy</a>
    </div>
  </footer>
</body>

</html>
