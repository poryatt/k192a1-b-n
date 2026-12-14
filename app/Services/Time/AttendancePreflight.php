<?php

namespace App\Services\Time;

use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Support\Jalali;

/**
 * Read-only preflight for one attendance period.
 *
 * This is not a payroll calculation. It answers a narrower question: can a
 * later calculation step trust the imported attendance data, or is a human
 * correction still required?
 */
class AttendancePreflight
{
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
        $start = $period->start_date->toDateString();
        $end = $period->end_date->endOfDay()->toDateTimeString();

        $activeBatches = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->whereNull('voided_at');

        $latestBatch = (clone $activeBatches)->orderByDesc('id')->first();
        $latestRejected = (int) ($latestBatch?->rejected_rows ?? 0);
        $batchCount = (clone $activeBatches)->count();
        $voidedBatchCount = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->whereNotNull('voided_at')
            ->count();

        $pendingPunches = AttendancePunch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->where('status', 'pending')
            ->whereIn('attendance_import_batch_id', (clone $activeBatches)->select('id'))
            ->count();

        $dayCount = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->count();

        $incompleteDays = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->where('status', 'incomplete')
            ->count();

        $employeesWithDays = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->distinct()
            ->pluck('employee_id');

        $activeEmployees = Employee::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('status', 'active')
            ->whereDate('hire_date', '<=', $end)
            ->count();

        $employeesWithoutDays = Employee::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('status', 'active')
            ->whereDate('hire_date', '<=', $end)
            ->whereNotIn('id', $employeesWithDays)
            ->count();

        $issues = [];
        $hasBlocking = false;
        $hasWarning = false;

        if ($latestRejected > 0) {
            $issues[] = $this->issue(
                'blocking',
                'import_rows_rejected',
                'آخرین فایل واردشده '.Jalali::toPersianDigits((string) $latestRejected).' ردیف ردشده دارد؛ ابتدا فایل اصلاح‌شده را وارد کنید.',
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
                'pending_punches' => $pendingPunches,
                'attendance_days' => $dayCount,
                'incomplete_days' => $incompleteDays,
                'active_employees' => $activeEmployees,
                'employees_without_days' => $employeesWithoutDays,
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
