<?php

namespace App\Services\Time;

use App\Models\AuditLog;
use App\Models\Holiday;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class HolidayService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): Holiday
    {
        return DB::transaction(function () use ($data, $companyId): Holiday {
            try {
                $holiday = Holiday::create([
                    'company_id' => $companyId,
                    'holiday_date' => $data['holiday_date'],
                    'title_fa' => $data['title_fa'],
                    'is_synthetic' => true,
                    'source_reference' => $data['source_reference'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                // The request rule catches this first; this covers a race
                // between validation and insert.
                throw ValidationException::withMessages([
                    'holiday_date' => 'برای این تاریخ قبلاً تعطیلی در همین شرکت ثبت شده است.',
                ]);
            }

            AuditLog::record(
                action: 'holiday.created',
                entityType: Holiday::class,
                entityId: $holiday->id,
                companyId: $companyId,
                after: $this->auditable($holiday),
            );

            return $holiday;
        });
    }

    public function delete(Holiday $holiday): void
    {
        $before = $this->auditable($holiday);

        DB::transaction(function () use ($holiday, $before): void {
            AuditLog::record(
                action: 'holiday.deleted',
                entityType: Holiday::class,
                entityId: $holiday->id,
                companyId: $holiday->company_id,
                before: $before,
            );

            $holiday->delete();
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function auditable(Holiday $holiday): array
    {
        return [
            'holiday_date' => $holiday->holiday_date->toDateString(),
            'title_fa' => $holiday->title_fa,
            'is_synthetic' => $holiday->is_synthetic,
            'source_reference' => $holiday->source_reference,
        ];
    }
}
