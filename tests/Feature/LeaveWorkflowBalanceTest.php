<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveBalanceEntry;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\PayPeriod;
use App\Models\PayrollRun;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Rules\RulePackRegistry;
use App\Services\Time\CalendarSnapshotService;
use App\Services\Time\LeaveBalanceService;
use App\Services\Time\LeaveWorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

/**
 * Dates: 2026-01-03 is a Saturday (Jalali year 1404). Thursday and Friday are
 * the weekend. Entitlement values are synthetic fixtures, not legal values.
 */
class LeaveWorkflowBalanceTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private Company $company;

    private Employee $employee;

    private User $owner;

    private User $hr;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-01-03 09:00:00'));
        $this->seedRoles();

        $this->company = $this->makeCompany();

        foreach (range(0, 6) as $weekday) {
            WorkweekDay::create([
                'company_id' => $this->company->id,
                'weekday' => $weekday,
                'is_working' => $weekday <= 4,
            ]);
        }

        $this->employee = $this->makeEmployee($this->company, ['hire_date' => '2020-01-01']);
        $this->owner = $this->makeUser($this->company, 'owner');
        $this->hr = $this->makeUser($this->company, 'hr');
    }

    public function test_type_toggle_requires_manager_same_company_and_filters_active_types(): void
    {
        $type = $this->makeType(['name_fa' => 'نوع قابل تغییر']);
        $accountant = $this->makeUser($this->company, 'accountant');

        $this->actingAs($accountant)
            ->post("/leave/types/{$type->id}/toggle", ['active' => 0])
            ->assertForbidden();

        $this->actingAs($this->hr)
            ->post("/leave/types/{$type->id}/toggle", ['active' => 0])
            ->assertRedirect('/leave');

        $this->assertFalse(LeaveType::withoutGlobalScopes()->findOrFail($type->id)->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.type_toggled', 'entity_id' => $type->id]);

        $this->actingAs($this->hr)
            ->get('/leave')
            ->assertOk()
            ->assertSee('فعال‌سازی نوع مرخصی')
            ->assertSee('نوع مرخصی فعالی وجود ندارد؛ ابتدا یک نوع مرخصی فعال تعریف کنید.');

        $otherOwner = $this->makeUser($this->makeCompany(), 'owner');

        $this->actingAs($otherOwner)
            ->post("/leave/types/{$type->id}/toggle", ['active' => 1])
            ->assertNotFound();
    }

    public function test_requires_approval_false_auto_approves_entry_and_zero_routes_legacy_pending(): void
    {
        $auto = $this->create($this->makeType(['requires_approval' => false]), '2026-01-03', '2026-01-04');

        $this->assertSame('approved', $auto->status);
        $this->assertSame($this->hr->id, $auto->decided_by);
        $this->assertNotNull($auto->decided_at);
        $this->assertSame(-200, $this->balance());
        $this->assertDatabaseHas('audit_logs', ['action' => 'leave.entry_approved', 'entity_id' => $auto->id]);

        $pending = $this->create($this->makeType(), '2026-01-05', '2026-01-05');

        $this->assertSame('pending', $pending->status);
        $this->assertSame(-200, $this->balance());
    }

    public function test_inactive_type_rejected_on_create_and_update(): void
    {
        $inactive = $this->makeType(['is_active' => false]);
        $entry = $this->create($this->makeType(), '2026-01-03', '2026-01-03');

        $this->assertInvalid(fn () => $this->create($inactive, '2026-01-05', '2026-01-05'), 'leave_type_id');
        $this->assertInvalid(fn () => $this->workflow()->updateEntry($entry, [
            'leave_type_id' => $inactive->id,
            'starts_on' => '2026-01-03',
            'ends_on' => '2026-01-03',
        ], $this->hr), 'leave_type_id');
    }

    public function test_working_day_aware_overlap_allows_nonworking_adjacency_and_db_unique_blocks_race(): void
    {
        $type = $this->makeType();

        // Wed-Fri claims Wednesday only; Thu-Sat claims Saturday only.
        $first = $this->create($type, '2026-01-07', '2026-01-09');
        $this->create($type, '2026-01-08', '2026-01-10');

        $this->assertInvalid(fn () => $this->create($type, '2026-01-07', '2026-01-07'), 'starts_on');
        $this->assertSame(2, LeaveEntry::withoutGlobalScopes()->count());

        $this->expectException(UniqueConstraintViolationException::class);

        DB::table('leave_entry_working_days')->insert([
            'company_id' => $this->company->id,
            'employee_id' => $this->employee->id,
            'leave_entry_id' => $first->id,
            'work_date' => '2026-01-07',
        ]);
    }

    public function test_closed_period_and_locked_payroll_guard_blocks_leave_writes(): void
    {
        $type = $this->makeType();
        $entry = $this->create($type, '2026-01-03', '2026-01-03');
        $period = PayPeriod::factory()->create([
            'company_id' => $this->company->id,
            'year_jalali' => 1404,
            'month_jalali' => 10,
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-20',
            'status' => 'closed',
        ]);

        $this->assertInvalid(fn () => $this->create($type, '2026-01-05', '2026-01-05'), 'ends_on');
        $this->assertInvalid(fn () => $this->workflow()->decide($entry, 'approve', $this->owner), 'ends_on');
        $this->assertInvalid(fn () => $this->workflow()->cancel($entry, $this->hr), 'ends_on');

        $period->forceFill(['status' => 'open'])->save();
        PayrollRun::factory()->locked()->create([
            'company_id' => $this->company->id,
            'pay_period_id' => $period->id,
        ]);

        $this->assertInvalid(fn () => $this->create($type, '2026-01-05', '2026-01-05'), 'period');
        $this->assertSame(1, LeaveEntry::withoutGlobalScopes()->count());
        $this->assertSame('pending', $entry->fresh()->status);
    }

    public function test_cancel_approved_entry_reverses_ledger_and_keeps_reason_audit(): void
    {
        $type = $this->makeType();
        $entry = $this->create($type, '2026-01-03', '2026-01-04');
        $this->workflow()->decide($entry, 'approve', $this->owner);
        $this->assertSame(-200, $this->balance());

        $this->workflow()->cancel($entry, $this->hr, '  لغو آزمایشی  ');

        $this->assertSame(0, $this->balance());
        $this->assertSame(0, DB::table('leave_entry_working_days')->count());
        $this->assertDatabaseHas('leave_balance_entries', [
            'leave_entry_id' => $entry->id,
            'entry_type' => 'reversal',
            'days_x100' => 200,
            'reason' => 'لغو آزمایشی',
        ]);
        $this->assertSame(
            'لغو آزمایشی',
            AuditLog::withoutGlobalScopes()->where('action', 'leave.entry_cancelled')->firstOrFail()->reason,
        );
    }

    public function test_ledger_is_append_only_idempotent_and_company_scoped(): void
    {
        $first = $this->append(150, 'probe:1');
        $second = $this->append(900, 'probe:1');

        $this->assertSame($first->id, $second->id);
        $this->assertSame(150, $this->balance());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'leave.balance_appended')->count());

        foreach (['save', 'delete'] as $operation) {
            try {
                $row = LeaveBalanceEntry::withoutGlobalScopes()->findOrFail($first->id);
                $row->days_x100 = 1;
                $row->{$operation}();
                $this->fail("Ledger {$operation} must be refused.");
            } catch (LogicException) {
                $this->assertSame(150, $this->balance());
            }
        }

        $this->actingAs($this->makeUser($this->makeCompany(), 'owner'));
        $this->assertSame(0, LeaveBalanceEntry::query()->count());
    }

    public function test_accrual_fails_closed_without_approved_synthetic_rule_pack_and_creates_per_employee(): void
    {
        $missing = $this->balances()->accrueAnnual($this->company, 1404, $this->hr);

        $this->assertSame('rule_pack_incomplete', $missing['reason']);
        $this->assertSame(0, LeaveBalanceEntry::withoutGlobalScopes()->count());

        $this->makeEmployee($this->company);
        $this->makeEmployee($this->company, ['status' => 'terminated']);
        $this->makePack(3);

        $created = $this->balances()->accrueAnnual($this->company, 1404, $this->hr);
        $repeated = $this->balances()->accrueAnnual($this->company, 1404, $this->hr);

        $this->assertSame(['created' => 2, 'existing' => 0, 'employees' => 2], $created);
        $this->assertSame(['created' => 0, 'existing' => 2, 'employees' => 2], $repeated);
        $this->assertSame(300, $this->balance());
    }

    public function test_accrual_rejects_invalid_rule_value_and_manual_adjust_validates_reason_days(): void
    {
        $this->makePack(400);

        $this->assertInvalid(fn () => $this->balances()->accrueAnnual($this->company, 1404, $this->hr), 'rule_pack');
        $this->assertInvalid(fn () => $this->balances()->adjust($this->company, $this->employee, null, 100, 'x', $this->hr), 'reason');
        $this->assertInvalid(fn () => $this->balances()->adjust($this->company, $this->employee, null, 0, 'دلیل آزمایشی', $this->hr), 'days');
        $this->assertInvalid(fn () => $this->balances()->adjust($this->company, $this->employee, null, 36601, 'دلیل آزمایشی', $this->hr), 'days');

        $this->actingAs($this->hr)
            ->post('/leave/balances/adjust', ['employee_id' => $this->employee->id, 'days_x100' => 0])
            ->assertSessionHasErrors(['days_x100', 'reason']);

        $this->assertSame(0, LeaveBalanceEntry::withoutGlobalScopes()->count());
    }

    public function test_approve_usage_checks_accrual_balance_and_allows_without_pack(): void
    {
        $type = $this->makeType();

        $unbacked = $this->create($type, '2026-01-03', '2026-01-03');
        $this->workflow()->decide($unbacked, 'approve', $this->owner);
        $this->assertSame(-100, $this->balance());

        $this->makePack(2);
        $this->balances()->accrueAnnual($this->company, 1404, $this->hr);

        $tooLong = $this->create($type, '2026-01-04', '2026-01-05');
        $this->assertInvalid(fn () => $this->workflow()->decide($tooLong, 'approve', $this->owner), 'status');

        $this->assertSame('pending', $tooLong->fresh()->status);
        $this->assertSame(100, $this->balance());
    }

    public function test_hr_can_manage_balances_accountant_denied_and_other_company_404(): void
    {
        $accountant = $this->makeUser($this->company, 'accountant');
        $payload = ['employee_id' => $this->employee->id, 'days_x100' => 150, 'reason' => 'دلیل آزمایشی'];

        $this->actingAs($accountant)->post('/leave/balances/adjust', $payload)->assertForbidden();
        $this->actingAs($accountant)->post('/leave/balances/accrue', ['jalali_year' => 1404])->assertForbidden();
        $this->actingAs($this->hr)->post('/leave/balances/adjust', $payload)->assertRedirect('/leave');
        $this->assertSame(150, $this->balance());

        $otherCompany = $this->makeCompany();
        $otherOwner = $this->makeUser($otherCompany, 'owner');

        $this->actingAs($otherOwner)
            ->post('/leave/balances/adjust', $payload)
            ->assertSessionHasErrors('employee_id');

        // A foreign leave type is hidden by the company scope.
        $type = $this->makeType();

        $this->actingAs($otherOwner)
            ->post("/leave/types/{$type->id}/toggle", ['active' => 0])
            ->assertNotFound();
    }

    public function test_decision_and_cancel_permissions_and_validation_messages(): void
    {
        $entry = $this->create($this->makeType(), '2026-01-03', '2026-01-03');

        foreach ([
            fn () => $this->workflow()->decide($entry, 'approve', $this->hr),
            fn () => $this->workflow()->cancel($entry, $this->makeUser($this->company, 'accountant')),
            fn () => $this->workflow()->createSelfEntry($this->company, [], $this->hr),
        ] as $denied) {
            try {
                $denied();
                $this->fail('The action must be denied.');
            } catch (AuthorizationException) {
                $this->assertSame('pending', $entry->fresh()->status);
            }
        }

        $this->actingAs($this->owner)
            ->post("/leave/entries/{$entry->id}/approve", ['reason' => str_repeat('a', 501)])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->owner)
            ->post("/leave/entries/{$entry->id}/reject", ['reason' => 'یادداشت آزمایشی'])
            ->assertRedirect('/leave');

        $this->assertSame(
            'یادداشت آزمایشی',
            AuditLog::withoutGlobalScopes()->where('action', 'leave.entry_rejected')->firstOrFail()->reason,
        );
        $this->assertSame(0, DB::table('leave_entry_working_days')->count());
    }

    public function test_leave_audits_redacted_and_calendar_coupling_status_visible_to_attendance(): void
    {
        $entry = $this->create($this->makeType(), '2026-01-03', '2026-01-04');
        $this->workflow()->decide($entry, 'approve', $this->owner);

        $period = PayPeriod::factory()->create([
            'company_id' => $this->company->id,
            'year_jalali' => 1404,
            'month_jalali' => 10,
            'start_date' => '2026-01-01',
            'end_date' => '2026-01-20',
            'status' => 'open',
        ]);

        $this->assertSame(
            ['2026-01-03', '2026-01-04'],
            app(CalendarSnapshotService::class)->approvedLeaveDatesForPeriod($period, $this->employee->id),
        );

        $payloads = AuditLog::withoutGlobalScopes()
            ->where('action', 'like', 'leave.%')
            ->get()
            ->map(fn (AuditLog $log) => json_encode([$log->before_json, $log->after_json]))
            ->implode('');

        foreach (['national_id', 'bank_', 'salary', 'first_name', 'email'] as $key) {
            $this->assertStringNotContainsString($key, $payloads);
        }
    }

    public function test_http_leave_routes_nav_view_balances_and_workflow_are_wired(): void
    {
        $type = $this->makeType(['name_fa' => 'مرخصی سیم‌کشی']);
        $this->makePack(5);

        $this->actingAs($this->hr)->post('/leave/entries', [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $type->id,
            'starts_on' => '2026-01-03',
            'ends_on' => '2026-01-04',
        ])->assertRedirect('/leave');

        $entry = LeaveEntry::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($this->owner)->post("/leave/entries/{$entry->id}/approve")->assertRedirect('/leave');
        $this->actingAs($this->hr)->post('/leave/balances/accrue', ['jalali_year' => '۱۴۰۴'])->assertRedirect('/leave');
        $this->actingAs($this->hr)->post('/leave/balances/adjust', [
            'employee_id' => $this->employee->id,
            'days_x100' => 150,
            'reason' => 'اصلاح آزمایشی',
        ])->assertRedirect('/leave');
        $this->actingAs($this->hr)->post("/leave/entries/{$entry->id}/cancel")->assertRedirect('/leave');

        // Usage -2, accrual +5, adjustment +1.5, reversal +2.
        $this->assertSame(650, $this->balance());

        $this->actingAs($this->hr)
            ->get('/leave')
            ->assertOk()
            ->assertSee('title="مرخصی‌ها"', false)
            ->assertSee('ماندهٔ مرخصی کارکنان')
            ->assertSee('ثبت ماندهٔ سالانه')
            ->assertSee('ثبت اصلاح مانده')
            ->assertSee('۶.۵۰');
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeType(array $overrides = []): LeaveType
    {
        return LeaveType::create(array_merge([
            'company_id' => $this->company->id,
            'name_fa' => 'مرخصی آزمایشی',
            'code' => 'leave-'.Str::lower(Str::random(8)),
            'paid_status' => 'unspecified',
            'requires_approval' => true,
            'is_active' => true,
        ], $overrides));
    }

    private function create(LeaveType $type, string $from, string $to): LeaveEntry
    {
        return $this->workflow()->createEntry($this->company, [
            'employee_id' => $this->employee->id,
            'leave_type_id' => $type->id,
            'starts_on' => $from,
            'ends_on' => $to,
        ], $this->hr);
    }

    private function append(int $daysX100, string $key): LeaveBalanceEntry
    {
        return $this->balances()->append(
            $this->company, $this->employee, null, 'adjustment', $daysX100, $key, null, null, null, $this->hr,
        );
    }

    private function balance(): int
    {
        return $this->balances()->balanceDaysX100($this->company, $this->employee);
    }

    private function workflow(): LeaveWorkflowService
    {
        return app(LeaveWorkflowService::class);
    }

    private function balances(): LeaveBalanceService
    {
        return app(LeaveBalanceService::class);
    }

    private function makePack(int $annualDays): void
    {
        $registry = app(RulePackRegistry::class);

        $registry->activateSynthetic($registry->create([
            'company_id' => null,
            'code' => 'synthetic.leave.'.Str::lower(Str::random(8)),
            'title_fa' => 'بستهٔ قواعد ساختگی مرخصی',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ], [
            ['key' => LeaveBalanceService::ENTITLEMENT_KEY, 'value_type' => 'int', 'value_int' => $annualDays],
        ]));
    }

    private function assertInvalid(callable $action, string $key): void
    {
        try {
            $action();
            $this->fail("Expected a validation error for [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());
        }
    }
}
