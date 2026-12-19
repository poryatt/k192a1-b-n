<?php

namespace App\Services\Time;

use App\Models\AuditLog;
use App\Models\WorkweekDay;
use Illuminate\Support\Facades\DB;

final class WorkweekService
{
    /**
     * @param  array<int, int|string>  $working
     */
    public function update(int $companyId, array $working): void
    {
        /** @var list<int> $normalized */
        $normalized = array_values(array_unique(array_map(
            static fn ($weekday): int => (int) $weekday,
            $working,
        )));

        sort($normalized);

        DB::transaction(function () use ($companyId, $normalized): void {
            $before = WorkweekDay::query()
                ->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_working', true)
                ->orderBy('weekday')
                ->pluck('weekday')
                ->map(static fn ($weekday): int => (int) $weekday)
                ->values()
                ->all();

            foreach (range(0, 6) as $weekday) {
                WorkweekDay::withoutGlobalScopes()->updateOrCreate(
                    ['company_id' => $companyId, 'weekday' => $weekday],
                    ['is_working' => in_array($weekday, $normalized, true)],
                );
            }

            AuditLog::record(
                action: 'workweek.updated',
                entityType: WorkweekDay::class,
                entityId: null,
                companyId: $companyId,
                before: ['working_weekdays' => $before],
                after: ['working_weekdays' => $normalized],
            );
        });
    }
}
