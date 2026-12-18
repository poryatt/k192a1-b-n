# Project Initialization & Execution Plan

**Project:** کابین حقوق و بیمه ۱۴۰۵  
**Document status:** Partially approved 2026-12-13 — validation-asset preparation only; asset content review, Phase 0/prototype start remain pending  
**Prepared:** 2026-12-13  
**Authoritative product source:** `FINAL_REPORT_FA.md`  
**Engineering workflow:** `OPENCODE_MASTER_PROMPT_HRM.md`  
**Repository rules:** `AGENTS.md`

---

## 0. Document control and how to read this plan

This plan is the bridge between the product research report and implementation. It does **not** claim that any feature is implemented. It records:

- what the report requires;
- what was verified in the repository and environment;
- which skills were inspected and installed;
- which technical decisions are proposed and why;
- which assumptions, gaps, and validation gates remain open;
- what may be built next, and what is explicitly blocked.

Status vocabulary used in this repository:

| Status | Meaning |
|---|---|
| **Proposed** | Decision or design is documented but not approved |
| **Approved** | User/owner explicitly approved |
| **Implemented** | Code exists and is merged |
| **Verified** | Acceptance criteria were exercised with evidence |
| **Blocked** | Cannot proceed without a gate, source, or decision |
| **Deferred** | Intentionally out of current scope (usually V2) |

**Current overall status: Partially approved (validation-asset preparation, 2026-12-13); asset content is not yet reviewed. Phase 0 and the Phase 2 prototype start remain pending. No application code exists. All validation gates G1–G6 are open.**

---

## 1. Executive decision summary

### 1.1 What the product is

«کابین حقوق و بیمه ۱۴۰۵» is a Persian-first web application for Iranian SMEs with approximately 10–80 employees (technical ceiling 250). It accepts employee, contract, and attendance data from Excel/CSV, calculates payroll using effective-dated rule packs, surfaces blocking errors and warnings before approval, locks approved runs immutably, and produces explainable payslips, insurance lists, tax reports, and reconciliation extracts.

It is **not** a generic HRM, not an ATS, not a replacement for a qualified accountant, and not a guarantee of “zero errors.” Its promise is: **make payroll explainable and provable before money is paid or a statutory list is submitted.**

### 1.2 What is recommended now

1. **Review the Phase 1 validation assets** drafted on 2026-12-13 (interview kit, consent form, P01–P25 coding, rule register, pilot/LOI, accountant pack).
2. **Approve Phase 0** — repository/environment readiness (Git, Linux VM/VPS provisioning, Laravel scaffold, RTL shell).
3. **Run Phase 1 — validation and rule-evidence work** (G1 interviews, rule-pack source verification, G4 accountant engagement, G2 pilot recruitment).
4. **Only after Phase 0 and explicit confirmation, build a clearly labelled non-production prototype** using synthetic data (Phase 2) to support interviews and accountant review.
5. **Do not start full production implementation** until G1, G2 and G4 are satisfied, or until the user explicitly records a decision to override that sequencing with its risks.

### 1.3 What is explicitly not approved by this plan

- Production payroll calculations using unverified 1405 values.
- Use of real employee, national ID, bank, or salary data in a prototype.
- Any 1406 rate, ceiling, or exemption.
- Automatic submission to government portals.
- V2 features (self-service, device adapter, accounting journal, leave workflow, performance, management dashboard).
- Adding React, Vue, microservices, Redis, Docker, or a public API to the MVP.

### 1.4 The strongest argument against building now

Payroll is a **trust product**, not merely software. One wrong rial, one rejected insurance list, or one wrong payslip can cause penalties, employee disputes, and loss of the accountant relationship. The report's own conclusion is that market validation and accountant approval must precede full construction. This plan treats that as a hard constraint, not a slogan.

---

## 2. Source audit and current repository state

### 2.1 Files actually present

| File | Present | Role / observation |
|---|---:|---|
| `FINAL_REPORT_FA.md` | Yes | 135 KB; complete report read (sections 0–13) |
| `OPENCODE_MASTER_PROMPT_HRM.md` | Yes | Engineering workflow read |
| `AGENTS.md` | Yes | Persistent rules read |
| `README.md` | Created by this task | Repository index and status |
| `research/` | **No** | Referenced by the report; missing |
| `data/pains.csv` | **No** | Referenced; missing |
| `data/pain_sources.csv` | **No** | Referenced; missing |
| `data/sources.csv` | **No** | Referenced; missing |
| `data/features.csv` | **No** | Referenced; missing |
| `data/pain_features.csv` | **No** | Referenced; missing |
| `report/FINAL_REPORT_FA.md` | **No** | Report says its copy lived there; only root copy exists |
| `CHANGELOG.md` | **Created by this task** | Referenced by the workflow; initialized with this session |

**Consequence:** the report's narrative, tables, feature IDs, source IDs, and acceptance criteria are usable, but its CSV-level traceability and automated checks cannot be re-run. This is a **source gap**, not permission to invent missing data. Any reconstructed fixture must be labelled “reconstructed from report section X” and must not claim CSV provenance.

### 2.2 Current repository and environment

| Item | State |
|---|---|
| Git repository | **No** (directory is not a Git repo) |
| Application code | **None** |
| Migrations | **None** |
| Tests | **None** |
| Dependency manifests | **None** |
| PHP / Composer / MySQL / Apache | **Not installed** on the agent machine |
| Node.js | 26.15.0 |
| Git | 2.56.1 |
| OS | Alpine Linux 3.25 |
| Python / jq | 3.14.11 / 1.8.2 |
| Chromium / Playwright | Not installed in the current container (prior session had Chromium 158.0.8127.107 / Playwright 1.57.0; smoke test passed then) |
| `gh` | Not installed (optional) |
| Available Alpine packages | `php84` 8.4.28, `composer` 2.11.4 (depends on `php85`), `apache2` 2.4.72, `chromium` 158.0.8127.107, `mariadb` 11.8.10 |
| MySQL 8.4 package | **Not available** in Alpine repositories |
| Disk / RAM | ~1.9 GB free on a 2.5 GB tmpfs / 5.0 GB RAM |

The agent environment must not be confused with the intended development or production environment. See ADR-007.

### 2.3 Validation-gate status

All gates are open. Details and evidence templates are in `docs/validation/VALIDATION_PLAN.md`.

| Gate | Status | Evidence currently available |
|---|---|---|
| G1 Pain | Open | None; no primary interviews |
| G2 Payment | Open | None; no paid-pilot commitments |
| G3 Accuracy | Open | None; no parallel runs or approved golden cases |
| G4 Professional approval | Open | None; no accountant sign-off |
| G5 Support | Open | None; no support capacity test |
| G6 Willingness to pay | Open | None; no measured pricing acceptance |

---

## 3. Product understanding and scope

### 3.1 Problem and customer

The report's central finding is that the Iranian market is **saturated with HR products**, but a 10–80-person SME still often runs payroll with Excel, device exports, and manual reconciliation. Existing products are frequently:

- bundled with accounting (e.g., payroll requires an accounting suite);
- too large or implementation-heavy;
- attendance-only, without full payroll;
- opaque about mid-year rule changes and corrections.

The initial ideal customer profile (ICP):

| Dimension | Definition |
|---|---|
| Size | 10–80 employees initially; technical ceiling 250 |
| Structure | One company, one main branch, at most two organizational units |
| Buyer | Owner, finance manager, internal accountant, or external accountant |
| Current state | Excel or legacy software; at least one payroll/insurance error in the last 12 months |
| Priority pain | Calculation error, insurance-list rejection, penalty, retroactive correction, lack of provable reports |
| Readiness | Willing to run one month in parallel and provide anonymized data for testing |

**Out of initial ICP:** multi-company holdings, 250+ employees, multiple branches with different rules, contractor firms with thousands of daily workers, government organizations.

### 3.2 Product promise and anti-promise

**Promise:** transparent calculation, insurance-error preflight, corrections with a trail, Persian/Jalali outputs, printable A4 payslips, fast setup for one company.

**Anti-promise:** complete replacement for an accountant, guaranteed automatic submission to government portals, coverage of every legal rule without human approval, all-in-one HRM, “zero errors.”

### 3.3 MVP scope — 12 capabilities / F01–F18

