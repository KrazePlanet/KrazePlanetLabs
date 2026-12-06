<?php
// scoreboard.php - Who has the most points. Four leaderboard cards (top 5 each):
// all time, a month, a bug type, a country; each opens in full with search and pages.
// Rows stay simple: rank, student, labs solved, quiz, points. Everything
// else about a student (streak, skills, activity, recent solves) lives on
// their profile (profile.php?user=NAME), which every row links to.
require_once __DIR__ . '/../config/sso.php';
require_once __DIR__ . '/../config/labs.php';
startKrazeSession(); // public page: no sign-in needed
$catalog = krazeLabCatalog();

$current_page = 'scoreboard.php';

// ---- Which boards ------------------------------------------------------------
// The page shows four leaderboard cards (top 5 each): all time, a month, a bug
// type and a country. "View all rankings" opens one board in full
// (?view=full&board=...), with search and pages.
$curYear  = (int)date('Y');
$curMonth = (int)date('n');

$boardKinds = ['all', 'month', 'bug', 'country'];
$view = ($_GET['view'] ?? '') === 'full' ? 'full' : 'cards';
$tab = (string)($_GET['board'] ?? 'all');
if (!in_array($tab, $boardKinds, true)) $tab = 'all';
// Older links (?cat=, ?country=, ?year=&month=) open that board in full.
if (!isset($_GET['view']) && !isset($_GET['board'])) {
    if (!empty($_GET['cat'])) { $view = 'full'; $tab = 'bug'; }
    elseif (isset($_GET['country']) && strtoupper((string)$_GET['country']) !== 'ALL') { $view = 'full'; $tab = 'country'; }
    elseif (isset($_GET['year']) || isset($_GET['month'])) { $view = 'full'; $tab = 'month'; }
}

// Month card: this month and the 11 before it.
$selectedYear  = isset($_GET['year'])  ? (int)$_GET['year']  : $curYear;
$selectedMonth = isset($_GET['month']) ? (int)$_GET['month'] : $curMonth;
if ($selectedMonth < 1 || $selectedMonth > 12) $selectedMonth = $curMonth;
if ($selectedYear < 2024 || $selectedYear > $curYear) $selectedYear = $curYear;
$periodOptions = [];
for ($i = 0; $i < 12; $i++) {
    $t = mktime(0, 0, 0, $curMonth - $i, 1, $curYear);
    $periodOptions[] = ['value' => date('Y-n', $t), 'label' => $i === 0 ? 'This month' : ($i === 1 ? 'Last month' : date('F Y', $t)),
                        'year' => (int)date('Y', $t), 'month' => (int)date('n', $t)];
}
if (isset($_GET['m']) && preg_match('/^(\d{4})-(\d{1,2})$/', (string)$_GET['m'], $mm)) { // the card's month picker
    foreach ($periodOptions as $o) if ($o['year'] === (int)$mm[1] && $o['month'] === (int)$mm[2]) { $selectedYear = $o['year']; $selectedMonth = $o['month']; }
}
$monthName = date('F Y', mktime(0, 0, 0, $selectedMonth, 1, $selectedYear));

// No flag emoji: Windows shows those as plain letters ("IN India")
$countries = [
    'IN' => 'India',
    'US' => 'United States',
    'GB' => 'United Kingdom',
    'DE' => 'Germany',
    'EG' => 'Egypt',
    'AU' => 'Australia',
    'TR' => 'Turkey',
    'VN' => 'Vietnam',
    'JP' => 'Japan',
    'AE' => 'United Arab Emirates',
    'BR' => 'Brazil',
    'PK' => 'Pakistan',
    'BD' => 'Bangladesh',
];
// Country card: the one picked, else (once we know it) the student's own, else India.
$c = strtoupper(trim((string)($_GET['country'] ?? '')));
$countryPicked = isset($countries[$c]);
$selectedCountry = $countryPicked ? $c : 'IN';

// Bug-type card: the one picked, else the first bug type.
$selectedCat = (string)($_GET['cat'] ?? '');
if (!isset($catalog['byCategory'][$selectedCat])) $selectedCat = (string)array_key_first($catalog['byCategory']);

$search = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 50);
$page   = max(1, (int)($_GET['page'] ?? 1));
// Students per page on a full board: 100 by default, 25 or 50 to choose from too.
$perOptions = [25, 50, 100];
$perPage = in_array((int)($_GET['per'] ?? 0), $perOptions, true) ? (int)$_GET['per'] : 100;

// A board's own setting in a link: its month, bug type or country.
function boardParams($kind) {
    global $selectedYear, $selectedMonth, $selectedCat, $selectedCountry;
    return ['month' => ['m' => $selectedYear . '-' . $selectedMonth], 'bug' => ['cat' => $selectedCat], 'country' => ['country' => $selectedCountry]][$kind] ?? [];
}

// Cards page with one card's pick changed; the other cards keep theirs.
function cardUrl($kind, $value) {
    $key = ['month' => 'm', 'bug' => 'cat', 'country' => 'country'][$kind];
    $q = ['view' => 'cards'] + boardParams('month') + boardParams('bug') + boardParams('country');
    $q[$key] = $value;
    return 'scoreboard.php?' . http_build_query($q) . '#board-' . $kind;
}

// Link to one board in full.
function fullUrl($kind, array $extra = []) {
    $q = ['view' => 'full', 'board' => $kind] + boardParams($kind) + $extra;
    foreach (['q' => '', 'page' => 1, 'per' => 100] as $k => $default) {
        if (isset($q[$k]) && (string)$q[$k] === (string)$default) unset($q[$k]);
    }
    return 'scoreboard.php?' . http_build_query($q);
}

// On the full board: links keep the board, its setting, the search and the page size.
function sbUrl(array $change = []) {
    global $tab, $search, $perPage;
    return fullUrl($tab, $change + ['q' => $search, 'per' => $perPage]);
}

// ---- Rankings (central login server, live - no cache) ----------------------
header('Cache-Control: no-store, must-revalidate');
function sbLoad($kind) {
    global $selectedYear, $selectedMonth, $selectedCountry, $selectedCat, $catalog;
    $req = ['period' => $kind === 'month' ? 'month' : 'all', 'year' => $selectedYear, 'month' => $selectedMonth,
            'country' => $kind === 'country' ? $selectedCountry : 'ALL'];
    if ($kind === 'bug') $req['lab_ids'] = $catalog['byCategory'][$selectedCat];
    return krazeSsoCall('scoreboard', $req);
}

