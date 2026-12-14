<?php

namespace App\Services\Time;

use App\Models\AttendanceDay;
use App\Models\AttendanceDayCorrection;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\User;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Imports a small daily attendance CSV.
 *
 * The file is intentionally strict: required headers, Jalali dates, and
 * 24-hour times. A malformed row is never stored. Rows that are structurally
 * valid but reference an unknown employee are stored as pending punches so a
 * human can resolve them with a reason (F05/F06).
 */
class AttendanceImportService
{
    public const MAX_BYTES = 2 * 1024 * 1024;

    public const MAX_ROWS = 5000;

    /** @var list<string> */
    public const HEADER = ['employee_no', 'work_date', 'check_in', 'check_out'];

    public function importUploadedFile(PayPeriod $period, UploadedFile $file, User $actor): AttendanceImportBatch
    {
        $path = $file->getRealPath();
        $contents = $path === false ? false : file_get_contents($path);

        if ($contents === false) {
            throw ValidationException::withMessages([
                'file' => 'فایل بارگذاری‌شده خوانده نشد. دوباره تلاش کنید.',
            ]);
        }

        return $this->importContents($period, $contents, $file->getClientOriginalName(), $actor);
    }

    public function importContents(
        PayPeriod $period,
        string $contents,
        string $originalName,
        ?User $actor,
    ): AttendanceImportBatch {
        if (! $period->isOpen()) {
            throw ValidationException::withMessages([
                'file' => 'این دوره بسته شده است و ورود کارکرد تازه در آن مجاز نیست.',
            ]);
        }

        if (strlen($contents) > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'file' => 'حجم فایل بیش از ۲ مگابایت است.',
            ]);
        }

        $fileHash = hash('sha256', $contents);

        $duplicate = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('file_hash', $fileHash)
            ->first();

        if ($duplicate !== null) {
            $duplicatePeriod = PayPeriod::withoutGlobalScopes()->find($duplicate->pay_period_id);
            $periodLabel = $duplicatePeriod?->label() ?? 'دورهٔ دیگر';

            throw ValidationException::withMessages([
                'file' => "این فایل عیناً قبلاً در دورهٔ {$periodLabel} وارد شده است. برای جلوگیری از تکرار، دوباره ذخیره نشد.",
            ]);
        }

        $rows = $this->parse($contents);
        $timezone = $period->company?->timezone ?? config('app.timezone');

        return DB::transaction(function () use ($period, $rows, $originalName, $fileHash, $actor, $timezone): AttendanceImportBatch {
            // Serialize imports with period close/reopen. Without this row lock a
            // close could pass preflight and commit while an import is still
            // inserting punches for the same period.
            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($period->id);

            if (! $period->isOpen()) {
                throw ValidationException::withMessages([
                    'file' => 'این دوره بسته شده است و ورود کارکرد تازه در آن مجاز نیست.',
                ]);
            }

            $batch = AttendanceImportBatch::withoutGlobalScopes()->create([
                'company_id' => $period->company_id,
                'pay_period_id' => $period->id,
                'imported_by' => $actor?->id,
                'original_name' => mb_substr($originalName, 0, 255),
                'file_hash' => $fileHash,
                'total_rows' => count($rows),
                'accepted_rows' => 0,
                'rejected_rows' => 0,
                'pending_rows' => 0,
                'errors_json' => [],
            ]);

            $employees = Employee::withoutGlobalScopes()
                ->where('company_id', $period->company_id)
                ->get(['id', 'employee_no'])
                ->keyBy(fn (Employee $employee): string => mb_strtolower($employee->employee_no));

            $errors = [];
            $accepted = 0;
            $pending = 0;
            $rejected = 0;
            $affected = [];
            $seenHashes = [];
            $validRows = [];

            foreach ($rows as $row) {
                $validated = $this->validateRow($row, $period, $employees, $seenHashes, $timezone);

                if (isset($validated['error'])) {
                    $errors[] = [
                        'row' => $row['line'],
                        'employee_no' => $row['employee_no'] === '' ? null : $row['employee_no'],
                        'message' => $validated['error'],
                    ];
                    $rejected++;

                    continue;
                }

                $validRows[] = $validated;
            }

            // Check duplicates against the database in one query, not once per
            // row. A row is all-or-nothing: if either its in or out punch already
            // exists, the whole row is reported and neither punch is stored.
            $allHashes = collect($validRows)
                ->pluck('hashes')
                ->flatten()
                ->unique()
                ->values()
                ->all();

            $existingHashes = AttendancePunch::withoutGlobalScopes()
                ->where('company_id', $period->company_id)
                ->whereIn('source_hash', $allHashes)
                ->pluck('source_hash')
                ->flip();

            // A pending punch that was assigned to an employee keeps its raw
            // source hash. A later corrected import can therefore have a
            // different hash for the same real punch, so compare the semantic
            // identity too (employee + UTC instant + direction).
            $dates = collect($validRows)->pluck('work_date')->unique()->values()->all();
            $existingSemantic = collect();

            if ($dates !== []) {
                $existingSemantic = AttendancePunch::withoutGlobalScopes()
                    ->where('company_id', $period->company_id)
                    ->where('status', 'accepted')
                    ->whereNotNull('employee_id')
                    ->where(function ($query) use ($dates): void {
                        foreach ($dates as $date) {
                            $query->orWhereDate('work_date', $date);
                        }
                    })
                    ->get(['employee_id', 'work_date', 'punch_at', 'direction'])
                    ->keyBy(fn (AttendancePunch $punch): string => $this->punchKey(
                        $punch->employee_id,
                        $punch->punch_at->format('Y-m-d H:i:s'),
                        $punch->direction,
                    ));
            }

            $seenSemantic = [];

            foreach ($validRows as $validated) {
                $row = $validated['row'];
                $hasDuplicate = collect($validated['hashes'])->contains(
                    fn (string $hash): bool => $existingHashes->has($hash)
                );

                if (! $hasDuplicate && $validated['employee_id'] !== null) {
                    foreach ($validated['punches'] as $punch) {
                        $key = $this->punchKey(
                            $validated['employee_id'],
                            $punch['at'],
                            $punch['direction'],
                        );

                        if ($existingSemantic->has($key) || isset($seenSemantic[$key])) {
                            $hasDuplicate = true;

                            break;
                        }
                    }
                }

                if ($hasDuplicate) {
                    $errors[] = [
                        'row' => $row['line'],
                        'employee_no' => $row['employee_no'] === '' ? null : $row['employee_no'],
                        'message' => 'این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.',
                    ];
                    $rejected++;

                    continue;
                }

                $status = $validated['employee_id'] === null ? 'pending' : 'accepted';

                foreach ($validated['punches'] as $punch) {
                    AttendancePunch::withoutGlobalScopes()->create([
                        'company_id' => $period->company_id,
                        'attendance_import_batch_id' => $batch->id,
                        'employee_id' => $validated['employee_id'],
                        'employee_no_raw' => $validated['employee_no'],
                        'work_date' => $validated['work_date'],
                        'punch_at' => $punch['at'],
                        'direction' => $punch['direction'],
                        'source_hash' => $punch['hash'],
                        'status' => $status,
                        'row_number' => $row['line'],
                    ]);
                }

                if ($status === 'accepted') {
                    $accepted++;

                    foreach ($validated['punches'] as $punch) {
                        $seenSemantic[$this->punchKey(
                            $validated['employee_id'],
                            $punch['at'],
                            $punch['direction'],
                        )] = true;
                    }

                    $affected[$validated['employee_id'].'|'.$validated['work_date']] = [
                        $validated['employee_id'],
                        $validated['work_date'],
                    ];
                } else {
                    $pending++;
                }
            }

            $batch->update([
                'accepted_rows' => $accepted,
                'rejected_rows' => $rejected,
                'pending_rows' => $pending,
                'errors_json' => $errors,
            ]);

            foreach ($affected as [$employeeId, $workDate]) {
                $this->rebuildDay($period->company_id, (int) $employeeId, (string) $workDate);
            }

            AuditLog::record(
                action: 'attendance.imported',
                entityType: AttendanceImportBatch::class,
                entityId: $batch->id,
                companyId: $period->company_id,
                after: [
                    'pay_period_id' => $period->id,
                    'original_name' => $batch->original_name,
                    'total_rows' => count($rows),
                    'accepted_rows' => $accepted,
                    'rejected_rows' => $rejected,
                    'pending_rows' => $pending,
                ],
            );

            return $batch->fresh();
        });
    }

    /**
     * Resolve one pending punch by assigning it to an employee or excluding it.
     * A mandatory reason and an audit entry keep the correction traceable.
     */
    public function resolve(
        AttendancePunch $punch,
        string $action,
        ?int $employeeId,
        string $reason,
        User $actor,
    ): AttendancePunch {
        return DB::transaction(function () use ($punch, $action, $employeeId, $reason, $actor): AttendancePunch {
            $punch = AttendancePunch::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($punch->id);

            $batch = AttendanceImportBatch::withoutGlobalScopes()->findOrFail($punch->attendance_import_batch_id);
            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($batch->pay_period_id);

            if ($batch->isVoided()) {
                throw ValidationException::withMessages([
                    'reason' => 'فایل این تردد باطل شده است و اصلاح آن مجاز نیست.',
                ]);
            }

            if (! $period->isOpen()) {
                throw ValidationException::withMessages([
                    'reason' => 'این دوره بسته شده است و اصلاح کارکرد در آن مجاز نیست.',
                ]);
            }

            if ($punch->status !== 'pending') {
                throw ValidationException::withMessages([
                    'reason' => 'این ردیف قبلاً بررسی شده است و دوباره قابل اصلاح نیست.',
                ]);
            }

            $oldEmployeeId = $punch->employee_id;

            if ($action === 'assign') {
                $employee = Employee::withoutGlobalScopes()
                    ->where('company_id', $punch->company_id)
                    ->find($employeeId);

                if ($employee === null) {
                    throw ValidationException::withMessages([
                        'employee_id' => 'کارمند انتخاب‌شده در این شرکت وجود ندارد.',
                    ]);
                }

                $duplicate = AttendancePunch::withoutGlobalScopes()
                    ->where('company_id', $punch->company_id)
                    ->where('employee_id', $employee->id)
                    ->where('work_date', $punch->work_date->toDateString())
                    ->where('direction', $punch->direction)
                    ->where('punch_at', $punch->punch_at)
                    ->where('status', 'accepted')
                    ->whereKeyNot($punch->id)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'employee_id' => 'برای این کارمند در همین تاریخ و ساعت، تردد مشابهی ثبت شده است.',
                    ]);
                }

                $punch->employee_id = $employee->id;
                $punch->status = 'accepted';
            } elseif ($action === 'exclude') {
                $punch->employee_id = null;
                $punch->status = 'excluded';
            } else {
                throw ValidationException::withMessages([
                    'action' => 'نوع اقدام معتبر نیست.',
                ]);
            }

            $before = [
                'status' => 'pending',
                'employee_id' => $oldEmployeeId,
            ];

            $punch->resolved_by = $actor->id;
            $punch->resolved_at = now();
            $punch->resolution_reason = $reason;
            $punch->save();

            if ($oldEmployeeId !== null) {
                $this->rebuildDay($punch->company_id, (int) $oldEmployeeId, $punch->work_date->toDateString());
            }

            if ($punch->status === 'accepted' && $punch->employee_id !== null) {
                $this->rebuildDay($punch->company_id, (int) $punch->employee_id, $punch->work_date->toDateString());
            }

            AuditLog::record(
                action: 'attendance.punch_resolved',
                entityType: AttendancePunch::class,
                entityId: $punch->id,
                companyId: $punch->company_id,
                before: $before,
                after: [
                    'status' => $punch->status,
                    'employee_id' => $punch->employee_id,
                ],
                reason: $reason,
            );

            return $punch->fresh();
        });
    }

    /**
     * Void a batch without deleting its history. Its punches stop contributing
     * to derived days, the pending queue and preflight, and affected days are
     * rebuilt from the remaining active batches.
     */
    public function voidBatch(AttendanceImportBatch $batch, string $reason, User $actor): AttendanceImportBatch
    {
        return DB::transaction(function () use ($batch, $reason, $actor): AttendanceImportBatch {
            $batch = AttendanceImportBatch::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($batch->id);

            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($batch->pay_period_id);

            if ($batch->isVoided()) {
                throw ValidationException::withMessages([
                    'reason' => 'این فایل قبلاً باطل شده است و دوباره قابل ابطال نیست.',
                ]);
            }

            if (! $period->isOpen()) {
                throw ValidationException::withMessages([
                    'reason' => 'این دوره بسته شده است و ابطال فایل در آن مجاز نیست.',
                ]);
            }

            $affected = AttendancePunch::withoutGlobalScopes()
                ->where('attendance_import_batch_id', $batch->id)
                ->where('status', 'accepted')
                ->whereNotNull('employee_id')
                ->get(['employee_id', 'work_date'])
                ->map(fn (AttendancePunch $punch): string => $punch->employee_id.'|'.$punch->work_date->toDateString())
                ->unique()
                ->values();

            $batch->voided_at = now();
            $batch->voided_by = $actor->id;
            $batch->void_reason = $reason;
            $batch->save();

            foreach ($affected as $key) {
                [$employeeId, $workDate] = explode('|', (string) $key, 2);
                $this->rebuildDay($batch->company_id, (int) $employeeId, $workDate);
            }

            AuditLog::record(
                action: 'attendance.batch_voided',
                entityType: AttendanceImportBatch::class,
                entityId: $batch->id,
                companyId: $batch->company_id,
                before: ['voided_at' => null],
                after: [
                    'voided_at' => $batch->voided_at->toIso8601String(),
                    'original_name' => $batch->original_name,
                ],
                reason: $reason,
            );

            return $batch->fresh();
        });
    }

    /**
     * Apply a human correction to an accepted day. The correction row is
     * append-only; the derived day points at the latest correction and later
     * imports only update its punch count.
     */
    public function correctDay(
        PayPeriod $period,
        AttendanceDay $day,
        string $firstIn,
        string $lastOut,
        string $reason,
        User $actor,
    ): AttendanceDayCorrection {
        return DB::transaction(function () use ($period, $day, $firstIn, $lastOut, $reason, $actor): AttendanceDayCorrection {
            $period = PayPeriod::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($period->id);

            $day = AttendanceDay::withoutGlobalScopes()
                ->lockForUpdate()
                ->findOrFail($day->id);

            if ($day->company_id !== $period->company_id
                || $day->work_date->toDateString() < $period->start_date->toDateString()
                || $day->work_date->toDateString() > $period->end_date->toDateString()) {
                throw ValidationException::withMessages([
                    'period' => 'این روز کارکرد به دورهٔ انتخاب‌شده تعلق ندارد.',
                ]);
            }

            if (! $period->isOpen()) {
                throw ValidationException::withMessages([
                    'period' => 'این دوره بسته شده است و اصلاح روز کارکرد در آن مجاز نیست.',
                ]);
            }

            $first = $this->parseTime($firstIn);
            $last = $this->parseTime($lastOut);

            if ($first === null) {
                throw ValidationException::withMessages([
                    'first_in' => 'ساعت ورود باید به قالب ۲۴ساعته مانند 09:00 باشد.',
                ]);
            }

            if ($last === null) {
                throw ValidationException::withMessages([
                    'last_out' => 'ساعت خروج باید به قالب ۲۴ساعته مانند 18:00 باشد.',
                ]);
            }

            if ($first === $last) {
                throw ValidationException::withMessages([
                    'last_out' => 'ساعت خروج باید با ساعت ورود متفاوت باشد.',
                ]);
            }

            $workDate = $day->work_date->toDateString();
            $outDate = $last < $first
                ? CarbonImmutable::parse($workDate)->addDay()->toDateString()
                : $workDate;
            $timezone = $period->company?->timezone ?? config('app.timezone');

            $firstUtc = $this->localToUtc($workDate, $first, $timezone);
            $lastUtc = $this->localToUtc($outDate, $last, $timezone);

            $before = [
                'first_in_at' => $day->first_in_at?->toIso8601String(),
                'last_out_at' => $day->last_out_at?->toIso8601String(),
                'status' => $day->status,
            ];

            $correction = AttendanceDayCorrection::withoutGlobalScopes()->create([
                'company_id' => $day->company_id,
                'employee_id' => $day->employee_id,
                'work_date' => $workDate,
                'first_in_at' => $firstUtc,
                'last_out_at' => $lastUtc,
                'reason' => $reason,
                'corrected_by' => $actor->id,
            ]);

            $day->fill([
                'first_in_at' => $firstUtc,
                'last_out_at' => $lastUtc,
                'status' => 'complete',
                'attendance_day_correction_id' => $correction->id,
            ])->save();

            AuditLog::record(
                action: 'attendance.day_corrected',
                entityType: AttendanceDay::class,
                entityId: $day->id,
                companyId: $day->company_id,
                before: $before,
                after: [
                    'correction_id' => $correction->id,
                    'first_in_at' => $firstUtc,
                    'last_out_at' => $lastUtc,
                    'status' => 'complete',
                ],
                reason: $reason,
            );

            return $correction->fresh();
        });
    }

    public function rebuildDay(int $companyId, int $employeeId, string $workDate): void
    {
        $activeBatches = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereNull('voided_at')
            ->select('id');

        $punches = AttendancePunch::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('employee_id', $employeeId)
            ->whereDate('work_date', $workDate)
            ->where('status', 'accepted')
            ->whereIn('attendance_import_batch_id', $activeBatches)
            ->orderBy('punch_at')
            ->orderBy('id')
            ->get();

        $day = AttendanceDay::withoutGlobalScopes()
            ->where('employee_id', $employeeId)
            ->whereDate('work_date', $workDate)
            ->first();

        $correction = $day?->attendance_day_correction_id === null
            ? null
            : AttendanceDayCorrection::withoutGlobalScopes()->find($day->attendance_day_correction_id);

        if ($punches->isEmpty() && $correction === null) {
            if ($day !== null) {
                $day->delete();
            }

            return;
        }

        if ($day === null) {
            $day = new AttendanceDay([
                'employee_id' => $employeeId,
                'work_date' => $workDate,
            ]);
        }

        if ($correction !== null) {
            $firstInAt = $correction->first_in_at;
            $lastOutAt = $correction->last_out_at;
            $status = 'complete';
        } else {
            /** @var AttendancePunch|null $firstIn */
            $firstIn = $punches->firstWhere('direction', 'in');
            /** @var AttendancePunch|null $lastOut */
            $lastOut = $punches->where('direction', 'out')->last();
            $firstInAt = $firstIn?->punch_at;
            $lastOutAt = $lastOut?->punch_at;
            $status = $firstIn !== null
                && $lastOut !== null
                && $lastOut->punch_at->greaterThan($firstIn->punch_at)
                ? 'complete'
                : 'incomplete';
        }

        $day->fill([
            'company_id' => $companyId,
            'first_in_at' => $firstInAt,
            'last_out_at' => $lastOutAt,
            'punch_count' => $punches->count(),
            'status' => $status,
            'attendance_day_correction_id' => $correction?->id,
        ])->save();
    }

    /**
     * @return list<array{line: int, employee_no: string, work_date: string, check_in: string, check_out: string}>
     */
    private function parse(string $contents): array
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

        $header = fgetcsv($handle, 0, ',', '"', '');
        fclose($handle);

        if (! is_array($header)) {
            $this->fail('ردیف سرستون پیدا نشد.');
        }

        $header = array_map(
            fn ($value): string => strtolower(trim(str_replace("\xEF\xBB\xBF", '', (string) $value))),
            $header,
        );

        if (count($header) !== count(array_unique($header))) {
            $this->fail('نام ستون‌ها در سرستون تکراری است.');
        }

        foreach (self::HEADER as $column) {
            if (! in_array($column, $header, true)) {
                $this->fail('سرستون باید شامل employee_no، work_date، check_in و check_out باشد.');
            }
        }

        $indexes = array_flip($header);
        $rows = [];
        $line = 1;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $contents);
        rewind($handle);
        fgetcsv($handle, 0, ',', '"', '');

        while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line++;

            if ($this->isBlankRow($cells)) {
                continue;
            }

            if (count($rows) >= self::MAX_ROWS) {
                fclose($handle);
                $this->fail('فایل بیش از '.Jalali::toPersianDigits((string) self::MAX_ROWS).' ردیف داده دارد.');
            }

            $rows[] = [
                'line' => $line,
                'employee_no' => trim(Jalali::toLatinDigits((string) ($cells[$indexes['employee_no']] ?? ''))),
                'work_date' => trim((string) ($cells[$indexes['work_date']] ?? '')),
                'check_in' => trim((string) ($cells[$indexes['check_in']] ?? '')),
                'check_out' => trim((string) ($cells[$indexes['check_out']] ?? '')),
            ];
        }

        fclose($handle);

        if ($rows === []) {
            $this->fail('فایل هیچ ردیف داده‌ای ندارد.');
        }

        return $rows;
    }

    /**
     * @param  array{line: int, employee_no: string, work_date: string, check_in: string, check_out: string}  $row
     * @param  Collection<string, Employee>  $employees
     * @param  array<string, true>  $seenHashes
     * @return array<string, mixed>
     */
    private function validateRow(array $row, PayPeriod $period, Collection $employees, array &$seenHashes, string $timezone): array
    {
        if ($row['employee_no'] === '') {
            return ['error' => 'شمارهٔ کارمندی خالی است.'];
        }

        if (mb_strlen($row['employee_no']) > 40) {
            return ['error' => 'شمارهٔ کارمندی نمی‌تواند بیش از ۴۰ نویسه باشد.'];
        }

        $workDate = Jalali::parseDate($row['work_date']);

        if ($workDate === null) {
            return ['error' => 'تاریخ کارکرد شمسی معتبر نیست؛ قالب درست: ۱۴۰۵/۰۹/۰۱.'];
        }

        $date = $workDate->toDateString();

        if ($date < $period->start_date->toDateString() || $date > $period->end_date->toDateString()) {
            return ['error' => 'تاریخ کارکرد خارج از بازهٔ این دوره است.'];
        }

        $checkIn = $this->parseTime($row['check_in']);

        if ($checkIn === null) {
            return ['error' => 'ساعت ورود معتبر نیست؛ قالب درست: 08:00.'];
        }

        $checkOut = null;
        $outDate = $date;

        if ($row['check_out'] !== '') {
            $checkOut = $this->parseTime($row['check_out']);

            if ($checkOut === null) {
                return ['error' => 'ساعت خروج معتبر نیست؛ قالب درست: 17:00.'];
            }

            if ($checkOut === $checkIn) {
                return ['error' => 'ساعت خروج باید با ساعت ورود متفاوت باشد.'];
            }

            // A smaller out time means the shift crossed local midnight. The
            // punch keeps the shift's work_date but its instant is next day.
            if ($checkOut < $checkIn) {
                $outDate = CarbonImmutable::parse($date)->addDay()->toDateString();
            }
        }

        $employee = $employees->get(mb_strtolower($row['employee_no']));
        $hashes = [];
        $punches = [];
        $directions = [['direction' => 'in', 'date' => $date, 'time' => $checkIn]];

        if ($checkOut !== null) {
            $directions[] = ['direction' => 'out', 'date' => $outDate, 'time' => $checkOut];
        }

        foreach ($directions as $punch) {
            $hash = $this->punchHash(
                $period->company_id,
                $row['employee_no'],
                $punch['date'],
                $punch['time'],
                $punch['direction'],
            );

            if (isset($seenHashes[$hash])) {
                return ['error' => 'این ردیف تکراری است (همان کارمند، تاریخ، ساعت و جهت).'];
            }

            $seenHashes[$hash] = true;
            $hashes[] = $hash;
            $punches[] = [
                'direction' => $punch['direction'],
                'time' => $punch['time'],
                'at' => $this->localToUtc($punch['date'], $punch['time'], $timezone),
                'hash' => $hash,
            ];
        }

        return [
            'row' => $row,
            'employee_id' => $employee?->id,
            'employee_no' => $row['employee_no'],
            'work_date' => $date,
            'hashes' => $hashes,
            'punches' => $punches,
        ];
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

    private function punchKey(int $employeeId, string $utcDateTime, string $direction): string
    {
        return $employeeId.'|'.$utcDateTime.'|'.$direction;
    }

    /**
     * Convert the company's local wall-clock time to UTC for storage.
     * work_date stays the local Gregorian workday; punch_at is canonical UTC.
     */
    private function localToUtc(string $date, string $time, string $timezone): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, $timezone)
            ->utc()
            ->format('Y-m-d H:i:s');
    }

    private function isBlankRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
