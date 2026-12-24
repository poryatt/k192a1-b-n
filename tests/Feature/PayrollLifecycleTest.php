<?php

namespace Tests\Feature;

use App\Exceptions\Payroll\InvalidPayrollTransition;
use App\Exceptions\Payroll\LockedPayrollRunImmutable;
use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PreflightService;
use App\Services\Rules\RulePackRegistry;
use App\Services\Time\CalendarSnapshotService;
use App\Services\Time\PayPeriodService;
use App\Support\Audit\AuditMap;
use App\Support\Jalali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PayrollLifecycleTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * Synthetic option catalogue stored in the rule pack only. None of these
     * values or references represent a real legal rule.
     *
     * @return list<array<string, mixed>>
     */
    private function syntheticOptions(): array
    {
        return [
            [
                'group' => 'housing_basis',
                'code' => 'synthetic-housing-b',
                'label_fa' => 'گزینهٔ آزمایشی مسکن ب',
                'source_reference' => 'مرجع آزمایشی ب',
                'rial_impact_rial' => 0,
                'amount_rial' => 0,
                'requires_custom_rial' => true,
            ],
            [
                'group' => 'list_total_basis',
                'code' => 'synthetic-total-b',
                'label_fa' => 'گزینهٔ آزمایشی کل بیمه ب',
                'source_reference' => 'مرجع آزمایشی کل بیمه ب',
                'rial_impact_rial' => 50000,
                'percent' => 9,
            ],
            [
                'group' => 'rounding_policy',
                'code' => 'synthetic-round-b',
                'label_fa' => 'گزینهٔ آزمایشی گردکردن ب',
                'source_reference' => 'مرجع آزمایشی گردکردن ب',
                'rial_impact_rial' => 2000,
            ],
            [
                'group' => 'housing_basis',
                'code' => 'synthetic-housing-a',
                'label_fa' => 'گزینهٔ آزمایشی مسکن الف',
                'source_reference' => 'مرجع آزمایشی الف',
                'rial_impact_rial' => 125000,
                'amount_rial' => 125000,
                'requires_custom_rial' => false,
            ],
            [
                'group' => 'list_total_basis',
                'code' => 'synthetic-total-a',
                'label_fa' => 'گزینهٔ آزمایشی کل بیمه الف',
                'source_reference' => 'مرجع آزمایشی کل بیمه الف',
                'rial_impact_rial' => 25000,
                'percent' => 7,
            ],
            [
                'group' => 'rounding_policy',
                'code' => 'synthetic-round-a',
                'label_fa' => 'گزینهٔ آزمایشی گردکردن الف',
                'source_reference' => 'مرجع آزمایشی گردکردن الف',
                'rial_impact_rial' => 1000,
            ],
        ];
    }

    private function validateMessage(callable $callback, string $key): string
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors(), "Missing validation key [{$key}].");

            return (string) ($exception->errors()[$key][0] ?? '');
        }

        $this->fail("Expected ValidationException for key [{$key}] was not thrown.");
    }

    private function authorizationMessage(callable $callback, string $expected): void
    {
        try {
            $callback();
        } catch (AuthorizationException $exception) {
            $this->assertSame($expected, $exception->getMessage());

            return;
        }

        $this->fail('Expected AuthorizationException was not thrown.');
    }

    private function invalidTransition(callable $callback, string $from, string $to): void
    {
        try {
            $callback();
        } catch (InvalidPayrollTransition $exception) {
            $this->assertSame(
                "تغییر وضعیت دورهٔ حقوق از «{$from}» به «{$to}» مجاز نیست.",
                $exception->getMessage(),
            );

            return;
        }

        $this->fail("Expected InvalidPayrollTransition from [{$from}] to [{$to}] was not thrown.");
    }

    private function assertImmutable(callable $callback): void
    {
        try {
            $callback();
        } catch (LockedPayrollRunImmutable $exception) {
            $this->assertStringContainsString('قفل', $exception->getMessage());

            return;
        }

        $this->fail('Expected LockedPayrollRunImmutable was not thrown.');
    }

    private function makeCalendarCompany(array $attributes = []): Company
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeSyntheticPack(array $overrides = []): RulePack
    {
        $registry = app(RulePackRegistry::class);

        $draft = $registry->create(array_merge([
            'company_id' => null,
            'code' => 'synthetic.lifecycle.'.Str::lower(Str::random(10)),
            'title_fa' => 'بستهٔ قواعد آزمایشی چرخهٔ حقوق',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ], $overrides), [
            [
                'key' => 'basis.options',
                'value_type' => 'json',
                'value_text' => json_encode(
                    $this->syntheticOptions(),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ),
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ]);

        return $registry->activateSynthetic($draft);
    }

    private function makePeriod(
        Company $company,
        string $status = 'closed',
        int $year = 1405,
        int $month = 9,
    ): PayPeriod {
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

    /**
     * @param  array<string, mixed>  $employeeOverrides
     * @param  array<string, mixed>  $contractOverrides
     * @return array{0: Employee, 1: Contract}
     */
    private function makeEmployeeContract(
        Company $company,
        array $employeeOverrides = [],
        array $contractOverrides = [],
    ): array {
        $employee = Employee::factory()->withBankDetails()->create(array_merge([
            'company_id' => $company->id,
            'hire_date' => '2020-01-01',
            'status' => 'active',
        ], $employeeOverrides));

        $contract = Contract::factory()->create(array_merge([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_no' => 'CT-SYN-'.Str::upper(Str::random(8)),
            'start_date' => '2020-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
        ], $contractOverrides));

        return [$employee, $contract];
    }

    private function makeAttendanceDay(
        Employee $employee,
        PayPeriod $period,
        string $status = 'complete',
        ?string $date = null,
    ): AttendanceDay {
        $day = $date ?? $period->start_date->toDateString();

        return AttendanceDay::withoutGlobalScopes()->create([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'work_date' => $day,
            'first_in_at' => $day.' 08:00:00',
            'last_out_at' => $status === 'complete' ? $day.' 17:00:00' : null,
            'punch_count' => $status === 'complete' ? 2 : 1,
            'status' => $status,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function confirmData(array $overrides = []): array
    {
        return array_merge([
            'housing_basis' => 'synthetic-housing-a',
            'list_total_basis' => 'synthetic-total-a',
            'rounding_policy' => 'synthetic-round-a',
            'pending_bonus_decision' => 'exclude',
        ], $overrides);
    }

    private function confirmBasis(
        Company $company,
        PayPeriod $period,
        User $actor,
        array $overrides = [],
    ): PayrollBasisConfirmation {
        return app(BasisService::class)->confirm($company, $period, $this->confirmData($overrides), $actor);
    }

    /**
     * @param  array<string, mixed>  $employeeOverrides
     * @param  array<string, mixed>  $contractOverrides
     * @return array{
     *     company: Company,
     *     pack: RulePack,
     *     period: PayPeriod,
     *     employee: Employee,
     *     contract: Contract,
     *     owner: User,
     *     accountant: User,
     *     basis: PayrollBasisConfirmation|null
     * }
     */
    private function readyContext(
        array $employeeOverrides = [],
        array $contractOverrides = [],
        bool $confirm = true,
    ): array {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack(['company_id' => $company->id]);
        $period = $this->makePeriod($company, 'closed');
        [$employee, $contract] = $this->makeEmployeeContract($company, $employeeOverrides, $contractOverrides);
        $this->makeAttendanceDay($employee, $period);
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $basis = $confirm ? $this->confirmBasis($company, $period, $accountant) : null;

        return [
            'company' => $company,
            'pack' => $pack,
            'period' => $period,
            'employee' => $employee,
            'contract' => $contract,
            'owner' => $owner,
            'accountant' => $accountant,
            'basis' => $basis,
        ];
    }

    private function grantPayrollApprove(User $user): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permission = Permission::findOrCreate('payroll.approve', 'web');

        if (! $user->hasPermissionTo($permission)) {
            $user->givePermissionTo($permission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->refresh();
    }

    private function acknowledgeWarning(PayrollRun $run, User $actor): PayrollPreflightIssue
    {
        /** @var PayrollPreflightIssue $issue */
        $issue = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->where('code', 'rule_pack.synthetic')
            ->whereNull('resolved_at')
            ->sole();

        return app(PreflightService::class)->acknowledgeWarning($issue, $actor, 'دلیل آزمایشی تأیید هشدار');
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function advanceToCalculated(array $context): PayrollRun
    {
        $runs = app(PayrollRunService::class);
        $run = $runs->create($context['company'], $context['period'], $context['accountant']);

        return $runs->calculate($run, $context['accountant'], 1);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function advanceToReviewed(array $context): PayrollRun
    {
        $calculated = $this->advanceToCalculated($context);

        return app(PayrollRunService::class)->review($calculated, $context['accountant'], 2);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function advanceToApproved(array $context): PayrollRun
    {
        $this->grantPayrollApprove($context['owner']);
        $reviewed = $this->advanceToReviewed($context);
        $this->acknowledgeWarning($reviewed, $context['accountant']);

        return app(PayrollRunService::class)->approve($reviewed, $context['owner'], 3);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    private function advanceToLocked(array $context): PayrollRun
    {
        $approved = $this->advanceToApproved($context);

        return app(PayrollRunService::class)->lock($approved, $context['owner'], 4);
    }

    public function test_create_requires_closed_period_and_payroll_manage(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack(['company_id' => $company->id]);
        $openPeriod = $this->makePeriod($company, 'open');
        $closedPeriod = $this->makePeriod($company, 'closed', 1405, 10);
        $accountant = $this->makeUser($company, 'accountant');
        $hr = $this->makeUser($company, 'hr');
        $otherCompany = $this->makeCalendarCompany();
        $otherOwner = $this->makeUser($otherCompany, 'owner');
        $runs = app(PayrollRunService::class);

        $openMessage = $this->validateMessage(
            fn () => $runs->create($company, $openPeriod, $accountant),
            'period',
        );
        $this->assertSame('دورهٔ حقوق فقط برای دورهٔ کارکرد بسته‌شده قابل ایجاد است.', $openMessage);
        $this->assertSame(0, PayrollRun::withoutGlobalScopes()->count());

        $this->authorizationMessage(
            fn () => $runs->create($company, $closedPeriod, $hr),
            'اجازهٔ مدیریت دورهٔ حقوق را ندارید.',
        );
        $this->authorizationMessage(
            fn () => $runs->create($company, $closedPeriod, $otherOwner),
            'اجازهٔ مدیریت دورهٔ حقوق را ندارید.',
        );
        $this->assertSame(0, PayrollRun::withoutGlobalScopes()->count());

        $created = $runs->create($company, $closedPeriod, $accountant);

        $this->assertSame('draft', $created->status);
        $this->assertSame(1, $created->run_no);
        $this->assertSame(1, $created->version);
        $this->assertSame(
            hash('sha256', $company->id.'|'.$closedPeriod->id),
            $created->active_key,
        );
        $this->assertTrue($created->is_synthetic);
        $this->assertSame($pack->id, $created->rule_pack_id);
        $this->assertNull($created->checksum);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_created')->sole();
        $this->assertSame(PayrollRun::class, $audit->entity_type);
        $this->assertSame($created->id, $audit->entity_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertNull($audit->before_json);
        $this->assertSame([
            'run_id' => $created->id,
            'pay_period_id' => $closedPeriod->id,
            'run_no' => 1,
            'version' => 1,
            'status' => 'draft',
            'rule_pack_id' => $pack->id,
            'supersedes_run_id' => null,
        ], $audit->after_json);
    }

    public function test_single_active_run_is_enforced_by_unique_active_key_and_persian_error(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack(['company_id' => $company->id]);
        $period = $this->makePeriod($company, 'closed');
        $accountant = $this->makeUser($company, 'accountant');
        $runs = app(PayrollRunService::class);

        $first = $runs->create($company, $period, $accountant);
        $expectedKey = hash('sha256', $company->id.'|'.$period->id);
        $this->assertSame($expectedKey, $first->active_key);

        $message = $this->validateMessage(
            fn () => $runs->create($company, $period, $accountant),
            'period',
        );
        $this->assertSame('برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.', $message);
        $this->assertSame(1, PayrollRun::withoutGlobalScopes()->count());

        $now = now()->toDateTimeString();

        $duplicateActiveCaught = null;

        try {
            DB::table('payroll_runs')->insert([
                'company_id' => $company->id,
                'pay_period_id' => $period->id,
                'run_no' => 2,
                'version' => 1,
                'rule_pack_id' => $pack->id,
                'status' => 'draft',
                'is_synthetic' => 1,
                'active_key' => $first->active_key,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $exception) {
            $duplicateActiveCaught = $exception;
        }

        $this->assertInstanceOf(QueryException::class, $duplicateActiveCaught);
        $this->assertSame(1, PayrollRun::withoutGlobalScopes()->count());

        $duplicateRunNoCaught = null;

        try {
            DB::table('payroll_runs')->insert([
                'company_id' => $company->id,
                'pay_period_id' => $period->id,
                'run_no' => 1,
                'version' => 1,
                'rule_pack_id' => $pack->id,
                'status' => 'draft',
                'is_synthetic' => 1,
                'active_key' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $exception) {
            $duplicateRunNoCaught = $exception;
        }

        $this->assertInstanceOf(QueryException::class, $duplicateRunNoCaught);
        $this->assertSame(1, PayrollRun::withoutGlobalScopes()->count());
    }

    public function test_calculate_requires_preflight_pass_and_confirmed_basis(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack(['company_id' => $company->id]);
        $period = $this->makePeriod($company, 'closed');
        [$employee] = $this->makeEmployeeContract($company);
        $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $this->confirmBasis($company, $period, $accountant);
        $runs = app(PayrollRunService::class);

        $run = $runs->create($company, $period, $accountant);

        $preflightMessage = $this->validateMessage(
            fn () => $runs->calculate($run, $accountant, 1),
            'preflight',
        );
        $this->assertSame(
            'محاسبهٔ حقوق تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.',
            $preflightMessage,
        );

        $run->refresh();
        $this->assertSame('preflight_failed', $run->status);
        $this->assertSame(1, $run->version);
        $this->assertNull($run->checksum);
        $this->assertNull($run->calculated_at);
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()->count());
        $this->assertSame(0, PayrollItemLine::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll_preflight.evaluated')->count());

        $issue = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->where('code', 'employee.no_attendance')
            ->whereNull('resolved_at')
            ->sole();
        $this->assertSame('error', $issue->severity);

        $this->makeAttendanceDay($employee, $period);

        $calculated = $runs->calculate($run, $accountant, 1);
        $this->assertSame('calculated', $calculated->status);
        $this->assertSame(2, $calculated->version);
        $this->assertNotNull($calculated->calculated_at);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $calculated->checksum);
        $this->assertSame(1, PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $calculated->id)->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());

        $this->assertNotNull($pack);

        $unconfirmed = $this->readyContext(confirm: false);
        $unconfirmedRun = $runs->create(
            $unconfirmed['company'],
            $unconfirmed['period'],
            $unconfirmed['accountant'],
        );

        $basisMessage = $this->validateMessage(
            fn () => app(PayrollCalculationService::class)->calculate(
                $unconfirmedRun,
                $unconfirmed['accountant'],
            ),
            'basis',
        );
        $this->assertSame('تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.', $basisMessage);
        $this->assertSame('draft', $unconfirmedRun->fresh()->status);
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $unconfirmedRun->id)
            ->count());
    }

    public function test_lifecycle_draft_to_calculated_reviewed_approved_locked_with_audits(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $runs = app(PayrollRunService::class);
        $this->grantPayrollApprove($owner);

        $draft = $runs->create($company, $period, $accountant);
        $this->assertSame('draft', $draft->status);
        $this->assertSame(1, $draft->version);

        $calculated = $runs->calculate($draft, $accountant, 1);
        $this->assertSame('calculated', $calculated->status);
        $this->assertSame(2, $calculated->version);
        $this->assertNotNull($calculated->calculated_at);
        $this->assertNull($calculated->reviewed_at);
        $this->assertNull($calculated->approved_at);
        $this->assertNull($calculated->locked_at);

        $reviewed = $runs->review($calculated, $accountant, 2);
        $this->assertSame('reviewed', $reviewed->status);
        $this->assertSame(3, $reviewed->version);
        $this->assertSame($accountant->id, $reviewed->reviewed_by);
        $this->assertNotNull($reviewed->reviewed_at);

        $this->acknowledgeWarning($reviewed, $accountant);

        $approved = $runs->approve($reviewed, $owner, 3);
        $this->assertSame('approved', $approved->status);
        $this->assertSame(4, $approved->version);
        $this->assertSame($owner->id, $approved->approved_by);
        $this->assertNotNull($approved->approved_at);
        $this->assertSame($calculated->checksum, $approved->checksum);

        $locked = $runs->lock($approved, $owner, 4);
        $this->assertSame('locked', $locked->status);
        $this->assertSame(5, $locked->version);
        $this->assertNotNull($locked->locked_at);
        $this->assertSame($calculated->checksum, $locked->checksum);
        $this->assertTrue($locked->is_synthetic);
        $this->assertSame(
            hash('sha256', $company->id.'|'.$period->id),
            $locked->active_key,
        );
        $this->assertSame('closed', $period->fresh()->status);
        $this->assertSame(1, PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $locked->id)->count());

        $actions = AuditLog::withoutGlobalScopes()
            ->where('action', 'like', 'payroll.run_%')
            ->orderBy('id')
            ->pluck('action')
            ->all();
        $this->assertSame([
            'payroll.run_created',
            'payroll.run_calculated',
            'payroll.run_reviewed',
            'payroll.run_approved',
            'payroll.run_locked',
        ], $actions);

        $lockedAudit = AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_locked')->sole();
        $this->assertSame([
            'run_id' => $locked->id,
            'version' => 5,
            'status' => 'locked',
            'locked_at' => $locked->locked_at->toDateTimeString(),
            'checksum' => $calculated->checksum,
        ], $lockedAudit->after_json);
    }

    public function test_approve_requires_owner_permission_and_no_unacknowledged_warning(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $reviewed = $this->advanceToReviewed($context);
        $runs = app(PayrollRunService::class);

        $hr = $this->makeUser($company, 'hr');

        // S09's additive PayrollRunPermissionsSeeder grants payroll.approve to
        // the owner role. Revoke it here to keep asserting that an owner
        // without the owner-only permission cannot approve; grantPayrollApprove()
        // below restores it directly on this user.
        $ownerRole = Role::findByName('owner', 'web');
        $approvePermission = Permission::findOrCreate('payroll.approve', 'web');

        if ($ownerRole->hasPermissionTo($approvePermission)) {
            $ownerRole->revokePermissionTo($approvePermission);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $owner->refresh();

        foreach ([$accountant, $hr, $owner] as $unauthorized) {
            $this->authorizationMessage(
                fn () => $runs->approve($reviewed, $unauthorized, 3),
                'فقط مالک شرکت می‌تواند دورهٔ حقوق را تأیید یا قفل کند.',
            );
        }

        $this->assertSame('reviewed', $reviewed->fresh()->status);
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_approved')->count());

        $this->grantPayrollApprove($owner);

        $preflightMessage = $this->validateMessage(
            fn () => $runs->approve($reviewed, $owner, 3),
            'preflight',
        );
        $this->assertSame(
            'پیش‌بررسی این دورهٔ حقوق هنوز خطا یا هشدار تأییدنشده دارد.',
            $preflightMessage,
        );

        $reviewed->refresh();
        $this->assertSame('reviewed', $reviewed->status);
        $this->assertSame(3, $reviewed->version);
        $this->assertNull($reviewed->approved_by);
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_approved')->count());

        $warning = $this->acknowledgeWarning($reviewed, $accountant);
        $this->assertNotNull($warning->acknowledged_at);
        $this->assertSame($accountant->id, $warning->acknowledged_by);

        $approved = $runs->approve($reviewed, $owner, 3);
        $this->assertSame('approved', $approved->status);
        $this->assertSame(4, $approved->version);
        $this->assertSame($owner->id, $approved->approved_by);
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_approved')->count());

        $this->authorizationMessage(
            fn () => $runs->lock($approved, $accountant, 4),
            'فقط مالک شرکت می‌تواند دورهٔ حقوق را تأیید یا قفل کند.',
        );
    }

    public function test_lock_rechecks_checksum_and_period_closed(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $owner = $context['owner'];
        $approved = $this->advanceToApproved($context);
        $runs = app(PayrollRunService::class);

        DB::table('pay_periods')->where('id', $period->id)->update(['status' => 'open']);
        $period->refresh();

        $periodMessage = $this->validateMessage(
            fn () => $runs->lock($approved, $owner, 4),
            'period',
        );
        $this->assertSame('دورهٔ حقوق فقط برای دورهٔ کارکرد بسته‌شده قابل ایجاد است.', $periodMessage);
        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame(4, $approved->fresh()->version);

        DB::table('pay_periods')->where('id', $period->id)->update(['status' => 'closed']);
        $period->refresh();

        $originalRunChecksum = (string) $approved->checksum;

        DB::table('payroll_runs')
            ->where('id', $approved->id)
            ->update(['checksum' => str_repeat('f', 64)]);
        $approved->refresh();

        $checksumMessage = $this->validateMessage(
            fn () => $runs->lock($approved, $owner, 4),
            'run',
        );
        $this->assertSame('اثر انگشت دورهٔ حقوق با محتوا هم‌خوانی ندارد.', $checksumMessage);
        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertNull($approved->fresh()->locked_at);

        DB::table('payroll_runs')
            ->where('id', $approved->id)
            ->update(['checksum' => $originalRunChecksum]);
        $approved->refresh();

        $item = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $approved->id)
            ->sole();
        $line = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->firstOrFail();
        $originalLineAmount = (int) $line->amount_rial;

        DB::table('payroll_item_lines')
            ->where('id', $line->id)
            ->update(['amount_rial' => $originalLineAmount + 1]);

        $tamperedContentMessage = $this->validateMessage(
            fn () => $runs->lock($approved, $owner, 4),
            'run',
        );
        $this->assertSame('اثر انگشت دورهٔ حقوق با محتوا هم‌خوانی ندارد.', $tamperedContentMessage);

        DB::table('payroll_item_lines')
            ->where('id', $line->id)
            ->update(['amount_rial' => $originalLineAmount]);
        $approved->refresh();

        $locked = $runs->lock($approved, $owner, 4);
        $this->assertSame('locked', $locked->status);
        $this->assertSame(5, $locked->version);
        $this->assertNotNull($locked->locked_at);
        $this->assertSame($originalRunChecksum, $locked->checksum);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_locked')->sole();
        $this->assertSame('locked', $audit->after_json['status']);
        $this->assertSame(5, $audit->after_json['version']);
        $this->assertSame($originalRunChecksum, $audit->after_json['checksum']);
        $this->assertNotNull($company->id);
    }

    public function test_invalid_transitions_are_rejected_with_exact_message(): void
    {
        $company = $this->makeCalendarCompany();
        $period = $this->makePeriod($company, 'closed');
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $this->grantPayrollApprove($owner);
        $runs = app(PayrollRunService::class);

        $draft = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'status' => 'draft',
        ]);
        $reviewed = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'status' => 'reviewed',
        ]);
        $approved = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'status' => 'approved',
        ]);
        $locked = PayrollRun::factory()->locked()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
        ]);
        $void = PayrollRun::factory()->void()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
        ]);

        $this->invalidTransition(fn () => $runs->review($draft, $accountant), 'draft', 'reviewed');
        $this->invalidTransition(fn () => $runs->approve($draft, $owner), 'draft', 'approved');
        $this->invalidTransition(fn () => $runs->lock($draft, $owner), 'draft', 'locked');
        $this->invalidTransition(fn () => $runs->supersede($draft, $accountant), 'draft', 'superseded');

        $this->invalidTransition(fn () => $runs->calculate($reviewed, $accountant), 'reviewed', 'calculated');
        $this->invalidTransition(fn () => $runs->lock($reviewed, $owner), 'reviewed', 'locked');
        $this->invalidTransition(fn () => $runs->review($reviewed, $accountant), 'reviewed', 'reviewed');

        $this->invalidTransition(fn () => $runs->calculate($approved, $accountant), 'approved', 'calculated');
        $this->invalidTransition(fn () => $runs->review($approved, $accountant), 'approved', 'reviewed');
        $this->invalidTransition(fn () => $runs->void($approved, 'دلیل آزمایشی', $accountant), 'approved', 'void');
        $this->invalidTransition(fn () => $runs->supersede($approved, $accountant), 'approved', 'superseded');

        $this->invalidTransition(fn () => $runs->void($locked, 'دلیل آزمایشی', $accountant), 'locked', 'void');
        $this->invalidTransition(fn () => $runs->void($void, 'دلیل آزمایشی', $accountant), 'void', 'void');

        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame('reviewed', $reviewed->fresh()->status);
        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame('locked', $locked->fresh()->status);
        $this->assertSame('void', $void->fresh()->status);
        $this->assertSame(0, AuditLog::withoutGlobalScopes()
            ->whereIn('action', [
                'payroll.run_calculated',
                'payroll.run_reviewed',
                'payroll.run_approved',
                'payroll.run_locked',
                'payroll.run_voided',
                'payroll.run_superseded',
            ])
            ->count());
    }

    public function test_approved_locked_and_void_rows_are_immutable_including_model_updates(): void
    {
        $context = $this->readyContext();
        $approved = $this->advanceToApproved($context);
        $item = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $approved->id)
            ->sole();
        $line = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->firstOrFail();

        $this->assertImmutable(function () use ($approved): void {
            $approved->status = 'reviewed';
            $approved->save();
        });
        $this->assertImmutable(function () use ($approved): void {
            $approved->checksum = str_repeat('a', 64);
            $approved->save();
        });
        $this->assertImmutable(fn () => $approved->delete());
        $this->assertImmutable(function () use ($item): void {
            $item->gross_rial = 1;
            $item->save();
        });
        $this->assertImmutable(fn () => $item->delete());
        $this->assertImmutable(function () use ($line): void {
            $line->amount_rial = (int) $line->amount_rial + 1;
            $line->save();
        });
        $this->assertImmutable(fn () => $line->delete());
        $this->assertImmutable(function () use ($item): void {
            $newLine = new PayrollItemLine([
                'payroll_item_id' => $item->id,
                'rule_key' => 'earning.synthetic-add',
                'category' => 'earning',
                'amount_rial' => 1,
                'basis' => [],
                'rule_value_id' => null,
                'sort_order' => 99,
            ]);
            $newLine->save();
        });

        $locked = app(PayrollRunService::class)->lock($approved, $context['owner'], 4);
        $item->refresh();
        $line->refresh();

        $this->assertImmutable(function () use ($locked): void {
            $locked->checksum = str_repeat('b', 64);
            $locked->save();
        });
        $this->assertImmutable(function () use ($locked): void {
            $locked->status = 'approved';
            $locked->save();
        });
        $this->assertImmutable(function () use ($locked): void {
            $locked->active_key = 'synthetic-invalid-active-key';
            $locked->save();
        });
        $this->assertImmutable(fn () => $locked->delete());
        $this->assertImmutable(function () use ($item): void {
            $item->net_rial = 1;
            $item->save();
        });
        $this->assertImmutable(fn () => $item->delete());
        $this->assertImmutable(function () use ($line): void {
            $line->amount_rial = (int) $line->amount_rial + 1;
            $line->save();
        });
        $this->assertImmutable(fn () => $line->delete());

        $voidContext = $this->readyContext();
        $calculated = $this->advanceToCalculated($voidContext);
        $voidRun = app(PayrollRunService::class)->void(
            $calculated,
            'ابطال آزمایشی',
            $voidContext['accountant'],
            2,
        );
        $voidItem = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $voidRun->id)
            ->sole();
        $voidLine = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $voidItem->id)
            ->orderBy('sort_order')
            ->firstOrFail();

        $this->assertSame('void', $voidRun->status);
        $this->assertImmutable(function () use ($voidRun): void {
            $voidRun->status = 'draft';
            $voidRun->save();
        });
        $this->assertImmutable(function () use ($voidRun): void {
            $voidRun->checksum = str_repeat('c', 64);
            $voidRun->save();
        });
        $this->assertImmutable(fn () => $voidRun->delete());
        $this->assertImmutable(function () use ($voidItem): void {
            $voidItem->gross_rial = 1;
            $voidItem->save();
        });
        $this->assertImmutable(fn () => $voidItem->delete());
        $this->assertImmutable(function () use ($voidLine): void {
            $voidLine->amount_rial = (int) $voidLine->amount_rial + 1;
            $voidLine->save();
        });
        $this->assertImmutable(fn () => $voidLine->delete());

        $this->assertSame(1, PayrollItemLine::withoutGlobalScopes()->where('payroll_item_id', $item->id)->count());
        $this->assertSame(1, PayrollItemLine::withoutGlobalScopes()->where('payroll_item_id', $voidItem->id)->count());
    }

    public function test_void_requires_reason_clears_active_slot_and_keeps_rows(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $accountant = $context['accountant'];
        $calculated = $this->advanceToCalculated($context);
        $runs = app(PayrollRunService::class);

        foreach (['', '  ', 'ab'] as $shortReason) {
            $message = $this->validateMessage(
                fn () => $runs->void($calculated, $shortReason, $accountant, 2),
                'reason',
            );
            $this->assertSame('دلیل ابطال دورهٔ حقوق حداقل ۳ نویسه است.', $message);
        }

        $calculated->refresh();
        $this->assertSame('calculated', $calculated->status);
        $this->assertSame(2, $calculated->version);
        $this->assertNotNull($calculated->active_key);

        $item = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $calculated->id)
            ->sole();
        $linesBefore = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (PayrollItemLine $line): array => [
                'rule_key' => (string) $line->rule_key,
                'category' => (string) $line->category,
                'amount_rial' => (int) $line->amount_rial,
                'sort_order' => (int) $line->sort_order,
            ])
            ->all();
        $itemSnapshotBefore = $item->snapshot;
        $itemChecksumBefore = (string) $item->checksum;
        $runChecksumBefore = (string) $calculated->checksum;
        $calculatedAtBefore = $calculated->calculated_at?->toDateTimeString();

        $voided = $runs->void($calculated, '  ابطال آزمایشی  ', $accountant, 2);

        $this->assertSame('void', $voided->status);
        $this->assertSame(3, $voided->version);
        $this->assertNull($voided->active_key);
        $this->assertSame($runChecksumBefore, $voided->checksum);
        $this->assertSame($calculatedAtBefore, $voided->calculated_at?->toDateTimeString());

        $itemAfter = PayrollItem::withoutGlobalScopes()->findOrFail($item->id);
        $this->assertSame($itemSnapshotBefore, $itemAfter->snapshot);
        $this->assertSame($itemChecksumBefore, $itemAfter->checksum);
        $this->assertSame((int) $item->gross_rial, (int) $itemAfter->gross_rial);
        $this->assertSame((int) $item->net_rial, (int) $itemAfter->net_rial);

        $linesAfter = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->get()
            ->map(static fn (PayrollItemLine $line): array => [
                'rule_key' => (string) $line->rule_key,
                'category' => (string) $line->category,
                'amount_rial' => (int) $line->amount_rial,
                'sort_order' => (int) $line->sort_order,
            ])
            ->all();
        $this->assertSame($linesBefore, $linesAfter);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_voided')->sole();
        $this->assertSame([
            'run_id' => $voided->id,
            'status' => 'calculated',
            'version' => 2,
        ], $audit->before_json);
        $this->assertSame([
            'run_id' => $voided->id,
            'status' => 'void',
            'version' => 3,
        ], $audit->after_json);
        $this->assertSame('ابطال آزمایشی', $audit->reason);

        $next = $runs->create($company, $period, $accountant);
        $this->assertNotSame($voided->id, $next->id);
        $this->assertSame('draft', $next->status);
        $this->assertSame(2, $next->run_no);
        $this->assertSame(1, $next->version);
        $this->assertSame(
            hash('sha256', $company->id.'|'.$period->id),
            $next->active_key,
        );
        $this->assertSame(2, PayrollRun::withoutGlobalScopes()->count());
    }

    public function test_supersede_locked_run_creates_draft_and_keeps_old_checksum(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $accountant = $context['accountant'];
        $locked = $this->advanceToLocked($context);
        $runs = app(PayrollRunService::class);

        $oldChecksum = (string) $locked->checksum;
        $oldLockedAt = $locked->locked_at?->toDateTimeString();
        $oldVersion = (int) $locked->version;
        $oldItem = PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $locked->id)->sole();
        $oldSnapshot = $oldItem->snapshot;
        $oldItemChecksum = (string) $oldItem->checksum;
        $oldLineAmounts = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $oldItem->id)
            ->orderBy('sort_order')
            ->pluck('amount_rial')
            ->map(static fn ($amount): int => (int) $amount)
            ->all();

        $this->assertSame('locked', $locked->status);
        $this->assertSame(5, $oldVersion);
        $this->assertNotNull($locked->active_key);

        $successor = $runs->supersede($locked, $accountant);

        $this->assertNotSame($locked->id, $successor->id);
        $this->assertSame('draft', $successor->status);
        $this->assertSame(1, $successor->version);
        $this->assertSame(2, $successor->run_no);
        $this->assertSame($locked->id, $successor->supersedes_run_id);
        $this->assertNull($successor->superseded_by_run_id);
        $this->assertNull($successor->checksum);
        $this->assertSame($context['pack']->id, $successor->rule_pack_id);
        $this->assertTrue($successor->is_synthetic);
        $this->assertSame(
            hash('sha256', $company->id.'|'.$period->id),
            $successor->active_key,
        );

        $old = $locked->fresh();
        $this->assertSame('locked', $old->status);
        $this->assertSame('locked', $old->getOriginal('status'));
        $this->assertSame($oldVersion + 1, $old->version);
        $this->assertNull($old->active_key);
        $this->assertSame($successor->id, $old->superseded_by_run_id);
        $this->assertSame($oldChecksum, $old->checksum);
        $this->assertSame($oldLockedAt, $old->locked_at?->toDateTimeString());

        $oldItemAfter = PayrollItem::withoutGlobalScopes()->findOrFail($oldItem->id);
        $this->assertSame($oldSnapshot, $oldItemAfter->snapshot);
        $this->assertSame($oldItemChecksum, $oldItemAfter->checksum);
        $this->assertSame(
            $oldLineAmounts,
            PayrollItemLine::withoutGlobalScopes()
                ->where('payroll_item_id', $oldItem->id)
                ->orderBy('sort_order')
                ->pluck('amount_rial')
                ->map(static fn ($amount): int => (int) $amount)
                ->all(),
        );

        $supersededAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll.run_superseded')
            ->sole();
        $this->assertSame([
            'run_id' => $old->id,
            'superseded_by_run_id' => $successor->id,
            'version' => $oldVersion + 1,
        ], $supersededAudit->after_json);
        $this->assertNull($supersededAudit->before_json);

        $createdAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll.run_created')
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame($successor->id, $createdAudit->entity_id);
        $this->assertSame($old->id, $createdAudit->after_json['supersedes_run_id']);
        $this->assertSame(2, $createdAudit->after_json['run_no']);

        $supersedeAgain = $this->validateMessage(
            fn () => $runs->supersede($old, $accountant),
            'run',
        );
        $this->assertSame('دورهٔ حقوق قفل‌شده برای نسخهٔ جدید معتبر نیست.', $supersedeAgain);
        $this->assertSame(2, PayrollRun::withoutGlobalScopes()->count());

        $invalidSupersedes = $this->validateMessage(
            fn () => $runs->create($company, $period, $accountant, $successor),
            'run',
        );
        $this->assertSame('دورهٔ حقوق قفل‌شده برای نسخهٔ جدید معتبر نیست.', $invalidSupersedes);
        $this->assertSame(2, PayrollRun::withoutGlobalScopes()->count());
    }

    public function test_run_version_conflict_is_rejected(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $this->grantPayrollApprove($owner);
        $runs = app(PayrollRunService::class);
        $conflictMessage = 'نسخهٔ دورهٔ حقوق تغییر کرده است؛ صفحه را دوباره بارگذاری کنید.';

        $draft = $runs->create($company, $period, $accountant);

        foreach ([
            fn () => $runs->calculate($draft, $accountant, 2),
            fn () => $runs->review($draft, $accountant, 2),
            fn () => $runs->approve($draft, $owner, 2),
            fn () => $runs->lock($draft, $owner, 2),
            fn () => $runs->void($draft, 'دلیل آزمایشی', $accountant, 2),
        ] as $callback) {
            $this->assertSame(
                $conflictMessage,
                $this->validateMessage($callback, 'run'),
            );
        }

        $draft->refresh();
        $this->assertSame('draft', $draft->status);
        $this->assertSame(1, $draft->version);
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll_preflight.evaluated')->count());

        $calculated = $runs->calculate($draft, $accountant, 1);
        $this->assertSame(2, $calculated->version);

        $this->assertSame(
            $conflictMessage,
            $this->validateMessage(fn () => $runs->calculate($calculated, $accountant, 1), 'run'),
        );
        $this->assertSame(
            $conflictMessage,
            $this->validateMessage(fn () => $runs->review($calculated, $accountant, 1), 'run'),
        );

        $reviewed = $runs->review($calculated, $accountant, 2);
        $this->assertSame(3, $reviewed->version);
        $this->assertSame(
            $conflictMessage,
            $this->validateMessage(fn () => $runs->review($reviewed, $accountant, 2), 'run'),
        );

        $this->acknowledgeWarning($reviewed, $accountant);

        $this->assertSame(
            $conflictMessage,
            $this->validateMessage(fn () => $runs->approve($reviewed, $owner, 2), 'run'),
        );
        $this->assertSame('reviewed', $reviewed->fresh()->status);

        $approved = $runs->approve($reviewed, $owner, 3);
        $this->assertSame(4, $approved->version);

        $this->assertSame(
            $conflictMessage,
            $this->validateMessage(fn () => $runs->lock($approved, $owner, 3), 'run'),
        );
        $this->assertSame('approved', $approved->fresh()->status);

        $locked = $runs->lock($approved, $owner, 4);
        $this->assertSame(5, $locked->version);
    }

    public function test_other_company_and_hr_actor_are_denied(): void
    {
        $context = $this->readyContext();
        $companyA = $context['company'];
        $periodA = $context['period'];
        $accountantA = $context['accountant'];
        $runs = app(PayrollRunService::class);
        $runA = $runs->create($companyA, $periodA, $accountantA);

        $companyB = $this->makeCalendarCompany();
        $ownerB = $this->makeUser($companyB, 'owner');
        $this->grantPayrollApprove($ownerB);
        $hrA = $this->makeUser($companyA, 'hr');

        $manageMessage = 'اجازهٔ مدیریت دورهٔ حقوق را ندارید.';
        $approveMessage = 'فقط مالک شرکت می‌تواند دورهٔ حقوق را تأیید یا قفل کند.';

        foreach ([$ownerB, $hrA] as $deniedManage) {
            $this->authorizationMessage(
                fn () => $runs->create($companyA, $periodA, $deniedManage),
                $manageMessage,
            );
            $this->authorizationMessage(
                fn () => $runs->calculate($runA, $deniedManage),
                $manageMessage,
            );
            $this->authorizationMessage(
                fn () => $runs->review($runA, $deniedManage),
                $manageMessage,
            );
            $this->authorizationMessage(
                fn () => $runs->void($runA, 'دلیل آزمایشی', $deniedManage),
                $manageMessage,
            );
            $this->authorizationMessage(
                fn () => $runs->supersede($runA, $deniedManage),
                $manageMessage,
            );
            $this->authorizationMessage(
                fn () => $runs->approve($runA, $deniedManage),
                $approveMessage,
            );
            $this->authorizationMessage(
                fn () => $runs->lock($runA, $deniedManage),
                $approveMessage,
            );
        }

        $runA->refresh();
        $this->assertSame('draft', $runA->status);
        $this->assertSame(1, $runA->version);
        $this->assertNull($runA->checksum);
        $this->assertSame(1, PayrollRun::withoutGlobalScopes()->count());
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()->count());
        $this->assertSame(0, PayrollItemLine::withoutGlobalScopes()->count());
        $this->assertSame(
            ['payroll.run_created'],
            AuditLog::withoutGlobalScopes()
                ->where('action', 'like', 'payroll.run_%')
                ->orderBy('id')
                ->pluck('action')
                ->all(),
        );
        $this->assertSame(
            1,
            AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_created')->count(),
        );
        $this->assertSame($companyA->id, $context['company']->id);
    }

    public function test_audit_payload_allowlist_has_no_pii_or_legal_values(): void
    {
        $context = $this->readyContext([
            'employee_no' => 'EMP-LIFE-PII-01',
            'first_name' => 'نام‌آزمایشی‌محرمانه',
            'last_name' => 'فامیل‌آزمایشی‌محرمانه',
            'insurance_number' => '99887766',
        ]);
        $company = $context['company'];
        $period = $context['period'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $employee = $context['employee'];
        $runs = app(PayrollRunService::class);
        $this->grantPayrollApprove($owner);

        $run = $runs->create($company, $period, $accountant);
        $calculated = $runs->calculate($run, $accountant, 1);
        $reviewed = $runs->review($calculated, $accountant, 2);
        $this->acknowledgeWarning($reviewed, $accountant);
        $approved = $runs->approve($reviewed, $owner, 3);
        $locked = $runs->lock($approved, $owner, 4);
        $successor = $runs->supersede($locked, $accountant);
        $voided = $runs->void($successor, 'ابطال آزمایشی پس از جایگزینی', $accountant, 1);

        $this->assertSame('locked', $locked->fresh()->status);
        $this->assertSame('void', $voided->status);

        /** @var array{actions: array<string, string>, entities: array<string, string>, fields: array<string, string>} $ownMap */
        $ownMap = require app_path('Support/Audit/Map/payroll.php');
        $expectedActions = [
            'payroll.run_created' => 'ایجاد دورهٔ حقوق',
            'payroll.run_calculated' => 'محاسبهٔ دورهٔ حقوق',
            'payroll.run_reviewed' => 'بازبینی دورهٔ حقوق',
            'payroll.run_approved' => 'تأیید دورهٔ حقوق',
            'payroll.run_locked' => 'قفل دورهٔ حقوق',
            'payroll.run_voided' => 'ابطال دورهٔ حقوق',
            'payroll.run_superseded' => 'نسخهٔ جایگزین دورهٔ حقوق',
        ];
        $expectedEntities = [
            'PayrollRun' => 'دورهٔ حقوق',
            'PayrollItem' => 'آیتم حقوق',
            'PayrollItemLine' => 'ردیف حقوق',
        ];
        $expectedFields = [
            'run_id' => 'دورهٔ حقوق',
            'pay_period_id' => 'دورهٔ کارکرد',
            'run_no' => 'شمارهٔ اجرا',
            'version' => 'نسخه',
            'status' => 'وضعیت',
            'rule_pack_id' => 'بستهٔ قواعد',
            'rule_pack_checksum' => 'اثر انگشت بستهٔ قواعد',
            'basis_confirmation_id' => 'تأیید مبنا',
            'basis_checksum' => 'اثر انگشت مبنا',
            'checksum' => 'اثر انگشت',
            'item_count' => 'تعداد آیتم',
            'line_count' => 'تعداد ردیف',
            'total_gross_rial' => 'جمع درآمد (ریال)',
            'total_deduction_rial' => 'جمع کسور (ریال)',
            'total_statutory_rial' => 'جمع قانونی (ریال)',
            'total_net_rial' => 'جمع خالص (ریال)',
            'total_employer_cost_rial' => 'جمع هزینهٔ کارفرما (ریال)',
            'approved_by' => 'تأییدکننده',
            'reviewed_by' => 'بازبین',
            'locked_at' => 'زمان قفل',
            'supersedes_run_id' => 'دورهٔ جایگزین‌شونده',
            'superseded_by_run_id' => 'دورهٔ جایگزین',
        ];
        $this->assertSame($expectedActions, $ownMap['actions']);
        $this->assertSame($expectedEntities, $ownMap['entities']);
        $this->assertSame($expectedFields, $ownMap['fields']);

        $map = AuditMap::all();
        $this->assertSame(
            $expectedActions,
            array_intersect_key($map['actions'], $expectedActions),
        );
        $this->assertSame([
            'PayrollRun' => 'دورهٔ حقوق',
            'PayrollItem' => 'آیتم حقوق',
            'PayrollItemLine' => 'ردیف حقوق',
        ], array_intersect_key($map['entities'], $expectedEntities));

        foreach (array_keys($expectedFields) as $field) {
            $this->assertArrayHasKey($field, $map['fields']);
            $this->assertNotSame('', $map['fields'][$field]);
        }

        $allowedAfter = [
            'payroll.run_created' => ['run_id', 'pay_period_id', 'run_no', 'version', 'status', 'rule_pack_id', 'supersedes_run_id'],
            'payroll.run_calculated' => ['run_id', 'run_no', 'version', 'status', 'checksum', 'item_count', 'line_count', 'rule_pack_checksum', 'basis_checksum', 'total_gross_rial', 'total_deduction_rial', 'total_statutory_rial', 'total_net_rial', 'total_employer_cost_rial'],
            'payroll.run_reviewed' => ['run_id', 'version', 'status', 'reviewed_by'],
            'payroll.run_approved' => ['run_id', 'version', 'status', 'approved_by', 'checksum'],
            'payroll.run_locked' => ['run_id', 'version', 'status', 'locked_at', 'checksum'],
            'payroll.run_superseded' => ['run_id', 'superseded_by_run_id', 'version'],
            'payroll.run_voided' => ['run_id', 'status', 'version'],
        ];

        $audits = AuditLog::withoutGlobalScopes()
            ->where('action', 'like', 'payroll.run_%')
            ->orderBy('id')
            ->get();

        $this->assertSame([
            'payroll.run_created',
            'payroll.run_calculated',
            'payroll.run_reviewed',
            'payroll.run_approved',
            'payroll.run_locked',
            'payroll.run_created',
            'payroll.run_superseded',
            'payroll.run_voided',
        ], $audits->pluck('action')->all());

        foreach ($audits as $audit) {
            $this->assertSame(PayrollRun::class, $audit->entity_type);
            $this->assertSame($company->id, $audit->company_id);
            $after = $audit->after_json;
            $this->assertIsArray($after);
            $this->assertSame($allowedAfter[$audit->action], array_keys($after));

            foreach ($after as $value) {
                $this->assertTrue(
                    $value === null || is_int($value) || is_string($value),
                    'Audit payload values must remain allowlisted scalar metadata.',
                );
            }

            if ($audit->action === 'payroll.run_voided') {
                $this->assertSame([
                    'run_id' => $voided->id,
                    'status' => 'draft',
                    'version' => 1,
                ], $audit->before_json);
                $this->assertSame(['run_id', 'status', 'version'], array_keys($audit->before_json));
                $this->assertSame($voided->id, $after['run_id']);
                $this->assertSame('void', $after['status']);
                $this->assertSame(2, $after['version']);
                $this->assertSame('ابطال آزمایشی پس از جایگزینی', $audit->reason);
            } else {
                $this->assertNull($audit->before_json);
                $this->assertNull($audit->reason);
            }
        }

        $serialized = json_encode(
            $audits->map(static fn (AuditLog $audit): array => [
                'action' => $audit->action,
                'before' => $audit->before_json,
                'after' => $audit->after_json,
                'reason' => $audit->reason,
            ])->all(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        $this->assertIsString($serialized);

        $piiValues = array_filter([
            'EMP-LIFE-PII-01',
            'نام‌آزمایشی‌محرمانه',
            'فامیل‌آزمایشی‌محرمانه',
            '99887766',
            $employee->full_national_id,
            $employee->full_bank_account,
            $employee->full_sheba,
            $employee->national_id_hash,
            $employee->bank_account_hash,
            $employee->sheba_hash,
            $employee->bank_name,
        ], static fn ($value): bool => is_string($value) && $value !== '');

        foreach ($piiValues as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $serialized);
        }

        foreach ([
            'synthetic-housing-a',
            'synthetic-total-a',
            'synthetic-round-a',
            'بستهٔ قواعد آزمایشی',
            'Synthetic fixture',
            $employee->id === null ? '' : (string) $employee->employee_no,
        ] as $forbidden) {
            if ($forbidden !== '') {
                $this->assertStringNotContainsString($forbidden, $serialized);
            }
        }

        $this->assertDoesNotMatchRegularExpression(
            '/30_?000_?000|9_?000_?000|tax.*rate.*0\.|insurance.*0\.[0-9]+/u',
            $serialized,
        );
    }

    public function test_locked_run_is_visible_to_s05_guard_and_blocks_period_mutation(): void
    {
        $context = $this->readyContext();
        $period = $context['period'];
        $approved = $this->advanceToApproved($context);
        $calendar = app(CalendarSnapshotService::class);
        $runs = app(PayrollRunService::class);

        $calendar->assertNoLockedPayrollRun($period);
        $this->assertSame('approved', $approved->status);

        $locked = $runs->lock($approved, $context['owner'], 4);
        $this->assertSame('locked', $locked->status);
        $this->assertSame(
            1,
            PayrollRun::withoutGlobalScopes()
                ->where('company_id', $period->company_id)
                ->where('pay_period_id', $period->id)
                ->where('status', 'locked')
                ->count(),
        );

        $guardMessage = 'برای این دورهٔ کارکرد، دورهٔ حقوق قفل‌شده وجود دارد و تغییر کارکرد یا مرخصی مجاز نیست.';

        $directMessage = $this->validateMessage(
            fn () => $calendar->assertNoLockedPayrollRun($period),
            'period',
        );
        $this->assertSame($guardMessage, $directMessage);

        $reopenMessage = $this->validateMessage(
            fn () => app(PayPeriodService::class)->reopen($period, 'دلیل آزمایشی بازگشایی'),
            'period',
        );
        $this->assertSame($guardMessage, $reopenMessage);
        $this->assertSame('closed', $period->fresh()->status);
        $this->assertSame('locked', $locked->fresh()->status);
    }
}
