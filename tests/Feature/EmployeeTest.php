<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class EmployeeTest extends TestCase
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
            'employee_no' => 'EMP-9001',
            'first_name' => 'لیلا',
            'last_name' => 'صادقی',
            'national_id' => '1234567890',
            'hire_date' => '2024-01-15',
            'status' => 'active',
        ], $overrides);
    }

    public function test_owner_can_create_an_employee_with_encrypted_national_id(): void
    {
        $company = $this->makeCompany();
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post('/employees', $this->payload([
            'branch_id' => $branch->id,
        ]));

        $employee = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-9001')->firstOrFail();

        $response->assertRedirect("/employees/{$employee->id}");
        $this->assertSame($company->id, $employee->company_id);
        $this->assertSame('1234567890', $employee->full_national_id);

        $raw = DB::table('employees')->where('id', $employee->id)->first();
        $this->assertNotSame('1234567890', $raw->national_id_encrypted);
        $this->assertSame(Employee::hashNationalId('1234567890'), $raw->national_id_hash);
        $this->assertSame('7890', $raw->national_id_last4);
        $this->assertSame('1234567890', Crypt::decryptString($raw->national_id_encrypted));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'employee.created',
            'entity_id' => $employee->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($owner)
            ->get("/employees/{$employee->id}")
            ->assertOk()
            ->assertSee('لیلا صادقی')
            ->assertSee('••••••7890')
            ->assertDontSee('1234567890');
    }

    public function test_national_id_must_have_ten_digits(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/employees', $this->payload(['national_id' => '12345']))
            ->assertSessionHasErrors('national_id');

        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-9001']);
    }

    public function test_national_id_cannot_repeat_within_the_same_company(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $this->makeEmployee($company, ['employee_no' => 'EMP-8000']);

        $existing = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-8000')->firstOrFail();
        $nationalId = $existing->full_national_id;

        $this->actingAs($owner)
            ->post('/employees', $this->payload(['national_id' => $nationalId]))
            ->assertSessionHasErrors('national_id');
    }

    public function test_the_same_national_id_may_exist_in_another_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');

        Employee::factory()->create([
            'company_id' => $companyB->id,
            'national_id_encrypted' => Crypt::encryptString('1234567890'),
            'national_id_hash' => Employee::hashNationalId('1234567890'),
            'national_id_last4' => '7890',
        ]);

        $this->actingAs($ownerA)
            ->post('/employees', $this->payload())
            ->assertSessionDoesntHaveErrors('national_id');

        $this->assertDatabaseHas('employees', [
            'company_id' => $companyA->id,
            'national_id_hash' => Employee::hashNationalId('1234567890'),
        ]);
    }

    public function test_employee_list_is_scoped_to_the_authenticated_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $this->makeEmployee($companyA, ['first_name' => 'کارمند', 'last_name' => 'خودم']);
        $this->makeEmployee($companyB, ['first_name' => 'کارمند', 'last_name' => 'دیگری']);
        $owner = $this->makeUser($companyA, 'owner');

        $this->actingAs($owner)
            ->get('/employees')
            ->assertOk()
            ->assertSee('کارمند خودم')
            ->assertDontSee('کارمند دیگری');
    }

    public function test_cross_tenant_employee_is_not_found(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $foreign = $this->makeEmployee($companyB);
        $owner = $this->makeUser($companyA, 'owner');

        $this->actingAs($owner)->get("/employees/{$foreign->id}")->assertNotFound();
        $this->actingAs($owner)->get("/employees/{$foreign->id}/edit")->assertNotFound();
    }

    public function test_accountant_cannot_create_employees(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($accountant)->get('/employees')->assertOk();
        $this->actingAs($accountant)->get('/employees/create')->assertForbidden();
        $this->actingAs($accountant)->post('/employees', $this->payload())->assertForbidden();
    }

    public function test_branch_from_another_company_is_rejected(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $foreignBranch = Branch::factory()->create(['company_id' => $companyB->id]);
        $owner = $this->makeUser($companyA, 'owner');

        $this->actingAs($owner)
            ->post('/employees', $this->payload(['branch_id' => $foreignBranch->id]))
            ->assertSessionHasErrors('branch_id');
    }

    public function test_update_keeps_the_national_id_when_left_blank_and_audits_changes(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeEmployee($company, ['employee_no' => 'EMP-7000']);
        $originalNationalId = $employee->full_national_id;

        $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-7000',
            'first_name' => 'نام',
            'last_name' => 'تازه',
            'national_id' => '',
            'hire_date' => $employee->hire_date->format('Y-m-d'),
            'status' => 'active',
        ])->assertRedirect("/employees/{$employee->id}");

        $fresh = $employee->fresh();
        $this->assertSame('نام تازه', $fresh->full_name);
        $this->assertSame($originalNationalId, $fresh->full_national_id);

        $log = DB::table('audit_logs')->where('action', 'employee.updated')->where('entity_id', $employee->id)->first();
        $this->assertNotNull($log);
        $this->assertSame($company->id, $log->company_id);
    }
}
