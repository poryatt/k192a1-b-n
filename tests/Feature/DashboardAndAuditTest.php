<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class DashboardAndAuditTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_dashboard_shows_company_counts_and_the_no_payroll_notice(): void
    {
        $company = $this->makeCompany(['name' => 'شرکت داشبورد']);
        Branch::factory()->count(2)->create(['company_id' => $company->id]);
        $this->makeEmployee($company);
        $this->makeEmployee($company, ['status' => 'terminated']);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('شرکت داشبورد')
            ->assertDontSee('دورهٔ حقوق تعریف نشده است')
            ->assertSee('کارمندان فعال')
            ->assertDontSee('محاسبه شد');
    }

    public function test_audit_log_is_visible_to_owner_and_read_only_accountant_and_scoped_to_the_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $accountant = $this->makeUser($companyA, 'accountant');
        $hr = $this->makeUser($companyA, 'hr');

        AuditLog::record('branch.created', Branch::class, 1, $companyA->id, after: ['name' => 'شعبهٔ من']);
        AuditLog::record('branch.created', Branch::class, 2, $companyB->id, after: ['name' => 'شعبهٔ دیگر']);

        $this->actingAs($ownerA)
            ->get('/audit-logs')
            ->assertOk()
            ->assertSee('branch.created')
            ->assertDontSee('شعبهٔ دیگر');

        $this->actingAs($accountant)
            ->get('/audit-logs')
            ->assertOk()
            ->assertSee('فقط خواندنی')
            ->assertSee('branch.created')
            ->assertDontSee('شعبهٔ دیگر');

        $this->actingAs($hr)->get('/audit-logs')->assertForbidden();
    }

    public function test_owner_can_update_company_identity_and_it_is_audited(): void
    {
        $company = $this->makeCompany(['name' => 'نام قدیمی']);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->put('/settings/company', [
            'name' => 'نام جدید',
            'national_id' => $company->national_id,
        ])->assertRedirect();

        $this->assertSame('نام جدید', $company->fresh()->name);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'company.updated',
            'company_id' => $company->id,
        ]);
    }

    public function test_hr_cannot_change_company_legal_identity(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)->get('/settings/company')->assertForbidden();
        $this->actingAs($hr)->put('/settings/company', [
            'name' => 'نفوذ',
            'national_id' => $company->national_id,
        ])->assertForbidden();
    }

    public function test_company_national_id_must_remain_unique(): void
    {
        $company = $this->makeCompany();
        $other = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->put('/settings/company', [
            'name' => $company->name,
            'national_id' => $other->national_id,
        ])->assertSessionHasErrors('national_id');
    }
}
