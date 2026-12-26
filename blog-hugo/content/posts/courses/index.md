---
title: "SQL Injection in the Riverview Course Catalog"
date: 2026-11-15
slug: "courses"
categories: ["SQL Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.jpg"
  alt: "The Riverview Institute course catalog"
  relative: true
ShowToc: true
TocOpen: false
---

The **Riverview Institute Course Catalog** (the `courses` lab) looks courses up by a numeric `id` in the URL — but passes that `id` straight into a MariaDB query. The result is a classic GET-based SQL injection that is both error-based and time-based blind.

- **Target:** `https://courses.pwnedbox.site/?id=1`
- **Parameter:** `id` (GET)
- **Database:** MariaDB

## The Vulnerability

The catalog builds its query from the raw query-string value:

```php:vulnerable
$id = $_GET['id'];
$sql = "SELECT * FROM courses WHERE id = $id";
$result = mysqli_query($conn, $sql);
```

With no type check or escaping, appending a single quote breaks the statement and the app returns a fatal MariaDB error that discloses the DB type, the server path and the PHP file location.

## Steps to Reproduce

1. Browse to `https://courses.pwnedbox.site/?id=1`.
2. Append a single quote to trigger a syntax error:
   ```
   https://courses.pwnedbox.site/?id=1'
   ```
   A verbose SQL error is returned.
3. Confirm code execution with a time-based payload:
   ```
   GET /?id=1'XOR(94102*if(now()=sysdate(),sleep(5),0))XOR'Z
   ```
   Response delayed ~5 seconds.
4. Confirm with a 10-second sleep via Burp Intruder — observed **10,293 ms**.
5. Multiply the sleep (`sleep(5*5)`) and the request times out at ~25 seconds.

## Proof of Concept

The injection was confirmed against the live lab — the verbose SQL error from a single quote, then the blind `SLEEP()` payloads timed in Burp Suite:

![Proof of concept](poc1.png)
![Proof of concept](poc2.png)
![Proof of concept](poc3.png)

## Impact

- **Data exfiltration** — the whole database (credentials, PII, catalog data) can be dumped.
- **Authentication bypass** — related login queries can be manipulated for unauthorized access.
- **Possible RCE / file access** — if the DB account holds the `FILE` privilege, `INTO OUTFILE` can write a web shell and `LOAD_FILE()` can read server files.
- **Information disclosure** — verbose errors expose the internal stack.

## Remediation

Parameterize the query and force the `id` to an integer:

```php:secure
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    http_response_code(400);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$id]);
```

- **Suppress errors** — `display_errors = Off` in production.
- **Least privilege** — grant only the CRUD privileges the app needs; never `FILE` or admin.
