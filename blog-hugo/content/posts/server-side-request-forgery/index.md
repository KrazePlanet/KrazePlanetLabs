---
cover:
  image: "cover.png"
  relative: true
title: "Server-Side Request Forgery"
date: 2026-12-26
slug: "server-side-request-forgery"
categories: ["Server-Side Request Forgery"]
author: "Bhagirath Saxena"
description: "SSRF explained: abusing URL-fetching features (previews, PDF generators, health checks) to hit internal services and cloud metadata, plus blacklist bypasses like octal IP encoding, with secure code and labs."
summary: "SSRF explained: abusing URL-fetching features (previews, PDF generators, health checks) to hit internal services and cloud metadata, plus blacklist bypasses like octal IP encoding, with secure code and labs."
ShowToc: true
TocOpen: false
---

## What is Server-Side Request Forgery?

Server-Side Request Forgery (SSRF) is when an application fetches a URL supplied by the user, letting an attacker make the **server** send requests on their behalf. Because that server sits inside the network, it can reach things the attacker cannot: internal admin panels, databases, and — most famously — cloud **metadata endpoints** that hand out credentials.

### Why It's Dangerous

- **Cloud credential theft** — `http://169.254.169.254/` metadata can expose IAM keys.
- **Internal network access** — reach services bound to localhost or private ranges that assume they're unreachable.
- **Pivoting** — port-scan the internal network and chain into further attacks.

## How Attackers Exploit It

Every lab here is a legitimate "fetch this URL" feature turned against the server: a link-preview tool, a PDF generator, a website checker, a health-check monitor, a source-code viewer. The feature is fine; the missing control is **validating where the request may go.**

### The vulnerable pattern

```python:vulnerable
# Fetches whatever the user asks for — including internal addresses.
@app.route('/preview')
def preview():
    url = request.args.get('url')
    return requests.get(url).text      # ?url=http://169.254.169.254/latest/meta-data/
```

### Blacklist bypasses

A common "fix" is to block `localhost` / `127.0.0.1` / `169.254.169.254`. Attackers slip past with:

- **Alternate IP encodings** — octal (`0177.0.0.1`), decimal (`2130706433`), hex, and IPv6 (`[::1]`). The `monitor` lab uses **octal encoding** to defeat an IP blacklist.
- **DNS tricks** — a hostname that resolves to an internal IP, or DNS rebinding.
- **Redirects** — an allowed URL that 302-redirects to an internal one.

Blacklists lose this game. The robust approach is an **allowlist** plus resolving the host and rejecting private/reserved ranges — and re-checking after redirects.

```python:secure
import ipaddress, socket
from urllib.parse import urlparse

def safe_fetch(url):
    parsed = urlparse(url)
    if parsed.scheme not in ('http', 'https'):
        raise ValueError('scheme')
    ip = ipaddress.ip_address(socket.gethostbyname(parsed.hostname))
    if ip.is_private or ip.is_loopback or ip.is_link_local or ip.is_reserved:
        raise ValueError('blocked address')     # covers 127.*, 10.*, 169.254.*, ::1, etc.
    return requests.get(url, allow_redirects=False, timeout=5)
```

## Remediation

- **Allowlist** destination hosts/schemes rather than blacklisting bad ones.
- Resolve the hostname and **reject private, loopback, link-local and reserved ranges** — then pin to that IP so DNS can't change under you.
- Disable or validate **redirects** (they re-introduce SSRF).
- Block access to cloud metadata (IMDSv2, network policy) and run the fetcher in an egress-restricted segment.

## Testing Methodology

### Injection points

- **Parameters** — `url=`, `redirect=`, `next=`, `path=`, `src=`, `image=`, `load=`
- **Features** — image/file import by URL, PDF generators, screenshot tools, webhooks, link previews, proxy endpoints, OAuth callbacks, payment/API integrations
- **Headers** — `X-Forwarded-Host`, `Referer` (sometimes fetched server-side)
- **Hidden inputs** — check POST body, JSON and XML, not just URL params

### Confirm it

Point the input at a Collaborator / OAST host. An HTTP/HTTPS hit on your host confirms SSRF. Then test other protocols for impact:

```text
file:///etc/passwd      local file read
dict://host:port        port scan / banner grab
gopher://               talk to internal services (Redis, SMTP…)
ftp:// , sftp://
```

### Escalate

```text
# Cloud metadata — always try first
http://169.254.169.254/latest/meta-data/                          (AWS)
http://169.254.169.254/latest/meta-data/iam/security-credentials/
http://metadata.google.internal/computeMetadata/v1/               (GCP)
http://169.254.169.254/metadata/instance                          (Azure)
# Internal services
http://127.0.0.1:8080   http://localhost/admin   http://192.168.1.1
```

### Filter bypasses

```text
http://2130706433/       decimal form of 127.0.0.1
http://0x7f000001/       hex form
http://127.1/            shorthand
http://[::1]/            IPv6 localhost
http://127%2E0%2E0%2E1/  encoded dots
```

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Screenshot Tool — SSRF via URL Preview Parameter](/blogs/capture/)
- [Website Checker — SSRF with IP Blacklist Bypass (Octal Encoding)](/blogs/monitor/)
- [PDF Generator — SSRF via External Content Fetch](/blogs/print/)
- [Health Check Monitor — SSRF via Health Check URL](/blogs/scanner/)
- [Source Code Viewer — cURL SSRF via Webhook URL](/blogs/viewer/)
