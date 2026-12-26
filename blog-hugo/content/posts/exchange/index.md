---
title: "User Enumeration via Sign-Up Verification Flow on GO Exchange Platform."
date: 2026-11-15
slug: "exchange"
categories: ["Username/Email Enumeration"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "User Enumeration via Sign-Up Verification Flow on GO Exchange Platform. Affected URL https://exchange.pwnedbox.site/ Description A User Enumeration vulnerability was identified in the sign-up email..."
summary: "User Enumeration via Sign-Up Verification Flow on GO Exchange Platform. Affected URL https://exchange.pwnedbox.site/ Description A User Enumeration vulnerability was identified in the sign-up email..."
ShowToc: true
TocOpen: false
---
User Enumeration via Sign-Up Verification Flow on GO Exchange Platform.

## Affected URL

https://exchange.pwnedbox.site/

## Description

A User Enumeration vulnerability was identified in the sign-up email verification workflow of the GO Exchange cryptocurrency trading platform. When an email address is submitted during registration, the application returns distinct responses depending on the account/email state.

Submitting a valid registered email address (such as `john@example.com`, `sarah@test.com`, or `admin@exchange.com`) triggers a success response indicating that a verification link has been sent ("Success! A verification link has been sent to your email address."), whereas non-registered or invalid/unmatched addresses return an error state ("Email is invalid."). This differential response allows an attacker to probe and enumerate valid email addresses on the platform.

## Steps to Reproduce

1. Navigate to the sign-up page at `https://exchange.pwnedbox.site/`.
2. Enter a candidate email address into the "Email Address" field and click "Sign Up".
3. Observe that registered email addresses (such as `admin@exchange.com` or `john@example.com`) return a confirmation message stating a verification link has been sent.
4. Compare against non-registered or rejected email inputs that return an error message ("Email is invalid."), revealing which email addresses exist in the application.

## POC
![](poc1.png)
![](poc2.png)

## Impact

1. Enumeration of valid user and administrative email addresses (such as `admin@exchange.com`) on the trading platform.
2. Facilitation of targeted phishing, credential stuffing, or brute-force attacks against confirmed accounts.
3. Exposure of account existence information without authentication.

## Remediation

1. Return a consistent, generic response regardless of whether the submitted email address already exists or is eligible for verification (for example, "If this email address is eligible, a verification link has been sent.").
2. Separate account-existence checks from email format validation errors so both valid and non-existent accounts produce indistinguishable responses and timing.
3. Implement rate limiting and CAPTCHA or bot protections on sign-up and verification endpoints to prevent automated email enumeration.
