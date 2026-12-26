---
cover:
  image: "cover.png"
  relative: true
title: "Information Disclosure"
date: 2026-12-26
slug: "information-disclosure"
categories: ["Information Disclosure"]
author: "Bhagirath Saxena"
description: "Information disclosure explained: hardcoded credentials in client-side JS, exposed backups and debug interfaces, and directory listing leaking PII and secrets, with prevention guidance and labs."
summary: "Information disclosure explained: hardcoded credentials in client-side JS, exposed backups and debug interfaces, and directory listing leaking PII and secrets, with prevention guidance and labs."
ShowToc: true
TocOpen: false
---

## What is Information Disclosure?

Information disclosure is when an application exposes data it shouldn't — credentials, source code, personal data (PII), infrastructure details, or secrets. Often there's no "exploit" at all: the sensitive data is simply sitting where anyone can read it. These findings are high-value because they frequently hand the attacker the keys to a bigger attack.

### Why It's Dangerous

- **Credential compromise** — leaked admin passwords or API keys lead directly to takeover.
- **PII breach** — exposed KYC documents, medical/HR records, and user data carry legal and reputational cost.
- **Recon for deeper attacks** — leaked source, config, and infra details map the next move.

## How Attackers Exploit It

The labs cluster into a few recurring mistakes — none require a clever payload, only looking where developers assume no one will.

### Secrets in client-side JavaScript

Anything shipped to the browser is public. The `mtnng` and `vault` labs hardcode **admin credentials in client-side JS** — visible to anyone who opens DevTools or views source.

```javascript:vulnerable
// Shipped to every visitor's browser.
const ADMIN_USER = "admin";
const ADMIN_PASS = "S3cr3t!2026";          // readable in page source
if (user === ADMIN_USER && pass === ADMIN_PASS) { grantAdmin(); }
```

```javascript:secure
// The browser only sends credentials; verification and secrets stay server-side.
const res = await fetch('/api/login', { method:'POST', body: JSON.stringify({ user, pass }) });
// No secret ever reaches the client; the server holds and checks it.
```

### Exposed backups, debug interfaces, and config

Source-code backups (`.bak`, `.zip`), an unauthenticated **debug page** dumping the whole environment and credentials (`campuscloud`), or a verbose error page all leak internals. Remove debug endpoints from production and keep backups out of the web root.

### Directory listing

When a web server lists a directory's contents, attackers browse straight to sensitive files — the `edge` and `researcher` labs expose KYC PII, employee records, API keys, and embargoed documents through **directory listing on `/assets`**. Disable auto-indexing and don't store sensitive files under the web root.

## Remediation

- **Never put secrets in client-side code**; keep all credentials and keys server-side (and in a secrets manager).
- **Disable directory listing** and debug/trace endpoints in production.
- Keep backups, `.git`, and config files **outside the web root**; block access to sensitive extensions.
- Return **generic error messages**; log details server-side only.
- Scan your own site for exposed paths and secrets before attackers do.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Information Disclosure — Analytics](/blogs/analytics/)
- [Source Code Backup & Sensitive PII Disclosure](/blogs/bird/)
- [Unauthenticated Debug Interface Exposing Credentials](/blogs/campuscloud/)
- [Directory Listing Exposing KYC PII & API Keys](/blogs/edge/)
- [Admin Credentials Hardcoded in Client-Side JS](/blogs/mtnng/)
- [Directory Listing Exposing Confidential Documents](/blogs/researcher/)
- [Hardcoded Admin Credentials in JavaScript & Reuse](/blogs/vault/)
