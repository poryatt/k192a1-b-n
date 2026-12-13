# Next Steps

**Status:** Owner approved preparing the validation assets (their content is not yet reviewed); Phase 0 and the Phase 2 prototype are not started  
**Rule:** Do not start production implementation before G1, G2 and G4, or a documented override.

> **Verification note (2026-12-13, current container):** N0 was re-run after a container reset. The 30 skills were reinstalled from the pinned commits and manifest-verified; Chromium/Playwright, PHP/Composer/MySQL/Apache, and the Git repository are absent. No application code exists. See `CURRENT_STATE.md` §14.

> **Owner decision (2026-12-13):** validation assets first; Linux VM/VPS selected as the future parity target; Phase 2 prototype authorized only after Phase 0. Phase 0 itself is **not** approved yet. See [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).

---

## 0. Decision requested now

N1 is partially recorded. Still pending:

1. approval to start **Phase 0** (Git, environment provisioning, Laravel scaffold, RTL shell);
2. environment provisioning access/credentials for the Linux VM/VPS;
3. explicit confirmation to start **Phase 2** after Phase 0.

Until then, work is limited to validation assets and documentation.

## 1. Ordered actions

### N0 — Read the AI handoff and verify the environment

- **Prerequisites:** Repository access; ability to run local commands.
- **Actions:** Read [`../../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`](../../AI_HANDOFF_AND_ENVIRONMENT_SETUP.md) completely; run its §1 snapshot and §7 verification; install only missing components; do not overwrite existing skills or configs; record exact pass/fail/not-run results.
- **Acceptance:** 30 skills verified (or gaps recorded); tool versions and MCP status recorded; Chromium/Playwright result recorded honestly; no application code changed.
- **Skills:** `context-engineering`, `using-agent-skills`, `verification-before-completion`.

### N1 — Record owner approval

- **Prerequisites:** This plan reviewed.
- **Actions:** Record approved phases, environment choice, prototype yes/no, and any override.
- **Acceptance:** Dated decision in repo; scope/gates unchanged or explicitly amended.
- **Status (2026-12-13):** **Partial.** Validation assets approved; Linux VM/VPS selected as target; Phase 2 authorized only after Phase 0. Phase 0/provisioning is not approved. Record: [`../validation/OWNER_DECISION_2026-12-13.md`](../validation/OWNER_DECISION_2026-12-13.md).
- **Skills:** `using-agent-skills`, `documentation-and-adrs`.

### N2 — Initialize Git and repository hygiene

- **Prerequisites:** N1 (Phase 0 approval).
- **Status:** **Not started / not approved.** No `.git` exists.
- **Actions:** `git init`; `.gitignore` (`.env`, `vendor/`, `node_modules/`, exports/backups, IDE); `.editorconfig`; license decision; initial commit.
- **Acceptance:** Clean `git status`; no secrets/real data; history exists.
- **Skills:** `clean-code`, `verification-before-completion`.

### N3 — Provision the verification environment

- **Prerequisites:** N1; hosting/VM access.
- **Status:** **Not started / not approved.** Owner selected Linux VM/VPS as the target on 2026-12-13; no credentials/access or installation yet.
- **Actions:** PHP 8.4 + extensions, Composer (PHAR under PHP 8.4), MySQL 8.4, Apache/PHP-FPM, Git; TLS for staging; verify versions.
- **Acceptance:** `php -v`, `php -m`, `composer check-platform-reqs`, MySQL 8.4 connection, Apache static page; exact versions, paths, services, DB name/user, and domain/TLS recorded in `PHASE0_COMPLETION.md`.
- **Evidence:** command outputs in handoff and the completion record.
- **Skills:** `laravel-development-workflow`, `lint-and-validate`.

### N4 — Scaffold Laravel 13 and quality baseline

