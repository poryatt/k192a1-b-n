<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollItem>
 */
class PayrollItemFactory extends Factory
{
    protected $model = PayrollItem::class;

    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRun::factory(),
            'employee_id' => function (array $attributes): int {
                $run = PayrollRun::withoutGlobalScopes()->findOrFail($attributes['payroll_run_id']);

                return Employee::factory()->create([
                    'company_id' => $run->company_id,
                ])->id;
            },
            'contract_id' => function (array $attributes): int {
                $run = PayrollRun::withoutGlobalScopes()->findOrFail($attributes['payroll_run_id']);

                return Contract::factory()->create([
                    'company_id' => $run->company_id,
                    'employee_id' => $attributes['employee_id'],
                ])->id;
            },
            'gross_rial' => 0,
            'deduction_rial' => 0,
            'net_rial' => 0,
            'employer_cost_rial' => 0,
            'snapshot' => [],
        ];
    }
}
