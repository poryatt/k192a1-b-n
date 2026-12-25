<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PayslipPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('payslips.view', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['owner', 'accountant'] as $role) {
            Role::findByName($role, 'web')->givePermissionTo('payslips.view');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
