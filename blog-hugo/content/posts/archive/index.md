---
title: "Image Gallery File Inclusion"
date: 2026-11-15
slug: "archive"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Image Gallery File Inclusion Description Affected URL: PixelVault, an image gallery application, uses a parameter to serve image files (e.g., ). The application performs no validation or restriction..."
summary: "Image Gallery File Inclusion Description Affected URL: PixelVault, an image gallery application, uses a parameter to serve image files (e.g., ). The application performs no validation or restriction..."
ShowToc: true
TocOpen: false
---
Image Gallery File Inclusion

## Description
**Affected URL:** `https://archive.pwnedbox.site/?file=`
PixelVault, an image gallery application, uses a `file` parameter to serve image files (e.g., `?file=1.jpg`). The application performs no validation or restriction on the file type or path supplied, allowing an attacker to replace the image filename with an arbitrary absolute path and read any file accessible to the web server process — including sensitive system files.

## Steps to Reproduce
1. Navigate to `https://archive.pwnedbox.site/`
2. Observe the gallery loads images via the `file` parameter:

https://archive.pwnedbox.site/?file=1.jpg

3. Replace the image filename with an absolute path to a sensitive system file:

https://archive.pwnedbox.site/?file=/etc/passwd

4. The server returns the raw contents of `/etc/passwd` directly in the browser — no authentication required.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Arbitrary file read:** Any file readable by the `www-data` process is exposed — `/etc/passwd`, app source code, `.env` files, database configs, and SSH keys.
- **User enumeration:** `/etc/passwd` reveals all system usernames, UIDs, and home directories, aiding further attacks like brute-force or privilege escalation.

## Remediation
- **Whitelist allowed filenames:** Only permit known image filenames (e.g., `1.jpg`, `2.jpg`) matched against a strict allowlist — reject everything else.
- **Block non-image extensions and absolute paths:** Reject any input containing `/`, `\`, `..`, or non-image extensions at the application layer before any file operation.
- **Canonicalize and jail paths:** Resolve the absolute path with `realpath()` and enforce that it falls within the designated images directory (e.g., `/var/www/images/`).
- **Serve files via application logic, not direct path mapping:** Never pass raw user input to `fopen()`, `file_get_contents()`, or equivalent — use an internal file ID/index instead.
