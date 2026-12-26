---
title: "Insecure Direct Object Reference in the patient lab"
date: 2026-11-15
slug: "patient"
categories: ["Insecure Direct Object Reference"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Patients' Appointments via Parameter on MediCare+ Portal. Affected URL..."
summary: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Patients' Appointments via Parameter on MediCare+ Portal. Affected URL..."
ShowToc: true
TocOpen: false
---
Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Other Patients' Appointments via `id` Parameter on MediCare+ Portal.

## Affected URL

https://patient.pwnedbox.site/index.php?action=appointment&id=12

## Description

An Insecure Direct Object Reference (IDOR) vulnerability was identified in the appointment viewing endpoint (`GET /index.php?action=appointment&id=`) of the MediCare+ Health Systems portal. The application retrieves appointment records using a sequential numeric `id` parameter without enforcing server-side ownership or authorization checks against the authenticated patient session.

While authenticated as `ert` (`Patient #6`, whose own appointment is `Appointment #12`), modifying the `id` parameter allows viewing appointment details belonging to other patients—such as `Appointment #11` for `asdf` (`Patient #5`, `asdf@gmail.com`, phone `9090909090`, insurance ID `321`, blood group `a`, and reason for visit `New patient intake consultation`).

## Steps to Reproduce

1. Sign in to the MediCare+ portal (`https://patient.pwnedbox.site/`) as a regular patient account (for example, `ert` / `Patient #6`) and view your own appointment (`Appointment #12` via `GET /index.php?action=appointment&id=12`).
2. Modify the `id` query parameter to another sequential integer belonging to a different patient (such as `id=11`) and request the URL.
3. Inspect the rendered appointment page and observe that another patient's appointment details, contact information, insurance ID, blood group, and visit details (`Appointment #11` for `asdf` / `Patient #5`) are displayed.

## POC
![](poc1.png)
![](poc2.png)

## Impact

1. Unauthorized disclosure of sensitive Protected Health Information (PHI) and Personally Identifiable Information (PII), including patient names, dates of birth, email addresses, phone numbers, insurance IDs, blood groups, and visit reasons.
2. Ability to enumerate sequential appointment IDs to harvest private medical scheduling and patient records across the portal.
3. Violation of healthcare privacy and compliance requirements due to missing object-level access controls.

## Remediation

1. Enforce strict server-side object-level authorization checks on `GET /index.php?action=appointment&id=` so that the backend verifies the requested appointment belongs to the currently authenticated user (or an authorized provider/staff role) before returning record data.
2. Use non-guessable, cryptographically random identifiers (such as UUIDs) alongside proper server-side authorization checks rather than relying solely on sequential numeric IDs.
3. Return an authorization error (`403 Forbidden` or `404 Not Found`) when an unauthorized record ID is requested, and log unauthorized access attempts.
