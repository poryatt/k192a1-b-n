<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Hekmatinasser\Verta\Verta;
use InvalidArgumentException;

final class Jalali
{
    /**
     * Persian month names, indexed by the Jalali month number.
     *
     * @var array<int, string>
     */
    public const MONTHS = [
        1 => 'فروردین',
        2 => 'اردیبهشت',
        3 => 'خرداد',
        4 => 'تیر',
        5 => 'مرداد',
        6 => 'شهریور',
        7 => 'مهر',
        8 => 'آبان',
        9 => 'آذر',
        10 => 'دی',
        11 => 'بهمن',
        12 => 'اسفند',
    ];

    public static function date(?CarbonInterface $date): ?string
    {
        if ($date === null) {
            return null;
        }

        return Verta::instance($date)->format('Y/m/d');
    }

    public static function dateTime(?CarbonInterface $date, ?string $timezone = null): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($timezone !== null) {
            $date = CarbonImmutable::instance($date)->setTimezone($timezone);
        }

        return Verta::instance($date)->format('Y/m/d H:i');
    }

    public static function time(?CarbonInterface $date, ?string $timezone = null): ?string
    {
        if ($date === null) {
            return null;
        }

        if ($timezone !== null) {
            $date = CarbonImmutable::instance($date)->setTimezone($timezone);
        }

        return $date->format('H:i');
    }

    /**
     * Return the Gregorian start/end dates and day count of a Jalali month.
     *
     * The month length is derived from the calendar library, never hard-coded.
     * This keeps 29/30/31-day months and leap years correct when a period is
     * created.
     *
     * @return array{0: string, 1: string, 2: int}
     */
    public static function monthBounds(int $year, int $month): array
    {
        if (! Verta::isValidDate($year, $month, 1)) {
            throw new InvalidArgumentException('سال یا ماه شمسی معتبر نیست.');
        }

        $start = Verta::createJalaliDate($year, $month, 1)->toCarbon()->toDateString();
        $nextYear = $month === 12 ? $year + 1 : $year;
        $nextMonth = $month === 12 ? 1 : $month + 1;
        $nextStart = Verta::createJalaliDate($nextYear, $nextMonth, 1)->toCarbon()->toDateString();

        $startDate = CarbonImmutable::parse($start);
        $endDate = CarbonImmutable::parse($nextStart)->subDay();

        return [
            $startDate->toDateString(),
            $endDate->toDateString(),
            (int) $startDate->diffInDays($endDate) + 1,
        ];
    }

    /**
     * Parse a Jalali date from an import file (for example 1405/09/01).
     * Persian and Arabic-Indic digits are accepted. Gregorian input is not.
     */
    public static function parseDate(string $value): ?CarbonImmutable
    {
        $normalized = trim(str_replace(['-', '.'], '/', self::toLatinDigits($value)));

        if (preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $normalized, $matches) !== 1) {
            return null;
        }

        $year = (int) $matches[1];
        $month = (int) $matches[2];
        $day = (int) $matches[3];

        if (! Verta::isValidDate($year, $month, $day)) {
            return null;
        }

        return CarbonImmutable::parse(
            Verta::createJalaliDate($year, $month, $day)->toCarbon()->toDateString()
        );
    }

    public static function toLatinDigits(string $value): string
    {
        return strtr($value, [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);
    }

    public static function monthName(int $month): string
    {
        return self::MONTHS[$month] ?? (string) $month;
    }

    public static function monthLabel(int $year, int $month): string
    {
        return self::monthName($month).' '.self::toPersianDigits((string) $year);
    }

    public static function toPersianDigits(string $value): string
    {
        return strtr($value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }
}
