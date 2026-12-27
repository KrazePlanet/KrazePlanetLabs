<?php
// about.php - About KrazePlanet Labs. Public marketing-style page.
// Every number comes from data/web.json + data/api.json and config/interview.php,
// so the page never goes out of date when labs are added or removed.
require_once __DIR__ . '/../config/sso.php';
require_once __DIR__ . '/../config/labs.php';
require_once __DIR__ . '/../config/interview.php';
startKrazeSession();

// Interview Prep: roles, and how many have questions yet.
$ivRoles = count(krazeIvTracks());
$ivLive = count(array_filter(array_keys(krazeIvTracks()), fn($s) => krazeIvPaperSize($s) > 0));

// One summary per lab track (Web, API): labs, bug types, difficulty split, biggest categories.
$tracks = [];
$labCount = $typeCount = $easyCount = $realCount = 0;
foreach (KRAZE_LAB_TRACKS as $key => $info) {
    $cats = krazeLabCategories($key);
    $diff = ['easy' => 0, 'medium' => 0, 'hard' => 0, 'secure' => 0];
    $sizes = [];
    foreach ($cats as $name => $labs) {
        $sizes[$name] = count((array)$labs);
        foreach ((array)$labs as $lab) {
            $d = strtolower((string)($lab['difficulty'] ?? 'easy'));
            if (isset($diff[$d])) $diff[$d]++;
            // labs rebuilt from a public bug bounty report link to it
            if (preg_match('~^https?://~', (string)($lab['report'] ?? ''))) $realCount++;
        }
    }
    arsort($sizes);
    $tracks[$key] = $info + ['labs' => array_sum($sizes), 'types' => count($cats), 'diff' => $diff, 'sizes' => $sizes];
    $labCount += array_sum($sizes);
    $typeCount += count($cats);
    $easyCount += $diff['easy'];
}
$shortCat = fn($n) => preg_replace('/^API\d+:\s*/', '', $n);   // "API3: Broken ..." -> "Broken ..."

// Nightly update (deploy/host/nightly-update.sh, cron on the server, which runs on
// Berlin time). Berlin changes its clocks twice a year, so the other times are worked out.
$updTz = new DateTimeZone('Europe/Berlin');
$nextUpdate = new DateTimeImmutable('today 04:00', $updTz);
if ($nextUpdate->getTimestamp() <= time()) $nextUpdate = new DateTimeImmutable('tomorrow 04:00', $updTz);
$nextUpdateIn = $nextUpdate->setTimezone(new DateTimeZone('Asia/Kolkata'));

