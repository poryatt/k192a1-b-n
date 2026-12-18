<?php

namespace Tests\Feature;

use App\DTO\Payroll\PayrollCalculationInput;
use App\DTO\Payroll\PayrollCalculationResult;
use App\DTO\Payroll\PayrollLineRequest;
use App\Exceptions\Payroll\InvalidPayrollRuleValue;
use App\Exceptions\Payroll\PayrollAmountOutOfRange;
use App\Exceptions\Payroll\PayrollInvariantViolation;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Models\RulePack;
use App\Services\Payroll\Calculation\PayrollCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

class PayrollCalculationTest extends TestCase
{
    use RefreshDatabase;

    private function makePack(array $values, array $overrides = []): RulePack
    {
        $pack = RulePack::query()->create(array_merge([
            'company_id' => null,
            'code' => 'synthetic.calc.'.Str::lower(Str::random(10)),
            'title_fa' => 'بستهٔ آزمایشی محاسبه',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not an accountant-approved pack.',
        ], $overrides));

        foreach ($values as $key => $spec) {
            [$type, $value] = $spec;
            $unit = $spec[2] ?? null;

            $attributes = [
                'key' => $key,
                'value_type' => $type,
                'unit' => $unit ?? null,
            ];

            match ($type) {
                'int' => $attributes['value_int'] = $value,
                'decimal' => $attributes['value_decimal'] = $value,
                'bool' => $attributes['value_bool'] = $value,
                default => $attributes['value_text'] = $value,
            };

            $pack->values()->create($attributes);
        }

        return $pack->load('values');
    }

    /**
     * @param  list<PayrollLineRequest>  $lines
     */
    private function calculate(RulePack $pack, array $lines, array $basis = []): PayrollCalculationResult
    {
        $input = new PayrollCalculationInput(
            employeeId: 42,
            basis: $basis,
            lines: $lines,
            packId: (int) $pack->id,
        );

        return app(PayrollCalculator::class)->calculate($input, $pack);
    }

    public function test_empty_input_returns_zero_totals(): void
    {
        $pack = $this->makePack(['synthetic.basic' => ['int', 1_000_000]]);

        $result = $this->calculate($pack, []);

        $this->assertSame(0, $result->grossRial);
        $this->assertSame(0, $result->deductionRial);
        $this->assertSame(0, $result->netRial);
        $this->assertSame(0, $result->employerCostRial);
        $this->assertCount(0, $result->lines);
        $this->assertSame(64, strlen($result->checksum));
    }

    public function test_one_earning_line(): void
    {
        $pack = $this->makePack(['synthetic.basic' => ['int', 1_000_000]]);

        $result = $this->calculate($pack, [
            new PayrollLineRequest('synthetic.basic', 'earning', '2', ['days' => 2], 10),
        ]);

        $this->assertSame(2_000_000, $result->grossRial);
        $this->assertSame(0, $result->deductionRial);
        $this->assertSame(2_000_000, $result->netRial);
        $this->assertCount(1, $result->lines);
        $this->assertSame('synthetic.basic', $result->lines[0]->ruleKey);
        $this->assertSame(2_000_000, $result->lines[0]->amountRial);
        $this->assertSame(['days' => 2], $result->lines[0]->basis);
    }

    public function test_one_deduction_line(): void
    {
        $pack = $this->makePack(['synthetic.deduction' => ['int', 250_000]]);

        $result = $this->calculate($pack, [
            new PayrollLineRequest('synthetic.deduction', 'deduction', '1', [], 20),
        ]);

        $this->assertSame(0, $result->grossRial);
        $this->assertSame(250_000, $result->deductionRial);
        $this->assertSame(-250_000, $result->netRial);
    }

    public function test_earnings_and_deductions_together(): void
    {
        $pack = $this->makePack([
            'synthetic.basic' => ['int', 1_000_000],
            'synthetic.deduction' => ['int', 250_000],
        ]);

        $result = $this->calculate($pack, [
            new PayrollLineRequest('synthetic.basic', 'earning', '1', [], 10),
            new PayrollLineRequest('synthetic.deduction', 'deduction', '1', [], 20),
        ]);

        $this->assertSame(1_000_000, $result->grossRial);
        $this->assertSame(250_000, $result->deductionRial);
        $this->assertSame(750_000, $result->netRial);
    }

    public function test_employer_cost_lines_are_separate_from_net(): void
    {
        $pack = $this->makePack([
            'synthetic.basic' => ['int', 1_000_000],
            'synthetic.employer' => ['int', 500_000],
        ]);

        $result = $this->calculate($pack, [
            new PayrollLineRequest('synthetic.basic', 'earning', '1', [], 10),
            new PayrollLineRequest('synthetic.employer', 'employer_cost', '1', [], 30),
        ]);

        $this->assertSame(1_000_000, $result->grossRial);
        $this->assertSame(1_000_000, $result->netRial);
        $this->assertSame(500_000, $result->employerCostRial);
    }

