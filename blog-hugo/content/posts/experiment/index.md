---
title: "Insecure Direct Object Reference in the experiment lab"
date: 2026-11-15
slug: "experiment"
categories: ["Insecure Direct Object Reference"]
author: "Bhagirath Saxena"
cover:
  image: "cover.png"
  relative: true
description: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Private Machine Learning Models via Parameter on Forgeline Platform. Affected URL..."
summary: "Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Private Machine Learning Models via Parameter on Forgeline Platform. Affected URL..."
ShowToc: true
TocOpen: false
---
Insecure Direct Object Reference (IDOR) Allowing Unauthorized Access to Private Machine Learning Models via `id` Parameter on Forgeline Platform.

## Affected URL

https://experiment.pwnedbox.site/index.php?view=model&id=1000403

## Description

An Insecure Direct Object Reference (IDOR) vulnerability was identified in the Model Registry viewing endpoint (`GET /index.php?view=model&id=`) of the Forgeline platform. The backend fetches machine learning model records using a sequential numeric `id` parameter without enforcing server-side project membership or ownership authorization checks.

While authenticated as user `ert` inside the `ert-sandbox` project (whose own starter model is `hello-forgeline` at `id=1000405`), changing the `id` query parameter to `1000403` (`GET /index.php?view=model&id=1000403`) exposes full details of an unauthorized private model (`pcb-defect-detector` — "PCB defect detection (internal pilot)"), including its Model ID (`gid://forgeline/Ml::Model/1000403`), Package ID (`gid://forgeline/Packages::Package/25943880`), Run name/ID (`calm-heron-77` / `cc9f0a21-1234-4bb0-8aa1-0f0b22ee9900`), training hyperparameters (`backbone`, `img_size`, `epochs`, `optimizer`, `lr`), internal cloud storage dataset path (`gs://vision-ml/pcb_defects/`), and evaluation metrics (`map50`: `0.812`).

## Steps to Reproduce

1. Sign in to Forgeline (`https://experiment.pwnedbox.site/`) as a regular user (`ert`) and navigate to **Model registry** inside your project (`ert-sandbox`) to view your own model (`hello-forgeline` at `GET /index.php?view=model&id=1000405`).
2. Modify the `id` query parameter in the URL to another sequential model identifier belonging to another user or private project, such as `id=1000403` (`https://experiment.pwnedbox.site/index.php?view=model&id=1000403`).
3. Load the modified URL and observe that the private model's version metadata, hyperparameters, internal dataset storage path (`gs://vision-ml/pcb_defects/`), and metrics are disclosed.

## POC

![](poc1.png)
![](poc2.png)

## Impact

1. Unauthorized disclosure of proprietary machine learning models, internal pilot projects, hyperparameters, training architectures, and evaluation metrics belonging to other users or organizations.
2. Exposure of internal storage bucket paths and infrastructure references (such as `gs://vision-ml/pcb_defects/`), package IDs, and run identifiers.
3. Ability for an attacker to enumerate sequential numeric `id` values across the registry to exfiltrate confidential ML metadata platform-wide.

## Remediation

1. Enforce strict server-side object-level authorization checks on `GET /index.php?view=model&id=` to verify that the authenticated user has read permissions for the project/namespace owning the requested model ID before returning any data.
2. Avoid relying solely on predictable, sequential numeric IDs for direct object lookups; use non-guessable identifiers alongside mandatory backend access control validation.
3. Return a generic `403 Forbidden` or `404 Not Found` response when an unauthorized model ID is requested, and log unauthorized enumeration attempts.
