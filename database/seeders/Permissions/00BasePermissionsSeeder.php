<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BasePermissionsSeeder extends Seeder
{
    /**
     * Least-privilege roles for the prototype.
     *
     * @var array<string, list<string>>
     */
    private array $roles = [
        'owner' => [
            'organization.view', 'organization.manage',
            'employees.view', 'employees.manage',
            'contracts.view', 'contracts.manage', 'contracts.approve',
            'allowances.view', 'allowances.manage',
            'attendance.view', 'attendance.manage',
            'time.view', 'time.manage',
            'leave.view', 'leave.manage', 'leave.approve',
            'company.manage', 'audit.view',
            'users.view', 'users.manage',
        ],
        'accountant' => [
            'organization.view', 'employees.view',
            'contracts.view', 'allowances.view',
            'attendance.view',
            'time.view',
            'leave.view',
            'audit.view',
        ],
        'hr' => [
            'organization.view', 'employees.view', 'employees.manage',
            'contracts.view', 'contracts.manage',
            'allowances.view', 'allowances.manage',
            'attendance.view', 'attendance.manage',
            'time.view', 'time.manage',
            'leave.view', 'leave.manage',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'organization.view', 'organization.manage',
            'employees.view', 'employees.manage',
            'contracts.view', 'contracts.manage', 'contracts.approve',
            'allowances.view', 'allowances.manage',
            'attendance.view', 'attendance.manage',
            'time.view', 'time.manage',
            'leave.view', 'leave.manage', 'leave.approve',
            'company.manage', 'audit.view',
            'users.view', 'users.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->roles as $role => $granted) {
            $model = Role::findByName($role, 'web');
            $model->syncPermissions($granted);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
