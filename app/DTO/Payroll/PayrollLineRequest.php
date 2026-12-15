<?php

namespace App\DTO\Payroll;

use App\Models\PayrollItemLine;
use InvalidArgumentException;

/**
 * One requested calculation line.
 *
 * The rule key is supplied by the caller and resolved from the pack; no rule
 * key is hard-coded in the engine. Quantity is a decimal string with at most
 * six fractional digits, so no float ever enters the calculation.
 */
final class PayrollLineRequest
{
    public function __construct(
        public readonly string $ruleKey,
        public readonly string $category,
        public readonly string $quantity = '1',
        public readonly array $basis = [],
        public readonly int $sortOrder = 0,
    ) {
        if ($this->ruleKey === '') {
            throw new InvalidArgumentException('کلید قاعده برای ردیف محاسبه الزامی است.');
        }

        if (! in_array($this->category, PayrollItemLine::CATEGORIES, true)) {
            throw new InvalidArgumentException("دستهٔ ردیف «{$this->category}» معتبر نیست.");
        }

        if (preg_match('/^(0|[1-9]\d*)(\.\d{1,6})?$/', $this->quantity) !== 1) {
            throw new InvalidArgumentException(
                "ضریب ردیف «{$this->quantity}» باید عددی نامنفی با حداکثر شش رقم اعشار باشد.",
            );
        }

        if ($this->sortOrder < 0) {
            throw new InvalidArgumentException('ترتیب ردیف نمی‌تواند منفی باشد.');
        }
    }
}
