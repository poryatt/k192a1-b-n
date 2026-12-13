# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Iranian SME payroll accountants and HR/admin staff (initial ICP: 10–80 employees, technical ceiling 250) working under month-end pressure. The owner/manager reviews and approves. Employees will later view only their own payslips (V2).

## Product Purpose

«کابین حقوق و بیمه ۱۴۰۵» makes payroll and insurance calculable, explainable and provable: effective-dated rules, pre-submission checks, traceable corrections, Persian/Jalali outputs and human approval. Success means an accountant can trust and defend a result, not merely produce a file.

## Positioning

A proof-and-control layer, not an all-in-one HRM or an accountant replacement. The product refuses hidden legal defaults, shows the basis of every number, and preserves an auditable trail.

## Operating Context

Month-end payroll week; desktop-first in an office, with tablet and mobile review. Users compare payroll lines, insurance lists, tax reports and prior periods. They need dense information, clear warnings and deliberate approval. Current prototype scope is organization and employee foundation only; no payroll calculation exists.

## Capabilities and Constraints

- Implemented prototype: session auth, RBAC, tenant-scoped company/branch/department/position/employee records, encrypted national IDs, append-only audit, synthetic demo data.
- Constraints: no real PII; all money is integer Rial; no invented legal rates; no payroll calculation until an approved rule pack; MariaDB is a local substitution, not MySQL 8.4 parity.
- Stack: Laravel 13, Blade, Bootstrap RTL, Vazirmatn, Alpine.js, local assets. No React/Vue, SPA build, Docker or microservices.
- Validation gates G1–G6 remain open. Production implementation is blocked.

## Brand Commitments

Name: «کابین حقوق و بیمه ۱۴۰۵». Working promise: «حقوق را محاسبه نکن؛ قابل اثبات کن.» Persian-first, genuinely RTL, plain language, no hype, no promise of zero errors.

## Evidence on Hand

Synthetic demo company with six employees and three demo users. No real customer data, testimonials, pricing or legal approval evidence.

## Product Principles

1. Explain before asking for trust.
2. Separate a blocking error from a warning that can be acknowledged.
3. Preserve history; corrections leave a trail.
4. One primary action per screen; financial actions are deliberate.
5. Persian-first and legible to people with limited software confidence.

## Accessibility & Inclusion

Target WCAG 2.2 AA. Keyboard support, visible focus, labelled fields, non-color status cues, readable Persian typography, responsive layouts and reduced-motion support.
