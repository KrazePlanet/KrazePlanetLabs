---
title: "Urgent: Server side template injection via Smarty template allows for RCE"
date: 2026-11-15
slug: "invite"
categories: ["Server-Side Template Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Urgent: Server side template injection via Smarty template allows for RCE Description Affected URL: https://invite.pwnedbox.site/ The Unikrn platform uses Smarty 3.1.29 to render invitation email..."
summary: "Urgent: Server side template injection via Smarty template allows for RCE Description Affected URL: https://invite.pwnedbox.site/ The Unikrn platform uses Smarty 3.1.29 to render invitation email..."
ShowToc: true
TocOpen: false
---
Urgent: Server side template injection via Smarty template allows for RCE

## Description
**Affected URL:** https://invite.pwnedbox.site/
The Unikrn platform uses Smarty 3.1.29 to render invitation email
templates server-side. User-supplied profile fields (First Name,
Last Name, Nickname) are interpolated directly into the Smarty
template source without sanitization. The application itself warns:
"Smarty syntax detected in profile fields — will be rendered in email",
confirming the injection vector.

Smarty 3.1.29 supports the {php}...{/php} tag, which executes
arbitrary PHP code. By injecting a {php} block containing
file_get_contents() into the Nickname field and triggering email
rendering via the "Invite a Friend" function, an attacker can read
arbitrary local files from the server. The file contents are reflected
in the invitation email subject and in the raw HTTP response.

## Steps to Reproduce
1. Log in to Unikrn at https://invite.pwnedbox.site/ and navigate
   to Profile Settings.
2. Set the following values in the profile fields:
   - First Name: (any value or same payload)
   - Last Name: (any value or same payload)
   - Nickname: {php}$s = file_get_contents('/etc/passwd',NULL,NULL,0,100); var_dump($s);{/php}
3. Click "Save profile".
4. Scroll down to "Invite a Friend" (Step 2).
5. Enter any email address in the Friend's Email field and click
   "Send Invitation".
6. The invitation email is rendered server-side by Smarty. The
   {php} block executes, reads the first 100 bytes of /etc/passwd,
   and the var_dump output is reflected in the email subject:
   string(100) "root:x:0:0:root:/root:/bin/bash
   daemon:x:1:1:daemon:/usr/sbin:/usr/sbin/nologin
   bin:x:2:2:bin:/bin:/" has invited you to join Unikrn!
7. The same output is visible in the raw HTTP response body
   (confirmed in Burp Repeater).

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)
![](poc3.png)

## Impact
An attacker can execute arbitrary PHP code on the server by injecting
Smarty {php} tags into the profile Nickname field. The file read
demonstrated here (first 100 bytes of /etc/passwd) confirms LFI.
The same vector allows full RCE via system(), shell_exec() or
passthru(), enabling complete server compromise — reading credentials,
writing webshells, and lateral movement.

## Remediation
1. Upgrade Smarty to 3.1.30+ where {php} tags are disabled by
   default and remove any manual re-enabling of PHP tag support
   (Smarty::$php_handling).
2. Never pass raw user input as Smarty template source — pass name
   values as template variables only
   (e.g. $smarty-&gt;assign('name', $user-&gt;nickname)).
3. Explicitly disable PHP tags and sandbox user-controlled template
   content using Smarty's security policy
   (Smarty_Security with $php_handling = Smarty::PHP_REMOVE).
4. Validate and reject profile fields containing Smarty delimiters
   ({ }) at the input layer.
