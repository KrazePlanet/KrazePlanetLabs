<?php
// config/interview.php - Interview Prep: timed MCQ tests, one per job role.
//
// Each role ("track") has its own question bank in data/interview/<COURSE>.php,
// its own attempts, pass badge and retry lock. The banks stay on this server.
// The central login server stores each attempt and owns the clock and the
// retry rule, so a refresh or an edited page cannot reset the timer. Grading
// happens here, and correct answers are only sent after the attempt is closed.

require_once __DIR__ . '/sso.php';

const KP_IV_QUESTIONS  = 0;     // questions per attempt (0 = every question in the bank, in random order)
const KP_IV_DURATION   = 1800;  // 30 minutes
const KP_IV_PASS_PCT   = 70;    // pass mark, percent
const KP_IV_RETRY_DAYS = 1;     // wait after a failed attempt, in days (1 = try again the next day)
const KP_IV_POINTS     = 10;    // scoreboard points per correct answer: display only, the login server's KP_QUIZ_POINTS decides

// The roles students can prepare for. The slug is the test id on the central
// server: never rename one that has attempts. The course code names the bank
// file and the page URL.
function krazeIvTracks() {
    return [
        'web-pentester' => [
            'title'  => 'Web Application Pentester',
            'course' => 'KPWAPT',
            // Course name, level and mascot as on academy.krazeplanet.com
            'course_title' => 'Advanced Web Application Penetration Testing',
            'level'  => 'Intermediate',
            'emblem' => '/assets/courses/kpwapt.svg',
            'icon'   => 'bi-bug',
            'color'  => '#06b6d4',
            'blurb'  => 'For pentester and bug bounty roles: Burp Suite, HTTP, recon, and web vulnerabilities like XSS, SQLi, SSRF and access control.',
        ],
        'soc-analyst' => [
            'title'  => 'SOC Analyst',
            'course' => 'KPSOC',
            'course_title' => 'Blue Team SOC Analyst Professional',
            'level'  => 'Beginner',
            'emblem' => '/assets/courses/kpsoc.svg',
            'icon'   => 'bi-activity',
            'color'  => '#0ea5e9',
            'blurb'  => 'For SOC analyst roles: monitoring and alerts, log analysis, SIEM, and incident response.',
        ],
        'api-pentester' => [
            'title'  => 'API Security Tester',
            'course' => 'KPAPI',
            'course_title' => 'Mastering API Penetration Testing',
            'level'  => 'Intermediate',
            'emblem' => '/assets/courses/kpapi.svg',
            'icon'   => 'bi-braces',
            'color'  => '#f97316',
            'blurb'  => 'For API security roles: REST and GraphQL recon, JWT attacks, BOLA/BFLA authorization bypasses and API automation.',
        ],
        'mobile-pentester' => [
            'title'  => 'Android Pentester',
            'course' => 'KPMOB',
            'course_title' => 'Android Penetration Testing Masterclass',
            'level'  => 'Advanced',
            'emblem' => '/assets/courses/kpmob.svg',
            'icon'   => 'bi-phone',
            'color'  => '#10b981',
            'blurb'  => 'For mobile security roles: APK reverse engineering, Frida hooking, SSL pinning and root detection bypass, and OWASP MASVS.',
        ],
        'cloud-security' => [
            'title'  => 'Cloud Security Engineer',
            'course' => 'KPCLOUD',
            'course_title' => 'Cloud Native Security Engineering',
            'level'  => 'Intermediate',
            'emblem' => '/assets/courses/kpcloud.svg',
            'icon'   => 'bi-cloud',
            'color'  => '#3b82f6',
            'blurb'  => 'For cloud security roles: securing AWS, containers and Kubernetes the way attackers test them.',
        ],
        'ethical-hacker' => [
            'title'  => 'Ethical Hacker',
            'course' => 'KPEHM',
            'course_title' => 'Complete Ethical Hacking Masterclass',
            'level'  => 'Beginner',
            'emblem' => '/assets/courses/kpehm.svg',
            'icon'   => 'bi-incognito',
            'color'  => '#ef4444',
            'blurb'  => 'For ethical hacking and junior pentest roles: the full attack lifecycle from recon to post-exploitation.',
        ],
    ];
}

// Finds a role by its course code (KPWAPT, any case: what page links use) or
// by its slug (old links, and the forms' hidden field).
function krazeIvTrack($id) {
    if (!is_string($id) || $id === '') return null;
    $tracks = krazeIvTracks();
    if (isset($tracks[$id])) return $tracks[$id] + ['slug' => $id];
    foreach ($tracks as $slug => $t) {
        if (strcasecmp($t['course'] ?? '', $id) === 0) return $t + ['slug' => $slug];
    }
    return null;
}

