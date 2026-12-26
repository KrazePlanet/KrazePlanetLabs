---
title: "User Enumeration via Password Reset Flow on UPchieve Platform."
date: 2026-11-15
slug: "username-enum"
categories: ["Username/Email Enumeration"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "User Enumeration via Password Reset Flow on UPchieve Platform. Affected URL https://username-enum.pwnedbox.site/login.php Description A User Enumeration vulnerability was identified in the password..."
summary: "User Enumeration via Password Reset Flow on UPchieve Platform. Affected URL https://username-enum.pwnedbox.site/login.php Description A User Enumeration vulnerability was identified in the password..."
ShowToc: true
TocOpen: false
---
User Enumeration via Password Reset Flow on UPchieve Platform.

## Affected URL

https://username-enum.pwnedbox.site/login.php

## Description

A User Enumeration vulnerability was identified in the password reset request functionality of the UPchieve platform. When an email address is submitted to request a password reset code, the application returns distinct responses depending on whether the account exists in the system.

Specifically, submitting an unregistered email address displays an explicit error message ("Account not found. No user is registered with that email address."), whereas submitting a registered email address triggers the reset code workflow and transitions to the "Enter Reset Code" screen. This differential behavior allows an attacker to determine valid user accounts on the platform.

## Steps to Reproduce

1. Navigate to the target application login/password reset flow at `https://username-enum.pwnedbox.site/login.php`.
2. Enter a non-existent email address (such as `alex.smith@upchieve.org`) and click "Send Reset Code".
3. Observe the error response stating that no user is registered with that email address.
4. Enter a registered email address (such as `abc@gmail.com`) and click "Send Reset Code".
5. Observe that the application dispatches a 6-digit reset code and advances to the "Enter Reset Code" screen, confirming account existence.

## POC
![](poc1.png)
![](poc2.png)

## Impact

1. Enumeration of valid registered email addresses and user accounts on the platform.
2. Facilitation of targeted social engineering, phishing campaigns, or credential-stuffing/brute-force attacks against confirmed accounts.
3. Exposure of account existence information without authentication.

## Remediation

1. Return a uniform, generic response message regardless of whether the submitted email address exists in the database (for example, "If an account is associated with this email address, a reset code has been sent.").
2. Keep the UI flow and response timing consistent for both registered and unregistered email addresses to prevent user enumeration.
3. Implement rate limiting and CAPTCHA or bot protections on password reset endpoints to mitigate automated account probing.
