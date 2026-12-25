<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ExportPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('exports.run', 'web');

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Role::findByName('owner', 'web')->givePermissionTo('exports.run');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
