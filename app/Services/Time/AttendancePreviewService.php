<?php

namespace App\Services\Time;

use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AttendanceImportBatch;
use App\Models\AttendanceImportPreview;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\User;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Builds a short-lived attendance CSV preview and commits it through the
 * existing AttendanceImportService after a human confirms the column mapping.
 *
 * Uploaded files live on the private local disk only. Nothing is imported
 * until commit, and a failed commit keeps the preview and its stored file.
 */
class AttendancePreviewService
{
    public const PREVIEW_DIRECTORY = 'import-previews';

    public const PREVIEW_TTL_HOURS = 24;

    public const MAX_SAMPLE_ROWS = 50;

    /** @var array<string, string> */
    public const FIELD_LABELS = [
        'employee_no' => 'کد کارمندی',
        'work_date' => 'تاریخ کارکرد',
        'check_in' => 'ساعت ورود',
        'check_out' => 'ساعت خروج',
    ];

    /** @var array<string, list<string>> */
    private const ALIASES = [
        'employee_no' => [
            'employee_no', 'employee no', 'employee number', 'employee_number',
            'personnel_no', 'personnel number', 'personnel_number',
            'کد کارمندی', 'کدکارمندی', 'کارمندی', 'شماره کارمندی', 'شمارهٔ کارمندی',
            'کد پرسنلی', 'شماره پرسنلی', 'کد کارمند', 'شماره کارمند',
        ],
        'work_date' => [
            'work_date', 'work date', 'date', 'attendance_date', 'attendance date',
            'تاریخ', 'تاریخ کارکرد', 'تاریخ حضور', 'روز کارکرد', 'تاریخ روز',
        ],
        'check_in' => [
            'check_in', 'check in', 'checkin', 'time_in', 'time in', 'in',
            'ساعت ورود', 'ورود', 'ساعت حضور', 'زمان ورود',
        ],
        'check_out' => [
            'check_out', 'check out', 'checkout', 'time_out', 'time out', 'out',
            'ساعت خروج', 'خروج', 'ساعت خروج کارکرد', 'زمان خروج',
        ],
    ];

    public function __construct(private readonly AttendanceImportService $importService) {}

