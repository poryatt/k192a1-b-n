<?php

namespace App\Support;

/**
 * Shared digit normalization for Persian/Arabic-Indic input.
 */
final class Digits
{
    public static function toLatin(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    /**
     * Convert Persian/Arabic digits and drop whitespace/dashes.
     */
    public static function compact(string $value): string
    {
        $latin = self::toLatin(trim($value));

        return preg_replace('/[\s\-]+/u', '', $latin) ?? '';
    }

    /**
     * Keep only Latin digits (used for hashing/format-insensitive comparisons).
     */
    public static function only(string $value): string
    {
        return preg_replace('/\D/', '', self::toLatin($value)) ?? '';
    }
}
