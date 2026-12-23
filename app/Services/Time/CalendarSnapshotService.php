<?php

namespace App\Services\Time;

use App\Exceptions\Time\InvalidWorkingDayRange;
use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\PayPeriod;
use App\Models\PayrollRun;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

final class CalendarSnapshotService
{
    private const MAX_RANGE_DAYS = 366;

    public function __construct(private readonly WorkingDayCalculator $calculator) {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(Company $company): array
    {
        $calendar = $this->calculator->calendar($company);
        $syntheticOnly = true;

        foreach ($calendar['holidays'] as $holiday) {
            if (! $holiday['is_synthetic']) {
                $syntheticOnly = false;

                break;
            }
        }

        return array_merge($calendar, [
            'company_id' => (int) $company->id,
            'captured_on' => now()->toDateString(),
            'synthetic_only' => $syntheticOnly,
            'checksum' => $this->calculator->checksum($calendar),
        ]);
    }

    public function assertNoLockedPayrollRun(PayPeriod $period): void
    {
        $exists = PayrollRun::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->where('status', 'locked')
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'period' => 'برای این دورهٔ کارکرد، دورهٔ حقوق قفل‌شده وجود دارد و تغییر کارکرد یا مرخصی مجاز نیست.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshotForPeriod(PayPeriod $period): array
    {
        $stored = $this->decodeStoredSnapshot($period);

        if ($stored !== null) {
            return $stored;
        }

        return $this->snapshot($this->companyForPeriod($period));
    }

    /**
     * @return array<string, mixed>
     */
    public function ensurePeriodSnapshot(PayPeriod $period): array
    {
        $stored = $this->decodeStoredSnapshot($period);

        if ($stored !== null) {
            return $stored;
        }

        $snapshot = $this->snapshot($this->companyForPeriod($period));
        $workingDays = $this->calculator->workingDaysBetweenIn(
            $snapshot,
            $this->date($period->start_date),
            $this->date($period->end_date),
        );

        PayPeriod::withoutGlobalScopes()
            ->whereKey($period->id)
            ->where('company_id', $period->company_id)
            ->update([
                'calendar_snapshot_json' => $this->encodeSnapshot($snapshot),
                'working_days' => $workingDays,
            ]);

        $period->refresh();

        return $snapshot;
    }

    public function workingDaysForPeriod(PayPeriod $period): ?int
    {
        $stored = $period->getAttribute('working_days');

        if ($stored !== null && $stored !== '') {
            return (int) $stored;
        }

        try {
            $snapshot = $this->snapshotForPeriod($period);
        } catch (WorkweekNotConfigured) {
            return null;
        }

        try {
            return $this->calculator->workingDaysBetweenIn(
                $snapshot,
                $this->date($period->start_date),
                $this->date($period->end_date),
            );
        } catch (InvalidWorkingDayRange) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return list<string>
     */
    public function expectedWorkingDates(array $snapshot, CarbonInterface $from, CarbonInterface $to): array
    {
        $start = CarbonImmutable::instance($from)->startOfDay();
        $end = CarbonImmutable::instance($to)->startOfDay();

        if ($start->greaterThan($end)) {
            throw InvalidWorkingDayRange::reversed();
        }

        if ((int) $start->diffInDays($end) >= self::MAX_RANGE_DAYS) {
            throw InvalidWorkingDayRange::tooLong();
        }

        $dates = [];
        $cursor = $start;

        while ($cursor->lessThanOrEqualTo($end)) {
            if ($this->calculator->isWorkingDayIn($snapshot, $cursor)) {
                $dates[] = $cursor->toDateString();
            }

            $cursor = $cursor->addDay();
        }

        return $dates;
    }

    /**
     * @param  array<string, mixed>|null  $snapshot
     * @return list<string>
     */
    public function approvedLeaveDatesForPeriod(
        PayPeriod $period,
        int $employeeId,
        ?CarbonInterface $from = null,
        ?CarbonInterface $to = null,
        ?array $snapshot = null,
    ): array {
        $snapshot ??= $this->snapshotForPeriod($period);

        $employee = Employee::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->find($employeeId);

        if ($employee === null) {
            return [];
        }

        $start = $period->start_date->toDateString();
        $end = $period->end_date->toDateString();

        if ($from !== null && $from->toDateString() > $start) {
            $start = $from->toDateString();
        }

        if ($to !== null && $to->toDateString() < $end) {
            $end = $to->toDateString();
        }

        $hireDate = $employee->hire_date?->format('Y-m-d');

        if ($hireDate !== null && $hireDate > $start) {
            $start = $hireDate;
        }

        $terminationDate = $employee->termination_date?->format('Y-m-d');

        if ($terminationDate !== null && $terminationDate < $end) {
            $end = $terminationDate;
        }

        if ($start > $end) {
            return [];
        }

        $rawDates = $this->approvedLeaveDates(
            (int) $period->company_id,
            $employeeId,
            CarbonImmutable::parse($start),
            CarbonImmutable::parse($end),
        );

        $dates = [];

        foreach ($rawDates as $date) {
            if ($this->calculator->isWorkingDayIn($snapshot, CarbonImmutable::parse($date))) {
                $dates[] = $date;
            }
        }

        sort($dates, SORT_STRING);

        return array_values(array_unique($dates));
    }

    /**
     * Raw union of calendar dates covered by approved leave entries in the range.
     *
     * @return list<string>
     */
    public function approvedLeaveDates(
        int $companyId,
        int $employeeId,
        CarbonInterface $from,
        CarbonInterface $to,
    ): array {
        $fromDate = CarbonImmutable::instance($from)->toDateString();
        $toDate = CarbonImmutable::instance($to)->toDateString();

        if ($fromDate > $toDate) {
            return [];
        }

        $entries = LeaveEntry::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('employee_id', $employeeId)
            ->where('status', LeaveEntry::APPROVED)
            ->whereDate('starts_on', '<=', $toDate)
            ->whereDate('ends_on', '>=', $fromDate)
            ->get(['starts_on', 'ends_on']);

        $dates = [];

        foreach ($entries as $entry) {
            $cursor = CarbonImmutable::parse($entry->starts_on->toDateString());
            $entryEnd = CarbonImmutable::parse($entry->ends_on->toDateString());

            if ($cursor->toDateString() < $fromDate) {
                $cursor = CarbonImmutable::parse($fromDate);
            }

            if ($entryEnd->toDateString() > $toDate) {
                $entryEnd = CarbonImmutable::parse($toDate);
            }

            while ($cursor->lessThanOrEqualTo($entryEnd)) {
                $dates[$cursor->toDateString()] = true;
                $cursor = $cursor->addDay();
            }
        }

        $result = array_keys($dates);
        sort($result, SORT_STRING);

        return $result;
    }

    private function companyForPeriod(PayPeriod $period): Company
    {
        return Company::query()->findOrFail($period->company_id);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function decodeStoredSnapshot(PayPeriod $period): ?array
    {
        $raw = $period->getAttribute('calendar_snapshot_json');

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return null;
        }

        if (($decoded['version'] ?? null) !== 1) {
            return null;
        }

        $workweekRaw = $decoded['workweek'] ?? null;

        if (! is_array($workweekRaw) || count($workweekRaw) !== 7) {
            return null;
        }

        $workweek = [];

        for ($i = 0; $i < 7; $i++) {
            if (! array_key_exists($i, $workweekRaw) || ! is_bool($workweekRaw[$i])) {
                return null;
            }

            $workweek[] = $workweekRaw[$i];
        }

        $holidaysRaw = $decoded['holidays'] ?? null;

        if (! is_array($holidaysRaw) || ! array_is_list($holidaysRaw)) {
            return null;
        }

        $holidays = [];

        foreach ($holidaysRaw as $holiday) {
            if (! is_array($holiday)) {
                return null;
            }

            if (! isset($holiday['date'], $holiday['title_fa']) || ! array_key_exists('is_synthetic', $holiday)) {
                return null;
            }

            if (! is_string($holiday['date']) || ! is_string($holiday['title_fa']) || ! is_bool($holiday['is_synthetic'])) {
                return null;
            }

            $reference = $holiday['source_reference'] ?? null;

            if ($reference !== null && ! is_string($reference)) {
                return null;
            }

            $holidays[] = [
                'date' => $holiday['date'],
                'title_fa' => $holiday['title_fa'],
                'is_synthetic' => $holiday['is_synthetic'],
                'source_reference' => $reference,
            ];
        }

        $calendar = [
            'version' => 1,
            'workweek' => $workweek,
            'holidays' => $holidays,
        ];
        $checksum = $decoded['checksum'] ?? null;

        if (! is_string($checksum) || $checksum !== $this->calculator->checksum($calendar)) {
            return null;
        }

        if (! isset($decoded['company_id']) || (int) $decoded['company_id'] !== (int) $period->company_id) {
            return null;
        }

        if (! isset($decoded['captured_on']) || ! is_string($decoded['captured_on'])) {
            return null;
        }

        if (! array_key_exists('synthetic_only', $decoded) || ! is_bool($decoded['synthetic_only'])) {
            return null;
        }

        return array_merge($calendar, [
            'company_id' => (int) $decoded['company_id'],
            'captured_on' => $decoded['captured_on'],
            'synthetic_only' => $decoded['synthetic_only'],
            'checksum' => $checksum,
        ]);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function encodeSnapshot(array $snapshot): string
    {
        return json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    private function date(CarbonInterface $value): CarbonImmutable
    {
        return CarbonImmutable::instance($value)->startOfDay();
    }
}
