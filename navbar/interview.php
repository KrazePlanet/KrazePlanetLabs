<?php
// interview.php - Interview Prep. Without ?track: pick a job role. With
// ?track=<slug>: that role's quiz lobby, the timed MCQ test (one question
// at a time with a question palette), and the result, shown the same way.
// The central login server keeps the clock and the 7-day retry rule; grading
// happens on this server (config/interview.php).
require_once __DIR__ . '/../config/interview.php';
startKrazeSession();
header('Cache-Control: no-store');

$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$loggedIn = krazeLoggedIn();
$csrf = $loggedIn ? krazeIvCsrf() : '';
$err = $_GET['err'] ?? '';
$track = krazeIvTrack($_GET['track'] ?? '');
$slug = $track['slug'] ?? '';
$trackUrl = fn($s) => '/navbar/interview.php?track=' . rawurlencode($s);

// Dates are shown in the student's own timezone by JS; UTC is the fallback.
$when = fn($ts) => '<time data-ts="' . (int)$ts . '">' . gmdate('j M Y, H:i', (int)$ts) . ' UTC</time>';
$whenDay = fn($ts) => '<time data-ts="' . (int)$ts . '" data-fmt="day">' . gmdate('j M Y', (int)$ts) . '</time>';
$letters = range('A', 'J');
$mmss = fn($s) => sprintf('%d:%02d', intdiv(max(0, (int)$s), 60), max(0, (int)$s) % 60);

if ($track) {
    $bank = krazeIvBank($slug);
    $allQ = krazeIvBank($slug, true); // live + retired: to show attempts that used retired questions
    $state =$loggedIn && $bank ? krazeIvState($slug) : null;
    $serverError = $state !== null && empty($state['success']);
    $attempt = $state['attempt'] ?? null;
    $passed = $state['passed'] ?? null;
    $retryAt = $state['retry_at'] ?? null;
    $inProgress = $attempt && $attempt['submitted_at'] === null;
    $finished = $attempt && $attempt['submitted_at'] !== null;
    $total = krazeIvPaperSize($slug);
    $modules = array_values(array_unique(array_filter(array_column($bank, 'module'))));
    $color = $track['color'] ?? '#a78bfa';
} else {
    // Role picker: each role's size and, for signed-in students, their status.
    $cards = [];
    foreach (krazeIvTracks() as $s => $t) {
        $n = krazeIvPaperSize($s);
        $st = $loggedIn && $n ? krazeIvCall($s, 'interview_state') : null;
        $status = !$n ? 'soon' : 'open';
        $last = null;
        if (!empty($st['success'])) {
            $a = $st['attempt'] ?? null;
            if ($a && $a['submitted_at'] !== null) $last = (int)round($a['score'] * 100 / max(1, $a['total']));
            if ($a && $a['submitted_at'] === null && $a['remaining'] > -15) $status = 'running';
            elseif (!empty($st['retry_at'])) $status = 'locked';
            elseif (!empty($st['passed'])) $status = 'passed';
        }
        $mods = count(array_unique(array_filter(array_column(krazeIvBank($s), 'module'))));
        $cards[] = $t + ['slug' => $s, 'n' => $n, 'bank' => count(krazeIvBank($s)), 'mods' => $mods, 'status' => $status, 'last' => $last, 'retry_at' => $st['retry_at'] ?? null];
    }
}

// Difficulty as three bars, like the academy course cards.
function ivLevel($level) {
    $n = ['beginner' => 1, 'intermediate' => 2, 'advanced' => 3][strtolower((string)$level)] ?? 0;
    $cls = ['', 'lv1', 'lv2', 'lv3'][$n];
    return '<span class="iv-level ' . $cls . '" aria-hidden="true"><i></i><i></i><i></i></span>';
}

