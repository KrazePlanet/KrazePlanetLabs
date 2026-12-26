---
title: "Marketplace Article Price Reduction via Negative Quantity Value in JSON Bulk Purchase Request"
date: 2026-11-15
slug: "marketplace"
categories: ["Business Logic Errors"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Marketplace Article Price Reduction via Negative Quantity Value in JSON Bulk Purchase Request Vulnerability Type Business Logic Flaw — Negative Quantity Accepted in JSON Payload; Server Recalculates..."
summary: "Marketplace Article Price Reduction via Negative Quantity Value in JSON Bulk Purchase Request Vulnerability Type Business Logic Flaw — Negative Quantity Accepted in JSON Payload; Server Recalculates..."
ShowToc: true
TocOpen: false
---
Marketplace Article Price Reduction via Negative Quantity Value in JSON Bulk Purchase Request

## Vulnerability Type
Business Logic Flaw — Negative Quantity Accepted in JSON Payload; Server Recalculates Total from Tampered Item Quantities

## Summary
ContentForge's bulk purchase endpoint accepts a JSON payload where article quantities are passed as integer values keyed by article type (e.g. `"article_500": 1`). The server does not validate that these quantity values are positive integers. By intercepting the POST request to `/index.php?action=purchases-bulk` and changing `"article_500": 1` to `"article_500": -1`, the server treated the 500 Words article as a -1 quantity purchase — subtracting its $40.00 price from the total. The order was placed for **$30.00 instead of $110.00**, and wallet balance confirmed only $30 was deducted ($300 → $270). Unlike similar labs, the server here **recalculated the total from the tampered payload**, making this a confirmed full-impact exploit.

## Vulnerable Endpoint
`POST https://marketplace.pwnedbox.site/index.php?action=purchases-bulk
Content-Type: application/json`

## Steps to Reproduce
1. Log in to ContentForge as user `Lovable` — wallet balance: **$300.00**.
2. Add two articles to the order via Order Builder:
    - 1000 Words — $70.00 each
    - 500 Words — $40.00 each
    - Order total: **$110.00**
3. Navigate to Review Order page (`/index.php?action=review-order`).
4. Enable Burp Suite Intercept (Proxy &gt; Intercept ON).
5. Click **Confirm & Pay** — intercept the POST request to `/index.php?action=purchases-bulk`.
6. In the JSON body, locate the items object:
    
    ```json
    {"items": {"article_1000": 1, "article_500": 1}}
    ```
    
7. Change `"article_500": 1` to `"article_500": -1` and forward the request.
8. Order receipt (Order #9) confirms:
    - 1x 1000 Words @ $70.00 = **$70.00**
    - -1x 500 Words @ $40.00 = **-$40.00**
    - **Total charged: $30.00**
    - Wallet balance after: **$270.00** (only $30 deducted from $300)

## Payload Used
**Original JSON body:**
```json
{"items": {"article_1000": 1, "article_500": 1}}
```

**Modified JSON body (exploit):**
```json
{"items": {"article_1000": 1, "article_500": -1}}
```

Change: quantity value for `article_500` changed from `1` to `-1`. The integer value of each key in the `items` object represents quantity — not explicitly labelled, but functionally equivalent.

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
- Financial Loss

## Recommendation for fix
- **Server-side validation:** Reject any `quantity` value that is zero or negative — return HTTP 400 with an error message.
- Enforce minimum quantity of 1 at the business logic layer, not just the frontend UI.
