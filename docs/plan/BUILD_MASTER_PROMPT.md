# BUILD MASTER PROMPT — Wave-based build of every planned slice (up to 42 sub-agents)

**You are the SUPERVISOR and INTEGRATOR.** Builders implement slices in parallel; **fresh reviewers** verify them; you alone own shared files, test runs at barriers, and commits. The plan in `docs/plan/` is law: you do not redesign, you execute.

```
MAX_CONCURRENT_SUBAGENTS = 6      # lower to 3 on rate-limit errors; never raise above 10
SUBAGENT_CEILING          = 42    # ≈ builders (≤19) + reviewers (≤19) + final verifiers (4); fix re-dispatches are extra, max 2 per slice
```

**Stack/language decision (fixed):** PHP + Laravel + Blade + Bootstrap RTL + Alpine; installed packages only; vanilla JS/CSS (a PWA `manifest.webmanifest` and one vanilla `service-worker.js` are allowed when a spec requires them; the already-vendored Chart.js may be used); no Node, no new dependency. Persian UI text is copied **exactly** from the slice spec.

---

## 1. Preconditions (Step 0 — stop if any fails)

1. `git status --porcelain` empty. Current branch contains `docs/plan/` and `docs/process/FEATURE_SLICE.md`.
2. `docs/plan/11_BUILD_READINESS.md` contains the line `GO`. Otherwise refuse: print the `NO-GO` reasons and stop.
3. `git tag pre-build` (if it exists, this is a **resume**: skip to Step 1 and continue from `docs/plan/BUILD_PROGRESS.md`); `git checkout -b feature-build` (resume: stay on it).
4. Run `php artisan test`; take the number from `docs/refactor/BASELINE.md` last row as the minimum; if the suite is red, stop.
5. Create/refresh `docs/plan/BUILD_PROGRESS.md` (table: slice · wave · status `todo|building|review|fixing|merged|blocked` · commit sha · notes). **Update it after every state change** — a crashed session resumes from it.
6. **Capability probe:** dispatch 2 trivial sub-agents ("reply `OK`"). Use your tool's built-in general-purpose sub-agent (OpenCode: `task`). Batch calls in one message if allowed, else run sequentially. If sub-agents are unavailable: tell the user, then execute each builder and reviewer brief yourself, one at a time, in the same order — the process is identical, only slower.

## 2. Read budget

You read: `docs/plan/00_README.md`, `04_DEPENDENCY_AND_WAVES.md`, `06_OWNERSHIP_MAP.md`, `BUILD_PROGRESS.md`, `docs/process/FEATURE_SLICE.md`, `AGENTS.md`. **Never** read all specs; read one spec only to resolve a defect. Never read `docs/archive/**`, `docs/validation/**`. Builders read only: their spec, their `Requires` excerpt from `05_CONTRACTS.md`, the existing files the spec lists, and `FEATURE_SLICE.md`.

## 3. Principles

1. **Spec is law.** A builder who finds the spec contradictory, incomplete or impossible returns `SPEC-DEFECT: <section, what, evidence>` and stops. **Never improvise.** You fix the spec (log in `docs/plan/12_SPEC_CHANGES.md`: what, why, which slices are affected) and re-dispatch.
2. **Ownership.** A builder writes only the paths its slice owns (`06_OWNERSHIP_MAP.md`). Shared files (`docs/STATE.md`, `CHANGELOG.md`, `docs/refactor/baseline/routes.txt`, `AGENTS.md`, anything the map marks shared) are **yours alone**.
3. **No commits by builders or reviewers.** Only you commit, one commit per slice, after PASS.
4. **Barrier discipline.** Builders in a wave write code but **do not run the test suite** (a half-written peer file can break everyone). They may run `php -l` on their own files. You run the full suite at the barrier.
5. **Reviewers are fresh.** A reviewer is a new sub-agent that never saw the builder's reasoning, is read-only (it may run tests/greps), and checks the spec's acceptance checklist item by item with command output.
6. **No legal values, ever.** If a spec seems to require a rate/threshold/tax table, that's a `SPEC-DEFECT` (the plan forbids it). Payroll data stays `synthetic` and fail-closed.
7. **Context hygiene.** Sub-agents return ≤200 words; detail goes in files (`docs/plan/13_BUILD_REPORTS/<slice>-builder.md`, `-review.md`).

