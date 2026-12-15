<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class EmployeeValidationTest extends TestCase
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
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_no' => 'EMP-9101',
            'first_name' => 'لیلا',
            'last_name' => 'صادقی',
            'national_id' => '1234567891',
            'insurance_number' => '12345678',
            'hire_date' => '2024-01-15',
            'status' => 'active',
        ], $overrides);
    }

    public function test_national_id_checksum_is_rejected(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/employees', $this->payload(['national_id' => '1234567890']))
            ->assertSessionHasErrors('national_id');

        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-9101']);
    }

    public function test_repeated_digit_national_id_is_rejected(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/employees', $this->payload(['national_id' => '1111111111']))
            ->assertSessionHasErrors('national_id');
    }

    public function test_persian_digit_national_id_is_normalized_before_storage(): void
    {
        $company = $this->makeCompany();
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/employees', $this->payload([
                'national_id' => '۱۲۳۴۵۶۷۸۹۱',
                'branch_id' => $branch->id,
            ]))
            ->assertSessionDoesntHaveErrors('national_id');

        $employee = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-9101')->firstOrFail();

        $this->assertSame('1234567891', $employee->full_national_id);
        $this->assertSame('••••••7891', $employee->masked_national_id);
    }

    public function test_insurance_number_must_be_eight_digits(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        foreach (['1234567', '123456789', '1234567890', 'ABCDEFGH'] as $invalid) {
            $this->actingAs($owner)
                ->post('/employees', $this->payload(['insurance_number' => $invalid]))
                ->assertSessionHasErrors('insurance_number');
        }

        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-9101']);
    }

    public function test_insurance_number_normalizes_persian_digits(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/employees', $this->payload([
                'employee_no' => 'EMP-9102',
                'insurance_number' => '۱۲۳۴۵۶۷۸',
            ]))
            ->assertSessionDoesntHaveErrors('insurance_number');

        $this->assertDatabaseHas('employees', [
            'company_id' => $company->id,
            'employee_no' => 'EMP-9102',
            'insurance_number' => '12345678',
        ]);
    }

    public function test_insurance_number_cannot_repeat_within_the_same_company(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $this->makeEmployee($company, ['employee_no' => 'EMP-8000', 'insurance_number' => '12345678']);

        $this->actingAs($owner)
            ->post('/employees', $this->payload(['insurance_number' => '12345678']))
            ->assertSessionHasErrors('insurance_number');
    }

    public function test_the_same_insurance_number_may_exist_in_another_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $this->makeEmployee($companyB, ['employee_no' => 'EMP-8001', 'insurance_number' => '12345678']);

        $this->actingAs($ownerA)
            ->post('/employees', $this->payload(['insurance_number' => '12345678']))
            ->assertSessionDoesntHaveErrors('insurance_number');

        $this->assertDatabaseHas('employees', [
            'company_id' => $companyA->id,
            'insurance_number' => '12345678',
        ]);
    }

    public function test_update_ignores_the_employee_own_insurance_number(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-7000',
            'insurance_number' => '12345678',
        ]);

        $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-7000',
            'first_name' => 'نام',
            'last_name' => 'تازه',
            'national_id' => '',
            'insurance_number' => '12345678',
            'hire_date' => $employee->hire_date->format('Y-m-d'),
            'status' => 'active',
        ])->assertSessionDoesntHaveErrors('insurance_number');
    }

    public function test_employee_status_transition_is_audited(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-7200',
            'status' => 'active',
        ]);

        $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-7200',
            'first_name' => $employee->first_name,
            'last_name' => $employee->last_name,
            'national_id' => '',
            'hire_date' => $employee->hire_date->format('Y-m-d'),
            'status' => 'suspended',
        ])->assertSessionDoesntHaveErrors('status');

        $this->assertSame('suspended', $employee->fresh()->status);

        $log = DB::table('audit_logs')
            ->where('action', 'employee.status_changed')
            ->where('entity_id', $employee->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertSame(['status' => 'active'], json_decode((string) $log->before_json, true));
        $this->assertSame(['status' => 'suspended'], json_decode((string) $log->after_json, true));
    }
}
