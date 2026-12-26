---
title: "Negative Quantity Parameter Manipulation Leads to Total Price Reduction and Arbitrary Order Cost Reduction on E-Commerce Platform."
date: 2026-11-15
slug: "controlzone"
categories: ["Business Logic Errors"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Negative Quantity Parameter Manipulation Leads to Total Price Reduction and Arbitrary Order Cost Reduction on E-Commerce Platform. Affected URL https://controlzone.pwnedbox.site/cart/update..."
summary: "Negative Quantity Parameter Manipulation Leads to Total Price Reduction and Arbitrary Order Cost Reduction on E-Commerce Platform. Affected URL https://controlzone.pwnedbox.site/cart/update..."
ShowToc: true
TocOpen: false
---
Negative Quantity Parameter Manipulation Leads to Total Price Reduction and Arbitrary Order Cost Reduction on E-Commerce Platform.

## Affected URL

https://controlzone.pwnedbox.site/cart/update

## Description

A business logic vulnerability was identified in the shopping cart quantity management workflow where the application accepts negative integer values for item quantities without proper server-side bounds validation. 

An attacker can intercept the HTTP POST request sent when updating a cart item's quantity and modify the parameter to a negative value (e.g., `-1`). Consequently, the application subtracts the item's cost from the overall order subtotal instead of adding it, enabling attackers to bypass payment integrity controls and purchase items at a significantly reduced or manipulated total cost.

## Steps to Reproduce

1. Navigate to the target application: `https://controlzone.pwnedbox.site/`.
2. Register a new user account and log in.
3. Add multiple products to the shopping cart (e.g., NiTHO V80 Bluetooth Gamepad and Ant Esports MG15 Super Cube Wireless Gamepad).
4. Navigate to the shopping cart page and intercept the HTTP request when updating the quantity of an item using a proxy tool (e.g., Burp Suite).
5. Modify the `quantity` parameter value to a negative integer (e.g., change `1` to `-1`) in the POST body of the `/cart/update` endpoint.
6. Forward the request and observe that the item subtotal becomes negative and reduces the overall order total.
7. Proceed through checkout and place the order to successfully execute the transaction at the manipulated price.

## POC

![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)
![](poc5.png)
![](poc6.png)

## Impact

1. Financial loss for the platform as orders can be placed for a fraction of their actual value by injecting negative quantities.
2. Complete breakdown of shopping cart integrity, subtotal calculations, and inventory tracking logic.
3. Exploitation of business logic flaws to manipulate payment totals during checkout.

## Remediation

1. Implement strict server-side validation to ensure that item quantities can only accept positive integers greater than zero (`quantity > 0`).
2. Reject any negative or zero values submitted via quantity update or cart modification requests with appropriate error responses.
3. Recalculate cart totals, taxes, and shipping securely on the server side using authenticated session states and trusted database values.
