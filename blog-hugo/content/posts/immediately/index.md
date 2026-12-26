---
title: "Open Redirect via next Parameter on Login Page Enables Post-Auth Credential Theft"
date: 2026-11-15
slug: "immediately"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Parameter on Login Page Enables Post-Auth Credential Theft Vulnerability Type Open Redirect Summary The Weblate login endpoint at accepts an unsanitized parameter that redirects..."
summary: "Open Redirect via Parameter on Login Page Enables Post-Auth Credential Theft Vulnerability Type Open Redirect Summary The Weblate login endpoint at accepts an unsanitized parameter that redirects..."
ShowToc: true
TocOpen: false
---
Open Redirect via `next` Parameter on Login Page Enables Post-Auth Credential Theft

## Vulnerability Type
Open Redirect

## Summary
The Weblate login endpoint at `immediately.pwnedbox.site` accepts an unsanitized `next` parameter that redirects users after authentication. Using a triple-slash (`///`) bypass, an attacker can redirect victims to any external domain after they sign in — including via GitHub, GitLab, or Google OAuth. This is especially critical as the redirect fires **after a successful login**, making it a direct vector for session token or credential theft.

## Vulnerable Endpoint
`https://immediately.pwnedbox.site/accounts/login/?next=`

## Steps to Reproduce
1. Open browser and navigate to:

```
   https://immediately.pwnedbox.site/accounts/login/?next=///bing.com
```

2. Observe the legitimate Weblate Sign In page loads on the trusted domain
3. The `next` parameter contains `///bing.com` — bypassing single/double slash filters
4. After the redirect logic processes, browser is sent to `bing.com`

## Payload Used
```
?next=///bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Post-login session token leakage via `Referer` header to attacker domain

## Recommendation for fix

- Reject any `next` value not starting with a single `/` followed by a letter (e.g. regex: `^/[a-zA-Z]`)
-  Reject any value with external `://` or non-whitelisted hostnames
