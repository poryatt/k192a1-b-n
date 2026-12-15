<?php

namespace App\Exceptions\Payroll;

use RuntimeException;

/**
 * A rule value exists but its type cannot produce a Rial amount (bool, string,
 * date or json). The engine never guesses a conversion.
 */
final class InvalidPayrollRuleValue extends RuntimeException
{
    public static function forType(string $key, string $type): self
    {
        return new self(
            "نوع مقدار قاعدهٔ «{$key}» ({$type}) برای محاسبهٔ ریالی پشتیبانی نمی‌شود.",
        );
    }
}
