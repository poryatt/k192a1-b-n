<?php

namespace App\Exceptions\Payroll;

use RuntimeException;

/**
 * A line amount is negative or too large to be represented safely as an
 * integer Rial value.
 */
final class PayrollAmountOutOfRange extends RuntimeException
{
    public static function forAmount(string $amount): self
    {
        return new self("مبلغ «{$amount}» ریال خارج از بازهٔ مجاز محاسبه است.");
    }
}
