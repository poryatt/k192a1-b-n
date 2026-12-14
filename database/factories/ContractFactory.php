<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'employee_id' => Employee::factory(),
            'contract_no' => fake()->unique()->bothify('CT-####'),
            'type' => 'permanent',
            'start_date' => now()->subYear()->toDateString(),
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
            'signed_at' => now()->subYear()->toDateString(),
        ];
    }
}
