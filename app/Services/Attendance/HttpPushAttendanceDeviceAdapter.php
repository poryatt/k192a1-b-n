<?php

namespace App\Services\Attendance;

use App\Models\AttendanceDeviceToken;
use App\Models\AttendanceImportBatch;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Services\Time\AttendanceImportService;
use Illuminate\Validation\ValidationException;

/**
 * Generic JSON/CSV push. No vendor protocol (owner gate G-DEVICE): the payload
 * becomes a CSV file and goes through the existing import rules unchanged.
 */
class HttpPushAttendanceDeviceAdapter implements AttendanceDeviceAdapter
{
    public const ROWS_MESSAGE = 'ردیف‌های JSON باید دقیقاً ستون‌های employee_no، work_date، check_in و check_out را داشته باشند.';

    public function __construct(private readonly AttendanceImportService $imports) {}

    public function push(AttendanceDeviceToken $token, array $payload): AttendanceImportBatch
    {
        $companyIsActive = Company::query()
            ->whereKey($token->company_id)
            ->where('status', 'active')
            ->exists();

        if (! $token->isUsable() || ! $companyIsActive) {
            throw ValidationException::withMessages(['pay_period_id' => 'توکن دستگاه معتبر نیست.']);
        }

        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $token->company_id)
            ->whereKey($payload['pay_period_id'])
            ->first();

        if ($period === null) {
            throw ValidationException::withMessages([
                'pay_period_id' => 'دورهٔ کارکرد انتخاب‌شده در همین شرکت ثبت نشده است.',
            ]);
        }

        $format = $payload['format'] === 'csv' ? 'csv' : 'json';
        $contents = $format === 'csv' ? (string) $payload['csv'] : $this->toCsv((array) $payload['rows']);

        $batch = $this->imports->importContents(
            $period,
            $contents,
            'device-'.$token->token_prefix.'.'.$format,
            null,
        );

        AuditLog::record(
            action: 'attendance_device.push_accepted',
            entityType: AttendanceImportBatch::class,
            entityId: $batch->id,
            companyId: $token->company_id,
            after: [
                'device_token_id' => $token->id,
                'device_prefix' => $token->token_prefix,
                'pay_period_id' => $period->id,
                'batch_id' => $batch->id,
                'total_rows' => $batch->total_rows,
                'accepted_rows' => $batch->accepted_rows,
                'pending_rows' => $batch->pending_rows,
                'rejected_rows' => $batch->rejected_rows,
            ],
        );

        return $batch;
    }

    /**
     * Audit a rejected push: counters only, never the payload.
     */
    public function reject(AttendanceDeviceToken $token, int $payPeriodId, ValidationException $exception): void
    {
        AuditLog::record(
            action: 'attendance_device.push_rejected',
            entityType: AttendanceDeviceToken::class,
            entityId: $token->id,
            companyId: $token->company_id,
            after: [
                'device_token_id' => $token->id,
                'device_prefix' => $token->token_prefix,
                'pay_period_id' => $payPeriodId,
                'error_count' => array_sum(array_map('count', $exception->errors())),
            ],
        );
    }

    /**
     * @param  array<array-key, mixed>  $rows
     */
    private function toCsv(array $rows): string
    {
        $columns = AttendanceImportService::HEADER;
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $columns, ',', '"', '', "\r\n");

        foreach ($rows as $row) {
            if (! is_array($row) || count($row) !== count($columns)) {
                throw ValidationException::withMessages(['rows' => self::ROWS_MESSAGE]);
            }

            $line = [];

            foreach ($columns as $column) {
                // The global input middleware turns an empty string into null.
                if (! array_key_exists($column, $row) || ($row[$column] !== null && ! is_scalar($row[$column]))) {
                    throw ValidationException::withMessages(['rows' => self::ROWS_MESSAGE]);
                }

                $line[] = (string) $row[$column];
            }

            fputcsv($stream, $line, ',', '"', '', "\r\n");
        }

        rewind($stream);
        $contents = (string) stream_get_contents($stream);
        fclose($stream);

        return $contents;
    }
}
