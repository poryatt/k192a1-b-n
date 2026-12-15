<?php

namespace App\Exceptions\Payroll;

use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use RuntimeException;

/**
 * A locked (or voided) payroll run is a financial record: it is never edited
 * or deleted. Corrections create a superseding run.
 */
final class LockedPayrollRunImmutable extends RuntimeException
{
    public static function forRun(PayrollRun $run): self
    {
        return new self(
            "دورهٔ حقوق شمارهٔ {$run->id} در وضعیت «{$run->status}» قفل است و قابل تغییر یا حذف نیست.",
        );
    }

    public static function forItem(PayrollItem $item): self
    {
        return new self(
            "آیتم حقوق شمارهٔ {$item->id} به دورهٔ قفل‌شده تعلق دارد و قابل تغییر یا حذف نیست.",
        );
    }

    public static function forLine(PayrollItemLine $line): self
    {
        return new self(
            "ردیف محاسبهٔ شمارهٔ {$line->id} به دورهٔ قفل‌شده تعلق دارد و قابل تغییر یا حذف نیست.",
        );
    }
}
