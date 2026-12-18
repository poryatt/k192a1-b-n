# Spliter — Parallel Execution Plan

**Product:** «کابین حقوق و بیمه ۱۴۰۵»
**Baseline:** `9234271` · 106 tests / 674 assertions · all G1–G6 gates open
**Created:** 2026-12-15
**Name:** `spliter/` is kept exactly as the owner requested.

---

## 1. Why this folder exists

One agent doing every remaining task in one session is slow and loses context.
This folder splits the remaining work into small tasks that a fresh session can
execute cold, with explicit ownership, dependencies, acceptance criteria and
merge rules.

It is a **planning and coordination surface**. It does not replace:

- `AGENTS.md` — repository rules and definition of done.
- `FINAL_REPORT_FA.md` — product blueprint and MVP/V2 boundaries.
- `OPENCODE_MASTER_PROMPT_HRM.md` — engineering workflow.
- `docs/handoff/CURRENT_STATE.md` — what actually exists today.

---

## 2. What parallel work can and cannot do

### Hardware reality (measured 2026-12-15)

| Resource | Value |
|---|---|
| CPU | 2 vCPU |
| RAM | 2.9 GB total, ~1 GB available |
| Disk | 6.8 GB root, 2.3 GB free |
| PHP | 8.4.28, no `zip`, no `gd` |
| Database | MariaDB 11.8.10 (not MySQL 8.4) |
| Browser | Chromium 158, no Playwright package |

### Recommended concurrency

- **2 coding sessions maximum** (separate git worktrees).
- **1 read-only session** (audit, docs reconciliation, validation prep).
- **1 integrator** (merge, full suite, MariaDB, browser, handoff).
- Browser checks and MariaDB full-suite runs are **single-writer** resources.

### Why not 8 agents

- Every new feature touches a few shared files (routes, permissions, audit map,
  navigation). More writers means more merge conflicts.
- The VM has 2 vCPU and ~1 GB free RAM. Three concurrent `php artisan test` runs
  plus Chromium will swap or fail.
- A merge conflict costs more than the time saved by a third writer.

**Realistic speed-up: 2–3×, not 8×.** The plan is designed for that.

---

## 3. Lanes

| Lane | Role | Owns |
|---|---|---|
| **L0** | Planner / Integrator | `spliter/`, `docs/handoff/`, `CHANGELOG.md`, `composer.json/lock`, merge order, final verification |
| **L1** | Feature Builder (vertical) | One feature end-to-end: migration, model, service, controller, request, policy, route module, view, tests |
| **L2** | UI / UX | `resources/views/layouts`, `partials`, `components`, `public/css`, UI polish, a11y fixes, print CSS |
| **L3** | Data / DB | Schema review, migration hygiene, synthetic seeders, MariaDB evidence, query performance |
| **L4** | QA / Verification | Read-only audits, browser harness, security/a11y/performance evidence, regression checks |
| **L5** | Docs / ADR | `docs/decisions`, `docs/plans`, `docs/REQUIREMENTS.md`, schema/API/security/UI docs |
| **L6** | Environment / Infra | Apache, PHP, MariaDB/MySQL, backups, restore drills, reboot, fresh-machine rehearsal |
| **L7** | Validation / Business | Interviews, pilots, accountants, rule-source register, gate evidence |

A **feature task** is executed by one L1 session end-to-end. L2/L3/L4 are
consulted or verify afterwards. This avoids the handoff cost of splitting one
feature across four specialist sessions.

---

## 4. Task lifecycle

```
todo → ready → wip → review → merged
                  ↘ blocked
```

- `ready` means all dependencies are merged and the task card is complete.
- `wip` means a session owns it; update `spliter/STATUS.md` before starting.
- `review` means the branch is pushed and waiting for L0 integration.
- `merged` means L0 ran the integration checks and updated handoff docs.
- `blocked` means a gate, host, decision or dependency is missing.

Only **one session** may own a task at a time.

---

## 5. Start a session

1. Read, in this order:
   - `AGENTS.md`
   - `spliter/README.md` (this file)
   - `spliter/lanes/<your-lane>.md`
   - `spliter/waves/<wave>.md` and your task card
   - `docs/handoff/CURRENT_STATE.md`
   - `docs/handoff/KNOWN_ISSUES.md`
   - `FINAL_REPORT_FA.md` (the sections relevant to the feature)
2. Pick a task whose status is `ready` in `spliter/STATUS.md`.
3. Create a worktree and branch (see below).
4. Load only the skills listed in the task card.
5. Follow TDD: failing test first, then minimal implementation.
6. Run the task's scoped checks, then the full suite if feasible.
7. Write `spliter/notes/<TASK-ID>.md`.
8. Commit on your branch and hand it to L0.

### Worktree commands

```sh
# from /home/project
git worktree add /home/worktrees/<task-id> -b lane/<task-id> main
cd /home/worktrees/<task-id>
composer install --no-interaction --prefer-dist
cp /home/project/.env .env
```

