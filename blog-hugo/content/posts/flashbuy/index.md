---
title: "Race Condition Bypassing Per-Customer Purchase Limit on FlashBuy Platform."
date: 2026-11-15
slug: "flashbuy"
categories: ["Race Condition"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Race Condition Bypassing Per-Customer Purchase Limit on FlashBuy Platform. Affected URL https://flashbuy.pwnedbox.site/subdomains/flashbuy/ Description A Race Condition vulnerability was identified..."
summary: "Race Condition Bypassing Per-Customer Purchase Limit on FlashBuy Platform. Affected URL https://flashbuy.pwnedbox.site/subdomains/flashbuy/ Description A Race Condition vulnerability was identified..."
ShowToc: true
TocOpen: false
---
Race Condition Bypassing Per-Customer Purchase Limit on FlashBuy Platform.

## Affected URL

https://flashbuy.pwnedbox.site/subdomains/flashbuy/

## Description

A Race Condition vulnerability was identified in the purchase endpoint (`/subdomains/flashbuy/buy`) of the FlashBuy platform. Although flash deal items enforce a strict limit of 1 unit per customer, sending concurrent purchase requests for the same `product_id` under an authenticated session bypasses the per-customer limit check before the order/purchase record is persisted.

When multiple `POST /subdomains/flashbuy/buy` requests with the same `product_id` and session cookie (`FLASHBUYSID`) are dispatched simultaneously, multiple requests pass validation concurrently, allowing a single customer to acquire more than the intended per-customer allocation of limited flash deal inventory.

## Steps to Reproduce

1. Log in to the FlashBuy application at `https://flashbuy.pwnedbox.site/subdomains/flashbuy/` and select a flash deal item (such as `product_id=2`).
2. Capture a valid `POST /subdomains/flashbuy/buy` request containing the `FLASHBUYSID` session cookie, `_csrf` token, and `product_id` parameter in an intercepting proxy (such as Burp Suite).
3. Add multiple copies of the `POST /subdomains/flashbuy/buy` request to a repeater group and send them concurrently using parallel group execution.
4. Observe that multiple purchase requests succeed before the per-customer limit state is updated, allowing more than one unit per customer.

## POC

![](poc1.png)
![](poc2.png)

## Impact

1. Bypassing per-customer purchase limits on limited-stock flash deals, enabling unfair inventory hoarding or scalping.
2. Potential race condition inconsistencies in stock counts and order enforcement under high concurrency.
3. Financial or promotional integrity impact on time-limited or quantity-restricted offers.

## Remediation

1. Enforce atomic database checks and transactional locking (such as row-level locks, unique constraints on `(customer_id, product_id)` for limited offers, or atomic conditional updates) when verifying and recording per-customer purchase limits.
2. Perform the limit check and purchase creation inside a single serialized transaction so concurrent requests cannot simultaneously pass the quota check.
3. Add server-side idempotency and rate limiting on checkout/buy endpoints to prevent duplicate concurrent submissions.
