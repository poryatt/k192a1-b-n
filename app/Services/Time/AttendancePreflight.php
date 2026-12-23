<?php

namespace App\Services\Time;

use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Services\People\EmployeeService;
use App\Support\Jalali;
use Carbon\CarbonImmutable;

/**
 * Read-only preflight for one attendance period.
 *
 * This is not a payroll calculation. It answers a narrower question: can a
 * later calculation step trust the imported attendance data, or is a human
 * correction still required?
 */
class AttendancePreflight
{
    public function __construct(
        private readonly CalendarSnapshotService $snapshots,
        private readonly EmployeeService $employees,
        private readonly WorkingDayCalculator $calculator,
    ) {}

    /**
     * @return array{
     *     status: 'blocked'|'warning'|'ready',
     *     can_proceed: bool,
     *     issues: list<array{severity: string, code: string, message: string}>,
     *     counts: array<string, int>
     * }
     */
    public function evaluate(PayPeriod $period): array
    {
        $startDate = $period->start_date->toDateString();
        $endDate = $period->end_date->toDateString();

        $snapshot = null;

        try {
            $snapshot = $this->snapshots->snapshotForPeriod($period);
        } catch (WorkweekNotConfigured) {
            $snapshot = null;
        }

        $activeBatches = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->whereNull('voided_at');

        $latestBatch = (clone $activeBatches)->orderByDesc('id')->first();
        $latestRejected = (int) ($latestBatch?->rejected_rows ?? 0);
        $rejectedRowsTotal = (int) (clone $activeBatches)->sum('rejected_rows');
        $batchCount = (clone $activeBatches)->count();
        $voidedBatchCount = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->whereNotNull('voided_at')
            ->count();

        $pendingPunches = AttendancePunch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->where('status', 'pending')
            ->whereIn('attendance_import_batch_id', (clone $activeBatches)->select('id'))
            ->count();

        $dayCount = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->count();

        $incompleteDays = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->where('status', 'incomplete')
            ->count();

        $correctedDays = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->where('source', 'corrected')
            ->count();

        $employeesWithDays = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->distinct()
            ->pluck('employee_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        $activeEmployees = Employee::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('status', 'active')
            ->whereDate('hire_date', '<=', $endDate)
            ->where(function ($query) use ($startDate): void {
                $query->whereNull('termination_date')
                    ->orWhereDate('termination_date', '>=', $startDate);
            })
            ->orderBy('id')
            ->get(['id', 'employee_no', 'status', 'hire_date', 'termination_date']);

        $expectedWorkingDays = $snapshot !== null
            ? $this->calculator->workingDaysBetweenIn(
                $snapshot,
                CarbonImmutable::parse($startDate),
                CarbonImmutable::parse($endDate),
            )
            : 0;
        $syntheticHolidays = 0;
        $leaveWorkingDays = 0;
        $employeesWithoutDays = 0;

        if ($snapshot !== null) {
            foreach ($snapshot['holidays'] as $holiday) {
                if (($holiday['is_synthetic'] ?? false) === true) {
                    $syntheticHolidays++;
                }
            }
        }

        foreach ($activeEmployees as $employee) {
            $windowStart = $startDate;
            $hireDate = $employee->hire_date?->format('Y-m-d');

            if ($hireDate !== null && $hireDate > $windowStart) {
                $windowStart = $hireDate;
            }

            $windowEnd = $endDate;
            $terminationDate = $employee->termination_date?->format('Y-m-d');

            if ($terminationDate !== null && $terminationDate < $windowEnd) {
                $windowEnd = $terminationDate;
            }

            $leaveDates = [];

            if ($snapshot !== null && $windowStart <= $windowEnd) {
                $leaveDates = $this->snapshots->approvedLeaveDatesForPeriod(
                    $period,
                    (int) $employee->id,
                    CarbonImmutable::parse($windowStart),
                    CarbonImmutable::parse($windowEnd),
                    $snapshot,
                );
            }

            $leaveWorkingDays += count($leaveDates);

            if (in_array((int) $employee->id, $employeesWithDays, true)) {
                continue;
            }

            $exempt = false;

            if ($snapshot !== null && $windowStart <= $windowEnd) {
                $expectedDates = $this->snapshots->expectedWorkingDates(
                    $snapshot,
                    CarbonImmutable::parse($windowStart),
                    CarbonImmutable::parse($windowEnd),
                );

                if ($expectedDates === []) {
                    $exempt = true;
                } else {
                    $leaveSet = array_fill_keys($leaveDates, true);
                    $exempt = true;

                    foreach ($expectedDates as $expectedDate) {
                        if (! isset($leaveSet[$expectedDate])) {
                            $exempt = false;

                            break;
                        }
                    }
                }
            }

            if (! $exempt) {
                $employeesWithoutDays++;
            }
        }

        $issues = [];
        $hasBlocking = false;
        $hasWarning = false;

        if ($snapshot === null) {
            $issues[] = $this->issue(
                'blocking',
                'calendar_not_configured',
                WorkweekNotConfigured::forCompany((int) $period->company_id)->getMessage(),
            );
            $hasBlocking = true;
        }

        if ($rejectedRowsTotal > 0) {
            $issues[] = $this->issue(
                'blocking',
                'import_rows_rejected',
                Jalali::toPersianDigits((string) $rejectedRowsTotal)
                    .' ردیف ردشده در فایل‌های فعال این دوره وجود دارد؛ ابتدا فایل اصلاح‌شده را وارد کنید.',
            );
            $hasBlocking = true;
        }

        if ($pendingPunches > 0) {
            $issues[] = $this->issue(
                'blocking',
                'pending_punches',
                Jalali::toPersianDigits((string) $pendingPunches).' تردد بدون کارمند شناسایی‌شده در صف اصلاح است.',
            );
            $hasBlocking = true;
        }

        if ($dayCount === 0) {
            $issues[] = $this->issue(
                'blocking',
                'no_attendance',
                'هیچ روز کارکردی برای این دوره ثبت نشده است.',
            );
            $hasBlocking = true;
        }

        if ($incompleteDays > 0) {
            $issues[] = $this->issue(
                'warning',
                'incomplete_days',
                Jalali::toPersianDigits((string) $incompleteDays).' روز کارکرد ورود یا خروج کامل ندارد.',
            );
            $hasWarning = true;
        }

        if ($employeesWithoutDays > 0) {
            $issues[] = $this->issue(
                'warning',
                'employees_without_days',
                Jalali::toPersianDigits((string) $employeesWithoutDays).' کارمند فعال برای این دوره هیچ روز کارکردی ندارد.',
            );
            $hasWarning = true;
        }

        return [
            'status' => $hasBlocking ? 'blocked' : ($hasWarning ? 'warning' : 'ready'),
            'can_proceed' => ! $hasBlocking,
            'issues' => $issues,
            'counts' => [
                'batches' => $batchCount,
                'voided_batches' => $voidedBatchCount,
                'latest_rejected_rows' => $latestRejected,
                'rejected_rows_total' => $rejectedRowsTotal,
                'pending_punches' => $pendingPunches,
                'attendance_days' => $dayCount,
                'incomplete_days' => $incompleteDays,
                'corrected_days' => $correctedDays,
                'active_employees' => $activeEmployees->count(),
                'employees_without_days' => $employeesWithoutDays,
                'expected_working_days' => $expectedWorkingDays,
                'leave_working_days' => $leaveWorkingDays,
                'calendar_configured' => $snapshot !== null ? 1 : 0,
                'synthetic_holidays' => $syntheticHolidays,
            ],
        ];
    }

    /**
     * @return array{severity: string, code: string, message: string}
     */
    private function issue(string $severity, string $code, string $message): array
    {
        return [
            'severity' => $severity,
            'code' => $code,
            'message' => $message,
        ];
    }
}
