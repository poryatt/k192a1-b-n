# AGENTS.md — Project Rules for OpenCode

> **Purpose:** Persistent instructions for every AI agent working in this repository.  
> **Product source:** `FINAL_REPORT_FA.md`  
> **Engineering workflow:** `OPENCODE_MASTER_PROMPT_HRM.md`

This file is the repository's always-on operating guide. Read it first, then read the two source documents above before making product, architecture, or implementation decisions.

---

## 1. Mandatory Project Documents and Their Roles

The project root must contain:

```text
project-root/
├── AGENTS.md
├── FINAL_REPORT_FA.md
└── OPENCODE_MASTER_PROMPT_HRM.md
```

Treat these documents as complementary, not competing:

1. **`AGENTS.md` (this file):** persistent repository rules, skill discovery and task routing, source-document precedence, safety constraints, and definition of done.
2. **`OPENCODE_MASTER_PROMPT_HRM.md`:** detailed engineering workflow, project phases, quality requirements, documentation requirements, and cross-model handoff procedure.
3. **`FINAL_REPORT_FA.md`:** authoritative product research and specification: product definition, target users, pain points, MVP/V2 boundaries, feature IDs, business rules, architecture, data model, proposed technology stack, risks, validation gates, and acceptance criteria.
4. **Current explicit user instructions:** may change scope or prior decisions. When an instruction conflicts with the report, explain the conflict and consequences, record the approved change, and update the relevant ADR and documentation.
5. **Actual source code, migrations, tests, and runtime behavior:** authoritative for what has really been implemented. Never document a planned feature as completed unless it exists and is verified.

### Required startup behavior

- If either `FINAL_REPORT_FA.md` or `OPENCODE_MASTER_PROMPT_HRM.md` is missing, do not begin product implementation. Tell the user exactly which file is missing and request that the original file be placed in the repository root.
- Read `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`, run its environment verification, and install only missing components. Do not overwrite existing skills or configurations.
- Read the complete `FINAL_REPORT_FA.md`, not only its executive summary.
- Read the complete `OPENCODE_MASTER_PROMPT_HRM.md` before beginning the project workflow.
- Inspect referenced supporting material when present, including `research/`, `data/`, CSV files, source registers, and `CHANGELOG.md`. Record missing supporting files as gaps; never pretend to have read them.
- Preserve the report's terminology and identifiers, including `F01–F18`, `P01–P25`, `G1–G6`, module names, and database table names.

---

## 2. Skill Discovery, Loading, and Task Routing

Skills are reusable specialist instructions. They are **not** packages, frameworks, or proof that a task has been completed.

### 2.1 Discover the skills that are actually installed

Before planning or coding, inspect the skill catalogue exposed by OpenCode and the relevant `SKILL.md` files. Check the supported locations as applicable:

**Global locations:**

- `~/.config/opencode/skills/`
- `~/.agents/skills/`
- `~/.claude/skills/`

**Project locations:**

- `.opencode/skills/`
- `.agents/skills/`
- `.claude/skills/`

For every selected skill:

1. Confirm that its directory or skill file exists.
2. Read its actual `SKILL.md` before relying on its workflow.
3. Check its description, instructions, dependencies, scripts, references, and safety requirements.
4. Load it using OpenCode's native skill-loading mechanism when available.
5. Use it only when relevant to the current task.

OpenCode loads skill instructions on demand. Do not assume that mentioning a skill name in this file automatically loads it. Do not assume `@skill-name` is a universal invocation syntax. Use the skill IDs actually advertised by the running OpenCode environment and its native skill tool.

Never claim a skill was found, installed, loaded, or executed unless that is confirmed. If a preferred skill is unavailable, state that fact and either find a genuinely installed equivalent or continue without it while documenting the gap.

### 2.2 Preferred skill groups

The names below are **preferred skill IDs to look for**, based on the project's selected skill collections. They are discovery candidates, not a guarantee that every one is installed. Actual installed IDs take precedence.

#### A. Project discovery, product thinking, and architecture

- `web-project-brainstorming` — clarify the problem, users, workflows, and solution options.
- `app-builder` — coordinate application planning and construction.
- `using-agent-skills` — select and sequence relevant skills for the current task.
- `spec-driven-development` — turn requirements into explicit specifications and acceptance criteria.
- `writing-plans` — produce implementation plans before substantial changes.
- `concise-planning` — keep task plans clear and actionable.

