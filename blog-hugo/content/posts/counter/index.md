---
title: "Race Condition in OTP Resend Limit and Rate Limiting on CodeShack Platform."
date: 2026-11-15
slug: "counter"
categories: ["Race Condition"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Race Condition in OTP Resend Limit and Rate Limiting on CodeShack Platform. Affected URL https://counter.pwnedbox.site/login.php Description A Race Condition vulnerability was identified in the..."
summary: "Race Condition in OTP Resend Limit and Rate Limiting on CodeShack Platform. Affected URL https://counter.pwnedbox.site/login.php Description A Race Condition vulnerability was identified in the..."
ShowToc: true
TocOpen: false
---
Race Condition in OTP Resend Limit and Rate Limiting on CodeShack Platform.

## Affected URL

https://counter.pwnedbox.site/login.php

## Description

A Race Condition vulnerability was identified in the verification code resend mechanism (`/resend.php`) of the CodeShack authentication flow. Although the application enforces a resend cap (3 resends) and a 30-second cooldown, concurrent requests sent simultaneously bypass these state checks before the counter and timestamp updates are committed.

When multiple `POST /resend.php` requests are dispatched concurrently within the same session, multiple requests succeed simultaneously, generating and sending multiple 6-digit verification codes to the target email address while leaving the resend counter or limit state inconsistent.

## Steps to Reproduce

1. Log in and reach the email verification screen on `https://counter.pwnedbox.site/login.php` (or `verify.php`).
2. Capture a valid `POST /resend.php` request with an active `PHPSESSID` session cookie in an intercepting proxy (such as Burp Suite).
3. Add multiple copies of the `POST /resend.php` request to a repeater group and send them concurrently using parallel group execution.
4. Observe `200 OK` responses with `"success": true` across concurrent requests and verify that multiple verification emails with distinct 6-digit codes arrive in the inbox.

## POC
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact

1. Bypassing intended OTP resend limits and cooldown controls, enabling email flooding or abuse of the outbound email notification mechanism.
2. Generating multiple active verification codes concurrently, increasing the attack surface during verification workflows.
3. Potential logic bypass in rate-limited state counters across concurrent sessions or requests.

## Remediation

1. Enforce atomic state updates and database/session locking (such as row-level locks, atomic conditional updates, or distributed locks) when checking and incrementing `resend_count` and cooldown timestamps.
2. Validate resend eligibility, remaining quota, and cooldown expiry inside a single transactional operation before issuing a new OTP or dispatching an email.
3. Implement server-side rate limiting keyed by user/session and recipient address to prevent burst abuse across concurrent requests.
