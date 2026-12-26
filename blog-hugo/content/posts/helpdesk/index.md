---
title: "Local File Inclusion - Help Desk Attachment Preview"
date: 2026-11-15
slug: "helpdesk"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - Help Desk Attachment Preview Description Affected URL: SupportDesk Pro's Attachment Viewer allows authenticated users to preview support ticket attachments via the parameter..."
summary: "Local File Inclusion - Help Desk Attachment Preview Description Affected URL: SupportDesk Pro's Attachment Viewer allows authenticated users to preview support ticket attachments via the parameter..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - Help Desk Attachment Preview

## Description
**Affected URL:** `https://helpdesk.pwnedbox.site/?tab=&attach=`
SupportDesk Pro's Attachment Viewer allows authenticated users to preview support ticket attachments via the `attach` parameter (and `tab` parameter for navigation context). Both parameters accept raw file paths and are passed directly to the file read function without sanitization or path restriction. An authenticated user can supply an absolute path (e.g., `/etc/passwd`) to read and **download** any file accessible to the web server process — the application renders the file content and presents a **Download** button, enabling direct exfiltration of sensitive server files.

## Steps to Reproduce
1. Log in to SupportDesk Pro at `https://helpdesk.pwnedbox.site/` (observed: `support.admin@corp.internal`).
2. Navigate to **Files → attachments** in the sidebar — observe the Attachment Viewer with legitimate ticket files:
   - `ticket_1042_screenshot.txt`
   - `ticket_1039_error_log.txt`
   - `ticket_1035_config_diff.txt`
3. In the **Attachment File Access** input box, enter:

/etc/passwd

4. Click **Preview**.
5. The application renders the full contents of `/etc/passwd` in the viewer panel, with a **Download** button — URL becomes:

https://helpdesk.pwnedbox.site/?tab=/etc/passwd&attach=/etc/passwd

## POC (Proof of Concept)
![](poc1.png)

## Impact
- **Authenticated arbitrary file read + download:** Any logged-in user can read AND download any file the web server can access — `/etc/passwd`, `.env`, `config.php`, SSH private keys, database credentials.
- **Internal infrastructure exposure:** The app is used by `corp.internal` accounts — ticket attachments such as `ticket_1035_config_diff.txt` suggest config files and error logs are stored here, making this a high-value target for lateral movement.
- **Download functionality amplifies risk:** Unlike a read-only viewer, the Download button enables silent, bulk file exfiltration with no additional steps.

## Remediation
- **Whitelist attachment references by ID, not path:** Store attachments with an internal ID (e.g., `attach=1042`) mapped server-side to the actual file path — never accept raw filesystem paths from user input.
- **Canonicalize and jail:** Resolve the path with `realpath()` and enforce it falls within the designated attachments directory before reading or serving the file.
- **Reject absolute paths and traversal sequences:** Block any input starting with `/`, containing `../`, or URL-encoded equivalents at the input validation layer.
- **Enforce least privilege:** The web server process should have read access only to the attachments directory — not `/etc/`, `/home/`, or application config paths.
