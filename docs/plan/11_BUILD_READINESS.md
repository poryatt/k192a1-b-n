# 11 — Build Readiness

Reviewer: R6 (requirements coverage and readiness), finalized by the supervisor. This document is the BUILD gate. The plan phase writes no application code, tests, migrations, or protected files.

## 1. Acceptance checklist

| Requirement | Evidence | Result |
|---|---|---|
| Every required output from `PLAN_MASTER_PROMPT.md` §2 exists | `00_README`, `01_FEATURE_LEDGER`, ten `02_AUDIT` reports, `OWNER_SCOPE_OVERRIDE`, 20 slice specs, `04`–`09`, R1–R6, `spot-checks`, `resolution-log`, this file, `PLAN_CHANGELOG`, and three templates | PASS |
| `00_README.md` lists every slice with number, name, wave, ledger IDs, and goal | `00_README.md` §Supervisor slice decisions; S00–S19 | PASS |
| Every requirements feature and known gap has one ledger row with evidence and decision | `01_FEATURE_LEDGER.md`; 254 unique ledger IDs; F01–F24 grep coverage; all rows have non-empty source/title/status/evidence/slice/decision cells | PASS |
| Slice specs are build-ready and bounded | 20 specs; 16 numbered headings each; ≤250 lines each; ≤12 application files each; no placeholder terms in specs | PASS |
| Dependencies are acyclic and strictly ordered | `04_DEPENDENCY_AND_WAVES.md`; 87 edges; every provider wave is lower than its consumer | PASS |
| Every cross-slice Requires has a Provides | `05_CONTRACTS.md` §2–§3; 20 Provides sections and 87 traced edges | PASS |
| No file has two final owners | `06_OWNERSHIP_MAP.md`; 234 unique final-owned paths; union equals all §14 application paths | PASS |
| IDs and names are unique | `07_ID_ALLOCATION.md` plus specs; 14 migrations, 20 permissions, 79 route names, and 26 audit prefixes checked | PASS |
| Every service-level slice has a named HTTP/UI wiring proof | `08_TEST_STRATEGY.md` §2 and §8; each slice has a wiring assertion and the service-only chains identify their HTTP consumer | PASS |
| Every owner gate has a safe default and unlock condition | `09_RISKS_AND_OWNER_GATES.md` §2–§4; 23 ledger owner-gate rows across G-LEGAL, G-XLSX, G-PUSH, G-DEVICE, G-ACCT-FMT, G-BACKUP-ENC, G-DEADLINES, G-USERS, G-MAIL, G-SUPPORT | PASS |
| Review findings are resolved | `10_REVIEW/R1…R6-*.md` and `resolution-log.md`; no BLOCKER or MAJOR open | PASS |
| Plan changelog is complete | `PLAN_CHANGELOG.md` records scope, outputs, decisions, review, verification, baseline, and handoff | PASS |

## 2. Baseline and BUILD obligations

- Recorded preflight baseline: 271 tests, 1,903 assertions, 269 passed, 1 failed (`Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only`, line 506), 1 skipped (`PayrollSchemaTest` duplicate-active-run), duration 69,994 ms; golden checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee`.
- No test was run during this plan-only finalization. BUILD must use `C:\tools\php84\php.exe`, close the owned baseline failure in S01, unskip and implement the duplicate-run case in S08, and never weaken/delete/skip a test.
- Owner gates do not block safe-default implementation. BUILD must not introduce legal rates, thresholds, brackets, ceilings, calendar/leave entitlements, deadlines, penalties, vendor formats, XLSX dependencies, push handlers, or unsupported device protocols.
- BUILD remains one slice per session, beginning with S00, then following the strict wave/dependency order in `04_DEPENDENCY_AND_WAVES.md`.

## 3. Step 8 lint output

Commands were run from `C:\Users\porya\Desktop\coding\kabin` on 2026-12-22. Windows PowerShell equivalents were used for the shell loop.

### 3.1 Forbidden placeholder grep

Command: `rg -n -i -e <four forbidden placeholder alternatives> docs/plan -g '*.md' -g '!**/TEMPLATES/**'`.

The scanner output is limited to four instruction/rule lines in `docs/plan/PLAN_MASTER_PROMPT.md`:

The four matching lines are the instruction line in §1, the lint command in §4, the prohibition table line in §5, and the brief rule in §6 of `PLAN_MASTER_PROMPT.md`.

All deliverables are clean; the four matches are authoritative prompt instruction text, not plan deliverables. The exact scanner expression is not repeated here so the readiness document does not match its own rule. PASS.

### 3.2 Required slice headings, line limits, and file caps

```text
ALL 20 SPECS CONTAIN ALL 7 STEP-8 REQUIRED HEADINGS (0 missing)
S00 142 L files=12 OK
S01 170 L files=12 OK
S02 164 L files=12 OK
S03 150 L files=12 OK
S04 149 L files=12 OK
S05 171 L files=12 OK
S06 133 L files=12 OK
S07 212 L files=12 OK
S08 141 L files=12 OK
S09 135 L files=11 OK
S10 148 L files=12 OK
S11 173 L files=12 OK
S12 163 L files=12 OK
S13 120 L files=12 OK
S14 155 L files=12 OK
S15 133 L files=12 OK
S16 149 L files=12 OK
S17 167 L files=12 OK
S18 123 L files=12 OK
S19 132 L files=11 OK
```

PASS: every spec has 16 numbered sections, including the seven required Step 8 headings.

### 3.3 Mechanical ownership, allocation, contracts, and waves

```text
PASS  no path has two final owners in 06 §3 (rows=234, unique=234)
PASS  06 final-owner map equals union of spec §14 application paths (union=234, notIn06=0, notIn14=0)
PASS  every slice §14 has ≤12 application files
PASS  07 §1 allocates all 20 slices
PASS  migrations unique and match 07/spec owners (count=14, dup=0, mismatch=0)
PASS  20 permissions uniquely allocated in 07 §1 and all present in 07 §4 (count=20, dup=0, diff=0)
PASS  no duplicate route name across slice specs (total=79, dup=0)
PASS  every spec §9 route name falls under its 07 §1 route prefix allocation (bad=)
PASS  no duplicate audit prefix allocated across slices in 07 §1 (prefixes=26, dup=0)
PASS  05 §2 has Provides section for all 20 slices (sections=20, missingProvides=)
PASS  every Requires provider edge in 04 §2 appears in 05 §3 trace and has a 05 §2 Provides section (consumers=20, mismatch=)
      dependency edges verified: 87
PASS  every provider wave is strictly lower than consumer wave (edges=87, violations=)
PASS  00_README slice table lists all 20 slices with matching wave numbers
```

## 4. R6 verdict

All acceptance items pass. All BLOCKER and MAJOR review findings are resolved. The plan is safe to build using its synthetic/fail-closed defaults. BUILD is permitted only after the reviewer reads `docs/plan/` and starts a fresh session with the single word `BUILD`.

GO
