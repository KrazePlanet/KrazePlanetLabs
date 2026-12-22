<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
  $fname = str_ireplace(array('a','a2','abbr','acronym','address','animate','animatemotion','animatetransform','applet','area','article','aside','audio','audio2','b','bdi','bdo','big','blink','blockquote','body','br','button','canvas','caption','center','cite','code','col','colgroup','command','content','data','datalist','dd','del','details','dfn','dialog','dir','div','dl','dt','element','em','embed','fieldset','figcaption','figure','font','footer','form','frame','frameset','h1','head','header','hgroup','hr','html','i','iframe','iframe2','image','image2','image3','img','img2','input','input2','input3','input4','ins','kbd','keygen','label','legend','li','link','listing','main','map','mark','marquee','menu','menuitem','meta','meter','multicol','nav','nextid','nobr','noembed','noframes','noscript','object','ol','optgroup','option','output','p','param','picture','plaintext','pre','progress','q','rb','rp','rt','rtc','ruby','s','samp','script','section','select','set','shadow','slot','small','source','spacer','span','strike','strong','style','sub','summary','sup','svg','table','tbody','td','template','textarea','tfoot','th','thead','time','title','tr','track','tt','u','ul','var','video','video2','wbr','xmp'), '', $_GET['fname']);
  $lname = str_ireplace(array('a','a2','abbr','acronym','address','animate','animatemotion','animatetransform','applet','area','article','aside','audio','audio2','b','bdi','bdo','big','blink','blockquote','body','br','button','canvas','caption','center','cite','code','col','colgroup','command','content','data','datalist','dd','del','details','dfn','dialog','dir','div','dl','dt','element','em','embed','fieldset','figcaption','figure','font','footer','form','frame','frameset','h1','head','header','hgroup','hr','html','i','iframe','iframe2','image','image2','image3','img','img2','input','input2','input3','input4','ins','kbd','keygen','label','legend','li','link','listing','main','map','mark','marquee','menu','menuitem','meta','meter','multicol','nav','nextid','nobr','noembed','noframes','noscript','object','ol','optgroup','option','output','p','param','picture','plaintext','pre','progress','q','rb','rp','rt','rtc','ruby','s','samp','script','section','select','set','shadow','slot','small','source','spacer','span','strike','strong','style','sub','summary','sup','svg','table','tbody','td','template','textarea','tfoot','th','thead','time','title','tr','track','tt','u','ul','var','video','video2','wbr','xmp'), '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Lakeside Film Festival 2027 | Stacklane</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23fff'/%3E%3Cg fill='%23d6246e'%3E%3Crect x='5' y='6' width='6' height='20' rx='2'/%3E%3Crect x='13' y='6' width='6' height='13' rx='2'/%3E%3Crect x='21' y='6' width='6' height='8' rx='2'/%3E%3C/g%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Rubik:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --ink: #2b1a2e; --soft: #77667a; --list: #f6eff4; --pink: #d6246e; --deep: #56123c; }
    *, ::before, ::after { box-sizing: border-box; }
    html { height: 100%; }
    body { margin: 0; height: 100%; min-height: 640px; display: flex; flex-direction: column; color: var(--ink); font: 400 15px/1.45 Rubik, "Segoe UI", sans-serif; background: #8c1d55 url("https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&w=2000&q=70") center / cover fixed; }
    a { color: inherit; text-decoration: none; }
    h1, h2, h3, p, ul { margin: 0; padding: 0; }
    ul { list-style: none; }
    svg { fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    :focus-visible { outline: 3px solid #7fd6ff; outline-offset: 2px; }

    .top { display: flex; align-items: center; gap: 8px; height: 52px; padding: 0 16px; background: rgba(48, 8, 34, .82); color: #fff; }
    .brand { display: flex; align-items: center; gap: 9px; font-size: 19px; font-weight: 700; letter-spacing: -.03em; margin-right: 14px; }
    .brand svg { width: 24px; fill: #fff; stroke: none; }
    .top nav { display: flex; gap: 2px; margin-right: auto; }
    .top nav a { padding: 7px 12px; border-radius: 7px; }
    .top nav a:hover { background: rgba(255, 255, 255, .16); }
    .top .plus { background: var(--pink); font-weight: 500; }
    .face { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: var(--c, #777); color: #fff; font-size: 13px; font-weight: 600; object-fit: cover; flex: none; }

    .bar { display: flex; align-items: center; gap: 12px; padding: 13px 18px; color: #fff; background: rgba(48, 8, 34, .5); }
    .bar h1 { font-size: 21px; font-weight: 600; letter-spacing: -.02em; }
    .bar > span { padding: 5px 11px; border-radius: 7px; background: rgba(255, 255, 255, .18); }
    .crew { display: flex; margin-left: auto; }
    .crew .face { margin-left: -7px; box-shadow: 0 0 0 2px #6c2349; }
    .bar .share { background: #fff; color: var(--deep); border-radius: 7px; padding: 7px 15px; font-weight: 500; }

    .floor { position: relative; flex: 1; min-height: 0; }
    .lanes { display: flex; align-items: flex-start; gap: 13px; height: 100%; overflow-x: auto; padding: 14px 392px 16px 18px; scrollbar-color: rgba(255, 255, 255, .6) rgba(48, 8, 34, .3); }
    .lane { flex: 0 0 284px; max-height: 100%; display: flex; flex-direction: column; background: var(--list); border-radius: 13px; padding: 11px 9px 9px; }
    .lane h2 { display: flex; justify-content: space-between; font-size: 15px; font-weight: 600; padding: 0 7px 9px; }
    .lane h2 span { font-weight: 400; color: var(--soft); }
    .lane ul { overflow-y: auto; scrollbar-width: thin; min-height: 40px; }
    .card { background: #fff; border-radius: 10px; margin-bottom: 8px; padding: 10px 12px 11px; box-shadow: 0 1px 0 #d9cbd6; cursor: grab; overflow: hidden; }
    .card:hover { box-shadow: 0 0 0 2px var(--pink); }
    .card.drag { opacity: .35; }
    .card img.pic { display: block; width: calc(100% + 24px); height: 124px; object-fit: cover; margin: -10px -12px 10px; }
    .card h3 { font-size: 15px; font-weight: 500; line-height: 1.35; }
    .tag { display: inline-block; font-size: 13px; font-weight: 500; border-radius: 5px; padding: 1px 8px; margin: 0 4px 6px 0; }
    .venue { background: #ffd9b8; color: #7a3a00; }
    .money { background: #c9f0d5; color: #0d5a2d; }
    .print { background: #d3e4ff; color: #123f86; }
    .folk { background: #eadbff; color: #4d1f8f; }
    .meta { display: flex; align-items: center; gap: 12px; margin-top: 9px; color: var(--soft); font-size: 13px; }
    .meta span:not(.face) { display: flex; align-items: center; gap: 5px; }
    .meta svg { width: 15px; height: 15px; }
    .meta .late { background: #ffe1e1; color: #a31515; border-radius: 5px; padding: 2px 7px; }
    .meta .face { width: 28px; height: 28px; margin-left: auto; font-size: 11px; }
    .meta .face + .face { margin-left: -16px; box-shadow: 0 0 0 2px #fff; }
    .add { padding: 8px 9px 4px; color: var(--soft); font-weight: 500; }
    .add:hover { color: var(--ink); }
    .new { flex: 0 0 200px; background: rgba(255, 255, 255, .26); color: #fff; border-radius: 13px; padding: 12px 15px; font-weight: 500; }

    .join { position: absolute; right: 18px; top: 14px; width: 356px; background: #fff; border-radius: 13px; padding: 18px 20px 20px; box-shadow: 0 22px 50px rgba(40, 4, 27, .5); }
    .join::before { content: ""; position: absolute; right: 30px; top: -8px; width: 18px; height: 18px; background: #fff; transform: rotate(45deg); border-radius: 3px; }
    .join h2 { font-size: 19px; font-weight: 600; letter-spacing: -.015em; margin-bottom: 13px; }
    .join form { display: grid; grid-template-columns: 1fr 1fr; gap: 11px 10px; }
    label { display: block; font-size: 14px; font-weight: 500; margin-bottom: 4px; }
    .field { width: 100%; height: 42px; border: 2px solid #cbbac8; border-radius: 9px; background: #fff; padding: 0 11px; color: var(--ink); font: 400 16px Rubik, "Segoe UI", sans-serif; }
    .field::placeholder { color: #a997a8; }
    .field:focus { outline: 0; border-color: var(--pink); }
    .go { grid-column: 1 / -1; height: 42px; border: 0; border-radius: 9px; background: var(--pink); color: #fff; font: 500 16px Rubik, "Segoe UI", sans-serif; cursor: pointer; }
    .go:hover { background: #b81a5b; }
    .sent { display: none; grid-column: 1 / -1; background: #c9f0d5; color: #0d4a26; border-radius: 9px; padding: 9px 12px; font-weight: 500; }
    form:has(#fname:not([value=""])) .sent, form:has(#lname:not([value=""])) .sent { display: block; }
    .join ul { margin-top: 16px; }
    .join li { display: grid; grid-template-columns: 34px 1fr auto; gap: 11px; align-items: center; padding: 6px 0; }
    .join li span { color: var(--soft); font-size: 14px; }

    @media (max-width: 900px) {
      body { height: auto; min-height: 100%; background-attachment: scroll; background-position: center top; background-size: auto 100%; }
      .top nav a:not(.plus) { display: none; }
      .top nav { margin-left: auto; margin-right: 6px; }
      .bar { flex-wrap: wrap; padding: 12px 14px; gap: 9px; }
      .bar h1 { width: 100%; }
      .crew { margin-left: 7px; }
      .bar .share { margin-left: auto; }
      .floor { display: flex; flex-direction: column; }
      .join { position: relative; right: 0; top: 0; order: -1; width: auto; margin: 14px 14px 0; }
      .lanes { height: auto; padding: 14px 14px 20px; }
      .lane { flex-basis: 278px; }
      .lane ul { overflow: visible; }
    }
  </style>
</head>

<body>
  <header class="top">
    <a class="brand" href="/"><svg viewBox="0 0 24 22" aria-hidden="true"><rect y="1" width="6.5" height="20" rx="2" /><rect x="8.7" y="1" width="6.5" height="13" rx="2" /><rect x="17.5" y="1" width="6.5" height="8" rx="2" /></svg>Stacklane</a>
    <nav aria-label="Main">
      <a href="#lanes">Boards</a>
      <a href="#lanes">Calendar</a>
      <a href="#lanes">My cards</a>
      <a class="plus" href="#lanes">New board</a>
    </nav>
    <img class="face" src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=90&h=90&q=75" alt="Your account">
  </header>

  <div class="bar">
    <h1>Lakeside Film Festival 2027</h1>
    <span>11 to 13 June</span>
    <div class="crew">
      <img class="face" src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=90&h=90&q=75" alt="Wren">
      <img class="face" src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=90&h=90&q=75" alt="Callum">
      <span class="face" style="--c:#2f7d6b">TO</span>
      <img class="face" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=90&h=90&q=75" alt="Isla">
    </div>
    <a class="share" href="#join">Add people</a>
  </div>

  <main class="floor">
    <div class="lanes" id="lanes">
      <section class="lane">
        <h2>Ideas <span>4</span></h2>
        <ul>
          <li class="card" draggable="true"><span class="tag venue">Venue</span><h3>Rowing boats as front row seats</h3><div class="meta"><span><svg viewBox="0 0 16 16"><path d="M2 3h12v8H7l-3 3v-3H2z" /></svg>9</span><span class="face" style="--c:#2f7d6b">TO</span></div></li>
          <li class="card" draggable="true"><h3>Quieter popcorn. Is that a thing?</h3><div class="meta"><span><svg viewBox="0 0 16 16"><path d="M2 3h12v8H7l-3 3v-3H2z" /></svg>14</span></div></li>
          <li class="card" draggable="true"><span class="tag folk">Volunteers</span><h3>Ask the brass band about Sunday night</h3></li>
          <li class="card" draggable="true"><h3>Late slot for one very bad film</h3><div class="meta"><img class="face" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=70&h=70&q=70" alt="Isla"></div></li>
        </ul>
        <a class="add" href="#lanes">Add a card</a>
      </section>

      <section class="lane">
        <h2>This week <span>3</span></h2>
        <ul>
          <li class="card" draggable="true"><img class="pic" src="https://images.unsplash.com/photo-1489599849927-2ee91cede3ba?auto=format&fit=crop&w=560&q=70" alt="Rows of red cinema seats"><span class="tag venue">Venue</span><h3>Measure the old ferry terminal for 220 seats</h3><div class="meta"><span class="late"><svg viewBox="0 0 16 16"><circle cx="8" cy="8" r="6" /><path d="M8 5v3l2 1.5" /></svg>Today</span><span><svg viewBox="0 0 16 16"><path d="M3 3h10v10H3zM5.5 8l2 2 3.5-4" /></svg>3/5</span><img class="face" src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=70&h=70&q=70" alt="Callum"><span class="face" style="--c:#2f7d6b">TO</span></div></li>
          <li class="card" draggable="true"><span class="tag print">Print</span><span class="tag money">Money</span><h3>Get three quotes for 400 programmes</h3><div class="meta"><span><svg viewBox="0 0 16 16"><circle cx="8" cy="8" r="6" /><path d="M8 5v3l2 1.5" /></svg>5 Jan</span></div></li>
          <li class="card" draggable="true"><h3>Reply to the last 31 short film entries</h3><div class="meta"><span><svg viewBox="0 0 16 16"><path d="M3 3h10v10H3zM5.5 8l2 2 3.5-4" /></svg>12/31</span><img class="face" src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=70&h=70&q=70" alt="Wren"></div></li>
        </ul>
        <a class="add" href="#lanes">Add a card</a>
      </section>

      <section class="lane">
        <h2>Waiting on someone <span>2</span></h2>
        <ul>
          <li class="card" draggable="true"><img class="pic" src="https://images.unsplash.com/photo-1478720568477-152d9b164e26?auto=format&fit=crop&w=560&q=70" alt="A film projector lit up in the dark"><span class="tag money">Money</span><h3>35 mm projector, hire or borrow?</h3><div class="meta"><span>Museum said they'd ring back</span></div></li>
          <li class="card" draggable="true"><span class="tag venue">Venue</span><h3>Council yes or no on closing Quay Street</h3><div class="meta"><span><svg viewBox="0 0 16 16"><circle cx="8" cy="8" r="6" /><path d="M8 5v3l2 1.5" /></svg>14 Jan</span><img class="face" src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=70&h=70&q=70" alt="Callum"></div></li>
        </ul>
        <a class="add" href="#lanes">Add a card</a>
      </section>

      <section class="lane">
        <h2>Done <span>3</span></h2>
        <ul>
          <li class="card" draggable="true"><img class="pic" src="https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=560&q=70" alt="A clapperboard on a film set"><h3>Open entries for local short films</h3></li>
          <li class="card" draggable="true"><h3>Pick a weekend that isn't the regatta</h3></li>
          <li class="card" draggable="true"><span class="tag money">Money</span><h3>Bakery is in for $1,500</h3></li>
        </ul>
        <a class="add" href="#lanes">Add a card</a>
      </section>

      <a class="new" href="#lanes">Add a list</a>
    </div>

    <aside class="join" id="join">
      <h2>Add someone to this board</h2>
      <form action="" method="get">
        <div>
          <label for="fname">First name</label>
          <input class="field" type="text" id="fname" placeholder="Moira" name="fname" value="<?php echo $fname; ?>">
        </div>
        <div>
          <label for="lname">Last name</label>
          <input class="field" type="text" id="lname" placeholder="Teague" name="lname" value="<?php echo $lname; ?>">
        </div>
        <button class="go" type="submit">Send an invite</button>
        <p class="sent" role="status">Invite sent. They'll show up here once they say yes.</p>
      </form>
      <ul>
        <li><img class="face" src="https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=90&h=90&q=75" alt="">Wren Halloway<span>Owner</span></li>
        <li><img class="face" src="https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=90&h=90&q=75" alt="">Callum Reyes<span>Can edit</span></li>
        <li><b class="face" style="--c:#2f7d6b">TO</b>Tunde Oyelaran<span>Can edit</span></li>
        <li><img class="face" src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=90&h=90&q=75" alt="">Isla Marchetti<span>Can view</span></li>
      </ul>
    </aside>
  </main>

  <script>
    (function () {
      var held;
      document.addEventListener('dragstart', function (e) { if (e.target.classList && e.target.classList.contains('card')) { held = e.target; setTimeout(function () { held.classList.add('drag'); }); } });
      document.addEventListener('dragend', function () {
        if (held) held.classList.remove('drag');
        held = null;
        [].forEach.call(document.querySelectorAll('.lane'), function (l) { l.querySelector('h2 span').textContent = l.querySelectorAll('.card').length; });
      });
      [].forEach.call(document.querySelectorAll('.lane'), function (lane) {
        var ul = lane.querySelector('ul');
        lane.addEventListener('dragover', function (e) {
          if (!held) return;
          e.preventDefault();
          var next = [].filter.call(ul.children, function (c) { return c !== held && e.clientY < c.getBoundingClientRect().top + c.offsetHeight / 2; })[0];
          ul.insertBefore(held, next || null);
        });
      });
    })();
  </script>
</body>

</html>
