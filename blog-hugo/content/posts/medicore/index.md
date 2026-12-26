---
title: "Improper Access Control in the medicore lab"
date: 2026-11-15
slug: "medicore"
categories: ["Improper Access Control"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Improper Access Control Allowing Front Desk Coordinator to Access Restricted PHI, Lab Results, and Staff Permissions on MediCore Clinical Console. Affected URL..."
summary: "Improper Access Control Allowing Front Desk Coordinator to Access Restricted PHI, Lab Results, and Staff Permissions on MediCore Clinical Console. Affected URL..."
ShowToc: true
TocOpen: false
---
Improper Access Control Allowing Front Desk Coordinator to Access Restricted PHI, Lab Results, and Staff Permissions on MediCore Clinical Console.

## Affected URL

https://medicore.pwnedbox.site/permissions

## Description

An Improper Access Control (Broken Function-Level Authorization) vulnerability was identified on the MediCore Clinical Console platform. A low-privileged user (`Marcus Bell`, `Front Desk Coordinator`) configured with only 2 permissions (`Appointments & scheduling` and `Patient messages`) and no access to `Patient records`, `Lab results`, or `Edit staff permissions` can bypass client-side navigation hiding and directly access restricted clinical, confidential PHI/lab records, and staff permission endpoints.

While `Marcus Bell`'s navigation menu hides `Patients`, `Lab results`, and `ADMINISTRATION` items (compared to `Priya Raman`, `Administrator`), directly accessing restricted views/endpoints such as patient records ("Protected health information (PHI)"), lab results ("Clinical — confidential"), and `/permissions` ("Edit staff permissions") exposes sensitive data and administrative permission management controls without proper server-side authorization enforcement.

## Steps to Reproduce

1. Sign in as an `Administrator` (`Priya Raman`) on `https://medicore.pwnedbox.site/` and configure a `Front Desk Coordinator` account (`Marcus Bell`) with only 2 permissions (`Appointments & scheduling` and `Patient messages`), leaving `Patient records`, `Lab results`, and `Edit staff permissions` unchecked.
2. Sign in as `Marcus Bell` (`Front Desk Coordinator`) and observe that restricted sections (`Patients`, `Lab results`, and `ADMINISTRATION`) are hidden from the sidebar menu.
3. Directly navigate to restricted pages/endpoints—including patient records, lab results, and `https://medicore.pwnedbox.site/permissions` ("Edit staff permissions")—while authenticated as `Marcus Bell`.
4. Observe that protected health information (PHI), confidential lab results, and the "Edit staff permissions" interface are accessible despite the account lacking the required permissions.

## POC
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact

1. Unauthorized disclosure of sensitive Protected Health Information (PHI), including patient demographics, contact details, insurance IDs, and confidential laboratory results.
2. Unauthorized access to administrative staff permission management functionality (`/permissions`), creating risk of privilege escalation or unauthorized permission changes.
3. Failure to enforce server-side authorization checks beyond UI menu visibility, exposing sensitive healthcare data and administrative controls.

## Remediation

1. Enforce strict server-side permission and role-based access control checks on every backend endpoint and view (including patient records, lab results, billing/remittances, and `/permissions`), verifying that the authenticated user explicitly holds the required permission before returning data or allowing modifications.
2. Never rely on frontend UI hiding or navigation menu restrictions as an authorization boundary.
3. Restrict users from viewing or modifying permissions beyond their authorized scope, and log access to PHI, lab results, and permission changes for auditing.
