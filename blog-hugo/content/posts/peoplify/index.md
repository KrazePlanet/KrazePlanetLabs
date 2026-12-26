---
title: "Peoplify — IDOR Lab Walkthrough"
date: 2026-12-24
lastmod: 2026-12-24
description: "Step-by-step solution for the Peoplify IDOR / BOLA lab: sign up as a new hire, then read every employee's HR profile — SSN, bank account and salary — by changing the user id in the API request."
categories: ["Insecure Direct Object Reference"]
tags: [idor, bola, access-control, api-security, lab-walkthrough]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
slug: "peoplify"
aliases:
  - /posts/idor/
  - /posts/peoplify/
ShowToc: true
TocOpen: false
---


## Step 1 — Sign up

Register at `/signup`. Brightline already has 12 staff, so your new account is **user id 13**.

## Step 2 — Find your id

Open **My profile**. It loads your record from:

```text
GET /api/v1/users/13/profile
```

The id in the URL (`13`) is yours, taken from your token.

![My profile](03-my-profile.jpg)

## Step 3 — Map the targets

Open the **Company directory** (`GET /api/v1/directory`). The employees are ids **1–12**.

![Company directory](02-directory.jpg)

```json
{ "id": 1, "full_name": "Margaret Ellison", "job_title": "Chief Executive Officer" }
{ "id": 2, "full_name": "Daniel Okafor",    "job_title": "Chief Financial Officer" }
...  // ids 1–12
```

## Step 4 — Change the id

In **Burp Repeater**, take your `GET /api/v1/users/13/profile` request and change the id to **1** (the CEO). Keep your own token. The server returns the full record — SSN, home address, bank account, salary.

![IDOR request and response](04-idor-request-response.png)

## Step 5 — Enumerate everyone

Loop ids **1 â†’ 12** (Burp Intruder or a short script) to dump every employee's PII.

![Full employee PII harvested](05-full-harvest.png)
