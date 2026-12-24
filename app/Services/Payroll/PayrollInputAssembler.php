<?php

namespace App\Services\Payroll;

use App\DTO\Payroll\PayrollCalculationInput;
use App\DTO\Payroll\PayrollLineRequest;
use App\Exceptions\Payroll\InvalidPayrollRuleValue;
use App\Exceptions\Payroll\PayrollAmountOutOfRange;
use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Models\SalaryChange;
use App\Services\Payroll\Calculation\PayrollCalculator;
use App\Services\People\CompensationResolver;
use App\Services\Rules\RulePackResolver;
use App\Services\Time\AttendanceSummaryService;
use App\Services\Time\CalendarSnapshotService;
use Illuminate\Validation\ValidationException;

/**
 * Deterministic composition of S04 compensation, S05 attendance/calendar/leave,
 * S06 resolved rule packs and S07 confirmed basis into per-employee inputs.
 *
 * No legal value, rate or formula lives here; all monetary rules come from the
 * effective pack or the employee's resolved compensation data.
 */
class PayrollInputAssembler
{
    private const BASIS_MISMATCH_MESSAGE = 'تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.';

    private const CONTRACT_REQUIRED_MESSAGE = 'برای همهٔ کارکنان فعال قرارداد فعال یکتا لازم است.';

    private const ATTENDANCE_KEYS = [
        'expected_working_days',
        'attendance_days',
        'complete_days',
        'incomplete_days',
        'corrected_days',
        'leave_working_days',
        'covered_working_days',
        'uncovered_working_days',
    ];

    public function __construct(
        private readonly CompensationResolver $compensationResolver,
        private readonly AttendanceSummaryService $attendanceSummary,
        private readonly CalendarSnapshotService $calendarSnapshots,
        private readonly RulePackResolver $rulePackResolver,
    ) {}

