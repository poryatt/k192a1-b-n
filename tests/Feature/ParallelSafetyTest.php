<?php

namespace Tests\Feature;

use App\Models\AllowanceType;
use App\Models\AttendanceImportBatch;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\Position;
use App\Models\SalaryChange;
use App\Models\User;
use App\Support\NationalId;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class ParallelSafetyTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    /**
     * @return list<string>
     */
    private function ownerBasePermissions(): array
    {
        return [
            'organization.view', 'organization.manage',
            'employees.view', 'employees.manage',
            'contracts.view', 'contracts.manage', 'contracts.approve',
            'allowances.view', 'allowances.manage',
            'attendance.view', 'attendance.manage',
            'time.view', 'time.manage',
            'leave.view', 'leave.manage', 'leave.approve',
            'company.manage', 'audit.view',
            'users.view', 'users.manage',
            'rules.view', 'rules.manage', 'rules.approve',
            'payroll.view', 'payroll.manage', 'payroll.approve',
            'payslips.view',
            'filings.view', 'filings.export',
            'deadlines.view', 'deadlines.manage',
            'leave.balances.manage',
        ];
    }

    /**
     * @return list<string>
     */
    private function roleBasePermissions(string $role): array
    {
        if ($role === 'owner') {
            return $this->ownerBasePermissions();
        }

        if ($role === 'accountant') {
            return [
                'organization.view', 'employees.view',
                'contracts.view', 'allowances.view',
                'attendance.view',
                'time.view',
                'leave.view',
                'audit.view',
                'rules.view', 'rules.manage',
                'payroll.view', 'payroll.manage',
                'payslips.view',
                'filings.view', 'filings.export',
                'deadlines.view',
            ];
        }

        return [
            'organization.view', 'employees.view', 'employees.manage',
            'contracts.view', 'contracts.manage',
            'allowances.view', 'allowances.manage',
            'attendance.view', 'attendance.manage',
            'time.view', 'time.manage',
            'leave.view', 'leave.manage',
            'leave.balances.manage',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    private function sortedRolePermissions(): array
    {
        $actual = [];

        foreach (['owner', 'accountant', 'hr'] as $role) {
            $names = Role::findByName($role, 'web')
                ->permissions()
                ->pluck('name')
                ->all();
            sort($names, SORT_STRING);
            $actual[$role] = $names;
        }

        return $actual;
    }

    /**
     * @return array<string, int>
     */
    private function demoRowCounts(): array
    {
        return [
            'companies' => Company::query()->count(),
            'branches' => Branch::query()->count(),
            'departments' => Department::query()->count(),
            'positions' => Position::query()->count(),
            'employees' => Employee::query()->count(),
            'users' => User::query()->count(),
            'allowance_types' => AllowanceType::query()->count(),
            'contracts' => Contract::query()->count(),
            'contract_allowances' => ContractAllowance::query()->count(),
            'salary_changes' => SalaryChange::query()->count(),
            'pay_periods' => PayPeriod::query()->count(),
            'import_batches' => AttendanceImportBatch::query()->count(),
            'system_seeded_audits' => AuditLog::query()->where('action', 'system.seeded')->count(),
        ];
    }

    private function routeSnapshot(): string
    {
        $lines = [];

        foreach (app('router')->getRoutes() as $route) {
            $middleware = array_map(
                static fn ($middleware) => is_string($middleware) ? $middleware : 'closure',
                $route->middleware(),
            );

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $lines[] = $method.' '.$route->uri().' | '.($route->getName() ?? '-').' | '.implode(',', $middleware);
            }
        }

        sort($lines, SORT_STRING);

        return implode("\n", $lines)."\n";
    }

    /**
     * @param  list<string>  $files
     * @param  list<string>  $directories
     */
    private function cleanupTempPaths(array $files, array $directories): void
    {
        foreach ($files as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        foreach (array_reverse($directories) as $directory) {
            if (is_dir($directory)) {
                @rmdir($directory);
            }
        }
    }

    public function test_base_roles_keep_exact_permission_grants_and_roles_seeder_is_idempotent(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(
            ['accountant', 'hr', 'owner'],
            Role::query()->orderBy('name')->pluck('name')->all(),
        );
        $this->assertSame(3, Role::query()->count());

        $expectedPermissionNames = $this->ownerBasePermissions();
        sort($expectedPermissionNames, SORT_STRING);

        $actualPermissionNames = Permission::query()->pluck('name')->all();
        sort($actualPermissionNames, SORT_STRING);

        $this->assertSame($expectedPermissionNames, $actualPermissionNames);
        $this->assertSame(32, Permission::query()->count());

        $actualGrants = $this->sortedRolePermissions();

        foreach (['owner', 'accountant', 'hr'] as $role) {
            $expected = $this->roleBasePermissions($role);
            sort($expected, SORT_STRING);

            $this->assertSame($expected, $actualGrants[$role], "Base permission grants changed for [{$role}].");
            $this->assertCount(count($expected), $actualGrants[$role]);
        }

        $this->assertCount(32, $actualGrants['owner']);
        $this->assertCount(16, $actualGrants['accountant']);
        // hr holds its 13 base permissions plus the additive leave.balances.manage.
        $this->assertCount(14, $actualGrants['hr']);
    }

    public function test_permission_seeders_load_sorted_and_grant_additively_without_sync_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $permissionDir = database_path('seeders/Permissions');
        $tempFile = $permissionDir.'/990TempPermissionsSeeder.php';
        $createdDirectories = [];

        if (! is_dir($permissionDir)) {
            mkdir($permissionDir, 0777, true);
            $createdDirectories[] = $permissionDir;
        }

        $code = <<<'PHP'
<?php

namespace Database\Seeders\Permissions;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class TempPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::findOrCreate('s00.temp.probe', 'web');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Role::findByName('accountant', 'web')->givePermissionTo('s00.temp.probe');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
PHP;

        file_put_contents($tempFile, $code);

        try {
            $this->seed(RolesAndPermissionsSeeder::class);
            $this->seed(RolesAndPermissionsSeeder::class);

            $grants = $this->sortedRolePermissions();

            $accountantExpected = $this->roleBasePermissions('accountant');
            $accountantExpected[] = 's00.temp.probe';
            sort($accountantExpected, SORT_STRING);

            $hrExpected = $this->roleBasePermissions('hr');
            sort($hrExpected, SORT_STRING);

            $ownerExpected = $this->roleBasePermissions('owner');
            sort($ownerExpected, SORT_STRING);

            $this->assertSame($accountantExpected, $grants['accountant']);
            $this->assertSame($hrExpected, $grants['hr']);
            $this->assertSame($ownerExpected, $grants['owner']);
            $this->assertTrue(Permission::query()->where('name', 's00.temp.probe')->exists());
            $this->assertCount(16 + 1, $grants['accountant']);

            $offenders = [];
            $iterator = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(database_path('seeders'), \FilesystemIterator::SKIP_DOTS),
            );

            foreach ($iterator as $file) {
                if (! $file->isFile() || $file->getExtension() !== 'php') {
                    continue;
                }

                $path = str_replace('\\', '/', $file->getPathname());
                $relative = ltrim(str_replace(str_replace('\\', '/', base_path()), '', $path), '/');

                if (str_contains((string) file_get_contents($file->getPathname()), 'syncPermissions')) {
                    $offenders[] = $relative;
                }
            }

            sort($offenders, SORT_STRING);

            $this->assertSame(
                ['database/seeders/Permissions/00BasePermissionsSeeder.php'],
                $offenders,
            );
        } finally {
            $this->cleanupTempPaths([$tempFile], $createdDirectories);
        }
    }

    public function test_demo_data_seeder_runs_ordered_domain_seeders_then_remaining_sorted_files(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $demoDir = database_path('seeders/Demo');
        $createdDirectories = [];

        if (! is_dir($demoDir)) {
            mkdir($demoDir, 0777, true);
            $createdDirectories[] = $demoDir;
        }

        $markerPath = storage_path('framework/990-s00-order-marker.log');
        $files = [
            $demoDir.'/990OrderDemoSeeder.php' => <<<'PHP'
<?php

namespace Database\Seeders\Demo;

use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use Illuminate\Database\Seeder;

class OrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('national_id', '10101010101')->first();

        if ($company === null) {
            throw new \RuntimeException('Demo company is missing before the remaining demo seeder ran.');
        }

        $checks = [
            Employee::query()->where('company_id', $company->id)->count() === 6,
            Contract::query()->where('company_id', $company->id)->count() === 6,
            PayPeriod::query()
                ->where('company_id', $company->id)
                ->where('year_jalali', 1405)
                ->where('month_jalali', 8)
                ->exists(),
        ];

        if (in_array(false, $checks, true)) {
            throw new \RuntimeException('Ordered domain demo seeders did not complete before remaining files.');
        }

        file_put_contents(storage_path('framework/990-s00-order-marker.log'), "990\n", FILE_APPEND);
    }
}
PHP,
            $demoDir.'/991SecondOrderDemoSeeder.php' => <<<'PHP'
