# Known Issues, Gaps, and Risks

**Last updated:** 2026-12-13  
**Rule:** An issue is not closed because it is documented; it is closed with evidence.

> **Current container note (2026-12-13):** PHP 8.4.28, Composer 2.11.4, Apache 2.4.72 + mod_php, Laravel 13.46.0, and **MariaDB 11.8.10** are present and running; 30 skills are manifest-verified 30/30. **MySQL 8.4**, PHP-FPM, TLS, Chromium, Playwright, Node, Python, and jq remain absent. The owner directed use of this container; MariaDB is a documented substitution, **not** MySQL 8.4 evidence. `/` is tmpfs and loses data on container recreation. See `CURRENT_STATE.md` §8, `PHASE0_COMPLETION.md`, and ADR-011.

---

## 1. Source and documentation gaps

| # | Issue | Impact | Next action |
|---|---|---|---|
| S1 | `research/` absent | Report traceability cannot be re-run | Request originals; do not invent |
| S2 | `data/pains.csv`, `pain_sources.csv`, `sources.csv`, `features.csv`, `pain_features.csv` absent | Automated checks/report regeneration impossible | Request originals |
| S3 | `report/FINAL_REPORT_FA.md` absent (only root copy) | Report's stated layout differs | Accept root copy as authoritative; note gap |
| S4 | `CHANGELOG.md` absent before initialization | History starts now | Maintain changelog |
| S5 | Report's version column is stale | Installation could fail if copied literally | Use verified versions (ADR-002) |
| S6 | Report contains internal inconsistencies (e.g. Operations module vs F17 mapping, 35 tables vs holidays) | Design ambiguity | Resolved in ADR-001/003; owner review |

## 2. Validation and legal gaps

| # | Issue | Impact | Next action |
|---|---|---|---|
| L1 | All gates G1–G6 open | Cannot claim validated product | Run validation plan |
| L2 | 1405 values unverified | Cannot calculate production payroll | Official sources + G4 |
| L3 | Housing allowance 30,000,000 vs 9,000,000 ambiguous | Wrong gross/net | Explicit basis screen + accountant decision |
| L4 | Insurance total 30% vs 33% ambiguous | Wrong insurance list | Store components; explicit `list_total_basis` |
| L5 | Worker bonus 22M → 52M from Mehr 1405 pending notification | Cannot apply silently | `pending_notification`; simulation only |
| L6 | No valid 1406 figures | Must fail closed for 1406 | New pack; never infer |
| L7 | Exact payroll formula package not authored | Calculation cannot be production-ready | Co-write with two accountants |
| L8 | National ID / insurance number validation rules unknown | Invalid data may pass/fail incorrectly | Obtain authoritative algorithm/test vectors |
| L9 | Workweek/holidays unspecified | Wrong working days/overtime | Company calendar + accountant review |
| L10 | Insurance/tax portal file formats untested | Exports may be rejected | Obtain real accepted samples; version exporters |
| L11 | Bank payment file format unspecified | Payment extract ambiguous | Choose generic reviewed extract or defer |
| L12 | Data retention/deletion law unresolved | Cannot define deletion policy | Legal review; retain by default |
| L13 | Negative net policy unspecified | UX/blocking ambiguity | Accountant decision; warning + acknowledgment initially |
| L14 | Segregation of duties unspecified | Approval control unclear | Define role policy before build |
| L15 | Rounding policy choice | 1-rial differences | Explicit policy + remainder storage + golden cases |
| L16 | Interview/consent instruments are untested drafts | Leading questions or poor flow could bias G1 | Run 1–2 mock interviews; revise before data collection |
| L17 | Consent form and LOI template have not been legally reviewed | Weak consent/data terms; unenforceable LOI | Legal review before use |
| L18 | No interviews, paid commitments, or accountant reviews exist | The new assets are tools, not gate evidence | Execute the plan; record dated artifacts |
| L19 | Some 1405 source URLs are missing (S059/S060/S066) and several sources are secondary | Rule values cannot be verified from the root report alone | Obtain official sources; update the register |

## 3. Environment and tooling gaps