// A role's page: /navbar/interview.php?track=KPWAPT
function krazeIvTrackUrl(array $track, array $extra = []) {
    return '/navbar/interview.php?' . http_build_query(['track' => $track['course'] ?: $track['slug']] + $extra);
}

// A role's live questions, the ones new papers are drawn from. With
// $withRetired, also the questions taken out of the bank since (the file's
// 'retired' list), so attempts that used them still show and grade in full.
// Never delete a retired question that an attempt used.
// Bank files are named by course code (KPWAPT.php); the slug stays the test id.
function krazeIvBank($slug, $withRetired = false) {
    static $banks = [];
    $key = $slug . ($withRetired ? '+retired' : '');
    if (!isset($banks[$key])) {
        $banks[$key] = [];
        $file = ($track = krazeIvTrack($slug))
            ? __DIR__ . '/../data/interview/' . ($track['course'] ?: $track['slug']) . '.php' : '';
        if ($file !== '' && is_file($file)) {
            $data = require $file;
            $lists = [$data['questions'] ?? []];
            if ($withRetired) $lists[] = $data['retired'] ?? [];
            foreach ($lists as $list) {
                foreach ($list as $q) {
                    if (!empty($q['id']) && !empty($q['q']) && is_array($q['o'] ?? null) && count($q['o']) >= 2) $banks[$key][$q['id']] ??= $q;
                }
            }
        }
    }
    return $banks[$key];
}

// Questions in one attempt of this role.
function krazeIvPaperSize($slug) {
    $n = count(krazeIvBank($slug));
    return KP_IV_QUESTIONS > 0 ? min(KP_IV_QUESTIONS, $n) : $n;
}

function krazeIvPassMark($total) {
    return (int)ceil($total * KP_IV_PASS_PCT / 100);
}

// A new paper: questions spread across modules (one per module, round-robin,
// random order), each with its options in a random order.
function krazeIvNewPaper($slug) {
    $bank = krazeIvBank($slug);
    // Draw the paper at random from the whole bank, every module mixed together.
    $picked = array_keys($bank);
    shuffle($picked);
    $picked = array_slice($picked, 0, krazeIvPaperSize($slug));
    $paper = [];
    foreach ($picked as $id) {
        $order = range(0, count($bank[$id]['o']) - 1);
        shuffle($order);
        $paper[] = ['q' => $id, 'o' => $order];
    }
    return $paper;
}

// Score an attempt: answers map question id => display position; option 0 in
// the bank is the correct one.
function krazeIvGrade($slug, array $paper, $answers) {
    $answers = (array)$answers;
    $bank = krazeIvBank($slug, true);
    $score = 0;
    foreach ($paper as $item) {
        $id = $item['q'];
        if (!isset($bank[$id], $answers[$id])) continue;
        $orig = $item['o'][(int)$answers[$id]] ?? null;
        if ($orig === 0) $score++;
    }
    $total = count($paper);
    return ['score' => $score, 'total' => $total, 'passed' => $total > 0 && $score >= krazeIvPassMark($total)];
}

function krazeIvCall($slug, $action, array $data = []) {
    return krazeSsoCall($action, $data + ['test_id' => $slug, 'retry_days' => KP_IV_RETRY_DAYS]);
}

// Close an attempt: save the final answers (ignored by the server once time is
// up), then grade whatever the server accepted.
function krazeIvFinish($slug, array $attempt, $answers = null) {
    if ($answers !== null) {
        $saved = krazeIvCall($slug, 'interview_save', ['attempt_id' => $attempt['id'], 'answers' => (object)$answers]);
        if (!empty($saved['attempt'])) $attempt = $saved['attempt'];
    }
    $g = krazeIvGrade($slug, $attempt['paper'], $attempt['answers']);
    return krazeIvCall($slug, 'interview_finish', ['attempt_id' => $attempt['id'], 'score' => $g['score'], 'passed' => $g['passed']]);
}

// The student's state for one role; an open attempt whose time has run out
// (tab closed, no auto-submit) is graded with its saved answers first.
function krazeIvState($slug) {
    $st = krazeIvCall($slug, 'interview_state');
    if (empty($st['success'])) return $st;
    $a = $st['attempt'] ?? null;
    if ($a && $a['submitted_at'] === null && $a['remaining'] < -15) {
        krazeIvFinish($slug, $a);
        $st = krazeIvCall($slug, 'interview_state');
    }
    return $st;
}

function krazeIvCsrf() {
    if (empty($_SESSION['iv_csrf'])) $_SESSION['iv_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['iv_csrf'];
}

function krazeIvCsrfOk($sent) {
    return !empty($_SESSION['iv_csrf']) && is_string($sent) && hash_equals($_SESSION['iv_csrf'], $sent);
}
