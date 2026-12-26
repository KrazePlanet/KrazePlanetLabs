---
title: "Local File Inclusion (LFI) via filePathDownload Parameter on Defense Logistics Agency Secure Document Download Portal."
date: 2026-11-15
slug: "filepath"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Local File Inclusion (LFI) via Parameter on Defense Logistics Agency Secure Document Download Portal. Affected URL https://filepath.pwnedbox.site/index.php?filePathDownload=%2Fetc%2Fpasswd..."
summary: "Local File Inclusion (LFI) via Parameter on Defense Logistics Agency Secure Document Download Portal. Affected URL https://filepath.pwnedbox.site/index.php?filePathDownload=%2Fetc%2Fpasswd..."
ShowToc: true
TocOpen: false
---
Local File Inclusion (LFI) via `filePathDownload` Parameter on Defense Logistics Agency Secure Document Download Portal.

## Affected URL

https://filepath.pwnedbox.site/index.php?filePathDownload=%2Fetc%2Fpasswd

## Description

A Local File Inclusion (LFI) vulnerability was identified in the `filePathDownload` parameter (`GET /index.php?filePathDownload=`) of the Secure Document Download Portal application. User-supplied absolute file paths are passed directly to backend file retrieval logic without proper path sanitization, allowlisting, or base-directory restriction.

Submitting `/etc/passwd` (`filePathDownload=%2Fetc%2Fpasswd`) retrieves and exposes the contents of the system password file directly in the response.

## Steps to Reproduce

1. Navigate to the Secure Document Download Portal at `https://filepath.pwnedbox.site/`.
2. Enter `/etc/passwd` into the "File Path (Absolute)" field or request `https://filepath.pwnedbox.site/index.php?filePathDownload=%2Fetc%2Fpasswd`.
3. Submit the request ("Retrieve Document") and observe the returned `/etc/passwd` file contents.

## POC

![](poc1.png)

![](poc2.png)

## Impact

1. Unauthorized disclosure of sensitive local system files, application source code, configuration files, credentials, or environment secrets accessible to the web server process.
2. Potential escalation to Remote Code Execution (RCE) if combined with log poisoning, session/upload inclusion, or writable file paths depending on backend execution behavior.
3. Exposure of internal server directory structure and operating system user accounts.

## Remediation

1. Never pass raw user-supplied file paths directly to filesystem read/download functions; map allowed documents to indirect identifiers or enforce strict canonicalization (`realpath`) within an explicit allowlisted base directory.
2. Validate and restrict inputs against expected document filenames/IDs and reject path traversal sequences or arbitrary absolute paths.
3. Run the web application under a least-privileged user account with restrictive file permissions so sensitive system files cannot be read by the web process.
