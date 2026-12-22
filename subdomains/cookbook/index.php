<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
  $fname = str_ireplace('script', '', $_GET['fname']);
  $lname = str_replace('script', '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Make your family cookbook | Pan & Parsley</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='32' fill='%237d1238'/%3E%3Ccircle cx='28' cy='32' r='15' fill='%23ffd4cc'/%3E%3Cpath d='M42 32h20' stroke='%23ffd4cc' stroke-width='7' stroke-linecap='round'/%3E%3Ccircle cx='28' cy='32' r='7' fill='%23f5b700'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Caprasimo&family=Karla:wght@400;500;700&display=swap" rel="stylesheet">
  <style>
    :root { --blush: #ffd4cc; --beet: #7d1238; --leaf: #2c6b3f; --butter: #ffc93c; --tomato: #e4432c; --ink: #33101c; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 18px/1.55 Karla, "Segoe UI", sans-serif; }
    a { color: inherit; }
    h1, h2, h3, .brand { font-family: Caprasimo, "Cooper Black", Georgia, serif; font-weight: 400; line-height: 1.06; margin: 0; text-wrap: balance; }
    img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .wrap { max-width: 1280px; margin: 0 auto; padding: 0 32px; }

    header { position: relative; z-index: 3; }
    .bar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; height: 92px; }
    .bar nav { display: flex; gap: 26px; font-weight: 700; }
    .bar nav:last-child { justify-content: flex-end; }
    .bar nav a { text-decoration: none; padding: 6px 0; border-bottom: 3px solid transparent; }
    .bar nav a:hover, .bar nav a[aria-current] { border-color: var(--beet); }
    .brand { font-size: 34px; color: var(--beet); text-decoration: none; }

    .maker { background: var(--blush); overflow: hidden; margin-top: -92px; padding-top: 92px; }
    .maker .wrap { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 520px); gap: 72px; align-items: center; padding-top: 14px; padding-bottom: 76px; }
    .maker:has(#leaf:checked) { --cover: var(--leaf); }
    .maker:has(#tomato:checked) { --cover: var(--tomato); }
    .maker:has(#night:checked) { --cover: #23395b; }
    .stage { position: relative; display: grid; place-items: center; padding: 26px 0; }
    .stage::before { content: ""; position: absolute; width: 640px; height: 640px; border-radius: 50%; background: #ffb9ac; }
    .book { position: relative; width: 390px; aspect-ratio: 4 / 5.05; transform: rotate(-5deg); background: var(--cover, var(--beet)); color: #fff4e6; border-radius: 5px 12px 12px 5px; box-shadow: 1px 1px 0 #fff, 4px 4px 0 #e9d9c6, 7px 7px 0 #fff, 10px 10px 0 #e9d9c6, 13px 13px 0 #fff, 16px 16px 0 #e3cfb8, 19px 19px 0 color-mix(in srgb, var(--cover, var(--beet)) 72%, #000), 44px 54px 50px rgba(90, 20, 30, .38); overflow: hidden; transition: background .25s; }
    .book::before { content: ""; position: absolute; inset: 0 auto 0 0; width: 26px; background: linear-gradient(90deg, rgba(0, 0, 0, .28), rgba(0, 0, 0, 0) 60%, rgba(0, 0, 0, .22) 88%, rgba(255, 255, 255, .14)); z-index: 2; }
    .book svg { position: absolute; left: 0; right: 0; bottom: 0; width: 100%; }
    .title { position: absolute; top: 34px; left: 46px; right: 26px; font-size: 21px; line-height: 1.3; }
    .title b { display: block; font: 400 42px/1.02 Caprasimo, "Cooper Black", Georgia, serif; overflow-wrap: anywhere; max-height: 129px; overflow: hidden; margin-top: 4px; }

    .maker h1 { font-size: 60px; color: var(--beet); letter-spacing: -.01em; }
    .maker .lead { font-size: 20px; margin: 18px 0 26px; max-width: 30em; }
    .names { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
    label { font-weight: 700; }
    .field { display: block; width: 100%; height: 56px; margin-top: 6px; padding: 0 16px; border: 2px solid var(--beet); border-radius: 12px; background: #fff; color: var(--ink); font: 500 19px Karla, "Segoe UI", sans-serif; }
    .field::placeholder { color: #b98f98; }
    .field:focus { outline: 4px solid var(--butter); outline-offset: 0; }
    .options { display: flex; align-items: center; gap: 12px; margin: 22px 0 0; border: 0; padding: 0; }
    .options legend { float: left; padding: 0; margin-right: 6px; font-weight: 700; }
    .options label { width: 42px; height: 42px; border-radius: 50%; border: 4px solid #fff; cursor: pointer; background: var(--c); box-shadow: 0 0 0 2px rgba(125, 18, 56, .25); }
    .options label:has(:checked) { box-shadow: 0 0 0 3px var(--beet); }
    .options label:has(:focus-visible) { outline: 4px solid var(--butter); outline-offset: 4px; }
    .options input { opacity: 0; width: 1px; height: 1px; }
    .buy { display: flex; align-items: center; gap: 22px; margin-top: 26px; }
    .go { height: 60px; padding: 0 30px; border: 0; border-radius: 99px; background: var(--beet); color: #fff; font: 700 19px Karla, "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: #5f0a28; }
    .go:focus-visible, a:focus-visible { outline: 4px solid var(--butter); outline-offset: 3px; }
    .buy p { margin: 0; line-height: 1.35; }

    .recipes { padding: 84px 0 76px; }
    .head { display: flex; align-items: end; justify-content: space-between; gap: 24px; margin-bottom: 30px; }
    .head h2 { font-size: 44px; color: var(--beet); max-width: 15em; }
    .head a { font-weight: 700; white-space: nowrap; text-underline-offset: 5px; }
    .mosaic { display: grid; grid-template-columns: repeat(12, 1fr); grid-auto-rows: 118px; gap: 16px; }
    .dish { position: relative; overflow: hidden; border-radius: 18px; background: #5b2130; color: #fff; text-decoration: none; grid-column: span 3; grid-row: span 2; }
    .dish img { transition: transform .5s; }
    .dish:hover img { transform: scale(1.05); }
    .dish::after { content: ""; position: absolute; inset: 35% 0 0; background: linear-gradient(rgba(35, 5, 12, 0), rgba(35, 5, 12, .86)); }
    .dish div { position: absolute; z-index: 1; left: 20px; right: 20px; bottom: 16px; }
    .dish h3 { font-size: 22px; }
    .dish p { margin: 5px 0 0; font-size: 16px; }
    .dish.big { grid-column: span 6; grid-row: span 4; }
    .dish.big h3 { font-size: 38px; max-width: 12em; }

    .how { background: var(--leaf); color: #fff; }
    .how .wrap { display: grid; grid-template-columns: 1fr 1fr; padding-right: 0; max-width: none; padding-left: max(32px, calc((100vw - 1216px) / 2)); }
    .how .copy { padding: 76px 64px 76px 0; }
    .how h2 { font-size: 46px; }
    .how ul { list-style: none; margin: 26px 0 0; padding: 0; }
    .how li { padding: 16px 0; border-top: 2px solid rgba(255, 255, 255, .28); }
    .how li b { display: block; font-size: 21px; }
    .how .pic { min-height: 420px; background: #1d4529; }

    footer { background: var(--beet); color: #ffdfd9; padding: 40px 0; }
    footer .wrap { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 28px; }
    footer .brand { color: #fff; font-size: 27px; margin-right: auto; }

    @media (max-width: 1080px) {
      .maker .wrap { gap: 40px; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
      .book { width: 310px; }
      .title b { font-size: 33px; max-height: 102px; }
      .maker h1 { font-size: 46px; }
      .bar nav:first-child { gap: 18px; }
    }
    @media (max-width: 820px) {
      .wrap { padding: 0 18px; }
      .bar { grid-template-columns: 1fr auto; height: 72px; }
      .maker { margin-top: -72px; padding-top: 72px; }
      .bar nav:first-child { display: none; }
      .brand { font-size: 28px; }
      .maker .wrap { grid-template-columns: minmax(0, 1fr); gap: 26px; padding-top: 6px; padding-bottom: 46px; }
      .pick { order: -1; }
      .stage { padding: 16px 0 40px; }
      .stage::before { width: 380px; height: 380px; }
      .book { width: 262px; }
      .title { top: 26px; left: 38px; right: 18px; font-size: 17px; }
      .title b { font-size: 28px; max-height: 86px; }
      .maker h1 { font-size: 41px; }
      .maker .lead { font-size: 18px; margin: 12px 0 18px; }
      .buy { flex-direction: column; align-items: stretch; gap: 12px; }
      .recipes { padding: 50px 0; }
      .head { display: block; }
      .head h2 { font-size: 34px; margin-bottom: 10px; }
      .mosaic { grid-template-columns: repeat(2, minmax(0, 1fr)); grid-auto-rows: 98px; gap: 12px; }
      .dish { grid-column: span 1; }
      .dish.big { grid-column: span 2; grid-row: span 3; }
      .dish.big h3 { font-size: 28px; }
      .dish h3 { font-size: 19px; }
      .dish p { font-size: 14px; }
      .dish div { left: 14px; right: 14px; bottom: 12px; }
      .how .wrap { grid-template-columns: minmax(0, 1fr); padding: 0; }
      .how .copy { padding: 46px 18px 34px; }
      .how h2 { font-size: 34px; }
      .how .pic { min-height: 0; height: 250px; }
    }
  </style>
</head>

<body>
  <header>
    <div class="wrap bar">
      <nav aria-label="Recipes">
        <a href="#recipes">Recipes</a>
        <a href="#how">How it works</a>
        <a href="#cookbook" aria-current="page">Cookbooks</a>
      </nav>
      <a class="brand" href="/">Pan & Parsley</a>
      <nav aria-label="Account">
        <a href="#cookbook">My recipe box</a>
      </nav>
    </div>
  </header>

  <main>
    <section class="maker" id="cookbook">
      <div class="wrap">
        <div class="stage">
          <div class="book">
            <div class="title">From the kitchen of<b id="cover">Your family</b></div>
            <svg viewBox="0 0 390 300" aria-hidden="true">
              <path d="M0 214C80 190 150 196 220 204s120 4 170-12v108H0z" fill="#fff4e6" opacity=".14" />
              <path d="M262 178l128-54" stroke="#241018" stroke-width="30" stroke-linecap="round" />
              <circle cx="166" cy="190" r="118" fill="#241018" />
              <circle cx="166" cy="190" r="100" fill="#3d1c28" />
              <path d="M88 190c-8-44 34-72 72-60 30-24 84 0 78 42 26 34-4 82-46 74-26 26-74 16-82-14-22-6-28-24-22-42z" fill="#fff8ea" />
              <circle cx="168" cy="190" r="33" fill="#ffb703" />
              <path d="M150 178c5-10 17-14 26-11" stroke="#fff" stroke-width="7" stroke-linecap="round" fill="none" opacity=".8" />
              <path d="M292 262a44 44 0 1 0 88 0 44 44 0 1 0-88 0z" fill="#ff5a3c" />
              <path d="M336 224c-3-12 4-18 12-20M336 226c-14-8-24-2-28 4 10 2 18 6 28-4zm0 0c10-10 22-6 28 0-10 4-18 8-28 0z" stroke="#8fd19e" stroke-width="6" stroke-linecap="round" fill="#8fd19e" />
              <path d="M38 96c18 8 26 26 28 46M38 96c-14-2-22 8-20 20 10 2 20-6 20-20zm10 14c4-14 18-18 28-12 0 12-14 20-28 12zm12 24c-14-4-26 4-28 16 12 4 26-4 28-16z" stroke="#8fd19e" stroke-width="4" fill="#8fd19e" stroke-linecap="round" />
            </svg>
          </div>
        </div>

        <div class="pick">
          <h1>Put grandma's recipes in a real book</h1>
          <p class="lead">Collect the ones on index cards, in texts and in people's heads. We'll set, print and bind them in a hardcover with your name on the front.</p>
          <form action="" method="get">
            <div class="names">
              <label for="fname">First name
                <input class="field" type="text" id="fname" placeholder="Nadia" name="fname" value="<?php echo $fname; ?>">
              </label>
              <label for="lname">Last name
                <input class="field" type="text" id="lname" placeholder="Ferreira" name="lname" value="<?php echo $lname; ?>">
              </label>
            </div>
            <fieldset class="options">
              <legend>Cover colour</legend>
              <label style="--c:#7d1238"><input type="radio" form="look" name="cover" id="beet" aria-label="Beet" checked></label>
              <label style="--c:#2c6b3f"><input type="radio" form="look" name="cover" id="leaf" aria-label="Leaf"></label>
              <label style="--c:#e4432c"><input type="radio" form="look" name="cover" id="tomato" aria-label="Tomato"></label>
              <label style="--c:#23395b"><input type="radio" form="look" name="cover" id="night" aria-label="Midnight"></label>
            </fieldset>
            <div class="buy">
              <button class="go" type="submit">Put my name on it</button>
              <p><b>$42</b> for 100 pages.<br>Arrives in about 9 days.</p>
            </div>
          </form>
          <form id="look"></form>
        </div>
      </div>
    </section>

    <section class="recipes" id="recipes">
      <div class="wrap">
        <div class="head">
          <h2>What families added this week</h2>
          <a href="#recipes">See all 8,460 recipes</a>
        </div>
        <div class="mosaic">
          <a class="dish big" href="#recipes"><img src="https://images.unsplash.com/photo-1598103442097-8b74394b95c6?auto=format&fit=crop&w=1000&q=75" alt="Roast chicken in a cast iron pan"><div><h3>Sunday chicken with too much garlic</h3><p>1 hr 25 min, from the Moreau family</p></div></a>
          <a class="dish" href="#recipes"><img src="https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?auto=format&fit=crop&w=600&q=75" alt="Stack of pancakes with syrup"><div><h3>Snow day pancakes</h3><p>25 min</p></div></a>
          <a class="dish" href="#recipes"><img src="https://images.unsplash.com/photo-1565958011703-44f9829ba187?auto=format&fit=crop&w=600&q=75" alt="Slice of raspberry cream cake"><div><h3>Aunt Bea's raspberry cake</h3><p>2 hr</p></div></a>
          <a class="dish" href="#recipes"><img src="https://images.unsplash.com/photo-1547592166-23ac45744acd?auto=format&fit=crop&w=600&q=75" alt="Bowl of carrot soup"><div><h3>Carrot soup, the orange one</h3><p>40 min</p></div></a>
          <a class="dish" href="#recipes"><img src="https://images.unsplash.com/photo-1551183053-bf91a1d81141?auto=format&fit=crop&w=600&q=75" alt="Pasta with mushrooms"><div><h3>Mushroom pasta for a crowd</h3><p>35 min</p></div></a>
        </div>
      </div>
    </section>

    <section class="how" id="how">
      <div class="wrap">
        <div class="copy">
          <h2>Three ways to get a recipe in</h2>
          <ul>
            <li><b>Photograph the card</b>We read the handwriting and keep the gravy stains if you like.</li>
            <li><b>Paste a message</b>"A knob of butter, you know, enough" is a fine measurement.</li>
            <li><b>Record a call</b>Ring your uncle, let him talk, and we'll pull out the steps.</li>
          </ul>
        </div>
        <div class="pic"><img src="https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1100&q=75" alt="Two people cooking together in a kitchen"></div>
      </div>
    </section>
  </main>

  <footer>
    <div class="wrap">
      <span class="brand">Pan & Parsley</span>
      <a href="#how">Printing and paper</a>
      <a href="#how">Delivery</a>
      <a href="#recipes">Privacy</a>
      <span>© 2026</span>
    </div>
  </footer>

  <script>
    // Shows the typed name on the book cover (as plain text)
    const first = document.getElementById('fname'), last = document.getElementById('lname'), cover = document.getElementById('cover');
    const show = () => { cover.textContent = (first.value + ' ' + last.value).trim() || 'Your family'; };
    first.addEventListener('input', show);
    last.addEventListener('input', show);
    show();
  </script>
</body>

</html>
