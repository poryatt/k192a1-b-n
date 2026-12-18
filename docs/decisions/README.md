# Architecture Decision Records

Index derived from the title, status, and first 15 lines of each ADR file. Open an ADR for its full context and consequences.

| # | Title | Status | One-line decision |
|---|---|---|---|
| [ADR-001](ADR-001-modular-monolith.md) | Modular Monolith and Module Boundaries | Proposed | Build as a modular monolith with the report's module boundaries; no microservices. |
| [ADR-002](ADR-002-stack-and-versions.md) | Stack and Verified Version Baseline | Proposed | Use the verified Laravel/PHP/MySQL/Blade stack baseline and re-verify versions before installation. |
| [ADR-003](ADR-003-database-design.md) | Database Design and 35-Table Refinements | Proposed | Refine the 35-table model with integer-rial money, effective-dated rules, tenant scope, encrypted PII, and append-only audit. |
| [ADR-004](ADR-004-rules-engine.md) | Effective-Dated Rules Engine and Immutable Calculation | Proposed | Calculate from effective-dated rule packs, never hard-coded rates, and keep calculations reproducible. |
| [ADR-005](ADR-005-frontend-blade-rtl.md) | Blade + Bootstrap RTL, No SPA or Build Tool | Proposed | Server-rendered Blade with Bootstrap 5.3 RTL and CSS tokens; no SPA. |
| [ADR-006](ADR-006-security-and-tenancy.md) | Security, Tenancy, Encryption, and Audit Baseline | Proposed | Require server-side RBAC, tenant isolation, encrypted PII with hashes, append-only audit, and no PII in logs. |
| [ADR-007](ADR-007-environment-and-tooling.md) | Environment and Tooling | Accepted in part (2026-12-13) | Target a Linux VM/VPS; the agent's Alpine environment is not the product environment and tooling details remain pending. |
| [ADR-008](ADR-008-validation-gates.md) | Validation Gates and Prototype Boundary | Accepted in part (2026-12-13) | Validation-asset work is approved; keep the non-production boundary and respect the gates. |
| [ADR-009](ADR-009-no-public-api.md) | No Public API in MVP | Proposed | No public API in the MVP; server-rendered Blade only. |
| [ADR-010](ADR-010-local-scaffold-and-deferred-parity.md) | Phase 0 Local Scaffold on Alpine and Deferred Target-Host Parity | Superseded in part by ADR-011 | Allow a local Alpine scaffold while MySQL 8.4 target-host parity remains open. |
| [ADR-011](ADR-011-alpine-host-mariadb-substitution.md) | Owner-Directed Alpine Host and MariaDB 11.8 Substitution | Accepted (2026-12-13); storage update 2026-12-14 | Build and run on the owner-directed Alpine host with MariaDB 11.8 locally; MySQL 8.4 parity remains open. |
| [ADR-012](ADR-012-prototype-organization-slice.md) | Non-Production Organization/Employee Prototype Slice | Accepted for prototype only | Authorize a non-production synthetic-data organization/employee prototype while gates stay blocked. |
| [ADR-013](ADR-013-typography-foundation.md) | Vazirmatn Typography Foundation | Accepted for the prototype; owner review pending | Make Vazirmatn typography a first-class token system across the prototype. |
| [ADR-014](ADR-014-layout-pass.md) | Layout, spacing, and responsive structure pass | Accepted (implemented) | Apply a shared layout, spacing, and responsive contract across screens. |
| [ADR-015](ADR-015-contracts-and-effective-dated-pay.md) | Contracts, allowance values, and effective-dated salary changes (F03) | Accepted (prototype implemented; owner review pending) | Implement effective-dated contracts, sourced allowance values, and approved salary changes. |
| [ADR-016](ADR-016-identity-and-organization-hardening.md) | Identity and organization hardening (P2-02b) | Implemented for prototype; MySQL 8.4 run not claimed | Harden identity and organization administration, read-only audit access, password reset, and tenant isolation. |
| [ADR-017](ADR-017-attendance-import-periods-and-preflight.md) | Attendance CSV import, Jalali periods, correction queue and preflight | Implemented for prototype (P2-04); extended by ADR-018; MySQL 8.4 not claimed | Implement attendance CSV import, Jalali pay periods, punch correction queue, and preflight. |
| [ADR-018](ADR-018-attendance-administration.md) | Attendance administration: close/reopen, batch void, accepted-day correction, overnight shifts and write throttling | Implemented for prototype (P2-04a); MySQL 8.4 not claimed | Add period close/reopen, batch void, accepted-day correction, overnight shifts, pagination, and throttling. |
| [ADR-019](ADR-019-onboarding-employee-file-and-private-documents.md) | Company onboarding, employee-file completion and private documents | Implemented for prototype (W1-PEOPLE-01); owner review pending; MySQL 8.4 not claimed | Add in-app company onboarding, employee-file completion, dependents, bank fields, and private documents. |
| [ADR-020](ADR-020-floaty-ui-overhaul.md) | Floaty UI/UX overhaul (glass shell, ambient motion) | Accepted (implemented) | Adopt a glassy floaty shell and ambient motion, overriding earlier flat/minimal-motion rules. |
| [ADR-021](ADR-021-snappy-view-transitions.md) | Snappy page switching: View Transitions + fast cascade | Accepted (implemented) | Use View Transitions and faster staggered cascades for page switching. |
| [ADR-022](ADR-022-rich-motion-layer.md) | Rich motion layer: scroll reveals + pointer physics | Accepted (implemented) | Add scroll-driven reveals, ambient background life, and pointer feedback. |
| [ADR-023](ADR-023-smoothness-pass.md) | Smoothness pass: cheap layers, more composited motion | Accepted (implemented) | Optimize motion to composited transforms and opacity, removing costly blur and paint effects. |
| [ADR-024](ADR-024-collapsible-sidebar.md) | Collapsible icon-rail sidebar | Accepted (implemented) | Collapse the desktop sidebar to an 88px icon rail via a toggle and a shared width token. |
| [ADR-025](ADR-025-dashboard-layout-fill.md) | Dashboard layout fill: balanced columns, icon metrics, tiles | Accepted (implemented) | Rebalance the dashboard into filled columns with icon metrics and actionable tiles. |
| [ADR-026](ADR-026-dark-mode-notifications-header.md) | Dark mode, notification bell, enriched header cluster | Accepted (implemented) | Add persistent dark mode, a notification bell, and an enriched topbar. |
| [ADR-027](ADR-027-silk-hover-bubbles-line-glow.md) | Silk hover physics, aquarium bubbles, travelling line glow | Accepted (implemented) | Smooth pointer-following hover physics, bubble ambience, and a travelling line glow. |
| [ADR-028](ADR-028-liveliness-pass.md) | Liveliness pass: motion tokens, shared nav indicator, ambient depth | Accepted (implemented, prototype) | Add shared motion tokens, an active-nav view-transition indicator, and ambient depth; presentation-only. |
| [ADR-029](ADR-029-cleanup-structure.md) | Cleanup structure and working rules | Accepted; implemented in cleanup Parts 3–7 | Standardize the layered Laravel layout, thin controllers, Blade/CSS rules, ctx docs, and feature slices. |
