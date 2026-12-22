<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Department;
use App\Models\Position;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class OrganizationDeletionTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_owner_can_delete_unused_branch_department_and_position(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        Branch::factory()->count(2)->create(['company_id' => $company->id]);
        $branch = Branch::factory()->create(['company_id' => $company->id, 'code' => 'BR-DEL']);
        $department = Department::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
        ]);
        $position = Position::factory()->create(['company_id' => $company->id, 'code' => 'POS-DEL']);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/departments/{$department->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/positions/{$position->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
        $this->assertDatabaseMissing('positions', ['id' => $position->id]);

        foreach ([
            ['department.deleted', Department::class, $department->id],
            ['branch.deleted', Branch::class, $branch->id],
            ['position.deleted', Position::class, $position->id],
        ] as [$action, $entityType, $entityId]) {
            $log = DB::table('audit_logs')
                ->where('action', $action)
                ->where('entity_type', $entityType)
                ->where('entity_id', $entityId)
                ->first();
            $this->assertNotNull($log, "Missing audit row for {$action}");
            $this->assertSame($company->id, (int) $log->company_id);
        }

        $branchLog = DB::table('audit_logs')->where('action', 'branch.deleted')->where('entity_id', $branch->id)->first();
        $this->assertSame('BR-DEL', json_decode((string) $branchLog->before_json, true)['code']);
    }

    public function test_branch_with_employee_or_department_cannot_be_deleted(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $otherBranch = Branch::factory()->create(['company_id' => $company->id]);
        $employee = $this->makeEmployee($company, ['branch_id' => $branch->id]);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasErrors('organization');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first('organization'));
        $this->assertDatabaseHas('branches', ['id' => $branch->id]);

        $employee->forceFill(['branch_id' => $otherBranch->id])->save();
        Department::factory()->create(['company_id' => $company->id, 'branch_id' => $branch->id]);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertSessionHasErrors('organization');
        $this->assertDatabaseHas('branches', ['id' => $branch->id]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'branch.deleted',
            'entity_id' => $branch->id,
        ]);
    }

    public function test_department_with_employee_or_child_unit_cannot_be_deleted(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        Branch::factory()->count(2)->create(['company_id' => $company->id]);
        $department = Department::factory()->create(['company_id' => $company->id]);
        $child = Department::factory()->create([
            'company_id' => $company->id,
            'parent_id' => $department->id,
        ]);
        $employee = $this->makeEmployee($company, ['department_id' => $department->id]);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/departments/{$department->id}")
            ->assertSessionHasErrors('organization');
        $this->assertDatabaseHas('departments', ['id' => $department->id]);

        $employee->forceFill(['department_id' => null])->save();

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/departments/{$department->id}")
            ->assertSessionHasErrors('organization');
        $this->assertDatabaseHas('departments', ['id' => $department->id]);

        $child->delete();
        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/departments/{$department->id}")
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
    }

    public function test_position_with_employee_cannot_be_deleted(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $position = Position::factory()->create(['company_id' => $company->id]);
        $this->makeEmployee($company, ['position_id' => $position->id]);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/positions/{$position->id}")
            ->assertSessionHasErrors('organization');
        $this->assertDatabaseHas('positions', ['id' => $position->id]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'position.deleted',
            'entity_id' => $position->id,
        ]);
    }

    public function test_read_only_and_limited_roles_cannot_delete_organization_entities(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $department = Department::factory()->create(['company_id' => $company->id]);
        $position = Position::factory()->create(['company_id' => $company->id]);

        foreach ([$hr, $accountant] as $user) {
            $this->actingAs($user)
                ->delete("/organization/branches/{$branch->id}")
                ->assertForbidden();
            $this->actingAs($user)
                ->delete("/organization/departments/{$department->id}")
                ->assertForbidden();
            $this->actingAs($user)
                ->delete("/organization/positions/{$position->id}")
                ->assertForbidden();
        }

        $this->assertDatabaseHas('branches', ['id' => $branch->id]);
        $this->assertDatabaseHas('departments', ['id' => $department->id]);
        $this->assertDatabaseHas('positions', ['id' => $position->id]);
    }

    public function test_cross_tenant_organization_entities_cannot_be_deleted(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $branchB = Branch::factory()->create(['company_id' => $companyB->id]);
        $departmentB = Department::factory()->create(['company_id' => $companyB->id]);
        $positionB = Position::factory()->create(['company_id' => $companyB->id]);

        $this->actingAs($ownerA)->delete("/organization/branches/{$branchB->id}")->assertNotFound();
        $this->actingAs($ownerA)->delete("/organization/departments/{$departmentB->id}")->assertNotFound();
        $this->actingAs($ownerA)->delete("/organization/positions/{$positionB->id}")->assertNotFound();

        $this->assertDatabaseHas('branches', ['id' => $branchB->id]);
        $this->assertDatabaseHas('departments', ['id' => $departmentB->id]);
        $this->assertDatabaseHas('positions', ['id' => $positionB->id]);
    }

    public function test_organization_page_exposes_confirmed_delete_controls(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        Branch::factory()->create(['company_id' => $company->id, 'name' => 'شعبهٔ حذف']);
        $department = Department::factory()->create(['company_id' => $company->id, 'name' => 'واحد حذف']);
        $position = Position::factory()->create(['company_id' => $company->id, 'title' => 'عنوان حذف']);

        $this->actingAs($owner)
            ->get('/organization')
            ->assertOk()
            ->assertSee(route('organization.branches.destroy', Branch::withoutGlobalScopes()->first()), false)
            ->assertSee(route('organization.departments.destroy', $department), false)
            ->assertSee(route('organization.positions.destroy', $position), false);
    }
}
