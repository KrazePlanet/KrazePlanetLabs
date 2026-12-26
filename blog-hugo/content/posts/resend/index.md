---
title: "Missing Rate Limiting on 5-Digit OTP Verification Endpoint"
date: 2026-11-15
slug: "resend"
categories: ["No Rate Limiting"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Missing Rate Limiting on 5-Digit OTP Verification Endpoint Vulnerability Type Missing Rate Limiting / Broken Authentication Summary The 5-digit OTP verification endpoint at has no rate limiting...."
summary: "Missing Rate Limiting on 5-Digit OTP Verification Endpoint Vulnerability Type Missing Rate Limiting / Broken Authentication Summary The 5-digit OTP verification endpoint at has no rate limiting...."
ShowToc: true
TocOpen: false
---
Missing Rate Limiting on 5-Digit OTP Verification Endpoint

## Vulnerability Type
Missing Rate Limiting / Broken Authentication

## Summary
The 5-digit OTP verification endpoint at `https://resend.pwnedbox.site/nim/submit.php` has no rate limiting. During testing, 101 sequential OTP values were submitted via Burp Suite Intruder and all returned `HTTP 303` with no throttling, lockout, or CAPTCHA triggered.

## Vulnerable Endpoint
`POST `https://resend.pwnedbox.site/nim/submit.php``

## Steps to Reproduce
1. Navigate to `https://resend.pwnedbox.site` and enter a valid phone number and NIN to reach the OTP verification step.
2. Intercept the OTP submission request in Burp Suite Proxy.
3. Send the intercepted request to Burp Intruder.
4. Set the `otp` parameter value as the payload position.
5. Configure payload type: Numbers, Sequential, From: `11111`, To: `11211`, Step: `1`, Min/Max integer digits: `5`.
6. Launch the Sniper attack.
7. Observe that all 101 requests return `HTTP 303` with no rate limiting enforced.

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- An attacker can brute-force the 5-digit OTP (100,000 possible combinations) without any restriction, allowing full bypass of the NIN-to-SIM linking verification step.

## Recommendation for fix
- Lock the account or invalidate the session after 5 consecutive failed 2FA attempts
- Implement a time delay or cooldown between failed attempts
- Return `HTTP 429` when the rate limit is exceeded
