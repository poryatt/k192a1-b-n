<?php

namespace App\Exceptions\Payroll;

use RuntimeException;

/**
 * The calculated lines and the stored totals disagree. This is a programming
 * error: a result is never persisted in this state.
 */
final class PayrollInvariantViolation extends RuntimeException
{
    public static function forTotal(string $label, int $expected, int $actual): self
    {
        return new self(
            "ناسازگاری در {$label}: انتظار {$expected} ریال، مقدار ثبت‌شده {$actual} ریال.",
        );
    }

    public static function forNet(int $gross, int $deductions, int $net): self
    {
        return new self(
            "ناسازگاری در خالص: درآمد {$gross} ریال منهای کسور {$deductions} ریال برابر خالص {$net} ریال نیست.",
        );
    }
}
