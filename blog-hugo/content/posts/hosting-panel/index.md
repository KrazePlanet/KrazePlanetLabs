---
title: "Local File Inclusion - Hosting Panel Log Viewer"
date: 2026-11-15
slug: "hosting-panel"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - Hosting Panel Log Viewer Description Affected URL: CloudHost Panel's Log Viewer loads server log files via the parameter (e.g., ). The parameter is passed directly to a file..."
summary: "Local File Inclusion - Hosting Panel Log Viewer Description Affected URL: CloudHost Panel's Log Viewer loads server log files via the parameter (e.g., ). The parameter is passed directly to a file..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - Hosting Panel Log Viewer

## Description
**Affected URL:** `https://hosting-panel.pwnedbox.site/?section=home&log=`
CloudHost Panel's Log Viewer loads server log files via the `log` parameter (e.g., `?log=access.log`). The parameter is passed directly to a file read function without sanitization or path restriction. An authenticated admin can supply `../` traversal sequences to read arbitrary files from the server filesystem. The file is rendered inside `<div class="log-content">` and tagged **"LOG FILE"**, with the breadcrumb updating to `~ / home / passwd` — confirming unsanitized input reaches the filesystem operation. The panel header leaks server details: hostname `srv-42.cloudhost.internal`, `PHP 8.2.10`, and `Apache 2.4.57`.

## Steps to Reproduce
1. Log in to CloudHost Panel at `https://hosting-panel.pwnedbox.site/` as `hostadmin@example.com`.
2. Navigate to **Log Viewer** — observe the `log` parameter loads log files:

https://hosting-panel.pwnedbox.site/?section=home&log=access.log

3. Replace the `log` value with a path traversal payload:

https://hosting-panel.pwnedbox.site/?section=home&log=../../../../../../../../../../../../../../../../etc/passwd

4. Click **View File** — server responds HTTP 200, renders `/etc/passwd` in the log viewer. Breadcrumb shows `~ / home / passwd`.
5. *(Burp Intruder):* All depths from 3 onward return HTTP 200 (response length ~16538–16742), confirming no depth restriction.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **LFI on a hosting panel = maximum blast radius:** The same server hosts multiple customer sites — reading `/etc/passwd`, Nginx/Apache configs, and PHP configs exposes credentials and vhost mappings for every hosted domain.
- **Server fingerprint already exposed:** `PHP 8.2.10`, `Apache 2.4.57`, and hostname `srv-42.cloudhost.internal` are visible without exploitation — combined with LFI, an attacker can target version-specific CVEs for RCE.

## Remediation
- **Whitelist log file names only:** Accept only known log identifiers (`access.log`, `error.log`, `php.log`) mapped server-side — never pass raw `log` values to file operations.
- **Canonicalize and jail:** Resolve with `realpath()` and enforce the path falls strictly within `/var/log/` before reading.
- **Block traversal sequences:** Reject inputs containing `../`, absolute paths, or non-`.log` extensions at input validation.
- **Remove server version headers:** Strip `PHP`, `Apache`, and internal hostnames from UI headers — version disclosure aids targeted exploitation.