$loggedIn = krazeLoggedIn();
$signupUrl = krazeLoginUrl('/web.php', 'signup');
$labsHub = 'https://labs.krazeplanet.com/';
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>About - KrazePlanet Labs</title>
  <meta name="description" content="KrazePlanet Labs: <?= $labCount ?> free practice websites and APIs with real security bugs. Find the bug, write the report, earn points.">
  <link rel="icon" type="image/png" href="https://krazeplanet.com/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    :root {
      --bg: #070b14;
      --surface: #0b1220;
      --raise: #101a2e;
      --line: rgba(148, 163, 184, 0.12);
      --line-2: rgba(148, 163, 184, 0.22);
      --head: #f8fafc;
      --text: #e2e8f0;
      --body: #a9b6c9;
      --muted: #7d8ba1;
      --accent: #38bdf8;
      --violet: #a78bfa;
      --easy: #34d399; --medium: #fbbf24; --hard: #f87171; --secure: #7dd3fc;
      --mono: 'JetBrains Mono', ui-monospace, monospace;
    }
    body { background: var(--bg); color: var(--body); font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; flex-direction: column; -webkit-font-smoothing: antialiased; }
    .ab { width: 100%; }
    .wrap { max-width: 1160px; margin: 0 auto; padding: 0 24px; }
    .ab a { color: var(--accent); text-decoration: none; }
    .ab a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .ab strong { color: var(--text); font-weight: 600; }
    .ab h1, .ab h2, .ab h3 { font-family: 'Outfit', sans-serif; color: var(--head); }

    /* Buttons */
    .btn-x { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 46px; padding: 0 22px; border-radius: 10px; font-size: 0.95rem; font-weight: 600;
      border: 1px solid transparent; text-decoration: none !important; transition: background .15s, border-color .15s, color .15s, box-shadow .15s; white-space: nowrap; }
    .btn-x.primary { background: #0ea5e9; color: #04111d !important; box-shadow: 0 8px 24px -8px rgba(14,165,233,.55); }
    .btn-x.primary:hover { background: #38bdf8; }
    .btn-x.ghost { color: var(--text) !important; border-color: var(--line-2); background: rgba(255,255,255,.02); }
    .btn-x.ghost:hover { border-color: rgba(226,232,240,.45); color: #fff !important; }
    .link-x { display: inline-flex; align-items: center; gap: 6px; font-weight: 600; font-size: 0.92rem; }
    .link-x .bi { transition: transform .15s; }
    .link-x:hover { text-decoration: none !important; }
    .link-x:hover .bi { transform: translateX(3px); }

    /* ---------- Hero ---------- */
    .hero { position: relative; padding: 88px 0 96px; overflow: hidden; border-bottom: 1px solid var(--line); }
    .hero::before { content: ''; position: absolute; inset: 0; pointer-events: none;
      background:
        radial-gradient(600px 340px at 78% 30%, rgba(56,189,248,.14), transparent 70%),
        radial-gradient(500px 300px at 95% 80%, rgba(167,139,250,.10), transparent 70%);
    }
    .hero::after { content: ''; position: absolute; inset: 0; pointer-events: none; opacity: .5;
      background-image: linear-gradient(var(--line) 1px, transparent 1px), linear-gradient(90deg, var(--line) 1px, transparent 1px);
      background-size: 56px 56px; mask-image: radial-gradient(ellipse 70% 70% at 70% 40%, #000 20%, transparent 75%); -webkit-mask-image: radial-gradient(ellipse 70% 70% at 70% 40%, #000 20%, transparent 75%); }
    .hero .wrap { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 64px; align-items: center; }
    .eyebrow { display: inline-flex; align-items: center; gap: 10px; font-size: 0.8rem; font-weight: 600; letter-spacing: .12em; text-transform: uppercase; color: var(--accent); margin-bottom: 22px; }
    .eyebrow::before { content: ''; width: 22px; height: 1px; background: currentColor; }
    .hero h1 { font-size: clamp(2.3rem, 4.6vw, 3.6rem); font-weight: 700; letter-spacing: -0.035em; line-height: 1.04; margin: 0 0 24px; }
    .hero h1 em { font-style: normal; color: var(--accent); }
    .hero-sub { font-size: 1.15rem; line-height: 1.65; color: var(--body); max-width: 520px; margin: 0 0 34px; }
    .hero-cta { display: flex; gap: 12px; flex-wrap: wrap; }
    .hero-trust { display: flex; flex-wrap: wrap; gap: 8px 22px; margin: 30px 0 0; padding: 0; list-style: none; font-size: 0.88rem; color: var(--muted); }
    .hero-trust li { display: inline-flex; align-items: center; gap: 8px; }
    .hero-trust .bi { color: var(--easy); }

    /* Product visual: a lab in a browser window, the finding, and the report */
    .visual { position: relative; padding: 0 0 96px 0; }
    .win { background: #0a1120; border: 1px solid var(--line-2); border-radius: 14px; overflow: hidden; box-shadow: 0 40px 80px -30px rgba(0,0,0,.8), 0 0 0 1px rgba(255,255,255,.02) inset; }
    .win-bar { display: flex; align-items: center; gap: 12px; padding: 11px 14px; background: #0d1527; border-bottom: 1px solid var(--line); }
    .win-dots { display: flex; gap: 6px; } .win-dots i { width: 10px; height: 10px; border-radius: 50%; background: #243049; }
    .win-url { flex: 1; min-width: 0; font-family: var(--mono); font-size: 0.74rem; color: var(--muted); background: #070d19; border: 1px solid var(--line); border-radius: 7px; padding: 5px 10px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .win-url b { color: #fca5a5; font-weight: 500; }
    .win-body { position: relative; padding: 22px; min-height: 280px; }
    .sk-nav { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
    .sk-logo { width: 84px; height: 12px; border-radius: 4px; background: #1e2a42; }
    .sk-links { display: flex; gap: 10px; } .sk-links i { width: 34px; height: 8px; border-radius: 4px; background: #172238; }
    .sk-search { height: 36px; border-radius: 8px; border: 1px solid var(--line-2); display: flex; align-items: center; padding: 0 12px; font-family: var(--mono); font-size: 0.76rem; color: #fca5a5; margin-bottom: 18px; }
    .sk-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .sk-grid i { height: 74px; border-radius: 8px; background: linear-gradient(180deg, #141f35, #0f182b); border: 1px solid var(--line); }
    .alert-pop { position: absolute; left: 60%; top: 40%; transform: translate(-50%, -50%); width: 230px; background: #f1f5f9; color: #0f172a; border-radius: 10px; padding: 14px 16px 12px; box-shadow: 0 20px 40px -10px rgba(0,0,0,.7); font-size: 0.82rem; }
    .alert-pop small { display: block; color: #475569; font-size: 0.72rem; margin-bottom: 4px; }
    .alert-pop b { font-family: var(--mono); font-weight: 500; }
    .alert-pop span { display: block; text-align: right; margin-top: 10px; } .alert-pop span i { font-style: normal; display: inline-block; background: #0ea5e9; color: #fff; font-size: 0.72rem; font-weight: 600; border-radius: 6px; padding: 4px 14px; }
    .float { position: absolute; background: rgba(13, 21, 39, .92); backdrop-filter: blur(10px); border: 1px solid var(--line-2); border-radius: 12px; box-shadow: 0 24px 48px -16px rgba(0,0,0,.75); }
    .toast-x { right: -22px; top: 34px; display: flex; align-items: center; gap: 12px; padding: 12px 16px 12px 12px; }
    .toast-x .ok { width: 34px; height: 34px; border-radius: 9px; display: grid; place-items: center; background: rgba(52,211,153,.14); color: var(--easy); font-size: 1.1rem; }
    .toast-x strong { display: block; font-size: 0.86rem; color: #fff; }
    .toast-x small { font-size: 0.76rem; color: var(--muted); }
    .toast-x small b { color: var(--easy); font-weight: 600; }
    .report-x { left: -26px; bottom: 0; width: 280px; padding: 14px 16px; font-family: var(--mono); font-size: 0.74rem; line-height: 1.7; color: var(--body); }
    .report-x .file { display: flex; align-items: center; gap: 7px; font-family: 'Inter', sans-serif; font-size: 0.75rem; color: var(--muted); border-bottom: 1px solid var(--line); padding-bottom: 8px; margin-bottom: 8px; }
    .report-x .h { color: var(--violet); } .report-x .k { color: var(--accent); }

    /* ---------- Stats ---------- */
    .stats { border-bottom: 1px solid var(--line); }
    .stats dl { display: grid; grid-template-columns: repeat(4, 1fr); margin: 0; }
    .stat { padding: 40px 28px; }
    .stat + .stat { border-left: 1px solid var(--line); }
    .stat dt { font-family: 'Outfit', sans-serif; font-size: 2.6rem; font-weight: 600; letter-spacing: -0.03em; color: var(--head); line-height: 1; font-variant-numeric: tabular-nums; }
    .stat dd { margin: 10px 0 0; font-size: 0.92rem; color: var(--muted); line-height: 1.45; }

    /* ---------- Sections: label column + content column ---------- */
    .sec { padding: 112px 0; border-bottom: 1px solid var(--line); }
    .sec-grid { display: grid; grid-template-columns: 300px minmax(0, 1fr); gap: 72px; }
    .sec-head { position: sticky; top: 96px; align-self: start; }
    .sec-label { font-family: var(--mono); font-size: 0.78rem; color: var(--muted); margin-bottom: 14px; }
    .sec-label span { color: var(--accent); }
    .sec h2 { font-size: 2.1rem; font-weight: 600; letter-spacing: -0.025em; line-height: 1.15; margin: 0 0 16px; }
    .sec-head p { font-size: 1rem; line-height: 1.65; color: var(--muted); margin: 0; }

    /* Mission */
    .mission-lead { font-family: 'Outfit', sans-serif; font-size: clamp(1.45rem, 2.4vw, 1.95rem); font-weight: 500; line-height: 1.4; letter-spacing: -0.015em; color: var(--text); margin: 0 0 40px; }
    .mission-lead .dim { color: var(--muted); }
    .pillars { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 40px 48px; }
    .pillar .bi { font-size: 1.35rem; color: var(--accent); }
    .pillar h3 { font-family: 'Inter', sans-serif; font-size: 1.02rem; font-weight: 600; margin: 14px 0 8px; }
    .pillar p { font-size: 0.95rem; line-height: 1.65; margin: 0; color: var(--body); }

    /* Tracks */
    .track { padding: 34px 0; border-top: 1px solid var(--line); }
    .track:first-child { padding-top: 0; border-top: 0; }
    .track-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 24px; margin-bottom: 22px; }
    .track-id { display: flex; gap: 16px; align-items: center; }
    .track-ico { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.3rem; color: var(--tc); background: color-mix(in srgb, var(--tc) 10%, transparent); border: 1px solid color-mix(in srgb, var(--tc) 28%, transparent); flex-shrink: 0; }
    .track h3 { font-size: 1.45rem; font-weight: 600; letter-spacing: -0.015em; margin: 0 0 3px; }
    .track-meta { font-size: 0.9rem; color: var(--muted); }
    .track-desc { font-size: 1rem; line-height: 1.65; margin: 0 0 22px; max-width: 640px; }
    .diff { display: flex; align-items: center; gap: 16px; margin-bottom: 26px; }
    .diff-bar { flex: 1; display: flex; gap: 3px; height: 6px; max-width: 360px; }
    .diff-bar i { border-radius: 99px; }
    .diff-key { display: flex; gap: 14px; font-size: 0.8rem; color: var(--muted); white-space: nowrap; }
    .diff-key span::before { content: ''; display: inline-block; width: 7px; height: 7px; border-radius: 50%; background: var(--c); margin-right: 6px; vertical-align: 1px; }
    .cats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 0 40px; margin: 0; padding: 0; list-style: none; }
    .cats li { display: flex; justify-content: space-between; align-items: baseline; gap: 12px; padding: 11px 0; border-bottom: 1px dashed var(--line); font-size: 0.94rem; color: var(--text); }
    .cats li span { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .cats li b { font-family: var(--mono); font-size: 0.8rem; font-weight: 500; color: var(--muted); }
    .track-more { margin-top: 18px; }

    /* Steps: numbered timeline */
    .steps { list-style: none; margin: 0; padding: 0; }
    .step { display: grid; grid-template-columns: 56px minmax(0, 1fr); gap: 20px; position: relative; padding-bottom: 40px; }
    .step:last-child { padding-bottom: 0; }
    .step::before { content: ''; position: absolute; left: 27px; top: 56px; bottom: 6px; width: 1px; background: linear-gradient(var(--line-2), transparent); }
    .step:last-child::before { display: none; }
    .step-n { width: 56px; height: 56px; border-radius: 50%; display: grid; place-items: center; border: 1px solid var(--line-2); background: var(--surface); font-family: var(--mono); font-size: 0.9rem; color: var(--accent); }
    .step h3 { font-family: 'Inter', sans-serif; font-size: 1.1rem; font-weight: 600; margin: 6px 0 8px; }
    .step p { font-size: 0.97rem; line-height: 1.65; margin: 0; max-width: 560px; }
    .score { margin-top: 44px; border: 1px solid var(--line); border-radius: 14px; background: var(--surface); display: grid; grid-template-columns: repeat(4, 1fr); overflow: hidden; }
    .score div { padding: 20px 22px; }
    .score div + div { border-left: 1px solid var(--line); }
    .score small { display: flex; align-items: center; gap: 8px; font-size: 0.82rem; color: var(--muted); }
    .score small::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--c); }
    .score b { display: block; font-family: 'Outfit', sans-serif; font-size: 1.7rem; font-weight: 600; color: var(--head); margin-top: 6px; font-variant-numeric: tabular-nums; }
    .score b i { font-style: normal; font-family: 'Inter', sans-serif; font-size: 0.82rem; font-weight: 500; color: var(--muted); margin-left: 4px; }
    .score-note { font-size: 0.88rem; color: var(--muted); margin: 14px 0 0; }

    /* Update times */
    .score.times { grid-template-columns: repeat(3, 1fr); margin: 0 0 36px; }
    .times small::before { display: none; }

    /* Ecosystem: link rows */
    .eco { margin: 0; padding: 0; list-style: none; border-top: 1px solid var(--line); }
    .eco a { display: grid; grid-template-columns: 48px minmax(0, 1fr) auto; gap: 20px; align-items: center; padding: 26px 8px; border-bottom: 1px solid var(--line); color: inherit !important; text-decoration: none !important; transition: background .15s; border-radius: 4px; }
    .eco a:hover { background: rgba(148,163,184,.04); }
    .eco .bi-lg { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.2rem; color: var(--accent); border: 1px solid var(--line-2); }
    .eco h3 { font-family: 'Inter', sans-serif; font-size: 1.08rem; font-weight: 600; margin: 0 0 4px; display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .eco h3 .tag { font-size: 0.72rem; font-weight: 500; color: var(--muted); border: 1px solid var(--line-2); border-radius: 99px; padding: 2px 9px; }
    .eco p { margin: 0; font-size: 0.94rem; line-height: 1.55; color: var(--body); }
    .eco .go { font-size: 1.1rem; color: var(--muted); transition: transform .15s, color .15s; }
    .eco a:hover .go { color: var(--accent); transform: translate(3px, -3px); }

    /* FAQ */
    .faq { border-top: 1px solid var(--line); }
    .faq details { border-bottom: 1px solid var(--line); }
    .faq summary { list-style: none; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 20px; padding: 22px 4px; font-size: 1.04rem; font-weight: 600; color: var(--text); }
    .faq summary::-webkit-details-marker { display: none; }
    .faq summary::after { content: '\F64D'; font-family: 'bootstrap-icons'; font-weight: 400; font-size: 1rem; color: var(--muted); transition: transform .2s; }
    .faq details[open] summary::after { transform: rotate(45deg); color: var(--accent); }
    .faq summary:hover { color: #fff; }
    .faq .ans { padding: 0 4px 24px; font-size: 0.97rem; line-height: 1.7; max-width: 680px; margin: -4px 0 0; }

    /* Closing CTA */
    .cta { padding: 120px 0; text-align: center; position: relative; overflow: hidden; }
    .cta::before { content: ''; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(600px 260px at 50% 100%, rgba(56,189,248,.14), transparent 70%); }
    .cta .wrap { position: relative; }
    .cta h2 { font-size: clamp(2rem, 4vw, 3rem); font-weight: 600; letter-spacing: -0.03em; line-height: 1.1; margin: 0 0 18px; }
    .cta p { font-size: 1.1rem; color: var(--muted); max-width: 520px; margin: 0 auto 34px; line-height: 1.6; }
    .cta .hero-cta { justify-content: center; }
    .cta-fine { margin-top: 26px; font-size: 0.86rem; color: var(--muted); }

    @media (max-width: 1080px) {
      .toast-x { right: 8px; } .report-x { left: 8px; }
    }
    @media (max-width: 960px) {
      .hero { padding: 64px 0 72px; }
      .hero .wrap { grid-template-columns: minmax(0, 1fr); gap: 56px; }
      .visual { max-width: 560px; }
      .sec { padding: 80px 0; }
      .sec-grid { grid-template-columns: minmax(0, 1fr); gap: 36px; }
      .sec-head { position: static; max-width: 620px; }
      .stats dl { grid-template-columns: repeat(2, 1fr); }
      .stat:nth-child(3) { border-left: 0; }
      .stat:nth-child(n+3) { border-top: 1px solid var(--line); }
    }
    @media (max-width: 640px) {
      .wrap { padding: 0 20px; }
      .hero { padding: 44px 0 56px; }
      .hero-sub { font-size: 1.03rem; }
      .hero-cta .btn-x { flex: 1 1 auto; }
      .visual { padding-bottom: 0; }
      .report-x { display: none; }
      .toast-x { right: 10px; top: auto; bottom: -18px; }
      .sk-grid i { height: 54px; }
      .stat { padding: 28px 18px; }
      .stat dt { font-size: 2rem; }
      .sec { padding: 64px 0; }
      .sec h2 { font-size: 1.7rem; }
      .pillars, .cats { grid-template-columns: minmax(0, 1fr); }
      .hero-cta .btn-x { white-space: normal; }
      .track-top { flex-direction: column; gap: 14px; }
      .diff { flex-direction: column; align-items: stretch; gap: 10px; }
      .diff-bar { max-width: none; }
      .diff-key { flex-wrap: wrap; }
      .score { grid-template-columns: repeat(2, 1fr); }
      .score.times { grid-template-columns: minmax(0, 1fr); }
      .score.times div + div { border-left: 0; border-top: 1px solid var(--line); }
      .score div:nth-child(3) { border-left: 0; }
      .score div:nth-child(n+3) { border-top: 1px solid var(--line); }
      .eco a { grid-template-columns: 44px minmax(0, 1fr); gap: 16px; padding: 22px 4px; }
      .eco .go { display: none; }
      .cta { padding: 80px 0; }
    }
  </style>
</head>
<body>

<?php @include_once __DIR__ . '/navbar.php'; ?>

<main class="ab flex-grow-1">

  <!-- Hero -->
  <section class="hero">
    <div class="wrap">
      <div>
        <div class="eyebrow">About KrazePlanet Labs</div>
        <h1>We build broken websites, so you can <em>learn to hack</em> the right way.</h1>
        <p class="hero-sub">KrazePlanet Labs is a free training ground of <?= $labCount ?> realistic websites and APIs, each hiding a real security bug. Find it, prove it, and write the report, just like a bug bounty hunter.</p>
        <div class="hero-cta">
          <a href="/web.php" class="btn-x primary">Start hacking for free <i class="bi bi-arrow-right"></i></a>
          <?php if (!$loggedIn): ?>
            <a href="<?= $e($signupUrl) ?>" class="btn-x ghost">Create an account</a>
          <?php else: ?>
            <a href="/navbar/scoreboard.php" class="btn-x ghost">View scoreboard</a>
          <?php endif; ?>
        </div>
        <ul class="hero-trust">
          <li><i class="bi bi-check-circle-fill"></i> Free forever</li>
          <li><i class="bi bi-check-circle-fill"></i> Nothing to install</li>
          <li><i class="bi bi-check-circle-fill"></i> Legal to hack</li>
        </ul>
      </div>

      <div class="visual" aria-hidden="true">
        <div class="win">
          <div class="win-bar">
            <div class="win-dots"><i></i><i></i><i></i></div>
            <div class="win-url">shop.pwnedbox.site/search?q=<b>&lt;img src=x onerror=alert(1)&gt;</b></div>
          </div>
          <div class="win-body">
            <div class="sk-nav"><span class="sk-logo"></span><span class="sk-links"><i></i><i></i><i></i></span></div>
            <div class="sk-search">&lt;img src=x onerror=alert(1)&gt;</div>
            <div class="sk-grid"><i></i><i></i><i></i></div>
            <div class="alert-pop"><small>shop.pwnedbox.site says</small><b>1</b><span><i>OK</i></span></div>
          </div>
        </div>
        <div class="float toast-x">
          <span class="ok"><i class="bi bi-check2"></i></span>
          <div><strong>Lab solved</strong><small>Reflected XSS · <b>+20 pts</b></small></div>
        </div>
        <div class="float report-x">
          <div class="file"><i class="bi bi-github"></i> reports / reflected-xss.md</div>
          <div><span class="h">## Description</span></div>
          <div>The <span class="k">q</span> parameter is reflected</div>
          <div>without encoding.</div>
          <div><span class="h">## Impact</span></div>
          <div>Session theft, account takeover.</div>
        </div>
      </div>
    </div>
  </section>

  <!-- Stats -->
  <section class="stats" aria-label="KrazePlanet Labs in numbers">
    <div class="wrap">
      <dl>
        <div class="stat"><dt><?= number_format($labCount) ?></dt><dd>Hands-on labs across web and API security</dd></div>
        <div class="stat"><dt><?= number_format($realCount) ?></dt><dd>Labs rebuilt from real, public bug bounty reports</dd></div>
        <div class="stat"><dt><?= $typeCount ?></dt><dd>Vulnerability types, from XSS to BOLA</dd></div>
        <div class="stat"><dt><?= number_format($easyCount) ?></dt><dd>Easy labs to start with, no experience needed</dd></div>
      </dl>
    </div>
  </section>

  <!-- Mission -->
  <section class="sec">
    <div class="wrap sec-grid">
      <div class="sec-head">
        <div class="sec-label"><span>01</span> / Why we exist</div>
        <h2>Practice on bugs that really happen.</h2>
      </div>
      <div>
        <p class="mission-lead">Reading about vulnerabilities only gets you so far. <span class="dim">You learn security by finding bugs yourself, on sites that behave like the real ones, where breaking things is the whole point.</span></p>
        <div class="pillars">
          <div class="pillar"><i class="bi bi-bullseye"></i><h3>Real-world bugs</h3><p><?= $realCount ?> labs are rebuilt from public bug bounty reports, so you practice what companies actually pay for.</p></div>
          <div class="pillar"><i class="bi bi-shield-check"></i><h3>Safe and legal</h3><p>Every lab is built to be attacked. Hack as hard as you like without putting a real company or user at risk.</p></div>
          <div class="pillar"><i class="bi bi-journal-code"></i><h3>Report like a pro</h3><p>Finding the bug is half the job. You write a report for each lab, and the reports become your portfolio on GitHub.</p></div>
          <div class="pillar"><i class="bi bi-gift"></i><h3>Free for everyone</h3><p>No paywall, no trial and no credit card. Open a lab and start, wherever you are in your journey.</p></div>
        </div>
      </div>
    </div>
  </section>

  <!-- Tracks -->
  <section class="sec">
    <div class="wrap sec-grid">
      <div class="sec-head">
        <div class="sec-label"><span>02</span> / What you'll practice</div>
        <h2>Two tracks. One account.</h2>
        <p>Start with classic web app bugs, then move on to the APIs behind every modern app. Progress and points are shared.</p>
      </div>
      <div>
        <?php foreach ($tracks as $key => $t): $d = $t['diff']; $sum = max(1, array_sum($d)); $top = array_slice($t['sizes'], 0, 8, true); ?>
          <div class="track" style="--tc: <?= $e($t['accent']) ?>">
            <div class="track-top">
              <div class="track-id">
                <span class="track-ico"><i class="bi <?= $e($t['icon']) ?>"></i></span>
                <div>
                  <h3><?= $e($t['name']) ?></h3>
                  <div class="track-meta"><?= $t['labs'] ?> labs · <?= $t['types'] ?> vulnerability types</div>
                </div>
              </div>
              <a class="link-x" href="<?= $e($t['url']) ?>">Browse <?= $e($t['nav']) ?> <i class="bi bi-arrow-right"></i></a>
            </div>
            <p class="track-desc"><?= $key === 'api'
              ? 'Real APIs with real docs, organized by the OWASP API Security Top 10. Break object-level authorization, forge tokens, abuse business flows and more.'
              : 'Shops, banks, social networks and admin portals. Hunt the bugs that bug bounty programs pay for most, from XSS and SQL injection to SSRF and account takeover.' ?></p>
            <div class="diff">
              <div class="diff-bar" role="img" aria-label="Difficulty: <?= $d['easy'] ?> easy, <?= $d['medium'] ?> medium, <?= $d['hard'] ?> hard">
                <?php foreach ($d as $lvl => $n): if (!$n) continue; ?><i style="width: <?= round($n / $sum * 100, 2) ?>%; background: var(--<?= $lvl ?>)"></i><?php endforeach; ?>
              </div>
              <div class="diff-key">
                <?php foreach ($d as $lvl => $n): if (!$n) continue; ?><span style="--c: var(--<?= $lvl ?>)"><?= $n ?> <?= $lvl ?></span><?php endforeach; ?>
              </div>
            </div>
            <ul class="cats">
              <?php foreach ($top as $name => $n): ?><li><span><?= $e($shortCat($name)) ?></span><b><?= $n ?></b></li><?php endforeach; ?>
            </ul>
            <?php if ($t['types'] > count($top)): ?>
              <div class="track-more"><a class="link-x" href="<?= $e($t['url']) ?>">See all <?= $t['types'] ?> types <i class="bi bi-arrow-right"></i></a></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <!-- How it works -->
  <section class="sec">
    <div class="wrap sec-grid">
      <div class="sec-head">
        <div class="sec-label"><span>03</span> / How it works</div>
        <h2>From first lab to the scoreboard.</h2>
        <p>Every lab runs in your browser on its own website. No setup, no VPN, no downloads.</p>
      </div>
      <div>
        <ol class="steps">
          <li class="step"><span class="step-n">01</span><div><h3>Pick a lab</h3><p>Filter by vulnerability type and difficulty. New to security? Start with an <strong>Easy</strong> lab.</p></div></li>
          <li class="step"><span class="step-n">02</span><div><h3>Find and exploit the bug</h3><p>Explore the site like an attacker would. Stuck? Every lab has a <strong>Solution</strong> in its <strong>⋯</strong> menu.</p></div></li>
          <li class="step"><span class="step-n">03</span><div><h3>Write the report</h3><p>Click <strong>Write Report</strong> and describe the bug, the steps and the impact. You'll need to <a href="/navbar/profile.php?tab=settings#github">add your GitHub username</a> first.</p></div></li>
          <li class="step"><span class="step-n">04</span><div><h3>Earn points and climb</h3><p>Mark the lab <strong>Solved</strong> to earn points and move up the <a href="/navbar/scoreboard.php">scoreboard</a>, all time and every month.</p></div></li>
        </ol>
        <div class="score" aria-label="Points per lab">
          <div style="--c: var(--easy)"><small>Easy</small><b>20<i>pts</i></b></div>
          <div style="--c: var(--medium)"><small>Medium</small><b>50<i>pts</i></b></div>
          <div style="--c: var(--hard)"><small>Hard</small><b>100<i>pts</i></b></div>
          <div style="--c: var(--secure)"><small>Secure</small><b>150<i>pts</i></b></div>
        </div>
        <p class="score-note">Points per solved lab. Interview quizzes add <?= KP_IV_POINTS ?> points per correct answer.</p>
      </div>
    </div>
  </section>

  <!-- Ecosystem -->
  <section class="sec" id="interview-prep">
    <div class="wrap sec-grid">
      <div class="sec-head">
        <div class="sec-label"><span>04</span> / Beyond the labs</div>
        <h2>Everything you need to get hired.</h2>
        <p>Labs build the skill. These help you prove it.</p>
      </div>
      <div>
        <ul class="eco">
          <li>
            <a href="/navbar/interview.php">
              <span class="bi-lg"><i class="bi bi-mortarboard"></i></span>
              <div>
                <h3>Interview Prep <span class="tag"><?= $ivRoles ?> roles</span><span class="tag"><?= KP_IV_DURATION / 60 ?> min quizzes</span></h3>
                <p>Pick the security role you're applying for and take a timed quiz on the questions interviewers ask. Score <?= KP_IV_PASS_PCT ?>% to pass and earn the badge.</p>
              </div>
              <i class="bi bi-arrow-right go"></i>
            </a>
          </li>
          <li>
            <a href="https://academy.krazeplanet.com" target="_blank" rel="noopener noreferrer">
              <span class="bi-lg"><i class="bi bi-play-btn"></i></span>
              <div><h3>Courses <span class="tag">KrazePlanet Academy</span></h3><p>Learn web and API security step by step, then come back and practice it here.</p></div>
              <i class="bi bi-arrow-up-right go"></i>
            </a>
          </li>
          <li>
            <a href="https://kzctf.com" target="_blank" rel="noopener">
              <span class="bi-lg"><i class="bi bi-flag"></i></span>
              <div><h3>CTF <span class="tag">kzctf.com</span></h3><p>Put your skills to the test: capture the flags and see how you rank.</p></div>
              <i class="bi bi-arrow-up-right go"></i>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </section>

  <!-- Nightly update -->
  <section class="sec" id="updates">
    <div class="wrap sec-grid">
      <div class="sec-head">
        <div class="sec-label"><span>05</span> / Updates</div>
        <h2>Fresh labs every night.</h2>
        <p>New labs and fixes go live once a day, at 04:00 Berlin time (Europe/Berlin).</p>
      </div>
      <div>
        <div class="score times" aria-label="Daily update time">
          <div><small>Berlin</small><b><?= $nextUpdate->format('H:i') ?><i><?= $nextUpdate->format('T') ?></i></b></div>
          <div><small>India</small><b><?= $nextUpdateIn->format('H:i') ?><i>IST</i></b></div>
          <div id="updLocal" hidden><small>Your time</small><b><span></span><i></i></b></div>
        </div>
        <div class="pillars">
          <div class="pillar"><i class="bi bi-arrow-repeat"></i><h3>Web labs start clean</h3><p>Accounts, uploads and other changes you made inside a web lab are deleted. Save your notes and proof before the update.</p></div>
          <div class="pillar"><i class="bi bi-person-check"></i><h3>Your progress stays</h3><p>Your KrazePlanet account, solved labs and points are not touched. Labs can be unavailable for a short time during the update.</p></div>
        </div>
      </div>
    </div>
  </section>
  <script>
    (function () {
      const box = document.getElementById('updLocal'), next = new Date(<?= $nextUpdate->getTimestamp() * 1000 ?>);
      box.querySelector('span').textContent = next.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
      box.querySelector('i').textContent = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
      box.hidden = false;
    })();
  </script>

  <!-- FAQ -->
  <section class="sec">
    <div class="wrap sec-grid">
      <div class="sec-head">
        <div class="sec-label"><span>06</span> / FAQ</div>
        <h2>Questions, answered.</h2>
        <p>Something else? <a href="/navbar/contact.php">Contact us</a>.</p>
      </div>
      <div class="faq">
        <details open>
          <summary>Is KrazePlanet Labs really free?</summary>
          <p class="ans">Yes. Every lab is free to play, and creating an account is free too. You need an account to open a lab, save progress and earn points.</p>
        </details>
        <details>
          <summary>Do I need experience to start?</summary>
          <p class="ans">No. There are <?= $easyCount ?> Easy labs made for beginners, and every lab has a Solution in its ⋯ menu if you get stuck. Read it, understand the bug, then try the next one on your own.</p>
        </details>
        <details>
          <summary>Is it legal to hack these sites?</summary>
          <p class="ans">Yes. The labs are built to be attacked, so you have permission. Only use these skills on our labs and on bug bounty programs that invite you. <strong>Never test a real website without permission.</strong></p>
        </details>
        <details>
          <summary>Why do I need a GitHub username?</summary>
          <p class="ans">Your lab reports are saved on GitHub. That keeps your write-ups in one place and turns them into a public portfolio you can show to employers.</p>
        </details>
        <details>
          <summary>A lab website won't load. What now?</summary>
          <p class="ans">Our labs run on several domains. If one is down, use another from the <a href="<?= $e($labsHub) ?>" target="_blank" rel="noopener">list of domains</a>. Your account and progress are synced on all of them.</p>
        </details>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="cta">
    <div class="wrap">
      <h2>Your first bug is waiting.</h2>
      <p>Pick an Easy lab, find the bug, and get your name on the scoreboard.</p>
      <div class="hero-cta">
        <a href="/web.php" class="btn-x primary">Start hacking for free <i class="bi bi-arrow-right"></i></a>
        <?php if (!$loggedIn): ?><a href="<?= $e($signupUrl) ?>" class="btn-x ghost">Create an account</a><?php endif; ?>
      </div>
    </div>
  </section>

</main>

<?php @include_once __DIR__ . '/../footer/footer.php'; ?>
</body>
</html>
