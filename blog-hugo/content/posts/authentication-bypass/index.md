---
cover:
  image: "cover.png"
  relative: true
title: "Authentication Bypass"
date: 2026-12-26
slug: "authentication-bypass"
categories: ["Authentication Bypass"]
author: "Bhagirath Saxena"
description: "How authentication bypass works, focusing on client-side response manipulation of OTP, email verification and login flows, with vulnerable vs secure code and hands-on labs."
summary: "How authentication bypass works, focusing on client-side response manipulation of OTP, email verification and login flows, with vulnerable vs secure code and hands-on labs."
ShowToc: true
TocOpen: false
---

## What is Authentication Bypass?

Authentication bypass is any flaw that lets an attacker reach a protected area, or act as another user, **without presenting valid credentials**. The login form may look solid, but the decision that grants access is made in the wrong place, trusts the wrong input, or can simply be skipped.

The single most common pattern across real-world reports — and across every lab in this category — is **client-side trust**: the server tells the browser whether a check passed (`{"success": false}`, `"verified": 0`, HTTP `401`), and the client decides what to do next. If an attacker can edit that response in transit, they edit the verdict.

### Why It's Dangerous

- **Full account takeover** — bypassing an OTP or verification step lets an attacker log in as any user whose identifier they know.
- **Administrative access** — flipping an "is admin" flag or a login verdict can hand over the whole platform.
- **It needs almost no skill** — an intercepting proxy (Burp, ZAP) and one edited response is often the entire exploit.

## How Attackers Exploit It

### Response Manipulation (the core technique)

Here the server performs the check correctly but **returns the result to the client and lets the client act on it**. The attacker submits a wrong OTP/password, intercepts the response, changes the failure into a success, and forwards it. The front-end then "logs them in" or advances the flow.

```javascript:vulnerable
// Front-end trusts the server's JSON verdict and routes on it.
const res = await fetch('/api/verify-otp', { method: 'POST', body: JSON.stringify({ otp }) });
const data = await res.json();          // { "valid": false }  <-- attacker edits to true
if (data.valid) {
  window.location = '/dashboard';       // access granted purely client-side
}
```

The real problem is that a successful response is not *bound to a server session*. The fix is to make the server the only thing that can grant access, and to carry that grant in a server-side session or signed token — never a boolean the client can rewrite.

```javascript:secure
// Server verifies AND establishes the authenticated session itself.
app.post('/api/verify-otp', (req, res) => {
  const record = otpStore.get(req.session.pendingUserId);
  if (!record || record.code !== req.body.otp || Date.now() > record.expires) {
    return res.status(401).json({ valid: false });
  }
  otpStore.delete(req.session.pendingUserId);     // single use
  req.session.userId = req.session.pendingUserId; // the grant lives server-side
  req.session.authenticated = true;
  return res.json({ valid: true });
});
// Every protected route checks req.session.authenticated — not a client flag.
```

### Skippable multi-step flows

Registration and password-reset flows often have an "enter the code" step. If the final step (set password, create session) doesn't re-check that the earlier step actually passed **for this session**, an attacker can jump straight to it. Enforce server-side state: the user cannot reach step 3 unless the server recorded that step 2 succeeded for their session.

### Missing server-side session validation

Some apps validate once at login but then trust a client-held token or a predictable cookie for every later request. Always re-derive identity from a server-signed session on every request, and never from a value the client can set.

## Remediation

- Make the **server** establish the session; never let a client-visible flag or response body decide access.
- Treat OTPs / verification codes as **single-use**, short-lived, rate-limited, and bound to the pending user's session.
- Enforce step order server-side in multi-step flows.
- Return as little as possible — a generic success/failure, never the correct code or an "admin" flag.
- Log and alert on repeated failed verifications from one session or IP.

## Testing Methodology

Authentication bypass is hunted mainly through **response manipulation** with an intercepting proxy. The flow below finds the most real-world bugs.

### Where to test

- **Login / OTP verification** — the primary target.
- **Password reset / account recovery** flows.
- **Direct page request / forced browsing** — request a post-login URL directly.
- **Token weakness** — predictable or reusable reset/verification tokens.
- **Race conditions** on OTP / verification endpoints.

### Response-manipulation workflow

1. Walk the flow once with test credentials to learn the normal requests and responses.
2. Intercept the request with the **correct** OTP/credentials and save the *success* response.
3. Submit a **wrong** OTP/credential; in Burp, right-click the request → **Do intercept → Response to this request**, and read the *failure* response.
4. Edit the failure response into the success response you saved earlier, then forward it.
5. If the protected page loads, confirm real impact (create a user, reach the dashboard, act as the account). If it works, it is authentication bypass via **response manipulation**.

### Verdict-flipping cheatsheet

Most vulnerable front-ends branch on a value the server returns. Flip it in the response:

```text
"valid":false          → "valid":true
"success":false        → "success":true
"status":401 / 400     → "status":200
"message":"invalid OTP" → "message":"valid OTP"
"verified":0           → "verified":1
"isVerified":false     → "isVerified":true
"authenticated":false  → "authenticated":true
"is_admin":false       → "is_admin":true
"role":"user"          → "role":"admin"
"access":"denied"      → "access":"granted"
"otp_required":true    → "otp_required":false
```

If flipping the verdict advances the flow, the access decision is being made in the browser — exactly the client-trust flaw described above.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Admin Authentication Bypass via Response Manipulation](/blogs/adminpanel/)
- [Authentication Bypass via Response Manipulation Leads to Information Disclosure](/blogs/airforce/)
- [Email Verification Code Bypass via Response Manipulation](/blogs/hackers/)
- [JSON Response Manipulation Leads to Admin Authentication Bypass](/blogs/hub/)
- [Phone OTP Bypass via Response Manipulation](/blogs/mobile/)
- [Authentication Bypass Leads to Complete Account Takeover](/blogs/mtnbusiness/)
- [OTP Verification Bypass via Response Manipulation](/blogs/verify/)
