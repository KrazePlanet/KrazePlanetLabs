---
title: "Coupon Stacking via Request Replay Allows Applying the Same Discount Multiple Times on E-Commerce Platform."
date: 2026-11-15
slug: "controllers"
categories: ["Business Logic Errors"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Coupon Stacking via Request Replay Allows Applying the Same Discount Multiple Times on E-Commerce Platform. Affected URL https://controllers.pwnedbox.site/subdomains/controllers/cart/apply-coupon..."
summary: "Coupon Stacking via Request Replay Allows Applying the Same Discount Multiple Times on E-Commerce Platform. Affected URL https://controllers.pwnedbox.site/subdomains/controllers/cart/apply-coupon..."
ShowToc: true
TocOpen: false
---
Coupon Stacking via Request Replay Allows Applying the Same Discount Multiple Times on E-Commerce Platform.

## Affected URL

https://controllers.pwnedbox.site/subdomains/controllers/cart/apply-coupon

## Description

A business logic vulnerability was identified in the coupon application workflow where the server fails to properly track or invalidate single-use discount coupons per session or user once applied. 

An attacker can intercept the coupon application request and replay it multiple times using a proxy repeater or automated tool. Consequently, the same discount percentage is stacked cumulatively against the order subtotal, allowing attackers to drastically reduce or completely zero out the total order cost.

## Steps to Reproduce

1. Navigate to the target application: `https://controllers.pwnedbox.site/subdomains/controllers/register`[cite: 43].
2. Create a new user account and log into the shop[cite: 43, 44].
3. Add a product to the shopping cart (e.g., Samsung 990 Pro 2TB NVMe)[cite: 44].
4. Enter a valid discount coupon code (e.g., `WELCOME20`) in the coupon input field and click Apply while intercepting the request using a proxy tool (e.g., Burp Suite)[cite: 44].
5. Send the intercepted `apply-coupon` request to the Repeater module[cite: 45].
6. Replay the coupon application request multiple times to stack the discount[cite: 45, 47].
7. Return to the browser and observe that the coupon has been successfully applied multiple times, exponentially increasing the discount amount and reducing the total order cost[cite: 47].
8. Proceed to checkout and complete the payment process at the heavily discounted total[cite: 48].

## POC
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)
![](poc5.png)
![](poc6.png)

## Impact

1. Severe financial loss due to unauthorized coupon stacking, enabling customers to acquire goods below cost or for free.
2. Distortion of revenue tracking, discount accounting, and promotional campaign integrity.
3. Bypass of business restrictions intended to limit promotions to a single use per order or user.

## Remediation

1. Implement robust server-side state validation to ensure that a specific coupon code can only be applied once per active cart or user session.
2. Track applied coupons within the user's session database state and reject duplicate submission attempts with an appropriate error message.
3. Ensure that discount calculations verify maximum usage limits before recalculating order totals.
