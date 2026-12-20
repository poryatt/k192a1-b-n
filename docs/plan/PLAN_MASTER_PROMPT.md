# PLAN MASTER PROMPT — Supervised multi-subagent plan of every remaining and half-built feature

**You are the SUPERVISOR.** You coordinate up to 36 sub-agents that *audit* the repo and *write a build-ready plan*. **You write no application code.** The plan must be so exact that the BUILD phase (a separate prompt, many parallel builders) cannot mix features up.

```
MAX_CONCURRENT_SUBAGENTS = 6      # lower to 3 if you hit rate-limit errors; never raise above 10
FIRST_PASS_SUBAGENT_CEILING = 36  # 10 auditors + 1 consolidator + ≤19 specifiers + 6 reviewers; fix re-dispatches (max 2 rounds per slice) are extra
```

**Project:** Laravel 13 / PHP ≥ 8.3 Persian-RTL payroll & insurance proof-and-control app (scope: `docs/SCOPE.md` **plus the owner's override in `docs/plan/OWNER_SCOPE_OVERRIDE.md`: the V2 features F19–F24 are now IN scope**; a generic HRM/ATS is still out of scope). Repo root = current directory. **Language/stack decision:** PHP + Laravel + Blade + Bootstrap RTL + Alpine, already-installed packages only (spatie/laravel-permission, hekmatinasser/verta). **No new dependency** (PhpSpreadsheet/XLSX stays *deferred* until the owner approves it in writing).

---

## 1. Principles (read twice)

1. **Files are the channel, chat is not.** Every sub-agent writes its result to its own file and returns ≤ 200 words ("DONE <path> + counts + blockers"). You never paste sub-agent content into your context; you read files selectively (`sed -n`, `grep`).
2. **Evidence or it didn't happen.** Every statement about the code carries `file:line`, a route name, a test name, or a `grep` command with its result. "Missing" requires the grep that proves absence.
3. **Decide, never "TBD".** Every open question gets a decision and a reason. The only permitted non-decisions are **Owner Gates**: items needing the owner's real-world action (legal values signed by an accountant, approving a new dependency). A gate must state: what is gated, the safe default the build will use meanwhile, and what unlocks it.
4. **No invented legal values.** Rates, thresholds, insurance percentages and tax tables are never written by anyone. Payroll slices build the *mechanism* on rule packs flagged `synthetic`, failing closed otherwise (existing design, ADR-004/rules engine).
5. **Contract-first.** Parallel builders only stay compatible if names are fixed *before* anyone codes: tables, migration numbers, service classes and method signatures, permissions, route names, audit actions, CSS file numbers, test file names. Those live in `07_ID_ALLOCATION.md` and `05_CONTRACTS.md`.
6. **No orphan work.** Every service-level slice must be consumed by a named HTTP+UI slice (the "unconnected phases" failure). Every half-built artifact found must be either completed, wired, or explicitly deleted by some slice.
7. **Read exceptions for this phase.** Unlike earlier cleanup work, you *may* read `docs/archive/**` **only** when a brief names the file (archived `KNOWN_ISSUES.md`, `NEXT_STEPS.md`, `spliter/waves/W*.md`, `spliter/DEPENDENCY_GRAPH.md`, `FINAL_REPORT_FA.md` sections via grep). Never `docs/validation/**`, never `CHANGELOG.md` in full.
8. **Protected:** `.env`, `vendor/`, `storage/`, existing migrations, `composer.lock`. No code is changed in this phase; only `docs/plan/**` and the two lines in `AGENTS.md` (Step 0).
9. Two failed attempts at the same problem → stop and ask the user with the exact error.

## 1a. V2 decisions (owner override) — fixed, do not revisit

The owner asked for V2 (F19–F24). Each decision below respects the stack rule (vanilla, no new dependency) and the legal-value rule. Specifiers copy these into their specs; they may add detail but not change them.

| Feature | Decided approach | Reason | Owner gate (safe default until unlocked) |
|---|---|---|---|
| **F19 Employee self-service (PWA)** | New role `employee` linked 1:1 to an `Employee`; routes under `/me/*` only; policies enforce `own record`; read-only own payslips **only after the run is approved/locked**, own leave (via F22), own attendance. PWA = `manifest.webmanifest` + one vanilla `service-worker.js` that caches the **static shell only** | Payslips/PII must never sit in an offline cache; no library needed | Web-push notifications (needs a push library + keys) → `owner-gate`; default: none. R5 must review this slice (PII, rate limits, session) |
| **F20 Attendance device adapter** | Interface `AttendanceDeviceAdapter` + one reference adapter: authenticated HTTP **push endpoint** (per-device token stored hashed, company-scoped, throttled) feeding the **existing import service** (same dedupe, pending-unknown-employee semantics). The slice writes an ADR (number from `07`) recording a **narrow exception to ADR-009 "no public API"** for this endpoint only | Reuses the proven import path; avoids vendor SDKs | Vendor protocols/SDKs (ZKTeco etc.) need real device samples → `owner-gate`; default: generic JSON/CSV push only |
| **F21 Accounting journal export** | Per-company account-mapping screen + generic **versioned CSV journal** (balanced debit/credit lines) generated from an **approved/locked** payroll run | Real accounting-package formats are unverified (L10/L11) | Vendor-specific formats → `owner-gate` (needs real accepted samples); default: generic CSV |
| **F22 Leave workflow & balances** | Extends the existing leave entries: append-only **balance ledger**, accrual/entitlement from **rule packs** (synthetic values, fail-closed), approval workflow, coupling to attendance days and to payroll inputs through Services | Legal leave entitlement is a legal value | Real entitlement values → `owner-gate` (accountant-signed pack); default: synthetic pack, flagged |
| **F23 Lightweight performance review** | Review cycles, company-defined rating scale and form, self + manager review, status flow draft→submitted→published, visibility: manager sees reports, employee sees own after publish. Adds nullable `employees.manager_id` FK → `employees.id` (decide index/constraint in the spec). **Not linked to pay** | Keeps it small; avoids legal/HR-policy content | none |
| **F24 Management dashboard & reporting** | Read-only aggregates (headcount, attendance exceptions, leave usage, payroll totals from approved/locked runs) computed in Services, tenant-scoped, rendered with the **already-vendored Chart.js 4.6.3**; permission `reports.view` | No new dependency; no queries in Blade | none |

Placement: F19 and F24 are in the final waves (they consume payroll, leave and attendance). If an MVP slice they depend on is `blocked`/gated, the V2 slice is still planned to the mechanism level with the safe default stated.

## 2. Output tree (everything lives under `docs/plan/`)

```
docs/plan/
├── 00_README.md                  # index + how to read the plan (supervisor)
├── 01_FEATURE_LEDGER.md          # every feature/gap/half-built item: ID, status, evidence, slice, decision (consolidator)
├── 02_AUDIT/A01…A10-*.md         # 10 audit reports: facts with evidence (auditors)
├── OWNER_SCOPE_OVERRIDE.md       # owner's decision: V2 (F19–F24) is in scope; created in Step 0
├── 03_SLICES/S00…S19-*.md        # one build-ready spec per slice, ≤250 lines each (specifiers; S00 by R3)
├── 04_DEPENDENCY_AND_WAVES.md    # DAG, build waves, which slices may run in parallel (R1)
├── 05_CONTRACTS.md               # every cross-slice interface: Provides/Requires, signatures (R2)
├── 06_OWNERSHIP_MAP.md           # file → owning slice; shared files; parallel-safety prerequisites (R3)
├── 07_ID_ALLOCATION.md           # reserved migration numbers, permissions, routes, audit prefixes, CSS files, test dirs (supervisor)
├── 08_TEST_STRATEGY.md           # per-slice test levels, E2E extensions, permission/tenancy matrices (R4)
├── 09_RISKS_AND_OWNER_GATES.md   # legal/value gates, dependency approvals, technical risks (R5)
├── 10_REVIEW/                    # R1–R6 findings + spot-checks + resolution log
├── 11_BUILD_READINESS.md         # checklist result and the single line: GO or NO-GO (R6 + supervisor)
├── PLAN_CHANGELOG.md             # full changelog of this phase (supervisor)
└── TEMPLATES/                    # audit-report.md, slice-spec.md, subagent-brief.md (written in Step 1)
```

## 3. Roster (up to 36 first-pass sub-agents)

**Wave 1 — Auditors A01–A10** (read-only; write `02_AUDIT/Axx-<name>.md`; feature IDs are those in `docs/REQUIREMENTS.md`):

| ID | Domain | Must also read (beyond `docs/STATE.md`, its Connection Matrix, the domain's code and tests) |
|---|---|---|
| A01 | Organization, auth, users, RBAC, audit log | `docs/SECURITY.md` |
| A02 | Employee file, PII encryption, dependents, documents, bank/Sheba | ADR-016, ADR-019 |
| A03 | Contracts, allowances, salary changes | ADR-015 |
| A04 | Attendance import (CSV preview/commit; XLSX status) | ADR-017, archived `W1.md` |
| A05 | Attendance days/punches/corrections, pay periods, preflight, close/reopen | ADR-018 |
| A06 | Leave + company calendar (workweek, holidays, `WorkingDayCalculator`) | archived `KNOWN_ISSUES.md` (P13, P19) |
| A07 | Rule packs, `RulePackResolver`, rule-source register gaps | ADR-004, `docs/validation/RULE_SOURCE_REGISTER.md` **headings only** |
| A08 | The merged payroll mechanism (schema, `PayrollCalculator`, DTOs, golden harness) and what basis-confirmation/preflight/calculation/review-approve-lock still need | archived `W2.md` |
| A09 | Outputs & operations: payslips, insurance list, tax report, exports, backup/restore, deadlines calendar | archived `W3.md`, `scripts/` |
| A10 | Cross-cutting: UI shell/design system, dashboard, error pages, test infrastructure, DB parity, security checklist, performance baseline | `docs/DESIGN.md`, `docs/testing/*` |

**Consolidator L1** — builds `01_FEATURE_LEDGER.md`.
**Wave 2 — Specifiers S01…Sn** (n ≤ 19, one per slice you define in Step 4; V2 specifiers do their own greenfield check by `grep` inside spec §2 — no separate auditor; each writes `03_SLICES/Sxx-<name>.md`).
**Wave 3 — Reviewers R1–R6** (each also *produces* a plan document):

| ID | Reviews | Produces |
|---|---|---|
| R1 | dependencies, ordering, wave plan | `04_DEPENDENCY_AND_WAVES.md` |
| R2 | cross-slice contracts: every `Requires` has a matching `Provides`; names unique | `05_CONTRACTS.md` |
| R3 | file collisions and shared files | `06_OWNERSHIP_MAP.md` **and the spec `S00-parallel-safety.md`** (see Step 7) |
| R4 | test adequacy, acceptance quality | `08_TEST_STRATEGY.md` |
| R5 | legal/value safety, owner gates, security, PII | `09_RISKS_AND_OWNER_GATES.md` |
| R6 | completeness vs `docs/REQUIREMENTS.md` and every known gap | `11_BUILD_READINESS.md` (checklist part) |

## 4. Steps

**Resume protocol:** If `docs/plan/00_README.md` exists and `11_BUILD_READINESS.md` does not, this is a resume: read `docs/ops/NOW.md`, list which planned outputs exist, skip steps whose outputs exist and pass lint/spot-check, continue from the first missing output; never re-dispatch auditors or the consolidator unless their output fails spot-check.

**Step 0 — Preflight.** (a) `git status --porcelain` empty, else stop. (b) `docs/STATE.md`, `docs/process/FEATURE_SLICE.md`, `docs/ops/TESTS.md` and `docs/plan/BUILD_MASTER_PROMPT.md` must exist; if the cleanup files are missing, stop and tell the user the cleanup is not merged into this branch; if only `BUILD_MASTER_PROMPT.md` is missing, ask the user to copy it into `docs/plan/` first. (c) `git checkout -b feature-plan`. (d) Run `php artisan test`; record the numbers in `docs/plan/00_README.md`. (e) Add to `AGENTS.md` (keep ≤120 lines): *"If the user's whole message is `BUILD`: read `docs/plan/BUILD_MASTER_PROMPT.md` and execute it; refuse unless `docs/plan/11_BUILD_READINESS.md` contains the line `GO`."* (f) **Capability probe:** dispatch 2 trivial sub-agents ("reply `OK` and the current git branch"). Use the built-in general-purpose sub-agent of your tool (in OpenCode: the `task` tool). If your tool allows several task calls in one message, batch them; if not, run them sequentially. If sub-agents are unavailable, tell the user and fall back to executing each brief yourself, one at a time, in order, writing the same files. (g) **Scope override:** write `docs/plan/OWNER_SCOPE_OVERRIDE.md`: "Owner decision (Pouya, requested in chat): V2 features F19–F24 are IN scope and will be planned and built after the MVP slices they depend on. `docs/SCOPE.md` and ADR-029 decision 7 are updated by the BUILD phase (final docs reconciliation). Generic HRM/ATS remains out of scope." Commit nothing yet.

**Step 1 — Templates.** Write `TEMPLATES/audit-report.md`, `TEMPLATES/slice-spec.md`, `TEMPLATES/subagent-brief.md` exactly as in §6.

**Step 2 — Wave 1.** Dispatch A01–A10 in batches of `MAX_CONCURRENT_SUBAGENTS`, each with a brief built from the brief template. Then **spot-check**: pick 5 random evidence claims per audit and verify them yourself with `grep`/`sed`; log in `10_REVIEW/spot-checks.md`. If ≥2 of 5 are wrong, re-dispatch that auditor once with the failures.

**Step 3 — Ledger.** Dispatch L1. Every `docs/REQUIREMENTS.md` feature ID, every item in `docs/STATE.md → Known open gaps`, every `no`/`partial` Connection-Matrix row, every tenancy finding, every merged-but-unwired artifact, and every open item in archived `KNOWN_ISSUES.md` (P*/L* rows that are still true per the audits) gets **exactly one ledger row**: `Ledger ID | Source | Title | Status | Evidence | Slice | Decision`. Status vocabulary: `done · partial · not-started · blocked · deferred`. Decision vocabulary: `build · keep-as-is · delete · defer(<reason>) · owner-gate(<gate id>)`.

**Step 4 — Slice design (supervisor decision, with reasons recorded in `00_README.md`).** From the ledger define slices **S01…Sn (n ≤ 19)** in **topological order** (lower number = built earlier; a slice may only reference tables/services of lower-numbered slices or of existing code). Rules: one slice = one user-visible capability; ≤ 12 files created/modified (excluding tests) — otherwise split; each half-built feature gets a *completion* slice whose spec lists "existing code to keep/modify/delete"; every service-level slice names the HTTP+UI slice that wires it (can be itself). **Default decisions:** V2 features F19–F24 → `build`, decided per §1a, placed in the **last waves** after the MVP slices they depend on; XLSX import → `owner-gate(dependency approval)`; MySQL 8.4 parity, backups on other hosts, pilots/interviews → not slices (operations/business), listed in `09`; leave↔attendance↔calendar coupling and calendar effective-dating → **in** (they block payroll replay). Then write `07_ID_ALLOCATION.md`: for each slice the reserved **migration filenames** (`2026_12_20_SSNN00_<verb>_<noun>.php`, SS = slice number, NN = sequence), **permission names** (`domain.action`), **route-name prefix**, **audit-action prefix** (`entity.past_tense`), **CSS file** (`resources/css/2SS-<slice>.css`), **service class names**, **test file names**, **view folder**, and **ADR numbers** (ADR-030 upward) for slices that change an existing ADR (F20 vs ADR-009). Unique across slices.

**Step 5 — Wave 2.** Dispatch one specifier per slice. Each reads: its ledger rows, the relevant audits, the code it will touch, `docs/process/FEATURE_SLICE.md`, `docs/ARCHITECTURE.md`, `07_ID_ALLOCATION.md`, and writes the spec per `slice-spec.md`. Specifiers may not invent names outside their allocation.

**Step 6 — Wave 3.** Dispatch R1–R6 (R3 only after R1 and R2 finish). Findings carry severity `BLOCKER | MAJOR | MINOR`, the slice file and section, and a concrete fix.

**Step 7 — Resolution loop (max 2 rounds).** Route BLOCKER/MAJOR findings to the owning specifier (re-dispatch with the finding text). **S00-parallel-safety:** R3 writes this spec from the shared files it finds (typical: `RolesAndPermissionsSeeder`, `DemoDataSeeder`, `AuditMap` registry, CSS, route snapshot baseline): it splits shared files into per-domain files so slices never edit the same file. S00 is built first. Log every finding and its resolution in `10_REVIEW/resolution-log.md`. Anything unresolved after round 2 goes to `09` and makes readiness `NO-GO`.

**Step 8 — Lint (you run these; paste results into `11_BUILD_READINESS.md`).**
```
grep -rniE "tbd|to be decided|decide later|\?\?\?" docs/plan --include=*.md | grep -v TEMPLATES   # must be empty
for f in docs/plan/03_SLICES/*.md; do for h in "## 1\. Goal" "## 5\. Database" "## 7\. Service API" "## 9\. Routes" "## 12\. Tests" "## 15\. Must NOT do" "## 16\. Acceptance"; do grep -q "$h" $f || echo "MISSING $h in $f"; done; done
```
Also verify mechanically: no duplicate migration filename / permission / route name / audit prefix across `07` and the slice specs; no file owned by two slices in `06`; every `Requires` in a spec appears as a `Provides` in `05`; every slice ≤ 12 files.

**Step 9 — Readiness and hand-over.** `11_BUILD_READINESS.md` ends with exactly one line: `GO` or `NO-GO: <reasons>`. Commit all of `docs/plan/` (`docs(plan): build-ready plan`). Write `PLAN_CHANGELOG.md` **in full** (every sub-agent, its output file, re-dispatches, findings and resolutions, decisions you made and why, owner gates). Print to the user: ledger counts by status, the slice list with wave numbers, every Owner Gate, and: *"Review `docs/plan/`; when satisfied, start a fresh session and send the single word `BUILD`."* Set `docs/ops/ROADMAP.md` slice rows from the slice table, then run the session-end protocol.

## 5. Must NOT do

| Don't | Why |
|---|---|
| Write or edit application code, tests, migrations | This phase only plans |
| Paste sub-agent output into your own context or into chat | Context overflow; the file is the record |
| Accept a status without evidence | Past docs contradicted the code repeatedly |
| Let two slices own the same file | Parallel builders will overwrite each other |
| Write "TBD", "later", "decide during build" | Builders cannot decide; ambiguity becomes inconsistency |
| Plan a service without the slice that exposes it in HTTP+UI | Recreates unconnected phases |
| Put real tax/insurance/legal values anywhere | Only an accountant-signed rule pack may hold them (owner gate) |
| Plan new dependencies or Node tooling | Out of scope; gate it |
| Exceed 19 specifiers or 12 files per slice | Spec must fit a small model's context |
| Mark `GO` while any BLOCKER/MAJOR is open or any lint fails | The build gate must mean something |

## 6. Templates (write verbatim into `docs/plan/TEMPLATES/`)

### 6a. `subagent-brief.md`
```
ROLE: <auditor|consolidator|specifier|reviewer> — <ID and name>
You are one of several parallel agents. You cannot see the others. Write ONLY to: <output path>. Edit nothing else.
READ ONLY: <explicit list of files/dirs/grep targets>
TASK: <3–8 lines>
FORMAT: follow <template path> exactly. Every claim carries evidence (file:line / route name / test name / grep command + result).
RULES: no code changes · no invented legal values · decide, never "TBD" · if input is insufficient write "BLOCKED: <what is missing>" in your file and stop · Persian UI text is quoted exactly as in the code, never reworded.
RETURN (≤200 words): "DONE <path>" + counts + blockers. Nothing else.
```

### 6b. `audit-report.md`
```
# Audit A## — <domain>
## 1. Scope and sources read
## 2. Feature inventory
| REQ/Gap ID | Requirement (short) | Status {done|partial|not-started|blocked|deferred} | Evidence | Gap vs acceptance criteria |
## 3. Half-built artifacts (code that exists but is unwired/unused/contradicted)
| Artifact (class/file) | What exists | Why it is not connected | Complete / wire / delete? |
## 4. Defects and risks observed (NOT fixed)
## 5. Questions that need an owner/legal decision
## 6. Proposed slice boundaries (name + one line each)
```

### 6c. `slice-spec.md` (≤250 lines; the builder receives only this + contracts excerpt)
```
# S## — <name>
## 1. Goal (≤5 lines) and ledger IDs covered
## 2. Status now: existing code to KEEP / MODIFY / DELETE (paths + reason) — for new slices write "greenfield"
## 3. Scope in / out (out = explicit)
## 4. Actors and permissions (role × action matrix; permission names from 07)
## 5. Database: for each table — columns, types, PK, FKs (ON DELETE), unique, indexes, constraints; migration filenames from 07; model + factory
## 6. Rules (numbered, each testable; legal values only via rule packs)
## 7. Service API: class, method signatures, exceptions, audit actions emitted (payload fields)
## 8. FormRequests: rules + exact Persian messages; authorize()
## 9. Routes: method, URI, name, middleware, throttle, controller@method
## 10. Views and UI: files, components reused, exact Persian labels/buttons/messages, empty/error states
## 11. Audit labels (Persian) for app/Support/Audit/Map/<domain>.php
## 12. Tests: file names and the list of test method names (success, validation, 403, other-company, rule edge cases) + one wiring assertion ("proof it is connected")
## 13. Integration: Provides (signatures others may call) / Requires (from which slice, exact signatures)
## 14. Files created/modified (exact paths, ≤12 excluding tests) — must match 06_OWNERSHIP_MAP
## 15. Must NOT do (table)
## 16. Acceptance checklist (commands + expected results)
```

## 7. Acceptance checklist (the gate for BUILD)

- [ ] `docs/plan/` contains every file in §2; `00_README.md` lists the slice table (number, name, wave, ledger IDs).
- [ ] `01_FEATURE_LEDGER.md`: every REQUIREMENTS feature ID and every known gap has exactly one row; every row has evidence and a decision.
- [ ] All Step 8 lint checks pass and their output is pasted in `11`.
- [ ] No duplicate names/numbers in `07`; no file with two owners in `06`; every `Requires` has a `Provides`.
- [ ] Every service-level slice has a named wiring slice; every half-built artifact has a keep/wire/delete decision.
- [ ] Every Owner Gate states safe default + unlock condition.
- [ ] `PLAN_CHANGELOG.md` written in full; `git status` clean; `11` ends with `GO`.

## 8. Closing instruction

When Step 9 is done, stop. Do not start building. Tell the user: "Plan complete — GO/NO-GO", paste the slice table and the Owner Gates, and wait.
