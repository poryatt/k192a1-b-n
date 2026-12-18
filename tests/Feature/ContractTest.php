<?php

namespace Tests\Feature;

use App\Models\AllowanceType;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\SalaryChange;
use App\Services\People\ContractService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class ContractTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @return array<string, mixed>
     */
    private function contractPayload(array $overrides = []): array
    {
        return array_merge([
            'contract_no' => 'CT-9001',
            'type' => 'permanent',
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 90_000_000,
            'status' => 'active',
            'signed_at' => '2024-01-01',
        ], $overrides);
    }

    private function makeContract(Company $company, Employee $employee, array $overrides = []): Contract
    {
        return Contract::factory()->create(array_merge([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
        ], $overrides));
    }

    private function makeAllowanceType(Company $company, array $overrides = []): AllowanceType
    {
        return AllowanceType::factory()->create(array_merge([
            'company_id' => $company->id,
            'code' => 'SYN-HOUSING',
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
        ], $overrides));
    }

    public function test_owner_can_create_a_contract_for_an_employee(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)
            ->post("/employees/{$employee->id}/contracts", $this->contractPayload());

        $contract = Contract::withoutGlobalScopes()->where('contract_no', 'CT-9001')->firstOrFail();

        $response->assertRedirect("/contracts/{$contract->id}");
        $this->assertSame($company->id, $contract->company_id);
        $this->assertSame($employee->id, $contract->employee_id);
        $this->assertSame(90_000_000, $contract->base_salary_rial);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'contract.created',
            'entity_id' => $contract->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($owner)
            ->get("/contracts/{$contract->id}")
            ->assertOk()
            ->assertSee('CT-9001')
            ->assertSee('مزایای قرارداد');
    }

    public function test_overlapping_contracts_are_blocked_for_the_same_employee(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $this->makeContract($company, $employee, [
            'contract_no' => 'CT-OLD',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
        ]);

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/contracts", $this->contractPayload([
                'start_date' => '2024-06-01',
                'end_date' => '2025-06-01',
            ]))
            ->assertSessionHasErrors('start_date');

        $this->assertSame(1, Contract::withoutGlobalScopes()->where('employee_id', $employee->id)->count());
    }

    public function test_zero_gap_successor_contract_is_allowed(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $this->makeContract($company, $employee, [
            'contract_no' => 'CT-OLD',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
        ]);

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/contracts", $this->contractPayload([
                'start_date' => '2025-01-01',
            ]))
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(2, Contract::withoutGlobalScopes()->where('employee_id', $employee->id)->count());
    }

    public function test_a_cancelled_contract_does_not_block_a_new_one(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $this->makeContract($company, $employee, [
            'contract_no' => 'CT-CANCELLED',
            'status' => 'cancelled',
        ]);

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/contracts", $this->contractPayload())
            ->assertSessionDoesntHaveErrors();

        $this->assertSame(2, Contract::withoutGlobalScopes()->where('employee_id', $employee->id)->count());
    }

    public function test_cancelled_contract_rejects_new_salary_changes_and_allowance_edits(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'contract_no' => 'CT-CANCELLED-PAY',
            'status' => 'cancelled',
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        $type = $this->makeAllowanceType($company);
        $existingAllowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $type->id,
            'amount_rial' => 10_000_000,
            'effective_from' => '2024-02-01',
            'source' => 'بند نمونه',
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 120_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'تغییر روی قرارداد لغوشده',
            ])
            ->assertSessionHasErrors('effective_date');

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", [
                'allowance_type_id' => $type->id,
                'amount_rial' => 12_000_000,
                'effective_from' => '2025-01-01',
                'source' => 'بند جدید',
            ])
            ->assertSessionHasErrors('effective_from');

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}/allowances/{$existingAllowance->id}", [
                'allowance_type_id' => $type->id,
                'amount_rial' => 11_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'اصلاح روی قرارداد لغوشده',
            ])
            ->assertSessionHasErrors('effective_from');

        $this->assertSame(0, SalaryChange::withoutGlobalScopes()->where('contract_id', $contract->id)->count());
        $this->assertSame(1, ContractAllowance::withoutGlobalScopes()->where('contract_id', $contract->id)->count());
        $this->assertSame(10_000_000, $existingAllowance->refresh()->amount_rial);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'salary_change.recorded',
            'company_id' => $company->id,
        ]);
    }

    public function test_contract_update_refreshes_locked_state_before_auditing(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $contract = $this->makeContract($company, $employee, [
            'contract_no' => 'CT-STALE',
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        $stale = Contract::withoutGlobalScopes()->findOrFail($contract->id);

        // Simulate another committed writer between route binding and the update transaction.
        Contract::withoutGlobalScopes()
            ->whereKey($contract->id)
            ->update(['start_date' => '2024-03-01']);

        app(ContractService::class)->update($stale, [
            'contract_no' => 'CT-STALE',
            'type' => 'permanent',
            'start_date' => '2024-04-01',
            'end_date' => null,
            'status' => 'active',
            'signed_at' => null,
        ]);

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'contract.updated')
            ->where('entity_id', $contract->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('2024-03-01', $audit->before_json['start_date'] ?? null);
        $this->assertSame('2024-04-01', $audit->after_json['start_date'] ?? null);
    }

    public function test_a_contract_cannot_end_before_it_starts(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/contracts", $this->contractPayload([
                'start_date' => '2024-06-01',
                'end_date' => '2024-05-01',
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_contracts_are_scoped_to_the_authenticated_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $foreignEmployee = $this->makeEmployee($companyB);
        $foreignContract = $this->makeContract($companyB, $foreignEmployee);
        $ownerA = $this->makeUser($companyA, 'owner');

        $this->actingAs($ownerA)->get("/contracts/{$foreignContract->id}")->assertNotFound();
        $this->actingAs($ownerA)->get("/contracts/{$foreignContract->id}/edit")->assertNotFound();
        $this->actingAs($ownerA)
            ->put("/contracts/{$foreignContract->id}", $this->contractPayload())
            ->assertNotFound();
        $this->actingAs($ownerA)
            ->get("/employees/{$foreignEmployee->id}/contracts/create")
            ->assertNotFound();
    }

    public function test_roles_control_contract_management_and_salary_approval(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $hrEmployee = $this->makeEmployee($company);
        $contract = $this->makeContract($company, $employee, ['start_date' => '2024-01-01']);
        $accountant = $this->makeUser($company, 'accountant');
        $hr = $this->makeUser($company, 'hr');
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($accountant)->get("/contracts/{$contract->id}")->assertOk();
        $this->actingAs($accountant)
            ->get("/employees/{$employee->id}/contracts/create")
            ->assertForbidden();

        $this->actingAs($hr)
            ->post("/employees/{$hrEmployee->id}/contracts", $this->contractPayload(['contract_no' => 'CT-HR']))
            ->assertSessionDoesntHaveErrors();
        $this->actingAs($hr)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 120_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'افزایش سالانه',
            ])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 120_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'افزایش سالانه',
            ])
            ->assertSessionDoesntHaveErrors();
    }

    public function test_a_salary_change_keeps_history_and_resolves_by_effective_date(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'base_salary_rial' => 100_000_000,
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 120_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'افزایش قراردادی',
            ])
            ->assertRedirect("/contracts/{$contract->id}");

        $change = SalaryChange::withoutGlobalScopes()->firstOrFail();

        $this->assertSame(100_000_000, $change->old_base_rial);
        $this->assertSame(120_000_000, $change->new_base_rial);
        $this->assertSame($owner->id, $change->approved_by);
        $this->assertNotNull($change->approved_at);

        $contract->refresh();
        $this->assertSame(100_000_000, $contract->base_salary_rial);
        $this->assertSame(100_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2024-12-31')));
        $this->assertSame(120_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2025-01-01')));
        $this->assertSame(120_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2026-01-01')));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'salary_change.recorded',
            'entity_id' => $change->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_a_salary_change_requires_a_reason_and_a_unique_effective_date(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, ['start_date' => '2024-01-01']);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 110_000_000,
                'effective_date' => '2025-01-01',
            ])
            ->assertSessionHasErrors('reason');

        SalaryChange::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'effective_date' => '2025-01-01',
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 120_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'تکرار تاریخ',
            ])
            ->assertSessionHasErrors('effective_date');
    }

    public function test_salary_change_effective_date_must_be_inside_the_contract_range(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 110_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'خارج از بازه',
            ])
            ->assertSessionHasErrors('effective_date');
    }

    public function test_contract_form_cannot_change_the_base_salary_directly(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, ['base_salary_rial' => 100_000_000]);

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}", $this->contractPayload([
                'contract_no' => $contract->contract_no,
                'base_salary_rial' => 999_000_000,
            ]))
            ->assertRedirect("/contracts/{$contract->id}");

        $this->assertSame(100_000_000, $contract->refresh()->base_salary_rial);
    }

    public function test_allowance_value_requires_a_source_and_matches_its_calculation_mode(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, ['start_date' => '2024-01-01']);
        $fixed = $this->makeAllowanceType($company);
        $percent = $this->makeAllowanceType($company, [
            'code' => 'SYN-HARDSHIP',
            'calc_type' => 'percent',
        ]);

        $payload = [
            'allowance_type_id' => $fixed->id,
            'amount_rial' => 15_000_000,
            'effective_from' => '2024-02-01',
            'source' => 'قرارداد نمونه، بند ۳',
        ];

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", array_merge($payload, ['source' => '']))
            ->assertSessionHasErrors('source');

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", array_merge($payload, ['percent' => 5]))
            ->assertSessionHasErrors('percent');

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", $payload)
            ->assertSessionDoesntHaveErrors();

        $allowance = ContractAllowance::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($company->id, $allowance->company_id);
        $this->assertSame(15_000_000, $allowance->amount_rial);
        $this->assertSame('قرارداد نمونه، بند ۳', $allowance->source);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'contract_allowance.created',
            'entity_id' => $allowance->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", [
                'allowance_type_id' => $percent->id,
                'amount_rial' => 10_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'بند ۴',
            ])
            ->assertSessionHasErrors('amount_rial');
    }

    public function test_allowance_values_of_the_same_type_may_not_overlap(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee);
        $type = $this->makeAllowanceType($company);

        ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $type->id,
            'amount_rial' => 10_000_000,
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", [
                'allowance_type_id' => $type->id,
                'amount_rial' => 12_000_000,
                'effective_from' => '2024-06-01',
                'source' => 'بند ۵',
            ])
            ->assertSessionHasErrors('effective_from');
    }

    public function test_allowance_type_from_another_company_is_rejected(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employee = $this->makeEmployee($companyA);
        $owner = $this->makeUser($companyA, 'owner');
        $contract = $this->makeContract($companyA, $employee);
        $foreignType = $this->makeAllowanceType($companyB);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", [
                'allowance_type_id' => $foreignType->id,
                'amount_rial' => 10_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'بند ۶',
            ])
            ->assertSessionHasErrors('allowance_type_id');
    }

    public function test_owner_can_edit_an_allowance_value_with_an_audit_trail(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, ['start_date' => '2024-01-01']);
        $type = $this->makeAllowanceType($company);
        $allowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $type->id,
            'amount_rial' => 10_000_000,
            'effective_from' => '2024-02-01',
        ]);

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}/allowances/{$allowance->id}", [
                'allowance_type_id' => $type->id,
                'amount_rial' => 11_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'اصلاح قرارداد نمونه',
            ])
            ->assertRedirect("/contracts/{$contract->id}");

        $this->assertSame(11_000_000, $allowance->refresh()->amount_rial);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'contract_allowance.updated',
            'entity_id' => $allowance->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_an_open_ended_allowance_is_rejected_outside_a_bounded_contract_or_type(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $boundedContract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => '2025-12-31',
        ]);
        $type = $this->makeAllowanceType($company);

        $this->actingAs($owner)
            ->post("/contracts/{$boundedContract->id}/allowances", [
                'allowance_type_id' => $type->id,
                'amount_rial' => 10_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'بند ۷',
            ])
            ->assertSessionHasErrors('effective_to');

        $openContract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
            'status' => 'draft',
        ]);
        $boundedType = $this->makeAllowanceType($company, [
            'code' => 'SYN-TERM',
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$openContract->id}/allowances", [
                'allowance_type_id' => $boundedType->id,
                'amount_rial' => 10_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'بند ۸',
            ])
            ->assertSessionHasErrors('effective_to');
    }

    public function test_an_allowance_value_type_cannot_be_changed_and_a_contract_cannot_orphan_it(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        $fixed = $this->makeAllowanceType($company);
        $percent = $this->makeAllowanceType($company, [
            'code' => 'SYN-PERCENT',
            'calc_type' => 'percent',
        ]);
        $allowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $fixed->id,
            'amount_rial' => 10_000_000,
            'effective_from' => '2024-02-01',
            'effective_to' => null,
        ]);

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}/allowances/{$allowance->id}", [
                'allowance_type_id' => $percent->id,
                'amount_rial' => 12_000_000,
                'effective_from' => '2024-02-01',
                'source' => 'اصلاح نمونه',
            ])
            ->assertRedirect("/contracts/{$contract->id}");

        $allowance->refresh();
        $this->assertSame($fixed->id, $allowance->allowance_type_id);
        $this->assertSame(12_000_000, $allowance->amount_rial);

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}", $this->contractPayload([
                'contract_no' => $contract->contract_no,
                'start_date' => '2024-01-01',
                'end_date' => '2024-12-31',
            ]))
            ->assertSessionHasErrors('end_date');
    }

    public function test_a_backdated_or_out_of_range_salary_change_is_rejected(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => '2025-12-31',
        ]);

        SalaryChange::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'effective_date' => '2025-01-01',
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 115_000_000,
                'effective_date' => '2024-06-01',
                'reason' => 'تغییر بازگشتی',
            ])
            ->assertSessionHasErrors('effective_date');

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}", $this->contractPayload([
                'contract_no' => $contract->contract_no,
                'start_date' => '2024-01-01',
                'end_date' => '2024-12-31',
            ]))
            ->assertSessionHasErrors('end_date');

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}", $this->contractPayload([
                'contract_no' => $contract->contract_no,
                'start_date' => '2025-06-01',
                'end_date' => null,
            ]))
            ->assertSessionHasErrors('start_date');
    }

    public function test_allowance_type_settings_respect_permissions_and_keep_calculation_mode_immutable(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        $payload = [
            'code' => 'SYN-MEAL',
            'name' => 'کمک‌هزینهٔ غذا (نمونه)',
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
            'source_note' => 'دادهٔ ساختگی نمونه',
        ];

        $this->actingAs($accountant)->get('/settings/allowance-types')->assertOk();
        $this->actingAs($accountant)->post('/settings/allowance-types', $payload)->assertForbidden();

        $this->actingAs($owner)
            ->post('/settings/allowance-types', $payload)
            ->assertSessionDoesntHaveErrors();

        $type = AllowanceType::withoutGlobalScopes()->where('code', 'SYN-MEAL')->firstOrFail();

        $this->actingAs($owner)
            ->post('/settings/allowance-types', $payload)
            ->assertSessionHasErrors('code');

        $this->actingAs($owner)
            ->post('/settings/allowance-types', array_merge($payload, [
                'code' => 'SYN-FORMULA',
                'calc_type' => 'formula',
            ]))
            ->assertSessionHasErrors('calc_type');

        $this->actingAs($owner)
            ->put("/settings/allowance-types/{$type->id}", [
                'name' => 'کمک‌هزینهٔ غذا (بازبینی‌شده)',
                'calc_type' => 'percent',
                'source_note' => 'دادهٔ ساختگی نمونه',
            ])
            ->assertRedirect();

        $type->refresh();
        $this->assertSame('fixed', $type->calc_type);
        $this->assertSame('کمک‌هزینهٔ غذا (بازبینی‌شده)', $type->name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'allowance_type.updated',
            'entity_id' => $type->id,
            'company_id' => $company->id,
        ]);
    }
}
