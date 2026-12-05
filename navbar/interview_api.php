<?php
// interview_api.php - Interview Prep actions: start, save (autosave), submit.
// Every action names the role ("track") it belongs to.
require_once __DIR__ . '/../config/interview.php';
startKrazeSession();
header('Cache-Control: no-store');

$action = $_POST['action'] ?? '';
$isJson = $action === 'save';
$track = krazeIvTrack($_POST['track'] ?? '');

function ivBack($track, $query = '') {
    $q = $track ? ['track' => $track['slug']] : [];
    parse_str(ltrim($query, '?'), $extra);
    $q += $extra;
    header('Location: /navbar/interview.php' . ($q ? '?' . http_build_query($q) : ''));
    exit;
}

function ivJson(array $data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$track) {
    if ($isJson) ivJson(['success' => false, 'message' => 'Unknown test.'], 400);
    ivBack(null);
}
$slug = $track['slug'];
if (!krazeLoggedIn()) {
    if ($isJson) ivJson(['success' => false, 'requireLogin' => true], 401);
    header('Location: ' . krazeLoginUrl('/navbar/interview.php?track=' . rawurlencode($slug)));
    exit;
}
if (!krazeIvCsrfOk($_POST['csrf'] ?? '')) {
    if ($isJson) ivJson(['success' => false, 'message' => 'Session expired. Reload the page.'], 403);
    ivBack($track, 'err=csrf');
}

// Answers arrive as answers[<question id>] = <display position>.
function ivAnswers() {
    $out = [];
    foreach ((array)($_POST['answers'] ?? []) as $q => $pos) {
        if (is_string($q) && preg_match('/^[A-Za-z0-9_-]{1,50}$/', $q) && ctype_digit((string)$pos)) $out[$q] = (int)$pos;
    }
    return $out;
}

switch ($action) {
    case 'start':
        if (!krazeIvBank($slug)) ivBack($track);
        $st = krazeIvState($slug); // also closes an expired attempt first
        if (empty($st['success'])) ivBack($track, 'err=server');
        $res = krazeIvCall($slug, 'interview_start', ['paper' => krazeIvNewPaper($slug), 'duration' => KP_IV_DURATION]);
        if (empty($res['success']) && ($res['error'] ?? '') === '') ivBack($track, 'err=server');
        ivBack($track); // open attempt, lock or pass: the page shows whichever applies

    case 'save':
        $st = krazeIvCall($slug, 'interview_state');
        $a = $st['attempt'] ?? null;
        if (!$a || $a['submitted_at'] !== null || (int)($_POST['attempt_id'] ?? 0) !== $a['id']) ivJson(['success' => false, 'closed' => true]);
        $res = krazeIvCall($slug, 'interview_save', ['attempt_id' => $a['id'], 'answers' => (object)ivAnswers()]);
        ivJson(['success' => !empty($res['success']), 'saved' => !empty($res['saved']), 'remaining' => $res['attempt']['remaining'] ?? null]);

    case 'submit':
        $st = krazeIvCall($slug, 'interview_state');
        $a = $st['attempt'] ?? null;
        if ($a && $a['submitted_at'] === null && (int)($_POST['attempt_id'] ?? 0) === $a['id']) {
            krazeIvFinish($slug, $a, ivAnswers());
        }
        ivBack($track, 'view=result');

    default:
        ivBack($track);
}
