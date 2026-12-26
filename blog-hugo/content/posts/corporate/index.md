---
title: "Local File Inclusion - Corporate Page Routing"
date: 2026-11-15
slug: "corporate"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - Corporate Page Routing !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile -- Description Affected URL:..."
summary: "Local File Inclusion - Corporate Page Routing !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile -- Description Affected URL:..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - Corporate Page Routing
&lt;!-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile --&gt;

## Description
**Affected URL:** `https://corporate.pwnedbox.site/?page=`
ApexCorp Solutions' corporate portal uses a `page` parameter for dynamic content routing — loading PHP page components such as `pages/careers.php`. The parameter is passed directly to a PHP `include()` or equivalent function (confirmed via HTML comment: `Dynamic Content Area (Vulnerable Page Component Includer)`) without any path sanitization or restriction. An unauthenticated attacker can supply `../` traversal sequences to escape the web root and read arbitrary files from the server filesystem.

## Steps to Reproduce
1. Navigate to `https://corporate.pwnedbox.site/` — observe normal page routing via `?page=pages/careers.php`.
2. Intercept the request in Burp Suite — note the `Referer` header confirms legitimate usage: `https://corporate.pwnedbox.site/?page=pages/careers.php`.
3. Modify the `page` parameter with a path traversal payload:

https://corporate.pwnedbox.site/?page=../../../../../../../../../../../../../../../etc/passwd

4. The server responds HTTP 200 — `/etc/passwd` contents are rendered inline in the page body, embedded inside the main content `<div>`.
5. *(Burp Intruder — depth fuzzing):* Fuzz `../` repetition count from 1 to 20 — all depths from 3 onward return HTTP 200 with `/etc/passwd` content (response length ~7314–7326), confirming no depth check exists.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Unauthenticated arbitrary file read:** No login required — any internet user can exploit this via a crafted URL.
- **PHP source & config exposure:** Since the parameter drives `include()`, an attacker can target `config.php`, `.env`, or `db.php` to extract database credentials and API keys.

## Remediation
- **Replace free-form routing with a whitelist map:** Define an explicit allowlist of valid page identifiers (e.g., `['careers' => 'pages/careers.php']`) — resolve the file from the map, never from the raw `page` value.
- **Block traversal sequences:** Reject any input containing `../`, `..\`, or their URL-encoded forms (`%2e%2e%2f`) before the `include()` call.
- **Canonicalize and jail:** Use `realpath()` to resolve the final path and assert it starts with the intended pages directory before including.
- **Disable dangerous PHP settings:** Set `allow_url_include = Off` and `allow_url_fopen = Off` in `php.ini` to block remote file inclusion as a chained escalation path.
