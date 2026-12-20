# Evidence — org-people (F01, F02)
Evidence moved verbatim from `docs/STATE.md` on 2026-12-20.

### F01

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F01 | Organization setup | tested | Routes `organization.index`, `organization.branches.store`; `App\Http\Controllers\Organization\OrganizationController`, `App\Services\Organization\OrganizationService`; `App\Http\Requests\Organization\{Store,Update}{Branch,Department,Position}Request`; `tests/Feature/OrganizationTest.php`, `CompanyOnboardingTest.php` |

### F02

| ID | Feature | Status | Evidence |
|---|---|---|---|
| F02 | Employee file | tested | Routes `employees.index`, `employees.store`, `documents.store`; `People\EmployeeController`, `People\DocumentController`, `People\DependentController`; `App\Services\People\EmployeeService`, `App\Services\People\DependentService`, `App\Services\People\DocumentService`; `EmployeeTest.php`, `EmployeeValidationTest.php`, `DependentTest.php`, `DocumentTest.php` |
