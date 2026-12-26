---
title: "LFI via XXE in SVG Emblem Upload — CrewForge Emblem Editor"
date: 2026-11-15
slug: "designer"
categories: ["XML External Entity"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "LFI via XXE in SVG Emblem Upload — CrewForge Emblem Editor Description Affected URL: https://designer.pwnedbox.site/index.php The CrewForge Emblem Editor allows users to upload SVG files..."
summary: "LFI via XXE in SVG Emblem Upload — CrewForge Emblem Editor Description Affected URL: https://designer.pwnedbox.site/index.php The CrewForge Emblem Editor allows users to upload SVG files..."
ShowToc: true
TocOpen: false
---
LFI via XXE in SVG Emblem Upload — CrewForge Emblem Editor

## Description
**Affected URL:** https://designer.pwnedbox.site/index.php

The CrewForge Emblem Editor allows users to upload SVG files
(Content-Type: image/svg+xml) for their crew badge. SVG is an
XML-based format, and the server parses uploaded SVG files using an
XML parser that processes external entity declarations without
restriction.

By uploading a crafted SVG containing a DOCTYPE with a file://
external entity, an attacker can read arbitrary local files from the
server. The parsed text content of the SVG (including the expanded
entity value) is returned in the JSON response under "text_content",
making this a Classic (in-band) XXE triggered through SVG file upload.

## Steps to Reproduce
1. Log in to CrewForge at https://designer.pwnedbox.site/ and
   navigate to Emblem Editor.
2. Upload any valid SVG file and intercept the POST request to
   /index.php in Burp Suite.
   Normal request:
   - Content-Type: image/svg+xml
   - Body: a standard SVG file with &lt;svg xmlns=...&gt; and path data
3. Send the request to Repeater.
4. Replace the entire request body with the following malicious SVG:
   &lt;?xml version="1.0" encoding="utf-8"?&gt;
   &lt;!DOCTYPE foo [ &lt;!ENTITY payload SYSTEM "file:///etc/passwd"&gt; ]&gt;
   &lt;svg xmlns="http://www.w3.org/2000/svg"&gt;
     &lt;text x="10" y="20"&gt;&payload;&lt;/text&gt;
   &lt;/svg&gt;
5. Send the request. The full contents of /etc/passwd are returned
   in the "text_content" field of the JSON response.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
An attacker can read arbitrary local files from the server by embedding
external entity references inside a malicious SVG file uploaded to the
emblem editor. The full /etc/passwd was retrieved and reflected in the
JSON response. This technique can also be used to trigger SSRF by
using http:// entities to reach internal network services.

## Remediation
1. Disable external entity processing when parsing SVG/XML —
   use LIBXML_NOENT | LIBXML_NONET flags and disable DOCTYPE
   loading entirely.
2. Sanitize and validate SVG files before parsing — use a dedicated
   SVG sanitizer library that strips DOCTYPE and external references.
3. Do not reflect parsed SVG text content back in API responses —
   return only rendering status.