#### B. Documentation, decisions, and cross-model context

- `documentation-and-adrs` — record architecture and technical decisions with their rationale.
- `brain-to-docs` — turn project knowledge and decisions into durable documentation.
- `context-engineering` — manage relevant context and prevent loss of project knowledge.
- `architecture-decision-records` — use if this is the actual installed ID for ADR guidance.

#### C. Code quality, maintenance, and debugging

- `clean-code` — maintain readable, maintainable code.
- `code-reviewer` — review significant code changes.
- `lint-and-validate` — run formatters, linters, and static validation appropriate to the repository.
- `systematic-debugging` — find root causes instead of applying speculative fixes.
- `test-driven-development` — use tests to guide implementation where appropriate.
- `verification-before-completion` — verify results before declaring work complete.

#### D. Frontend, UI/UX, and visual design

- `frontend-design` — implement coherent, polished frontend experiences.
- `design-taste-frontend` — improve visual quality, hierarchy, spacing, typography, and composition.
- `web-design-system` — define reusable design tokens and component conventions.
- `build-ui` — implement UI components and screens.
- `ui-states` — handle loading, empty, error, success, disabled, and permission states.
- `animate` — add purposeful motion and interaction feedback.
- `animation-performance` — avoid animation-related performance problems.
- `impeccable` — review and polish visual and interaction details.
- `accessibility-compliance-accessibility-audit` — evaluate accessibility when available.

#### E. Backend, database, and API engineering

- `backend-architect` — structure server-side responsibilities and services.
- `database-design` — model entities, relationships, constraints, indexes, and migrations.
- `api-patterns` — design consistent API contracts and error behavior.
- `api-security-best-practices` — review authentication, authorization, validation, and API security.
- `frontend-api-integration-patterns` — coordinate frontend/server data contracts and error states.

#### F. Testing, performance, and release quality

- `webapp-testing` — test web application flows in a browser when available.
- `web-performance-optimization` — measure and improve performance.
- `seo-audit` — review search discoverability where relevant.
- `verification-before-completion` — confirm the acceptance criteria and test evidence.

### 2.3 Task-to-skill routing

Choose a small set of skills for the task instead of loading everything:

| Task | Skills to look for first |
|---|---|
| New project or major feature discovery | `web-project-brainstorming`, `app-builder`, `using-agent-skills` |
| Requirements and acceptance criteria | `spec-driven-development`, `writing-plans` |
| Architecture or technology decision | `app-builder`, `backend-architect`, `database-design`, `documentation-and-adrs` |
| UI layout, forms, or navigation | `frontend-design`, `design-taste-frontend`, `build-ui`, `ui-states` |
| Animation or interaction polish | `animate`, `animation-performance`, `impeccable` |
| API or server implementation | `backend-architect`, `api-patterns`, `api-security-best-practices` |
| Database schema or migration | `database-design`, `backend-architect`, `test-driven-development` |
| Refactoring or code review | `clean-code`, `code-reviewer`, `lint-and-validate` |
| Bug investigation | `systematic-debugging`, then the relevant domain skill |
| Browser and end-to-end testing | `webapp-testing`, `verification-before-completion` |
| Documentation or model handoff | `documentation-and-adrs`, `brain-to-docs`, `context-engineering` |
| Performance or accessibility audit | `web-performance-optimization`, `accessibility-compliance-accessibility-audit` |

At the beginning of a substantial task, briefly report:

- Relevant skills discovered and loaded.
- Preferred skills that were missing.
- Substitute skills used, with their actual installed IDs.

---

## 3. Product Identity and Scope Protection

The product proposed by `FINAL_REPORT_FA.md` is **«کابین حقوق و بیمه ۱۴۰۵»**, not a generic all-in-one HRM suite.

Unless the user explicitly approves a scope change:

- Preserve the initial ideal customer profile of Iranian SMEs with approximately 10–80 employees; the wider considered range is approximately 10–250 employees.
- Keep the core value focused on explainable payroll and insurance processing, pre-submission checks, traceable corrections, and useful Persian outputs.
- Do not market or design the product as a replacement for a human accountant.
- Do not silently add ATS, recruitment, performance management, training, or broad ERP features to the MVP.
- Respect the MVP/V2 boundaries in the report and map implementation to the report's feature IDs.
- Preserve the emphasis on evidence, review, auditability, human approval, and transparent calculations.
- Never promise “zero errors.”

