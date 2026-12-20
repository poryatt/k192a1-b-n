# OPS memory installation — full report (2026-12-20)

Task: `C:\Users\porya\Downloads\OPS_MEMORY_MASTER_PROMPT.md` on branch `feature-plan`, tag `pre-ops` at `8d36279`.
No application code, tests, migrations, routes, or views changed (one style-only Pint fix in `scripts/refactor/route-snapshot.php`).

## Files moved (git mv, verbatim)

| From | To | Why |
|---|---|---|
| `docs/refactor/BASELINE.md` | `docs/archive/refactor/BASELINE.md` | cleanup history out of active path; checkpoint table copied to `docs/ops/TESTS.md` §3 |
| `docs/refactor/FINAL_REPORT.md`, `PART_0…8_CHANGELOG.md` | `docs/archive/refactor/…` | cleanup history out of active path |
| `CHANGELOG.md` | `docs/archive/changelog/2026-12-before-ops.md` | old 52 KB changelog archived whole; new short format created |
| `MD_FILES_SUMMARY.md` | `docs/archive/misc/MD_FILES_SUMMARY.md` | root markdown cleanup |

`docs/refactor/baseline/routes.txt` stayed in place.

## Files created

- `docs/state/{org-people,contracts,time-attendance,leave-calendar,rules-payroll,platform-security,connections,tenancy,gaps}.md` — verbatim evidence moved from old `docs/STATE.md`, with `### <ID>` anchors and 2-line headers.
- `docs/ops/{NOW,ROADMAP,TESTS,LOG}.md` — the four memory files in the fixed §2 formats.
- `CHANGELOG.md` — header + `## Entries` + 60 one-line entries generated from `git log --first-parent`; older pointer line at bottom.
- `scripts/ops/ops.php` — vanilla PHP 8.4 (`lint`, `log`, `rotate`, `stats`); no dependencies.
- `docs/archive/changelog/2026-12.md` — 5 oldest entries rotated out after END log lines (60-entry cap).

## Files rewritten / edited

- `AGENTS.md` — rewritten to 59 lines / 3,883 B: identity, session protocol, single-home list, hard rules, commands, task→read routing table, triggers, do-not-read. Old structure map dropped.
- `README.md` — trimmed to 56 lines; links `docs/ops/NOW.md`, `docs/STATE.md`, `docs/ops/TESTS.md`; BASELINE link removed.
- `docs/STATE.md` — rewritten as index: 59 lines / 3,759 B, status vocabulary, one row per feature (all 24 IDs/statuses kept), open gaps 14 one-line items ending `→ S0x`.
- `docs/process/FEATURE_SLICE.md` — BASELINE pointer → `docs/ops/TESTS.md` §3; DoD adds session-end protocol.
- `docs/plan/BUILD_MASTER_PROMPT.md` — `BUILD_PROGRESS.md` → `docs/ops/ROADMAP.md` (status column), BASELINE → `docs/ops/TESTS.md`, W7 adds session-end protocol.
- `docs/plan/PLAN_MASTER_PROMPT.md` — Step 0(b) BASELINE → `docs/ops/TESTS.md`; Resume protocol under `## 4. Steps`; Step 9 adds ROADMAP slice rows + session-end protocol.
- `docs/plan/00_README.md` — baseline pointer updated to `docs/ops/TESTS.md`.
- `docs/decisions/ADR-029-cleanup-structure.md` — one stale path reference updated to `docs/ops/TESTS.md` (decision text untouched).
- `docs/SECURITY.md`, `docs/TYPOGRAPHY.md` — stale copied test counts removed, pointing to `docs/ops/TESTS.md` (single-home lint).
- `scripts/refactor/route-snapshot.php` — style-only Pint fix (`blank_line_after_opening_tag`).
- `scripts/ops/ops.php` — formatted by Pint (style only).

## Before / after numbers

| Metric | Before | After |
|---|---|---|
| `AGENTS.md` | 7,974 B, 83 lines | 3,883 B, 59 lines |
| `docs/STATE.md` | 17,990 B, 104 lines | 3,759 B, 59 lines |
| Start-of-session set (`AGENTS.md` + `docs/STATE.md` before; `AGENTS.md` + `docs/ops/NOW.md` after) | 25,964 B (≈25.4 KiB) | 6,139 B (≤11,776 B) |
| Lines >300 chars in `docs/STATE.md` | 17 | 0 |
| Tracked `.md` files | 157 | 173 (incl. this report and rotated archive file) |
| Active `.md` count (excl. archive/validation/plan/ADR/public/scripts) | 34 | 35 (limit 36) |
| Largest active `.md` | `CHANGELOG.md` 52,405 B | `docs/database/DATABASE_SCHEMA.md` 33,030 B |

10 largest `.md` before (all tracked): `docs/archive/root/FINAL_REPORT_FA.md` 135,074; `docs/plan/01_FEATURE_LEDGER.md` 105,686; `docs/archive/handoff/CURRENT_STATE.md` 99,191; `docs/archive/root/PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md` 73,256; `docs/archive/root/AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` 59,579; `CHANGELOG.md` 52,405; `docs/plan/02_AUDIT/A09-outputs-operations.md` 44,997; `docs/plan/02_AUDIT/A08-payroll-mechanism.md` 44,290; `docs/archive/handoff/NEXT_STEPS.md` 40,374; `docs/archive/handoff/COMPLETED_TASKS.md` 38,683.

## Gates and self-test

