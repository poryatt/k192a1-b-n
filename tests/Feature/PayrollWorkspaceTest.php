<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollItem;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PreflightService;
use App\Services\Rules\RulePackRegistry;
use App\Support\Jalali;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PayrollWorkspaceTest extends TestCase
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
     */
    private function makeSyntheticPack(array $overrides = []): RulePack
    {
        $registry = app(RulePackRegistry::class);

        $draft = $registry->create(array_merge([
            'company_id' => null,
            'code' => 'synthetic.workspace.'.Str::lower(Str::random(10)),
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

    private function makeEmployeeUser(Company $company): User
    {
        return User::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
        ]);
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

    private function issueFor(PayrollRun $run, string $code): PayrollPreflightIssue
    {
        return PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->where('code', $code)
            ->orderByDesc('id')
            ->firstOrFail();
    }

    private function acknowledgeRulePackWarning(PayrollRun $run, User $actor): PayrollPreflightIssue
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
        $this->acknowledgeRulePackWarning($reviewed, $context['accountant']);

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

    public function test_owner_and_accountant_can_view_index_and_detail_while_hr_and_employee_are_forbidden(): void
    {
        $context = $this->readyContext();
        $run = app(PayrollRunService::class)->create(
            $context['company'],
            $context['period'],
            $context['accountant'],
        );
        $hr = $this->makeUser($context['company'], 'hr');
        $employee = $this->makeEmployeeUser($context['company']);

        foreach ([$context['owner'], $context['accountant']] as $allowed) {
            $index = $this->actingAs($allowed)->get(route('payroll.index'));
            $index->assertOk();
            $index->assertViewIs('payroll.index');
            $index->assertSee('دوره‌های حقوق');
            $index->assertSee(route('payroll.runs.show', $run), false);

            $show = $this->actingAs($allowed)->get(route('payroll.runs.show', $run));
            $show->assertOk();
            $show->assertViewIs('payroll.show');
            $show->assertSee('دورهٔ حقوق '.$context['period']->label());
        }

        foreach ([$hr, $employee] as $forbidden) {
            $this->actingAs($forbidden)->get(route('payroll.index'))->assertForbidden();
            $this->actingAs($forbidden)->get(route('payroll.runs.show', $run))->assertForbidden();
        }
    }

    public function test_other_company_run_and_issue_return_not_found(): void
    {
        $context = $this->readyContext();
        $runA = app(PayrollRunService::class)->create(
            $context['company'],
            $context['period'],
            $context['accountant'],
        );
        app(PreflightService::class)->evaluate($runA);
        $issueA = $this->issueFor($runA, 'rule_pack.synthetic');

        $companyB = $this->makeCalendarCompany();
        $packB = $this->makeSyntheticPack(['company_id' => $companyB->id]);
        $periodB = $this->makePeriod($companyB, 'closed', 1405, 8);
        $ownerB = $this->makeUser($companyB, 'owner');
        $runB = PayrollRun::factory()->create([
            'company_id' => $companyB->id,
            'pay_period_id' => $periodB->id,
            'rule_pack_id' => $packB->id,
            'status' => 'draft',
            'run_no' => 1,
            'version' => 1,
        ]);

        $this->actingAs($ownerB)
            ->get(route('payroll.runs.show', $runA))
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->get(route('payroll.runs.show', $runB))
            ->assertOk();

        $this->actingAs($ownerB)
            ->get(route('payroll.index'))
            ->assertOk()
            ->assertDontSee($context['period']->label());

        $this->actingAs($ownerB)
            ->post(route('payroll.warnings.acknowledge', [$runA, $issueA]), [
                'reason' => 'دلیل آزمایشی تأیید',
            ])
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->post(route('payroll.warnings.acknowledge', [$runB, $issueA]), [
                'reason' => 'دلیل آزمایشی تأیید',
            ])
            ->assertNotFound();

        $this->assertSame(1, PayrollPreflightIssue::withoutGlobalScopes()->where('id', $issueA->id)->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll_preflight.warning_acknowledged')
            ->count());
    }

    public function test_index_renders_company_runs_create_form_and_persian_empty_state(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $accountant = $context['accountant'];
        $period = $context['period'];
        $openPeriod = $this->makePeriod($company, 'open', 1405, 10);

        $foreignCompany = $this->makeCalendarCompany();
        $foreignPeriod = $this->makePeriod($foreignCompany, 'closed', 1405, 11);

        $empty = $this->actingAs($accountant)->get(route('payroll.index'));
        $empty->assertOk();
        $empty->assertViewIs('payroll.index');
        $empty->assertSee('دوره‌های حقوق');
        $empty->assertSee('ایجاد دورهٔ حقوق');
        $empty->assertSee('دورهٔ کارکرد');
        $empty->assertSee('ایجاد پیش‌نویس حقوق');
        $empty->assertSee('فهرست دوره‌های حقوق');
        $empty->assertSee('هنوز دورهٔ حقوقی ایجاد نشده است');
        $empty->assertSee('برای شروع، نخستین پیش‌نویس دورهٔ حقوق را ایجاد کنید.');
        $empty->assertSee('action="'.route('payroll.runs.store').'"', false);
        $empty->assertSee($period->label());
        $empty->assertDontSee($openPeriod->label());
        $empty->assertDontSee($foreignPeriod->label());

        $run = app(PayrollRunService::class)->create($company, $period, $accountant);

        $list = $this->actingAs($accountant)->get(route('payroll.index'));
        $list->assertOk();
        $list->assertSee('مشاهدهٔ جزئیات');
        $list->assertSee(route('payroll.runs.show', $run), false);
        $list->assertSee('پیش‌نویس');
        $list->assertSee('دادهٔ ساختگی — غیرتولیدی');
        $list->assertSee($period->label());
        $list->assertSee('دورهٔ کارکرد بسته‌شده‌ای برای ایجاد حقوق وجود ندارد.');
        $list->assertSee('رفتن به کارکرد و حضور');

        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)->get(route('payroll.index'))->assertForbidden();
    }

    public function test_store_creates_draft_and_validates_open_period_duplicate_active_and_foreign_period(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $accountant = $context['accountant'];
        $openPeriod = $this->makePeriod($company, 'open', 1405, 10);
        $foreignCompany = $this->makeCalendarCompany();
        $foreignPeriod = $this->makePeriod($foreignCompany, 'closed', 1405, 9);

        $created = $this->actingAs($accountant)->post(route('payroll.runs.store'), [
            'pay_period_id' => $period->id,
        ]);
        $created->assertRedirect();
        $created->assertSessionHasNoErrors();
        $created->assertSessionHas('status', 'پیش‌نویس دورهٔ حقوق ایجاد شد.');

        $run = PayrollRun::withoutGlobalScopes()->sole();
        $this->assertSame($company->id, $run->company_id);
        $this->assertSame($period->id, $run->pay_period_id);
        $this->assertSame('draft', $run->status);
        $this->assertSame(1, $run->run_no);
        $this->assertSame(1, $run->version);
        $created->assertRedirect(route('payroll.runs.show', $run));
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_created')->count());

        $duplicate = $this->actingAs($accountant)
            ->from(route('payroll.index'))
            ->post(route('payroll.runs.store'), ['pay_period_id' => $period->id]);
        $duplicate->assertRedirect(route('payroll.index'));
        $duplicate->assertSessionHasErrors([
            'period' => 'برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.',
        ]);
        $duplicate->assertSessionHasInput('pay_period_id', (string) $period->id);

        $open = $this->actingAs($accountant)
            ->from(route('payroll.index'))
            ->post(route('payroll.runs.store'), ['pay_period_id' => $openPeriod->id]);
        $open->assertRedirect(route('payroll.index'));
        $open->assertSessionHasErrors([
            'period' => 'دورهٔ حقوق فقط برای دورهٔ کارکرد بسته‌شده قابل ایجاد است.',
        ]);
        $open->assertSessionHasInput('pay_period_id', (string) $openPeriod->id);

        $foreign = $this->actingAs($accountant)
            ->from(route('payroll.index'))
            ->post(route('payroll.runs.store'), ['pay_period_id' => $foreignPeriod->id]);
        $foreign->assertSessionHasErrors([
            'pay_period_id' => 'دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.',
        ]);

        $missing = $this->actingAs($accountant)
            ->from(route('payroll.index'))
            ->post(route('payroll.runs.store'), []);
        $missing->assertSessionHasErrors([
            'pay_period_id' => 'دورهٔ کارکرد را انتخاب کنید.',
        ]);

        $this->assertSame(1, PayrollRun::withoutGlobalScopes()->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_created')->count());
    }

    public function test_full_http_workspace_flow_create_calculate_review_approve_lock_and_supersede(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $this->grantPayrollApprove($owner);

        $store = $this->actingAs($accountant)->post(route('payroll.runs.store'), [
            'pay_period_id' => $period->id,
        ]);
        /** @var PayrollRun $run */
        $run = PayrollRun::withoutGlobalScopes()->sole();
        $store->assertRedirect(route('payroll.runs.show', $run));
        $store->assertSessionHas('status', 'پیش‌نویس دورهٔ حقوق ایجاد شد.');

        $draftPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $draftPage->assertOk();
        $draftPage->assertSee('دورهٔ حقوق '.$period->label());
        $draftPage->assertSee('دادهٔ ساختگی — غیرتولیدی');
        $draftPage->assertSee('عملیات دورهٔ حقوق');
        $draftPage->assertSee('محاسبهٔ حقوق');
        $draftPage->assertDontSee('تأیید نهایی');
        $draftPage->assertSee('هیچ قلم حقوقی برای این دوره محاسبه نشده است.');
        $draftPage->assertSee('هشدار');
        $draftPage->assertDontSee('دلیل تأیید هشدار');

        $calculate = $this->actingAs($accountant)->post(route('payroll.runs.calculate', $run), [
            'expected_version' => 1,
        ]);
        $calculate->assertRedirect(route('payroll.runs.show', $run));
        $calculate->assertSessionHas('status', 'دورهٔ حقوق محاسبه شد.');
        $run->refresh();
        $this->assertSame('calculated', $run->status);
        $this->assertSame(2, $run->version);
        $this->assertNotNull($run->checksum);
        $this->assertSame(1, PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $run->id)->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());

        $calculatedPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $calculatedPage->assertOk();
        $calculatedPage->assertSee('بازبینی دورهٔ حقوق');
        $calculatedPage->assertSee('دلیل ابطال');
        $calculatedPage->assertSee('ابطال دورهٔ حقوق');
        $calculatedPage->assertSee('اقلام حقوق کارکنان');
        $calculatedPage->assertSee('جمع کل');
        $calculatedPage->assertSee('ردیف‌های محاسبه');
        $calculatedPage->assertSee('earning.base_salary');
        $calculatedPage->assertSee('۱۰۰,۰۰۰,۰۰۰');
        $calculatedPage->assertDontSee('تأیید نهایی');

        $review = $this->actingAs($accountant)->post(route('payroll.runs.review', $run), [
            'expected_version' => 2,
        ]);
        $review->assertRedirect(route('payroll.runs.show', $run));
        $review->assertSessionHas('status', 'دورهٔ حقوق بازبینی شد.');
        $run->refresh();
        $this->assertSame('reviewed', $run->status);
        $this->assertSame(3, $run->version);
        $this->assertSame($accountant->id, $run->reviewed_by);

        $accountantReviewedPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $accountantReviewedPage->assertOk();
        $accountantReviewedPage->assertSee('ابطال دورهٔ حقوق');
        $accountantReviewedPage->assertDontSee('تأیید نهایی');

        $ownerReviewedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $ownerReviewedPage->assertOk();
        $ownerReviewedPage->assertSee('تأیید نهایی');
        $ownerReviewedPage->assertSee('دلیل تأیید هشدار');
        $ownerReviewedPage->assertSee('تأیید هشدار');

        /** @var PayrollPreflightIssue $warning */
        $warning = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->where('code', 'rule_pack.synthetic')
            ->whereNull('resolved_at')
            ->sole();

        $ack = $this->actingAs($accountant)
            ->from(route('payroll.runs.show', $run))
            ->post(route('payroll.warnings.acknowledge', [$run, $warning]), [
                'reason' => '  دلیل تأیید هشدار آزمایشی  ',
            ]);
        $ack->assertRedirect(route('payroll.runs.show', $run));
        $ack->assertSessionHasNoErrors();
        $ack->assertSessionHas('status', 'هشدار پیش‌بررسی تأیید شد.');

        $freshWarning = PayrollPreflightIssue::withoutGlobalScopes()->findOrFail($warning->id);
        $this->assertSame($accountant->id, $freshWarning->acknowledged_by);
        $this->assertNotNull($freshWarning->acknowledged_at);
        $this->assertSame('دلیل تأیید هشدار آزمایشی', $freshWarning->acknowledgement_reason);
        $this->assertSame(
            1,
            AuditLog::withoutGlobalScopes()->where('action', 'payroll_preflight.warning_acknowledged')->count(),
        );

        $afterAckPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $afterAckPage->assertOk();
        $afterAckPage->assertDontSee('دلیل تأیید هشدار');

        $approve = $this->actingAs($owner)->post(route('payroll.runs.approve', $run), [
            'expected_version' => 3,
        ]);
        $approve->assertRedirect(route('payroll.runs.show', $run));
        $approve->assertSessionHas('status', 'دورهٔ حقوق تأیید شد.');
        $run->refresh();
        $this->assertSame('approved', $run->status);
        $this->assertSame(4, $run->version);
        $this->assertSame($owner->id, $run->approved_by);

        $approvedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $approvedPage->assertOk();
        $approvedPage->assertSee('این دورهٔ حقوق تأیید و قفل‌شده است و فقط خواندنی است؛ برای اصلاح، نسخهٔ جایگزین ایجاد کنید.');
        $approvedPage->assertSee('قفل دورهٔ حقوق');
        $approvedPage->assertDontSee('action="'.route('payroll.runs.calculate', $run).'"', false);
        $approvedPage->assertDontSee('action="'.route('payroll.runs.review', $run).'"', false);
        $approvedPage->assertDontSee('action="'.route('payroll.runs.void', $run).'"', false);
        $approvedPage->assertDontSee('دلیل ابطال');

        $lock = $this->actingAs($owner)->post(route('payroll.runs.lock', $run), [
            'expected_version' => 4,
        ]);
        $lock->assertRedirect(route('payroll.runs.show', $run));
        $lock->assertSessionHas('status', 'دورهٔ حقوق قفل شد.');
        $run->refresh();
        $this->assertSame('locked', $run->status);
        $this->assertSame(5, $run->version);
        $this->assertNotNull($run->locked_at);
        $oldChecksum = (string) $run->checksum;

        $lockedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $lockedPage->assertOk();
        $lockedPage->assertSee('ایجاد نسخهٔ جایگزین');
        $lockedPage->assertSee('نسخهٔ جایگزین، پیش‌نویس جدیدی از همین دورهٔ کارکرد می‌سازد و دورهٔ قفل‌شده را تغییر نمی‌دهد.');
        $lockedPage->assertDontSee('action="'.route('payroll.runs.calculate', $run).'"', false);
        $lockedPage->assertDontSee('action="'.route('payroll.runs.review', $run).'"', false);
        $lockedPage->assertDontSee('action="'.route('payroll.runs.void', $run).'"', false);
        $lockedPage->assertDontSee('action="'.route('payroll.runs.lock', $run).'"', false);
        $lockedPage->assertDontSee('دلیل ابطال');

        $supersede = $this->actingAs($accountant)->post(route('payroll.runs.supersede', $run), []);
        $supersede->assertRedirect(route('payroll.runs.show', $run));
        $supersede->assertSessionHas('status', 'نسخهٔ جایگزین دورهٔ حقوق ایجاد شد.');

        $old = $run->fresh();
        /** @var PayrollRun $successor */
        $successor = PayrollRun::withoutGlobalScopes()
            ->where('supersedes_run_id', $old->id)
            ->sole();
        $this->assertSame('locked', $old->status);
        $this->assertSame(6, $old->version);
        $this->assertSame($successor->id, $old->superseded_by_run_id);
        $this->assertSame($oldChecksum, $old->checksum);
        $this->assertSame('draft', $successor->status);
        $this->assertSame(1, $successor->version);
        $this->assertSame(2, $successor->run_no);
        $this->assertSame($company->id, $successor->company_id);
        $this->assertSame($period->id, $successor->pay_period_id);

        $oldPage = $this->actingAs($owner)->get(route('payroll.runs.show', $old));
        $oldPage->assertOk();
        $oldPage->assertSee('مشاهدهٔ نسخهٔ جایگزین');
        $oldPage->assertSee(route('payroll.runs.show', $successor), false);
        $oldPage->assertSee($oldChecksum);
        $oldPage->assertDontSee('ایجاد نسخهٔ جایگزین');

        $successorPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $successor));
        $successorPage->assertOk();
        $successorPage->assertSee('دورهٔ حقوق '.$period->label());
        $successorPage->assertSee('پیش‌نویس');
        $successorPage->assertSee('محاسبهٔ حقوق');
        $successorPage->assertSee('هیچ قلم حقوقی برای این دوره محاسبه نشده است.');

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
            'payroll.run_created',
            'payroll.run_superseded',
        ], $actions);
        $this->assertSame(
            1,
            AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_superseded')->count(),
        );
    }

    public function test_accountant_can_manage_until_review_but_cannot_approve_or_lock(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $this->grantPayrollApprove($owner);
        $reviewed = $this->advanceToReviewed($context);

        $accountantPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $reviewed));
        $accountantPage->assertOk();
        $accountantPage->assertSee('ابطال دورهٔ حقوق');
        $accountantPage->assertDontSee('تأیید نهایی');
        $accountantPage->assertDontSee('قفل دورهٔ حقوق');

        $ownerPage = $this->actingAs($owner)->get(route('payroll.runs.show', $reviewed));
        $ownerPage->assertOk();
        $ownerPage->assertSee('تأیید نهایی');

        $this->actingAs($accountant)
            ->post(route('payroll.runs.approve', $reviewed), ['expected_version' => 3])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post(route('payroll.runs.lock', $reviewed), ['expected_version' => 3])
            ->assertForbidden();

        $hr = $this->makeUser($company, 'hr');
        $employee = $this->makeEmployeeUser($company);

        foreach ([$hr, $employee] as $forbidden) {
            $this->actingAs($forbidden)
                ->post(route('payroll.runs.store'), ['pay_period_id' => $context['period']->id])
                ->assertForbidden();

            $this->actingAs($forbidden)
                ->post(route('payroll.runs.calculate', $reviewed), ['expected_version' => 3])
                ->assertForbidden();

            $this->actingAs($forbidden)
                ->post(route('payroll.runs.review', $reviewed), ['expected_version' => 3])
                ->assertForbidden();

            $this->actingAs($forbidden)
                ->post(route('payroll.runs.approve', $reviewed), ['expected_version' => 3])
                ->assertForbidden();

            $this->actingAs($forbidden)
                ->post(route('payroll.runs.lock', $reviewed), ['expected_version' => 3])
                ->assertForbidden();

            $this->actingAs($forbidden)
                ->post(route('payroll.runs.void', $reviewed), [
                    'expected_version' => 3,
                    'reason' => 'دلیل آزمایشی',
                ])
                ->assertForbidden();

            $this->actingAs($forbidden)
                ->post(route('payroll.runs.supersede', $reviewed), ['expected_version' => 3])
                ->assertForbidden();
        }

        $reviewed->refresh();
        $this->assertSame('reviewed', $reviewed->status);
        $this->assertSame(3, $reviewed->version);
        $this->assertNull($reviewed->approved_by);
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_approved')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_locked')->count());
    }

    public function test_preflight_failures_are_listed_and_block_calculation_with_persian_validation_errors(): void
    {
        $company = $this->makeCalendarCompany();
        $this->makeSyntheticPack(['company_id' => $company->id]);
        $period = $this->makePeriod($company, 'closed');
        [$employee] = $this->makeEmployeeContract($company);
        $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $this->confirmBasis($company, $period, $accountant);
        $run = app(PayrollRunService::class)->create($company, $period, $accountant);

        $failed = $this->actingAs($accountant)
            ->from(route('payroll.runs.show', $run))
            ->post(route('payroll.runs.calculate', $run), ['expected_version' => 1]);
        $failed->assertRedirect(route('payroll.runs.show', $run));
        $failed->assertSessionHasErrors([
            'preflight' => 'محاسبهٔ حقوق تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.',
        ]);
        $failed->assertSessionHasInput('expected_version');

        $run->refresh();
        $this->assertSame('preflight_failed', $run->status);
        $this->assertSame(1, $run->version);
        $this->assertNull($run->checksum);
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $run->id)->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());

        $issue = $this->issueFor($run, 'employee.no_attendance');
        $this->assertSame('error', $issue->severity);
        $this->assertSame('برای این کارمند در این دوره هیچ روز کارکردی ثبت نشده است.', $issue->message_fa);

        $page = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $page->assertOk();
        $page->assertSee('خطاهای مسدودکننده');
        $page->assertSee('هشدارها');
        $page->assertSee('خطا');
        $page->assertSee($issue->message_fa);
        $page->assertSee('employee.no_attendance');
        $page->assertSee('منبع: کارمند');
        $page->assertSee('محاسبهٔ حقوق');
        $page->assertSee('هیچ قلم حقوقی برای این دوره محاسبه نشده است.');

        $json = $this->actingAs($accountant)->postJson(route('payroll.runs.calculate', $run), [
            'expected_version' => 1,
        ]);
        $json->assertStatus(422);
        $json->assertJsonValidationErrors(['preflight']);
        $json->assertJsonPath(
            'errors.preflight.0',
            'محاسبهٔ حقوق تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.',
        );

        $this->makeAttendanceDay($employee, $period);

        $calculated = $this->actingAs($accountant)->post(route('payroll.runs.calculate', $run), [
            'expected_version' => 1,
        ]);
        $calculated->assertRedirect(route('payroll.runs.show', $run));
        $calculated->assertSessionHas('status', 'دورهٔ حقوق محاسبه شد.');
        $run->refresh();
        $this->assertSame('calculated', $run->status);
        $this->assertSame(2, $run->version);
        $this->assertSame(1, PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $run->id)->count());

        $unconfirmed = $this->readyContext(confirm: false);
        $unconfirmedRun = app(PayrollRunService::class)->create(
            $unconfirmed['company'],
            $unconfirmed['period'],
            $unconfirmed['accountant'],
        );

        $unconfirmedPage = $this->actingAs($unconfirmed['accountant'])
            ->get(route('payroll.runs.show', $unconfirmedRun));
        $unconfirmedPage->assertOk();
        $unconfirmedPage->assertSee('مبناهای قانونی این دوره برای همین دوره تأیید نشده‌اند.');
    }

    public function test_warning_acknowledgement_requires_reason_and_owner_or_accountant_permission(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $owner = $context['owner'];
        $accountant = $context['accountant'];
        $calculated = $this->advanceToCalculated($context);
        $warning = $this->issueFor($calculated, 'rule_pack.synthetic');
        $showUrl = route('payroll.runs.show', $calculated);

        $this->assertSame('warning', $warning->severity);
        $this->assertNull($warning->resolved_at);
        $this->assertNull($warning->acknowledged_at);

        $page = $this->actingAs($accountant)->get($showUrl);
        $page->assertOk();
        $page->assertSee('هشدارها');
        $page->assertSee('بستهٔ قواعد این دوره ساختگی است؛ داده‌ها آزمایشی و غیرتولیدی هستند.');
        $page->assertSee('هشدار');
        $page->assertSee('منبع: بستهٔ قواعد');
        $page->assertSee('rule_pack.synthetic');
        $page->assertSee('دلیل تأیید هشدار');
        $page->assertSee('تأیید هشدار');
        $page->assertSee(route('payroll.warnings.acknowledge', [$calculated, $warning]), false);

        $missingReason = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.warnings.acknowledge', [$calculated, $warning]), ['reason' => '']);
        $missingReason->assertRedirect($showUrl);
        $missingReason->assertSessionHasErrors([
            'reason' => 'دلیل تأیید هشدار را وارد کنید.',
        ]);

        $shortReason = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.warnings.acknowledge', [$calculated, $warning]), ['reason' => 'ab']);
        $shortReason->assertSessionHasErrors([
            'reason' => 'دلیل تأیید هشدار حداقل ۳ نویسه است.',
        ]);

        $invalidReason = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.warnings.acknowledge', [$calculated, $warning]), ['reason' => ['not-a-string']]);
        $invalidReason->assertSessionHasErrors([
            'reason' => 'دلیل تأیید هشدار معتبر نیست.',
        ]);

        $hr = $this->makeUser($company, 'hr');
        $this->actingAs($hr)
            ->post(route('payroll.warnings.acknowledge', [$calculated, $warning]), ['reason' => 'دلیل آزمایشی'])
            ->assertForbidden();

        $otherPeriod = $this->makePeriod($company, 'closed', 1405, 8);
        $runB = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $otherPeriod->id,
            'rule_pack_id' => $context['pack']->id,
            'status' => 'draft',
            'run_no' => 1,
            'version' => 1,
        ]);

        $this->actingAs($accountant)
            ->post(route('payroll.warnings.acknowledge', [$runB, $warning]), ['reason' => 'دلیل آزمایشی'])
            ->assertForbidden();

        $this->assertNull($this->issueFor($calculated, 'rule_pack.synthetic')->acknowledged_at);

        $ack = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.warnings.acknowledge', [$calculated, $warning]), [
                'reason' => '  دلیل تأیید هشدار آزمایشی  ',
            ]);
        $ack->assertRedirect($showUrl);
        $ack->assertSessionHasNoErrors();
        $ack->assertSessionHas('status', 'هشدار پیش‌بررسی تأیید شد.');

        $freshWarning = PayrollPreflightIssue::withoutGlobalScopes()->findOrFail($warning->id);
        $this->assertSame($accountant->id, $freshWarning->acknowledged_by);
        $this->assertNotNull($freshWarning->acknowledged_at);
        $this->assertSame('دلیل تأیید هشدار آزمایشی', $freshWarning->acknowledgement_reason);

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'payroll_preflight.warning_acknowledged')
            ->sole();
        $this->assertSame(PayrollPreflightIssue::class, $audit->entity_type);
        $this->assertSame($warning->id, $audit->entity_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame($accountant->id, $audit->user_id);
        $this->assertSame('دلیل تأیید هشدار آزمایشی', $audit->reason);

        $afterPage = $this->actingAs($accountant)->get($showUrl);
        $afterPage->assertOk();
        $afterPage->assertDontSee('دلیل تأیید هشدار');
        $afterPage->assertSee('بستهٔ قواعد این دوره ساختگی است؛ داده‌ها آزمایشی و غیرتولیدی هستند.');

        $ownerContext = $this->readyContext();
        $ownerRun = $this->advanceToCalculated($ownerContext);
        $ownerWarning = $this->issueFor($ownerRun, 'rule_pack.synthetic');

        $ownerAck = $this->actingAs($ownerContext['owner'])
            ->from(route('payroll.runs.show', $ownerRun))
            ->post(route('payroll.warnings.acknowledge', [$ownerRun, $ownerWarning]), [
                'reason' => 'دلیل تأیید هشدار توسط مالک',
            ]);
        $ownerAck->assertRedirect(route('payroll.runs.show', $ownerRun));
        $ownerAck->assertSessionHasNoErrors();
        $ownerAck->assertSessionHas('status', 'هشدار پیش‌بررسی تأیید شد.');
        $this->assertSame(
            $ownerContext['owner']->id,
            PayrollPreflightIssue::withoutGlobalScopes()->findOrFail($ownerWarning->id)->acknowledged_by,
        );

        $errorContext = $this->readyContext();
        AttendanceDay::withoutGlobalScopes()
            ->where('employee_id', $errorContext['employee']->id)
            ->delete();
        $errorRun = app(PayrollRunService::class)->create(
            $errorContext['company'],
            $errorContext['period'],
            $errorContext['accountant'],
        );

        try {
            app(PayrollRunService::class)->calculate($errorRun, $errorContext['accountant'], 1);
            $this->fail('Expected preflight failure was not raised.');
        } catch (ValidationException) {
            // The persisted blocking issue is what the HTTP acknowledgment
            // request below must reject.
        }

        $errorIssue = $this->issueFor($errorRun, 'employee.no_attendance');
        $errorAck = $this->actingAs($errorContext['accountant'])
            ->from(route('payroll.runs.show', $errorRun))
            ->post(route('payroll.warnings.acknowledge', [$errorRun, $errorIssue]), [
                'reason' => 'دلیل آزمایشی',
            ]);
        $errorAck->assertRedirect(route('payroll.runs.show', $errorRun));
        $errorAck->assertSessionHasErrors([
            'issue' => 'فقط هشدارهای پیش‌بررسی قابل تأیید هستند؛ خطای مسدودکننده باید رفع شود.',
        ]);

        $this->grantPayrollApprove($owner);
        $this->assertNull($this->issueFor($ownerRun, 'rule_pack.synthetic')->resolved_at);
    }

    public function test_void_requires_reason_and_locked_or_approved_runs_are_read_only(): void
    {
        $context = $this->readyContext();
        $accountant = $context['accountant'];
        $calculated = $this->advanceToCalculated($context);
        $showUrl = route('payroll.runs.show', $calculated);

        $page = $this->actingAs($accountant)->get($showUrl);
        $page->assertOk();
        $page->assertSee('بازبینی دورهٔ حقوق');
        $page->assertSee('دلیل ابطال');
        $page->assertSee('ابطال دورهٔ حقوق');
        $page->assertSee('name="expected_version" value="2"', false);

        foreach ([
            '' => 'دلیل ابطال دورهٔ حقوق را وارد کنید.',
            '   ' => 'دلیل ابطال دورهٔ حقوق را وارد کنید.',
            'ab' => 'دلیل ابطال دورهٔ حقوق حداقل ۳ نویسه است.',
        ] as $reason => $message) {
            $invalid = $this->actingAs($accountant)
                ->from($showUrl)
                ->post(route('payroll.runs.void', $calculated), [
                    'expected_version' => 2,
                    'reason' => $reason,
                ]);
            $invalid->assertRedirect($showUrl);
            $invalid->assertSessionHasErrors(['reason' => $message]);
        }

        $calculated->refresh();
        $this->assertSame('calculated', $calculated->status);
        $this->assertSame(2, $calculated->version);
        $this->assertNotNull($calculated->active_key);

        $tooLong = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.runs.void', $calculated), [
                'expected_version' => 2,
                'reason' => str_repeat('الف', 501),
            ]);
        $tooLong->assertSessionHasErrors([
            'reason' => 'دلیل ابطال دورهٔ حقوق حداکثر ۵۰۰ نویسه است.',
        ]);

        $voided = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.runs.void', $calculated), [
                'expected_version' => 2,
                'reason' => '  ابطال آزمایشی از طریق وب  ',
            ]);
        $voided->assertRedirect($showUrl);
        $voided->assertSessionHasNoErrors();
        $voided->assertSessionHas('status', 'دورهٔ حقوق ابطال شد.');

        $calculated->refresh();
        $this->assertSame('void', $calculated->status);
        $this->assertSame(3, $calculated->version);
        $this->assertNull($calculated->active_key);
        $this->assertNotNull($calculated->checksum);

        $voidPage = $this->actingAs($accountant)->get($showUrl);
        $voidPage->assertOk();
        $voidPage->assertSee('این دورهٔ حقوق باطل‌شده است و فقط خواندنی است.');
        $voidPage->assertSee((string) $calculated->checksum);
        $voidPage->assertDontSee('action="'.route('payroll.runs.calculate', $calculated).'"', false);
        $voidPage->assertDontSee('action="'.route('payroll.runs.review', $calculated).'"', false);
        $voidPage->assertDontSee('action="'.route('payroll.runs.void', $calculated).'"', false);
        $voidPage->assertDontSee('دلیل ابطال');

        $approvedContext = $this->readyContext();
        $owner = $approvedContext['owner'];
        $approved = $this->advanceToApproved($approvedContext);

        $approvedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $approved));
        $approvedPage->assertOk();
        $approvedPage->assertSee('این دورهٔ حقوق تأیید و قفل‌شده است و فقط خواندنی است؛ برای اصلاح، نسخهٔ جایگزین ایجاد کنید.');
        $approvedPage->assertSee('قفل دورهٔ حقوق');
        $approvedPage->assertDontSee('action="'.route('payroll.runs.calculate', $approved).'"', false);
        $approvedPage->assertDontSee('action="'.route('payroll.runs.review', $approved).'"', false);
        $approvedPage->assertDontSee('action="'.route('payroll.runs.void', $approved).'"', false);
        $approvedPage->assertDontSee('دلیل ابطال');

        $approvedVoid = $this->actingAs($approvedContext['accountant'])
            ->from(route('payroll.runs.show', $approved))
            ->post(route('payroll.runs.void', $approved), [
                'expected_version' => 4,
                'reason' => 'ابطال آزمایشی',
            ]);
        $approvedVoid->assertSessionHasErrors([
            'status' => 'تغییر وضعیت دورهٔ حقوق از «approved» به «void» مجاز نیست.',
        ]);

        $locked = app(PayrollRunService::class)->lock($approved, $owner, 4);

        $lockedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $locked));
        $lockedPage->assertOk();
        $lockedPage->assertSee('این دورهٔ حقوق تأیید و قفل‌شده است و فقط خواندنی است؛ برای اصلاح، نسخهٔ جایگزین ایجاد کنید.');
        $lockedPage->assertSee('ایجاد نسخهٔ جایگزین');
        $lockedPage->assertDontSee('action="'.route('payroll.runs.calculate', $locked).'"', false);
        $lockedPage->assertDontSee('action="'.route('payroll.runs.review', $locked).'"', false);
        $lockedPage->assertDontSee('action="'.route('payroll.runs.lock', $locked).'"', false);
        $lockedPage->assertDontSee('action="'.route('payroll.runs.void', $locked).'"', false);
        $lockedPage->assertDontSee('دلیل ابطال');
    }

    public function test_supersede_locked_run_creates_linked_draft_and_keeps_old_checksum_visible(): void
    {
        $context = $this->readyContext();
        $accountant = $context['accountant'];
        $owner = $context['owner'];
        $locked = $this->advanceToLocked($context);
        $oldChecksum = (string) $locked->checksum;
        $oldUrl = route('payroll.runs.show', $locked);

        $page = $this->actingAs($accountant)->get($oldUrl);
        $page->assertOk();
        $page->assertSee($oldChecksum);
        $page->assertSee('ایجاد نسخهٔ جایگزین');
        $page->assertSee('نسخهٔ جایگزین، پیش‌نویس جدیدی از همین دورهٔ کارکرد می‌سازد و دورهٔ قفل‌شده را تغییر نمی‌دهد.');

        $response = $this->actingAs($accountant)->post(route('payroll.runs.supersede', $locked), []);
        $response->assertRedirect($oldUrl);
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('status', 'نسخهٔ جایگزین دورهٔ حقوق ایجاد شد.');

        $old = $locked->fresh();
        /** @var PayrollRun $successor */
        $successor = PayrollRun::withoutGlobalScopes()
            ->where('supersedes_run_id', $old->id)
            ->sole();

        $this->assertSame('locked', $old->status);
        $this->assertSame(6, $old->version);
        $this->assertNull($old->active_key);
        $this->assertSame($successor->id, $old->superseded_by_run_id);
        $this->assertSame($oldChecksum, $old->checksum);
        $this->assertSame('draft', $successor->status);
        $this->assertSame(1, $successor->version);
        $this->assertSame(2, $successor->run_no);
        $this->assertSame($old->id, $successor->supersedes_run_id);
        $this->assertNull($successor->superseded_by_run_id);
        $this->assertNull($successor->checksum);
        $this->assertTrue($successor->is_synthetic);

        $oldPage = $this->actingAs($owner)->get($oldUrl);
        $oldPage->assertOk();
        $oldPage->assertSee($oldChecksum);
        $oldPage->assertSee('مشاهدهٔ نسخهٔ جایگزین');
        $oldPage->assertSee(route('payroll.runs.show', $successor), false);
        $oldPage->assertDontSee('ایجاد نسخهٔ جایگزین');

        $successorPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $successor));
        $successorPage->assertOk();
        $successorPage->assertSee('دورهٔ حقوق '.$context['period']->label());
        $successorPage->assertSee('پیش‌نویس');
        $successorPage->assertSee('دادهٔ ساختگی — غیرتولیدی');
        $successorPage->assertSee('محاسبهٔ حقوق');
        $successorPage->assertSee('هیچ قلم حقوقی برای این دوره محاسبه نشده است.');

        $again = $this->actingAs($accountant)
            ->from($oldUrl)
            ->post(route('payroll.runs.supersede', $old), []);
        $again->assertRedirect($oldUrl);
        $again->assertSessionHasErrors([
            'run' => 'دورهٔ حقوق قفل‌شده برای نسخهٔ جدید معتبر نیست.',
        ]);

        $this->assertSame(
            2,
            PayrollRun::withoutGlobalScopes()->where('company_id', $old->company_id)->count(),
        );
        $this->assertSame(
            1,
            AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_superseded')->count(),
        );
    }

    public function test_version_conflict_and_invalid_transition_return_safe_errors(): void
    {
        $context = $this->readyContext();
        $accountant = $context['accountant'];
        $run = app(PayrollRunService::class)->create(
            $context['company'],
            $context['period'],
            $accountant,
        );
        $showUrl = route('payroll.runs.show', $run);
        $conflictMessage = 'نسخهٔ دورهٔ حقوق تغییر کرده است؛ صفحه را دوباره بارگذاری کنید.';

        $conflict = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.runs.calculate', $run), ['expected_version' => 99]);
        $conflict->assertRedirect($showUrl);
        $conflict->assertSessionHasErrors(['run' => $conflictMessage]);

        $jsonConflict = $this->actingAs($accountant)->postJson(
            route('payroll.runs.calculate', $run),
            ['expected_version' => 99],
        );
        $jsonConflict->assertStatus(422);
        $jsonConflict->assertJsonValidationErrors(['run']);
        $jsonConflict->assertJsonPath('errors.run.0', $conflictMessage);

        $invalid = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.runs.review', $run), ['expected_version' => 1]);
        $invalid->assertRedirect($showUrl);
        $invalid->assertSessionHasErrors([
            'status' => 'تغییر وضعیت دورهٔ حقوق از «draft» به «reviewed» مجاز نیست.',
        ]);

        $jsonInvalid = $this->actingAs($accountant)->postJson(
            route('payroll.runs.review', $run),
            ['expected_version' => 1],
        );
        $jsonInvalid->assertStatus(422);
        $jsonInvalid->assertJsonValidationErrors(['status']);
        $jsonInvalid->assertJsonPath(
            'errors.status.0',
            'تغییر وضعیت دورهٔ حقوق از «draft» به «reviewed» مجاز نیست.',
        );

        $badVersion = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.runs.calculate', $run), ['expected_version' => 'abc']);
        $badVersion->assertSessionHasErrors([
            'expected_version' => 'شمارهٔ نسخهٔ دورهٔ حقوق معتبر نیست.',
        ]);

        $zeroVersion = $this->actingAs($accountant)
            ->from($showUrl)
            ->post(route('payroll.runs.calculate', $run), ['expected_version' => 0]);
        $zeroVersion->assertSessionHasErrors([
            'expected_version' => 'شمارهٔ نسخهٔ دورهٔ حقوق باید دست‌کم ۱ باشد.',
        ]);

        $run->refresh();
        $this->assertSame('draft', $run->status);
        $this->assertSame(1, $run->version);
        $this->assertNull($run->checksum);
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $run->id)->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_reviewed')->count());
    }

    public function test_views_render_expected_persian_labels_without_pii_or_inline_queries(): void
    {
        $context = $this->readyContext([
            'employee_no' => 'EMP-S09-01',
            'first_name' => 'نام‌محرمانه‌آزمون',
            'last_name' => 'فامیل‌محرمانه‌آزمون',
            'insurance_number' => '99887766',
        ]);
        $company = $context['company'];
        $period = $context['period'];
        $accountant = $context['accountant'];
        $employee = $context['employee'];

        $employee->setNationalId('001234567');
        $employee->setBankAccount('1234567890123456');
        $employee->setSheba('IR820540102680020817909002');
        $employee->save();

        AttendanceDay::withoutGlobalScopes()->where('employee_id', $employee->id)->delete();

        $runs = app(PayrollRunService::class);
        $run = $runs->create($company, $period, $accountant);

        try {
            $runs->calculate($run, $accountant, 1);
            $this->fail('Expected preflight failure was not raised.');
        } catch (ValidationException) {
            // The resolved error issue below must remain visible in the
            // resolved section after attendance is restored.
        }

        $this->makeAttendanceDay($employee, $period);
        $runs->calculate($run, $accountant, 1);
        $run->refresh();
        $this->assertSame('calculated', $run->status);
        $this->assertNotNull($run->checksum);

        $index = $this->actingAs($accountant)->get(route('payroll.index'));
        $index->assertOk();
        $index->assertSee('دوره‌های حقوق — کابین حقوق و بیمه ۱۴۰۵');
        $index->assertSee('پیش‌نویس دورهٔ حقوق را برای یک دورهٔ کارکرد بسته‌شده ایجاد کنید؛ محاسبه، بازبینی، تأیید و قفل در صفحهٔ جزئیات انجام می‌شود.');
        $index->assertSee('ایجاد دورهٔ حقوق');
        $index->assertSee('فهرست دوره‌های حقوق');
        $index->assertSee('شمارهٔ اجرا');
        $index->assertSee('دورهٔ کارکرد');
        $index->assertSee('وضعیت');
        $index->assertSee('نسخه');
        $index->assertSee('اثر انگشت');
        $index->assertSee('تعداد اقلام');
        $index->assertSee('عملیات');
        $index->assertSee('مشاهدهٔ جزئیات');
        $index->assertSee('محاسبه‌شده');
        $index->assertSee('دادهٔ ساختگی — غیرتولیدی');
        $index->assertSee(substr((string) $run->checksum, 0, 12));
        $index->assertSee((string) $run->checksum);

        $show = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $show->assertOk();
        $show->assertViewIs('payroll.show');
        $show->assertSee('جزئیات دورهٔ حقوق — کابین حقوق و بیمه ۱۴۰۵');
        $show->assertSee('بازگشت به فهرست دوره‌های حقوق');
        $show->assertSee('دورهٔ حقوق '.$period->label());
        $show->assertSee('شمارهٔ اجرا');
        $show->assertSee('نسخه');
        $show->assertSee('وضعیت');
        $show->assertSee('بستهٔ قواعد');
        $show->assertSee('بستهٔ قواعد آزمایشی چرخهٔ حقوق');
        $show->assertSee('اثر انگشت');
        $show->assertSee('دادهٔ ساختگی — غیرتولیدی');
        $show->assertSee((string) $run->checksum);
        $show->assertSee('پیش‌بررسی حقوق');
        $show->assertSee('خطاهای مسدودکننده');
        $show->assertSee('هشدارها');
        $show->assertSee('هشدار');
        $show->assertSee('بستهٔ قواعد این دوره ساختگی است؛ داده‌ها آزمایشی و غیرتولیدی هستند.');
        $show->assertSee('rule_pack.synthetic');
        $show->assertSee('منبع: بستهٔ قواعد');
        $show->assertSee('دلیل تأیید هشدار');
        $show->assertSee('تأیید هشدار');
        $show->assertSee('موارد رفع‌شده');
        $show->assertSee('employee.no_attendance');
        $show->assertSee('منبع: کارمند');
        $show->assertSee('عملیات دورهٔ حقوق');
        $show->assertSee('بازبینی دورهٔ حقوق');
        $show->assertSee('دلیل ابطال');
        $show->assertSee('ابطال دورهٔ حقوق');
        $show->assertSee('اقلام حقوق کارکنان');
        $show->assertSee('شمارهٔ کارمند');
        $show->assertSee('شناسهٔ قرارداد');
        $show->assertSee('جمع درآمد (ریال)');
        $show->assertSee('کسور (ریال)');
        $show->assertSee('قانونی (ریال)');
        $show->assertSee('خالص (ریال)');
        $show->assertSee('هزینهٔ کارفرما (ریال)');
        $show->assertSee('اثر انگشت');
        $show->assertSee('جمع کل');
        $show->assertSee('ردیف‌های محاسبه');
        $show->assertSee('کلید قاعده');
        $show->assertSee('دسته');
        $show->assertSee('مبلغ (ریال)');
        $show->assertSee('ترتیب');
        $show->assertSee('earning.base_salary');
        $show->assertSee('درآمد');
        $show->assertSee('۱۰۰,۰۰۰,۰۰۰');
        $show->assertSee('EMP-S09-01');

        $piiValues = [
            'نام‌محرمانه‌آزمون',
            'فامیل‌محرمانه‌آزمون',
            '001234567',
            '99887766',
            '1234567890123456',
            'IR820540102680020817909002',
        ];

        foreach ([$index, $show] as $response) {
            $html = (string) $response->getContent();

            foreach ($piiValues as $pii) {
                $this->assertStringNotContainsString($pii, $html);
            }
        }

        $source = (string) file_get_contents(resource_path('views/payroll/index.blade.php'))
            .(string) file_get_contents(resource_path('views/payroll/show.blade.php'));

        foreach (['::query', '::where', 'DB::', '<script', '<style', 'style='] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $source);
        }

        foreach (['national_id', 'insurance_number', 'bank_account', 'sheba'] as $piiField) {
            $this->assertStringNotContainsString($piiField, $source);
        }
    }

    public function test_nav_partial_and_css_file_are_wired(): void
    {
        $context = $this->readyContext();
        $accountant = $context['accountant'];
        $hr = $this->makeUser($context['company'], 'hr');
        $calculated = $this->advanceToCalculated($context);

        $navPath = resource_path('views/partials/nav/payroll.blade.php');
        $this->assertFileExists($navPath);
        $nav = (string) file_get_contents($navPath);
        $this->assertStringContainsString('آمادگی حقوق', $nav);
        $this->assertStringContainsString('دوره‌های حقوق', $nav);
        $this->assertStringContainsString("route('payroll.readiness.index')", $nav);
        $this->assertStringContainsString("route('payroll.index')", $nav);
        $this->assertStringContainsString("request()->routeIs('payroll.index', 'payroll.runs.*')", $nav);
        $this->assertStringContainsString("\$shellUser?->can('payroll.view')", $nav);

        $accountantNav = view('partials.nav.payroll', ['shellUser' => $accountant])->render();
        $this->assertStringContainsString('آمادگی حقوق', $accountantNav);
        $this->assertStringContainsString('دوره‌های حقوق', $accountantNav);
        $this->assertStringContainsString('href="'.route('payroll.index').'"', $accountantNav);
        $this->assertStringContainsString('href="'.route('payroll.readiness.index').'"', $accountantNav);

        $hrNav = view('partials.nav.payroll', ['shellUser' => $hr])->render();
        $this->assertStringNotContainsString('دوره‌های حقوق', $hrNav);
        $this->assertStringNotContainsString('آمادگی حقوق', $hrNav);

        $cssPath = resource_path('css/209-payroll.css');
        $this->assertFileExists($cssPath);
        $css = (string) file_get_contents($cssPath);

        foreach ([
            '.payroll-shell',
            '.payroll-header',
            '.payroll-meta',
            '.payroll-actions',
            '.payroll-issues',
            '.payroll-items',
            '.payroll-checksum',
            ':focus-visible',
            '@media print',
        ] as $needle) {
            $this->assertStringContainsString($needle, $css);
        }

        $appCss = (string) file_get_contents(public_path('css/app.css'));
        $this->assertStringContainsString('.payroll-shell', $appCss);
        $this->assertStringContainsString('.payroll-checksum', $appCss);

        $index = $this->actingAs($accountant)->get(route('payroll.index'));
        $index->assertOk();
        $index->assertSee('payroll-shell', false);
        $index->assertSee('payroll-header', false);
        $index->assertSee('دوره‌های حقوق');

        $show = $this->actingAs($accountant)->get(route('payroll.runs.show', $calculated));
        $show->assertOk();
        $show->assertSee('payroll-shell', false);
        $show->assertSee('payroll-header', false);
        $show->assertSee('payroll-meta', false);
        $show->assertSee('payroll-actions', false);
        $show->assertSee('payroll-issues', false);
        $show->assertSee('payroll-items', false);
        $show->assertSee('payroll-checksum', false);
    }

    public function test_write_routes_are_throttled_and_csrf_forms_include_tokens(): void
    {
        $writeRoutes = [
            'payroll.runs.store',
            'payroll.runs.calculate',
            'payroll.runs.review',
            'payroll.runs.approve',
            'payroll.runs.lock',
            'payroll.runs.void',
            'payroll.runs.supersede',
            'payroll.warnings.acknowledge',
        ];

        foreach ($writeRoutes as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route [{$name}] is missing.");

            $middleware = $route->gatherMiddleware();
            $this->assertContains('web', $middleware);
            $this->assertContains('auth', $middleware);
            $this->assertContains('active', $middleware);
            $this->assertContains('throttle:20,1', $middleware);
            $this->assertContains('POST', $route->methods());
        }

        foreach (['payroll.index', 'payroll.runs.show'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route [{$name}] is missing.");
            $this->assertNotContains('throttle:20,1', $route->gatherMiddleware());
        }

        $context = $this->readyContext();
        $company = $context['company'];
        $period = $context['period'];
        $accountant = $context['accountant'];
        $owner = $context['owner'];
        $this->grantPayrollApprove($owner);

        $index = $this->actingAs($accountant)->get(route('payroll.index'));
        $index->assertOk();
        $indexHtml = (string) $index->getContent();
        $this->assertStringContainsString('action="'.route('payroll.runs.store').'"', $indexHtml);
        $this->assertMatchesRegularExpression('/name="_token"\s+value="[^"]+"/', $indexHtml);
        $this->assertStringContainsString('name="_method" value="POST"', $indexHtml);

        $run = app(PayrollRunService::class)->create($company, $period, $accountant);

        $draftPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $draftPage->assertOk();
        $draftHtml = (string) $draftPage->getContent();
        $this->assertStringContainsString('action="'.route('payroll.runs.calculate', $run).'"', $draftHtml);
        $this->assertStringContainsString('name="expected_version" value="1"', $draftHtml);
        $this->assertMatchesRegularExpression('/name="_token"\s+value="[^"]+"/', $draftHtml);
        $this->assertStringContainsString('name="_method" value="POST"', $draftHtml);

        $runs = app(PayrollRunService::class);
        $runs->calculate($run, $accountant, 1);
        $run->refresh();

        $calculatedPage = $this->actingAs($accountant)->get(route('payroll.runs.show', $run));
        $calculatedPage->assertOk();
        $calculatedHtml = (string) $calculatedPage->getContent();
        $this->assertStringContainsString('action="'.route('payroll.runs.review', $run).'"', $calculatedHtml);
        $this->assertStringContainsString('action="'.route('payroll.runs.void', $run).'"', $calculatedHtml);
        $this->assertStringContainsString('name="expected_version" value="2"', $calculatedHtml);
        $this->assertGreaterThanOrEqual(3, substr_count($calculatedHtml, 'name="_method" value="POST"'));
        $this->assertMatchesRegularExpression('/name="_token"\s+value="[^"]+"/', $calculatedHtml);

        $runs->review($run, $accountant, 2);
        $run->refresh();

        $reviewedOwnerPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $reviewedOwnerPage->assertOk();
        $reviewedHtml = (string) $reviewedOwnerPage->getContent();
        $this->assertStringContainsString('action="'.route('payroll.runs.approve', $run).'"', $reviewedHtml);
        $this->assertStringContainsString('action="'.route('payroll.runs.void', $run).'"', $reviewedHtml);
        $this->assertStringContainsString('name="expected_version" value="3"', $reviewedHtml);
        $this->assertGreaterThanOrEqual(2, substr_count($reviewedHtml, 'name="_method" value="POST"'));
        $this->assertMatchesRegularExpression('/name="_token"\s+value="[^"]+"/', $reviewedHtml);

        $this->acknowledgeRulePackWarning($run, $accountant);
        $runs->approve($run, $owner, 3);
        $run->refresh();

        $approvedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $approvedPage->assertOk();
        $approvedHtml = (string) $approvedPage->getContent();
        $this->assertStringContainsString('action="'.route('payroll.runs.lock', $run).'"', $approvedHtml);
        $this->assertStringContainsString('name="expected_version" value="4"', $approvedHtml);
        $this->assertStringContainsString('name="_method" value="POST"', $approvedHtml);
        $this->assertMatchesRegularExpression('/name="_token"\s+value="[^"]+"/', $approvedHtml);

        $runs->lock($run, $owner, 4);
        $run->refresh();

        $lockedPage = $this->actingAs($owner)->get(route('payroll.runs.show', $run));
        $lockedPage->assertOk();
        $lockedHtml = (string) $lockedPage->getContent();
        $this->assertStringContainsString('action="'.route('payroll.runs.supersede', $run).'"', $lockedHtml);
        $this->assertStringContainsString('name="expected_version" value="5"', $lockedHtml);
        $this->assertStringContainsString('name="_method" value="POST"', $lockedHtml);
        $this->assertMatchesRegularExpression('/name="_token"\s+value="[^"]+"/', $lockedHtml);

        $this->assertSame(0, PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->whereNull('acknowledged_at')
            ->where('code', 'rule_pack.synthetic')
            ->count());
    }
}
