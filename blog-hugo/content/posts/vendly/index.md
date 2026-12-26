---
title: "Improper Access Control Allowing Limited Store Staff to Access Payouts and Billing and Escalate Privileges on Vendly Platform."
date: 2026-11-15
slug: "vendly"
categories: ["Improper Access Control"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Improper Access Control Allowing Limited Store Staff to Access Payouts and Billing and Escalate Privileges on Vendly Platform. Affected URL https://vendly.pwnedbox.site/permissions?id=2 Description..."
summary: "Improper Access Control Allowing Limited Store Staff to Access Payouts and Billing and Escalate Privileges on Vendly Platform. Affected URL https://vendly.pwnedbox.site/permissions?id=2 Description..."
ShowToc: true
TocOpen: false
---
Improper Access Control Allowing Limited Store Staff to Access Payouts and Billing and Escalate Privileges on Vendly Platform.

## Affected URL

https://vendly.pwnedbox.site/permissions?id=2

## Description

An Improper Access Control vulnerability was identified in the staff permission and management functionality on the Vendly platform. Limited store staff users (such as `Devon Price`, `STAFF` with only `3` permissions—`Orders`, `Products`, and `Gift cards`) can access or perform privileged administrative and staff management actions, including viewing payouts and billing, removing staff members, and granting themselves or other users arbitrary permissions without proper server-side authorization checks.

In the provided screenshot evidence, the store owner (`Hilary Okafor` - `OWNER`) configures `Devon Price` with only 3 permissions (`Orders`, `Products`, `Gift cards`) while leaving administration permissions (`Edit permissions`, `Add and remove staff`, `View Shopify Payments payouts`, `View billing and receive billing emails`) unchecked, yet a `STAFF` session (`Devon Price - STAFF`) is able to perform restricted staff/permission actions (`Staff member removed.` shown on `/staff`).

## Steps to Reproduce

1. Sign in as the store owner (`Hilary Okafor` - `OWNER`) on `https://vendly.pwnedbox.site/` and navigate to `https://vendly.pwnedbox.site/permissions?id=2` ("Edit permissions" for staff member `Devon Price`).
2. Assign limited permissions (such as only `Orders`, `Products`, and `Gift cards`, totaling `3` permissions) and keep administrative permissions unchecked, then click "Save permissions".
3. Sign in or operate with the limited `STAFF` account (`Devon Price - STAFF`) and access restricted staff management, permission modification, payouts, or billing functionality/endpoints.
4. Observe that the limited staff account can execute restricted actions (such as removing staff members on `/staff`, accessing payouts/billing, or modifying permission sets) despite lacking the corresponding administrative privileges.

## POC

![](poc1.png)

## Impact

1. Privilege escalation allowing low-privileged `STAFF` accounts to grant themselves or others administrative capabilities, including `Edit permissions` and `Add and remove staff`.
2. Unauthorized access to sensitive financial and billing areas, including payouts and billing/billing email settings.
3. Unauthorized disruption of store operations and staff management (such as removing staff accounts).

## Remediation

1. Enforce strict server-side role-based and permission-based access control checks on every backend endpoint and action (including permission updates, staff removal, payouts, and billing), never relying solely on UI hiding or client-side checks.
2. Prevent non-owner or unauthorized staff users from assigning permissions they do not hold or modifying `OWNER`/privileged roles and permission assignments.
3. Log and audit all permission changes, staff modifications, and access to billing/payout resources to detect unauthorized privilege escalation.