- `vendor/` is ~78 MB per worktree. Keep at most **two** worktrees at a time.
- Tests use SQLite `:memory:` by default, so they are parallel-safe.
- For browser work, use a dedicated database and port:
  ```sh
  DB_DATABASE=kabin_lane_<task> php artisan migrate:fresh --seed
  DB_DATABASE=kabin_lane_<task> php artisan serve --port=8081
  ```
- Remove the worktree after merge:
  ```sh
  git worktree remove /home/worktrees/<task-id>
  ```

---

## 6. Session prompt template

Copy this into a new session and replace the placeholders:

```text
You are working in /home/worktrees/<task-id> on task <TASK-ID> from spliter/.

Read AGENTS.md, FINAL_REPORT_FA.md, OPENCODE_MASTER_PROMPT_HRM.md,
spliter/README.md, spliter/lanes/<lane>.md, spliter/waves/<wave>.md and the
task card for <TASK-ID>.

Rules:
- Own only the paths listed in the task card. Do not edit forbidden/shared files.
- Follow TDD: write the failing test first, run it, then implement.
- Do not invent legal, tax, insurance, labor, shift, overtime or night-pay values.
- Do not use real employee data. Synthetic data only.
- Do not claim MySQL 8.4 evidence from MariaDB.
- Do not run destructive commands, reset git history or overwrite user work.
- Use only skills that are actually installed and load them explicitly.

Steps:
1. Confirm the task is `ready` in spliter/STATUS.md; mark it `wip`.
2. Write the failing test(s) named in the card and capture the RED output.
3. Implement the smallest coherent slice.
4. Run: php artisan test --filter=<TestName>
5. Run: vendor/bin/pint --test
6. If the task touches schema or shared behavior, run the full suite.
7. Write spliter/notes/<TASK-ID>.md with commands, results, docs deltas and risks.
8. Commit: feat(<area>): <title> [<TASK-ID>]
9. Hand the branch to L0; do not merge it yourself.
```

---

## 7. Non-negotiables

- **Gates stay open.** W1–W3 build *mechanism* with synthetic values. They do not
  close G1–G6 and must never be described as production-ready.
- **No invented legal values.** Rates, ceilings, brackets, exemptions, holidays,
  workweek, overtime, night pay and penalties come from an authoritative source
  and accountant review (G4). Until then they are `unresolved` or `synthetic`.
- **No real PII.** Synthetic employees only.
- **No MySQL 8.4 claim.** MariaDB 11.8.10 is not parity.
- **No unapproved dependency.** `composer require`, npm installs, system packages
  and infrastructure changes need an explicit task and owner approval.
- **No destructive commands.** No `migrate:fresh` on a database another session
  is using, no `git reset --hard`, no force-push to `main`.
- **No silent test weakening.** Do not delete or skip a failing test to go green.
- **Skills honesty.** Never claim a skill was loaded or run unless it was.
- **Docs move with code.** Every task writes a note with doc deltas; L5/L0
  integrates them. Do not leave `CURRENT_STATE.md` lying.

---

## 8. Definition of done (per task)

A task is done only when:

- The failing test was observed RED for the intended reason.
- The test is GREEN and the scoped suite passes.
- The full suite passes (or the note explains exactly what could not run).
- `vendor/bin/pint --test` passes.
- New/changed behavior is authorized server-side (policy/permission).
- Tenant scope and audit behavior are covered where relevant.
- Persian messages and RTL UI are checked where relevant.
- `spliter/notes/<TASK-ID>.md` exists with commands and results.
- The commit contains only task-owned files.
- `spliter/STATUS.md` is updated.
- No secrets, real PII or legal values were added.

---

## 9. Folder map

```text
spliter/
├── README.md                  # this file
├── MASTER_PLAN.md             # phases → waves → task index
├── DEPENDENCY_GRAPH.md        # what can run in parallel
├── CONFLICT_MAP.md            # file ownership, migration slots, runtime locks
├── MERGE_PROTOCOL.md          # branch, note, integration, rollback
├── STATUS.md                  # live tracker
├── lanes/                     # L0–L7 role contracts
├── waves/                     # W0–W5 task cards
├── notes/                     # per-task evidence written by sessions
└── requests/                  # cross-lane change requests
```

---

## 10. First sessions to launch

Do these in order:

1. **L0:** `W0-L0-01` — pre-wire route/policy/audit extension points. This
   unblocks safe parallel feature work.
2. **L4 or L2:** `W0-E-01` accessibility audit or `W0-D-01` UI inventory
   (read-only, can run alongside).
3. **L3:** `W0-A-01` synthetic 250-employee seeder, or **L4:** `W0-E-04` CDP
   harness, once W0-L0-01 is merged.
4. **L6:** `W0-G-01`/`W0-G-02` environment evidence and backup drill (read-only /
   isolated scripts).
5. **L7:** `W0-H-01`/`W0-H-02` validation launch and rule-source register (human,
   no code; the long pole for G4).

After W0-L0-01 merges, start **W1-RULES-01 ∥ W1-HOLIDAY-01**. Then
**W1-LEAVE-01** (needs holidays), **W1-RULES-02** and **W1-IMPORT-01**, two at a
time.

Do **not** launch W2 payroll work until W1 rule-pack and attendance totals are
merged. Do **not** launch W5 before G1/G2/G4.
