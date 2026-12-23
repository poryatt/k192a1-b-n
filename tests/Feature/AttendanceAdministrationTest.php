<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AttendanceDayCorrection;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\WorkweekDay;
use App\Services\Time\AttendancePreflight;
use App\Support\Jalali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AttendanceAdministrationTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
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

    private function csv(string $rows): string
    {
        return "employee_no,work_date,check_in,check_out\n".$rows;
    }

    private function upload(string $contents, string $name = 'attendance.csv'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $contents);
    }

    private function import(PayPeriod $period, string $rows, string $name = 'attendance.csv'): void
    {
        $this->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv($rows), $name),
        ]);
    }

    public function test_close_blocks_while_pending_punches_exist_and_succeeds_after_exclusion(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, "EMP-1001,1405/09/01,08:00,17:00\nEMP-9999,1405/09/02,08:00,17:00");

        $this->post("/attendance/periods/{$period->id}/close")
            ->assertSessionHasErrors('period');

        $this->assertSame('open', $period->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'attendance.period_closed']);

        $pendingPunches = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->get();

        $this->assertCount(2, $pendingPunches);

        foreach ($pendingPunches as $pending) {
            $this->post("/attendance/punches/{$pending->id}/resolve", [
                'action' => 'exclude',
                'reason' => 'ردیف آزمایشی دستگاه در کارکرد این دوره نیست.',
            ])->assertSessionHasNoErrors();
        }

        $this->post("/attendance/periods/{$period->id}/close")
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame('closed', $period->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.period_closed',
            'entity_id' => $period->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_closed_period_blocks_import_and_correction_and_reopen_requires_a_reason(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');
        $this->post("/attendance/periods/{$period->id}/close")->assertSessionHasNoErrors();

        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv('EMP-1001,1405/09/02,08:00,17:00'), 'later.csv'),
        ])->assertSessionHasErrors('file');

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'اصلاح ساعت ورود و خروج پس از بررسی برگهٔ حضور.',
        ])->assertSessionHasErrors();

        $this->post("/attendance/periods/{$period->id}/reopen", [])
            ->assertSessionHasErrors('reason');

        $this->assertSame('closed', $period->fresh()->status);
        $this->assertSame(0, AttendanceDayCorrection::withoutGlobalScopes()->count());

        $this->post("/attendance/periods/{$period->id}/reopen", [
            'reason' => 'نیاز به اصلاح کارکرد اسفند پس از بستن دوره.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('open', $period->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.period_reopened',
            'entity_id' => $period->id,
            'reason' => 'نیاز به اصلاح کارکرد اسفند پس از بستن دوره.',
        ]);
    }

    public function test_accountant_cannot_close_reopen_void_or_correct_attendance(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->actingAs($accountant);

        $this->post("/attendance/periods/{$period->id}/close")->assertForbidden();
        $this->post("/attendance/periods/{$period->id}/reopen", ['reason' => 'تلاش حسابدار برای بازگشایی دوره.'])->assertForbidden();
        $this->post("/attendance/batches/{$batch->id}/void", ['reason' => 'تلاش حسابدار برای ابطال فایل.'])->assertForbidden();
        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'تلاش حسابدار برای اصلاح روز کارکرد.',
        ])->assertForbidden();

        $this->assertSame('open', $period->fresh()->status);
        $this->assertNull($batch->fresh()->voided_at);
        $this->assertSame(0, AttendanceDayCorrection::withoutGlobalScopes()->count());
    }

    public function test_voiding_a_batch_requires_a_reason_and_hides_its_punches_and_days(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, "EMP-1001,1405/09/01,08:00,17:00\nEMP-9999,1405/09/02,08:00,17:00");

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $pending = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->firstOrFail();

        $this->post("/attendance/batches/{$batch->id}/void", [])
            ->assertSessionHasErrors('reason');

        $this->assertNull($batch->fresh()->voided_at);

        $this->post("/attendance/batches/{$batch->id}/void", [
            'reason' => 'فایل اشتباه دستگاه برای این دوره بارگذاری شده بود.',
        ])->assertSessionHasNoErrors();

        $batch->refresh();

        $this->assertNotNull($batch->voided_at);
        $this->assertSame($hr->id, $batch->voided_by);
        $this->assertSame('فایل اشتباه دستگاه برای این دوره بارگذاری شده بود.', $batch->void_reason);
        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.batch_voided',
            'entity_id' => $batch->id,
            'reason' => 'فایل اشتباه دستگاه برای این دوره بارگذاری شده بود.',
        ]);

        $this->post("/attendance/batches/{$batch->id}/void", [
            'reason' => 'تلاش دوباره برای ابطال همان فایل.',
        ])->assertSessionHasErrors();

        $this->post("/attendance/punches/{$pending->id}/resolve", [
            'action' => 'exclude',
            'reason' => 'تلاش برای اصلاح تردد داخل فایل باطل‌شده.',
        ])->assertSessionHasErrors('reason');

        $this->assertSame('pending', $pending->fresh()->status);

        $preflight = app(AttendancePreflight::class)->evaluate($period->fresh());
        $this->assertSame(0, $preflight['counts']['pending_punches']);
        $this->assertContains('no_attendance', array_column($preflight['issues'], 'code'));

        $this->get("/attendance/periods/{$period->id}")
            ->assertOk()
            ->assertSee('باطل‌شده')
            ->assertSee('فایل اشتباه دستگاه برای این دوره بارگذاری شده بود.');
    }

    public function test_voiding_the_latest_batch_clears_its_rejected_row_blocker(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,25:00,17:00', 'bad.csv');

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $this->assertSame(1, $batch->rejected_rows);

        $this->post("/attendance/periods/{$period->id}/close")
            ->assertSessionHasErrors('period');

        $this->post("/attendance/batches/{$batch->id}/void", [
            'reason' => 'فایل دارای ساعت نامعتبر بود و باید کنار گذاشته شود.',
        ])->assertSessionHasNoErrors();

        $preflight = app(AttendancePreflight::class)->evaluate($period->fresh());
        $this->assertSame(0, $preflight['counts']['latest_rejected_rows']);
        $this->assertContains('no_attendance', array_column($preflight['issues'], 'code'));

        $this->import($period, 'EMP-1001,1405/09/02,08:00,17:00', 'clean.csv');

        $this->post("/attendance/periods/{$period->id}/close")
            ->assertSessionHasNoErrors();

        $this->assertSame('closed', $period->fresh()->status);
    }

    public function test_void_is_refused_after_the_period_is_closed(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');
        $this->post("/attendance/periods/{$period->id}/close")->assertSessionHasNoErrors();

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();

        $this->post("/attendance/batches/{$batch->id}/void", [
            'reason' => 'تلاش برای ابطال فایل پس از بستن دوره.',
        ])->assertSessionHasErrors();

        $this->assertNull($batch->fresh()->voided_at);
    }

    public function test_day_correction_is_append_only_and_audited(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');
        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:30',
            'reason' => 'ساعت ورود و خروج برگهٔ حضور با دستگاه متفاوت بود.',
        ])->assertSessionHasNoErrors();

        $correction = AttendanceDayCorrection::withoutGlobalScopes()->sole();

        $this->assertSame('09:00', $correction->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('18:30', $correction->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));

        $day->refresh();
        $this->assertSame($correction->id, $day->attendance_day_correction_id);
        $this->assertSame('09:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('18:30', $day->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('complete', $day->status);

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.day_corrected')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('ساعت ورود و خروج برگهٔ حضور با دستگاه متفاوت بود.', $audit->reason);
        $this->assertSame($correction->id, $audit->after_json['correction_id']);

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:15',
            'last_out' => '19:00',
            'reason' => 'اصلاح دوباره پس از بررسی تکمیلی برگهٔ حضور.',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, AttendanceDayCorrection::withoutGlobalScopes()->count());

        $day->refresh();
        $this->assertSame('09:15', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('19:00', $day->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));

        $this->get("/attendance/periods/{$period->id}")
            ->assertOk()
            ->assertSee('اصلاح‌شده')
            ->assertSee('اصلاح دوباره پس از بررسی تکمیلی برگهٔ حضور.');
    }

    public function test_day_correction_survives_a_later_import(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');
        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'اصلاح دستی ساعت کارکرد بر اساس برگهٔ حضور.',
        ])->assertSessionHasNoErrors();

        $this->import($period, 'EMP-1001,1405/09/01,07:30,19:30', 'extra.csv');

        $day->refresh();
        $this->assertSame('09:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('18:00', $day->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame(4, $day->punch_count);
    }

    public function test_day_correction_validates_times_and_the_open_period(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');
        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '09:00',
            'reason' => 'ساعت‌ها برابر وارد شده‌اند.',
        ])->assertSessionHasErrors('last_out');

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'کوتا',
        ])->assertSessionHasErrors('reason');

        $this->post("/attendance/periods/{$period->id}/close")->assertSessionHasNoErrors();

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'تلاش برای اصلاح روز در دورهٔ بسته.',
        ])->assertSessionHasErrors();

        $this->assertSame(0, AttendanceDayCorrection::withoutGlobalScopes()->count());
    }

    public function test_overnight_import_places_the_out_punch_on_the_next_local_day(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,18:00,02:00');

        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->assertSame('complete', $day->status);
        $this->assertSame('18:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('2026-11-23 02:00', $day->last_out_at->setTimezone('Asia/Tehran')->format('Y-m-d H:i'));

        $out = AttendancePunch::withoutGlobalScopes()
            ->where('direction', 'out')
            ->sole();

        $this->assertSame('2026-11-23 02:00', $out->punch_at->setTimezone('Asia/Tehran')->format('Y-m-d H:i'));
        $this->assertSame('2026-11-22', $out->work_date->toDateString());
    }

    public function test_attendance_days_are_paginated_with_a_stable_total(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $first = $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $second = $this->makeEmployee($company, ['employee_no' => 'EMP-1002']);
        $period = $this->makePeriod($company);

        foreach ([$first, $second] as $employee) {
            for ($i = 0; $i < 30; $i++) {
                AttendanceDay::factory()->create([
                    'company_id' => $company->id,
                    'employee_id' => $employee->id,
                    'work_date' => $period->start_date->copy()->addDays($i)->toDateString(),
                ]);
            }
        }

        $this->actingAs($hr);

        $this->get("/attendance/periods/{$period->id}")
            ->assertOk()
            ->assertViewHas('dayTotal', 60)
            ->assertViewHas('attendanceDays', function ($paginator): bool {
                return $paginator->total() === 60
                    && $paginator->perPage() === 50
                    && $paginator->currentPage() === 1;
            });

        $this->get("/attendance/periods/{$period->id}?page=2")
            ->assertOk()
            ->assertViewHas('attendanceDays', function ($paginator): bool {
                return $paginator->total() === 60
                    && $paginator->currentPage() === 2
                    && $paginator->count() === 10;
            });
    }

    public function test_attendance_write_routes_are_throttled(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);

        for ($day = 1; $day <= 10; $day++) {
            $this->post("/attendance/periods/{$period->id}/import", [
                'file' => $this->upload($this->csv(sprintf('EMP-1001,1405/09/%02d,08:00,17:00', $day))),
            ])->assertSessionHasNoErrors();
        }

        $this->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv('EMP-1001,1405/09/11,08:00,17:00')),
        ])->assertStatus(429);
    }

    public function test_resolve_route_is_throttled(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);

        $this->actingAs($hr);
        $this->import($period, 'EMP-9999,1405/09/01,08:00,17:00');

        $pending = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->firstOrFail();

        for ($attempt = 1; $attempt <= 30; $attempt++) {
            $this->post("/attendance/punches/{$pending->id}/resolve", [
                'action' => 'exclude',
                'reason' => 'ردیف آزمایشی دستگاه در کارکرد این دوره نیست.',
            ])->assertRedirect();
        }

        $this->post("/attendance/punches/{$pending->id}/resolve", [
            'action' => 'exclude',
            'reason' => 'ردیف آزمایشی دستگاه در کارکرد این دوره نیست.',
        ])->assertStatus(429);
    }

    public function test_admin_write_routes_are_throttled(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);

        $this->actingAs($hr);

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->post("/attendance/periods/{$period->id}/reopen", [
                'reason' => 'بررسی محدودیت نرخ درخواست‌های مدیریتی دوره.',
            ])->assertRedirect();
        }

        $this->post("/attendance/periods/{$period->id}/reopen", [
            'reason' => 'بررسی محدودیت نرخ درخواست‌های مدیریتی دوره.',
        ])->assertStatus(429);
    }

    public function test_voiding_one_batch_rebuilds_the_day_from_remaining_batches(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,12:00', 'morning.csv');
        $this->import($period, 'EMP-1001,1405/09/01,13:00,17:00', 'afternoon.csv');

        $day = AttendanceDay::withoutGlobalScopes()->sole();
        $this->assertSame(4, $day->punch_count);
        $this->assertSame('08:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));

        $morningBatch = AttendanceImportBatch::withoutGlobalScopes()
            ->where('original_name', 'morning.csv')
            ->sole();

        $this->post("/attendance/batches/{$morningBatch->id}/void", [
            'reason' => 'فایل صبح اشتباه بود و فقط فایل بعدازظهر معتبر است.',
        ])->assertSessionHasNoErrors();

        $day->refresh();

        $this->assertSame(2, $day->punch_count);
        $this->assertSame('13:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('17:00', $day->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('complete', $day->status);
    }

    public function test_a_corrected_day_remains_after_its_source_batch_is_voided(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr);
        $this->import($period, 'EMP-1001,1405/09/01,08:00,17:00');
        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $this->post("/attendance/periods/{$period->id}/days/{$day->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'ساعت کارکرد از برگهٔ حضور اصلاح شد.',
        ])->assertSessionHasNoErrors();

        $correctionId = $day->fresh()->attendance_day_correction_id;
        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();

        $this->post("/attendance/batches/{$batch->id}/void", [
            'reason' => 'فایل دستگاه برای این روز قابل اتکا نبود.',
        ])->assertSessionHasNoErrors();

        $day->refresh();

        $this->assertSame($correctionId, $day->attendance_day_correction_id);
        $this->assertSame(0, $day->punch_count);
        $this->assertSame('09:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('18:00', $day->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('complete', $day->status);
    }

    public function test_attendance_administration_routes_are_tenant_scoped(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');
        $this->makeEmployee($companyB, ['employee_no' => 'EMP-2001']);
        $periodB = $this->makePeriod($companyB);

        $this->actingAs($ownerB);
        $this->import($periodB, 'EMP-2001,1405/09/01,08:00,17:00');
        $batchB = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $dayB = AttendanceDay::withoutGlobalScopes()->sole();

        $this->actingAs($ownerA);

        $this->post("/attendance/periods/{$periodB->id}/close")->assertNotFound();
        $this->post("/attendance/periods/{$periodB->id}/reopen", ['reason' => 'تلاش برای بازگشایی دورهٔ شرکت دیگر.'])->assertNotFound();
        $this->post("/attendance/batches/{$batchB->id}/void", ['reason' => 'تلاش برای ابطال فایل شرکت دیگر.'])->assertNotFound();
        $this->post("/attendance/periods/{$periodB->id}/days/{$dayB->id}/correct", [
            'first_in' => '09:00',
            'last_out' => '18:00',
            'reason' => 'تلاش برای اصلاح روز شرکت دیگر.',
        ])->assertNotFound();
    }
}
