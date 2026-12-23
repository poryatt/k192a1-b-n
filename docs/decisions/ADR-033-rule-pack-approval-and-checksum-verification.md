# ADR-033 — Rule-pack approval and checksum verification

- **Date:** 2026-12-23
- **Status:** Implemented for the non-production prototype
- **Supersedes:** nothing
- **Extends:** ADR-003 (database design), ADR-006 (security, tenancy, audit)
- **Related:** [`docs/plan/03_SLICES/S06-rule-pack-hardening-admin.md`](../plan/03_SLICES/S06-rule-pack-hardening-admin.md), [`docs/state/rules-payroll.md`](../state/rules-payroll.md)

## 1. Context

Rule packs were previously writable without a lifecycle: the registry accepted caller-supplied `status`, `RulePack` mass-assigned `checksum`/approval columns, approval required an already-approved row and recorded no audit or permission check, and the database schema cannot enforce scoped uniqueness when `company_id` is null or prevent effective-date overlaps across different codes. Checksums covered only ordered values `[key, type, value, unit]`, omitting pack metadata and `source_reference`, and the resolver trusted stored rows without verifying integrity, company scope for `value()`, or eager-loaded values. There was no owner/accountant admin, no `rules.*` permissions, and the synthetic seeder wrote approved rows directly.

## 2. Decision

### 2.1 Model invariants, immutability, and full-scope checksum

`RulePack` keeps `STATUSES` and fillable `status` only for legacy fixture compatibility; `checksum`, `approved_by_name`, `approved_at`, and `approval_reference` are not mass-assignable. Model hooks validate status, `effective_from`/`effective_to` format and ordering, and non-synthetic provenance, block updates/deletes of approved or retired rows with `LogicException`, and expose `isImmutable()` and `scopeVisibleTo()` (explicit own-company + global query scope; the model intentionally keeps no tenant global scope).

`RulePack::calculateChecksum(iterable $values)` hashes canonical JSON (unicode/slashes unescaped, exceptions on encode error) containing pack metadata `[company_id, code, title_fa, effective_from, effective_to, status, is_synthetic, source_note, approved_by_name, approved_at, approval_reference]` followed by value entries sorted by key `[key, value_type, canonicalValue, unit, source_reference]`. `recalculateChecksum()`, `hasValidChecksum()` (constant-time `hash_equals`), and `assertChecksumValid()` (throws `ValidationException` key `checksum`) provide the verification path. Drafts recompute on metadata/value save or delete; approved rows never recompute silently.

`RuleValue::shapeErrors()` is the single shape validator shared by model, FormRequest `after()`, and read accessors: exactly one typed column, column/type match, guarded Carbon date parsing for `YYYY-MM-DD`, strict JSON array decoding, and bracket-array structural/numeric rules (contiguous ascending Rial ranges from 0, rates 0..1 inclusive, open last bucket; unrelated JSON remains valid). `resolvedValue()` and `canonicalValue()` fail closed with `ValidationException` on corrupt rows rather than returning `null`/`[]`. Value mutations against a non-draft pack with a stored checksum are refused.

### 2.2 Registry lifecycle, scoped conflicts, SoD, and audit

`RulePackRegistry` owns all writes in transactions:

- `create()` forces `draft` and clears sign-off fields, validates dates/provenance, rejects duplicate `(code, effective_from)` or any overlapping range in the same exact scope (company vs global; retired excluded) with the exact Persian `code`/`effective_from` messages, creates values, recalculates the draft checksum, and audits `rule_pack.created`.
- `update()` requires a draft, whitelists metadata fields, excludes self from conflict checks, optionally replaces all values, recalculates, and audits one `rule_pack.updated` with before/after fields.
- `addValue()` requires a draft, rejects duplicate keys with the existing key message, recalculates, and audits `rule_pack.updated`.
- `deleteDraft()` requires a draft, audits `rule_pack.deleted` with the before payload, then deletes (values cascade).
- `approve()` requires actor `rules.approve`, same-company scope, draft status, synthetic allowed in the current environment, no `rule_pack.created`/`rule_pack.updated` audit row for the same actor (segregation of duties), clean conflict check, and valid current checksum. It then force-fills `approved` status, approver name, `approved_at`, optional trimmed `approval_reference`, recomputes the final checksum, and audits `rule_pack.approved` with before/after and null reason.
- `activateSynthetic()` is local/testing-only for synthetic drafts, uses the visible synthetic sign-off (`دادهٔ ساختگی نمونه` / `synthetic-fixture`), recomputes the checksum, and audits `rule_pack.approved` with reason `synthetic_fixture`.