- `php artisan test` (Step 0, `8d36279`): 271 tests, 1903 assertions, 1 failure, 1 skipped, 188,851 ms — equal to Checkpoint I.
- `php artisan test` (Step 8, `cabc6ac`): 271 tests, 1903 assertions, 1 failure, 1 skipped, 87,664 ms — totals equal Step 0.
- `vendor/bin/pint --test`: Step 0 failed only on `scripts/refactor/route-snapshot.php`; after style fix + ops.php format it passes.
- Route snapshot: 81 routes, byte-identical to `docs/refactor/baseline/routes.txt`; `route-verify.php` prints `All route actions resolve.`; `assets:css --check` prints `public/css/app.css is up to date.`; `artisan serve --port=8123` returned HTTP 200 on `/login`.
- `ops.php lint`: exits 0, output `ops lint: OK`.
- `ops.php stats` final table (limit checks below the table):

```
file                                  bytes  lines
AGENTS.md                              3883     59
README.md                              3821     56
docs/ops/NOW.md                        2256     31
docs/ops/ROADMAP.md                    3848     54
docs/ops/TESTS.md                      4367     77
docs/ops/LOG.md                         710      9
docs/STATE.md                          3759     59
CHANGELOG.md                           4718     67
docs/state/connections.md              5206     16
docs/state/contracts.md                 552      8
docs/state/gaps.md                     3066     26
docs/state/leave-calendar.md            740     14
docs/state/org-people.md                981     14
docs/state/platform-security.md        1595     32
docs/state/rules-payroll.md            2650     62
docs/state/tenancy.md                  3705     37
docs/state/time-attendance.md          1233     26

Start-of-session set (AGENTS.md + docs/ops/NOW.md): 6139 bytes (limit 11776) OK
Active .md count (excluding archive/validation/plan/ADR/public/scripts): 35 (limit 36)
```

Self-test results (temp violations created, lint failed naming each, removed; CHANGELOG copy with 65 entries):

```
PASS · baseline lint · ops lint: OK
PASS · (a) budget · VIOLATION: budget(a): docs/ops/NOW.md has 107 lines (limit 90)
PASS · (d) link · VIOLATION: link(d): docs/ops/NOW.md:38 broken relative link "missing-selftest-file.md" -> docs/ops/missing-selftest-file.md
PASS · (f) single-home · VIOLATION: single-home(f): docs/ops/ROADMAP.md:56 contains test/assertion count "271 tests" outside docs/ops/TESTS.md
PASS · (j) route path · VIOLATION: route(j): AGENTS.md:49 routing path "docs/no-such-path-selftest.md" does not exist
PASS · 65-entry setup · entries=65
PASS · rotate moves 5 · before=65 after=60 moved=5 output=changelog rotated: 5 entries archived / log rotated: 0 entries archived
PASS · log prepends line · added: - 2026-12-20 · chore(ops) · self-test log entry · abcdef1
PASS · log length guard · error: text is 161 chars (limit 160)
SELF-TEST COMPLETE
```

## Report-only measurements

- `.opencode/` (git-ignored): 3,951 files, 62,347,231 B (~59.5 MiB) — `node_modules` 3,668 files / 55,806,618 B; `skills` 280 files / 6,525,858 B (including `.backup` 106 files / 3,748,796 B); 156 `.md` files under `.opencode/`. Seed estimate (~130 files, ~850 KB) did not match; reported only, not deleted.
- `scripts/qa/_diag.mjs` 127,953 B, `_diagbody.js` 5,115 B, `_findmax.cjs` 912 B (tracked; reported only, not deleted).
- Known failure `LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` at `tests/Feature/LeaveTest.php:506` (root cause in `docs/ops/TESTS.md` §4; owned by S01/S14); skipped `PayrollSchemaTest` duplicate-active-run case (owned by S08).

## Deviations

1. Single-home lint (f) exempts `docs/decisions/ADR-*` (protected bodies) and `docs/plan/**` (frozen plan artifacts) because they carry historical test/assertion counts; `docs/SECURITY.md` and `docs/TYPOGRAPHY.md` stale counts were replaced with links to `docs/ops/TESTS.md`. One stale path in ADR-029 was updated minimally to make the Step 7 grep empty.
2. Two old STATE sections not assigned in the prompt tree (`## Removed in cleanup`, `## Conventions`) were moved verbatim into `docs/state/gaps.md` instead of being deleted.
3. NOW progress count defined as 7 of 16 plan deliverables complete (`03_SLICES` 1/20, `10_REVIEW` spot-checks only) from files observed; the prompt's "11 of 21" was an example.
4. ROADMAP `Depends` set to `S00` for S01–S19 (wave order; `04_DEPENDENCY_AND_WAVES.md` missing) and `Gate` left `—` with gates listed in §3.
5. `ops.php` also enforces README ≤60 lines, NOW/ROADMAP/TESTS section line limits, ROADMAP status vocabulary, AND NOW/ROADMAP/TESTS required headings; `scripts/ops/ops.php` itself was formatted by Pint so `pint --test` passes repo-wide.
6. `rotate` created `docs/archive/changelog/2026-12.md` when END log lines pushed entries past 60 (5 oldest moved).

## Open issues

- PLAN remains partial: missing `S00`, `S02`–`S19`, `04`, `05`, `06`, `08`, `09`, `11_BUILD_READINESS`, `PLAN_CHANGELOG`, reviewers R1–R6 output; BUILD refuses (no `GO`).
- Known `LeaveTest` failure and skipped `PayrollSchemaTest` case left untouched (owned by slices S01/S14 and S08).
- `.opencode/` node_modules/backup size and `_diag*` scripts remain (reported only).
