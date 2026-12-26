---
cover:
  image: "cover.png"
  relative: true
title: "Open Redirect"
date: 2026-12-26
slug: "open-redirect"
categories: ["Open Redirect"]
author: "Bhagirath Saxena"
description: "Open redirect explained: how url/next/returnTo parameters get abused with protocol-relative URLs, double/quadruple slashes and @ allowlist bypasses, with vulnerable vs secure code and labs."
summary: "Open redirect explained: how url/next/returnTo parameters get abused with protocol-relative URLs, double/quadruple slashes and @ allowlist bypasses, with vulnerable vs secure code and labs."
ShowToc: true
TocOpen: false
---

## What is an Open Redirect?

An open redirect is an endpoint that takes a destination URL from user input (`?url=`, `?next=`, `?returnTo=`, `?redirect_to=`) and sends the browser there **without checking it belongs to the site**. On its own it's "low severity", but it is a reliable building block for phishing, credential theft after login, and OAuth/SSO token leakage.

### Why It's Dangerous

- **Convincing phishing** — the link starts on your real, trusted domain before bouncing to the attacker's clone.
- **Credential & token theft** — a redirect on a login or SSO `logout`/`returnTo` endpoint can forward the user (and sometimes a token) to an attacker site right after authentication.
- **Chaining** — open redirects frequently escalate SSRF, OAuth, and XSS findings.

## How Attackers Exploit It

Every lab here is a variation on one theme: a filter that is **too weak**, or missing. Attackers reach for payloads that *look* internal to a naive check but resolve externally.

### No validation at all

```python:vulnerable
@app.route('/redirect')
def redirect_user():
    target = request.args.get('url')
    return redirect(target)          # ?url=https://evil.example -> straight to attacker
```

### Protocol-relative and multi-slash bypasses

A classic weak check is "must start with `/`". But `//evil.com` (protocol-relative) and `///evil.com` / `////evil.com` also start with `/` and browsers treat them as absolute URLs to `evil.com`. Our labs demonstrate double-slash, quadruple-slash, and protocol-relative path injection — all defeating "starts with /" logic.

### The `@` allowlist bypass

A check like "the URL must contain `example.com`" is beaten by `https://example.com@evil.com` — everything before `@` is userinfo, so the browser navigates to `evil.com`. Several labs (SSO logout, `redirect_to`) use exactly this.

### The robust fix

Don't pattern-match the URL. **Resolve it and compare the host against an allowlist**, or avoid user-supplied URLs entirely by redirecting to a known internal path keyed by an ID.

```python:secure
from urllib.parse import urlparse
ALLOWED_HOSTS = {'app.example.com', 'example.com'}

@app.route('/redirect')
def redirect_user():
    target = request.args.get('url', '/')
    parsed = urlparse(target)
    # Only allow same-site relative paths, or hosts on the allowlist.
    if not parsed.netloc and target.startswith('/') and not target.startswith('//'):
        return redirect(target)
    if parsed.scheme in ('http', 'https') and parsed.netloc in ALLOWED_HOSTS:
        return redirect(target)
    return redirect('/')             # safe default
```

## Remediation

- Prefer **relative paths** or an **ID → known-URL map** over free-form URLs.
- If you must accept a URL, parse it and **allowlist the host** — never substring-match.
- Reject protocol-relative (`//`, `///`), backslash, and userinfo (`@`) tricks explicitly.
- Show an interstitial "you are leaving this site" page for genuine outbound links.

## Testing Methodology

### Find the sink

- **Without a parameter** — a path-based redirector like `https://site/`; append `///bing.com` (try 2–4 slashes) and watch for an external redirect.
- **With a parameter** — `?url=`, `?redirect=`, `?next=`, `?return=`, `?ref=`; try `?url=https://bing.com` first.

### Fuzz the bypasses

Send the request to Intruder, drop the payload at the parameter, and **untick "URL-encode these characters"** (the payloads already contain the encodings to test). Then analyse results — filter for **3xx** responses and confirm the `Location` header points off-site.

```text
//bing.com
///bing.com
\\\\bing.com
/\/bing.com/
https:bing.com
https:/bing.com
https://bing.com
/%2fbing.com
/%5cbing.com
/%2e%2e/bing.com
/.bing.com
/%09/bing.com
/%0a/bing.com
%0d%0a//bing.com
/http://bing.com
/https:/%5cbing.com/
////\;@bing.com
https://bing.com\@
bing.com\@
```

(The full list extends these with mixed slash/backslash, tab/newline, dot-segment and double-encoded variants.)

### Confirm with a regex grep

Grep the responses for your redirect host to cut noise:

```text
(?i)(?<![a-z0-9-])bing\.com(?![a-z0-9-])
Location:\s*.*bing\.com
```

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Open Redirect via Double-Slash Protocol-Relative URL](/blogs/affirm/)
- [Open Redirect via Unvalidated url Parameter](/blogs/hackevents/)
- [Open Redirect via next Parameter Enables Credential Theft](/blogs/immediately/)
- [Open Redirect via Protocol-Relative Double-Slash Injection](/blogs/links/)
- [Open Redirect via Unsanitized url Parameter (Outbound Tracking)](/blogs/out/)
- [Open Redirect via Unsanitized url Query Parameter](/blogs/redirect/)
- [Open Redirect via @ Allowlist Bypass in redirect_to](/blogs/sso/)
- [Open Redirect via Quadruple-Slash Path Injection](/blogs/stranger/)
- [Open Redirect via url Parameter on SSO Login](/blogs/validation/)
- [Open Redirect via Protocol-Relative Path Injection](/blogs/vendhq/)
- [Open Redirect Filter Bypass via Absolute URL in returnTo](/blogs/zaption/)
