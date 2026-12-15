<?php

namespace App\Exceptions\Rules;

use App\Support\Jalali;
use Carbon\CarbonImmutable;
use RuntimeException;

final class MissingRulePack extends RuntimeException
{
    public static function forDate(?int $companyId, string $date): self
    {
        $label = Jalali::date(CarbonImmutable::parse($date)) ?? $date;
        $scope = $companyId === null ? 'عمومی' : 'شرکت';

        return new self("بستهٔ قواعد {$scope} مؤثر برای تاریخ {$label} یافت نشد.");
    }
}
