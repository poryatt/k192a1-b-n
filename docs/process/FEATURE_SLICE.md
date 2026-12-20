# Feature Slice Protocol

A **slice** is one user-visible capability built vertically (DB → rules → HTTP → UI → tests → docs) so it can never be left half-wired. One slice per agent session. If a slice needs more than ~12 files, split it into two slices.

## The slice prompt (written by the owner/architect before coding)
Goal (3 lines) · Actors and permissions · Data (tables with PK/FK/indexes) · Rules (numbered, testable) · Screens (exact Persian labels) · Depends on (existing Services it must call) · Out of scope · Acceptance checklist.

## Build order — one commit per step
1. **Migration** (new file `YYYY_MM_DD_NNNNNN_<verb>_<noun>.php`; never edit old migrations) + **Model** (`use BelongsToCompany` for tenant data) + **Factory**.
2. **Service** in `app/Services/<Domain>/` — all rules, `DB::transaction`, `AuditLog::record`. No Request/session/view inside.
3. **FormRequest(s)** in `app/Http/Requests/<Domain>/` — rules + Persian messages; `authorize()` repeats the policy check.
4. **Policy** `app/Policies/<Model>Policy.php` (auto-discovered) + new permissions in `RolesAndPermissionsSeeder`.
5. **Controller** in `app/Http/Controllers/<Domain>/` — authorize → service → redirect/view; ≤25 lines per method; no `DB::`, no `AuditLog::`, no inline `validate()`.
6. **Routes** only in `routes/modules/<domain>.php`; route name `domain.entity.action`; add `throttle` on writes.
7. **Views** in `resources/views/<domain>/` using existing components; JS only in `public/js/*`; CSS only by appending to the newest file in `resources/css/` then `php artisan assets:css`.
8. **Audit labels** for every new audit action in `app/Support/Audit/Map/<domain>.php` (Persian).
9. **Tests**: HTTP feature tests (success, validation error, permission denied → 403, other-company → 403/404) + unit tests for pure rules. Use `tests/Concerns/InteractsWithTenancy.php`.
10. **Docs**: set the row in `docs/STATE.md` (`schema` → `service` → `http+ui` → `tested`); one line in `CHANGELOG.md`; an ADR only for a real decision.

## Conventions
Permissions `domain.action` · audit actions `entity.past_tense` (e.g. `contract.created`) · dates stored Gregorian, shown Jalali via `App\Support\Jalali` · money as integer rials, never float · UI text Persian, inline, exact wording from the slice prompt · no new dependency without the owner's approval.

## Connection rule
A slice that depends on another module **calls that module's Service**. It never queries that module's tables from a controller or view, and never copies its rules.

## Definition of done (all must be true, with command output shown)
- `php artisan test` passes and is ≥ the last checkpoint in `docs/ops/TESTS.md` (§3 Checkpoints).
- `vendor/bin/pint --test` is clean for touched files.
- `php artisan assets:css --check` passes.
- `php scripts/refactor/route-snapshot.php <tmp>` differs from `docs/refactor/baseline/routes.txt` **only by the new routes**; then refresh the baseline file. `php scripts/refactor/route-verify.php` passes.
- `docs/STATE.md` row updated; changelog line added.
- session-end protocol done (AGENTS.md).

## Must not
Edit old migrations · add routes outside `routes/modules/` · put queries or data maps in Blade · weaken tests · hard-code legal rates/thresholds (they come from rule packs) · build UI for a service that does not exist yet, or a service with no HTTP/UI (that recreates the "unconnected phase" problem) unless the slice prompt says it is a *foundation slice* and names the slice that will wire it.
