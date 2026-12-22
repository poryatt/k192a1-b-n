<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use App\Services\Organization\OrganizationService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class OrganizationCompletionTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function onboardingPayload(array $overrides = []): array
    {
        return array_merge([
            'company_name' => 'شرکت تکمیل آزمون',
            'national_id' => '10101010101',
            'registration_no' => 'REG-9001',
            'name' => 'سارا محمدی',
            'email' => 'owner@completion.test',
            'password' => 'Strong!Pass1405',
            'password_confirmation' => 'Strong!Pass1405',
        ], $overrides);
    }

    public function test_onboarding_creates_two_organization_units_and_emits_service_audit_events(): void
    {
        $response = $this->post('/onboarding', $this->onboardingPayload());

        $response->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        $company = Company::query()->where('national_id', '10101010101')->firstOrFail();
        $this->assertSame('شرکت تکمیل آزمون', $company->name);
        $this->assertSame('Asia/Tehran', $company->timezone);
        $this->assertSame('active', $company->status);

        $branches = Branch::withoutGlobalScopes()->where('company_id', $company->id)->get();
        $this->assertCount(1, $branches);
        $branch = $branches->first();
        $this->assertSame('دفتر مرکزی', $branch->name);
        $this->assertSame('HQ', $branch->code);

        $departments = Department::withoutGlobalScopes()->where('company_id', $company->id)->get();
        $this->assertCount(1, $departments);
        $department = $departments->first();
        $this->assertSame('واحد مرکزی', $department->name);
        $this->assertSame($branch->id, $department->branch_id);
        $this->assertNull($department->parent_id);

        $ownerRow = DB::table('users')->where('email', 'owner@completion.test')->first();
        $this->assertNotNull($ownerRow);
        $this->assertSame($company->id, (int) $ownerRow->company_id);
        $this->assertSame('active', $ownerRow->status);
        $this->assertNotNull($ownerRow->last_login_at);

        $owner = User::query()->where('email', 'owner@completion.test')->firstOrFail();
        $this->assertTrue($owner->hasRole('owner'));
        $this->assertAuthenticatedAs($owner);

        $this->assertSame(
            4,
            DB::table('audit_logs')->where('company_id', $company->id)->count(),
        );

        $actions = DB::table('audit_logs')->where('company_id', $company->id)->pluck('action')->all();
        foreach (['branch.created', 'department.created', 'user.created', 'company.onboarded'] as $action) {
            $this->assertContains($action, $actions, "Missing audit action [{$action}].");
        }

        $branchLog = DB::table('audit_logs')
            ->where('action', 'branch.created')
            ->where('entity_id', $branch->id)
            ->first();
        $this->assertNotNull($branchLog);
        $this->assertSame(['name' => 'دفتر مرکزی', 'code' => 'HQ'], json_decode((string) $branchLog->after_json, true));

        $departmentLog = DB::table('audit_logs')
            ->where('action', 'department.created')
            ->where('entity_id', $department->id)
            ->first();
        $this->assertNotNull($departmentLog);
        $departmentAfter = json_decode((string) $departmentLog->after_json, true);
        $this->assertSame('واحد مرکزی', $departmentAfter['name']);
        $this->assertSame($branch->id, $departmentAfter['branch_id']);
        $this->assertNull($departmentAfter['parent_id']);

        $userLog = DB::table('audit_logs')
            ->where('action', 'user.created')
            ->where('entity_id', $owner->id)
            ->first();
        $this->assertNotNull($userLog);
        $userAfter = json_decode((string) $userLog->after_json, true);
        $this->assertSame('owner', $userAfter['role']);
        $this->assertSame('owner@completion.test', $userAfter['email']);
        $this->assertSame('active', $userAfter['status']);

        $onboardedLog = DB::table('audit_logs')
            ->where('action', 'company.onboarded')
            ->where('entity_id', $company->id)
            ->first();
        $this->assertNotNull($onboardedLog);
        $onboardedAfter = json_decode((string) $onboardedLog->after_json, true);
        $this->assertSame($company->name, $onboardedAfter['name']);
        $this->assertSame('***', $onboardedAfter['national_id']);
        $this->assertSame('REG-9001', $onboardedAfter['registration_no']);
        $this->assertSame($owner->id, $onboardedAfter['owner_user_id']);
        $this->assertSame(['name' => 'دفتر مرکزی', 'code' => 'HQ'], $onboardedAfter['default_branch']);
        $this->assertSame(['name' => 'واحد مرکزی'], $onboardedAfter['default_department']);
        $this->assertStringNotContainsString('Strong!Pass1405', (string) $onboardedLog->after_json);
    }

    public function test_home_links_guests_to_onboarding_and_authenticated_users_are_redirected(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('onboarding.create'), false)
            ->assertSee('ایجاد شرکت')
            ->assertSee('ورود به کابین')
            ->assertSee('وضعیت این نسخه');

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->get('/')
            ->assertOk()
            ->assertDontSee(route('onboarding.create'), false)
            ->assertDontSee('ایجاد شرکت');

        $this->actingAs($owner)->get('/onboarding')->assertRedirect('/dashboard');
        $this->actingAs($owner)
            ->post('/onboarding', $this->onboardingPayload(['email' => 'another@completion.test']))
            ->assertRedirect('/dashboard');

        $this->assertDatabaseMissing('companies', ['national_id' => '10101010101']);
    }

    public function test_onboarding_validation_and_guest_throttle_contract_remain_intact(): void
    {
        $this->get('/onboarding')->assertOk();

        $this->from('/onboarding')
            ->post('/onboarding', [
                'company_name' => '',
                'national_id' => 'abc',
                'registration_no' => '',
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect('/onboarding')
            ->assertSessionHasErrors(['company_name', 'national_id', 'registration_no', 'name', 'email', 'password']);

        foreach (['national_id', 'email', 'password'] as $field) {
            $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first($field));
        }

        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();

        // The first invalid post consumed one slot of the route throttle (5,1).
        for ($i = 0; $i < 4; $i++) {
            $this->post('/onboarding', ['email' => 'invalid'])->assertSessionHasErrors('email');
        }

        $this->post('/onboarding', ['email' => 'invalid'])->assertStatus(429);
    }

    public function test_minimum_two_units_blocks_deleting_last_branch_or_department(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $department = Department::factory()->create(['company_id' => $company->id]);
        $message = 'شرکت باید حداقل دو شعبه یا واحد سازمانی داشته باشد؛ حذف این مورد مجاز نیست.';

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasErrors(['organization' => $message]);
        $this->assertDatabaseHas('branches', ['id' => $branch->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'branch.deleted', 'entity_id' => $branch->id]);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/departments/{$department->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasErrors(['organization' => $message]);
        $this->assertDatabaseHas('departments', ['id' => $department->id]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'department.deleted', 'entity_id' => $department->id]);

        $companyTwoBranches = $this->makeCompany();
        $ownerTwoBranches = $this->makeUser($companyTwoBranches, 'owner');
        $firstBranch = Branch::factory()->create(['company_id' => $companyTwoBranches->id]);
        Branch::factory()->create(['company_id' => $companyTwoBranches->id]);

        $this->actingAs($ownerTwoBranches)
            ->from('/organization')
            ->delete("/organization/branches/{$firstBranch->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasErrors(['organization' => $message]);
        $this->assertDatabaseHas('branches', ['id' => $firstBranch->id]);
    }

    public function test_minimum_two_units_allows_delete_when_two_units_remain_after(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        Branch::factory()->create(['company_id' => $company->id]);
        Branch::factory()->create(['company_id' => $company->id]);

        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'branch.deleted',
            'entity_id' => $branch->id,
            'company_id' => $company->id,
        ]);

        $companyTwoDepartments = $this->makeCompany();
        $ownerTwoDepartments = $this->makeUser($companyTwoDepartments, 'owner');
        Branch::factory()->create(['company_id' => $companyTwoDepartments->id]);
        $department = Department::factory()->create(['company_id' => $companyTwoDepartments->id]);
        Department::factory()->create(['company_id' => $companyTwoDepartments->id]);

        $this->actingAs($ownerTwoDepartments)
            ->from('/organization')
            ->delete("/organization/departments/{$department->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('departments', ['id' => $department->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'department.deleted',
            'entity_id' => $department->id,
            'company_id' => $companyTwoDepartments->id,
        ]);
    }

    public function test_minimum_two_units_counts_branches_and_departments_but_not_positions(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        Department::factory()->create(['company_id' => $company->id]);
        $position = Position::factory()->create(['company_id' => $company->id]);
        $message = 'شرکت باید حداقل دو شعبه یا واحد سازمانی داشته باشد؛ حذف این مورد مجاز نیست.';

        // Two units plus a position: deleting a branch is still blocked.
        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertSessionHasErrors(['organization' => $message]);

        // Positions are not counted and are unaffected by the minimum-two rule.
        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/positions/{$position->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('positions', ['id' => $position->id]);

        Branch::factory()->create(['company_id' => $company->id]);
        $this->actingAs($owner)
            ->from('/organization')
            ->delete("/organization/branches/{$branch->id}")
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);

        // A single branch plus two positions is below the minimum; branch delete is refused.
        $companyOnlyPositions = $this->makeCompany();
        $ownerOnlyPositions = $this->makeUser($companyOnlyPositions, 'owner');
        $onlyBranch = Branch::factory()->create(['company_id' => $companyOnlyPositions->id]);
        Position::factory()->count(2)->create(['company_id' => $companyOnlyPositions->id]);

        $this->actingAs($ownerOnlyPositions)
            ->from('/organization')
            ->delete("/organization/branches/{$onlyBranch->id}")
            ->assertSessionHasErrors(['organization' => $message]);
        $this->assertDatabaseHas('branches', ['id' => $onlyBranch->id]);
    }

    public function test_department_parent_must_belong_to_same_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $foreign = Department::factory()->create(['company_id' => $companyB->id, 'name' => 'واحد شرکت دیگر']);

        $this->actingAs($ownerA)
            ->from('/organization')
            ->post('/organization/departments', [
                'name' => 'واحد با والد بیگانه',
                'parent_id' => $foreign->id,
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasErrors(['parent_id' => 'واحد والد انتخاب‌شده متعلق به این شرکت نیست.']);

        $this->assertDatabaseMissing('departments', [
            'company_id' => $companyA->id,
            'name' => 'واحد با والد بیگانه',
        ]);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'department.created',
            'company_id' => $companyA->id,
        ]);

        $this->actingAs($ownerA)
            ->from('/organization')
            ->post('/organization/departments', [
                'name' => 'واحد والد ناموجود',
                'parent_id' => 999999,
            ])
            ->assertSessionHasErrors(['parent_id' => 'واحد والد انتخاب‌شده متعلق به این شرکت نیست.']);
        $this->assertDatabaseMissing('departments', [
            'company_id' => $companyA->id,
            'name' => 'واحد والد ناموجود',
        ]);
    }

    public function test_department_can_be_created_and_reparented_within_company(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $rootA = Department::factory()->create(['company_id' => $company->id, 'name' => 'مدیریت']);
        $rootB = Department::factory()->create(['company_id' => $company->id, 'name' => 'عملیات']);

        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', [
                'name' => 'مالی',
                'parent_id' => $rootA->id,
                'branch_id' => $branch->id,
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $child = Department::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('name', 'مالی')
            ->firstOrFail();
        $this->assertSame($rootA->id, $child->parent_id);
        $this->assertSame($branch->id, $child->branch_id);

        $createdLog = DB::table('audit_logs')
            ->where('action', 'department.created')
            ->where('entity_id', $child->id)
            ->first();
        $this->assertNotNull($createdLog);
        $createdAfter = json_decode((string) $createdLog->after_json, true);
        $this->assertSame($rootA->id, $createdAfter['parent_id']);
        $this->assertSame($branch->id, $createdAfter['branch_id']);

        $this->actingAs($owner)
            ->from('/organization')
            ->put("/organization/departments/{$child->id}", [
                'name' => 'مالی',
                'parent_id' => $rootB->id,
                'branch_id' => $branch->id,
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $child = Department::withoutGlobalScopes()->findOrFail($child->id);
        $this->assertSame($rootB->id, $child->parent_id);

        $updatedLog = DB::table('audit_logs')
            ->where('action', 'department.updated')
            ->where('entity_id', $child->id)
            ->first();
        $this->assertNotNull($updatedLog);
        $updatedBefore = json_decode((string) $updatedLog->before_json, true);
        $updatedAfter = json_decode((string) $updatedLog->after_json, true);
        $this->assertSame($rootA->id, $updatedBefore['parent_id']);
        $this->assertSame($rootB->id, $updatedAfter['parent_id']);

        // Reparent to root with blank selects.
        $this->actingAs($owner)
            ->from('/organization')
            ->put("/organization/departments/{$child->id}", [
                'name' => 'مالی',
                'parent_id' => '',
                'branch_id' => '',
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $child = Department::withoutGlobalScopes()->findOrFail($child->id);
        $this->assertNull($child->parent_id);
        $this->assertNull($child->branch_id);
    }

    public function test_department_parent_cannot_be_self_or_descendant(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $root = Department::factory()->create(['company_id' => $company->id, 'name' => 'ریشه']);
        $child = Department::factory()->create([
            'company_id' => $company->id,
            'name' => 'فرزند',
            'parent_id' => $root->id,
        ]);
        $grandchild = Department::factory()->create([
            'company_id' => $company->id,
            'name' => 'نوه',
            'parent_id' => $child->id,
        ]);

        $this->actingAs($owner)
            ->from('/organization')
            ->put("/organization/departments/{$root->id}", [
                'name' => 'ریشه',
                'parent_id' => $root->id,
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasErrors(['parent_id' => 'واحد نمی‌تواند والد خودش باشد.']);
        $this->assertNull(DB::table('departments')->where('id', $root->id)->value('parent_id'));

        $this->actingAs($owner)
            ->from('/organization')
            ->put("/organization/departments/{$root->id}", [
                'name' => 'ریشه',
                'parent_id' => $grandchild->id,
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasErrors(['parent_id' => 'واحد والد نمی‌تواند یکی از زیرمجموعه‌های همین واحد باشد.']);
        $this->assertNull(DB::table('departments')->where('id', $root->id)->value('parent_id'));
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'department.updated',
            'entity_id' => $root->id,
        ]);

        try {
            app(OrganizationService::class)->updateDepartment($company->id, $root->fresh(), [
                'name' => 'ریشه',
                'parent_id' => $grandchild->id,
            ]);
            $this->fail('Expected ValidationException for a descendant parent.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'واحد والد نمی‌تواند یکی از زیرمجموعه‌های همین واحد باشد.',
                $exception->errors()['parent_id'][0],
            );
        }
    }

    public function test_department_name_uniqueness_per_parent_including_roots(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        Department::factory()->create(['company_id' => $company->id, 'name' => 'مالی']);

        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'مالی'])
            ->assertSessionHasErrors(['name' => 'واحدی با این نام در همین سطح وجود دارد.']);

        $parent = Department::factory()->create(['company_id' => $company->id, 'name' => 'فنی']);
        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'توسعه', 'parent_id' => $parent->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'توسعه', 'parent_id' => $parent->id])
            ->assertSessionHasErrors(['name' => 'واحدی با این نام در همین سطح وجود دارد.']);

        try {
            app(OrganizationService::class)->createDepartment($company->id, [
                'name' => 'مالی',
                'parent_id' => null,
            ]);
            $this->fail('Expected service duplicate-name ValidationException.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'واحدی با این نام در همین سطح وجود دارد.',
                $exception->errors()['name'][0],
            );
        }

        $now = now();

        try {
            DB::table('departments')->insert([
                'company_id' => $company->id,
                'branch_id' => null,
                'parent_id' => null,
                'name' => 'مالی',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('Expected DB unique violation for a duplicate root department.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }

        try {
            DB::table('departments')->insert([
                'company_id' => $company->id,
                'branch_id' => null,
                'parent_id' => $parent->id,
                'name' => 'توسعه',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $this->fail('Expected DB unique violation for a duplicate sibling department.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
    }

    public function test_same_department_name_allowed_under_different_parents(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $parentA = Department::factory()->create(['company_id' => $company->id, 'name' => 'والد الف']);
        $parentB = Department::factory()->create(['company_id' => $company->id, 'name' => 'والد ب']);

        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'واحد مشترک', 'parent_id' => $parentA->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'واحد مشترک', 'parent_id' => $parentB->id])
            ->assertSessionHasNoErrors();
        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'واحد مشترک'])
            ->assertSessionHasNoErrors();

        $this->assertSame(
            3,
            Department::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('name', 'واحد مشترک')
                ->count(),
        );

        $this->actingAs($owner)
            ->from('/organization')
            ->post('/organization/departments', ['name' => 'واحد مشترک', 'parent_id' => $parentA->id])
            ->assertSessionHasErrors(['name' => 'واحدی با این نام در همین سطح وجود دارد.']);
    }

    public function test_database_restricts_deleting_organization_entity_referenced_by_employee(): void
    {
        $company = $this->makeCompany();
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $department = Department::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branch->id,
        ]);
        $position = Position::factory()->create(['company_id' => $company->id]);
        $this->makeEmployee($company, [
            'branch_id' => $branch->id,
            'department_id' => $department->id,
            'position_id' => $position->id,
        ]);

        foreach ([
            [$branch, 'branches'],
            [$department, 'departments'],
            [$position, 'positions'],
        ] as [$model, $table]) {
            try {
                $model->delete();
                $this->fail("Expected FK restriction deleting {$table}.");
            } catch (QueryException) {
                $this->assertTrue(true);
            }

            $this->assertDatabaseHas($table, ['id' => $model->id]);
        }

        $parent = Department::factory()->create(['company_id' => $company->id]);
        Department::factory()->create(['company_id' => $company->id, 'parent_id' => $parent->id]);

        try {
            $parent->delete();
            $this->fail('Expected FK restriction deleting a parent department.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        $this->assertDatabaseHas('departments', ['id' => $parent->id]);

        $branchWithDepartment = Branch::factory()->create(['company_id' => $company->id]);
        Department::factory()->create([
            'company_id' => $company->id,
            'branch_id' => $branchWithDepartment->id,
        ]);

        try {
            $branchWithDepartment->delete();
            $this->fail('Expected FK restriction deleting a branch referenced by a department.');
        } catch (QueryException) {
            $this->assertTrue(true);
        }
        $this->assertDatabaseHas('branches', ['id' => $branchWithDepartment->id]);
    }

    public function test_company_identity_update_normalizes_digits_and_rejects_invalid_national_id(): void
    {
        $company = $this->makeCompany([
            'name' => 'شرکت قدیمی',
            'national_id' => '1234567890',
            'registration_no' => 'REG-1',
            'insurance_no' => '111',
            'tax_no' => '222',
        ]);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => '  شرکت جدید  ',
                'national_id' => '۱۰۱۰۱۰۱۰۱۰۱',
                'registration_no' => ' ۱۲۳۴۵ ',
                'insurance_no' => '۶۷۸۹',
                'tax_no' => '۹۰۱۲',
            ])
            ->assertRedirect('/settings/company')
            ->assertSessionHasNoErrors();

        $company->refresh();
        $this->assertSame('شرکت جدید', $company->name);
        $this->assertSame('10101010101', $company->national_id);
        $this->assertSame('12345', $company->registration_no);
        $this->assertSame('6789', $company->insurance_no);
        $this->assertSame('9012', $company->tax_no);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'company.updated')->count());

        foreach (['12345', '123456789012', '12345abcde'] as $invalidNationalId) {
            $this->actingAs($owner)
                ->from('/settings/company')
                ->put('/settings/company', [
                    'name' => 'نام نامعتبر',
                    'national_id' => $invalidNationalId,
                ])
                ->assertRedirect('/settings/company')
                ->assertSessionHasErrors(['national_id' => 'شناسهٔ ملی شرکت باید ۱۰ یا ۱۱ رقم باشد.']);
        }

        $fresh = Company::query()->findOrFail($company->id);
        $this->assertSame('شرکت جدید', $fresh->name);
        $this->assertSame('10101010101', $fresh->national_id);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'company.updated')->count());

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => '',
                'national_id' => '10101010101',
            ])
            ->assertSessionHasErrors(['name' => 'نام شرکت را وارد کنید.']);

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => 'شرکت جدید',
                'national_id' => '10101010101',
                'insurance_no' => str_repeat('1', 31),
                'tax_no' => str_repeat('2', 31),
            ])
            ->assertSessionHasErrors([
                'insurance_no' => 'شمارهٔ بیمهٔ شرکت حداکثر ۳۰ نویسه است.',
                'tax_no' => 'شمارهٔ مالیاتی حداکثر ۳۰ نویسه است.',
            ]);
    }

    public function test_company_identity_update_rejects_duplicate_identifiers_with_persian_messages(): void
    {
        $company = $this->makeCompany([
            'name' => 'شرکت الف',
            'national_id' => '1111111111',
            'registration_no' => 'REG-A',
        ]);
        $other = $this->makeCompany([
            'name' => 'شرکت ب',
            'national_id' => '2222222222',
            'registration_no' => 'REG-B',
        ]);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => 'شرکت الف',
                'national_id' => $other->national_id,
            ])
            ->assertRedirect('/settings/company')
            ->assertSessionHasErrors(['national_id' => 'این شناسهٔ ملی قبلاً برای شرکت دیگری ثبت شده است.']);

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => 'شرکت الف',
                'national_id' => $company->national_id,
                'registration_no' => $other->registration_no,
            ])
            ->assertRedirect('/settings/company')
            ->assertSessionHasErrors(['registration_no' => 'این شمارهٔ ثبت قبلاً برای شرکت دیگری ثبت شده است.']);

        $this->assertSame('1111111111', $company->fresh()->national_id);
        $this->assertSame('REG-A', $company->fresh()->registration_no);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'company.updated']);

        // Keeping its own identifiers is allowed.
        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => 'شرکت الف',
                'national_id' => $company->national_id,
                'registration_no' => $company->registration_no,
            ])
            ->assertRedirect('/settings/company')
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'company.updated',
            'company_id' => $company->id,
        ]);
    }

    public function test_company_identity_update_is_audited_with_allowlisted_before_after(): void
    {
        $company = $this->makeCompany([
            'name' => 'نام قبل',
            'national_id' => '1111111111',
            'registration_no' => 'REG-OLD',
            'insurance_no' => '111',
            'tax_no' => '222',
        ]);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => 'نام بعد',
                'national_id' => '۹۹۹۹۹۹۹۹۹۹',
                'registration_no' => 'REG-NEW',
                'insurance_no' => '333',
                'tax_no' => '444',
                'timezone' => 'UTC',
                'status' => 'suspended',
            ])
            ->assertRedirect('/settings/company')
            ->assertSessionHasNoErrors();

        $fresh = $company->fresh();
        $this->assertSame('Asia/Tehran', $fresh->timezone);
        $this->assertSame('active', $fresh->status);
        $this->assertSame('9999999999', $fresh->national_id);

        $log = DB::table('audit_logs')
            ->where('action', 'company.updated')
            ->where('company_id', $company->id)
            ->sole();
        $before = json_decode((string) $log->before_json, true);
        $after = json_decode((string) $log->after_json, true);

        $expectedKeys = ['insurance_no', 'name', 'national_id', 'registration_no', 'tax_no'];
        $beforeKeys = array_keys($before);
        $afterKeys = array_keys($after);
        sort($beforeKeys);
        sort($afterKeys);
        $this->assertSame($expectedKeys, $beforeKeys);
        $this->assertSame($expectedKeys, $afterKeys);

        $this->assertSame('نام قبل', $before['name']);
        $this->assertSame('REG-OLD', $before['registration_no']);
        $this->assertSame('111', $before['insurance_no']);
        $this->assertSame('222', $before['tax_no']);
        $this->assertSame('***', $before['national_id']);

        $this->assertSame('نام بعد', $after['name']);
        $this->assertSame('REG-NEW', $after['registration_no']);
        $this->assertSame('333', $after['insurance_no']);
        $this->assertSame('444', $after['tax_no']);
        $this->assertSame('***', $after['national_id']);
    }

    public function test_company_identity_update_rolls_back_when_audit_write_fails(): void
    {
        $company = $this->makeCompany([
            'name' => 'نام پایدار',
            'national_id' => '1111111111',
            'registration_no' => 'REG-KEEP',
        ]);
        $owner = $this->makeUser($company, 'owner');

        AuditLog::creating(function (): void {
            throw new RuntimeException('audit write failed');
        });

        $this->actingAs($owner)
            ->from('/settings/company')
            ->put('/settings/company', [
                'name' => 'نام تغییرنکرده',
                'national_id' => '2222222222',
                'registration_no' => 'REG-NEW',
            ])
            ->assertStatus(500);

        $fresh = Company::query()->findOrFail($company->id);
        $this->assertSame('نام پایدار', $fresh->name);
        $this->assertSame('1111111111', $fresh->national_id);
        $this->assertSame('REG-KEEP', $fresh->registration_no);
        $this->assertSame(0, DB::table('audit_logs')->count());
    }

    public function test_non_owner_roles_cannot_update_company_identity(): void
    {
        $company = $this->makeCompany(['name' => 'شرکت ثابت', 'national_id' => '1111111111']);
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');

        foreach ([$hr, $accountant] as $user) {
            $this->actingAs($user)->get('/settings/company')->assertForbidden();
            $this->actingAs($user)
                ->put('/settings/company', [
                    'name' => 'نام نفوذ',
                    'national_id' => '2222222222',
                ])
                ->assertForbidden();
        }

        $this->assertSame('شرکت ثابت', $company->fresh()->name);
        $this->assertSame('1111111111', $company->fresh()->national_id);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'company.updated']);
    }

    public function test_other_company_department_and_position_updates_return_not_found(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $departmentB = Department::factory()->create(['company_id' => $companyB->id, 'name' => 'واحد ب']);
        $positionB = Position::factory()->create([
            'company_id' => $companyB->id,
            'title' => 'عنوان ب',
            'code' => 'POS-B',
        ]);

        $this->actingAs($ownerA)
            ->put("/organization/departments/{$departmentB->id}", [
                'name' => 'نفوذ',
                'parent_id' => null,
            ])
            ->assertNotFound();
        $this->actingAs($ownerA)
            ->put("/organization/positions/{$positionB->id}", [
                'title' => 'نفوذ',
                'code' => 'POS-B',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('departments', ['id' => $departmentB->id, 'name' => 'واحد ب']);
        $this->assertDatabaseHas('positions', ['id' => $positionB->id, 'title' => 'عنوان ب']);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'department.updated']);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'position.updated']);
    }

    public function test_hr_and_accountant_cannot_manage_or_delete_organization_entities(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');
        $branch = Branch::factory()->create(['company_id' => $company->id]);
        $department = Department::factory()->create(['company_id' => $company->id]);
        $position = Position::factory()->create(['company_id' => $company->id]);

        foreach ([$hr, $accountant] as $user) {
            $this->actingAs($user)
                ->post('/organization/branches', ['name' => 'شعبهٔ جدید', 'code' => 'NEW-1'])
                ->assertForbidden();
            $this->actingAs($user)
                ->put("/organization/branches/{$branch->id}", ['name' => 'تغییر', 'code' => $branch->code])
                ->assertForbidden();
            $this->actingAs($user)->delete("/organization/branches/{$branch->id}")->assertForbidden();

            $this->actingAs($user)
                ->post('/organization/departments', ['name' => 'واحد جدید'])
                ->assertForbidden();
            $this->actingAs($user)
                ->put("/organization/departments/{$department->id}", ['name' => 'تغییر'])
                ->assertForbidden();
            $this->actingAs($user)->delete("/organization/departments/{$department->id}")->assertForbidden();

            $this->actingAs($user)
                ->post('/organization/positions', ['title' => 'عنوان جدید', 'code' => 'POS-NEW'])
                ->assertForbidden();
            $this->actingAs($user)
                ->put("/organization/positions/{$position->id}", ['title' => 'تغییر', 'code' => $position->code])
                ->assertForbidden();
            $this->actingAs($user)->delete("/organization/positions/{$position->id}")->assertForbidden();
        }

        $this->assertDatabaseHas('branches', ['id' => $branch->id, 'name' => $branch->name]);
        $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => $department->name]);
        $this->assertDatabaseHas('positions', ['id' => $position->id, 'title' => $position->title]);

        foreach ([
            'branch.created', 'branch.updated', 'branch.deleted',
            'department.created', 'department.updated', 'department.deleted',
            'position.created', 'position.updated', 'position.deleted',
        ] as $action) {
            $this->assertDatabaseMissing('audit_logs', [
                'action' => $action,
                'company_id' => $company->id,
            ]);
        }
    }

    public function test_organization_index_exposes_department_parent_selector_and_column(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $root = Department::factory()->create(['company_id' => $company->id, 'name' => 'واحد ریشه']);
        $child = Department::factory()->create([
            'company_id' => $company->id,
            'name' => 'واحد فرزند',
            'parent_id' => $root->id,
        ]);

        $response = $this->actingAs($owner)->get('/organization');
        $response->assertOk()
            ->assertSee('واحد والد')
            ->assertSee('بدون واحد والد')
            ->assertSee('name="parent_id"', false)
            ->assertSee('new-dept-parent', false)
            ->assertSee('dept-parent-'.$root->id, false)
            ->assertSee('dept-parent-'.$child->id, false);

        $html = (string) $response->getContent();
        $this->assertSame(3, substr_count($html, 'name="parent_id"'));
        $this->assertStringContainsString('<th scope="col" role="columnheader">واحد والد</th>', $html);
        $this->assertStringContainsString('<span class="cell-label">واحد والد</span><span>واحد ریشه</span>', $html);
        $this->assertStringContainsString('<span class="cell-label">واحد والد</span><span>—</span>', $html);

        $start = strpos($html, 'id="dept-parent-'.$child->id.'"');
        $this->assertNotFalse($start);
        $end = strpos($html, '</select>', $start);
        $this->assertNotFalse($end);
        $childSelect = substr($html, $start, $end - $start);
        $this->assertStringNotContainsString('value="'.$child->id.'"', $childSelect);
        $this->assertStringContainsString('value="'.$root->id.'"', $childSelect);
        $this->assertMatchesRegularExpression('/value="'.preg_quote((string) $root->id, '/').'"[^>]*selected/', $childSelect);
    }

    public function test_hr_role_guide_and_home_status_copy_are_consistent(): void
    {
        $home = $this->get('/');
        $home->assertOk()
            ->assertSee('تنها پایهٔ سازمان، پروندهٔ کارمند، قرارداد و مزایا، حضور و مرخصی، نقش‌ها و گزارش رویدادها به‌صورت نمونه آماده است. محاسبهٔ حقوق تا تأیید بستهٔ قواعد و دروازه‌های اعتبارسنجی پیاده‌سازی نمی‌شود.')
            ->assertSee('این نسخه غیرتولیدی است.')
            ->assertSee('F03')
            ->assertSee('F04–F05');

        $html = (string) $home->getContent();
        $readyStart = strpos($html, 'status-column--ready');
        $missingStart = strpos($html, 'status-column--missing');
        $this->assertNotFalse($readyStart);
        $this->assertNotFalse($missingStart);
        $readySection = substr($html, $readyStart, $missingStart - $readyStart);
        $missingSection = substr($html, $missingStart);

        $this->assertStringContainsString('قرارداد و مزایای تاریخ‌دار', $readySection);
        $this->assertStringContainsString('حضور و مرخصی', $readySection);
        $this->assertStringContainsString('F03', $readySection);
        $this->assertStringContainsString('F04–F05', $readySection);
        $this->assertStringNotContainsString('قرارداد و مزایای تاریخ‌دار', $missingSection);
        $this->assertStringNotContainsString('حضور و مرخصی', $missingSection);
        $this->assertStringContainsString('این موارد با داده و قاعدهٔ ساختگی نمایش داده نمی‌شوند.', $missingSection);

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $guide = $this->actingAs($owner)->get('/settings/users/create');
        $guide->assertOk()
            ->assertSee('<p><strong>منابع انسانی:</strong> مشاهدهٔ سازمان و مدیریت کارمندان، قراردادها و مزایا؛ بدون تنظیمات شرکت، کاربران یا گزارش رویدادها.</p>', false)
            ->assertDontSee('مدیریت سازمان، کارمندان، قراردادها و مزایا؛ بدون تنظیمات شرکت');

        $this->assertSame(2, substr_count((string) $guide->getContent(), 'مشاهدهٔ سازمان'));
    }

    public function test_dashboard_contracts_step_copy_marks_shipped_prototype(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->get('/dashboard');
        $response->assertOk()
            ->assertSee('قرارداد و مزایای تاریخ‌دار در نسخهٔ نمونه پیاده‌سازی شده است')
            ->assertDontSee('گام بعدی — هنوز پیاده نشده است');

        $html = (string) $response->getContent();
        $this->assertStringNotContainsString('گام بعدی — هنوز پیاده نشده است', $html);

        preg_match_all('/<li\b[^>]*class="[^"]*stepper__item[^"]*"[^>]*>.*?<\/li>/su', $html, $matches);
        $contractStep = null;
        foreach ($matches[0] as $match) {
            if (str_contains($match, 'قرارداد و مزایای تاریخ‌دار در نسخهٔ نمونه پیاده‌سازی شده است')) {
                $contractStep = $match;
                break;
            }
        }

        $this->assertNotNull($contractStep);
        $this->assertStringContainsString('is-done', $contractStep);
    }
}
