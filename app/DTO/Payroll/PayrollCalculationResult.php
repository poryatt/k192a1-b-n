<?php

namespace App\DTO\Payroll;

use App\Exceptions\Payroll\InvalidPayrollRuleValue;
use App\Exceptions\Payroll\PayrollAmountOutOfRange;
use App\Exceptions\Payroll\PayrollInvariantViolation;
use App\Services\Payroll\Calculation\PayrollCalculator;
use InvalidArgumentException;

/**
 * Calculated totals and lines for one employee.
 *
 * The constructor verifies the invariants so an inconsistent result can never
 * be persisted:
 *   gross = sum(earning), deductions = sum(deduction),
 *   statutory = sum(statutory), employerStatutory = sum(employer_statutory),
 *   net = gross - deduction - statutory,
 *   employer_cost = sum(employer_cost).
 *
 * The checksum is always recomputed from employee_id, pack_id, basis and the
 * canonically sorted lines; any externally supplied checksum is ignored.
 */
final class PayrollCalculationResult
{
    public readonly string $checksum;

    /**
     * @param  list<PayrollLineResult>  $lines
     * @param  array<string, mixed>  $basis
     */
    public function __construct(
        public readonly int $employeeId,
        public readonly array $lines,
        public readonly int $grossRial,
        public readonly int $deductionRial,
        public readonly int $netRial,
        public readonly int $employerCostRial,
        ?string $checksum = null,
        public readonly int $statutoryRial = 0,
        public readonly int $employerStatutoryRial = 0,
        public readonly int $packId = 0,
        public readonly array $basis = [],
    ) {
        $this->checksum = self::computeChecksum($employeeId, $lines, $packId, $basis);
        $this->assertInvariants();
    }

    /**
     * @param  list<PayrollLineResult>  $lines
     * @param  array<string, mixed>  $basis
     */
    public static function fromLines(
        int $employeeId,
        array $lines,
        int $packId = 0,
        array $basis = [],
    ): self {
        $sorted = $lines;

        usort(
            $sorted,
            static fn (PayrollLineResult $a, PayrollLineResult $b): int => $a->canonical() <=> $b->canonical(),
        );

        $totals = self::totals($sorted);
        $net = self::subtract(self::subtract($totals['gross'], $totals['deduction']), $totals['statutory']);

        return new self(
            employeeId: $employeeId,
            lines: $sorted,
            grossRial: $totals['gross'],
            deductionRial: $totals['deduction'],
            netRial: $net,
            employerCostRial: $totals['employerCost'],
            checksum: null,
            statutoryRial: $totals['statutory'],
            employerStatutoryRial: $totals['employerStatutory'],
            packId: $packId,
            basis: $basis,
        );
    }

    /**
     * @param  list<PayrollLineResult>  $lines
     * @param  array<string, mixed>  $basis
     */
    public static function computeChecksum(
        int $employeeId,
        array $lines,
        int $packId = 0,
        array $basis = [],
    ): string {
        $canonical = array_map(
            static fn (PayrollLineResult $line): array => $line->canonical(),
            $lines,
        );

        usort($canonical, static fn (array $a, array $b): int => $a <=> $b);

        $payload = self::canonicalize([
            'employee_id' => $employeeId,
            'pack_id' => $packId,
            'basis' => $basis,
            'lines' => $canonical,
        ]);

        return hash(
            'sha256',
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    private function assertInvariants(): void
    {
        $totals = self::totals($this->lines);

        if ($this->grossRial !== $totals['gross']) {
            throw PayrollInvariantViolation::forTotal('جمع درآمد', $totals['gross'], $this->grossRial);
        }

        if ($this->deductionRial !== $totals['deduction']) {
            throw PayrollInvariantViolation::forTotal('جمع کسور', $totals['deduction'], $this->deductionRial);
        }

        if ($this->statutoryRial !== $totals['statutory']) {
            throw PayrollInvariantViolation::forTotal('جمع قانونی', $totals['statutory'], $this->statutoryRial);
        }

        if ($this->employerStatutoryRial !== $totals['employerStatutory']) {
            throw PayrollInvariantViolation::forTotal(
                'جمع قانونی کارفرما',
                $totals['employerStatutory'],
                $this->employerStatutoryRial,
            );
        }

        if ($this->employerCostRial !== $totals['employerCost']) {
            throw PayrollInvariantViolation::forTotal('هزینهٔ کارفرما', $totals['employerCost'], $this->employerCostRial);
        }

        $expectedNet = self::subtract(self::subtract($totals['gross'], $totals['deduction']), $totals['statutory']);

        if ($this->netRial !== $expectedNet) {
            if ($this->statutoryRial === 0) {
                throw PayrollInvariantViolation::forNet(
                    $this->grossRial,
                    $this->deductionRial,
                    $this->netRial,
                );
            }

            throw PayrollInvariantViolation::forTotal('خالص', $expectedNet, $this->netRial);
        }
    }

    /**
     * @param  list<PayrollLineResult>  $lines
     * @return array{gross: int, deduction: int, statutory: int, employerStatutory: int, employerCost: int}
     */
    private static function totals(array $lines): array
    {
        $gross = 0;
        $deduction = 0;
        $statutory = 0;
        $employerStatutory = 0;
        $employerCost = 0;

        foreach ($lines as $line) {
            if (! $line instanceof PayrollLineResult) {
                throw new InvalidArgumentException('ردیف محاسبه برای جمع‌بندی معتبر نیست.');
            }

            if (
                $line->amountRial < 0
                || $line->amountRial > PayrollCalculator::MAX_AMOUNT_RIAL
            ) {
                throw PayrollAmountOutOfRange::forAmount((string) $line->amountRial);
            }

            match ($line->category) {
                'earning' => $gross = self::add($gross, $line->amountRial),
                'deduction' => $deduction = self::add($deduction, $line->amountRial),
                'statutory' => $statutory = self::add($statutory, $line->amountRial),
                'employer_statutory' => $employerStatutory = self::add($employerStatutory, $line->amountRial),
                'employer_cost' => $employerCost = self::add($employerCost, $line->amountRial),
                default => throw InvalidPayrollRuleValue::forType($line->ruleKey, $line->category),
            };
        }

        return [
            'gross' => $gross,
            'deduction' => $deduction,
            'statutory' => $statutory,
            'employerStatutory' => $employerStatutory,
            'employerCost' => $employerCost,
        ];
    }

    private static function add(int $total, int $amount): int
    {
        if ($amount > PHP_INT_MAX - $total) {
            throw PayrollAmountOutOfRange::forAmount((string) $amount);
        }

        return $total + $amount;
    }

    private static function subtract(int $total, int $amount): int
    {
        if ($amount > 0 && $total < PHP_INT_MIN + $amount) {
            throw PayrollAmountOutOfRange::forAmount((string) $amount);
        }

        return $total - $amount;
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }

        ksort($value);

        return array_map(self::canonicalize(...), $value);
    }
}