| # | MVP capability | Features | Primary output |
|---:|---|---|---|
| 1 | Organization, employee file, contract, allowances | F01–F03 | Complete file with effective dates |
| 2 | Attendance import and correction, basic leave entries | F04–F06 | Structured records, row errors, audit |
| 3 | Jalali pay period and calendar | F07 | 29/30/31-day period and holidays |
| 4 | Rule pack and ambiguity flags | F08–F09 | Effective-dated rates/limits with sources |
| 5 | Preflight | F10 | Blocking errors and visible warnings |
| 6 | Payroll calculation | F11 | Itemized results with rule references |
| 7 | Review, approval, lock | F12 | Locked run and correction version |
| 8 | Payslip | F13 | Persian A4 payslip with reconciled totals |
| 9 | Insurance list | F14 | File + preflight for 9107/9112/9123/9116 |
| 10 | Payroll tax | F15 | Monthly/annual exemption, brackets, report |
| 11 | Roles, permissions, audit | F16 | RBAC, record policy, append-only log |
| 12 | Backup and deadline calendar | F17–F18 | Tested restore, due dates, penalty simulation |

### 3.4 Explicitly deferred (V2)

| Feature | Deferral reason |
|---|---|
| F19 Employee self-service (PWA) | Valuable but not the primary buyer; wait for calculation stability |
| F20 Attendance-device adapter | Needs real device/file samples and field testing |
| F21 Accounting journal export | Needs customer chart-of-accounts mapping |
| F22 Leave workflow and balances | Full workflow/balances; basic `leave_entries` are already MVP (F05) |
| F23 Lightweight performance review | Weak SME operational evidence; low purchase priority |
| F24 Management dashboard | After data cleanliness and statutory reports stabilize |

### 3.5 Monthly workflow (10 steps)

1. Prepare period: select Jalali year/month, review holidays and working days.
2. Import or enter attendance; show duplicate/orphan records.
3. Correct attendance with mandatory reason and audit trail.
4. Preflight: separate blocking errors from warnings.
5. Select/confirm rule pack; no hidden defaults.
6. Calculate a new run version; persist each line with rule source.
7. Review: month-over-month variance, joiners/leavers, negative net, insurance ceiling, payslip/list differences.
8. Approve by an authorized role; lock the run and record a hash.
9. Export: payslips, insurance list, tax report, payment/reconciliation extract.
10. Record payment/archive status; back up and retain versions.

### 3.6 Retroactive corrections and new-year cycle

- A locked run is **never edited**.
- Correction is either a `payroll_adjustment` in the current period or a new **corrective run** for the same period with the next `run_no`.
- The previous run is not deleted; both remain. `supersedes_run_id` identifies the valid version chain.
- A “change impact” report shows which employee/line/month changed and by how much.
- New year: draft rule pack → official source and notification date → comparison with prior year → two-accountant approval → activation only from the effective date → simulation on at least 10 sample employees.

### 3.7 1405 ambiguities that must remain explicit

| Ambiguity | Report evidence | Product treatment |
|---|---|---|
| Housing allowance: 30,000,000 vs 9,000,000 rials | Wage table vs insurance circular | Show both bases; require explicit choice; audit it; never claim one is definitively correct |
| Insurance total: 30% vs 33% | Law vs 1405 list practice | Store four components separately; `list_total_basis` = 30 or 33, explicit and audited |
| Worker bonus increase from Mehr 1405 | Council approval reported, final notification pending | `pending_notification=1`; do not apply in real calculation; simulation only with warning |
| Rounding policy | One-rial differences | `rounding_policy` = `line_half_up` or `total_half_up`; store rounding remainder |
| Rule pack integrity | Unauthorized changes | SHA-256 `checksum`; versioned pack; immutable after activation |

**Golden rule:** none of these flags has a hidden default. On a company's first run, a “basis confirmation” screen shows every option with its legal reference and rial impact; the user's choice is written to `audit_logs`.

### 3.8 1406 and future years

No 1406 figure may be inferred from 1405. The application must fail closed when no active rule pack exists for a period. A new pack requires:

- an official, traceable source and notification date;
- effective dates;
- comparison against the prior year;
- two independent accountant approvals;
- audit record;
- simulation before activation.

---

## 4. Requirements analysis

### 4.1 Functional requirements and traceability

The full F01–F18 table — module, pains covered, A/B anchor, key acceptance criterion, screens, entities, permissions, and tests — is in `docs/REQUIREMENTS.md`. Every MVP feature must keep a traceable chain:

```
Report pain ID → Feature ID → User workflow → Screen → Application service
→ Database entity → Permission/policy → Acceptance test → Evidence
```

No feature is “done” because a screen exists. The report's acceptance criteria are the baseline; they will be refined into executable tests before implementation.

### 4.2 Non-functional requirements

| Area | Requirement |
|---|---|
| Money | Integer rials (`BIGINT UNSIGNED`); no floats; percentages `DECIMAL(7,4)` |
| Dates | Store Gregorian `DATE`/UTC `DATETIME`; display Jalali; period stores both |
| Rule versions | `effective_from`/`effective_to`; resolve by payroll period, not latest row |
| Immutability | Approved runs/statutory records immutable; corrections versioned |
| Audit | Append-only sensitive-change log; no update/delete path |
| Tenancy | Every operational row has `company_id`; scope enforced in queries, jobs, exports, policies |
| Privacy | Encrypt national ID/bank account; hash for exact search; no raw PII in logs |
| Performance | 250 employees × 12 months × ~100 lines ≈ 300k rows/year; indexed MySQL; batched calculation |
| Concurrency | Per-employee transaction + final status transaction; optimistic `version` on run |
| Availability | Single-server MVP; backup/restore tested; no false HA claim |
| Accessibility | WCAG 2.2 AA target; keyboard, focus, labels, errors, contrast, 320px reflow, 200% zoom |
| RTL | `dir="rtl"` on `html`; logical CSS properties; mixed-direction handling |
| Localization | Persian UI, Jalali dates, explicit rial/toman labels; Latin digits in machine exports |
| Offline/on-prem | Local assets; no runtime CDN; same code deployable on customer server |
| Browser support | Current Chrome/Edge/Firefox/Safari; no IE11 |

### 4.3 Roles

| Role | Main work | Access boundary |
|---|---|---|
| Owner/manager | Cost decisions, final approval, reports | Read reports; approve payroll; no silent edit of calculated lines |
| Accountant | Data entry, calculation, reconciliation, statutory exports | Write in open period; cannot delete audit; approval only if explicitly granted |
| HR/admin | Employee file, contract, attendance, simple leave | Write in own domain; sensitive payroll view limited |
| Employee | View own payslip; leave request (V2) | Own data only; not in MVP self-service |
| Support | Troubleshoot with customer consent | Time-limited, audited; not a normal tenant role |

Server-side authorization is mandatory. Hiding a menu item is not authorization.

### 4.4 Open requirements that must not be guessed

| Topic | Why it is open | Handling |
|---|---|---|
| Full payroll formula details | The report specifies principles and selected values, not a complete accountant-approved formula package | Co-author a rule specification with accountants; no production calculation before G4 |
| Insurance/tax portal file formats | Not tested against a real accepted file | Versioned exporters; do not claim portal acceptance; obtain real samples |
| Bank payment file format | No bank specified; `payment_batches` exists but feature ownership is unclear | Generic reviewed payment extract only until a real format is supplied |
| “Accounting export” in MVP vs V2 | Report's narrative mentions it; F21 is V2 | MVP provides reconciliation extracts; formal GL journal remains V2 |
| National ID / insurance number validation | Algorithm and format need authoritative confirmation | Implement only after source/test vectors; mark unresolved before that |
| Workweek and official holidays | The 35-table model omits a holiday table; workweek is not specified | Add a `holidays` table and company workweek configuration; validate with accountant |
| Data retention period | Legal retention not established in the report | Retain financial history indefinitely until legal review; do not delete |
| Negative net pay | Report says review it; blocking vs warning not specified | Warning + explicit acknowledgment initially; accountant decision required |
| Segregation of duties | Report assigns approval to owner but does not forbid accountant approval | Configurable permission; document actual policy before build |

---

## 5. Skill discovery and installation

### 5.1 Existing skills preserved

The following skills were already installed under `~/.agents/skills` and were **not overwritten**:

- `animate`
- `design-taste-frontend`
- `find-skills`
- `impeccable`

### 5.2 Repository inspected

- Repository: `https://github.com/sickn33/agentic-awesome-skills`
- Verified via GitHub API on 2026-12-13: default branch `main`, MIT license, ~53 MB, ~56k tree entries, **3,370 top-level `skills/*/SKILL.md` files**, and 3,475 records in the supplied skill index (including nested/duplicated entries).
- Full clone was attempted but failed with `early EOF`; the repository tree and selected raw files were retrieved through the GitHub API/raw endpoints instead. No untrusted script was executed.
- The repository's README confirms OpenCode is a supported target and documents direct skill installation.
- Each selected skill's `SKILL.md` and supporting files were downloaded to a staging directory, inspected, and scanned for destructive/network commands before installation.
- Installation location: `~/.agents/skills/<skill-name>` (the location already discovered by OpenCode).
- Verification: OpenCode's native `skill` tool loaded `architecture` successfully; the new skills then appeared in the session's available-skill list.

