---
title: "Remote Code Execution via Unrestricted PHP File Upload (Profile Picture)"
date: 2026-11-15
slug: "techgames"
categories: ["Remote Code Execution"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Remote Code Execution via Unrestricted PHP File Upload (Profile Picture) Description Affected URL: Webshell URL: Pixeleet's profile picture upload feature accepts files based on client-side hints..."
summary: "Remote Code Execution via Unrestricted PHP File Upload (Profile Picture) Description Affected URL: Webshell URL: Pixeleet's profile picture upload feature accepts files based on client-side hints..."
ShowToc: true
TocOpen: false
---
Remote Code Execution via Unrestricted PHP File Upload (Profile Picture)

## Description
**Affected URL:** `https://techgames.pwnedbox.site/index.php?action=upload`  
**Webshell URL:** `https://techgames.pwnedbox.site/uploads/rce.php`
Pixeleet's profile picture upload feature accepts files based on client-side hints only (JPG, PNG, GIF) but performs no server-side file type or extension validation. An authenticated user can upload a `.php` file disguised as a profile picture — the server stores it in the publicly accessible `/uploads/` directory and the web server executes it as PHP. Navigating to the uploaded file's URL triggers PHP execution, resulting in full Remote Code Execution on the server.

## Steps to Reproduce
1. Log in to Pixeleet at `https://techgames.pwnedbox.site/` as `cyberbro`.
2. Navigate to profile settings — observe the profile picture upload input accepting JPG, PNG, GIF.
3. Create a PHP webshell file named `rce.php`:
   ```php
   <?php echo "proof of concept (PoC) by cyberbro"; ?>
   ```
4. Upload `rce.php` via the profile picture upload — server responds with **"Profile picture updated."**
5. Navigate directly to the uploaded file:

https://techgames.pwnedbox.site/uploads/rce.php

6. Browser renders: `proof of concept (PoC) by cyberbro` — confirming PHP code was executed server-side.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- **Full RCE:** Uploaded PHP file executes on the server — replacing the PoC payload with `<?php system($_GET['cmd']); ?>` gives an instant OS shell to any unauthenticated user who knows the upload path.
- **Persistent backdoor:** Uploaded files persist in `/uploads/` — the webshell remains accessible after the attacker logs out, providing persistent server access.

## Remediation
- **Validate file type server-side:** Check MIME type via magic bytes (e.g., `finfo_file()`), not the client-supplied `Content-Type` or file extension.
- **Whitelist extensions strictly:** Reject any upload where the extension is not in `[jpg, jpeg, png, gif]` — block `.php`, `.php5`, `.phtml`, and all PHP variants.
- **Never serve uploads from a PHP-executable directory:** Store uploaded files outside the web root or in a directory configured with `php_flag engine off` — files should be served as static assets only.
- **Rename uploaded files:** Generate a random filename with a forced safe extension on upload — never preserve the user-supplied filename.
