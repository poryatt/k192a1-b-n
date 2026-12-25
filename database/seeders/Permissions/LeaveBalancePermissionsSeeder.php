<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class LeaveBalancePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('leave.balances.manage', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['owner', 'hr'] as $role) {
            Role::findByName($role, 'web')->givePermissionTo('leave.balances.manage');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
