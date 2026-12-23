<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\WorkweekDay;
use App\Services\Time\AttendancePreflight;
use App\Support\Jalali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AttendanceTest extends TestCase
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

    public function test_owner_can_create_a_jalali_period_and_duplicate_periods_are_blocked(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/attendance/periods', [
                'year_jalali' => 1405,
                'month_jalali' => 9,
            ])
            ->assertSessionHasNoErrors();

        $period = PayPeriod::withoutGlobalScopes()->sole();

        $this->assertSame('2026-11-22', $period->start_date->toDateString());
        $this->assertSame('2026-12-21', $period->end_date->toDateString());
        $this->assertSame('open', $period->status);
        $this->assertSame('آذر ۱۴۰۵', $period->label());

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.period_created',
            'entity_id' => $period->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($owner)
            ->post('/attendance/periods', [
                'year_jalali' => 1405,
                'month_jalali' => 9,
            ])
            ->assertSessionHasErrors('month_jalali');

        $this->assertSame(1, PayPeriod::withoutGlobalScopes()->count());
    }

    public function test_month_length_is_derived_from_the_jalali_calendar_including_esfand(): void
    {
        [$start, $end, $days] = Jalali::monthBounds(1405, 12);
        $this->assertSame('2027-02-20', $start);
        $this->assertSame('2027-03-20', $end);
        $this->assertSame(29, $days);

        [$leapStart, $leapEnd, $leapDays] = Jalali::monthBounds(1403, 12);
        $this->assertSame('2025-02-19', $leapStart);
        $this->assertSame('2025-03-20', $leapEnd);
        $this->assertSame(30, $leapDays);
    }

    public function test_hr_can_import_a_clean_csv_and_daily_attendance_is_aggregated(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $response = $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv(
                "EMP-1001,1405/09/01,08:00,17:00\n".
                'EMP-1001,۱۴۰۵/۰۹/۰۲,۰۸:۳۰,۱۷:۱۵'
            )),
        ]);

        $response->assertRedirect("/attendance/periods/{$period->id}");
        $response->assertSessionHas('status');

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();
        $this->assertSame(2, $batch->total_rows);
        $this->assertSame(2, $batch->accepted_rows);
        $this->assertSame(0, $batch->rejected_rows);
        $this->assertSame(0, $batch->pending_rows);
        $this->assertSame(4, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendanceDay::withoutGlobalScopes()->count());

        $day = AttendanceDay::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', '2026-11-22')
            ->sole();

        $this->assertSame('complete', $day->status);
        $this->assertSame(2, $day->punch_count);
        $this->assertSame('04:30', $day->first_in_at->utc()->format('H:i'));
        $this->assertSame('08:00', $day->first_in_at->setTimezone('Asia/Tehran')->format('H:i'));
        $this->assertSame('17:00', $day->last_out_at->setTimezone('Asia/Tehran')->format('H:i'));

        $storedPunch = AttendancePunch::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->where('direction', 'in')
            ->whereDate('work_date', '2026-11-22')
            ->sole();

        $this->assertSame('2026-11-22 04:30:00', $storedPunch->punch_at->format('Y-m-d H:i:s'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.imported',
            'entity_id' => $batch->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($hr)
            ->get("/attendance/periods/{$period->id}")
            ->assertOk()
            ->assertSee('آذر ۱۴۰۵')
            ->assertSee('EMP-1001')
            ->assertSee('وضعیت پیش‌بررسی');
    }

    public function test_import_rejects_bad_rows_and_keeps_unmatched_rows_in_the_correction_queue(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001', 'status' => 'active']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv(
                "EMP-1001,1405/09/01,08:00,17:00\n".
                "EMP-1001,1405/09/02,25:00,17:00\n".
                "EMP-1001,1405/10/01,08:00,17:00\n".
                "EMP-9999,1405/09/03,08:00,17:00\n".
                'EMP-1001,1405/09/01,08:00,17:00'
            )),
        ])->assertRedirect("/attendance/periods/{$period->id}");

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();

        $this->assertSame(5, $batch->total_rows);
        $this->assertSame(1, $batch->accepted_rows);
        $this->assertSame(3, $batch->rejected_rows);
        $this->assertSame(1, $batch->pending_rows);
        $this->assertCount(3, $batch->errors_json);
        $this->assertSame([3, 4, 6], array_column($batch->errors_json, 'row'));
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->where('employee_id', null)->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()
            ->whereDate('work_date', '2026-12-22')
            ->count());

        $pending = AttendancePunch::withoutGlobalScopes()
            ->where('status', 'pending')
            ->where('employee_no_raw', 'EMP-9999')
            ->firstOrFail();

        $this->assertNull($pending->employee_id);

        $preflight = app(AttendancePreflight::class)->evaluate($period);

        $this->assertSame('blocked', $preflight['status']);
        $this->assertContains('import_rows_rejected', array_column($preflight['issues'], 'code'));
        $this->assertContains('pending_punches', array_column($preflight['issues'], 'code'));

        $this->actingAs($hr)
            ->get("/attendance/periods/{$period->id}")
            ->assertOk()
            ->assertSee('رد شده')
            ->assertSee('صف اصلاح')
            ->assertSee('مسدود');
    }

    public function test_reuploading_an_identical_file_is_rejected_without_a_second_batch(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);
        $contents = $this->csv('EMP-1001,1405/09/01,08:00,17:00');

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($contents),
        ])->assertSessionHasNoErrors();

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($contents),
        ])->assertSessionHasErrors('file');

        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_pending_punch_can_be_assigned_with_a_reason_and_the_change_is_audited(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv('EMP-9999,1405/09/01,08:00,17:00')),
        ]);

        $pending = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->firstOrFail();

        $this->actingAs($hr)
            ->post("/attendance/punches/{$pending->id}/resolve", [
                'action' => 'assign',
                'employee_id' => $employee->id,
                'reason' => 'شمارهٔ کارمندی در فایل دستگاه اشتباه ثبت شده بود.',
            ])
            ->assertRedirect("/attendance/periods/{$period->id}");

        $pending->refresh();

        $this->assertSame('accepted', $pending->status);
        $this->assertSame($employee->id, $pending->employee_id);
        $this->assertNotNull($pending->resolved_at);
        $this->assertSame($hr->id, $pending->resolved_by);
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.punch_resolved',
            'entity_id' => $pending->id,
            'reason' => 'شمارهٔ کارمندی در فایل دستگاه اشتباه ثبت شده بود.',
        ]);
    }

    public function test_pending_punch_can_be_excluded_with_a_reason(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $period = $this->makePeriod($company);

        $this->actingAs($owner)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv('EMP-9999,1405/09/01,08:00,17:00')),
        ]);

        $pending = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->firstOrFail();

        $this->actingAs($owner)
            ->post("/attendance/punches/{$pending->id}/resolve", [
                'action' => 'exclude',
                'reason' => 'ردیف آزمایشی دستگاه؛ در کارکرد واقعی نیست.',
            ])
            ->assertSessionHasNoErrors();

        $pending->refresh();

        $this->assertSame('excluded', $pending->status);
        $this->assertNull($pending->employee_id);
        $this->assertSame(0, AttendanceDay::withoutGlobalScopes()->count());
    }

    public function test_a_corrected_row_does_not_duplicate_a_punch_already_assigned_from_the_queue(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv('EMP-9999,1405/09/01,08:00,17:00')),
        ]);

        $pendingIn = AttendancePunch::withoutGlobalScopes()
            ->where('status', 'pending')
            ->where('direction', 'in')
            ->sole();

        $this->actingAs($hr)
            ->post("/attendance/punches/{$pendingIn->id}/resolve", [
                'action' => 'assign',
                'employee_id' => $employee->id,
                'reason' => 'شمارهٔ کارمندی در فایل دستگاه اصلاح شد.',
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00')),
        ])->assertSessionHas('warning');

        $latest = AttendanceImportBatch::withoutGlobalScopes()->orderByDesc('id')->firstOrFail();

        $this->assertSame(1, $latest->total_rows);
        $this->assertSame(0, $latest->accepted_rows);
        $this->assertSame(1, $latest->rejected_rows);
        $this->assertStringContainsString('قبلاً', $latest->errors_json[0]['message']);
        $this->assertSame(1, AttendancePunch::withoutGlobalScopes()->where('status', 'accepted')->count());
        $this->assertSame(1, AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->count());
    }

    public function test_accountant_can_read_attendance_but_cannot_write(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');
        $period = $this->makePeriod($company);

        $this->actingAs($accountant)->get('/attendance')->assertOk();
        $this->actingAs($accountant)->get("/attendance/periods/{$period->id}")->assertOk();

        $this->actingAs($accountant)
            ->post('/attendance/periods', ['year_jalali' => 1405, 'month_jalali' => 10])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post("/attendance/periods/{$period->id}/import", [
                'file' => $this->upload($this->csv('EMP-1001,1405/09/01,08:00,17:00')),
            ])
            ->assertForbidden();

        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
    }

    public function test_attendance_periods_and_punches_are_tenant_scoped(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');
        $periodB = $this->makePeriod($companyB);
        $employeeB = $this->makeEmployee($companyB);

        $this->actingAs($ownerA)->get("/attendance/periods/{$periodB->id}")->assertNotFound();

        $this->actingAs($ownerB)->post("/attendance/periods/{$periodB->id}/import", [
            'file' => $this->upload($this->csv('EMP-9999,1405/09/01,08:00,17:00')),
        ]);

        $pending = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->firstOrFail();

        $this->actingAs($ownerA)
            ->post("/attendance/punches/{$pending->id}/resolve", [
                'action' => 'assign',
                'employee_id' => $employeeB->id,
                'reason' => 'تلاش برای تغییر دادهٔ شرکت دیگر',
            ])
            ->assertNotFound();

        $this->actingAs($ownerA)
            ->post('/attendance/periods', ['year_jalali' => 1405, 'month_jalali' => 9])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, PayPeriod::withoutGlobalScopes()->where('company_id', $companyA->id)->count());
    }

    public function test_preflight_is_ready_for_complete_attendance_and_warns_for_incomplete_days(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $this->makeEmployee($company, ['employee_no' => 'EMP-1001']);
        $period = $this->makePeriod($company);

        $blocked = app(AttendancePreflight::class)->evaluate($period);
        $this->assertSame('blocked', $blocked['status']);
        $this->assertContains('no_attendance', array_column($blocked['issues'], 'code'));

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv(
                "EMP-1001,1405/09/01,08:00,17:00\n".
                'EMP-1001,1405/09/02,08:00,'
            )),
        ]);

        $preflight = app(AttendancePreflight::class)->evaluate($period->fresh());

        $this->assertSame('warning', $preflight['status']);
        $this->assertContains('incomplete_days', array_column($preflight['issues'], 'code'));
        $this->assertNotContains('pending_punches', array_column($preflight['issues'], 'code'));
        $this->assertTrue($preflight['can_proceed']);
    }

    public function test_a_250_row_file_imports_with_row_level_accounting(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);

        $employees = [];
        for ($i = 1; $i <= 10; $i++) {
            $employees[] = $this->makeEmployee($company, ['employee_no' => sprintf('EMP-%04d', $i)]);
        }

        $rows = [];
        foreach ($employees as $employee) {
            for ($day = 1; $day <= 25; $day++) {
                $rows[] = sprintf('%s,1405/09/%02d,08:00,17:00', $employee->employee_no, $day);
            }
        }

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload($this->csv(implode("\n", $rows))),
        ])->assertSessionHasNoErrors();

        $batch = AttendanceImportBatch::withoutGlobalScopes()->sole();

        $this->assertSame(250, $batch->total_rows);
        $this->assertSame(250, $batch->accepted_rows);
        $this->assertSame(0, $batch->rejected_rows);
        $this->assertSame(0, $batch->pending_rows);
        $this->assertCount(0, $batch->errors_json);
        $this->assertSame(250, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(500, AttendancePunch::withoutGlobalScopes()->count());
    }

    public function test_template_and_invalid_header_are_handled(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $period = $this->makePeriod($company);

        $this->actingAs($hr)
            ->get('/attendance/template')
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertSee('employee_no,work_date,check_in,check_out', false);

        $this->actingAs($hr)->post("/attendance/periods/{$period->id}/import", [
            'file' => $this->upload("employee_no,date,in,out\nEMP-1001,1405/09/01,08:00,17:00"),
        ])->assertSessionHasErrors('file');

        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->count());
    }
}
