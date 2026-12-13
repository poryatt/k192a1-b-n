<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Hekmatinasser\Verta\Verta;

final class Jalali
{
    public static function date(?CarbonInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return Verta::instance($date)->format('Y/m/d');
    }

    public static function dateTime(?CarbonInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return Verta::instance($date)->format('Y/m/d H:i');
    }
}
