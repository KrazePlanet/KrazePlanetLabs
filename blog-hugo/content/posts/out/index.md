---
title: "Open Redirect via Unsanitized url Parameter on Outbound Link Tracking Endpoint — Semrush"
date: 2026-11-15
slug: "out"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Unsanitized Parameter on Outbound Link Tracking Endpoint — Semrush Vulnerability Type Summary The Semrush application at uses a parameter to route users from internal “Visit Page”..."
summary: "Open Redirect via Unsanitized Parameter on Outbound Link Tracking Endpoint — Semrush Vulnerability Type Summary The Semrush application at uses a parameter to route users from internal “Visit Page”..."
ShowToc: true
TocOpen: false
---
Open Redirect via Unsanitized `url` Parameter on Outbound Link Tracking Endpoint — Semrush

## Vulnerability Type

## Summary
The Semrush application at `out.pwnedbox.site` uses a `?url=` parameter to route users from internal “Visit Page” buttons to external destinations (e.g., semrush.com feature pages). This same parameter accepts arbitrary external URLs without domain validation, allowing an attacker to craft a trusted Semrush link that silently redirects victims to any malicious destination.

## Vulnerable Endpoint
```
https://out.pwnedbox.site/?url=
```

## Steps to Reproduce
1. Open browser and navigate to:

```
   https://out.pwnedbox.site/?url=https://bing.com
```

2. Observe the request originates from trusted `out.pwnedbox.site` domain
3. The `url` parameter is processed with zero domain validation
4. Browser is immediately redirected to `bing.com`

## Payload Used
```
?url=https://bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Phishing via trusted Semrush brand targeting SEO/marketing professionals

## Recommendation for fix
- Allowlist only `semrush.com` and owned domains in the `url` parameter
