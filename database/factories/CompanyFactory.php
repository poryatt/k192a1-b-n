<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    protected $model = Company::class;

    public function definition(): array
    {
        return [
            'name' => 'شرکت نمونهٔ '.fake()->unique()->numerify('####'),
            'national_id' => fake()->unique()->numerify('##########'),
            'registration_no' => fake()->numerify('#####'),
            'insurance_no' => fake()->numerify('########'),
            'tax_no' => fake()->numerify('########'),
            'timezone' => 'Asia/Tehran',
            'status' => 'active',
        ];
    }
}
