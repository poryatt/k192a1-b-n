<?php

namespace Database\Factories;

use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollItemLine>
 */
class PayrollItemLineFactory extends Factory
{
    protected $model = PayrollItemLine::class;

    public function definition(): array
    {
        return [
            'payroll_item_id' => PayrollItem::factory(),
            'rule_key' => 'synthetic.earning.demo',
            'category' => 'earning',
            'amount_rial' => 1_000_000,
            'basis' => [],
            'rule_value_id' => null,
            'sort_order' => 0,
        ];
    }
}
