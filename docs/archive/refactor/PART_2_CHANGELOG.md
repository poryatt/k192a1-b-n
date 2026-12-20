# Part 2 — Changelog (Docs Diet & Agent-Context Reset)

Prompt: `PART_2_DOCS_DIET.md`. Date run: 2026-12-18. Branch: `main` (owner override; no `cleanup` branch).
Result: the repository's history docs live under `docs/archive/`, startup context is one short `AGENTS.md` plus `README.md`, status is one file (`docs/STATE.md`), scope is one file (`docs/SCOPE.md`), and decisions are indexed in `docs/decisions/README.md`. No PHP, Blade, JS, CSS, migrations, `.env`, `composer.lock`, or tests were changed.

## Outcome

- All 7 numbered steps + Step 8 verification completed; one commit per step:

| Step | Commit | Message |
|---|---|---|
| 1 | `7cc68b7` | `refactor(part2): archive moves` |
| 2 | `28bb9c3` | `refactor(part2): move product and design docs` |
| 3 | `6f3e8d2` | `refactor(part2): write scope` |
| 4 | `9b31a41` | `refactor(part2): write state` |
| 5 | `014205f` | `refactor(part2): decisions record` |
| 6 | `5f4b3f9` | `refactor(part2): rewrite agents` |
| 7 | `480557e` | `refactor(part2): rewrite readme` |
| 8 | this commit | `refactor(part2): verify and checkpoint` (adds `BASELINE.md` row C + this changelog) |

- Checkpoint C (code state `480557e`, docs-only change; code unchanged since `4fb7e98`): **276 tests · 1901 assertions · 1 failure · 1 skipped · 83 routes · Pint fail (same 1 file)**.
- Tests equal Checkpoint B exactly; no test was weakened, skipped, or deleted.
- `git log --follow` on `docs/archive/root/FINAL_REPORT_FA.md` shows history through the move (`7cc68b7 refactor(part2): archive moves`, then pre-move `81cc41c docs: establish validated project baseline and handoff`).

## Files moved (via `git mv` only)

### Step 1 archive moves — 58 tracked files (59 changed incl. new archive README)

Root documents → `docs/archive/root/`:

- `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` → `docs/archive/root/AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`
- `ENVIRONMENT_SETUP_REPORT.md` → `docs/archive/root/ENVIRONMENT_SETUP_REPORT.md`
- `FINAL_REPORT_FA.md` → `docs/archive/root/FINAL_REPORT_FA.md`
- `Motion Design Engineering .txt` → `docs/archive/root/motion-design-engineering.txt`
- `OPENCODE_MASTER_PROMPT_HRM.md` → `docs/archive/root/OPENCODE_MASTER_PROMPT_HRM.md`
- `PHASE1_STATUS_AND_NEXT_ACTIONS.txt` → `docs/archive/root/PHASE1_STATUS_AND_NEXT_ACTIONS.txt`
- `PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md` → `docs/archive/root/PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md`

`docs/handoff/` → `docs/archive/handoff/`:

- `docs/handoff/COMPLETED_TASKS.md` → `docs/archive/handoff/COMPLETED_TASKS.md`
- `docs/handoff/CURRENT_STATE.md` → `docs/archive/handoff/CURRENT_STATE.md`
- `docs/handoff/KNOWN_ISSUES.md` → `docs/archive/handoff/KNOWN_ISSUES.md`
- `docs/handoff/NEXT_STEPS.md` → `docs/archive/handoff/NEXT_STEPS.md`
- `docs/handoff/PHASE0_COMPLETION.md` → `docs/archive/handoff/PHASE0_COMPLETION.md`
- `docs/handoff/PHASE0_COMPLETION_TEMPLATE.md` → `docs/archive/handoff/PHASE0_COMPLETION_TEMPLATE.md`
- `docs/handoff/PHASE1_STATUS_2026-12-13_EN.txt` → `docs/archive/handoff/PHASE1_STATUS_2026-12-13_EN.txt`

`spliter/` → `docs/archive/spliter/` (37 files):

