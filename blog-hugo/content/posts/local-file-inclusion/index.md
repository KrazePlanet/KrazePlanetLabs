---
cover:
  image: "cover.png"
  relative: true
title: "Local File Inclusion"
date: 2026-12-26
slug: "local-file-inclusion"
categories: ["Local File Inclusion"]
author: "Bhagirath Saxena"
description: "Local File Inclusion (LFI) explained: path traversal to read /etc/passwd, WAF bypasses with ././ and double-dot obfuscation, base64-encoded paths, and escalation to RCE, with secure code and labs."
summary: "Local File Inclusion (LFI) explained: path traversal to read /etc/passwd, WAF bypasses with ././ and double-dot obfuscation, base64-encoded paths, and escalation to RCE, with secure code and labs."
ShowToc: true
TocOpen: false
---

## What is Local File Inclusion?

Local File Inclusion (LFI) occurs when an application builds a file path from user input and reads or includes that file **without restricting it to a safe directory**. By injecting traversal sequences (`../`), an attacker walks out of the intended folder and reads arbitrary files on the server — configuration, source code, credentials, or `/etc/passwd`.

### Why It's Dangerous

- **Sensitive file disclosure** — read config files, `.env`, private keys, and source code.
- **Credential theft** — database passwords and API keys often sit in readable config.
- **Escalation to RCE** — including attacker-controlled content (log files, uploaded files, PHP wrappers) can turn file read into code execution.

## How Attackers Exploit It

Our 15 LFI labs span simple traversal, several WAF bypasses, and encoded payloads. The root cause is always a **file path derived from input**.

### Basic path traversal

```php:vulnerable
// ?file=report.pdf  ->  but also ?file=../../../../etc/passwd
$file = $_GET['file'];
include "/var/www/documents/" . $file;
```

```php:secure
// Resolve, then confirm the real path stays inside the allowed directory.
$base = realpath('/var/www/documents');
$path = realpath($base . '/' . basename($_GET['file']));   // basename strips traversal
if ($path === false || strpos($path, $base) !== 0) {
    http_response_code(404);
    exit('Not found');
}
readfile($path);
```

### Filter / WAF bypasses

Naive filters strip `../` once, or block known sequences. Attackers defeat them with:

- **Nested traversal** — `....//` collapses to `../` after a single strip.
- **Current-dir obfuscation** — `././` and `..././` confuse regex-based WAFs (see the `gov` lab).
- **Encoding** — URL-encoded (`%2e%2e%2f`) or double-encoded sequences.
- **Base64-wrapped paths** — the `recipes` lab decodes a base64 parameter before using it, so the filter never sees the traversal.

The lesson: **blacklisting traversal strings does not work.** Only canonicalising the resolved path and confirming it stays within an allowlisted base directory is reliable.

### Escalation to code execution

If the included file is interpreted (PHP `include`), an attacker who can plant content — a poisoned log line, an uploaded avatar, or a `php://filter`/`data://` wrapper — turns file read into **remote code execution**. Disable `allow_url_include`, and never `include` a user-controlled path.

## Remediation

- Never pass user input to `include`/`require`/`readfile` directly.
- Map an **ID or enum** to a fixed set of allowed files instead of accepting filenames.
- If filenames are unavoidable, `basename()` the input and verify `realpath()` stays inside an allowlisted base.
- Disable remote includes (`allow_url_include=Off`) and PHP wrappers you don't need.
- Run the web process with least privilege so sensitive files aren't readable.

## Testing Methodology

### Find the injection point

LFI lives wherever a parameter names a file the server will read or include:

```text
?page=  ?file=  ?include=  ?path=  ?template=  ?view=  ?doc=  ?load=
?read=  ?content=  ?lang=  ?module=  ?section=  ?layout=  ?theme=
?conf=  ?config=  ?dir=  ?folder=  ?show=  ?display=
```

Common features that hide these:

1. Language / localisation switchers — `?lang=en` → `lang/en.php`
2. Template / theme selectors — `?theme=default` → `themes/default.php`
3. Page / module loaders — `?page=contact` → `pages/contact.php`
4. File download / export — `?file=report.pdf`
5. Log viewers — `?log=access` → `logs/access.log`
6. Image / media loaders — `?img=banner.jpg`
7. Config loaders — `?config=default` (try `.env`, `config.php`)
8. PDF / document generators — `?template=invoice` (try traversal)
9. Backup / restore functions that read from disk
10. Custom error / 404 pages — `?error=notfound`

### Exploit and confirm

Mark the parameter value as the fuzz position and run a traversal wordlist (e.g. [rix4uni/WordList — payloads/lfi](https://github.com/rix4uni/WordList/tree/main/payloads/lfi), or PayloadsAllTheThings → File Inclusion). Confirm a hit by grepping the response:

```text
root:[^:]*:
root:
```

A match on `/etc/passwd` content confirms the read; from there, escalate toward log poisoning or `php://filter` source disclosure where the stack allows it.

## Practice Labs

Hands-on labs for this category on the KrazePlanet platform:

- [Image Gallery File Inclusion](/blogs/archive/)
- [LFI — Corporate Page Routing](/blogs/corporate/)
- [LFI — Documentation Portal Engine](/blogs/doc-portal/)
- [LFI — E-Commerce Invoice & Template Renderer](/blogs/ecommerce/)
- [LFI via filePathDownload Parameter](/blogs/filepath/)
- [LFI via file Parameter Exposing /etc/passwd](/blogs/files/)
- [LFI — WAF Bypass via Double-Dot Obfuscation (././)](/blogs/gov/)
- [LFI — Help Desk Attachment Preview](/blogs/helpdesk/)
- [LFI — Hospital EMR Report Viewer](/blogs/hospital/)
- [LFI — Hosting Panel Log Viewer](/blogs/hosting-panel/)
- [LFI — LMS Course Resource Viewer](/blogs/lms/)
- [LFI — Multi-Language Blog CMS](/blogs/multilang-blog/)
- [LFI — Real Estate CMS Media Loader](/blogs/realestate/)
- [Base64-Encoded Path LFI Bypass](/blogs/recipes/)
- [CMS Local File Inclusion](/blogs/storage/)
