# Build-Ready Plan — HRM / Payroll «کابین حقوق و بیمه ۱۴۰۵»

This folder is the single source of truth for the BUILD phase. Read `docs/plan/11_BUILD_READINESS.md` first; build only if it ends with `GO`.

## How to read the plan

1. `OWNER_SCOPE_OVERRIDE.md` — owner decision: V2 features F19–F24 are in scope.
2. `01_FEATURE_LEDGER.md` — every feature/gap/half-built item with status, evidence, slice, and decision.
3. `02_AUDIT/A01…A10-*.md` — evidence-backed audit reports per domain.
4. `03_SLICES/S00…S**.md` — build-ready slice specs in topological order (one slice per session).
5. `04_DEPENDENCY_AND_WAVES.md`, `05_CONTRACTS.md`, `06_OWNERSHIP_MAP.md` — dependency DAG, cross-slice signatures, file ownership.
6. `07_ID_ALLOCATION.md` — reserved migrations, permissions, routes, audit prefixes, CSS files, service names, test files, ADRs.
7. `08_TEST_STRATEGY.md`, `09_RISKS_AND_OWNER_GATES.md` — test levels and gates/risks.
8. `10_REVIEW/` — spot-checks, findings, resolution log.
9. `11_BUILD_READINESS.md` — final lint output and `GO`/`NO-GO`.
10. `PLAN_CHANGELOG.md` — full phase record.

## Preflight record (Step 0)

