---
title: "Local File Inclusion (LFI) via Unsanitized file Parameter Exposing /etc/passwd on Enterprise Document Viewer Platform."
date: 2026-11-15
slug: "files"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion (LFI) via Unsanitized Parameter Exposing on Enterprise Document Viewer Platform. Affected URL https://files.pwnedbox.site/?file=%2Fetc%2Fpasswd Description A Local File Inclusion..."
summary: "Local File Inclusion (LFI) via Unsanitized Parameter Exposing on Enterprise Document Viewer Platform. Affected URL https://files.pwnedbox.site/?file=%2Fetc%2Fpasswd Description A Local File Inclusion..."
ShowToc: true
TocOpen: false
---
Local File Inclusion (LFI) via Unsanitized `file` Parameter Exposing `/etc/passwd` on Enterprise Document Viewer Platform.

## Affected URL

https://files.pwnedbox.site/?file=%2Fetc%2Fpasswd

## Description

A Local File Inclusion (LFI) vulnerability was identified in the file access and viewing functionality (`?file=`) of the Enterprise Document Viewer platform. User-supplied input passed through the `file` query parameter is read directly from the server's local filesystem and displayed in the application interface without proper path validation, sanitization, or directory restriction.

By supplying an arbitrary local file path (such as `/etc/passwd`) in the `file` parameter, an attacker can read sensitive files directly from the underlying server filesystem.

## Steps to Reproduce

1. Navigate to the target application file viewer: `https://files.pwnedbox.site/`.
2. Supply `/etc/passwd` in the file input field or directly via the `file` query parameter (`https://files.pwnedbox.site/?file=%2Fetc%2Fpasswd`).
3. Click "View File" or load the crafted URL in the browser.
4. Observe that the file loads successfully and the contents of `/etc/passwd` are displayed under "File Content:".

## POC

![](poc1.png)

## Impact

1. Unauthorized disclosure of sensitive system, user, and application configuration files from the underlying server.
2. Potential escalation to Remote Code Execution (RCE) if combined with log poisoning, PHP wrappers, or writable file inclusion vectors.
3. Increased reconnaissance surface for attackers targeting the host environment.

## Remediation

1. Avoid passing raw user-supplied values from the `file` parameter directly to filesystem read or inclusion functions.
2. Enforce a strict allowlist of permitted document identifiers or filenames mapped to fixed internal paths on the server.
3. Resolve and canonicalize paths (`realpath()`) and verify that the resulting path resides strictly within an intended, non-sensitive document directory before reading files.
