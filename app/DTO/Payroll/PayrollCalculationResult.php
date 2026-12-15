<?php

namespace App\DTO\Payroll;

use App\Exceptions\Payroll\PayrollAmountOutOfRange;
use App\Exceptions\Payroll\PayrollInvariantViolation;

/**
 * Calculated totals and lines for one employee.
 *
 * The constructor verifies the invariants so an inconsistent result can never
 * be persisted:
 *   gross = sum(earning), deductions = sum(deduction),
 *   net = gross - deductions, employer_cost = sum(employer_cost).
 */
final class PayrollCalculationResult
{
    /**
     * @param  list<PayrollLineResult>  $lines
     */
    public function __construct(
        public readonly int $employeeId,
        public readonly array $lines,
        public readonly int $grossRial,
        public readonly int $deductionRial,
        public readonly int $netRial,
        public readonly int $employerCostRial,
        public readonly string $checksum,
    ) {
        $this->assertInvariants();
    }

    /**
     * @param  list<PayrollLineResult>  $lines
     */
    public static function fromLines(int $employeeId, array $lines): self
    {
        $sorted = $lines;

        usort(
            $sorted,
            static fn (PayrollLineResult $a, PayrollLineResult $b): int => $a->canonical() <=> $b->canonical(),
        );

        $gross = 0;
        $deduction = 0;
        $employerCost = 0;

        foreach ($sorted as $line) {
            match ($line->category) {
                'earning' => $gross = self::add($gross, $line->amountRial),
                'deduction' => $deduction = self::add($deduction, $line->amountRial),
                'employer_cost' => $employerCost = self::add($employerCost, $line->amountRial),
            };
        }

        return new self(
            employeeId: $employeeId,
            lines: $sorted,
            grossRial: $gross,
            deductionRial: $deduction,
            netRial: $gross - $deduction,
            employerCostRial: $employerCost,
            checksum: self::computeChecksum($sorted),
        );
    }

    /**
     * @param  list<PayrollLineResult>  $lines
     */
    public static function computeChecksum(array $lines): string
    {
        $canonical = array_map(
            static fn (PayrollLineResult $line): array => $line->canonical(),
            $lines,
        );

        usort($canonical, static fn (array $a, array $b): int => $a <=> $b);

        return hash(
            'sha256',
            json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    private function assertInvariants(): void
    {
        $gross = 0;
        $deduction = 0;
        $employerCost = 0;

        foreach ($this->lines as $line) {
            match ($line->category) {
                'earning' => $gross = self::add($gross, $line->amountRial),
                'deduction' => $deduction = self::add($deduction, $line->amountRial),
                'employer_cost' => $employerCost = self::add($employerCost, $line->amountRial),
            };
        }

        if ($this->grossRial !== $gross) {
            throw PayrollInvariantViolation::forTotal('جمع درآمد', $gross, $this->grossRial);
        }

        if ($this->deductionRial !== $deduction) {
            throw PayrollInvariantViolation::forTotal('جمع کسور', $deduction, $this->deductionRial);
        }

        if ($this->employerCostRial !== $employerCost) {
            throw PayrollInvariantViolation::forTotal('هزینهٔ کارفرما', $employerCost, $this->employerCostRial);
        }

        if ($this->netRial !== $this->grossRial - $this->deductionRial) {
            throw PayrollInvariantViolation::forNet(
                $this->grossRial,
                $this->deductionRial,
                $this->netRial,
            );
        }
    }

    private static function add(int $total, int $amount): int
    {
        if ($amount > PHP_INT_MAX - $total) {
            throw PayrollAmountOutOfRange::forAmount((string) $amount);
        }

        return $total + $amount;
    }
}