    public function test_half_rounds_up_and_below_half_rounds_down(): void
    {
        $pack = $this->makePack([
            'synthetic.half' => ['int', 1],
            'synthetic.below' => ['int', 1],
            'synthetic.decimal' => ['decimal', '0.333333'],
        ]);

        $result = $this->calculate($pack, [
            new PayrollLineRequest('synthetic.half', 'earning', '0.5', [], 10),
            new PayrollLineRequest('synthetic.below', 'earning', '0.499999', [], 20),
            new PayrollLineRequest('synthetic.decimal', 'earning', '3', [], 30),
        ]);

        $amounts = array_map(
            static fn ($line): int => $line->amountRial,
            $result->lines,
        );

        $this->assertSame([1, 0, 1], $amounts);
        $this->assertSame(2, $result->grossRial);
    }

    public function test_lines_are_ordered_by_sort_order_then_rule_key(): void
    {
        $pack = $this->makePack([
            'synthetic.b' => ['int', 2],
            'synthetic.a' => ['int', 1],
            'synthetic.c' => ['int', 3],
        ]);

        $result = $this->calculate($pack, [
            new PayrollLineRequest('synthetic.c', 'earning', '1', [], 20),
            new PayrollLineRequest('synthetic.b', 'earning', '1', [], 10),
            new PayrollLineRequest('synthetic.a', 'earning', '1', [], 10),
        ]);

        $this->assertSame(
            ['synthetic.a', 'synthetic.b', 'synthetic.c'],
            array_map(static fn ($line): string => $line->ruleKey, $result->lines),
        );
    }

    public function test_checksum_is_deterministic_across_reordered_input(): void
    {
        $pack = $this->makePack([
            'synthetic.a' => ['int', 10],
            'synthetic.b' => ['int', 20],
        ]);

        $lines = [
            new PayrollLineRequest('synthetic.a', 'earning', '1', ['x' => 1], 10),
            new PayrollLineRequest('synthetic.b', 'deduction', '2', ['y' => 2], 20),
        ];

        $first = $this->calculate($pack, $lines);
        $second = $this->calculate($pack, array_reverse($lines));

        $this->assertSame($first->checksum, $second->checksum);
        $this->assertSame($first->grossRial, $second->grossRial);
        $this->assertSame($first->deductionRial, $second->deductionRial);
    }

    public function test_unknown_rule_key_throws(): void
    {
        $pack = $this->makePack(['synthetic.known' => ['int', 1]]);

        $this->expectException(MissingRuleValue::class);

        $this->calculate($pack, [
            new PayrollLineRequest('synthetic.unknown', 'earning'),
        ]);
    }

    public function test_synthetic_pack_is_refused_outside_local_and_testing(): void
    {
        $pack = $this->makePack(['synthetic.basic' => ['int', 1]]);

        $this->app['env'] = 'production';

        try {
            $this->expectException(SyntheticRulePackNotAllowed::class);

            $this->calculate($pack, [
                new PayrollLineRequest('synthetic.basic', 'earning'),
            ]);
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_amounts_near_php_int_max_are_rejected_not_overflowed(): void
    {
        $pack = $this->makePack([
            'synthetic.huge' => ['int', 9_000_000_000_000_000],
        ]);

        $this->expectException(PayrollAmountOutOfRange::class);

        $this->calculate($pack, [
            new PayrollLineRequest('synthetic.huge', 'earning', '1000'),
        ]);
    }

    public function test_negative_quantity_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PayrollLineRequest('synthetic.basic', 'earning', '-1');
    }

    public function test_negative_rule_amount_is_rejected(): void
    {
        $pack = $this->makePack(['synthetic.negative' => ['int', -5]]);

        $this->expectException(PayrollAmountOutOfRange::class);

        $this->calculate($pack, [
            new PayrollLineRequest('synthetic.negative', 'earning', '1'),
        ]);
    }

    public function test_non_numeric_rule_value_type_is_rejected(): void
    {
        $pack = $this->makePack(['synthetic.flag' => ['bool', true]]);

        $this->expectException(InvalidPayrollRuleValue::class);

        $this->calculate($pack, [
            new PayrollLineRequest('synthetic.flag', 'earning'),
        ]);
    }

    public function test_pack_id_mismatch_is_rejected(): void
    {
        $pack = $this->makePack(['synthetic.basic' => ['int', 1]]);

        $input = new PayrollCalculationInput(
            employeeId: 42,
            basis: [],
            lines: [new PayrollLineRequest('synthetic.basic', 'earning')],
            packId: (int) $pack->id + 999,
        );

        $this->expectException(InvalidArgumentException::class);

        app(PayrollCalculator::class)->calculate($input, $pack);
    }

    public function test_result_rejects_inconsistent_totals(): void
    {
        $this->expectException(PayrollInvariantViolation::class);

        new PayrollCalculationResult(
            employeeId: 42,
            lines: [],
            grossRial: 5,
            deductionRial: 0,
            netRial: 5,
            employerCostRial: 0,
            checksum: str_repeat('0', 64),
        );
    }
}
