# Current State

**Last updated:** 2026-12-13  
**Session type:** Project initialization + environment/skill handoff; fresh-container re-verification; Phase 1 validation assets  
**Overall status:** Validation assets prepared; all gates open; Phase 0/prototype not started; no application code

---

## 1. Product goal and approved scope

**Product:** «کابین حقوق و بیمه ۱۴۰۵» — a Persian-first, RTL payroll/insurance proof-and-control layer for Iranian SMEs.

**Initial ICP:** 10–80 employees; one company, one main branch, at most two organizational units; technical ceiling 250.

**MVP:** F01–F18 (organization, people, contracts/allowances, attendance import/correction, basic leave entries, Jalali periods, rule packs, basis confirmation, preflight, calculation, review/approve/lock, payslips, insurance list, tax, RBAC/audit, backup, deadlines).

**V2 (deferred):** F19–F24 (self-service PWA, device adapter, accounting journal, leave workflow, performance review, management dashboard).

**Not approved:** generic HRM/ATS, production payroll before gates, 1406 values, statutory auto-submission, React/Vue/microservices/Redis/Docker.

## 2. Validation gates

All gates are **open**. No interviews, paid pilots, parallel runs, accountant approvals, support test, or pricing validation have been completed.

> **2026-12-13:** Phase 1 instruments were drafted (interview kit, consent, P01–P25 coding rubric, rule-source register, pilot/LOI template, accountant review pack/form). These are tools, not evidence. No gate moved.

| Gate | Status |
|---|---|
| G1 Pain | Open |
| G2 Paid pilots | Open |
| G3 Parallel accuracy | Open |
| G4 Accountant approval | Open |
| G5 Support | Open |
| G6 Pricing | Open |

Full plan: [`../validation/VALIDATION_PLAN.md`](../validation/VALIDATION_PLAN.md).

## 3. Architecture and stack (proposed)

- Modular monolith: `Shared`, `Identity`, `Organization`, `People`, `Time`, `Payroll`, `Rules`, `Statutory`, `Reporting`, `Notifications`, `Integrations`, `Operations`.
- PHP 8.4.x, Laravel 13.x, MySQL 8.4 LTS, Apache 2.4, Blade + Bootstrap RTL 5.3.9, Vazirmatn 33.0.3, Alpine 3.17.6, Chart.js 4.6.3, Verta 9.3, PhpSpreadsheet 5.12.0, spatie/laravel-permission 8.6.1, database queue, browser print CSS, PHPUnit 12.5.x, Pint.
- No React/Vue, no microservices, no Redis, no Docker in MVP.
- See [`../ARCHITECTURE.md`](../ARCHITECTURE.md), [`../TECH_STACK.md`](../TECH_STACK.md), ADR-001/002.

## 4. Implemented features

**None.** There is no application scaffold, migration, test, or runtime configuration.

| Feature group | Status |
|---|---|
| F01–F18 | Not started |
| F19–F24 | Deferred |
| Database | Design only |
| API | No public API (ADR-009) |
| UI | Guidelines only |
| Tests | None |

## 5. Repository contents

| Path | Purpose |
|---|---|
| `AGENTS.md` | Repository operating rules |
| `FINAL_REPORT_FA.md` | Authoritative product research/spec |
| `OPENCODE_MASTER_PROMPT_HRM.md` | Engineering workflow |
| `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` | Single entry point for skills, MCP, tools, installation, verification and handoff |
| `ENVIRONMENT_SETUP_REPORT.md` | Concise session record of environment changes, verification and next actions |
| `README.md` | Repository index/status |
| `PROJECT_INITIALIZATION_AND_EXECUTION_PLAN.md` | Initialization and execution plan |
| `docs/PROJECT_OVERVIEW.md` | Product summary |
| `docs/REQUIREMENTS.md` | F01–F24, NFRs, roles, open questions |
| `docs/ARCHITECTURE.md` | Modular monolith, rules engine, lifecycle |
| `docs/TECH_STACK.md` | Verified versions and environment |
| `docs/UI_UX_GUIDELINES.md` | RTL, accessibility, print |
| `docs/SECURITY.md` | Threat model and controls |
| `docs/database/DATABASE_SCHEMA.md` | 35-table model + refinements |
| `docs/api/API_REFERENCE.md` | Internal contracts; no public API |
| `docs/testing/TEST_STRATEGY.md` | Pyramid, golden cases, evidence |
| `docs/plans/ROADMAP.md` | Phases and gate dependencies |
| `docs/plans/IMPLEMENTATION_PLAN.md` | Concrete Phase 0/1/2 tasks |
| `docs/validation/VALIDATION_PLAN.md` | G1–G6 evidence plan |
| `docs/handoff/PHASE0_COMPLETION_TEMPLATE.md` | Phase 0 evidence/handoff template; not filled |
| `docs/validation/OWNER_DECISION_2026-12-13.md` | N1 partial approval record |
| `docs/validation/INTERVIEW_KIT_FA.md` | Persian G1 interview kit (draft) |
| `docs/validation/CONSENT_FORM_FA.md` | Informed consent form (draft) |
| `docs/validation/PAIN_CODING_RUBRIC_FA.md` | P01–P25 coding and G1 rules |
| `docs/validation/PAIN_CARDS_FA.md` | Print-ready 25 pain cards + researcher key |
| `docs/validation/RULE_SOURCE_REGISTER.md` | 1405 sources/values/ambiguities (unapproved) |
| `docs/validation/PILOT_OFFER_AND_LOI_FA.md` | Paid-pilot scope and LOI template (price blank) |
| `docs/validation/ACCOUNTANT_REVIEW_PACK_FA.md` | G4 preparation pack |
| `docs/validation/ACCOUNTANT_REVIEW_FORM_FA.md` | Independent accountant form |
| `docs/decisions/ADR-001…009` | Architecture/stack/security decisions |
| `docs/SKILLS_REPORT.md` | Skill discovery/installation report |
| `docs/skills/SKILLS_MANIFEST.tsv` | 30-skill tree and `SKILL.md` integrity manifest |
| `CHANGELOG.md` | Initialization entry |

