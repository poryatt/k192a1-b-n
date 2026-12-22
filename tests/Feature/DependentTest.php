<?php

namespace Tests\Feature;

use App\Models\Dependent;
use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class DependentTest extends TestCase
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
            'name' => 'زهرا احمدی',
            'relation' => 'child',
            'national_id' => '0012345679',
            'birth_date' => '2016-05-10',
            'is_insured' => '1',
        ], $overrides);
    }

    public function test_owner_can_add_encrypted_dependent_and_see_masked_data(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company, ['national_id_encrypted' => Crypt::encryptString('1234567891'), 'national_id_hash' => Employee::hashNationalId('1234567891'), 'national_id_last4' => '7891']);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/dependents", $this->payload())
            ->assertSessionDoesntHaveErrors()
            ->assertRedirect("/employees/{$employee->id}");

        $dependent = Dependent::withoutGlobalScopes()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertSame($company->id, $dependent->company_id);
        $this->assertSame('زهرا احمدی', $dependent->name);
        $this->assertSame('child', $dependent->relation);
        $this->assertTrue($dependent->is_insured);
        $this->assertSame('0012345679', $dependent->full_national_id);
        $this->assertSame('••••••5679', $dependent->masked_national_id);

        $raw = DB::table('dependents')->where('id', $dependent->id)->first();
        $this->assertNotSame('0012345679', $raw->national_id_encrypted);
        $this->assertSame('0012345679', Crypt::decryptString($raw->national_id_encrypted));
        $this->assertSame(Dependent::hashNationalId('0012345679'), $raw->national_id_hash);
        $this->assertSame('5679', $raw->national_id_last4);

        $this->actingAs($owner)
            ->get("/employees/{$employee->id}")
            ->assertOk()
            ->assertSee('زهرا احمدی')
            ->assertSee('••••••5679')
            ->assertDontSee('0012345679');

        $logs = DB::table('audit_logs')->where('action', 'dependent.created')->get();
        $this->assertCount(1, $logs);
        $this->assertStringNotContainsString('0012345679', (string) $logs->first()->after_json);
        $this->assertStringContainsString('5679', (string) $logs->first()->after_json);
    }

    public function test_dependent_national_id_checksum_is_validated(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)
            ->post("/employees/{$employee->id}/dependents", $this->payload(['national_id' => '1234567890']));

        $response->assertSessionHasErrors('national_id');
        $message = session('errors')->first('national_id');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $message);
        $this->assertDatabaseCount('dependents', 0);
    }

    public function test_relation_and_birth_date_are_validated(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/dependents", $this->payload([
                'relation' => 'unknown',
                'birth_date' => '2999-01-01',
            ]))
            ->assertSessionHasErrors(['relation', 'birth_date']);

        $this->assertDatabaseCount('dependents', 0);
    }

    public function test_dependent_national_id_is_optional_but_valid_when_provided(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/dependents", $this->payload(['national_id' => '']))
            ->assertSessionDoesntHaveErrors();

        $dependent = Dependent::withoutGlobalScopes()->firstOrFail();
        $this->assertNull($dependent->full_national_id);
        $this->assertNull($dependent->masked_national_id);

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/dependents", $this->payload(['relation' => 'spouse', 'national_id' => '۱۲۳۴۵۶۷۸۹۱']))
            ->assertSessionDoesntHaveErrors();

        $persian = Dependent::withoutGlobalScopes()->where('relation', 'spouse')->firstOrFail();
        $this->assertSame('1234567891', $persian->full_national_id);
    }

    public function test_update_keeps_national_id_when_blank_and_audits_changes(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post("/employees/{$employee->id}/dependents", $this->payload())
            ->assertSessionDoesntHaveErrors();

        $dependent = Dependent::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner)
            ->put("/employees/{$employee->id}/dependents/{$dependent->id}", [
                'name' => 'زهرا احمدی‌فر',
                'relation' => 'child',
                'national_id' => '',
                'birth_date' => '2016-05-10',
                'is_insured' => '0',
            ])
            ->assertSessionDoesntHaveErrors()
            ->assertRedirect("/employees/{$employee->id}");

        $fresh = $dependent->fresh();
        $this->assertSame('زهرا احمدی‌فر', $fresh->name);
        $this->assertFalse($fresh->is_insured);
        $this->assertSame('0012345679', $fresh->full_national_id);

        $log = DB::table('audit_logs')->where('action', 'dependent.updated')->where('entity_id', $dependent->id)->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString('0012345679', (string) $log->before_json.' '.(string) $log->after_json);
    }

    public function test_owner_can_delete_a_dependent_and_it_is_audited(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/dependents", $this->payload())->assertSessionDoesntHaveErrors();
        $dependent = Dependent::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($owner)
            ->delete("/employees/{$employee->id}/dependents/{$dependent->id}")
            ->assertRedirect("/employees/{$employee->id}");

        $this->assertDatabaseMissing('dependents', ['id' => $dependent->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'dependent.deleted', 'entity_id' => $dependent->id]);
    }

    public function test_accountant_cannot_manage_dependents_but_can_view_them(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($accountant)
            ->post("/employees/{$employee->id}/dependents", $this->payload())
            ->assertForbidden();

        $this->actingAs($accountant)->get("/employees/{$employee->id}")->assertOk();
    }

    public function test_hr_can_manage_dependents_in_their_company(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)
            ->post("/employees/{$employee->id}/dependents", $this->payload())
            ->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('dependents', ['company_id' => $company->id, 'employee_id' => $employee->id]);
    }

    public function test_cross_tenant_employee_and_dependent_are_not_found(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employeeB = $this->makeEmployee($companyB);
        $ownerA = $this->makeUser($companyA, 'owner');

        $this->actingAs($ownerA)
            ->post("/employees/{$employeeB->id}/dependents", $this->payload())
            ->assertNotFound();

        $dependentB = Dependent::withoutGlobalScopes()->create([
            'company_id' => $companyB->id,
            'employee_id' => $employeeB->id,
            'name' => 'وابستهٔ شرکت دیگر',
            'relation' => 'child',
            'is_insured' => false,
        ]);

        $employeeA = $this->makeEmployee($companyA);
        $this->actingAs($ownerA)
            ->put("/employees/{$employeeA->id}/dependents/{$dependentB->id}", $this->payload())
            ->assertNotFound();
        $this->actingAs($ownerA)
            ->delete("/employees/{$employeeA->id}/dependents/{$dependentB->id}")
            ->assertNotFound();
    }

    public function test_dependent_cannot_be_attached_through_the_wrong_employee(): void
    {
        $companyA = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $employeeOne = $this->makeEmployee($companyA);
        $employeeTwo = $this->makeEmployee($companyA);

        $this->actingAs($ownerA)->post("/employees/{$employeeOne->id}/dependents", $this->payload())->assertSessionDoesntHaveErrors();
        $dependent = Dependent::withoutGlobalScopes()->where('employee_id', $employeeOne->id)->firstOrFail();

        $this->actingAs($ownerA)
            ->put("/employees/{$employeeTwo->id}/dependents/{$dependent->id}", $this->payload())
            ->assertNotFound();
    }
}
