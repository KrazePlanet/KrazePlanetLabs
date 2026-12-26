---
title: "Insecure Direct Object Reference in the bank lab"
date: 2026-11-15
slug: "bank"
categories: ["Insecure Direct Object Reference"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Customers' Bank Account Statements and Financial Records via Parameter on SecureBank Platform. Affected URL..."
summary: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Customers' Bank Account Statements and Financial Records via Parameter on SecureBank Platform. Affected URL..."
ShowToc: true
TocOpen: false
---
Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Customers' Bank Account Statements and Financial Records via `acct` Parameter on SecureBank Platform.

## Affected URL

https://bank.pwnedbox.site/index.php?action=statement&acct=10003454

## Description

An Insecure Direct Object Reference (IDOR) vulnerability was identified in the account statement viewing endpoint (`GET /index.php?action=statement&acct=`) of the SecureBank online banking platform. The application retrieves bank statements using a sequential numeric account identifier (`acct`) without verifying on the server side whether the requested account number belongs to the currently authenticated user.

While logged in as user `ert` (`STANDARD` account holder, whose own checking account is `10003457` with a balance of `$250.00`), changing the `acct` query parameter to `10003454` (`GET /index.php?action=statement&acct=10003454`) exposes the complete statement for another customer (`David Chen - Premium Account`), revealing the account holder's name, account type, current balance (`$2,500,000.00`), and full transaction history including counterparty names and account numbers (`Alice Johnson` `10003451`, `Bob Smith` `10003453`, and `David Chen` `10003455`).

## Steps to Reproduce

1. Sign in to SecureBank (`https://bank.pwnedbox.site/`) as a standard user (`ert`) and view your own account statement (`GET /index.php?action=statement&acct=10003457`).
2. Modify the `acct` query parameter in the URL to another sequential account number belonging to a different customer, such as `acct=10003454` (`https://bank.pwnedbox.site/index.php?action=statement&acct=10003454`).
3. Load the modified URL and observe that the complete account statement, balance (`$2,500,000.00`), and transaction history of `David Chen` are disclosed.

## POC
![](poc1.png)
![](poc2.png)

## Impact

1. Unauthorized disclosure of highly sensitive financial information, including customer names, account numbers, account tiers, current balances, and detailed transaction histories across the banking platform.
2. Exposure of third-party counterparty names and account numbers within transaction logs (`10003451`, `10003453`, `10003455`), enabling further account enumeration and targeted financial fraud.
3. Severe violation of financial privacy regulations and customer confidentiality due to missing object-level authorization checks.

## Remediation

1. Enforce strict server-side object-level authorization checks on `GET /index.php?action=statement&acct=` to verify that the requested `acct` number is owned by or explicitly authorized for the currently authenticated user session before returning statement data.
2. Avoid exposing predictable, sequential account numbers in direct object lookup URLs; map account views to session-scoped tokens or non-guessable identifiers alongside server-side ownership validation.
3. Return a generic `403 Forbidden` or `404 Not Found` response when an unauthorized account statement is requested, and log/alert on repeated cross-account access attempts.
