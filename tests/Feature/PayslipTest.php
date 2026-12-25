<?php

namespace Tests\Feature;

use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollItem;
use App\Models\PayrollPreflightIssue;
use App\Models\PayslipSnapshot;
use App\Models\RulePack;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PayslipService;
use App\Services\Payroll\PreflightService;
use App\Services\Rules\RulePackRegistry;
use App\Support\Audit\AuditMap;
use App\Support\Jalali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PayslipTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const INTEGRITY = 'رونوشت فیش حقوقی با اثر انگشت خود هم‌خوانی ندارد؛ چاپ متوقف شد.';

    private const NOT_READY = 'فیش حقوقی فقط برای دورهٔ حقوق تأییدشده یا قفل‌شده تولید می‌شود.';

    private const FORBIDDEN = 'اجازهٔ مشاهدهٔ فیش‌های حقوق را ندارید.';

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

    /**
     * @return array<string, mixed> readyContext plus the approved run
     */
    private function approvedContext(array $employeeOverrides = []): array
    {
        $context = $this->readyContext($employeeOverrides);
        $runs = app(PayrollRunService::class);
        $run = $runs->create($context['company'], $context['period'], $context['accountant']);
        $run = $runs->calculate($run, $context['accountant'], 1);
        $run = $runs->review($run, $context['accountant'], 2);
        $issue = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->where('code', 'rule_pack.synthetic')
            ->whereNull('resolved_at')
            ->sole();
        app(PreflightService::class)->acknowledgeWarning($issue, $context['accountant'], 'دلیل آزمایشی تأیید هشدار');
        $context['run'] = $runs->approve($run, $context['owner'], 3);

        return $context;
    }

    /**
     * Synthetic fixture: clone the calculated item and its lines for extra
     * employees (inserts bypass nothing that the payslip service reads).
     */
    private function addClonedItems(array $context, int $count): void
    {
        $item = DB::table('payroll_items')->where('payroll_run_id', $context['run']->id)->first();
        $lines = DB::table('payroll_item_lines')->where('payroll_item_id', $item->id)->get();

        for ($i = 1; $i <= $count; $i++) {
            $employee = $this->makeEmployee($context['company'], ['employee_no' => sprintf('SYN-%04d', $i)]);
            $row = (array) $item;
            unset($row['id']);
            $row['employee_id'] = $employee->id;
            $itemId = DB::table('payroll_items')->insertGetId($row);

            DB::table('payroll_item_lines')->insert($lines->map(static function ($line) use ($itemId): array {
                $data = (array) $line;
                unset($data['id']);
                $data['payroll_item_id'] = $itemId;

                return $data;
            })->all());
        }
    }

    private function generate(array $context): array
    {
        return app(PayslipService::class)->generate($context['company'], $context['run'], $context['accountant']);
    }

    private function firstSnapshot(array $context): PayslipSnapshot
    {
        return app(PayslipService::class)->snapshotsForRun($context['run'])->first();
    }

    private function tamper(PayslipSnapshot $snapshot): void
    {
        $payload = $snapshot->snapshot_json;
        $payload['totals']['net_rial']++;

        DB::table('payslip_snapshots')->where('id', $snapshot->id)->update([
            'snapshot_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function expectError(callable $callback, string $key, string $message): void
    {
        try {
            $callback();
        } catch (ValidationException $exception) {
            $this->assertSame($message, $exception->errors()[$key][0] ?? null);

            return;
        }

        $this->fail("Expected ValidationException for [{$key}].");
    }

    public function test_generate_requires_approved_or_locked_run_and_payslips_view(): void
    {
        $context = $this->readyContext();
        $draft = app(PayrollRunService::class)->create($context['company'], $context['period'], $context['accountant']);
        $service = app(PayslipService::class);

        foreach (['draft', 'preflight_failed', 'calculated', 'reviewed', 'void'] as $status) {
            DB::table('payroll_runs')->where('id', $draft->id)->update(['status' => $status]);
            $this->expectError(
                fn () => $service->generate($context['company'], $draft, $context['accountant']),
                'run',
                self::NOT_READY,
            );
        }

        $hr = $this->makeUser($context['company'], 'hr');

        try {
            $service->generate($context['company'], $draft, $hr);
            $this->fail('HR must not generate payslips.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(self::FORBIDDEN, $exception->getMessage());
        }

        $this->assertSame(0, PayslipSnapshot::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payslip.generated')->count());
    }

    public function test_generate_creates_immutable_snapshots_with_canonical_checksums_for_every_item(): void
    {
        $context = $this->approvedContext();
        $this->addClonedItems($context, 2);

        $result = $this->generate($context);

        $this->assertSame(['run_id' => $context['run']->id, 'generated' => 3, 'existing' => 0, 'total' => 3], $result);

        $snapshots = app(PayslipService::class)->snapshotsForRun($context['run']);
        $this->assertCount(3, $snapshots);

        foreach ($snapshots as $snapshot) {
            $payload = $snapshot->snapshot_json;
            $item = PayrollItem::withoutGlobalScopes()->findOrFail($snapshot->payroll_item_id);

            $this->assertSame('IRR', $payload['currency']);
            $this->assertEquals($item->snapshot['totals'], $payload['totals']);
            $this->assertNotEmpty($payload['lines']);
            $this->assertSame('حقوق پایه', collect($payload['lines'])->firstWhere('rule_key', 'earning.base_salary')['label_fa']);
            $this->assertSame($context['accountant']->id, $snapshot->generated_by);
            $this->assertSame($this->canonicalHash($payload), $snapshot->checksum);
        }
    }

    public function test_generate_is_idempotent_and_does_not_overwrite_existing_snapshots(): void
    {
        $context = $this->approvedContext();
        $this->generate($context);
        $before = DB::table('payslip_snapshots')->get()->toArray();

        $this->travel(1)->days();
        $result = $this->generate($context);

        $this->assertSame(['run_id' => $context['run']->id, 'generated' => 0, 'existing' => 1, 'total' => 1], $result);
        $this->assertEquals($before, DB::table('payslip_snapshots')->get()->toArray());
        $this->assertSame(2, AuditLog::withoutGlobalScopes()->where('action', 'payslip.generated')->count());

        // A corrupt existing row stops generation before anything new is written.
        $this->addClonedItems($context, 1);
        $this->tamper($this->firstSnapshot($context));
        $this->expectError(fn () => $this->generate($context), 'payslip', self::INTEGRITY);
        $this->assertSame(1, DB::table('payslip_snapshots')->count());
    }

    public function test_snapshot_survives_employee_contract_and_allowance_profile_edits(): void
    {
        $context = $this->approvedContext();
        $this->generate($context);
        $before = $this->firstSnapshot($context);

        $context['employee']->update(['first_name' => 'تغییریافته', 'employee_no' => 'NEW-1', 'hire_date' => '2021-01-01']);
        $context['contract']->forceFill(['base_salary_rial' => 1])->saveQuietly();
        ContractAllowance::withoutGlobalScopes()->where('contract_id', $context['contract']->id)->delete();
        $context['company']->update(['name' => 'نام جدید شرکت']);
        $this->generate($context);

        $after = $this->firstSnapshot($context);
        $this->assertSame($before->checksum, $after->checksum);
        $this->assertEquals($before->snapshot_json, $after->snapshot_json);

        $this->actingAs($context['owner'])->get(route('payslips.print', $after->id))
            ->assertOk()
            ->assertSee($before->snapshot_json['employee_name'])
            ->assertDontSee('تغییریافته')
            ->assertDontSee('نام جدید شرکت');
    }

    public function test_snapshot_payload_and_views_contain_no_national_id_insurance_bank_or_sheba(): void
    {
        $context = $this->approvedContext(['insurance_number' => '99887766']);
        $this->generate($context);
        $employee = $context['employee']->fresh();
        $snapshot = $this->firstSnapshot($context);

        $secrets = [
            Crypt::decryptString($employee->national_id_encrypted),
            (string) $employee->national_id_hash,
            '99887766',
            Crypt::decryptString($employee->bank_account_encrypted),
            Crypt::decryptString($employee->sheba_encrypted),
        ];

        $this->actingAs($context['owner']);
        $outputs = [
            json_encode($snapshot->snapshot_json, JSON_UNESCAPED_UNICODE),
            $this->get(route('payslips.print', $snapshot->id))->getContent(),
            $this->get(route('payslips.batch', $context['run']->id))->getContent(),
            $this->get(route('payslips.index', ['run' => $context['run']->id]))->getContent(),
        ];

        foreach ($outputs as $output) {
            foreach ($secrets as $secret) {
                $this->assertStringNotContainsString($secret, $output);
            }
        }

        foreach (['national_id', 'insurance_number', 'bank_account', 'sheba', 'address', 'phone', 'birth_date'] as $key) {
            $this->assertArrayNotHasKey($key, $snapshot->snapshot_json);
        }
    }

    public function test_integrity_failure_blocks_single_and_batch_print_with_exact_error(): void
    {
        $context = $this->approvedContext();
        $this->addClonedItems($context, 1);
        $this->generate($context);
        $snapshot = app(PayslipService::class)->snapshotsForRun($context['run'])->last();
        $this->tamper($snapshot);
        $this->actingAs($context['owner']);

        foreach ([route('payslips.print', $snapshot->id), route('payslips.batch', $context['run']->id)] as $url) {
            $this->get($url)
                ->assertRedirect(route('payslips.index'))
                ->assertSessionHasErrors(['payslip' => self::INTEGRITY]);
        }

        $this->followingRedirects()->get(route('payslips.print', $snapshot->id))
            ->assertSee(self::INTEGRITY)
            ->assertDontSee('payslip-page');
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->whereIn('action', ['payslip.printed', 'payslip.batch_printed'])->count());
    }

    public function test_owner_and_accountant_can_view_generate_print_while_hr_and_employee_get_403(): void
    {
        $context = $this->approvedContext();
        $run = $context['run'];
        $this->generate($context);
        $id = $this->firstSnapshot($context)->id;

        foreach (['owner', 'accountant'] as $role) {
            $this->actingAs($context[$role]);
            $this->get(route('payslips.index'))->assertOk()->assertSee('فیش‌های حقوق');
            $this->post(route('payslips.generate', $run->id))->assertRedirect(route('payslips.index', ['run' => $run->id]));
            $this->get(route('payslips.print', $id))->assertOk();
            $this->get(route('payslips.batch', $run->id))->assertOk();
        }

        $employeeUser = User::factory()->create(['company_id' => $context['company']->id, 'status' => 'active']);

        foreach ([$this->makeUser($context['company'], 'hr'), $employeeUser] as $user) {
            $this->actingAs($user);
            $this->get(route('payslips.index'))->assertForbidden();
            $this->post(route('payslips.generate', $run->id))->assertForbidden();
            $this->get(route('payslips.print', $id))->assertForbidden();
            $this->get(route('payslips.batch', $run->id))->assertForbidden();
            $this->get(route('dashboard'))->assertDontSee(route('payslips.index'));
        }
    }

    public function test_other_company_run_snapshot_and_actor_are_rejected_with_404_or_403(): void
    {
        $context = $this->approvedContext();
        $this->generate($context);
        $id = $this->firstSnapshot($context)->id;
        $other = $this->makeCompany();
        $otherOwner = $this->makeUser($other, 'owner');

        try {
            app(PayslipService::class)->generate($context['company'], $context['run'], $otherOwner);
            $this->fail('Other-company actor must be rejected.');
        } catch (AuthorizationException $exception) {
            $this->assertSame(self::FORBIDDEN, $exception->getMessage());
        }

        $this->actingAs($otherOwner);
        $this->get(route('payslips.index', ['run' => $context['run']->id]))->assertNotFound();
        $this->post(route('payslips.generate', $context['run']->id))->assertNotFound();
        $this->get(route('payslips.print', $id))->assertNotFound();
        $this->get(route('payslips.batch', $context['run']->id))->assertNotFound();
    }

    public function test_single_a4_print_renders_persian_labels_totals_synthetic_badge_and_negative_notice(): void
    {
        $context = $this->approvedContext();
        $item = DB::table('payroll_items')->where('payroll_run_id', $context['run']->id)->first();
        $data = json_decode($item->snapshot, true);
        $data['totals']['net_rial'] = -1234;
        DB::table('payroll_items')->where('id', $item->id)->update(['snapshot' => json_encode($data)]);
        $this->generate($context);
        $snapshot = $this->firstSnapshot($context);

        $response = $this->actingAs($context['owner'])->get(route('payslips.print', $snapshot->id))->assertOk();

        foreach ([
            'فیش حقوقی', 'شرکت:', 'شمارهٔ کارمند:', 'نام کارمند:', 'دورهٔ کارکرد:', 'شمارهٔ اجرا:', 'تاریخ تولید:',
            'شرح', 'دسته', 'مبلغ (ریال)', 'جمع درآمد (ریال)', 'کسور (ریال)', 'قانونی (ریال)', 'خالص پرداختی (ریال)',
            'هزینهٔ کارفرما (ریال)', 'دادهٔ ساختگی — غیرتولیدی', 'خالص منفی محاسبه‌شده — نیازمند بازبینی',
            'این فیش از رونوشت تغییرناپذیر دورهٔ حقوق تولید شده است.', 'برای چاپ از منوی مرورگر استفاده کنید.',
            '-۱۲۳۴', $snapshot->checksum,
        ] as $text) {
            $response->assertSee($text);
        }

        $response->assertDontSee('<form', false)->assertDontSee('<script', false)->assertDontSee('<nav', false);
    }

    public function test_batch_print_paginates_250_per_page_in_employee_order_and_clamps_page(): void
    {
        $context = $this->approvedContext();
        $this->addClonedItems($context, 250);
        $this->assertSame(251, $this->generate($context)['total']);
        $service = app(PayslipService::class);

        $first = $service->batchPage($context['run'], 1);
        $second = $service->batchPage($context['run'], 2);

        $this->assertSame([251, 2, 250], [$first['total'], $first['last_page'], $first['snapshots']->count()]);
        $this->assertSame(1, $second['snapshots']->count());
        $ids = $first['snapshots']->concat($second['snapshots'])->pluck('employee_id')->all();
        $sorted = $ids;
        sort($sorted);
        $this->assertSame($sorted, $ids);
        $this->assertSame(2, $service->batchPage($context['run'], 99)['page']);
        $this->assertSame(1, $service->batchPage($context['run'], -5)['page']);

        $this->actingAs($context['owner']);
        $html = $this->get(route('payslips.batch', $context['run']->id))->assertOk()
            ->assertSee('صفحهٔ ۱ از ۲ — حداکثر ۲۵۰ فیش در هر صفحه')->getContent();
        $this->assertSame(250, substr_count($html, 'class="payslip-page"'));

        $html = $this->get(route('payslips.batch', ['run' => $context['run']->id, 'page' => 99]))->assertOk()
            ->assertSee('صفحهٔ ۲ از ۲')->getContent();
        $this->assertSame(1, substr_count($html, 'class="payslip-page"'));
    }

    public function test_batch_print_validation_rejects_non_integer_and_zero_page(): void
    {
        $context = $this->approvedContext();
        $this->actingAs($context['owner']);
        $url = fn (string $page): string => route('payslips.batch', ['run' => $context['run']->id, 'page' => $page]);

        $this->get($url('abc'))->assertRedirect()->assertSessionHasErrors(['page' => 'شمارهٔ صفحه معتبر نیست.']);
        $this->get($url('0'))->assertRedirect()->assertSessionHasErrors(['page' => 'شمارهٔ صفحه باید دست‌کم ۱ باشد.']);
        $this->getJson($url('0'))->assertStatus(422);
        $this->get(route('payslips.index', ['run' => 'abc']))
            ->assertSessionHasErrors(['run' => 'شناسهٔ دورهٔ حقوق معتبر نیست.']);
        $this->get(route('payslips.index', ['run' => 0]))
            ->assertSessionHasErrors(['run' => 'شناسهٔ دورهٔ حقوق باید دست‌کم ۱ باشد.']);

        // No snapshots yet: an empty batch renders no payslip blocks.
        $this->get($url('1'))->assertOk()->assertDontSee('class="payslip-page"', false);
    }

    public function test_snapshot_model_rejects_update_and_delete_and_corrupt_payload_fails_closed(): void
    {
        $context = $this->approvedContext();
        $this->generate($context);
        $snapshot = $this->firstSnapshot($context);
        $message = 'رونوشت فیش حقوقی تغییرناپذیر است و قابل ویرایش یا حذف نیست.';

        foreach ([fn () => $snapshot->update(['employee_id' => 1, 'generated_at' => now()->addDay()]), fn () => $snapshot->delete()] as $write) {
            try {
                $write();
                $this->fail('Snapshot write must be rejected.');
            } catch (LogicException $exception) {
                $this->assertSame($message, $exception->getMessage());
            }
        }

        $valid = $snapshot->fresh()->snapshot_json;

        foreach ([['totals' => $valid['totals']], array_merge($valid, ['lines' => ['a' => 1]])] as $corrupt) {
            $copy = $snapshot->fresh();
            $copy->setAttribute('snapshot_json', $corrupt);
            $copy->setAttribute('checksum', $this->canonicalHash($corrupt));
            $this->expectError(fn () => app(PayslipService::class)->assertIntegrity($copy), 'payslip', self::INTEGRITY);
        }

        // Incomplete source items are refused without writes.
        $this->addClonedItems($context, 1);
        DB::table('payroll_items')->orderByDesc('id')->limit(1)->update(['snapshot' => '[]']);
        $this->expectError(fn () => $this->generate($context), 'run', 'داده‌های قلم حقوق برای تولید فیش کامل نیست.');
        $this->assertSame(1, DB::table('payslip_snapshots')->count());
    }

    public function test_print_and_batch_emit_audits_without_pii_or_raw_rows(): void
    {
        $context = $this->approvedContext();
        $this->generate($context);
        $snapshot = $this->firstSnapshot($context);
        $this->actingAs($context['owner']);
        $this->get(route('payslips.print', $snapshot->id))->assertOk();
        $this->get(route('payslips.batch', $context['run']->id))->assertOk();

        $audits = AuditLog::withoutGlobalScopes()->where('action', 'like', 'payslip.%')->orderBy('id')->get();

        $this->assertSame(['payslip.generated', 'payslip.printed', 'payslip.batch_printed'], $audits->pluck('action')->all());
        $this->assertSame(['run_id', 'snapshots_generated', 'snapshots_existing', 'total'], array_keys($audits[0]->after_json));
        $this->assertSame(['payslip_id', 'run_id', 'checksum'], array_keys($audits[1]->after_json));
        $this->assertSame(
            ['run_id', 'page', 'per_page', 'count', 'total', 'first_payslip_id', 'last_payslip_id'],
            array_keys($audits[2]->after_json),
        );

        $encoded = $audits->toJson(JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($context['employee']->last_name, $encoded);
        $this->assertStringNotContainsString($context['employee']->employee_no, $encoded);

        foreach ($audits->pluck('action') as $action) {
            $this->assertArrayHasKey($action, AuditMap::all()['actions']);
        }
    }

    public function test_http_generate_list_print_batch_and_nav_are_wired(): void
    {
        $context = $this->approvedContext();
        $this->addClonedItems($context, 250);
        $run = $context['run'];
        $this->actingAs($context['accountant']);

        $this->get(route('dashboard'))->assertOk()->assertSee(route('payslips.index'));
        $this->get(route('payslips.index'))->assertOk()->assertSee('تولید فیش‌های حقوق');
        $this->post(route('payslips.generate', $run->id))->assertRedirect(route('payslips.index', ['run' => $run->id]));

        $this->get(route('payslips.index', ['run' => $run->id]))->assertOk()
            ->assertSee('چاپ گروهی (حداکثر ۲۵۰ در هر صفحه)')
            ->assertSee('چاپ A4')
            ->assertSee('صفحهٔ بعد');
        $this->get(route('payslips.index', ['run' => $run->id, 'page' => 2]))->assertOk()->assertSee('صفحهٔ قبل');
        $this->get(route('payslips.print', $this->firstSnapshot($context)->id))->assertOk();
        $this->get(route('payslips.batch', ['run' => $run->id, 'page' => 2]))->assertOk()->assertSee('صفحهٔ ۲ از ۲');

        $audit = AuditLog::withoutGlobalScopes()->latest('id')->first();
        $this->assertSame('payslip.batch_printed', $audit->action);
        $this->assertSame([2, 250, 1, 251], [
            $audit->after_json['page'], $audit->after_json['per_page'],
            $audit->after_json['count'], $audit->after_json['total'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function canonicalHash(array $payload): string
    {
        $canonical = function (mixed $value) use (&$canonical): mixed {
            if (! is_array($value)) {
                return $value;
            }

            if (! array_is_list($value)) {
                ksort($value);
            }

            return array_map($canonical, $value);
        };

        return hash('sha256', json_encode($canonical($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
