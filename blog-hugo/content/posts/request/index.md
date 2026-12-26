---
title: "No Rate Limit on Password Reset Endpoint Allows Email Bombing"
date: 2026-11-15
slug: "request"
categories: ["No Rate Limiting"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "No Rate Limit on Password Reset Endpoint Allows Email Bombing Vulnerability Type Missing Rate Limiting on Password Reset Summary The password reset endpoint at does not implement any rate limiting...."
summary: "No Rate Limit on Password Reset Endpoint Allows Email Bombing Vulnerability Type Missing Rate Limiting on Password Reset Summary The password reset endpoint at does not implement any rate limiting...."
ShowToc: true
TocOpen: false
---
No Rate Limit on Password Reset Endpoint Allows Email Bombing

## Vulnerability Type
Missing Rate Limiting on Password Reset

## Summary
The password reset endpoint at `https://request.pwnedbox.site/index.php` does not implement any rate limiting. An attacker can send unlimited password reset emails to any registered email address in rapid succession without being blocked or throttled. During testing, 51 requests were sent using Burp Suite Intruder and all returned `HTTP 200`, resulting in 50+ password reset emails being delivered to the target inbox within seconds.

## Vulnerable Endpoint
`POST https://request.pwnedbox.site/index.php
Parameter: email`

## Steps to Reproduce
1. Navigate to `https://request.pwnedbox.site/index.php#reset-section`
2. Enter a registered email and submit the password reset form
3. Intercept the `POST /index.php` request in Burp Suite
4. Send to Intruder, set a numeric payload position in the request (Sniper)
5. Set payload type to Numbers (sequential, 9–59, 51 requests) and start the attack
6. All 51 requests return `HTTP 200` — no lockout or throttling triggered
7. Check the target inbox — 50+  Reset your password” emails received

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact
- An attacker can flood any registered user’s inbox with unlimited password reset emails, causing email bombing and disrupting the user’s access to their account.

## Recommendation for fix
- Implement rate limiting (e.g. max 5 attempts per IP per 15 minutes)
- Return HTTP 429 when the rate limit is exceeded