### 5.3 Installed AAS skills (26)

The four preserved external skills are `animate` (`emilkowalski/skills@8191efe`), `design-taste-frontend` (`Leonxlnx/taste-skill@952435f`), `find-skills` (`vercel-labs/skills@d6a9216`), and `impeccable` (`pbakaus/impeccable@skill-v4.13.11`). Total installed: 30. Full provenance and install commands: `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`.

| Skill | Purpose | Installed |
|---|---|---|
| `using-agent-skills` | Meta-routing, assumptions, scope discipline, verification | Yes |
| `web-project-brainstorming` | Product/web discovery and scoping | Yes |
| `spec-driven-development` | Specification before code | Yes |
| `writing-plans` | Bite-sized implementation plans with verification | Yes |
| `architecture` | Architecture trade-offs and ADR framework | Yes |
| `architecture-patterns` | Modular monolith, clean/hexagonal/DDD boundaries | Yes |
| `documentation-and-adrs` | Durable documentation and ADR lifecycle | Yes |
| `context-engineering` | Context hierarchy and cross-session handoff | Yes |
| `clean-code` | Naming, functions, error handling, maintainability | Yes |
| `code-review-and-quality` | Five-axis review: correctness, readability, architecture, security, performance | Yes |
| `lint-and-validate` | Run configured checks and report what did/did not run | Yes |
| `systematic-debugging` | Root-cause investigation before fixes | Yes |
| `test-driven-development` | Failing behavioral test first | Yes |
| `verification-before-completion` | No completion claim without evidence | Yes |
| `laravel-expert` | Idiomatic Laravel engineering baseline | Yes |
| `laravel-development-workflow` | Repository-native Laravel implementation and proportionate verification | Yes |
| `laravel-security-audit` | Laravel-specific security audit | Yes |
| `database-design` | Schema, keys, indexes, migrations | Yes |
| `api-patterns` | API design decisions for future integrations | Yes |
| `security-and-hardening` | Threat modeling, OWASP, input/auth/data hardening | Yes |
| `build-ui` | UI build/review workflow | Yes |
| `ui-states` | Empty/loading/error/offline/permission states | Yes |
| `web-design-system` | Design tokens and DESIGN.md | Yes |
| `accessibility-compliance-accessibility-audit` | WCAG-scoped audit and remediation | Yes |
| `playwright-skill` | Node/Playwright browser automation and responsive checks | Yes |
| `web-performance-optimization` | Measure-first performance work | Yes |

### 5.4 Intentionally excluded (examples)

| Skill | Reason |
|---|---|
| `code-reviewer` | Vague/truncated description; replaced by stronger `code-review-and-quality` |
| `webapp-testing` | Requires Python Playwright; Python was not available at selection time; replaced by Node-based `playwright-skill` |
| `design-system`, `ui-tokens` | Target support blocked or package-specific; project uses Bootstrap tokens and `web-design-system` |
| `animation-performance`, `frontend-design` | Existing `animate`, `design-taste-frontend`, `impeccable` cover the need; admin UI has limited motion |
| `backend-architect` | Generic microservices emphasis conflicts with the report's modular monolith |
| `saas-multi-tenant` | PostgreSQL/TypeScript-specific; project is MySQL/PHP with `company_id` tenancy |
| `payroll-finance`, `salary-wage-accounting` | Indian payroll terminology (HRA/DA/TDS/PF); explicitly not payroll calculation; risk of importing wrong legal concepts |
| `app-builder` | Broad orchestrator that may impose a stack; report already fixes the stack and scope |
| `brain-to-docs`, `architecture-decision-records`, `planning-and-task-breakdown` | Overlap with selected documentation/planning skills; avoid duplicate instruction sets |
| `api-security-best-practices` | Overlaps `security-and-hardening` and `laravel-security-audit` |
| `seo-audit` | Not relevant to an authenticated payroll back office |
| `odoo-hr-payroll-setup`, `accounting-audit-system-builder` | Odoo/foreign accounting setup; not this product |

Full details, paths, dependencies, and license notes: `docs/SKILLS_REPORT.md`.

### 5.5 Skill limitations recorded

- `playwright-skill` is installed, but Playwright and Chromium are absent in the current container; the prior session's smoke test passed with system Chromium 158. There is still no application to test, so browser automation is deferred until both are reinstalled and the app exists.
- `lint-and-validate` helper scripts cover Node/Python, not PHP; for this project use Composer/Pint/PHPUnit directly.
- `laravel-expert` mentions Laravel 10/11+; Laravel 13 behavior must be verified against official docs before use.
- Skills are workflow instructions, not proof of correctness. They do not replace tests, accountant approval, or security review.

---

## 6. Recommended technology stack

### 6.1 Verified stack

| Layer | Decision | Verified version / basis | Notes |
|---|---|---|---|
| Language | PHP 8.4.x | 8.4.28 current; security to 2028-12-31 | Active support ends 2026-12-31; plan upgrade evaluation |
| Framework | Laravel 13.x | 13.46.0; PHP ^8.3; security to 2028-03-17 | Report baseline retained |
| Database | MySQL 8.4 LTS | 8.4.13; support to 2029-04-30; EOL 2032-04-30 | Production requirement; Alpine lacks 8.4 |
| Web server | Apache 2.4.x | Alpine 2.4.72 | Production parity; PHP-FPM |
| UI | Blade + Bootstrap RTL 5.3.x | 5.3.9 | Local static assets; no build tool |
| Font | Vazirmatn 33.x | 33.0.3 | Self-hosted; OFL license |
| JS | Alpine.js 3.x | 3.17.6 | Light interactions only |
| Charts | Chart.js 4.x | 4.6.3 | Only where a chart adds decision value |
| Jalali | Verta 9.x | 9.3 | Report said “1.x”; corrected |
| Excel | PhpSpreadsheet 5.x | 5.12.0 | Requires ext-gd/zip/xml/etc.; report said “2.x” |
| RBAC | spatie/laravel-permission 8.x | 8.6.1 | Supports Laravel 13; report said “6.x” |
| Queue | Laravel database queue | Laravel 13 | No Redis |
| PDF | Browser print CSS (A4) | — | No server PDF dependency in MVP |
| Tests | PHPUnit 12.5.x | Laravel 13 skeleton uses ^12.5.12 | PHPUnit 13 also compatible; 12.5 preferred |
| VCS | Git 2.x | 2.56.1 | Initialize repository in Phase 0 |
| Static analysis | Laravel Pint (required); PHPStan/Larastan (proposed) | Pint in skeleton | Do not add tools without approval |

### 6.2 Why the report's stack is retained

- The builder's existing PHP/MySQL/XAMPP experience reduces delivery risk.
- Blade + Bootstrap RTL is sufficient for form-heavy payroll workflows; a JavaScript SPA adds build and skill overhead without solving a measured problem.
- A modular monolith matches one developer, one database, and ≤250 employees.
- MySQL 8.4 provides transactions, JSON, `CHECK` constraints, window functions, and the hosting compatibility the report requires.
- The database queue is adequate for MVP-scale exports and notifications; Redis is unnecessary.
- Browser print CSS avoids a server-side PDF dependency and gives users a familiar A4 result.

### 6.3 Version corrections and why they are not architecture changes

The report's version column is partly stale. The **architecture** is unchanged; the **package baselines** are corrected to currently maintained, Laravel-13-compatible releases:

| Report | Verified | Reason |
|---|---|---|
| spatie/laravel-permission 6.x | 8.6.1 | 6.x does not target Laravel 13; 8.x requires PHP ^8.3 and supports Laravel 12/13 |
| PhpSpreadsheet 2.x | 5.12.0 | Current major; API must be verified before use |
| Verta 1.x | 9.3 | Current major; conversion API must be verified |
| PHPUnit 11.x | 12.5.x | Laravel 13 skeleton baseline; 13.x is also allowed by Laravel, but 12.5 is the safer skeleton parity |
| Bootstrap 5.3.x | 5.3.9 | Same minor line |
| Vazirmatn 33.x | 33.0.3 | Same major line |

These corrections are recorded in ADR-002. They do not authorize adding dependencies beyond the report.

### 6.4 PHP 8.4 support risk

PHP 8.4's active support ends **2026-12-31**; security support continues to **2028-12-31**. Laravel 13 supports PHP 8.3–8.6. The report rejected PHP 8.5 because of XAMPP compatibility risk.

**Decision:** retain PHP 8.4.x for the initial build to preserve the report's XAMPP/Windows assumption, but record a mandatory review before production:

