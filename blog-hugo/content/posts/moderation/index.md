---
title: "Time-Based Blind SQL Injection - acctid Parameter (IntenseDebate / Automattic)"
date: 2026-11-15
slug: "moderation"
categories: ["SQL Injection"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Time-Based Blind SQL Injection - Parameter (IntenseDebate / Automattic) Description Affected URL: The GET parameter in IntenseDebate's comment settings endpoint ( and ) is vulnerable to Time-Based..."
summary: "Time-Based Blind SQL Injection - Parameter (IntenseDebate / Automattic) Description Affected URL: The GET parameter in IntenseDebate's comment settings endpoint ( and ) is vulnerable to Time-Based..."
ShowToc: true
TocOpen: false
---
Time-Based Blind SQL Injection - `acctid` Parameter (IntenseDebate / Automattic)

## Description
**Affected URL:** `https://moderation.pwnedbox.site/index.php?opt=1&acctid=`
The `acctid` GET parameter in IntenseDebate's comment settings endpoint (`/index.php` and `/changeReplaceOpt.php`) is vulnerable to Time-Based Blind SQL Injection. The integer parameter is passed directly into a SQL query without sanitization or parameterization. By injecting a MySQL conditional time-delay payload, an attacker can confirm injection, enumerate the database schema, and extract sensitive data — including account credentials, session tokens, and user PII — entirely through timing differences with no visible output in the response.

## Steps to Reproduce
1. Log in to IntenseDebate at `https://moderation.pwnedbox.site/` as any authenticated user (observed: `fuzzme`, Account ID: `419523`).
2. Navigate to **Settings → Comment Options** — observe the `acctid` parameter in the URL:

/index.php?opt=1&acctid=419523

3. Intercept the request in Burp Suite and send to Repeater.
4. Inject a time-based payload into the `acctid` parameter:

/index.php?opt=1&acctid=if(now()=sysdate(),sleep(10),0)

5. Send the request — observe a **~10 second delay** (10,603ms) before the response arrives, confirming SQL injection.
6. *(Burp Intruder — payload comparison):*
   - Inject multiple time-based payloads across requests
   - Request 6 payload `if(now()=sysdate(),sleep(10),0)` → **10,276ms**
   - All other payloads → ~280ms
   - Confirms only MySQL conditional sleep payloads trigger the delay

## POC (Proof of Concept)
![](poc1.png)
![](poc2.png)

## Impact
- Time-based blind SQLi allows full database extraction — credentials, session tokens, and PII for all users enumerable character by character.
- Session token (`idcomments_token`) visible in requests — SQLi can extract tokens of other accounts enabling account takeover across all hosted blogs.

## Remediation
- Use parameterized queries — never interpolate `acctid` directly into SQL; bind it as a typed integer parameter.
- Reject non-integer values for `acctid` at the input layer before the query executes.
