<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = str_replace(array('alert','confirm'), '', $_GET['lname']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit profile | Ridgewalk</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='16' fill='%23ff5b2e'/%3E%3Cpath d='M5 23l7-11 5 7 3-4 7 8' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --flame: #ff5b2e; --slate: #202a36; --soft: #647182; --rule: #dfe4ea; --bg: #e9edf1; --sky: #0b6ea8; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--bg); color: var(--slate); font: 400 15px/1.55 "Be Vietnam Pro", "Segoe UI", sans-serif; }
    a { color: inherit; text-decoration: none; }
    img { display: block; object-fit: cover; }
    .wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }

    .top { position: sticky; top: 0; z-index: 10; background: #fff; border-bottom: 1px solid var(--rule); }
    .bar { display: flex; align-items: center; gap: 14px; height: 60px; }
    .brand { display: flex; align-items: center; gap: 9px; font-weight: 700; font-size: 20px; letter-spacing: -.02em; }
    .brand svg { width: 36px; height: 36px; }
    .seek { flex: 1; max-width: 330px; display: flex; align-items: center; gap: 9px; height: 40px; border-radius: 20px; background: var(--bg); padding: 0 16px; color: var(--soft); }
    .seek svg { width: 17px; stroke: currentColor; fill: none; stroke-width: 2; stroke-linecap: round; }
    .icons { display: flex; margin-left: auto; gap: 6px; }
    .icons a { position: relative; display: grid; place-items: center; width: 44px; height: 44px; border-radius: 12px; }
    .icons a:hover { background: var(--bg); }
    .icons svg { width: 24px; height: 24px; fill: none; stroke: var(--slate); stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
    .icons i { position: absolute; top: 5px; right: 4px; min-width: 18px; height: 18px; border-radius: 9px; background: var(--flame); color: #fff; font: 600 11px/18px "Be Vietnam Pro", sans-serif; text-align: center; padding: 0 4px; }
    .me { width: 38px; height: 38px; border-radius: 50%; margin-left: 4px; }

    .cover { position: relative; height: 300px; background: url("https://images.unsplash.com/photo-1454496522488-7a8e488e8606?auto=format&fit=crop&w=1800&h=700&crop=bottom&q=75") center 62% / cover #8fa5b8; overflow: hidden; }
    .cover svg { position: absolute; left: 0; bottom: 0; width: 100%; height: 190px; }
    .cover .area { fill: rgba(17, 27, 40, .62); }
    .cover .line { fill: none; stroke: var(--flame); stroke-width: 3; vector-effect: non-scaling-stroke; }
    .peaks { position: absolute; left: 0; right: 0; bottom: 0; height: 190px; font-size: 13px; }
    .peaks span { position: absolute; transform: translateX(-50%); white-space: nowrap; }
    .peaks b { display: block; font-weight: 600; background: #fff; border-radius: 7px; padding: 2px 9px; }
    .peaks span::after { content: ""; display: block; width: 11px; height: 11px; border: 3px solid var(--flame); background: #fff; border-radius: 50%; margin: 6px auto 0; }
    .hike { position: absolute; right: 20px; top: 18px; background: rgba(17, 27, 40, .72); color: #fff; border-radius: 10px; padding: 8px 14px; font-size: 13px; }

    .who { background: #fff; border-bottom: 1px solid var(--rule); }
    .who .wrap { display: grid; grid-template-columns: 168px minmax(0, 1fr) auto; column-gap: 26px; align-items: end; }
    .avatar { grid-row: span 2; position: relative; margin-top: -76px; align-self: start; }
    .avatar img { width: 168px; height: 168px; border-radius: 50%; border: 6px solid #fff; }
    .avatar button { position: absolute; right: 8px; bottom: 10px; width: 40px; height: 40px; border-radius: 50%; border: 3px solid #fff; background: var(--slate); display: grid; place-items: center; cursor: pointer; }
    .avatar svg { width: 18px; fill: none; stroke: #fff; stroke-width: 2; stroke-linejoin: round; }
    .who h1 { font-size: 31px; line-height: 1.15; letter-spacing: -.025em; margin: 20px 0 4px; }
    .who p { margin: 0; color: var(--soft); }
    .stats { display: flex; gap: 30px; margin: 0; }
    .stats div { text-align: center; }
    .stats dt { font-size: 13px; color: var(--soft); }
    .stats dd { margin: 0; font-size: 22px; font-weight: 700; letter-spacing: -.02em; line-height: 1.2; }
    .stats div { display: flex; flex-direction: column-reverse; }
    .tabs { grid-column: 2 / -1; display: flex; gap: 6px; margin-top: 18px; }
    .tabs a { white-space: nowrap; padding: 12px 14px; font-weight: 600; color: var(--soft); border-bottom: 3px solid transparent; }
    .tabs a:hover { color: var(--slate); }
    .tabs a[aria-current] { color: var(--slate); border-color: var(--flame); }

    .page { display: grid; grid-template-columns: minmax(0, 1fr) 320px; gap: 20px; padding-top: 20px; padding-bottom: 60px; align-items: start; }
    .panel { background: #fff; border-radius: 14px; padding: 24px 26px; }
    .panel + .panel { margin-top: 20px; }
    h2 { font-size: 19px; letter-spacing: -.015em; margin: 0 0 4px; line-height: 1.3; }
    .sub { margin: 0 0 20px; color: var(--soft); }
    .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    .wide { grid-column: 1 / -1; }
    label { display: block; font-weight: 600; margin-bottom: 6px; }
    .field { width: 100%; height: 46px; border: 1.5px solid #c3ccd6; border-radius: 10px; padding: 0 14px; background: #fff; color: var(--slate); font: 400 16px "Be Vietnam Pro", "Segoe UI", sans-serif; }
    textarea.field { height: 88px; padding: 11px 14px; resize: vertical; line-height: 1.5; }
    .field::placeholder { color: #8b97a5; }
    .field:focus { outline: 3px solid #ffc4b2; border-color: var(--flame); }
    .hint { margin: 6px 0 0; font-size: 13px; color: var(--soft); }
    .end { display: flex; align-items: center; gap: 12px; margin-top: 22px; }
    .save { height: 46px; padding: 0 26px; border: 0; border-radius: 23px; background: var(--flame); color: #fff; font: 600 15px "Be Vietnam Pro", "Segoe UI", sans-serif; cursor: pointer; }
    .save:hover { background: #e2481d; }
    .cancel { padding: 11px 18px; font-weight: 600; color: var(--soft); }
    .cancel:hover { color: var(--slate); }
    :focus-visible { outline: 3px solid var(--sky); outline-offset: 2px; }
    .saved { display: none; align-items: center; gap: 9px; margin-left: auto; font-weight: 600; color: #147a4a; }
    .saved svg { width: 20px; fill: none; stroke: currentColor; stroke-width: 2.4; stroke-linecap: round; stroke-linejoin: round; }
    form:has(#fname:not([value=""])) .saved, form:has(#lname:not([value=""])) .saved { display: flex; }

    .post { padding: 0; overflow: hidden; }
    .by { display: flex; align-items: center; gap: 12px; padding: 18px 22px 12px; }
    .by img { width: 44px; height: 44px; border-radius: 50%; }
    .by b { display: block; line-height: 1.3; }
    .by span { font-size: 13px; color: var(--soft); }
    .post p { margin: 0; padding: 0 22px 16px; font-size: 16px; }
    .shots { display: grid; grid-template-columns: 2fr 1fr; gap: 3px; height: 330px; }
    .shots img { width: 100%; height: 100%; min-height: 0; }
    .shots img:first-child { grid-row: span 2; }
    .react { display: flex; gap: 22px; padding: 14px 22px; font-weight: 600; color: var(--soft); }
    .react b { color: var(--flame); }

    aside .panel { padding: 20px 20px 22px; }
    aside h2 { margin-bottom: 14px; font-size: 17px; }
    .pack { list-style: none; margin: 0; padding: 0; }
    .pack li { display: grid; grid-template-columns: 46px minmax(0, 1fr) auto; gap: 12px; align-items: center; padding: 8px 0; }
    .pack img { width: 46px; height: 46px; border-radius: 50%; }
    .pack b { display: block; line-height: 1.3; }
    .pack span { font-size: 13px; color: var(--soft); }
    .pack a { border: 1.5px solid var(--slate); border-radius: 18px; padding: 5px 13px; font-weight: 600; font-size: 13px; }
    .pack a:hover { background: var(--slate); color: #fff; }
    .next { background: var(--slate); color: #fff; }
    .next p { margin: 0 0 14px; color: #c0cad5; }
    .days { display: grid; grid-template-columns: repeat(7, 1fr); gap: 5px; text-align: center; font-size: 13px; }
    .days span { padding: 7px 0 8px; border-radius: 8px; background: #2f3c4b; line-height: 1.35; }
    .days b { display: block; font-size: 16px; }
    .days .on { background: var(--flame); }

    @media (max-width: 960px) {
      .page { grid-template-columns: minmax(0, 1fr); }
      .who .wrap { grid-template-columns: 130px minmax(0, 1fr); }
      .avatar { margin-top: -56px; grid-row: span 1; }
      .avatar img { width: 130px; height: 130px; }
      .stats { grid-column: 1 / -1; margin-top: 16px; justify-content: flex-start; }
      .tabs { grid-column: 1 / -1; overflow-x: auto; scrollbar-width: none; margin-top: 10px; }
    }
    @media (max-width: 620px) {
      .wrap { padding: 0 14px; }
      .seek, .icons a:nth-child(2) { display: none; }
      .icons { gap: 0; }
      .bar { gap: 8px; }
      .cover { height: 230px; }
      .cover svg, .peaks { height: 130px; }
      .peaks span:nth-child(odd) { display: none; }
      .hike { right: 12px; top: 12px; }
      .who .wrap { display: block; }
      .avatar { width: 112px; margin-top: -60px; }
      .avatar img { width: 112px; height: 112px; }
      .avatar button { right: 0; bottom: 2px; }
      .who h1 { margin-top: 10px; font-size: 27px; }
      .stats { justify-content: space-between; gap: 8px; }
      .tabs { gap: 0; }
      .tabs a[aria-current] { order: -1; }
      .tabs a { padding: 11px 11px; }
      .panel:not(.post) { padding: 20px 16px; }
      .grid { grid-template-columns: minmax(0, 1fr); gap: 14px; }
      .end { flex-wrap: wrap; }
      .shots { height: 240px; }
    }
  </style>
</head>

<body>
  <header class="top">
    <div class="wrap bar">
      <a class="brand" href="/">
        <svg viewBox="0 0 32 32" aria-hidden="true"><circle cx="16" cy="16" r="16" fill="#ff5b2e" /><path d="M5 22l7-11 5 7 3-4 7 8" fill="none" stroke="#fff" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" /></svg>
        Ridgewalk
      </a>
      <a class="seek" href="#pack"><svg viewBox="0 0 18 18" aria-hidden="true"><circle cx="8" cy="8" r="5.5" /><path d="M12.5 12.5L16 16" /></svg>Find trails and people</a>
      <nav class="icons" aria-label="Main">
        <a href="#feed" aria-label="Feed"><svg viewBox="0 0 24 24"><path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z" /></svg></a>
        <a href="#pack" aria-label="People"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5" /><path d="M2.5 20c0-4 3-6 6.5-6s6.5 2 6.5 6M16 5a3.5 3.5 0 0 1 0 6.5M18 14.5c2 .8 3.5 2.5 3.5 5.5" /></svg></a>
        <a href="#feed" aria-label="Messages, 2 unread"><svg viewBox="0 0 24 24"><path d="M4 4h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1h-8l-5 4v-4H4a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1z" /></svg><i>2</i></a>
        <a href="#next" aria-label="Planned hikes"><svg viewBox="0 0 24 24"><path d="M4 6h16v14H4zM4 10h16M8 3v4M16 3v4" /></svg></a>
      </nav>
      <img class="me" src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=100&h=100&q=75" alt="Your account">
    </div>
  </header>

  <div class="cover">
    <svg viewBox="0 0 1200 190" preserveAspectRatio="none" aria-hidden="true">
      <path class="area" d="M0 168C60 160 90 136 150 128S240 92 290 84s70 34 120 26 74-62 130-72 82 44 130 50 88-22 130-50 60-20 100 8 70 48 110 46 60-18 190-6v104H0z" />
      <path class="line" d="M0 168C60 160 90 136 150 128S240 92 290 84s70 34 120 26 74-62 130-72 82 44 130 50 88-22 130-50 60-20 100 8 70 48 110 46 60-18 190-6" />
    </svg>
    <div class="peaks">
      <span style="left:25.3%;bottom:calc(56.3% - 5px)"><b>Kestrel Gap 1,412 m</b></span>
      <span style="left:46.3%;bottom:calc(80.6% - 5px)"><b>Old Man's Tooth 2,068 m</b></span>
      <span style="left:69.5%;bottom:calc(88.4% - 5px)"><b>Mirrow Summit 2,140 m</b></span>
    </div>
    <a class="hike" href="#feed">Last hike: Three Teeth Traverse, 23.4 km</a>
  </div>

  <div class="who">
    <div class="wrap">
      <div class="avatar">
        <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=340&h=340&q=80" alt="Ines Halvorsen">
        <button type="button" aria-label="Change photo"><svg viewBox="0 0 20 20"><path d="M2 6h4l1.5-2h5L14 6h4v10H2z" /><circle cx="10" cy="11" r="3" /></svg></button>
      </div>
      <div>
        <h1>Ines Halvorsen</h1>
        <p>Weekend ridge walker in Lower Mirrow. Joined 2021.</p>
      </div>
      <dl class="stats">
        <div><dt>km this year</dt><dd>612</dd></div>
        <div><dt>summits</dt><dd>41</dd></div>
        <div><dt>followers</dt><dd>1,208</dd></div>
      </dl>
      <nav class="tabs" aria-label="Profile">
        <a href="#feed">Hikes</a>
        <a href="#feed">Photos</a>
        <a href="#pack">Followers</a>
        <a href="#next">Gear</a>
        <a href="#edit" aria-current="page">Edit profile</a>
      </nav>
    </div>
  </div>

  <main class="wrap page">
    <div>
      <section class="panel" id="edit">
        <h2>Your details</h2>
        <p class="sub">This is how other walkers see you on hikes, comments and leaderboards.</p>
        <form action="" method="get">
          <div class="grid">
            <div>
              <label for="fname">First name</label>
              <input class="field" type="text" id="fname" placeholder="Ines" name="fname" value="<?php echo $fname; ?>">
            </div>
            <div>
              <label for="lname">Last name</label>
              <input class="field" type="text" id="lname" placeholder="Halvorsen" name="lname" value="<?php echo $lname; ?>">
            </div>
            <div class="wide">
              <label for="bio">Bio</label>
              <textarea class="field" id="bio" placeholder="Weekend ridge walker in Lower Mirrow."></textarea>
              <p class="hint">Up to 160 characters.</p>
            </div>
          </div>
          <div class="end">
            <button class="save" type="submit">Save changes</button>
            <a class="cancel" href="/">Cancel</a>
            <span class="saved" role="status"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10.5l4 4 8-9" /></svg>Profile updated</span>
          </div>
        </form>
      </section>

      <article class="panel post" id="feed">
        <div class="by">
          <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?auto=format&fit=crop&w=100&h=100&q=75" alt="">
          <div><b>Ines Halvorsen</b><span>Sunday, Mirrow Summit</span></div>
        </div>
        <p>Started in fog, finished in sunglasses. The last scramble is easier than it looks if you keep left of the cairn.</p>
        <div class="shots">
          <img src="https://images.unsplash.com/photo-1551632811-561732d1e306?auto=format&fit=crop&w=900&q=75" alt="Hiker with a red pack on a mountain trail">
          <img src="https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?auto=format&fit=crop&w=500&q=75" alt="Green hills under morning cloud">
          <img src="https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=500&q=75" alt="View out of a tent">
        </div>
        <div class="react"><span><b>86</b> cheers</span><span>14 comments</span><span>Save route</span></div>
      </article>
    </div>

    <aside>
      <section class="panel next" id="next">
        <h2>Next group hike</h2>
        <p>Larch Loop with six others, meeting at the old quarry gate at 8:30.</p>
        <div class="days"><span>Mon<b>21</b></span><span>Tue<b>22</b></span><span>Wed<b>23</b></span><span>Thu<b>24</b></span><span>Fri<b>25</b></span><span>Sat<b>26</b></span><span class="on">Sun<b>27</b></span></div>
      </section>
      <section class="panel" id="pack">
        <h2>Walkers near you</h2>
        <ul class="pack">
          <li><img src="https://images.unsplash.com/photo-1463453091185-61582044d556?auto=format&fit=crop&w=100&h=100&q=75" alt=""><div><b>Kofi Brandt</b><span>8 shared trails</span></div><a href="#pack">Follow</a></li>
          <li><img src="https://images.unsplash.com/photo-1489424731084-a5d8b219a5bb?auto=format&fit=crop&w=100&h=100&q=75" alt=""><div><b>Maeve Tully</b><span>5 shared trails</span></div><a href="#pack">Follow</a></li>
          <li><img src="https://images.unsplash.com/photo-1527980965255-d3b416303d12?auto=format&fit=crop&w=100&h=100&q=75" alt=""><div><b>Arjun Seth</b><span>3 shared trails</span></div><a href="#pack">Follow</a></li>
          <li><img src="https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=100&h=100&q=75" alt=""><div><b>Petra Lund</b><span>Walks on Sundays too</span></div><a href="#pack">Follow</a></li>
        </ul>
      </section>
    </aside>
  </main>
</body>

</html>
