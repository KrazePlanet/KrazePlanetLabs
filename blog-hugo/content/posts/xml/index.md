---
title: "XML External Entity (XXE) Injection Allowing Local File Read via XML Search Request on GlobalTech Employee Directory."
date: 2026-11-15
slug: "xml"
categories: ["XML External Entity"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "XML External Entity (XXE) Injection Allowing Local File Read via XML Search Request on GlobalTech Employee Directory. Affected URL https://xml.pwnedbox.site/index.php Description An XML External..."
summary: "XML External Entity (XXE) Injection Allowing Local File Read via XML Search Request on GlobalTech Employee Directory. Affected URL https://xml.pwnedbox.site/index.php Description An XML External..."
ShowToc: true
TocOpen: false
---
XML External Entity (XXE) Injection Allowing Local File Read via XML Search Request on GlobalTech Employee Directory.

## Affected URL

https://xml.pwnedbox.site/index.php

## Description

An XML External Entity (XXE) injection vulnerability was identified in the employee search functionality (`POST /index.php` with `Content-Type: application/xml`) of the GlobalTech Employee Directory application. The backend XML parser processes external entity declarations (`<!DOCTYPE ... [ <!ENTITY ... SYSTEM ...> ]>`) without disabling external entities or DTD processing.

By defining a custom external entity (`<!ENTITY payload SYSTEM "file:///etc/passwd">`) and referencing `&payload;` inside the `<name>` element of the XML search body, the server resolves the local file and echoes the contents of `/etc/passwd` inside the JSON response (`query.name`).

## Steps to Reproduce

1. Navigate to the Employee Directory page at `https://xml.pwnedbox.site/index.php` and capture or inspect a `POST /index.php` search request in Burp Suite.
2. Set `Content-Type: application/xml` and submit an XML body defining an external entity pointing to `/etc/passwd` and referencing it inside `<name>`:
```xml
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE foo [ <!ENTITY payload SYSTEM "file:///etc/passwd"> ]>
<search>
  <name>&payload;</name>
  <department></department>
</search>
```
3.Send the request via Burp Repeater and inspect the JSON response.
4.Observe that the contents of /etc/passwd are returned within the query.name field in the response.

## POC (Proof of Concept)

![](poc1.png)

## Impact
1.Unauthorized disclosure of sensitive local files on the backend server (such as /etc/passwd, application source code, configuration files, credentials, or environment secrets).
2.Potential Server-Side Request Forgery (SSRF) against internal services, cloud metadata endpoints, or internal network hosts if external URI schemes are permitted.
3.Denial of service (such as Billion Laughs / entity expansion attacks) or further compromise depending on parser configuration and backend privileges.

## Remediation
Disable external entities, external DTDs, and DTD processing altogether in the XML parser configuration (for example, disabling LIBXML_DTDLOAD / LIBXML_NOENT or setting equivalent secure parser flags).

Where XML input is not strictly required, prefer safer structured formats such as JSON with strict schema validation.

Run the application under a least-privileged user account with restricted filesystem and network access.