- verify the current XAMPP/Windows PHP 8.4 build and required extensions;
- verify PHP 8.5 compatibility with Laravel 13 and all selected packages;
- if PHP 8.4 becomes a security-only runtime with no XAMPP blocker, plan an upgrade before the first paid pilot.

This is not silently changing the stack; it is an explicit support-window risk.

### 6.5 Environment parity risk

The current agent machine cannot run the proposed stack:

- PHP/Composer/MySQL/Apache are absent;
- Alpine offers PHP 8.4 and Apache 2.4, but `mysql` is MariaDB 11.8, not MySQL 8.4, and `composer` depends on PHP 8.5;
- Chromium and Playwright were present in the prior session (Chromium 158 / Playwright 1.57) but are absent in the current container; browser checks are deferred, and there is no application to test yet.

**Options:**

| Option | Pros | Cons | Recommendation |
|---|---|---|---|
| A. Windows + XAMPP as report assumes | Matches builder experience; MySQL 8.4 possible | Not the agent machine; manual setup; parity drift | Use for developer workstation |
| B. Linux VM/VPS with PHP 8.4 + MySQL 8.4 + Apache | Production parity; automatable | Requires provisioning; not available yet | **Preferred** for verification |
| C. Alpine dev stack with MariaDB 11.8 | Fast agent-side smoke tests; packages available | Not MySQL 8.4; SQL/behavior drift; must not be called production parity | Dev-only fallback with explicit approval |
| D. Docker | Reproducible | Report excludes Docker in MVP; extra infrastructure | Rejected for MVP; revisit only with approval |

Do not claim tests pass on MySQL 8.4 until they run on MySQL 8.4.

---

## 7. Architecture proposal

### 7.1 Style

**Modular monolith** on Laravel: one deployment, one database, explicit module boundaries, no network hops between modules. This is the report's baseline and the simplest architecture that satisfies the domain.

```
app/
  Modules/
    Shared/
      Money/            # integer rial value object, arithmetic, rounding
      Jalali/           # conversion, period, calendar
      Tenancy/          # company context, global scope, policies
      Audit/            # append-only audit writer
      Support/          # result types, IDs, clock
    Identity/           # users, roles, permissions, sessions
    Organization/       # companies, branches, departments, positions
    People/             # employees, contracts, allowances, changes, documents
    Time/               # attendance imports, punches, days, leave entries
    Payroll/            # periods, runs, items, lines, adjustments, payslips
    Rules/              # packs, values, brackets, insurance rates, resolver
    Statutory/          # insurance/tax filings, errors, deadlines
    Reporting/          # operational/statutory read models
    Notifications/      # deadline/error/approval notices
    Integrations/       # Excel, payment extracts, device adapter (V2)
    Operations/         # backup/restore, health, maintenance (F17)
  Shared/               # Laravel-shared helpers only if not domain-specific
```

`Operations` is added as a thin module because F17 is mapped to “Operations” in the report's feature matrix, while the report's module list omits it. This resolves the internal inconsistency without changing F17's meaning. See ADR-001.

### 7.2 Module dependency rules

1. A module may depend on `Shared` and on another module's **public contract** (interface/DTO/event), never its internal Eloquent model.
2. Cross-module foreign keys are allowed only to stable identities: `companies`, `employees`, `users`.
3. Reports do not join another module's internal tables directly; `Reporting` owns read models/views.
4. Heavy work goes to database-queued jobs; domain events are `PayrollApproved`, `FilingFailed`, `AttendanceImported`.
5. No module reaches into a controller or view of another module.
6. Domain calculations do not access the database. `PayrollCalculator` receives a resolved input DTO and a rule pack snapshot.

### 7.3 Request flow

```
HTTP
 → middleware (auth, tenant, CSRF, throttle)
 → FormRequest validation
 → Controller (thin)
 → Application service / action
 → Domain (pure rules, value objects)
 → Repository / Eloquent
 → MySQL
 → Blade view / file export / JSON
```

- Controllers orchestrate, not calculate.
- Form Requests validate all input server-side.
- Policies authorize records, not just routes.
- Blade escapes by default; raw HTML output is prohibited unless explicitly sanitized.
- Errors are Persian, actionable, and free of PII; technical detail goes to logs with a correlation ID.

### 7.4 Rules engine

Core contracts:

- `RulePackResolver::for(Company $company, CarbonImmutable $payDate): RulePack`
  - selects the active pack by effective date;
  - errors on no active pack;
  - errors on overlapping active packs;
  - never silently falls back to the latest row.
- `RulePackSnapshot`: immutable DTO containing values, brackets, insurance rates, flags, checksum.
- `PayrollInput`: contract, allowances, attendance days, leave, adjustments, prior-period context.
- `PayrollCalculator`: pure functions; input + snapshot → itemized result.
- `PreflightChecker`: runs before calculation and before export; returns `blocking[]` and `warning[]` with codes, messages, and entity references.
- `InsuranceExportBuilder`, `TaxExportBuilder`, `PayslipBuilder`: produce versioned outputs from the calculated result.
- `CalculationHasher`: canonical serialization + SHA-256; same input + same pack → same hash.

**No rate, ceiling, exemption, or legal formula is hard-coded in PHP/Blade/controllers.** Values live in effective-dated rule tables and are referenced by key.

### 7.5 Payroll run lifecycle

```
draft → calculating → calculated → in_review → approved → locked
                                      ↘ rejected
```

- `draft`: period open, data editable.
- `calculating`: job running; optimistic `version` prevents concurrent runs.
- `calculated`: results available; no approval yet.
- `in_review`: reviewer is examining variances/preflight.
- `approved`: authorized approval recorded; no edits to items/lines.
- `locked`: exports and archive complete; financial records immutable.
- `rejected`: review sent back with reason; a new calculation creates a new run version.

Corrections never mutate a locked run. They create a new run with `run_no + 1` and `supersedes_run_id`, or an adjustment in the current period.

### 7.6 Tenancy

- `companies` is the tenant root.
- Every operational table carries `company_id`.
- A `CompanyContext` is established from the authenticated user and never trusted from request input.
- Eloquent global scopes are a safety net, not the only control: policies, query scopes, jobs, exports, and file downloads all re-check company scope.
- Jobs serialize `company_id`; a job that cannot resolve a company fails closed.
- Cross-tenant IDs are rejected with 404/403, not “found but forbidden” data leakage.

### 7.7 Concurrency and transactions

- One transaction per employee calculation, so one bad employee does not corrupt the whole run.
- A final short transaction updates run status and totals.
- `payroll_runs.version` is an optimistic lock; approval re-checks status and version.
- `SELECT ... FOR UPDATE` or equivalent is used for the approval transition.
- Unique constraints (`pay_period_id + run_no`, `payroll_run_id + employee_id`) protect against duplicates.
- Long exports are queued; the UI shows progress and a download link when ready.

### 7.8 Caching and queues

- Database queue only; no Redis.
- Cache only derived, non-authoritative data; rule packs and payroll results are read from the database.
- Queue jobs: attendance import post-processing, payroll calculation batches, export generation, notifications, backup verification.
- Failed jobs are visible to operators; retries are bounded and idempotent.
- Scheduler: daily backup, deadline reminders, stale-session cleanup, queue health check.

### 7.9 Deployment topology

```
Browser (RTL, local assets)
   │ HTTPS
Apache 2.4 + PHP-FPM 8.4
   ├── Laravel 13 application
   ├── queue worker (database queue)
   ├── scheduler (cron)
   └── private storage (documents, exports, backups)
          │
       MySQL 8.4 LTS
```

- Single VPS or customer on-prem server for MVP; no Docker requirement.
- SSL mandatory; `APP_ENV=production`; `APP_DEBUG=false`.
- Apache document root points to `public/`; application/storage outside the web root.
- Deploy with `composer install --no-dev --optimize-autoloader`, `php artisan migrate --force`, config/route/view cache.
- Backups are encrypted and stored outside the web root; restore is tested.

### 7.10 Observability and failure handling

- Structured application logs with correlation IDs; no national ID, bank account, salary amount, or password in logs.
- Audit log is a product feature, not a log file.
- Failed jobs and backup failures create operator notifications.
- Health checks: database connectivity, queue backlog, storage writability, last successful backup.
- No claim of high availability; the MVP is a single-server product with tested backups.

---

## 8. Frontend strategy

### 8.1 Principles

- Persian-first, genuine RTL, not a “theme.”
- Server-rendered Blade; minimal JavaScript; no SPA.
- Bootstrap 5.3 RTL as the layout/component base; local CSS overrides through design tokens.
- Vazirmatn self-hosted.
- Alpine.js only for local interactions (modals, disclosure, dependent selects, import preview).
- Chart.js only where a chart answers a real question; no decorative dashboards.
- Browser print CSS for A4 payslips.

