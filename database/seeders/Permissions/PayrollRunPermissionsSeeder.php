<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PayrollRunPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('payroll.approve', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findByName('owner', 'web')->givePermissionTo('payroll.approve');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