<?php

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;

class SecondOrderDemoSeeder extends Seeder
{
    public function run(): void
    {
        file_put_contents(storage_path('framework/990-s00-order-marker.log'), "991\n", FILE_APPEND);
    }
}
PHP,
        ];

        if (is_file($markerPath)) {
            unlink($markerPath);
        }

        foreach ($files as $path => $contents) {
            file_put_contents($path, $contents);
        }

        try {
            $this->seed(DemoDataSeeder::class);

            $this->assertFileExists($markerPath);
            $this->assertSame("990\n991\n", file_get_contents($markerPath));

            $seederSource = file_get_contents(database_path('seeders/DemoDataSeeder.php'));
            $this->assertStringNotContainsString('App\\Models', $seederSource);
        } finally {
            $this->cleanupTempPaths(array_merge([$markerPath], array_keys($files)), $createdDirectories);
        }
    }

    public function test_demo_seeders_are_idempotent_and_employees_use_set_national_id_without_pii_mass_assignment(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $firstCounts = $this->demoRowCounts();
        $this->assertSame([
            'companies' => 1,
            'branches' => 2,
            'departments' => 2,
            'positions' => 3,
            'employees' => 6,
            'users' => 3,
            'allowance_types' => 2,
            'contracts' => 6,
            'contract_allowances' => 2,
            'salary_changes' => 1,
            'pay_periods' => 1,
            'import_batches' => 1,
            'system_seeded_audits' => 1,
        ], $firstCounts);

        $company = Company::query()->where('national_id', '10101010101')->firstOrFail();
        $this->assertSame('شرکت نمونهٔ آفتاب', $company->name);

        $audit = AuditLog::query()->where('action', 'system.seeded')->firstOrFail();
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame(Company::class, $audit->entity_type);
        $this->assertSame($company->id, $audit->entity_id);
        $this->assertSame('دادهٔ ساختگی نمونه', $audit->reason);

        $employeeSeeds = [
            'EMP-1001' => '001234567',
            'EMP-1002' => '001234568',
            'EMP-1003' => '001234569',
            'EMP-1004' => '001234570',
            'EMP-1005' => '001234571',
            'EMP-1006' => '001234572',
        ];

        $ciphertexts = [];

        foreach ($employeeSeeds as $employeeNo => $seed) {
            $employee = Employee::query()
                ->where('company_id', $company->id)
                ->where('employee_no', $employeeNo)
                ->firstOrFail();

            $expectedNationalId = NationalId::withCheckDigit($seed);

            $this->assertSame($expectedNationalId, Crypt::decryptString($employee->national_id_encrypted));
            $this->assertSame(Employee::hashNationalId($expectedNationalId), $employee->national_id_hash);
            $this->assertSame(substr($expectedNationalId, -4), $employee->national_id_last4);
            $this->assertSame('20'.substr($expectedNationalId, -6), $employee->insurance_number);

            $ciphertexts[$employeeNo] = $employee->national_id_encrypted;
        }

        foreach (AllowanceType::query()->get() as $allowanceType) {
            $this->assertStringContainsString('ساختگی', (string) $allowanceType->source_note);
            $this->assertStringNotContainsString('نرخ قانونی', (string) $allowanceType->source_note);
        }

        foreach (ContractAllowance::query()->get() as $allowance) {
            $this->assertStringContainsString('ساختگی', (string) $allowance->source);
        }

        $demoSources = [];
        foreach (glob(database_path('seeders/Demo/*.php')) ?: [] as $demoFile) {
            $demoSources[$demoFile] = (string) file_get_contents($demoFile);
        }

        $this->assertNotEmpty($demoSources);

        foreach ($demoSources as $demoFile => $source) {
            foreach (['national_id_encrypted', 'national_id_hash', 'national_id_last4'] as $forbidden) {
                $this->assertStringNotContainsString($forbidden, $source, basename($demoFile).' must not touch PII columns directly.');
            }
        }

        $employeeSeederSource = (string) file_get_contents(database_path('seeders/Demo/EmployeeDemoSeeder.php'));
        $this->assertStringContainsString('$employee->setNationalId($nationalId);', $employeeSeederSource);

        $this->seed(DemoDataSeeder::class);

        $this->assertSame($firstCounts, $this->demoRowCounts());

        foreach ($employeeSeeds as $employeeNo => $seed) {
            $employee = Employee::query()
                ->where('company_id', $company->id)
                ->where('employee_no', $employeeNo)
                ->firstOrFail();

            $expectedNationalId = NationalId::withCheckDigit($seed);

            $this->assertSame($ciphertexts[$employeeNo], $employee->national_id_encrypted);
            $this->assertSame($expectedNationalId, Crypt::decryptString($employee->national_id_encrypted));
            $this->assertSame(Employee::hashNationalId($expectedNationalId), $employee->national_id_hash);
            $this->assertSame(substr($expectedNationalId, -4), $employee->national_id_last4);
        }

        $salaryChange = SalaryChange::query()->firstOrFail();
        $this->assertSame(150_000_000, $salaryChange->old_base_rial);
        $this->assertSame(180_000_000, $salaryChange->new_base_rial);
        $this->assertSame('افزایش دوره‌ای نمونه (ساختگی)', $salaryChange->reason);
    }

    public function test_public_route_loader_runs_sorted_outside_auth_while_module_routes_stay_inside(): void
    {
        $publicDir = base_path('routes/public');
        $tempFile = $publicDir.'/990PublicProbe.php';
        $createdDirectories = [];

        if (! is_dir($publicDir)) {
            mkdir($publicDir, 0777, true);
            $createdDirectories[] = $publicDir;
        }

        $code = <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::get('/_s00/public-probe', fn () => 'S00-PUBLIC-PROBE');
PHP;

        file_put_contents($tempFile, $code);

        try {
            $this->refreshApplication();

            $this->get('/_s00/public-probe')
                ->assertOk()
                ->assertSee('S00-PUBLIC-PROBE');

            $probe = collect(Route::getRoutes())->first(
                static fn ($route): bool => $route->uri() === '_s00/public-probe',
            );

            $this->assertNotNull($probe, 'The public route probe was not registered.');
            $probeMiddleware = $probe->gatherMiddleware();
            $this->assertNotContains('auth', $probeMiddleware);
            $this->assertNotContains('active', $probeMiddleware);

            $dashboard = collect(Route::getRoutes())->first(
                static fn ($route): bool => $route->getName() === 'dashboard',
            );

            $this->assertNotNull($dashboard, 'The dashboard route is missing.');
            $dashboardMiddleware = $dashboard->gatherMiddleware();
            $this->assertContains('auth', $dashboardMiddleware);
            $this->assertContains('active', $dashboardMiddleware);
        } finally {
            if (is_file($tempFile)) {
                unlink($tempFile);
            }

            foreach (array_reverse($createdDirectories) as $directory) {
                if (is_dir($directory)) {
                    @rmdir($directory);
                }
            }

            $this->refreshApplication();
        }
    }

    public function test_layout_includes_sorted_nav_partials_guarded_by_shell_user(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $hr = $this->makeUser($company, 'hr');

        $navDir = resource_path('views/partials/nav');
        $partialsDir = dirname($navDir);
        $createdDirectories = [];
        $createdPartialsDir = false;

        if (! is_dir($partialsDir)) {
            mkdir($partialsDir, 0777, true);
            $createdDirectories[] = $partialsDir;
        }

        if (! is_dir($navDir)) {
            mkdir($navDir, 0777, true);
            $createdDirectories[] = $navDir;
            $createdPartialsDir = true;
        }

        $fileA = $navDir.'/990NavA.blade.php';
        $fileB = $navDir.'/991NavB.blade.php';
        $markerA = 'S00-NAV-A-990';
        $markerB = 'S00-NAV-B-991';

        file_put_contents($fileA, "@if (\$shellUser?->can('users.manage'))\n{$markerA}\n@endif\n");
        file_put_contents($fileB, "@if (\$shellUser?->can('users.manage'))\n{$markerB}\n@endif\n");

        try {
            $response = $this->actingAs($owner)->get('/dashboard');
            $response->assertOk();

            $html = (string) $response->getContent();
            $navStart = strpos($html, '<nav class="sidebar__nav"');
            $navEnd = $navStart === false ? false : strpos($html, '</nav>', $navStart);

            $this->assertNotFalse($navStart, 'Sidebar navigation was not rendered.');
            $this->assertNotFalse($navEnd, 'Sidebar navigation closing tag was not rendered.');

            $navHtml = substr($html, $navStart, $navEnd - $navStart);
            $posA = strpos($navHtml, $markerA);
            $posB = strpos($navHtml, $markerB);

            $this->assertNotFalse($posA, 'First nav partial marker missing inside sidebar navigation.');
            $this->assertNotFalse($posB, 'Second nav partial marker missing inside sidebar navigation.');
            $this->assertLessThan($posB, $posA, 'Nav partials were not included in sorted filename order.');

            $hrResponse = $this->actingAs($hr)->get('/dashboard');
            $hrResponse->assertOk();
            $hrResponse->assertDontSee($markerA);
            $hrResponse->assertDontSee($markerB);
        } finally {
            $this->cleanupTempPaths([$fileA, $fileB], $createdPartialsDir ? $createdDirectories : []);
        }
    }

    public function test_audit_bell_partial_is_extracted_and_renders_unchanged_for_authenticated_shell(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $bellPartialPath = resource_path('views/partials/shell/audit-bell.blade.php');
        $this->assertFileExists($bellPartialPath);

        $layoutSource = (string) file_get_contents(resource_path('views/layouts/app.blade.php'));
        $partialSource = (string) file_get_contents($bellPartialPath);

        $this->assertSame(1, substr_count($layoutSource, "@include('partials.shell.audit-bell')"));
        $this->assertStringNotContainsString('notif__panel', $layoutSource);
        $this->assertStringContainsString('notif__panel', $partialSource);
        $this->assertStringContainsString('class="notif"', $partialSource);
        $this->assertStringContainsString('اعلان‌ها', $partialSource);
        $this->assertStringContainsString('آخرین رویدادها', $partialSource);
        $this->assertStringContainsString('اعلان تازه‌ای نیست.', $partialSource);
        $this->assertStringContainsString("route('audit.index')", $partialSource);

        $includePosition = strpos($layoutSource, "@include('partials.shell.audit-bell')");
        $themeTogglePosition = strpos($layoutSource, 'id="themeToggle"');

        $this->assertNotFalse($includePosition);
        $this->assertNotFalse($themeTogglePosition);
        $this->assertLessThan($themeTogglePosition, $includePosition, 'Audit bell must be included before the theme toggle.');

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->get('/dashboard');
        $response->assertOk();
        $response->assertSee('اعلان‌ها');
        $response->assertSee('آخرین رویدادها');
        $response->assertSee('اعلان تازه‌ای نیست.');
    }

    public function test_dashboard_globs_sorted_sections_with_existing_variables_and_time_nav_links_are_wired(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $expectedPaths = [
            'database/seeders/RolesAndPermissionsSeeder.php',
            'database/seeders/Permissions/00BasePermissionsSeeder.php',
            'database/seeders/DemoDataSeeder.php',
            'database/seeders/Demo/OrganizationDemoSeeder.php',
            'database/seeders/Demo/EmployeeDemoSeeder.php',
            'database/seeders/Demo/ContractDemoSeeder.php',
            'database/seeders/Demo/TimeDemoSeeder.php',
            'routes/web.php',
            'resources/views/layouts/app.blade.php',
            'resources/views/partials/shell/audit-bell.blade.php',
            'resources/views/dashboard.blade.php',
            'resources/views/dashboard/sections/00-onboarding.blade.php',
        ];

        foreach ($expectedPaths as $path) {
            $this->assertFileExists(base_path($path), "S00 path [{$path}] is missing.");
        }

        $layoutSource = (string) file_get_contents(resource_path('views/layouts/app.blade.php'));
        $this->assertStringContainsString("\$shellUser?->can('time.view')", $layoutSource);
        $this->assertStringContainsString("route('time.holidays.index')", $layoutSource);
        $this->assertStringContainsString("route('time.workweek.edit')", $layoutSource);
        $this->assertStringContainsString('تعطیلات رسمی', $layoutSource);
        $this->assertStringContainsString('هفتهٔ کاری', $layoutSource);
        $this->assertStringContainsString('name="calendar"', $layoutSource);
        $this->assertStringContainsString('name="clock"', $layoutSource);

        $sectionsDir = resource_path('views/dashboard/sections');
        $createdDirectories = [];

        if (! is_dir($sectionsDir)) {
            mkdir($sectionsDir, 0777, true);
            $createdDirectories[] = $sectionsDir;
        }

        $companyName = 'شرکت پروب ۹۰۰';
        $company = $this->makeCompany(['name' => $companyName]);
        $this->makeEmployee($company);
        $this->makeEmployee($company, ['status' => 'terminated']);
        Branch::factory()->create(['company_id' => $company->id]);
        Department::factory()->create(['company_id' => $company->id]);
        Position::factory()->create(['company_id' => $company->id]);
        $owner = $this->makeUser($company, 'owner');

        $fileA = $sectionsDir.'/990ProbeA.blade.php';
        $fileB = $sectionsDir.'/991ProbeB.blade.php';
        $markerA = 'S00-SECTION-990';
        $markerB = 'S00-SECTION-991';

        file_put_contents(
            $fileA,
            "{$markerA}|{{ \$company->name }}|{{ \$employeeCounts->sum() }}|{{ \$branchCount }}|{{ \$departmentCount }}|{{ \$positionCount }}|{{ \$today }}|{{ \$recentAudit->count() }}\n",
        );
        file_put_contents(
            $fileB,
            "{$markerB}|{{ \$company->name }}|{{ \$employeeCounts->sum() }}\n",
        );

        try {
            $response = $this->actingAs($owner)->get('/dashboard');
            $response->assertOk();
            $response->assertSee('کارمندان فعال');
            $response->assertSee('مسیر آماده‌سازی');
            $response->assertSee('id="readiness-title"', false);

            $html = (string) $response->getContent();

            $this->assertStringContainsString(
                "{$markerA}|{$companyName}|2|1|1|1|",
                $html,
                'Dashboard section probe A did not receive the existing dashboard variables.',
            );
            $this->assertStringContainsString(
                "{$markerB}|{$companyName}|2",
                $html,
                'Dashboard section probe B did not receive the existing dashboard variables.',
            );

            $readinessPosition = strpos($html, 'id="readiness-title"');
            $sectionAPosition = strpos($html, $markerA);
            $sectionBPosition = strpos($html, $markerB);

            $this->assertNotFalse($readinessPosition);
            $this->assertNotFalse($sectionAPosition);
            $this->assertNotFalse($sectionBPosition);
            $this->assertLessThan($sectionAPosition, $readinessPosition, 'Onboarding section must render first.');
            $this->assertLessThan($sectionBPosition, $sectionAPosition, 'Dashboard sections were not included in sorted filename order.');

            $this->assertMatchesRegularExpression(
                '/title="تعطیلات رسمی" href="[^"]*\/time\/holidays"/',
                $html,
            );
            $this->assertMatchesRegularExpression(
                '/title="هفتهٔ کاری" href="[^"]*\/time\/workweek"/',
                $html,
            );

            $baseline = (string) file_get_contents(base_path('docs/refactor/baseline/routes.txt'));
            $this->assertSame($baseline, $this->routeSnapshot(), 'Route snapshot changed from the committed baseline.');
            $this->assertCount(116, array_filter(explode("\n", $baseline)));
        } finally {
            $this->cleanupTempPaths([$fileA, $fileB], $createdDirectories);
        }
    }
}