- `spliter/CONFLICT_MAP.md` → `docs/archive/spliter/CONFLICT_MAP.md`
- `spliter/DEPENDENCY_GRAPH.md` → `docs/archive/spliter/DEPENDENCY_GRAPH.md`
- `spliter/MASTER_PLAN.md` → `docs/archive/spliter/MASTER_PLAN.md`
- `spliter/MERGE_PROTOCOL.md` → `docs/archive/spliter/MERGE_PROTOCOL.md`
- `spliter/README.md` → `docs/archive/spliter/README.md`
- `spliter/STATUS.md` → `docs/archive/spliter/STATUS.md`
- `spliter/lanes/L0.md` → `docs/archive/spliter/lanes/L0.md`
- `spliter/lanes/L1.md` → `docs/archive/spliter/lanes/L1.md`
- `spliter/lanes/L2.md` → `docs/archive/spliter/lanes/L2.md`
- `spliter/lanes/L3.md` → `docs/archive/spliter/lanes/L3.md`
- `spliter/lanes/L4.md` → `docs/archive/spliter/lanes/L4.md`
- `spliter/lanes/L5.md` → `docs/archive/spliter/lanes/L5.md`
- `spliter/lanes/L6.md` → `docs/archive/spliter/lanes/L6.md`
- `spliter/lanes/L7.md` → `docs/archive/spliter/lanes/L7.md`
- `spliter/notes/DASHBOARD-PROGRESS.md` → `docs/archive/spliter/notes/DASHBOARD-PROGRESS.md`
- `spliter/notes/TEMPLATE.md` → `docs/archive/spliter/notes/TEMPLATE.md`
- `spliter/notes/W0-A-01.md` → `docs/archive/spliter/notes/W0-A-01.md`
- `spliter/notes/W0-E-03.md` → `docs/archive/spliter/notes/W0-E-03.md`
- `spliter/notes/W0-E-04.md` → `docs/archive/spliter/notes/W0-E-04.md`
- `spliter/notes/W0-L0-01.md` → `docs/archive/spliter/notes/W0-L0-01.md`
- `spliter/notes/W1-CONTRACTS-02.md` → `docs/archive/spliter/notes/W1-CONTRACTS-02.md`
- `spliter/notes/W1-HOLIDAY-01.md` → `docs/archive/spliter/notes/W1-HOLIDAY-01.md`
- `spliter/notes/W1-IMPORT-01.md` → `docs/archive/spliter/notes/W1-IMPORT-01.md`
- `spliter/notes/W1-IMPORT-03.md` → `docs/archive/spliter/notes/W1-IMPORT-03.md`
- `spliter/notes/W1-LEAVE-01.md` → `docs/archive/spliter/notes/W1-LEAVE-01.md`
- `spliter/notes/W1-PEOPLE-01.md` → `docs/archive/spliter/notes/W1-PEOPLE-01.md`
- `spliter/notes/W1-RULES-01.md` → `docs/archive/spliter/notes/W1-RULES-01.md`
- `spliter/notes/W2-PAY-01.md` → `docs/archive/spliter/notes/W2-PAY-01.md`
- `spliter/notes/W2-PAY-04.md` → `docs/archive/spliter/notes/W2-PAY-04.md`
- `spliter/notes/W2-PAY-08.md` → `docs/archive/spliter/notes/W2-PAY-08.md`
- `spliter/requests/TEMPLATE.md` → `docs/archive/spliter/requests/TEMPLATE.md`
- `spliter/waves/W0.md` → `docs/archive/spliter/waves/W0.md`
- `spliter/waves/W1.md` → `docs/archive/spliter/waves/W1.md`
- `spliter/waves/W2.md` → `docs/archive/spliter/waves/W2.md`
- `spliter/waves/W3.md` → `docs/archive/spliter/waves/W3.md`
- `spliter/waves/W4.md` → `docs/archive/spliter/waves/W4.md`
- `spliter/waves/W5.md` → `docs/archive/spliter/waves/W5.md`

`docs/plans/` → `docs/archive/plans/`:

- `docs/plans/IMPLEMENTATION_PLAN.md` → `docs/archive/plans/IMPLEMENTATION_PLAN.md`
- `docs/plans/ROADMAP.md` → `docs/archive/plans/ROADMAP.md`

