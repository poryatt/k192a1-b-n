<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendanceImportPreview;
use App\Models\AttendancePunch;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AttendancePreviewTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function makeCompany(array $attributes = []): Company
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

    private function makePeriod(Company $company, int $year = 1405, int $month = 9, string $status = 'open'): PayPeriod
    {
        [$start, $end] = Jalali::monthBounds($year, $month);

        return PayPeriod::factory()->create([
            'company_id' => $company->id,
            'year_jalali' => $year,
            'month_jalali' => $month,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
        ]);
    }

    private function csv(string $rows, string $header = 'employee_no,work_date,check_in,check_out'): string
    {
        return $header."\n".$rows;
    }

    private function upload(string $contents, string $name = 'attendance.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function preview(
        User $actor,
        PayPeriod $period,
        string $contents,
        string $name = 'attendance.csv',
    ): TestResponse {
        return $this->actingAs($actor)->post('/attendance/import/preview', [
            'pay_period_id' => $period->id,
            'file' => $this->upload($contents, $name),
        ]);
    }

    private function firstError(TestResponse $response, string $key): string
    {
        $response->assertSessionHasErrors($key);

        return (string) session('errors')->first($key);
    }

    public function test_preview_suggests_aliases_and_commit_creates_a_single_batch(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $header = 'کد کارمندی,تاریخ کارکرد,ساعت ورود,ساعت خروج';
        $contents = $this->csv(
            "EMP-1001,1405/09/01,08:00,17:00\n".
            'EMP-1001,1405/09/02,08:15,17:05',
            $header,
        );

        $response = $this->preview($hr, $period, $contents, '../evil <script>.csv');

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $response->assertRedirect(route('attendance.import.preview.show', $preview));

        $this->assertSame($company->id, $preview->company_id);
        $this->assertSame($period->id, $preview->pay_period_id);
        $this->assertSame($hr->id, $preview->user_id);
        $this->assertSame(2, $preview->total_rows);
        $this->assertSame(
            ['employee_no' => 0, 'work_date' => 1, 'check_in' => 2, 'check_out' => 3],
            $preview->mapping_json,
        );
        $this->assertSame(
            ['کد کارمندی', 'تاریخ کارکرد', 'ساعت ورود', 'ساعت خروج'],
            $preview->headers_json,
        );
        $this->assertCount(2, $preview->sample_rows_json);
        $this->assertSame('EMP-1001', $preview->sample_rows_json[0]['cells'][0]);
        $this->assertSame(0, $preview->error_count);
        $this->assertSame([], $preview->row_errors_json);
        $this->assertTrue($preview->expires_at->between(now()->addHours(23), now()->addHours(25)));

        $this->assertStringStartsWith('import-previews/', $preview->stored_path);
        $this->assertStringNotContainsString('..', $preview->stored_path);
        $this->assertStringNotContainsString('/', substr($preview->stored_path, strlen('import-previews/')));
        $this->assertStringNotContainsString('<', $preview->original_name);
        $this->assertStringNotContainsString('/', $preview->original_name);
        $this->assertStringEndsWith('.csv', $preview->original_name);
        $this->assertTrue(Storage::disk('local')->exists($preview->stored_path));
        Storage::disk('public')->assertMissing($preview->stored_path);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.import_previewed',
            'entity_type' => AttendanceImportPreview::class,
            'entity_id' => $preview->id,
            'company_id' => $company->id,
        ]);
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertSee('پیش‌نمایش ورود کارکرد')
            ->assertSee('کد کارمندی')
            ->assertSee('name="mapping[employee_no]"', false)
            ->assertSee('EMP-1001')
            ->assertSee('تأیید و ثبت کارکرد');

        $this->actingAs($hr)
            ->post(route('attendance.import.preview.commit', $preview), [
                'mapping' => $preview->mapping_json,
            ])
            ->assertRedirect("/attendance/periods/{$period->id}")
            ->assertSessionHas('status');

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $this->assertSame($period->id, $batch->pay_period_id);
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(2, $batch->accepted_rows);
        $this->assertSame(0, $batch->pending_rows);
        $this->assertSame(0, $batch->rejected_rows);
        $this->assertSame(4, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        Storage::disk('local')->assertMissing($preview->stored_path);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.imported',
            'entity_id' => $batch->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_preview_accepts_manual_mapping_and_stores_at_most_fifty_sample_rows(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $this->makeEmployee($company, ['employee_no' => 'EMP-1002']);
        $period = $this->makePeriod($company);

        $rows = [];
        foreach (['EMP-1001', 'EMP-1002'] as $employeeNo) {
            for ($day = 1; $day <= 30; $day++) {
                $rows[] = sprintf('%s,1405/09/%02d,08:00,17:00', $employeeNo, $day);
            }
        }

        $header = 'col_a,col_b,col_c,col_d';
        $this->preview($hr, $period, $this->csv(implode("\n", $rows), $header))
            ->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->assertSame(60, $preview->total_rows);
        $this->assertCount(50, $preview->sample_rows_json);
        $this->assertSame(
            ['employee_no' => null, 'work_date' => null, 'check_in' => null, 'check_out' => null],
            $preview->mapping_json,
        );

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertSee('col_a')
            ->assertSee('۵۰');

        $this->actingAs($hr)
            ->post(route('attendance.import.preview.commit', $preview), [
                'mapping' => [
                    'employee_no' => 0,
                    'work_date' => 1,
                    'check_in' => 2,
                    'check_out' => 3,
                ],
            ])
            ->assertRedirect("/attendance/periods/{$period->id}")
            ->assertSessionHasNoErrors();

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $this->assertSame(60, $batch->total_rows);
        $this->assertSame(60, $batch->accepted_rows);
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
    }

    public function test_preview_reports_row_errors_and_counts_without_creating_a_batch(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->preview($hr, $period, $this->csv(
            "EMP-1001,1405/09/01,08:00,17:00\n".
            "EMP-1001,1405/09/02,25:00,17:00\n".
            "EMP-1001,1405/10/01,08:00,17:00\n".
            'EMP-9999,1405/09/03,08:00,17:00',
        ))->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->assertSame(4, $preview->total_rows);
        $this->assertSame(2, $preview->error_count);
        $this->assertCount(2, $preview->row_errors_json);
        $this->assertSame(3, $preview->row_errors_json[0]['row']);
        $this->assertSame(4, $preview->row_errors_json[1]['row']);
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertSee('ساعت ورود معتبر نیست')
            ->assertSee('خارج از بازهٔ این دوره');
    }

    public function test_preview_flags_duplicate_rows_but_not_unknown_employees(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->preview($hr, $period, $this->csv(
            "EMP-1001,1405/09/01,08:00,17:00\n".
            "EMP-1001,1405/09/01,08:00,17:00\n".
            "EMP-9999,1405/09/02,08:00,17:00\n".
            "EMP-1001,1405/09/03,08:00,17:00\n".
            'EMP-1001,1405/09/03,08:00,18:00',
        ))->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->assertSame(5, $preview->total_rows);
        $this->assertSame(2, $preview->error_count);
        $this->assertSame(
            [3, 6],
            array_column($preview->row_errors_json, 'row'),
        );
        $this->assertStringContainsString('تکراری', (string) $preview->row_errors_json[0]['message']);
    }

    public function test_wrong_header_is_rejected_with_a_persian_error_and_no_batch(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);

        $response = $this->preview(
            $hr,
            $period,
            "employee_no,work_date,check_in,check_out,check_out\nEMP-1001,1405/09/01,08:00,17:00,18:00",
        );

        $this->assertStringContainsString('سرستون', $this->firstError($response, 'file'));
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('import-previews'));

        $tooFewColumns = $this->preview($hr, $period, "foo,bar\nEMP-1001,1405/09/01");
        $this->assertStringContainsString('سرستون', $this->firstError($tooFewColumns, 'file'));

        $wrongExtension = $this->actingAs($hr)->post('/attendance/import/preview', [
            'pay_period_id' => $period->id,
            'file' => $this->upload('hello', 'attendance.pdf'),
        ]);
        $this->assertStringContainsString('CSV', $this->firstError($wrongExtension, 'file'));
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
    }

    public function test_commit_refuses_missing_or_conflicting_mapping(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->preview($hr, $period, $this->csv('EMP-1001,1405/09/01,08:00,17:00'))
            ->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $missing = $this->actingAs($hr)->post(route('attendance.import.preview.commit', $preview), [
            'mapping' => [
                'employee_no' => 0,
                'work_date' => 1,
                'check_in' => 2,
            ],
        ]);
        $this->assertStringContainsString('انتخاب', $this->firstError($missing, 'mapping.check_out'));

        $conflicting = $this->actingAs($hr)->post(route('attendance.import.preview.commit', $preview), [
            'mapping' => [
                'employee_no' => 0,
                'work_date' => 0,
                'check_in' => 2,
                'check_out' => 3,
            ],
        ]);
        $this->assertStringContainsString('یک ستون', $this->firstError($conflicting, 'mapping.work_date'));

        $outOfRange = $this->actingAs($hr)->post(route('attendance.import.preview.commit', $preview), [
            'mapping' => [
                'employee_no' => 0,
                'work_date' => 1,
                'check_in' => 2,
                'check_out' => 9,
            ],
        ]);
        $this->assertStringContainsString('ستون', $this->firstError($outOfRange, 'mapping.check_out'));

        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
    }

    public function test_partial_import_failure_writes_nothing_and_keeps_the_preview(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->preview($hr, $period, $this->csv(
            "EMP-1001,1405/09/01,08:00,17:00\n".
            "EMP-1001,1405/09/02,08:00,17:00\n".
            "EMP-1001,1405/09/03,08:00,17:00\n".
            "EMP-1001,1405/09/04,08:00,17:00\n".
            'EMP-1001,1405/09/05,08:00,17:00',
        ))->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        // The period closes after previewing; commit must not write anything.
        $period->status = 'closed';
        $period->save();

        $response = $this->actingAs($hr)->post(route('attendance.import.preview.commit', $preview), [
            'mapping' => $preview->mapping_json,
        ]);

        $this->assertStringContainsString('بسته', $this->firstError($response, 'file'));
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertTrue(Storage::disk('local')->exists($preview->stored_path));
    }

    public function test_preview_and_commit_are_tenant_scoped(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $hrA = $this->makeUser($companyA, 'hr');
        $ownerB = $this->makeUser($companyB, 'owner');
        $this->makeEmployee($companyA, ['employee_no' => 'EMP-1001']);
        $periodA = $this->makePeriod($companyA);

        $this->preview($hrA, $periodA, $this->csv('EMP-1001,1405/09/01,08:00,17:00'))
            ->assertSessionHasNoErrors();
        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->actingAs($ownerB)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->post(route('attendance.import.preview.commit', $preview), [
                'mapping' => $preview->mapping_json,
            ])
            ->assertNotFound();

        $foreignPeriod = $this->actingAs($ownerB)->post('/attendance/import/preview', [
            'pay_period_id' => $periodA->id,
            'file' => $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00')),
        ]);
        $this->assertStringContainsString('دوره', $this->firstError($foreignPeriod, 'pay_period_id'));

        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
    }

    public function test_accountant_can_view_preview_but_cannot_upload_or_commit(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($accountant)
            ->post('/attendance/import/preview', [
                'pay_period_id' => $period->id,
                'file' => $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00')),
            ])
            ->assertForbidden();

        $this->preview($hr, $period, $this->csv('EMP-1001,1405/09/01,08:00,17:00'))
            ->assertSessionHasNoErrors();
        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->actingAs($accountant)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertDontSee('تأیید و ثبت کارکرد');

        $this->actingAs($accountant)
            ->post(route('attendance.import.preview.commit', $preview), [
                'mapping' => $preview->mapping_json,
            ])
            ->assertForbidden();

        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
    }

    public function test_expired_preview_is_deleted_and_returns_gone_with_a_message(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->preview($hr, $period, $this->csv('EMP-1001,1405/09/01,08:00,17:00'))
            ->assertSessionHasNoErrors();
        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $storedPath = $preview->stored_path;
        $preview->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertStatus(410)
            ->assertSee('مهلت این پیش‌نمایش به پایان رسیده است');

        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        Storage::disk('local')->assertMissing($storedPath);
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());

        $this->preview($hr, $period, $this->csv('EMP-1001,1405/09/02,08:00,17:00'))
            ->assertSessionHasNoErrors();
        $second = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $secondPath = $second->stored_path;
        $second->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($hr)
            ->post(route('attendance.import.preview.commit', $second), [
                'mapping' => $second->mapping_json,
            ])
            ->assertStatus(410)
            ->assertSee('مهلت این پیش‌نمایش به پایان رسیده است');

        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        Storage::disk('local')->assertMissing($secondPath);
    }

    public function test_duplicate_commit_creates_only_a_single_batch(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->preview($hr, $period, $this->csv('EMP-1001,1405/09/01,08:00,17:00'))
            ->assertSessionHasNoErrors();
        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $payload = ['mapping' => $preview->mapping_json];

        $this->actingAs($hr)
            ->post(route('attendance.import.preview.commit', $preview), $payload)
            ->assertRedirect("/attendance/periods/{$period->id}");

        $this->actingAs($hr)
            ->post(route('attendance.import.preview.commit', $preview), $payload)
            ->assertNotFound();

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_oversized_file_is_rejected_before_parsing_or_storage(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);

        $header = "employee_no,work_date,check_in,check_out\n";
        $contents = $header.str_repeat("EMP-1001,1405/09/01,08:00,17:00\n", 80000);

        $this->assertGreaterThan(2 * 1024 * 1024, strlen($contents));

        $response = $this->preview($hr, $period, $contents, 'big.csv');

        $this->assertStringContainsString('۲ مگابایت', $this->firstError($response, 'file'));
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('import-previews'));
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
    }

    public function test_file_with_more_than_five_thousand_rows_is_rejected_without_storing_a_preview(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);

        $contents = $this->csv(str_repeat("EMP-1001,1405/09/01,08:00,17:00\n", 5001));

        $response = $this->preview($hr, $period, $contents, 'many-rows.csv');

        $this->assertStringContainsString('۵۰۰۰', $this->firstError($response, 'file'));
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('import-previews'));
    }

    public function test_closed_period_cannot_be_previewed(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company, status: 'closed');

        $response = $this->preview($hr, $period, $this->csv('EMP-1001,1405/09/01,08:00,17:00'));

        $this->assertStringContainsString('بسته', $this->firstError($response, 'file'));
        $this->assertSame(0, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('import-previews'));
    }

    public function test_preview_upload_form_lists_only_own_open_periods(): void
    {
        $company = $this->makeCompany();
        $otherCompany = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);
        $closed = $this->makePeriod($company, month: 8, status: 'closed');
        $foreign = $this->makePeriod($otherCompany, month: 7);

        $this->actingAs($hr)
            ->get(route('attendance.import.create'))
            ->assertOk()
            ->assertSee('پیش‌نمایش ورود کارکرد')
            ->assertSee($period->label())
            ->assertDontSee($closed->label())
            ->assertDontSee($foreign->label());
    }

    public function test_preview_warns_when_the_same_file_hash_was_already_imported_by_the_company(): void
    {
        $company = $this->makeCompany();
        $otherCompany = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);
        $otherPeriod = $this->makePeriod($otherCompany);
        $contents = $this->csv('EMP-1001,1405/09/01,08:00,17:00');
        $fileHash = hash('sha256', $contents);

        // An identical file in another tenant must not trigger this company's warning.
        $otherBatch = AttendanceImportBatch::withoutGlobalScopes()->create([
            'company_id' => $otherCompany->id,
            'pay_period_id' => $otherPeriod->id,
            'original_name' => 'other-tenant.csv',
            'file_hash' => $fileHash,
            'total_rows' => 1,
        ]);
        $otherBatch->forceFill([
            'original_file_hash' => $fileHash,
            'active_dedupe_key' => $fileHash,
        ])->save();

        $this->preview($hr, $period, $contents)->assertSessionHasNoErrors();
        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertDontSee('data-preview-warning="duplicate-file"', false)
            ->assertDontSee('این فایل عیناً قبلاً');

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());

        $ownBatch = AttendanceImportBatch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'imported_by' => $hr->id,
            'original_name' => 'attendance.csv',
            'file_hash' => $fileHash,
            'total_rows' => 1,
            'accepted_rows' => 1,
        ]);
        $ownBatch->forceFill([
            'original_file_hash' => $fileHash,
            'active_dedupe_key' => $fileHash,
        ])->save();

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertSee('data-preview-warning="duplicate-file"', false)
            ->assertSee('این فایل عیناً قبلاً در دورهٔ '.$period->label().' وارد شده است.');

        $this->assertSame(2, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
    }

    public function test_preview_warns_about_existing_accepted_punches_before_commit(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);
        $workDate = Jalali::parseDate('1405/09/01')?->toDateString();
        $this->assertNotNull($workDate);
        $punchAt = CarbonImmutable::createFromFormat(
            'Y-m-d H:i',
            $workDate.' 08:00',
            $company->timezone ?? config('app.timezone'),
        )->utc();

        $batch = AttendanceImportBatch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'original_name' => 'earlier.csv',
            'file_hash' => hash('sha256', 'earlier-file'),
            'total_rows' => 1,
            'accepted_rows' => 1,
        ]);
        $batch->forceFill([
            'original_file_hash' => hash('sha256', 'earlier-file'),
            'active_dedupe_key' => hash('sha256', 'earlier-file'),
        ])->save();

        $punch = AttendancePunch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'attendance_import_batch_id' => $batch->id,
            'employee_id' => $employee->id,
            'employee_no_raw' => 'EMP-1001',
            'work_date' => $workDate,
            'punch_at' => $punchAt,
            'direction' => 'in',
            'source_hash' => hash('sha256', 'prior-source-hash'),
            'status' => 'accepted',
            'row_number' => 2,
        ]);
        $punch->forceFill([
            'active_source_key' => hash('sha256', 'prior-source-hash'),
            'active_punch_key' => hash('sha256', $employee->id.'|'.$punchAt->utc()->format('Y-m-d H:i:s').'|in'),
        ])->save();

        $this->preview($hr, $period, $this->csv(
            "EMP-1001,1405/09/02,08:00,17:00\n".
            'EMP-1001,1405/09/01,08:00,17:00',
        ))->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $this->assertSame([], $preview->row_errors_json);
        $this->assertSame(0, $preview->error_count);

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertSee('ترددهای تکراری با ثبت‌های قبلی')
            ->assertSee('data-duplicate-row="3"', false)
            ->assertSee('این تردد قبلاً برای این کارمند در همین تاریخ و ساعت ثبت شده است.');

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendancePunch::withoutGlobalScopes()->count());
    }

    public function test_preview_lists_unmatched_employees_from_all_rows_without_saving_anything(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $rows = [];
        for ($day = 1; $day <= 30; $day++) {
            $rows[] = sprintf('EMP-1001,1405/09/%02d,08:00,17:00', $day);
        }
        for ($day = 1; $day <= 22; $day++) {
            $rows[] = sprintf('EMP-1001,1405/09/%02d,08:30,17:30', $day);
        }
        $rows[] = 'EMP-9999,1405/09/03,09:00,16:00';

        $this->preview($hr, $period, $this->csv(implode("\n", $rows)))
            ->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();
        $this->assertSame(53, $preview->total_rows);
        $this->assertSame(0, $preview->error_count);
        $this->assertCount(50, $preview->sample_rows_json);
        $this->assertStringNotContainsString(
            'EMP-9999',
            json_encode($preview->sample_rows_json, JSON_UNESCAPED_UNICODE) ?: '',
        );

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertSee('کارمندهای شناسایی‌نشده')
            ->assertSee('data-preview-check="unmatched-employees"', false)
            ->assertSee('data-unmatched-employee="EMP-9999"', false);

        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_preview_neutralizes_formula_and_csv_injection_payloads(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $contents = $this->csv(
            "=1+1,+SUM(A1),-1+1,@SUM(A1)\n".
            "  =2+2,1405/09/02,08:00,17:00\n".
            '<script>alert(1)</script>,1405/09/03,08:00,17:00',
            '=employee_no,work_date,check_in,check_out',
        );

        $this->preview($hr, $period, $contents, '=evil.csv')->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()->sole();

        $this->assertSame("'=employee_no", $preview->headers_json[0]);
        $this->assertSame(
            ["'=1+1", "'+SUM(A1)", "'-1+1", "'@SUM(A1)"],
            $preview->sample_rows_json[0]['cells'],
        );
        $this->assertSame("'=2+2", $preview->sample_rows_json[1]['cells'][0]);
        $this->assertSame('1405/09/02', $preview->sample_rows_json[1]['cells'][1]);
        $this->assertSame('<script>alert(1)</script>', $preview->sample_rows_json[2]['cells'][0]);

        $this->actingAs($hr)
            ->get(route('attendance.import.preview.show', $preview))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&#039;=employee_no', false)
            ->assertSee('&#039;=1+1', false);
    }
}