### 8.2 No build tool

The report requires a simple XAMPP-compatible deployment. The frontend will use:

- committed static vendor assets in `public/vendor/` (Bootstrap RTL, Vazirmatn, Alpine, Chart.js) with licenses;
- project CSS/JS in `public/css` and `public/js`;
- no Vite/npm build requirement at runtime;
- no CDN dependency, so on-prem/offline deployment works.

Trade-off: no tree-shaking or bundling. For this form-heavy app, the payload is small and the operational simplicity is worth more than a build pipeline. Revisit only if measured performance requires it.

### 8.3 Page structure

- RTL sidebar + top bar with company, current Jalali period, user menu.
- Breadcrumbs and page title.
- One primary action per screen; destructive/financial actions visually secondary and confirmed.
- Forms use visible labels, fieldsets/legends for insurance/tax groups, help text, and an error summary.
- Tables use pagination, filters, sticky headers where useful, and a responsive card layout on narrow screens.
- Status is communicated with text + icon, never color alone.

### 8.4 Key screens (MVP)

1. Login, logout, password reset.
2. Dashboard: period status, deadlines, preflight issues, recent runs.
3. First-run company setup and rule-basis confirmation.
4. Company/branch/department/position settings.
5. Employee list and file (personal, contract, allowances, salary changes, documents, dependents).
6. Attendance import wizard (upload → map columns → preview → row errors → commit).
7. Attendance correction with mandatory reason.
8. Pay periods.
9. Payroll run workspace (preflight → calculate → review → approve → lock).
10. Payslip list and A4 print.
11. Insurance list/preflight/export.
12. Tax report.
13. Reports/reconciliation extracts.
14. Rule packs and change comparison.
15. Users/roles/permissions.
16. Audit log.
17. Notifications/deadline calendar.
18. Backup/restore operations (restricted).

### 8.5 Frontend performance

- Local static assets, compressed and cache-busted.
- No large client-side data grids; server pagination.
- Avoid loading all employees for a select; use search/remote select with bounded results.
- Defer Chart.js and non-critical JS.
- Target fast first render on a modest Iranian SME connection; measure before optimizing.
- Print CSS must not load interactive JS.

Details: `docs/UI_UX_GUIDELINES.md`.

---

## 9. Backend strategy

### 9.1 Application services

| Service | Responsibility |
|---|---|
| `CompanySetupService` | Company/branch/first-period setup, basis confirmation |
| `EmployeeService` | Employee file, contracts, allowances, salary changes, documents |
| `AttendanceImportService` | File validation, mapping, preview, row errors, idempotent commit |
| `AttendanceCorrectionService` | Reasoned correction with audit |
| `LeaveEntryService` | Basic MVP leave entry (type/date/approval); full workflow/balances are V2 |
| `PayPeriodService` | Jalali period creation/validation, holiday/workday resolution |
| `RulePackService` | Draft/compare/approve/activate packs; checksum |
| `PreflightService` | Blocking/warning checks before calculation and export |
| `PayrollCalculationService` | Batch orchestration, per-employee transactions, result persistence |
| `PayrollReviewService` | Variance/joiner/leaver/negative-net/ceiling views |
| `PayrollApprovalService` | Authorization, hash, lock, audit |
| `PayslipService` | Render/printable data, totals reconciliation |
| `InsuranceExportService` | Build/verify/export insurance list |
| `TaxReportService` | Monthly/annual tax calculation/report |
| `AuditService` | Append-only sensitive event recording |
| `BackupService` | Encrypted backup, verification, restore runbook |
| `NotificationService` | Deadline/approval/failure notices |

### 9.2 Validation

- Form Requests for all writes.
- Domain invariants in value objects/services (e.g., non-overlapping contracts, effective dates, positive amounts where required).
- Database constraints as the last line of defense.
- Import validation returns row-level errors; no silent partial save.
- File validation: MIME, extension, size, row limit, checksum, formula-injection handling for CSV/XLSX exports.
- Numeric input: reject floats for money; parse Persian/Latin digits explicitly; no locale-dependent casting.

### 9.3 Error handling

- Domain exceptions map to Persian user messages with a stable error code.
- Validation errors are field-specific + summary.
- Unexpected errors get a correlation ID; no stack trace or PII in the UI.
- Financial operations fail closed; partial writes are rolled back.
- Exports that fail preflight are not produced silently.

### 9.4 Background jobs

- Database queue with retries/backoff.
- Idempotency keys for imports and exports.
- Bounded batch size (e.g., 500 employees per job; configurable, not a legal rule).
- Job logs record company, run, and user IDs, not salary values.
- A job cannot run without an explicit company context.

### 9.5 API position

MVP is server-rendered Blade; there is **no public API**. Internal contracts are application services/DTOs. If a future employee self-service or integration API is approved:

- `/api/v1` with versioning;
- token auth (Sanctum) and per-tenant scopes;
- idempotency keys for writes;
- pagination, filtering, stable error envelope;
- contract tests and OpenAPI documentation.

Do not build speculative endpoints now. See `docs/api/API_REFERENCE.md`.

---

## 10. Database strategy

### 10.1 Principles

- MySQL 8.4 LTS, InnoDB, `utf8mb4`.
- Money: `BIGINT UNSIGNED` rials; percentages `DECIMAL(7,4)`; no `FLOAT`/`DOUBLE` for money.
- Dates: `DATE` for business dates; `DATETIME(6)` UTC for timestamps; Jalali year/month stored alongside Gregorian boundaries in `pay_periods`.
- Artificial `BIGINT` primary keys; natural keys as unique constraints (e.g., `company_id + national_id_hash`).
- Effective dating on rules, allowances, contracts, salary changes.
- Immutable financial records; `RESTRICT` for legal/financial FKs; `SET NULL` for user references so history survives staff turnover.
- PII encrypted; blind-index hash for exact lookup/uniqueness; no raw PII in logs.
- Every operational table has `company_id`; composite indexes lead with `company_id` where queries are tenant-scoped.

### 10.2 The 35 report tables plus necessary refinements

The report defines 35 domain tables, including `leave_types` and `leave_entries` for basic MVP leave entry. The proposed schema preserves them and adds these documented refinements:

| Refinement | Reason |
|---|---|
| Add `holidays` | F07 requires variable official holidays; the 35-table list omits them |
| Add `rule_sources` | Source traceability for rule values beyond free-text notes |
| Add explicit basis fields to `companies` (`housing_basis`, `insurance_total_basis`, `rounding_policy`) | No hidden defaults for legal ambiguities; choices are per company and audited |
| Add `companies.workweek` (JSON) or `company_calendars` | Workweek is not specified; must be configurable and auditable |
| Add snapshot columns to `payroll_items` (employee name, national ID hash, insurance number, position title, branch name) | Historical payslips must not change when the employee profile changes |
| Add `payroll_runs.input_snapshot` / `calculation_hash` / `rule_pack_checksum` | Reproducibility and investigation |
| Add `attendance_import_batches.errors_json` and `file_hash` | Row-level error report and duplicate-file detection without a new table |
| Use spatie's standard RBAC tables (`model_has_roles`, `role_has_permissions`) instead of `user_roles` / `role_permissions` | Avoid fighting the selected package; logical model preserved; document mapping |
| Keep `payslips` derivable from frozen items; materialization is an open question | Avoid adding an unapproved table; totals must still reconcile |
| Add Laravel framework tables (`sessions`, `jobs`, `failed_jobs`, `cache`, etc.) | Framework runtime, not domain tables; excluded from the 35 count |

These are design refinements, not silent scope expansion. Each is recorded in ADR-003.

### 10.3 Critical constraints

- `employees`: `UNIQUE(company_id, national_id_hash)`, `INDEX(company_id, status)`, `INDEX(company_id, insurance_number)`.
- `contracts`: index `(employee_id, start_date, end_date)`; active-contract overlap prevented in service + DB-safe checks.
- `attendance_days`: `UNIQUE(employee_id, work_date)`.
- `attendance_punches`: `UNIQUE(employee_id, punch_at, direction, source_hash)`.
- `leave_entries`: index `(employee_id, start_date)`; overlap/approval invariants in the service.
- `pay_periods`: `UNIQUE(company_id, year_jalali, month_jalali)`.
- `payroll_runs`: `UNIQUE(pay_period_id, run_no)`; index `status`.
- `payroll_items`: `UNIQUE(payroll_run_id, employee_id)`.
- `rule_values`: `UNIQUE(rule_pack_id, key, effective_from)`; index `key`.
- `tax_brackets`: `CHECK(lower_bound < upper_bound)`, `UNIQUE(rule_pack_id, order_no)`.
- `insurance_rates`: `UNIQUE(rule_pack_id, component_code, effective_from)`.
- `audit_logs`: `INDEX(company_id, created_at)`, `INDEX(entity_type, entity_id)`; application has no update/delete path.

