---
title: "Open Redirect via Unsanitized url Query Parameter on Dedicated Redirect Endpoint"
date: 2026-11-15
slug: "redirect"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Unsanitized Query Parameter on Dedicated Redirect Endpoint Vulnerability Type Open-Redirect Summary The application at exposes a dedicated redirect endpoint that accepts a parameter..."
summary: "Open Redirect via Unsanitized Query Parameter on Dedicated Redirect Endpoint Vulnerability Type Open-Redirect Summary The application at exposes a dedicated redirect endpoint that accepts a parameter..."
ShowToc: true
TocOpen: false
---
Open Redirect via Unsanitized `url` Query Parameter on Dedicated Redirect Endpoint

## Vulnerability Type
Open-Redirect

## Summary
The application at `redirect.pwnedbox.site` exposes a dedicated `/` redirect endpoint that accepts a `url` parameter with no domain validation. Any user visiting a crafted link is silently forwarded to an arbitrary external domain. The existence of a purpose-built redirect endpoint with zero allowlist enforcement makes this a textbook open redirect vulnerability.

## Vulnerable Endpoint
```
https://redirect.pwnedbox.site/?url=
```

## Steps to Reproduce
1. Open browser and navigate to:

```
   https://redirect.pwnedbox.site/?url=https://bing.com
```

2. Observe the DevPulse page loads from trusted domain `redirect.pwnedbox.site`
3. The `url` parameter value is processed without validation
4. Browser is immediately redirected to `bing.com`

## Payload Used
```
?url=https://bing.com
```
## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact
- Phishing via trusted DevPulse domain — victims expect external article links

## Recommendation for fix
- Allowlist only known publisher domains in the `url` parameter