    /**
     * @return array{inputs: list<PayrollCalculationInput>, snapshot: array<string, mixed>}
     */
    public function assemble(
        Company $company,
        PayPeriod $period,
        RulePack $pack,
        PayrollBasisConfirmation $basis,
    ): array {
        if ((int) $period->company_id !== (int) $company->id) {
            throw ValidationException::withMessages(['basis' => self::BASIS_MISMATCH_MESSAGE]);
        }

        if (
            (int) $basis->company_id !== (int) $company->id
            || (int) $basis->pay_period_id !== (int) $period->id
            || (int) $basis->rule_pack_id !== (int) $pack->id
            || $basis->status !== PayrollBasisConfirmation::STATUS_CONFIRMED
        ) {
            throw ValidationException::withMessages(['basis' => self::BASIS_MISMATCH_MESSAGE]);
        }

        $pack = $this->resolvePack($company, $period, $pack);

        $startDate = $period->start_date->toDateString();
        $endDate = $period->end_date->toDateString();

        $employees = Employee::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->whereDate('hire_date', '<=', $endDate)
            ->where(function ($query) use ($startDate): void {
                $query->whereNull('termination_date')
                    ->orWhereDate('termination_date', '>=', $startDate);
            })
            ->orderBy('id')
            ->get(['id', 'hire_date', 'termination_date']);

        $employeeIds = $employees->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $contracts = Contract::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereIn('employee_id', $employeeIds === [] ? [0] : $employeeIds)
            ->where('status', 'active')
            ->whereDate('start_date', '<=', $endDate)
            ->where(function ($query) use ($startDate): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $startDate);
            })
            ->orderBy('id')
            ->get();

        $contractsByEmployee = $contracts->groupBy('employee_id');
        $attendanceSummary = $this->attendanceSummary->forPeriod($period);
        $attendanceByEmployee = collect($attendanceSummary['employees'] ?? [])
            ->keyBy(static fn (array $row): int => (int) $row['employee_id']);
        $calendar = $this->calendarSnapshots->snapshotForPeriod($period);

        $inputs = [];
        $snapshots = [];

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;
            $employeeContracts = $contractsByEmployee->get($employeeId, collect());

            if ($employeeContracts->count() !== 1) {
                throw ValidationException::withMessages(['basis' => self::CONTRACT_REQUIRED_MESSAGE]);
            }

            /** @var Contract $contract */
            $contract = $employeeContracts->first();
            $resolved = $this->compensationResolver->resolve($contract, $period->end_date);
            $baseSalary = (int) $resolved['base_salary_rial'];
            $baseBasis = [
                'contract_id' => (int) $resolved['contract_id'],
                'effective_on' => (string) $resolved['effective_on'],
                'base_salary_rial' => $baseSalary,
            ];
            $allowanceRows = $this->sortedAllowances($resolved['allowances'] ?? []);
            $allowanceCodeCounts = [];

            foreach ($allowanceRows as $allowance) {
                $code = (string) $allowance['code'];
                $allowanceCodeCounts[$code] = ($allowanceCodeCounts[$code] ?? 0) + 1;
            }

            $employeeBasis = $this->employeeBasis(
                $company,
                $period,
                $pack,
                $basis,
                $calendar,
                $employee,
                $contract,
                $baseSalary,
                $attendanceByEmployee->get($employeeId),
                $allowanceRows,
            );

            $lines = $this->buildLines(
                $pack,
                $baseSalary,
                $baseBasis,
                $allowanceRows,
                $allowanceCodeCounts,
            );

            $input = new PayrollCalculationInput(
                employeeId: $employeeId,
                basis: $employeeBasis,
                lines: $lines,
                packId: (int) $pack->id,
            );

            $inputs[] = $input;
            $snapshots[] = $employeeBasis;
        }

        return [
            'inputs' => $inputs,
            'snapshot' => [
                'company_id' => (int) $company->id,
                'pay_period_id' => (int) $period->id,
                'calendar_checksum' => (string) ($calendar['checksum'] ?? ''),
                'basis_confirmation_id' => (int) $basis->id,
                'basis_checksum' => (string) $basis->checksum,
                'rule_pack_id' => (int) $pack->id,
                'rule_pack_checksum' => (string) $pack->checksum,
                'rule_pack_is_synthetic' => (bool) $pack->is_synthetic,
                'employees' => $snapshots,
            ],
        ];
    }

    private function resolvePack(Company $company, PayPeriod $period, RulePack $pack): RulePack
    {
        try {
            $resolved = $this->rulePackResolver->forDate($company, $period->end_date);
        } catch (MissingRulePack|AmbiguousRulePack $exception) {
            throw ValidationException::withMessages(['rule_pack' => $exception->getMessage()]);
        } catch (ValidationException $exception) {
            $first = collect($exception->errors())->flatten()->first();

            throw ValidationException::withMessages([
                'rule_pack' => is_string($first) && $first !== '' ? $first : $exception->getMessage(),
            ]);
        }

        if ((int) $resolved->id !== (int) $pack->id) {
            throw ValidationException::withMessages(['rule_pack' => self::BASIS_MISMATCH_MESSAGE]);
        }

        return $resolved;
    }

    /**
     * @param  list<array<string, mixed>>  $allowances
     * @return list<array<string, mixed>>
     */
    private function sortedAllowances(array $allowances): array
    {
        $rows = array_values($allowances);

        usort($rows, static function (array $a, array $b): int {
            return [(string) $a['code'], (int) $a['contract_allowance_id']]
                <=> [(string) $b['code'], (int) $b['contract_allowance_id']];
        });

        return $rows;
    }

    /**
     * @param  list<array<string, mixed>>  $allowanceRows
     * @param  array<string, mixed>  $calendar
     * @return array<string, mixed>
     */
    private function employeeBasis(
        Company $company,
        PayPeriod $period,
        RulePack $pack,
        PayrollBasisConfirmation $basis,
        array $calendar,
        Employee $employee,
        Contract $contract,
        int $baseSalary,
        ?array $attendance,
        array $allowanceRows,
    ): array {
        $attendanceValues = [];

        foreach (self::ATTENDANCE_KEYS as $key) {
            $attendanceValues[$key] = (int) ($attendance[$key] ?? 0);
        }

        $calendarChecksum = (string) ($calendar['checksum'] ?? '');
        $approvedLeaveDates = $this->calendarSnapshots->approvedLeaveDatesForPeriod(
            $period,
            (int) $employee->id,
            null,
            null,
            $calendar,
        );

        $salaryChanges = SalaryChange::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('contract_id', $contract->id)
            ->whereDate('effective_date', '<=', $period->end_date->toDateString())
            ->orderBy('effective_date')
            ->orderBy('id')
            ->get(['effective_date', 'new_base_rial'])
            ->map(static fn (SalaryChange $change): array => [
                'effective_date' => $change->effective_date->toDateString(),
                'new_base_rial' => (int) $change->new_base_rial,
            ])
            ->values()
            ->all();

        return [
            'company_id' => (int) $company->id,
            'pay_period_id' => (int) $period->id,
            'calendar_checksum' => $calendarChecksum,
            'basis_confirmation_id' => (int) $basis->id,
            'basis_checksum' => (string) $basis->checksum,
            'rule_pack_id' => (int) $pack->id,
            'rule_pack_checksum' => (string) $pack->checksum,
            'rule_pack_is_synthetic' => (bool) $pack->is_synthetic,
            'employee_id' => (int) $employee->id,
            'contract_id' => (int) $contract->id,
            'base_salary_rial' => $baseSalary,
            'attendance' => $attendanceValues,
            'exemptions' => [
                'leave_working_days' => $attendanceValues['leave_working_days'],
                'approved_leave_dates' => $approvedLeaveDates,
            ],
            'allowances' => array_map(
                static fn (array $allowance): array => [
                    'contract_allowance_id' => (int) $allowance['contract_allowance_id'],
                    'allowance_type_id' => (int) $allowance['allowance_type_id'],
                    'code' => (string) $allowance['code'],
                    'calc_type' => (string) $allowance['calc_type'],
                    'taxable' => (bool) $allowance['taxable'],
                    'insurable' => (bool) $allowance['insurable'],
                    'effective_from' => (string) $allowance['effective_from'],
                    'effective_to' => $allowance['effective_to'] === null ? null : (string) $allowance['effective_to'],
                    'source' => (string) $allowance['source'],
                ],
                $allowanceRows,
            ),
            'salary_changes' => $salaryChanges,
            'negative_net_allowed' => true,
        ];
    }

    /**
     * @param  array<string, mixed>  $baseBasis
     * @param  list<array<string, mixed>>  $allowanceRows
     * @param  array<string, int>  $allowanceCodeCounts
     * @return list<PayrollLineRequest>
     */
    private function buildLines(
        RulePack $pack,
        int $baseSalary,
        array $baseBasis,
        array $allowanceRows,
        array $allowanceCodeCounts,
    ): array {
        $lines = [];
        $sortOrder = 0;

        $lines[] = new PayrollLineRequest(
            ruleKey: 'earning.base_salary',
            category: 'earning',
            quantity: '1',
            basis: $baseBasis,
            sortOrder: $sortOrder++,
            directAmountRial: $baseSalary,
        );

        foreach ($allowanceRows as $allowance) {
            $code = (string) $allowance['code'];
            $ruleKey = 'earning.allowance.'.$code;

            if (($allowanceCodeCounts[$code] ?? 0) > 1) {
                $ruleKey .= '-'.(int) $allowance['contract_allowance_id'];
            }

            $basis = [
                'contract_allowance_id' => (int) $allowance['contract_allowance_id'],
                'allowance_type_id' => (int) $allowance['allowance_type_id'],
                'code' => $code,
                'calc_type' => (string) $allowance['calc_type'],
                'taxable' => (bool) $allowance['taxable'],
                'insurable' => (bool) $allowance['insurable'],
                'effective_from' => (string) $allowance['effective_from'],
                'effective_to' => $allowance['effective_to'] === null ? null : (string) $allowance['effective_to'],
                'source' => (string) $allowance['source'],
            ];

            $lines[] = new PayrollLineRequest(
                ruleKey: $ruleKey,
                category: 'earning',
                quantity: '1',
                basis: $basis,
                sortOrder: $sortOrder++,
                directAmountRial: $this->allowanceAmount($allowance, $baseSalary),
            );
        }

        $packValues = $this->packValues($pack);

        foreach ($packValues as $value) {
            $key = (string) $value->key;
            $category = $this->reservedCategory($key);

            if ($category === null) {
                continue;
            }

            if (
                ! in_array($value->value_type, ['int', 'decimal'], true)
                || ! in_array($value->unit, ['base_salary_multiplier', 'unit'], true)
            ) {
                throw ValidationException::withMessages([
                    'rule_pack' => "مقدار قاعدهٔ «{$key}» برای محاسبهٔ آزمایشی پشتیبانی نمی‌شود؛ نوع یا واحد آن باید عددی مقیاس‌دار باشد.",
                ]);
            }

            $quantity = $value->unit === 'base_salary_multiplier' ? (string) $baseSalary : '1';

            $lines[] = new PayrollLineRequest(
                ruleKey: $key,
                category: $category,
                quantity: $quantity,
                basis: [],
                sortOrder: $sortOrder++,
            );
        }

        return $lines;
    }

    /**
     * @return list<RuleValue>
     */
    private function packValues(RulePack $pack): array
    {
        $values = $pack->relationLoaded('values')
            ? $pack->values->all()
            : $pack->values()->get()->all();

        usort(
            $values,
            static fn (RuleValue $a, RuleValue $b): int => strcmp((string) $a->key, (string) $b->key),
        );

        return $values;
    }

    private function reservedCategory(string $key): ?string
    {
        if (str_starts_with($key, 'insurance.employee.')) {
            return 'statutory';
        }

        if (str_starts_with($key, 'insurance.employer.')) {
            return 'employer_statutory';
        }

        if (str_starts_with($key, 'tax.')) {
            return 'statutory';
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $allowance
     */
    private function allowanceAmount(array $allowance, int $baseSalary): int
    {
        $calcType = (string) $allowance['calc_type'];
        $ruleKey = 'earning.allowance.'.(string) ($allowance['code'] ?? '');

        if ($calcType === 'fixed') {
            $amount = $allowance['amount_rial'] ?? null;

            if (! is_int($amount)) {
                throw InvalidPayrollRuleValue::forType($ruleKey, 'fixed');
            }

            return $amount;
        }

        if ($calcType === 'percent') {
            $percentScaled = $this->percentScaled($allowance['percent'] ?? null, $ruleKey);
            $product = bcadd(bcmul((string) $baseSalary, (string) $percentScaled, 0), '5000', 0);
            $rounded = bcdiv($product, '10000', 0);

            if (bccomp($rounded, (string) PayrollCalculator::MAX_AMOUNT_RIAL, 0) > 0) {
                throw PayrollAmountOutOfRange::forAmount($rounded);
            }

            return (int) $rounded;
        }

        throw InvalidPayrollRuleValue::forType($ruleKey, $calcType === '' ? 'unknown' : $calcType);
    }

    private function percentScaled(mixed $percent, string $ruleKey): int
    {
        if (! is_string($percent) && ! is_int($percent)) {
            throw InvalidPayrollRuleValue::forType($ruleKey, 'percent');
        }

        $raw = trim((string) $percent);

        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $raw, $matches) !== 1) {
            throw InvalidPayrollRuleValue::forType($ruleKey, 'percent');
        }

        return ((int) $matches[1]) * 100 + (int) str_pad($matches[2] ?? '0', 2, '0');
    }
}
