<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\PayPeriod;
use App\Support\Jalali;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayPeriod>
 */
class PayPeriodFactory extends Factory
{
    protected $model = PayPeriod::class;

    public function definition(): array
    {
        $year = fake()->numberBetween(1400, 1410);
        $month = fake()->numberBetween(1, 12);
        [$start, $end] = Jalali::monthBounds($year, $month);

        return [
            'company_id' => Company::factory(),
            'year_jalali' => $year,
            'month_jalali' => $month,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'open',
        ];
    }
}
