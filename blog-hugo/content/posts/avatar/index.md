---
title: "RCE via Unrestricted File Upload - PHP Webshell as Profile Picture"
date: 2026-11-15
slug: "avatar"
categories: ["Remote Code Execution"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "RCE via Unrestricted File Upload - PHP Webshell as Profile Picture Description Affected URL: Webshell URL: MTN Careers' profile picture upload feature accepts files claiming to be JPG, PNG, or GIF..."
summary: "RCE via Unrestricted File Upload - PHP Webshell as Profile Picture Description Affected URL: Webshell URL: MTN Careers' profile picture upload feature accepts files claiming to be JPG, PNG, or GIF..."
ShowToc: true
TocOpen: false
---
RCE via Unrestricted File Upload - PHP Webshell as Profile Picture

## Description
**Affected URL:** `https://avatar.pwnedbox.site/index.php?action=upload`  
**Webshell URL:** `https://avatar.pwnedbox.site/uploads/1623/avatar-6-30-11-2026-02-58-05.php`
MTN Careers' profile picture upload feature accepts files claiming to be JPG, PNG, or GIF but performs no server-side file extension or MIME type validation. An authenticated user can upload a `.php` file — the server renames it with a timestamp prefix (`avatar-<timestamp>.php`) but critically **preserves the `.php` extension**, allowing the web server to execute it as PHP. The uploaded file is stored in a publicly accessible user-specific directory (`/uploads/<user_id>/`) and is directly reachable via URL, resulting in Remote Code Execution.

## Steps to Reproduce
1. Log in to MTN Careers at `https://avatar.pwnedbox.site/` as any authenticated user (observed: `asdf`).
2. Navigate to **Profile → Upload Profile Picture**.
3. Select and upload a PHP webshell file `rce.php`:
   ```php
   <?php echo "proof of concept (PoC) by cyberbro"; ?>
   ```
4. Server responds: **"Profile picture updated successfully."**
5. Observe the avatar renders text instead of an image — the PHP source is stored as the avatar file.
6. Navigate directly to the uploaded file (path revealed via avatar src or response):

https://avatar.pwnedbox.site/uploads/1623/avatar-6-30-11-2026-02-58-05.php

7. Browser renders: `proof of concept (PoC) by cyberbro` — PHP executed server-side.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- **Authenticated RCE:** Any logged-in user can upload a PHP webshell and execute arbitrary OS commands on the server.
- **Timestamp rename is a false control:** The server renames the file but keeps `.php` — an attacker predicts or discovers the path via avatar src attribute, response headers, or brute-force of the timestamp pattern.
- **Persistent backdoor per user:** Files land in `/uploads/<user_id>/` — a webshell persists indefinitely until manually removed, surviving logout and session expiry.

## Remediation
- **Strip and replace extension server-side:** Force all uploads to a safe extension (`.jpg`) regardless of the uploaded filename — never preserve a user-supplied extension in any form.
- **Validate by magic bytes:** Use `finfo_file()` to verify the file is a genuine image by its binary header, not by extension or `Content-Type`.
- **Disable PHP execution in uploads directory:** Add `.htaccess` or Nginx config to block script execution in `/uploads/` — files should be served as static assets only.
- **Serve files via a dedicated media handler:** Never expose uploaded files at a directly browsable URL — proxy them through an application endpoint that enforces content type.
