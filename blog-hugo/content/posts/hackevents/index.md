---
title: "Open Redirect via Unvalidated url Parameter on /redirect Endpoint"
date: 2026-11-15
slug: "hackevents"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Open Redirect via Unvalidated Parameter on Endpoint Vulnerability Type Open Redirect Summary The endpoint on accepts a user-controlled parameter without validating the destination domain. Any user..."
summary: "Open Redirect via Unvalidated Parameter on Endpoint Vulnerability Type Open Redirect Summary The endpoint on accepts a user-controlled parameter without validating the destination domain. Any user..."
ShowToc: true
TocOpen: false
---
Open Redirect via Unvalidated `url` Parameter on `/redirect` Endpoint

## Vulnerability Type
Open Redirect

## Summary
The `/redirect` endpoint on `hackevents.pwnedbox.site` accepts a user-controlled `url` parameter without validating the destination domain. Any user clicking a link from the trusted HackerOne Events domain can be silently redirected to an arbitrary external website.

## Vulnerable Endpoint
`https://hackevents.pwnedbox.site/redirect?url=`

## Steps to Reproduce
1. Open browser and navigate to:

```
   https://hackevents.pwnedbox.site/redirect?url=https://bing.com
```

2. Observe the request originates from the trusted `hackevents.pwnedbox.site` domain
3. Browser is redirected to external domain `bing.com` without any warning

## Payload Used
```
https://hackevents.pwnedbox.site/redirect?url=https://bing.com
```

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact
- Phishing via trusted HackerOne brand — high-value target for security community
- 
## Recommendation for fix
- Allowlist only internal domains in the `url` parameter
- Reject any value with external `://` or non-whitelisted hostnames
- Replace open redirect with server-side route mapping (index → path)
