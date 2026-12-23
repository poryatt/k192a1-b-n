# S06 builder report — Rule-pack registry hardening & approval admin

Date: 2026-12-23 · branch: `feature-build` · base commit: `0600fbb` (S05 merged at `1ca937a`)

## Files created/modified

Created application files:
1. `app/Http/Controllers/Settings/RulePackController.php` — 7 thin admin actions (`index/create/store/edit/update/destroy/approve`); authorizes via `RulePackPolicy`, delegates all writes to `RulePackRegistry`, no `DB::`, `AuditLog::`, or inline validation.
2. `app/Http/Requests/Settings/StoreRulePackRequest.php` — policy-aligned `authorize()`, normalization of code/title/blank `effective_to`/boolean `is_synthetic`, exact §8 rules and Persian messages (including conditional rule keys for `required_if`/`required_with`), `after()` per-row `RuleValue::shapeErrors()` checks under `values.N.*`.
3. `app/Policies/RulePackPolicy.php` — auto-discovered policy: `rules.view` for own-company + global reads, `rules.manage` for own-company draft create/edit/delete, `rules.approve` for own-company draft approval; global and other-company packs are read-only/forbidden.
4. `routes/modules/rules.php` — the 7 `settings.rule-packs.*` routes with `web,auth,active`; the 4 write routes carry inline `throttle:10,1`.
5. `resources/views/settings/rule-packs/index.blade.php` — rule-pack list with exact §10 labels, status/synthetic/checksum indicators, draft edit/delete/approve actions, confirm forms, and empty state; uses existing layout/components only.
6. `resources/views/settings/rule-packs/form.blade.php` — create/edit form with exact §10 title/description/breadcrumb/headings/field labels/hints/type options/row labels/placeholders/action buttons, server-rendered existing/old rows, Alpine add/remove/type-toggle rows, `partials.errors` with `linkFields => true`, adjacent field/row errors, and hidden `is_synthetic=0` + checkbox.
7. `database/seeders/Permissions/RulePermissionsSeeder.php` — additive, idempotent seeding of `rules.view`, `rules.manage`, `rules.approve` for owner and `rules.view`/`rules.manage` for accountant only (HR none, no roles created, caches cleared).

Modified application files:
8. `app/Models/RulePack.php` — fillable excludes `checksum`/approval columns (`status` retained for legacy fixture compatibility); default draft/synthetic attributes; state/date/provenance validation; approved/retired update/delete guards with exact `LogicException` messages; full-scope `calculateChecksum()` over metadata plus sorted value entries including `source_reference`; `recalculateChecksum`, `hasValidChecksum`, `assertChecksumValid`, `isImmutable`, `scopeVisibleTo`.
9. `app/Models/RuleValue.php` — single `shapeErrors()` validator (typed column cardinality/type match, strict date, strict JSON + contiguous/open-last bracket rules), fail-closed `resolvedValue()`/`canonicalValue()`, immutability guard for non-draft packs with stored checksum, draft checksum recalculation on save/delete.
10. `app/Services/Rules/RulePackRegistry.php` — transactional `create/update/addValue/deleteDraft/approve/activateSynthetic`; draft-only mutations; scoped duplicate/overlap conflicts excluding retired/self; provenance/date validation; approval permission, company-scope, status, synthetic environmental gate, segregation-of-duties from creation/update audits, conflict and checksum verification, forced sign-off and recomputed final checksum; audit payloads limited to `Map/rules.php` keys; synthetic activation with visible synthetic sign-off and `synthetic_fixture` reason.
11. `app/Services/Rules/RulePackResolver.php` — `forDate()` verified approved effective company-over-global selection with eager-loaded `values`, synthetic guard and checksum verification; `value()` scope/status/synthetic/checksum guards and fail-closed missing-value behavior.
12. `database/seeders/SyntheticRulePackSeeder.php` — remains local/testing guarded and unregistered; creates global drafts through the registry, adds the visibly fake `demo.brackets` JSON value, and activates through `activateSynthetic()`; idempotent by global code/effective range.

