---
title: "No Rate Limit on User Registration Endpoint Allows Mass Account Creation and Email Enumeration"
date: 2026-11-15
slug: "stress"
categories: ["No Rate Limiting"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "No Rate Limit on User Registration Endpoint Allows Mass Account Creation and Email Enumeration Vulnerability Type Missing Rate Limiting / Email Enumeration Summary The user registration endpoint at..."
summary: "No Rate Limit on User Registration Endpoint Allows Mass Account Creation and Email Enumeration Vulnerability Type Missing Rate Limiting / Email Enumeration Summary The user registration endpoint at..."
ShowToc: true
TocOpen: false
---
No Rate Limit on User Registration Endpoint Allows Mass Account Creation and Email Enumeration

## Vulnerability Type
Missing Rate Limiting / Email Enumeration

## Summary
The user registration endpoint at `https://stress.pwnedbox.site/index.php` does not implement any rate limiting. An attacker can register unlimited accounts in rapid succession without any restriction. Additionally, the endpoint returns different HTTP response codes depending on whether an email already exists — `HTTP 200` for a new email and `HTTP 500` for an already registered one — allowing an attacker to enumerate valid registered emails.

## Vulnerable Endpoint
`POST https://stress.pwnedbox.site/index.php
Parameter: email`

## Steps to Reproduce
1. Navigate to `https://stress.pwnedbox.site/index.php` and open the registration form
2. Intercept the `POST /index.php` request using Burp Suite with a test email
3. Send the request to Burp Intruder and mark the numeric suffix of the email as payload position
4. Set payload type to **Numbers** (sequential, e.g. 2–52, step 1) — 51 requests total
5. Start the attack — no lockout or throttling is triggered
6. Observe: new emails return `HTTP 200` (account created), already registered emails return `HTTP 500` — confirming email enumeration
   
## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)
![](poc5.png)

## Impact
- An attacker can create unlimited fake accounts without restriction and enumerate registered email addresses by observing the difference in HTTP response codes (200 vs 500).
## Recommendation for fix
- Implement rate limiting (e.g. max 5 attempts per IP per 15 minutes)
- Return HTTP 429 when the rate limit is exceeded
