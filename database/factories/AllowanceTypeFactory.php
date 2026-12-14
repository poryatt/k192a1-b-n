<?php

namespace Database\Factories;

use App\Models\AllowanceType;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AllowanceType>
 */
class AllowanceTypeFactory extends Factory
{
    protected $model = AllowanceType::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'code' => fake()->unique()->bothify('ALW-###'),
            'name' => 'مزایای نمونه',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => now()->startOfYear()->toDateString(),
            'effective_to' => null,
            'source_note' => 'دادهٔ ساختگی نمونه',
        ];
    }
}
