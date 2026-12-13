# ADR-002: Stack and Verified Version Baseline

- **Status:** Proposed
- **Date:** 2026-12-13
- **Deciders:** Project owner (pending), engineering
- **Related:** `docs/TECH_STACK.md`, ADR-007

## Context

`FINAL_REPORT_FA.md` proposes PHP 8.4.x, Laravel 13.x, MySQL 8.4 LTS, Apache 2.4, Blade + Bootstrap RTL 5.3.x, Vazirmatn, Alpine.js 3, Chart.js 4, Verta, PhpSpreadsheet, spatie/laravel-permission, database queue, browser print CSS, PHPUnit, and Git.

Some package versions in the report are stale. The stack must be verified for current compatibility, maintenance status, and security before installation.

## Decision

Retain the report's architecture and stack, with these verified baselines (2026-12-13):

| Layer | Baseline |
|---|---|
| PHP | 8.4.x (8.4.28 current; security to 2028-12-31) |
| Laravel | 13.x (13.46.0; PHP ^8.3; security to 2028-03-17) |
| MySQL | 8.4 LTS (8.4.13; support to 2029-04-30) |
| Apache | 2.4.x |
| UI | Blade + Bootstrap RTL 5.3.9 |
| Font | Vazirmatn 33.0.3 |
| JS | Alpine.js 3.17.6 |
| Charts | Chart.js 4.6.3 |
| Jalali | Verta 9.3 |
| Excel | PhpSpreadsheet 5.12.0 |
| RBAC | spatie/laravel-permission 8.6.1 |
| Queue | Database queue |
| PDF | Browser print CSS |
| Tests | PHPUnit 12.5.x |
| Formatting | Laravel Pint |

Corrections vs the report:

- spatie 6.x → 8.6.1 (6.x does not target Laravel 13)
- PhpSpreadsheet 2.x → 5.12.0
- Verta 1.x → 9.3
- PHPUnit 11.x → 12.5.x (Laravel 13 skeleton)

These are package-baseline corrections, not architecture changes.

## Rationale

- The builder's PHP/MySQL/XAMPP experience reduces delivery risk.
- Blade + Bootstrap RTL is sufficient for form-heavy payroll; an SPA adds build/skill overhead without solving a measured problem.
- MySQL 8.4 provides transactions, JSON, `CHECK`, window functions, and hosting compatibility.
- Database queue is adequate for MVP exports/notifications; Redis is unnecessary.
- Browser print CSS avoids a server-side PDF dependency.

## Alternatives considered

| Alternative | Why not |
|---|---|
| Laravel 12 LTS | Report selects 13; 13 is current with a longer security window |
| PostgreSQL | Report and builder baseline are MySQL; no measured need |
| React/Vue SPA | Build complexity, separate auth/API surface; no measured UX need |
| Redis queue | Extra service for MVP scale; database queue suffices |
| Dompdf/Snappy | Extra dependency; browser print gives user-controlled A4 output |
| PHP 8.5 now | XAMPP compatibility risk per report; revisit before production |

## Consequences

**Positive:** current, supported packages; Laravel 13 compatibility verified; fewer moving parts; offline/on-prem friendly.

**Negative:** PHP 8.4 active support ends 2026-12-31 (security-only afterward); package APIs differ from the report's assumed majors; no bundler means manual asset versioning.

**Mitigation:** PHP upgrade review before production; pin `composer.lock`; verify PhpSpreadsheet/Verta APIs with small tests; cache-bust local assets.

## Revisit triggers

- PHP 8.4 becomes unsupported or XAMPP ships 8.5+.
- A package drops Laravel 13 support.
- Measured performance requires a bundler.
- MySQL 8.4 is unavailable on the chosen host.
- Security advisory affects a baseline package.

## References

- Packagist metadata for `laravel/framework`, `spatie/laravel-permission`, `phpoffice/phpspreadsheet`, `hekmatinasser/verta`, `phpunit/phpunit` (retrieved 2026-12-13).
- `laravel.com/docs/13.x/releases` and `laravel/laravel` 13.x `composer.json`.
- endoflife.date PHP/MySQL APIs.
