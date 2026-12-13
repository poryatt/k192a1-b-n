<?php

namespace Tests\Concerns;

use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;

trait InteractsWithTenancy
{
    protected function seedRoles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    protected function makeCompany(array $attributes = []): Company
    {
        return Company::factory()->create($attributes);
    }

    protected function makeUser(Company $company, string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'company_id' => $company->id,
            'status' => 'active',
        ], $attributes));

        $user->assignRole($role);

        return $user;
    }

    protected function makeEmployee(Company $company, array $attributes = []): Employee
    {
        return Employee::factory()->create(array_merge([
            'company_id' => $company->id,
        ], $attributes));
    }
}
