<?php

namespace App\Services\Time;

use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AuditLog;
use App\Models\PayPeriod;
use App\Support\Jalali;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PayPeriodService
{
    public function __construct(
        private readonly AttendancePreflight $preflight,
        private readonly CalendarSnapshotService $snapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): PayPeriod
    {
        $year = (int) $data['year_jalali'];
        $month = (int) $data['month_jalali'];
        [$start, $end] = Jalali::monthBounds($year, $month);

        return DB::transaction(function () use ($companyId, $start, $end, $year, $month): PayPeriod {
            try {
                $period = PayPeriod::create([
                    'company_id' => $companyId,
                    'year_jalali' => $year,
                    'month_jalali' => $month,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => 'open',
                ]);
            } catch (UniqueConstraintViolationException) {
                $label = Jalali::monthLabel($year, $month);

                throw ValidationException::withMessages([
                    'month_jalali' => "دورهٔ {$label} قبلاً ساخته شده است.",
                ]);
            }

            $snapshot = null;

            try {
                $snapshot = $this->snapshots->ensurePeriodSnapshot($period);
            } catch (WorkweekNotConfigured) {
                $snapshot = null;
            }

            AuditLog::record(
                action: 'attendance.period_created',
                entityType: PayPeriod::class,
                entityId: $period->id,
                companyId: $period->company_id,
                after: [
                    'year_jalali' => $period->year_jalali,
                    'month_jalali' => $period->month_jalali,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => 'open',
                    'working_days' => $snapshot === null ? null : $period->getAttribute('working_days'),
                    'calendar_checksum' => $snapshot['checksum'] ?? null,
                ],
            );

            return $period;
        });
    }

    public function close(PayPeriod $period): PayPeriod
    {
        return DB::transaction(function () use ($period): PayPeriod {
            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($period->id);

            if (! $period->isOpen()) {
                throw ValidationException::withMessages([
                    'period' => 'این دوره از قبل بسته شده است.',
                ]);
            }

            $result = $this->preflight->evaluate($period);

            if (! $result['can_proceed']) {
                $blocking = collect($result['issues'])
                    ->where('severity', 'blocking')
                    ->pluck('message')
                    ->implode(' ');

                throw ValidationException::withMessages([
                    'period' => 'این دوره هنوز قابل بستن نیست. '.$blocking,
                ]);
            }

            $period->status = 'closed';
            $period->save();

            $calendarChecksum = null;
            $workingDays = null;

            try {
                $snapshot = $this->snapshots->snapshotForPeriod($period);
                $calendarChecksum = $snapshot['checksum'] ?? null;
                $workingDays = $this->snapshots->workingDaysForPeriod($period);
            } catch (WorkweekNotConfigured) {
                $calendarChecksum = null;
                $workingDays = null;
            }

            AuditLog::record(
                action: 'attendance.period_closed',
                entityType: PayPeriod::class,
                entityId: $period->id,
                companyId: $period->company_id,
                before: ['status' => 'open'],
                after: [
                    'status' => 'closed',
                    'working_days' => $workingDays,
                    'calendar_checksum' => $calendarChecksum,
                ],
            );

            return $period;
        });
    }

    public function reopen(PayPeriod $period, string $reason): PayPeriod
    {
        return DB::transaction(function () use ($period, $reason): PayPeriod {
            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($period->id);

            $this->snapshots->assertNoLockedPayrollRun($period);

            if ($period->isOpen()) {
                throw ValidationException::withMessages([
                    'period' => 'این دوره از قبل باز است.',
                ]);
            }

            $period->status = 'open';
            $period->save();

            AuditLog::record(
                action: 'attendance.period_reopened',
                entityType: PayPeriod::class,
                entityId: $period->id,
                companyId: $period->company_id,
                before: ['status' => 'closed'],
                after: ['status' => 'open'],
                reason: $reason,
            );

            return $period;
        });
    }
}