| # | Issue | Impact | Next action |
|---|---|---|---|
| E1 | ~~No Git repository~~ | — | **Resolved:** repository on `main`; baseline `81cc41c`, scaffold `6e9980a`, clean tree |
| E2 | MySQL 8.4 absent; PHP-FPM/TLS absent | Cannot claim MySQL parity | Provide a MySQL 8.4 host or keep MariaDB runs labelled non-parity; add PHP-FPM/TLS when exposed |
| E3 | Alpine `mysql` is MariaDB 11.8, not MySQL 8.4 | False parity risk | Do not claim MySQL results; MariaDB is the documented local runtime (ADR-011) |
| E4 | Python is installed, but Chromium/Playwright are absent in the current container and optional skill engines are not fully verified | Browser-based `impeccable`/design-taste checks cannot run here | Verify each engine after installing the browser runtime; see handoff §3.8 |
| E5 | Playwright is not installed in the current container; prior session had 1.57.0 | No browser automation/E2E is runnable here; bundled glibc browsers are not the Alpine runtime | Install per handoff §3.8; use `executablePath: '/usr/bin/chromium'`; write app E2E after scaffold |
| E6 | PHP 8.4 active support ends 2026-12-31 | Security-only runtime soon | Review PHP 8.5/XAMPP before production |
| E7 | No CI provider chosen | Verification inconsistent | Choose CI with MySQL 8.4 or local script |
| E8 | 2.3 GB RAM / ~143 MB free on a 1.2 GB tmpfs after MariaDB | Limits heavy builds and further packages; Chromium adds ~1 GB | Use a durable external host for browser/production work; avoid large installs |
| E9 | Alpine `composer` package depends on PHP 8.5 | Wrong runtime for PHP 8.4 checks | Install Composer PHAR under PHP 8.4 |
| E10 | No verified target-OS runbook | The Debian/Ubuntu and Fedora procedures are reference-only; a fresh model must choose and verify | Execute on a durable VPS; record exact distro/commands |
| E11 | Phase 0 completion record incomplete | MySQL 8.4/PHP-FPM/TLS/browser/N4a fields are not done | Finish on a parity host; owner acceptance of gaps if deferred |
| E12 | No fresh-machine handoff rehearsal | Docs may still require prior chat/machine knowledge | Run N4a on a clean VM/container; fix gaps |
| E13 | Tests use in-memory SQLite; runtime uses MariaDB | MySQL 8.4 charset/timezone/strict-mode issues are unknown | Run migrations and tests on MySQL 8.4; do not cite SQLite/MariaDB as parity |
| E14 | Application license unspecified | Composer warns; distribution terms unclear | Owner decides; add `license` to `composer.json` |
| E15 | No browser/keyboard/contrast/zoom pass | RTL shell visually unverified beyond HTML/CSS and HTTP smoke | Run Playwright/manual pass when Chromium or a staging URL exists |
| E16 | Apache uses mod_php, not PHP-FPM; no TLS | PHP-FPM/TLS behaviour is unverified | Add PHP-FPM + TLS and record it |
| E17 | Root filesystem is tmpfs; no persistent volume | Container recreation loses packages, database data, and `.env` | Attach persistent storage; export/back up the database off-host |
| E18 | Root password was shared in chat | Credential exposure | Rotate it; never store it in Git or docs |

## 4. Product and architecture risks

| # | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| R1 | Calculation error causes financial/legal damage | Medium | High | Human approval, preflight, golden cases, parallel runs, accountant sign-off |
| R2 | Scope creep into generic HRM/ATS | High | Medium | Explicit V2 list; change control; ADR-008 |
| R3 | Single-developer support capacity | Certain | High | Scope limits, runbooks, pilot cap, G5 |
| R4 | Security breach/PII leak | Medium | High | Encryption, RBAC, tenancy tests, pen test |
| R5 | Rule-pack tampering | Low/Medium | High | Checksums, permissions, audit, immutability |
| R6 | Performance at 250 employees | Low | Medium | Indexes, batching, measure before optimize |
| R7 | Accessibility/RTL regressions | Medium | Medium | Protocol, manual tests, real users |
| R8 | Jalali/leap-year/rounding edge cases | Medium | High | Property/unit tests, golden cases |
| R9 | Portal/format drift | Medium | High | Versioned exports, no auto-submit |
| R10 | Dependency compromise | Low/Medium | High | Lock file, audit, review |
| R11 | Backup restore failure | Medium | High | Restore drills, alerts |
| R12 | False “tested” claims from wrong environment | High | High | Environment labels; ADR-007 |

## 5. Documentation/process issues

| # | Issue | Impact | Next action |
|---|---|---|---|
| D1 | Docs now include a local scaffold, not only plans | Readers may overestimate readiness | `PHASE0_COMPLETION.md` marks parity gaps; payroll remains absent |
| D2 | Persian UI copy not yet reviewed by native speakers/accountants | UX/legal wording risk | Review in Phase 1/2 |
| D3 | No DESIGN.md yet | Visual consistency risk | Create with `web-design-system` when UI starts |
| D4 | No formal changelog process before now | History gap | Maintain `CHANGELOG.md` |
| D5 | Skills may change upstream | Instruction drift | Pin/review before updates |
| D6 | `laravel-expert` mentions Laravel 10/11+ | Outdated guidance risk | Verify against Laravel 13 docs |

## 6. Open decisions (owner/accountant)

1. Exact payroll formula specification.
2. Housing basis default (no hidden default).
3. Insurance total basis 30 vs 33.
4. Mehr 1405 bonus application date.
5. National ID/insurance number validation.
6. Workweek/holidays/Friday/overtime.
7. Bank payment file format.
8. Reconciliation export vs formal journal (F21 V2).
9. Negative net: warning vs blocking.
10. Segregation of duties.
11. Data retention/deletion.
12. Support access/consent.
13. PHP 8.4 vs 8.5.
14. Dev environment choice.
15. CI provider/MySQL 8.4.
16. Pricing/pilot terms.

## 7. Issue status legend

| Status | Meaning |
|---|---|
| Open | No resolution/evidence |
| Mitigated | Control exists but not verified |
| Resolved | Verified with evidence |
| Accepted | Risk accepted by owner with rationale |

All issues above are **Open** unless explicitly stated. Browser tooling (E4/E5) is resolved for the smoke test only; app-level E2E remains open. No risk is accepted until the owner records it.
