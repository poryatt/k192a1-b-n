<?php

namespace App\Exceptions\Rules;

use App\Support\Jalali;
use Carbon\CarbonImmutable;
use RuntimeException;

final class AmbiguousRulePack extends RuntimeException
{
    public static function forDate(?int $companyId, string $date, int $count): self
    {
        $label = Jalali::date(CarbonImmutable::parse($date)) ?? $date;
        $scope = $companyId === null ? 'عمومی' : 'شرکت';

        return new self("برای تاریخ {$label}، {$count} بستهٔ قواعد {$scope} هم‌زمان مؤثر است؛ دامنهٔ اعتبار باید اصلاح شود.");
    }
}
