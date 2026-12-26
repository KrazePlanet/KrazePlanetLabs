---
title: "Open Redirect via @ Allowlist Bypass in redirect_to Parameter on Tumblr SSO Logout Endpoint"
date: 2026-11-15
slug: "sso"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Allowlist Bypass in Parameter on Tumblr SSO Logout Endpoint Vulnerability Type Open Redirect Summary The Tumblr SSO endpoint at uses a parameter on logout and validates that the..."
summary: "Open Redirect via Allowlist Bypass in Parameter on Tumblr SSO Logout Endpoint Vulnerability Type Open Redirect Summary The Tumblr SSO endpoint at uses a parameter on logout and validates that the..."
ShowToc: true
TocOpen: false
---
Open Redirect via `\@` Allowlist Bypass in `redirect_to` Parameter on Tumblr SSO Logout Endpoint

## Vulnerability Type
Open Redirect

## Summary
The Tumblr SSO endpoint at `sso.pwnedbox.site` uses a `redirect_to` parameter on logout and validates that the destination contains `www.tumblr.com`. However, this allowlist check is bypassable using a `\@` (backslash-AT) injection — the filter sees `www.tumblr.com` as the hostname, but the browser resolves `bing.com` as the actual destination. This is a **domain allowlist bypass**, not a simple open redirect — making it significantly more dangerous.

## Vulnerable Endpoint
```
https://sso.pwnedbox.site/?action=logout&redirect_to=
```

## Steps to Reproduce
1. Log in to `sso.pwnedbox.site` (Tumblr SSO)
2. Hover over **“Log out”** — observe legitimate URL in status bar:

```
   https://sso.pwnedbox.site/?action=logout&redirect_to=https://www.tumblr.com/dashboard
```

3. Navigate to crafted bypass payload:

```
   https://sso.pwnedbox.site/?action=logout&redirect_to=https://bing.com%5C%40www.tumblr.com
```

4. Session is terminated on trusted SSO domain
5. Browser redirects to `bing.com` — not `www.tumblr.com`

## Payload Used
```
redirect_to=https://bing.com%5C%40www.tumblr.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Phishing

## Recommendation for fix
- Use an exact allowlist: `["https://www.tumblr.com/dashboard", ...]` or validate via `URL()` API
- Parse `redirect_to` using a proper URL parser — extract and compare **hostname only**, not full string match.