Tests (allowed):
- `tests/Feature/RulePackAdminTest.php` (new, exactly the 28 §12 methods in exact §12 order; no skip markers).
- `tests/Feature/RulePackTest.php` (fixture maintenance only): resolver fixtures create drafts then `activateSynthetic`; checksum test verifies order stability plus metadata/value changes on a draft; overlap fail-closed test uses legacy direct approved rows; existing resolver assertions preserved/strengthened.
- `tests/Feature/ParallelSafetyTest.php` (shared S00 safety-test expectation update, documented in `docs/plan/12_SPEC_CHANGES.md`): permission totals 20→23, owner grants 20→23, accountant grants 8→10 (+ temp probe 10+1), route baseline line count 82→89; no assertion weakened/removed.

Docs/evidence:
- `docs/decisions/ADR-033-rule-pack-approval-and-checksum-verification.md` (new ADR at the §14 path).
- `docs/plan/12_SPEC_CHANGES.md` — S06 corrections: ADR filename discrepancy, conditional validation message keys, shared permission/route-baseline count updates.
- `docs/refactor/baseline/routes.txt` — refreshed from 82 to 89 routes (only the 7 new `settings.rule-packs.*` routes).
- `docs/ops/ROADMAP.md` — status set to `review` before reviewer dispatch and `merged` with commit SHA after PASS.
- Session-end docs (`docs/STATE.md`, `docs/state/rules-payroll.md`, `CHANGELOG.md`, `docs/ops/{NOW,LOG,TESTS}.md`) updated during integration/session end.

## Test methods written

`RulePackAdminTest.php` (28):
1. `test_owner_and_accountant_can_view_rule_packs_index_and_hr_is_forbidden`
2. `test_accountant_creates_company_draft_pack_with_values_and_audit_is_recorded`
3. `test_owner_creates_company_draft_pack`
4. `test_global_packs_are_listed_read_only_and_cannot_be_edited_or_approved`
5. `test_rule_pack_admin_is_wired_from_route_through_policy_and_registry_to_audit_log`
6. `test_rule_pack_validation_rejects_missing_title_bad_code_and_reversed_dates`
7. `test_non_synthetic_pack_requires_source_note`
8. `test_rule_pack_creation_rejects_duplicate_code_and_overlapping_range_in_same_scope`
9. `test_same_range_is_allowed_for_company_pack_when_global_pack_exists`
10. `test_update_rejects_overlap_and_edits_own_draft_with_single_updated_audit`
11. `test_rule_value_requires_exactly_one_typed_column_and_type_match`
12. `test_json_bracket_validation_accepts_contiguous_open_last_and_rejects_gaps_rates_and_structure`
13. `test_invalid_date_and_corrupt_json_fail_as_validation_exception`
14. `test_hr_cannot_view_or_write_rule_packs`
15. `test_accountant_cannot_approve_pack`
16. `test_owner_approves_accountant_draft_and_audit_records_signoff`
17. `test_creator_and_editor_cannot_approve_own_draft_sod`
18. `test_approved_pack_is_immutable_for_update_delete_and_value_changes`
19. `test_only_draft_pack_can_be_deleted_and_delete_is_audited`
20. `test_synthetic_pack_cannot_be_approved_outside_local_and_testing`
21. `test_other_company_pack_is_forbidden_on_read_write_delete_and_approve`
22. `test_checksum_covers_metadata_and_values_and_resolver_rejects_tampering`
23. `test_resolver_fails_closed_on_missing_or_ambiguous_packs_and_eager_loads_values`
24. `test_resolver_value_refuses_cross_company_pack_and_draft_pack`
25. `test_approval_rejects_overlap_and_tampered_draft_checksum`
26. `test_rule_permissions_are_seeded_additively_for_owner_and_accountant_only`
27. `test_forms_render_exact_persian_labels_and_errors`
28. `test_rule_pack_writes_are_throttled_to_ten_per_minute`

