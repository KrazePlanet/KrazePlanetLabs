---
title: "Local File Inclusion - WAF Bypass via Double-Dot Sequence Obfuscation (././)"
date: 2026-11-15
slug: "gov"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion - WAF Bypass via Double-Dot Sequence Obfuscation ( ) Description Affected URL: GovDocs Federal Document Portal loads documents via the parameter (e.g., ) and advertises WAF..."
summary: "Local File Inclusion - WAF Bypass via Double-Dot Sequence Obfuscation ( ) Description Affected URL: GovDocs Federal Document Portal loads documents via the parameter (e.g., ) and advertises WAF..."
ShowToc: true
TocOpen: false
---
Local File Inclusion - WAF Bypass via Double-Dot Sequence Obfuscation (`././`)

## Description
**Affected URL:** `https://gov.pwnedbox.site/index.php?doc=`
GovDocs Federal Document Portal loads documents via the `doc` parameter (e.g., `?doc=file.txt`) and advertises WAF protection, AES-256 encryption, and real-time auditing as security controls. The WAF correctly blocks standard `../` path traversal sequences. However, the WAF fails to handle `./` repeated sequences — submitting `././././././././././././etc/passwd` bypasses the filter entirely, as the filesystem resolves `././` as the current directory repeatedly before reaching the target file. The server responds with **"Document Retrieved Successfully"** and renders the full `/etc/passwd` contents, confirming WAF bypass and successful LFI.

## Steps to Reproduce
1. Navigate to `https://gov.pwnedbox.site/index.php` — observe "Secured by WAF" badge and document retrieval input.
2. Test standard traversal — confirm WAF blocks it:

https://gov.pwnedbox.site/index.php?doc=../../../../etc/passwd

↳ WAF blocks — no file content returned.
3. Submit a `./`-based bypass payload:

https://gov.pwnedbox.site/index.php?doc=././././././././././././etc/passwd

4. Click **Retrieve** — server responds HTTP 200 with **"DOCUMENT RETRIEVED SUCCESSFULLY"** and renders `/etc/passwd` contents.
5. *(Burp Intruder):* Out of all traversal depth variations tested, only **2 payloads** return `/etc/passwd` content — direct `/etc/passwd` (request 1) and the `././` chain (request 65) — confirming the WAF blocks all `../` variants but not `././`.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **WAF fully bypassed:** All advertised security controls (WAF, real-time auditing) are circumvented with a trivial `././` substitution — security badges create false confidence.
- **Unauthenticated arbitrary file read on a government-themed portal:** Sensitive documents, server configs, and credentials are exposed to any internet user with no authentication.

## Remediation
- **Normalize paths before WAF inspection and before file read:** Resolve all `.`, `..`, and `./` sequences to their canonical form using `realpath()` or equivalent — apply the WAF rule to the normalized path, not the raw input.
- **Whitelist document references by ID only:** Accept only known document identifiers mapped server-side — a filesystem path interface should never be exposed publicly in any form.
- **WAF rule update:** Add patterns for `././`, `.%2F`, `%2e%2f`, and all encoded/repeated dot-slash variants — not just `../`.
