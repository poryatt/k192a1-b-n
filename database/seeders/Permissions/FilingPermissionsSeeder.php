<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class FilingPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['filings.view', 'filings.export'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['owner', 'accountant'] as $role) {
            Role::findByName($role, 'web')->givePermissionTo(['filings.view', 'filings.export']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
