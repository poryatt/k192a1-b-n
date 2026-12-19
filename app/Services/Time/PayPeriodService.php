<?php

namespace App\Services\Time;

use App\Models\AuditLog;
use App\Models\PayPeriod;
use App\Support\Jalali;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PayPeriodService
{
    public function __construct(private readonly AttendancePreflight $preflight) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): PayPeriod
    {
        [$start, $end] = Jalali::monthBounds(
            (int) $data['year_jalali'],
            (int) $data['month_jalali'],
        );

        return DB::transaction(function () use ($data, $companyId, $start, $end): PayPeriod {
            $period = PayPeriod::create([
                'company_id' => $companyId,
                'year_jalali' => (int) $data['year_jalali'],
                'month_jalali' => (int) $data['month_jalali'],
                'start_date' => $start,
                'end_date' => $end,
                'status' => 'open',
            ]);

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

            AuditLog::record(
                action: 'attendance.period_closed',
                entityType: PayPeriod::class,
                entityId: $period->id,
                companyId: $period->company_id,
                before: ['status' => 'open'],
                after: ['status' => 'closed'],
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