## 6. Skills installed

30 skills installed under `/root/.agents/skills`: 26 from `sickn33/agentic-awesome-skills` at commit `a947cc0` (all 26 trees match, excluding generated `node_modules`), plus `animate` (`emilkowalski/skills@8191efe`), `design-taste-frontend` (`Leonxlnx/taste-skill@952435f`), `find-skills` (`vercel-labs/skills@d6a9216`), and `impeccable` (`pbakaus/impeccable@skill-v4.13.11`). `architecture` was loaded successfully through OpenCode's native skill tool. **Fresh container (2026-12-13):** the skills were absent after the reset and were reinstalled from the same pins; the integrity manifest passes again. Details and install commands: [`../../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](../../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md), [`../SKILLS_REPORT.md`](../SKILLS_REPORT.md).

## 7. Environment

| Item | State |
|---|---|
| Agent OS | Alpine Linux 3.25 (musl) |
| PHP / Composer / MySQL / Apache | Not installed |
| Node.js / npm | 26.15.0 / 12.2.3 |
| Git / curl | 2.56.1 / 8.23.0 |
| Python / jq | 3.14.11 / 1.8.2 (installed for skill helpers and verification) |
| Chromium | ❌ Not installed in current container (prior session had 158.0.8127.107) |
| Playwright npm package | ❌ Not installed in current container (prior session had 1.57.0); browser smoke test not run here |
| `gh` | Not installed (optional; no remote repo) |
| Git repository | **No** |
| Available Alpine packages | php84 8.4.28, composer 2.11.4 (depends on php85), apache2 2.4.72, chromium 158.0.8127.107, mariadb 11.8.10 (not MySQL 8.4) |
| Disk / RAM | ~1.9 GB free on a 2.5 GB tmpfs / 5.0 GB |
| MCP servers | None configured; none required |

The agent environment is **not** production parity. See ADR-007.

## 8. Tests and verification executed

| Check | Result |
|---|---|
| Documentation files created | Yes |
| Skill directories installed | 26 new + 4 existing = 30 |
| AAS full-tree reconciliation | 26/26 match commit `a947cc0`, excluding generated `node_modules` |
| External `SKILL.md` hashes | 4/4 match pinned commits |
| Skill integrity manifest | `manifest verified: 30 skills` (re-run in current container after reinstall) |
| Fresh-install scripts | `bash -n` passed; AAS and all four external pinned installs succeeded in the current container |
| OpenCode skill load | 30 skills now advertised by the session; `architecture` loaded in the prior session |
| Python helpers | All Python files compile; four helper scripts exited `0` on an empty fixture (prior session) |
| Playwright npm dependency | Not installed in current container (prior session: 1.57.0) |
| Browser runtime | Not run in current container; prior session passed (system Chromium); Persian RTL text rendered |
| Browser/E2E | Not run against an app (no app exists) |
| PHPUnit/Pint/Composer | Not run (no application) |
| MySQL migrations | Not run (no app/database) |
| Security tests | Not run (no app) |
| Backup/restore | Not run (no app) |

No feature is claimed working.

## 9. Decisions recorded

| ADR | Decision |
|---|---|
| ADR-001 | Modular monolith and boundaries |
| ADR-002 | Stack and verified versions |
| ADR-003 | Database refinements |
| ADR-004 | Effective-dated rules and immutable calculation |
| ADR-005 | Blade + Bootstrap RTL, no SPA/build |
| ADR-006 | Security/tenancy/encryption/audit baseline |
| ADR-007 | Environment and tooling |
| ADR-008 | Validation gates and prototype boundary |
| ADR-009 | No public API in MVP |

