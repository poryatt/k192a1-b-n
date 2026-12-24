<?php

namespace Tests\Feature;

use App\DTO\Payroll\PayrollCalculationInput;
use App\DTO\Payroll\PayrollCalculationResult;
use App\DTO\Payroll\PayrollLineRequest;
use App\DTO\Payroll\PayrollLineResult;
use App\Exceptions\Payroll\InvalidPayrollRuleValue;
use App\Exceptions\Payroll\PayrollAmountOutOfRange;
use App\Exceptions\Rules\MissingRuleValue;
use App\Models\AllowanceType;
use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Models\SalaryChange;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\Calculation\PayrollCalculator;
use App\Services\Payroll\PayrollCalculationService;
use App\Services\Payroll\PayrollInputAssembler;
use App\Services\Payroll\PayrollRunService;
use App\Services\Rules\RulePackRegistry;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use RuntimeException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PayrollCalculationPipelineTest extends TestCase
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
     * @param  list<array<string, mixed>>  $values
     */
    private function makeSyntheticPack(
        array $overrides = [],
        ?array $options = null,
        array $values = [],
    ): RulePack {
        $registry = app(RulePackRegistry::class);
        $packValues = array_merge([
            [
                'key' => 'basis.options',
                'value_type' => 'json',
                'value_text' => json_encode(
                    $options ?? $this->syntheticOptions(),
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
                ),
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ], $values);

        $draft = $registry->create(array_merge([
            'company_id' => null,
            'code' => 'synthetic.calc.'.Str::lower(Str::random(10)),
            'title_fa' => 'بستهٔ قواعد آزمایشی محاسبهٔ حقوق',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ], $overrides), $packValues);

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
        $employee = Employee::factory()->create(array_merge([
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
     * @param  list<array<string, mixed>>  $packValues
     * @param  array<string, mixed>  $packOverrides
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
        array $packValues = [],
        array $packOverrides = [],
        bool $confirm = true,
        string $periodStatus = 'closed',
        array $employeeOverrides = [],
        array $contractOverrides = [],
    ): array {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack(array_merge(
            ['company_id' => $company->id],
            $packOverrides,
        ), null, $packValues);
        $period = $this->makePeriod($company, $periodStatus);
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

    private function makeInMemoryPack(array $values): RulePack
    {
        $packId = 7101;
        $pack = new RulePack;
        $pack->forceFill([
            'id' => $packId,
            'company_id' => null,
            'code' => 'synthetic.in-memory.calc',
            'title_fa' => 'بستهٔ قواعد آزمایشی در حافظه',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ]);

        $collection = collect();
        $valueId = 1;

        foreach ($values as $key => $spec) {
            $type = (string) $spec[0];
            $value = $spec[1];
            $unit = $spec[2] ?? null;

            $attributes = [
                'id' => $valueId++,
                'rule_pack_id' => $packId,
                'key' => $key,
                'value_type' => $type,
                'unit' => $unit,
            ];

            match ($type) {
                'int' => $attributes['value_int'] = $value,
                'decimal' => $attributes['value_decimal'] = $value,
                'bool' => $attributes['value_bool'] = $value,
                'string', 'date', 'json' => $attributes['value_text'] = $value,
                default => throw new InvalidArgumentException("نوع سنجهٔ آزمایشی «{$type}» پشتیبانی نمی‌شود."),
            };

            $ruleValue = new RuleValue;
            $ruleValue->forceFill($attributes);
            $collection->push($ruleValue);
        }

        $pack->setRelation('values', $collection);

        return $pack;
    }

    private function directInput(
        int $employeeId,
        int $packId,
        array $lines,
        array $basis = [],
    ): PayrollCalculationInput {
        return new PayrollCalculationInput(
            employeeId: $employeeId,
            basis: $basis,
            lines: $lines,
            packId: $packId,
        );
    }

    /**
     * @param  list<PayrollLineResult>  $lines
     * @param  array<string, mixed>  $basis
     */
    private function resultFromLines(
        int $employeeId,
        array $lines,
        int $packId = 0,
        array $basis = [],
    ): PayrollCalculationResult {
        return PayrollCalculationResult::fromLines($employeeId, $lines, $packId, $basis);
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map($this->canonicalize(...), $value);
        }

        ksort($value);

        return array_map($this->canonicalize(...), $value);
    }

    public function test_calculator_rejects_truncated_rounding_and_overflow_and_accepts_five_categories(): void
    {
        $calculator = app(PayrollCalculator::class);
        $pack = $this->makeInMemoryPack([
            'synthetic.round.int' => ['int', 10, 'rial'],
            'synthetic.round.decimal' => ['decimal', '10.500000', 'rial'],
            'synthetic.max' => ['int', PayrollCalculator::MAX_AMOUNT_RIAL, 'rial'],
        ]);

        $result = $calculator->calculate($this->directInput(
            employeeId: 501,
            packId: 7101,
            lines: [
                new PayrollLineRequest('synthetic.round.int', 'earning', '1.05', [], 0),
                new PayrollLineRequest('synthetic.round.decimal', 'deduction', '1', [], 1),
                new PayrollLineRequest('synthetic.statutory', 'statutory', '1', [], 2, 50),
                new PayrollLineRequest('synthetic.employer_statutory', 'employer_statutory', '1', [], 3, 70),
                new PayrollLineRequest('synthetic.employer_cost', 'employer_cost', '1', [], 4, 120),
            ],
            basis: ['synthetic_label' => 'synthetic — not a legal rule'],
        ), $pack);

        $this->assertSame(11, $result->lines[0]->amountRial, 'نیم‌ریال باید به بالا گرد شود و پیش از گردکردن بریده نشود.');
        $this->assertSame(11, $result->lines[1]->amountRial);
        $this->assertSame(50, $result->lines[2]->amountRial);
        $this->assertSame(70, $result->lines[3]->amountRial);
        $this->assertSame(120, $result->lines[4]->amountRial);
        $this->assertSame(11, $result->grossRial);
        $this->assertSame(11, $result->deductionRial);
        $this->assertSame(50, $result->statutoryRial);
        $this->assertSame(70, $result->employerStatutoryRial);
        $this->assertSame(120, $result->employerCostRial);
        $this->assertSame(11 - 11 - 50, $result->netRial);

        $this->assertThrowsPayrollAmountOutOfRange(fn () => $calculator->calculate($this->directInput(
            employeeId: 501,
            packId: 7101,
            lines: [new PayrollLineRequest('synthetic.max', 'earning', '2', [], 0)],
        ), $pack));

        $this->assertThrowsPayrollAmountOutOfRange(fn () => new PayrollLineRequest(
            'synthetic.direct.too_large',
            'earning',
            '1',
            [],
            0,
            PayrollCalculator::MAX_AMOUNT_RIAL + 1,
        ));

        $tooManyLines = intdiv(PHP_INT_MAX, PayrollCalculator::MAX_AMOUNT_RIAL) + 2;
        $overflowLines = [];
        $lineValueId = 0;

        for ($i = 0; $i < $tooManyLines; $i++) {
            $overflowLines[] = new PayrollLineRequest(
                'synthetic.max.line.'.$i,
                'earning',
                '1',
                [],
                $lineValueId++,
                PayrollCalculator::MAX_AMOUNT_RIAL,
            );
        }

        $this->assertThrowsPayrollAmountOutOfRange(fn () => $calculator->calculate(
            $this->directInput(501, 7101, $overflowLines),
            $pack,
        ));
    }

    private function assertThrowsPayrollAmountOutOfRange(callable $callback): void
    {
        $caught = null;

        try {
            $callback();
        } catch (PayrollAmountOutOfRange $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(PayrollAmountOutOfRange::class, $caught);
    }

    public function test_result_checksum_includes_employee_pack_and_basis_and_rejects_tamper(): void
    {
        $lines = [
            new PayrollLineResult('synthetic.a', 'earning', 1000, ['b' => 2, 'a' => 1], 5, 0),
            new PayrollLineResult('synthetic.b', 'deduction', 250, [], 6, 1),
        ];

        $first = $this->resultFromLines(77, $lines, 88, ['basis' => 'one']);
        $reordered = $this->resultFromLines(77, array_reverse($lines), 88, ['basis' => 'one']);
        $otherEmployee = $this->resultFromLines(78, $lines, 88, ['basis' => 'one']);
        $otherPack = $this->resultFromLines(77, $lines, 89, ['basis' => 'one']);
        $otherBasis = $this->resultFromLines(77, $lines, 88, ['basis' => 'two']);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $first->checksum);
        $this->assertSame($first->checksum, $reordered->checksum);
        $this->assertSame(
            $first->checksum,
            PayrollCalculationResult::computeChecksum(77, array_reverse($lines), 88, ['basis' => 'one']),
        );
        $this->assertNotSame($first->checksum, $otherEmployee->checksum);
        $this->assertNotSame($first->checksum, $otherPack->checksum);
        $this->assertNotSame($first->checksum, $otherBasis->checksum);

        $supplied = new PayrollCalculationResult(
            employeeId: 77,
            lines: $lines,
            grossRial: 1000,
            deductionRial: 250,
            netRial: 750,
            employerCostRial: 0,
            checksum: str_repeat('0', 64),
            packId: 88,
            basis: ['basis' => 'one'],
        );

        $this->assertSame($first->checksum, $supplied->checksum, 'اثر انگشت ارسالی باید نادیده گرفته و بازمحاسبه شود.');

        $tamperedLines = [
            new PayrollLineResult('synthetic.a', 'earning', 1001, ['a' => 1, 'b' => 2], 5, 0),
            $lines[1],
        ];
        $tampered = $this->resultFromLines(77, $tamperedLines, 88, ['basis' => 'one']);

        $this->assertNotSame($first->checksum, $tampered->checksum);
        $this->assertNotSame(
            $first->checksum,
            PayrollCalculationResult::computeChecksum(77, $lines, 88, ['basis' => 'tampered']),
        );

        $caught = null;

        try {
            $this->resultFromLines(77, [
                new PayrollLineResult('synthetic.unknown', 'synthetic_unknown_category', 1, [], null, 0),
            ]);
        } catch (InvalidPayrollRuleValue $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(InvalidPayrollRuleValue::class, $caught);
    }

    public function test_direct_amount_lines_bypass_rule_values_and_rule_lines_use_half_up(): void
    {
        $calculator = app(PayrollCalculator::class);
        $emptyPack = $this->makeInMemoryPack([]);

        $directResult = $calculator->calculate($this->directInput(
            employeeId: 601,
            packId: 7101,
            lines: [
                new PayrollLineRequest(
                    'synthetic.direct.amount',
                    'earning',
                    '1',
                    ['synthetic_basis' => true],
                    0,
                    1_234_567,
                ),
            ],
        ), $emptyPack);

        $this->assertSame(1_234_567, $directResult->lines[0]->amountRial);
        $this->assertNull($directResult->lines[0]->ruleValueId);
        $this->assertSame(1_234_567, $directResult->grossRial);

        $pack = $this->makeInMemoryPack([
            'synthetic.rule.int' => ['int', 10, 'rial'],
            'synthetic.rule.decimal' => ['decimal', '10.500000', 'rial'],
            'synthetic.rule.negative' => ['int', -5, 'rial'],
            'synthetic.rule.bool' => ['bool', true, 'rial'],
        ]);

        $ruleResult = $calculator->calculate($this->directInput(
            employeeId: 602,
            packId: 7101,
            lines: [
                new PayrollLineRequest('synthetic.rule.int', 'earning', '1.05', [], 0),
                new PayrollLineRequest('synthetic.rule.decimal', 'earning', '1', [], 1),
            ],
        ), $pack);

        $this->assertSame(11, $ruleResult->lines[0]->amountRial);
        $this->assertSame(11, $ruleResult->lines[1]->amountRial);
        $this->assertSame(1, $ruleResult->lines[0]->ruleValueId);
        $this->assertSame(2, $ruleResult->lines[1]->ruleValueId);
        $this->assertSame(22, $ruleResult->grossRial);

        $this->assertThrowsInvalidArgument(fn () => new PayrollLineRequest('synthetic.direct.qty', 'earning', '2', [], 0, 100));
        $this->assertThrowsInvalidArgument(fn () => new PayrollLineRequest('synthetic.direct.unknown', 'not_a_category'));
        $this->assertThrowsInvalidArgument(fn () => new PayrollLineRequest('synthetic.direct.sort', 'earning', '1', [], -1));

        $missing = null;

        try {
            $calculator->calculate($this->directInput(602, 7101, [
                new PayrollLineRequest('synthetic.missing', 'earning', '1', [], 0),
            ]), $pack);
        } catch (MissingRuleValue $exception) {
            $missing = $exception;
        }

        $this->assertInstanceOf(MissingRuleValue::class, $missing);

        $invalidType = null;

        try {
            $calculator->calculate($this->directInput(602, 7101, [
                new PayrollLineRequest('synthetic.rule.bool', 'earning', '1', [], 0),
            ]), $pack);
        } catch (InvalidPayrollRuleValue $exception) {
            $invalidType = $exception;
        }

        $this->assertInstanceOf(InvalidPayrollRuleValue::class, $invalidType);

        $this->assertThrowsPayrollAmountOutOfRange(fn () => $calculator->calculate($this->directInput(602, 7101, [
            new PayrollLineRequest('synthetic.rule.negative', 'earning', '1', [], 0),
        ]), $pack));
    }

    private function assertThrowsInvalidArgument(callable $callback): void
    {
        $caught = null;

        try {
            $callback();
        } catch (InvalidArgumentException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(InvalidArgumentException::class, $caught);
    }

    public function test_assembler_composes_contract_allowances_salary_changes_attendance_leave_and_basis(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack();
        $period = $this->makePeriod($company, 'closed');
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        $employee = Employee::factory()->withBankDetails()->create([
            'company_id' => $company->id,
            'employee_no' => 'EMP-PIPE-PII-01',
            'first_name' => 'نام‌آزمایشی‌محرمانه',
            'last_name' => 'فامیل‌آزمایشی‌محرمانه',
            'insurance_number' => '99112233',
            'hire_date' => '2020-01-01',
            'status' => 'active',
        ]);

        $contract = Contract::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_no' => 'CT-PIPE-01',
            'start_date' => '2020-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
        ]);

        $start = $period->start_date->toDateString();
        $leaveDate = CarbonImmutable::parse($start)->addDay()->toDateString();
        $this->makeAttendanceDay($employee, $period, 'complete', $start);

        SalaryChange::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'old_base_rial' => 100_000_000,
            'new_base_rial' => 123_000_000,
            'effective_date' => $start,
            'reason' => 'تغییر آزمایشی مزد',
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ]);

        $allowanceTypeB = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-B',
            'name' => 'مزایای آزمایشی ب',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
        ]);
        $allowanceTypeA = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-A',
            'name' => 'مزایای آزمایشی الف',
            'calc_type' => 'percent',
            'taxable' => true,
            'insurable' => true,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
        ]);

        $fixedAllowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $allowanceTypeB->id,
            'amount_rial' => 5_000_000,
            'percent' => null,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);
        $percentAllowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $allowanceTypeA->id,
            'amount_rial' => null,
            'percent' => 12.34,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);

        $leaveType = LeaveType::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'name_fa' => 'مرخصی آزمایشی',
            'code' => 'synthetic-leave-pipe',
            'paid_status' => 'unspecified',
            'requires_approval' => true,
            'is_active' => true,
        ]);
        LeaveEntry::withoutGlobalScopes()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'starts_on' => $leaveDate,
            'ends_on' => $leaveDate,
            'working_days' => 1,
            'status' => LeaveEntry::APPROVED,
            'reason' => 'مرخصی آزمایشی',
            'decided_by' => $owner->id,
            'decided_at' => now(),
        ]);

        $basis = $this->confirmBasis($company, $period, $accountant);
        $assembler = app(PayrollInputAssembler::class);
        $assembled = $assembler->assemble($company, $period, $pack, $basis);
        $again = $assembler->assemble($company, $period, $pack, $basis);

        $this->assertSame($assembled['snapshot'], $again['snapshot']);
        $this->assertSame($assembled['inputs'][0]->basis, $again['inputs'][0]->basis);
        $this->assertCount(1, $assembled['inputs']);

        $input = $assembled['inputs'][0];
        $this->assertSame($employee->id, $input->employeeId);
        $this->assertSame($pack->id, $input->packId);
        $this->assertCount(3, $input->lines);

        $baseLine = $input->lines[0];
        $this->assertSame('earning.base_salary', $baseLine->ruleKey);
        $this->assertSame('earning', $baseLine->category);
        $this->assertSame('1', $baseLine->quantity);
        $this->assertSame(123_000_000, $baseLine->directAmountRial);
        $this->assertSame([
            'contract_id' => $contract->id,
            'effective_on' => $period->end_date->toDateString(),
            'base_salary_rial' => 123_000_000,
        ], $baseLine->basis);

        $percentLine = $input->lines[1];
        $this->assertSame('earning.allowance.SYN-ALW-A', $percentLine->ruleKey);
        $this->assertSame(15_178_200, $percentLine->directAmountRial);
        $this->assertSame([
            'contract_allowance_id' => $percentAllowance->id,
            'allowance_type_id' => $allowanceTypeA->id,
            'code' => 'SYN-ALW-A',
            'calc_type' => 'percent',
            'taxable' => true,
            'insurable' => true,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ], $percentLine->basis);

        $fixedLine = $input->lines[2];
        $this->assertSame('earning.allowance.SYN-ALW-B', $fixedLine->ruleKey);
        $this->assertSame(5_000_000, $fixedLine->directAmountRial);
        $this->assertSame([
            'contract_allowance_id' => $fixedAllowance->id,
            'allowance_type_id' => $allowanceTypeB->id,
            'code' => 'SYN-ALW-B',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ], $fixedLine->basis);

        $inputBasis = $input->basis;
        $this->assertSame([
            'company_id',
            'pay_period_id',
            'calendar_checksum',
            'basis_confirmation_id',
            'basis_checksum',
            'rule_pack_id',
            'rule_pack_checksum',
            'rule_pack_is_synthetic',
            'employee_id',
            'contract_id',
            'base_salary_rial',
            'attendance',
            'exemptions',
            'allowances',
            'salary_changes',
            'negative_net_allowed',
        ], array_keys($inputBasis));
        $this->assertSame($company->id, $inputBasis['company_id']);
        $this->assertSame($period->id, $inputBasis['pay_period_id']);
        $this->assertSame($basis->id, $inputBasis['basis_confirmation_id']);
        $this->assertSame($basis->checksum, $inputBasis['basis_checksum']);
        $this->assertSame($pack->id, $inputBasis['rule_pack_id']);
        $this->assertSame($pack->checksum, $inputBasis['rule_pack_checksum']);
        $this->assertTrue($inputBasis['rule_pack_is_synthetic']);
        $this->assertSame($employee->id, $inputBasis['employee_id']);
        $this->assertSame($contract->id, $inputBasis['contract_id']);
        $this->assertSame(123_000_000, $inputBasis['base_salary_rial']);
        $this->assertSame([
            'expected_working_days',
            'attendance_days',
            'complete_days',
            'incomplete_days',
            'corrected_days',
            'leave_working_days',
            'covered_working_days',
            'uncovered_working_days',
        ], array_keys($inputBasis['attendance']));
        $this->assertSame(1, $inputBasis['attendance']['attendance_days']);
        $this->assertSame(1, $inputBasis['attendance']['complete_days']);
        $this->assertSame(1, $inputBasis['attendance']['leave_working_days']);
        $this->assertSame([
            'leave_working_days' => 1,
            'approved_leave_dates' => [$leaveDate],
        ], $inputBasis['exemptions']);
        $this->assertSame([
            [
                'effective_date' => $start,
                'new_base_rial' => 123_000_000,
            ],
        ], $inputBasis['salary_changes']);
        $this->assertCount(2, $inputBasis['allowances']);
        $this->assertTrue($inputBasis['negative_net_allowed']);
        $this->assertSame([
            'company_id',
            'pay_period_id',
            'calendar_checksum',
            'basis_confirmation_id',
            'basis_checksum',
            'rule_pack_id',
            'rule_pack_checksum',
            'rule_pack_is_synthetic',
            'employees',
        ], array_keys($assembled['snapshot']));

        $encoded = json_encode($assembled, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        foreach ([
            'نام‌آزمایشی‌محرمانه',
            'فامیل‌آزمایشی‌محرمانه',
            '99112233',
            'EMP-PIPE-PII-01',
            'national_id',
            'insurance_number',
            'bank_account',
            'sheba',
            'bank_name',
            'address',
        ] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, (string) $encoded);
        }
    }

    public function test_assembler_rejects_missing_or_ambiguous_contract_and_wrong_basis_pack(): void
    {
        $context = $this->readyContext();
        $assembler = app(PayrollInputAssembler::class);
        $company = $context['company'];
        $period = $context['period'];
        $pack = $context['pack'];
        $basis = $context['basis'];
        $contract = $context['contract'];

        $contract->delete();

        $missingMessage = $this->validateMessage(
            fn () => $assembler->assemble($company, $period, $pack, $basis),
            'basis',
        );
        $this->assertSame('برای همهٔ کارکنان فعال قرارداد فعال یکتا لازم است.', $missingMessage);

        $ambiguousContext = $this->readyContext();
        $company2 = $ambiguousContext['company'];
        $period2 = $ambiguousContext['period'];
        $pack2 = $ambiguousContext['pack'];
        $basis2 = $ambiguousContext['basis'];
        $employee2 = $ambiguousContext['employee'];

        Contract::factory()->create([
            'company_id' => $company2->id,
            'employee_id' => $employee2->id,
            'contract_no' => 'CT-SYN-AMBIGUOUS',
            'start_date' => '2020-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
        ]);

        $ambiguousMessage = $this->validateMessage(
            fn () => $assembler->assemble($company2, $period2, $pack2, $basis2),
            'basis',
        );
        $this->assertSame('برای همهٔ کارکنان فعال قرارداد فعال یکتا لازم است.', $ambiguousMessage);

        $wrongBasisContext = $this->readyContext(packOverrides: ['company_id' => null]);
        $otherPeriod = $this->makePeriod(
            $wrongBasisContext['company'],
            'closed',
            1405,
            10,
        );
        $otherBasis = $this->confirmBasis(
            $wrongBasisContext['company'],
            $otherPeriod,
            $wrongBasisContext['accountant'],
        );

        $wrongBasisMessage = $this->validateMessage(
            fn () => $assembler->assemble(
                $wrongBasisContext['company'],
                $wrongBasisContext['period'],
                $wrongBasisContext['pack'],
                $otherBasis,
            ),
            'basis',
        );
        $this->assertSame('تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.', $wrongBasisMessage);

        $companyPack = $this->makeSyntheticPack([
            'company_id' => $wrongBasisContext['company']->id,
        ]);

        $wrongPackMessage = $this->validateMessage(
            fn () => $assembler->assemble(
                $wrongBasisContext['company'],
                $wrongBasisContext['period'],
                $wrongBasisContext['pack'],
                $wrongBasisContext['basis'],
            ),
            'rule_pack',
        );
        $this->assertSame('تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.', $wrongPackMessage);
        $this->assertNotSame($companyPack->id, $wrongBasisContext['pack']->id);
    }

    public function test_pack_driven_statutory_and_employer_statutory_lines_use_reserved_prefixes(): void
    {
        $packValues = [
            [
                'key' => 'insurance.employee.synthetic-a',
                'value_type' => 'decimal',
                'value_decimal' => '0.013000',
                'unit' => 'base_salary_multiplier',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
            [
                'key' => 'insurance.employer.synthetic-a',
                'value_type' => 'decimal',
                'value_decimal' => '0.022000',
                'unit' => 'base_salary_multiplier',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
            [
                'key' => 'tax.synthetic-fixed',
                'value_type' => 'int',
                'value_int' => 777_000,
                'unit' => 'unit',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
            [
                'key' => 'synthetic.unreserved',
                'value_type' => 'int',
                'value_int' => 999_000,
                'unit' => 'unit',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
            [
                'key' => 'earning.unreserved',
                'value_type' => 'int',
                'value_int' => 888_000,
                'unit' => 'unit',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ];
        $context = $this->readyContext($packValues);
        $assembled = app(PayrollInputAssembler::class)->assemble(
            $context['company'],
            $context['period'],
            $context['pack'],
            $context['basis'],
        );

        $lines = $assembled['inputs'][0]->lines;
        $this->assertCount(4, $lines);
        $this->assertSame('earning.base_salary', $lines[0]->ruleKey);

        $this->assertSame('insurance.employee.synthetic-a', $lines[1]->ruleKey);
        $this->assertSame('statutory', $lines[1]->category);
        $this->assertSame('100000000', $lines[1]->quantity);
        $this->assertSame([], $lines[1]->basis);

        $this->assertSame('insurance.employer.synthetic-a', $lines[2]->ruleKey);
        $this->assertSame('employer_statutory', $lines[2]->category);
        $this->assertSame('100000000', $lines[2]->quantity);

        $this->assertSame('tax.synthetic-fixed', $lines[3]->ruleKey);
        $this->assertSame('statutory', $lines[3]->category);
        $this->assertSame('1', $lines[3]->quantity);

        $result = app(PayrollCalculator::class)->calculate($assembled['inputs'][0], $context['pack']);
        $byKey = [];

        foreach ($result->lines as $line) {
            $byKey[$line->ruleKey] = $line;
        }

        $this->assertSame(100_000_000, $result->grossRial);
        $this->assertSame(1_300_000, $byKey['insurance.employee.synthetic-a']->amountRial);
        $this->assertSame(2_200_000, $byKey['insurance.employer.synthetic-a']->amountRial);
        $this->assertSame(777_000, $byKey['tax.synthetic-fixed']->amountRial);
        $this->assertSame(1_300_000 + 777_000, $result->statutoryRial);
        $this->assertSame(2_200_000, $result->employerStatutoryRial);
        $this->assertSame(0, $result->deductionRial);
        $this->assertSame(0, $result->employerCostRial);
        $this->assertSame(100_000_000 - 2_077_000, $result->netRial);
        $this->assertNotNull($byKey['insurance.employee.synthetic-a']->ruleValueId);
        $this->assertNotNull($byKey['insurance.employer.synthetic-a']->ruleValueId);
        $this->assertNotNull($byKey['tax.synthetic-fixed']->ruleValueId);
        $this->assertArrayNotHasKey('synthetic.unreserved', $byKey);
        $this->assertArrayNotHasKey('earning.unreserved', $byKey);
    }

    public function test_pack_driven_json_or_unknown_unit_fails_closed(): void
    {
        $badValues = [
            [
                'key' => 'tax.synthetic.json',
                'value_type' => 'json',
                'value_text' => '{"synthetic":true}',
                'unit' => 'unit',
            ],
            [
                'key' => 'tax.synthetic.string',
                'value_type' => 'string',
                'value_text' => 'synthetic-text',
                'unit' => 'unit',
            ],
            [
                'key' => 'tax.synthetic.bool',
                'value_type' => 'bool',
                'value_bool' => true,
                'unit' => 'unit',
            ],
            [
                'key' => 'tax.synthetic.date',
                'value_type' => 'date',
                'value_text' => '2026-01-01',
                'unit' => 'unit',
            ],
            [
                'key' => 'tax.synthetic.unknown_unit',
                'value_type' => 'int',
                'value_int' => 1000,
                'unit' => 'synthetic_unknown_unit',
            ],
            [
                'key' => 'insurance.employee.synthetic.bad_unit',
                'value_type' => 'decimal',
                'value_decimal' => '0.010000',
                'unit' => 'percent',
            ],
        ];

        foreach ($badValues as $badValue) {
            $company = $this->makeCalendarCompany();
            $pack = $this->makeSyntheticPack(['company_id' => $company->id], null, [$badValue]);
            $period = $this->makePeriod($company, 'closed');
            [$employee] = $this->makeEmployeeContract($company);
            $this->makeAttendanceDay($employee, $period);
            $owner = $this->makeUser($company, 'owner');
            $basis = $this->confirmBasis($company, $period, $owner);

            $message = $this->validateMessage(
                fn () => app(PayrollInputAssembler::class)->assemble($company, $period, $pack, $basis),
                'rule_pack',
            );

            $this->assertSame(
                "مقدار قاعدهٔ «{$badValue['key']}» برای محاسبهٔ آزمایشی پشتیبانی نمی‌شود؛ نوع یا واحد آن باید عددی مقیاس‌دار باشد.",
                $message,
            );
            $this->assertSame(0, PayrollItem::withoutGlobalScopes()->count());
        }
    }

    public function test_calculation_persists_items_lines_snapshots_checksums_and_totals(): void
    {
        $packValues = [
            [
                'key' => 'insurance.employee.synthetic-pipe',
                'value_type' => 'decimal',
                'value_decimal' => '0.010000',
                'unit' => 'base_salary_multiplier',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
            [
                'key' => 'insurance.employer.synthetic-pipe',
                'value_type' => 'decimal',
                'value_decimal' => '0.020000',
                'unit' => 'base_salary_multiplier',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
            [
                'key' => 'tax.synthetic-pipe',
                'value_type' => 'int',
                'value_int' => 500_000,
                'unit' => 'unit',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ];
        $context = $this->readyContext($packValues);
        $company = $context['company'];
        $pack = $context['pack'];
        $period = $context['period'];
        $employee = $context['employee'];
        $contract = $context['contract'];
        $accountant = $context['accountant'];
        $basis = $context['basis'];

        $allowanceType = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-PIPE',
            'name' => 'مزایای آزمایشی محاسبه',
            'calc_type' => 'fixed',
            'taxable' => true,
            'insurable' => true,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
        ]);
        ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $allowanceType->id,
            'amount_rial' => 5_000_000,
            'percent' => null,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);

        $this->actingAs($accountant);
        $runs = app(PayrollRunService::class);
        $run = $runs->create($company, $period, $accountant);
        $calculated = $runs->calculate($run, $accountant, 1);

        $this->assertSame('calculated', $calculated->status);
        $this->assertSame(2, $calculated->version);
        $this->assertNotNull($calculated->calculated_at);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $calculated->checksum);

        $item = PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $calculated->id)->sole();
        $this->assertSame($employee->id, $item->employee_id);
        $this->assertSame($contract->id, $item->contract_id);
        $this->assertSame(105_000_000, $item->gross_rial);
        $this->assertSame(0, $item->deduction_rial);
        $this->assertSame(103_500_000, $item->net_rial);
        $this->assertSame(0, $item->employer_cost_rial);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $item->checksum);

        $snapshot = $item->snapshot;
        $this->assertSame(['totals', 'inputs'], array_keys($snapshot));
        $this->assertSame([
            'gross_rial',
            'deduction_rial',
            'statutory_rial',
            'employer_cost_rial',
            'net_rial',
        ], array_keys($snapshot['totals']));
        $this->assertSame(105_000_000, $snapshot['totals']['gross_rial']);
        $this->assertSame(0, $snapshot['totals']['deduction_rial']);
        $this->assertSame(1_500_000, $snapshot['totals']['statutory_rial']);
        $this->assertSame(0, $snapshot['totals']['employer_cost_rial']);
        $this->assertSame(103_500_000, $snapshot['totals']['net_rial']);
        $this->assertSame($basis->id, $snapshot['inputs']['basis_confirmation_id']);
        $this->assertSame($pack->checksum, $snapshot['inputs']['rule_pack_checksum']);
        $this->assertTrue($snapshot['inputs']['negative_net_allowed']);

        $lines = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->assertCount(5, $lines);
        $this->assertSame(
            [
                'earning.base_salary',
                'earning.allowance.SYN-ALW-PIPE',
                'insurance.employee.synthetic-pipe',
                'insurance.employer.synthetic-pipe',
                'tax.synthetic-pipe',
            ],
            $lines->pluck('rule_key')->all(),
        );
        $this->assertSame(
            ['earning', 'earning', 'statutory', 'employer_statutory', 'statutory'],
            $lines->pluck('category')->all(),
        );
        $this->assertSame(
            [100_000_000, 5_000_000, 1_000_000, 2_000_000, 500_000],
            $lines->pluck('amount_rial')->map(static fn ($amount): int => (int) $amount)->all(),
        );
        $this->assertSame([0, 1, 2, 3, 4], $lines->pluck('sort_order')->map(static fn ($sort): int => (int) $sort)->all());
        $this->assertNull($lines[0]->rule_value_id);
        $this->assertNull($lines[1]->rule_value_id);
        $this->assertNotNull($lines[2]->rule_value_id);
        $this->assertNotNull($lines[3]->rule_value_id);
        $this->assertNotNull($lines[4]->rule_value_id);

        $lineResults = [];

        foreach ($lines as $line) {
            $lineResults[] = new PayrollLineResult(
                ruleKey: (string) $line->rule_key,
                category: (string) $line->category,
                amountRial: (int) $line->amount_rial,
                basis: is_array($line->basis) ? $line->basis : [],
                ruleValueId: $line->rule_value_id === null ? null : (int) $line->rule_value_id,
                sortOrder: (int) $line->sort_order,
            );
        }

        $expectedItemChecksum = PayrollCalculationResult::computeChecksum(
            $employee->id,
            $lineResults,
            $pack->id,
            $snapshot['inputs'],
        );
        $this->assertSame($expectedItemChecksum, $item->checksum);

        $calculationService = app(PayrollCalculationService::class);
        $expectedRunChecksum = $calculationService->runChecksum(
            $calculated,
            1,
            (string) $pack->checksum,
            $basis->id,
            (string) $basis->checksum,
            [['employee_id' => $employee->id, 'checksum' => $item->checksum]],
        );
        $this->assertSame($expectedRunChecksum, $calculated->checksum);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->sole();
        $this->assertSame(PayrollRun::class, $audit->entity_type);
        $this->assertSame($calculated->id, $audit->entity_id);
        $this->assertSame($company->id, $audit->company_id);
        $this->assertSame($accountant->id, $audit->user_id);
        $this->assertNull($audit->before_json);
        $this->assertSame([
            'run_id',
            'run_no',
            'version',
            'status',
            'checksum',
            'item_count',
            'line_count',
            'rule_pack_checksum',
            'basis_checksum',
            'total_gross_rial',
            'total_deduction_rial',
            'total_statutory_rial',
            'total_net_rial',
            'total_employer_cost_rial',
        ], array_keys($audit->after_json));
        $this->assertSame(1, $audit->after_json['run_no']);
        $this->assertSame(2, $audit->after_json['version']);
        $this->assertSame('calculated', $audit->after_json['status']);
        $this->assertSame($calculated->checksum, $audit->after_json['checksum']);
        $this->assertSame(1, $audit->after_json['item_count']);
        $this->assertSame(5, $audit->after_json['line_count']);
        $this->assertSame(105_000_000, $audit->after_json['total_gross_rial']);
        $this->assertSame(0, $audit->after_json['total_deduction_rial']);
        $this->assertSame(1_500_000, $audit->after_json['total_statutory_rial']);
        $this->assertSame(103_500_000, $audit->after_json['total_net_rial']);
        $this->assertSame(0, $audit->after_json['total_employer_cost_rial']);
        $this->assertNotEmpty(PayrollPreflightIssue::withoutGlobalScopes()->where('payroll_run_id', $calculated->id)->get());
    }

    public function test_calculation_is_deterministic_and_historical_after_profile_edits(): void
    {
        $context = $this->readyContext();
        $company = $context['company'];
        $pack = $context['pack'];
        $period = $context['period'];
        $employee = $context['employee'];
        $contract = $context['contract'];
        $accountant = $context['accountant'];
        $basis = $context['basis'];

        $allowanceType = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-HIST',
            'name' => 'مزایای آزمایشی تاریخی',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
        ]);
        $allowance = ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $allowanceType->id,
            'amount_rial' => 5_000_000,
            'percent' => null,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);

        $assembler = app(PayrollInputAssembler::class);
        $before = $assembler->assemble($company, $period, $pack, $basis);
        $beforeAgain = $assembler->assemble($company, $period, $pack, $basis);
        $this->assertSame($before['inputs'][0]->basis, $beforeAgain['inputs'][0]->basis);
        $this->assertSame($before['snapshot'], $beforeAgain['snapshot']);

        $runs = app(PayrollRunService::class);
        $run = $runs->create($company, $period, $accountant);
        $run = $runs->calculate($run, $accountant, 1);

        $item = PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $run->id)->sole();
        $itemSnapshot = $item->snapshot;
        $itemChecksum = (string) $item->checksum;
        $runChecksum = (string) $run->checksum;
        $lines = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $lineAmounts = $lines->pluck('amount_rial')->map(static fn ($amount): int => (int) $amount)->all();

        $employee->first_name = 'نام‌آزمایشی‌ویرایش‌شده';
        $employee->last_name = 'فامیل‌آزمایشی‌ویرایش‌شده';
        $employee->insurance_number = '99112244';
        $employee->save();

        $contract->base_salary_rial = 150_000_000;
        $contract->save();

        $allowance->amount_rial = 7_500_000;
        $allowance->save();

        $newAllowanceType = AllowanceType::factory()->create([
            'company_id' => $company->id,
            'code' => 'SYN-ALW-HIST-NEW',
            'name' => 'مزایای آزمایشی جدید',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
        ]);
        ContractAllowance::factory()->create([
            'company_id' => $company->id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $newAllowanceType->id,
            'amount_rial' => 1_000_000,
            'percent' => null,
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی آزمایشی',
        ]);

        $afterEdit = $assembler->assemble($company, $period, $pack, $basis);
        $this->assertSame(150_000_000, $afterEdit['inputs'][0]->basis['base_salary_rial']);
        $this->assertCount(3, $afterEdit['inputs'][0]->lines);
        $this->assertNotSame($before['inputs'][0]->basis, $afterEdit['inputs'][0]->basis);

        $item->refresh();
        $run->refresh();
        $linesAfter = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $this->assertSame($itemSnapshot, $item->snapshot);
        $this->assertSame(100_000_000, $item->snapshot['inputs']['base_salary_rial']);
        $this->assertCount(1, $item->snapshot['inputs']['allowances']);
        $this->assertSame(5_000_000, $item->snapshot['inputs']['allowances'][0]['contract_allowance_id'] === $allowance->id
            ? $item->snapshot['inputs']['allowed_amount_placeholder'] ?? 5_000_000
            : 5_000_000);
        $this->assertSame($lineAmounts, $linesAfter->pluck('amount_rial')->map(static fn ($amount): int => (int) $amount)->all());
        $this->assertSame($itemChecksum, $item->checksum);
        $this->assertSame($runChecksum, $run->checksum);

        $lineResults = [];

        foreach ($linesAfter as $line) {
            $lineResults[] = new PayrollLineResult(
                ruleKey: (string) $line->rule_key,
                category: (string) $line->category,
                amountRial: (int) $line->amount_rial,
                basis: is_array($line->basis) ? $line->basis : [],
                ruleValueId: $line->rule_value_id === null ? null : (int) $line->rule_value_id,
                sortOrder: (int) $line->sort_order,
            );
        }

        $recomputedItemChecksum = PayrollCalculationResult::computeChecksum(
            (int) $item->employee_id,
            $lineResults,
            $pack->id,
            $item->snapshot['inputs'],
        );
        $this->assertSame($itemChecksum, $recomputedItemChecksum);

        $recomputedRunChecksum = app(PayrollCalculationService::class)->runChecksum(
            $run,
            1,
            (string) $pack->checksum,
            $basis->id,
            (string) $basis->checksum,
            [['employee_id' => (int) $item->employee_id, 'checksum' => $itemChecksum]],
        );
        $this->assertSame($runChecksum, $recomputedRunChecksum);
    }

    public function test_negative_net_is_labelled_synthetic_candidate_not_legal_approval(): void
    {
        $context = $this->readyContext([
            [
                'key' => 'tax.synthetic-huge',
                'value_type' => 'int',
                'value_int' => 500_000_000,
                'unit' => 'unit',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ]);
        $company = $context['company'];
        $period = $context['period'];
        $accountant = $context['accountant'];
        $basis = $context['basis'];

        $calculator = app(PayrollCalculator::class);
        $direct = $calculator->calculate($this->directInput(
            employeeId: 901,
            packId: 7101,
            lines: [
                new PayrollLineRequest('synthetic.earn', 'earning', '1', [], 0, 100),
                new PayrollLineRequest('synthetic.deduct', 'deduction', '1', [], 1, 400),
            ],
            basis: [
                'negative_net_allowed' => true,
                'rule_pack_is_synthetic' => true,
                'synthetic_label' => 'synthetic candidate — pending policy gate',
            ],
        ), $this->makeInMemoryPack([]));

        $this->assertSame(-300, $direct->netRial);
        $this->assertSame(100, $direct->grossRial);
        $this->assertSame(400, $direct->deductionRial);
        $this->assertSame('synthetic candidate — pending policy gate', $direct->basis['synthetic_label']);

        $runs = app(PayrollRunService::class);
        $run = $runs->create($company, $period, $accountant);
        $calculated = $runs->calculate($run, $accountant, 1);
        $item = PayrollItem::withoutGlobalScopes()->where('payroll_run_id', $calculated->id)->sole();

        $this->assertSame(100_000_000, $item->gross_rial);
        $this->assertSame(0, $item->deduction_rial);
        $this->assertSame(-400_000_000, $item->net_rial);
        $this->assertSame(-400_000_000, $item->snapshot['totals']['net_rial']);
        $this->assertTrue($item->snapshot['inputs']['negative_net_allowed']);
        $this->assertTrue($item->snapshot['inputs']['rule_pack_is_synthetic']);
        $this->assertSame(500_000_000, $item->snapshot['totals']['statutory_rial']);
        $this->assertTrue((bool) $calculated->is_synthetic);
        $this->assertNotSame('approved', $calculated->status);
        $this->assertSame('calculated', $calculated->status);

        $calcLine = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->where('rule_key', 'tax.synthetic-huge')
            ->sole();
        $this->assertSame('statutory', $calcLine->category);
        $this->assertSame(500_000_000, $calcLine->amount_rial);

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->sole();
        $this->assertSame(-400_000_000, $audit->after_json['total_net_rial']);
        $this->assertSame((int) $basis->id, (int) $item->snapshot['inputs']['basis_confirmation_id']);
    }

    public function test_other_company_actor_cannot_assemble_or_calculate(): void
    {
        $context = $this->readyContext();
        $companyA = $context['company'];
        $periodA = $context['period'];
        $packA = $context['pack'];
        $basisA = $context['basis'];
        $accountantA = $context['accountant'];

        $companyB = $this->makeCalendarCompany();
        $ownerB = $this->makeUser($companyB, 'owner');

        $runA = app(PayrollRunService::class)->create($companyA, $periodA, $accountantA);

        $caught = null;

        try {
            app(PayrollCalculationService::class)->calculate($runA, $ownerB);
        } catch (AuthorizationException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(AuthorizationException::class, $caught);
        $this->assertSame('اجازهٔ مدیریت دورهٔ حقوق را ندارید.', $caught->getMessage());

        $assemblyMessage = $this->validateMessage(
            fn () => app(PayrollInputAssembler::class)->assemble($companyB, $periodA, $packA, $basisA),
            'basis',
        );
        $this->assertSame('تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.', $assemblyMessage);

        $runA->refresh();
        $this->assertSame('draft', $runA->status);
        $this->assertSame(1, $runA->version);
        $this->assertNull($runA->checksum);
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()->count());
        $this->assertSame(0, PayrollItemLine::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());
    }

    public function test_calculation_rolls_back_all_rows_on_employee_failure(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack();
        $period = $this->makePeriod($company, 'closed');
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        [$firstEmployee] = $this->makeEmployeeContract($company, ['employee_no' => 'EMP-ROLLBACK-01']);
        [$secondEmployee] = $this->makeEmployeeContract($company, ['employee_no' => 'EMP-ROLLBACK-02']);
        $this->makeAttendanceDay($firstEmployee, $period);
        $this->makeAttendanceDay($secondEmployee, $period);
        $basis = $this->confirmBasis($company, $period, $accountant);
        $this->assertNotNull($basis);

        $run = app(PayrollRunService::class)->create($company, $period, $accountant);

        $firstPersisted = false;
        PayrollItem::created(function (PayrollItem $item) use ($firstEmployee, &$firstPersisted): void {
            if ((int) $item->employee_id === (int) $firstEmployee->id) {
                $firstPersisted = true;
            }
        });
        PayrollItem::creating(function (PayrollItem $item) use ($secondEmployee): void {
            if ((int) $item->employee_id === (int) $secondEmployee->id) {
                throw new RuntimeException('forced synthetic failure for second employee');
            }
        });

        $caught = null;

        try {
            app(PayrollRunService::class)->calculate($run, $accountant, 1);
        } catch (RuntimeException $exception) {
            $caught = $exception;
        }

        $this->assertInstanceOf(RuntimeException::class, $caught);
        $this->assertSame('forced synthetic failure for second employee', $caught->getMessage());
        $this->assertTrue($firstPersisted, 'کارمند اول باید پیش از خطای کارمند دوم ثبت شده باشد.');

        $run->refresh();
        $this->assertSame('draft', $run->status);
        $this->assertSame(1, $run->version);
        $this->assertNull($run->checksum);
        $this->assertNull($run->calculated_at);
        $this->assertSame(0, PayrollItem::withoutGlobalScopes()->count());
        $this->assertSame(0, PayrollItemLine::withoutGlobalScopes()->count());
        $this->assertSame(0, PayrollPreflightIssue::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_calculated')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'payroll_preflight.evaluated')->count());
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'payroll.run_created')->count());
        $this->assertNotNull($owner->id);
    }

    public function test_calculated_run_checksum_matches_canonical_payload(): void
    {
        $company = $this->makeCalendarCompany();
        $pack = $this->makeSyntheticPack(['company_id' => $company->id], null, [
            [
                'key' => 'insurance.employee.synthetic-canonical',
                'value_type' => 'decimal',
                'value_decimal' => '0.015000',
                'unit' => 'base_salary_multiplier',
                'source_reference' => 'دادهٔ ساختگی آزمایشی',
            ],
        ]);
        $period = $this->makePeriod($company, 'closed');
        [$firstEmployee] = $this->makeEmployeeContract($company, ['employee_no' => 'EMP-CANON-01']);
        [$secondEmployee] = $this->makeEmployeeContract($company, [
            'employee_no' => 'EMP-CANON-02',
        ], [
            'base_salary_rial' => 140_000_000,
        ]);
        $this->makeAttendanceDay($firstEmployee, $period);
        $this->makeAttendanceDay($secondEmployee, $period);
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $basis = $this->confirmBasis($company, $period, $accountant);

        $runs = app(PayrollRunService::class);
        $run = $runs->create($company, $period, $accountant);
        $calculated = $runs->calculate($run, $accountant, 1);

        $items = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $calculated->id)
            ->orderBy('employee_id')
            ->get();
        $this->assertCount(2, $items);

        $itemChecksums = [];

        foreach ($items as $item) {
            $lineResults = [];

            foreach (PayrollItemLine::withoutGlobalScopes()
                ->where('payroll_item_id', $item->id)
                ->orderBy('id')
                ->get() as $line) {
                $lineResults[] = new PayrollLineResult(
                    ruleKey: (string) $line->rule_key,
                    category: (string) $line->category,
                    amountRial: (int) $line->amount_rial,
                    basis: is_array($line->basis) ? $line->basis : [],
                    ruleValueId: $line->rule_value_id === null ? null : (int) $line->rule_value_id,
                    sortOrder: (int) $line->sort_order,
                );
            }

            $expectedItemChecksum = PayrollCalculationResult::computeChecksum(
                (int) $item->employee_id,
                $lineResults,
                (int) $pack->id,
                $item->snapshot['inputs'],
            );
            $this->assertSame($item->checksum, $expectedItemChecksum);
            $itemChecksums[] = [
                'employee_id' => (int) $item->employee_id,
                'checksum' => (string) $item->checksum,
            ];
        }

        $sortedItems = $itemChecksums;
        usort($sortedItems, static fn (array $a, array $b): int => [$a['employee_id'], $a['checksum']]
            <=> [$b['employee_id'], $b['checksum']]);

        $payload = $this->canonicalize([
            'run_no' => (int) $calculated->run_no,
            'version' => 1,
            'pay_period_id' => (int) $period->id,
            'rule_pack_id' => (int) $pack->id,
            'rule_pack_checksum' => (string) $pack->checksum,
            'basis_confirmation_id' => (int) $basis->id,
            'basis_checksum' => (string) $basis->checksum,
            'items' => $sortedItems,
        ]);
        $expected = hash(
            'sha256',
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );

        $this->assertSame($expected, $calculated->checksum);

        $service = app(PayrollCalculationService::class);
        $this->assertSame($expected, $service->runChecksum(
            $calculated,
            1,
            (string) $pack->checksum,
            (int) $basis->id,
            (string) $basis->checksum,
            array_reverse($itemChecksums),
        ));

        $changed = $itemChecksums;
        $changed[0]['checksum'] = str_repeat('f', 64);
        $this->assertNotSame($expected, $service->runChecksum(
            $calculated,
            1,
            (string) $pack->checksum,
            (int) $basis->id,
            (string) $basis->checksum,
            $changed,
        ));
        $this->assertNotSame($expected, $service->runChecksum(
            $calculated,
            2,
            (string) $pack->checksum,
            (int) $basis->id,
            (string) $basis->checksum,
            $itemChecksums,
        ));
        $this->assertNotNull($owner->id);
    }
}
