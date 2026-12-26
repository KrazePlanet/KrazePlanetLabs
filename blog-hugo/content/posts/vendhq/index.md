---
title: "Open Redirect via Protocol-Relative Path Injection Directly in URL Path"
date: 2026-11-15
slug: "vendhq"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Protocol-Relative Path Injection Directly in URL Path Vulnerability Type Open Redirect Summary The Vend POS application at is vulnerable to an open redirect triggered directly in..."
summary: "Open Redirect via Protocol-Relative Path Injection Directly in URL Path Vulnerability Type Open Redirect Summary The Vend POS application at is vulnerable to an open redirect triggered directly in..."
ShowToc: true
TocOpen: false
---
Open Redirect via Protocol-Relative Path Injection Directly in URL Path

## Vulnerability Type
Open Redirect

## Summary
The Vend POS application at `vendhq.pwnedbox.site` is vulnerable to an open redirect triggered directly in the **URL path** — no query parameter is involved. Appending `//bing.com` to the base URL causes the server to interpret the double-slash as a protocol-relative URL and redirect the user to an arbitrary external domain. This variant is particularly dangerous as it bypasses parameter-focused security filters entirely

## Vulnerable Endpoint
`https://vendhq.pwnedbox.site/`

## Steps to Reproduce
1. Open browser and navigate to:

```
   https://vendhq.pwnedbox.site//bing.com
```

2. Observe the Vend POS homepage loads briefly from the trusted domain
3. Browser silently redirects to external domain `bing.com`
4. No query parameter is used — the redirect is triggered purely via path manipulation

## Payload Used
```
https://vendhq.pwnedbox.site//bing.com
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
