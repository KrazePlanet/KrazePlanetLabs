---
cover:
  image: "cover.png"
  relative: true
title: "SQL Injection"
date: 2026-12-26
slug: "sql-injection"
categories: ["SQL Injection"]
author: "Bhagirath Saxena"
description: "A practical SQL injection guide: in-band, error-based and time-based blind injection across GET/POST params, headers and INSERT statements, with vulnerable vs secure code and labs."
summary: "A practical SQL injection guide: in-band, error-based and time-based blind injection across GET/POST params, headers and INSERT statements, with vulnerable vs secure code and labs."
ShowToc: true
TocOpen: false
---

## What is SQL Injection?

SQL injection (SQLi) happens when user input is concatenated into a SQL query instead of being passed as a parameter. The attacker's text becomes part of the query's *logic*, letting them read, modify, or destroy data — and sometimes reach the operating system.

It remains one of the highest-impact web vulnerabilities because the database usually holds exactly what an attacker wants: credentials, personal data, and business records.

### Why It's Dangerous

- **Data theft** — dump entire tables of users, hashes, and PII.
- **Authentication bypass** — `' OR '1'='1` style payloads can log in without a password.
- **Full compromise** — depending on the engine, SQLi can lead to file read/write and remote code execution.

## How Attackers Exploit It

The labs in this category cover the full spectrum — from a classic login-form injection to blind extraction through an HTTP header. The injection point changes, but the root cause is always the same: **unparameterised queries.**

### In-band injection (results on the page)

The query's output is visible, so the attacker reads data directly (often via `UNION SELECT`) or bypasses a login.

```php:vulnerable
// Input is concatenated straight into the query.
$q = "SELECT * FROM users WHERE email = '" . $_POST['email'] . "'
      AND password = '" . $_POST['password'] . "'";
$result = $mysqli->query($q);   //  email = x' OR '1'='1  -> logs in as the first user
```

```php:secure
// Prepared statement: input can never change the query structure.
$stmt = $mysqli->prepare('SELECT * FROM users WHERE email = ? AND password_hash = ?');
$stmt->bind_param('ss', $_POST['email'], $hashedLookup);
$stmt->execute();
```

### Error-based injection

The app leaks database error messages, letting the attacker extract data through forced errors. The fix is the same (parameterise), plus **never show raw DB errors** to users.

### Time-based blind injection

When there's no visible output or error, attackers infer data one bit at a time by making the database *sleep* when a condition is true:

```sql
' AND IF(SUBSTRING(database(),1,1)='a', SLEEP(5), 0)-- -
```

Our labs show this through a GET parameter, a POST `item_id`, an `acctid` field, and even the **`User-Agent` header** — a reminder that *every* value reflected into a query is a sink, not just form fields.

### Injection in INSERT/UPDATE statements

SQLi isn't limited to `SELECT`. A contact form that builds an `INSERT` by string concatenation is just as exploitable (error-based and time-based), so parameterise writes too.

## Remediation

- Use **parameterised queries / prepared statements** everywhere — this is the real fix.
- Treat **all** inputs as sinks: query params, body fields, cookies, and headers.
- Apply least-privilege DB accounts (the web user should not be able to `DROP` or read system tables).
- Disable detailed DB errors in production.
- Add a WAF as defence-in-depth, never as the primary control.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [SQL Injection in the movieXchange Login Form](/blogs/login/)
- [SQL Injection in the Riverview Course Catalog](/blogs/courses/)
- [Blind SQL Injection in the DigiLocker Results Lookup](/blogs/inventory/)
- [SQL Injection in Search (GET q parameter)](/blogs/library/)
- [SQL Injection in Comment System Login (POST email)](/blogs/reviews/)
- [Time-Based Blind SQLi in the User-Agent Header](/blogs/collector/)
- [Time-Based Blind SQLi — item_id Parameter](/blogs/menu/)
- [Time-Based Blind SQLi — acctid Parameter](/blogs/moderation/)
- [Error-Based + Time-Based Blind SQLi in a Contact Form (INSERT)](/blogs/stats/)
