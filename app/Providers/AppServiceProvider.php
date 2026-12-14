<?php

namespace App\Providers;

use App\Models\AllowanceType;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Policies\AllowanceTypePolicy;
use App\Policies\CompanyPolicy;
use App\Policies\ContractPolicy;
use App\Policies\EmployeePolicy;
use Illuminate\Support\Facades\Gate;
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
    }
}
