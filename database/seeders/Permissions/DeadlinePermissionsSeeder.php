<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DeadlinePermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('deadlines.view', 'web');
        Permission::findOrCreate('deadlines.manage', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findByName('owner', 'web')->givePermissionTo(['deadlines.view', 'deadlines.manage']);
        Role::findByName('accountant', 'web')->givePermissionTo('deadlines.view');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
