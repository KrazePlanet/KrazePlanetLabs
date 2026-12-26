---
title: "Website Checker - SSRF with IP Blacklist Bypass via Octal IP Encoding"
date: 2026-11-15
slug: "monitor"
categories: ["Server-Side Request Forgery"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Website Checker - SSRF with IP Blacklist Bypass via Octal IP Encoding Description Affected URL: https://monitor.pwnedbox.site/ The MailFlow application provides an 'Add & Scan Link' feature that..."
summary: "Website Checker - SSRF with IP Blacklist Bypass via Octal IP Encoding Description Affected URL: https://monitor.pwnedbox.site/ The MailFlow application provides an 'Add & Scan Link' feature that..."
ShowToc: true
TocOpen: false
---
Website Checker - SSRF with IP Blacklist Bypass via Octal IP Encoding

## Description
**Affected URL:** https://monitor.pwnedbox.site/
The MailFlow application provides an "Add & Scan Link" feature that fetches
a user-supplied URL server-side to check if it is safe before adding it to
a campaign. The application implements an IP blacklist that blocks requests
to localhost and internal IP ranges. However, the blacklist only validates
the literal string representation of the IP and does not account for
alternative encodings.

By supplying the localhost IP in octal format (0177.0.0.1 instead of
127.0.0.1), an attacker can bypass the blacklist filter and force the server
to make requests to internal addresses — a Server-Side Request Forgery
(SSRF) vulnerability with an incomplete blacklist fix.

## Steps to Reproduce
1. Log in to MailFlow at https://monitor.pwnedbox.site/
2. Open any campaign and scroll to the "Add & Scan Link" section.
3. Enter a URL and click Scan Link. Intercept the request in Burp Suite.
   The POST request body is:
   url=https://google.com&scan=1
4. Replace the url value with your Burp Collaborator URL:
   url=https://ibx046nrakqplvchgfs72tmvcmie64ut.oastify.com&scan=1
5. Forward the request. Observe DNS and HTTP hits in Burp Collaborator
   from IP 5.189.147.156 at 2026-12-01 06:14:44 UTC — SSRF confirmed.
6. Now test the blacklist by sending the internal IP directly:
   url=https://127.0.0.1&scan=1
7. Observe the app shows: "Security Policy: Internal IPs, localhost,
   and kzlabs.in are blocked from scanning." — filter is active.
8. Bypass the blacklist using the octal representation of 127.0.0.1:
   url=http://0177.0.0.1&scan=1
9. Forward the request. The app returns "Connection Refused" with
   HTTP 0 — the blacklist was bypassed and the server attempted
   the request to localhost.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact
The IP blacklist can be bypassed using alternative IP representations,
allowing an attacker to reach internal services. "Connection Refused"
confirms the server made the request to localhost — if any internal
service is listening on that port, the attacker could read its response.
This can be used to access internal admin panels, internal APIs, or
other services not exposed to the internet.

## Remediation
1. Resolve the URL to an IP first, then validate the resolved IP —
   do not validate only the string input. Block after DNS resolution.

2. Normalize IP addresses before blacklist comparison — reject all
   equivalent forms of internal IPs including decimal, octal, hex,
   and IPv6 representations (0177.0.0.1, 0x7f000001, 2130706433, [::1]).

3. Use an allowlist instead of a blacklist — only permit known safe
   public HTTPS destinations.
