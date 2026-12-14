<?php

namespace App\Providers;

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
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(Contract::class, ContractPolicy::class);
        Gate::policy(AllowanceType::class, AllowanceTypePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(PayPeriod::class, PayPeriodPolicy::class);
        Gate::policy(AttendanceDay::class, AttendanceDayPolicy::class);
        Gate::policy(AttendanceImportBatch::class, AttendanceImportBatchPolicy::class);
        Gate::policy(AttendancePunch::class, AttendancePunchPolicy::class);

        RateLimiter::for('attendance-import', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('attendance-resolve', function (Request $request): Limit {
            return Limit::perMinute(30)->by((string) ($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('attendance-admin', function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) ($request->user()?->id ?? $request->ip()));
        });
    }
}
