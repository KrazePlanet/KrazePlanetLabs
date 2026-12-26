---
title: "No Rate Limit on Comment Endpoint Allows Comment Flooding / Spam"
date: 2026-11-15
slug: "load"
categories: ["No Rate Limiting"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "No Rate Limit on Comment Endpoint Allows Comment Flooding / Spam Vulnerability Type Missing Rate Limiting Summary The comment submission endpoint at does not implement any rate limiting. An attacker..."
summary: "No Rate Limit on Comment Endpoint Allows Comment Flooding / Spam Vulnerability Type Missing Rate Limiting Summary The comment submission endpoint at does not implement any rate limiting. An attacker..."
ShowToc: true
TocOpen: false
---
No Rate Limit on Comment Endpoint Allows Comment Flooding / Spam

## Vulnerability Type
Missing Rate Limiting

## Summary
The comment submission endpoint at `https://load.pwnedbox.site/index.php` does not implement any rate limiting. An attacker can post unlimited comments on any gift exchange post without being blocked or throttled. During testing, 50 requests were sent using Burp Suite Intruder with a wordlist payload on the `comment` parameter. All requests returned `HTTP 302` and 170+ comments were successfully posted by a single user (`u/cyberbro`) within seconds.

## Vulnerable Endpoint
`POST https://load.pwnedbox.site/index.php
Parameters: author, comment`

## Steps to Reproduce
1. Navigate to a gift post on `https://load.pwnedbox.site`
2. Post a comment and intercept the `POST /index.php` request in Burp Suite
3. Send to Intruder, set the `comment` parameter value as the payload position
4. Set payload type to Simple list (wordlist, 50 entries) and start the attack
5. All 50 requests return `HTTP 302` — no lockout or throttling triggered
6. Reload the post page — 170+ comments posted by the same user are visible

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact
- An attacker can flood any post with hundreds of spam comments, disrupting the community and abusing other users on the platform.

## Recommendation for fix
- Limit comment submissions to a maximum of 5 per user per minute
- Return `HTTP 429` when the rate limit is exceeded
- Add server-side validation to detect and block rapid repeated submissions from the same session or IP
