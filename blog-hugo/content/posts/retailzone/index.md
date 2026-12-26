---
title: "Client-Side Price Tampering in Add-to-Cart Allows Purchasing Items at Arbitrary Prices on E-Commerce Platform."
date: 2026-11-15
slug: "retailzone"
categories: ["Business Logic Errors"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Client-Side Price Tampering in Add-to-Cart Allows Purchasing Items at Arbitrary Prices on E-Commerce Platform. Affected URL https://retailzone.pwnedbox.site/subdomains/retailzone/cart/add Description..."
summary: "Client-Side Price Tampering in Add-to-Cart Allows Purchasing Items at Arbitrary Prices on E-Commerce Platform. Affected URL https://retailzone.pwnedbox.site/subdomains/retailzone/cart/add Description..."
ShowToc: true
TocOpen: false
---
Client-Side Price Tampering in Add-to-Cart Allows Purchasing Items at Arbitrary Prices on E-Commerce Platform.

## Affected URL

https://retailzone.pwnedbox.site/subdomains/retailzone/cart/add

## Description

A business logic vulnerability was identified in the shopping cart workflow where product pricing parameters (`price`) are handled client-side and accepted by the server without proper server-side validation against trusted database records. 

An attacker can intercept the HTTP POST request when adding a product to the cart and modify the price parameter to an arbitrary low value (e.g., changing the price to `2`). Consequently, the item is added to the user's bag and successfully processed through checkout at the manipulated price, leading to financial loss for the platform.

## Steps to Reproduce

1. Navigate to the target application: `https://retailzone.pwnedbox.site/subdomains/retailzone/register`[cite: 53].
2. Register a new user account and log into the application[cite: 53, 54].
3. Browse products and select an item to add to the bag while intercepting the HTTP request using a proxy tool (e.g., Burp Suite)[cite: 54].
4. Locate the `price` parameter within the POST body of the `/subdomains/retailzone/cart/add` request[cite: 54].
5. Modify the `price` parameter value from the original catalog price to a manipulated value (e.g., change `2999` to `2`)[cite: 54, 55].
6. Forward the request and navigate to the cart/bag page to confirm that the product price has been successfully altered to the manipulated value[cite: 56].
7. Proceed through checkout and place the order to complete the transaction at the fraudulent price[cite: 57].

## POC

![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)
![](poc5.png)

## Impact

1. Financial loss due to high-value products being purchased for a fraction of their actual cost.
2. Complete bypass of pricing integrity controls and merchandise valuation logic.
3. Potential exploitation at scale to acquire commercial goods at negligible prices.

## Remediation

2. Remove price parameters entirely from client-side POST requests during cart addition operations.
3. Compute all subtotals, taxes, and final order totals securely on the server side within an authenticated session context.
