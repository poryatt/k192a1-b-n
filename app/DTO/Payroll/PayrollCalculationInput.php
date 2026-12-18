<?php

namespace App\DTO\Payroll;

use InvalidArgumentException;

/**
 * Immutable input of one employee calculation.
 *
 * The caller loads the pack (with its values) and the basis snapshot; the
 * calculator performs no Eloquent queries.
 */
final class PayrollCalculationInput
{
    /**
     * @param  array<string, mixed>  $basis
     * @param  list<PayrollLineRequest>  $lines
     */
    public function __construct(
        public readonly int $employeeId,
        public readonly array $basis,
        public readonly array $lines,
        public readonly int $packId,
    ) {
        if ($this->employeeId <= 0) {
            throw new InvalidArgumentException('شناسهٔ کارمند برای محاسبه معتبر نیست.');
        }

        if ($this->packId <= 0) {
            throw new InvalidArgumentException('شناسهٔ بستهٔ قواعد برای محاسبه معتبر نیست.');
        }
    }
}
