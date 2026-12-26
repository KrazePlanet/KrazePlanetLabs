---
title: "CMS Local File Inclusion"
date: 2026-11-15
slug: "storage"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "CMS Local File Inclusion Description Affected URL: CMS Pro's dashboard exposes a log viewer feature via the parameter, intended to display system, error, and access logs. The parameter is passed..."
summary: "CMS Local File Inclusion Description Affected URL: CMS Pro's dashboard exposes a log viewer feature via the parameter, intended to display system, error, and access logs. The parameter is passed..."
ShowToc: true
TocOpen: false
---
CMS Local File Inclusion

## Description
**Affected URL:** `https://storage.pwnedbox.site/?view_log=`
CMS Pro's dashboard exposes a log viewer feature via the `view_log` parameter, intended to display system, error, and access logs. The parameter is passed directly to a file read operation without sanitization or path restriction. An authenticated user (Content Editor role) can supply `../` sequences to traverse outside the log directory and read arbitrary files from the server filesystem, including `/etc/passwd`.

## Steps to Reproduce
1. Log in to CMS Pro at `https://storage.pwnedbox.site/` as any authenticated user (observed role: Content Editor, User ID: 9760).
2. Navigate to the Dashboard — observe the **System Logs / Error Logs / Access Logs** links in the sidebar under **System Tools**.
3. Intercept a log request in Burp Suite — the `view_log` parameter is used to load log files.
4. Modify the `view_log` parameter with a path traversal payload:

https://storage.pwnedbox.site/?view_log=../../../../../../../../../../../../../../../etc/passwd

5. The dashboard renders the contents of `/etc/passwd` under **Page Content → Log File**.
6. *(Optional — Burp Intruder):* Fuzz the depth of `../` sequences (1x to 20x) — all depths from 3 onward return HTTP 200 with the full `/etc/passwd` contents, confirming no depth restriction exists.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Authenticated arbitrary file read:** Any logged-in user — even low-privilege roles like Content Editor — can read any file accessible to the web server process.
- **Sensitive data exposure:** `/etc/passwd` exposes all system usernames and home directories; the same vector can reach `.env` files, database configs, and SSH private keys — leading to full server compromise.

## Remediation
- **Restrict log file access server-side:** Resolve the absolute path with `realpath()` and enforce that it falls strictly within the designated log directory before reading.
- **Block traversal sequences:** Reject any `view_log` input containing `../`, `..\`, or URL-encoded variants (`%2e%2e%2f`) at the application layer.
- **Use indirect file references:** Replace the raw filename parameter with an internal enum or ID (e.g., `?log=system`, `?log=error`) mapped server-side — never pass filenames directly from user input to file operations.
- **Enforce least privilege:** Restrict the web server process to read only its designated directories; it should have no access to `/etc/`, `/home/`, or other system paths.
