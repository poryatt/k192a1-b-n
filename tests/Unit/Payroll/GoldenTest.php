<?php

namespace Tests\Unit\Payroll;

use App\DTO\Payroll\PayrollCalculationInput;
use App\DTO\Payroll\PayrollCalculationResult;
use App\DTO\Payroll\PayrollLineRequest;
use App\DTO\Payroll\PayrollLineResult;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Services\Payroll\Calculation\PayrollCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * W2-PAY-08 — synthetic golden harness (20 cases).
 *
 * Every case is a hand-computed mechanism fixture. Each is labelled
 * "synthetic — not an accountant-approved case" and this harness is NOT the
 * G3/G4 golden set, which is W5-GOLDEN-01 after accountant approval.
 */
final class GoldenTest extends TestCase
{
    private const PACK_ID = 9001;

    private const EMPLOYEE_ID = 42;

    private const SYNTHETIC_LABEL = 'synthetic — not an accountant-approved case';

    /**
     * @var array<string, mixed>|null
     */
    private static ?array $fixture = null;

    /**
     * @return array<string, mixed>
     */
    private static function fixture(): array
    {
        return self::$fixture ??= require __DIR__.'/../../Fixtures/Payroll/synthetic_golden_cases.php';
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public static function goldenCases(): array
    {
        $dataset = [];

        foreach (self::fixture()['cases'] as $case) {
            $dataset[$case['id'].' — '.$case['title_fa']] = [$case];
        }

        return $dataset;
    }

    /**
     * @param  array<string, mixed>  $case
     */
    #[DataProvider('goldenCases')]
    public function test_golden_case_matches_hand_computed_expectation(array $case): void
    {
        $result = $this->calculate($case);

        $this->assertSame(
            $this->expectedLines($case),
            $this->actualLines($result),
            "{$case['id']}: خطوط محاسبه با انتظار دستی هم‌خوانی ندارد.",
        );

        $this->assertSame(
            $case['expected']['gross_rial'],
            $result->grossRial,
            "{$case['id']}: جمع درآمد",
        );
        $this->assertSame(
            $case['expected']['deduction_rial'],
            $result->deductionRial,
            "{$case['id']}: جمع کسور",
        );
        $this->assertSame(
            $case['expected']['net_rial'],
            $result->netRial,
            "{$case['id']}: خالص",
        );
        $this->assertSame(
            $case['expected']['employer_cost_rial'],
            $result->employerCostRial,
            "{$case['id']}: هزینهٔ کارفرما",
        );
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $result->checksum);
    }

    public function test_fixture_contains_twenty_labelled_synthetic_cases(): void
    {
        $fixture = self::fixture();
        $cases = $fixture['cases'];

        $this->assertCount(20, $cases);
        $this->assertSame(self::SYNTHETIC_LABEL, $fixture['meta']['label']);

        $ids = array_column($cases, 'id');
        $this->assertSame($ids, array_values(array_unique($ids)), 'شناسهٔ سنجه‌ها باید یکتا باشد.');

        foreach ($cases as $case) {
            $this->assertSame(self::SYNTHETIC_LABEL, $case['note'], "{$case['id']}: برچسب ساختگی ندارد.");
        }
    }

    public function test_harness_reports_each_case_and_total_checksum(): void
    {
        $fixture = self::fixture();
        $entries = [];
        $report = [];
        $failures = [];

        foreach ($fixture['cases'] as $case) {
            $result = $this->calculate($case);
            $passed = $this->matchesExpected($case, $result);

            if (! $passed) {
                $failures[] = $case['id'];
            }

            $report[] = sprintf('%s %s checksum=%s', $case['id'], $passed ? 'PASS' : 'FAIL', $result->checksum);
            $entries[] = [$case['id'], $result->checksum];
        }

        usort($entries, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        $totalChecksum = hash(
            'sha256',
            json_encode($entries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        fwrite(
            STDOUT,
            "\n".implode("\n", $report)."\nSynthetic golden total checksum: {$totalChecksum}\n",
        );

        $this->assertSame([], $failures, 'سنجه‌های ناموفق: '.implode('، ', $failures));
        $this->assertSame($fixture['total_checksum'], $totalChecksum);
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function calculate(array $case): PayrollCalculationResult
    {
        $pack = new RulePack;
        $pack->forceFill([
            'id' => self::PACK_ID,
            'company_id' => null,
            'code' => 'synthetic.golden.'.$case['id'],
            'title_fa' => 'بستهٔ ساختگی سنجهٔ طلایی '.$case['id'],
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => self::SYNTHETIC_LABEL,
        ]);

        $values = collect();
        $valueId = 1;

        foreach ($case['values'] as $key => $spec) {
            [$type, $value] = $spec;
            $unit = $spec[2] ?? null;

            $attributes = [
                'id' => $valueId++,
                'rule_pack_id' => self::PACK_ID,
                'key' => $key,
                'value_type' => $type,
                'unit' => $unit,
            ];

            match ($type) {
                'int' => $attributes['value_int'] = $value,
                'decimal' => $attributes['value_decimal'] = $value,
                default => throw new InvalidArgumentException("نوع مقدار سنجهٔ «{$type}» پشتیبانی نمی‌شود."),
            };

            $ruleValue = new RuleValue;
            $ruleValue->forceFill($attributes);
            $values->push($ruleValue);
        }

        $pack->setRelation('values', $values);

        $requests = array_map(
            static fn (array $line): PayrollLineRequest => new PayrollLineRequest(
                ruleKey: $line['key'],
                category: $line['category'],
                quantity: $line['quantity'] ?? '1',
                basis: $line['basis'] ?? [],
                sortOrder: $line['sort'] ?? 0,
            ),
            $case['lines'],
        );

        $input = new PayrollCalculationInput(
            employeeId: self::EMPLOYEE_ID,
            basis: $case['basis'] ?? [],
            lines: $requests,
            packId: self::PACK_ID,
        );

        return app(PayrollCalculator::class)->calculate($input, $pack);
    }

    /**
     * @param  array<string, mixed>  $case
     * @return list<array{key: string, category: string, amount: int, basis: mixed}>
     */
    private function expectedLines(array $case): array
    {
        return array_map(
            static fn (array $line): array => [
                'key' => $line['key'],
                'category' => $line['category'],
                'amount' => $line['amount'],
                'basis' => $line['basis'] ?? [],
            ],
            $case['expected']['lines'],
        );
    }

    /**
     * @return list<array{key: string, category: string, amount: int, basis: mixed}>
     */
    private function actualLines(PayrollCalculationResult $result): array
    {
        return array_map(
            static fn (PayrollLineResult $line): array => [
                'key' => $line->ruleKey,
                'category' => $line->category,
                'amount' => $line->amountRial,
                'basis' => $line->basis,
            ],
            $result->lines,
        );
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function matchesExpected(array $case, PayrollCalculationResult $result): bool
    {
        return $this->expectedLines($case) === $this->actualLines($result)
            && $case['expected']['gross_rial'] === $result->grossRial
            && $case['expected']['deduction_rial'] === $result->deductionRial
            && $case['expected']['net_rial'] === $result->netRial
            && $case['expected']['employer_cost_rial'] === $result->employerCostRial;
    }
}
