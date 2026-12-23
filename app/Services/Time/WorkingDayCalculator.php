<?php

namespace App\Services\Time;

use App\Exceptions\Time\InvalidWorkingDayRange;
use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\Company;
use App\Models\Holiday;
use App\Models\WorkweekDay;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Counts company working days from the configured workweek and holidays.
 *
 * No hours-per-day and no legal multipliers live here. Those belong to the
 * effective-dated rule packs (W1-RULES-01), so this service never invents a
 * labour rule. Comparisons use canonical dates; Jalali is presentation only.
 */
class WorkingDayCalculator
{
    private const MAX_RANGE_DAYS = 366;

    public function isWorkingDay(Company $company, CarbonInterface $date): bool
    {
        return $this->isWorkingDayIn($this->calendar($company), $date);
    }

    public function workingDaysBetween(Company $company, CarbonInterface $from, CarbonInterface $to): int
    {
        $start = CarbonImmutable::instance($from)->startOfDay();
        $end = CarbonImmutable::instance($to)->startOfDay();
        $this->assertValidRange($start, $end);

        return $this->countWorkingDaysIn($this->calendar($company), $start, $end);
    }

    /**
     * @return array{
     *     version: int,
     *     workweek: list<bool>,
     *     holidays: list<array{date: string, title_fa: string, is_synthetic: bool, source_reference: ?string}>
     * }
     */
    public function calendar(Company $company): array
    {
        $workweek = $this->workweek($company);

        $holidays = Holiday::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('holiday_date')
            ->orderBy('id')
            ->get(['holiday_date', 'title_fa', 'is_synthetic', 'source_reference'])
            ->map(static fn (Holiday $holiday): array => [
                'date' => $holiday->holiday_date->toDateString(),
                'title_fa' => (string) $holiday->title_fa,
                'is_synthetic' => (bool) $holiday->is_synthetic,
                'source_reference' => $holiday->source_reference === null
                    ? null
                    : (string) $holiday->source_reference,
            ])
            ->values()
            ->all();

        return [
            'version' => 1,
            'workweek' => $workweek,
            'holidays' => $holidays,
        ];
    }

    /**
     * @param  array<string, mixed>  $calendar
     */
    public function checksum(array $calendar): string
    {
        $canonical = $this->sortKeysRecursive($calendar);

        return hash('sha256', json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');
    }

    /**
     * @param  array<string, mixed>  $calendar
     */
    public function isWorkingDayIn(array $calendar, CarbonInterface $date): bool
    {
        $day = CarbonImmutable::instance($date)->startOfDay();

        if (! $this->workweekIsWorking($calendar, $day)) {
            return false;
        }

        return ! isset($this->holidayDateSet($calendar)[$day->toDateString()]);
    }

    /**
     * @param  array<string, mixed>  $calendar
     */
    public function workingDaysBetweenIn(array $calendar, CarbonInterface $from, CarbonInterface $to): int
    {
        $start = CarbonImmutable::instance($from)->startOfDay();
        $end = CarbonImmutable::instance($to)->startOfDay();
        $this->assertValidRange($start, $end);

        return $this->countWorkingDaysIn($calendar, $start, $end);
    }

    private function persianWeekday(CarbonInterface $date): int
    {
        // Carbon: 0 = Sunday … 6 = Saturday → Persian: 0 = Saturday … 6 = Friday.
        return ((int) $date->dayOfWeek + 1) % 7;
    }

    /**
     * @return list<bool>
     */
    private function workweek(Company $company): array
    {
        $rows = WorkweekDay::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->get(['weekday', 'is_working']);

        if ($rows->count() !== 7) {
            throw WorkweekNotConfigured::forCompany($company->id);
        }

        $config = [];

        foreach ($rows as $row) {
            $weekday = (int) $row->weekday;

            if ($weekday < 0 || $weekday > 6 || array_key_exists($weekday, $config)) {
                throw WorkweekNotConfigured::forCompany($company->id);
            }

            $config[$weekday] = (bool) $row->is_working;
        }

        if (count($config) !== 7 || ! in_array(true, $config, true)) {
            throw WorkweekNotConfigured::forCompany($company->id);
        }

        ksort($config);

        return array_values($config);
    }

    private function assertValidRange(CarbonInterface $start, CarbonInterface $end): void
    {
        if ($start->greaterThan($end)) {
            throw InvalidWorkingDayRange::reversed();
        }

        if ((int) $start->diffInDays($end) >= self::MAX_RANGE_DAYS) {
            throw InvalidWorkingDayRange::tooLong();
        }
    }

    /**
     * @param  array<string, mixed>  $calendar
     */
    private function workweekIsWorking(array $calendar, CarbonInterface $date): bool
    {
        $workweek = $calendar['workweek'] ?? [];

        if (! is_array($workweek)) {
            return false;
        }

        return (bool) ($workweek[$this->persianWeekday($date)] ?? false);
    }

    /**
     * @param  array<string, mixed>  $calendar
     * @return array<string, true>
     */
    private function holidayDateSet(array $calendar): array
    {
        $set = [];
        $holidays = $calendar['holidays'] ?? [];

        if (! is_array($holidays)) {
            return $set;
        }

        foreach ($holidays as $holiday) {
            if (is_array($holiday) && isset($holiday['date']) && is_string($holiday['date'])) {
                $set[$holiday['date']] = true;
            }
        }

        return $set;
    }

    /**
     * @param  array<string, mixed>  $calendar
     */
    private function countWorkingDaysIn(array $calendar, CarbonImmutable $start, CarbonImmutable $end): int
    {
        $holidays = $this->holidayDateSet($calendar);
        $count = 0;
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            if ($this->workweekIsWorking($calendar, $cursor) && ! isset($holidays[$cursor->toDateString()])) {
                $count++;
            }

            $cursor = $cursor->addDay();
        }

        return $count;
    }

    private function sortKeysRecursive(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => $this->sortKeysRecursive($item), $value);
        }

        ksort($value);

        foreach ($value as $key => $item) {
            $value[$key] = $this->sortKeysRecursive($item);
        }

        return $value;
    }
}