- Branch: `feature-plan`, created from `cleanup` at `09d863c` (Parts 0–8 cleanup complete; `cleanup` is local only, nothing pushed).
- Working tree at start: only the owner-provided untracked `docs/plan/BUILD_MASTER_PROMPT.md` was present (required by Step 0(b)); no other changes.
- PHP used: `C:\tools\php84\php.exe` (PHP 8.4.29) — PATH `php` is 8.0.30 and fails the vendor platform check.
- Baseline `php artisan test` (Step 0(d), 2026-12-19): 271 tests, 1,903 assertions, 269 passed, 1 failed (known pre-existing `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` at `tests/Feature/LeaveTest.php:506`), 1 skipped (`PayrollSchemaTest` duplicate-active-run case), duration 69,994 ms; synthetic golden checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`. Same as Checkpoint I in `docs/ops/TESTS.md`.
- Capability probe: 2 trivial sub-agents both replied `OK feature-plan`.

## Slice table and supervisor decisions

Filled in Step 4 below (see "Supervisor slice decisions").

## Supervisor slice decisions (Step 4)

Slices are topologically ordered (`S00` built first, then waves in order). S00 is the parallel-safety shared-file split written by R3 and covers ledger row L-162 (plus the existing deferred operational rows L-175/L-176); all other slices map to the ledger IDs below (full row detail in `01_FEATURE_LEDGER.md`). Rows marked with slice `—` are deferred decisions, keep-as-is/delete dispositions or build-verification/orchestration items that are not a build slice; L-208 and L-228 are collective across `S01–S19`. Deferred obligations and their gates are listed in `01_FEATURE_LEDGER.md` and `09_RISKS_AND_OWNER_GATES.md`.

| Slice | Name | Wave | Ledger IDs | Goal |
|---|---|---:|---|---|
| S00 | Parallel-safety shared-file split | 0 | L-162 (plus deferred L-175/L-176) | Split shared seeders/layouts/nav/dashboard/audit-bell files into per-domain files so later slices never edit the same shared file; add holidays/workweek nav links and nav/public/dashboard loaders. |
| S01 | Access, tenancy, audit & security hardening | 1 | L-011–L-012, L-014–L-015, L-018–L-026, L-157, L-164, L-170–L-171, L-178, L-185, L-189, L-191, L-196–L-197, L-207, L-210, L-226, L-235, L-237–L-239, L-245, L-247 | Fail-closed tenancy, audit confidentiality/context, auth/session/throttle hardening, user lifecycle, and baseline failure repair. |
| S02 | Organization setup completion & onboarding | 2 | L-001–L-008, L-013 | Complete F01 organization hierarchy, deletion protection, company identity validation, onboarding entry/copy. |
| S03 | Employee file, dependents & documents hardening | 2 | L-027–L-039, L-198 | Harden F02 PII capture/search, dependent/document handling, statuses, demo PII, and download audit. |
| S04 | Contracts, allowances & salary effective-dating | 2 | L-041–L-043, L-045–L-054, L-056–L-058, L-060–L-062 | Harden F03 invariants, permissions, salary-change workflow, and expose one effective-dated `CompensationResolver` entry point. |
| S05 | Calendar, leave & attendance coupling, import integrity & totals | 3 | L-063–L-071, L-073–L-086, L-089–L-101, L-107, L-193, L-229–L-230, L-240 | Connect attendance to calendar and approved leave, fix import provenance/lifecycle, and emit an attendance summary for payroll. |
| S06 | Rule-pack registry hardening & approval admin | 2 | L-016–L-017, L-110–L-121, L-194, L-227, L-233, L-251 | Complete F08 schema/checksum/resolver guards and add owner/accountant rule-pack HTTP admin and approval workflow. |
| S07 | Payroll basis confirmation & preflight | 4 | L-010, L-123–L-125, L-224 | Build F09 basis-confirmation snapshot/service and F10 payroll preflight issue catalogue/persistence. |
| S08 | Payroll calculation & run lifecycle services | 5 | L-040, L-055, L-059, L-087–L-088, L-122, L-126–L-135, L-138, L-152–L-153, L-192, L-195, L-200, L-209, L-231–L-232, L-246 | Compose resolver/compensation/attendance into persistent itemized calculation and implement run lifecycle, locks, and statutory categories. |
| S09 | Payroll workspace HTTP + UI | 6 | L-136–L-137, L-234 | Wire F11/F12 payroll runs through routes, policies, permissions, controllers, requests, and Persian review/approve/lock screens. |
| S10 | Payslips: snapshots, A4 print & 250 batch | 6 | L-044, L-139, L-155 | Build immutable payslip snapshots from locked runs and A4 print/batch output (F13). |
| S11 | Statutory filings: insurance list, tax monthly/annual reports & CSV export | 6 | L-140–L-141, L-154, L-156, L-243 | Generate F14 insurance lists and F15 monthly/annual tax reports from filings with generic CSV export. |
| S12 | Statutory deadlines & permission-scoped notifications | 4 | L-148–L-149, L-151, L-169 | Implement F18 deadline occurrences and notifications table/policy wired to deadline and backup-failure events. |
| S13 | Backup/restore, private files & authorized data exports | 7 | L-072, L-142–L-147, L-150, L-201, L-225, L-244 | Harden F17 backup/restore with drills/encryption policy and add authorized CSV data exports. |
| S14 | Leave workflow & balances | 8 | L-102–L-106, L-108–L-109, L-219–L-220 | Complete leave hardening and V2 F22: balance ledger from synthetic rule packs, approval workflow, calendar/attendance coupling. |
| S15 | Attendance device adapter + authenticated push endpoint | 8 | L-215–L-216 | Add V2 F20 reference HTTP push adapter into the existing import service behind an ADR-030 exception to ADR-009. |
| S16 | Accounting journal export & company mapping | 8 | L-217–L-218 | Add V2 F21 company account mapping and balanced generic CSV journal export from locked runs. |
| S17 | Lightweight performance review | 8 | L-221 | Add V2 F23 review cycles, self/manager reviews, and draft→submitted→published flow (not linked to pay). |
| S18 | Employee self-service PWA | 9 | L-009, L-181, L-213–L-214 | Add V2 F19 `employee` role/link, `/me` own-record routes, locked-payslip view, and static-shell-only PWA assets. |
| S19 | Management dashboard & reporting | 9 | L-163, L-179–L-180, L-186, L-199, L-222 | Add V2 F24 read-only tenant-scoped aggregates and Chart.js reporting with `reports.view`. |

Rows with ledger slice `—` (L-158–L-161, L-165–L-168, L-172–L-174, L-177, L-182–L-184, L-187–L-188, L-190, L-202–L-206, L-211–L-212, L-223, L-236, L-241–L-242, L-248–L-250, L-252–L-254; 35 rows) are keep-as-is/delete dispositions, deferred build-verification/orchestration obligations, or operational decisions and are not build slices. L-175/L-176 stay deferred under S00 (PHP 8.4 run now available; verification is an operations item recorded in `09_RISKS_AND_OWNER_GATES.md`); L-208/L-228 are collective across `S01–S19`. Deferred obligations and their gates are documented in `09_RISKS_AND_OWNER_GATES.md`.

Owner gates carried into the plan: `G-LEGAL` (legal rates, thresholds, calendar/leave values, retention, negative net, SoD), `G-XLSX` (XLSX dependency), `G-PUSH` (web-push), `G-DEVICE` (device samples/protocols), `G-ACCT-FMT` (filing/bank/journal vendor formats), `G-BACKUP-ENC` (backup encryption/key custody), `G-DEADLINES` (statutory deadlines/penalties), `G-USERS` (user edit/role/delete/admin reset), `G-MAIL` (real mail transport), `G-SUPPORT` (consented support access); plus the documented `G-HASH` bcrypt exception in ADR-031 (no Argon2id switch in the plan). Safe defaults and unlock conditions are consolidated in `09_RISKS_AND_OWNER_GATES.md`.