### Validation gates are real project constraints

Track all six gates and their evidence:

- **G1:** target-customer evidence that the identified problem is among their most important pains.
- **G2:** credible commitments to paid pilots.
- **G3:** parallel payroll runs with zero unexplained differences.
- **G4:** independent accountant review/approval of the rules package and relevant outputs.
- **G5:** realistic support capability during critical periods.
- **G6:** demonstrated willingness to pay and pricing validation.

The report states that primary interviews, accountant approval, and paid pilots had not yet been completed when it was written. Do not mark any gate as passed without current evidence.

Prepare validation plans, architecture, documentation, test fixtures, and clearly labelled non-production prototypes as appropriate. Do not treat these as permission for full production implementation. Full production development must wait for the report's required gates (especially G1, G2, and G4), unless the user explicitly authorizes a documented change to that decision.

---

## 4. Technology and Architecture Baseline

`FINAL_REPORT_FA.md` contains a proposed baseline. Verify versions and compatibility before installation, but do not replace the baseline just because another stack is fashionable.

The report's proposed stack includes:

- PHP 8.4.x
- Laravel 13.x
- MySQL 8.4 LTS
- Apache 2.4
- Blade with Bootstrap RTL 5.3.x
- Vazirmatn
- Alpine.js 3.x
- Chart.js 4.x where charts are useful
- Verta for Jalali date handling
- PhpSpreadsheet for Excel import/export
- `spatie/laravel-permission` for RBAC
- Laravel database queue for the stated MVP scale
- Browser print CSS for A4 payslips
- PHPUnit for tests
- Git for version control
- A modular monolith, not microservices, for the proposed product scale and team constraints

The report's module boundaries include `Shared`, `Identity`, `Organization`, `People`, `Time`, `Payroll`, `Rules`, `Statutory`, `Reporting`, `Notifications`, and `Integrations`.

Rules:

1. Verify current PHP/Laravel/package compatibility, maintenance status, and security advisories before installing dependencies.
2. If the proposed version is unavailable or incompatible, explain the evidence and propose a stable alternative.
3. Record significant deviations in an ADR with context, alternatives, reasoning, consequences, and migration impact.
4. Do not add React, Vue, microservices, Redis, Docker, or extra infrastructure without a measured requirement or explicit approval.
5. Do not confuse the Alpine Linux environment running OpenCode with the intended development or production environment. Inspect and document the actual target environment separately.
6. Never silently change the product architecture because the agent runs on a different operating system.

---

## 5. Payroll, Database, and Financial Data Safety

Follow the domain and data-integrity rules in `FINAL_REPORT_FA.md`:

- Store money as integer Rial values; never use floating-point types for monetary calculations.
- Use suitable fixed-precision decimal types for percentages and rates.
- Store canonical dates/timestamps consistently; present Jalali dates to users. Follow the report's storage/display rules.
- Version rates, thresholds, allowances, and legal rules with effective dates such as `effective_from` and `effective_to`.
- Calculate using the rules effective for the payroll period, not simply the latest database row.
- Treat approved payroll runs and statutory records as immutable; corrections must be traceable.
- Preserve audit history. Do not silently update or delete financial/legal history.
- Enforce company/tenant scope on every relevant query, background job, export, and authorization path.
- Use appropriate primary keys, foreign keys, unique constraints, indexes, and delete restrictions.
- Encrypt sensitive personal fields and do not expose raw national IDs, bank details, or salary information in logs or error messages.
- Make calculations reproducible and retain enough calculation/version metadata to investigate results.
- Use transactions and concurrency controls for critical payroll operations.
- Keep payroll/legal rules in a dedicated, versioned domain layer, not in controllers or templates.
- Build golden test cases and compare against accountant-approved calculations.
- Never guess a legal, tax, insurance, or labor rule. Mark uncertain rules as unresolved until verified against an authoritative source and reviewed by a qualified professional.

The report warns that 1406 values were not verified in the research. Never assume that 1405 figures remain valid for 1406 or later. Require an effective-dated, authoritative source before changing a rules package.

