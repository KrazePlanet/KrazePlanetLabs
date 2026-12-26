---
title: "Blind SQL Injection in the DigiLocker CBSE Results Lookup"
date: 2026-11-15
slug: "inventory"
categories: ["SQL Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.jpg"
  alt: "The DigiLocker CBSE results lookup form"
  relative: true
ShowToc: true
TocOpen: false
---

The **DigiLocker CBSE Class XII Results** lookup (the `inventory` lab) takes several form fields and drops them straight into a MariaDB query. Not one but **four** parameters are injectable, making this a wide time-based blind SQL injection against a form that handles student records.

- **Target:** `https://inventory.pwnedbox.site/`
- **Parameters:** `roll_no`, `admit_card_id`, `school_no`, `mother_name` (POST body)
- **Database:** MariaDB

## The Vulnerability

The result-lookup handler concatenates every submitted field into one query:

```php:vulnerable
$sql = "SELECT * FROM results
        WHERE roll_no = '".$_POST['roll_no']."'
          AND admit_card_id = '".$_POST['admit_card_id']."'
          AND school_no = '".$_POST['school_no']."'
          AND mother_name = '".$_POST['mother_name']."'";
```

None of the fields are validated or parameterized, so any of them can break out of the query. A single quote produces a fatal error that leaks the query structure and the server path (`/opt/lampp/htdocs/subdomains/inventory/index.php`).

## Steps to Reproduce

1. Open `https://inventory.pwnedbox.site/` — the DigiLocker CBSE Class XII Results page.
2. Put a single quote in any field and submit:
   ```
   Roll Number:    1662616'
   Admit Card ID:  AA232323
   School Number:  51116161
   Mother's Name:  test
   ```
   A verbose SQL error is returned.
3. Inject a time-based payload into `roll_no` via Burp Repeater:
   ```
   roll_no=1'XOR(94102*if(now()=sysdate(),sleep(5),0))XOR'Z&class=XII&admit_card_id=AA232323&school_no=51116161&mother_name=test&terms=on
   ```
   Response delayed ~5 seconds.
4. Confirm with a 10-second sleep — observed **10,217 ms**.
5. Multiply the sleep (`sleep(5*5)`) and the request times out at ~25 seconds, proving arithmetic is evaluated server-side.

The same payloads work in `admit_card_id`, `school_no` and `mother_name`.

## Proof of Concept

The injection was confirmed against the live lab — the verbose SQL error from a single quote, then the blind `SLEEP()` payloads timed in Burp Suite:

![Proof of concept](poc1.png)
![Proof of concept](poc2.png)
![Proof of concept](poc3.png)
![Proof of concept](poc4.png)

## Impact

- **Student PII exfiltration** — roll numbers, admit-card IDs, school codes, mothers' names and exam results can all be read character by character.
- **Mass data-breach risk** — an education portal of student records is a high-value target; a full dump is feasible with `sqlmap`.
- **Wide attack surface** — four injectable fields make the flaw trivial to reach.
- **Information disclosure** — verbose errors expose paths and query structure.

## Remediation

Parameterize every field in the lookup:

```php:secure
$stmt = $pdo->prepare(
    "SELECT * FROM results
     WHERE roll_no = ? AND admit_card_id = ? AND school_no = ? AND mother_name = ?"
);
$stmt->execute([$roll_no, $admit_card_id, $school_no, $mother_name]);
```

- **Validate types** — roll numbers and school codes should be integers; admit-card IDs should match a fixed alphanumeric pattern.
- **Suppress errors** — `display_errors = Off` in production.
- **Least privilege** — this is a read-only lookup, so the DB account needs only `SELECT` on the `results` table.
