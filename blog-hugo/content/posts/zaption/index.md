---
title: "Open Redirect Filter Bypass via Absolute URL in returnTo Parameter on /logout Endpoint"
date: 2026-11-15
slug: "zaption"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect Filter Bypass via Absolute URL in Parameter on Endpoint Vulnerability Type Open Redirect Summary The Zaption application at uses a parameter on its endpoint to redirect users after..."
summary: "Open Redirect Filter Bypass via Absolute URL in Parameter on Endpoint Vulnerability Type Open Redirect Summary The Zaption application at uses a parameter on its endpoint to redirect users after..."
ShowToc: true
TocOpen: false
---
Open Redirect Filter Bypass via Absolute URL in `returnTo` Parameter on `/logout` Endpoint

## Vulnerability Type
Open Redirect

## Summary
The Zaption application at `zaption.pwnedbox.site` uses a `returnTo` parameter on its `/logout` endpoint to redirect users after sign-out. The application appears to implement a filter accepting relative paths (e.g., `returnTo=/`) but fails to block absolute external URLs (e.g., `returnTo=https://bing.com`), allowing a complete filter bypass. An attacker can craft a logout link that redirects victims to a cloned Zaption login page — perfectly positioned for credential re-harvesting since the user just signed out.

## Vulnerable Endpoint
```
https://zaption.pwnedbox.site/logout?returnTo=
```
## Steps to Reproduce
1. Log in to `zaption.pwnedbox.site` (account: `gekko`)
2. Hover over **“Sign out”** — observe legitimate URL:

```
   https://zaption.pwnedbox.site/logout?returnTo=/
```

3. Navigate to crafted payload:

```
   https://zaption.pwnedbox.site/logout?returnTo=https://bing.com
```

4. Observe session is terminated on the trusted Zaption domain
5. Browser is redirected to external domain `bing.com` instead of `/`

## Payload Used
```
?returnTo=https://bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Post-logout credential phishing

## Recommendation for fix
- Enforce strict relative-path-only check: `returnTo` must match `^/[^/\\]` regex
- Reject any value containing `://`, `//`, or external hostname
