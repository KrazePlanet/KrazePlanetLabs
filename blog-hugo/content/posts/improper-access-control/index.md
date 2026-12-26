---
cover:
  image: "cover.png"
  relative: true
title: "Improper Access Control"
date: 2026-12-26
slug: "improper-access-control"
categories: ["Improper Access Control"]
author: "Bhagirath Saxena"
description: "Improper access control explained: missing function- and role-level authorization that lets low-privilege users reach admin actions, billing and payouts, with vulnerable vs secure code and labs."
summary: "Improper access control explained: missing function- and role-level authorization that lets low-privilege users reach admin actions, billing and payouts, with vulnerable vs secure code and labs."
ShowToc: true
TocOpen: false
---

## What is Improper Access Control?

Improper access control is a failure to enforce **what an authenticated user is allowed to do**. The user is logged in — the question is authorization, not authentication. When the server assumes "if you reached this page/endpoint you must be allowed", a low-privilege user can invoke high-privilege functions just by requesting them.

This is closely related to [IDOR](/blogs/insecure-direct-object-reference/): IDOR is about reaching another user's *data*; improper access control is about reaching *functions and roles* you shouldn't have.

### Why It's Dangerous

- **Privilege escalation** — a regular user performs admin-only actions.
- **Financial exposure** — reach billing, payouts, and settings meant for owners (the `vendly` lab).
- **Broken tenancy** — staff with limited roles act beyond their permission set.

## How Attackers Exploit It

The pattern across the labs: the UI hides a feature, but the **endpoint has no server-side authorization check**. Hiding a button is not access control.

### Missing function-level authorization

```python:vulnerable
# Any logged-in user can call the admin endpoint; it only checks they're logged in.
@app.route('/admin/payouts')
@login_required
def payouts():
    return process_payouts()
```

```python:secure
# Authorize the ROLE/permission for the action, server-side, every time.
@app.route('/admin/payouts')
@login_required
def payouts():
    if not current_user.has_permission('manage_payouts'):
        abort(403)
    return process_payouts()
```

### Forced browsing & role tampering

Attackers guess admin URLs/APIs (`/admin/...`, hidden actions) and call them directly, or tamper with a role field to escalate. The `vendly` lab chains limited-staff access into reaching payouts/billing and then escalating privileges — classic missing checks on sensitive functions.

### Enforce at the right layer

Check permissions on the **server**, as close to the action as possible, using a central policy — not scattered, easily-forgotten `if` statements, and never in the client.

## Remediation

- **Deny by default**; require an explicit permission check for every sensitive endpoint and action.
- Enforce **role/permission checks server-side** — the UI only reflects them.
- Use a **central authorization layer** (policies/middleware) so new endpoints are covered by default.
- Test every privileged action as a low-privilege user and as an unauthenticated user.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Improper Access Control — Medicore](/blogs/medicore/)
- [Improper Access Control — Nexus](/blogs/nexus/)
- [Limited Staff Reach Payouts/Billing & Escalate Privileges](/blogs/vendly/)
