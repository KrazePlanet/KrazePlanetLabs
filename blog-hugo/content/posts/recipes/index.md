---
title: "RecipeBox - Base64-Encoded Path LFI Bypass"
date: 2026-11-15
slug: "recipes"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "RecipeBox - Base64-Encoded Path LFI Bypass Description Affected URL: RecipeBox's 'Recipe File Explorer' accepts a Base64-encoded file path via the parameter and reads the decoded path from the server..."
summary: "RecipeBox - Base64-Encoded Path LFI Bypass Description Affected URL: RecipeBox's 'Recipe File Explorer' accepts a Base64-encoded file path via the parameter and reads the decoded path from the server..."
ShowToc: true
TocOpen: false
---
RecipeBox - Base64-Encoded Path LFI Bypass

## Description
**Affected URL:** `https://recipes.pwnedbox.site/index.php?f=`
RecipeBox's "Recipe File Explorer" accepts a Base64-encoded file path via the `f` parameter and reads the decoded path from the server filesystem. The application explicitly states: *"Direct paths matching blacklist patterns are blocked"* — implying `../` and absolute paths like `/etc/passwd` are filtered in raw form. However, Base64-encoding the traversal payload bypasses the blacklist entirely. The decoded path is reflected back in the response (`Path: ../../../../etc/passwd`) alongside a **"200 OK - FILE READ SUCCESSFULLY"** banner, confirming the bypass and successful file read.

## Steps to Reproduce
1. Navigate to `https://recipes.pwnedbox.site/index.php` — observe the **Recipe File Explorer** widget stating *"Direct paths matching blacklist patterns are blocked"*.
2. Note the suggested Base64 hints in the UI: `L2V0Yy9wWXNzd2Q=` decodes to `/etc/passwd`.
3. Base64-encode a traversal payload:

echo -n '../../../../etc/passwd' | base64

Output:

Li4vLi4vLi4vLi4vZXRjL3Bhc3N3ZA==

4. Submit the encoded payload in the `f` parameter:

https://recipes.pwnedbox.site/index.php?f=Li4vLi4vLi4vLi4vZXRjL3Bhc3N3ZA==

5. The server responds HTTP 200 — decoded path `../../../../etc/passwd` is reflected, and `/etc/passwd` contents are rendered with **"200 OK - FILE READ SUCCESSFULLY"**.
6. *(Burp Intruder):* Fuzzed Base64-encoded payloads with increasing traversal depth (requests 2–190+) — all return HTTP 200 (response length ~28073–28166), confirming no depth restriction post-decode.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Blacklist fully bypassed via Base64:** The only defense in place (string blacklist) is trivially circumvented — any encoding (Base64, URL-encoding, double-encoding) of the blocked patterns bypasses the filter.
- **Unauthenticated arbitrary file read:** No login required — any user can read any server file by Base64-encoding the path.

## Remediation
- **Validate after decoding, not before:** Decode the Base64 input first, then apply path validation — blacklisting on the encoded form is bypassable by any encoding variant.
- **Whitelist by file ID, not path:** Replace the free-form file path input with an internal recipe ID registry — never expose a filesystem path interface to users in any form, encoded or not.
- **Canonicalize and jail post-decode:** After decoding, resolve with `realpath()` and enforce the path falls within the recipes directory before reading.
