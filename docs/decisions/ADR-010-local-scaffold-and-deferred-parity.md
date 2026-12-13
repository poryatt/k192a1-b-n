# ADR-010: Phase 0 Local Scaffold on Alpine and Deferred Target-Host Parity

- **Status:** Superseded in part by **ADR-011** (2026-12-13) — the owner directed this Alpine host; MariaDB 11.8 now runs locally; MySQL 8.4 parity remains open
- **Date:** 2026-12-13
- **Deciders:** Engineering (under owner's Phase 0 start authorization)
- **Related:** `docs/validation/OWNER_DECISION_2026-12-13.md` §3.1, ADR-002, ADR-005, ADR-007, `docs/handoff/PHASE0_COMPLETION.md`

## Context

The owner authorized Phase 0 start on 2026-12-13. The agent runs in an ephemeral Alpine Linux 3.25 container. The product target is a Linux VM/VPS with PHP 8.4, MySQL 8.4, and Apache 2.4. The container can install PHP 8.4 and Composer but cannot provide MySQL 8.4 or Apache without misrepresenting MariaDB 11.8 as parity, and it has limited disk (~1.2 GB tmpfs).

Doing nothing until the VPS exists would block the RTL shell, asset policy, and quality baseline. Claiming full Phase 0 completion from the container would be false.

## Decision

1. Build and verify the **local scaffold** in the Alpine container: PHP 8.4.28, Composer 2.11.4 PHAR, Laravel 13.46.0, PHPUnit 12.5.48, Pint 1.32.3, local RTL assets, four shell tests, and `scripts/verify`.
2. Use **SQLite** (file and in-memory) only for local smoke tests. Never cite these runs as MySQL 8.4 evidence.
3. Do **not** install MariaDB and call it MySQL. Do not install Apache in the container and call it target parity.
4. Keep `.env.example` targeted at **MySQL 8.4** with placeholder credentials; the local `.env` remains git-ignored and SQLite-based.
5. Vendor Bootstrap RTL 5.3.9, Vazirmatn 33.0.3, Alpine.js 3.17.6, and Chart.js 4.6.3 under `public/vendor/` with licenses. No CDN and no Vite/npm at runtime.
6. Defer MySQL migrations, Apache/PHP-FPM, TLS, browser/assistive-technology checks, queue/scheduler/backup exercises, and the N4a fresh-machine rehearsal to the parity host.
7. Record the split explicitly in `docs/handoff/PHASE0_COMPLETION.md`; Phase 0 is **not** fully accepted until those fields are filled or the owner records a time-boxed exception.

## Alternatives considered

| Alternative | Pros | Cons | Verdict |
|---|---|---|---|
| Wait for the VPS before any scaffold | No parity ambiguity | Blocks all layout/tooling work | Rejected |
| Install MariaDB and Apache in the container | Fast, locally runnable | Not MySQL 8.4; risks false claims | Rejected |
| SQLite smoke + explicit parity gap | Unblocks scaffold; honest labelling | MySQL-specific issues remain unknown | **Chosen** |
| Docker MySQL 8.4 | Closer parity | Docker excluded from MVP; not approved | Deferred |

## Consequences

**Positive:** the RTL shell, asset vendoring, test/Pint/audit baseline, and handoff exist now; every local result is labelled with its environment; no false parity claim.

**Negative:** MySQL charset/timezone, Apache rewriting, TLS, and real browser behaviour remain unverified; there is rework risk when the VPS arrives.

**Mitigation:** `PHASE0_COMPLETION.md` marks each unverified field; `scripts/verify` is environment-agnostic; `NEXT_STEPS.md` N3/N4a define the parity work.

## Revisit triggers

- The owner provides the Linux VM/VPS.
- A MySQL 8.4 host becomes reachable from the agent.
- The owner approves a CI-only MySQL 8.4 service.
- Alpine packages add MySQL 8.4 (not merely MariaDB).

## Update — 2026-12-13 (local Apache + MariaDB dev-only smoke)

- Local Apache 2.4.72 + mod_php now serves the RTL shell on `127.0.0.1:8080`; this validates the document root, `FallbackResource`, static assets, and Persian 404 without claiming PHP-FPM/TLS parity.
- A temporary MariaDB 11.8.10 instance accepted the framework migrations; the run confirmed connection/auth and schema creation but **not** MySQL 8.4 defaults (`utf8mb4_0900_ai_ci`, MySQL `sql_mode`).
- MariaDB was removed after the smoke to reclaim tmpfs. The deferred-parity decision in this ADR stands.

## Superseding note — 2026-12-13

The owner then directed that the product run on this Alpine container rather than a separate VM/VPS. **ADR-011** records the resulting decision: Apache + MariaDB 11.8 run locally, `.env` uses MariaDB, and MySQL 8.4/PHP-FPM/TLS parity remains open. Where this ADR says the local runtime must remain SQLite or that MariaDB must not be installed, ADR-011 supersedes it.