    public function createPreview(PayPeriod $period, UploadedFile $file, User $actor): AttendanceImportPreview
    {
        if ((int) $period->company_id !== (int) $actor->company_id) {
            throw ValidationException::withMessages([
                'pay_period_id' => 'دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.',
            ]);
        }

        if (! $period->isOpen()) {
            throw ValidationException::withMessages([
                'file' => 'این دوره بسته شده است و ورود کارکرد تازه در آن مجاز نیست.',
            ]);
        }

        $path = $file->getRealPath();
        $contents = $path === false ? false : file_get_contents($path);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => 'فایل بارگذاری‌شده خوانده نشد. دوباره تلاش کنید.',
            ]);
        }

        if (strlen($contents) > AttendanceImportService::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'حجم فایل بیش از ۲ مگابایت است.',
            ]);
        }

        $parsed = $this->parseCsv($contents);
        $headers = $parsed['headers'];
        $rows = $parsed['rows'];
        $mapping = $this->suggestMapping($headers);
        $rowErrors = $this->validateRows($rows, $mapping, $period);

        $originalName = $this->sanitizeOriginalName($file->getClientOriginalName());
        $storedPath = self::PREVIEW_DIRECTORY.'/'.bin2hex(random_bytes(16)).'.csv';
        $disk = Storage::disk('local');

        if (! $disk->put($storedPath, $contents)) {
            throw ValidationException::withMessages([
                'file' => 'ذخیرهٔ فایل پیش‌نمایش ممکن نشد. دوباره تلاش کنید.',
            ]);
        }

        $expiresAt = now()->addHours(self::PREVIEW_TTL_HOURS);
        $storedHeaders = array_map(
            fn (string $header): string => $this->neutralizeFormula($header),
            $headers,
        );
        $sampleRows = array_map(
            fn (array $row): array => [
                'cells' => array_map(
                    fn (string $cell): string => $this->neutralizeFormula($cell),
                    $row['cells'],
                ),
            ],
            array_slice($rows, 0, self::MAX_SAMPLE_ROWS),
        );

        try {
            $preview = DB::transaction(function () use (
                $period,
                $actor,
                $originalName,
                $storedPath,
                $contents,
                $storedHeaders,
                $mapping,
                $sampleRows,
                $rowErrors,
                $rows,
                $expiresAt,
            ): AttendanceImportPreview {
                $preview = AttendanceImportPreview::withoutGlobalScopes()->create([
                    'company_id' => $period->company_id,
                    'pay_period_id' => $period->id,
                    'user_id' => $actor->id,
                    'original_name' => $originalName,
                    'stored_path' => $storedPath,
                    'file_hash' => hash('sha256', $contents),
                    'headers_json' => $storedHeaders,
                    'mapping_json' => $mapping,
                    'sample_rows_json' => $sampleRows,
                    'row_errors_json' => $rowErrors,
                    'total_rows' => count($rows),
                    'error_count' => count($rowErrors),
                    'expires_at' => $expiresAt,
                ]);

                AuditLog::record(
                    action: 'attendance.import_previewed',
                    entityType: AttendanceImportPreview::class,
                    entityId: $preview->id,
                    companyId: $period->company_id,
                    after: [
                        'pay_period_id' => $period->id,
                        'original_name' => $originalName,
                        'total_rows' => count($rows),
                        'error_count' => count($rowErrors),
                        'expires_at' => $expiresAt->toIso8601String(),
                    ],
                );

                return $preview;
            });
        } catch (Throwable $exception) {
            $disk->delete($storedPath);

            throw $exception;
        }

        return $preview->fresh();
    }

    public function commitPreview(AttendanceImportPreview $preview, mixed $mappingInput, User $actor): AttendanceImportBatch
    {
        $result = DB::transaction(function () use ($preview, $mappingInput, $actor): array {
            $locked = AttendanceImportPreview::withoutGlobalScopes()
                ->lockForUpdate()
                ->find($preview->id);

            if ($locked === null || (int) $locked->company_id !== (int) $actor->company_id) {
                abort(404);
            }

            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->find($locked->pay_period_id);

            if ($period === null || (int) $period->company_id !== (int) $locked->company_id) {
                throw ValidationException::withMessages([
                    'file' => 'دورهٔ این پیش‌نمایش پیدا نشد. دوباره فایل را بارگذاری کنید.',
                ]);
            }

            app(CalendarSnapshotService::class)->assertNoLockedPayrollRun($period);

            if ($locked->expires_at === null || $locked->expires_at->lessThanOrEqualTo(now())) {
                throw ValidationException::withMessages([
                    'file' => 'مهلت این پیش‌نمایش به پایان رسیده است.',
                ]);
            }

            $mapping = $this->validateMapping($mappingInput, $locked->headers_json ?? []);

            $contents = Storage::disk('local')->get($locked->stored_path);

            if (! is_string($contents)) {
                throw ValidationException::withMessages([
                    'file' => 'فایل ذخیره‌شدهٔ این پیش‌نمایش پیدا نشد. دوباره فایل را بارگذاری کنید.',
                ]);
            }

            $canonical = $this->buildCanonicalCsv($contents, $mapping);
            $canonicalHash = hash('sha256', $canonical);
            $originalHash = is_string($locked->file_hash) && $locked->file_hash !== ''
                ? $locked->file_hash
                : $canonicalHash;

            // Reuse the existing importer's validation, duplicate protection,
            // derived-day rebuild and attendance.imported audit event.
            $batch = $this->importService->importContents(
                $period,
                $canonical,
                $locked->original_name,
                $actor,
                [
                    'original_file_hash' => $originalHash,
                    'mapping_json' => $mapping,
                    'source_preview_id' => (int) $locked->id,
                ],
            );

            $storedPath = $locked->stored_path;
            $locked->delete();

            return ['batch' => $batch, 'path' => $storedPath];
        });

        Storage::disk('local')->delete($result['path']);

        return $result['batch'];
    }

    public function deletePreview(AttendanceImportPreview $preview, ?User $actor = null, string $reason = 'expired'): void
    {
        $storedPath = null;

        DB::transaction(function () use ($preview, $reason, &$storedPath): void {
            $locked = AttendanceImportPreview::withoutGlobalScopes()
                ->whereKey($preview->getKey())
                ->lockForUpdate()
                ->first();

            if ($locked === null) {
                return;
            }

            $storedPath = $locked->stored_path;
            $after = [
                'original_name' => $locked->original_name,
                'pay_period_id' => $locked->pay_period_id,
                'expires_at' => $locked->expires_at?->toIso8601String(),
                'reason' => $reason,
            ];
            $entityId = $locked->id;
            $companyId = $locked->company_id;

            $locked->delete();

            AuditLog::record(
                action: 'attendance.import_preview_deleted',
                entityType: AttendanceImportPreview::class,
                entityId: $entityId,
                companyId: $companyId,
                after: $after,
                reason: $reason === 'expired'
                    ? 'انقضای مهلت پیش‌نمایش ورود کارکرد'
                    : 'حذف پیش‌نمایش ورود کارکرد',
            );
        });

        if (is_string($storedPath) && $storedPath !== '') {
            Storage::disk('local')->delete($storedPath);
        }
    }

    public function purgeExpired(?CarbonInterface $now = null): int
    {
        $cutoff = $now ?? now();
        $previews = AttendanceImportPreview::withoutGlobalScopes()
            ->where(function ($query) use ($cutoff): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '<=', $cutoff);
            })
            ->orderBy('id')
            ->get();

        $deleted = 0;

        foreach ($previews as $preview) {
            $this->deletePreview($preview, null, 'expired');
            $deleted++;
        }

        return $deleted;
    }

    /**
     * Read-only checks shown on the preview page before a human commits.
     * The commit path re-runs the authoritative checks inside its transaction.
     *
     * @return array{
     *     duplicate_file_period: ?string,
     *     duplicate_rows: list<array{row: int, message: string}>,
     *     unmatched_employees: list<string>
     * }
     */
    public function analyzePreview(AttendanceImportPreview $preview): array
    {
        $companyId = (int) $preview->company_id;
        $analysis = [
            'duplicate_file_period' => null,
            'duplicate_rows' => [],
            'unmatched_employees' => [],
        ];

        if (is_string($preview->file_hash) && $preview->file_hash !== '') {
            $previewHash = $preview->file_hash;
            $duplicateBatch = AttendanceImportBatch::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereNull('voided_at')
                ->where(function ($query) use ($previewHash): void {
                    $query->where('original_file_hash', $previewHash)
                        ->orWhere(function ($fallback) use ($previewHash): void {
                            $fallback->whereNull('original_file_hash')
                                ->where('file_hash', $previewHash);
                        });
                })
                ->orderBy('id')
                ->first();

            if ($duplicateBatch !== null) {
                $duplicatePeriod = PayPeriod::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->find($duplicateBatch->pay_period_id);
                $analysis['duplicate_file_period'] = $duplicatePeriod?->label() ?? 'دورهٔ دیگر';
            }
        }

        $storedPath = $preview->stored_path;

        if (! is_string($storedPath) || $storedPath === '' || ! Storage::disk('local')->exists($storedPath)) {
            return $analysis;
        }

        $contents = Storage::disk('local')->get($storedPath);

        if (! is_string($contents)) {
            return $analysis;
        }

        try {
            $parsed = $this->parseCsv($contents);
        } catch (ValidationException) {
            return $analysis;
        }

        $headers = $parsed['headers'];
        $rows = $parsed['rows'];
        $columnCount = count($headers);
        $mapping = is_array($preview->mapping_json) ? $preview->mapping_json : [];
        $employeeNoIndex = $this->validMappingIndex($mapping, 'employee_no', $columnCount);

        if ($employeeNoIndex === null) {
            return $analysis;
        }

        $employees = Employee::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->get(['id', 'employee_no'])
            ->keyBy(fn (Employee $employee): string => mb_strtolower(trim((string) $employee->employee_no)));

        $unmatched = [];

        foreach ($rows as $row) {
            $employeeNo = trim(Jalali::toLatinDigits($this->cell($row['cells'], $employeeNoIndex)));

            if ($employeeNo === '' || mb_strlen($employeeNo) > 40) {
                continue;
            }

            $key = mb_strtolower($employeeNo);

            if (! $employees->has($key)) {
                $unmatched[$key] ??= $employeeNo;
            }
        }

        $analysis['unmatched_employees'] = array_values($unmatched);

        $workDateIndex = $this->validMappingIndex($mapping, 'work_date', $columnCount);
        $checkInIndex = $this->validMappingIndex($mapping, 'check_in', $columnCount);
        $checkOutIndex = $this->validMappingIndex($mapping, 'check_out', $columnCount);

        if ($workDateIndex === null || $checkInIndex === null) {
            return $analysis;
        }

        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->find($preview->pay_period_id);

        if ($period === null) {
            return $analysis;
        }

        $timezone = $period->company?->timezone ?? config('app.timezone');
        $errorLines = [];

        foreach ($preview->row_errors_json ?? [] as $error) {
            if (isset($error['row'])) {
                $errorLines[(int) $error['row']] = true;
            }
        }

        $candidates = [];
        $allHashes = [];
        $employeeIds = [];

        foreach ($rows as $row) {
            $line = (int) $row['line'];

            if (isset($errorLines[$line])) {
                continue;
            }

            $employeeNo = trim(Jalali::toLatinDigits($this->cell($row['cells'], $employeeNoIndex)));

            if ($employeeNo === '' || mb_strlen($employeeNo) > 40) {
                continue;
            }

            $workDate = Jalali::parseDate($this->cell($row['cells'], $workDateIndex));

            if ($workDate === null) {
                continue;
            }

            $date = $workDate->toDateString();

            if ($date < $period->start_date->toDateString() || $date > $period->end_date->toDateString()) {
                continue;
            }

            $checkIn = $this->parseTime($this->cell($row['cells'], $checkInIndex));

            if ($checkIn === null) {
                continue;
            }

            $rawCheckOut = $checkOutIndex === null ? '' : trim($this->cell($row['cells'], $checkOutIndex));
            $checkOut = null;
            $outDate = $date;

            if ($rawCheckOut !== '') {
                $checkOut = $this->parseTime($rawCheckOut);

                if ($checkOut === null || $checkOut === $checkIn) {
                    continue;
                }

                if ($checkOut < $checkIn) {
                    $outDate = CarbonImmutable::parse($date)->addDay()->toDateString();
                }
            }

            $employee = $employees->get(mb_strtolower($employeeNo));
            $employeeId = $employee?->getKey();
            $directions = [['date' => $date, 'time' => $checkIn, 'direction' => 'in']];

            if ($checkOut !== null) {
                $directions[] = ['date' => $outDate, 'time' => $checkOut, 'direction' => 'out'];
            }

            $punches = [];

            foreach ($directions as $punch) {
                $hash = $this->punchHash(
                    $companyId,
                    $employeeNo,
                    $punch['date'],
                    $punch['time'],
                    $punch['direction'],
                );
                $allHashes[$hash] = true;
                $punches[] = [
                    'direction' => $punch['direction'],
                    'hash' => $hash,
                    'at' => $this->localToUtc($punch['date'], $punch['time'], $timezone),
                ];
            }

            if ($employeeId !== null) {
                $employeeIds[(int) $employeeId] = true;
            }

            $candidates[] = [
                'line' => $line,
                'employee_id' => $employeeId === null ? null : (int) $employeeId,
                'punches' => $punches,
            ];
        }

        if ($candidates === []) {
            return $analysis;
        }

        $activeBatchIds = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('voided_at')
            ->select('id');

        $existingHashes = AttendancePunch::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('attendance_import_batch_id', $activeBatchIds)
            ->whereIn('source_hash', array_keys($allHashes))
            ->pluck('source_hash')
            ->flip();

        $existingSemantic = [];

        if ($employeeIds !== []) {
            $activeEmployeeBatchIds = AttendanceImportBatch::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereNull('voided_at')
                ->select('id');

            $existing = AttendancePunch::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereIn('attendance_import_batch_id', $activeEmployeeBatchIds)
                ->where('status', 'accepted')
                ->whereNotNull('employee_id')
                ->whereIn('employee_id', array_keys($employeeIds))
                ->get(['employee_id', 'punch_at', 'direction']);

            foreach ($existing as $punch) {
                $key = $punch->employee_id.'|'
                    .$punch->punch_at->utc()->format('Y-m-d H:i:s').'|'
                    .$punch->direction;
                $existingSemantic[$key] = true;
            }
        }

        foreach ($candidates as $candidate) {
            $duplicate = false;

            foreach ($candidate['punches'] as $punch) {
                if ($existingHashes->has($punch['hash'])) {
                    $duplicate = true;

                    break;
                }

                if ($candidate['employee_id'] !== null) {
                    $key = $candidate['employee_id'].'|'.$punch['at'].'|'.$punch['direction'];

                    if (isset($existingSemantic[$key])) {
                        $duplicate = true;

                        break;
                    }
                }
            }

            if ($duplicate) {
                $analysis['duplicate_rows'][] = [
                    'row' => $candidate['line'],
                    'message' => 'این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.',
                ];
            }
        }

        return $analysis;
    }

    /**
     * @param  list<string>  $headers
     * @return array{employee_no: int, work_date: int, check_in: int, check_out: int}
     */
    public function validateMapping(mixed $input, array $headers): array
    {
        if (! is_array($input)) {
            $input = [];
        }

        $errors = [];
        $mapping = [];
        $used = [];
        $columnCount = count($headers);

        foreach (AttendanceImportService::HEADER as $field) {
            $label = self::FIELD_LABELS[$field] ?? $field;
            $raw = $input[$field] ?? null;

            if ($raw === null || $raw === '') {
                $errors['mapping.'.$field] = "ستون «{$label}» را انتخاب کنید.";

                continue;
            }

            if (! is_int($raw) && ! is_string($raw)) {
                $errors['mapping.'.$field] = "ستون انتخاب‌شده برای «{$label}» معتبر نیست.";

                continue;
            }

            $normalized = is_int($raw) ? (string) $raw : trim(Jalali::toLatinDigits($raw));

            if (preg_match('/^\d+$/', $normalized) !== 1) {
                $errors['mapping.'.$field] = "ستون انتخاب‌شده برای «{$label}» معتبر نیست.";

                continue;
            }

            $index = (int) $normalized;

            if ($index < 0 || $index >= $columnCount) {
                $errors['mapping.'.$field] = "ستون انتخاب‌شده برای «{$label}» در سرستون فایل وجود ندارد.";

                continue;
            }

            if (in_array($index, $used, true)) {
                $errors['mapping.'.$field] = 'برای هر نقش باید یک ستون جداگانه انتخاب شود؛ هر ستون فقط یک بار قابل استفاده است.';

                continue;
            }

            $used[] = $index;
            $mapping[$field] = $index;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $mapping;
    }

    /**
     * @param  array<string, mixed>  $mapping
     */
    private function buildCanonicalCsv(string $contents, array $mapping): string
    {
        $parsed = $this->parseCsv($contents);
        $out = fopen('php://temp', 'r+');

        if ($out === false) {
            throw ValidationException::withMessages([
                'file' => 'ساخت فایل برای ثبت ممکن نشد. دوباره تلاش کنید.',
            ]);
        }

        fputcsv($out, AttendanceImportService::HEADER, ',', '"', '');

        foreach ($parsed['rows'] as $row) {
            $cells = [];

            foreach (AttendanceImportService::HEADER as $field) {
                $index = (int) $mapping[$field];
                $cells[] = (string) ($row['cells'][$index] ?? '');
            }

            fputcsv($out, $cells, ',', '"', '');
        }

        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        if ($csv === false) {
            throw ValidationException::withMessages([
                'file' => 'ساخت فایل برای ثبت ممکن نشد. دوباره تلاش کنید.',
            ]);
        }

        return $csv;
    }

    /**
     * @return array{headers: list<string>, rows: list<array{line: int, cells: list<string>}>}
     */
    private function parseCsv(string $contents): array
    {
        if (trim($contents) === '') {
            $this->fail('فایل خالی است.');
        }

        if (! mb_check_encoding($contents, 'UTF-8')) {
            $this->fail('فایل باید با کدگذاری UTF-8 ذخیره شده باشد.');
        }

        $handle = fopen('php://temp', 'r+');

        if ($handle === false) {
            $this->fail('فایل قابل خواندن نیست.');
        }

        fwrite($handle, $contents);
        rewind($handle);

        $headerLine = fgetcsv($handle, 0, ',', '"', '');

        if (! is_array($headerLine)) {
            fclose($handle);
            $this->fail('ردیف سرستون پیدا نشد.');
        }

        $headers = [];

        foreach ($headerLine as $index => $cell) {
            $cell = (string) $cell;

            if ($index === 0) {
                $cell = preg_replace('/^\xEF\xBB\xBF/', '', $cell) ?? $cell;
            }

            $headers[] = trim($cell);
        }

        if (count($headers) < count(AttendanceImportService::HEADER)) {
            fclose($handle);
            $this->fail('ردیف سرستون باید دست‌کم ۴ ستون داشته باشد.');
        }

        $normalizedHeaders = [];

        foreach ($headers as $header) {
            if ($header === '') {
                fclose($handle);
                $this->fail('نام ستون‌ها در سرستون نمی‌تواند خالی باشد.');
            }

            $normalized = mb_strtolower($header);

            if (in_array($normalized, $normalizedHeaders, true)) {
                fclose($handle);
                $this->fail('نام ستون‌ها در سرستون تکراری است.');
            }

            $normalizedHeaders[] = $normalized;
        }

        $rows = [];
        $line = 1;

        while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line++;

            if ($this->isBlankRow($cells)) {
                continue;
            }

            if (count($rows) >= AttendanceImportService::MAX_ROWS) {
                fclose($handle);
                $this->fail(
                    'فایل بیش از '.Jalali::toPersianDigits((string) AttendanceImportService::MAX_ROWS).' ردیف داده دارد.'
                );
            }

            $rows[] = [
                'line' => $line,
                'cells' => array_map(static fn ($value): string => trim((string) $value), $cells),
            ];
        }

        fclose($handle);

        if ($rows === []) {
            $this->fail('فایل هیچ ردیف داده‌ای ندارد.');
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /**
     * @param  list<string>  $headers
     * @return array{employee_no: int|null, work_date: int|null, check_in: int|null, check_out: int|null}
     */
    private function suggestMapping(array $headers): array
    {
        $mapping = array_fill_keys(AttendanceImportService::HEADER, null);
        $normalizedHeaders = array_map(fn (string $header): string => $this->normalizeHeader($header), $headers);
        $used = [];

        foreach (AttendanceImportService::HEADER as $field) {
            $aliases = array_map(
                fn (string $alias): string => $this->normalizeHeader($alias),
                self::ALIASES[$field] ?? [$field],
            );

            foreach ($normalizedHeaders as $index => $header) {
                if (in_array($header, $aliases, true) && ! in_array($index, $used, true)) {
                    $mapping[$field] = $index;
                    $used[] = $index;

                    break;
                }
            }
        }

        return $mapping;
    }

    private function normalizeHeader(string $value): string
    {
        $value = str_replace(
            ["\xEF\xBB\xBF", 'ي', 'ك', 'ة', 'ۀ', 'ە'],
            ['', 'ی', 'ک', 'ه', 'ه', 'ه'],
            $value,
        );
        $value = mb_strtolower(trim($value));

        return preg_replace('/[\s_\-\x{200c}\x{200e}\x{200f}\x{0640}\x{0654}\x{0655}\.]+/u', '', $value) ?? $value;
    }

    /**
     * Map each row through the suggested mapping and reuse the shared
     * importer validator so preview and commit agree on row errors.
     *
     * @param  list<array{line: int, cells: list<string>}>  $rows
     * @param  array<string, int|null>  $mapping
     * @return list<array{row: int, message: string}>
     */
    private function validateRows(array $rows, array $mapping, PayPeriod $period): array
    {
        try {
            $context = $this->importService->validationContext($period);
        } catch (WorkweekNotConfigured $exception) {
            throw ValidationException::withMessages([
                'file' => $exception->getMessage(),
            ]);
        }

        $errors = [];
        $seenHashes = [];

        foreach ($rows as $row) {
            $normalized = [
                'line' => $row['line'],
                'employee_no' => $this->cell($row['cells'], $mapping['employee_no'] ?? null),
                'work_date' => $this->cell($row['cells'], $mapping['work_date'] ?? null),
                'check_in' => $this->cell($row['cells'], $mapping['check_in'] ?? null),
                'check_out' => $this->cell($row['cells'], $mapping['check_out'] ?? null),
            ];

            $checked = $this->importService->validateNormalizedRow(
                $period,
                $normalized,
                $context['employees'],
                $context['snapshot'],
                $seenHashes,
                $context['timezone'],
                $context['leave_dates'],
            );

            if (isset($checked['error'])) {
                $errors[] = ['row' => $row['line'], 'message' => $checked['error']];
            }
        }

        return $errors;
    }

    /**
     * @param  list<string>  $cells
     */
    private function cell(array $cells, ?int $index): string
    {
        if ($index === null) {
            return '';
        }

        return trim((string) ($cells[$index] ?? ''));
    }

    private function parseTime(string $value): ?string
    {
        $normalized = trim(Jalali::toLatinDigits($value));

        if (preg_match('/^(\d{1,2}):(\d{2})$/', $normalized, $matches) !== 1) {
            return null;
        }

        $hour = (int) $matches[1];
        $minute = (int) $matches[2];

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    /**
     * @param  array<int, mixed>  $cells
     */
    private function isBlankRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function neutralizeFormula(string $value): string
    {
        foreach (['=', '+', '-', '@'] as $trigger) {
            if (str_starts_with($value, $trigger)) {
                return "'".$value;
            }
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $mapping
     */
    private function validMappingIndex(array $mapping, string $field, int $columnCount): ?int
    {
        $value = $mapping[$field] ?? null;

        if (is_int($value)) {
            $index = $value;
        } elseif (is_string($value) && preg_match('/^\d+$/', $value) === 1) {
            $index = (int) $value;
        } else {
            return null;
        }

        return $index >= 0 && $index < $columnCount ? $index : null;
    }

    private function punchHash(int $companyId, string $employeeNo, string $date, string $time, string $direction): string
    {
        return hash('sha256', implode('|', [
            (string) $companyId,
            mb_strtolower($employeeNo),
            $date,
            $time,
            $direction,
        ]));
    }

    private function localToUtc(string $date, string $time, string $timezone): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, $timezone)
            ->utc()
            ->format('Y-m-d H:i:s');
    }

    private function sanitizeOriginalName(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = strip_tags($name);
        $name = preg_replace('/[<>:"\/\\\\|?*\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = ltrim(trim($name), '.');

        if ($name === '') {
            $name = 'attendance.csv';
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $base = trim((string) pathinfo($name, PATHINFO_FILENAME));

        if ($base === '') {
            $base = 'attendance';
        }

        if (! in_array($extension, ['csv', 'txt'], true)) {
            $extension = 'csv';
        }

        return mb_substr($base, 0, 120).'.'.$extension;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
