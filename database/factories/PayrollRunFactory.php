<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\PayrollRun;
use App\Models\RulePack;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PayrollRun>
 */
class PayrollRunFactory extends Factory
{
    protected $model = PayrollRun::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'pay_period_id' => function (array $attributes): int {
                return PayPeriod::factory()->create([
                    'company_id' => $attributes['company_id'],
                ])->id;
            },
            'rule_pack_id' => function (): int {
                return RulePack::query()->create([
                    'company_id' => null,
                    'code' => 'synthetic.payroll.'.Str::lower(Str::random(10)),
                    'title_fa' => 'بستهٔ قواعد آزمایشی حقوق',
                    'effective_from' => '2020-01-01',
                    'effective_to' => null,
                    'status' => 'approved',
                    'is_synthetic' => true,
                    'source_note' => 'Factory fixture — synthetic, not an accountant-approved pack.',
                ])->id;
            },
            'status' => 'draft',
            'is_synthetic' => true,
        ];
    }

    public function locked(): static
    {
        return $this->state(fn (): array => ['status' => 'locked'])
            ->afterMaking(function (PayrollRun $run): void {
                $run->forceFill([
                    'calculated_at' => now(),
                    'approved_at' => now(),
                    'locked_at' => now(),
                ]);
            });
    }

    public function void(): static
    {
        return $this->state(fn (): array => ['status' => 'void']);
    }
}