## 10. Known gaps and risks (summary)

- Missing report supporting files: `research/`, `data/*.csv`, `report/FINAL_REPORT_FA.md`; the original `CHANGELOG.md` was absent and has been started with this session.
- No Git repository yet.
- No runnable PHP/MySQL environment in the agent.
- 1405 values unverified; housing 30M/9M, insurance 30/33, Mehr bonus pending notification.
- No 1406 figures; must fail closed.
- Portal/bank formats, national-ID validation, workweek/holidays, retention, negative-net policy, segregation of duties unresolved.
- Playwright requires system Chromium via `executablePath` on Alpine; Playwright's bundled glibc browser is not used. No app E2E test exists yet.
- Alpine `composer` depends on PHP 8.5; install the Composer PHAR under PHP 8.4 instead.
- Alpine has no MySQL 8.4; MariaDB 11.8 is not parity.
- PHP 8.4 active support ends 2026-12-31.
- Single-developer support capacity risk.

Full list: [`KNOWN_ISSUES.md`](KNOWN_ISSUES.md).

## 11. Incomplete work

- Owner approval of Phase 0 (validation assets are approved; Phase 0 is not).
- Phase 0 completion record (`PHASE0_COMPLETION.md`) and fresh-machine handoff rehearsal (N4a).
- Review/finalization of the new validation instruments; 15 interviews; G1 coding.
- Paid pilots, accountant engagement/review, support drill, pricing validation.
- Application environment provisioning (PHP 8.4/Composer/MySQL 8.4/Apache) and Git initialization.
- Laravel scaffold and base tests.
- All application features, migrations, tests, and deployments.

## 12. Session handoff record (2026-12-13)

- **Completed:** environment/skill handoff (`AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`), exact skill provenance, 30-skill integrity manifest, Python/jq/Chromium/Playwright setup, browser smoke test, documentation reconciliation.
- **Unfinished:** Phase 0 approval; application environment provisioning (PHP 8.4/Composer/MySQL 8.4/Apache); Git initialization; Laravel scaffold/tests; validation execution and rule evidence; all product features.
- **Status:** documentation/initialization only; no application code; all gates open.
- **Skills:** 30 installed under `/root/.agents/skills`; 26 AAS@`a947cc0`, plus EMIL `animate`, TASTE `design-taste-frontend`, FIND `find-skills`, IMP `impeccable`; manifest verified.
- **MCP servers:** none configured; none required. No OpenCode MCP config file was created.
- **Dependency/config changes (prior session):** Python 3.14.11, jq 1.8.2, Chromium 158.0.8127.107, Playwright 1.57.0; no `.git`, no PHP/Composer/MySQL/Apache, no application scaffold. Playwright used system Chromium via `executablePath`. The current container no longer has Chromium/Playwright; see §14.
- **Decisions:** skill sources pinned by commit/tag; AAS snapshot is `a947cc0`, not `v22.2.0`; Alpine is not PHP/MySQL parity; ADR-007 updated.
- **Known issues:** see §10 and [`KNOWN_ISSUES.md`](KNOWN_ISSUES.md); especially gates, missing research files, 1405/1406 rules, and no runnable application.
- **Exact next steps:** read the handoff and run its verification; review the Phase 1 validation assets; obtain Phase 0 approval; then provision the application environment (N3), initialize Git (N2), and scaffold Laravel only when authorized (N4). See [`NEXT_STEPS.md`](NEXT_STEPS.md).
- **Resources still needed:** original `research/`, `data/*.csv`, and `report/FINAL_REPORT_FA.md`; PHP 8.4, MySQL 8.4, Apache, Laravel 13, Composer, and project dependencies on a parity environment; official rule sources and accountant review. No secrets are stored here.

## 13. Next action

1. Review the Phase 1 instruments in [`../validation/`](../validation/) — especially the Persian interview kit, consent form, rule register, and pilot/LOI template.
2. Decide whether to approve **Phase 0** (Git, Linux VM/VPS provisioning, Laravel scaffold, RTL shell).
3. After Phase 0, explicitly confirm the **Phase 2** synthetic-data prototype.
4. Only after G1/G2/G4 (or a documented override), start Phase 3.

See [`NEXT_STEPS.md`](NEXT_STEPS.md) and [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).

**Do not start production implementation before G1, G2 and G4, or a documented override.**

## 14. Fresh-container environment re-verification (2026-12-13)

The current container started without the tools the prior session had installed. Repository files and documentation survived; `/root/.agents/skills`, Chromium, and Playwright did not.

