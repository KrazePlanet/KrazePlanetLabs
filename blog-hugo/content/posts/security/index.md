---
title: "Cross-Site Request Forgery (CSRF) Allowing Unauthorized Account Password Change on Pulse Platform."
date: 2026-11-15
slug: "security"
categories: ["Cross-Site Request Forgery"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Cross-Site Request Forgery (CSRF) Allowing Unauthorized Account Password Change on Pulse Platform. Affected URL https://security.pwnedbox.site/index.php?action=settings Description A Cross-Site..."
summary: "Cross-Site Request Forgery (CSRF) Allowing Unauthorized Account Password Change on Pulse Platform. Affected URL https://security.pwnedbox.site/index.php?action=settings Description A Cross-Site..."
ShowToc: true
TocOpen: false
---
Cross-Site Request Forgery (CSRF) Allowing Unauthorized Account Password Change on Pulse Platform.

## Affected URL

https://security.pwnedbox.site/index.php?action=settings

## Description

A Cross-Site Request Forgery (CSRF) vulnerability was identified in the password change functionality of the Pulse application's account settings endpoint. State-changing password update requests rely on session authentication without anti-CSRF tokens or strict `SameSite` cookie protections, allowing a malicious site or link to trigger password changes on behalf of an authenticated victim.

When a victim (`john` / `john@gmail.com`) visits an attacker-controlled CSRF trigger (`https://csrf.krazeplanet.com//api/get.php?id=ea08dbae293d6d397049324ee`) while authenticated, the password update executes and redirects to `?action=settings&updated=1`.

## Steps to Reproduce

1. Authenticate as the victim user (`john` / `john@gmail.com`) on `https://security.pwnedbox.site/`.
2. Prepare a CSRF proof-of-concept page or trigger link (`https://csrf.krazeplanet.com//api/get.php?id=ea08dbae293d6d397049324ee`) targeting the password change workflow.
3. Have the authenticated victim visit or load the CSRF trigger.
4. Observe that the victim's account password is updated without re-entering their current password or validating a CSRF token, resulting in `updated=1` on the settings page.

## POC

![](poc1.png)

## Impact

1. Unauthorized modification of a victim's account password leading to account takeover and lockout of the legitimate user.
2. Execution of sensitive state-changing actions cross-origin without explicit user intent.
3. Potential chaining with other account settings changes if similar endpoints lack CSRF protection.

## Remediation

1. Implement per-session or per-request cryptographic anti-CSRF tokens validated server-side on all state-changing requests, including password updates.
2. Require the user's current password when changing an account password and configure session cookies with `HttpOnly`, `Secure`, and appropriate `SameSite` (`Lax` or `Strict`) attributes.
3. Verify `Origin` and `Referer` headers where applicable as defense-in-depth alongside anti-CSRF tokens.
