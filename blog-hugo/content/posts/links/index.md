---
title: "Open Redirect via Protocol-Relative Double-Slash Path Injection on Omise Payment Gateway Domain"
date: 2026-11-15
slug: "links"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Protocol-Relative Double-Slash Path Injection on Omise Payment Gateway Domain Vulnerability Type Open Redirect Summary The Omise Developer Blog at is vulnerable to a path-based open..."
summary: "Open Redirect via Protocol-Relative Double-Slash Path Injection on Omise Payment Gateway Domain Vulnerability Type Open Redirect Summary The Omise Developer Blog at is vulnerable to a path-based open..."
ShowToc: true
TocOpen: false
---
Open Redirect via Protocol-Relative Double-Slash Path Injection on Omise Payment Gateway Domain

## Vulnerability Type
Open Redirect

## Summary
The Omise Developer Blog at `links.pwnedbox.site` is vulnerable to a path-based open redirect triggered by appending `//bing.com` directly to the base URL — no query parameter required. The server fails to normalize the path and interprets `//bing.com` as a protocol-relative external URL, silently redirecting users away from the trusted Omise domain. Given Omise’s role as a **payment gateway**, this vulnerability carries significantly elevated risk for financial phishing attacks.

## Vulnerable Endpoint
```
https://links.pwnedbox.site/
```

## Steps to Reproduce
1. Open browser and navigate to:

```
   https://links.pwnedbox.site//bing.com
```

2. Observe the legitimate Omise Developer Blog loads from trusted domain
3. No query parameter is involved — redirect triggered purely via path
4. Browser is redirected to external domain `bing.com`

## Payload Used
```
https://links.pwnedbox.site//bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Credential Phishing
- Session Token Theft

## Recommendation for fix
- Allowlist only internal/relative paths in `url` and `redir` params
- Reject any value containing `://` or external hostname
