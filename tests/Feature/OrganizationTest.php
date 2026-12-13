<?php

namespace Tests\Feature;

use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_owner_can_view_the_organization_page(): void
    {
        $company = $this->makeCompany();
        Branch::factory()->create(['company_id' => $company->id, 'name' => 'دفتر مرکزی', 'code' => 'BR-100']);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get('/organization')
            ->assertOk()
            ->assertSee('دفتر مرکزی')
            ->assertSee('افزودن شعبه');
    }

    public function test_owner_can_create_branch_department_and_position(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post('/organization/branches', [
            'name' => 'شعبهٔ شمال',
            'code' => 'BR-200',
            'address' => 'تهران',
        ])->assertRedirect();

        $branch = Branch::withoutGlobalScopes()->where('code', 'BR-200')->firstOrFail();
        $this->assertSame($company->id, $branch->company_id);

        $this->actingAs($owner)->post('/organization/departments', [
            'name' => 'فروش',
            'branch_id' => $branch->id,
        ])->assertRedirect();

        $this->actingAs($owner)->post('/organization/positions', [
            'title' => 'کارشناس فروش',
            'code' => 'POS-200',
        ])->assertRedirect();

        $this->assertDatabaseHas('departments', ['company_id' => $company->id, 'name' => 'فروش']);
        $this->assertDatabaseHas('positions', ['company_id' => $company->id, 'code' => 'POS-200']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'branch.created', 'company_id' => $company->id]);
    }

    public function test_branch_codes_are_unique_per_company(): void
    {
        $company = $this->makeCompany();
        Branch::factory()->create(['company_id' => $company->id, 'code' => 'BR-300']);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post('/organization/branches', [
            'name' => 'شعبهٔ تکراری',
            'code' => 'BR-300',
        ])->assertSessionHasErrors('code');
    }

    public function test_hr_can_view_but_cannot_manage_organization(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)->get('/organization')->assertOk();
        $this->actingAs($hr)->post('/organization/branches', [
            'name' => 'شعبهٔ غیرمجاز',
            'code' => 'BR-400',
        ])->assertForbidden();
    }

    public function test_a_user_without_roles_cannot_view_organization(): void
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'hr');
        $user->syncRoles([]);

        $this->actingAs($user)->get('/organization')->assertForbidden();
    }

    public function test_cross_tenant_branch_cannot_be_updated(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $foreignBranch = Branch::factory()->create(['company_id' => $companyB->id, 'code' => 'BR-500']);
        $owner = $this->makeUser($companyA, 'owner');

        $this->actingAs($owner)
            ->put("/organization/branches/{$foreignBranch->id}", [
                'name' => 'نفوذ',
                'code' => 'BR-500',
            ])
            ->assertNotFound();
    }

    public function test_department_requires_a_branch_from_the_same_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $foreignBranch = Branch::factory()->create(['company_id' => $companyB->id]);
        $owner = $this->makeUser($companyA, 'owner');

        $this->actingAs($owner)->post('/organization/departments', [
            'name' => 'واحد نامعتبر',
            'branch_id' => $foreignBranch->id,
        ])->assertSessionHasErrors('branch_id');
    }
}
