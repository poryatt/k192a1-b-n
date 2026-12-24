<?php

namespace App\Exceptions\Payroll;

use RuntimeException;

/**
 * The requested run lifecycle transition is not allowed from the current
 * status.
 */
final class InvalidPayrollTransition extends RuntimeException
{
    public static function forStatus(string $from, string $to): self
    {
        return new self("تغییر وضعیت دورهٔ حقوق از «{$from}» به «{$to}» مجاز نیست.");
    }
}
