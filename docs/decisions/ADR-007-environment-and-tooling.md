# ADR-007: Environment and Tooling

- **Status:** Accepted in part (2026-12-13): Linux VM/VPS selected as target; provisioning and final stack/environment details pending
- **Date:** 2026-12-13
- **Deciders:** Project owner (partial), engineering
- **Related:** `docs/TECH_STACK.md`, ADR-002

## Context

The report assumes a Windows + XAMPP development environment and a PHP 8.4/MySQL 8.4 production host. The current OpenCode agent runs on **Alpine Linux 3.25** with Node.js 26, Git, and curl. In the prior session, Python 3.14.11, jq 1.8.2, Chromium 158.0.8127.107, and the Playwright 1.57.0 npm dependency were added for skill tooling and verification; the headless Playwright smoke test passed against system Chromium, including Persian RTL text. The current container reset removed Chromium/Playwright (skills were reinstalled); PHP, Composer, MySQL, and Apache remain absent. Alpine's `mysql` package is MariaDB 11.8, not MySQL 8.4, and its `composer` package depends on PHP 8.5.

The agent environment is not the product environment. Confusing them would produce false test claims.

## Decision

1. Treat the Alpine machine as a **documentation/skills environment only** until a proper toolchain is provisioned.
2. Do **not** claim MySQL 8.4/ PHP 8.4 test results from Alpine/MariaDB runs.
3. Recommended verification environment: **Linux VM/VPS with PHP 8.4 + MySQL 8.4 + Apache**, because it matches production and is automatable.
4. Developer workstation may be **Windows + XAMPP** as the report assumes, provided PHP extensions and MySQL 8.4 are verified.
5. Alpine dev fallback (PHP 8.4 + MariaDB 11.8) is allowed only for smoke tests, clearly labelled “MariaDB dev-only”; it is not production parity.
6. Docker is excluded from the MVP product architecture. Docker for CI/local reproducibility may be reconsidered only with explicit approval and must not become a deployment requirement.
7. No application commands are considered runnable until `php -v`, `composer check-platform-reqs`, `php artisan about`, and MySQL connectivity are verified on the chosen environment.
8. Add a future CI that runs tests on MySQL 8.4; document any provider limitation.

## Rationale

- False parity is worse than no test: MariaDB/SQLite differences can hide MySQL-specific issues.
- The builder's XAMPP experience is an asset, but production parity and reproducible verification matter more.
- A Linux VM is the cheapest path to real parity without adding Docker to the product.
- Explicit environment labelling prevents accidental “it works” claims.

## Alternatives considered

| Alternative | Pros | Cons | Verdict |
|---|---|---|---|
| Alpine + MariaDB only | Packages available, fast | Not MySQL 8.4; drift | Dev smoke only |
| Windows/XAMPP only | Familiar | Manual, parity drift, extension checks | Developer workstation |
| Linux VM/VPS | Production parity, automatable | Provisioning effort | **Preferred** |
| Docker everywhere | Reproducible | Excluded by report; ops overhead | Rejected for MVP; CI-only with approval |

## Consequences

**Positive:** honest verification; production parity; clear environment contract.

**Negative:** provisioning work before code; some duplication between workstation and server; no immediate test execution in the agent.

**Mitigation:** Phase 0 environment checklist; document exact versions/extensions; use staging for migrations/tests; label every result with environment.

## Revisit triggers

- A reliable MySQL 8.4 container is approved for CI only.
- The owner standardizes on a hosting provider.
- Alpine packages add MySQL 8.4 (not just MariaDB).
- The team adopts a reproducible dev container without making it a deployment dependency.

## Update — 2026-12-13 (tooling added, parity unchanged)

- Added Python 3.14.11, jq 1.8.2, Chromium 158.0.8127.107, and Playwright 1.57.0 to the Alpine agent for skill helpers and browser verification. The headless smoke test passed; Playwright uses `/usr/bin/chromium` via `executablePath`.
- **Still no PHP/Composer/MySQL/Apache in the agent.** The parity decision in this ADR is unchanged.
- Alpine `composer 2.11.4-r0` depends on **php85**; installing it would not test PHP 8.4. Install the Composer PHAR and run it with PHP 8.4.
- Alpine `mysql` remains MariaDB 11.8.10. Any MariaDB run is labelled “MariaDB smoke test, not MySQL 8.4 parity.”
- Alpine Chromium is the intended Playwright runtime via `executablePath`; the browser smoke test must pass before browser automation is claimed.
- Operational details: `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md`.

