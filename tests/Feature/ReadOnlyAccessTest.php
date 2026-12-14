<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class ReadOnlyAccessTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_accountant_can_read_audit_events_for_their_own_company_only(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $owner = $this->makeUser($companyA, 'owner');
        $accountant = $this->makeUser($companyA, 'accountant');

        AuditLog::record('branch.created', Branch::class, 1, $companyA->id, after: ['name' => 'شعبهٔ خودی']);
        AuditLog::record('branch.created', Branch::class, 2, $companyB->id, after: ['name' => 'شعبهٔ بیگانه']);

        $this->actingAs($accountant)
            ->get('/audit-logs')
            ->assertOk()
            ->assertSee('فقط خواندنی')
            ->assertSee('branch.created')
            ->assertDontSee('شعبهٔ بیگانه');

        $this->assertTrue($accountant->can('audit.view'));
        $this->assertFalse($accountant->can('organization.manage'));
        $this->assertFalse($accountant->can('employees.manage'));
        $this->assertFalse($accountant->can('company.manage'));
        $this->assertFalse($accountant->can('allowances.manage'));
        $this->assertFalse($accountant->can('users.manage'));
    }

    public function test_accountant_has_no_write_access_to_sensitive_screens_or_endpoints(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($accountant)
            ->post('/organization/branches', ['name' => 'شعبهٔ نفوذ', 'code' => 'HACK-1'])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post('/employees', [
                'employee_no' => 'EMP-HACK',
                'first_name' => 'نفوذ',
                'last_name' => 'آزمون',
                'national_id' => '1234567890',
                'hire_date' => '2024-01-15',
                'status' => 'active',
            ])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post('/settings/allowance-types', [
                'code' => 'HACK',
                'name' => 'نفوذ',
                'calc_type' => 'fixed',
                'effective_from' => '2024-01-01',
            ])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->put('/settings/company', [
                'name' => 'نام نفوذ',
                'national_id' => $company->national_id,
            ])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post('/settings/users', [
                'name' => 'کاربر نفوذ',
                'email' => 'intruder@example.test',
                'role' => 'owner',
                'password' => 'Strong!Passw0rd12',
                'password_confirmation' => 'Strong!Passw0rd12',
            ])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post("/settings/users/{$owner->id}/deactivate")
            ->assertForbidden();

        $this->assertDatabaseMissing('branches', ['code' => 'HACK-1']);
        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-HACK']);
        $this->assertDatabaseMissing('users', ['email' => 'intruder@example.test']);
        $this->assertSame('active', $owner->fresh()->status);
    }

    public function test_hr_still_cannot_read_audit_events(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)->get('/audit-logs')->assertForbidden();
        $this->assertFalse($hr->can('audit.view'));
    }
}
