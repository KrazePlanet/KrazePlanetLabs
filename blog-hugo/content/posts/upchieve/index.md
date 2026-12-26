---
title: "User enumeration through forget password"
date: 2026-11-15
slug: "upchieve"
categories: ["Username/Email Enumeration"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "User enumeration through forget password Description Affected URL: https://upchieve.pwnedbox.site/ The forgot-password endpoint of UPchieve (Free Online Tutoring platform) returns different responses..."
summary: "User enumeration through forget password Description Affected URL: https://upchieve.pwnedbox.site/ The forgot-password endpoint of UPchieve (Free Online Tutoring platform) returns different responses..."
ShowToc: true
TocOpen: false
---
User enumeration through forget password

## Description
**Affected URL:** https://upchieve.pwnedbox.site/
The forgot-password endpoint of UPchieve (Free Online Tutoring platform) returns different responses depending on whether the submitted email address is registered in the system:

- **Non-existing email** → Returns: `"No account with that id found."`
- **Existing email** → Returns: `"If that email address exists in our system, we will send a password reset link to your inbox."`

The success message attempts to be ambiguous, but the **explicit error message for non-existing accounts** directly reveals account existence, allowing an unauthenticated attacker to enumerate valid user emails with certainty.

## Steps to Reproduce
1. Navigate to `https://upchieve.pwnedbox.site/` and open the **Forgot Password** page.
2. Enter a **non-registered** email (e.g., `hello@gmail.com`) and click **Send Reset Link**.
3. Observe the response: **"No account with that id found."** — explicitly confirms the account does **not** exist.
4. Enter a **registered** email (e.g., `tutor@upchieve.org`) and click **Send Reset Link**.
5. Observe the response: **"If that email address exists in our system, we will send a password reset link to your inbox."** — by contrast, confirms the account **does** exist.
6. Any email that does **not** return the error message is a confirmed valid account. Automate with a wordlist to enumerate at scale.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Account enumeration at scale** — attacker can build a confirmed list of registered emails using only the error/success response difference.
- **Targeted attacks** — confirmed accounts (especially `admin@upchieve.org` and `tutor@upchieve.org`) become direct targets for credential stuffing or phishing.

## Remediation
- **Remove the explicit error message.** Always return the same generic response regardless of whether the email exists:  
    _"If that email address exists in our system, we will send a password reset link to your inbox."_
- **Never** return messages like `"No account with that id found."` — this is the sole root cause of the vulnerability.
- **Add rate-limiting** on the forgot-password endpoint to prevent automated enumeration.
