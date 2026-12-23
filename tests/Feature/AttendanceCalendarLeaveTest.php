<?php

namespace Tests\Feature;

use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AttendanceDay;
use App\Models\AttendanceDayCorrection;
use App\Models\AttendanceImportBatch;
use App\Models\AttendanceImportPreview;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\PayPeriod;
use App\Models\PayrollRun;
use App\Models\WorkweekDay;
use App\Services\Time\AttendanceImportService;
use App\Services\Time\AttendancePreflight;
use App\Services\Time\AttendancePreviewService;
use App\Services\Time\AttendanceSummaryService;
use App\Services\Time\CalendarSnapshotService;
use App\Services\Time\LeaveService;
use App\Services\Time\PayPeriodService;
use App\Services\Time\WorkingDayCalculator;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AttendanceCalendarLeaveTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @param  list<int>  $workingWeekdays
     */
    private function setWorkweek(Company $company, array $workingWeekdays): void
    {
        foreach (range(0, 6) as $weekday) {
            WorkweekDay::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'weekday' => $weekday,
                'is_working' => in_array($weekday, $workingWeekdays, true),
            ]);
        }
    }

    /**
     * @param  list<int>  $workingWeekdays
     * @param  array<string, mixed>  $attributes
     */
    private function makeConfiguredCompany(
        array $workingWeekdays = [0, 1, 2, 3, 4, 5, 6],
        array $attributes = [],
    ): Company {
        $company = Company::factory()->create($attributes);
        $this->setWorkweek($company, $workingWeekdays);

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

    private function makeLeaveType(Company $company): LeaveType
    {
        return LeaveType::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name_fa' => 'مرخصی آزمایشی',
            'code' => 'leave-'.Str::lower(Str::random(8)),
            'paid_status' => LeaveType::UNSPECIFIED,
            'requires_approval' => true,
            'is_active' => true,
        ]);
    }

    private function seedLeave(
        Company $company,
        Employee $employee,
        LeaveType $type,
        string $startsOn,
        string $endsOn,
        string $status = LeaveEntry::APPROVED,
    ): LeaveEntry {
        return LeaveEntry::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'starts_on' => $startsOn,
            'ends_on' => $endsOn,
            'working_days' => 1,
            'status' => $status,
        ]);
    }

    private function seedPendingPunch(
        Company $company,
        PayPeriod $period,
        string $workDate,
        string $utcPunchAt,
        string $direction = 'in',
    ): AttendancePunch {
        $seed = hash('sha256', (string) Str::uuid());

        $batch = AttendanceImportBatch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'original_name' => 'seed.csv',
            'file_hash' => $seed,
            'total_rows' => 1,
        ]);
        $batch->forceFill([
            'original_file_hash' => $seed,
            'active_dedupe_key' => $seed,
        ])->save();

        $punch = AttendancePunch::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'attendance_import_batch_id' => $batch->id,
            'employee_id' => null,
            'employee_no_raw' => 'EMP-9999',
            'work_date' => $workDate,
            'punch_at' => $utcPunchAt,
            'direction' => $direction,
            'source_hash' => hash('sha256', 'source-'.$seed),
            'status' => 'pending',
            'row_number' => 2,
        ]);
        $punch->forceFill([
            'active_source_key' => hash('sha256', 'active-'.$seed),
        ])->save();

        return $punch->fresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertValidationError(callable $callback, string $key, string $message): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertSame([$message], $exception->errors()[$key] ?? null);

            return;
        }

        $this->fail('Expected ValidationException was not thrown.');
    }

    private function assertLogicExceptionMessage(callable $callback, string $message): void
    {
        try {
            $callback();
        } catch (LogicException $exception) {
            $this->assertSame($message, $exception->getMessage());

            return;
        }

        $this->fail('Expected LogicException was not thrown.');
    }

    public function test_calculator_requires_all_seven_weekdays_and_one_working_day(): void
    {
        $calculator = app(WorkingDayCalculator::class);

        $emptyCompany = Company::factory()->create();

        try {
            $calculator->calendar($emptyCompany);
            $this->fail('Expected WorkweekNotConfigured for missing rows.');
        } catch (WorkweekNotConfigured $exception) {
            $this->assertSame(
                WorkweekNotConfigured::forCompany($emptyCompany->id)->getMessage(),
                $exception->getMessage(),
            );
        }

        $partialCompany = Company::factory()->create();
        foreach (range(0, 5) as $weekday) {
            WorkweekDay::withoutGlobalScopes()->create([
                'company_id' => $partialCompany->id,
                'weekday' => $weekday,
                'is_working' => true,
            ]);
        }

        try {
            $calculator->calendar($partialCompany);
            $this->fail('Expected WorkweekNotConfigured for six weekdays.');
        } catch (WorkweekNotConfigured) {
            $this->assertSame(6, WorkweekDay::withoutGlobalScopes()->where('company_id', $partialCompany->id)->count());
        }

        $noWorkingCompany = Company::factory()->create();
        $this->setWorkweek($noWorkingCompany, []);

        try {
            $calculator->calendar($noWorkingCompany);
            $this->fail('Expected WorkweekNotConfigured when no day is working.');
        } catch (WorkweekNotConfigured $exception) {
            $this->assertSame(
                WorkweekNotConfigured::forCompany($noWorkingCompany->id)->getMessage(),
                $exception->getMessage(),
            );
        }

        $company = Company::factory()->create();
        $this->setWorkweek($company, [0]);

        $calendar = $calculator->calendar($company);

        $this->assertSame(1, $calendar['version']);
        $this->assertSame([true, false, false, false, false, false, false], $calendar['workweek']);
        $this->assertSame([], $calendar['holidays']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $calculator->checksum($calendar));

        $saturday = CarbonImmutable::parse('2026-11-28');
        $sunday = CarbonImmutable::parse('2026-11-29');

        $this->assertTrue($calculator->isWorkingDay($company, $saturday));
        $this->assertTrue($calculator->isWorkingDayIn($calendar, $saturday));
        $this->assertFalse($calculator->isWorkingDay($company, $sunday));
        $this->assertFalse($calculator->isWorkingDayIn($calendar, $sunday));
        $this->assertSame(1, $calculator->workingDaysBetween($company, $saturday, $sunday));
        $this->assertSame(1, $calculator->workingDaysBetweenIn($calendar, $saturday, $sunday));
    }

    public function test_calendar_snapshot_is_deterministic_and_immutable_after_calendar_edits(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);

        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-25',
            'title_fa' => 'تعطیلی آزمایشی دوم',
            'is_synthetic' => true,
        ]);
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-23',
            'title_fa' => 'تعطیلی آزمایشی اول',
            'is_synthetic' => true,
            'source_reference' => 'fixture-reference',
        ]);

        $calculator = app(WorkingDayCalculator::class);
        $snapshots = app(CalendarSnapshotService::class);
        $snapshot = $snapshots->snapshot($company);

        $this->assertSame(
            ['version', 'workweek', 'holidays', 'company_id', 'captured_on', 'synthetic_only', 'checksum'],
            array_keys($snapshot),
        );
        $this->assertSame(1, $snapshot['version']);
        $this->assertSame([true, true, true, true, true, true, false], $snapshot['workweek']);
        $this->assertSame(
            [
                [
                    'date' => '2026-11-23',
                    'title_fa' => 'تعطیلی آزمایشی اول',
                    'is_synthetic' => true,
                    'source_reference' => 'fixture-reference',
                ],
                [
                    'date' => '2026-11-25',
                    'title_fa' => 'تعطیلی آزمایشی دوم',
                    'is_synthetic' => true,
                    'source_reference' => null,
                ],
            ],
            $snapshot['holidays'],
        );
        $this->assertSame($company->id, $snapshot['company_id']);
        $this->assertSame(now()->toDateString(), $snapshot['captured_on']);
        $this->assertTrue($snapshot['synthetic_only']);
        $this->assertSame(
            $calculator->checksum([
                'version' => $snapshot['version'],
                'workweek' => $snapshot['workweek'],
                'holidays' => $snapshot['holidays'],
            ]),
            $snapshot['checksum'],
        );
        $this->assertSame($snapshot, $snapshots->snapshot($company));

        $period = app(PayPeriodService::class)->create($company->id, [
            'year_jalali' => 1405,
            'month_jalali' => 9,
        ]);
        $storedRaw = $period->getAttribute('calendar_snapshot_json');

        $this->assertIsString($storedRaw);
        $this->assertSame($snapshot, json_decode($storedRaw, true));
        $this->assertSame(24, (int) $period->getAttribute('working_days'));

        // Later calendar edits must never rewrite the stored period snapshot.
        WorkweekDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->update(['is_working' => true]);
        Holiday::withoutGlobalScopes()->where('company_id', $company->id)->delete();
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-12-02',
            'title_fa' => 'تعطیلی تازه',
            'is_synthetic' => false,
        ]);

        $period->refresh();

        $this->assertSame($storedRaw, $period->getAttribute('calendar_snapshot_json'));
        $this->assertSame($snapshot, $snapshots->snapshotForPeriod($period));
        $this->assertSame(24, $snapshots->workingDaysForPeriod($period));
        $this->assertSame($snapshot, $snapshots->ensurePeriodSnapshot($period));
        $this->assertSame($storedRaw, $period->fresh()->getAttribute('calendar_snapshot_json'));

        $current = $snapshots->snapshot($company);
        $this->assertNotSame($snapshot['checksum'], $current['checksum']);
        $this->assertSame([true, true, true, true, true, true, true], $current['workweek']);
        $this->assertCount(1, $current['holidays']);
        $this->assertSame('2026-12-02', $current['holidays'][0]['date']);
        $this->assertFalse($current['synthetic_only']);
    }

    public function test_period_creation_stores_snapshot_and_working_days_or_null_when_unconfigured(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-23',
            'title_fa' => 'تعطیلی آزمایشی',
            'is_synthetic' => true,
        ]);

        $service = app(PayPeriodService::class);
        $snapshots = app(CalendarSnapshotService::class);
        $period = $service->create($company->id, [
            'year_jalali' => 1405,
            'month_jalali' => 9,
        ]);

        $raw = $period->getAttribute('calendar_snapshot_json');
        $this->assertIsString($raw);
        $decoded = json_decode($raw, true);
        $expectedSnapshot = $snapshots->snapshot($company);

        $this->assertSame($expectedSnapshot, $decoded);
        $this->assertSame(25, (int) $period->getAttribute('working_days'));
        $this->assertSame(25, $snapshots->workingDaysForPeriod($period));
        $this->assertSame($expectedSnapshot, $snapshots->snapshotForPeriod($period));

        $createdLog = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.period_created')
            ->where('entity_id', $period->id)
            ->sole();
        $after = $createdLog->after_json;

        $this->assertIsArray($after);
        $this->assertSame(25, $after['working_days']);
        $this->assertSame($expectedSnapshot['checksum'], $after['calendar_checksum']);
        $this->assertSame('open', $after['status']);
        $this->assertSame(1405, $after['year_jalali']);
        $this->assertSame(9, $after['month_jalali']);

        $unconfigured = Company::factory()->create();
        $unconfiguredPeriod = $service->create($unconfigured->id, [
            'year_jalali' => 1405,
            'month_jalali' => 9,
        ]);

        $this->assertNull($unconfiguredPeriod->getAttribute('calendar_snapshot_json'));
        $this->assertNull($unconfiguredPeriod->getAttribute('working_days'));
        $this->assertNull($snapshots->workingDaysForPeriod($unconfiguredPeriod));

        $unconfiguredLog = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.period_created')
            ->where('entity_id', $unconfiguredPeriod->id)
            ->sole();
        $unconfiguredAfter = $unconfiguredLog->after_json;

        $this->assertIsArray($unconfiguredAfter);
        $this->assertArrayHasKey('working_days', $unconfiguredAfter);
        $this->assertArrayHasKey('calendar_checksum', $unconfiguredAfter);
        $this->assertNull($unconfiguredAfter['working_days']);
        $this->assertNull($unconfiguredAfter['calendar_checksum']);

        try {
            $snapshots->snapshotForPeriod($unconfiguredPeriod);
            $this->fail('Expected WorkweekNotConfigured for an unconfigured period.');
        } catch (WorkweekNotConfigured $exception) {
            $this->assertSame(
                WorkweekNotConfigured::forCompany($unconfigured->id)->getMessage(),
                $exception->getMessage(),
            );
        }
    }

    public function test_leave_entry_stores_snapshot_and_working_days_from_same_snapshot(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-23',
            'title_fa' => 'تعطیلی آزمایشی',
            'is_synthetic' => true,
        ]);
        $employee = $this->makeEmployee($company, ['hire_date' => '2026-01-01']);
        $type = $this->makeLeaveType($company);
        $leave = app(LeaveService::class);
        $snapshots = app(CalendarSnapshotService::class);
        $calculator = app(WorkingDayCalculator::class);

        $snapshot = $snapshots->snapshot($company);
        $expectedDays = $calculator->workingDaysBetweenIn(
            $snapshot,
            CarbonImmutable::parse('2026-11-22'),
            CarbonImmutable::parse('2026-11-28'),
        );
        $this->assertSame(5, $expectedDays);

        $entry = $leave->createEntry($company, [
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'starts_on' => '2026-11-22',
            'ends_on' => '2026-11-28',
            'reason' => 'مرخصی آزمایشی ثبت‌شده',
        ]);

        $raw = $entry->getAttribute('calendar_snapshot_json');
        $this->assertIsString($raw);
        $decoded = json_decode($raw, true);
        $this->assertSame($snapshot, $decoded);
        $this->assertSame(5, $entry->working_days);

        $createdLog = AuditLog::withoutGlobalScopes()
            ->where('action', 'leave.entry_created')
            ->where('entity_id', $entry->id)
            ->sole();
        $this->assertIsArray($createdLog->after_json);
        $this->assertSame($snapshot['checksum'], $createdLog->after_json['calendar_checksum']);
        $this->assertSame(5, $createdLog->after_json['working_days']);
        $this->assertSame($employee->id, $createdLog->after_json['employee_id']);
        $this->assertSame('pending', $createdLog->after_json['status']);

        // Change the calendar: Friday becomes working and the holiday disappears.
        WorkweekDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->update(['is_working' => true]);
        Holiday::withoutGlobalScopes()->where('company_id', $company->id)->delete();
        $newSnapshot = $snapshots->snapshot($company);

        $updated = $leave->updateEntry($entry, [
            'leave_type_id' => $type->id,
            'starts_on' => '2026-11-27',
            'ends_on' => '2026-11-28',
            'reason' => 'بازهٔ تازه',
        ]);

        $this->assertSame(2, $updated->working_days);
        $this->assertSame(
            $newSnapshot,
            json_decode((string) $updated->getAttribute('calendar_snapshot_json'), true),
        );
        $this->assertNotSame($snapshot['checksum'], $newSnapshot['checksum']);

        $updatedLog = AuditLog::withoutGlobalScopes()
            ->where('action', 'leave.entry_updated')
            ->where('entity_id', $entry->id)
            ->sole();
        $this->assertIsArray($updatedLog->before_json);
        $this->assertIsArray($updatedLog->after_json);
        $this->assertSame($snapshot['checksum'], $updatedLog->before_json['calendar_checksum']);
        $this->assertSame($newSnapshot['checksum'], $updatedLog->after_json['calendar_checksum']);
        $this->assertSame(2, $updatedLog->after_json['working_days']);

        $unconfigured = Company::factory()->create();
        $unconfiguredEmployee = $this->makeEmployee($unconfigured, ['hire_date' => '2026-01-01']);
        $unconfiguredType = $this->makeLeaveType($unconfigured);

        $this->assertValidationError(
            fn () => $leave->createEntry($unconfigured, [
                'employee_id' => $unconfiguredEmployee->id,
                'leave_type_id' => $unconfiguredType->id,
                'starts_on' => '2026-11-22',
                'ends_on' => '2026-11-23',
            ]),
            'ends_on',
            WorkweekNotConfigured::forCompany($unconfigured->id)->getMessage(),
        );

        $zeroDayCompany = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $zeroDayEmployee = $this->makeEmployee($zeroDayCompany, ['hire_date' => '2026-01-01']);
        $zeroDayType = $this->makeLeaveType($zeroDayCompany);

        $this->assertValidationError(
            fn () => $leave->createEntry($zeroDayCompany, [
                'employee_id' => $zeroDayEmployee->id,
                'leave_type_id' => $zeroDayType->id,
                'starts_on' => '2026-11-27',
                'ends_on' => '2026-11-27',
            ]),
            'ends_on',
            'بازهٔ انتخابی حداقل یک روز کاری دارد؛ تعطیلی‌های آخر هفته یا تعطیلی‌های شرکت را بررسی کنید.',
        );

        $this->assertSame(0, LeaveEntry::withoutGlobalScopes()->where('company_id', $zeroDayCompany->id)->count());
    }

    public function test_import_rejects_non_working_days_inactive_and_out_of_employment_dates(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        $active = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-11-23',
            'status' => 'active',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-2002',
            'hire_date' => '2026-01-01',
            'status' => 'suspended',
        ]);
        $period = $this->makePeriod($company);

        $rows = implode("\n", [
            'EMP-1001,1405/09/06,08:00,17:00',
            'EMP-1001,1405/09/01,08:00,17:00',
            'EMP-2002,1405/09/02,08:00,17:00',
            'EMP-1001,1405/09/02,08:00,17:00',
        ]);
        $batch = app(AttendanceImportService::class)->importContents(
            $period,
            "employee_no,work_date,check_in,check_out\n".$rows,
            'attendance.csv',
            $hr,
        );

        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(1, $batch->accepted_rows);
        $this->assertSame(3, $batch->rejected_rows);
        $this->assertSame(0, $batch->pending_rows);

        $messages = collect($batch->errors_json)->mapWithKeys(
            static fn (array $error): array => [(int) $error['row'] => $error['message']],
        )->all();

        $this->assertSame([
            2 => 'تاریخ کارکرد باید روز کاری شرکت باشد؛ تعطیلی هفتگی یا تعطیلات را بررسی کنید.',
            3 => 'کارمند در تاریخ کارکرد فعال یا در بازهٔ استخدام نیست.',
            4 => 'کارمند در تاریخ کارکرد فعال یا در بازهٔ استخدام نیست.',
        ], $messages);
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->where('employee_id', $active->id)->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame('2026-11-23', AttendanceDay::withoutGlobalScopes()->sole()->work_date->toDateString());

        $unconfigured = Company::factory()->create();
        $unconfiguredEmployee = $this->makeEmployee($unconfigured, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
        ]);
        $unconfiguredPeriod = $this->makePeriod($unconfigured);

        $this->assertNotNull($unconfiguredEmployee->id);
        $this->assertValidationError(
            fn () => app(AttendanceImportService::class)->importContents(
                $unconfiguredPeriod,
                "employee_no,work_date,check_in,check_out\nEMP-1001,1405/09/02,08:00,17:00",
                'attendance.csv',
                $hr,
            ),
            'file',
            WorkweekNotConfigured::forCompany($unconfigured->id)->getMessage(),
        );
        $this->assertSame(0, AttendanceImportBatch::withoutGlobalScopes()->where('company_id', $unconfigured->id)->count());
        $this->assertSame(0, AttendancePunch::withoutGlobalScopes()->where('company_id', $unconfigured->id)->count());
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'attendance.imported',
            'company_id' => $unconfigured->id,
        ]);
    }

    public function test_import_rejects_approved_leave_date_and_unknown_employee_stays_pending(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $type = $this->makeLeaveType($company);
        $this->seedLeave($company, $employee, $type, '2026-11-24', '2026-11-24', LeaveEntry::APPROVED);
        $this->seedLeave($company, $employee, $type, '2026-11-25', '2026-11-25', LeaveEntry::PENDING);
        $this->seedLeave($company, $employee, $type, '2026-11-26', '2026-11-26', LeaveEntry::REJECTED);
        $period = $this->makePeriod($company);

        $contents = "employee_no,work_date,check_in,check_out\n".implode("\n", [
            'EMP-1001,1405/09/03,08:00,17:00',
            'EMP-1001,1405/09/04,08:00,17:00',
            'EMP-1001,1405/09/05,08:00,17:00',
            'EMP-9999,1405/09/02,08:00,17:00',
            'EMP-9999,1405/09/06,08:00,17:00',
        ]);
        $batch = app(AttendanceImportService::class)->importContents($period, $contents, 'attendance.csv', $hr);

        $this->assertSame(5, $batch->total_rows);
        $this->assertSame(2, $batch->accepted_rows);
        $this->assertSame(2, $batch->rejected_rows);
        $this->assertSame(1, $batch->pending_rows);

        $messages = collect($batch->errors_json)->mapWithKeys(
            static fn (array $error): array => [(int) $error['row'] => $error['message']],
        )->all();

        $this->assertSame([
            2 => 'برای این کارمند در این تاریخ مرخصی تأییدشده ثبت شده است.',
            6 => 'تاریخ کارکرد باید روز کاری شرکت باشد؛ تعطیلی هفتگی یا تعطیلات را بررسی کنید.',
        ], $messages);

        $this->assertSame(6, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(4, AttendancePunch::withoutGlobalScopes()->where('status', 'accepted')->count());
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->whereNull('employee_id')->count());
        $this->assertSame(2, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(
            ['2026-11-25', '2026-11-26'],
            AttendanceDay::withoutGlobalScopes()->orderBy('work_date')->get()->map(
                static fn (AttendanceDay $day): string => $day->work_date->toDateString(),
            )->all(),
        );
    }

    public function test_resolve_assign_enforces_active_employee_working_day_and_leave(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-11-22',
            'status' => 'active',
        ]);
        $futureEmployee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-3000',
            'hire_date' => '2026-12-01',
            'status' => 'active',
        ]);
        $otherCompany = $this->makeConfiguredCompany();
        $foreignEmployee = $this->makeEmployee($otherCompany, [
            'employee_no' => 'EMP-4000',
            'hire_date' => '2026-01-01',
        ]);
        $type = $this->makeLeaveType($company);
        $this->seedLeave($company, $employee, $type, '2026-11-24', '2026-11-24', LeaveEntry::APPROVED);
        $period = $this->makePeriod($company);
        $imports = app(AttendanceImportService::class);

        $nonWorking = $this->seedPendingPunch($company, $period, '2026-11-27', '2026-11-27 04:30:00', 'in');
        $working = $this->seedPendingPunch($company, $period, '2026-11-23', '2026-11-23 04:30:00', 'in');
        $leaveDay = $this->seedPendingPunch($company, $period, '2026-11-24', '2026-11-24 04:30:00', 'in');
        $valid = $this->seedPendingPunch($company, $period, '2026-11-23', '2026-11-23 05:00:00', 'in');

        $this->assertValidationError(
            fn () => $imports->resolve($nonWorking, 'assign', $employee->id, 'دلیل آزمایشی معتبر', $hr),
            'reason',
            'تاریخ این تردد روز کاری شرکت نیست.',
        );
        $this->assertValidationError(
            fn () => $imports->resolve($working, 'assign', $futureEmployee->id, 'دلیل آزمایشی معتبر', $hr),
            'employee_id',
            'کارمند انتخاب‌شده در این تاریخ فعال یا در بازهٔ استخدام نیست.',
        );
        $this->assertValidationError(
            fn () => $imports->resolve($working, 'assign', $foreignEmployee->id, 'دلیل آزمایشی معتبر', $hr),
            'employee_id',
            'کارمند انتخاب‌شده در این شرکت وجود ندارد.',
        );
        $this->assertValidationError(
            fn () => $imports->resolve($leaveDay, 'assign', $employee->id, 'دلیل آزمایشی معتبر', $hr),
            'reason',
            'این کارمند در این تاریخ مرخصی تأییدشده دارد.',
        );

        $resolved = $imports->resolve($valid, 'assign', $employee->id, 'نسبت دادن آزمایشی پس از بررسی', $hr);

        $this->assertSame('accepted', $resolved->status);
        $this->assertSame($employee->id, $resolved->employee_id);
        $expectedKey = hash('sha256', $employee->id.'|2026-11-23 05:00:00|in');
        $this->assertSame($expectedKey, $resolved->getAttribute('active_punch_key'));

        $day = AttendanceDay::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', '2026-11-23')
            ->sole();
        $this->assertSame('incomplete', $day->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.punch_resolved',
            'entity_type' => AttendancePunch::class,
            'entity_id' => $valid->id,
            'company_id' => $company->id,
        ]);
        $this->assertSame('pending', $working->fresh()->status);
        $this->assertNull($working->fresh()->employee_id);
        $this->assertSame('pending', $nonWorking->fresh()->status);
        $this->assertSame('pending', $leaveDay->fresh()->status);
    }

    public function test_preflight_aggregates_all_active_rejected_rows_and_counts_calendar_leave(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        $employeeOne = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $employeeTwo = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1002',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-23',
            'title_fa' => 'تعطیلی آزمایشی',
            'is_synthetic' => true,
        ]);
        $type = $this->makeLeaveType($company);
        $this->seedLeave($company, $employeeOne, $type, '2026-11-24', '2026-11-24', LeaveEntry::APPROVED);
        $this->seedLeave($company, $employeeTwo, $type, '2026-11-25', '2026-11-25', LeaveEntry::PENDING);
        $period = $this->makePeriod($company);
        $imports = app(AttendanceImportService::class);
        $header = "employee_no,work_date,check_in,check_out\n";

        $batchOne = $imports->importContents($period, $header.implode("\n", [
            'EMP-1001,1405/09/01,08:00,17:00',
            'EMP-9999,1405/09/01,08:00,17:00',
            'EMP-1002,1405/09/02,08:00,17:00',
        ]), 'first.csv', $hr);

        $batchTwo = $imports->importContents($period, $header.implode("\n", [
            'EMP-1002,1405/09/03,08:00,17:00',
            'EMP-1002,1405/09/04,08:00,25:00',
        ]), 'second.csv', $hr);

        $batchThree = $imports->importContents($period, $header.implode("\n", [
            'EMP-1002,1405/09/05,08:00,17:00',
            'EMP-1002,1405/09/06,08:00,17:00',
        ]), 'third.csv', $hr);

        $this->assertSame(1, $batchOne->rejected_rows);
        $this->assertSame(1, $batchTwo->rejected_rows);
        $this->assertSame(1, $batchThree->rejected_rows);

        $imports->voidBatch($batchThree, 'ابطال آزمایشی فایل سوم', $hr);

        $day = AttendanceDay::withoutGlobalScopes()
            ->where('employee_id', $employeeOne->id)
            ->whereDate('work_date', '2026-11-22')
            ->sole();
        $imports->correctDay($period, $day, '09:00', '18:00', 'اصلاح ساعت آزمایشی پس از بررسی', $hr);

        $preflight = app(AttendancePreflight::class)->evaluate($period->fresh());

        $this->assertSame('blocked', $preflight['status']);
        $this->assertFalse($preflight['can_proceed']);
        $this->assertSame(
            ['import_rows_rejected', 'pending_punches'],
            array_column($preflight['issues'], 'code'),
        );
        $this->assertSame('blocking', $preflight['issues'][0]['severity']);
        $this->assertSame(
            '۲ ردیف ردشده در فایل‌های فعال این دوره وجود دارد؛ ابتدا فایل اصلاح‌شده را وارد کنید.',
            $preflight['issues'][0]['message'],
        );
        $this->assertSame(
            '۲ تردد بدون کارمند شناسایی‌شده در صف اصلاح است.',
            $preflight['issues'][1]['message'],
        );
        $this->assertSame([
            'batches' => 2,
            'voided_batches' => 1,
            'latest_rejected_rows' => 1,
            'rejected_rows_total' => 2,
            'pending_punches' => 2,
            'attendance_days' => 2,
            'incomplete_days' => 0,
            'corrected_days' => 1,
            'active_employees' => 2,
            'employees_without_days' => 0,
            'expected_working_days' => 25,
            'leave_working_days' => 1,
            'calendar_configured' => 1,
            'synthetic_holidays' => 1,
        ], $preflight['counts']);
        $this->assertSame(2, AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->count());
        $this->assertSame(3, AttendanceImportBatch::withoutGlobalScopes()->count());
    }

    public function test_preflight_leave_exemption_excludes_fully_covered_zero_day_employee(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-23',
            'title_fa' => 'تعطیلی آزمایشی',
            'is_synthetic' => true,
        ]);
        $type = $this->makeLeaveType($company);

        $fullyCovered = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $this->seedLeave($company, $fullyCovered, $type, '2026-11-22', '2026-12-21', LeaveEntry::APPROVED);

        $partiallyCovered = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1002',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $this->seedLeave($company, $partiallyCovered, $type, '2026-11-22', '2026-11-22', LeaveEntry::APPROVED);

        $weekendOnly = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1003',
            'hire_date' => '2026-11-27',
            'termination_date' => '2026-11-27',
            'status' => 'active',
        ]);
        $this->assertSame('2026-11-27', $weekendOnly->hire_date->toDateString());

        $withDay = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1004',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $withoutLeave = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1005',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-1006',
            'hire_date' => '2026-01-01',
            'status' => 'suspended',
        ]);
        $this->assertNotNull($withoutLeave->id);

        $period = $this->makePeriod($company);
        app(AttendanceImportService::class)->importContents(
            $period,
            "employee_no,work_date,check_in,check_out\nEMP-1004,1405/09/01,08:00,17:00",
            'attendance.csv',
            $hr,
        );

        $preflight = app(AttendancePreflight::class)->evaluate($period->fresh());

        $this->assertSame('warning', $preflight['status']);
        $this->assertTrue($preflight['can_proceed']);
        $this->assertSame(['employees_without_days'], array_column($preflight['issues'], 'code'));
        $this->assertSame('warning', $preflight['issues'][0]['severity']);
        $this->assertSame(
            '۲ کارمند فعال برای این دوره هیچ روز کارکردی ندارد.',
            $preflight['issues'][0]['message'],
        );
        $this->assertSame(5, $preflight['counts']['active_employees']);
        $this->assertSame(2, $preflight['counts']['employees_without_days']);
        $this->assertSame(25, $preflight['counts']['expected_working_days']);
        $this->assertSame(26, $preflight['counts']['leave_working_days']);
        $this->assertSame(1, $preflight['counts']['attendance_days']);
        $this->assertSame(0, $preflight['counts']['corrected_days']);
        $this->assertSame(0, $preflight['counts']['incomplete_days']);
    }

    public function test_preflight_excludes_terminated_and_suspended_and_reports_unconfigured_calendar(): void
    {
        $unconfigured = Company::factory()->create();
        $unconfiguredEmployee = $this->makeEmployee($unconfigured, [
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $unconfiguredPeriod = $this->makePeriod($unconfigured);
        $firstIn = CarbonImmutable::parse('2026-11-22 08:00', 'Asia/Tehran')->utc();
        $lastOut = CarbonImmutable::parse('2026-11-22 17:00', 'Asia/Tehran')->utc();
        AttendanceDay::withoutGlobalScopes()->create([
            'company_id' => $unconfigured->id,
            'employee_id' => $unconfiguredEmployee->id,
            'work_date' => '2026-11-22',
            'first_in_at' => $firstIn,
            'last_out_at' => $lastOut,
            'punch_count' => 2,
            'status' => 'complete',
        ]);

        $unconfiguredPreflight = app(AttendancePreflight::class)->evaluate($unconfiguredPeriod);

        $this->assertSame('blocked', $unconfiguredPreflight['status']);
        $this->assertFalse($unconfiguredPreflight['can_proceed']);
        $this->assertSame(['calendar_not_configured'], array_column($unconfiguredPreflight['issues'], 'code'));
        $this->assertSame(
            WorkweekNotConfigured::forCompany($unconfigured->id)->getMessage(),
            $unconfiguredPreflight['issues'][0]['message'],
        );
        $this->assertSame(0, $unconfiguredPreflight['counts']['calendar_configured']);
        $this->assertSame(0, $unconfiguredPreflight['counts']['expected_working_days']);
        $this->assertSame(0, $unconfiguredPreflight['counts']['leave_working_days']);
        $this->assertSame(0, $unconfiguredPreflight['counts']['synthetic_holidays']);
        $this->assertSame(1, $unconfiguredPreflight['counts']['attendance_days']);
        $this->assertSame(1, $unconfiguredPreflight['counts']['active_employees']);
        $this->assertSame(0, $unconfiguredPreflight['counts']['employees_without_days']);

        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        $active = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-2001',
            'hire_date' => '2026-01-01',
            'status' => 'suspended',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-2002',
            'hire_date' => '2026-01-01',
            'termination_date' => '2026-12-01',
            'status' => 'terminated',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-2003',
            'hire_date' => '2026-01-01',
            'termination_date' => '2026-11-21',
            'status' => 'active',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-2004',
            'hire_date' => '2026-12-22',
            'status' => 'active',
        ]);
        $period = $this->makePeriod($company);
        app(AttendanceImportService::class)->importContents(
            $period,
            "employee_no,work_date,check_in,check_out\nEMP-1001,1405/09/01,08:00,17:00",
            'attendance.csv',
            $hr,
        );

        $preflight = app(AttendancePreflight::class)->evaluate($period->fresh());

        $this->assertSame('ready', $preflight['status']);
        $this->assertTrue($preflight['can_proceed']);
        $this->assertSame([], $preflight['issues']);
        $this->assertSame(1, $preflight['counts']['active_employees']);
        $this->assertSame(0, $preflight['counts']['employees_without_days']);
        $this->assertSame(1, $preflight['counts']['attendance_days']);
        $this->assertSame(1, $preflight['counts']['calendar_configured']);
        $this->assertSame($active->id, AttendanceDay::withoutGlobalScopes()->where('company_id', $company->id)->sole()->employee_id);
    }

    public function test_attendance_summary_returns_deterministic_per_employee_totals_without_pii(): void
    {
        $company = $this->makeConfiguredCompany([0, 1, 2, 3, 4, 5]);
        $hr = $this->makeUser($company, 'hr');
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-23',
            'title_fa' => 'تعطیلی آزمایشی یک',
            'is_synthetic' => true,
        ]);
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-25',
            'title_fa' => 'تعطیلی آزمایشی دو',
            'is_synthetic' => true,
        ]);
        Holiday::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'holiday_date' => '2026-11-26',
            'title_fa' => 'تعطیلی آزمایشی سه',
            'is_synthetic' => false,
            'source_reference' => 'fixture-non-synthetic',
        ]);

        $employeeOne = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'first_name' => 'نام‌محرمانه‌یک',
            'last_name' => 'خانوادگی‌محرمانه',
            'insurance_number' => '99887766',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $employeeTwo = $this->makeEmployee($company, [
            'employee_no' => 'EMP-2002',
            'first_name' => 'نام‌محرمانه‌دو',
            'last_name' => 'خانوادگی‌محرمانهٔدو',
            'insurance_number' => '99887755',
            'hire_date' => '2026-12-14',
            'status' => 'active',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-3003',
            'hire_date' => '2026-01-01',
            'status' => 'suspended',
        ]);

        $type = $this->makeLeaveType($company);
        $this->seedLeave($company, $employeeOne, $type, '2026-11-28', '2026-11-29', LeaveEntry::APPROVED);
        $period = $this->makePeriod($company);
        $imports = app(AttendanceImportService::class);
        $batch = $imports->importContents($period, "employee_no,work_date,check_in,check_out\n".implode("\n", [
            'EMP-1001,1405/09/01,08:00,17:00',
            'EMP-1001,1405/09/03,08:00,',
            'EMP-9999,1405/09/09,08:00,17:00',
            'EMP-1001,1405/09/10,08:00,25:00',
        ]), 'attendance.csv', $hr);

        $this->assertSame(1, $batch->rejected_rows);
        $this->assertSame(1, $batch->pending_rows);

        $day = AttendanceDay::withoutGlobalScopes()
            ->where('employee_id', $employeeOne->id)
            ->whereDate('work_date', '2026-11-22')
            ->sole();
        $imports->correctDay($period, $day, '09:00', '18:00', 'اصلاح ساعت آزمایشی پس از بررسی', $hr);

        $service = app(AttendanceSummaryService::class);
        $summary = $service->forPeriod($period->fresh());
        $snapshot = app(CalendarSnapshotService::class)->snapshotForPeriod($period->fresh());

        $this->assertSame(
            ['period_id', 'calendar_status', 'calendar_checksum', 'synthetic_holidays', 'employees', 'totals'],
            array_keys($summary),
        );
        $this->assertSame($period->id, $summary['period_id']);
        $this->assertSame('configured', $summary['calendar_status']);
        $this->assertSame($snapshot['checksum'], $summary['calendar_checksum']);
        $this->assertSame(2, $summary['synthetic_holidays']);

        $employeeKeys = [
            'employee_id',
            'employee_no',
            'expected_working_days',
            'attendance_days',
            'complete_days',
            'incomplete_days',
            'corrected_days',
            'leave_working_days',
            'covered_working_days',
            'uncovered_working_days',
            'pending_punches',
        ];
        $this->assertCount(2, $summary['employees']);
        foreach ($summary['employees'] as $row) {
            $this->assertSame($employeeKeys, array_keys($row));
        }
        $this->assertSame([
            [
                'employee_id' => $employeeOne->id,
                'employee_no' => 'EMP-1001',
                'expected_working_days' => 23,
                'attendance_days' => 2,
                'complete_days' => 1,
                'incomplete_days' => 1,
                'corrected_days' => 1,
                'leave_working_days' => 2,
                'covered_working_days' => 4,
                'uncovered_working_days' => 19,
                'pending_punches' => 0,
            ],
            [
                'employee_id' => $employeeTwo->id,
                'employee_no' => 'EMP-2002',
                'expected_working_days' => 7,
                'attendance_days' => 0,
                'complete_days' => 0,
                'incomplete_days' => 0,
                'corrected_days' => 0,
                'leave_working_days' => 0,
                'covered_working_days' => 0,
                'uncovered_working_days' => 7,
                'pending_punches' => 0,
            ],
        ], $summary['employees']);
        $this->assertSame([
            'expected_working_days' => 30,
            'attendance_days' => 2,
            'complete_days' => 1,
            'incomplete_days' => 1,
            'corrected_days' => 1,
            'leave_working_days' => 2,
            'covered_working_days' => 4,
            'uncovered_working_days' => 26,
            'pending_punches' => 2,
            'rejected_rows' => 1,
            'active_employees' => 2,
        ], $summary['totals']);
        $this->assertSame($summary, $service->forPeriod($period->fresh()));

        $encoded = json_encode($summary, JSON_UNESCAPED_UNICODE) ?: '';
        $rawEmployee = DB::table('employees')->where('id', $employeeOne->id)->first();
        $this->assertNotNull($rawEmployee);
        foreach ([
            'first_name',
            'last_name',
            'national_id',
            'insurance_number',
            'bank_account',
            'sheba',
            'نام‌محرمانه‌یک',
            'نام‌محرمانه‌دو',
            'خانوادگی‌محرمانه',
            'خانوادگی‌محرمانهٔدو',
            '99887766',
            '99887755',
            (string) $rawEmployee->national_id_hash,
            (string) $rawEmployee->national_id_encrypted,
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $encoded);
        }

        $unconfigured = Company::factory()->create();
        $unconfiguredEmployee = $this->makeEmployee($unconfigured, [
            'employee_no' => 'EMP-5005',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $unconfiguredPeriod = $this->makePeriod($unconfigured);
        AttendanceDay::withoutGlobalScopes()->create([
            'company_id' => $unconfigured->id,
            'employee_id' => $unconfiguredEmployee->id,
            'work_date' => '2026-11-22',
            'first_in_at' => CarbonImmutable::parse('2026-11-22 08:00', 'Asia/Tehran')->utc(),
            'last_out_at' => CarbonImmutable::parse('2026-11-22 17:00', 'Asia/Tehran')->utc(),
            'punch_count' => 2,
            'status' => 'complete',
        ]);
        AttendanceImportBatch::withoutGlobalScopes()->create([
            'company_id' => $unconfigured->id,
            'pay_period_id' => $unconfiguredPeriod->id,
            'original_name' => 'unconfigured.csv',
            'file_hash' => hash('sha256', 'unconfigured-file'),
            'total_rows' => 1,
            'accepted_rows' => 0,
            'rejected_rows' => 1,
            'pending_rows' => 0,
        ]);

        $unconfiguredSummary = $service->forPeriod($unconfiguredPeriod);

        $this->assertSame('unconfigured', $unconfiguredSummary['calendar_status']);
        $this->assertNull($unconfiguredSummary['calendar_checksum']);
        $this->assertSame(0, $unconfiguredSummary['synthetic_holidays']);
        $this->assertSame([
            'employee_id' => $unconfiguredEmployee->id,
            'employee_no' => 'EMP-5005',
            'expected_working_days' => 0,
            'attendance_days' => 1,
            'complete_days' => 1,
            'incomplete_days' => 0,
            'corrected_days' => 0,
            'leave_working_days' => 0,
            'covered_working_days' => 0,
            'uncovered_working_days' => 0,
            'pending_punches' => 0,
        ], $unconfiguredSummary['employees'][0]);
        $this->assertSame(1, $unconfiguredSummary['totals']['attendance_days']);
        $this->assertSame(1, $unconfiguredSummary['totals']['rejected_rows']);
        $this->assertSame(1, $unconfiguredSummary['totals']['active_employees']);
        $this->assertSame(0, $unconfiguredSummary['totals']['expected_working_days']);
        $this->assertSame(0, $unconfiguredSummary['totals']['leave_working_days']);
        $this->assertSame(0, $unconfiguredSummary['totals']['covered_working_days']);
        $this->assertSame(0, $unconfiguredSummary['totals']['uncovered_working_days']);
    }

    public function test_correction_is_append_only_and_corrected_day_source_and_period_race_are_audited(): void
    {
        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $periods = app(PayPeriodService::class);
        $period = $periods->create($company->id, [
            'year_jalali' => 1405,
            'month_jalali' => 9,
        ]);
        $imports = app(AttendanceImportService::class);

        $imports->importContents(
            $period,
            "employee_no,work_date,check_in,check_out\nEMP-1001,1405/09/01,08:00,17:00",
            'attendance.csv',
            $hr,
        );

        $day = AttendanceDay::withoutGlobalScopes()->sole();
        $this->assertSame('imported', $day->getAttribute('source'));
        $this->assertSame('complete', $day->status);

        $createdAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.day_rebuilt')
            ->where('entity_id', $day->id)
            ->orderBy('id')
            ->firstOrFail();
        $allowlist = [
            'employee_id',
            'work_date',
            'status',
            'source',
            'punch_count',
            'attendance_day_correction_id',
        ];
        $this->assertNull($createdAudit->before_json);
        $this->assertIsArray($createdAudit->after_json);
        $this->assertSame($allowlist, array_keys($createdAudit->after_json));
        $this->assertSame([
            'employee_id' => $employee->id,
            'work_date' => '2026-11-22',
            'status' => 'complete',
            'source' => 'imported',
            'punch_count' => 2,
            'attendance_day_correction_id' => null,
        ], $createdAudit->after_json);

        $first = $imports->correctDay($period, $day, '09:00', '18:00', 'اصلاح نخست پس از بررسی', $hr);
        $day->refresh();

        $this->assertSame('corrected', $day->getAttribute('source'));
        $this->assertSame('complete', $day->status);
        $this->assertSame($first->id, $day->attendance_day_correction_id);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'attendance.day_corrected',
            'entity_type' => AttendanceDay::class,
            'entity_id' => $day->id,
        ]);

        $this->assertLogicExceptionMessage(
            function () use ($first): void {
                $first->reason = 'تلاش برای ویرایش';
                $first->save();
            },
            'اصلاح روز کارکرد فقط افزودنی است و قابل ویرایش یا حذف نیست.',
        );
        $this->assertLogicExceptionMessage(
            fn () => $first->delete(),
            'اصلاح روز کارکرد فقط افزودنی است و قابل ویرایش یا حذف نیست.',
        );
        $this->assertSame(1, AttendanceDayCorrection::withoutGlobalScopes()->count());
        $this->assertSame('اصلاح نخست پس از بررسی', $first->fresh()->reason);

        $second = $imports->correctDay($period, $day->fresh(), '10:00', '19:00', 'اصلاح دوم پس از بررسی', $hr);
        $day->refresh();

        $this->assertSame(2, AttendanceDayCorrection::withoutGlobalScopes()->count());
        $this->assertGreaterThan($first->id, $second->id);
        $this->assertSame($second->id, $day->attendance_day_correction_id);
        $this->assertSame('اصلاح نخست پس از بررسی', $first->fresh()->reason);

        $imports->importContents(
            $period,
            "employee_no,work_date,check_in,check_out\nEMP-1001,1405/09/01,07:30,18:30",
            'more.csv',
            $hr,
        );
        $day->refresh();

        $this->assertSame('corrected', $day->getAttribute('source'));
        $this->assertSame('complete', $day->status);
        $this->assertSame($second->id, $day->attendance_day_correction_id);
        $this->assertSame(4, $day->punch_count);

        $rebuiltAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.day_rebuilt')
            ->where('entity_id', $day->id)
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertIsArray($rebuiltAudit->before_json);
        $this->assertIsArray($rebuiltAudit->after_json);
        $this->assertSame($allowlist, array_keys($rebuiltAudit->before_json));
        $this->assertSame($allowlist, array_keys($rebuiltAudit->after_json));
        $this->assertSame('corrected', $rebuiltAudit->before_json['source']);
        $this->assertSame($second->id, $rebuiltAudit->before_json['attendance_day_correction_id']);
        $this->assertSame(2, $rebuiltAudit->before_json['punch_count']);
        $this->assertSame('corrected', $rebuiltAudit->after_json['source']);
        $this->assertSame($second->id, $rebuiltAudit->after_json['attendance_day_correction_id']);
        $this->assertSame(4, $rebuiltAudit->after_json['punch_count']);
        $encoded = json_encode([$rebuiltAudit->before_json, $rebuiltAudit->after_json], JSON_UNESCAPED_UNICODE) ?: '';
        $this->assertStringNotContainsString('07:30', $encoded);
        $this->assertStringNotContainsString('18:30', $encoded);

        $this->assertValidationError(
            fn () => $periods->create($company->id, [
                'year_jalali' => 1405,
                'month_jalali' => 9,
            ]),
            'month_jalali',
            'دورهٔ '.Jalali::monthLabel(1405, 9).' قبلاً ساخته شده است.',
        );
        $this->assertSame(1, PayPeriod::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('year_jalali', 1405)
            ->where('month_jalali', 9)
            ->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()
            ->where('action', 'attendance.period_created')
            ->where('company_id', $company->id)
            ->count());
    }

    public function test_locked_payroll_run_blocks_leave_import_preview_commit_and_period_reopen(): void
    {
        Storage::fake('local');

        $company = $this->makeConfiguredCompany();
        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-1001',
            'hire_date' => '2026-01-01',
            'status' => 'active',
        ]);
        $type = $this->makeLeaveType($company);
        $period = $this->makePeriod($company);
        $imports = app(AttendanceImportService::class);
        $previews = app(AttendancePreviewService::class);
        $leave = app(LeaveService::class);
        $periodsService = app(PayPeriodService::class);

        $header = "employee_no,work_date,check_in,check_out\n";
        $batch = $imports->importContents($period, $header.implode("\n", [
            'EMP-1001,1405/09/01,08:00,17:00',
            'EMP-9999,1405/09/02,08:00,17:00',
        ]), 'attendance.csv', $hr);
        $pendingPunch = AttendancePunch::withoutGlobalScopes()->where('status', 'pending')->firstOrFail();
        $day = AttendanceDay::withoutGlobalScopes()->sole();

        $preview = $previews->createPreview(
            $period,
            UploadedFile::fake()->createWithContent(
                'later.csv',
                $header.'EMP-1001,1405/09/03,08:00,17:00',
            ),
            $hr,
        );
        $previewPath = $preview->stored_path;
        $pendingLeave = $this->seedLeave($company, $employee, $type, '2026-11-24', '2026-11-24', LeaveEntry::PENDING);

        [$closedStart, $closedEnd] = Jalali::monthBounds(1405, 8);
        $closedPeriod = PayPeriod::factory()->create([
            'company_id' => $company->id,
            'year_jalali' => 1405,
            'month_jalali' => 8,
            'start_date' => $closedStart,
            'end_date' => $closedEnd,
            'status' => 'closed',
        ]);

        PayrollRun::factory()->locked()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
        ]);
        PayrollRun::factory()->locked()->create([
            'company_id' => $company->id,
            'pay_period_id' => $closedPeriod->id,
        ]);

        $message = 'برای این دورهٔ کارکرد، دورهٔ حقوق قفل‌شده وجود دارد و تغییر کارکرد یا مرخصی مجاز نیست.';

        $this->assertValidationError(
            fn () => $leave->createEntry($company, [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-11-25',
                'ends_on' => '2026-11-26',
            ]),
            'period',
            $message,
        );
        $this->assertValidationError(
            fn () => $leave->updateEntry($pendingLeave, [
                'leave_type_id' => $type->id,
                'starts_on' => '2026-11-25',
                'ends_on' => '2026-11-26',
            ]),
            'period',
            $message,
        );
        $this->assertValidationError(fn () => $leave->approve($pendingLeave), 'period', $message);
        $this->assertValidationError(fn () => $leave->reject($pendingLeave), 'period', $message);
        $this->assertValidationError(fn () => $leave->cancel($pendingLeave, 'لغو آزمایشی'), 'period', $message);

        $this->assertValidationError(
            fn () => $imports->importUploadedFile(
                $period,
                UploadedFile::fake()->createWithContent(
                    'new.csv',
                    $header.'EMP-1001,1405/09/04,08:00,17:00',
                ),
                $hr,
            ),
            'period',
            $message,
        );
        $this->assertValidationError(
            fn () => $imports->resolve($pendingPunch, 'assign', $employee->id, 'دلیل آزمایشی معتبر', $hr),
            'period',
            $message,
        );
        $this->assertValidationError(
            fn () => $imports->voidBatch($batch, 'ابطال آزمایشی فایل', $hr),
            'period',
            $message,
        );
        $this->assertValidationError(
            fn () => $imports->correctDay($period, $day, '09:00', '18:00', 'اصلاح آزمایشی روز', $hr),
            'period',
            $message,
        );
        $this->assertValidationError(
            fn () => $previews->commitPreview($preview, $preview->mapping_json, $hr),
            'period',
            $message,
        );
        $this->assertValidationError(
            fn () => $periodsService->reopen($closedPeriod, 'نیاز به اصلاح آزمایشی پس از قفل حقوق'),
            'period',
            $message,
        );

        $this->assertSame('open', $period->fresh()->status);
        $this->assertSame('closed', $closedPeriod->fresh()->status);
        $this->assertSame('pending', $pendingLeave->fresh()->status);
        $this->assertNull($batch->fresh()->voided_at);
        $this->assertSame('pending', $pendingPunch->fresh()->status);
        $this->assertSame(0, AttendanceDayCorrection::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceImportPreview::withoutGlobalScopes()->count());
        $this->assertTrue(Storage::disk('local')->exists($previewPath));
        $this->assertSame(1, AttendanceImportBatch::withoutGlobalScopes()->count());
        $this->assertSame(4, AttendancePunch::withoutGlobalScopes()->count());
        $this->assertSame(1, AttendanceDay::withoutGlobalScopes()->count());
        $this->assertSame(1, LeaveEntry::withoutGlobalScopes()->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'attendance.imported')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.punch_resolved')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.batch_voided')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.day_corrected')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.import_preview_deleted')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'attendance.period_reopened')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'leave.entry_approved')->count());
    }
}
