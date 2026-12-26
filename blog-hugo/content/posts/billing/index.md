---
title: "Insecure Direct Object Reference in the billing lab"
date: 2026-11-15
slug: "billing"
categories: ["Insecure Direct Object Reference"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Users' Order Invoices via Parameter on SwiftCart Platform. Affected URL..."
summary: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Users' Order Invoices via Parameter on SwiftCart Platform. Affected URL..."
ShowToc: true
TocOpen: false
---
Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Users' Order Invoices via `id` Parameter on SwiftCart Platform.

## Affected URL

https://billing.pwnedbox.site/index.php?action=order&id=15

## Description

An Insecure Direct Object Reference (IDOR) vulnerability was identified in the order invoice viewing endpoint (`GET /index.php?action=order&id=`) of the SwiftCart application. The application relies on sequential numeric identifiers (`id`) to fetch order details and fails to verify on the server side whether the requested order belongs to the currently authenticated user.

While logged in as user `ert` (whose own orders are `SC-5010` and `SC-5011`, such as `id=18`), modifying the `id` query parameter to `15` (`GET /index.php?action=order&id=15`) returns full invoice details for order `SC-5009` belonging to a different user (`hgkl` / `gentleibis70210@patchsec.site`), exposing recipient details, email address, tracking number, purchased items, and order total.

## Steps to Reproduce

1. Sign in to SwiftCart (`https://billing.pwnedbox.site/`) as a regular user (e.g., `ert`) and navigate to **My Orders**.
2. Click **View Invoice** on an order belonging to the current account (e.g., `SC-5010` at `GET /index.php?action=order&id=18`) and intercept or send the request to Burp Repeater.
3. Modify the `id` parameter to another sequential integer belonging to a different account, such as `id=15` (`GET /index.php?action=order&id=15`), and send the request.
4. Inspect the rendered response and observe that complete order and PII details for another user's order (`SC-5009` belonging to `hgkl` / `gentleibis70210@patchsec.site`) are disclosed.

## POC

![](poc1.png)
![](poc2.png)

## Impact

1. Unauthorized disclosure of customer Personally Identifiable Information (PII), including full names, shipping addresses, and email addresses across all orders.
2. Exposure of confidential purchase history, itemized order contents, payment metadata, and shipment tracking numbers (`TRK8002`) for any enumerated order ID.
3. Ability for an attacker to systematically enumerate sequential `id` values and scrape the entire platform's order and customer database.

## Remediation

1. Implement strict server-side object-level authorization checks on `GET /index.php?action=order&id=` to verify that the requested order's owner matches the currently authenticated user's session ID before returning any data.
2. Replace predictable, sequential numeric order IDs in URLs with non-sequential, cryptographically random identifiers (such as UUIDv4) as a defense-in-depth measure alongside proper authorization checks.
3. Return a generic `403 Forbidden` or `404 Not Found` response whenever a user requests an order ID they are not authorized to view.
