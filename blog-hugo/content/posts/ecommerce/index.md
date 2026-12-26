---
title: "Local File Inclusion - E-Commerce Invoice & Template Renderer"
date: 2026-11-15
slug: "ecommerce"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - E-Commerce Invoice & Template Renderer Description Affected URL: ApexMart Merchant Portal's Document Renderer tab exposes a 'File & Template Rendering Engine' via the..."
summary: "Local File Inclusion - E-Commerce Invoice & Template Renderer Description Affected URL: ApexMart Merchant Portal's Document Renderer tab exposes a 'File & Template Rendering Engine' via the..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - E-Commerce Invoice & Template Renderer

## Description
**Affected URL:** `https://ecommerce.pwnedbox.site/?tab=viewer&file=`
ApexMart Merchant Portal's **Document Renderer** tab exposes a "File & Template Rendering Engine" via the `file` parameter. The UI itself displays a **"Server Access"** warning badge, yet the parameter accepts raw filesystem paths with no sanitization or path restriction. An authenticated admin can supply `../` traversal sequences to read any file accessible to the web server. The file content is rendered inside `<div class="file-viewer-display">` with a **Download Raw** button — enabling direct exfiltration. The raw traversal payload is reflected in both the input field and the file subtitle.

## Steps to Reproduce
1. Log in to ApexMart Merchant Portal at `https://ecommerce.pwnedbox.site/` (ADMIN v5.8).
2. Navigate to **Document Renderer** tab — observe "File & Template Rendering Engine" input with **"Server Access"** badge.
3. Enter a path traversal payload in the file input:

../../../../../../../../../../../../../../../../etc/passwd

4. Click **Render Document**.
5. The server responds HTTP 200 — `/etc/passwd` is rendered in the file viewer. URL becomes:

https://ecommerce.pwnedbox.site/?tab=viewer&file=../../../../../../../../../../../../../../../../etc/passwd

6. *(Burp Intruder):* All traversal depths from 3 onward return HTTP 200 (response length ~9637–9832), confirming no depth restriction.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- Admin-accessible arbitrary file read + download — `.env`, payment gateway configs, and order DB credentials are all reachable on an e-commerce server.
- **"Server Access"** badge confirms the app is aware of the risk yet ships no controls — intentional design flaw or unreviewed debug feature left in production.

## Remediation
- Replace raw `file` path input with an internal template ID registry — never accept filesystem paths from user input.
- Canonicalize with `realpath()` and jail to the templates directory before any read operation.
- Remove the "Server Access" feature from production entirely; if needed for ops, restrict to server-local access only (localhost/VPN).