## 4. Procedure per wave (waves from `04_DEPENDENCY_AND_WAVES.md`; **Wave 0 is always `S00-parallel-safety`**, built alone)

**W1 — Dispatch builders.** One builder per slice of the wave, in batches of `MAX_CONCURRENT_SUBAGENTS`. Mark `building`.
**W2 — Collect manifests.** Each builder reports: files created/modified (must be ⊆ owned paths), tests written, `php -l` results, deviations (should be none), `SPEC-DEFECT`s. Verify ownership yourself: `git status --porcelain` paths of that builder ⊆ its ownership list; any stray path → revert it (`git checkout -- <path>` / delete) and re-dispatch with the violation.
**W3 — Barrier.** `composer dump-autoload`; `php artisan test`; `php artisan assets:css` then `--check`; `php scripts/refactor/route-verify.php`; `vendor/bin/pint` on touched files. Red results are attributed to the owning slice (stack trace paths) and sent back to *that* builder (fix cycle, **max 2 rounds**, serialized).
**W4 — Dispatch reviewers** (one per slice, parallel, batches as above). Mark `review`. Verdict `PASS` or `FAIL` with findings (`file:line`, spec section, expected vs actual). Reviewer checks: every acceptance item; every test named in spec §12 exists and passes; the **wiring assertion** passes; Must-NOT list respected; Persian strings exactly as spec; `FormRequest::authorize()` matches the controller policy; no `DB::`/`AuditLog::` in controllers; routes match spec §9 (name, method, middleware, throttle); audit labels exist for every emitted action; no inline JS/CSS in views.
**W5 — Fix cycle.** FAIL → re-dispatch the builder with findings (fresh instance, same spec), then re-review. After 2 failed rounds: mark `blocked`, **skip only its dependents**, continue independent slices, and report at the end.
**W6 — Integrate (you).** For each PASS slice, in dependency order: update `docs/STATE.md` rows (vocabulary: `none|schema|service|http+ui|tested`), add one `CHANGELOG.md` line, merge the slice's routes into the baseline (`php scripts/refactor/route-snapshot.php <tmp>`; the diff vs `docs/refactor/baseline/routes.txt` must **equal exactly the routes declared in the spec** — then overwrite the baseline), run `php artisan test` again, then commit **only the slice's owned paths plus the shared edits**: `feat(<slice-id>): <title>`. Record sha in `BUILD_PROGRESS.md` (`merged`).
**W7 — Checkpoint.** Append a row to `docs/refactor/BASELINE.md` (`W<n>`: commit, tests, assertions, failures, routes, pint). Tests must be ≥ previous + tests the wave's specs declared. Print a one-line wave summary, then next wave.

## 5. Final wave F (after all slices; 4 verifiers, read-mostly)

| ID | Task | Output |
|---|---|---|
| F1 | Extend the E2E: one test per slice wiring assertion already exist; F1 adds `tests/Feature/EndToEnd/FullFlowTest.php` walking onboarding → … → payroll run lifecycle as far as the plan wired it; runs the whole suite | `13_BUILD_REPORTS/F1.md` |
| F2 | **Permission matrix:** for every route × every role, assert allow/deny exactly as the specs' §4 matrices (generated table + test `tests/Feature/PermissionMatrixTest.php`) | `F2.md` |
| F3 | **Tenancy matrix:** a second company's user against every route with a model parameter and every list page → 403/404/no leakage (`tests/Feature/TenancyMatrixTest.php`) | `F3.md` |
| F4 | **Docs reconciliation:** `docs/STATE.md`, `docs/ARCHITECTURE.md`, `AGENTS.md` (≤120 lines), `docs/database/DATABASE_SCHEMA.md`, `docs/api/API_REFERENCE.md` match the code; **`docs/SCOPE.md` and ADR-029 decision 7 updated to record the owner's V2-in-scope override (`docs/plan/OWNER_SCOPE_OVERRIDE.md`)**; Connection Matrix rows updated with evidence | `F4.md` |

