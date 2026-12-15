# Known Issues, Gaps, and Risks

**Last updated:** 2026-12-15

**Rule:** An issue is not closed because it is documented; it is closed with evidence.

> **Current VM note (2026-12-15):** PHP 8.4.28, Composer 2.11.4, Apache 2.4.72 + mod_php, Laravel 13.46.0, **MariaDB 11.8.10**, Node 26.15.0, Chromium 159.0.8154.58, Python 3.14, and jq are present; 30 skills are manifest-verified 30/30. **MySQL 8.4**, PHP-FPM, and TLS remain absent. The owner directed use of this VM; MariaDB is a documented substitution, **not** MySQL 8.4 evidence. `/` is now the persistent `/dev/sda1` (6.8 GiB ext4); a full reboot rehearsal and off-host backups remain outstanding. **P2-02b's MySQL 8.4 acceptance run is blocked** — see [`../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md`](../validation/P2-02B_DATABASE_EVIDENCE_2026-12-14.md). The attendance slice is documented in ADR-017 and [`../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md`](../validation/P2-04_ATTENDANCE_EVIDENCE_2026-12-14.md). A committed zero-dependency Chromium CDP smoke gate exists at `scripts/qa/smoke.mjs` (see `docs/testing/BROWSER_SMOKE.md`). See [`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`](../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md), `CURRENT_STATE.md` §7, `PHASE0_COMPLETION.md`, ADR-011, ADR-016, and ADR-017.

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

## 1a. Prototype functional gaps (updated 2026-12-15)