- **Prerequisites:** N3.
- **Status:** **Not started / not approved.**
- **Actions:** Laravel 13 project; commit `composer.lock`; PHPUnit/Pint; `scripts/verify`; base RTL shell and local assets.
- **Acceptance:** `php artisan about`; trivial test passes; Pint passes; `composer audit` recorded; local assets only.
- **Evidence:** command output; commit hash; completion record updated.
- **Skills:** `laravel-expert`, `laravel-development-workflow`, `clean-code`, `build-ui`, `web-design-system`.

### N4a — Fresh-machine handoff rehearsal

- **Prerequisites:** N4; a clean VM/container or disposable environment.
- **Status:** **Not started.** No rehearsal has been performed.
- **Actions:** copy the repository (including `.git`) to the clean environment; follow `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §6 from scratch without prior chat; install/verify the toolchain and skills; run the trivial test and `scripts/verify`; record every failed/ambiguous step; fix the docs; fill [`PHASE0_COMPLETION.md`](PHASE0_COMPLETION_TEMPLATE.md) from the template.
- **Acceptance:** a different operator/model can set up, verify, run the test, and identify the next step from the repository alone; gaps are fixed or explicitly accepted by the owner.
- **Evidence:** rehearsal log; completion record; documentation diff.
- **Skills:** `verification-before-completion`, `documentation-and-adrs`, `context-engineering`.

### N5 — Validation instrument and interviews (Phase 1)

- **Prerequisites:** N1 (validation assets approved).
- **Status:** **Instruments drafted; zero interviews run.** Owner/agent must review the Persian kit; real interviews require the owner's network/time.
- **Assets:** [`../validation/INTERVIEW_KIT_FA.md`](../validation/INTERVIEW_KIT_FA.md), [`../validation/CONSENT_FORM_FA.md`](../validation/CONSENT_FORM_FA.md), [`../validation/PAIN_CODING_RUBRIC_FA.md`](../validation/PAIN_CODING_RUBRIC_FA.md), [`../validation/PAIN_CARDS_FA.md`](../validation/PAIN_CARDS_FA.md).
- **Actions:** review/finalize consent/screening/15-question script; run 1–2 mock interviews and revise; run 15 interviews; code P01–P25; compute G1.
- **Acceptance:** 15 completed; anonymized notes; G1 threshold evaluated; no personal data committed.
- **Skills:** `web-project-brainstorming`, `using-agent-skills`, `spec-driven-development`.

### N6 — Paid-pilot recruitment (G2)

- **Prerequisites:** N5 underway; pilot offer reviewed and price set by owner.
- **Status:** **Template drafted; no offer, price, or commitment.** [`../validation/PILOT_OFFER_AND_LOI_FA.md`](../validation/PILOT_OFFER_AND_LOI_FA.md).
- **Actions:** define scope/terms; obtain ≥3 credible paid commitments.
- **Acceptance:** signed LOI/commitment with price/dates/scope.
- **Skills:** `web-project-brainstorming`, `documentation-and-adrs`.

### N7 — Rule source register and accountant engagement (G4 prep)

- **Prerequisites:** N5; access to official sources.
- **Status:** **Register and review pack drafted; no official verification and no accountant engaged.** [`../validation/RULE_SOURCE_REGISTER.md`](../validation/RULE_SOURCE_REGISTER.md), [`../validation/ACCOUNTANT_REVIEW_PACK_FA.md`](../validation/ACCOUNTANT_REVIEW_PACK_FA.md), [`../validation/ACCOUNTANT_REVIEW_FORM_FA.md`](../validation/ACCOUNTANT_REVIEW_FORM_FA.md).
- **Actions:** collect 1405 sources; map values; engage two independent accountants; draft rule spec and golden-case inputs; log ambiguities.
- **Acceptance:** every value sourced or `unresolved`; review forms; issue log.
- **Skills:** `spec-driven-development`, `documentation-and-adrs`, `laravel-development-workflow` (domain modeling later).

### N8 — Resolve open decisions

- **Prerequisites:** N7.
- **Actions:** housing basis, 30/33, pending bonus, holidays/workweek, national ID, retention, negative net, segregation, bank/portal formats.
- **Acceptance:** each decision recorded with owner/accountant and rationale.
- **Skills:** `architecture`, `documentation-and-adrs`.

### N9 — Phase 2 prototype (only if approved)

- **Prerequisites:** N1 approval; N3/N4/N4a; synthetic data policy; N7 draft pack; explicit confirmation after Phase 0.
- **Status:** **Authorized in principle only; not started.** No Phase 0, environment, scaffold, or synthetic data policy exists.
- **Actions:** narrow slice per `docs/plans/IMPLEMENTATION_PLAN.md` §4; persistent non-production banner.
- **Acceptance:** accountant feedback; no real PII; no gate claimed passed.
- **Skills:** `laravel-expert`, `laravel-development-workflow`, `test-driven-development`, `build-ui`, `ui-states`, `accessibility-compliance-accessibility-audit`.

### N10 — Phase 3 production MVP (blocked)

- **Prerequisites:** G1, G2, G4 (or documented override).
- **Actions:** vertical increments 3.1–3.6.
- **Acceptance:** per-increment tests, security/a11y review, docs, demo evidence.
- **Skills:** full project set (see `docs/SKILLS_REPORT.md`).

## 2. Parallelization

```
N1 ──┬── N2 ── N3 ── N4 ── N4a ── (N9 if approved)
     └── N5 ── N6
          └── N7 ── N8