Skills report and manifest → `docs/archive/skills/`:

- `docs/SKILLS_REPORT.md` → `docs/archive/skills/SKILLS_REPORT.md`
- `docs/skills/SKILLS_MANIFEST.tsv` → `docs/archive/skills/SKILLS_MANIFEST.tsv`

Misc docs → `docs/archive/misc/`:

- `docs/ARCHITECTURE_OVERVIEW.html` → `docs/archive/misc/ARCHITECTURE_OVERVIEW.html`
- `docs/INFRASTRUCTURE_ASSESSMENT_2026-12-13.md` → `docs/archive/misc/INFRASTRUCTURE_ASSESSMENT_2026-12-13.md`
- `docs/PROJECT_OVERVIEW.md` → `docs/archive/misc/PROJECT_OVERVIEW.md`

### Step 2 product/design moves

- `PRODUCT.md` → `docs/PRODUCT.md`
- `DESIGN.md` → `docs/DESIGN.md`

## Files created

- `docs/archive/README.md` (3 lines, 87 B): "Archived. Links inside may be stale. Read only if a task names a file here."
- `docs/SCOPE.md` (48 lines, 2,021 B): unchanged product definition; F01–F18 MVP names, F19–F24 V2 names, non-goals.
- `docs/STATE.md` (62 lines, 6,636 B): header with date `2026-12-18`, commit at writing `6f3e8d2`, pointer that numbers live in `docs/refactor/BASELINE.md`; status table for F01–F18 plus Authentication, User admin, Audit log, Company calendar, Leave, Payroll mechanism; 10 known open gaps. All 24 rows have route/class/test evidence derived from code; statuses use only `none`, `schema`, `service`, `tested` (no `http+ui` rows needed).
- `docs/decisions/README.md` (35 lines, 6,893 B): index of ADR-001–028 (title, status, one-line decision from the first 15 lines) with an added row for ADR-029.
- `docs/decisions/ADR-029-cleanup-structure.md` (34 lines, 3,652 B): Status Accepted ("implemented in cleanup Parts 3–7"), Context and Consequences written for this cleanup, and all 8 decisions copied verbatim from the prompt.
- `docs/refactor/PART_2_CHANGELOG.md`: this file.

## Files rewritten / edited

- **`AGENTS.md`** — rewritten from 447 lines / 24,381 B to 75 lines / 5,630 B. Why: old file forced reading ~300 KB of reports/prompts/handoff/plan and included skill/tool-install directives; new file has (1) product summary, (2) stack/versions from `composer.json`, (3) verified commands, (4) current structure map, (5) conventions, (6) do-not-read list, (7) docs map, (8) definition of done, (9) feature-slice reference for Part 8. No skill-loading, MCP, or tool-install instructions.
- **`README.md`** — rewritten from 171 lines / 15,034 B to 65 lines / 3,675 B. Why: old README duplicated stale status and had 23 links to moved files. New README gives what the product is, requirements (PHP 8.4+, bcmath, Composer, MySQL 8.4 target / SQLite tests, no Node/Vite), Laragon/XAMPP setup (`.env`, `key:generate`, `migrate --seed` on a throw-away local database only), names `database/seeders/DemoDataSeeder.php` as the demo-credential source without printing any password, test/style commands, and a link to `docs/STATE.md`.
- **`docs/ARCHITECTURE.md`** — prepended the required line `> Superseded in part by ADR-029 (folder structure). Rewritten in cleanup Part 7.` and updated its `handoff/CURRENT_STATE.md` link to `archive/handoff/CURRENT_STATE.md` (file moved).
- **`docs/DESIGN.md`** — fixed relative link `docs/TYPOGRAPHY.md` → `TYPOGRAPHY.md` (broken after the file moved into `docs/`).
- **`docs/decisions/ADR-001-modular-monolith.md`** — prepended the same required ADR-029 banner line.
- **ADR link-only updates** — `ADR-011` (`../INFRASTRUCTURE_ASSESSMENT_2026-12-13.md` → `../archive/misc/...`), `ADR-014`, `ADR-020`, `ADR-021`, `ADR-022`, `ADR-023` (`../../DESIGN.md` → `../DESIGN.md`), `ADR-016`, `ADR-017`, `ADR-018` (`../plans/IMPLEMENTATION_PLAN.md` → `../archive/plans/...`), `ADR-019` (`../handoff/CURRENT_STATE.md` and `../handoff/KNOWN_ISSUES.md` → `../archive/handoff/...`). Only relative link targets/labels changed; decision text intact. See Deviations.
- **`docs/refactor/BASELINE.md`** — history line updated, Checkpoint C row appended, and a Checkpoint C note added.