## Update — 2026-12-13 (fresh container: skills restored, browser tooling absent)

- The current container reset removed the previously installed skills, Chromium, Playwright, and shell history. The 30 skills were reinstalled from the pinned commits and verified against `docs/skills/SKILLS_MANIFEST.tsv` (`manifest verified: 30 skills`).
- Chromium and Playwright were intentionally not reinstalled: no browser work is in scope, and Chromium adds roughly 1 GB to a 2.5 GB tmpfs. Browser checks are therefore **not run** and must not be cited from the prior session.
- PHP/Composer/MySQL/Apache remain absent. The parity decision in this ADR is unchanged.
- Operational details: `AI_HANDOFF_AND_ENVIRONMENT_SETUP.md` §1; current state: `docs/handoff/CURRENT_STATE.md` §14.

## Update — 2026-12-13 (Phase 0 local scaffold: PHP/Composer now present, parity still absent)

- PHP **8.4.28** with the required extensions, Composer **2.11.4** (PHAR run under PHP 8.4), Git 2.56.1, and Bash 5.3.9 are now installed in the Alpine agent. Laravel **13.46.0** is scaffolded; four shell tests, Pint, and `composer audit` pass locally.
- Tests use **in-memory SQLite**; the runtime database is now **MariaDB 11.8.10** (see the owner-directed update below). Neither is MySQL 8.4 evidence; see ADR-010, ADR-011, and `docs/handoff/PHASE0_COMPLETION.md`.
- Alpine's `composer` package still depends on PHP 8.5, so the PHAR is used. Alpine's `mysql` is still MariaDB 11.8, not MySQL 8.4.
- Chromium/Playwright, Node, Python, and jq are absent in this container; no browser/a11y pass was run.
- The parity decision in this ADR is unchanged: the VPS is still required for final Phase 0 acceptance.

## Update — 2026-12-13 (local Apache and MariaDB dev-only smoke; parity still absent)

- Installed Alpine `apache2 2.4.72` + `php84-apache2` (mod_php). Served `/home/project/public` on `127.0.0.1:8080`; `/`, CSS, Bootstrap RTL, Vazirmatn, and Alpine returned 200; unknown path returned the Persian 404 shell. This is a **local mod_php smoke**, not PHP-FPM/TLS parity.
- A temporary **MariaDB 11.8.10** instance passed `php artisan migrate:fresh --force` (9 framework tables). Charset was `utf8mb4`; Laravel tables used `utf8mb4_unicode_ci`; server collation was `utf8mb4_general_ci`. This is **not MySQL 8.4**: MySQL 8 defaults and server behaviour remain unverified.
- MariaDB was stopped and removed after that smoke to protect the ~1.2 GB tmpfs; the package was not installed at that point.
- The parity decision in this ADR is unchanged: the VPS with MySQL 8.4 + Apache/PHP-FPM + TLS is still required for final Phase 0 acceptance.

## Update — 2026-12-13 (owner-directed local runtime on this container)

- The owner instructed that the product run **on this Alpine container**, not a separate VM/VPS, and supplied root credentials. ADR-011 records the decision and its limits.
- **MariaDB 11.8.10 is now installed and running** on `127.0.0.1:3306`; `kabin_payroll` uses `utf8mb4_unicode_ci`, UTC, strict mode. Apache 2.4.72 + mod_php serves the shell on `127.0.0.1:8080`.
- `php artisan migrate --force` passed; a request through Apache wrote a `sessions` row via MariaDB. `scripts/dev-services` starts/stops/checks both services.
- **MySQL 8.4, PHP-FPM, and TLS remain unverified.** The host is tmpfs-backed and ephemeral; it is not a production substitute.
- Root password shared in chat is not stored; the owner should rotate it.

## References

- Environment probe results (2026-12-13): Alpine 3.25; Git 2.56.1; PHP 8.4.28; Composer 2.11.4 PHAR; Laravel 13.46.0; 30 skills restored and manifest-verified; no Chromium/Playwright; no MySQL 8.4 or Apache; `apk` offers php84 8.4.28, composer 2.11.4 (php85 dependency), apache2 2.4.72, mariadb 11.8.10.
- `docs/TECH_STACK.md` §5.
