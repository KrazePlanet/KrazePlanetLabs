---
title: "Improper Access Control in the nexus lab"
date: 2026-11-15
slug: "nexus"
categories: ["Improper Access Control"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Improper Access Control Allowing Non-Admin Manager to Access Restricted Employee Management and Confidential HR Records on Nexus Corporate Portal. Affected URL https://nexus.pwnedbox.site/employees..."
summary: "Improper Access Control Allowing Non-Admin Manager to Access Restricted Employee Management and Confidential HR Records on Nexus Corporate Portal. Affected URL https://nexus.pwnedbox.site/employees..."
ShowToc: true
TocOpen: false
---
Improper Access Control Allowing Non-Admin Manager to Access Restricted Employee Management and Confidential HR Records on Nexus Corporate Portal.

## Affected URL

https://nexus.pwnedbox.site/employees

## Description

An Improper Access Control (Broken Function-Level Authorization) vulnerability was identified in the Employee Management functionality of the Nexus Corporate People & Operations Portal. While the sidebar navigation hides the "ADMINISTRATION" menu (including `Employee Management`, `Payroll Management`, `Role Management`, and `Application Settings`) for users with the `MANAGER` role, the `/employees` endpoint lacks server-side role-based authorization checks.

By directly navigating to `https://nexus.pwnedbox.site/employees`, a `MANAGER` user (`Jordan Taylor - MANAGER`) gains full access to the "Confidential — HR only" Employee Records table—exposing employee email addresses, phone numbers, roles, compensation/salary details, and administrative account deactivation controls (`Deactivate`).

## Steps to Reproduce

1. Sign in as an `ADMIN` user (`Claire Bennett - ADMIN`) on `https://nexus.pwnedbox.site/` and note that the "ADMINISTRATION" section (including `Employee Management` at `/employees`) is restricted to administrators.
2. Sign in as a `MANAGER` user (`Jordan Taylor - MANAGER`) on `https://nexus.pwnedbox.site/` and observe that the "ADMINISTRATION" links are hidden from the left navigation sidebar.
3. Directly browse to `https://nexus.pwnedbox.site/employees` while authenticated as `Jordan Taylor - MANAGER`.
4. Observe that the Employee Management page loads completely, exposing confidential HR records (emails, phone numbers, salaries) and `Deactivate` action buttons for all employees, including administrators.

## POC

![](poc1.png)

![](poc2.png)

## Impact

1. Unauthorized disclosure of confidential HR and Personally Identifiable Information (PII), including employee email addresses, phone numbers, departments, and salaries across the organization.
2. Unauthorized access to administrative account lifecycle controls (`Deactivate`), allowing a non-admin manager to deactivate employees or administrators.
3. Complete bypass of role-based UI restrictions due to missing backend authorization enforcement.

## Remediation

1. Enforce strict server-side Role-Based Access Control (RBAC) on `/employees` and all associated administrative APIs/actions (such as viewing confidential HR records and deactivating accounts), explicitly denying access to non-`ADMIN`/non-HR roles.
2. Do not rely on hiding navigation links in the frontend UI as a security boundary; validate user roles and permissions on every incoming request.
3. Audit access logs for `/employees` and administrative endpoints to identify unauthorized access to confidential HR data.