## Before/after startup context size

Measured with `git cat-file -s` at pre-Part-2 commit `28b3544` for old files and `Get-Item .Length` for new files.

| Set | Bytes |
|---|---|
| Old: `AGENTS.md` | 24,381 |
| Old: `FINAL_REPORT_FA.md` | 135,074 |
| Old: `OPENCODE_MASTER_PROMPT_HRM.md` | 22,421 |
| Old: `docs/handoff/**` (7 files) | 231,257 |
| Old: `PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md` | 73,256 |
| **Old startup set total** | **486,389 (~475 KiB)** |
| New: `AGENTS.md` | 5,630 |
| New: `README.md` | 3,675 |
| **New startup set total** | **9,305 (~9.1 KiB)** |
| New plus `docs/STATE.md` | 15,941 (~15.6 KiB) |

- Reduction of the prompt's comparison set: 486,389 → 9,305 B = 477,084 B fewer (**98.1%**); counting `docs/STATE.md` too: 470,448 B fewer (**96.7%**).
- Alternative old set using `docs/plans/IMPLEMENTATION_PLAN.md` (20,476 B) + `docs/plans/ROADMAP.md` (6,780 B) instead of the root plan: 440,389 B. Old instructions also named `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` (59,579 B) and `CHANGELOG.md` (52,405 B), not included in the table above.
- Old `README.md` was 15,034 B; new is 3,675 B.

## Verification (Step 8)

| Check | Result |
|---|---|
| `README.md` / `AGENTS.md` line counts | 65 / 75 (both ≤120) |
| Combined size `README.md` + `AGENTS.md` | 9,305 B (≤14 KB) |
| `docs/STATE.md` length | 62 lines (≤200) |
| Status vocabulary in `docs/STATE.md` | 24 rows; only `none`, `schema`, `service`, `tested`; every row has evidence |
| Root `.md`/`.txt` files | `AGENTS.md`, `CHANGELOG.md`, `README.md` only |
| Markdown link check (README, AGENTS, `docs/**` excluding `docs/archive/**` and `docs/validation/**`) | **0 broken links** across 52 files (was 36 after moves: 23 README + 13 other active docs) |
| `git log --follow docs/archive/root/FINAL_REPORT_FA.md` | Shows `7cc68b7` move commit and pre-move `81cc41c` history |
| Forbidden reference grep (`app resources routes tests scripts config`) | 8 hits, all in `app/Support/PrototypeProgress*` (listed below) |
| Route snapshot | 83 routes, byte-identical to `docs/refactor/baseline/routes.txt` |
| `php artisan test` | 276 tests / 274 passed / 1 failure / 1 skipped / 1901 assertions = Checkpoint B counts |
| `vendor/bin/pint --test` | exit 1 on `scripts/refactor/route-snapshot.php` only (`blank_line_after_opening_tag`); unchanged from B, recorded only |

### Forbidden-reference hits (all in `app/Support/PrototypeProgress*`, to be removed in Part 3)

- `app/Support/PrototypeProgress.php:36`
- `app/Support/PrototypeProgress/WaveZero.php:6`
- `app/Support/PrototypeProgress/WaveTwo.php:6`
- `app/Support/PrototypeProgress/WaveThree.php:6`
- `app/Support/PrototypeProgress/WaveOne.php:6`
- `app/Support/PrototypeProgress/WaveFour.php:6`
- `app/Support/PrototypeProgress/WaveFive.php:6`
- `app/Support/PrototypeProgress/Features.php:6`

No hits elsewhere in `app`, `resources`, `routes`, `tests`, `scripts`, or `config`.

## Per-step test runs

