<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendanceImportPreview;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\WorkweekDay;
use App\Services\Time\AttendanceImportService;
use App\Services\Time\AttendancePreviewService;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AttendanceImportIntegrityTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function makeConfiguredCompany(array $attributes = []): Company
    {
        $company = Company::factory()->create($attributes);

        foreach (range(0, 6) as $weekday) {
            WorkweekDay::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'weekday' => $weekday,
                'is_working' => true,
            ]);
        }

        return $company;
    }

    private function makePeriod(Company $company, int $year = 1405, int $month = 9): PayPeriod
    {
        [$start, $end] = Jalali::monthBounds($year, $month);

        return PayPeriod::factory()->create([
            'company_id' => $company->id,
            'year_jalali' => $year,
            'month_jalali' => $month,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'open',
        ]);
    }

    private function csv(string $rows, string $header = 'employee_no,work_date,check_in,check_out'): string
    {
        return $header."\n".$rows."\n";
    }

    private function upload(string $contents, string $name = 'attendance.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function previewService(): AttendancePreviewService
    {
        return app(AttendancePreviewService::class);
    }

    private function importService(): AttendanceImportService
    {
        return app(AttendanceImportService::class);
    }

    private function makeActiveBatch(Company $company, PayPeriod $period, string $seed): AttendanceImportBatch
    {
        $hash = hash('sha256', $seed);
        $batch = AttendanceImportBatch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'original_name' => $seed.'.csv',
            'file_hash' => $hash,
            'total_rows' => 1,
            'accepted_rows' => 1,
        ]);
        $batch->forceFill([
            'original_file_hash' => $hash,
            'active_dedupe_key' => $hash,
        ])->save();

        return $batch->fresh();
    }

    private function seedPunch(
        Company $company,
        AttendanceImportBatch $batch,
        ?Employee $employee,
        string $employeeNoRaw,
        string $workDate,
        CarbonInterface|string $punchAt,
        string $direction,
        string $status,
        string $seed,
        ?string $activePunchKey = null,
    ): AttendancePunch {
        $sourceHash = hash('sha256', 'source-'.$seed);
        $punch = AttendancePunch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'attendance_import_batch_id' => $batch->id,
            'employee_id' => $employee?->id,
            'employee_no_raw' => $employeeNoRaw,
            'work_date' => $workDate,
            'punch_at' => $punchAt,
            'direction' => $direction,
            'source_hash' => $sourceHash,
            'status' => $status,
            'row_number' => 2,
        ]);
        $punch->forceFill([
            'active_source_key' => $sourceHash,
            'active_punch_key' => $activePunchKey,
        ])->save();

        return $punch->fresh();
    }

    private function assertValidationError(
        callable $callback,
        string $key,
        string $message,
    ): void {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertSame([$message], $exception->errors()[$key] ?? null);

            return;
        }

        $this->fail('Expected ValidationException was not thrown.');
    }

    private function firstErrorFromSession(): string
    {
        $errors = session('errors');
        $this->assertNotNull($errors);

        return (string) $errors->first('file');
    }

    public function test_preview_commit_preserves_original_hash_canonical_hash_mapping_and_preview_provenance(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);

        $rawContents = "کد کارمندی,تاریخ کارکرد,ساعت ورود,ساعت خروج,توضیح\n"
            ."EMP-1001,1405/09/01,08:00,17:00,یادداشت آزمایشی\n";
        $previewResponse = $this->actingAs($hr)->post(route('attendance.import.preview.store'), [
            'pay_period_id' => $period->id,
            'file' => $this->upload($rawContents, 'raw-attendance.csv'),
        ]);

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $previewResponse->assertRedirect(route('attendance.import.preview.show', $preview));
        $this->assertSame(
            ['employee_no' => 0, 'work_date' => 1, 'check_in' => 2, 'check_out' => 3],
            $preview->mapping_json,
        );

        $previewId = $preview->id;
        $previewPath = $preview->stored_path;
        $commitResponse = $this->actingAs($hr)->post(
            route('attendance.import.preview.commit', $preview),
            ['mapping' => $preview->mapping_json],
        );

        $commitResponse->assertRedirect("/attendance/periods/{$period->id}");
        $commitResponse->assertSessionHasNoErrors();

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $rawBatch = DB::table('attendance_import_batches')->where('id', $batch->id)->first();
        $this->assertNotNull($rawBatch);

        $rawHash = hash('sha256', $rawContents);
        $canonicalContents = "employee_no,work_date,check_in,check_out\n"
            ."EMP-1001,1405/09/01,08:00,17:00\n";
        $canonicalHash = hash('sha256', $canonicalContents);

        $this->assertNotSame($rawHash, $canonicalHash);
        $this->assertSame($rawHash, $rawBatch->original_file_hash);
        $this->assertSame($canonicalHash, $rawBatch->file_hash);
        $this->assertSame($rawHash, $rawBatch->active_dedupe_key);
        $this->assertSame($previewId, (int) $rawBatch->source_preview_id);
        $this->assertSame(
            ['employee_no' => 0, 'work_date' => 1, 'check_in' => 2, 'check_out' => 3],
            json_decode((string) $rawBatch->mapping_json, true),
        );

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.imported')
            ->sole();
        $after = $audit->after_json;
        $this->assertIsArray($after);
        $this->assertSame($canonicalHash, $after['file_hash']);
        $this->assertSame($rawHash, $after['original_file_hash']);
        $this->assertSame($previewId, $after['source_preview_id']);
        $this->assertSame(
            ['employee_no' => 0, 'work_date' => 1, 'check_in' => 2, 'check_out' => 3],
            $after['mapping_json'],
        );
        $this->assertSame(1, $after['accepted_rows']);
        $this->assertSame(0, $after['pending_rows']);
        $this->assertSame(0, $after['rejected_rows']);

        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        Storage::disk('local')->assertMissing($previewPath);
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_reupload_of_committed_preview_file_warns_and_direct_duplicate_is_rejected(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $contents = $this->csv('EMP-1001,1405/09/01,08:00,17:00');

        $this->actingAs($hr)->post(route('attendance.import.preview.store'), [
            'pay_period_id' => $period->id,
            'file' => $this->upload($contents),
        ])->assertSessionHasNoErrors();
        $firstPreview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->actingAs($hr)
            ->post(route('attendance.import.preview.commit', $firstPreview), [
                'mapping' => $firstPreview->mapping_json,
            ])
            ->assertRedirect("/attendance/periods/{$period->id}")
            ->assertSessionHasNoErrors();

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());

        $this->actingAs($hr)->post(route('attendance.import.preview.store'), [
            'pay_period_id' => $period->id,
            'file' => $this->upload($contents),
        ])->assertSessionHasNoErrors();
        $reuploaded = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $reuploadedPath = $reuploaded->stored_path;

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $reuploaded))
            ->assertOk()
            ->assertSee('data-preview-warning="duplicate-file"', false)
            ->assertSee('این فایل عیناً قبلاً در دورهٔ '.$period->label().' وارد شده است.');

        $duplicateMessage = "این فایل عیناً قبلاً در دورهٔ {$period->label()} وارد شده است. برای جلوگیری از تکرار، دوباره ذخیره نشد.";

        $response = $this->actingAs($hr)->post(
            route('attendance.import.preview.commit', $reuploaded),
            ['mapping' => $reuploaded->mapping_json],
        );
        $response->assertSessionHasErrors('file');
        $this->assertSame($duplicateMessage, $this->firstErrorFromSession());

        $this->assertValidationError(
            fn () => $this->importService()->importContents($period, $contents, 'direct.csv', $hr),
            'file',
            $duplicateMessage,
        );

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertTrue(AttendanceImportPreview::withoutGlobalScopes()->whereKey($reuploaded->id)->exists());
        Storage::disk('local')->assertExists($reuploadedPath);
    }

    public function test_same_original_bytes_with_different_mapping_are_blocked_as_duplicate_file(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $contents = "employee_no,work_date,check_in,check_out,alt_code\n"
            ."EMP-1001,1405/09/01,08:00,17:00,EMP-1001\n";
        $previews = $this->previewService();

        $firstPreview = $previews->createPreview($period, $this->upload($contents), $hr);
        $batch = $previews->commitPreview($firstPreview, $firstPreview->mapping_json, $hr);
        $this->assertSame(1, $batch->accepted_rows);

        $secondPreview = $previews->createPreview($period, $this->upload($contents), $hr);
        $this->assertNotSame($firstPreview->id, $secondPreview->id);
        $alternateMapping = [
            'employee_no' => 4,
            'work_date' => 1,
            'check_in' => 2,
            'check_out' => 3,
        ];

        $this->assertValidationError(
            fn () => $previews->commitPreview($secondPreview, $alternateMapping, $hr),
            'file',
            "این فایل عیناً قبلاً در دورهٔ {$period->label()} وارد شده است. برای جلوگیری از تکرار، دوباره ذخیره نشد.",
        );

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
        Storage::disk('local')->assertExists($secondPreview->stored_path);
    }

    public function test_different_original_files_with_same_canonical_rows_report_row_duplicates_not_file_duplicate(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $previews = $this->previewService();

        $firstContents = "employee_no,work_date,check_in,check_out\n"
            ."EMP-1001,1405/09/01,08:00,17:00\n";
        $secondContents = "کد کارمندی,تاریخ کارکرد,ساعت ورود,ساعت خروج\n"
            ."EMP-1001,1405/09/01,08:00,17:00\n";
        $this->assertNotSame(hash('sha256', $firstContents), hash('sha256', $secondContents));

        $firstPreview = $previews->createPreview($period, $this->upload($firstContents, 'first.csv'), $hr);
        $firstBatch = $previews->commitPreview($firstPreview, $firstPreview->mapping_json, $hr);

        $secondPreview = $previews->createPreview($period, $this->upload($secondContents, 'second.csv'), $hr);
        $secondBatch = $previews->commitPreview($secondPreview, $secondPreview->mapping_json, $hr);

        $this->assertNotSame($firstBatch->id, $secondBatch->id);
        $this->assertSame(1, $firstBatch->accepted_rows);
        $this->assertSame(0, $secondBatch->accepted_rows);
        $this->assertSame(1, $secondBatch->rejected_rows);
        $this->assertSame(0, $secondBatch->pending_rows);
        $this->assertSame(
            'این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.',
            $secondBatch->errors_json[0]['message'] ?? null,
        );
        $this->assertSame(2, $secondBatch->errors_json[0]['row'] ?? null);

        $firstRaw = DB::table('attendance_import_batches')->where('id', $firstBatch->id)->first();
        $secondRaw = DB::table('attendance_import_batches')->where('id', $secondBatch->id)->first();
        $this->assertNotNull($firstRaw);
        $this->assertNotNull($secondRaw);

        $canonicalHash = hash('sha256', $firstContents);
        $this->assertSame($canonicalHash, $firstRaw->file_hash);
        $this->assertSame($canonicalHash, $secondRaw->file_hash);
        $this->assertSame(hash('sha256', $firstContents), $firstRaw->original_file_hash);
        $this->assertSame(hash('sha256', $secondContents), $secondRaw->original_file_hash);
        $this->assertNotSame($firstRaw->original_file_hash, $secondRaw->original_file_hash);
        $this->assertSame(hash('sha256', $firstContents), $firstRaw->active_dedupe_key);
        $this->assertSame(hash('sha256', $secondContents), $secondRaw->active_dedupe_key);
        $this->assertSame($firstPreview->id, (int) $firstRaw->source_preview_id);
        $this->assertSame($secondPreview->id, (int) $secondRaw->source_preview_id);

        $this->assertSame(2, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame(2, AuditLog::withoutGlobalScopes()->where('action', 'attendance.imported')->count());
    }

    public function test_voided_batch_releases_dedupe_keys_and_allows_identical_reimport_with_rebuild_audit(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $contents = $this->csv('EMP-1001,1405/09/01,08:00,17:00');
        $imports = $this->importService();

        $first = $imports->importContents($period, $contents, 'first.csv', $hr);
        $fileHash = hash('sha256', $contents);

        $firstRaw = DB::table('attendance_import_batches')->where('id', $first->id)->first();
        $this->assertSame($fileHash, $firstRaw->active_dedupe_key);
        $firstPunches = DB::table('attendance_punches')
            ->where('attendance_import_batch_id', $first->id)
            ->get();
        $this->assertCount(2, $firstPunches);

        foreach ($firstPunches as $punch) {
            $this->assertNotNull($punch->active_source_key);
            $this->assertNotNull($punch->active_punch_key);
        }

        $firstDayId = (int) AttendanceDay::withoutGlobalScopes()->sole()->id;
        $imports->voidBatch($first, 'ابطال آزمایشی فایل', $hr);

        $voidedBatch = DB::table('attendance_import_batches')->where('id', $first->id)->first();
        $this->assertNotNull($voidedBatch->voided_at);
        $this->assertNull($voidedBatch->active_dedupe_key);

        $voidedPunches = DB::table('attendance_punches')
            ->where('attendance_import_batch_id', $first->id)
            ->get();
        $this->assertCount(2, $voidedPunches);

        foreach ($voidedPunches as $punch) {
            $this->assertNull($punch->active_source_key);
            $this->assertNull($punch->active_punch_key);
            $this->assertNotNull($punch->source_hash);
        }

        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());

        $voidAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.batch_voided')
            ->sole();
        $this->assertSame($fileHash, $voidAudit->after_json['original_file_hash']);
        $this->assertSame('first.csv', $voidAudit->after_json['original_name']);
        $deleteAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.day_rebuilt')
            ->where('entity_id', $firstDayId)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertIsArray($deleteAudit->before_json);
        $this->assertNull($deleteAudit->after_json);

        $second = $imports->importContents($period, $contents, 'second.csv', $hr);
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(1, $second->accepted_rows);

        $secondRaw = DB::table('attendance_import_batches')->where('id', $second->id)->first();
        $this->assertSame($fileHash, $secondRaw->active_dedupe_key);
        $this->assertSame(2, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(4, AttendancePunch::withoutGlobalScopes()->count());

        $secondPunches = DB::table('attendance_punches')
            ->where('attendance_import_batch_id', $second->id)
            ->get();
        $this->assertCount(2, $secondPunches);

        foreach ($secondPunches as $punch) {
            $this->assertNotNull($punch->active_source_key);
            $this->assertNotNull($punch->active_punch_key);
        }

        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());

        $rebuildAudits = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.day_rebuilt')
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $rebuildAudits);
        $this->assertNull($rebuildAudits[0]->before_json);
        $this->assertNotNull($rebuildAudits[0]->after_json);
        $this->assertNotNull($rebuildAudits[1]->before_json);
        $this->assertNull($rebuildAudits[1]->after_json);
        $this->assertNull($rebuildAudits[2]->before_json);
        $this->assertIsArray($rebuildAudits[2]->after_json);
        $this->assertSame('imported', $rebuildAudits[2]->after_json['source']);
        $this->assertSame('complete', $rebuildAudits[2]->after_json['status']);
    }

    public function test_preview_commit_rechecks_expiry_inside_transaction_and_writes_nothing(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $previews = $this->previewService();
        $preview = $previews->createPreview(
            $period,
            $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00')),
            $hr,
        );
        $storedPath = $preview->stored_path;
        $message = 'مهلت این پیش‌نمایش به پایان رسیده است.';

        $preview->update(['expires_at' => now()->subMinute()]);

        $this->assertValidationError(
            fn () => $previews->commitPreview($preview, $preview->mapping_json, $hr),
            'file',
            $message,
        );
        $this->assertNoPreviewCommitWrites($preview->id, $storedPath);

        $preview->update(['expires_at' => now()->subHour()]);

        $this->assertValidationError(
            fn () => $previews->commitPreview($preview, $preview->mapping_json, $hr),
            'file',
            $message,
        );
        $this->assertNoPreviewCommitWrites($preview->id, $storedPath);
    }

    private function assertNoPreviewCommitWrites(int $previewId, string $storedPath): void
    {
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.imported')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.day_rebuilt')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.import_preview_deleted')->count());
        $this->assertTrue(AttendanceImportPreview::withoutGlobalScopes()->whereKey($previewId)->exists());
        Storage::disk('local')->assertExists($storedPath);
    }

    public function test_expired_preview_purge_command_deletes_rows_files_and_audits_and_is_scheduled(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);
        $previews = $this->previewService();

        $expired = $previews->createPreview($period, $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00')), $hr);
        $expiredSecond = $previews->createPreview($period, $this->upload($this->csv('EMP-1001,1405/09/02,08:00,17:00')), $hr);
        $future = $previews->createPreview($period, $this->upload($this->csv('EMP-1001,1405/09/03,08:00,17:00')), $hr);
        $expired->update(['expires_at' => now()->subMinute()]);
        $expiredSecond->update(['expires_at' => now()->subHours(2)]);

        $this->assertSame(0, Artisan::call('attendance:purge-previews'));
        $this->assertSame('۲ پیش‌نمایش منقضی حذف شد.', trim(Artisan::output()));

        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertTrue(AttendanceImportPreview::withoutGlobalScopes()->whereKey($future->id)->exists());
        Storage::disk('local')->assertMissing($expired->stored_path);
        Storage::disk('local')->assertMissing($expiredSecond->stored_path);
        Storage::disk('local')->assertExists($future->stored_path);

        $audits = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.import_preview_deleted')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $audits);
        $this->assertSame(
            [$expired->id, $expiredSecond->id],
            $audits->pluck('entity_id')->map(static fn ($id): int => (int) $id)->all(),
        );

        foreach ($audits as $audit) {
            $this->assertSame(AttendanceImportPreview::class, $audit->entity_type);
            $this->assertSame($company->id, $audit->company_id);
            $this->assertSame('انقضای مهلت پیش‌نمایش ورود کارکرد', $audit->reason);
            $after = $audit->after_json;
            $this->assertIsArray($after);
            $this->assertSame(
                ['original_name', 'pay_period_id', 'expires_at', 'reason'],
                array_keys($after),
            );
            $this->assertSame($period->id, $after['pay_period_id']);
            $this->assertSame('expired', $after['reason']);
            $this->assertIsString($after['expires_at']);
        }

        $this->assertSame(0, Artisan::call('attendance:purge-previews'));
        $this->assertSame('۰ پیش‌نمایش منقضی حذف شد.', trim(Artisan::output()));
        $this->assertSame(2, AuditLog::withoutGlobalScopes()->where('action', 'attendance.import_preview_deleted')->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());

        $scheduled = collect(app(Schedule::class)->events())->first(
            static fn ($event): bool => str_contains((string) $event->command, 'attendance:purge-previews'),
        );
        $this->assertNotNull($scheduled);
        $this->assertSame('0 * * * *', $scheduled->expression);
        $this->assertTrue($scheduled->withoutOverlapping);
    }

    public function test_preview_show_and_delete_audit_cleanup_and_remove_storage_file(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);
        $previews = $this->previewService();

        $first = $previews->createPreview(
            $period,
            $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00'), 'first.csv'),
            $hr,
        );
        $firstPath = $first->stored_path;
        $first->update(['expires_at' => now()->subMinute()]);
        $first->refresh();
        $firstExpiresAt = $first->expires_at?->toIso8601String();

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $first))
            ->assertStatus(410)
            ->assertSee('مهلت این پیش‌نمایش به پایان رسیده است.');

        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->whereKey($first->id)->count());
        Storage::disk('local')->assertMissing($firstPath);

        $firstAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.import_preview_deleted')
            ->where('entity_id', $first->id)
            ->sole();
        $this->assertSame(AttendanceImportPreview::class, $firstAudit->entity_type);
        $this->assertSame($company->id, $firstAudit->company_id);
        $this->assertSame('انقضای مهلت پیش‌نمایش ورود کارکرد', $firstAudit->reason);
        $this->assertSame([
            'original_name' => 'first.csv',
            'pay_period_id' => $period->id,
            'expires_at' => $firstExpiresAt,
            'reason' => 'expired',
        ], $firstAudit->after_json);

        $second = $previews->createPreview(
            $period,
            $this->upload($this->csv('EMP-1001,1405/09/02,08:00,17:00'), 'second.csv'),
            $hr,
        );
        $secondPath = $second->stored_path;

        $previews->deletePreview($second, $hr, 'manual');

        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->whereKey($second->id)->count());
        Storage::disk('local')->assertMissing($secondPath);

        $secondAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.import_preview_deleted')
            ->where('entity_id', $second->id)
            ->sole();
        $this->assertSame('حذف پیش‌نمایش ورود کارکرد', $secondAudit->reason);
        $this->assertIsArray($secondAudit->after_json);
        $this->assertSame('second.csv', $secondAudit->after_json['original_name']);
        $this->assertSame($period->id, $secondAudit->after_json['pay_period_id']);
        $this->assertSame('manual', $secondAudit->after_json['reason']);

        $previews->deletePreview($second, $hr, 'manual');
        $this->assertSame(2, AuditLog::withoutGlobalScopes()->where('action', 'attendance.import_preview_deleted')->count());
    }

    public function test_preview_analysis_respects_stored_mapping_for_unmatched_and_duplicate_rows(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $imports = $this->importService();
        $previews = $this->previewService();

        $imports->importContents(
            $period,
            $this->csv('EMP-1001,1405/09/01,08:00,17:00'),
            'existing.csv',
            $hr,
        );

        $reorderedContents = "تاریخ کارکرد,کد کارمندی,ساعت ورود,ساعت خروج\n"
            ."1405/09/01,EMP-1001,08:00,17:00\n"
            ."1405/09/02,EMP-9999,08:00,17:00\n";
        $reordered = $previews->createPreview($period, $this->upload($reorderedContents, 'reordered.csv'), $hr);

        $this->assertSame(
            ['employee_no' => 1, 'work_date' => 0, 'check_in' => 2, 'check_out' => 3],
            $reordered->mapping_json,
        );
        $this->assertSame([], $reordered->row_errors_json);

        $analysis = $previews->analyzePreview($reordered);
        $this->assertSame(
            ['duplicate_file_period', 'duplicate_rows', 'unmatched_employees'],
            array_keys($analysis),
        );
        $this->assertNull($analysis['duplicate_file_period']);
        $this->assertSame([[
            'row' => 2,
            'message' => 'این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.',
        ]], $analysis['duplicate_rows']);
        $this->assertSame(['EMP-9999'], $analysis['unmatched_employees']);

        $partialContents = "employee_no,col_b,col_c,col_d\n"
            ."EMP-9999,1405/09/02,08:00,17:00\n"
            ."EMP-1001,1405/09/01,08:00,17:00\n";
        $partial = $previews->createPreview($period, $this->upload($partialContents, 'partial.csv'), $hr);

        $this->assertSame(
            ['employee_no' => 0, 'work_date' => null, 'check_in' => null, 'check_out' => null],
            $partial->mapping_json,
        );
        $this->assertSame([2, 3], array_column($partial->row_errors_json, 'row'));

        $partialAnalysis = $previews->analyzePreview($partial);
        $this->assertNull($partialAnalysis['duplicate_file_period']);
        $this->assertSame([], $partialAnalysis['duplicate_rows']);
        $this->assertSame(['EMP-9999'], $partialAnalysis['unmatched_employees']);

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_preview_and_import_share_validation_messages_for_invalid_dates_times_and_duplicates(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $contents = "employee_no,work_date,check_in,check_out\n"
            ."EMP-1001,not-a-date,08:00,17:00\n"
            ."EMP-1001,1405/09/01,25:00,17:00\n"
            ."EMP-1001,1405/09/01,08:00,17:99\n"
            ."EMP-1001,1405/09/01,08:00,08:00\n"
            ."EMP-1001,1405/10/01,08:00,17:00\n"
            ."EMP-1001,1405/09/01,08:00,17:00\n"
            ."EMP-1001,1405/09/01,08:00,17:00\n";

        $preview = $this->previewService()->createPreview($period, $this->upload($contents), $hr);
        $expected = [
            2 => 'تاریخ کارکرد شمسی معتبر نیست؛ قالب درست: ۱۴۰۵/۰۹/۰۱.',
            3 => 'ساعت ورود معتبر نیست؛ قالب درست: 08:00.',
            4 => 'ساعت خروج معتبر نیست؛ قالب درست: 17:00.',
            5 => 'ساعت خروج باید با ساعت ورود متفاوت باشد.',
            6 => 'تاریخ کارکرد خارج از بازهٔ این دوره است.',
            8 => 'این ردیف تکراری است (همان کارمند، تاریخ، ساعت و جهت).',
        ];
        $previewErrors = collect($preview->row_errors_json)
            ->mapWithKeys(static fn (array $error): array => [(int) $error['row'] => $error['message']])
            ->all();

        $this->assertSame($expected, $previewErrors);
        $this->assertSame(6, $preview->error_count);

        $batch = $this->importService()->importContents($period, $contents, 'attendance.csv', $hr);
        $importErrors = collect($batch->errors_json)
            ->mapWithKeys(static fn (array $error): array => [(int) $error['row'] => $error['message']])
            ->all();

        $this->assertSame($expected, $importErrors);
        $this->assertSame($previewErrors, $importErrors);
        $this->assertSame(1, $batch->accepted_rows);
        $this->assertSame(6, $batch->rejected_rows);
        $this->assertSame(0, $batch->pending_rows);
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_semantic_duplicate_uses_utc_punch_instant_across_overnight_dates(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $employeeOne = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $employeeTwo = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1002',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $imports = $this->importService();

        $overnightOutUtc = CarbonImmutable::parse('2026-11-26 02:00', 'Asia/Tehran')->utc();
        $this->assertSame('2026-11-25 22:30:00', $overnightOutUtc->format('Y-m-d H:i:s'));

        $legacyBatch = $this->makeActiveBatch($company, $period, 'legacy-overnight-batch');
        $legacyKey = hash('sha256', $employeeOne->id.'|2026-11-25 22:30:00|out');
        $legacyPunch = $this->seedPunch(
            $company,
            $legacyBatch,
            $employeeOne,
            'EMP-1001',
            '2026-11-26',
            $overnightOutUtc,
            'out',
            'accepted',
            'legacy-overnight-out',
            $legacyKey,
        );
        $pending = $this->seedPunch(
            $company,
            $legacyBatch,
            null,
            'EMP-9999',
            '2026-11-26',
            $overnightOutUtc,
            'out',
            'pending',
            'pending-overnight-out',
            null,
        );
        $this->assertNotNull($legacyPunch->id);
        $this->assertNotNull($pending->id);

        $contents = "employee_no,work_date,check_in,check_out\n"
            ."EMP-1001,1405/09/04,23:00,02:00\n"
            ."EMP-1002,1405/09/04,23:00,02:00\n";
        $batch = $imports->importContents($period, $contents, 'overnight.csv', $hr);

        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(1, $batch->accepted_rows);
        $this->assertSame(1, $batch->rejected_rows);
        $this->assertSame(2, $batch->errors_json[0]['row']);
        $this->assertSame(
            'این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.',
            $batch->errors_json[0]['message'],
        );

        $newPunches = AttendancePunch::withoutGlobalScopes()
            ->where('attendance_import_batch_id', $batch->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $newPunches);
        $this->assertSame([$employeeTwo->id, $employeeTwo->id], $newPunches->pluck('employee_id')->all());

        $checkIn = $newPunches->firstWhere('direction', 'in');
        $checkOut = $newPunches->firstWhere('direction', 'out');
        $this->assertNotNull($checkIn);
        $this->assertNotNull($checkOut);
        $this->assertSame('2026-11-25', $checkIn->work_date->toDateString());
        $this->assertSame('2026-11-25 19:30:00', $checkIn->punch_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-25', $checkOut->work_date->toDateString());
        $this->assertSame('2026-11-25 22:30:00', $checkOut->punch_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(
            hash('sha256', $employeeTwo->id.'|2026-11-25 22:30:00|out'),
            $checkOut->getAttribute('active_punch_key'),
        );

        $this->assertValidationError(
            fn () => $imports->resolve(
                $pending,
                'assign',
                $employeeTwo->id,
                'تلاش برای تخصیص تردد شبانه',
                $hr,
            ),
            'employee_id',
            'برای این کارمند در همین تاریخ و ساعت، تردد مشابهی ثبت شده است.',
        );
        $this->assertSame('pending', $pending->fresh()->status);
        $this->assertNull($pending->fresh()->employee_id);
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.punch_resolved')->count());
    }

    public function test_voided_batch_punches_are_ignored_by_preview_analysis_and_resolve_duplicate_checks(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $imports = $this->importService();
        $previews = $this->previewService();
        $firstContents = $this->csv('EMP-1001,1405/09/01,08:00,17:00');

        $firstBatch = $imports->importContents($period, $firstContents, 'first.csv', $hr);
        $secondBatch = $imports->importContents(
            $period,
            $this->csv('EMP-9999,1405/09/01,08:00,17:00'),
            'second.csv',
            $hr,
        );
        $this->assertSame(1, $secondBatch->pending_rows);

        $preview = $previews->createPreview(
            $period,
            $this->upload($firstContents, 'preview.csv'),
            $hr,
        );

        $before = $previews->analyzePreview($preview);
        $this->assertSame($period->label(), $before['duplicate_file_period']);
        $this->assertSame([[
            'row' => 2,
            'message' => 'این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.',
        ]], $before['duplicate_rows']);

        $pendingIn = AttendancePunch::withoutGlobalScopes()
            ->where('attendance_import_batch_id', $secondBatch->id)
            ->where('direction', 'in')
            ->sole();
        $duplicateMessage = 'برای این کارمند در همین تاریخ و ساعت، تردد مشابهی ثبت شده است.';

        $this->assertValidationError(
            fn () => $imports->resolve($pendingIn, 'assign', $employee->id, 'تلاش پیش از ابطال فایل', $hr),
            'employee_id',
            $duplicateMessage,
        );
        $this->assertSame('pending', $pendingIn->fresh()->status);

        $imports->voidBatch($firstBatch, 'ابطال فایل نخست', $hr);
        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());

        $after = $previews->analyzePreview($preview->fresh());
        $this->assertNull($after['duplicate_file_period']);
        $this->assertSame([], $after['duplicate_rows']);
        $this->assertSame([], $after['unmatched_employees']);

        $resolved = $imports->resolve(
            $pendingIn->fresh(),
            'assign',
            $employee->id,
            'تخصیص پس از ابطال فایل تکراری',
            $hr,
        );

        $this->assertSame('accepted', $resolved->status);
        $this->assertSame($employee->id, $resolved->employee_id);
        $this->assertSame(
            hash('sha256', $employee->id.'|2026-11-22 04:30:00|in'),
            $resolved->getAttribute('active_punch_key'),
        );
        $day = AttendanceDay::withoutGlobalScopes()->sole();
        $this->assertSame('incomplete', $day->status);
        $this->assertSame(1, $day->punch_count);
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'attendance.punch_resolved')->count());
    }

    public function test_resolve_unique_violation_is_reported_as_duplicate_error(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $target = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $other = $this->makeEmployee($company, [
            'employee_no' => 'EMP-2002',
            'hire_date' => '2026-01-01',
        ]);
        $period = $this->makePeriod($company);
        $batch = $this->makeActiveBatch($company, $period, 'collision-batch');

        $pendingAtUtc = CarbonImmutable::parse('2026-11-22 08:00', 'Asia/Tehran')->utc();
        $pending = $this->seedPunch(
            $company,
            $batch,
            null,
            'EMP-9999',
            '2026-11-22',
            $pendingAtUtc,
            'in',
            'pending',
            'collision-pending',
            null,
        );
        $collidingKey = hash('sha256', $target->id.'|'.$pendingAtUtc->format('Y-m-d H:i:s').'|in');
        $otherPunch = $this->seedPunch(
            $company,
            $batch,
            $other,
            'EMP-2002',
            '2026-11-22',
            CarbonImmutable::parse('2026-11-22 09:00', 'Asia/Tehran')->utc(),
            'in',
            'accepted',
            'collision-other',
            $collidingKey,
        );
        $this->assertSame($collidingKey, $otherPunch->getAttribute('active_punch_key'));

        $this->assertValidationError(
            fn () => $this->importService()->resolve(
                $pending,
                'assign',
                $target->id,
                'تلاش برای تخصیص با برخورد یکتایی',
                $hr,
            ),
            'employee_id',
            'برای این کارمند در همین تاریخ و ساعت، تردد مشابهی ثبت شده است.',
        );

        $freshPending = $pending->fresh();
        $this->assertSame('pending', $freshPending->status);
        $this->assertNull($freshPending->employee_id);
        $this->assertNull($freshPending->getAttribute('active_punch_key'));
        $this->assertNull($freshPending->resolved_at);
        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.punch_resolved')->count());
    }

    public function test_import_provenance_audit_is_pii_and_content_safe(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = Employee::factory()->withBankDetails()->create([
            'company_id' => $company->id,
            'employee_no' => 'EMP-1001',
            'first_name' => 'نام‌حساس‌کارمند',
            'last_name' => 'خانوادگی‌حساس',
            'insurance_number' => '99887766',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $period = $this->makePeriod($company);
        $secretNote = 'یادداشت-محرمانه-فایل-۱۲۳';
        $secondSecret = 'راز-ردیف-دوم';
        $rawContents = "employee_no,work_date,check_in,check_out,note\n"
            ."EMP-1001,1405/09/01,08:00,17:00,{$secretNote}\n"
            ."EMP-9999,1405/09/02,08:00,17:00,{$secondSecret}\n";

        $previews = $this->previewService();
        $preview = $previews->createPreview($period, $this->upload($rawContents, 'attendance.csv'), $hr);
        $previewId = $preview->id;
        $batch = $previews->commitPreview($preview, $preview->mapping_json, $hr);

        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(1, $batch->accepted_rows);
        $this->assertSame(1, $batch->pending_rows);
        $this->assertSame(0, $batch->rejected_rows);

        $logs = AuditLog::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('id')
            ->get();
        $this->assertEqualsCanonicalizing(
            ['attendance.import_previewed', 'attendance.day_rebuilt', 'attendance.imported'],
            $logs->pluck('action')->all(),
        );

        $previewed = $logs->firstWhere('action', 'attendance.import_previewed');
        $imported = $logs->firstWhere('action', 'attendance.imported');
        $this->assertNotNull($previewed);
        $this->assertNotNull($imported);
        $this->assertSame(
            ['pay_period_id', 'original_name', 'total_rows', 'error_count', 'expires_at'],
            array_keys($previewed->after_json),
        );

        $after = $imported->after_json;
        $this->assertIsArray($after);
        $this->assertSame([
            'pay_period_id',
            'original_name',
            'total_rows',
            'accepted_rows',
            'rejected_rows',
            'pending_rows',
            'file_hash',
            'original_file_hash',
            'source_preview_id',
            'mapping_json',
        ], array_keys($after));
        $this->assertSame($period->id, $after['pay_period_id']);
        $this->assertSame('attendance.csv', $after['original_name']);
        $this->assertSame(2, $after['total_rows']);
        $this->assertSame(1, $after['accepted_rows']);
        $this->assertSame(1, $after['pending_rows']);
        $this->assertSame(0, $after['rejected_rows']);
        $this->assertSame($previewId, $after['source_preview_id']);
        $this->assertSame(
            ['employee_no' => 0, 'work_date' => 1, 'check_in' => 2, 'check_out' => 3],
            $after['mapping_json'],
        );
        $this->assertSame(
            hash('sha256', $rawContents),
            $after['original_file_hash'],
        );

        $rawEmployee = DB::table('employees')->where('id', $employee->id)->first();
        $this->assertNotNull($rawEmployee);
        $forbidden = [
            $rawContents,
            $secretNote,
            $secondSecret,
            'EMP-1001',
            'EMP-9999',
            (string) $rawEmployee->first_name,
            (string) $rawEmployee->last_name,
            (string) $rawEmployee->insurance_number,
            Crypt::decryptString((string) $rawEmployee->national_id_encrypted),
            (string) $rawEmployee->national_id_hash,
            (string) $rawEmployee->national_id_encrypted,
            Crypt::decryptString((string) $rawEmployee->bank_account_encrypted),
            (string) $rawEmployee->bank_account_hash,
            (string) $rawEmployee->bank_account_encrypted,
            Crypt::decryptString((string) $rawEmployee->sheba_encrypted),
            (string) $rawEmployee->sheba_hash,
            (string) $rawEmployee->sheba_encrypted,
            'first_name',
            'last_name',
            'national_id',
            'insurance_number',
            'bank_account',
            'sheba',
        ];

        foreach ($logs as $log) {
            $encoded = json_encode([
                'action' => $log->action,
                'entity_type' => $log->entity_type,
                'before' => $log->before_json,
                'after' => $log->after_json,
                'reason' => $log->reason,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            $this->assertIsString($encoded);

            foreach ($forbidden as $value) {
                if ($value === '') {
                    continue;
                }

                $this->assertStringNotContainsString($value, $encoded);
            }
        }
    }
}
