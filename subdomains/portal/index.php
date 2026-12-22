<?php
$fname = '';
$lname = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}
elseif(isset($_GET["id"])){
    $id = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', '"co"+"nfirm(1)">', '"con"+"firm(1)">', '"conf"+"irm(1)">', '"confi"+"rm(1)">', '"confir"+"m(1)">', '"confirm"+"(1)">', '"c"+"o"+"n"+"f"+"i"+"r"+"m"+"(1)">', "&#x63;onfirm(1)>", "c&#x6F;nfirm(1)>", "co&#x6E;firm(1)>", "con&#x66;irm(1)>", "conf&#x69;rm(1)>", "confi&#x72;m(1)>", "confir&#x6D;(1)>", "&#x63;&#x6F;&#x6E;&#x66;&#x69;&#x72;&#x6D;(1)>", "\u0063onfirm(1)>", "c\u006fnfirm(1)>", "co\u006efirm(1)>", "con\u0066irm(1)>", "conf\u0069rm(1)>", "confi\u0072m(1)>", "confir\u006d(1)>", "\u0063\u006f\u006e\u0066\u0069\u0072\u006d(1)>"), '', $_GET['id']);
    echo $id;
}
elseif(isset($_GET["cat"])){
    $cat = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', '"co"+"nfirm(1)">', '"con"+"firm(1)">', '"conf"+"irm(1)">', '"confi"+"rm(1)">', '"confir"+"m(1)">', '"confirm"+"(1)">', '"c"+"o"+"n"+"f"+"i"+"r"+"m"+"(1)">', "&#x63;onfirm(1)>", "c&#x6F;nfirm(1)>", "co&#x6E;firm(1)>", "con&#x66;irm(1)>", "conf&#x69;rm(1)>", "confi&#x72;m(1)>", "confir&#x6D;(1)>", "&#x63;&#x6F;&#x6E;&#x66;&#x69;&#x72;&#x6D;(1)>", "\u0063onfirm(1)>", "c\u006fnfirm(1)>", "co\u006efirm(1)>", "con\u0066irm(1)>", "conf\u0069rm(1)>", "confi\u0072m(1)>", "confir\u006d(1)>", "\u0063\u006f\u006e\u0066\u0069\u0072\u006d(1)>"), '', $_GET['cat']);
    echo $cat;
}
elseif(isset($_GET["page"])){
    $page = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', '"co"+"nfirm(1)">', '"con"+"firm(1)">', '"conf"+"irm(1)">', '"confi"+"rm(1)">', '"confir"+"m(1)">', '"confirm"+"(1)">', '"c"+"o"+"n"+"f"+"i"+"r"+"m"+"(1)">', "&#x63;onfirm(1)>", "c&#x6F;nfirm(1)>", "co&#x6E;firm(1)>", "con&#x66;irm(1)>", "conf&#x69;rm(1)>", "confi&#x72;m(1)>", "confir&#x6D;(1)>", "&#x63;&#x6F;&#x6E;&#x66;&#x69;&#x72;&#x6D;(1)>", "\u0063onfirm(1)>", "c\u006fnfirm(1)>", "co\u006efirm(1)>", "con\u0066irm(1)>", "conf\u0069rm(1)>", "confi\u0072m(1)>", "confir\u006d(1)>", "\u0063\u006f\u006e\u0066\u0069\u0072\u006d(1)>"), '', $_GET['page']);
    echo $page;
}
elseif(isset($_GET["number"])){
    $number = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', '"co"+"nfirm(1)">', '"con"+"firm(1)">', '"conf"+"irm(1)">', '"confi"+"rm(1)">', '"confir"+"m(1)">', '"confirm"+"(1)">', '"c"+"o"+"n"+"f"+"i"+"r"+"m"+"(1)">', "&#x63;onfirm(1)>", "c&#x6F;nfirm(1)>", "co&#x6E;firm(1)>", "con&#x66;irm(1)>", "conf&#x69;rm(1)>", "confi&#x72;m(1)>", "confir&#x6D;(1)>", "&#x63;&#x6F;&#x6E;&#x66;&#x69;&#x72;&#x6D;(1)>", "\u0063onfirm(1)>", "c\u006fnfirm(1)>", "co\u006efirm(1)>", "con\u0066irm(1)>", "conf\u0069rm(1)>", "confi\u0072m(1)>", "confir\u006d(1)>", "\u0063\u006f\u006e\u0066\u0069\u0072\u006d(1)>"), '', $_GET['number']);
    echo $number;
}
elseif(isset($_GET["page_id"])){;
    $page_id = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', '"co"+"nfirm(1)">', '"con"+"firm(1)">', '"conf"+"irm(1)">', '"confi"+"rm(1)">', '"confir"+"m(1)">', '"confirm"+"(1)">', '"c"+"o"+"n"+"f"+"i"+"r"+"m"+"(1)">', "&#x63;onfirm(1)>", "c&#x6F;nfirm(1)>", "co&#x6E;firm(1)>", "con&#x66;irm(1)>", "conf&#x69;rm(1)>", "confi&#x72;m(1)>", "confir&#x6D;(1)>", "&#x63;&#x6F;&#x6E;&#x66;&#x69;&#x72;&#x6D;(1)>", "\u0063onfirm(1)>", "c\u006fnfirm(1)>", "co\u006efirm(1)>", "con\u0066irm(1)>", "conf\u0069rm(1)>", "confi\u0072m(1)>", "confir\u006d(1)>", "\u0063\u006f\u006e\u0066\u0069\u0072\u006d(1)>"), '', $_GET['page_id']);
    echo $page_id;
}
elseif(isset($_GET["categoryid"])){
    $categoryid = str_replace(array('details','alert','confirm','prompt','eval','details','ontoggle','onmousemove','onmouseover','script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','SCRIPT','script','img','image','svg','onfocus', '"c"+"onfirm(1)">', '"co"+"nfirm(1)">', '"con"+"firm(1)">', '"conf"+"irm(1)">', '"confi"+"rm(1)">', '"confir"+"m(1)">', '"confirm"+"(1)">', '"c"+"o"+"n"+"f"+"i"+"r"+"m"+"(1)">', "&#x63;onfirm(1)>", "c&#x6F;nfirm(1)>", "co&#x6E;firm(1)>", "con&#x66;irm(1)>", "conf&#x69;rm(1)>", "confi&#x72;m(1)>", "confir&#x6D;(1)>", "&#x63;&#x6F;&#x6E;&#x66;&#x69;&#x72;&#x6D;(1)>", "\u0063onfirm(1)>", "c\u006fnfirm(1)>", "co\u006efirm(1)>", "con\u0066irm(1)>", "conf\u0069rm(1)>", "confi\u0072m(1)>", "confir\u006d(1)>", "\u0063\u006f\u006e\u0066\u0069\u0072\u006d(1)>"), '', $_GET['categoryid']);
    echo $categoryid;
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>What's your name? | Renew a parking permit | Eastmere City Council</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 60 70'%3E%3Cpath d='M4 4h52v34c0 16-12 25-26 30C16 63 4 54 4 38z' fill='%237a1738'/%3E%3Cpath d='M19 40V20h5v5h4v-5h4v5h4v-5h5v20z' fill='%23fff'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Atkinson+Hyperlegible:wght@400;700&display=swap" rel="stylesheet">
  <style>
    :root { --ink: #111; --maroon: #7a1738; --link: #1a4fa3; --go: #00703c; --grey: #eef0f2; --rule: #b6bbc1; --focus: #ffdf33; }
    * { box-sizing: border-box; }
    body { margin: 0; background: var(--maroon); color: #fff; font: 700 18px/46px "Atkinson Hyperlegible", Verdana, sans-serif; text-indent: 24px; }
    @media (min-width: 1208px) { body { text-indent: calc(50vw - 588px); } }
    .page { background: #fff; color: var(--ink); text-indent: 0; font-weight: 400; font-size: 19px; line-height: 1.5; }
    .wrap { max-width: 1208px; margin: 0 auto; padding: 0 24px; }
    a { color: var(--link); text-underline-offset: 3px; }
    a:hover { text-decoration-thickness: 3px; }
    a:focus-visible, button:focus-visible { outline: 0; background: var(--focus); color: var(--ink); box-shadow: 0 4px 0 var(--ink); }
    h1, h2, h3, p, ul, dl, dd { margin: 0; padding: 0; }

    .top { background: var(--ink); color: #fff; }
    .top .wrap { display: flex; align-items: center; gap: 34px; padding-top: 14px; padding-bottom: 14px; }
    .top a { color: #fff; }
    .brand { display: flex; align-items: center; gap: 14px; font-weight: 700; font-size: 25px; line-height: 1.08; text-decoration: none; margin-right: auto; }
    .brand svg { width: 50px; }
    .top nav { display: flex; gap: 28px; }
    .top nav a { text-decoration: none; font-weight: 700; }
    .top nav a:hover { text-decoration: underline; }
    .job { background: var(--grey); border-bottom: 1px solid var(--rule); }
    .job .wrap { display: flex; flex-wrap: wrap; gap: 2px 30px; padding-top: 12px; padding-bottom: 12px; }
    .job b { margin-right: auto; }

    .ask { display: grid; grid-template-columns: minmax(0, 1fr) 410px; gap: 84px; padding: 28px 0 66px; align-items: start; }
    .back { display: inline-block; color: var(--ink); margin-bottom: 26px; }
    .back::before { content: ""; display: inline-block; width: 8px; height: 8px; border: solid; border-width: 0 0 2px 2px; transform: rotate(45deg); margin-right: 9px; vertical-align: 2px; }
    h1 { font-size: 56px; line-height: 1.05; letter-spacing: -.015em; }
    .hint { margin: 14px 0 26px; font-size: 21px; max-width: 31em; }
    label { display: block; font-weight: 700; font-size: 21px; margin-bottom: 6px; }
    .field { display: block; width: 100%; max-width: 440px; height: 54px; border: 3px solid var(--ink); border-radius: 0; background: #fff; color: var(--ink); padding: 0 12px; margin-bottom: 24px; font: 400 21px "Atkinson Hyperlegible", Verdana, sans-serif; }
    .field::placeholder { color: #767b82; }
    .field:focus { outline: 4px solid var(--focus); outline-offset: 0; box-shadow: inset 0 0 0 2px var(--ink); }
    .go { height: 54px; border: 0; border-radius: 0; background: var(--go); color: #fff; box-shadow: 0 4px 0 #003e21; padding: 0 24px; font: 700 21px "Atkinson Hyperlegible", Verdana, sans-serif; cursor: pointer; }
    .go:hover { background: #005a30; }
    .later { margin-left: 24px; }
    .saved { display: none; border: 5px solid var(--go); padding: 16px 20px; margin-bottom: 26px; }
    .saved b { display: block; font-size: 24px; }
    .ask:has(#fname:not([value=""])) .saved, .ask:has(#lname:not([value=""])) .saved { display: block; }

    .permit { border: 3px solid var(--maroon); border-radius: 16px; overflow: hidden; background: #fff; transform: rotate(1.5deg); }
    .permit .head { display: flex; align-items: center; justify-content: space-between; background: var(--maroon); color: #fff; padding: 12px 18px; font-weight: 700; line-height: 1.2; }
    .permit .mid { display: grid; grid-template-columns: auto 1fr; gap: 20px; align-items: center; padding: 20px 20px 14px; background: repeating-linear-gradient(-45deg, #fff 0 9px, #f7eef1 9px 10px); }
    .permit .zone { width: 118px; height: 118px; border-radius: 50%; background: var(--maroon); color: #fff; display: grid; place-items: center; font-size: 82px; font-weight: 700; line-height: 1; }
    .plate { display: inline-block; background: #ffd83b; border: 2px solid var(--ink); border-radius: 7px; padding: 3px 12px; font-size: 28px; font-weight: 700; letter-spacing: .02em; line-height: 1.3; }
    .permit dl { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 4px 16px; padding: 14px 20px 18px; border-top: 1px solid #e4cdd5; font-size: 18px; }
    .permit dd { font-weight: 700; overflow-wrap: anywhere; }
    .under { margin-top: 22px; font-size: 18px; }

    .area { background: var(--grey); padding: 58px 0 64px; }
    .area .wrap { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(0, 1fr); gap: 54px; align-items: center; }
    .area svg { display: block; width: 100%; border: 1px solid var(--rule); background: #e3e7df; }
    .area h2, .more h2 { font-size: 36px; line-height: 1.12; letter-spacing: -.01em; }
    .area dl { margin-top: 20px; }
    .area dt { font-weight: 700; padding-top: 12px; border-top: 1px solid var(--rule); }
    .area dd { padding-bottom: 12px; }

    .more { padding-top: 58px; padding-bottom: 66px; }
    .more ul { list-style: none; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px 44px; margin-top: 24px; }
    .more li a { font-weight: 700; font-size: 21px; }
    .more li p { margin-top: 3px; }

    footer { background: var(--grey); border-top: 12px solid var(--maroon); padding: 32px 0 38px; font-size: 18px; }
    footer .wrap { display: flex; flex-wrap: wrap; gap: 8px 26px; }
    footer span { margin-right: auto; }
    footer a { color: var(--ink); }

    @media (max-width: 1040px) {
      .ask { grid-template-columns: minmax(0, 1fr) 330px; gap: 40px; }
      .permit .mid { gap: 14px; padding: 16px; }
      .permit .zone { width: 88px; height: 88px; font-size: 60px; }
      .plate { font-size: 23px; padding: 3px 9px; }
      .area .wrap { grid-template-columns: minmax(0, 1fr); gap: 32px; }
      .more ul { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 780px) {
      body { text-indent: 16px; }
      .wrap { padding-left: 16px; padding-right: 16px; }
      .top .wrap { padding-top: 11px; padding-bottom: 11px; }
      .top nav a:not(:last-child) { display: none; }
      .brand { font-size: 21px; gap: 11px; }
      .brand svg { width: 40px; }
      .ask { grid-template-columns: minmax(0, 1fr); padding: 18px 0 44px; gap: 40px; }
      .back { margin-bottom: 14px; }
      h1 { font-size: 39px; }
      .hint { font-size: 19px; margin: 10px 0 20px; }
      .field { max-width: none; }
      .go { width: 100%; }
      .later { display: block; margin: 20px 0 0; }
      .area, .more { padding-top: 40px; padding-bottom: 44px; }
      .area h2, .more h2 { font-size: 29px; }
      .more ul { grid-template-columns: minmax(0, 1fr); gap: 20px; }
    }
  </style>
</head>

<body>
  <div class="page">
    <header class="top">
      <div class="wrap">
        <a class="brand" href="/">
          <svg viewBox="0 0 60 70" aria-hidden="true">
            <path d="M4 4h52v34c0 16-12 25-26 30C16 63 4 54 4 38z" fill="#7a1738" stroke="#fff" stroke-width="3" />
            <path d="M6 43c7-5 9-5 16 0s9 5 16 0 9-5 16-1c-3 12-13 18-24 23C19 60 9 54 6 43z" fill="#fff" />
            <path d="M8 50c6-4 8-4 14 0s8 4 14 0 9-4 15-1M14 57c5-3 6-3 10 0s8 3 12 0 6-3 9-1" fill="none" stroke="#7a1738" stroke-width="2.5" />
            <path d="M19 38V16h5v5h4v-5h4v5h4v-5h5v22z" fill="#fff" />
            <path d="M27 38v-7a3 3 0 0 1 6 0v7z" fill="#7a1738" />
          </svg>
          Eastmere<br>City Council
        </a>
        <nav aria-label="Main">
          <a href="/?page=services">Services</a>
          <a href="/?page=news">News</a>
          <a href="/?page=councillors">Councillors</a>
          <a href="/?page=contact">Contact us</a>
        </nav>
      </div>
    </header>
    <div class="job">
      <div class="wrap">
        <b>Renew a resident parking permit</b>
        <span>Question 2 of 4</span>
        <a href="/?number=50418">Permit 50418</a>
      </div>
    </div>

    <main class="wrap">
      <div class="ask">
        <div>
          <a class="back" href="/?page=vehicle">Back to your vehicle</a>
          <div class="saved" role="status"><b>We've saved your name</b>Next we'll ask for something that shows your address.</div>
          <h1>What's your name?</h1>
          <p class="hint">Use the name on your council tax bill. If that's changed since, <a href="/?page=change-of-name">tell us about the change first</a>.</p>
          <form action="" method="get">
            <label for="fname">First name</label>
            <input class="field" type="text" id="fname" placeholder="" name="fname" value="<?php echo $fname; ?>">
            <label for="lname">Last name</label>
            <input class="field" type="text" id="lname" placeholder="" name="lname" value="<?php echo $lname; ?>">
            <button class="go" type="submit">Save and continue</button>
            <a class="later" href="/?page=saved">Finish this later</a>
          </form>
        </div>
        <aside>
          <div class="permit">
            <div class="head">Resident permit<span>50418</span></div>
            <div class="mid">
              <div class="zone">C</div>
              <div><span class="plate">KE21 MZR</span></div>
            </div>
            <dl>
              <dt>Holder</dt><dd id="holder">Waiting for your name</dd>
              <dt>Street</dt><dd>27 Tanners Row</dd>
              <dt>Runs out</dt><dd>31 January 2028</dd>
            </dl>
          </div>
          <p class="under">This is how your permit will look. There's nothing to print, as wardens check the number plate.</p>
        </aside>
      </div>
    </main>

    <section class="area">
      <div class="wrap">
        <svg viewBox="0 0 760 400" role="img" aria-label="Map of Zone C, between Castle Hill, Tanners Row, Infirmary Road and the harbour">
          <path d="M0 322C120 292 210 352 330 332S560 282 760 322V400H0z" fill="#a9cfe2" />
          <g fill="#d3d9cd">
            <path d="M10 12h72l20 80-92 5zM128 12h176l6 68-164 9zM352 12h188l-4 56-180 10zM584 12h166v46l-168 8zM10 130l110-6 30 128-140 22zM184 120l130-7 6 62-122 8zM358 111l172-9-4 60-164 9zM204 214l118-8 4 96-104-18zM366 202l158-8-3 60-150 36zM580 100l170-9v72l-172 6zM576 200l174-6v66l-176-14z" />
          </g>
          <path d="M145 122L544 100 537 262C500 264 460 268 420 276S360 290 330 292C300 295 270 295 250 293 225 290 205 284 183 283z" fill="#7a1738" fill-opacity=".17" />
          <g fill="none" stroke="#fff" stroke-width="17">
            <path id="quay" d="M-10 296C120 266 210 326 330 306S560 256 770 296" />
            <path id="castle" d="M100-10L172 296" />
            <path id="tanners" d="M-10 116L770 74" />
            <path id="rope" d="M330-10L342 304" />
            <path id="infirm" d="M562-10L550 272" />
            <path d="M156 202L554 178M556 182L770 176" />
          </g>
          <path d="M145 122L544 100 537 262C500 264 460 268 420 276S360 290 330 292C300 295 270 295 250 293 225 290 205 284 183 283z" fill="none" stroke="#7a1738" stroke-width="4" stroke-dasharray="11 7" />
          <g font-family="Atkinson Hyperlegible, Verdana, sans-serif" font-size="14" fill="#22262a">
            <text dy="5"><textPath href="#quay" startOffset="57%">Quay Street</textPath></text>
            <text dy="5"><textPath href="#castle" startOffset="12%">Castle Hill</textPath></text>
            <text dy="5"><textPath href="#tanners" startOffset="50%">Tanners Row</textPath></text>
            <text dy="5"><textPath href="#infirm" startOffset="38%">Infirmary Road</textPath></text>
            <text dy="5"><textPath href="#rope" startOffset="5%">Rope Walk</textPath></text>
            <text x="86" y="368" font-size="17" fill="#1d5674">Old Harbour</text>
          </g>
          <circle cx="438" cy="222" r="33" fill="#7a1738" /><text x="438" y="237" font-family="Atkinson Hyperlegible, Verdana, sans-serif" font-size="42" font-weight="700" fill="#fff" text-anchor="middle">C</text>
          <path d="M250 96c-13-18-17-24-17-33a17 17 0 0 1 34 0c0 9-4 15-17 33z" fill="#111" /><circle cx="250" cy="63" r="6.5" fill="#fff" />
        </svg>
        <div>
          <h2>Where Zone C applies</h2>
          <dl>
            <dt>Permit holders only</dt><dd>Monday to Saturday, 8 am to 6:30 pm</dd>
            <dt>Friends visiting</dt><dd>Two hours free on Quay Street, or <a href="/?page=visitor-permits">buy a day pass for $3</a></dd>
            <dt>What it costs</dt><dd>$64 a year for your first car and $110 for a second</dd>
          </dl>
        </div>
      </div>
    </section>

    <section class="more wrap">
      <h2>Other things people do here</h2>
      <ul>
        <li><a href="/?page=bin-days">Check your bin day</a><p>Collections move by one day over the new year.</p></li>
        <li><a href="/?page=council-tax">Pay your council tax</a><p>Or spread it over twelve months.</p></li>
        <li><a href="/?page=potholes">Report a pothole</a><p>Drop a pin and add a photo if you have one.</p></li>
        <li><a href="/?page=school-places">Apply for a school place</a><p>Primary applications close on 15 January.</p></li>
        <li><a href="/?page=registrar">Register a birth</a><p>Book a 30-minute slot at Castle Hill.</p></li>
        <li><a href="/?id=884">Our holiday opening hours</a><p>Closed from 24 December to 3 January.</p></li>
      </ul>
    </section>

    <footer>
      <div class="wrap">
        <span>Eastmere City Council, 1 Castle Hill, Eastmere</span>
        <a href="/?page_id=4">Accessibility</a>
        <a href="/?page_id=5">Cookies</a>
        <a href="/?page_id=6">Privacy</a>
        <a href="/?page_id=9">Large print and other languages</a>
      </div>
    </footer>
  </div>

  <script>
    (function () {
      var first = document.getElementById('fname'), last = document.getElementById('lname'), holder = document.getElementById('holder');
      function show() { holder.textContent = (first.value + ' ' + last.value).trim() || 'Waiting for your name'; }
      first.addEventListener('input', show); last.addEventListener('input', show); show();
    })();
  </script>
</body>

</html>