```

- N2–N4a can run while N5–N8 progress, but no production payroll code.
- N9 must not consume production-build capacity or accept real data.
- N10 waits for gates.

## 3. Do not do

- Do not scaffold a “full MVP” before approval.
- Do not use real employee/national ID/bank/salary data.
- Do not encode 1405 values from memory or assume 1406.
- Do not claim MySQL 8.4 tests from MariaDB.
- Do not add Docker/Redis/React/microservices/V2 features.
- Do not mark gates passed without artifacts.
- Do not weaken tests to get green.
- Do not publish dates before environment and gate evidence exist.

## 4. Skills to discover/load next

| Task | Load first |
|---|---|
| Owner decision/handoff | `using-agent-skills`, `context-engineering` |
| Environment/scaffold | `laravel-development-workflow`, `laravel-expert`, `lint-and-validate` |
| Validation/interviews | `web-project-brainstorming`, `spec-driven-development` |
| Rule spec/ADRs | `documentation-and-adrs`, `architecture` |
| Prototype UI | `build-ui`, `ui-states`, `web-design-system`, `accessibility-compliance-accessibility-audit` |
| Tests | `test-driven-development`, `verification-before-completion` |
| Security | `security-and-hardening`, `laravel-security-audit` |

## 5. Acceptance for “initialization complete”

- [x] Mandatory documents read.
- [x] Repository/environment inspected; gaps recorded.
- [x] Skills discovered, inspected, installed, verified.
- [x] Scope, features, roles, workflows, gates documented.
- [x] Stack verified; deviations recorded in ADRs.
- [x] Architecture, frontend, backend, DB, security, UI/UX, testing, deployment documented.
- [x] ADRs, roadmap, implementation plan, validation plan, handoff exist.
- [x] No application code or production data.
- [x] No gate claimed passed.
- [x] Environment/skill handoff documented with exact provenance and verification commands.
- [~] Chromium/Playwright browser smoke test passed in the prior session, but the current container lacks both; reinstall and re-run before claiming it (see `CURRENT_STATE.md` §14).
- [~] Owner approval recorded (partial: validation assets + environment target + conditional prototype; Phase 0 pending).
- [ ] Validation instruments reviewed and used for 15 interviews (drafted 2026-12-13; zero interviews).
- [ ] Paid pilots / accountant review / support and pricing evidence (none).