---

## 6. UI/UX, Accessibility, and Design Quality

The interface must be usable by people with different ages, technical abilities, and familiarity with HR/payroll software.

Requirements:

- Persian-first and genuinely RTL across pages, tables, forms, dates, and mixed Persian/Latin content.
- Clear navigation and predictable page structure.
- Plain-language labels and instructions; explain payroll terms in context.
- Readable typography, comfortable font sizes, strong contrast, and appropriate spacing.
- Responsive desktop, tablet, and mobile web layouts.
- Reusable components and consistent design tokens.
- Accessible forms with visible labels, keyboard support, clear focus indicators, and understandable validation messages.
- Explicit loading, empty, error, success, disabled, and permission-denied states.
- Never communicate status through color alone.
- Confirm destructive or financially significant actions.
- Explain calculations where users need to review and trust payroll results.
- Provide clear review, warning, approval, lock, and export steps.
- Use animation only when it improves feedback or comprehension; protect performance and accessibility.

Use the UX and accessibility sources referenced by the report, including WCAG 2.2 and its form/error/RTL references. Verify the current standards and document the criteria actually applied.

---

## 7. Security and Privacy

The application handles salary, identity, bank, and employment information. Security is a core product requirement.

At minimum:

- Implement authentication and server-side authorization.
- Enforce RBAC and record-level policies; hiding a menu item is not authorization.
- Enforce tenant/company isolation across queries, exports, and background jobs.
- Validate inputs on the server.
- Use CSRF protection, secure sessions/cookies, throttling, and suitable password hashing.
- Use parameterized queries/ORM safely and escape rendered output.
- Keep secrets out of source control.
- Encrypt sensitive fields and protect encryption keys.
- Avoid sensitive personal/financial data in application logs.
- Maintain audit trails for sensitive changes and approvals.
- Encrypt backups and test restoration.
- Review dependencies for known vulnerabilities.
- Test access boundaries, tenant isolation, IDOR, privilege escalation, and sensitive exports.

Document security assumptions, threat scenarios, mitigations, and deferred controls. Do not claim a control is implemented until it exists and has been verified.

---

## 8. Required Documentation and Decision Records

Keep documentation aligned with the real repository state. Adapt to an existing good structure instead of duplicating it.

Recommended structure:

```text
project-root/
├── AGENTS.md
├── FINAL_REPORT_FA.md
├── OPENCODE_MASTER_PROMPT_HRM.md
├── README.md
└── docs/
    ├── PROJECT_OVERVIEW.md
    ├── REQUIREMENTS.md
    ├── ARCHITECTURE.md
    ├── TECH_STACK.md
    ├── UI_UX_GUIDELINES.md
    ├── SECURITY.md
    ├── decisions/
    │   ├── ADR-001-frontend.md
    │   ├── ADR-002-backend.md
    │   └── ADR-003-database.md
    ├── plans/
    │   ├── ROADMAP.md
    │   └── IMPLEMENTATION_PLAN.md
    ├── api/API_REFERENCE.md
    ├── database/DATABASE_SCHEMA.md
    ├── testing/TEST_STRATEGY.md
    └── handoff/
        ├── CURRENT_STATE.md
        ├── COMPLETED_TASKS.md
        ├── KNOWN_ISSUES.md
        └── NEXT_STEPS.md
```

For every important architectural/product/technical decision, record an ADR containing:

- Decision ID, title, date, and status.
- Context and problem.
- Requirements and constraints.
- Alternatives considered.
- Chosen option and why.
- Benefits, disadvantages, and tradeoffs.
- Consequences and migration implications.
- Evidence/source references.
- Conditions that would justify revisiting the decision.

After every meaningful task, update the affected requirements, plan, ADRs, API/database docs, test evidence, known issues, and next steps. Keep `CURRENT_STATE.md` factual and `NEXT_STEPS.md` executable.

---

## 9. Development Workflow

For every substantial task:

1. Read the relevant source documents and inspect the actual repository state.
2. Discover and load only the skills relevant to the task.
3. Define the goal, constraints, affected feature IDs, acceptance criteria, and risks.
4. Write or update the plan before significant changes.
5. Implement one coherent vertical slice at a time.
6. Keep code, migrations, tests, and documentation synchronized.
7. Review security, accessibility, maintainability, and performance implications.
8. Run relevant tests, linters, static checks, and builds.
9. Report exact commands and actual outcomes; distinguish passed, failed, and not-run checks.
10. Update handoff documentation and next steps.