// Rows numbered 1..N, plus the signed-in student's own row.
function sbRows(array $resp, $myId) {
    $rows = []; $mine = null;
    foreach ($resp['rankings'] ?? [] as $i => $r) {
        $r['rank'] = $i + 1;
        $rows[] = $r;
        if ($myId && (int)$r['id'] === (int)$myId) $mine = $r;
    }
    return [$rows, $mine];
}

$boardMeta = [
    'all'     => ['icon' => 'bi-trophy',    'title' => 'All time',      'note' => 'Every point from labs and interview quizzes.'],
    'month'   => ['icon' => 'bi-calendar3', 'title' => 'Monthly',       'note' => 'Points earned in ' . $monthName . '.'],
    'bug'     => ['icon' => 'bi-bug',       'title' => 'Bug type',      'note' => 'Points from ' . $selectedCat . ' labs only.'],
    'country' => ['icon' => 'bi-globe2',    'title' => 'Country',       'note' => ''],
];

$boards = [];
$first = $view === 'cards' ? 'all' : $tab;
$boards[$first] = sbLoad($first);
$me = $boards[$first]['me'] ?? null;
$myId = $me['id'] ?? null;
// No country picked: use the student's own (if it's in the list).
$myCountry = strtoupper((string)($me['country'] ?? ''));
if (!$countryPicked && isset($countries[$myCountry]) && $myCountry !== $selectedCountry) {
    $selectedCountry = $myCountry;
    if ($first === 'country') $boards['country'] = sbLoad('country');
}
$boardMeta['country']['note'] = 'Students from ' . $countries[$selectedCountry] . '.';
if ($view === 'cards') {
    foreach (['month', 'bug', 'country'] as $k) $boards[$k] = sbLoad($k);
}
$boardOk = !empty($boards[$first]['success']);

// Totals for the header: the all-time board on the cards page, the open board
// (that month, bug type or country) on a full board.
$totalStudents = $totalLabs = $totalPoints = 0;
foreach ($boards[$first]['rankings'] ?? [] as $r) {
    $totalStudents++; // everyone on this board, with or without points
    $totalLabs += (int)$r['solved_count'];
    $totalPoints += (int)$r['reputation_points'];
}

// ---- Full board: one board with search and pages ----------------------------
[$rankings, $myRow] = sbRows($boards[$tab] ?? [], $myId);
$list = $search !== '' ? array_values(array_filter($rankings, fn($r) => stripos($r['username'], $search) !== false)) : $rankings;
$pages = max(1, (int)ceil(count($list) / $perPage));
$page = min($page, $pages);
$pageRows = array_slice($list, ($page - 1) * $perPage, $perPage);
$myOnPage = false;
$myPage = null;
if ($myRow) {
    foreach ($pageRows as $r) if ((int)$r['id'] === (int)$myId) $myOnPage = true;
    if (!$myOnPage && $search === '') $myPage = intdiv($myRow['rank'] - 1, $perPage) + 1;
}
// Back to the cards, keeping each card's pick.
$backUrl = 'scoreboard.php?' . http_build_query(['view' => 'cards'] + boardParams('month') + boardParams('bug') + boardParams('country'));
// Top 3 with points, above the table on the first page (not while searching).
$podium = $page === 1 && $search === '' ? array_values(array_filter(array_slice($rankings, 0, 3), fn($r) => (int)$r['reputation_points'] > 0)) : [];
// The podium shows those students, so the table starts after them (rank 4 on page 1).
if ($podium) $pageRows = array_slice($pageRows, count($podium));
$fullTitle = ['all' => 'All-time leaderboard', 'month' => $monthName, 'bug' => $selectedCat, 'country' => $countries[$selectedCountry]][$tab];

// ---- Row pieces ------------------------------------------------------------
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES); }

function rankBadge($rank) {
    return '<span class="rank-num">' . e($rank) . (is_numeric($rank) ? '.' : '') . '</span>';
}

// Movement over the last 7 days, before the rank: up, down or level.
function moveMark(array $r) {
    $c = $r['rank_change'] ?? null;
    if (!is_numeric($c) || (int)$c === 0) return '<span class="mv same" title="No change this week"></span>';
    $n = abs((int)$c);
    $up = (int)$c > 0;
    return '<span class="mv ' . ($up ? 'up' : 'down') . '" title="' . ($up ? 'Up' : 'Down') . " $n " . ($n === 1 ? 'place' : 'places') . ' this week"></span>';
}

// Interview Prep: how many different quizzes the student has passed (a pass stays once earned).
function quizCount(array $r) {
    $n = (int)($r['quiz_passed'] ?? 0);
    if ($n === 0) return '<span class="qz none" title="No interview quiz passed yet">0</span>';
    return '<span class="qz" title="Passed ' . $n . ' interview ' . ($n === 1 ? 'quiz' : 'quizzes') . '">' . $n . '</span>';
}
function avatarUrl(array $r) {
    return !empty($r['avatar']) ? $r['avatar'] : 'https://api.dicebear.com/7.x/adventurer/svg?seed=' . urlencode($r['username']);
}

