---
title: "Open Redirect via Double-Slash Protocol-Relative URL on Base Endpoint"
date: 2026-11-15
slug: "affirm"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Double-Slash Protocol-Relative URL on Base Endpoint Vulnerability Type Open Redirect Summary The application fails to validate redirect destinations when a double-slash ( ) is..."
summary: "Open Redirect via Double-Slash Protocol-Relative URL on Base Endpoint Vulnerability Type Open Redirect Summary The application fails to validate redirect destinations when a double-slash ( ) is..."
ShowToc: true
TocOpen: false
---
Open Redirect via Double-Slash Protocol-Relative URL on Base Endpoint

## Vulnerability Type
Open Redirect

## Summary
The application fails to validate redirect destinations when a double-slash (`//`) is appended directly to the base URL. This allows an attacker to redirect users to any arbitrary external domain while the URL appears to originate from the trusted `affirm.pwnedbox.site` domain.

## Vulnerable Endpoint
`https://affirm.pwnedbox.site/`

## Steps to Reproduce
1. Open a browser
2. Navigate to the following URL:

```
   https://affirm.pwnedbox.site//bing.com
```

3. Observe that the browser redirects away from `affirm.pwnedbox.site` to `bing.com`

## Payload Used
```
https://affirm.pwnedbox.site//bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Phishing via trusted Affirm domain link

## Recommendation for fix
- Enforce strict same-origin or allowlist-based redirect validation
- Reject URLs containing `//`, `\/`, or external hostnames
- Use relative paths only for redirects
