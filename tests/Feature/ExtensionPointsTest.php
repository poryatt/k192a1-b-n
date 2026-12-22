<?php

namespace Tests\Feature;

use App\Models\AllowanceType;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\User;
use App\Policies\AllowanceTypePolicy;
use App\Policies\AttendanceDayPolicy;
use App\Policies\AttendanceImportBatchPolicy;
use App\Policies\AttendancePunchPolicy;
use App\Policies\CompanyPolicy;
use App\Policies\ContractPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\PayPeriodPolicy;
use App\Policies\UserPolicy;
use App\Support\Audit\AuditMap;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Support\Facades\Artisan;
use ReflectionProperty;
use Tests\TestCase;

class ExtensionPointsTest extends TestCase
{
    /**
     * @return array<int, string>
     */
    private function routeNames(): array
    {
        Artisan::call('route:list', ['--json' => true]);

        $routes = json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);

        return array_values(array_filter(array_column($routes, 'name')));
    }

    public function test_attendance_routes_are_loaded_from_a_route_module(): void
    {
        $this->assertFileExists(base_path('routes/modules/attendance.php'));

        $names = $this->routeNames();

        foreach (['attendance.periods.index', 'attendance.periods.show', 'attendance.template'] as $name) {
            $this->assertContains($name, $names, "Expected route [{$name}] to be registered.");
        }

        $this->assertFileExists(base_path('routes/modules/people.php'));
        $this->assertContains('employees.index', $names, 'Expected route [employees.index] to be registered.');

        $this->assertFileExists(base_path('routes/modules/organization.php'));
        $this->assertContains('organization.index', $names, 'Expected route [organization.index] to be registered.');

        $this->assertFileExists(base_path('routes/modules/settings.php'));
        $this->assertContains('settings.users.index', $names, 'Expected route [settings.users.index] to be registered.');

        $this->assertFileExists(base_path('routes/modules/audit.php'));
        $this->assertContains('audit.index', $names, 'Expected route [audit.index] to be registered.');
    }

    public function test_audit_map_is_merged_from_domain_files_with_all_four_sections(): void
    {
        $this->assertDirectoryExists(app_path('Support/Audit/Map'));

        $map = AuditMap::all();

        $this->assertSame(['actions', 'entities', 'fields', 'sensitive'], array_keys($map));
        $this->assertSame('ورود به حساب', $map['actions']['auth.login']);
        $this->assertSame('اصلاح روز کارکرد', $map['actions']['attendance.day_corrected']);
        $this->assertSame(
            [
                'password',
                'remember_token',
                'national_id',
                'national_id_encrypted',
                'national_id_hash',
                'bank_account',
                'bank_account_encrypted',
                'bank_iban',
                'bank_card',
                'sheba',
                'sheba_encrypted',
            ],
            array_values($map['sensitive'])
        );
    }

    public function test_audit_map_loader_does_not_invent_unknown_keys(): void
    {
        $map = AuditMap::all();

        $this->assertArrayNotHasKey('audit.unknown_key', $map['actions']);
        $this->assertArrayNotHasKey('UnknownEntity', $map['entities']);
        $this->assertArrayNotHasKey('unknown_field', $map['fields']);
    }

    public function test_policies_are_discovered_by_convention_without_explicit_registration(): void
    {
        $gate = $this->app->make(GateContract::class);

        $registered = (new ReflectionProperty($gate, 'policies'))->getValue($gate);

        $this->assertSame([], $registered, 'Policies must be discovered by convention, not registered in AppServiceProvider.');

        $expected = [
            Company::class => CompanyPolicy::class,
            Employee::class => EmployeePolicy::class,
            Contract::class => ContractPolicy::class,
            AllowanceType::class => AllowanceTypePolicy::class,
            User::class => UserPolicy::class,
            PayPeriod::class => PayPeriodPolicy::class,
            AttendanceDay::class => AttendanceDayPolicy::class,
            AttendanceImportBatch::class => AttendanceImportBatchPolicy::class,
            AttendancePunch::class => AttendancePunchPolicy::class,
        ];

        foreach ($expected as $model => $policy) {
            $this->assertInstanceOf($policy, $gate->getPolicyFor($model), "Policy discovery failed for [{$model}].");
        }
    }
}