Every step ran `& 'C:\tools\php84\php.exe' artisan test` (SQLite `:memory:`; `.env` database untouched). The exit code was 1 every time solely because of the pre-existing baseline failure `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` at `tests/Feature/LeaveTest.php:506`.

| After | Tests | Passed | Failed | Skipped | Assertions | Duration ms |
|---|---|---|---|---|---|---|
| Step 1 `7cc68b7` | 276 | 274 | 1 | 1 | 1901 | 221,419 |
| Step 2 `28bb9c3` | 276 | 274 | 1 | 1 | 1901 | 108,324 |
| Step 3 `6f3e8d2` | 276 | 274 | 1 | 1 | 1901 | 104,088 |
| Step 4 `9b31a41` | 276 | 274 | 1 | 1 | 1901 | 100,672 |
| Step 5 `014205f` | 276 | 274 | 1 | 1 | 1901 | 100,225 |
| Step 6 `5f4b3f9` | 276 | 274 | 1 | 1 | 1901 | 103,113 |
| Step 7 `480557e` | 276 | 274 | 1 | 1 | 1901 | 104,359 |
| Step 8 verification | 276 | 274 | 1 | 1 | 1901 | 111,372 |

The skipped test is the same explicit `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (`markTestSkipped`, deferred to W2-PAY-05), not a new skip.

## Deviations

1. **Branch:** all Part 2 work was committed directly on `main`, not on a `cleanup` branch, per the owner's earlier instruction ("make it main not on branche"). No `cleanup` branch exists; nothing was pushed.
2. **ADR link updates:** the prompt says not to edit ADR bodies except the ADR-001 banner, but the acceptance checklist requires no broken links in active docs after the moves. To satisfy both as closely as possible, 11 relative link targets across 10 ADR files (`011, 014, 016, 017, 018, 019, 020, 021, 022, 023`) were updated to the moved locations; no decision/rationale prose changed. ADR-001 received only the required banner.
3. **README demo credentials:** only the seeder file name (`database/seeders/DemoDataSeeder.php`) is given; the demo password is not printed anywhere in the new README or this changelog.
4. **Test exit status:** `php artisan test` still exits 1 due to the known `LeaveTest` baseline failure; counts are equal to Checkpoint B (276 / 1901 / 1 failure / 1 skipped), and no test was weakened or removed.
5. **PHP binary:** every PHP/artisan/Pint command used `C:\tools\php84\php.exe` (8.4.29), because default `php` on PATH is 8.0.30 and is rejected by the vendor platform check. No `.env` or PATH change was made.
6. **Decision index scope:** `docs/decisions/README.md` indexes ADR-001–028 as required and also includes a row for the new ADR-029.
7. **Worktree state:** no `git mv` history was rewritten; all 60 moves are recorded as renames in the commits above.

## Open issues

- Known baseline failure `Tests\Feature\LeaveTest::test_hr_can_create_owner_can_decide_and_accountant_is_read_only` (`tests/Feature/LeaveTest.php:506`) remains red (not introduced or fixed in Part 2).
- `vendor/bin/pint --test` still fails on `scripts/refactor/route-snapshot.php` (`blank_line_after_opening_tag`); recorded only in Parts 1 and 2.
- `app/Support/PrototypeProgress*` still contains hard-coded status text and references to archived `spliter/` and `docs/handoff/` (the 8 hits above); Part 3 removes it.
- `docs/ARCHITECTURE.md` is only banner-updated and still links to archived handoff state; its rewrite is planned for Part 7.
- `AGENTS.md` and ADR-029 reference `docs/process/FEATURE_SLICE.md` (added in Part 8); the file does not exist yet.
- ADR-029 decisions 2–4 describe later cleanup parts (thin controllers/View Composers, CSS sources + `php artisan assets:css`); `resources/css/` and `assets:css` do not exist yet.
- Links inside `docs/archive/**` may be stale by design; `docs/archive/README.md` warns readers.
- Remote `lane/*` branches from Part 1 still exist until the owner runs the manual delete commands recorded in `docs/refactor/PART_1_CHANGELOG.md`; nothing was pushed.
- `CHANGELOG.md` was left untouched and was not read in full (append-only rule).
