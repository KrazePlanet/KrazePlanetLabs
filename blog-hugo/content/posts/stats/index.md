---
title: "SQL Injection in Contact Form - Error-Based + Time-Based Blind (INSERT Statement)"
date: 2026-11-15
slug: "stats"
categories: ["SQL Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "SQL Injection in Contact Form - Error-Based + Time-Based Blind (INSERT Statement) Description Affected URL: KrazePlanet's Contact Us form passes the field directly into an unsanitized SQL query..."
summary: "SQL Injection in Contact Form - Error-Based + Time-Based Blind (INSERT Statement) Description Affected URL: KrazePlanet's Contact Us form passes the field directly into an unsanitized SQL query..."
ShowToc: true
TocOpen: false
---
SQL Injection in Contact Form - Error-Based + Time-Based Blind (INSERT Statement)

## Description
**Affected URL:** `https://stats.pwnedbox.site/index.php` 
KrazePlanet's Contact Us form passes the `full_name` field directly into an unsanitized `INSERT` SQL query without parameterization. Two injection types are confirmed:

1. **Error-Based:** Submitting a single quote (`asdf'`) in `full_name` triggers a fatal MariaDB error — exposing the full server path, source file, line number, and partial query structure.
2. **Time-Based Blind:** Injecting `0"XOR(if(now()=sysdate(),sleep(10),0))XOR"Z` causes a **35-second response delay**, confirming blind SQL injection execution inside the INSERT statement.

## Steps to Reproduce
**Error-Based:**
1. Navigate to `https://stats.pwnedbox.site/` → Contact Us form.
2. Enter `asdf'` in the **Full Name** field, fill other fields normally, submit.
3. Server returns a fatal MariaDB error exposing internal path and query structure.

**Time-Based Blind:**
1. Intercept the contact form POST request in Burp Suite → send to Repeater.
2. Inject time-based payload into `full_name`:

full_name=0"XOR(if(now()=sysdate(),sleep(10),0))XOR"Z

3. Send — observe **35,578ms** response delay confirming blind SQL execution.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- **Full DB read via blind extraction:** Time-based blind injection in an INSERT context allows enumerating all tables and extracting data character by character — contact submissions, user records, and credentials all reachable.
- **Full server path disclosed:** `/opt/lampp/htdocs/subdomains/stats/index.php:171` — exposes stack trace, LAMPP stack, and directory structure, aiding further exploitation.

## Remediation
- **Use prepared statements:** Replace `mysqli_query()` with parameterized `INSERT` using `mysqli_prepare()` and `bind_param()` — never concatenate user input into SQL.
- **Suppress error output in production:** Disable `display_errors` in `php.ini` — fatal DB errors must never reach the browser; log them server-side only.
- **Input sanitization:** Validate `full_name` as text only — reject quotes, SQL keywords, and special characters at the input layer.