### 10.4 Encryption and search

- `national_id_encrypted`, `national_id_hash` (HMAC-SHA-256 with a separate key), `national_id_last4` for display.
- Bank account/Sheba encrypted; last 4 digits for display; exact lookup via hash if needed.
- Dependents' national IDs treated the same way.
- Encryption keys live in environment/secret storage, not in the repository; key rotation is planned.
- Laravel's `encrypted` cast may be used, but blind indexing and key separation are explicit requirements.

### 10.5 Data volume and indexes

250 employees × 12 months × ~100 lines ≈ 300k payroll lines/year. This is small for MySQL 8.4 with proper indexes. Avoid N+1 queries; use aggregate queries and pagination on review screens. Archive/retention is a legal decision, not an engineering guess.

Full table catalog, relationships, and index rationale: `docs/database/DATABASE_SCHEMA.md`.

---

## 11. Security and privacy strategy

### 11.1 Threat model summary

The system handles salary, identity, bank, and employment data. Primary threats:

- cross-tenant data access / IDOR;
- privilege escalation (accountant → owner approval);
- sensitive data in logs, exports, browser storage, or error pages;
- CSRF/XSS/SQL injection/mass assignment;
- unsafe file upload/import;
- unauthorized download of payslips/documents/exports;
- tampering with audit or approved payroll;
- backup theft or failed restore;
- dependency compromise;
- insider/support misuse.

### 11.2 Controls (MVP)

| Area | Control |
|---|---|
| Authentication | Laravel session auth; Argon2id; strong password policy; login throttling; secure cookies (`HttpOnly`, `Secure`, `SameSite=Lax/Strict`); session regeneration |
| Authorization | spatie permissions + Laravel policies; server-side checks on every route/action; record-level policies; no reliance on hidden menus |
| Tenancy | `company_id` on all operational rows; `CompanyContext`; scoped queries/jobs/exports; cross-tenant tests |
| Input | Form Requests; allowlists; file validation; integer parsing; no mass assignment of sensitive fields |
| Output | Blade escaping; no raw HTML; CSV formula-injection mitigation; safe download headers |
| CSRF | Laravel CSRF on all state-changing forms; no GET mutations |
| SQL | Eloquent/query builder bindings; raw SQL only with bindings and review |
| PII | Encrypt national ID/account; HMAC blind index; mask in UI/logs/exports where full value is unnecessary |
| Audit | Append-only `audit_logs`; actor, action, entity, before/after (redacted), reason, request ID, IP; no update/delete path |
| Files | Private storage outside web root; authorized downloads; checksum; no executable uploads |
| Backups | Encrypted; access restricted; restore tested; backup failures notified |
| Dependencies | `composer audit`; lock file; review before updates |
| Headers | HTTPS, HSTS (where appropriate), CSP, `X-Content-Type-Options`, `Referrer-Policy`, frame protection |
| Rate limits | Login, password reset, imports, exports, expensive reports |
| 2FA | V2 for owner/manager; MVP strong password + throttle + login notification |

### 11.3 Deferred controls

- 2FA, SSO, IP allowlists, hardware keys.
- Automated SIEM integration.
- Database-level audit triggers (application-level append-only is the MVP baseline).
- Full penetration test before commercial release (required, not optional).
- Support impersonation workflow (ops procedure/V2; if built, time-limited, consented, audited).

### 11.4 Security verification

Tests must cover tenant isolation, IDOR, privilege escalation, CSRF, XSS, SQL injection, mass assignment, file upload, export authorization, rate limiting, session fixation, and audit immutability. A checklist or scanner is not proof of security. See `docs/SECURITY.md` and `docs/testing/TEST_STRATEGY.md`.

---

## 12. UI/UX and accessibility strategy

### 12.1 Experience principles

- The user is often an accountant under month-end time pressure, not a software enthusiast.
- Every calculation must be explainable in context: base, quantity, rate, rule source, rounding.
- Approval is a deliberate, informed action; it is never a single accidental click.
- Errors say what happened, which record/field, and what to do next.
- Empty states teach the next step; loading states show progress; permission states explain the boundary without leaking data.
- Destructive/financial actions require confirmation and, where appropriate, a reason.

### 12.2 RTL and Persian

- `<html lang="fa" dir="rtl">`.
- CSS logical properties (`margin-inline`, `padding-inline`, `text-align: start`), not left/right hacks.
- Bootstrap RTL build; no mirrored-component patches that break keyboard order.
- `dir="auto"`/`<bdi>` for mixed Persian/Latin names and identifiers.
- Numeric fields (national ID, bank account, phone, amounts) use `dir="ltr"` where appropriate and tabular numerals.
- Persian text normalization: unify Arabic Yeh/Kaf, handle ZWNJ, trim; store normalized display names.
- Jalali date input: explicit year/month/day controls or a validated Jalali text input; do not use a Gregorian `<input type="date">` as the primary UI.

### 12.3 Accessibility target

Target **WCAG 2.2 AA** for the MVP, verified by a defined test protocol. The report's minimum pre-pilot test:

- full keyboard navigation with Tab/Shift+Tab;
- screen-reader reading of forms (NVDA or equivalent);
- 200% zoom;
- 320 CSS px reflow;
- mixed Persian/English/account-number content;
- national-ID and date validation errors;
- A4 payslip print.

Additional checks: visible focus, skip link, landmarks, labels, error summary with focus transfer, target size ≥24×24 CSS px, contrast ≥4.5:1 for normal text, status not by color alone, reduced-motion support, no keyboard traps.

### 12.4 Motion

Motion is minimal and purposeful: feedback for async actions, disclosure transitions, and focus transitions. No animated payroll tables, no decorative motion, no motion that hides errors. Respect `prefers-reduced-motion`.

### 12.5 Print

- A4 portrait payslip with company header, period, employee, earnings, deductions, employer contributions, net, rule explanations, and footer.
- Page breaks do not split an employee's totals; batch print handles 250 employees without breaking layout.
- Print colors are optional; content remains legible in black and white.
- No interactive controls in print output.

Details: `docs/UI_UX_GUIDELINES.md`.

---

## 13. Testing and QA strategy

### 13.1 Test pyramid

| Level | Scope | Examples |
|---|---|---|
| Unit | Pure domain/value objects | Money arithmetic, rounding, Jalali conversion, tax brackets, insurance ceiling, rule resolver |
| Feature/integration | Application services + DB | Employee/contract rules, attendance import, preflight, payroll lifecycle, approval immutability, exports, RBAC/tenancy |
| Contract | Stable outputs | Export columns/headers/checksums, calculation hash reproducibility, rule-pack checksum |
| Browser/E2E | Critical journeys | Login → setup → employee → import → calculate → review → approve → print → export; permission denied |
| Accessibility | Manual + automated | Keyboard, screen reader, zoom, reflow, errors, contrast, target size |
| Security | Adversarial | IDOR, tenant isolation, privilege escalation, CSRF, XSS, SQLi, file upload, export auth |
| Performance | Measured | 250-employee calculation, review page, import, print batch; set baselines before optimizing |
| Operations | Recovery | Backup/restore, queue failure, migration rollback/dry run |

### 13.2 Golden payroll cases

The report requires 20 golden cases covering: minimum wage, insurance ceiling, tax brackets, leave, overtime, night shift, mid-month contract, termination/settlement, new employee, leaver, below-minimum wage, above-ceiling base, tax exemption, bonus, child allowance, housing 30/9, insurance total 30/33, pending bonus, retroactive correction, and payslip/list difference.

**Status:** not created. They require accountant-approved inputs and expected outputs. Until G4, any fixture is a **proposed, unverified** test fixture and must be labelled as such. Do not encode real employee data.

### 13.3 Verification rules

- A test that was not run is not a passing test.
- A static review is not runtime verification.
- A green unit test does not prove payroll correctness.
- No test may be weakened or deleted to obtain a pass without explanation and approval.
- Every completion claim must cite the exact command and result.
- The `verification-before-completion` skill governs final claims.

Details: `docs/testing/TEST_STRATEGY.md`.

---

## 14. Deployment and operations strategy

### 14.1 Environments

| Environment | Purpose | Data |
|---|---|---|
| Local developer | Build/debug | Synthetic fixtures only |
| Staging | Migration/restore/accessibility/browser tests | Synthetic or anonymized data with approval |
| Production/pilot | Real customer payroll | Real data; encrypted; access-controlled |

### 14.2 Release process

