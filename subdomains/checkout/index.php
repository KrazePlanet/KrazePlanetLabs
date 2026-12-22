<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}
elseif(isset($_GET["id"])){
    $id = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['id']);
    echo $id;
}
elseif(isset($_GET["cat"])){
    $cat = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['cat']);
    echo $cat;
}
elseif(isset($_GET["page"])){
    $page = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['page']);
    echo $page;
}
elseif(isset($_GET["number"])){
    $number = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['number']);
    echo $number;
}
elseif(isset($_GET["page_id"])){
    $page_id = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['page_id']);
    echo $page_id;
}
elseif(isset($_GET["categoryid"])){
    $categoryid = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus'), '', $_GET['categoryid']);
    echo $categoryid;
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout | Stolborg</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' fill='%23191919'/%3E%3Cpath d='M10 5v22M10 17h12v10' fill='none' stroke='%23fff' stroke-width='3.5'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;500;600&display=swap" rel="stylesheet">
  <style>
    :root { --ink: #191919; --soft: #6c6c69; --rule: #dcdcd8; --stone: #f1f1ee; --moss: #3f5a45; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--ink); color: #fff; text-align: center; font: 400 15px/38px Jost, "Century Gothic", "Segoe UI", sans-serif; }
    .shop { background: #fff; color: var(--ink); text-align: left; font-size: 17px; line-height: 1.5; }
    a { color: inherit; text-decoration: none; }
    h1, h2, h3 { margin: 0; font-weight: 500; line-height: 1.12; letter-spacing: -.01em; }
    img { display: block; object-fit: cover; background: var(--stone); }

    .bar { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; height: 88px; padding: 0 44px; border-bottom: 1px solid var(--rule); }
    .bar nav { display: flex; gap: 30px; }
    .bar nav a, .bag { padding: 6px 0; border-bottom: 1.5px solid transparent; }
    .bar nav a:hover, .bag:hover { border-color: var(--ink); }
    .brand { display: flex; align-items: center; gap: 13px; font-size: 29px; font-weight: 500; letter-spacing: -.02em; }
    .brand svg { width: 21px; }
    .bag { justify-self: end; }

    .pay { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .form { padding: 44px 72px 90px 44px; justify-self: end; width: 100%; max-width: 690px; }
    .steps { display: flex; gap: 10px; list-style: none; margin: 0 0 30px; padding: 0; color: var(--soft); }
    .steps li:not(:last-child)::after { content: "/"; margin-left: 10px; color: #b3b3ae; }
    .steps [aria-current] { color: var(--ink); font-weight: 600; }
    .form h1 { font-size: 42px; margin-bottom: 26px; }
    .form h2 { font-size: 23px; margin: 34px 0 14px; }
    .grid { display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 12px; }
    .grid > div { grid-column: span 6; }
    .grid > .half { grid-column: span 3; }
    .grid > .third { grid-column: span 2; }
    .box { position: relative; border: 1px solid #a7a7a2; padding: 8px 15px 7px; background: #fff; }
    .box:hover { border-color: var(--ink); }
    .box:focus-within { border-color: var(--ink); box-shadow: 0 0 0 1px var(--ink); }
    .box label { display: block; font-size: 14px; line-height: 1.3; color: var(--soft); }
    .field { display: block; width: 100%; border: 0; padding: 1px 0; font: 400 18px/1.4 Jost, "Century Gothic", "Segoe UI", sans-serif; color: var(--ink); background: none; }
    .field::placeholder { color: #b4b4af; }
    .field:focus { outline: 0; }
    .ways { display: grid; gap: 0; border: 1px solid #a7a7a2; }
    .ways label { display: grid; grid-template-columns: 20px 1fr auto; gap: 14px; align-items: center; padding: 14px 16px; cursor: pointer; }
    .ways label + label { border-top: 1px solid var(--rule); }
    .ways label:has(:checked) { background: var(--stone); }
    .ways input { width: 18px; height: 18px; margin: 0; accent-color: var(--ink); }
    .ways small { display: block; font-size: 15px; color: var(--soft); }
    .foot { display: flex; align-items: center; justify-content: space-between; margin-top: 30px; }
    .foot a { text-decoration: underline; text-underline-offset: 5px; }
    .next { height: 60px; padding: 0 38px; border: 0; background: var(--ink); color: #fff; font: 500 18px Jost, "Century Gothic", "Segoe UI", sans-serif; cursor: pointer; }
    .next:hover { background: var(--moss); }
    :focus-visible { outline: 2px solid var(--moss); outline-offset: 3px; }
    .saved { display: none; margin: 14px 0 0; padding: 12px 15px; background: #e6ede7; color: #24402b; }
    form:has(#fname:not([value=""])) .saved, form:has(#lname:not([value=""])) .saved { display: block; }

    .sum { background: var(--stone); padding: 44px 44px 60px 72px; }
    .sum > div { max-width: 480px; }
    .item { display: grid; grid-template-columns: 148px minmax(0, 1fr) auto; gap: 22px; padding-bottom: 22px; margin-bottom: 22px; border-bottom: 1px solid #d4d4cf; }
    .item img { width: 148px; height: 168px; }
    .item h3 { font-size: 21px; }
    .item p { margin: 5px 0 0; color: var(--soft); }
    .item b { font-weight: 500; }
    .tot { display: grid; grid-template-columns: 1fr auto; gap: 9px; margin: 0; }
    .tot dd { margin: 0; text-align: right; }
    .tot .all { font-size: 30px; font-weight: 500; padding-top: 12px; }
    .note { margin: 28px 0 0; color: var(--soft); max-width: 30em; }

    .room { padding: 76px 44px 84px; }
    .room .head { display: flex; justify-content: space-between; align-items: end; margin-bottom: 26px; }
    .room h2 { font-size: 34px; }
    .pages { display: flex; gap: 4px; }
    .pages a { min-width: 40px; height: 40px; text-align: center; line-height: 40px; }
    .pages a:hover, .pages [aria-current] { background: var(--ink); color: #fff; }
    .goods { display: grid; grid-template-columns: 1.55fr 1fr 1fr; gap: 20px; }
    .goods img { width: 100%; height: 420px; }
    .goods h3 { font-size: 20px; margin-top: 14px; }
    .goods p { margin: 3px 0 0; color: var(--soft); }
    .goods a:hover h3 { text-decoration: underline; text-underline-offset: 5px; text-decoration-thickness: 1px; }

    footer { display: flex; flex-wrap: wrap; gap: 8px 30px; padding: 26px 44px; border-top: 1px solid var(--rule); }
    footer span { margin-right: auto; color: var(--soft); }

    @media (max-width: 1000px) {
      .bar { padding: 0 24px; }
      .bar nav { gap: 18px; }
      .form { padding: 34px 28px 50px 24px; }
      .sum { padding: 34px 24px 44px 28px; }
      .item { grid-template-columns: 96px minmax(0, 1fr); gap: 16px; }
      .item img { width: 96px; height: 112px; }
      .item b { grid-column: 2; }
      .room { padding: 50px 24px; }
      .goods img { height: 300px; }
    }
    @media (max-width: 760px) {
      .bar { grid-template-columns: 1fr auto; height: 68px; padding: 0 16px; }
      .bar nav { display: none; }
      .brand { font-size: 25px; }
      .pay { grid-template-columns: minmax(0, 1fr); }
      .form { padding: 26px 16px 40px; }
      .form h1 { font-size: 34px; margin-bottom: 18px; }
      .steps { margin-bottom: 18px; font-size: 15px; gap: 7px; }
      .steps li:not(:last-child)::after { margin-left: 7px; }
      .foot { flex-direction: column-reverse; align-items: stretch; gap: 16px; text-align: center; }
      .sum { padding: 30px 16px 40px; }
      .item { grid-template-columns: 96px minmax(0, 1fr) auto; }
      .item b { grid-column: auto; }
      .room { padding: 44px 16px; }
      .room .head { display: block; }
      .room h2 { font-size: 28px; margin-bottom: 10px; }
      .goods { grid-template-columns: 1fr 1fr; gap: 14px; }
      .goods a:first-child { grid-column: 1 / -1; }
      .goods img { height: 220px; }
      footer { padding: 24px 16px; }
    }
  </style>
</head>

<body>
  <div class="shop">
    <header class="bar">
      <nav aria-label="Shop by category">
        <a href="/?cat=seating">Seating</a>
        <a href="/?cat=tables">Tables</a>
        <a href="/?cat=lighting">Lighting</a>
        <a href="/?cat=storage">Storage</a>
      </nav>
      <a class="brand" href="/">
        <svg viewBox="0 0 21 30" aria-hidden="true"><path d="M2 0v30M2 17h17v13" fill="none" stroke="currentColor" stroke-width="4" /></svg>
        Stolborg
      </a>
      <a class="bag" href="#order">Bag (2)</a>
    </header>

    <main class="pay">
      <section class="form">
        <ol class="steps">
          <li><a href="#order">Bag</a></li>
          <li aria-current="step">Address</li>
          <li>Delivery</li>
          <li>Payment</li>
        </ol>
        <h1>Where should we bring it?</h1>
        <form action="" method="get">
          <div class="grid">
            <div class="box half">
              <label for="fname">First name</label>
              <input class="field" type="text" id="fname" placeholder="Elin" name="fname" value="<?php echo $fname; ?>">
            </div>
            <div class="box half">
              <label for="lname">Last name</label>
              <input class="field" type="text" id="lname" placeholder="Sørby" name="lname" value="<?php echo $lname; ?>">
            </div>
            <div class="box">
              <label for="street">Street and number</label>
              <input class="field" type="text" id="street" placeholder="18 Harbour Row">
            </div>
            <div class="box third">
              <label for="zip">Postcode</label>
              <input class="field" type="text" id="zip" placeholder="4021">
            </div>
            <div class="box" style="grid-column:span 4">
              <label for="town">Town</label>
              <input class="field" type="text" id="town" placeholder="Marlow Bay">
            </div>
          </div>
          <p class="saved" role="status">Address saved. Pick a delivery day below.</p>

          <h2>Pick a day</h2>
          <div class="ways">
            <label><input type="radio" form="day" name="day" checked><span>Tuesday 29 December<small>Between 8 am and noon</small></span>$39</label>
            <label><input type="radio" form="day" name="day"><span>Saturday 2 January<small>Between noon and 5 pm</small></span>$39</label>
            <label><input type="radio" form="day" name="day"><span>Collect from our workshop<small>Ready from Monday 28 December</small></span>Free</label>
          </div>
          <div class="foot">
            <a href="#order">Back to bag</a>
            <button class="next" type="submit">Continue to delivery</button>
          </div>
        </form>
        <form id="day"></form>
      </section>

      <aside class="sum" id="order">
        <div>
          <article class="item">
            <img src="https://images.unsplash.com/photo-1586023492125-27b2c045efd7?auto=format&fit=crop&w=420&h=480&q=75" alt="Yellow armchair in a bright room">
            <div><h3>Lotte armchair</h3><p>Mustard wool, oak legs</p><p>Made to order</p></div>
            <b>$420</b>
          </article>
          <article class="item">
            <img src="https://images.unsplash.com/photo-1513506003901-1e6a229e2d15?auto=format&fit=crop&w=420&h=480&q=75" alt="White pendant lamp against a teal wall">
            <div><h3>Vidar pendant lamp</h3><p>Chalk white, 1.5 m cable</p><p>In stock</p></div>
            <b>$129</b>
          </article>
          <dl class="tot">
            <dt>Two pieces</dt><dd>$549</dd>
            <dt>Delivery, carried to the room</dt><dd>$39</dd>
            <dt class="all">Total</dt><dd class="all">$588</dd>
          </dl>
          <p class="note">Live with it for 60 days. If it doesn't suit the room, we'll come and take it back.</p>
        </div>
      </aside>
    </main>

    <section class="room">
      <div class="head">
        <h2>Goes well with the Lotte</h2>
        <nav class="pages" aria-label="More pieces">
          <a href="/?page=1" aria-current="page">1</a><a href="/?page=2">2</a><a href="/?page=3">3</a><a href="/?page=4">4</a>
        </nav>
      </div>
      <div class="goods">
        <a href="/?id=2041"><img src="https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=1100&q=75" alt="Green velvet sofa"><h3>Tove three-seat sofa</h3><p>$1,240</p></a>
        <a href="/?id=1187"><img src="https://images.unsplash.com/photo-1503602642458-232111445657?auto=format&fit=crop&w=700&q=75" alt="White wooden stool"><h3>Nils step stool</h3><p>$74</p></a>
        <a href="/?id=1420"><img src="https://images.unsplash.com/photo-1507473885765-e6ed057f782c?auto=format&fit=crop&w=700&q=75" alt="Grey metal desk lamp"><h3>Birk reading lamp</h3><p>$96</p></a>
      </div>
    </section>

    <footer>
      <span>© 2026 Stolborg Furniture</span>
      <a href="/?page_id=12">Delivery and returns</a>
      <a href="/?page_id=15">Care guides</a>
      <a href="/?page_id=18">Privacy</a>
    </footer>
  </div>
</body>

</html>
