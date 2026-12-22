<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}
elseif(isset($_GET["id"])){
    $id = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', "&#x63;onfirm(1)>", "\u0063onfirm(1)>"), '', $_GET['id']);
    echo $id;
}
elseif(isset($_GET["cat"])){
    $cat = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', "&#x63;onfirm(1)>", "\u0063onfirm(1)>"), '', $_GET['cat']);
    echo $cat;
}
elseif(isset($_GET["page"])){
    $page = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', "&#x63;onfirm(1)>", "\u0063onfirm(1)>"), '', $_GET['page']);
    echo $page;
}
elseif(isset($_GET["number"])){
    $number = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', "&#x63;onfirm(1)>", "\u0063onfirm(1)>"), '', $_GET['number']);
    echo $number;
}
elseif(isset($_GET["page_id"])){
    $page_id = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', "&#x63;onfirm(1)>", "\u0063onfirm(1)>"), '', $_GET['page_id']);
    echo $page_id;
}
elseif(isset($_GET["categoryid"])){
    $categoryid = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', "&#x63;onfirm(1)>", "\u0063onfirm(1)>"), '', $_GET['categoryid']);
    echo $categoryid;
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Inbox (3) | Pidge Mail</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23374357'/%3E%3Cpath d='M6 22c4 3 13 3 16-4 1-3 1-6 4-7-2-3-7-3-9 1-2 5-6 7-11 10z' fill='%23fff'/%3E%3C/svg%3E">
  <style>
    :root { --slate: #374357; --deep: #2a3444; --ink: #1d2430; --soft: #68748a; --rule: #dfe3ea; --neck: #0c8f72; --sel: #e3f4ef; }
    * { box-sizing: border-box; }
    html { height: 100%; }
    body { margin: 0; min-height: 100%; background: var(--deep); color: #fff; font: 14px/32px "Segoe UI", Roboto, Helvetica, Arial, sans-serif; padding-left: 0; text-indent: 16px; }
    .app { display: grid; grid-template-columns: 226px 370px minmax(0, 1fr) 306px; grid-template-rows: 58px minmax(calc(100vh - 58px), auto); background: #fff; color: var(--ink); line-height: 1.5; text-indent: 0; }
    a { color: inherit; text-decoration: none; }
    h1, h2, h3, p { margin: 0; }
    svg { fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }

    .top { grid-column: 1 / -1; display: grid; grid-template-columns: 226px minmax(0, 720px) auto; align-items: center; background: var(--slate); color: #fff; padding-right: 18px; }
    .brand { display: flex; align-items: center; gap: 10px; padding-left: 18px; font-size: 20px; font-weight: 700; letter-spacing: -.02em; }
    .brand svg { width: 34px; height: 30px; fill: #fff; stroke: none; }
    .seek { display: flex; align-items: center; gap: 10px; height: 38px; background: #4c5a71; border-radius: 7px; padding: 0 14px; color: #d5dbe6; }
    .seek svg { width: 16px; }
    .self { justify-self: end; display: flex; align-items: center; gap: 12px; font-size: 14px; }
    .self b { display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: #e9b44c; color: #3a2a05; font-size: 14px; }

    .rail { background: var(--slate); color: #dfe4ed; padding: 10px 12px 20px; display: flex; flex-direction: column; }
    .new { display: flex; align-items: center; gap: 11px; background: var(--neck); color: #fff; font-weight: 600; font-size: 15px; border-radius: 7px; padding: 11px 16px; margin-bottom: 14px; }
    .new:hover { background: #0fa584; }
    .rail svg { width: 18px; height: 18px; flex: none; }
    .rail nav a { display: flex; align-items: center; gap: 12px; padding: 8px 12px; border-radius: 6px; }
    .rail nav a:hover { background: #435066; }
    .rail nav a[aria-current] { background: #fff; color: var(--ink); font-weight: 600; }
    .rail i { margin-left: auto; font-style: normal; font-size: 13px; font-weight: 600; }
    .rail h2 { font-size: 13px; font-weight: 600; color: #aab5c7; padding: 20px 12px 6px; }
    .dot { width: 11px; height: 11px; border-radius: 3px; background: var(--c); margin: 0 3px; }
    .space { margin-top: auto; padding: 22px 12px 0; font-size: 13px; color: #b9c3d3; }
    .space div { height: 5px; border-radius: 3px; background: #55637b; margin-bottom: 8px; }
    .space div::before { content: ""; display: block; width: 38%; height: 100%; border-radius: 3px; background: #fff; }

    .list { border-right: 1px solid var(--rule); }
    .count { display: flex; align-items: center; justify-content: space-between; padding: 12px 18px; border-bottom: 1px solid var(--rule); }
    .count h1 { font-size: 17px; }
    .count span { display: flex; align-items: center; gap: 4px; color: var(--soft); font-size: 13px; }
    .count span a { padding: 2px 9px; border: 1px solid var(--rule); border-radius: 5px; color: var(--ink); font-size: 15px; line-height: 20px; }
    .count span a:hover { background: #f0f2f6; }
    .mail { display: grid; grid-template-columns: 38px minmax(0, 1fr) auto; column-gap: 12px; padding: 12px 18px 12px 15px; border-bottom: 1px solid var(--rule); border-left: 3px solid transparent; }
    .mail:hover { background: #f5f7fa; }
    .mail b.face { grid-row: span 3; width: 38px; height: 38px; border-radius: 50%; background: var(--c); color: #fff; display: grid; place-items: center; font-size: 14px; }
    .mail .from { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mail time { color: var(--soft); font-size: 13px; }
    .mail .sub, .mail .bit { grid-column: 2 / -1; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .mail .bit { color: var(--soft); font-size: 13px; }
    .mail.unread .from, .mail.unread .sub { font-weight: 700; }
    .mail.unread time { color: var(--neck); font-weight: 700; }
    .mail.open { background: var(--sel); border-left-color: var(--neck); }

    .read { padding: 22px 34px 40px; }
    .tools { display: flex; gap: 6px; margin: 0 0 18px -8px; color: var(--soft); }
    .tools a { display: grid; place-items: center; width: 36px; height: 34px; border-radius: 6px; }
    .tools a:hover { background: #f0f2f6; color: var(--ink); }
    .tools svg { width: 19px; }
    .read h2 { font-size: 25px; font-weight: 600; letter-spacing: -.015em; line-height: 1.25; }
    .sender { display: grid; grid-template-columns: 46px minmax(0, 1fr) auto; gap: 13px; align-items: center; margin: 18px 0 20px; }
    .sender img { width: 46px; height: 46px; border-radius: 50%; object-fit: cover; }
    .sender span { display: block; color: var(--soft); font-size: 13px; }
    .text { font-size: 15.5px; line-height: 1.65; max-width: 60ch; }
    .text p { margin-bottom: 14px; }
    .files { display: flex; flex-wrap: wrap; gap: 10px; margin: 22px 0; }
    .files a { display: flex; align-items: center; gap: 11px; border: 1px solid var(--rule); border-radius: 8px; padding: 9px 15px 9px 10px; line-height: 1.3; }
    .files a:hover { border-color: var(--neck); }
    .files img { width: 52px; height: 42px; object-fit: cover; border-radius: 4px; }
    .files small { display: block; color: var(--soft); font-size: 13px; }
    .reply { display: flex; gap: 9px; }
    .reply a { border: 1px solid #bfc7d4; border-radius: 7px; padding: 8px 19px; font-weight: 600; }
    .reply a:hover { background: #f0f2f6; }

    .card { border-left: 1px solid var(--rule); background: #f7f8fb; padding: 22px 22px 40px; }
    .card .pic { width: 84px; height: 84px; border-radius: 50%; object-fit: cover; display: block; margin: 0 auto 10px; }
    .card h2 { text-align: center; font-size: 18px; }
    .card .addr { text-align: center; color: var(--soft); font-size: 13px; margin-bottom: 18px; }
    .card form { border-top: 1px solid var(--rule); padding-top: 16px; }
    .card h3 { font-size: 14px; margin-bottom: 11px; }
    label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 3px; }
    .field { width: 100%; height: 40px; border: 1px solid #b7c0ce; border-radius: 6px; padding: 0 11px; margin-bottom: 11px; background: #fff; color: var(--ink); font: 15px "Segoe UI", Roboto, Helvetica, Arial, sans-serif; }
    .field::placeholder { color: #98a3b5; }
    .field:focus { outline: 3px solid #a8e0d1; border-color: var(--neck); }
    .save { width: 100%; height: 40px; border: 0; border-radius: 6px; background: var(--slate); color: #fff; font: 600 15px "Segoe UI", Roboto, Helvetica, Arial, sans-serif; cursor: pointer; }
    .save:hover { background: var(--ink); }
    :focus-visible { outline: 3px solid var(--neck); outline-offset: 2px; }
    .ok { display: none; margin-top: 11px; color: #0a6e58; font-weight: 600; }
    .card:has(#fname:not([value=""])) .ok, .card:has(#lname:not([value=""])) .ok { display: block; }
    .past { list-style: none; margin: 22px 0 0; padding: 16px 0 0; border-top: 1px solid var(--rule); }
    .past li { padding: 5px 0; }
    .past span { display: block; color: var(--soft); font-size: 13px; }

    @media (max-width: 1260px) {
      .app { grid-template-columns: 64px 320px minmax(0, 1fr) 280px; }
      .top { grid-template-columns: 170px minmax(0, 1fr) auto; }
      .rail { padding: 10px 8px; }
      .rail nav a, .new { justify-content: center; padding: 11px 0; font-size: 0; gap: 0; }
      .rail i, .rail h2, .space { display: none; }
    }
    @media (max-width: 1040px) {
      .app { grid-template-columns: 64px 280px minmax(0, 1fr); grid-template-rows: 58px auto auto; }
      .rail { grid-row: 2 / span 2; }
      .list { grid-row: 2 / span 2; }
      .card { border-left: 0; border-top: 1px solid var(--rule); }
    }
    @media (max-width: 760px) {
      .app { grid-template-columns: minmax(0, 1fr); grid-template-rows: none; }
      .top { grid-template-columns: auto minmax(0, 1fr) auto; gap: 12px; padding: 10px 14px; }
      .brand { padding: 0; font-size: 0; gap: 0; }
      .self span { display: none; }
      .rail { order: 4; grid-row: auto; flex-direction: row; position: sticky; bottom: 0; justify-content: space-around; padding: 6px; }
      .rail nav { display: flex; flex: 1; justify-content: space-around; }
      .rail nav:nth-of-type(n+2) { display: none; }
      .rail nav a { width: 48px; }
      .new { width: 52px; margin: 0; }
      .list { grid-row: auto; border: 0; }
      .mail:nth-of-type(n+4) { display: none; }
      .read { padding: 20px 16px 28px; border-top: 8px solid #eceff4; }
      .read h2 { font-size: 22px; }
    }
  </style>
</head>

<body>
  <div class="app">
    <header class="top">
      <a class="brand" href="/">
        <svg viewBox="0 0 34 30" aria-hidden="true"><path d="M2 23c6 5 19 4 23-6 1-4 2-7 7-8-3-5-10-5-13 1-2 6-8 9-17 13z" /><circle cx="25" cy="8.5" r="1.4" fill="#374357" /></svg>
        Pidge
      </a>
      <div class="seek"><svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="5" /><path d="M11 11l4 4" /></svg>Search mail and people</div>
      <div class="self"><span>dana@pidge.example</span><b>DM</b></div>
    </header>

    <aside class="rail">
      <a class="new" href="#reply"><svg viewBox="0 0 18 18" aria-hidden="true"><path d="M3 15l1-4 8-8 3 3-8 8z" /></svg>Write</a>
      <nav aria-label="Folders">
        <a href="/?cat=inbox" aria-current="page"><svg viewBox="0 0 18 18"><path d="M2 10l3-7h8l3 7v5H2zM2 10h4l1 2h4l1-2h4" /></svg>Inbox<i>3</i></a>
        <a href="/?cat=starred"><svg viewBox="0 0 18 18"><path d="M9 2l2 5h5l-4 3.5 1.5 5L9 12.5l-4.5 3 1.5-5L2 7h5z" /></svg>Starred</a>
        <a href="/?cat=sent"><svg viewBox="0 0 18 18"><path d="M2 8l14-6-5 14-3-6z" /></svg>Sent</a>
        <a href="/?cat=drafts"><svg viewBox="0 0 18 18"><path d="M4 2h7l3 3v11H4zM7 9h4M7 12h4" /></svg>Drafts<i>1</i></a>
        <a href="/?cat=archive"><svg viewBox="0 0 18 18"><path d="M2 3h14v4H2zM3 7v8h12V7M7 10h4" /></svg>Archive</a>
      </nav>
      <h2>Labels</h2>
      <nav aria-label="Labels">
        <a href="/?categoryid=4"><span class="dot" style="--c:#e9b44c"></span>Allotment</a>
        <a href="/?categoryid=7"><span class="dot" style="--c:#6fb1e8"></span>House move</a>
        <a href="/?categoryid=9"><span class="dot" style="--c:#ef8a80"></span>Choir</a>
      </nav>
      <div class="space"><div></div>5.7 GB of 15 GB used</div>
    </aside>

    <section class="list" aria-label="Messages">
      <div class="count">
        <h1>Inbox</h1>
        <span>1 to 25 of 214 <a href="/?page=1" aria-label="Newer">‹</a><a href="/?page=2" aria-label="Older">›</a></span>
      </div>
      <a class="mail open" href="/?id=20418"><b class="face" style="--c:#b4573f">MK</b><span class="from">Mirela Kovac</span><time>9:12</time><span class="sub">Keys, seeds and the wonky gate</span><span class="bit">I've left the spare key with Tom at number 14, he's in</span></a>
      <a class="mail unread" href="/?id=20417"><b class="face" style="--c:#38618c">FR</b><span class="from">Fenwick Rail</span><time>8:47</time><span class="sub">Your 10:26 is running six minutes late</span><span class="bit">Platform 3 hasn't changed. Sorry about the wait.</span></a>
      <a class="mail unread" href="/?id=20415"><b class="face" style="--c:#7b5ea7">CH</b><span class="from">Choir group</span><time>8:02</time><span class="sub">Altos, please bring torches</span><span class="bit">Joan has checked the church and half the bulbs are out</span></a>
      <a class="mail unread" href="/?id=20409"><b class="face" style="--c:#0c8f72">NP</b><span class="from">Nadeem Parvez</span><time>Mon</time><span class="sub">Re: Boxes, tape, van</span><span class="bit">Van is booked for Saturday the 9th from ten. I can bring</span></a>
      <a class="mail" href="/?id=20398"><b class="face" style="--c:#8a6a3b">LB</b><span class="from">Library</span><time>Mon</time><span class="sub">The book you reserved is ready</span><span class="bit">We'll keep it behind the desk until 4 January.</span></a>
      <a class="mail" href="/?id=20391"><b class="face" style="--c:#38618c">DS</b><span class="from">Dentist, Mill Lane</span><time>Sun</time><span class="sub">Time for a check-up</span><span class="bit">It has been six months. Reply with a day that suits you.</span></a>
      <a class="mail" href="/?id=20377"><b class="face" style="--c:#a33e5c">AH</b><span class="from">Aunt Hilde</span><time>Sat</time><span class="sub">photos!!</span><span class="bit">I have learned how to attach them. Here are forty one</span></a>
      <a class="mail" href="/?id=20360"><b class="face" style="--c:#5a6b8c">EC</b><span class="from">Eastmere Council</span><time>Fri</time><span class="sub">Your parking permit runs out on 31 January</span><span class="bit">Renew online in about five minutes. You will need your</span></a>
    </section>

    <main class="read">
      <div class="tools">
        <a href="/?cat=archive" aria-label="Archive"><svg viewBox="0 0 18 18"><path d="M2 3h14v4H2zM3 7v8h12V7M7 10h4" /></svg></a>
        <a href="/?cat=bin" aria-label="Delete"><svg viewBox="0 0 18 18"><path d="M3 5h12M7 5V3h4v2M5 5l1 11h6l1-11" /></svg></a>
        <a href="/?cat=later" aria-label="Snooze"><svg viewBox="0 0 18 18"><circle cx="9" cy="9" r="7" /><path d="M9 5v4l3 2" /></svg></a>
      </div>
      <h2>Keys, seeds and the wonky gate</h2>
      <div class="sender">
        <img src="https://images.unsplash.com/photo-1508214751196-bcfd4ca60f91?auto=format&fit=crop&w=120&h=120&q=75" alt="">
        <div><b>Mirela Kovac</b><span>to you, Tom Ashby</span></div>
        <span>Today, 9:12</span>
      </div>
      <div class="text">
        <p>Morning Dana,</p>
        <p>I've left the spare key with Tom at number 14, he's in most evenings. The gate sticks, so lift it a bit as you push. You'll get the knack.</p>
        <p>Seeds are in the blue tin. Anything without a label is either beetroot or a surprise. Photo attached so you can see how it looked in June, for motivation.</p>
        <p>See you on the 9th,<br>Mirela</p>
      </div>
      <div class="files">
        <a href="/?id=20418"><img src="https://images.unsplash.com/photo-1542601906990-b4d3fb778b09?auto=format&fit=crop&w=160&q=70" alt=""><span>plot-in-june.jpg<small>2.1 MB</small></span></a>
        <a href="/?id=20418"><img src="https://images.unsplash.com/photo-1488646953014-85cb44e25828?auto=format&fit=crop&w=160&q=70" alt=""><span>what-goes-where.jpg<small>1.4 MB</small></span></a>
      </div>
      <div class="reply" id="reply"><a href="#reply">Reply</a><a href="#reply">Reply all</a><a href="#reply">Forward</a></div>
    </main>

    <aside class="card" aria-label="Contact">
      <img class="pic" src="https://images.unsplash.com/photo-1508214751196-bcfd4ca60f91?auto=format&fit=crop&w=200&h=200&q=75" alt="">
      <h2>Mirela Kovac</h2>
      <p class="addr">mirela.kovac@pidge.example</p>
      <form action="" method="get">
        <h3>Not in your contacts yet</h3>
        <label for="fname">First name</label>
        <input class="field" type="text" id="fname" placeholder="Mirela" name="fname" value="<?php echo $fname; ?>">
        <label for="lname">Last name</label>
        <input class="field" type="text" id="lname" placeholder="Kovac" name="lname" value="<?php echo $lname; ?>">
        <button class="save" type="submit">Save contact</button>
        <p class="ok" role="status">Saved to your contacts.</p>
      </form>
      <ul class="past">
        <li><b>Earlier from Mirela</b></li>
        <li><a href="/?id=19870">Re: Re: beans<span>14 November</span></a></li>
        <li><a href="/?id=19544">Allotment waiting list, good news<span>2 October</span></a></li>
      </ul>
    </aside>
  </div>
</body>

</html>