1. Run PHPUnit, Pint, and relevant static checks.
2. Build/copy static assets; verify local asset integrity.
3. Back up database and files; verify backup.
4. Run migrations in a staging clone; test rollback/dry run for destructive changes.
5. Deploy code; run `migrate --force`; clear/rebuild caches.
6. Restart queue workers; verify scheduler.
7. Smoke test: login, company, employee, period, preflight, export.
8. Record release evidence and rollback point.

### 14.3 Backup and restore

- Nightly encrypted database + file backup outside the web root.
- Retention policy configurable; legal retention unresolved.
- Restore test before pilot and at least quarterly.
- Backup failure alerts an operator.
- Never store backups in the repository or a public directory.

### 14.4 Support model

- One-business-day response target (G5), with explicit peak-period coverage.
- Support cannot bypass tenant authorization; any access is consented, time-limited, and audited.
- Runbooks for month-end, new-year rule pack, failed import, failed export, restore.
- Capacity limit on simultaneous pilots; do not promise support that cannot be staffed.

### 14.5 No Docker in MVP

The report excludes Docker for MVP. Deployment is Apache + PHP-FPM + MySQL on a VPS or customer server. Docker may be reconsidered only for CI/reproducibility with explicit approval; it is not part of the product architecture.

---

## 15. Validation gates and evidence plan

### 15.1 Gate definitions

| Gate | Threshold | Evidence artifact |
|---|---|---|
| G1 Pain | ≥8/15 interviewees rank payroll error/insurance rejection/penalty in top 3 | Interview notes, consent, coded pain table |
| G2 Payment | ≥3 paid-pilot commitments (even discounted) | Signed commitment/LOI with payment terms |
| G3 Accuracy | 3 months parallel runs; zero or explainable differences | Reconciliation log, difference explanations, accountant sign-off |
| G4 Professional approval | 2 independent accountants approve rule pack + insurance output | Signed review forms, issue log, resolved changes |
| G5 Support | 1-business-day response and peak coverage committed | Support plan, capacity calculation, escalation path |
| G6 Willingness to pay | ≥3 customers accept pricing model | Pricing interview notes, accepted quotes/commitments |

### 15.2 Interview program

- 10 interviews with HR/finance/accountants + 5 with owners/managers.
- 5 employee tests after a prototype exists.
- Target sample: 10–80 employees, one main branch, at least one payroll/insurance error in 12 months.
- Consent, anonymization, right to stop, no recording without permission.
- Questions about the last real incident and artifacts, not general opinions.
- No price anchoring with a proposed number.

Draft scripts are in `docs/validation/VALIDATION_PLAN.md`.

### 15.3 Gate decision rule

- If G1 and G2 both fail: reject the niche and reconsider N2/N4.
- If only G3 fails: product is not ready; do not release.
- If G4 fails: fix the rule pack; do not calculate production payroll.
- If G5 fails: change the support model.
- If G6 fails: revisit price or ICP.
- A gate may be overridden only by an explicit, written user decision that records the risk and affected scope.

### 15.4 What can be built before the gates

Allowed with explicit approval:

- documentation, ADRs, validation instruments;
- synthetic-data fixtures;
- a clearly labelled non-production prototype of a narrow vertical slice;
- architecture/test harness that does not calculate real payroll or accept real PII.

Not allowed:

- production payroll calculation;
- real employee data;
- statutory submission;
- V2 modules;
- marketing claims of correctness or compliance.

---

## 16. Implementation roadmap

### Phase 0 — Repository and environment readiness

**Goal:** make the project buildable and verifiable.

- Initialize Git; add `.gitignore`, `.editorconfig`, license/notice decisions.
- Provision a PHP 8.4 + MySQL 8.4 + Apache environment with required extensions.
- Scaffold Laravel 13 only after approval; pin `composer.lock`.
- Add PHPUnit/Pint configuration, local static assets, base layout.
- Create CI or a local `scripts/verify` command that runs the same checks.

**Exit:** a clean install, a trivial passing test, and documented environment parity. No payroll logic.

### Phase 1 — Validation and rule evidence (no production code)

**Goal:** close or explicitly assess G1/G2/G4 groundwork.

- Run 15 interviews; code pain evidence.
- Recruit 3 paid pilots.
- Obtain official 1405 sources; reconstruct a traceable rule register from the report and source documents.
- Engage two independent accountants; define the rule specification and golden-case inputs.
- Decide unresolved items: housing basis, 30/33, pending bonus, bank/portal formats, data retention.
- Write the accountant review pack and difference log.

**Exit:** G1 evidence, G2 commitments, a reviewed draft rule specification, and a list of unresolved legal/format questions. G3/G6 remain for pilots.

### Phase 2 — Non-production prototype (only with explicit approval)

**Goal:** a narrow, synthetic-data vertical slice to support interviews and accountant review.

Suggested slice:

1. Company/branch/employee/contract.
2. Draft 1405 rule pack with explicit flags (not approved, not production).
3. One pay period, attendance import (small CSV), preflight, calculation for a small synthetic population.
4. Itemized result + printable payslip + audit log.
5. No real PII, no statutory submission, no production claim.

**Exit:** accountant feedback on explainability and data model; no gate is claimed passed by the prototype alone.

### Phase 3 — Production MVP build (blocked by G1/G2/G4)

Build F01–F18 in vertical increments:

| Increment | Features | Outcome |
|---|---|---|
| 3.1 Foundation | Shared, Identity, Organization, People (F01–F03, F16 base) | Tenant-safe company/employee/contract foundation |
| 3.2 Time | F04–F07 | Import, correction, basic leave entries, Jalali period, holidays |
| 3.3 Rules | F08–F09 | Effective-dated packs, flags, basis confirmation |
| 3.4 Payroll core | F10–F12 | Preflight, calculation, review/approve/lock |
| 3.5 Outputs | F13–F15 | Payslips, insurance list, tax report |
| 3.6 Operations | F17–F18 | Backup/restore, deadlines, penalty simulation |

Each increment requires tests, security review, accessibility checks, documentation, and a demo with evidence.

### Phase 4 — Parallel runs and pilots (G3/G5/G6)

- Three months of parallel runs; reconcile every difference.
- 3 companies, 4–6 weeks minimum, 10–50 employees.
- Measure time for 50-employee payroll; target <2 hours for a familiar accountant.
- Measure preflight detection against known insurance error codes; target ≥90% of known ones.
- Verify 100% printable payslips, backup restore, support response.

### Phase 5 — Release readiness

- Independent security review/penetration test.
- Accessibility verification; performance baselines.
- Backup/restore drill; incident runbook.
- Commercial terms, support capacity, data-processing/consent review.
- Release only when the gates and the report's MVP success criteria are evidenced.

### Phase 6 — V2 (only after G2)

F19–F24, each with its own spec, threat model, acceptance criteria, and customer evidence.

Detailed tasks and acceptance criteria: `docs/plans/IMPLEMENTATION_PLAN.md`; schedule and gate dependencies: `docs/plans/ROADMAP.md`.

---

## 17. Risks, assumptions, and open decisions

### 17.1 Top risks

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Legal/liability from a calculation error | Medium | High | Human approval, review screen, parallel runs, disclaimers, accountant sign-off, insurance if available |
| 1405 rule ambiguity (housing, 30/33) | High | High | Explicit flags, show both bases, audit choice, accountant approval |
| Annual rule change / retroactive correction | Certain | High | Versioned packs, corrective runs, immutable history |
| No primary market evidence | High | High | G1/G2 before production; prototype for interviews |
| Missing source CSVs/research files | High | Medium | Record gap; reconstruct only with labels; obtain originals |
| Single-developer support capacity | Certain | High | Scope limits, runbooks, automated tests, pilot cap |
| Insurance/tax portal format drift | Medium | High | Versioned exports, no auto-submit, real sample tests |
| PII/security breach | Medium | High | Encryption, RBAC, tenancy tests, audit, pen test |
| Environment mismatch (Alpine/MariaDB vs MySQL 8.4) | High | Medium | Provision parity environment; do not claim MySQL tests until run |
| Package/version drift | Medium | Medium | Lock file, composer audit, upgrade ADR |
| Scope creep into HRM/ATS | High | Medium | Explicit V2 list; change control |
| Accessibility failures | Medium | Medium | WCAG 2.2 AA protocol, manual tests, real user feedback |
| Jalali/rounding edge cases | Medium | High | Unit/property tests, golden cases, accountant review |

### 17.2 Assumptions

