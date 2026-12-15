<?php

namespace App\Exceptions\Time;

use RuntimeException;

final class WorkweekNotConfigured extends RuntimeException
{
    public static function forCompany(int $companyId): self
    {
        return new self(
            "هفتهٔ کاری شرکت (شناسه {$companyId}) تنظیم نشده است یا هیچ روز کاری ندارد؛ ابتدا «تنظیم هفتهٔ کاری» را کامل کنید."
        );
    }
}
