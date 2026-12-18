# ADR-029: Cleanup Structure and Working Rules

- **Date:** 2026-12-18
- **Status:** Accepted (implemented in cleanup Parts 3–7)
- **Supersedes in part:** ADR-001 (folder structure)
- **Related:** `docs/ARCHITECTURE.md` (rewritten in cleanup Part 7), `docs/STATE.md`, `docs/SCOPE.md`, `AGENTS.md`

## Context

The repository grew a large documentation set (~1.9 MB against ~0.4 MB of PHP) and an `AGENTS.md` that directed every session to read a long chain of reports, handoff notes, and plans before working. Status and test counts were duplicated across many files and contradicted each other, so an agent could not tell which number or state was current.

The product and stack are not changing in this cleanup. The code is already organized in Laravel's standard layers, with domain sub-folders under controllers and services. Rewriting the application into module folders or replacing the stack would create behavior risk with no product gain. The cleanup therefore standardizes the working structure and documentation instead, in Parts 3–7, so a session reads one short instructions file and one state file and trusts the code as the source of truth.

Constraints: the cleanup is behavior-neutral, keeps the Persian-first Blade/Bootstrap RTL application, adds no Node/Vite build tooling or dependencies, and does not present the prototype or unwired payroll mechanism as production-ready.

## Decision

1. Keep the standard layered Laravel layout. "Modules" = domain sub-folders: `Controllers/<Domain>`, `Requests/<Domain>`, `Services/<Domain>`, `routes/modules/<domain>.php`. No `app/Modules/`. Models and Policies stay flat (Laravel auto-discovers policies by name). *Reason: the code is already layered; moving to module folders is high-risk churn for no behavior gain.*
2. Controllers are thin: authorize → call a Service → respond. Rules, transactions and `AuditLog::record` live in Services.
3. Blade contains no queries and no data maps; shared view data comes from View Composers.
4. CSS sources live in `resources/css/NNN-*.css`, built to `public/css/app.css` by `php artisan assets:css`; no Node/Vite.
5. `AGENTS.md` is the only auto-read file; `docs/STATE.md` is the only status document; `docs/archive/**` is never read by default; project status is never hard-coded inside product code.
6. Persian UI strings stay inline for now; `lang/` files are deferred. *Reason: ~1,350 literals, Persian-only product, high churn, low value.*
7. Product scope unchanged (see `docs/SCOPE.md`).
8. The payroll mechanism is merged but unwired; wiring is feature work done by slices (`docs/process/FEATURE_SLICE.md`, Part 8).

## Consequences

- History and superseded plans stay available under `docs/archive/` without polluting default session context; links inside the archive may be stale.
- A new session reads `AGENTS.md`, `README.md`, and `docs/STATE.md`, then only the code needed for its task. Test and route counts live only in `docs/refactor/BASELINE.md`.
- `docs/decisions/README.md` is the single ADR index; ADR-001 and `docs/ARCHITECTURE.md` carry a pointer to this decision until they are refreshed.
- Later parts move controllers/services into domain sub-folders where needed, extract view composers, split CSS sources, and add `docs/process/FEATURE_SLICE.md`. These changes must remain behavior-neutral and keep existing tests passing (no weakening).
- The payroll mechanism remains synthetic, database-backed only in tests, and unwired to HTTP/UI until a feature slice builds that surface.
- Revisit this decision if the team grows enough to justify module-level boundaries or if Laravel conventions for domain code change.
