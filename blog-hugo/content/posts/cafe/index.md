---
title: "DOM-Based Cross-Site Scripting (XSS) via Unsanitized location.href Parameter on Starbucks Clone Platform."
date: 2026-11-15
slug: "cafe"
categories: ["Cross-Site Scripting"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "DOM-Based Cross-Site Scripting (XSS) via Unsanitized Parameter on Starbucks Clone Platform. Affected URL https://cafe.pwnedbox.site/ Description A DOM-based Cross-Site Scripting (XSS) vulnerability..."
summary: "DOM-Based Cross-Site Scripting (XSS) via Unsanitized Parameter on Starbucks Clone Platform. Affected URL https://cafe.pwnedbox.site/ Description A DOM-based Cross-Site Scripting (XSS) vulnerability..."
ShowToc: true
TocOpen: false
---
DOM-Based Cross-Site Scripting (XSS) via Unsanitized `location.href` Parameter on Starbucks Clone Platform.

## Affected URL

https://cafe.pwnedbox.site/

## Description

A DOM-based Cross-Site Scripting (XSS) vulnerability was identified in the client-side JavaScript parameter handling of the Starbucks clone platform. The application insecurely parses user input from `location.href` (specifically via query parameters like `slug`) and passes it directly to an unsafe client-side DOM sink without proper validation, sanitization, or HTML entity encoding.

When a user visits a specially crafted link containing an HTML or JavaScript payload within the URL parameter, the client-side script parses and dynamically injects the value into the DOM. This results in arbitrary JavaScript execution within the context of the victim's browser session.

## Steps to Reproduce

1. Navigate to the target application: `https://cafe.pwnedbox.site/`.
2. Construct a malicious URL embedding an HTML/JavaScript payload into the query parameter, such as: `https://cafe.pwnedbox.site/?slug=coffeekrishika%22%3C%3E%3Cimg%20src=x%20onerror=alert(1)%3E`.
3. Load the crafted URL in the browser.
4. Observe the client-side script processing `location.href` and executing the injected JavaScript payload (`alert(1)`).

## POC

![](poc1.png)

## Impact

1. Execution of arbitrary client-side JavaScript in the browser context of any user opening the crafted link.
2. Risk of session hijacking, session token theft via cookie/local storage extraction, or DOM manipulation.
3. Phishing or unintended actions performed on behalf of authenticated users.

## Remediation

1. Avoid writing raw input extracted from `location.href` or query parameters directly into unsafe HTML-interpreting sinks such as `innerHTML`, `outerHTML`, or jQuery dynamic HTML insertion methods.
2. Utilize safe DOM properties such as `textContent` or `innerText` when rendering URL parameter values dynamically on the page.
3. Ensure client-side sanitization libraries (e.g., DOMPurify) or proper contextual encoding are applied if HTML rendering is strictly required.
