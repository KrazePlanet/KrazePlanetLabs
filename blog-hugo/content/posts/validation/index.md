---
title: "Open Redirect via url Parameter on Slack SSO Login Endpoint"
date: 2026-11-15
slug: "validation"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Parameter on Slack SSO Login Endpoint Vulnerability Type Open Redirect Summary The Slack SSO login page at accepts an unsanitized parameter that redirects users to arbitrary..."
summary: "Open Redirect via Parameter on Slack SSO Login Endpoint Vulnerability Type Open Redirect Summary The Slack SSO login page at accepts an unsanitized parameter that redirects users to arbitrary..."
ShowToc: true
TocOpen: false
---
Open Redirect via `url` Parameter on Slack SSO Login Endpoint

## Vulnerability Type
Open Redirect

## Summary
The Slack SSO login page at `validation.pwnedbox.site` accepts an unsanitized `url` parameter that redirects users to arbitrary external domains after page load. Since this occurs on a **login page**, it is significantly more dangerous — an attacker can redirect victims to a cloned login page to harvest credentials.
## Vulnerable Endpoint
`https://validation.pwnedbox.site/?redir=llink?url=/messages`

## Steps to Reproduce
1. Open browser and visit:

```
   https://validation.pwnedbox.site/?redir=llink?url=https://bing.com
```

2. Observe the Slack “Sign in to Acme” login page loads from trusted domain
3. After redirect logic triggers, browser is sent to `bing.com`

## Payload Used
```
?redir=llink?url=https://bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)

## Impact
- Credential Phishing
- Session Token Theft

## Recommendation for fix
- Allowlist only internal/relative paths in `url` and `redir` params
- Reject any value containing `://` or external hostname
