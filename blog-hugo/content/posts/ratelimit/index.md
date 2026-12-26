---
title: "No Rate Limit on Password Reset Endpoint Allows Email Bombing"
date: 2026-11-15
slug: "ratelimit"
categories: ["No Rate Limiting"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "No Rate Limit on Password Reset Endpoint Allows Email Bombing Vulnerability Type Missing Rate Limiting Summary The password reset endpoint at does not implement any rate limiting. An attacker can..."
summary: "No Rate Limit on Password Reset Endpoint Allows Email Bombing Vulnerability Type Missing Rate Limiting Summary The password reset endpoint at does not implement any rate limiting. An attacker can..."
ShowToc: true
TocOpen: false
---
No Rate Limit on Password Reset Endpoint Allows Email Bombing

## Vulnerability Type
Missing Rate Limiting

## Summary
The password reset endpoint at `https://ratelimit.pwnedbox.site/resetpassword.php` does not implement any rate limiting. An attacker can send unlimited password reset emails to any registered email address without being blocked or throttled. During testing, 51 requests were sent using Burp Suite Intruder and all returned `HTTP 200`, proving the target inbox can be flooded with reset emails in seconds.

## Vulnerable Endpoint
`POST https://ratelimit.pwnedbox.site/resetpassword.php
Target: POST /ratelimit/resetpassword.php (or /index.php)
Parameter: email`

## Steps to Reproduce
1. Navigate to `https://ratelimit.pwnedbox.site/resetpassword.php`
2. Enter a registered email and submit the password reset form
3. Intercept the `POST /resetpassword.php` request in Burp Suite
4. Send to Intruder, mark a numeric position in the request as the payload position
5. Set payload type to Numbers (sequential, 9–59, 51 requests) and start the attack
6. All 51 requests return `HTTP 200` — no lockout or throttling triggered
7. Target inbox receives 50+ “Password reset instructions” emails

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- An attacker can flood any registered user’s inbox with unlimited password reset emails, causing email bombing and disrupting the user’s account access.

## Recommendation for fix
- Limit password reset requests to 3 per email address per hour
- Return `HTTP 429` when the limit is exceeded
- Add CAPTCHA on the password reset **form**
