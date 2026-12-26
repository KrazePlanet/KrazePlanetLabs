---
title: "PulseFeedback - Customer Onboarding & Survey Receipt SSTI (FreeMarker)"
date: 2026-11-15
slug: "freemarker"
categories: ["Server-Side Template Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "PulseFeedback - Customer Onboarding & Survey Receipt SSTI (FreeMarker) Description Affected URL: https://freemarker.pwnedbox.site/ The PulseFeedback customer onboarding survey passes user-supplied..."
summary: "PulseFeedback - Customer Onboarding & Survey Receipt SSTI (FreeMarker) Description Affected URL: https://freemarker.pwnedbox.site/ The PulseFeedback customer onboarding survey passes user-supplied..."
ShowToc: true
TocOpen: false
---
PulseFeedback - Customer Onboarding & Survey Receipt SSTI (FreeMarker)

## Description
**Affected URL:** https://freemarker.pwnedbox.site/
The PulseFeedback customer onboarding survey passes user-supplied
form field values (Name, Company, feedback text) directly into a
FreeMarker template when rendering the confirmation receipt. The
server interpolates these values as FreeMarker expressions rather
than treating them as plain string data.

FreeMarker uses the ${...} syntax for expression evaluation. By
injecting ${7*7} into the Name, Company, and feedback fields,
the value 49 is returned in the rendered receipt, confirming full
SSTI. All three user-supplied text fields are vulnerable.

## Steps to Reproduce
1. Navigate to https://freemarker.pwnedbox.site/ — PulseFeedback
   Onboarding Check-in survey.
2. Fill in the form with the following values:
   - Your Name:    Jordan Hayes${7*7}
   - Work Email:   jhayes@northbridgefreight.com
   - Company:      Northbridge Freight${7*7}
   - Plan:         Team Workspace
   - NPS Rating:   10
   - Feedback:     CSV import and role permissions worked
                   out of the box for our team.${7*7}
3. Click "Submit Feedback".
4. The confirmation receipt renders the following:

   - Company:      Northbridge Freight49
   - Feedback:     CSV import and role permissions worked
                   out of the box for our team.49
5. ${7*7} evaluated to 49 in all three fields — FreeMarker
   executed the expression server-side.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
An attacker can inject arbitrary FreeMarker expressions into the
survey Name, Company, and feedback text fields. The expressions are
evaluated server-side during receipt rendering. FreeMarker's
Execute class allows escalation to full RCE via:
${"freemarker.template.utility.Execute"?new()("id")}
enabling complete server compromise — arbitrary command execution,
file read, and lateral movement.

## Remediation
1. Never interpolate raw user input into FreeMarker template source
   — pass values as data model variables only
   (e.g. template.process(dataModel, out) where dataModel contains
   pre-assigned safe strings, never template expressions).
2. Escape user-supplied values before passing them to the template
   engine — strip or encode ${ and #{ delimiters at input.
3. Run FreeMarker with a restricted TemplateClassResolver
   (e.g. TemplateClassResolver.SAFER_RESOLVER or ALLOWS_NOTHING)
   to block access to Execute and other dangerous classes even if
   injection occurs.
