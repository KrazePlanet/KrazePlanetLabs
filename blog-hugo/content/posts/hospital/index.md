---
title: "Local File Inclusion - Hospital EMR Medical Report Viewer"
date: 2026-11-15
slug: "hospital"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - Hospital EMR Medical Report Viewer Description Affected URL: MediCore Regional Hospital's Electronic Medical Records (EMR) portal loads patient medical reports via the..."
summary: "Local File Inclusion - Hospital EMR Medical Report Viewer Description Affected URL: MediCore Regional Hospital's Electronic Medical Records (EMR) portal loads patient medical reports via the..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - Hospital EMR Medical Report Viewer

## Description
**Affected URL:** `https://hospital.pwnedbox.site/?section=dashboard&report=`
MediCore Regional Hospital's Electronic Medical Records (EMR) portal loads patient medical reports via the `report` parameter (e.g., `?report=file.txt`). The parameter is passed directly to a file read function without sanitization or path jailing. An authenticated clinician can supply `../` traversal sequences to read arbitrary files from the server filesystem outside the reports directory. The file content is rendered inside the patient dashboard under the label **"Report File Path — Direct Viewer Access"** and tagged as **"EMR DOCUMENT"** — confirming the unsanitized input reaches the filesystem operation directly.

## Steps to Reproduce
1. Log in to MediCore EMR at `https://hospital.pwnedbox.site/` (observed: `dr.nambiar | Internal Medicine`).
2. Navigate to **Patient Dashboard** — observe reports loaded via the `report` parameter:

https://hospital.pwnedbox.site/?section=dashboard&report=file.txt

3. Replace the `report` value with a path traversal payload:

https://hospital.pwnedbox.site/?section=dashboard&report=../../../../../../../../../../../../../../../../etc/passwd

4. Click **Load Report** — the server responds HTTP 200 and renders `/etc/passwd` contents in the report viewer panel alongside patient James R. Mitchell's (P-1001) live dashboard data.
5. *(Burp Intruder):* All traversal depths from 3 onward return HTTP 200 (response length ~17829–18030), confirming no depth restriction.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **PHI + server file exposure in one session:** The same authenticated session that accesses real patient records (name, DOB, blood type, ward, physician) can read `/etc/passwd`, DB configs, and EMR application credentials — a catastrophic HIPAA breach scenario.
- **Arbitrary file read on a healthcare system** — patient database files, prescription records, and imaging report paths are all reachable via the same vector.

## Remediation
- **Replace raw path input with report IDs:** Map report identifiers to file paths server-side (e.g., `report=1001-medical`) — never accept filesystem paths from user input.
- **Canonicalize and jail:** Resolve with `realpath()` and enforce the path falls strictly within the designated reports directory before reading.
- **Block traversal sequences:** Reject inputs containing `../`, absolute paths, or non-`.txt`/`.pdf` extensions at the input validation layer.
