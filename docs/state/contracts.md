# Evidence — contracts (F03)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### F03

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F03 | Contracts, allowances, salary changes | tested | Routes `contracts.store`, `contracts.allowances.store`, `contracts.salary-changes.store`, `settings.allowance-types.*`; `Settings\AllowanceTypeController`, `App\Services\People\{ContractService, AllowanceTypeService, CompensationResolver}`; `App\Http\Requests\Settings\{Store,Update}AllowanceTypeRequest`; `tests/Feature/ContractTest.php`, `tests/Feature/ContractCompensationTest.php` |
