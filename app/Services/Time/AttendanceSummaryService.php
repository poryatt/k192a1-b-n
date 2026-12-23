<?php

namespace App\Services\Time;

use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\PayPeriod;
use Carbon\CarbonImmutable;

final class AttendanceSummaryService
{
    public function __construct(private readonly CalendarSnapshotService $snapshots) {}

    /**
     * @return array{
     *     period_id: int,
     *     calendar_status: 'configured'|'unconfigured',
     *     calendar_checksum: ?string,
     *     synthetic_holidays: int,
     *     employees: list<array<string, mixed>>,
     *     totals: array<string, int>
     * }
     */
    public function forPeriod(PayPeriod $period): array
    {
        $periodStart = $period->start_date->toDateString();
        $periodEnd = $period->end_date->toDateString();
        $snapshot = null;

        try {
            $snapshot = $this->snapshots->snapshotForPeriod($period);
        } catch (WorkweekNotConfigured) {
            $snapshot = null;
        }

        $syntheticHolidays = 0;

        if ($snapshot !== null) {
            foreach ($snapshot['holidays'] as $holiday) {
                if (($holiday['is_synthetic'] ?? false) === true) {
                    $syntheticHolidays++;
                }
            }
        }

        $activeBatchIds = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereNull('voided_at')
            ->select('id');

        $daysByEmployee = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereDate('work_date', '>=', $periodStart)
            ->whereDate('work_date', '<=', $periodEnd)
            ->get(['employee_id', 'work_date', 'status', 'source'])
            ->groupBy('employee_id');

        $pendingByEmployee = AttendancePunch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('status', 'pending')
            ->whereDate('work_date', '>=', $periodStart)
            ->whereDate('work_date', '<=', $periodEnd)
            ->whereIn('attendance_import_batch_id', $activeBatchIds)
            ->get(['employee_id'])
            ->countBy(fn (AttendancePunch $punch): string => (string) ($punch->employee_id ?? '0'));

        $allPendingPunches = (int) $pendingByEmployee->sum();
        $rejectedRows = (int) AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->whereNull('voided_at')
            ->sum('rejected_rows');

        $employees = Employee::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('status', 'active')
            ->whereDate('hire_date', '<=', $periodEnd)
            ->where(function ($query) use ($periodStart): void {
                $query->whereNull('termination_date')
                    ->orWhereDate('termination_date', '>=', $periodStart);
            })
            ->orderBy('id')
            ->get(['id', 'employee_no', 'hire_date', 'termination_date']);

        $rows = [];
        $totals = [
            'expected_working_days' => 0,
            'attendance_days' => 0,
            'complete_days' => 0,
            'incomplete_days' => 0,
            'corrected_days' => 0,
            'leave_working_days' => 0,
            'covered_working_days' => 0,
            'uncovered_working_days' => 0,
            'pending_punches' => 0,
            'rejected_rows' => $rejectedRows,
            'active_employees' => 0,
        ];

        foreach ($employees as $employee) {
            $windowStart = $periodStart;
            $hireDate = $employee->hire_date?->format('Y-m-d');

            if ($hireDate !== null && $hireDate > $windowStart) {
                $windowStart = $hireDate;
            }

            $windowEnd = $periodEnd;
            $terminationDate = $employee->termination_date?->format('Y-m-d');

            if ($terminationDate !== null && $terminationDate < $windowEnd) {
                $windowEnd = $terminationDate;
            }

            $employeeDays = $daysByEmployee->get($employee->id, collect());
            $attendanceDates = [];

            foreach ($employeeDays as $day) {
                $attendanceDates[$day->work_date->toDateString()] = true;
            }

            $attendanceCount = $employeeDays->count();
            $completeCount = $employeeDays->where('status', 'complete')->count();
            $incompleteCount = $employeeDays->where('status', 'incomplete')->count();
            $correctedCount = $employeeDays->where('source', 'corrected')->count();
            $pendingCount = (int) ($pendingByEmployee->get((string) $employee->id) ?? 0);
            $expectedDates = [];
            $leaveDates = [];
            $expectedCount = 0;
            $leaveCount = 0;
            $coveredCount = 0;
            $uncoveredCount = 0;

            if ($snapshot !== null && $windowStart <= $windowEnd) {
                $expectedDates = $this->snapshots->expectedWorkingDates(
                    $snapshot,
                    CarbonImmutable::parse($windowStart),
                    CarbonImmutable::parse($windowEnd),
                );
                $expectedCount = count($expectedDates);
                $leaveDates = $this->snapshots->approvedLeaveDatesForPeriod(
                    $period,
                    (int) $employee->id,
                    CarbonImmutable::parse($windowStart),
                    CarbonImmutable::parse($windowEnd),
                    $snapshot,
                );
                $leaveCount = count($leaveDates);
                $leaveSet = array_fill_keys($leaveDates, true);

                foreach ($expectedDates as $expectedDate) {
                    if (isset($attendanceDates[$expectedDate]) || isset($leaveSet[$expectedDate])) {
                        $coveredCount++;
                    }
                }

                $uncoveredCount = max(0, $expectedCount - $coveredCount);
            }

            $row = [
                'employee_id' => (int) $employee->id,
                'employee_no' => (string) $employee->employee_no,
                'expected_working_days' => $expectedCount,
                'attendance_days' => $attendanceCount,
                'complete_days' => $completeCount,
                'incomplete_days' => $incompleteCount,
                'corrected_days' => $correctedCount,
                'leave_working_days' => $leaveCount,
                'covered_working_days' => $coveredCount,
                'uncovered_working_days' => $uncoveredCount,
                'pending_punches' => $pendingCount,
            ];

            $rows[] = $row;

            foreach ([
                'expected_working_days',
                'attendance_days',
                'complete_days',
                'incomplete_days',
                'corrected_days',
                'leave_working_days',
                'covered_working_days',
                'uncovered_working_days',
            ] as $key) {
                $totals[$key] += $row[$key];
            }

            $totals['active_employees']++;
        }

        $totals['pending_punches'] = $allPendingPunches;

        return [
            'period_id' => (int) $period->id,
            'calendar_status' => $snapshot !== null ? 'configured' : 'unconfigured',
            'calendar_checksum' => $snapshot !== null ? (string) $snapshot['checksum'] : null,
            'synthetic_holidays' => $syntheticHolidays,
            'employees' => $rows,
            'totals' => $totals,
        ];
    }
}
