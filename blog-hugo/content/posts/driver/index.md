---
title: "Insecure Direct Object Reference in the driver lab"
date: 2026-11-15
slug: "driver"
categories: ["Insecure Direct Object Reference"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Drivers' and Riders' Trip Records via Parameter on Uber Driver Portal. Affected URL..."
summary: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Drivers' and Riders' Trip Records via Parameter on Uber Driver Portal. Affected URL..."
ShowToc: true
TocOpen: false
---
Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Drivers' and Riders' Trip Records via `id` Parameter on Uber Driver Portal.

## Affected URL

https://driver.pwnedbox.site/index.php?action=trip&id=17

## Description

An Insecure Direct Object Reference (IDOR) vulnerability was identified in the trip details viewing endpoint (`GET /index.php?action=trip&id=`) of the Uber Driver Partner Portal. The backend retrieves trip records using a sequential numeric `id` parameter without verifying on the server side whether the requested trip belongs to the authenticated driver (`ert` · `DRV-793E02A8`).

Modifying the `id` query parameter (for example, changing from `id=17` to `id=13`) exposes complete trip details for another trip (`Trip #13`), including rider information (`Alex Johnson`, `Rider R-01091`, phone, email, home address, partial card/expiration), driver details (`jane`, `DRV-C0A34C68`, phone, email, DOB, SSN, home address, driver's license), vehicle/insurance details, and fare breakdown.

## Steps to Reproduce

1. Sign in to the Uber Driver portal (`https://driver.pwnedbox.site/`) as a driver account (e.g., `ert` · `DRV-793E02A8`) and view a trip record (`GET /index.php?action=trip&id=17`).
2. Modify the `id` query parameter to another sequential integer belonging to a different trip/driver (such as `id=13` at `https://driver.pwnedbox.site/index.php?action=trip&id=13`) and load the URL.
3. Inspect the rendered Trip History view and observe that another trip's rider, driver, vehicle, and fare details (`Trip #13`) are disclosed.

## POC
![](poc1.png)

![](poc2.png)

## Impact

1. Unauthorized disclosure of highly sensitive Personally Identifiable Information (PII) for riders and drivers, including names, emails, phone numbers, home addresses, dates of birth, SSNs, driver's license numbers, and payment card metadata.
2. Exposure of trip routes, timestamps, vehicle/license plate details, insurance policy numbers, and earnings/fare breakdowns across unrelated trips.
3. Ability to systematically enumerate sequential trip IDs to harvest private user records across the platform.

## Remediation

1. Enforce strict server-side object-level authorization checks on `GET /index.php?action=trip&id=` so that access is permitted only when the authenticated user is authorized for that specific trip record.
2. Replace sequential, predictable numeric IDs in direct object references with non-guessable identifiers alongside server-side ownership validation.
3. Return a generic `403 Forbidden` or `404 Not Found` response when an unauthorized trip ID is requested, and log unauthorized access attempts.