| # | Issue | Impact | Next action |
|---|---|---|---|
| P1 | ~~No contracts/allowances/salary changes (F03)~~ | **Resolved for the prototype 2026-12-14** — contract CRUD/show, overlap blocking, allowance types/values with source, owner-approved effective-dated salary changes, audit, tests, browser checks | Review ADR-015 defaults; add payroll-side immutability evidence later |
| P1a | Payslips/payroll runs do not exist | “Historical payslips do not change” cannot be tested end-to-end | Build F11+ with frozen snapshots; add regression test |
| P1b | Overlap protection is service-level only | Employee/contract row locks serialize application writes, but there is no database exclusion constraint and no MySQL 8.4 concurrency test | Add production-safe DB constraint or concurrency test on MySQL 8.4 |
| P1c | Backdated salary corrections are rejected | Real corrections need a dedicated workflow; owners cannot fix a mis-dated raise without direct DB work | Design an append-only correction/supersede flow with audit |
| P1d | Allowance `formula` type rejected; no legal allowance catalogue | Only fixed/percent and synthetic company-defined types exist | Approve calculation semantics and a sourced catalogue only after G4 |
| P2 | ~~Bank details/Sheba, dependents, documents (F02 remainder)~~ | **Resolved for the prototype 2026-12-15 (W1-PEOPLE-01)** — encrypted bank account/Sheba with domain-separated blind indexes and last4 (blank update preserves stored value), dependents with optional encrypted national ID, private `local`-disk documents (content-detected PDF/JPEG/PNG/WebP ≤5 MB, authorized download, no delete). Remaining limits: no document delete or virus scan, no dependents cap, org-delete guards are application-level (FKs `nullOnDelete`) | Review ADR-019; design retention/deletion and malware scanning before real documents |
| P3 | National-ID/insurance legal validation rules unresolved (L8) | Structural 10-digit national-ID checksum (Persian/Arabic digit normalization, repeated digits rejected) and 8-digit per-company unique insurance number implemented 2026-12-15 (W1-PEOPLE-01); formal insurance check-digit/legal rule remains unknown | Obtain authoritative algorithm/test vectors (L8); do not treat the structural check as identity or legal verification |
| P4 | Forms accept Gregorian dates; only display is Jalali | Persian UX gap | Add Jalali date picker/conversion with tests |
| P5 | ~~No password reset/user administration~~ | **Resolved for the prototype 2026-12-14** — Persian forgot/reset with generic responses, throttle, expiring single-use token, session revocation, notification, audit; owner user list/create/deactivate/activate with self/last-owner safeguards and credential-free audit (ADR-016) | Remaining gaps: no user edit/role change/delete/admin reset; no real email transport verified |
| P5a | No user edit, role change, delete, or admin-initiated password reset | Owner can only create/deactivate/activate; typos or role changes need a future slice; reset relies on self-service email | Design audited user-edit/role-change flow before pilots |
| P5b | Password-reset email delivery unverified locally | Reset notification content/link is tested with the array mailer; SMTP delivery, host/scheme, and inbox rendering are untested | Configure a real transport and run an end-to-end reset test before any pilot |
| P6 | Time-boxed support access not implemented | Accountant can now read audit read-only, but support has no consented/time-boxed path | Design consented, time-limited, audited support access; do not reuse tenant roles |
| P7 | ~~Blind-index key falls back to `APP_KEY` locally~~ | **Resolved for code 2026-12-14** — `NATIONAL_ID_HASH_KEY` is mandatory outside `local`/`testing` and fails closed; configured key always wins; local/testing fallback is intentional dev convenience | Provision and back up a stable dedicated key before any real PII; never rotate casually |
| P8 | No keyboard/contrast/zoom pass | Auth/reset/user-admin screens got browser overflow/console checks only; keyboard tab-order sequence, screen-reader text, and contrast measurements remain unverified | Run a focused a11y pass before pilots |
| P9 | Tests default to SQLite; runtime MariaDB | Latest full working-tree suite **218 tests / 1,581 assertions** on SQLite (includes 48 W1-PEOPLE-01 tests and 6 parallel-lane dashboard-progress tests); MariaDB 11.8.10 passed 164/1,174 through W1-IMPORT-01 (non-parity) and was **not rerun** for W1-PEOPLE-01's five migrations; still **not MySQL 8.4 evidence** — P2-02b MySQL 8.4 acceptance is blocked | Run suite on MySQL 8.4 when available; rerun W1-PEOPLE-01 on MariaDB 11.8.10/MySQL 8.4; see P2-02B and P2-04A evidence files |
| P10 | Seed data and demo password are known | Must never run with real data | Guard seeding by environment before pilot |
| P11 | ~~No period-close UI and no batch void/supersede workflow~~ | **Resolved for the prototype 2026-12-14** — audited close (preflight-guarded, row-locked) and reasoned reopen; audited batch void without deletion excludes the batch from preflight/pending/aggregation and rebuilds days. Remaining: no batch restore/supersede, and identical voided bytes/punches stay reserved (ADR-018) | Owner review of ADR-018; design supersede/restore only if operations require it |
| P12 | Preflight blocks only on the **latest active** batch's rejected rows | Historical rejected batches remain in audit but do not block; voiding the latest batch clears its blocker by design, but earlier failures still need explicit reconciliation | Add a batch reconciliation view and acknowledgement in a future slice |
| P13 | ~~Leave entries are absent (F05 partial)~~ **Resolved for basic entries 2026-12-15 (W1-LEAVE-01)** — company leave types and entries exist with working-day count on the company calendar, per-employee overlap block, approval/rejection/cancel and audit. Remaining: leave does not mutate attendance punches or flow into payroll totals; no balances/entitlements/accrual; no type deactivate UI; overlap per employee only; calendar not effective-dated | Attendance/payroll totals still cannot include leave; preflight cannot check leave | Design and approve leave-to-attendance/payroll coupling (with effective-dated or snapshotted calendar inputs) before payroll calculation; confirm D-04/D-05 defaults |
| P19 | Company calendar has **no effective dating** | Working days for a past period would be computed from the current workweek/holidays; payroll replay is not reproducible yet | Snapshot working-day inputs into a payroll run or add versioned calendars before W2 calculation |
| P21 | Browser smoke gate is narrow (`W0-E-04`) | It checks one page per run, visible text/heading, console errors/exceptions/failed document navigation; no multi-step E2E, visual regression, or interaction assertions. Chromium 159 requires `Runtime.consoleAPICalled` collection in addition to `Log.entryAdded`; a held lock refuses a run without taking a screenshot (summary only) | Keep `scripts/qa/smoke.mjs` as a smoke gate; add targeted browser tests or a proper suite when workflows/visual regression need coverage |
| P20 | Rule packs have schema/resolver but no admin flow and no legal value | F08's approval/activation UI and sourced values remain open; only synthetic seeds exist | Build W1-RULES-02; load real values only after G4 |
| P14 | ~~Only pending punches can be corrected; accepted days cannot be edited; overnight shifts rejected~~ | **Resolved for the prototype 2026-12-14** — append-only first-in/last-out day correction with reason/audit survives later imports and voids; overnight `check_out < check_in` is stored on the next local day. Remaining: individual-punch/bulk correction, correction reversal, shift-length/break/overtime rules | Owner review of ADR-018; design bulk/reversal only with a real workflow need |
| P15 | CSV only; no Excel/column mapping/preview; no attendance export | F04's Excel/preview/formula-injection acceptance items remain open; users must match the exact header | Add XLSX mapping + preview/commit with formula-injection neutralization before previews/exports |
| P16 | Preflight is attendance-completeness only; no payroll run or lock exists | It cannot validate legal/payroll correctness or enforce F06's “blocked after payroll lock”; closing an attendance period is **not** a payroll lock | Reuse the preflight contract in payroll preflight after an approved rules package; test lock enforcement |
| P17 | ~~Period show page displays at most 120 attendance days, no pagination~~ | **Resolved 2026-12-14** — days paginate at 50 with stable totals and query-string preservation; 60-row feature test covers page 1 (50) and page 2 (10) | Add filtering when population grows |
| P18 | ~~Import/period/resolve routes are not rate-limited~~ | **Resolved for attendance writes 2026-12-14** — named per-user limiters: import 10/min, resolve 30/min, admin writes 20/min; Persian 429 page; import/resolve/admin throttling tested. Remaining: no monitoring/alerting, and other application writes are not throttled | Add throttling to other write routes and monitor 429/import failures |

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
| L8 | National ID / insurance number validation rules unknown | W1-PEOPLE-01 implements a documented structural 10-digit national-ID check digit and 8-digit insurance format/uniqueness only; the formal insurance check-digit/legal rule remains unknown, so invalid data may still pass/fail incorrectly | Obtain authoritative algorithm/test vectors; record in `RULE_SOURCE_REGISTER.md` (`R-1405-017`) and obtain accountant review |
| L9 | Workweek/holidays unspecified | Wrong working days/overtime | Company calendar + accountant review |
| L10 | Insurance/tax portal file formats untested | Exports may be rejected | Obtain real accepted samples; version exporters |
| L11 | Bank payment file format unspecified | Payment extract ambiguous | Choose generic reviewed extract or defer |
| L12 | Data retention/deletion law unresolved | Cannot define deletion policy | Legal review; retain by default |
| L13 | Negative net policy unspecified | UX/blocking ambiguity | Accountant decision; warning + acknowledgment initially |
| L14 | Segregation of duties unspecified | Approval control unclear | F03 prototype restricts salary approval to `owner`; define the full role policy before production |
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
| E4 | Chromium **159.0.8154.58** + Node 26 are installed in the guest; optional skill engines are not fully verified | Committed `scripts/qa/smoke.mjs` runs browser smoke via CDP using Node built-ins; design-skill judge passes were not executed | Verify each skill engine when a skill needs it; see handoff §3.8 |
| E5 | `playwright-core` 1.57.0 is installed only in the temporary `/tmp/opencode/browser` harness, not as a project dependency | No committed full E2E or visual-regression suite; only the zero-dependency CDP smoke gate (`W0-E-04`) is committed; temp Playwright harness is lost on wipe | Add a `devDependencies` Playwright setup only when app E2E tests are scheduled; use `executablePath: '/usr/bin/chromium'`; extend `scripts/qa/smoke.mjs` only for smoke-level checks |
| E6 | PHP 8.4 active support ends 2026-12-31 | Security-only runtime soon | Review PHP 8.5/XAMPP before production |
| E7 | No CI provider chosen | Verification inconsistent | Choose CI with MySQL 8.4 or local script |
| E8 | 2.9 GB RAM (~1.5 GB available); `/dev/sda1` has ~3.0 GB free | Still limits heavy builds/packages; Chromium adds ~1 GB | Avoid large installs; consider adding swap and monitoring disk |
| E9 | Alpine `composer` package depends on PHP 8.5 | Wrong runtime for PHP 8.4 checks | Install Composer PHAR under PHP 8.4 |
| E10 | No verified target-OS runbook | The Debian/Ubuntu and Fedora procedures are reference-only; a fresh model must choose and verify | Execute on a durable VPS; record exact distro/commands |
| E11 | Phase 0 completion record incomplete | MySQL 8.4/PHP-FPM/TLS, reboot/backup, and N4a fields are not done; the browser-dependent layout fields are now recorded | Finish on a parity host; owner acceptance of gaps if deferred |
| E12 | No fresh-machine handoff rehearsal | Docs may still require prior chat/machine knowledge | Run N4a on a clean VM/container; fix gaps |
| E13 | Tests default to in-memory SQLite; full suite also passed on MariaDB 11.8.10 `kabin_payroll_test` | MySQL 8.4 charset/timezone/strict-mode issues are unknown; P2-02b acceptance blocked | Run migrations and tests on MySQL 8.4; do not cite SQLite/MariaDB as parity |
| E14 | Application license unspecified | Composer warns; distribution terms unclear | Owner decides; add `license` to `composer.json` |
| E15 | ~~No browser/keyboard/contrast/zoom pass~~ | **Resolved for layout 2026-12-14** — see `docs/testing/LAYOUT_VERIFICATION.md` §6. Keyboard-sequence, screen-reader text and contrast measurement remain open (P8) | Continue with the P8 a11y pass |
| E16 | Apache uses mod_php, not PHP-FPM; no TLS | PHP-FPM/TLS behaviour is unverified | Add PHP-FPM + TLS and record it |
| E17 | Root is now on persistent `/dev/sda1` (6.8 GiB ext4), but no full reboot rehearsal or off-host backup exists | A reboot could still reveal unverified boot/service issues; disk loss would lose packages, DB, and `.env` | Verify a reboot, take off-host backups, and record the rehearsal |
| E18 | OS root password was shared in chat; SSH allows root password login | Credential exposure; remote access risk | Rotate it; prefer key-based auth; keep the VM on NAT; never store it in Git or docs |
| E19 | Root is on `/dev/sda1`; the Alpine ISO device is still attached (`sr0`) | Boot order/ISO detachment and service autostart were not re-verified after a reboot | Run a reboot rehearsal and disconnect the ISO if it is no longer needed; see the infrastructure assessment |
| E20 | No swap (`Swap: 0`); 2.9 GB RAM total | OOM risk under heavy builds/browser work | Add a 1 GB swap file if needed |
| E21 | No VMware Tools / open-vm-tools in the guest | No graceful host shutdown, shared folders, or time sync integration | Install `open-vm-tools` after disk persistence if needed |
| E22 | Windows access relies on the VMware NAT/bridged network | `192.168.184.131` may be unreachable without port-forwarding | Check the adapter mode; add a VMnet8 NAT port-forward if required |
| E23 | `composer audit` reports **27 advisories affecting 6 Symfony packages** (`symfony/error-handler`, `http-foundation`, `http-kernel`, `mailer`, `mime`, `routing`; published 2026-12-16T08:12Z, including high-severity CVE-2026-149628) | `sh scripts/verify` now exits 1 at the dependency-audit step even though assets, tests and Pint pass; not caused by W1-PEOPLE-01 (`composer.json`/`composer.lock` unchanged) | Review and upgrade Symfony dependencies in a separate approved slice with full tests and a MariaDB/MySQL 8.4 check; do not ignore the audit or weaken `scripts/verify` |

