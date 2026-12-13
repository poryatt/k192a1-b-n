# ADR-011: Owner-Directed Alpine Host and MariaDB 11.8 Substitution

- **Status:** Accepted (2026-12-13) — owner-directed environment; MySQL 8.4 parity remains open
- **Date:** 2026-12-13
- **Deciders:** Owner (explicit instruction), Engineering
- **Supplements:** ADR-010 (partially superseded: SQLite-only runtime and “no MariaDB” clauses)
- **Related:** ADR-002, ADR-007, `docs/handoff/PHASE0_COMPLETION.md`, `docs/handoff/CURRENT_STATE.md`

## Context

The owner instructed that the product be built and run **on this machine**, not on a separate VM/VPS, and supplied root credentials. At that point the agent was already operating as root in an Alpine Linux 3.25 container.

The container has:

- musl libc, not glibc;
- a 1.2 GB **tmpfs** root, with roughly 500 MB free before installing a database;
- Apache 2.4.72 and PHP 8.4.28 available;
- only **MariaDB 11.8.10** in the Alpine repositories — no Oracle MySQL 8.4 package;
- no persistent volume mounted.

An Oracle MySQL 8.4 glibc tarball would require a compatibility layer and enough disk for binaries plus a data directory; it is unsupported on musl and would not fit safely. Claiming MySQL 8.4 parity from MariaDB would be false.

## Decision

1. Treat this Alpine container as the **current development/runtime host** for the project, per the owner's instruction.
2. Use **MariaDB 11.8.10** as the runtime database:
   - bound to `127.0.0.1:3306` only;
   - `utf8mb4` / `utf8mb4_unicode_ci`;
   - UTC (`+00:00`);
   - strict SQL mode;
   - database `kabin_payroll`, user `kabin`.
3. Keep `.env.example` targeted at **MySQL 8.4** and keep MySQL 8.4 marked **unverified** in `PHASE0_COMPLETION.md`.
4. Serve the application with **Apache 2.4.72 + mod_php 8.4.28** on `127.0.0.1:8080`; do not claim PHP-FPM or TLS parity.
5. Add `scripts/dev-services {start|stop|restart|status}` for the local services. Tests continue to use in-memory SQLite via `phpunit.xml`.
6. Store the generated database password only in the git-ignored `.env` (`640 root:apache`); never in docs or Git.
7. Do **not** store or reuse the root password supplied in chat. The agent already had root; the password should be rotated by the owner.
8. Treat the current host as **ephemeral**: tmpfs loses packages, database data, and `.env` on container recreation. Production use requires persistent storage, backups, PHP-FPM, TLS, and MySQL 8.4 (or an approved equivalent).

## Alternatives considered

| Alternative | Pros | Cons | Verdict |
|---|---|---|---|
| Stop until a separate VPS exists | True target parity possible | Contradicts explicit owner instruction; blocks work | Rejected by owner |
| Install Oracle MySQL 8.4 from a glibc tarball | Closer to target | Unsupported on musl; large; likely runtime/link failures; disk too small | Rejected |
| Use SQLite as the runtime database | Zero install | Not the target engine; weak concurrency; hides MySQL issues | Rejected for runtime; kept for tests |
| Use MariaDB 11.8 locally | Runs now; MySQL-compatible SQL; fits disk | Not MySQL 8.4; server defaults differ | **Chosen** |
| Use Docker MySQL 8.4 | Closer parity | Docker excluded; unavailable; not approved | Deferred |

## Consequences

**Positive**

- The application now runs end-to-end on this host: Apache → PHP 8.4 → MariaDB, with framework migrations and database-backed sessions verified.
- The owner can access the running shell without another server.
- The deviation and remaining parity gaps are explicit.

**Negative / risks**

- MySQL 8.4-specific behaviour, defaults, and `sql_mode` remain unverified.
- No PHP-FPM or TLS; mod_php is not the target runtime.
- tmpfs is not durable; a container restart/recreation can destroy the database and configuration.
- Only ~143 MB free after the database install; further packages are risky.
- Root password was shared in chat and must be rotated.

**Mitigation**

- Keep `PHASE0_COMPLETION.md` and `KNOWN_ISSUES.md` current.
- Export/backup the database before any risky change.
- Re-run migrations and tests after moving to a persistent host.
- Do not describe this environment as production-ready.

## Revisit triggers

- The owner provides a persistent Linux VM/VPS or attaches a persistent volume.
- MySQL 8.4 becomes available on Alpine or through an approved service.
- TLS or external access is required.
- The container is recreated and the environment must be rebuilt.
- Phase 2/3 work needs production-like durability or concurrency.
