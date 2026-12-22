<?php
$fname = '';
$lname = '';
$q = '';

if(isset($_GET["fname"]) || isset($_GET["lname"])){
    $fname = htmlspecialchars($_GET["fname"], ENT_QUOTES);
    $lname = htmlspecialchars($_GET["lname"], ENT_QUOTES);
}
elseif(isset($_GET["q"])){
    $q = str_replace(array('script','Script','sCript','scRipt','scrIpt','scriPt','scripT','SCript','SCRipt','SCRIpt','SCRIPt','img','image','svg','audio','video','body'), '/\/', $_GET['q']);
}
?>

<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tidewire developer docs</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%232340e8'/%3E%3Cpath d='M5 12c4-5 7-5 11 0s7 5 11 0M5 21c4-5 7-5 11 0s7 5 11 0' fill='none' stroke='%23fff' stroke-width='3' stroke-linecap='round'/%3E%3C/svg%3E">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root { --ink: #10162b; --soft: #566079; --blue: #2340e8; --rule: #e2e5ee; --code: #10162b; --mark: #fff04d; }
    * { box-sizing: border-box; }
    html { scroll-padding-top: 84px; }
    body { margin: 0; background: #fff; color: var(--ink); font: 400 16px/1.65 "IBM Plex Sans", "Segoe UI", sans-serif; }
    a { color: var(--blue); text-underline-offset: 3px; }
    code, pre { font-family: "IBM Plex Mono", Consolas, monospace; font-size: 14px; }
    p code, li code, td code { background: #eef0f8; border-radius: 4px; padding: 2px 5px; }

    .top { position: sticky; top: 0; z-index: 5; display: grid; grid-template-columns: 276px minmax(0, 1fr) auto; align-items: center; height: 64px; background: #fff; border-bottom: 1px solid var(--rule); padding-right: 24px; }
    .brand { display: flex; align-items: center; gap: 10px; padding-left: 24px; font-weight: 700; font-size: 18px; color: var(--ink); text-decoration: none; }
    .brand svg { width: 30px; height: 30px; }
    .brand span { font-weight: 400; color: var(--soft); }
    .find { position: relative; max-width: 480px; margin-left: 48px; }
    .find input { width: 100%; height: 40px; border: 1px solid #c3c9da; border-radius: 6px; padding: 0 44px 0 40px; font: 400 15px "IBM Plex Sans", "Segoe UI", sans-serif; color: var(--ink); background: #fff; }
    .find input:focus { outline: 3px solid #b9c3ff; border-color: var(--blue); }
    .find svg { position: absolute; left: 13px; top: 12px; width: 16px; height: 16px; stroke: var(--soft); fill: none; stroke-width: 2; }
    .find kbd { position: absolute; right: 10px; top: 9px; font: 500 13px/20px "IBM Plex Mono", Consolas, monospace; border: 1px solid #c3c9da; border-radius: 4px; padding: 0 7px; color: var(--soft); }
    .top nav { display: flex; align-items: center; gap: 22px; font-size: 15px; }
    .top nav a { color: var(--ink); text-decoration: none; }
    .top nav a:hover { color: var(--blue); }
    .top .key { background: var(--ink); color: #fff; padding: 7px 14px; border-radius: 6px; font-weight: 500; }
    .top .key:hover { color: #fff; background: var(--blue); }

    .shell { display: grid; grid-template-columns: 276px minmax(0, 1fr) 460px; align-items: stretch; }
    .side { border-right: 1px solid var(--rule); font-size: 15px; }
    .side > div { position: sticky; top: 64px; max-height: calc(100vh - 64px); overflow-y: auto; padding: 24px 16px 40px 24px; }
    .side b { display: block; margin: 20px 0 6px; font-weight: 600; }
    .side b:first-child { margin-top: 0; }
    .side a { display: flex; justify-content: space-between; align-items: center; color: var(--soft); text-decoration: none; padding: 5px 10px; margin-left: -10px; border-radius: 5px; }
    .side a:hover { background: #f1f3fa; color: var(--ink); }
    .side a[aria-current] { background: var(--mark); color: var(--ink); font-weight: 500; }
    .side i { font: 500 12px "IBM Plex Mono", Consolas, monospace; color: #0a7a4b; }
    .side i.del { color: #c22b2b; }

    main { padding: 34px 48px 72px; max-width: 820px; }
    .crumb { font-size: 14px; color: var(--soft); margin: 0 0 10px; }
    .crumb a { color: inherit; text-decoration: none; }
    .crumb a:hover { text-decoration: underline; }
    h1 { font-size: 40px; line-height: 1.15; letter-spacing: -.02em; font-weight: 700; margin: 0 0 14px; overflow-wrap: anywhere; }
    h1 .term { background: linear-gradient(transparent 58%, var(--mark) 58% 92%, transparent 92%); }
    h1:has(.term:empty) .found, h1:has(.term:not(:empty)) .home { display: none; }
    h2 { font-size: 25px; line-height: 1.25; letter-spacing: -.01em; margin: 48px 0 10px; }
    .lead { font-size: 18px; color: var(--soft); margin: 0 0 24px; max-width: 38em; }
    .hits { display: none; list-style: none; margin: 0 0 34px; padding: 0; border-top: 1px solid var(--rule); }
    .hits li { padding: 15px 0; border-bottom: 1px solid var(--rule); }
    .hits a { font-size: 18px; font-weight: 600; }
    .hits p { margin: 2px 0 0; color: var(--soft); }
    main:has(.term:not(:empty)) .hits { display: block; }
    main:has(.term:not(:empty)) .intro { display: none; }
    .shell:has(.term:not(:empty)) .side a[aria-current]:not(:hover) { background: none; color: var(--soft); font-weight: 400; }

    .steps { list-style: none; counter-reset: s; margin: 24px 0 0; padding: 0; }
    .steps li { counter-increment: s; position: relative; padding: 0 0 26px 46px; }
    .steps li::before { content: counter(s); position: absolute; left: 0; top: 0; width: 29px; height: 29px; border: 1.5px solid var(--ink); border-radius: 50%; text-align: center; font: 500 14px/26px "IBM Plex Mono", Consolas, monospace; }
    .steps li:not(:last-child)::after { content: ""; position: absolute; left: 14px; top: 35px; bottom: 6px; width: 1.5px; background: var(--rule); }
    .steps b { font-size: 17px; }
    .steps p { margin: 4px 0 0; }
    .note { display: flex; gap: 14px; background: #eef1ff; border-radius: 8px; padding: 15px 18px; margin: 8px 0 0; }
    .note svg { flex: none; width: 21px; margin-top: 2px; fill: none; stroke: var(--blue); stroke-width: 2; stroke-linecap: round; }
    .note p { margin: 0; }
    .table { overflow-x: auto; }
    table { width: 100%; border-collapse: collapse; font-size: 15px; }
    th { text-align: left; font-weight: 600; }
    th, td { padding: 11px 14px 11px 0; border-bottom: 1px solid var(--rule); vertical-align: top; }
    td:nth-child(2) { white-space: nowrap; color: var(--soft); }

    .access { margin-top: 48px; border: 1.5px solid var(--ink); border-radius: 10px; padding: 26px 28px 28px; }
    .access h2 { margin: 0 0 4px; font-size: 22px; }
    .access p { margin: 0 0 18px; color: var(--soft); }
    .two { display: grid; grid-template-columns: 1fr 1fr auto; gap: 14px; align-items: end; }
    label { font-weight: 500; font-size: 15px; }
    .field { display: block; width: 100%; height: 42px; margin-top: 5px; border: 1px solid #b8bfd2; border-radius: 6px; padding: 0 12px; font: 400 16px "IBM Plex Sans", "Segoe UI", sans-serif; color: var(--ink); }
    .field:focus { outline: 3px solid #b9c3ff; border-color: var(--blue); }
    .send { height: 42px; border: 0; border-radius: 6px; background: var(--blue); color: #fff; padding: 0 18px; font: 500 15px "IBM Plex Sans", "Segoe UI", sans-serif; cursor: pointer; }
    .send:hover { background: #1a31b8; }
    .helpful { display: flex; justify-content: space-between; margin-top: 44px; padding-top: 18px; border-top: 1px solid var(--rule); font-size: 15px; color: var(--soft); }

    .rail { background: var(--code); color: #d6dcf2; }
    .rail > div { position: sticky; top: 64px; padding: 30px 26px; max-height: calc(100vh - 64px); overflow-y: auto; }
    .rail h3 { margin: 0 0 10px; font-size: 15px; font-weight: 500; color: #fff; }
    .tabs { display: flex; gap: 2px; margin-bottom: -1px; }
    .tabs button { background: none; border: 0; border-bottom: 2px solid transparent; color: #8f9ac0; font: 500 14px "IBM Plex Sans", "Segoe UI", sans-serif; padding: 8px 12px; cursor: pointer; }
    .tabs button[aria-selected="true"] { color: #fff; border-color: var(--mark); }
    .rail pre { margin: 0 0 28px; padding: 18px; background: #1a2140; border-radius: 0 0 8px 8px; overflow-x: auto; line-height: 1.7; font-size: 13px; scrollbar-width: thin; scrollbar-color: #4a5580 transparent; }
    pre code { font-size: inherit; }
    .rail pre[hidden] { display: none; }
    .rail .reply { border-radius: 8px; }
    .k { color: #ff9d8a; } .s { color: #a9e5a1; } .n { color: #ffd479; } .c { color: #7683ad; }
    .status { display: flex; align-items: center; gap: 8px; font: 500 13px "IBM Plex Mono", Consolas, monospace; margin-bottom: 8px; }
    .status::before { content: ""; width: 9px; height: 9px; border-radius: 50%; background: #3ecf8e; }

    @media (max-width: 1240px) {
      .shell { grid-template-columns: 236px minmax(0, 1fr); }
      .top { grid-template-columns: 236px minmax(0, 1fr) auto; }
      .rail { grid-column: 1 / -1; }
      .rail > div { position: static; max-height: none; padding: 34px 48px; }
      main { max-width: none; }
    }
    @media (max-width: 800px) {
      .top { grid-template-columns: auto auto; justify-content: space-between; height: auto; padding: 12px 16px; row-gap: 10px; }
      .brand { padding: 0; }
      .find { grid-column: 1 / -1; grid-row: 2; margin: 0; max-width: none; }
      .find kbd, .top nav a:not(.key) { display: none; }
      .shell { grid-template-columns: minmax(0, 1fr); }
      .side { display: none; }
      main { padding: 24px 16px 48px; }
      h1 { font-size: 33px; }
      .two { grid-template-columns: minmax(0, 1fr); }
      .access { padding: 20px 18px; }
      .rail > div { padding: 28px 16px; }
    }
  </style>
</head>

<body>
  <header class="top">
    <a class="brand" href="/">
      <svg viewBox="0 0 32 32" aria-hidden="true"><rect width="32" height="32" rx="6" fill="#2340e8" /><path d="M5 12c4-5 7-5 11 0s7 5 11 0M5 21c4-5 7-5 11 0s7 5 11 0" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" /></svg>
      Tidewire <span>docs</span>
    </a>
    <form class="find" action="" method="get" role="search">
      <svg viewBox="0 0 16 16" aria-hidden="true"><circle cx="7" cy="7" r="5" /><path d="M11 11l4 4" /></svg>
      <input type="text" name="q" placeholder="Search guides and endpoints" aria-label="Search the docs">
      <kbd>/</kbd>
    </form>
    <nav aria-label="Main">
      <a href="#events">API reference</a>
      <a href="/?q=changelog">Changelog</a>
      <a href="/?q=status">Status</a>
      <a class="key" href="#access">Get API keys</a>
    </nav>
  </header>

  <div class="shell">
    <aside class="side">
      <div>
        <b>Get started</b>
        <a href="/" aria-current="page">Quickstart</a>
        <a href="/?q=authentication">Authentication</a>
        <a href="/?q=environments">Environments</a>
        <a href="/?q=errors">Errors and retries</a>
        <b>Guides</b>
        <a href="/?q=webhooks">Receive webhooks</a>
        <a href="/?q=signatures">Verify signatures</a>
        <a href="/?q=idempotency">Idempotency keys</a>
        <a href="/?q=rate+limits">Rate limits</a>
        <b>Events API</b>
        <a href="#events">Send an event <i>POST</i></a>
        <a href="#events">Get an event <i>GET</i></a>
        <a href="#events">Cancel an event <i class="del">DEL</i></a>
        <b>Libraries</b>
        <a href="/?q=node">Node.js</a>
        <a href="/?q=python">Python</a>
        <a href="/?q=php">PHP</a>
      </div>
    </aside>

    <main>
      <p class="crumb"><a href="/">Docs</a> / Get started</p>
      <h1><span class="home">Send your first event</span><span class="found">Results for</span> <span class="term"><?php echo $q; ?></span></h1>

      <ul class="hits">
        <li><a href="#events">Send an event</a><p>Create an event and deliver it to every endpoint that is subscribed to its type.</p></li>
        <li><a href="/?q=webhooks">Receive webhooks</a><p>Set up an HTTPS endpoint, return a 2xx within ten seconds, and handle retries.</p></li>
        <li><a href="/?q=signatures">Verify signatures</a><p>Check the Tidewire-Signature header before you trust a payload.</p></li>
        <li><a href="/?q=errors">Errors and retries</a><p>Status codes, error types, and the backoff schedule for failed deliveries.</p></li>
      </ul>

      <div class="intro">
        <p class="lead">Tidewire delivers events between your services and your customers' servers. This guide takes you from an empty project to a delivered webhook in about five minutes.</p>
        <ol class="steps">
          <li><b>Create a test key</b><p>Test keys start with <code>tw_test_</code> and never reach real endpoints.</p></li>
          <li><b>Add an endpoint</b><p>Point it at a public URL, or run <code>tidewire listen</code> to forward events to your machine.</p></li>
          <li><b>Send an event</b><p>Use the request on this page. You'll get an event ID back straight away and delivery happens in the background.</p></li>
        </ol>
        <div class="note">
          <svg viewBox="0 0 20 20" aria-hidden="true"><circle cx="10" cy="10" r="8.5" /><path d="M10 9v5M10 6v.2" /></svg>
          <p>Events are delivered at least once. Store the event ID and ignore any you've already handled.</p>
        </div>
      </div>

      <h2 id="events">Event fields</h2>
      <div class="table">
        <table>
          <tr><th>Field</th><th>Type</th><th>What it does</th></tr>
          <tr><td><code>type</code></td><td>string</td><td>Name of the event, such as <code>order.shipped</code>. Endpoints subscribe by type.</td></tr>
          <tr><td><code>payload</code></td><td>object</td><td>Any JSON up to 256 KB. Sent to the endpoint exactly as you posted it.</td></tr>
          <tr><td><code>deliver_after</code></td><td>timestamp</td><td>Optional. Holds the event until this time, up to 30 days ahead.</td></tr>
        </table>
      </div>

      <section class="access" id="access">
        <h2>Request a sandbox</h2>
        <p>We'll set up a test workspace in your name with sample events in it.</p>
        <form class="two" action="" method="get">
          <label for="fname">First name
            <input class="field" type="text" id="fname" placeholder="Ada" name="fname" value="<?php echo $fname; ?>">
          </label>
          <label for="lname">Last name
            <input class="field" type="text" id="lname" placeholder="Okonjo" name="lname" value="<?php echo $lname; ?>">
          </label>
          <button class="send" type="submit">Request sandbox</button>
        </form>
      </section>

      <div class="helpful"><span>Last updated 14 December 2026</span><a href="/?q=webhooks">Next: Receive webhooks</a></div>
    </main>

    <aside class="rail">
      <div>
        <h3>Send an event</h3>
        <div class="tabs" role="tablist">
          <button type="button" role="tab" aria-selected="true" data-pane="curl">cURL</button>
          <button type="button" role="tab" aria-selected="false" data-pane="node">Node.js</button>
          <button type="button" role="tab" aria-selected="false" data-pane="py">Python</button>
        </div>
        <pre id="curl"><code><span class="k">curl</span> https://api.tidewire.example/v4/events \
  -H <span class="s">"Authorization: Bearer tw_test_…"</span> \
  -H <span class="s">"Content-Type: application/json"</span> \
  -d <span class="s">'{
    "type": "order.shipped",
    "payload": {
      "order": "A-20418",
      "carrier": "Northline"
    }
  }'</span></code></pre>
        <pre id="node" hidden><code><span class="k">import</span> { Tidewire } <span class="k">from</span> <span class="s">'@tidewire/node'</span>;

<span class="k">const</span> tw = <span class="k">new</span> Tidewire(process.env.TIDEWIRE_KEY);

<span class="k">await</span> tw.events.send({
  type: <span class="s">'order.shipped'</span>,
  payload: { order: <span class="s">'A-20418'</span> },
});</code></pre>
        <pre id="py" hidden><code><span class="k">from</span> tidewire <span class="k">import</span> Tidewire

tw = Tidewire()  <span class="c"># reads TIDEWIRE_KEY</span>

tw.events.send(
    type=<span class="s">"order.shipped"</span>,
    payload={<span class="s">"order"</span>: <span class="s">"A-20418"</span>},
)</code></pre>
        <h3>Response</h3>
        <div class="status">202 Accepted, 41 ms</div>
        <pre class="reply"><code>{
  <span class="k">"id"</span>: <span class="s">"evt_7QmZ2c9L"</span>,
  <span class="k">"type"</span>: <span class="s">"order.shipped"</span>,
  <span class="k">"endpoints"</span>: <span class="n">2</span>,
  <span class="k">"state"</span>: <span class="s">"queued"</span>
}</code></pre>
      </div>
    </aside>
  </div>

  <script>
    const tabs = document.querySelectorAll('.tabs button');
    tabs.forEach(tab => tab.addEventListener('click', () => tabs.forEach(t => {
      t.setAttribute('aria-selected', t === tab);
      document.getElementById(t.dataset.pane).hidden = t !== tab;
    })));
  </script>
</body>

</html>