// Score ring (SVG donut).
// $mark (percent) draws a small tick on the ring, e.g. the pass mark.
function ivRing($pct, $color, $size = 150, $label = '', $mark = null) {
    $pct = max(0, min(100, $pct));
    $r = 52; $c = 2 * M_PI * $r; $off = $c * (1 - $pct / 100);
    $svg = '<svg class="iv-ring" viewBox="0 0 120 120" width="' . $size . '" height="' . $size . '" aria-hidden="true">'
        . '<circle cx="60" cy="60" r="' . $r . '" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="10"/>';
    // A round cap on a tiny arc looks like a stray dot, so small scores get a flat end.
    if ($pct > 0) $svg .= '<circle cx="60" cy="60" r="' . $r . '" fill="none" stroke="' . $color . '" stroke-width="10" stroke-linecap="' . ($pct >= 6 ? 'round' : 'butt') . '" stroke-dasharray="' . round($c, 2) . '" stroke-dashoffset="' . round($off, 2) . '" transform="rotate(-90 60 60)"/>';
    if ($mark !== null) {
        $a = deg2rad($mark * 3.6);
        $x = fn($rr) => round(60 + $rr * sin($a), 2);
        $y = fn($rr) => round(60 - $rr * cos($a), 2);
        $svg .= '<line x1="' . $x(44) . '" y1="' . $y(44) . '" x2="' . $x(58.5) . '" y2="' . $y(58.5) . '" stroke="#e2e8f0" stroke-width="2.5" stroke-linecap="round"/>';
    }
    return $svg
        . '<text x="60" y="' . ($label ? 60 : 68) . '" text-anchor="middle" class="iv-ring-num">' . (int)$pct . '%</text>'
        . ($label ? '<text x="60" y="80" text-anchor="middle" class="iv-ring-lbl">' . $label . '</text>' : '')
        . '</svg>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $track ? $e($track['title']) . ' Interview Quiz' : 'Interview Prep' ?> - KrazePlanet Labs</title>
  <meta name="description" content="Timed multiple-choice interview quizzes for security job roles: Web Application Pentester and SOC Analyst.">
  <link rel="icon" type="image/png" href="https://krazeplanet.com/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    :root { --card: #0c1426; --card2: #101a30; --line: rgba(255,255,255,0.08); --text: #e2e8f0; --body: #b4c0d3; --muted: #8394ab; --accent: #38bdf8; --violet: #8b7cf6; --ok: #34d399; --bad: #f87171; --warn: #fbbf24; }
    body { color: var(--body); font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; flex-direction: column; }
    .iv { max-width: 1180px; padding-top: 2.5rem; padding-bottom: 5rem; }
    .iv a { color: var(--accent); text-decoration: none; }
    .iv h1, .iv h2, .iv h3 { font-family: 'Outfit', sans-serif; color: #fff; }
    .iv-card { background: var(--card); border: 1px solid var(--line); border-radius: 18px; padding: 24px; }
    .iv-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; font-size: 0.95rem; font-weight: 600; border-radius: 12px; padding: 11px 22px; border: 1px solid transparent; cursor: pointer; text-decoration: none !important; transition: background .15s, border-color .15s, transform .1s, box-shadow .15s; white-space: nowrap; }
    .iv-btn:active { transform: translateY(1px); }
    .iv-btn-primary { background: linear-gradient(135deg, #7c6cf2, #5b4ee0); color: #fff !important; box-shadow: 0 8px 24px -10px rgba(124,108,242,0.8); }
    .iv-btn-primary:hover { background: linear-gradient(135deg, #8b7cf6, #6a5df0); }
    .iv-btn-ghost { color: #e2e8f0 !important; border-color: rgba(255,255,255,0.14); background: rgba(255,255,255,0.03); }
    .iv-btn-ghost:hover { border-color: rgba(255,255,255,0.32); background: rgba(255,255,255,0.06); }
    .iv-btn-ok { background: #10b981; color: #04210f !important; }
    .iv-btn-ok:hover { background: #34d399; }
    .iv-btn-lg { padding: 14px 28px; font-size: 1.02rem; }
    .iv-btn[disabled] { opacity: .45; pointer-events: none; }
    .iv-pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 11px; border-radius: 999px; font-weight: 600; font-size: 0.78rem; white-space: nowrap; border: 1px solid; }
    .iv-pill.pass { background: rgba(52,211,153,0.12); color: var(--ok); border-color: rgba(52,211,153,0.35); }
    .iv-pill.fail { background: rgba(248,113,113,0.1); color: var(--bad); border-color: rgba(248,113,113,0.3); }
    .iv-pill.run { background: rgba(251,191,36,0.1); color: var(--warn); border-color: rgba(251,191,36,0.3); }
    .iv-pill.soon { background: rgba(255,255,255,0.05); color: var(--muted); border-color: var(--line); }
    .iv-pill.new { background: rgba(56,189,248,0.1); color: #7dd3fc; border-color: rgba(56,189,248,0.3); }
    .iv-alert { border: 1px solid rgba(248,113,113,0.3); background: rgba(248,113,113,0.08); color: #fecaca; border-radius: 12px; padding: 12px 16px; margin-bottom: 1.5rem; }
    .iv-crumb { display: flex; align-items: center; gap: 8px; font-size: 0.88rem; color: var(--muted); margin-bottom: 1.5rem; }
    .iv-crumb a { color: var(--muted) !important; }
    .iv-crumb a:hover { color: #fff !important; }
    .iv-ring-num { font-family: 'Outfit', sans-serif; font-size: 26px; font-weight: 800; fill: #fff; }
    .iv-ring-lbl { font-size: 10px; fill: var(--muted); font-weight: 600; letter-spacing: .06em; text-transform: uppercase; }

    /* ---------- Role picker ---------- */
    .iv-page-head { margin-bottom: 1.75rem; }
    .iv-page-head h1 { font-size: 2.2rem; font-weight: 800; letter-spacing: -.6px; margin: 0 0 6px; }
    .iv-page-head p { margin: 0; color: var(--muted); font-size: 1rem; }
    /* Cards keep one size (like the academy's course cards) however many roles there are */
    .iv-roles { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 370px)); gap: 20px; }
    .iv-role { --c: #a78bfa; display: flex; flex-direction: column; background: var(--card); border: 1px solid var(--line); border-radius: 20px; overflow: hidden; color: var(--body) !important; transition: border-color .2s, transform .2s, box-shadow .2s; }
    .iv-role:hover { border-color: color-mix(in srgb, var(--c) 55%, transparent); transform: translateY(-4px); box-shadow: 0 20px 40px -24px color-mix(in srgb, var(--c) 70%, transparent); }
    .iv-role-cover { position: relative; aspect-ratio: 16 / 10; padding: 14px; display: flex; align-items: flex-start; justify-content: space-between; overflow: hidden;
      background: radial-gradient(circle at 50% 50%, color-mix(in srgb, var(--c) 45%, transparent), transparent 62%), linear-gradient(160deg, color-mix(in srgb, var(--c) 45%, #0b1020), color-mix(in srgb, var(--c) 14%, #060912)); }
    .iv-mascot { position: absolute; left: 50%; top: 8%; height: 88%; aspect-ratio: 1; transform: translateX(-50%); filter: drop-shadow(0 10px 16px rgba(0,0,0,.45)); transition: transform .4s ease; pointer-events: none; }
    .iv-role:hover .iv-mascot { transform: translateX(-50%) translateY(-6px) scale(1.04); }
    .iv-role-cover .iv-course { color: color-mix(in srgb, var(--c) 45%, white); background: rgba(5,8,16,.55); border-color: color-mix(in srgb, var(--c) 50%, transparent); font-family: 'JetBrains Mono', ui-monospace, monospace; border-radius: 999px; }
    .iv-role-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 14px; font-size: 0.8rem; color: var(--muted); margin-bottom: 10px; }
    .iv-role-meta > span { display: inline-flex; align-items: center; gap: 7px; }
    .iv-role-meta > span + span { padding-left: 14px; border-left: 1px solid var(--line); }
    .iv-level { display: inline-flex; gap: 2px; }
    .iv-level i { width: 4px; height: 11px; border-radius: 1px; background: rgba(255,255,255,0.16); }
    .iv-level.lv1 i:nth-child(1) { background: #34d399; }
    .iv-level.lv2 i:nth-child(-n+2) { background: #fbbf24; }
    .iv-level.lv3 i { background: #f87171; }
    .iv-role-cover::after { content: ''; position: absolute; inset: 0; background-image: radial-gradient(rgba(255,255,255,0.12) 1px, transparent 1px); background-size: 16px 16px; mask-image: linear-gradient(120deg, transparent 30%, #000); pointer-events: none; }
    .iv-role-icon { position: absolute; left: 22px; bottom: -26px; z-index: 1; width: 60px; height: 60px; border-radius: 16px; display: grid; place-items: center; font-size: 1.7rem; color: #fff; background: var(--c); box-shadow: 0 10px 24px -8px var(--c), 0 0 0 5px var(--card); }
    .iv-role-cover .iv-pill { position: relative; z-index: 1; margin-left: auto; backdrop-filter: blur(6px); }
    .iv-role-cover .iv-course { position: relative; z-index: 1; }
    .iv-course { display: inline-block; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em; color: #fff; background: rgba(0,0,0,0.28); border: 1px solid rgba(255,255,255,0.18); border-radius: 7px; padding: 3px 9px; }
    .iv-role-body { padding: 18px 22px 22px; display: flex; flex-direction: column; flex-grow: 1; }
    .iv-role h3 { font-size: 1.2rem; font-weight: 700; line-height: 1.3; margin: 0 0 8px; }
    .iv-mascot { z-index: 1; }
    .iv-role-cover .iv-pill, .iv-role-cover .iv-course { z-index: 2; }
    .iv-role p { font-size: 0.92rem; line-height: 1.55; color: var(--muted); margin: 0 0 18px; flex-grow: 1; }
    .iv-role-stats { display: grid; grid-template-columns: repeat(3, 1fr); border: 1px solid var(--line); border-radius: 14px; margin-bottom: 18px; }
    .iv-role-stats div { text-align: center; padding: 10px 4px; }
    .iv-role-stats div + div { border-left: 1px solid var(--line); }
    .iv-role-stats b { display: block; font-family: 'Outfit', sans-serif; font-size: 1.1rem; color: #fff; }
    .iv-role-stats small { font-size: 0.74rem; color: var(--muted); }
    .iv-role .iv-btn { width: 100%; }
    .iv-role-btn { background: var(--c); color: #0b1020 !important; font-weight: 700; }
    .iv-role-btn:hover { filter: brightness(1.12); }
    .iv-role.is-soon { opacity: .75; }
    .iv-role.is-soon:hover { transform: none; box-shadow: none; border-color: var(--line); }
    .iv-role.is-soon .iv-role-icon { filter: grayscale(.4); }

    /* ---------- Lobby ---------- */
    .iv-lobby { display: grid; grid-template-columns: 1.35fr 1fr; gap: 20px; align-items: start; }
    .iv-lobby-head { --c: #a78bfa; position: relative; overflow: hidden; border-radius: 20px; padding: 32px; background: linear-gradient(135deg, color-mix(in srgb, var(--c) 30%, #0c1426), #0c1426 70%); border: 1px solid color-mix(in srgb, var(--c) 30%, transparent); }
    .iv-lobby-head .iv-role-icon { position: static; box-shadow: 0 10px 24px -8px var(--c); margin-bottom: 18px; }
    .iv-lobby-head h1 { font-size: 1.85rem; font-weight: 800; letter-spacing: -.5px; line-height: 1.2; margin: 0; }
    .iv-lobby-top { display: flex; align-items: center; gap: 20px; margin-bottom: 18px; }
    .iv-lobby-art { flex: none; width: 112px; height: 112px; border-radius: 20px; display: grid; place-items: center; overflow: hidden;
      background: radial-gradient(circle at 50% 45%, color-mix(in srgb, var(--c) 45%, transparent), transparent 70%), linear-gradient(160deg, color-mix(in srgb, var(--c) 45%, #0b1020), color-mix(in srgb, var(--c) 14%, #060912));
      border: 1px solid color-mix(in srgb, var(--c) 35%, transparent); }
    .iv-lobby-art img { width: 92%; height: 92%; filter: drop-shadow(0 6px 10px rgba(0,0,0,.4)); }
    .iv-code { font-family: 'JetBrains Mono', ui-monospace, monospace; font-weight: 700; font-size: 0.72rem; color: color-mix(in srgb, var(--c) 45%, white); border: 1px solid color-mix(in srgb, var(--c) 50%, transparent); background: rgba(5,8,16,.4); border-radius: 999px; padding: 2px 9px; }
    @media (max-width: 700px) { .iv-lobby-top { flex-direction: column; align-items: flex-start; } .iv-lobby-art { width: 88px; height: 88px; } }
    .iv-lobby-head p { color: #c3cddb; line-height: 1.6; margin: 0; }
    .iv-chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 18px; }
    .iv-chip { font-size: 0.8rem; color: #dbe3ee; background: rgba(255,255,255,0.06); border: 1px solid var(--line); border-radius: 999px; padding: 4px 12px; }
    .iv-tiles { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; margin-top: 20px; }
    .iv-tile { background: rgba(255,255,255,0.03); border: 1px solid var(--line); border-radius: 14px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
    .iv-tile i { font-size: 1.3rem; color: var(--c, #a78bfa); }
    .iv-tile b { display: block; font-family: 'Outfit', sans-serif; font-size: 1.2rem; color: #fff; line-height: 1.1; }
    .iv-tile small { color: var(--muted); font-size: 0.8rem; }
    .iv-rules { list-style: none; margin: 0 0 22px; padding: 0; }
    .iv-rules li { display: flex; gap: 12px; padding: 10px 0; border-bottom: 1px dashed var(--line); font-size: 0.93rem; line-height: 1.5; }
    .iv-rules li:last-child { border-bottom: 0; }
    .iv-rules i { color: #a78bfa; font-size: 1.05rem; margin-top: 1px; }
    .iv-start .iv-btn { width: 100%; }
    .iv-start h2 { font-size: 1.25rem; margin: 0 0 14px; }

    /* ---------- Quiz in progress ---------- */
    .iv-quiz { display: grid; grid-template-columns: minmax(0,1fr) 320px; gap: 20px; align-items: start; }
    .iv-qhead { display: flex; align-items: center; gap: 16px; margin-bottom: 16px; }
    .iv-qhead .iv-qhead-art { width: 64px; height: 64px; border-radius: 16px; flex: none; }
    .iv-qhead .iv-role-icon.iv-qhead-art { position: static; box-shadow: none; }
    .iv-qhead-main { min-width: 0; }
    .iv-qhead .iv-role-meta { margin-bottom: 6px; }
    .iv-qhead h1 { font-size: 1.45rem; font-weight: 800; letter-spacing: -.3px; line-height: 1.25; margin: 0; }
    .iv-prog { display: flex; justify-content: space-between; align-items: baseline; gap: 10px; font-size: .85rem; color: var(--muted); margin-bottom: 8px; }
    .iv-prog b { color: #fff; font-family: 'Outfit', sans-serif; font-size: 1rem; }
    .iv-bar { height: 6px; background: rgba(255,255,255,0.07); border-radius: 99px; overflow: hidden; margin-bottom: 20px; }
    .iv-mtimer { display: none; position: sticky; top: var(--kp-nav-h, 64px); z-index: 20; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 12px; padding: 9px 14px; border-radius: 12px; background: rgba(12,20,38,.96); border: 1px solid var(--line); backdrop-filter: blur(8px); font-size: .88rem; color: var(--muted); }
    .iv-mtimer b { font-family: 'Outfit', sans-serif; font-size: 1.1rem; color: #fff; font-variant-numeric: tabular-nums; }
    .iv-mtimer b.low { color: var(--bad); }
    .iv-mtimer a { color: #c4bbff !important; font-weight: 600; font-size: .84rem; }
    .iv-qfacts { margin: 16px 0 0; padding-top: 14px; border-top: 1px solid var(--line); display: grid; gap: 8px; font-size: .84rem; }
    .iv-qfacts div { display: flex; justify-content: space-between; gap: 10px; }
    .iv-qfacts dt { color: var(--muted); font-weight: 500; }
    .iv-qfacts dd { margin: 0; color: #e2e8f0; font-weight: 600; text-align: right; }
    @media (max-width: 700px) { .iv-qhead h1 { font-size: 1.2rem; } .iv-qhead .iv-qhead-art { width: 52px; height: 52px; } }
    .iv-bar span { display: block; height: 100%; width: 0; background: linear-gradient(90deg, #8b7cf6, #38bdf8); border-radius: 99px; transition: width .3s ease; }
    .iv-q { display: none; background: var(--card); border: 1px solid var(--line); border-radius: 20px; padding: 28px; animation: ivIn .25s ease; }
    .iv-q.is-current { display: block; }
    @keyframes ivIn { from { opacity: 0; transform: translateX(12px); } to { opacity: 1; transform: none; } }
    .iv-q-meta { display: flex; align-items: center; justify-content: space-between; gap: 10px; margin-bottom: 14px; }
    .iv-q-num { font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 0.95rem; color: #c4bbff; }
    .iv-q-num span { color: var(--muted); font-weight: 600; }
    .iv-q-mod { font-size: 0.78rem; color: var(--muted); background: rgba(255,255,255,0.04); border: 1px solid var(--line); border-radius: 999px; padding: 3px 10px; }
    .iv-q-text { color: #fff; font-family: 'Outfit', sans-serif; font-weight: 600; font-size: 1.35rem; line-height: 1.45; margin-bottom: 22px; white-space: pre-wrap; }
    .iv-opts { display: grid; gap: 12px; }
    .iv-opt { position: relative; display: flex; gap: 14px; align-items: center; padding: 14px 16px; border: 1.5px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); border-radius: 14px; cursor: pointer; color: #d5deea; font-size: 1rem; line-height: 1.45; transition: border-color .12s, background .12s, transform .08s; }
    .iv-opt:hover { border-color: rgba(139,124,246,0.55); background: rgba(139,124,246,0.06); }
    .iv-opt input { position: absolute; opacity: 0; pointer-events: none; }
    .iv-opt-l { flex: none; width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; font-family: 'Outfit', sans-serif; font-weight: 700; color: #c4bbff; background: rgba(139,124,246,0.12); border: 1px solid rgba(139,124,246,0.3); transition: all .12s; }
    .iv-opt:has(input:checked) { border-color: #8b7cf6; background: rgba(139,124,246,0.14); color: #fff; }
    .iv-opt:has(input:checked) .iv-opt-l { background: #8b7cf6; color: #fff; border-color: #8b7cf6; }
    .iv-opt:has(input:focus-visible) { outline: 2px solid #38bdf8; outline-offset: 2px; }
    .iv-opt-check { margin-left: auto; color: #a78bfa; font-size: 1.2rem; opacity: 0; transition: opacity .12s; }
    .iv-opt:has(input:checked) .iv-opt-check { opacity: 1; }
    .iv-nav { display: flex; align-items: center; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
    .iv-nav .spacer { flex: 1; }
    /* Sticky sidebar that always fits the window: the question grid shrinks (and scrolls) so nothing below it is cut off */
    .iv-side { position: sticky; top: calc(var(--kp-nav-h, 70px) + 16px); display: flex; flex-direction: column; gap: 14px; max-height: calc(100vh - var(--kp-nav-h, 70px) - 100px); }
    .iv-side > * { flex: none; }
    .iv-side > .iv-card { padding: 18px 20px; }
    .iv-mini { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 14px; }
    .iv-mini div { background: rgba(255,255,255,0.03); border: 1px solid var(--line); border-radius: 10px; padding: 7px 10px; text-align: center; }
    .iv-mini b { display: block; font-family: 'Outfit', sans-serif; font-size: 1.15rem; color: #fff; line-height: 1.2; }
    .iv-mini b.c-ok { color: var(--ok); } .iv-mini b.c-bad { color: var(--bad); }
    .iv-mini small { font-size: .72rem; color: var(--muted); }
    .iv-side > .iv-pal-card { flex: 0 1 auto; min-height: 0; display: flex; flex-direction: column; }
    .iv-pal-card .iv-pal { flex: 0 1 auto; min-height: 84px; }
    .iv-clock { display: flex; align-items: center; gap: 16px; }
    .iv-clock svg { flex: none; }
    .iv-clock-ring { transition: stroke-dashoffset 1s linear, stroke .3s; }
    .iv-timer { font-family: 'Outfit', sans-serif; font-size: 2rem; font-weight: 800; color: #fff; font-variant-numeric: tabular-nums; line-height: 1; }
    .iv-timer.low { color: var(--bad); animation: ivPulse 1s infinite; }
    @keyframes ivPulse { 50% { opacity: .55; } }
    .iv-clock small { color: var(--muted); font-size: 0.82rem; }
    .iv-pal-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 12px; }
    .iv-pal-head h2 { font-size: 1rem; margin: 0; }
    .iv-pal-head small { color: var(--muted); }
    .iv-pal { display: grid; grid-template-columns: repeat(auto-fill, minmax(36px, 1fr)); gap: 6px; max-height: 300px; overflow-y: auto; padding: 3px 8px 16px 3px; margin: -3px -8px -3px -3px; scrollbar-width: thin; scrollbar-color: rgba(255,255,255,0.14) transparent;
      /* soft fade at the bottom edge instead of a hard cut through a row */
      -webkit-mask-image: linear-gradient(to bottom, #000 calc(100% - 20px), transparent); mask-image: linear-gradient(to bottom, #000 calc(100% - 20px), transparent); }
    .iv-pal::-webkit-scrollbar { width: 6px; }
    .iv-pal::-webkit-scrollbar-track { background: transparent; }
    .iv-pal::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.14); border-radius: 99px; }
    .iv-pal button { position: relative; height: 36px; border-radius: 9px; border: 1px solid rgba(255,255,255,0.12); background: rgba(255,255,255,0.03); color: #cbd5e1; font-weight: 600; font-size: 0.85rem; cursor: pointer; transition: all .12s; }
    .iv-pal button:hover { border-color: rgba(139,124,246,0.6); }
    .iv-pal button.done { background: rgba(52,211,153,0.16); border-color: rgba(52,211,153,0.5); color: #a7f3d0; }
    .iv-pal button.current { border-color: #8b7cf6; box-shadow: 0 0 0 1px #8b7cf6, 0 0 12px -2px rgba(139,124,246,0.7); color: #fff; }
    .iv-legend { display: flex; flex-wrap: wrap; gap: 6px 16px; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--line); font-size: 0.78rem; color: var(--muted); }
    .iv-legend span { display: flex; align-items: center; gap: 7px; }
    /* Submit stays quiet while questions are left, so Next is the one main action */
    .iv-submit { color: #6ee7b7 !important; border-color: rgba(52,211,153,0.4); background: rgba(52,211,153,0.06); }
    .iv-submit:hover { border-color: rgba(52,211,153,0.7); background: rgba(52,211,153,0.12); }
    .iv-submit.ready { background: #10b981; border-color: #10b981; color: #04210f !important; box-shadow: 0 8px 24px -10px rgba(16,185,129,0.8); }
    .iv-submit.ready:hover { background: #34d399; }
    .iv-legend i { width: 11px; height: 11px; border-radius: 3px; border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.03); }
    .iv-legend i.done { background: rgba(52,211,153,0.4); border-color: rgba(52,211,153,0.6); }
    .iv-side .iv-btn { width: 100%; }
    .iv-modal { position: fixed; inset: 0; z-index: 2000; display: none; align-items: center; justify-content: center; background: rgba(2,6,16,0.72); backdrop-filter: blur(4px); padding: 16px; }
    .iv-modal.open { display: flex; }
    .iv-modal-box { width: 100%; max-width: 440px; background: var(--card2); border: 1px solid rgba(255,255,255,0.12); border-radius: 20px; padding: 28px; text-align: center; animation: ivPop .2s ease; }
    @keyframes ivPop { from { transform: scale(.95); opacity: 0; } to { transform: none; opacity: 1; } }
    .iv-modal-box .bi-send-check { font-size: 2.4rem; color: #a78bfa; }
    .iv-modal-box h2 { font-size: 1.4rem; margin: 10px 0 6px; }
    .iv-modal-box p { color: var(--muted); margin: 0 0 18px; }
    .iv-sum { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 20px; }
    .iv-sum div { border: 1px solid var(--line); border-radius: 12px; padding: 10px; }
    .iv-sum b { display: block; font-family: 'Outfit', sans-serif; font-size: 1.4rem; }
    .iv-sum small { font-size: 0.76rem; color: var(--muted); }
    .iv-modal-actions { display: flex; gap: 10px; }
    .iv-modal-actions .iv-btn { flex: 1; }

    /* ---------- Result: one question at a time ---------- */
    .iv-review .iv-opt { cursor: default; }
    .iv-review .iv-opt:hover { border-color: rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); }
    .iv-review .iv-opt.ok { border-color: rgba(52,211,153,0.55); background: rgba(52,211,153,0.08); color: #d1fae5; }
    .iv-review .iv-opt.ok .iv-opt-l { background: var(--ok); border-color: var(--ok); color: #04210f; }
    .iv-review .iv-opt.bad { border-color: rgba(248,113,113,0.55); background: rgba(248,113,113,0.08); color: #fee2e2; }
    .iv-review .iv-opt.bad .iv-opt-l { background: var(--bad); border-color: var(--bad); color: #2b0606; }
    .iv-st { display: inline-flex; align-items: center; gap: 5px; font-size: .8rem; font-weight: 700; padding: 3px 10px; border-radius: 999px; border: 1px solid; }
    .iv-st.ok { color: var(--ok); border-color: rgba(52,211,153,0.4); background: rgba(52,211,153,0.08); }
    .iv-st.bad { color: var(--bad); border-color: rgba(248,113,113,0.4); background: rgba(248,113,113,0.08); }
    .iv-st.skip { color: #94a3b8; border-color: rgba(148,163,184,0.3); background: rgba(148,163,184,0.06); }
    .iv-bar-res { position: relative; height: 8px; }
    .iv-bar-res span { background: var(--ok); }
    .iv-bar-res i { position: absolute; top: 0; bottom: 0; width: 2px; background: #e2e8f0; }
    .iv-verdict { font-family: 'Outfit', sans-serif; font-size: 1.5rem; font-weight: 800; line-height: 1.15; }
    .iv-verdict.ok { color: var(--ok); } .iv-verdict.bad { color: var(--bad); }
    .iv-qfacts dd.c-ok { color: var(--ok); } .iv-qfacts dd.c-bad { color: var(--bad); } .iv-qfacts dd.c-pts { color: #fbbf24; }
    .iv-pal button.bad { background: rgba(248,113,113,0.14); border-color: rgba(248,113,113,0.5); color: #fecaca; }
    .iv-legend i.bad { background: rgba(248,113,113,0.4); border-color: rgba(248,113,113,0.6); }
    .iv-review .iv-nav .iv-btn:disabled { opacity: .4; cursor: default; }
    .iv-tag { margin-left: auto; font-size: 0.76rem; font-weight: 700; white-space: nowrap; }
    .iv-tag.ok { color: var(--ok); } .iv-tag.bad { color: var(--bad); }
    .iv-explain { margin-top: 14px; font-size: 0.92rem; color: var(--body); background: rgba(139,124,246,0.07); border: 1px solid rgba(139,124,246,0.2); border-radius: 12px; padding: 12px 14px; line-height: 1.55; }
    .iv-explain b { color: #c4bbff; }

    @media (max-width: 1000px) {
      .iv-roles { grid-template-columns: 1fr 1fr; }
      .iv-quiz, .iv-lobby { grid-template-columns: 1fr; }
      .iv-side { position: static; max-height: none; }
      .iv-mtimer { display: flex; }
      /* Phones: score card, then the question, then the question list */
      .iv-review .iv-side { display: contents; }
      .iv-review .iv-side > * { order: 1; }
      .iv-review .iv-side > .iv-card:first-child { order: -1; }
    }
    @media (max-width: 700px) {
      .iv { padding-top: 1.5rem; }
      .iv-roles { grid-template-columns: 1fr; }
      .iv-q { padding: 20px; }
      .iv-q-text { font-size: 1.15rem; }
      .iv-nav .iv-btn { padding: 10px 14px; }
    }
  </style>
</head>
<body>

<?php @include_once __DIR__ . '/navbar.php'; ?>

<?php if (!$track): /* ======================= ROLE PICKER ======================= */ ?>
<main class="container iv flex-grow-1">
  <header class="iv-page-head">
    <h1>Interview Prep</h1>
    <p>Pick the role you're interviewing for. <?= KP_IV_POINTS ?> points per correct answer. <a href="/navbar/about.php#interview-prep">How it works</a></p>
  </header>

  <div class="iv-roles">
    <?php foreach ($cards as $c): $soon = $c['status'] === 'soon'; ?>
      <<?= $soon ? 'div' : 'a href="' . $e($trackUrl($c['slug'])) . '"' ?> class="iv-role<?= $soon ? ' is-soon' : '' ?>" style="--c: <?= $e($c['color'] ?? '#a78bfa') ?>">
        <div class="iv-role-cover">
          <?php if (!empty($c['emblem'])): ?><img class="iv-mascot" src="<?= $e($c['emblem']) ?>" alt="" loading="lazy"><?php endif; ?>
          <?php if ($c['course']): ?><span class="iv-course"><?= $e($c['course']) ?></span><?php endif; ?>
          <?php if ($c['status'] === 'passed'): ?><span class="iv-pill pass"><i class="bi bi-check-circle-fill"></i> Passed</span>          <?php elseif ($c['status'] === 'running'): ?><span class="iv-pill run"><i class="bi bi-hourglass-split"></i> In progress</span>
          <?php elseif ($c['status'] === 'locked'): ?><span class="iv-pill fail"><i class="bi bi-lock-fill"></i> Retry <?= $whenDay($c['retry_at']) ?></span>
          <?php elseif ($soon): ?><span class="iv-pill soon"><i class="bi bi-clock"></i> Coming soon</span>
          <?php else: ?><span class="iv-pill new">Not attempted</span><?php endif; ?>
          <?php if (empty($c['emblem'])): ?><span class="iv-role-icon"><i class="bi <?= $e($c['icon']) ?>"></i></span><?php endif; ?>
        </div>
        <div class="iv-role-body">
          <div class="iv-role-meta">
            <?php if (!empty($c['level'])): ?><span><?= ivLevel($c['level']) ?> <?= $e($c['level']) ?></span><?php endif; ?>
            <span><i class="bi bi-briefcase"></i> <?= $e($c['title']) ?></span>
          </div>
          <h3><?= $e($c['course_title'] ?? $c['title']) ?></h3>
          <p><?= $e($c['blurb']) ?></p>
          <div class="iv-role-stats">
            <div><b><?= $c['bank'] ?: '–' ?></b><small>Questions</small></div>
            <div><b><?= KP_IV_DURATION / 60 ?>m</b><small>Duration</small></div>
            <div><b><?= KP_IV_PASS_PCT ?>%</b><small>To pass</small></div>
          </div>
          <?php if ($soon): ?>
            <span class="iv-btn iv-btn-ghost" style="pointer-events:none"><i class="bi bi-hourglass"></i> Questions coming soon</span>
          <?php else: ?>
            <span class="iv-btn iv-role-btn"><?= ['passed' => '<i class="bi bi-arrow-repeat"></i> Result &amp; retake','running' => '<i class="bi bi-play-fill"></i> Resume quiz', 'locked' => '<i class="bi bi-bar-chart"></i> View last result'][$c['status']] ?? '<i class="bi bi-play-fill"></i> Start quiz' ?></span>
          <?php endif; ?>
        </div>
      </<?= $soon ? 'div' : 'a' ?>>
    <?php endforeach; ?>
  </div>
</main>

<?php elseif ($inProgress): /* ================= QUIZ IN PROGRESS ================= */
  $paper = array_values(array_filter($attempt['paper'], fn($it) => isset($allQ[$it['q']])));
  $saved = (array)$attempt['answers'];
  $duration = max(1, $attempt['deadline'] - $attempt['started_at']);
  $ringC = round(2 * M_PI * 52, 2); ?>
<main class="container iv flex-grow-1" style="--c: <?= $e($color) ?>">
  <form id="ivForm" method="post" action="/navbar/interview_api.php">
    <input type="hidden" name="action" value="submit">
    <input type="hidden" name="track" value="<?= $e($slug) ?>">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">

    <div class="iv-quiz">
      <div>
        <div class="iv-qhead">
          <?php if (!empty($track['emblem'])): ?>
            <span class="iv-lobby-art iv-qhead-art"><img src="<?= $e($track['emblem']) ?>" alt=""></span>
          <?php else: ?>
            <span class="iv-role-icon iv-qhead-art"><i class="bi <?= $e($track['icon']) ?>"></i></span>
          <?php endif; ?>
          <div class="iv-qhead-main">
            <div class="iv-role-meta">
              <?php if ($track['course']): ?><span class="iv-code"><?= $e($track['course']) ?></span><?php endif; ?>
              <?php if (!empty($track['level'])): ?><span><?= ivLevel($track['level']) ?> <?= $e($track['level']) ?></span><?php endif; ?>
              <span><i class="bi bi-briefcase"></i> <?= $e($track['title']) ?> interview quiz</span>
            </div>
            <h1><?= $e($track['course_title'] ?? $track['title'] . ' Quiz') ?></h1>
          </div>
        </div>

        <div class="iv-prog">
          <span><b id="ivAnsweredTop">0</b> of <?= count($paper) ?> answered</span>
          <span><i class="bi bi-trophy"></i> <?= krazeIvPassMark(count($paper)) ?> correct to pass</span>
        </div>
        <div class="iv-bar"><span id="ivBar"></span></div>

        <!-- Phones: the sidebar moves below the question, so the clock rides along here -->
        <div class="iv-mtimer"><span><i class="bi bi-stopwatch"></i> <b id="ivTimerM">--:--</b> left</span><a href="#ivSide">Questions &amp; submit <i class="bi bi-arrow-down"></i></a></div>

        <?php foreach ($paper as $n => $item): $q = $allQ[$item['q']]; ?>
          <section class="iv-q" data-i="<?= $n ?>" data-q="<?= $e($item['q']) ?>">
            <div class="iv-q-meta">
              <div class="iv-q-num">Question <?= $n + 1 ?> <span>of <?= count($paper) ?></span></div>
            </div>
            <div class="iv-q-text"><?= $e($q['q']) ?></div>
            <div class="iv-opts">
              <?php foreach ($item['o'] as $pos => $orig): ?>
                <label class="iv-opt">
                  <input type="radio" name="answers[<?= $e($item['q']) ?>]" value="<?= (int)$pos ?>" <?= isset($saved[$item['q']]) && (int)$saved[$item['q']] === $pos ? 'checked' : '' ?>>
                  <span class="iv-opt-l"><?= $letters[$pos] ?></span>
                  <span><?= $e($q['o'][$orig]) ?></span>
                  <i class="bi bi-check-circle-fill iv-opt-check"></i>
                </label>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endforeach; ?>

        <div class="iv-nav">
          <button type="button" class="iv-btn iv-btn-ghost" id="ivPrev"><i class="bi bi-arrow-left"></i> Previous</button>
          <span class="spacer"></span>
          <button type="button" class="iv-btn iv-btn-primary" id="ivNext">Next <i class="bi bi-arrow-right"></i></button>
        </div>
      </div>

      <aside class="iv-side" id="ivSide">
        <div class="iv-card">
          <div class="iv-clock">
            <svg viewBox="0 0 120 120" width="76" height="76" aria-hidden="true">
              <circle cx="60" cy="60" r="52" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="12"/>
              <circle id="ivRing" class="iv-clock-ring" cx="60" cy="60" r="52" fill="none" stroke="#64748b" stroke-width="12" stroke-linecap="round" stroke-dasharray="<?= $ringC ?>" stroke-dashoffset="0" transform="rotate(-90 60 60)"/>
            </svg>
            <div>
              <small>Time left</small>
              <div class="iv-timer" id="ivTimer">--:--</div>
            </div>
          </div>
          <dl class="iv-qfacts">
            <div><dt>Ends at</dt><dd><time data-ts="<?= (int)$attempt['deadline'] ?>" data-fmt="time"><?= gmdate('H:i', (int)$attempt['deadline']) ?> UTC</time></dd></div>
            <div><dt>Time limit</dt><dd><?= intdiv($duration, 60) ?> min</dd></div>
            <div><dt>Points</dt><dd><?= number_format(count($paper) * KP_IV_POINTS) ?></dd></div>
          </dl>
        </div>
        <div class="iv-card iv-pal-card">
          <div class="iv-pal-head"><h2>Questions</h2><small><span id="ivLeft"><?= count($paper) ?></span> left</small></div>
          <div class="iv-pal" id="ivPal">
            <?php foreach ($paper as $n => $item): ?><button type="button" data-go="<?= $n ?>" aria-label="Question <?= $n + 1 ?>"><?= $n + 1 ?></button><?php endforeach; ?>
          </div>
          <div class="iv-legend">
            <span><i class="done"></i> Answered</span>
            <span><i></i> Not answered</span>
          </div>
        </div>
        <button type="button" class="iv-btn iv-submit iv-btn-lg" id="ivSubmit"><i class="bi bi-send-fill"></i> Submit quiz</button>
      </aside>
    </div>

    <div class="iv-modal" id="ivModal" role="dialog" aria-modal="true" aria-labelledby="ivModalTitle">
      <div class="iv-modal-box">
        <i class="bi bi-send-check"></i>
        <h2 id="ivModalTitle">Submit your quiz?</h2>
        <p id="ivModalMsg">You can't change your answers after submitting.</p>
        <div class="iv-sum">
          <div><b id="ivSumA" style="color:var(--ok)">0</b><small>Answered</small></div>
          <div><b id="ivSumU" style="color:#94a3b8">0</b><small>Not answered</small></div>
        </div>
        <div class="iv-modal-actions">
          <button type="button" class="iv-btn iv-btn-ghost" id="ivCancel">Keep going</button>
          <button type="submit" class="iv-btn iv-btn-ok"><i class="bi bi-send-fill"></i> Submit</button>
        </div>
      </div>
    </div>
  </form>

  <script>
  (function () {
    const form = document.getElementById('ivForm');
    const qs = [...form.querySelectorAll('.iv-q')];
    const pal = [...document.querySelectorAll('#ivPal button')];
    const timer = document.getElementById('ivTimer');
    const timerM = document.getElementById('ivTimerM');
    const ring = document.getElementById('ivRing');
    const prevBtn = document.getElementById('ivPrev');
    const nextBtn = document.getElementById('ivNext');
    const modal = document.getElementById('ivModal');
    const attemptId = <?= (int)$attempt['id'] ?>;
    const keyCur = 'iv-cur-' + attemptId;
    localStorage.removeItem('iv-mark-' + attemptId); // left over from the old "Mark for review"
    let cur = Math.min(qs.length - 1, Math.max(0, parseInt(localStorage.getItem(keyCur) || '0', 10) || 0));
    let submitting = false;

    // Remaining time comes from the login server's clock, not the browser's.
    const duration = <?= (int)$duration ?>;
    const end = Date.now() + <?= max(0, (int)$attempt['remaining']) ?> * 1000;
    const C = <?= $ringC ?>;

    const isDone = q => !!q.querySelector('input:checked');

    function render() {
      qs.forEach((q, i) => q.classList.toggle('is-current', i === cur));
      let done = 0;
      pal.forEach((b, i) => {
        const d = isDone(qs[i]); if (d) done++;
        b.classList.toggle('done', d);
        b.classList.toggle('current', i === cur);
      });
      document.getElementById('ivLeft').textContent = qs.length - done;
      document.getElementById('ivAnsweredTop').textContent = done;
      document.getElementById('ivSubmit').classList.toggle('ready', done === qs.length);
      document.getElementById('ivBar').style.width = (done * 100 / qs.length) + '%';
      prevBtn.disabled = cur === 0;
      const last = cur === qs.length - 1;
      nextBtn.innerHTML = last ? 'Finish <i class="bi bi-flag-fill"></i>' : 'Next <i class="bi bi-arrow-right"></i>';
      localStorage.setItem(keyCur, cur);
    }
    function go(i) { cur = Math.max(0, Math.min(qs.length - 1, i)); render(); window.scrollTo({ top: 0, behavior: 'smooth' }); }

    prevBtn.onclick = () => go(cur - 1);
    nextBtn.onclick = () => cur === qs.length - 1 ? openModal() : go(cur + 1);
    pal.forEach(b => b.onclick = () => go(+b.dataset.go));

    function openModal() {
      const done = qs.filter(isDone).length;
      document.getElementById('ivSumA').textContent = done;
      document.getElementById('ivSumU').textContent = qs.length - done;
      document.getElementById('ivModalMsg').textContent = done < qs.length
        ? (qs.length - done) + ' question' + (qs.length - done === 1 ? ' is' : 's are') + ' not answered. You can\'t change your answers after submitting.'
        : 'All questions answered. You can\'t change your answers after submitting.';
      modal.classList.add('open');
    }
    document.getElementById('ivSubmit').onclick = openModal;
    document.getElementById('ivCancel').onclick = () => modal.classList.remove('open');
    modal.addEventListener('click', ev => { if (ev.target === modal) modal.classList.remove('open'); });

    function submitNow() {
      if (submitting) return;
      submitting = true;
      localStorage.removeItem(keyCur);
      form.submit();
    }
    form.addEventListener('submit', () => { submitting = true; localStorage.removeItem(keyCur); });

    function tick() {
      const left = Math.max(0, Math.round((end - Date.now()) / 1000));
      timer.textContent = String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
      timer.classList.toggle('low', left <= 120);
      timerM.textContent = timer.textContent;
      timerM.classList.toggle('low', left <= 120);
      ring.style.strokeDashoffset = C * (1 - left / duration);
      ring.style.stroke = left <= 120 ? '#f87171' : left <= 300 ? '#fbbf24' : '#64748b';
      if (left <= 0) { timer.textContent = '00:00'; submitNow(); return; }
      setTimeout(tick, 250);
    }
    tick();

    let saveTimer = null;
    form.addEventListener('change', () => {
      render();
      clearTimeout(saveTimer);
      saveTimer = setTimeout(() => {
        const data = new FormData(form);
        data.set('action', 'save');
        // getAttribute: form.action is the hidden <input name="action">, not the URL.
        fetch(form.getAttribute('action'), { method: 'POST', body: data, credentials: 'same-origin' })
          .then(r => r.json())
          .then(r => { if (r.closed) location.href = <?= json_encode($trackUrl($slug) . '&view=result') ?>; })
          .catch(() => {}); // offline: the answers are still sent with the final submit
      }, 300);
    });

    document.addEventListener('keydown', ev => {
      if (ev.key === 'Escape') modal.classList.remove('open');
    });

    render();
  })();
  </script>
</main>

<?php else: /* ================= ROLE PAGE: LOBBY / RESULT ================= */
  // A student who passed may retake: each attempt is a fresh draw from the bank.
  $isRetake = (bool)$passed;
  $canStart = $bank && $loggedIn && !$serverError && !$retryAt; ?>
<main class="container iv flex-grow-1" style="--c: <?= $e($color) ?>">
  <nav class="iv-crumb"><a href="/navbar/interview.php"><i class="bi bi-grid"></i> Interview Prep</a><i class="bi bi-chevron-right" style="font-size:.7rem"></i><span><?= $e($track['title']) ?></span></nav>

  <?php if ($err === 'server' || $serverError): ?>
    <div class="iv-alert"><i class="bi bi-exclamation-triangle"></i> <?= $e($state['error'] ?? 'The KrazePlanet login server is unreachable right now. Please try again in a minute.') ?></div>
  <?php elseif ($err === 'csrf'): ?>
    <div class="iv-alert"><i class="bi bi-exclamation-triangle"></i> Your session expired. Please try again.</div>
  <?php endif; ?>

  <?php ob_start(); if ($finished): /* ---- result: one question at a time, like the quiz ---- */
    $answers = (array)$attempt['answers'];
    $tot = (int)$attempt['total'];
    $pct = (int)round($attempt['score'] * 100 / max(1, $tot));
    $correct = (int)$attempt['score'];
    $rows = [];
    foreach ($attempt['paper'] as $item) {
        $q = $allQ[$item['q']] ?? null;
        if (!$q) continue;
        $pick = isset($answers[$item['q']]) ? (int)$answers[$item['q']] : null;
        $st = $pick === null ? 'skip' : (($item['o'][$pick] ?? null) === 0 ? 'ok' : 'bad');
        $rows[] = ['q' => $q, 'item' => $item, 'pick' => $pick, 'st' => $st];
    }
    $count = array_count_values(array_column($rows, 'st')) + ['ok' => 0, 'bad' => 0, 'skip' => 0];
    $took = min($attempt['submitted_at'], $attempt['deadline']) - $attempt['started_at'];
    $ok = (bool)$attempt['passed'];
    $need = krazeIvPassMark($tot);
    $retake = $canStart && $isRetake;
    $stLabel = ['ok' => ['bi-check-lg', 'Correct'], 'bad' => ['bi-x-lg', 'Wrong'], 'skip' => ['bi-dash-lg', 'Skipped']]; ?>
    <div class="iv-quiz iv-review" id="review">
      <div>
        <div class="iv-qhead">
          <?php if (!empty($track['emblem'])): ?>
            <span class="iv-lobby-art iv-qhead-art"><img src="<?= $e($track['emblem']) ?>" alt=""></span>
          <?php else: ?>
            <span class="iv-role-icon iv-qhead-art"><i class="bi <?= $e($track['icon']) ?>"></i></span>
          <?php endif; ?>
          <div class="iv-qhead-main">
            <div class="iv-role-meta">
              <?php if ($track['course']): ?><span class="iv-code"><?= $e($track['course']) ?></span><?php endif; ?>
              <span><i class="bi bi-clipboard-check"></i> Your result &middot; <?= $whenDay($attempt['submitted_at']) ?></span>
            </div>
            <h1><?= $e($track['course_title'] ?? $track['title'] . ' Quiz') ?></h1>
          </div>
        </div>

        <div class="iv-prog">
          <span><b><?= $correct ?></b> of <?= $tot ?> correct</span>
          <span><i class="bi bi-trophy"></i> <?= $need ?> needed to pass</span>
        </div>
        <div class="iv-bar iv-bar-res"><span style="width:<?= $pct ?>%"></span><i style="left:<?= KP_IV_PASS_PCT ?>%"></i></div>

        <?php foreach ($rows as $n => $r): $q = $r['q']; ?>
          <section class="iv-q" data-i="<?= $n ?>">
            <div class="iv-q-meta">
              <div class="iv-q-num">Question <?= $n + 1 ?> <span>of <?= count($rows) ?></span></div>
              <span class="iv-st <?= $r['st'] ?>"><i class="bi <?= $stLabel[$r['st']][0] ?>"></i> <?= $stLabel[$r['st']][1] ?></span>
            </div>
            <div class="iv-q-text"><?= $e($q['q']) ?></div>
            <div class="iv-opts">
              <?php // Only the student's own pick is marked: the right option is never revealed, so a result can't be used as an answer key.
              foreach ($r['item']['o'] as $pos => $orig): $mine = $pos === $r['pick']; ?>
                <div class="iv-opt<?= $mine ? ' ' . $r['st'] : '' ?>">
                  <span class="iv-opt-l"><?= $letters[$pos] ?></span>
                  <span><?= $e($q['o'][$orig]) ?></span>
                  <?php if ($mine): ?><span class="iv-tag <?= $r['st'] ?>">Your answer</span><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if ($r['st'] === 'ok' && !empty($q['x'])): ?><div class="iv-explain"><b><i class="bi bi-lightbulb"></i> Why:</b> <?= $e($q['x']) ?></div><?php endif; ?>
          </section>
        <?php endforeach; ?>

        <div class="iv-nav">
          <button type="button" class="iv-btn iv-btn-ghost" id="ivPrev"><i class="bi bi-arrow-left"></i> Previous</button>
          <span class="spacer"></span>
          <button type="button" class="iv-btn iv-btn-primary" id="ivNext">Next <i class="bi bi-arrow-right"></i></button>
        </div>
      </div>

      <aside class="iv-side">
        <div class="iv-card">
          <div class="iv-clock">
            <?= ivRing($pct, $ok ? '#34d399' : '#f87171', 84, '', KP_IV_PASS_PCT) ?>
            <div>
              <small>Your score</small>
              <div class="iv-verdict <?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? 'Passed' : 'Not passed' ?></div>
            </div>
          </div>
          <div class="iv-mini">
            <div><b class="c-ok"><?= $count['ok'] ?></b><small>Correct</small></div>
            <div><b class="c-bad"><?= $count['bad'] ?></b><small>Wrong</small></div>
            <div><b><?= $count['skip'] ?></b><small>Skipped</small></div>
          </div>
          <dl class="iv-qfacts">
            <div><dt>Time taken</dt><dd><?= $mmss($took) ?></dd></div>
            <div><dt>Points</dt><dd class="c-pts"><?= number_format($correct * KP_IV_POINTS) ?></dd></div>
            <?php if ($retryAt): ?><div><dt>Next try</dt><dd><?= $when($retryAt) ?></dd></div><?php endif; ?>
          </dl>
        </div>
        <div class="iv-card iv-pal-card">
          <div class="iv-pal-head"><h2>Questions</h2><small><?= count($rows) ?></small></div>
          <div class="iv-pal" id="ivPal">
            <?php foreach ($rows as $n => $r): ?><button type="button" class="<?= $r['st'] === 'ok' ? 'done' : ($r['st'] === 'bad' ? 'bad' : '') ?>" data-go="<?= $n ?>" aria-label="Question <?= $n + 1 ?>: <?= $stLabel[$r['st']][1] ?>"><?= $n + 1 ?></button><?php endforeach; ?>
          </div>
          <div class="iv-legend">
            <span><i class="done"></i> Correct</span>
            <span><i class="bad"></i> Wrong</span>
            <span><i></i> Skipped</span>
          </div>
        </div>
        <?php if ($retake): ?><a class="iv-btn iv-btn-primary iv-btn-lg" href="#start"><i class="bi bi-arrow-repeat"></i> Retake quiz</a><?php endif; ?>
        <a class="iv-btn iv-btn-ghost" href="/navbar/interview.php"><i class="bi bi-grid"></i> Other roles</a>
      </aside>
    </div>
    <script>
    (function () {
      const qs = [...document.querySelectorAll('#review .iv-q')];
      const pal = [...document.querySelectorAll('#ivPal button')];
      const prev = document.getElementById('ivPrev'), next = document.getElementById('ivNext');
      let cur = 0;
      function go(i, scroll) {
        cur = Math.max(0, Math.min(qs.length - 1, i));
        qs.forEach((q, k) => q.classList.toggle('is-current', k === cur));
        pal.forEach((b, k) => b.classList.toggle('current', k === cur));
        prev.disabled = cur === 0;
        next.disabled = cur === qs.length - 1;
        if (scroll) { // bring the question into view only if it's off screen
          const top = qs[cur].getBoundingClientRect().top;
          if (top < 70 || top > innerHeight * 0.6) window.scrollTo({ top: scrollY + top - 90, behavior: 'smooth' });
        }
      }
      prev.onclick = () => go(cur - 1, true);
      next.onclick = () => go(cur + 1, true);
      pal.forEach(b => b.onclick = () => go(+b.dataset.go, true));
      go(0);
    })();
    </script>
  <?php endif; $resultHtml = ob_get_clean(); ?>

  <?php ob_start(); if (!$finished || $canStart): /* ---- quiz lobby ---- */ ?>
    <div class="iv-lobby" id="start" style="margin:20px 0">
      <div class="iv-lobby-head" style="--c: <?= $e($color) ?>">
        <div class="iv-lobby-top">
          <?php if (!empty($track['emblem'])): ?>
            <span class="iv-lobby-art"><img src="<?= $e($track['emblem']) ?>" alt=""></span>
          <?php else: ?>
            <span class="iv-role-icon"><i class="bi <?= $e($track['icon']) ?>"></i></span>
          <?php endif; ?>
          <div>
            <div class="iv-role-meta">
              <?php if ($track['course']): ?><span class="iv-code"><?= $e($track['course']) ?></span><?php endif; ?>
              <?php if (!empty($track['level'])): ?><span><?= ivLevel($track['level']) ?> <?= $e($track['level']) ?></span><?php endif; ?>
              <span><i class="bi bi-briefcase"></i> <?= $e($track['title']) ?> interview quiz</span>
            </div>
            <h1><?= $e($track['course_title'] ?? $track['title'] . ' Interview Quiz') ?></h1>
          </div>
        </div>
        <p><?= $e($track['blurb']) ?><?php if ($track['course']): ?> Questions come from the <strong><?= $e($track['course']) ?></strong> course syllabus.<?php endif; ?></p>
        <?php if ($modules): ?>
          <div class="iv-chips"><span class="iv-chip"><i class="bi bi-collection"></i> <?= count($modules) ?> topic<?= count($modules) === 1 ? '' : 's' ?></span><span class="iv-chip"><i class="bi bi-database"></i> <?= count($bank) ?> questions in the pool</span><span class="iv-chip"><i class="bi bi-shuffle"></i> New mix every attempt</span></div>
        <?php endif; ?>
        <div class="iv-tiles">
          <div class="iv-tile"><i class="bi bi-list-ol"></i><div><b><?= $total ?: '–' ?></b><small><?= count($bank) > $total ? 'Questions per quiz, picked at random from ' . count($bank) : 'Questions' ?></small></div></div>
          <div class="iv-tile"><i class="bi bi-stopwatch"></i><div><b><?= KP_IV_DURATION / 60 ?> min</b><small>Time limit</small></div></div>
          <div class="iv-tile"><i class="bi bi-trophy"></i><div><b><?= KP_IV_PASS_PCT ?>%</b><small>Pass mark<?= $total ? ' (' . krazeIvPassMark($total) . '/' . $total . ')' : '' ?></small></div></div>
          <div class="iv-tile"><i class="bi bi-arrow-repeat"></i><div><b><?= KP_IV_RETRY_DAYS ?> days</b><small>Wait after a fail</small></div></div>
        </div>
      </div>

      <div class="iv-card iv-start">
        <?php if (!$bank): ?>
          <h2><i class="bi bi-hourglass-split" style="color:var(--warn)"></i> Coming soon</h2>
          <p class="mb-3">Questions for the <?= $e($track['title']) ?> quiz are being prepared. Check back shortly.</p>
          <a class="iv-btn iv-btn-ghost" href="/navbar/interview.php"><i class="bi bi-grid"></i> See other roles</a>
        <?php else: ?>
          <?php if ($isRetake): ?>
            <h2><i class="bi bi-arrow-repeat" style="color:#a78bfa"></i> Practice again</h2>
            <p class="mb-3" style="font-size:.93rem">Every attempt draws a fresh set of <?= $total ?> questions from all <?= count($bank) ?> in the pool, including ones added since you last took it. Your scoreboard points come from your <strong>latest attempt</strong>, and once you pass, this quiz stays counted in your "Quizzes passed" on the scoreboard whatever you score later. If you don't pass, the <?= KP_IV_RETRY_DAYS ?>-day wait applies.</p>
          <?php else: ?>
            <h2>Before you start</h2>
          <?php endif; ?>
          <ul class="iv-rules">
            <li><i class="bi bi-stopwatch"></i><span>The <?= KP_IV_DURATION / 60 ?>-minute timer starts when you click <strong>Start quiz</strong>. Refreshing or closing the page doesn't stop it.</span></li>
            <li><i class="bi bi-trophy"></i><span>Every correct answer earns <strong><?= KP_IV_POINTS ?> points</strong> on the <a href="/navbar/scoreboard.php">scoreboard</a>. Your latest attempt counts, so a retake can raise or lower them.</span></li>
            <li><i class="bi bi-cloud-check"></i><span>Answers save automatically. When time runs out, the quiz is submitted for you.</span></li>
            <li><i class="bi bi-grid-3x3-gap"></i><span>Move freely between questions and change any answer before you submit.</span></li>
            <li><i class="bi bi-eye"></i><span>After you submit, you'll see your score and which of your answers were right or wrong. Correct answers aren't shown, so the quiz stays fair for everyone.</span></li>
          </ul>
          <?php if (!$loggedIn): ?>
            <a class="iv-btn iv-btn-primary iv-btn-lg" href="<?= $e(krazeLoginUrl($trackUrl($slug))) ?>"><i class="bi bi-box-arrow-in-right"></i> Login to start</a>
          <?php elseif ($canStart): ?>
            <form method="post" action="/navbar/interview_api.php">
              <input type="hidden" name="action" value="start">
              <input type="hidden" name="track" value="<?= $e($slug) ?>">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <button type="submit" class="iv-btn iv-btn-primary iv-btn-lg"><i class="bi bi-play-fill"></i> <?= $isRetake ? 'Retake quiz' : 'Start quiz' ?></button>
            </form>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; $lobbyHtml = ob_get_clean();
  // A quiz the student can take comes first; their last result follows.
  // A first quiz (or a retry after a fail) leads; after a pass, the result leads.
  echo $canStart && !$isRetake ? $lobbyHtml . $resultHtml : $resultHtml . $lobbyHtml; ?>

</main>
<?php endif; ?>

<script>
// Show dates in the student's own timezone.
document.querySelectorAll('time[data-ts]').forEach(t => {
  const d = new Date(Number(t.dataset.ts) * 1000);
  t.textContent = t.dataset.fmt === 'day'
    ? d.toLocaleDateString(undefined, { day: 'numeric', month: 'short' })
    : t.dataset.fmt === 'time'
    ? d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' })
    :d.toLocaleString(undefined, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  t.title = d.toString();
});
</script>

<?php @include_once __DIR__ . '/../footer/footer.php'; ?>
</body>
</html>
