---
cover:
  image: "cover.png"
  relative: true
title: "Username/Email Enumeration"
date: 2026-12-26
slug: "username-email-enumeration"
categories: ["Username/Email Enumeration"]
author: "Bhagirath Saxena"
description: "Username and email enumeration explained: how login, sign-up and password-reset flows leak which accounts exist via error messages, timing and response differences, with secure code and labs."
summary: "Username and email enumeration explained: how login, sign-up and password-reset flows leak which accounts exist via error messages, timing and response differences, with secure code and labs."
ShowToc: true
TocOpen: false
---

## What is Username/Email Enumeration?

Account enumeration is when an application reveals **whether a given username or email is registered**. It's usually rated low on its own, but it's the quiet first step of most account attacks: once an attacker has a list of valid accounts, credential stuffing, password spraying, and targeted phishing all become far more effective.

### Why It's Dangerous

- **Builds a target list** for brute-force and credential-stuffing attacks.
- **Privacy harm** — confirming that an email has an account on a sensitive site (dating, medical, finance) is itself a disclosure.
- **Amplifies other flaws** — a valid-account oracle makes every downstream attack cheaper.

## How Attackers Exploit It

The labs here show the same oracle leaking through different flows. The giveaway is any **observable difference** between "account exists" and "account doesn't".

### Different error messages

```python:vulnerable
# Tells the attacker exactly which half failed.
user = find_user(email)
if not user:
    return "No account found with that email."     # <-- account does NOT exist
if not verify(password, user.hash):
    return "Incorrect password."                   # <-- account DOES exist
```

```python:secure
# Identical response whether or not the account exists.
user = find_user(email)
ok = user and verify(password, user.hash)
if not ok:
    return "If those credentials are correct, you'll be signed in."
```

### Password-reset and sign-up flows leak too

"If that email exists we've sent a link" is correct; "No account with that email" is an oracle. The same applies to sign-up ("email already registered") and "add email to account" flows — several labs exploit exactly these. Return a **neutral message** and always perform the same work (and ideally send a "you don't have an account" email to the address) so behaviour is uniform.

### Timing side-channels

Even with identical messages, if the app only hashes a password when the account exists, the *response time* differs. Hash a dummy password on the "no such user" path so timing stays constant.

## Remediation

- Use **generic, identical responses** across login, sign-up, reset, and add-email flows.
- Keep **timing uniform** — do equivalent work on both branches.
- Rate-limit and add CAPTCHA to auth endpoints to slow mass enumeration.
- Don't leak existence through HTTP status codes, redirects, or field-level validation either.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [User Email Enumeration using Gmail](/blogs/coinbase/)
- [Username Enumeration on Password Reset Page](/blogs/endless/)
- [User Enumeration via Sign-Up Verification Flow](/blogs/exchange/)
- [User Enumeration on Infogram](/blogs/infogram/)
- [User Enumeration through Forgot Password](/blogs/upchieve/)
- [User Enumeration via Password Reset Flow](/blogs/username-enum/)
- [User Enumeration via Error Message](/blogs/veris/)
- [User Enumeration when Adding Email to Account](/blogs/weblate/)
