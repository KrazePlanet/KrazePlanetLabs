---
title: "CSRF 2FA Bypass - Silent Security Downgrade"
date: 2026-11-15
slug: "mfa"
categories: ["Cross-Site Request Forgery"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "CSRF 2FA Bypass - Silent Security Downgrade !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile -- Description Affected URL: The..."
summary: "CSRF 2FA Bypass - Silent Security Downgrade !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile -- Description Affected URL: The..."
ShowToc: true
TocOpen: false
---
CSRF 2FA Bypass - Silent Security Downgrade
&lt;!-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile --&gt;

## Description
**Affected URL:** `https://mfa.pwnedbox.site/index.php?action=disable2fa`
The "Disable Two-Factor Authentication" feature on VaultX is vulnerable to Cross-Site Request Forgery (CSRF). The disable request is a simple `POST` that relies only on the session cookie (`PHPSESSID`) for authentication. It has no CSRF token, and the server does not verify that the request originated from its own site.

Because of this, any malicious website can silently force a logged-in victim's browser to disable their 2FA, downgrading their account security without their knowledge or consent.

## Steps to Reproduce
1. Log in to https://mfa.pwnedbox.site/ and open **Security** settings.
2. Turn on Burp Suite Intercept and click **Disable Two-Factor Authentication**.
3. Capture the request: `POST /index.php?action=disable2fa`. It has no CSRF token, only the `PHPSESSID` cookie.
4. Generate a CSRF PoC from this request (e.g. via csrf.krazeplanet.com, using the **https** and **form** options).
5. Save the generated HTML file and host it on an attacker-controlled page.
6. While logged in as the victim, open the attacker's page in the same browser.
7. The form auto-submits and the browser redirects to `index.php?action=security&disabled=1`, showing "Two-factor authentication has been disabled for your account," with the Authenticator App now marked **Disabled**.

## POC (Proof of Concept)
**Vulnerable request:**
```
POST /index.php?action=disable2fa HTTP/2
Host: mfa.pwnedbox.site
Cookie: PHPSESSID=<victim_session>
Content-Type: application/x-www-form-urlencoded
Content-Length: 0
Origin: https://mfa.pwnedbox.site
Referer: https://mfa.pwnedbox.site/index.php?action=security
```

**CSRF exploit (auto-submitting form):**
```
<html>
  <body onload="document.forms['csrf-poc'].submit()">
    <form hidden name="csrf-poc" method="POST"
          action="https://mfa.pwnedbox.site/index.php?action=disable2fa">
      <input type="submit" value="Submit">
    </form>
  </body>
</html>
```
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- An attacker can silently disable 2FA on any logged-in victim's account by getting them to visit one malicious link or page.
- Once 2FA is disabled, the account is protected by password alone, making it far easier to take over, especially if the password is reused, phished, or weak.
- The account holds sensitive functions (withdrawal whitelist, API keys), so a downgraded account is a direct stepping stone to financial loss.
- The victim has no indication an attack happened, since no interaction beyond opening a page is needed, and they may not notice the change until it's too late.

## Remediation
1. **Add an anti-CSRF token.** Generate a unique, random token per session, include it in the disable-2FA form, and verify it server-side. Reject the request if missing or invalid.
2. **Set the cookie to `SameSite=Lax` or `Strict`**, so it is not sent on cross-site POST requests.
3. **Validate the `Origin` and `Referer` headers** and only accept requests from your own domain.
4. **Require re-authentication for security-sensitive actions**, such as the current password or a TOTP code, before disabling 2FA.
5. **Notify the user** (e.g. by email) whenever 2FA is disabled, so they can detect and respond to unauthorized changes.
