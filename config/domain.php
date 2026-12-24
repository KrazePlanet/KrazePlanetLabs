<?php
// config/domain.php

function startKrazeSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function getKrazeBaseDomain() {
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $host = preg_replace('/:\d+$/', '', $host);
    return $host;
}

// The site can be open on two domains: LAB_BASE_DOMAIN and, optionally, ALT_DOMAIN.
// Students stay on the domain they opened, so links, lab addresses and the login use
// that one. Each domain is its own site on the central login server, because that
// server always sends students back to the address registered for the client id.
function krazeSite() {
    $alt = strtolower(getenv('ALT_DOMAIN') ?: '');
    if ($alt !== '' && getenv('ALT_SSO_CLIENT_ID') && getenv('ALT_SSO_CLIENT_SECRET') && strtolower(getKrazeBaseDomain()) === $alt) {
        $app = parse_url(getenv('APP_URL') ?: 'https://' . $alt);
        return [
            'domain'        => $alt,
            'url'           => ($app['scheme'] ?? 'https') . '://' . $alt . (isset($app['port']) ? ':' . $app['port'] : ''),
            'client_id'     => getenv('ALT_SSO_CLIENT_ID'),
            'client_secret' => getenv('ALT_SSO_CLIENT_SECRET'),
        ];
    }
    $base = getenv('LAB_BASE_DOMAIN') ?: '';
    return [
        'domain'        => $base,
        'url'           => rtrim(getenv('APP_URL') ?: ($base !== '' ? 'https://' . $base : 'http://localhost'), '/'),
        'client_id'     => getenv('SSO_CLIENT_ID') ?: '',
        'client_secret' => getenv('SSO_CLIENT_SECRET') ?: '',
    ];
}

// Maps a lab's "access" path (data/web.json, data/api.json) to the URL students open.
// Locally (no LAB_BASE_DOMAIN) labs stay at /subdomains/<lab>.
// In production LAB_BASE_DOMAIN=pwnedbox.site turns /subdomains/race_condition
// into https://race-condition.pwnedbox.site/ (underscores are not valid in hostnames).
function krazeLabUrl($access) {
    ['domain' => $base, 'url' => $site] = krazeSite();
    if (!$base || !preg_match('#^/subdomains/([A-Za-z0-9_-]+)/?(.*)$#', $access, $m)) {
        return $access;
    }
    $host = str_replace('_', '-', strtolower($m[1]));
    $app = parse_url($site);
    $port = isset($app['port']) ? ':' . $app['port'] : '';
    return ($app['scheme'] ?? 'https') . '://' . $host . '.' . $base . $port . '/' . $m[2];
}

// Absolute URL of the main site, for links in emails and copyable URLs.
function krazeSiteUrl($path = '/') {
    return krazeSite()['url'] . $path;
}
