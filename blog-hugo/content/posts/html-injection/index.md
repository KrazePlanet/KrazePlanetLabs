---
cover:
  image: "cover.png"
  relative: true
title: "HTML Injection"
date: 2026-12-26
slug: "html-injection"
categories: ["HTML Injection"]
author: "Bhagirath Saxena"
description: "HTML injection explained: how unsanitized input (search, chat, profile fields) injects markup into pages, the difference from XSS, its phishing/defacement impact, and output encoding fixes, with labs."
summary: "HTML injection explained: how unsanitized input (search, chat, profile fields) injects markup into pages, the difference from XSS, its phishing/defacement impact, and output encoding fixes, with labs."
ShowToc: true
TocOpen: false
---

## What is HTML Injection?

HTML injection is when an application reflects or stores user input into a page **without encoding it**, so the attacker's markup becomes part of the document. It's the close cousin of [Cross-Site Scripting](/blogs/cross-site-scripting/): both come from unencoded output. The difference is scope — HTML injection injects *markup* (links, forms, styling, images), while XSS injects *executable script*. The same root cause fixes both.

### Why It's Dangerous

- **Phishing** — inject a fake login form or a "your session expired, sign in again" box on the real domain.
- **Defacement** — alter page content, insert misleading messages or images.
- **Stepping stone to XSS** — if script tags/attributes aren't also blocked, injection escalates to full XSS.

## How Attackers Exploit It

The labs show both *reflected* (search) and *stored* (chat, profile, notifications, nickname) variants. In each, a field that should be plain text is rendered as HTML.

### Reflected

```php:vulnerable
// Search term echoed straight into the page.
echo "<p>Results for " . $_GET['q'] . "</p>";
//  ?q=<h1>Big fake banner</h1>  or an injected <form> that posts to the attacker
```

### Stored

Stored is worse: the payload is saved (a chat message, a profile bio, a nickname) and served to **everyone** who views it. The `code`, `chat`, `notifications`, and `transfer` labs all store unsanitized fields.

### The fix: context-aware output encoding

```php:secure
// Encode on output so markup renders as literal text.
echo "<p>Results for " . htmlspecialchars($_GET['q'], ENT_QUOTES, 'UTF-8') . "</p>";
```

If users legitimately need *some* formatting, don't allow raw HTML — accept a safe subset (e.g. Markdown) and run the output through a vetted sanitizer (DOMPurify, HTML Purifier) with a strict allowlist.

## Remediation

- **Encode on output** for the context (HTML body, attribute, URL) — the universal fix.
- Where rich text is required, sanitize with a maintained allowlist library; never hand-roll a blacklist.
- Add a **Content-Security-Policy** so injected markup can't easily load external script or forms.
- Validate input types, but treat encoding — not input filtering — as the primary defence.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [HTML Injection via Unsanitized q Parameter (Catalog)](/blogs/catalog/)
- [Stored HTML Injection via Chat Message Input](/blogs/chat/)
- [Stored HTML Injection via Profile Settings](/blogs/code/)
- [Stored HTML Injection via Notification Form Parameters](/blogs/notifications/)
- [Stored HTML Injection via Nickname Parameter](/blogs/transfer/)