- The report remains the authoritative product definition unless the user approves a change.
- Initial deployment is one company per installation/tenant; multi-company switching is V2.
- Production uses MySQL 8.4 LTS, not MariaDB.
- The product is Persian-first; English is not a required UI language in MVP.
- Money is stored in rials; toman is a display convenience only.
- Business dates are Gregorian in storage and Jalali in presentation.
- Current Chrome/Edge/Firefox/Safari are the browser targets.
- The product is hosted in Iran or on a customer server; no external CDN is required.
- No real data is used before consent, encryption, and access controls are verified.
- The 1405 figures in the report are unverified until G4.

### 17.3 Open decisions requiring owner/accountant input

1. Exact payroll formula specification and interpretation of each 1405 rule.
2. Housing allowance basis and insurance total basis defaults (no hidden default).
3. Whether the Mehr 1405 bonus is applied, and from which date, after official notification.
4. National ID / insurance number validation rules and test vectors.
5. Workweek, holidays, and Friday/overtime treatment per company.
6. Bank payment file format and whether it is MVP or a generic extract.
7. Whether MVP includes a reconciliation export vs formal accounting journal (F21 is V2).
8. Negative net pay: blocking vs warning with acknowledgment.
9. Segregation of duties: can an accountant approve, or only the owner?
10. Data retention period and deletion policy.
11. Support access mechanism and consent record.
12. PHP 8.4 vs 8.5 before production.
13. Dev environment: Windows/XAMPP vs Linux VM/VPS vs Alpine/MariaDB fallback.
14. CI provider and whether MySQL 8.4 service containers are acceptable in CI only.
15. Pricing model and pilot terms (G6).

---

## 18. Documentation and handoff plan

The repository will maintain:

- product overview and requirements traceability;
- architecture, tech stack, database, security, UI/UX, testing, API docs;
- ADRs for every significant decision;
- validation plan and gate evidence;
- handoff state, completed tasks, known issues, next steps;
- changelog of meaningful changes.

Rules:

- Documentation describes the **actual** repository, not intended functionality.
- Planned features are labelled **Proposed/Blocked**, not “done.”
- Every meaningful task updates the affected docs, tests, and handoff.
- ADRs are never deleted; superseded decisions get a new ADR.
- No secrets, credentials, or real PII in documentation.

At the start of every session, read `AGENTS.md`, `OPENCODE_MASTER_PROMPT_HRM.md`, `FINAL_REPORT_FA.md`, this plan, `docs/handoff/CURRENT_STATE.md`, and `docs/handoff/NEXT_STEPS.md`, then inspect the actual code and Git status.

---

## 19. Approval checklist

Recorded on 2026-12-13: validation assets approved; Linux VM/VPS selected; Phase 2 prototype authorized only after Phase 0. Before **Phase 0** begins, the user should confirm:

- [ ] The product scope and V2 boundaries in this plan are correct.
- [ ] The report remains authoritative; no scope expansion is approved.
- [ ] Full production implementation stays blocked by G1/G2/G4.
- [x] A non-production prototype is allowed only after Phase 0, with synthetic data and persistent non-production labelling.
- [ ] The proposed stack and version corrections are accepted.
- [x] The environment plan is selected: Linux VM/VPS with PHP 8.4 + MySQL 8.4 + Apache.
- [ ] The open decisions list is acknowledged; no legal/payroll rule will be guessed.
- [ ] The documentation structure and handoff process are accepted.
- [ ] **Phase 0 is approved** (Git init, provisioning, Laravel scaffold, RTL shell).

**Next decision:** approve Phase 0. Phase 2 still requires a separate confirmation after Phase 0. See `docs/validation/OWNER_DECISION_2026-12-13.md`.

---

## Appendix A — Feature traceability summary (F01–F18)

| ID | Module | MVP outcome | Key acceptance (report) | Primary screens | Primary tables |
|---|---|---|---|---|---|
| F01 | Organization | Company/branch/department/position | One company + at least two branches/units; every record has `company_id` | Company setup, org settings | `companies`, `branches`, `departments`, `positions` |
| F02 | People | Employee file | Invalid/duplicate national ID or insurance number blocked; PII encrypted | Employee list/file | `employees`, `documents`, `dependents` |
| F03 | People | Contract and allowances | Overlapping active contracts blocked; every salary change effective-dated/approved | Contract tab, salary changes | `contracts`, `allowance_types`, `contract_allowances`, `salary_changes` |
| F04 | Integrations | Attendance import | 250 rows with row-level errors; no silent bad save | Import wizard | `attendance_import_batches`, `attendance_punches` |
| F05 | Time | Attendance records | Duplicate file warned; orphan/pending rows queued for correction; basic leave entries recorded | Import preview, attendance days, leave | `attendance_days`, `attendance_punches`, `leave_types`, `leave_entries` |
| F06 | Time | Correction | Every correction has reason and visible audit | Attendance correction | `attendance_days`, `audit_logs` |
| F07 | Payroll | Jalali period | Duplicate period blocked; month length/holidays handled | Pay periods | `pay_periods`, `holidays` |
| F08 | Rules | Rule pack | No hard-coded rate/ceiling; resolver returns pack by period date | Rule packs | `rule_packs`, `rule_values`, `tax_brackets`, `insurance_rates` |
| F09 | Rules | Basis confirmation | First run opens basis screen; choice audited; no hidden default | First-run basis | `rule_packs`, `audit_logs` |
| F10 | Payroll | Preflight | Blocking errors prevent calculation/export; warnings visible with reasons | Preflight panel | `payroll_runs`, preflight JSON |
| F11 | Payroll | Calculation | 20 golden cases zero/explainable difference | Run workspace | `payroll_items`, `payroll_item_lines` |
| F12 | Payroll | Review/approve/lock | Approved run immutable; correction via new run/adjustment | Review, approval | `payroll_runs`, `payroll_adjustments` |
| F13 | Payroll | Payslip | 250 payslips print without layout break; totals reconcile | Payslip list/print | `payroll_items`, `payroll_item_lines` |
| F14 | Statutory | Insurance list | Expected columns; known error codes reported before export | Insurance preflight/export | `statutory_filings`, `filing_errors` |
| F15 | Statutory | Payroll tax | Tax total matches accountant in 20 golden cases | Tax report | `rule_values`, `tax_brackets`, `statutory_filings` |
| F16 | Identity | RBAC/audit | No unauthorized payroll/payslip access; sensitive changes audited | Users/roles, audit log | `users`, `roles`, `permissions`, `audit_logs` |
| F17 | Operations | Backup/restore | Restore succeeds in test; export covers employee/contract/run | Backup/restore | private storage, `audit_logs` |
| F18 | Statutory | Deadlines | Due dates/warnings on dashboard; penalty scenario visible | Dashboard/deadlines | `notifications`, `rule_values` |

Detailed acceptance, permissions, and tests: `docs/REQUIREMENTS.md`.

---

## Appendix B — Package baseline to verify at install time

| Package | Constraint | Verified latest | Note |
|---|---|---|---|
| `laravel/framework` | `^13.0` | 13.46.0 | Commit lock file |
| `spatie/laravel-permission` | `^8.0` | 8.6.1 | Configure tenancy/teams explicitly |
| `phpoffice/phpspreadsheet` | `^5.0` | 5.12.0 | Verify API with a small import test |
| `hekmatinasser/verta` | `^9.0` | 9.3 | Verify conversion/leap-year tests |
| `phpunit/phpunit` | `^12.5` | 12.5.x | Laravel skeleton baseline |
| `laravel/pint` | `^1.0` | current | Code style |
| Bootstrap RTL | 5.3.x | 5.3.9 | Local static asset |
| Vazirmatn | 33.x | 33.0.3 | Local static asset |
| Alpine.js | 3.x | 3.17.6 | Local static asset |
| Chart.js | 4.x | 4.6.3 | Defer unless needed |

**Do not install blindly:** verify PHP extension availability, Composer platform requirements, license compatibility, and security advisories at install time. Record exact resolved versions in `composer.lock` and the handoff.

---

## Appendix C — Definition of done for this plan

This initialization task is complete when:

- [x] `FINAL_REPORT_FA.md`, `OPENCODE_MASTER_PROMPT_HRM.md`, and `AGENTS.md` were read.
- [x] The repository and environment were inspected; missing files recorded.
- [x] Relevant skills were discovered, inspected, installed, and verified.
- [x] Product scope, MVP/V2 boundaries, roles, workflows, and gates are documented.
- [x] Stack versions were verified against current sources; deviations recorded.
- [x] Architecture, frontend, backend, database, security, UI/UX, testing, and deployment strategies are documented.
- [x] ADRs, roadmap, implementation plan, validation plan, and handoff docs exist.
- [x] No application code or production data was created.
- [x] No validation gate is claimed passed.
- [x] The next action is explicit and awaits approval.

**Not done:** application scaffold, migrations, tests, prototype, pilot evidence, accountant approval. Those are intentionally deferred.
