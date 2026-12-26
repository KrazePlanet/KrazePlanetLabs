---
title: "PageCraft - Modular CMS Landing Page & Hero Studio SSTI (Ruby ERB)"
date: 2026-11-15
slug: "erb"
categories: ["Server-Side Template Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "PageCraft - Modular CMS Landing Page & Hero Studio SSTI (Ruby ERB) !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile --..."
summary: "PageCraft - Modular CMS Landing Page & Hero Studio SSTI (Ruby ERB) !-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile --..."
ShowToc: true
TocOpen: false
---
PageCraft - Modular CMS Landing Page & Hero Studio SSTI (Ruby ERB)
&lt;!-- Write a short, clear title describing the vulnerability and where it was found. Example: Stored XSS in User Profile --&gt;

## Description
**Affected URL:** https://erb.pwnedbox.site/
The PageCraft CMS site editor allows authenticated users to edit
landing page content fields (Announcement Bar, Hero Headline,
Subheadline, Primary Button Label, Hero Actions & Markup). These
field values are passed directly into a Ruby ERB template when
publishing to the live site, without sanitization or escaping.

ERB (Embedded Ruby) uses &lt;%= %&gt; for expression output and &lt;% %&gt;
for code execution. By injecting &lt;%= 7*7 %&gt; into multiple content
fields and clicking Publish, the value 49 is rendered on the live
site in all affected fields, confirming full SSTI across the
Subheadline, Hero Actions, and Announcement Bar fields.

## Steps to Reproduce
1. Log in to PageCraft at https://erb.pwnedbox.site/ as an
   authenticated user (Diane / Northbridge Logistics account).
2. Navigate to Site Editor → Home Page → Hero & Banner.
3. Inject the following ERB payload into the content fields:
   - Subheadline:
     Built for HVAC, plumbing, and electrical contractors
     running 5 to 100 trucks.&lt;%= 7*7 %&gt;
   - Primary Button Label:
     Start 14-day free trial&lt;%= 7*7 %&gt;
   - Hero Actions & Markup (textarea):
     [existing HTML markup]&lt;/div&gt;&lt;%= 7*7 %&gt;
4. Click "Publish".
5. The live site preview renders:
   - Hero Headline area:    "...one place.49"
   - Subheadline:           "...running 5 to 100 trucks.49"
   - Hero meta line:        "49" (standalone)
   - Announcement Bar:      "...annual team plans.49"
6. &lt;%= 7*7 %&gt; evaluated to 49 in all fields — Ruby ERB executed
   the expression server-side during template rendering.

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
An attacker with CMS editor access can inject arbitrary Ruby ERB
expressions into any content field. These are evaluated server-side
during page publish/rendering. This can be escalated to full RCE
using backtick command execution (&lt;%= `id` %&gt;) or file read
(&lt;%= File.read('/etc/passwd') %&gt;), enabling complete server
compromise. Since the output is published to the live public-facing
site, injected content is also visible to all site visitors.

## Remediation
1. Never pass raw user input as ERB template source — treat all
   CMS field values as plain string data and render them with
   proper escaping (ERB::Util.html_escape or CGI.escapeHTML).
2. Use a logic-less template engine (e.g. Mustache) for user-
   controlled CMS content that does not support code execution.
3. Strip or reject ERB delimiters (&lt;% and %&gt;) at input validation
   before storing CMS field values.
4. Apply principle of least privilege — CMS editor accounts should
   not have the ability to publish raw template code to production.
