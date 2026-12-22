<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\SalaryChange;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SalaryChange>
 */
class SalaryChangeFactory extends Factory
{
    protected $model = SalaryChange::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'employee_id' => Employee::factory(),
            'contract_id' => Contract::factory(),
            'old_base_rial' => 100_000_000,
            'new_base_rial' => 110_000_000,
            'effective_date' => now()->startOfYear()->toDateString(),
            'reason' => 'افزایش نمونه',
            'approved_by' => User::factory(),
            'approved_at' => now(),
        ];
    }
}