Code-quality expectations:

- Small and understandable functions/classes with clear responsibilities.
- Consistent naming, formatting, and types.
- Reuse when it reduces duplication without unnecessary abstraction.
- Explicit validation and predictable error handling.
- No dead code, fake integrations, placeholder business logic, or hardcoded legal rates.
- No unnecessary dependencies or speculative infrastructure.
- Preserve existing working functionality and inspect Git status before risky changes.
- Never overwrite user work, delete data, reset Git history, or run destructive commands without explicit authorization.

### Verification and definition of done

A task is not complete merely because code was written. Before marking it complete:

- Acceptance criteria have been checked.
- Relevant tests and static checks have been executed where feasible.
- Failures and unrun checks are clearly reported.
- Permissions and tenant isolation are reviewed when relevant.
- Documentation reflects the actual code.
- No known regression is hidden.
- The task status is updated with evidence.

Never weaken or delete tests just to obtain a passing result without explaining and approving the change.

---

## 10. Cross-Model Handoff and Session Startup

The repository must contain enough reliable context for a different AI model or a new developer to continue without previous chat history.

At the beginning of every new session:

1. Read `AGENTS.md`.
2. Read `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`; inspect the machine and run its verification. Install only missing components; never overwrite existing skills or configurations.
3. Read `OPENCODE_MASTER_PROMPT_HRM.md`.
4. Read the complete `FINAL_REPORT_FA.md`.
5. Read `README.md` and relevant project documentation.
6. Read `docs/handoff/CURRENT_STATE.md` and `docs/handoff/NEXT_STEPS.md` when they exist.
7. Review relevant ADRs, implementation plans, and test strategy.
8. Inspect actual source code, migrations, dependency manifests, test results, and Git status.
9. Reconcile documentation with implementation before changing anything.

At the end of each substantial work session, update `docs/handoff/CURRENT_STATE.md` with:

- Product goal and approved scope.
- Current G1–G6 validation-gate status and evidence.
- Current architecture and technology stack.
- Implemented features mapped to report feature IDs.
- Important modules, files, migrations, and entry points.
- Latest ADRs and decisions.
- Database/API status.
- Exact tests/checks executed and their results.
- Known bugs, risks, and unverified assumptions.
- Incomplete work.

Update `docs/handoff/NEXT_STEPS.md` with concrete ordered actions, prerequisites, acceptance criteria, and the skills the next agent should discover/load.

Never store credentials, private keys, tokens, or unnecessary personal data in documentation or handoff files.

---

## 11. First Task When Starting This Repository

Do not begin by generating a large amount of application code.

First:

1. Confirm that `FINAL_REPORT_FA.md` and `OPENCODE_MASTER_PROMPT_HRM.md` exist in the project root.
2. Read both documents completely.
3. Inspect the research/data files referenced by the report and identify missing items.
4. Discover the installed skills and load the relevant ones for product discovery, specification, architecture, documentation, and planning.
5. Inspect the current repository, environment, dependencies, migrations, tests, and Git status without changing application code.
6. Extract product scope, MVP/V2 boundaries, feature IDs, data model, stack, security requirements, validation gates, and acceptance criteria.
7. Identify unsupported assumptions, legal/business-rule gaps, out-of-date versions, and facts needing current verification.
8. Create or update initial documentation and ADRs.
9. Prepare a phased implementation roadmap and validation plan.
10. Present a **Project Initialization & Execution Plan** to the user before starting substantial implementation.

Respect the validation gates in the report. If the user explicitly authorizes proceeding despite open gates, document that instruction, the risks, and the affected decisions. Do not present unvalidated functionality as production-ready.

---

## Final Operating Rule

**Discover the relevant installed skills, follow `OPENCODE_MASTER_PROMPT_HRM.md` as the engineering workflow, and use the original `FINAL_REPORT_FA.md` as the mandatory product blueprint.** Build the product described by the report, preserve its research and constraints, document why decisions are made, verify what is implemented, and leave the repository understandable to the next human or AI agent.
