<?php

namespace Database\Factories;

use App\Models\AllowanceType;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractAllowance>
 */
class ContractAllowanceFactory extends Factory
{
    protected $model = ContractAllowance::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'contract_id' => Contract::factory(),
            'allowance_type_id' => AllowanceType::factory(),
            'amount_rial' => 5_000_000,
            'percent' => null,
            'effective_from' => now()->startOfYear()->toDateString(),
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی نمونه',
        ];
    }
}
