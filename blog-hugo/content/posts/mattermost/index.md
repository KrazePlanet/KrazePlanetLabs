---
title: "Authentication Bypass via Client-Side OTP Response Manipulation — Server Does Not Re-Validate Session Server-Side"
date: 2026-11-15
slug: "mattermost"
categories: ["Business Logic Errors"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Authentication Bypass via Client-Side OTP Response Manipulation — Server Does Not Re-Validate Session Server-Side Vulnerability Type Business Logic Flaw — Authentication Bypass via Response Tampering..."
summary: "Authentication Bypass via Client-Side OTP Response Manipulation — Server Does Not Re-Validate Session Server-Side Vulnerability Type Business Logic Flaw — Authentication Bypass via Response Tampering..."
ShowToc: true
TocOpen: false
---
Authentication Bypass via Client-Side OTP Response Manipulation — Server Does Not Re-Validate Session Server-Side

## Vulnerability Type
Business Logic Flaw — Authentication Bypass via Response Tampering (Client Trusts Manipulated Server Response; No Server-Side OTP Enforcement)

## Summary
The Mattermost customer portal email verification flow sends the OTP token to the server via POST to `/api/v1/users/verify-email-complete`. The server returns a JSON response with `"ok":true/false` to indicate success or failure. The client-side application trusts this response value to decide whether to grant access — without any independent server-side session or re-validation. By submitting a **deliberately wrong OTP** (`111111`), intercepting the server's failure response in Burp Suite, and changing `"ok":false` to `"ok":true` (with valid account data in the body), the client accepted the manipulated response as a successful verification and granted full authenticated access to the Mattermost customer portal — **without ever knowing the correct OTP**.

## Vulnerable Endpoint
`POST https://mattermost.pwnedbox.site/api/v1/users/verify-email-complete
Content-Type: application/json`

## Steps to Reproduce
1. Navigate to the Mattermost customer portal registration/login flow.
2. Enter email `gekko1@gmail.com` — a verification email is sent with a 6-digit OTP (real code: `013221`).
3. On the **Verify your email** screen, enter a **wrong OTP**: `111111`.
4. Enable Burp Suite Intercept ON before submitting.
5. Intercept the POST request to `/api/v1/users/verify-email-complete`:
    
    ```json
    {"email": "gekko1@gmail.com", "token": "111111"}
    ```
    
6. Right-click the intercepted request → **Do intercept → Response to this request**.
7. Click Forward — intercept the server's response.
8. In the response body, change:
    ```json
    {"ok": false}
    ```
    to:
    ```json
    {"ok": true, "account": {"email": "gekko@gmail.com", "name": "gekko", "company": "gekko"}}
    ```
    
9. Forward the modified response.
10. The client reads `"ok":true`, accepts it as verified — **user is now logged in** to the portal as `gekko`.
11. Dashboard confirms: Subscriptions, Purchase History, Profile pages accessible — full account access.

## Payload Used
**Original server response (wrong OTP):**

```json
{"ok": false}
```

**Manipulated response (exploit):**

```json
{
  "ok": true,
  "account": {
    "email": "gekko@gmail.com",
    "name": "gekko",
    "company": "gekko"
  }
}
```

Tool used: Burp Intercept → **Do intercept → Response to this request** to intercept and modify the server response before the client reads it.

## Proof of Concept
![](poc1.png)
![](poc2.png)
![](poc3.png)
![](poc4.png)

## Impact
- Authentication Bypass
- Account Takeover
## Recommendation for fix
**Issue a signed, `HttpOnly`, server-side session token only upon successful OTP verification** — present it on every request, validate it server-side. Client-readable flags like `ok:true` can always be flipped; a server-validated token cannot.
