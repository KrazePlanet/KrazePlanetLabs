---
title: "User enumeration via error message"
date: 2026-11-15
slug: "veris"
categories: ["Username/Email Enumeration"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "User enumeration via error message Description Affected URL: https://veris.pwnedbox.site/ The login page of Veris (Secure Authentication Platform) returns two distinct error messages depending on..."
summary: "User enumeration via error message Description Affected URL: https://veris.pwnedbox.site/ The login page of Veris (Secure Authentication Platform) returns two distinct error messages depending on..."
ShowToc: true
TocOpen: false
---
User enumeration via error message

## Description
**Affected URL:** https://veris.pwnedbox.site/
The login page of Veris (Secure Authentication Platform) returns two distinct error messages depending on whether the submitted username exists in the system:

Non-existing username → Returns: "User not exist"
Existing username + wrong password → Returns: "Password does not match"

An unauthenticated attacker can exploit this difference to silently confirm which usernames are registered, without needing to know any passwords. This is the most common and direct form of username enumeration — exposed through the application's own login error handling.

## Steps to Reproduce
1. Navigate to `https://veris.pwnedbox.site/`.
2. Enter a **non-existing** username (e.g., `cyberbro`) with any password and click **Login**.
3. Observe the error: **"User not exist"** — confirms the username is **not** registered.
4. Enter a **valid** username (e.g., `user1`) with a wrong password and click **Login**.
5. Observe the error: **"Password does not match"** — confirms the username **exists**.
6. Automate with a username wordlist to enumerate all valid accounts.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- Impact- **Username enumeration at scale** — an attacker can build a confirmed list of valid usernames using only the login error response, with no lockout risk if rate-limiting is absent.
- **Brute-force amplification** — confirmed usernames narrow the attack surface for password spraying (e.g., spraying `admin123`, `password1` only against confirmed accounts).
- **Admin account confirmed** — `admin` username being enumerable makes it a verified target for takeover, which on a "Secure Authentication Platform" is especially critical.

## Remediation
- **Never distinguish** between "user not found" and "wrong password" — both failures must produce identical messages, identical HTTP status codes, and ideally identical response times.
- **Implement rate-limiting and account lockout** after repeated failed attempts to prevent automated enumeration and brute-force attacks.
