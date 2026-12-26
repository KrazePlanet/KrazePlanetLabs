---
cover:
  image: "cover.png"
  relative: true
title: "Race Condition"
date: 2026-12-26
slug: "race-condition"
categories: ["Race Condition"]
author: "Bhagirath Saxena"
description: "Race conditions explained: how concurrent requests bypass limits (purchase caps, OTP resends, plan quotas) and double-spend credits via TOCTOU gaps, with vulnerable vs secure code and hands-on labs."
summary: "Race conditions explained: how concurrent requests bypass limits (purchase caps, OTP resends, plan quotas) and double-spend credits via TOCTOU gaps, with vulnerable vs secure code and hands-on labs."
ShowToc: true
TocOpen: false
---

## What is a Race Condition?

A race condition occurs when the outcome depends on the **timing of concurrent operations**. In web apps the usual form is **TOCTOU** — time-of-check to time-of-use: the server checks a condition ("has this coupon been used?", "is the user under their limit?") and then acts on it, but between the check and the use, another concurrent request slips through because it checked at the same moment. Fire many requests in parallel and several pass a limit that should allow only one.

### Why It's Dangerous

- **Limit bypass** — exceed per-customer purchase caps, plan quotas, or rate limits.
- **Double-spend** — redeem a credit, coupon, or reward more than once.
- **Integrity damage** — inflate counters (likes, points), create duplicates.

## How Attackers Exploit It

The labs show the full range: redeeming survey credits multiple times, bypassing a per-customer purchase limit, duplicate CTF flag points, duplicate team invites, inflated like counts, OTP-resend limit bypass, and folder-quota bypass. The exploit is the same each time — **send many identical requests simultaneously** (e.g. Burp's parallel/last-byte-sync, or a small script) so they all pass the check before any of them commits.

```python:vulnerable
# Check-then-act with a gap: concurrent requests all see "0 used".
def redeem(user, code):
    if coupon_used(user, code):            # TOCTOU: all parallel requests pass here
        return "already used"
    apply_credit(user, code)               # ...then all of them apply the credit
    mark_used(user, code)
```

```python:secure
# Make the check-and-act atomic: let the database enforce uniqueness / the decrement.
def redeem(user, code):
    # Single atomic statement; only ONE concurrent request can succeed.
    rows = db.execute(
        "UPDATE coupons SET used = 1 WHERE code = %s AND user_id = %s AND used = 0",
        (code, user.id))
    if rows.rowcount == 0:
        return "already used"
    apply_credit(user, code)
```

### Techniques that make it atomic

- **Atomic DB operations** — conditional `UPDATE ... WHERE used = 0`, or `INSERT` with a **unique constraint** so duplicates fail.
- **Row locking** — `SELECT ... FOR UPDATE` inside a transaction to serialise access.
- **Idempotency keys** — a client-supplied key the server records so a replay/parallel is a no-op.
- **Distributed locks / atomic counters** (e.g. Redis `INCR`) for limits spanning processes.

## Remediation

- Replace check-then-act with **atomic, single-statement** operations or **transactions with row locks**.
- Add **unique constraints** for things that must happen once (one redemption per user per code).
- Use **idempotency keys** for money/credit-affecting actions.
- Rate-limit sensitive endpoints as defence-in-depth (but limits alone don't stop a true race).

## Testing Methodology

### Target endpoints

Look for single-use or counted actions:

- Resend OTP, Reset Password
- Invite / referral
- Coupon / promo code redemption
- Likes, poll votes, feedback, comments
- Create team / workspace

### The parallel-request workflow (Burp)

1. Intercept the target request and send it to **Repeater**.
2. Duplicate the tab 20–25 times (`Ctrl+R`).
3. Add all the tabs to a **group**.
4. Choose **Send group (parallel)** — this uses single-packet / last-byte synchronisation to fire them together.
5. Analyse the responses and reload the app to confirm the action happened more than once (one coupon applied several times, an OTP accepted twice, a balance credited twice).

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Unlimited Like Count Manipulation](/blogs/cablej/)
- [Duplicate Invitations to the Same Email](/blogs/condition/)
- [OTP Resend Limit & Rate Limiting Race](/blogs/counter/)
- [Duplicate Point Accumulation on Flag Submission](/blogs/dropper/)
- [Folder Creation Race Bypasses Plan Limit](/blogs/duststaff/)
- [Bypassing Per-Customer Purchase Limit](/blogs/flashbuy/)
- [Multiple Survey Credit Redemptions](/blogs/race-condition-lab/)