| Check | Result |
|---|---|
| Required project documents | Present: `AGENTS.md`, `FINAL_REPORT_FA.md`, `OPENCODE_MASTER_PROMPT_HRM.md`, `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`, `README.md`, `docs/`, plan, changelog |
| OpenCode / Node / npm / Git | `2.5.1` / `26.15.0` / `12.2.3` / `2.56.1` |
| Python / jq | `3.14.11` / `1.8.2` |
| 30 skills | Reinstalled from pinned commits: AAS `a947cc0`, `animate@8191efe`, `design-taste-frontend@952435f`, `find-skills@d6a9216`, `impeccable@d1820ca` |
| Skill integrity | `manifest verified: 30 skills`; all frontmatter names match |
| Chromium / Playwright | Not installed; browser smoke test not run in this container |
| PHP / Composer / MySQL 8.4 / Apache | Not installed; application toolchain still deferred to a parity environment |
| Git repository | None |
| MCP servers | None |
| Application code/tests | None |
| Validation gates | All G1–G6 open; unchanged |

**Exact checks run (current container):**

```text
opencode --version            -> opencode v2.5.1
node --version                -> v26.15.0
npm --version                 -> 12.2.3
git --version                 -> git version 2.56.1
python3 --version             -> Python 3.14.11
jq --version                  -> jq-1.8.2
find "$HOME/.agents/skills" -mindepth 2 -maxdepth 2 -name SKILL.md | wc -l
                              -> 30
frontmatter name check        -> skills=30; all frontmatter names match
manifest checker              -> manifest verified: 30 skills
opencode mcp list             -> No MCP servers configured
chromium --version            -> not found
php -v                        -> not found
composer --version            -> not found
mysql --version               -> not found
apache2ctl -v / httpd -v      -> not found
git -C /home/project status   -> no Git repository
df -h /                       -> 2.5G tmpfs, ~1.9G free
free -h                       -> 5.0G total RAM
```

**Decision:** no application code was started. N1 is partially recorded (validation assets approved; Linux VM/VPS selected; Phase 2 only after Phase 0). The next decision is **Phase 0 approval**, followed by environment provisioning and Git initialization. Do not cite the prior session's browser result as current evidence.

## 15. Phase 1 validation assets and owner decision (2026-12-13)

### Owner decision (N1, partial)

- Next work: **validation assets first**.
- Parity target: **Linux VM/VPS** with PHP 8.4 + MySQL 8.4 + Apache; **not provisioned**.
- Phase 2 prototype: **authorized in principle only after Phase 0**; not started.
- Phase 0 (Git, provisioning, Laravel scaffold) remains **pending approval**.
- Gates G1–G6 remain **open**; no override.
- Record: [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).

### Assets created (drafts, not evidence)

| File | What it is | What it is not |
|---|---|---|
| [`INTERVIEW_KIT_FA.md`](../validation/INTERVIEW_KIT_FA.md) | Persian consent/screening/15-question kit, probes, ranking, notes | Not tested; no interviews run |
| [`CONSENT_FORM_FA.md`](../validation/CONSENT_FORM_FA.md) | Informed-consent form | Not legally reviewed |
| [`PAIN_CODING_RUBRIC_FA.md`](../validation/PAIN_CODING_RUBRIC_FA.md) | P01–P25 definitions and G1 counting | No data coded |
| [`PAIN_CARDS_FA.md`](../validation/PAIN_CARDS_FA.md) | Print-ready 25 cards + researcher key | Not printed/tested |
| [`RULE_SOURCE_REGISTER.md`](../validation/RULE_SOURCE_REGISTER.md) | 1405 source/value register with `UNRESOLVED`/`REPORTED` statuses | Zero values approved; no 1406 |
| [`PILOT_OFFER_AND_LOI_FA.md`](../validation/PILOT_OFFER_AND_LOI_FA.md) | Pilot scope and LOI template | Price blank; no offer/commitment |
| [`ACCOUNTANT_REVIEW_PACK_FA.md`](../validation/ACCOUNTANT_REVIEW_PACK_FA.md) | G4 process, questions, 20-case matrix | No reviewer engaged |
| [`ACCOUNTANT_REVIEW_FORM_FA.md`](../validation/ACCOUNTANT_REVIEW_FORM_FA.md) | Independent review/approval form | No signature |

### Explicit non-claims

- No interview, consent record, coded table, paid commitment, LOI, parallel run, accountant review, support drill, or pricing acceptance exists.
- No application code, migration, test, Git repository, or environment was created.
- No 1405 value is approved; no 1406 value exists.
- No gate has moved.

### Formatting check

- 43 Markdown files: no broken relative links, balanced code fences, consistent table pipe counts.
- This is a formatting check only; it does not validate the instruments with real users, a lawyer, or an accountant.