function playerUrl($username) { return 'profile.php?user=' . urlencode($username); }

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Scoreboard - KrazePlanet Web Security</title>
  <link rel="icon" type="image/png" href="https://krazeplanet.com/favicon.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    :root {
      --bg: #070b14;
      --surface: #0b1324;
      --surface-2: #0d172e;
      --hover: #111d3a;
      --line: rgba(255, 255, 255, 0.07);
      --line-strong: rgba(255, 255, 255, 0.12);
      --text: #e2e8f0;
      --muted: #94a3b8;
      --faint: #64748b;
      --accent: #38bdf8;
      --gold: #fbbf24;
      --silver: #cbd5e1;
      --bronze: #f59e0b;
    }
    body { background: var(--bg); color: #cbd5e1; font-family: 'Inter', sans-serif; min-height: 100vh; display: flex; flex-direction: column; }
    .sb-wrap { max-width: 1320px; padding-left: 24px; padding-right: 24px; }
    /* Room under the table so the floating "You're #N" bar never covers the pages */
    .sb-wrap.has-bar { padding-bottom: 96px !important; }
    .mono { font-family: 'JetBrains Mono', monospace; }

    /* ---- Page header ---- */
    .sb-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 20px; flex-wrap: wrap; padding: 2.5rem 0 1.75rem; }
    .sb-title { font-family: 'Outfit', sans-serif; font-size: 2.4rem; font-weight: 800; color: #fff; letter-spacing: -0.6px; margin: 0 0 6px; }
    .sb-intro { color: var(--muted); font-size: 14.5px; margin: 0; }
    .sb-intro a { color: var(--accent); text-decoration: none; }
    .sb-title-back { display: flex; align-items: center; gap: 14px; }
    .sb-back { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 10px; color: var(--accent); font-size: 1.35rem; text-decoration: none; transition: background .15s; }
    .sb-back:hover { background: rgba(56,189,248,.1); color: #7dd3fc; }
    .sb-title-back + .sb-intro { margin-left: 52px; }
    /* Top-3 podium on a full board */
    .pd { display: flex; justify-content: center; align-items: flex-start; gap: 56px; margin: 6px 0 38px; }
    .pd-spot { display: flex; flex-direction: column; align-items: center; width: 200px; text-decoration: none; color: inherit; }
    .pd-spot.pd-1 { margin-top: 0; } .pd-spot.pd-2, .pd-spot.pd-3 { margin-top: 56px; }
    .pd-pic { position: relative; width: 96px; height: 96px; margin-bottom: 14px; }
    .pd-1 .pd-pic { width: 112px; height: 112px; }
    .pd-pic img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; background: #1e293b; border: 2px solid var(--line-strong); transition: transform .15s; }
    .pd-spot:hover .pd-pic img { transform: scale(1.04); }
    .pd-n { position: absolute; right: -6px; bottom: 2px; width: 38px; height: 38px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
      font-family: 'Outfit', sans-serif; font-weight: 800; font-size: 19px; color: #fff; background: var(--accent-strong, #0284c7); border: 3px solid var(--bg); box-shadow: 0 6px 16px rgba(0,0,0,.45); }
    .pd-1 .pd-n { width: 44px; height: 44px; font-size: 22px; }
    .pd-name { font-family: 'Outfit', sans-serif; font-weight: 700; font-size: 1.15rem; color: #fff; margin-bottom: 10px; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .pd-stats { display: grid; grid-template-columns: 1fr auto; gap: 6px 18px; margin: 0; width: 100%; max-width: 180px; font-size: 12.5px; }
    .pd-stats dt { color: var(--muted); font-weight: 500; } .pd-stats dt i { color: var(--faint); margin-right: 4px; }
    .pd-stats dd { margin: 0; text-align: right; color: #f1f5f9; font-weight: 700; font-variant-numeric: tabular-nums; }
    .lb-links { display: flex; flex-wrap: wrap; gap: 4px 22px; margin-top: 10px; }
    .lb-links .lb-more { margin-top: 0; }
    .sb-stats { display: flex; gap: 8px; }
    .sb-stat { background: var(--surface); border: 1px solid var(--line); border-radius: 12px; padding: 8px 16px; min-width: 110px; }
    .sb-stat-value { font-family: 'Outfit', sans-serif; font-size: 20px; font-weight: 700; color: #fff; line-height: 1.2; }
    .sb-stat-label { font-size: 12px; color: var(--faint); font-weight: 600; }

    /* ---- Leaderboard cards (top 5 each) ---- */
    .lb-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 34px 26px; }
    .lb { min-width: 0; scroll-margin-top: 90px; }
    .lb-head { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; min-height: 52px; margin-bottom: 12px; }
    .lb-head h2 { font-family: 'Outfit', sans-serif; font-size: 1.2rem; font-weight: 800; color: #fff; margin: 0 0 3px; display: flex; align-items: center; gap: 8px; }
    .lb-head h2 i { color: var(--accent); font-size: 1rem; }
    .lb-head p { margin: 0; color: var(--muted); font-size: 13px; }
    .lb-pick { position: relative; }
    /* Menus always open below the button (no flipping up) */
    .lb-pick .sb-menu { top: calc(100% + 6px); right: 0; left: auto; }
    .lb-pick .sb-select { min-width: 170px; justify-content: space-between; }
    .lb-pick .sb-select .v { max-width: 200px; }
    .lb-box { background: var(--surface); border: 1px solid var(--line); border-radius: 14px; overflow: hidden; }
    .lb-row { display: grid; grid-template-columns: 62px minmax(0, 1fr) 54px 70px 72px; align-items: center; gap: 10px; padding: 0 18px; min-height: 58px; color: inherit; text-decoration: none; }
    .lb-row + .lb-row { border-top: 1px solid var(--line); }
    .lb-row.head { min-height: 40px; background: var(--surface-2); font-size: 11.5px; font-weight: 600; letter-spacing: .4px; text-transform: uppercase; color: var(--faint); }
    a.lb-row { transition: background .12s ease; }
    a.lb-row:hover { background: var(--hover); }
    .lb-row.me { background: rgba(56, 189, 248, 0.07); box-shadow: inset 3px 0 0 var(--accent); }
    .lb-mine { border-top: 1px dashed rgba(56,189,248,.35) !important; }
    .lb-empty { padding: 34px 18px; text-align: center; color: var(--muted); font-size: 14px; }
    .lb-empty i { color: var(--faint); margin-right: 6px; }
    .lb-more { display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; color: var(--accent); font-size: 13.5px; font-weight: 600; text-decoration: none; }
    .lb-more:hover { color: #7dd3fc; }
    .lb-more i { transition: transform .15s; }
    .lb-more:hover i { transform: translateX(3px); }
    .mv { width: 10px; height: 7px; flex-shrink: 0; display: inline-block; }
    .mv.up { border-left: 5px solid transparent; border-right: 5px solid transparent; border-bottom: 7px solid #2dd4bf; }
    .mv.down { border-left: 5px solid transparent; border-right: 5px solid transparent; border-top: 7px solid #e11d48; }
    .mv.same { height: 2px; border-radius: 1px; background: #64748b; }
    .you-tag { display: inline-block; color: var(--accent); border: 1px solid rgba(56,189,248,.45); font-size: 10.5px; font-weight: 700; letter-spacing: .4px; border-radius: 5px; padding: 0 6px; margin-left: 8px; vertical-align: 2px; }
    /* ---- Table card ---- */
    /* No overflow:hidden here - it would cut off the filter menus. Corners are rounded on the first/last parts instead. */
    .sb-card { background: var(--surface); border: 1px solid var(--line); border-radius: 16px; box-shadow: 0 20px 50px rgba(0,0,0,.45); }
    .sb-card > :last-child, .sb-card > :last-child > :last-child { border-bottom-left-radius: 15px; border-bottom-right-radius: 15px; }
    .sb-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 14px 16px; border-bottom: 1px solid var(--line); }
    .sb-search { position: relative; flex: 1 1 280px; max-width: 380px; }
    .sb-search .ico { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--faint); font-size: 14px; pointer-events: none; transition: color .15s; }
    .sb-search input[type=search] {
      width: 100%; height: 42px; background: rgba(15, 23, 42, .85); border: 1px solid var(--line-strong); color: #fff; border-radius: 12px;
      padding: 0 78px 0 40px; font-size: 14px; outline: none; transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .sb-search input[type=search]::-webkit-search-cancel-button { -webkit-appearance: none; display: none; }
    .sb-search input::placeholder { color: var(--faint); }
    .sb-search input:hover { border-color: rgba(56,189,248,.45); background: rgba(30, 41, 59, .7); }
    .sb-search input:focus { border-color: var(--accent); background: rgba(15, 23, 42, .95); box-shadow: 0 0 0 3px rgba(56,189,248,.15); }
    .sb-search:focus-within .ico { color: var(--accent); }
    .sb-key { position: absolute; right: 10px; top: 50%; transform: translateY(-50%); font: 600 11px/1 'Inter', sans-serif; color: var(--faint);
      background: rgba(148,163,184,.08); border: 1px solid var(--line-strong); border-bottom-width: 2px; border-radius: 6px; padding: 4px 7px; opacity: 0; transition: opacity .15s; pointer-events: none; }
    .sb-search:focus-within .sb-key { opacity: 1; }
    .sb-search.has-text .sb-key { right: 44px; }
    .sb-clear { position: absolute; right: 7px; top: 50%; transform: translateY(-50%); width: 28px; height: 28px; border-radius: 8px; border: 0; background: transparent;
      color: var(--faint); display: inline-flex; align-items: center; justify-content: center; font-size: 12px; transition: background .12s, color .12s; }
    .sb-clear:hover { background: rgba(148,163,184,.14); color: #fff; }
    .sb-clear[hidden] { display: none; }    .sb-toolbar-note { font-size: 13px; color: var(--faint); }
    .sb-select {
      background: rgba(15, 23, 42, .85); border: 1px solid var(--line-strong); color: #f1f5f9; font-size: 13.5px; font-weight: 500;
      border-radius: 12px; padding: 8px 12px 8px 14px; display: inline-flex; align-items: center; gap: 10px; transition: border-color .15s, background .15s, box-shadow .15s;
    }
    .sb-select.dropdown-toggle::after { content: none; }
    .sb-select .chev { font-size: 11px; color: var(--faint); transition: transform .2s ease, color .15s; }
    .sb-select .k { color: var(--faint); font-weight: 500; }
    .sb-select .v { max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sb-select:hover { border-color: rgba(56,189,248,.55); color: #fff; background: rgba(30, 41, 59, .7); }
    .sb-select:hover .chev { color: var(--accent); }
    .sb-select[aria-expanded="true"] { border-color: var(--accent); color: #fff; box-shadow: 0 0 0 3px rgba(56,189,248,.15); }
    .sb-select[aria-expanded="true"] .chev { transform: rotate(180deg); color: var(--accent); }
    .sb-select:focus-visible { outline: none; border-color: var(--accent); box-shadow: 0 0 0 3px rgba(56,189,248,.25); }
    .sb-select.is-set { border-color: rgba(56,189,248,.5); background: rgba(56,189,248,.08); }
    .sb-menu {
      background: #0d1628; border: 1px solid rgba(148,163,184,.18); border-radius: 14px; padding: 6px;
      box-shadow: 0 24px 50px -10px rgba(0, 0, 0, .85), 0 0 0 1px rgba(0,0,0,.3); max-height: 320px; overflow-y: auto; min-width: 210px;
    }
    .sb-menu.show { animation: sbMenuIn .14s ease-out; }
    @keyframes sbMenuIn { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: none; } }
    .sb-menu .dropdown-item { color: #cbd5e1; font-size: 13.5px; border-radius: 9px; padding: 8px 12px; display: flex; justify-content: space-between; align-items: center; gap: 12px; transition: background .1s, color .1s; }
    .sb-menu li + li { margin-top: 2px; }
    .sb-menu .dropdown-item:hover, .sb-menu .dropdown-item:focus { background: rgba(148, 163, 184, 0.1); color: #fff; }
    .sb-menu .dropdown-item.active, .sb-menu .dropdown-item:active { background: rgba(56, 189, 248, 0.14); color: var(--accent); font-weight: 600; }
    .sb-menu .dropdown-item i { font-size: 15px; }
    .sb-menu { z-index: 1050; scrollbar-width: thin; scrollbar-color: rgba(148,163,184,.35) transparent; }
    .sb-menu::-webkit-scrollbar { width: 8px; }
    .sb-menu::-webkit-scrollbar-track { background: transparent; }
    .sb-menu::-webkit-scrollbar-thumb { background: rgba(148,163,184,.3); border-radius: 8px; border: 2px solid #0d1628; }
    .sb-menu::-webkit-scrollbar-thumb:hover { background: rgba(148,163,184,.5); }
    .sb-menu .hint { font-size: 12px; color: var(--faint); }
    .sb-menu .dropdown-divider { border-color: var(--line); margin: 4px 0; }

    .quiz-col { text-align: center; }
    .qz { font-variant-numeric: tabular-nums; font-weight: 600; color: #f1f5f9; font-size: 14.5px; }
    .qz.none { color: var(--faint); font-weight: 500; }
    .sb-row { display: grid; grid-template-columns: 96px minmax(0, 1fr) 130px 120px 130px 32px; align-items: center; gap: 12px; padding: 0 20px; min-height: 60px; }
    .sb-row + .sb-row { border-top: 1px solid var(--line); }
    .sb-row.head { min-height: 42px; background: var(--surface-2); font-size: 12px; font-weight: 600; letter-spacing: .4px; text-transform: uppercase; color: var(--faint); }
    a.sb-row { color: inherit; text-decoration: none; transition: background .12s ease; }
    a.sb-row:hover { background: var(--hover); }
    a.sb-row:hover .go { color: var(--accent); transform: translateX(2px); }
    .num { text-align: right; }

    .rank-cell { display: flex; align-items: center; gap: 12px; white-space: nowrap; }
    .rank-num { font-variant-numeric: tabular-nums; font-weight: 700; font-size: 15px; color: #f8fafc; }

    .who { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .who img { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; background: #1e293b; border: 1px solid var(--line-strong); flex-shrink: 0; }
    .who .name { font-weight: 600; color: #f8fafc; font-size: 14.5px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .labs { font-variant-numeric: tabular-nums; font-weight: 500; color: var(--muted); font-size: 14.5px; }
    .points { font-variant-numeric: tabular-nums; font-weight: 700; color: #fff; font-size: 15px; }
    .points small { font-size: 11px; color: var(--faint); font-weight: 600; margin-left: 4px; }
    .go { color: var(--faint); text-align: right; transition: all .15s ease; }

    /* No solves yet: listed, but quieter than students with points */
    .sb-row.is-zero .who .name, .sb-row.is-zero .points { color: var(--muted); font-weight: 500; }
    .sb-row.is-zero .who img { opacity: .7; }
    .sb-row.me { background: rgba(56, 189, 248, 0.07); box-shadow: inset 3px 0 0 var(--accent); }
    a.sb-row.me:hover { background: rgba(56, 189, 248, 0.12); }

    .sb-footer { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 20px; border-top: 1px solid var(--line); background: var(--surface-2); font-size: 13px; color: var(--muted); }
    .pager { display: flex; gap: 6px; }
    .pager a, .pager span { min-width: 34px; height: 32px; padding: 0 10px; display: inline-flex; align-items: center; justify-content: center; border-radius: 8px;
      border: 1px solid var(--line-strong); color: #cbd5e1; text-decoration: none; font-size: 13px; }
    .pager a:hover { border-color: var(--accent); color: #fff; }
    .pager .cur { background: rgba(56,189,248,.16); border-color: rgba(56,189,248,.5); color: var(--accent); font-weight: 700; }
    .pager .off { opacity: .35; }
    .pager .gap { border: 0; min-width: 20px; padding: 0; color: var(--faint); }
    .sb-count strong { color: var(--text); font-weight: 600; }
    .sb-pagination { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
    .sb-per { display: flex; align-items: center; gap: 8px; }
    .sb-per-label { font-size: 13px; color: var(--muted); white-space: nowrap; }
    .sb-per .sb-select { padding: 5px 10px; font-size: 13px; }
    .sb-per .sb-menu { min-width: 90px; }
    /* Opens below the button, like every other menu on the page */
    .sb-per .sb-menu { top: calc(100% + 6px); }
    .sb-per { position: relative; }

    .sb-empty { padding: 56px 20px; text-align: center; color: var(--muted); }
    .sb-empty i { font-size: 2rem; display: block; margin-bottom: 8px; color: var(--faint); }
    .sb-empty a { color: var(--accent); }

    /* ---- "Your position" bar ---- */
    .me-bar {
      position: fixed; left: 50%; bottom: 20px; transform: translate(-50%, 140%); z-index: 1040; transition: transform .25s ease;
      display: flex; align-items: center; gap: 14px; background: rgba(11,19,36,.96); backdrop-filter: blur(8px);
      border: 1px solid rgba(56,189,248,.45); border-radius: 14px; padding: 10px 12px 10px 14px; box-shadow: 0 16px 40px rgba(0,0,0,.6);
      max-width: calc(100vw - 32px); font-size: 14px; color: #e2e8f0;
    }
    .me-bar.show { transform: translate(-50%, 0); }
    .me-bar img { width: 30px; height: 30px; border-radius: 50%; object-fit: cover; }
    .me-bar strong { color: #fff; }
    .me-bar .btn-jump { background: var(--accent); color: #04121f; border: 0; font-weight: 700; font-size: 13px; border-radius: 9px; padding: 6px 12px; text-decoration: none; white-space: nowrap; }
    .me-bar .btn-jump:hover { background: #7dd3fc; }

    @media (max-width: 991px) {
      .sb-stats { width: 100%; }
      .sb-stat { flex: 1; min-width: 0; padding: 8px 12px; }
    }
    @media (max-width: 640px) {
      .sb-wrap { padding-left: 16px; padding-right: 16px; }
      .sb-head { padding: 1.75rem 0 1rem; }
      .sb-title { font-size: 1.9rem; }
      .sb-stats { width: 100%; }
      .lb-grid { grid-template-columns: 1fr; gap: 28px; }
      .pd { gap: 10px; margin-bottom: 26px; }
      .pd-spot { width: 33%; min-width: 0; }
      .pd-spot.pd-2, .pd-spot.pd-3 { margin-top: 34px; }
      .pd-pic { width: 64px; height: 64px; margin-bottom: 10px; } .pd-1 .pd-pic { width: 76px; height: 76px; }
      .pd-n { width: 26px; height: 26px; font-size: 13px; border-width: 2px; right: -5px; bottom: 0; } .pd-1 .pd-n { width: 30px; height: 30px; font-size: 15px; }
      .pd-name { font-size: .95rem; margin-bottom: 6px; }
      .pd-stats { grid-template-columns: 1fr; gap: 0; text-align: center; font-size: 12px; }
      .pd-stats dt { display: none; } .pd-stats dd { text-align: center; color: var(--muted); font-weight: 500; }
      .pd-stats dd:first-of-type { color: #fff; font-weight: 700; } .pd-stats dd:first-of-type::after { content: ' pts'; color: var(--faint); font-weight: 500; }
      .pd-stats dd:nth-of-type(n+2) { display: none; }
      .sb-title-back { gap: 8px; } .sb-title-back + .sb-intro { margin-left: 0; }
      .lb-head { flex-direction: column; align-items: stretch; gap: 10px; min-height: 0; }
      .lb-pick .sb-select { width: 100%; }
      .lb-pick .sb-menu { width: 100%; }
      .lb-row { grid-template-columns: 44px minmax(0, 1fr) 34px 52px 48px; gap: 8px; padding: 0 12px; min-height: 54px; }
      .lb-row.head { font-size: 10.5px; }
      .you-tag { margin-left: 4px; font-size: 9.5px; }
      .who .you-tag { display: none; } /* your row is highlighted already; keep the name readable */
      .sb-search { max-width: none; flex-basis: 100%; }
      .sb-toolbar-note { display: none; }
      .sb-select { width: 100%; padding: 7px 10px; }
      .sb-select .v { max-width: 100%; flex: 1; text-align: left; }
      .sb-row { grid-template-columns: 50px minmax(0, 1fr) 40px 34px 62px; gap: 8px; padding: 0 12px; min-height: 56px; }
      .sb-row .go { display: none; }
      .rank-cell { gap: 9px; }
      .rank-num { font-size: 14px; }
      .who { gap: 9px; }
      .who img { width: 30px; height: 30px; }
      .who .name { font-size: 14px; }
      .points { font-size: 14.5px; }
      .points small { display: none; }
      .sb-row.head { font-size: 10.5px; letter-spacing: .2px; }
      .sb-footer { flex-direction: column; justify-content: center; text-align: center; }
      .sb-pagination { justify-content: center; gap: 12px; }
      .me-bar { font-size: 13px; gap: 10px; bottom: 12px; }
    }
  </style>
</head>
<body>

<?php @include_once __DIR__ . '/navbar.php'; ?>

<div class="container sb-wrap flex-grow-1 pb-5<?= $boardOk && (($view === 'full' && $me && $search === '') || !krazeLoggedIn()) ? ' has-bar' : '' ?>">

<?php if ($view === 'cards'): /* ================= Leaderboard cards ================= */ ?>
  <div class="sb-head">
    <div>
      <h1 class="sb-title">Scoreboard</h1>
      <p class="sb-intro">Labs: Easy 20 · Medium 50 · Hard 100 · Secure 150. <a href="/navbar/interview.php">Interview quizzes</a>: 10 per correct answer (latest attempt).</p>
    </div>
    <?php if ($boardOk): ?>
      <div class="sb-stats" aria-label="All-time totals">
        <div class="sb-stat"><div class="sb-stat-value"><?= number_format($totalStudents) ?></div><div class="sb-stat-label">Students</div></div>
        <div class="sb-stat"><div class="sb-stat-value"><?= number_format($totalLabs) ?></div><div class="sb-stat-label">Labs solved</div></div>
        <div class="sb-stat"><div class="sb-stat-value"><?= number_format($totalPoints) ?></div><div class="sb-stat-label">Points earned</div></div>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!$boardOk): ?>
    <div class="sb-card"><div class="sb-empty"><i class="bi bi-wifi-off"></i><div class="fw-semibold text-light">The scoreboard couldn't load</div><div class="small mt-1">Please refresh the page in a minute.</div></div></div>
  <?php else: ?>
    <div class="lb-grid">
      <?php foreach ($boardKinds as $kind): $meta = $boardMeta[$kind]; [$rows, $mine] = sbRows($boards[$kind] ?? [], $myId); $top = array_slice($rows, 0, 5); ?>
        <section class="lb" id="board-<?= $kind ?>">
          <div class="lb-head">
            <div>
              <h2><i class="bi <?= $meta['icon'] ?>"></i> <?= e($meta['title']) ?></h2>
              <p><?= e($meta['note']) ?></p>
            </div>
            <?php if ($kind !== 'all'): // this card's own picker; the other cards keep theirs ?>
              <?php
                $pick = ['month' => ['Month', array_map(fn($o) => [$o['value'], $o['label']], $periodOptions), $selectedYear . '-' . $selectedMonth],
                         'bug' => ['Bug type', array_map(fn($c) => [$c, $c], array_keys($catalog['byCategory'])), $selectedCat],
                         'country' => ['Country', array_map(fn($c, $n) => [$c, $n], array_keys($countries), $countries), $selectedCountry]][$kind];
                $pickLabel = '';
                foreach ($pick[1] as [$v, $l]) if ((string)$v === (string)$pick[2]) $pickLabel = $l;
              ?>
              <div class="dropdown lb-pick">
                <button class="sb-select dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="<?= e($pick[0]) ?>: <?= e($pickLabel) ?>">
                  <span class="v"><?= e($pickLabel) ?></span><i class="bi bi-chevron-down chev" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end sb-menu">
                  <?php foreach ($pick[1] as [$v, $l]): $on = (string)$v === (string)$pick[2]; ?>
                    <li><a class="dropdown-item<?= $on ? ' active' : '' ?>" href="<?= e(cardUrl($kind, $v)) ?>"<?= $on ? ' aria-current="true"' : '' ?>><span><?= e($l) ?></span><?php if ($on): ?><i class="bi bi-check2"></i><?php endif; ?></a></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
          </div>

          <div class="lb-box">
            <div class="lb-row head"><span>Rank</span><span>Student</span><span class="num">Labs</span><span class="num" title="Interview quizzes passed">Quizzes</span><span class="num">Points</span></div>
            <?php if (!$top || (int)$top[0]['reputation_points'] === 0): ?>
              <div class="lb-empty"><i class="bi bi-trophy"></i> Nobody has points on this board yet.</div>
            <?php else: foreach ($top as $r): $isMe = $myId && (int)$r['id'] === (int)$myId; ?>
              <a class="lb-row<?= $isMe ? ' me' : '' ?>" href="<?= e(playerUrl($r['username'])) ?>" title="See <?= e($r['username']) ?>'s profile">
                <span class="rank-cell"><?= moveMark($r) ?><?= rankBadge($r['rank']) ?></span>
                <span class="who"><img src="<?= e(avatarUrl($r)) ?>" alt="" loading="lazy"><span class="name"><?= e($r['username']) ?><?php if ($isMe): ?><span class="you-tag">YOU</span><?php endif; ?></span></span>
                <span class="num labs"><?= number_format((int)$r['solved_count']) ?></span>
                <span class="num"><?= quizCount($r) ?></span>
                <span class="num points"><?= number_format((int)$r['reputation_points']) ?></span>
              </a>
            <?php endforeach; endif; ?>
            <?php if ($mine && $mine['rank'] > 5 && (int)$mine['reputation_points'] > 0): ?>
              <a class="lb-row me lb-mine" href="<?= e(fullUrl($kind, ['page' => intdiv($mine['rank'] - 1, 100) + 1])) ?>#me-anchor" title="Show me on the full board">
                <span class="rank-cell"><?= moveMark($mine) ?><?= rankBadge($mine['rank']) ?></span>
                <span class="who"><img src="<?= e(avatarUrl($mine)) ?>" alt="" loading="lazy"><span class="name">You</span></span>
                <span class="num labs"><?= number_format((int)$mine['solved_count']) ?></span>
                <span class="num"><?= quizCount($mine) ?></span>
                <span class="num points"><?= number_format((int)$mine['reputation_points']) ?></span>
              </a>
            <?php endif; ?>
          </div>
          <div class="lb-links">
            <a class="lb-more" href="<?= e(fullUrl($kind)) ?>"><?= $kind === 'all' ? 'View all-time leaderboard' : 'View all rankings' ?> <i class="bi bi-arrow-right"></i></a>

          </div>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

<?php else: /* ================= One board in full ================= */ ?>
  <div class="sb-head">
    <div>
      <h1 class="sb-title sb-title-back"><a class="sb-back" href="<?= e($backUrl) ?>" title="All leaderboards" aria-label="Back to all leaderboards"><i class="bi bi-arrow-left"></i></a><?= e($fullTitle) ?></h1>
      <p class="sb-intro"><?= e($boardMeta[$tab]['note']) ?></p>
    </div>
    <?php if ($boardOk): ?>
      <div class="sb-stats" aria-label="Totals on this board">
        <div class="sb-stat"><div class="sb-stat-value"><?= number_format($totalStudents) ?></div><div class="sb-stat-label">Students</div></div>
        <div class="sb-stat"><div class="sb-stat-value"><?= number_format($totalLabs) ?></div><div class="sb-stat-label">Labs solved</div></div>
        <div class="sb-stat"><div class="sb-stat-value"><?= number_format($totalPoints) ?></div><div class="sb-stat-label">Points earned</div></div>
      </div>
    <?php endif; ?>
  </div>

  <?php if ($podium): // top 3: 2nd, 1st, 3rd ?>
    <div class="pd" aria-label="Top 3">
      <?php foreach ([1, 0, 2] as $i): if (!isset($podium[$i])) continue; $r = $podium[$i]; $isMe = $myId && (int)$r['id'] === (int)$myId; ?>
        <a class="pd-spot pd-<?= $i + 1 ?>"<?= $isMe ? ' id="me-anchor"' : '' ?> href="<?= e(playerUrl($r['username'])) ?>" title="See <?= e($r['username']) ?>'s profile">
          <span class="pd-pic"><img src="<?= e(avatarUrl($r)) ?>" alt=""><span class="pd-n"><?= $i + 1 ?></span></span>
          <span class="pd-name"><?= e($r['username']) ?><?php if ($isMe): ?><span class="you-tag">YOU</span><?php endif; ?></span>
          <dl class="pd-stats">
            <dt><i class="bi bi-trophy"></i> Points</dt><dd><?= number_format((int)$r['reputation_points']) ?></dd>
            <dt><i class="bi bi-flag"></i> Labs solved</dt><dd><?= number_format((int)$r['solved_count']) ?></dd>
            <?php if ($tab !== 'bug'): ?><dt><i class="bi bi-patch-check"></i> Quizzes passed</dt><dd><?= (int)($r['quiz_passed'] ?? 0) ?></dd><?php endif; ?>
          </dl>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="sb-card">
    <div class="sb-toolbar">
      <form class="sb-search" method="get" action="scoreboard.php" role="search">
        <i class="bi bi-search ico" aria-hidden="true"></i>
        <input type="hidden" name="view" value="full">
        <input type="hidden" name="board" value="<?= e($tab) ?>">
        <?php foreach (boardParams($tab) as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <?php if ($perPage !== 100): ?><input type="hidden" name="per" value="<?= $perPage ?>"><?php endif; ?>
        <input type="search" name="q" id="sbQ" value="<?= e($search) ?>" placeholder="Search students by name" aria-label="Search students" autocomplete="off" spellcheck="false">
        <kbd class="sb-key" aria-hidden="true">Enter</kbd>
        <button type="button" class="sb-clear" id="sbClear" aria-label="Clear search" title="Clear search"<?= $search === '' ? ' hidden' : '' ?>><i class="bi bi-x-lg"></i></button>
      </form>
    </div>

    <div role="table" aria-label="Scoreboard">
      <div class="sb-row head" role="row">
        <span>Rank</span><span>Student</span><span class="num">Labs solved</span><span class="quiz-col" title="Interview quizzes passed">Quizzes passed</span><span class="num">Points</span><span></span>
      </div>

      <?php if (!$boardOk): ?>
        <div class="sb-empty"><i class="bi bi-wifi-off"></i><div class="fw-semibold text-light">The scoreboard couldn't load</div><div class="small mt-1">Please refresh the page in a minute.</div></div>
      <?php elseif (!$rankings): ?>
        <div class="sb-empty">
          <i class="bi bi-trophy"></i>
          <div class="fw-semibold text-light">Nobody is on this board yet</div>
          <div class="small mt-1">Solve a lab to be the first one here. <a href="/index.php">Go to labs</a></div>
        </div>
      <?php elseif (!$pageRows && $search !== ''): ?>
        <div class="sb-empty">
          <i class="bi bi-search"></i>
          <div class="fw-semibold text-light">No student matches “<?= e($search) ?>”</div>
          <div class="small mt-1"><a href="<?= e(sbUrl(['q' => ''])) ?>">Clear search</a></div>
        </div>
      <?php elseif (!$pageRows && $podium): ?>
        <div class="sb-empty"><div class="small">Everyone on this board is shown above.</div></div>
      <?php endif; ?>

      <?php foreach ($pageRows as $r): $isMe = $myId && (int)$r['id'] === (int)$myId; ?>
        <a class="sb-row<?= $isMe ? ' me' : '' ?><?= (int)$r['reputation_points'] === 0 && (int)$r['solved_count'] === 0 ? ' is-zero' : '' ?>" role="row" href="<?= e(playerUrl($r['username'])) ?>" <?= $isMe ? 'id="me-anchor"' : '' ?> title="See <?= e($r['username']) ?>'s profile">
          <span class="rank-cell"><?= moveMark($r) ?><?= rankBadge($r['rank']) ?></span>
          <span class="who">
            <img src="<?= e(avatarUrl($r)) ?>" alt="" loading="lazy">
            <span class="name"><?= e($r['username']) ?><?php if ($isMe): ?><span class="you-tag">YOU</span><?php endif; ?></span>
          </span>
          <span class="num labs"><?= number_format((int)$r['solved_count']) ?></span>
          <span class="quiz-col"><?= quizCount($r) ?></span>
          <span class="num points"><?= number_format((int)$r['reputation_points']) ?><small>pts</small></span>
          <span class="go"><i class="bi bi-chevron-right"></i></span>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if ($boardOk && $rankings && ($search === '' || $pageRows)):
      $from = $podium ? 1 : ($pageRows ? ($search === '' ? $pageRows[0]['rank'] : ($page - 1) * $perPage + 1) : 1);
      $to = $pageRows ? ($search === '' ? end($pageRows)['rank'] : ($page - 1) * $perPage + count($pageRows)) : ($podium ? count($podium) : count($rankings));
      // Page numbers: first, last, and two either side of the current one, with … for gaps
      $nums = array_unique(array_filter([1, $page - 2, $page - 1, $page, $page + 1, $page + 2, $pages], fn($n) => $n >= 1 && $n <= $pages));
      sort($nums); ?>
      <div class="sb-footer">
        <span class="sb-count">
          <?php if ($search !== ''): ?>
            <?= count($list) ?> <?= count($list) === 1 ? 'match' : 'matches' ?> for “<?= e($search) ?>” · <a href="<?= e(sbUrl(['q' => ''])) ?>" class="text-info text-decoration-none">Clear</a>
          <?php else: ?>
            Showing <strong><?= $from ?>–<?= $to ?></strong> of <strong><?= number_format(count($rankings)) ?></strong> students
          <?php endif; ?>
        </span>
        <div class="sb-pagination">
          <div class="dropdown sb-per">
            <span class="sb-per-label">Rows per page</span>
            <button class="sb-select dropdown-toggle" type="button" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" aria-label="Rows per page"><span class="v"><?= $perPage ?></span><i class="bi bi-chevron-down chev" aria-hidden="true"></i></button>
            <ul class="dropdown-menu dropdown-menu-end sb-menu">
              <?php foreach ($perOptions as $n): ?>
                <li><a class="dropdown-item <?= $n === $perPage ? 'active' : '' ?>" href="<?= e(sbUrl(['per' => $n, 'page' => 1])) ?>"><span><?= $n ?></span></a></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <nav class="pager" aria-label="Pages">
            <?php if ($page > 1): ?><a href="<?= e(sbUrl(['page' => $page - 1])) ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a><?php else: ?><span class="off" aria-hidden="true"><i class="bi bi-chevron-left"></i></span><?php endif; ?>
            <?php $prev = 0; foreach ($nums as $p): ?>
              <?php if ($p - $prev > 1): ?><span class="gap">…</span><?php endif; $prev = $p; ?>
              <?php if ($p === $page): ?><span class="cur" aria-current="page"><?= $p ?></span><?php else: ?><a href="<?= e(sbUrl(['page' => $p])) ?>"><?= $p ?></a><?php endif; ?>
            <?php endforeach; ?>
            <?php if ($page < $pages): ?><a href="<?= e(sbUrl(['page' => $page + 1])) ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a><?php else: ?><span class="off" aria-hidden="true"><i class="bi bi-chevron-right"></i></span><?php endif; ?>
          </nav>
        </div>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>
</div>

<?php if ($view === 'full' && $boardOk && $me && $search === ''): ?>
  <!-- Shows when your own row is off screen (or on another page) -->
  <div class="me-bar" id="meBar" role="status">
    <img src="<?= e(avatarUrl($me)) ?>" alt="">
    <?php if ($myRow): ?>
      <span>You're <strong>#<?= (int)$myRow['rank'] ?></strong> with <strong><?= number_format((int)$myRow['reputation_points']) ?> pts</strong></span>
      <?php if ($myOnPage): ?>
        <button type="button" class="btn-jump" id="meJump">Show me</button>
      <?php elseif ($myPage): ?>
        <a class="btn-jump" href="<?= e(sbUrl(['page' => $myPage])) ?>#me-anchor">Show me</a>
      <?php endif; ?>
    <?php else: ?>
      <span>You're not on this board yet</span>
      <a class="btn-jump" href="/index.php">Solve a lab</a>
    <?php endif; ?>
  </div>
  <script>
    (function () {
      var bar = document.getElementById('meBar');
      var mine = document.getElementById('me-anchor');
      if (!bar) return;
      if (!mine || !('IntersectionObserver' in window)) { bar.classList.add('show'); return; }
      new IntersectionObserver(function (entries) {
        bar.classList.toggle('show', !entries[0].isIntersecting);
      }).observe(mine);
      var jump = document.getElementById('meJump');
      if (jump) jump.addEventListener('click', function () {
        mine.scrollIntoView({ behavior: 'smooth', block: 'center' });
        mine.animate([{ background: 'rgba(56,189,248,.28)' }, { background: '' }], { duration: 1400 });
      });
      if (location.hash === '#me-anchor') mine.scrollIntoView({ block: 'center' });
    })();
  </script>
<?php elseif ($boardOk && !krazeLoggedIn()): ?>
  <!-- Visitors: invite them to join -->
  <div class="me-bar show" role="complementary">
    <span>Want your name on this board?</span>
    <a class="btn-jump" href="<?= e(krazeLoginUrl('/navbar/scoreboard.php', 'signup')) ?>">Create a free account</a>
  </div>
<?php endif; ?>

<script>
  (function () {
    var q = document.getElementById('sbQ'), clear = document.getElementById('sbClear');
    if (!q || !clear) return;
    var active = q.value !== '';
    function sync() { var has = q.value !== ''; clear.hidden = !has; q.parentElement.classList.toggle('has-text', has); }
    q.addEventListener('input', sync);
    q.form.addEventListener('submit', function () { if (!q.value.trim()) q.removeAttribute('name'); });
    q.addEventListener('keydown', function (e) { if (e.key === 'Escape' && q.value) { e.preventDefault(); clear.click(); } });
    clear.addEventListener('click', function () {
      q.value = ''; sync();
      if (active) { q.removeAttribute('name'); q.form.submit(); } else q.focus(); // no empty ?q= in the address
    });
    sync();
  })();

  // Menus open downward; if one ends below the screen, scroll just enough to show it.
  document.querySelectorAll('.sb-per [data-bs-toggle="dropdown"], .lb-pick [data-bs-toggle="dropdown"]').forEach(function (btn) {
    btn.addEventListener('shown.bs.dropdown', function () {
      var menu = btn.parentElement.querySelector('.dropdown-menu');
      if (menu && menu.getBoundingClientRect().bottom > window.innerHeight - 90) {
        window.scrollBy({ top: menu.getBoundingClientRect().bottom - window.innerHeight + 100, behavior: 'smooth' });
      }
    });
  });
</script>

<?php @include_once __DIR__ . '/../footer/footer.php'; ?>
</body>
</html>
