<?php

namespace App\Exceptions\Time;

use RuntimeException;

final class InvalidWorkingDayRange extends RuntimeException
{
    public static function reversed(): self
    {
        return new self('تاریخ شروع بازه نمی‌تواند بعد از تاریخ پایان آن باشد.');
    }

    public static function tooLong(): self
    {
        return new self('بازهٔ محاسبهٔ روزهای کاری نمی‌تواند بیش از ۳۶۶ روز باشد.');
    }
}
