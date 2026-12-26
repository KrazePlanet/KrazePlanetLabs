---
title: "OS Command Injection"
date: 2026-11-15
slug: "diagnostics"
categories: ["Remote Code Execution"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "OS Command Injection Description Affected URL: NexusForge's 'Remote Command Runner' feature accepts arbitrary shell commands via the parameter and executes them directly on the production server ( )..."
summary: "OS Command Injection Description Affected URL: NexusForge's 'Remote Command Runner' feature accepts arbitrary shell commands via the parameter and executes them directly on the production server ( )..."
ShowToc: true
TocOpen: false
---
OS Command Injection

## Description
**Affected URL:** `https://diagnostics.pwnedbox.site/?cmd=`
NexusForge's "Remote Command Runner" feature accepts arbitrary shell commands via the `cmd` parameter and executes them directly on the production server (`NODE-01.PROD`) in real time. There is no input sanitization, command allowlisting, or authentication barrier — any command submitted is executed as `www-data` and the output is streamed back to the browser. This is a direct OS Command Injection with full reflected output, exposing a live production infrastructure node.

## Steps to Reproduce
1. Navigate to `https://diagnostics.pwnedbox.site/`.
2. Observe the **Remote Command Runner** with a free-text `COMMAND` input and quick-access buttons (`whoami`, `uname -a`, `df -h`, `free -m`).
3. Enter `whoami` and click **Execute**:

https://diagnostics.pwnedbox.site/?cmd=whoami

↳ Output: `www-data`
4. Enter `cat /etc/os-release` and click **Execute**:

https://diagnostics.pwnedbox.site/?cmd=cat+%2Fetc%2Fos-release

↳ Output: Debian GNU/Linux 12 (bookworm), VERSION_ID="12"
5. Any shell command executes with no restriction — input is passed directly to the OS shell.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- **Full OS command execution on production:** Any user can run arbitrary shell commands on `NODE-01.PROD` — a live production node with 3 servers online at 99.9% uptime.
- **Trivial RCE escalation:** From `www-data` shell, an attacker can read app source, extract DB credentials from `.env`, pivot to other nodes, or establish a reverse shell for persistent access.

## Remediation
- **Remove the feature from public access entirely:** A remote shell runner on a production node should never be internet-accessible — restrict to VPN/internal network only with strong authentication.
- **If the feature must exist, implement a strict command allowlist:** Only permit predefined safe commands (`uptime`, `df -h`) executed via a fixed function, never via raw shell passthrough.
- **Never pass user input directly to `shell_exec()`, `system()`, or `exec()`:** Use parameterized command execution with no shell interpretation.
