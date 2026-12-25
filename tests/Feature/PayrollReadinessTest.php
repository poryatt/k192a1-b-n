<?php

namespace Tests\Feature;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Models\AllowanceType;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\SalaryChange;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\PreflightService;
use App\Services\Rules\RulePackRegistry;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PayrollReadinessTest extends TestCase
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
     * @param  list<array<string, mixed>>|null  $options
     */
    private function makeSyntheticPack(array $overrides = [], ?array $options = null): RulePack
    {
        $registry = app(RulePackRegistry::class);

        $draft = $registry->create(array_merge([
            'company_id' => null,
            'code' => 'synthetic.readiness',
            'title_fa' => 'بستهٔ قواعد آزمایشی آمادگی حقوق',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ], $overrides), [
            [
                'key' => 'basis.options',
                'value_type' => 'json',
                'value_text' => json_encode(
                    $options ?? $this->syntheticOptions(),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ),
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ]);

        return $registry->activateSynthetic($draft);
    }

    private function makePeriod(Company $company, string $status = 'open', int $year = 1405, int $month = 9): PayPeriod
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
        $employee = Employee::factory()->create(array_merge([
            'company_id' => $company->id,
            'hire_date' => '2020-01-01',
            'status' => 'active',
        ], $employeeOverrides));

        $contract = Contract::factory()->create(array_merge([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_no' => 'CT-SYN-'.fake()->unique()->numerify('####'),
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function confirmBasis(
        Company $company,
        PayPeriod $period,
        User $actor,
        array $overrides = [],
    ): PayrollBasisConfirmation {
        return app(BasisService::class)->confirm($company, $period, $this->confirmData($overrides), $actor);
    }

    /**
     * @param  array{0: Company, 1: PayPeriod, 2: RulePack, 3: Employee, 4: Contract}  $context
     * @return array{0: Company, 1: PayPeriod, 2: RulePack, 3: Employee, 4: Contract}
     */
    private function readyContext(string $periodStatus = 'open'): array
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack();
        $period = $this->makePeriod($company, $periodStatus);
        [$employee, $contract] = $this->makeEmployeeContract($company);
        $this->makeAttendanceDay($employee, $period);

        return [$company, $period, $pack, $employee, $contract];
    }

    private function validationMessage(callable $callback, string $key): string
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors(), "Missing validation key [{$key}].");

            return (string) ($exception->errors()[$key][0] ?? '');
        }

        $this->fail("Expected ValidationException for key [{$key}] was not thrown.");
    }

    public function test_readiness_page_shows_all_basis_options_with_source_and_rial_impact(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack();
        $period = $this->makePeriod($company);
        [$employee] = $this->makeEmployeeContract($company);
        $this->makeAttendanceDay($employee, $period);
        $accountant = $this->makeUser($company, 'accountant');

        $response = $this->actingAs($accountant)->get(route('payroll.readiness.show', $period));

        $response->assertOk();
        $response->assertViewIs('payroll.readiness');

        $html = (string) $response->getContent();
        $this->assertStringContainsString('آمادگی حقوق', $html);
        $this->assertStringContainsString('حقوق و دستمزد', $html);
        $this->assertStringContainsString('href="'.route('payroll.readiness.index').'"', $html);
        $this->assertStringContainsString('گزینهٔ آزمایشی مسکن الف', $html);
        $this->assertStringContainsString('گزینهٔ آزمایشی مسکن ب', $html);
        $this->assertStringContainsString('مرجع آزمایشی الف', $html);
        $this->assertStringContainsString('مرجع آزمایشی ب', $html);
        $this->assertStringContainsString('۱۲۵,۰۰۰', $html);
        $this->assertStringContainsString('گزینهٔ آزمایشی کل بیمه الف', $html);
        $this->assertStringContainsString('گزینهٔ آزمایشی کل بیمه ب', $html);
        $this->assertStringContainsString('گزینهٔ آزمایشی گردکردن الف', $html);
        $this->assertStringContainsString('گزینهٔ آزمایشی گردکردن ب', $html);
        $this->assertStringNotContainsString(' checked', $html);

        $options = $response->viewData('options');
        $this->assertSame(
            ['synthetic-housing-a', 'synthetic-housing-b'],
            array_column($options['housing_basis'], 'code'),
        );
        $this->assertSame(
            ['synthetic-total-a', 'synthetic-total-b'],
            array_column($options['list_total_basis'], 'code'),
        );
        $this->assertSame(
            ['synthetic-round-a', 'synthetic-round-b'],
            array_column($options['rounding_policy'], 'code'),
        );
    }

    public function test_readiness_index_lists_periods_and_empty_state(): void
    {
        $company = $this->makeCalendarCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $emptyResponse = $this->actingAs($accountant)->get(route('payroll.readiness.index'));

        $emptyResponse->assertOk();
        $emptyResponse->assertViewIs('payroll.readiness');
        $emptyResponse->assertSee('هنوز دورهٔ کارکردی ساخته نشده است');
        $emptyResponse->assertSee('برای شروع، ابتدا از صفحهٔ کارکرد و حضور یک دورهٔ ماهانه بسازید.');
        $emptyResponse->assertSee('رفتن به کارکرد و حضور');

        $period = $this->makePeriod($company);

        $listResponse = $this->actingAs($accountant)->get(route('payroll.readiness.index'));

        $listResponse->assertOk();
        $listResponse->assertSee($period->label());
        $listResponse->assertSee('تأییدنشده');
        $listResponse->assertSee('بررسی آمادگی');
        $listResponse->assertSee(route('payroll.readiness.show', $period), false);
    }

    public function test_owner_can_confirm_basis_and_company_columns_and_audit_are_updated(): void
    {
        [$company, $period, $pack] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'housing_custom_rial' => 999,
                'reason' => 'یادداشت آزمایشی',
            ]),
        );

        $response->assertRedirect(route('payroll.readiness.show', $period));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('status', 'مبناهای قانونی دوره ثبت و مهر تأیید شد.');

        $confirmation = PayrollBasisConfirmation::withoutGlobalScopes()->sole();

        $this->assertSame($company->id, $confirmation->company_id);
        $this->assertSame($period->id, $confirmation->pay_period_id);
        $this->assertSame($pack->id, $confirmation->rule_pack_id);
        $this->assertSame(PayrollBasisConfirmation::STATUS_CONFIRMED, $confirmation->status);
        $this->assertSame($owner->id, $confirmation->confirmed_by);
        $this->assertNotNull($confirmation->confirmed_at);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $confirmation->checksum);
        $this->assertSame('synthetic-housing-a', $confirmation->basis_json['housing_basis']);
        $this->assertSame(125000, $confirmation->basis_json['housing_custom_rial']);
        $this->assertSame('synthetic-total-a', $confirmation->basis_json['list_total_basis']);
        $this->assertSame(7, $confirmation->basis_json['insurance_total_basis']);
        $this->assertSame('synthetic-round-a', $confirmation->basis_json['rounding_policy']);
        $this->assertSame('exclude', $confirmation->basis_json['pending_notification_bonus']);
        $this->assertSame(
            ['company_id', 'pay_period', 'rule_pack', 'options', 'employees'],
            array_keys($confirmation->snapshot_json),
        );

        $company->refresh();
        $this->assertSame('synthetic-housing-a', $company->housing_basis);
        $this->assertSame(125000, $company->housing_custom_rial);
        $this->assertSame(7, $company->insurance_total_basis);
        $this->assertSame('synthetic-round-a', $company->rounding_policy);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll_basis.confirmed')->sole();

        $this->assertSame(PayrollBasisConfirmation::class, $audit->entity_type);
        $this->assertSame($confirmation->id, $audit->entity_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame($owner->id, $audit->user_id);
        $this->assertSame('یادداشت آزمایشی', $audit->reason);

        $before = $audit->before_json;
        $after = $audit->after_json;

        $this->assertNull($before['housing_basis']);
        $this->assertNull($before['housing_custom_rial']);
        $this->assertNull($before['insurance_total_basis']);
        $this->assertNull($before['rounding_policy']);
        $this->assertNull($before['previous_confirmation_id']);

        $this->assertSame($confirmation->id, $after['confirmation_id']);
        $this->assertSame($period->id, $after['pay_period_id']);
        $this->assertSame($pack->id, $after['rule_pack_id']);
        $this->assertSame($confirmation->checksum, $after['checksum']);
        $this->assertSame('synthetic-housing-a', $after['housing_basis']);
        $this->assertSame(125000, $after['housing_custom_rial']);
        $this->assertSame(7, $after['insurance_total_basis']);
        $this->assertSame('synthetic-round-a', $after['rounding_policy']);
        $this->assertSame('synthetic-total-a', $after['list_total_basis']);
        $this->assertSame('exclude', $after['pending_notification_bonus']);
        $this->assertNull($after['previous_confirmation_id']);

        $this->assertSame(
            0,
            AuditLog::withoutGlobalScopes()->where('action', 'payroll_basis.superseded')->count(),
        );
    }

    public function test_accountant_can_confirm_basis_with_explicit_pending_bonus_decision(): void
    {
        [$company, $period] = $this->readyContext();
        $accountant = $this->makeUser($company, 'accountant');

        $response = $this->actingAs($accountant)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'pending_bonus_decision' => 'include',
                'pending_bonus_source' => 'منبع تأییدشدهٔ آزمایشی',
            ]),
        );

        $response->assertRedirect(route('payroll.readiness.show', $period));
        $response->assertSessionHasNoErrors();

        $confirmation = PayrollBasisConfirmation::withoutGlobalScopes()->sole();

        $this->assertSame($accountant->id, $confirmation->confirmed_by);
        $this->assertSame('include', $confirmation->basis_json['pending_notification_bonus']);
        $this->assertSame('include', $confirmation->basis_json['pending_notification_bonus_decision']);
        $this->assertSame('منبع تأییدشدهٔ آزمایشی', $confirmation->basis_json['pending_notification_bonus_source']);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll_basis.confirmed')->sole();
        $this->assertSame('include', $audit->after_json['pending_notification_bonus']);
        $this->assertSame($accountant->id, $audit->user_id);
        $this->assertNull($audit->reason);
    }

    public function test_confirming_same_basis_is_idempotent(): void
    {
        [$company, $period] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');
        $data = $this->confirmData(['reason' => 'یادداشت آزمایشی']);
        $service = app(BasisService::class);

        $this->actingAs($owner);
        $first = $service->confirm($company, $period, $data, $owner);
        $second = $service->confirm($company, $period, $data, $owner);

        $this->assertSame($first->id, $second->id);
        $this->assertSame($first->checksum, $second->checksum);
        $this->assertSame(1, PayrollBasisConfirmation::withoutGlobalScopes()->count());
        $this->assertSame(1, PayrollBasisConfirmation::withoutGlobalScopes()->where('status', 'confirmed')->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll_basis.confirmed')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll_basis.superseded')->count());
        $this->assertSame($first->id, $service->current($company, $period)?->id);
    }

    public function test_reconfirming_with_different_choice_supersedes_previous_confirmation(): void
    {
        [$company, $period] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');
        $service = app(BasisService::class);

        $this->actingAs($owner);
        $first = $service->confirm($company, $period, $this->confirmData(), $owner);
        $second = $service->confirm($company, $period, $this->confirmData([
            'housing_basis' => 'synthetic-housing-b',
            'housing_custom_rial' => 777000,
            'list_total_basis' => 'synthetic-total-b',
            'rounding_policy' => 'synthetic-round-b',
            'pending_bonus_decision' => 'include',
            'pending_bonus_source' => 'منبع تأییدشدهٔ آزمایشی',
        ]), $owner);

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(2, PayrollBasisConfirmation::withoutGlobalScopes()->count());

        $first->refresh();
        $second->refresh();

        $this->assertSame(PayrollBasisConfirmation::STATUS_SUPERSEDED, $first->status);
        $this->assertNotNull($first->superseded_at);
        $this->assertSame(PayrollBasisConfirmation::STATUS_CONFIRMED, $second->status);
        $this->assertSame($second->id, $service->current($company, $period)?->id);

        $company->refresh();
        $this->assertSame('synthetic-housing-b', $company->housing_basis);
        $this->assertSame(777000, $company->housing_custom_rial);
        $this->assertSame(9, $company->insurance_total_basis);
        $this->assertSame('synthetic-round-b', $company->rounding_policy);

        $confirmedAudits = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll_basis.confirmed')
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $confirmedAudits);
        $this->assertSame($first->id, $confirmedAudits[1]->before_json['previous_confirmation_id']);
        $this->assertSame($first->id, $confirmedAudits[1]->after_json['previous_confirmation_id']);
        $this->assertSame($first->id, $confirmedAudits[1]->before_json['previous_confirmation_id']);
        $this->assertSame('synthetic-housing-a', $confirmedAudits[1]->before_json['housing_basis']);

        $supersededAudit = AuditLog::withoutGlobalScopes()->where('action', 'payroll_basis.superseded')->sole();
        $this->assertSame($first->id, $supersededAudit->entity_id);
        $this->assertSame('confirmed', $supersededAudit->before_json['status']);
        $this->assertSame($first->checksum, $supersededAudit->before_json['checksum']);
        $this->assertSame('superseded', $supersededAudit->after_json['status']);
        $this->assertNotNull($supersededAudit->after_json['superseded_at']);
        $this->assertSame($second->id, $supersededAudit->after_json['superseded_by_confirmation_id']);

        $exception = null;

        try {
            $first->basis_json = ['tampered' => true];
            $first->save();
        } catch (LogicException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(LogicException::class, $exception);
        $this->assertSame('تأیید مبناهای حقوق تغییرناپذیر است.', $exception->getMessage());

        $exception = null;

        try {
            $second->delete();
        } catch (LogicException $caught) {
            $exception = $caught;
        }

        $this->assertInstanceOf(LogicException::class, $exception);
        $this->assertSame('تأیید مبناهای حقوق تغییرناپذیر است.', $exception->getMessage());
    }

    public function test_hr_is_forbidden_from_readiness_and_confirm(): void
    {
        [$company, $period] = $this->readyContext();
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)->get(route('payroll.readiness.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('payroll.readiness.show', $period))->assertForbidden();
        $this->actingAs($hr)
            ->post(route('payroll.readiness.confirm', $period), $this->confirmData())
            ->assertForbidden();

        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());

        $company->refresh();
        $this->assertNull($company->housing_basis);
        $this->assertNull($company->housing_custom_rial);
        $this->assertNull($company->insurance_total_basis);
        $this->assertNull($company->rounding_policy);
    }

    public function test_other_company_period_is_not_found(): void
    {
        $companyA = $this->makeCalendarCompany();
        $companyB = $this->makeCalendarCompany();
        $accountantA = $this->makeUser($companyA, 'accountant');
        $periodA = $this->makePeriod($companyA, 'open', 1405, 9);
        $periodB = $this->makePeriod($companyB, 'open', 1405, 10);

        $this->actingAs($accountantA)
            ->get(route('payroll.readiness.index'))
            ->assertOk()
            ->assertSee($periodA->label())
            ->assertDontSee($periodB->label());

        $this->actingAs($accountantA)
            ->get(route('payroll.readiness.show', $periodB))
            ->assertNotFound();
        $this->actingAs($accountantA)
            ->post(route('payroll.readiness.confirm', $periodB), $this->confirmData())
            ->assertNotFound();

        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());

        $companyB->refresh();
        $this->assertNull($companyB->housing_basis);
        $this->assertNull($companyB->housing_custom_rial);
        $this->assertNull($companyB->insurance_total_basis);
        $this->assertNull($companyB->rounding_policy);
    }

    public function test_basis_confirmation_validation_requires_explicit_choices(): void
    {
        [$company, $period] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post(route('payroll.readiness.confirm', $period), []);

        $response->assertSessionHasErrors([
            'housing_basis' => 'مبنای مسکن را انتخاب کنید.',
            'list_total_basis' => 'مبنای کل بیمه (list_total_basis) را انتخاب کنید.',
            'rounding_policy' => 'سیاست گردکردن را انتخاب کنید.',
            'pending_bonus_decision' => 'دربارهٔ پاداش اطلاعیهٔ معلق تصمیم صریح بگیرید.',
        ]);

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData(['pending_bonus_decision' => 'maybe']),
        );

        $response->assertSessionHasErrors([
            'pending_bonus_decision' => 'تصمیم پاداش اطلاعیهٔ معلق باید «اعمال نشود» یا «با منبع تأییدشده اعمال شود» باشد.',
        ]);

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData(['reason' => str_repeat('ا', 256)]),
        );

        $response->assertSessionHasErrors([
            'reason' => 'دلیل تأیید حداکثر ۲۵۵ نویسه است.',
        ]);

        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());
    }

    public function test_include_pending_bonus_requires_source(): void
    {
        [$company, $period] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'pending_bonus_decision' => 'include',
                'pending_bonus_source' => '   ',
            ]),
        );

        $response->assertSessionHasErrors([
            'pending_bonus_source' => 'برای اعمال پاداش اطلاعیهٔ معلق، منبع تأییدشده را وارد کنید.',
        ]);

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'pending_bonus_decision' => 'include',
                'pending_bonus_source' => str_repeat('a', 201),
            ]),
        );

        $response->assertSessionHasErrors([
            'pending_bonus_source' => 'منبع پاداش اطلاعیهٔ معلق معتبر نیست.',
        ]);

        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());

        $serviceMessage = $this->validationMessage(
            fn () => app(BasisService::class)->confirm($company, $period, $this->confirmData([
                'pending_bonus_decision' => 'include',
            ]), $owner),
            'pending_bonus_source',
        );

        $this->assertSame('برای اعمال پاداش اطلاعیهٔ معلق، منبع تأییدشده را وارد کنید.', $serviceMessage);
    }

    public function test_rejects_unknown_basis_codes_from_rule_pack(): void
    {
        [$company, $period] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');

        $cases = [
            'housing_basis' => 'synthetic-total-a',
            'list_total_basis' => 'synthetic-unknown-total',
            'rounding_policy' => 'synthetic-unknown-rounding',
        ];

        foreach ($cases as $field => $badCode) {
            $response = $this->actingAs($owner)->post(
                route('payroll.readiness.confirm', $period),
                $this->confirmData([$field => $badCode]),
            );

            $response->assertSessionHasErrors([
                $field => 'گزینهٔ انتخاب‌شده برای مبناهای قانونی معتبر نیست.',
            ]);
        }

        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());
    }

    public function test_custom_housing_option_requires_custom_rial_and_stores_it(): void
    {
        [$company, $period] = $this->readyContext();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData(['housing_basis' => 'synthetic-housing-b']),
        );

        $response->assertSessionHasErrors([
            'housing_custom_rial' => 'برای گزینهٔ سفارشی، مبلغ ریالی را وارد کنید.',
        ]);

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'housing_basis' => 'synthetic-housing-b',
                'housing_custom_rial' => -5,
            ]),
        );

        $response->assertSessionHasErrors([
            'housing_custom_rial' => 'مبلغ سفارشی مبنای مسکن نمی‌تواند منفی باشد.',
        ]);

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'housing_basis' => 'synthetic-housing-b',
                'housing_custom_rial' => 'not-a-number',
            ]),
        );

        $response->assertSessionHasErrors([
            'housing_custom_rial' => 'مبلغ سفارشی مبنای مسکن باید عدد صحیح ریال باشد.',
        ]);

        $response = $this->actingAs($owner)->post(
            route('payroll.readiness.confirm', $period),
            $this->confirmData([
                'housing_basis' => 'synthetic-housing-b',
                'housing_custom_rial' => 777000,
            ]),
        );

        $response->assertRedirect(route('payroll.readiness.show', $period));
        $response->assertSessionHasNoErrors();

        $confirmation = PayrollBasisConfirmation::withoutGlobalScopes()->sole();
        $this->assertSame('synthetic-housing-b', $confirmation->basis_json['housing_basis']);
        $this->assertSame(777000, $confirmation->basis_json['housing_custom_rial']);

        $company->refresh();
        $this->assertSame('synthetic-housing-b', $company->housing_basis);
        $this->assertSame(777000, $company->housing_custom_rial);
    }

    public function test_basis_snapshot_is_deterministic_and_changes_with_inputs(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack();
        $period = $this->makePeriod($company);
        [$employee, $contract] = $this->makeEmployeeContract($company, [
            'employee_no' => 'EMP-SYN-13',
            'first_name' => 'نام‌آزمایشی‌یک',
            'last_name' => 'فامیل‌آزمایشی‌یک',
            'insurance_number' => '99112233',
        ]);
        $owner = $this->makeUser($company, 'owner');
        $start = $period->start_date->toDateString();
        $secondDay = CarbonImmutable::parse($start)->addDay()->toDateString();
        $thirdDay = CarbonImmutable::parse($start)->addDays(2)->toDateString();
        $this->makeAttendanceDay($employee, $period, 'complete', $start);
        $this->makeAttendanceDay($employee, $period, 'complete', $secondDay);

        SalaryChange::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'old_base_rial' => 100_000_000,
            'new_base_rial' => 123_000_000,
            'effective_date' => '2026-01-15',
            'reason' => 'تغییر آزمایشی مزد',
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ]);

        $allowanceType = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-13',
            'effective_from' => '2026-01-01',
        ]);
        $firstAllowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $allowanceType->id,
            'amount_rial' => 5_000_000,
            'percent' => null,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);

        $leaveType = LeaveType::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name_fa' => 'مرخصی آزمایشی',
            'code' => 'synthetic-leave-13',
            'paid_status' => 'unspecified',
            'requires_approval' => true,
            'is_active' => true,
        ]);
        LeaveEntry::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'starts_on' => $start,
            'ends_on' => $secondDay,
            'working_days' => 2,
            'status' => LeaveEntry::APPROVED,
            'reason' => 'مرخصی آزمایشی',
            'decided_by' => $owner->id,
            'decided_at' => now(),
        ]);

        $service = app(BasisService::class);

        $first = $service->build($company, $period);
        $second = $service->build($company, $period);

        $this->assertSame($first['checksum'], $second['checksum']);
        $this->assertSame($first['snapshot'], $second['snapshot']);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first['checksum']);
        $this->assertSame($pack->id, $first['snapshot']['rule_pack']['id']);

        $snapshot = $first['snapshot'];
        $this->assertSame(['company_id', 'pay_period', 'rule_pack', 'options', 'employees'], array_keys($snapshot));
        $this->assertSame(
            ['id', 'year_jalali', 'month_jalali', 'start_date', 'end_date'],
            array_keys($snapshot['pay_period']),
        );
        $this->assertSame(
            ['id', 'code', 'checksum', 'is_synthetic', 'effective_from', 'effective_to'],
            array_keys($snapshot['rule_pack']),
        );
        $this->assertSame(
            ['housing_basis', 'list_total_basis', 'rounding_policy'],
            array_keys($snapshot['options']),
        );
        $this->assertSame(
            ['synthetic-housing-a', 'synthetic-housing-b'],
            array_column($snapshot['options']['housing_basis'], 'code'),
        );
        $this->assertSame(
            ['synthetic-total-a', 'synthetic-total-b'],
            array_column($snapshot['options']['list_total_basis'], 'code'),
        );
        $this->assertSame(
            ['synthetic-round-a', 'synthetic-round-b'],
            array_column($snapshot['options']['rounding_policy'], 'code'),
        );
        $this->assertCount(1, $snapshot['employees']);

        $employeeRow = $snapshot['employees'][0];
        $this->assertSame(
            ['employee_id', 'employee_no', 'contracts', 'attendance', 'leave_days_by_type'],
            array_keys($employeeRow),
        );
        $this->assertSame($employee->id, $employeeRow['employee_id']);
        $this->assertSame('EMP-SYN-13', $employeeRow['employee_no']);
        $this->assertCount(1, $employeeRow['contracts']);

        $contractRow = $employeeRow['contracts'][0];
        $this->assertSame(
            ['id', 'contract_no', 'start_date', 'end_date', 'base_salary_rial', 'allowances', 'salary_changes'],
            array_keys($contractRow),
        );
        $this->assertSame(123_000_000, $contractRow['base_salary_rial']);
        $this->assertCount(1, $contractRow['allowances']);
        $this->assertSame($firstAllowance->id, $contractRow['allowances'][0]['id']);
        $this->assertCount(1, $contractRow['salary_changes']);
        $this->assertSame('2026-01-15', $contractRow['salary_changes'][0]['effective_date']);
        $this->assertSame(['days' => 2, 'complete_days' => 2, 'incomplete_days' => 0], $employeeRow['attendance']);
        $this->assertSame([
            ['leave_type_id' => $leaveType->id, 'days' => 2],
        ], $employeeRow['leave_days_by_type']);

        $encoded = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $this->assertStringNotContainsString('نام‌آزمایشی‌یک', (string) $encoded);
        $this->assertStringNotContainsString('فامیل‌آزمایشی‌یک', (string) $encoded);
        $this->assertStringNotContainsString('99112233', (string) $encoded);
        $this->assertStringNotContainsString('national_id', (string) $encoded);
        $this->assertStringNotContainsString('insurance_number', (string) $encoded);
        $this->assertStringNotContainsString('bank', (string) $encoded);

        $this->actingAs($owner);
        $this->confirmBasis($company, $period, $owner);
        $afterConfirm = $service->build($company, $period);
        $this->assertSame($first['checksum'], $afterConfirm['checksum']);

        $this->makeAttendanceDay($employee, $period, 'complete', $thirdDay);
        $afterAttendance = $service->build($company, $period);
        $this->assertNotSame($first['checksum'], $afterAttendance['checksum']);

        $secondType = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-14',
            'effective_from' => '2026-01-01',
        ]);
        ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $secondType->id,
            'amount_rial' => 2_500_000,
            'percent' => null,
            'effective_from' => '2026-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);
        $afterAllowance = $service->build($company, $period);
        $this->assertNotSame($afterAttendance['checksum'], $afterAllowance['checksum']);
    }

    public function test_basis_build_refuses_missing_or_ambiguous_contract(): void
    {
        $company = $this->makeCalendarCompany();
        $this->makeSyntheticPack();
        $period = $this->makePeriod($company);
        [$employee] = $this->makeEmployeeContract($company);
        $employee->contracts()->delete();
        $service = app(BasisService::class);

        $missingMessage = $this->validationMessage(
            fn () => $service->build($company, $period),
            'basis',
        );
        $this->assertSame(
            'تأیید مبنا ممکن نیست: برای همهٔ کارکنان فعال قرارداد فعال این دوره لازم است.',
            $missingMessage,
        );

        Contract::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_no' => 'CT-SYN-14-A',
            'start_date' => '2020-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
        ]);
        Contract::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_no' => 'CT-SYN-14-B',
            'start_date' => '2020-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
        ]);

        $ambiguousMessage = $this->validationMessage(
            fn () => $service->build($company, $period),
            'basis',
        );
        $this->assertSame(
            'تأیید مبنا ممکن نیست: برای برخی کارکنان بیش از یک قرارداد فعال هم‌پوشان وجود دارد.',
            $ambiguousMessage,
        );
    }

    public function test_basis_build_refuses_unresolved_attendance_correction(): void
    {
        $company = $this->makeCalendarCompany();
        $this->makeSyntheticPack();
        $period = $this->makePeriod($company);
        [$employee] = $this->makeEmployeeContract($company);
        $start = $period->start_date->toDateString();
        $day = $this->makeAttendanceDay($employee, $period, 'incomplete', $start);
        $service = app(BasisService::class);

        $message = 'تأیید مبنا ممکن نیست: اصلاح‌های کارکرد حل‌نشده یا روزهای ناقص وجود دارد.';
        $this->assertSame($message, $this->validationMessage(fn () => $service->build($company, $period), 'basis'));

        $day->update([
            'status' => 'complete',
            'last_out_at' => $start.' 17:00:00',
            'punch_count' => 2,
        ]);

        $batch = AttendanceImportBatch::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'imported_by' => null,
            'original_name' => 'synthetic.csv',
            'file_hash' => hash('sha256', 'synthetic-attendance-batch'),
            'rejected_rows' => 0,
        ]);

        $punch = AttendancePunch::factory()->create([
            'company_id' => $company->id,
            'attendance_import_batch_id' => $batch->id,
            'employee_id' => null,
            'employee_no_raw' => 'EMP-UNKNOWN',
            'work_date' => $start,
            'punch_at' => $start.' 08:00:00',
            'direction' => 'in',
            'source_hash' => hash('sha256', 'synthetic-attendance-punch'),
            'status' => 'pending',
            'row_number' => 2,
        ]);

        $this->assertSame($message, $this->validationMessage(fn () => $service->build($company, $period), 'basis'));

        $punch->update(['status' => 'excluded']);
        $batch->update(['rejected_rows' => 1]);
        $this->assertSame($message, $this->validationMessage(fn () => $service->build($company, $period), 'basis'));

        $batch->update(['rejected_rows' => 0]);
        $built = $service->build($company, $period);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $built['checksum']);
    }

    public function test_basis_confirmation_fails_closed_when_rule_pack_missing_or_ambiguous(): void
    {
        $company = $this->makeCalendarCompany();
        $period = $this->makePeriod($company);
        $owner = $this->makeUser($company, 'owner');
        $service = app(BasisService::class);

        $missingException = null;

        try {
            $service->confirm($company, $period, $this->confirmData(), $owner);
        } catch (MissingRulePack $caught) {
            $missingException = $caught;
        }

        $this->assertInstanceOf(MissingRulePack::class, $missingException);
        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());

        RulePack::query()->create([
            'company_id' => null,
            'code' => 'raw.missing-checksum',
            'title_fa' => 'بستهٔ آزمایشی بدون اثر انگشت',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ]);

        $checksumMessage = $this->validationMessage(
            fn () => $service->confirm($company, $period, $this->confirmData(), $owner),
            'basis',
        );
        $this->assertSame('اثر انگشت بستهٔ قواعد مؤثر موجود نیست؛ تأیید مبنا ممکن نیست.', $checksumMessage);
        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());

        RulePack::query()->create([
            'company_id' => null,
            'code' => 'raw.overlapping-approved',
            'title_fa' => 'بستهٔ آزمایشی هم‌پوشان',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ]);

        $ambiguousException = null;

        try {
            $service->confirm($company, $period, $this->confirmData(), $owner);
        } catch (AmbiguousRulePack $caught) {
            $ambiguousException = $caught;
        }

        $this->assertInstanceOf(AmbiguousRulePack::class, $ambiguousException);
        $this->assertSame(0, PayrollBasisConfirmation::withoutGlobalScopes()->count());
    }

    public function test_readiness_page_shows_pack_error_state_without_rule_pack(): void
    {
        $company = $this->makeCalendarCompany();
        $period = $this->makePeriod($company);
        $accountant = $this->makeUser($company, 'accountant');

        $response = $this->actingAs($accountant)->get(route('payroll.readiness.show', $period));

        $response->assertOk();
        $response->assertViewIs('payroll.readiness');
        $response->assertSee('بستهٔ قواعد مؤثر در دسترس نیست');
        $response->assertSee('rule_pack.missing');
        $response->assertDontSee('گزینهٔ آزمایشی مسکن الف');
        $response->assertDontSee('ثبت و تأیید مبناهای قانونی');
        $this->assertNotNull($response->viewData('packError'));
    }

    public function test_preflight_catalogue_is_deterministic_and_contains_required_codes(): void
    {
        $catalogue = app(PreflightService::class)->catalogue();

        $expected = [
            'rule_pack.missing' => [
                'severity' => 'error',
                'message_fa' => 'بستهٔ قواعد مؤثر برای این دوره یافت نشد یا نامعین است.',
            ],
            'rule_pack.synthetic' => [
                'severity' => 'warning',
                'message_fa' => 'بستهٔ قواعد این دوره ساختگی است؛ داده‌ها آزمایشی و غیرتولیدی هستند.',
            ],
            'period.not_closed' => [
                'severity' => 'error',
                'message_fa' => 'دورهٔ کارکرد این ماه هنوز بسته نشده است.',
            ],
            'contract.missing' => [
                'severity' => 'error',
                'message_fa' => 'برای این کارمند قرارداد فعالی در این دوره ثبت نشده است.',
            ],
            'contract.ambiguous' => [
                'severity' => 'error',
                'message_fa' => 'برای این کارمند بیش از یک قرارداد هم‌پوشان در این دوره ثبت شده است.',
            ],
            'basis.unconfirmed' => [
                'severity' => 'error',
                'message_fa' => 'مبناهای قانونی این دوره برای همین دوره تأیید نشده‌اند.',
            ],
            'attendance.incomplete' => [
                'severity' => 'error',
                'message_fa' => 'روزهای کارکرد ناقص، تردد حل‌نشده یا ردیف ردشده در این دوره وجود دارد.',
            ],
            'employee.no_attendance' => [
                'severity' => 'error',
                'message_fa' => 'برای این کارمند در این دوره هیچ روز کارکردی ثبت نشده است.',
            ],
            'run.duplicate' => [
                'severity' => 'error',
                'message_fa' => 'برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.',
            ],
            'salary.change.overlap' => [
                'severity' => 'error',
                'message_fa' => 'تغییر مزد این قرارداد با بازهٔ قرارداد یا تغییر مزد دیگری هم‌پوشانی دارد.',
            ],
            'employee.duplicate_national_id' => [
                'severity' => 'error',
                'message_fa' => 'کد ملی تکراری بین کارکنان فعال این شرکت وجود دارد.',
            ],
            'employee.insurance_number_invalid' => [
                'severity' => 'error',
                'message_fa' => 'شمارهٔ بیمهٔ این کارمند خالی یا نامعتبر است.',
            ],
        ];

        $this->assertCount(12, $catalogue);
        $this->assertSame($expected, $catalogue);

        foreach ($catalogue as $entry) {
            $this->assertArrayHasKey('severity', $entry);
            $this->assertArrayHasKey('message_fa', $entry);
            $this->assertContains($entry['severity'], ['error', 'warning']);
            $this->assertNotSame('', $entry['message_fa']);
        }
    }

    public function test_preflight_check_reports_blocking_issues_with_entity_references(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack();
        $period = $this->makePeriod($company, 'open');
        $employee = Employee::factory()->create([
            'company_id' => $company->id,
            'employee_no' => 'EMP-ISSUE-19',
            'first_name' => 'کارمندآزمایشی',
            'last_name' => 'فامیل‌آزمایشی',
            'hire_date' => '2020-01-01',
            'status' => 'active',
            'insurance_number' => '',
        ]);

        $issues = app(PreflightService::class)->check($company, $period);
        $catalogue = app(PreflightService::class)->catalogue();

        $this->assertNotEmpty($issues);

        $sortKeys = array_map(
            static fn (array $issue): array => [$issue['code'], $issue['entity_type'], $issue['entity_id']],
            $issues,
        );
        $sortedKeys = $sortKeys;
        usort($sortedKeys, static fn (array $a, array $b): int => $a <=> $b);
        $this->assertSame($sortedKeys, $sortKeys);

        foreach ($issues as $issue) {
            $this->assertSame(
                ['code', 'severity', 'message_fa', 'entity_type', 'entity_id', 'employee_id'],
                array_keys($issue),
            );
            $this->assertSame($catalogue[$issue['code']]['severity'], $issue['severity']);
            $this->assertSame($catalogue[$issue['code']]['message_fa'], $issue['message_fa']);
            $this->assertSame(
                $issue['entity_type'] === Employee::class ? $issue['entity_id'] : null,
                $issue['employee_id'],
            );
            $this->assertStringNotContainsString('کارمندآزمایشی', $issue['message_fa']);
            $this->assertStringNotContainsString('فامیل‌آزمایشی', $issue['message_fa']);
            $this->assertStringNotContainsString('EMP-ISSUE-19', $issue['message_fa']);
        }

        $find = static function (string $code, string $entityType, int $entityId) use ($issues): ?array {
            foreach ($issues as $issue) {
                if (
                    $issue['code'] === $code
                    && $issue['entity_type'] === $entityType
                    && $issue['entity_id'] === $entityId
                ) {
                    return $issue;
                }
            }

            return null;
        };

        $this->assertNotNull($find('period.not_closed', PayPeriod::class, $period->id));
        $this->assertNotNull($find('basis.unconfirmed', PayPeriod::class, $period->id));
        $this->assertNotNull($find('contract.missing', Employee::class, $employee->id));
        $this->assertNotNull($find('employee.no_attendance', Employee::class, $employee->id));
        $this->assertNotNull($find('employee.insurance_number_invalid', Employee::class, $employee->id));
        $this->assertNotNull($find('attendance.incomplete', PayPeriod::class, $period->id));
        $this->assertNotNull($find('rule_pack.synthetic', RulePack::class, $pack->id));
        $this->assertSame(0, PayrollPreflightIssue::withoutGlobalScopes()->count());
    }

    public function test_preflight_evaluate_persists_issues_sets_failed_and_resolves_history(): void
    {
        [$company, $period, $pack] = $this->readyContext('open');
        $owner = $this->makeUser($company, 'owner');
        $this->actingAs($owner);

        $run = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'draft',
        ]);

        $service = app(PreflightService::class);
        $first = $service->evaluate($run);

        $this->assertSame('failed', $first['status']);
        $this->assertFalse($first['can_calculate']);
        $this->assertFalse($first['can_export']);
        $this->assertSame(2, $first['error_count']);
        $this->assertSame(1, $first['warning_count']);
        $this->assertSame(1, $first['unacknowledged_warning_count']);
        $this->assertSame(3, $first['issues']->count());
        $this->assertSame('preflight_failed', $run->fresh()->status);

        $rows = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $rows);
        $this->assertSame(
            ['basis.unconfirmed', 'period.not_closed', 'rule_pack.synthetic'],
            $rows->pluck('code')->sort(SORT_STRING)->values()->all(),
        );
        $this->assertTrue($rows->every(static fn (PayrollPreflightIssue $row): bool => $row->resolved_at === null));
        $basisRow = $rows->firstWhere('code', 'basis.unconfirmed');
        $this->assertSame(PayPeriod::class, $basisRow->entity_type);
        $this->assertSame($period->id, $basisRow->entity_id);
        $this->assertNull($basisRow->employee_id);
        $warningRow = $rows->firstWhere('code', 'rule_pack.synthetic');
        $this->assertSame(RulePack::class, $warningRow->entity_type);
        $this->assertSame($pack->id, $warningRow->entity_id);

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll_preflight.evaluated')
            ->orderBy('id')
            ->firstOrFail();
        $this->assertSame(PayrollRun::class, $audit->entity_type);
        $this->assertSame($run->id, $audit->entity_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame(['status' => 'draft'], $audit->before_json);
        $this->assertSame([
            'status' => 'preflight_failed',
            'error_count' => 2,
            'warning_count' => 1,
            'unacknowledged_warning_count' => 1,
            'codes' => ['basis.unconfirmed', 'period.not_closed', 'rule_pack.synthetic'],
        ], $audit->after_json);

        $second = $service->evaluate($run->fresh());
        $this->assertSame('failed', $second['status']);
        $this->assertSame(3, $second['issues']->count());
        $this->assertSame(
            $rows->pluck('id')->all(),
            PayrollPreflightIssue::withoutGlobalScopes()
                ->where('payroll_run_id', $run->id)
                ->orderBy('id')
                ->pluck('id')
                ->all(),
        );
        $this->assertSame(3, PayrollPreflightIssue::withoutGlobalScopes()->where('payroll_run_id', $run->id)->count());

        $period->update(['status' => 'closed']);
        $this->confirmBasis($company, $period, $owner);

        $third = $service->evaluate($run->fresh());

        $this->assertSame('warnings', $third['status']);
        $this->assertTrue($third['can_calculate']);
        $this->assertFalse($third['can_export']);
        $this->assertSame(0, $third['error_count']);
        $this->assertSame(1, $third['warning_count']);
        $this->assertSame(1, $third['unacknowledged_warning_count']);
        $this->assertSame(1, $third['issues']->count());
        $this->assertSame('rule_pack.synthetic', $third['issues']->first()->code);
        $this->assertSame('draft', $run->fresh()->status);

        $history = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $history);
        $this->assertSame($rows->pluck('id')->all(), $history->pluck('id')->all());
        $this->assertNotNull($history->firstWhere('code', 'basis.unconfirmed')->resolved_at);
        $this->assertNotNull($history->firstWhere('code', 'period.not_closed')->resolved_at);
        $this->assertNull($history->firstWhere('code', 'rule_pack.synthetic')->resolved_at);

        $lastAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll_preflight.evaluated')
            ->orderByDesc('id')
            ->firstOrFail();
        $this->assertSame(['status' => 'preflight_failed'], $lastAudit->before_json);
        $this->assertSame([
            'status' => 'draft',
            'error_count' => 0,
            'warning_count' => 1,
            'unacknowledged_warning_count' => 1,
            'codes' => ['rule_pack.synthetic'],
        ], $lastAudit->after_json);
    }

    public function test_preflight_evaluate_refuses_non_draft_phase(): void
    {
        [$company, $period, $pack] = $this->readyContext('closed');
        $service = app(PreflightService::class);
        $message = 'پیش‌بررسی فقط برای دورهٔ حقوق در وضعیت پیش‌نویس یا پیش‌بررسی‌ناموفق مجاز است.';

        $calculated = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'calculated',
        ]);

        $this->assertSame(
            $message,
            $this->validationMessage(fn () => $service->evaluate($calculated), 'preflight'),
        );

        $locked = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'locked',
            'locked_at' => now(),
        ]);

        $this->assertSame(
            $message,
            $this->validationMessage(fn () => $service->evaluate($locked), 'preflight'),
        );
        $this->assertSame(0, PayrollPreflightIssue::withoutGlobalScopes()->count());
        $this->assertSame('calculated', $calculated->fresh()->status);
        $this->assertSame('locked', $locked->fresh()->status);
    }

    public function test_preflight_warning_acknowledgment_and_export_gate(): void
    {
        [$company, $period, $pack] = $this->readyContext('closed');
        $owner = $this->makeUser($company, 'owner');
        $this->actingAs($owner);
        $this->confirmBasis($company, $period, $owner);

        $run = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'draft',
        ]);

        $service = app(PreflightService::class);
        $result = $service->evaluate($run);

        $this->assertSame('warnings', $result['status']);
        $this->assertTrue($result['can_calculate']);
        $this->assertFalse($result['can_export']);
        $this->assertSame(0, $result['error_count']);
        $this->assertSame(1, $result['warning_count']);
        $this->assertSame(1, $result['unacknowledged_warning_count']);
        $this->assertSame(1, $result['issues']->count());
        $this->assertSame('draft', $run->fresh()->status);

        /** @var PayrollPreflightIssue $warning */
        $warning = $result['issues']->first();
        $this->assertSame('rule_pack.synthetic', $warning->code);
        $this->assertSame('warning', $warning->severity);
        $this->assertSame(RulePack::class, $warning->entity_type);
        $this->assertSame($pack->id, $warning->entity_id);

        $this->assertSame(
            'تا زمانی که هشدارهای پیش‌بررسی تأیید نشوند، خروجی مجاز نیست.',
            $this->validationMessage(fn () => $service->assertExportAllowed($run), 'preflight'),
        );

        $otherCompany = $this->makeCalendarCompany();
        $otherOwner = $this->makeUser($otherCompany, 'owner');
        $hr = $this->makeUser($company, 'hr');

        foreach ([$otherOwner, $hr] as $unauthorized) {
            $authorizationException = null;

            try {
                $service->acknowledgeWarning($warning, $unauthorized, 'دلیل آزمایشی');
            } catch (AuthorizationException $caught) {
                $authorizationException = $caught;
            }

            $this->assertInstanceOf(AuthorizationException::class, $authorizationException);
        }

        $this->assertSame(
            'دلیل تأیید هشدار را وارد کنید.',
            $this->validationMessage(
                fn () => $service->acknowledgeWarning($warning, $owner, '   '),
                'reason',
            ),
        );
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll_preflight.warning_acknowledged')->count());

        $acknowledged = $service->acknowledgeWarning($warning, $owner, '  دلیل آزمایشی هشدار  ');

        $this->assertSame($owner->id, $acknowledged->acknowledged_by);
        $this->assertNotNull($acknowledged->acknowledged_at);
        $this->assertSame('دلیل آزمایشی هشدار', $acknowledged->acknowledgement_reason);

        $ackAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll_preflight.warning_acknowledged')
            ->sole();
        $this->assertSame(PayrollPreflightIssue::class, $ackAudit->entity_type);
        $this->assertSame($warning->id, $ackAudit->entity_id);
        $this->assertSame($company->id, $ackAudit->company_id);
        $this->assertSame($owner->id, $ackAudit->user_id);
        $this->assertSame('دلیل آزمایشی هشدار', $ackAudit->reason);
        $this->assertNull($ackAudit->before_json['acknowledged_by']);
        $this->assertNull($ackAudit->before_json['acknowledged_at']);
        $this->assertSame($owner->id, $ackAudit->after_json['acknowledged_by']);
        $this->assertNotNull($ackAudit->after_json['acknowledged_at']);
        $this->assertSame('دلیل آزمایشی هشدار', $ackAudit->after_json['acknowledgement_reason']);
        $this->assertSame('rule_pack.synthetic', $ackAudit->after_json['code']);
        $this->assertSame($run->id, $ackAudit->after_json['payroll_run_id']);

        $again = $service->acknowledgeWarning($warning, $owner, 'دلیل دیگر');
        $this->assertSame($acknowledged->acknowledged_at?->toDateTimeString(), $again->acknowledged_at?->toDateTimeString());
        $this->assertSame('دلیل آزمایشی هشدار', $again->acknowledgement_reason);
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll_preflight.warning_acknowledged')->count());

        $service->assertExportAllowed($run);

        $period->update(['status' => 'open']);
        $errorResult = $service->evaluate($run->fresh());

        $this->assertSame('failed', $errorResult['status']);
        $this->assertSame(1, $errorResult['error_count']);
        $this->assertSame(1, $errorResult['warning_count']);
        $this->assertSame(0, $errorResult['unacknowledged_warning_count']);
        $this->assertSame('preflight_failed', $run->fresh()->status);

        $persistedWarning = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->where('code', 'rule_pack.synthetic')
            ->sole();
        $this->assertNotNull($persistedWarning->acknowledged_at);
        $this->assertSame('دلیل آزمایشی هشدار', $persistedWarning->acknowledgement_reason);

        $this->assertSame(
            'خروجی تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.',
            $this->validationMessage(fn () => $service->assertExportAllowed($run), 'preflight'),
        );

        /** @var PayrollPreflightIssue $errorIssue */
        $errorIssue = $errorResult['issues']->firstWhere('code', 'period.not_closed');
        $this->assertNotNull($errorIssue);

        $this->assertSame(
            'فقط هشدارهای پیش‌بررسی قابل تأیید هستند؛ خطای مسدودکننده باید رفع شود.',
            $this->validationMessage(
                fn () => $service->acknowledgeWarning($errorIssue, $owner, 'دلیل آزمایشی'),
                'issue',
            ),
        );
    }

    public function test_preflight_reports_duplicate_run_and_salary_change_overlap(): void
    {
        [$company, $period, $pack, $employee, $contract] = $this->readyContext('closed');
        $owner = $this->makeUser($company, 'owner');
        $this->actingAs($owner);
        $this->confirmBasis($company, $period, $owner);

        $runVoid = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'void',
        ]);
        $runSuperseded = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'draft',
        ]);
        $runA = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'calculated',
        ]);
        $runB = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
            'rule_pack_id' => $pack->id,
            'status' => 'draft',
        ]);

        $runSuperseded->forceFill(['superseded_by_run_id' => $runA->id])->save();

        $service = app(PreflightService::class);
        $issues = $service->check($company, $period, $runB);

        $duplicateIssues = array_values(array_filter(
            $issues,
            static fn (array $issue): bool => $issue['code'] === 'run.duplicate',
        ));
        $this->assertCount(1, $duplicateIssues);
        $this->assertSame(PayrollRun::class, $duplicateIssues[0]['entity_type']);
        $this->assertSame($runA->id, $duplicateIssues[0]['entity_id']);
        $this->assertNull($duplicateIssues[0]['employee_id']);
        $this->assertNotSame($runVoid->id, $duplicateIssues[0]['entity_id']);
        $this->assertNotSame($runSuperseded->id, $duplicateIssues[0]['entity_id']);
        $this->assertSame(
            $service->catalogue()['run.duplicate']['message_fa'],
            $duplicateIssues[0]['message_fa'],
        );

        $issuesExcludingA = $service->check($company, $period, $runA);
        $duplicateForA = array_values(array_filter(
            $issuesExcludingA,
            static fn (array $issue): bool => $issue['code'] === 'run.duplicate',
        ));
        $this->assertCount(1, $duplicateForA);
        $this->assertSame($runB->id, $duplicateForA[0]['entity_id']);

        $secondContract = Contract::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_no' => 'CT-SYN-23-B',
            'start_date' => '2021-01-01',
            'end_date' => '2021-12-31',
            'base_salary_rial' => 100_000_000,
            'status' => 'ended',
        ]);

        $makeChange = function (Contract $changeContract, string $effectiveDate, string $reason) use ($company, $employee, $owner): SalaryChange {
            return SalaryChange::factory()->create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_id' => $changeContract->id,
                'old_base_rial' => 100_000_000,
                'new_base_rial' => 110_000_000,
                'effective_date' => $effectiveDate,
                'reason' => $reason,
                'approved_by' => $owner->id,
                'approved_at' => now(),
            ]);
        };

        $outside = $makeChange($contract, '2019-12-31', 'تغییر آزمایشی بیرون بازه');
        $duplicateOne = $makeChange($contract, '2021-06-01', 'تغییر آزمایشی هم‌تاریخ یک');
        $duplicateTwo = $makeChange($secondContract, '2021-06-01', 'تغییر آزمایشی هم‌تاریخ دو');
        $valid = $makeChange($contract, '2022-01-01', 'تغییر آزمایشی معتبر');

        $salaryIssues = array_values(array_filter(
            $service->check($company, $period),
            static fn (array $issue): bool => $issue['code'] === 'salary.change.overlap',
        ));

        $offendingIds = array_map(
            static fn (array $issue): int => $issue['entity_id'],
            $salaryIssues,
        );
        $expectedIds = [$outside->id, $duplicateOne->id, $duplicateTwo->id];
        sort($expectedIds, SORT_NUMERIC);
        $this->assertSame($expectedIds, $offendingIds);
        $this->assertNotContains($valid->id, $offendingIds);

        foreach ($salaryIssues as $issue) {
            $this->assertSame(SalaryChange::class, $issue['entity_type']);
            $this->assertNull($issue['employee_id']);
            $this->assertSame(
                $service->catalogue()['salary.change.overlap']['message_fa'],
                $issue['message_fa'],
            );
        }
    }

    public function test_payroll_readiness_permissions_are_seeded_additively(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        foreach (['payroll.view', 'payroll.manage'] as $permission) {
            $this->assertTrue(
                Permission::query()
                    ->where('name', $permission)
                    ->where('guard_name', 'web')
                    ->exists(),
            );
        }

        foreach (['owner', 'accountant'] as $roleName) {
            $role = Role::findByName($roleName, 'web');

            $this->assertTrue($role->hasPermissionTo('payroll.view'));
            $this->assertTrue($role->hasPermissionTo('payroll.manage'));
        }

        $hr = Role::findByName('hr', 'web');

        $this->assertFalse($hr->hasPermissionTo('payroll.view'));
        $this->assertFalse($hr->hasPermissionTo('payroll.manage'));
        $this->assertFileExists(database_path('seeders/Permissions/PayrollReadinessPermissionsSeeder.php'));

        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(1, Permission::query()->where('name', 'payroll.view')->count());
        $this->assertSame(1, Permission::query()->where('name', 'payroll.manage')->count());
        $this->assertSame(3, Role::query()->count());
        $this->assertSame(29, Permission::query()->count());
    }
}
