# Evidence — org-people (F01, F02)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### F01

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F01 | Organization setup | tested | Routes `organization.index`, `organization.branches.store`; `App\Http\Controllers\Organization\OrganizationController`, `App\Services\Organization\OrganizationService` (`updateCompany`, `onboardCompany`, minimum-two-unit invariant, parent/name rules), `App\Http\Requests\Organization\{Store,Update}{Branch,Department,Position}Request`, `App\Http\Requests\Settings\UpdateCompanyRequest`; `database/migrations/2026_12_20_020100_harden_organization_constraints.php` (RESTRICT FKs, root/sibling unique `parent_key`); `resources/views/organization/index.blade.php` parent selector/column; `tests/Feature/OrganizationTest.php`, `OrganizationDeletionTest.php`, `CompanyOnboardingTest.php`, `OrganizationCompletionTest.php` |

### F02

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F02 | Employee file | tested | Routes `employees.index`, `employees.store`, `documents.store`; `People\EmployeeController`, `People\DocumentController`, `People\DependentController`; `App\Services\People\EmployeeService`, `App\Services\People\DependentService`, `App\Services\People\DocumentService`; `EmployeeTest.php`, `EmployeeValidationTest.php`, `DependentTest.php`, `DocumentTest.php` |
