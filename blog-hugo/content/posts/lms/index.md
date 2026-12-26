---
title: "Local File Inclusion - LMS Course Resource Viewer"
date: 2026-11-15
slug: "lms"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - LMS Course Resource Viewer !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile -- Description Affected URL:..."
summary: "Local File Inclusion - LMS Course Resource Viewer !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile -- Description Affected URL:..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - LMS Course Resource Viewer
&lt;!-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile --&gt;

## Description
**Affected URL:** `https://lms.pwnedbox.site/?view=course&course=web-security&section=instructor&resource=`
EduTrack LMS serves course resources (documents, materials) to enrolled students via the `resource` parameter. The parameter value is passed directly to a file read function without sanitization or path jailing, allowing an authenticated student to supply `../` traversal sequences and read arbitrary files from the server filesystem. The application renders the file contents inside the resource viewer with a **Download** button — enabling direct file exfiltration. The traversal payload is reflected back in the resource header, confirming unsanitized input reaches the filesystem operation.

## Steps to Reproduce
1. Log in to EduTrack LMS at `https://lms.pwnedbox.site/` (observed: `student@edutrack.local`).
2. Navigate to a course — observe the `resource` parameter used to load course materials:

https://lms.pwnedbox.site/?view=course&course=web-security&section=instructor&resource=syllabus.pdf

3. Replace the `resource` value with a path traversal payload:

https://lms.pwnedbox.site/?view=course&course=web-security&section=instructor&resource=../../../../../../../../../../../../../../../../etc/passwd

4. The server responds HTTP 200 — `/etc/passwd` contents are rendered inside the resource viewer under course `CYB-301`.
5. The breadcrumb updates to `Courses / CYB-301 / passwd` and the payload `../../../../../../etc/passwd` is reflected in the resource title header — confirming unsanitized input is used directly in the file operation.
6. A **Download** button is present — the file can be exfiltrated directly.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Student-accessible arbitrary file read + download:** Any enrolled student can read and download server files — no elevated privilege needed.
- **Multi-parameter attack surface:** Four parameters (`view`, `course`, `section`, `resource`) are present — `resource` is exploited here, but `course` and `section` may expose additional inclusion points.
- **Sensitive academic & infrastructure data at risk:** LMS servers typically store student PII, grade databases, course configs, and institutional credentials — all reachable via the same vector targeting `config.php`, `.env`, or database files.
- **Payload reflected in UI:** The raw traversal path is displayed in the resource header — confirming zero input sanitization and aiding further exploitation.

## Remediation
- **Whitelist resource identifiers:** Accept only known resource IDs or filenames mapped server-side to actual file paths — never pass the raw `resource` value to any file operation.
- **Canonicalize and jail:** Resolve with `realpath()` and assert the final path starts strictly within the course resources directory before reading.
- **Reject traversal sequences:** Strip or block `../`, `..\`, and URL-encoded variants (`%2e%2e%2f`) at input validation before any file operation.
- **Sanitize reflected input:** Never render raw user input back in the UI — the payload appearing in the resource header indicates a secondary reflected input handling flaw.
- **Restrict Download endpoint:** The download function should validate file ownership against the authenticated user's enrolled courses — not serve arbitrary filesystem paths.