## Verification output

- `php -l` on all 12 application paths (PHP files) + 3 test files: all `No syntax errors detected` (PHP 8.4.29).
- `C:\tools\php84\php.exe artisan test tests/Feature/RulePackAdminTest.php`: **passed, 28 tests, 28 passed, 0 failed, 0 skipped, 556 assertions**.
- Targeted existing/shared subset `ParallelSafetyTest`, `RulePackAdminTest`, `RulePackTest`, `PayrollCalculationTest`, `PayrollSchemaTest`, `ExtensionPointsTest`: **passed, 78 tests, 77 passed, 1 skipped, 0 failed, 864 assertions**; only skip is pre-existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (S08).
- Full suite `C:\tools\php84\php.exe artisan test`: **passed, 431 tests, 430 passed, 1 skipped, 0 failed, 4835 assertions, 274,634 ms**; only skip is the pre-existing `PayrollSchemaTest::test_duplicate_active_run_for_the_same_period_is_refused` (S08); all G01–G20 checks PASS and synthetic golden total checksum `cae286a89d56859372e9fd4222f0ae079c797e2f7cfaa66c2ae1331f7ecc4eee` unchanged.
- `C:\tools\php84\php.exe vendor\bin\pint --test` on the 12 application paths (PHP) + 3 test files: **passed**.
- `route-snapshot.php`: `Wrote 89 routes`; diff vs pre-slice baseline = exactly 7 additions, all `settings.rule-packs.*`, no removals/changes; baseline refreshed to 89 routes.
- `C:\tools\php84\php.exe scripts\refactor\route-verify.php`: `All route actions resolve.`
- `C:\tools\php84\php.exe artisan assets:css --check`: `public/css/app.css is up to date.` (no CSS changed).
- Grep proof on all S06 app/test paths: no test skip markers, no `30_?000_?000`/`9_?000_?000`/`7_?200_?000` legal-looking constants, and `RulePackController` contains no `DB::`, `AuditLog::`, or inline `validate()`.
- `scripts/ops/ops.php lint`: to run after session-end shared files (`STATE.md`, `CHANGELOG.md`) are updated.

## Deviations / spec interpretations

- **Spec correction (logged in `docs/plan/12_SPEC_CHANGES.md`):** `StoreRulePackRequest` uses conditional rules `source_note` `required_if:is_synthetic,false` and `values.*.key`/`values.*.value_type` `required_with:values`, while §8 lists only the unconditional message keys. Laravel selects messages by exact failing rule name, so matching `source_note.required_if`, `values.*.key.required_with`, and `values.*.value_type.required_with` keys were added with the exact same Persian copy; all listed keys remain.
- **Spec correction (logged in `docs/plan/12_SPEC_CHANGES.md`):** `ParallelSafetyTest` expected base permission/route counts and `docs/refactor/baseline/routes.txt` were updated for the additive `rules.*` permissions (23 total, owner 23, accountant 10) and the 7 new admin routes (82→89); assertions were updated, not removed or loosened; HR stays at 13 grants.
- **Spec correction (logged in `docs/plan/12_SPEC_CHANGES.md`):** ADR-033 was written to the §14 path `docs/decisions/ADR-033-rule-pack-approval-and-checksum-verification.md`; the ownership map's shorter filename is stale.
- **Test implementation note:** `test_forms_render_exact_persian_labels_and_errors` performs one invalid POST to assert exact session error messages, then a second invalid POST before the subsequent GET render check. This is needed because calling `assertSessionHasErrors()` starts Laravel's JSON-serialized session store mid-test, and the next test request's `marshalErrorBag()` clears the already-marshaled errors (a test-harness quirk, not production behavior). Both POSTs validate against the same messages; the rendered page is asserted to show both exact messages, `field__error`, `is-invalid`, and old input.
- No other deviations: no migration, dependency, CSS/JS/layout/nav edit, calculator change, real legal value, or test weakening/skip/deletion.
