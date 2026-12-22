<?php

namespace Database\Seeders;

use Database\Seeders\Demo\ContractDemoSeeder;
use Database\Seeders\Demo\EmployeeDemoSeeder;
use Database\Seeders\Demo\OrganizationDemoSeeder;
use Database\Seeders\Demo\TimeDemoSeeder;
use Illuminate\Database\Seeder;

/**
 * Synthetic demonstration data. Never use in a real payroll environment.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $ordered = [
            OrganizationDemoSeeder::class,
            EmployeeDemoSeeder::class,
            ContractDemoSeeder::class,
            TimeDemoSeeder::class,
        ];

        foreach ($ordered as $class) {
            $this->call($class);
        }

        $orderedPaths = array_map(
            static fn (string $class): string => database_path('seeders/Demo/'.basename(str_replace('\\', '/', $class)).'.php'),
            $ordered,
        );
        $orderedNames = array_map('basename', $orderedPaths);
        $orderedReal = array_map(static fn (string $path): string => realpath($path) ?: $path, $orderedPaths);

        $files = glob(database_path('seeders/Demo/*DemoSeeder.php')) ?: [];
        sort($files, SORT_STRING);

        foreach ($files as $file) {
            $real = realpath($file) ?: $file;

            if (in_array(basename($file), $orderedNames, true) || in_array($real, $orderedReal, true)) {
                continue;
            }

            require_once $file;
            $class = 'Database\\Seeders\\Demo\\'.(string) preg_replace('/^[0-9_]+/', '', basename($file, '.php'));
            $this->call($class);
        }
    }
}