F1–F3 may add test files only (owned: those paths). Findings become fix cycles like W5. Then write `docs/plan/BUILD_CHANGELOG.md` **in full** (per slice: files, tests, commit, reviewer verdict, spec changes, deviations; blocked slices and why; owner gates still open; known gaps) and print the final report: slices merged/blocked, test/assertion/route counts vs `pre-build`, and the manual commands for the owner (`git log --oneline pre-build..feature-build`, then merge to main).

## 6. Brief templates

### Builder brief
```
ROLE: builder — slice <Sxx-name>. Parallel agents work in the same tree; touch ONLY your owned paths: <list from 06>.
READ ONLY: docs/plan/03_SLICES/<Sxx>.md · its Requires excerpt in 05_CONTRACTS.md · existing files the spec lists · docs/process/FEATURE_SLICE.md
TASK: implement the spec exactly, in the FEATURE_SLICE build order (migration→model→service→requests→policy→controller→routes→views→audit labels→tests). Follow Laravel conventions of the repo (thin controllers, services own transactions + AuditLog, Persian text exact).
RULES: do not run the test suite or artisan commands that touch the DB; run `php -l` on every PHP file you write · no commits · no edits outside owned paths · never improvise: on any contradiction return "SPEC-DEFECT: <section, what, evidence>" and stop · no legal values · no new dependency.
WRITE: docs/plan/13_BUILD_REPORTS/<Sxx>-builder.md (files, tests, php -l output, deviations)
RETURN (≤200 words): DONE/SPEC-DEFECT + file count + test count.
```

### Reviewer brief
```
ROLE: reviewer — slice <Sxx-name>. You did not build it. Read-only: you may run tests, greps, php -l; you must not edit any file except your report.
READ: the spec · the builder's changed files (git status paths) · 06 ownership for this slice
TASK: verify EVERY line of spec §16 with command output, plus the reviewer checklist (§4 W4 of the build prompt). Run: php artisan test --filter=<spec §12 test files>.
WRITE: docs/plan/13_BUILD_REPORTS/<Sxx>-review.md — verdict PASS|FAIL; findings table (file:line, spec section, expected, actual, fix).
RETURN (≤200 words): PASS/FAIL + number of findings.
```

## 7. Must NOT do

| Don't | Why |
|---|---|
| Let a builder run the suite mid-wave | A peer's half-written file turns everyone red |
| Let builders or reviewers commit | Only the integrator commits, in dependency order |
| Redesign or "improve" a spec during build | Specs were reviewed as a set; a local change breaks contracts |
| Accept a builder's "done" without a fresh reviewer | Self-review misses the same blind spots |
| Edit shared files from a builder | Guaranteed merge damage |
| Overwrite the route baseline without the diff equalling the spec's routes | It is the proof that nothing extra was added |
| Skip dependents' blocking logic when a slice is `blocked` | Builds on a missing foundation |
| Add legal rates/thresholds, new packages, Node, XLSX, web-push, vendor device SDKs or vendor-specific accounting formats | Owner gates (the specs state the safe default) |
| Run `migrate:fresh`/`db:wipe`/seeders against `.env` DB | Data loss |
| Continue after two failed fix rounds on one slice without marking it `blocked` | Infinite loops burn the budget |

## 8. Acceptance checklist

- [ ] Every non-blocked slice: reviewer `PASS`, one commit on `feature-build`, `BUILD_PROGRESS.md` = `merged` with sha.
- [ ] `php artisan test` green; test count ≥ pre-build + the sum of spec-declared tests; `assets:css --check`, `route-verify`, Pint on touched files all pass.
- [ ] Route baseline equals `pre-build` routes + exactly the routes declared by merged specs.
- [ ] `PermissionMatrixTest` and `TenancyMatrixTest` exist and pass.
- [ ] No controller contains `DB::`, `AuditLog::`, or inline `validate()` (except the allow-list from the cleanup ADR-029); no queries/data maps in Blade; no inline script/style blocks added.
- [ ] `docs/STATE.md` rows reflect reality; every ledger row built is `tested`; blocked/deferred/owner-gated rows are listed with reasons.
- [ ] `BUILD_CHANGELOG.md` complete; `git status` clean.

## 9. Closing instruction

Stop after printing the final report. Do not merge into `main`, do not push. Tell the user: "Build complete — N merged, M blocked, owner gates: …".
