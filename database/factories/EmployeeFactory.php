<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Employee;
use App\Support\NationalId;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Crypt;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        $nationalId = NationalId::withCheckDigit(fake()->unique()->numerify('1########'));

        return [
            'company_id' => Company::factory(),
            'employee_no' => fake()->unique()->bothify('EMP-####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'national_id_encrypted' => Crypt::encryptString($nationalId),
            'national_id_hash' => Employee::hashNationalId($nationalId),
            'national_id_last4' => substr($nationalId, -4),
            'insurance_number' => fake()->numerify('########'),
            'hire_date' => fake()->dateTimeBetween('-5 years', '-1 month'),
            'status' => 'active',
        ];
    }
}