Audit payloads emit only the existing `app/Support/Audit/Map/rules.php` keys (`checksum`, `effective_from`, `effective_to`, `is_synthetic`, `approval_reference`, `approved_by_name`); the map stays unchanged.

### 2.3 Resolver verification and tenancy

`RulePackResolver::forDate()` keeps approved/effective selection with company-over-global precedence and missing/ambiguous domain exceptions, eager-loads `values`, verifies synthetic-environment and checksum integrity, and returns only verified packs. `RulePackResolver::value($pack, $key, $company)` rejects a company pack when the supplied company is missing or different (`AuthorizationException`, exact message), requires approved status (`ValidationException` key `status`), applies the synthetic guard and checksum verification, and fails closed with the existing `MissingRuleValue`.

### 2.4 Admin HTTP surface and views

Owned-company draft administration is exposed at `/settings/rule-packs` (`settings.rule-packs.{index,create,store,edit,update,destroy,approve}` in `routes/modules/rules.php`) with `web,auth,active` plus inline `throttle:10,1` on the four write routes. `RulePackPolicy` (auto-discovered) enforces `rules.view` for own-company + global reads, `rules.manage` for own-company draft create/edit/delete, and `rules.approve` for own-company draft approval; global and other-company packs are read-only/forbidden. `StoreRulePackRequest` normalizes code/title/empty end date/boolean synthetic flag, validates all base fields with exact Persian messages, and delegates per-row typed/date/JSON shape errors to `RuleValue::shapeErrors()`. `RulePackController` stays thin and delegates writes to the registry. The index and form Blade views reuse existing layout/components/Alpine patterns only, render exact Persian labels and errors, mark synthetic packs as unconfirmed, and never introduce legal rates or values.

### 2.5 Permissions and synthetic fixtures

`RulePermissionsSeeder` creates only `rules.view`, `rules.manage`, `rules.approve` via `Permission::findOrCreate(..., 'web')` and grants them additively with `Role::findByName($role, 'web')->givePermissionTo(...)` while clearing the Spatie cache: owner gets all three, accountant view/manage, HR none; no roles are created. `SyntheticRulePackSeeder` stays local/testing-guarded and unregistered in `DatabaseSeeder`, now creating global drafts through the registry and activating them via `activateSynthetic()`; it also seeds the obviously fake `demo.brackets` JSON value.

## 3. Consequences

- Approved rule packs are immutable and tampering at the database level is detected at resolution/approval by the full-scope checksum.
- Scoped duplicate/overlap conflicts and self-exclusion are enforced in the service layer without a migration; legacy direct approved fixture rows remain readable by the calculator but carry no checksum.
- Approval is owner-only and separated from creation/editing; synthetic packs cannot be approved or resolved outside local/testing.
- Admin HTTP never accepts `status`, sign-off, or checksum fields, and write routes are throttled.
- Effective-dated resolution remains company-over-global, fail-closed, and eager-loads values for the payroll calculator.
- No migration, dependency, nav/layout/CSS/JS change, payroll calculator change, or real legal value is introduced; `RulePermissionsSeeder` is discovered by the existing glob loader automatically, while `SyntheticRulePackSeeder` remains unregistered.

## 4. Alternatives considered

- Adding database check constraints/triggers for overlaps and checksum immutability: rejected by slice scope (no migration allowed) and insufficient for null-company uniqueness; registry/model guards plus checksum verification cover the boundary.
- Keeping checksum over values only: rejected because metadata or `source_reference` tampering would go undetected.
- Enforcing SoD only in the HTTP controller/policy: rejected; `RulePackRegistry::approve()` enforces permission, scope, and audit-based SoD for every caller.
- Allowing the registry to silently recompute checksums on approved rows before resolution: rejected; it would hide tampering instead of failing closed.
- Adding a separate approval FormRequest or retire/dual-approval flow: rejected; approval has no request fields and retire/dual approval are deferred owner/legal risks.
