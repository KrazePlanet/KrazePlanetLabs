---
title: "Race Condition Allowing Unlimited Like Count Manipulation on Urban Dictionary Clone Platform."
date: 2026-11-15
slug: "cablej"
categories: ["Race Condition"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Race Condition Allowing Unlimited Like Count Manipulation on Urban Dictionary Clone Platform. Affected URL https://cablej.pwnedbox.site/index.php Description A Race Condition vulnerability was..."
summary: "Race Condition Allowing Unlimited Like Count Manipulation on Urban Dictionary Clone Platform. Affected URL https://cablej.pwnedbox.site/index.php Description A Race Condition vulnerability was..."
ShowToc: true
TocOpen: false
---
Race Condition Allowing Unlimited Like Count Manipulation on Urban Dictionary Clone Platform.

## Affected URL

https://cablej.pwnedbox.site/index.php

## Description

A Race Condition vulnerability was identified in the entry voting/like mechanism on the Urban Dictionary clone platform. When multiple like requests for the same entry (such as "Hangry") are submitted concurrently under an authenticated session, the application processes concurrent increments before properly enforcing a per-user/per-entry vote limit or atomic state update.

As a result, an authenticated user can inflate the like count on a definition beyond a single vote (for example, increasing the like count on "Hangry" from 1846 to 1850), bypassing intended single-like constraints.

## Steps to Reproduce

1. Sign in to the application and navigate to `https://cablej.pwnedbox.site/index.php`.
2. Capture the request sent when liking an entry (such as "Hangry") in an intercepting proxy (such as Burp Suite).
3. Add multiple copies of the like request to a repeater group and send them concurrently using parallel group execution.
4. Refresh or view `https://cablej.pwnedbox.site/index.php` and observe that the entry's like count increased by multiple counts from concurrent requests.

## POC
![](poc1.png)
![](poc2.png)

## Impact

1. Unauthorized inflation or manipulation of engagement metrics and popularity rankings on platform entries.
2. Integrity bypass in voting and rating mechanisms under concurrent requests.
3. Potential state inconsistency in user vote tracking when handling simultaneous requests.

## Remediation

1. Enforce atomic database state updates and transactional locking (such as row-level locks, unique constraints per user/entry vote, or atomic conditional updates) when recording likes.
2. Check whether the user has already liked the entry and record the vote inside a single serialized transaction before incrementing the like counter.
3. Implement server-side idempotency and rate limiting on voting endpoints to prevent duplicate concurrent submissions.
