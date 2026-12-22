<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['owner', 'accountant', 'hr'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $files = glob(database_path('seeders/Permissions/*PermissionsSeeder.php')) ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            require_once $file;
            $class = 'Database\\Seeders\\Permissions\\'.(string) preg_replace('/^[0-9_]+/', '', basename($file, '.php'));
            $this->call($class);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
