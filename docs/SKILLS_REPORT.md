# Skill Discovery and Installation Report

**Date:** 2026-12-13  
**Reconciled:** 2026-12-13 against exact upstream commits and full-tree hashes  
**Primary repository inspected:** <https://github.com/sickn33/agentic-awesome-skills>  
**Install root:** `/root/.agents/skills` (the environment's `~/.agents/skills`, already discovered by OpenCode)  
**Result:** 26 project-relevant AAS skills installed; 4 pre-existing external skills preserved; total 30  
**Operational entry point:** [`../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md)  
**Integrity manifest:** [`skills/SKILLS_MANIFEST.tsv`](skills/SKILLS_MANIFEST.tsv)

> **Fresh-container note (2026-12-13):** the current container began without the installed skills. All 30 were reinstalled from the same pinned commits and the manifest passes (`manifest verified: 30 skills`; all frontmatter names match). Chromium/Playwright are **not** installed in this container, so the browser evidence in §6 is historical and must be re-run before being cited as current.

---

## 1. Method

1. Read `AGENTS.md`, `OPENCODE_MASTER_PROMPT_HRM.md`, and the complete `FINAL_REPORT_FA.md` to derive the skill needs.
2. Inventoried existing skills in `~/.agents/skills` and read their `SKILL.md` frontmatter to avoid duplicates:
   - `animate`
   - `design-taste-frontend`
   - `find-skills`
   - `impeccable`
3. Verified the GitHub repository via API: HTTP 200, default branch `main`, MIT license, ~53 MB, ~56,076 tree entries, 3,370 top-level `skills/*/SKILL.md` files; the supplied `skills_index.json` lists 3,475 records (including nested/duplicated entries).
4. Attempted `git clone --depth 1`; it failed with `fatal: early EOF`. Used the GitHub tree API and `raw.githubusercontent.com` to fetch only candidate files instead of cloning/installing the entire repository.
5. Read `README.md` and `CATALOG.md` installation guidance. OpenCode is a documented target.
6. Selected candidate skills by task relevance, not by catalog popularity.
7. Downloaded each candidate's `SKILL.md` and supporting files to `/tmp/opencode/stage/skills/<name>/`.
8. Inspected every `SKILL.md` and listed bundled scripts; scanned for destructive/network commands. Inspected `lint_runner.py`, `type_coverage.py`, `schema_validator.py`, `api_validator.py`, `find-polluter.sh`, `with_server.py`, and Playwright `run.js`/`helpers.js`. No malicious execution was found; nothing was run against the project.
9. Installed selected directories with `cp -a` into `~/.agents/skills`, skipping any existing directory (no overwrite).
10. Verified installation by listing directories, checking frontmatter names, and loading `architecture` through OpenCode's native `skill` tool. The installed skills then appeared in the session's available-skill list.

**Limitations:** No full repository clone; the catalog is large and partially duplicated. Some skill descriptions are auto-generated and low quality. Installation is not an endorsement or proof of correctness.

## 2. Installed skills (26)

| # | Skill | Repository path | Installed path | Purpose | Notes |
|---:|---|---|---|---|---|
| 1 | `using-agent-skills` | `skills/using-agent-skills/` | `~/.agents/skills/using-agent-skills/` | Skill selection, assumptions, scope discipline | Meta-skill; read fully |
| 2 | `web-project-brainstorming` | `skills/web-project-brainstorming/` | `~/.agents/skills/web-project-brainstorming/` | Product/web discovery and scoping | Useful for validation/interviews |
| 3 | `spec-driven-development` | `skills/spec-driven-development/` | `~/.agents/skills/spec-driven-development/` | Requirements/spec before code | Read fully |
| 4 | `writing-plans` | `skills/writing-plans/` | `~/.agents/skills/writing-plans/` | Bite-sized implementation plans | Used for this plan |
| 5 | `architecture` | `skills/architecture/` | `~/.agents/skills/architecture/` | Trade-offs, pattern selection, ADR templates | Loaded successfully via skill tool |
| 6 | `architecture-patterns` | `skills/architecture-patterns/` | `~/.agents/skills/architecture-patterns/` | Modular monolith, clean/hexagonal/DDD | Reinforces ADR-001 |
| 7 | `documentation-and-adrs` | `skills/documentation-and-adrs/` | `~/.agents/skills/documentation-and-adrs/` | Durable docs and ADR lifecycle | Used for ADRs |
| 8 | `context-engineering` | `skills/context-engineering/` | `~/.agents/skills/context-engineering/` | Context hierarchy, cross-session handoff | Supports handoff docs |
| 9 | `clean-code` | `skills/clean-code/` | `~/.agents/skills/clean-code/` | Naming, functions, error handling | Code quality baseline |
| 10 | `code-review-and-quality` | `skills/code-review-and-quality/` | `~/.agents/skills/code-review-and-quality/` | Multi-axis code review | Stronger than `code-reviewer` |
| 11 | `lint-and-validate` | `skills/lint-and-validate/` | `~/.agents/skills/lint-and-validate/` | Run configured checks; report not-run checks | Scripts are Node/Python-oriented; use Composer/Pint/PHPUnit |
| 12 | `systematic-debugging` | `skills/systematic-debugging/` | `~/.agents/skills/systematic-debugging/` | Root-cause investigation before fixes | Includes `find-polluter.sh`; inspected |
| 13 | `test-driven-development` | `skills/test-driven-development/` | `~/.agents/skills/test-driven-development/` | Failing behavioral test first | Fits payroll golden cases |
| 14 | `verification-before-completion` | `skills/verification-before-completion/` | `~/.agents/skills/verification-before-completion/` | No completion claim without evidence | Mandatory for this project |
| 15 | `laravel-expert` | `skills/laravel-expert/` | `~/.agents/skills/laravel-expert/` | Idiomatic Laravel engineering | Mentions Laravel 10/11+; verify 13 behavior |
| 16 | `laravel-development-workflow` | `skills/laravel-development-workflow/` | `~/.agents/skills/laravel-development-workflow/` | Repository-native Laravel implementation/verification | Better workflow fit |
| 17 | `laravel-security-audit` | `skills/laravel-security-audit/` | `~/.agents/skills/laravel-security-audit/` | Laravel-specific security audit | Supports `SECURITY.md` |
| 18 | `database-design` | `skills/database-design/` | `~/.agents/skills/database-design/` | Schema, keys, indexes, migrations | Some examples are JS/ORM-specific; apply principles |
| 19 | `api-patterns` | `skills/api-patterns/` | `~/.agents/skills/api-patterns/` | API design for future integrations | MVP has no public API (ADR-009) |
| 20 | `security-and-hardening` | `skills/security-and-hardening/` | `~/.agents/skills/security-and-hardening/` | Threat modeling, OWASP, input/auth/data hardening | Strong boundary guidance |
| 21 | `build-ui` | `skills/build-ui/` | `~/.agents/skills/build-ui/` | UI build/review workflow | Works with Bootstrap RTL |
| 22 | `ui-states` | `skills/ui-states/` | `~/.agents/skills/ui-states/` | Empty/loading/error/offline/permission states | Directly required by AGENTS.md |
| 23 | `web-design-system` | `skills/web-design-system/` | `~/.agents/skills/web-design-system/` | Design tokens and DESIGN.md | Generic web; adapt to Bootstrap |
| 24 | `accessibility-compliance-accessibility-audit` | `skills/accessibility-compliance-accessibility-audit/` | `~/.agents/skills/accessibility-compliance-accessibility-audit/` | WCAG-scoped audit and remediation | Supports WCAG 2.2 AA target |
| 25 | `playwright-skill` | `skills/playwright-skill/` | `~/.agents/skills/playwright-skill/` | Node/Playwright browser automation and responsive checks | Node ≥ 22; Playwright/Chromium absent in current container (prior session: Playwright 1.57.0 + system Chromium 158; smoke test passed) |
| 26 | `web-performance-optimization` | `skills/web-performance-optimization/` | `~/.agents/skills/web-performance-optimization/` | Measure-first performance work | Use after a working app exists |

### Exact provenance (reconciled)

| Group | Repository | Path | Pinned ref | Verification |
|---|---|---|---|---|
| 26 AAS skills | <https://github.com/sickn33/agentic-awesome-skills> | `skills/<skill-id>/` | commit `a947cc0ec602c3a581914d2ec122cad74d6f5087` | All 26 installed trees match the sparse clone byte-for-byte, excluding generated `node_modules` |
| `animate` | <https://github.com/emilkowalski/skills> | `skills/animate/` | commit `8191efe18fc813cc77854c0b7dc10960d18130fa` | `SKILL.md` and `RECIPES.md` SHA-256 hashes match upstream; pre-existing skill preserved |
| `design-taste-frontend` | <https://github.com/Leonxlnx/taste-skill> | `skills/taste-skill/` | commit `952435f63acece7d2fcb4b4d3c1786c1c43603e0` | `SKILL.md` SHA-256 matches upstream; 1,631 files / 34.9 MB |
| `find-skills` | <https://github.com/vercel-labs/skills> | `skills/find-skills/` | commit `d6a9216cb6f70efaec9906aa923dd4a3d4b1f5a3` | `SKILL.md` SHA-256 matches upstream |
| `impeccable` | <https://github.com/pbakaus/impeccable> | `.agents/skills/impeccable/` | tag `skill-v4.13.11` → commit `d1820ca390ed5b71e9368bedfff946e2848848dd` | `SKILL.md` SHA-256 matches; skill metadata version `4.13.11`; engine `scripts/VERSION` = `0.1.46` |

**Correction:** the installed AAS snapshot is commit `a947cc0` (the `main` HEAD observed on 2026-12-13), not the upstream `v22.2.0` tag commit (`bdecb4ab…`, a lightweight tag). Do not cite `v22.2.0` as the pin unless the upstream tag is separately verified.

### Pre-existing skills preserved (4)

| Skill | Exact source | Status |
|---|---|---|
| `animate` | `emilkowalski/skills@8191efe`, `skills/animate/` | Preserved; useful for purposeful feedback motion |
| `design-taste-frontend` | `Leonxlnx/taste-skill@952435f`, `skills/taste-skill/` | Preserved; visual quality guidance; needs Node 22+ and Chromium |
| `impeccable` | `pbakaus/impeccable@skill-v4.13.11`, `.agents/skills/impeccable/` | Preserved; UI critique/polish; includes a downloadable engine and browser checker |
| `find-skills` | `vercel-labs/skills@d6a9216`, `skills/find-skills/` | Preserved; skill discovery via the Skills CLI |

## 3. Selected but not installed

None of the final 26 were skipped due to failure. Two staged candidates were deliberately rejected:

| Candidate | Reason |
|---|---|
| `code-reviewer` | Vague/truncated description; `code-review-and-quality` is stronger and covers the same need |
| `webapp-testing` | Requires Python Playwright; Python was not available at selection time. Replaced by the Node-based `playwright-skill` (browser smoke test now passes) |

## 4. Notable exclusions and reasons

| Skill / group | Reason for exclusion |
|---|---|
| `app-builder` | Broad orchestrator that may impose a stack; the report already fixes stack and scope |
| `brain-to-docs`, `architecture-decision-records`, `planning-and-task-breakdown` | Overlap with installed documentation/planning skills; avoid duplicate instruction sets |
| `api-security-best-practices` | Covered by `security-and-hardening` + `laravel-security-audit` |
| `backend-architect` | Generic microservices emphasis conflicts with the modular monolith |
| `saas-multi-tenant` | PostgreSQL/TypeScript-specific; project uses MySQL/PHP `company_id` tenancy |
| `frontend-design`, `animation-performance` | Existing `design-taste-frontend`, `animate`, `impeccable` cover the need; admin UI has limited motion |
| `design-system`, `ui-tokens` | Package/target support unclear; Bootstrap tokens + `web-design-system` suffice |
| `payroll-finance`, `salary-wage-accounting` | Indian payroll terminology (HRA/DA/TDS/PF); importing them risks wrong legal concepts. Neither implements Iranian payroll |
| `odoo-hr-payroll-setup`, `accounting-audit-system-builder`, `accounting-software-selection` | Odoo/foreign accounting setup; not this product |
| `browser-testing-with-devtools`, `e2e-testing`, `awt-e2e-testing`, `testdriver-e2e-testing` | Overlap with Playwright; no runtime/credentials here |
| `seo-audit` | Irrelevant to an authenticated payroll back office |
| `hunt-laravel`, `reverse-browser-automation`, `browser-hijack`-style skills | Not relevant or high-risk; not needed |
| `hunt-*`, `reverse-*`, `red-team-*` | Offensive/security-research skills outside this project's current scope |
| Entire repository | Prohibited by scope: 3,370 top-level skills, mostly irrelevant; installing all would pollute discovery and increase risk |

## 5. Security review performed

- No skill was executed before inspection.
- Scanned staged text for `curl`, `wget`, `rm -rf`, `DROP`, `TRUNCATE`, `DELETE FROM`, `eval`, `exec`, `system`, `subprocess`, shell pipelines.
- Inspected bundled scripts:
  - `systematic-debugging/find-polluter.sh` — test-order pollution finder; requires deliberate execution.
  - `playwright-skill/run.js` and `lib/helpers.js` — local Playwright executor; validates file input, no arbitrary remote fetch in the inspected portion.
  - `lint-and-validate` Python helpers — run local lint/type tools; not PHP-aware.
  - `with_server.py` / schema/API validators — local validation helpers; not executed.
- No script was run against the project or with real data.
- Installed files retain their source `SKILL.md` frontmatter and licenses where declared (many MIT; verify before redistribution).

## 6. Verification evidence

- `/root/.agents/skills` contains 30 directories; all 30 have a `SKILL.md` with a matching `name` in frontmatter.
- 26 new directories installed; 4 existing preserved; no overwrite occurred.
- `architecture` loaded through OpenCode's native skill tool; its instructions were returned successfully.
- The session's available-skill list includes the installed skills.
- **Full-tree reconciliation:** all 26 AAS skill directories compare byte-for-byte with the sparse checkout at commit `a947cc0`, excluding generated `node_modules`.
- **External entry-point hashes:** `animate`, `design-taste-frontend`, `find-skills`, and `impeccable` `SKILL.md` files match their pinned upstream commits.
- **Integrity manifest:** `docs/skills/SKILLS_MANIFEST.tsv` records 30 tree digests and 30 `SKILL.md` digests; the checker passes with `manifest verified: 30 skills`.
- **Python 3.14.11 and jq 1.8.2 installed.** All bundled Python files compile; the four helper scripts (`api_validator.py`, `schema_validator.py`, `lint_runner.py`, `type_coverage.py`) ran against an empty fixture and exited `0` with expected "nothing validated / not-checked" output.
- **Chromium 158.0.8127.107 and Playwright 1.57.0 were installed in the prior session; smoke test passed.** The current container does not have them. Headless system Chromium rendered an element and Persian RTL text; the skill's `run.js` executor also passed. Reinstall and re-run before claiming current browser verification. Details: [`../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md) §3.8.

Exact total size of the skills root: ~42.6 MB before generated `node_modules`; add ~12.9 MB for Playwright's `node_modules`. Recheck with `du -sh /root/.agents/skills`.

## 7. Limitations and cautions

1. Skills are **workflow instructions**, not proof of correctness, security, or legal compliance.
2. `playwright-skill` requires Node ≥ 22, the Playwright npm package, and a working Chromium. Install the npm dependency without overwriting skill files; on Alpine, use system Chromium via `executablePath`. The smoke test in `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §3.8 passed on 2026-12-13, but Playwright's bundled glibc browser is not the runtime here.
3. `lint-and-validate` helper scripts target Node/Python, not PHP. Use `composer`, Pint, PHPUnit, PHPStan/Larastan if adopted, and `composer audit` for this project.
4. `laravel-expert` references Laravel 10/11+; verify all Laravel 13 behavior against official docs.
5. Some skills contain JS/TypeScript/PostgreSQL examples. Apply principles, not copy-paste code.
6. The AAS repository is community-maintained; pin the exact commit and review scripts before updating. Do not run `npx skills update` or other bulk updates blindly.
7. `impeccable` and `design-taste-frontend` have their own browser/tooling assumptions; `impeccable` may download a platform engine whose binary may not run on musl/Alpine. Verify before relying on their checkers.
8. OpenCode does not execute Claude Code hooks embedded in `design-taste-frontend` frontmatter; run checker scripts manually. `impeccable` also ships Claude-style agent definitions that OpenCode will not run automatically.
9. `animate` references `review-animations` and `improve-animations`; those companion skills are not installed. Do not claim them.

## 8. Recommended usage for this project

| Task | Skills |
|---|---|
| Validation/interviews | `web-project-brainstorming`, `using-agent-skills` |
| Requirements/acceptance | `spec-driven-development`, `writing-plans` |
| Architecture/ADRs | `architecture`, `architecture-patterns`, `documentation-and-adrs` |
| Laravel implementation | `laravel-expert`, `laravel-development-workflow`, `clean-code` |
| Security | `security-and-hardening`, `laravel-security-audit` |
| Database | `database-design` |
| UI/RTL/accessibility | `build-ui`, `ui-states`, `web-design-system`, `accessibility-compliance-accessibility-audit`, existing `design-taste-frontend`/`impeccable` |
| Testing | `test-driven-development`, `playwright-skill`, `verification-before-completion` |
| Debugging/review | `systematic-debugging`, `code-review-and-quality`, `lint-and-validate` |
| Performance | `web-performance-optimization` |
| Handoff | `context-engineering`, `documentation-and-adrs` |

## 9. Maintenance

- Review installed skills when a new project phase starts.
- Do not update all skills blindly; inspect diffs and scripts first.
- Remove a skill only if it is unused and its presence causes routing confusion.
- Record any new installation in this report, `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`, `docs/skills/SKILLS_MANIFEST.tsv`, and `docs/handoff/CURRENT_STATE.md`.
- Re-run the manifest checker after any skill change; a changed hash is a review trigger, not automatically a failure.
