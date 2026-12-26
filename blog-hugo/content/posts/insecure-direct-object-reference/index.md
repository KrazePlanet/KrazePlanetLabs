---
cover:
  image: "cover.png"
  relative: true
title: "Insecure Direct Object Reference"
date: 2026-12-26
slug: "insecure-direct-object-reference"
categories: ["Insecure Direct Object Reference"]
author: "Bhagirath Saxena"
description: "IDOR explained: how changing an id in a request exposes other users' records (bank, billing, medical, HR), why it happens, and how object-level authorization fixes it, with vulnerable vs secure code and labs."
summary: "IDOR explained: how changing an id in a request exposes other users' records (bank, billing, medical, HR), why it happens, and how object-level authorization fixes it, with vulnerable vs secure code and labs."
ShowToc: true
TocOpen: false
---

## What is an Insecure Direct Object Reference?

An Insecure Direct Object Reference (IDOR) is a missing **object-level authorization** check. The application exposes a reference to an internal object — a database id, filename, or account number — and lets the user change it to access objects **belonging to someone else**. You're authenticated as yourself, but the server never confirms the record you asked for is actually yours.

IDOR is the data-access side of broken access control (it maps to API security's "Broken Object Level Authorization"). Its sibling, [Improper Access Control](/blogs/improper-access-control/), covers functions and roles.

### Why It's Dangerous

- **Mass data exposure** — iterate ids and harvest every user's records (medical, financial, HR).
- **Account tampering** — read or modify another user's profile, orders, or settings.
- **Trivial to exploit** — often just incrementing a number in a URL or JSON body.

## How Attackers Exploit It

Every lab here follows the same shape: an endpoint returns a record identified by an id, and swapping the id returns someone else's data — bank details, billing, driver info, experiments, patient records, the full employee directory (`peoplify`).

```python:vulnerable
# Returns whatever record id is requested — no ownership check.
@app.route('/api/invoice/<int:invoice_id>')
@login_required
def invoice(invoice_id):
    return db.get_invoice(invoice_id)        # /api/invoice/1002 -> another user's invoice
```

```python:secure
# Scope every lookup to the current user (or verify ownership explicitly).
@app.route('/api/invoice/<int:invoice_id>')
@login_required
def invoice(invoice_id):
    inv = db.get_invoice(invoice_id)
    if inv is None or inv.owner_id != current_user.id:
        abort(404)                           # 404, not 403, to avoid confirming existence
    return inv
```

### Guessable identifiers make it worse

Sequential ids (1, 2, 3...) let an attacker enumerate the whole dataset. Unguessable ids (UUIDs) raise the bar but are **not** a fix on their own — the authorization check is the real control. Treat random ids as defence-in-depth, never as the boundary.

## Remediation

- Enforce **object-level authorization on every access** — verify the object belongs to (or is shared with) the current user.
- **Scope queries to the user** (`WHERE owner_id = :me`) rather than fetching by id then checking.
- Use a **central policy** so new endpoints inherit the check by default.
- Use unguessable identifiers as defence-in-depth, and return `404` for unauthorized objects.
- Test every record-fetching endpoint with a second, unrelated account.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [IDOR — Bank Account Records](/blogs/bank/)
- [IDOR — Billing](/blogs/billing/)
- [IDOR — Driver Records](/blogs/driver/)
- [IDOR — Experiment Data](/blogs/experiment/)
- [IDOR — Patient Records](/blogs/patient/)
- [Peoplify — IDOR Lab Walkthrough](/blogs/peoplify/)