## 3a. Layout and responsive gaps (2026-12-13)

| # | Issue | Impact | Next action |
|---|---|---|---|
| L1 | ~~No browser engine on this host; the layout pass is verified statically only~~ | **Resolved 2026-12-14** — Chromium 158 + Playwright-core pass: overflow, drawer, `:target`, print, zoom all pass; 2 CSS specificity defects found and fixed | Re-run `docs/testing/LAYOUT_VERIFICATION.md` §7 after layout changes |
| L2 | Row editors are `:target` states | Reloading keeps the editor open and the URL carries `#edit-…`; there is no modal focus trap | Accept for now; revisit before payroll-period editing exists |
| L3 | Stacked tables (≤760 px) drop side-by-side columns | Phone users cannot compare rows across columns | Confirm with real use; add a compact mode only if it becomes a blocker |
| L4 | Stacked-record heading pattern was untested with real long Persian values | **Partially checked 2026-12-14** — demo values wrap cleanly on 390 px; production-length names still untested | Test with realistic fixtures before pilots |
| L5 | The organization table has 5 columns when the user can manage | **Checked 2026-12-14** — 0 overflow at 1024/900 px; remains tight between 761–1023 px but no clipping | Re-check only if real values get longer |

## 4. Product and architecture risks

| # | Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|---|
| R1 | Calculation error causes financial/legal damage | Medium | High | Human approval, preflight, golden cases, parallel runs, accountant sign-off |
| R2 | Scope creep into generic HRM/ATS | High | Medium | Explicit V2 list; change control; ADR-008 |
| R3 | Single-developer support capacity | Certain | High | Scope limits, runbooks, pilot cap, G5 |
| R4 | Security breach/PII leak | Medium | High | Encryption, RBAC, tenancy tests, pen test |
| R5 | Rule-pack tampering | Low/Medium | High | Checksums, permissions, audit, immutability |
| R6 | Performance at 250 employees | Low | Medium | Measured baseline (`docs/testing/PERFORMANCE_BASELINE.md`, W0-E-03): in-process MariaDB 11.8.10 medians are sub-second on list/period pages, but the real 5,000-row import took 118.1 s vs the draft ≤60 s target and the attendance-period page max hit 1,032.8 ms vs the draft ≤800 ms; budgets D-10 unconfirmed, no optimization yet, MySQL 8.4 unmeasured | Indexes, batching, measure before optimize; feed `W4-QA-04` |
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
| D3 | ~~No DESIGN.md yet~~ | **Resolved** — `DESIGN.md` and `PRODUCT.md` define the «دقتِ آرام» direction and tokens | Keep updated as screens are added |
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
