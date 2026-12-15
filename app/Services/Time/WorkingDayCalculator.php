<?php

namespace App\Services\Time;

use App\Exceptions\Time\InvalidWorkingDayRange;
use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\Company;
use App\Models\Holiday;
use App\Models\WorkweekDay;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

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
        $day = CarbonImmutable::instance($date)->startOfDay();
        $workweek = $this->workweek($company);

        if (! ($workweek[$this->persianWeekday($day)] ?? false)) {
            return false;
        }

        return ! $this->holidayDates($company, $day->toDateString(), $day->toDateString())
            ->contains($day->toDateString());
    }

    public function workingDaysBetween(Company $company, CarbonInterface $from, CarbonInterface $to): int
    {
        $start = CarbonImmutable::instance($from)->startOfDay();
        $end = CarbonImmutable::instance($to)->startOfDay();

        if ($start->greaterThan($end)) {
            throw InvalidWorkingDayRange::reversed();
        }

        if ((int) $start->diffInDays($end) >= self::MAX_RANGE_DAYS) {
            throw InvalidWorkingDayRange::tooLong();
        }

        $workweek = $this->workweek($company);
        $holidays = $this->holidayDates($company, $start->toDateString(), $end->toDateString());

        $count = 0;
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            $isWorking = $workweek[$this->persianWeekday($cursor)] ?? false;

            if ($isWorking && ! $holidays->contains($cursor->toDateString())) {
                $count++;
            }

            $cursor = $cursor->addDay();
        }

        return $count;
    }

    private function persianWeekday(CarbonInterface $date): int
    {
        // Carbon: 0 = Sunday … 6 = Saturday → Persian: 0 = Saturday … 6 = Friday.
        return ((int) $date->dayOfWeek + 1) % 7;
    }

    /**
     * @return array<int, bool> weekday => is_working
     */
    private function workweek(Company $company): array
    {
        /** @var array<int, bool> $config */
        $config = WorkweekDay::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->pluck('is_working', 'weekday')
            ->map(static fn ($isWorking): bool => (bool) $isWorking)
            ->all();

        if ($config === [] || ! in_array(true, $config, true)) {
            throw WorkweekNotConfigured::forCompany($company->id);
        }

        return $config;
    }

    /**
     * @return Collection<int, string>
     */
    private function holidayDates(Company $company, string $from, string $to): Collection
    {
        return Holiday::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereDate('holiday_date', '>=', $from)
            ->whereDate('holiday_date', '<=', $to)
            ->get(['holiday_date'])
            ->map(static fn (Holiday $holiday): string => $holiday->holiday_date->toDateString())
            ->values();
    }
}
