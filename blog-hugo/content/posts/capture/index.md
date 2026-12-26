---
title: "Screenshot Tool - SSRF via URL Preview Parameter"
date: 2026-11-15
slug: "capture"
categories: ["Server-Side Request Forgery"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Screenshot Tool - SSRF via URL Preview Parameter Description Affected URL: https://capture.pwnedbox.site/ The LinkSnap application provides a 'Generate Preview' feature that fetches a user-supplied..."
summary: "Screenshot Tool - SSRF via URL Preview Parameter Description Affected URL: https://capture.pwnedbox.site/ The LinkSnap application provides a 'Generate Preview' feature that fetches a user-supplied..."
ShowToc: true
TocOpen: false
---
Screenshot Tool - SSRF via URL Preview Parameter

## Description
**Affected URL:** https://capture.pwnedbox.site/
The LinkSnap application provides a "Generate Preview" feature that fetches
a user-supplied URL server-side to extract page metadata and generate a
screenshot card. The `url` parameter is passed directly to a server-side
request without protocol or destination validation.

This allows an attacker to supply arbitrary URLs including internal addresses
and local file paths, causing the server to make requests on their behalf —
a Server-Side Request Forgery (SSRF) vulnerability.

## Steps to Reproduce
1. Log in to LinkSnap at https://capture.pwnedbox.site/
2. Navigate to Compose and enter any text in the post field.
3. In the Link URL field, enter a URL and click Generate Preview.
4. Intercept the request in Burp Suite. The POST request is sent to
   https://capture.pwnedbox.site/ with the body:
   url=https://google.com&generate=1
5. Replace the url value with your Burp Collaborator URL:
   url=https://5msnftyel71cwin4r23udgxin9t0hr5g.oastify.com&generate=1
6. Forward the request. Observe DNS and HTTP hits in Burp Collaborator,
   confirming server-side request execution (Blind SSRF confirmed).
7. Now replace url with a local file path:
   url=file:///etc/passwd&generate=1
8. Forward the request. The response shows the full contents of
   /etc/passwd rendered in the Raw Response section of the preview card.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
An attacker can read sensitive local files from the server using the
file:// protocol via the url parameter. The full contents of /etc/passwd
were retrieved, exposing all system user accounts. Further exploitation
could allow reading application config files or private keys stored on disk.

## Remediation
1. Block non-HTTP protocols — reject file://, gopher://, dict://
   in any user-supplied URL field.

2. Validate the url parameter against an allowlist of allowed public
   HTTPS destinations only.

3. After DNS resolution, block requests to private/internal IP ranges —
   127.0.0.1, 10.0.0.0/8, 192.168.0.0/16, 172.16.0.0/12.
