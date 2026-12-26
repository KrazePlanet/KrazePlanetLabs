---
cover:
  image: "cover.png"
  relative: true
title: "Business Logic Errors"
date: 2026-12-26
slug: "business-logic-errors"
categories: ["Business Logic Errors"]
author: "Bhagirath Saxena"
description: "Business logic flaws explained: client-side price tampering, negative quantities, coupon replay, plan/trial abuse and 2FA-enforcement gaps that bypass the rules the app relies on, with secure code and labs."
summary: "Business logic flaws explained: client-side price tampering, negative quantities, coupon replay, plan/trial abuse and 2FA-enforcement gaps that bypass the rules the app relies on, with secure code and labs."
ShowToc: true
TocOpen: false
---

## What are Business Logic Errors?

Business logic vulnerabilities are flaws in **how the application's rules work**, not in a single unsafe function. The code runs exactly as written — it just lets a user do something they shouldn't: pay a price they chose, redeem a coupon twice, or upgrade a plan without paying. Scanners rarely catch these because nothing is "malformed"; the request is valid, the *outcome* is wrong.

### Why It's Dangerous

- **Direct financial loss** — buy a \$58 item for \$0.05, or stack discounts to zero.
- **Entitlement abuse** — unlock paid tiers, extend trials, or bypass seat/limit restrictions.
- **Trust & integrity** — inflate counts, skip required steps, invite blocked users.

## How Attackers Exploit It

The labs here are a tour of the classics. The common thread: **the server trusts a value or a sequence it should compute or enforce itself.**

### Client-controlled price / amount

The price is sent in the request and the server bills whatever it receives.

```php:vulnerable
// Trusts the price (and quantity) from the client.
$total = $_POST['unit_price_cents'] * $_POST['qty'];     // unit_price_cents=5 -> $0.05
charge($user, $total);
```

```php:secure
// Price comes from the database; client only sends product id + quantity.
$price = (int) $db->priceFor($_POST['product_id']);       // authoritative
$qty   = max(1, (int) $_POST['qty']);                     // qty must be positive
charge($user, $price * $qty);
```

### Negative quantities

If quantity isn't constrained to be positive, a negative value **reduces** the order total (the `controlzone` and `marketplace` labs). Always clamp to sensible bounds server-side.

### Replay and coupon stacking

Replaying the "apply coupon" request applies the same discount repeatedly (`controllers`). Make such actions **idempotent** — a coupon is single-use per order, tracked server-side.

### Entitlement / plan logic

Tampering with a `plan`, `trial`, or `role` parameter grants paid features for free (`gigboard`, `lovable`), and missing enforcement lets users skip required controls — e.g. a 2FA-required program still reachable through an account with 2FA disabled (`participate`). Derive entitlements from the server's record of what the user actually paid for.

### Input canonicalisation

The `frontegg` lab bypasses a domain blocklist using a Unicode look-alike character (`İ`) — a reminder to **normalise input** before security decisions.

## Remediation

- Keep **prices, discounts, and entitlements server-side**; the client sends identifiers, not values.
- **Validate ranges** (quantities positive, within limits) and make money-affecting actions **idempotent**.
- Enforce required steps and policies (2FA, approvals) on the server for every path.
- **Normalise/canonicalise** input before comparing against allow/block lists.
- Write abuse-case tests, not just happy-path tests.

## Testing Methodology

Business-logic bugs have no single payload — you test whether the server re-checks what the UI assumes. Run every money/entitlement action through Burp and ask these questions.

### The nine questions

1. **Replay** — can I repeat the same request and get the benefit more than once?
2. **Parameter tampering** — can I change price, quantity, amount, user ID, or status?
3. **Negative values** — does the app reject negative or zero where it should?
4. **Boundary testing** — what happens just below, at, and above a limit?
5. **Workflow bypass** — can I skip payment, verification, or approval?
6. **State manipulation** — can I act in an invalid state (refund an already-refunded order)?
7. **Race conditions** — can concurrent requests consume a one-time resource twice?
8. **Role / ownership** — can I perform another user's or another role's operation?
9. **Client-side trust** — does the server trust a value it should calculate itself?

### High-value checks

- **Client-side price tampering** — intercept every add-to-cart / order POST; tamper `price`, `amount`, `discount`, `quantity` (including hidden fields) in Repeater and see if the server accepts it without re-validating.
- **Negative quantity / price** — set `quantity=-1`; if accepted, a costly item can cancel out the price of others. Try a negative price too.
- **Trial / plan tampering** — on trial-activation or upgrade requests, change `trial_days`, `plan`, `duration`, `validity`; confirm on the billing page whether the server honoured it.
- **Coupon / promo stacking** — apply a valid coupon, send the apply request to Repeater, and replay it repeatedly; if the discount compounds, there is no server-side usage check (the "one coupon per order" UI rule means nothing if the backend doesn't enforce it).

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Coupon Stacking via Request Replay](/blogs/controllers/)
- [Negative Quantity Manipulation Reduces Order Total](/blogs/controlzone/)
- [Domain Restriction Bypass via Unicode Substitution](/blogs/frontegg/)
- [Free Trial Parameter Tampering → Pro Plan](/blogs/gigboard/)
- [Business Logic Bypass Sets Role Without Subscription](/blogs/lovable/)
- [Article Price Reduction via Negative Quantity (JSON Bulk)](/blogs/marketplace/)
- [Client-Side OTP Response Manipulation](/blogs/mattermost/)
- [Missing 2FA Enforcement for Collaborators](/blogs/participate/)
- [Client-Side Price Tampering in Add-to-Cart](/blogs/retailzone/)
- [Client-Side Price Manipulation via Tampered POST](/blogs/stitchly/)
- [Business Logic Errors — Upserve](/blogs/upserve/)
