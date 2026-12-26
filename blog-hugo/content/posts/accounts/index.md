---
title: "Uber may RCE by Flask Jinja2 Template Injection"
date: 2026-11-15
slug: "accounts"
categories: ["Server-Side Template Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Uber may RCE by Flask Jinja2 Template Injection Description Affected URL: https://accounts.pwnedbox.site/index.php The Uber account portal (Flask/Jinja2) passes the user-supplied Display Name..."
summary: "Uber may RCE by Flask Jinja2 Template Injection Description Affected URL: https://accounts.pwnedbox.site/index.php The Uber account portal (Flask/Jinja2) passes the user-supplied Display Name..."
ShowToc: true
TocOpen: false
---
Uber may RCE by Flask Jinja2 Template Injection

## Description
**Affected URL:** https://accounts.pwnedbox.site/index.php

The Uber account portal (Flask/Jinja2) passes the user-supplied
Display Name directly into a Jinja2 email template without
sanitization. When a user registers or updates their profile name,
an account notification email is generated server-side by rendering
the Display Name inside a Jinja2 template.

Because the name value is concatenated into the template source rather
than passed as a safe context variable, any Jinja2 expression placed
in the name field is evaluated by the template engine. The result is
reflected in the rendered email and in the profile display, confirming
full SSTI.

The page itself discloses the stack: "powered by Flask / Jinja2",
and the math proof `{{7*77777}}` → `544439` confirms the injection.

## Steps to Reproduce
1. Navigate to https://accounts.pwnedbox.site/ and click "Sign up".
2. Enter the following in the registration form:
   - Full Name: asdf{{7*77777}}
   - Email: asdf@gmail.com
   - Password: any
3. Click "Create account".
4. After registration, navigate to Account Settings
   (rider.uber.com/profile/settings).
5. Observe:
   - Profile card displays: asdf544439
     ({{7*77777}} evaluated to 544439)
   - Display Name input still shows raw: asdf{{7*77777}}
   - Account Update Email rendered server-side shows:
     - Name: asdf544439
     - Body: "Hi asdf544439,"
6. The template expression was evaluated server-side by Jinja2
   during email rendering, confirming SSTI in the name field.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
An attacker can inject arbitrary Jinja2 template expressions into
the Display Name field. The expression is evaluated server-side
during email rendering. This can be escalated to Remote Code Execution
(RCE) using Jinja2 sandbox escape payloads, allowing full server
compromise including reading files, executing system commands, and
pivoting to internal infrastructure.

## Remediation
1. Never interpolate raw user input into template source strings —
   pass name values as safe context variables only
   (e.g. render_template("email.html", name=user.name)).
2. Sanitize and reject input containing Jinja2 expression delimiters
   ({{ }}, {% %}, {# #}) at the input validation layer.
3. Run the template engine in a restricted sandbox environment and
   apply output auto-escaping.
