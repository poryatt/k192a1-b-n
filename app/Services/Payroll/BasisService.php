<?php

namespace App\Services\Payroll;

use App\Exceptions\Rules\MissingRuleValue;
use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\RulePack;
use App\Models\SalaryChange;
use App\Models\User;
use App\Services\Rules\RulePackResolver;
use App\Services\Time\AttendancePreflight;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pack-driven legal-basis catalogue, deterministic snapshot and explicit
 * audited per-period confirmation.
 *
 * No legal value, rate or source lives here: every option comes from the
 * effective approved rule pack.
 */
class BasisService
{
    private const GROUPS = ['housing_basis', 'list_total_basis', 'rounding_policy'];

    private const CATALOGUE_MESSAGE = 'فهرست گزینه‌های مبناهای قانونی در بستهٔ قواعد مؤثر کامل یا معتبر نیست.';

    private const CHECKSUM_MESSAGE = 'اثر انگشت بستهٔ قواعد مؤثر موجود نیست؛ تأیید مبنا ممکن نیست.';

    private const CHOICE_MESSAGE = 'گزینهٔ انتخاب‌شده برای مبناهای قانونی معتبر نیست.';

    private const CUSTOM_RIAL_MESSAGE = 'برای گزینهٔ سفارشی، مبلغ ریالی را وارد کنید.';

    private const MISSING_CONTRACT_MESSAGE = 'تأیید مبنا ممکن نیست: برای همهٔ کارکنان فعال قرارداد فعال این دوره لازم است.';

    private const AMBIGUOUS_CONTRACT_MESSAGE = 'تأیید مبنا ممکن نیست: برای برخی کارکنان بیش از یک قرارداد فعال هم‌پوشان وجود دارد.';

    private const ATTENDANCE_MESSAGE = 'تأیید مبنا ممکن نیست: اصلاح‌های کارکرد حل‌نشده یا روزهای ناقص وجود دارد.';

    private const PENDING_DECISION_REQUIRED_MESSAGE = 'دربارهٔ پاداش اطلاعیهٔ معلق تصمیم صریح بگیرید.';

    private const PENDING_DECISION_INVALID_MESSAGE = 'تصمیم پاداش اطلاعیهٔ معلق باید «اعمال نشود» یا «با منبع تأییدشده اعمال شود» باشد.';

    private const PENDING_SOURCE_REQUIRED_MESSAGE = 'برای اعمال پاداش اطلاعیهٔ معلق، منبع تأییدشده را وارد کنید.';

    private const PENDING_SOURCE_INVALID_MESSAGE = 'منبع پاداش اطلاعیهٔ معلق معتبر نیست.';

    public function __construct(
        private readonly RulePackResolver $resolver,
        private readonly AttendancePreflight $attendancePreflight,
    ) {}

    /**
     * @return array{housing_basis: list<array<string, mixed>>, list_total_basis: list<array<string, mixed>>, rounding_policy: list<array<string, mixed>>}
     */
    public function options(Company $company, PayPeriod $period): array
    {
        $pack = $this->resolvePack($company, $period);

        return $this->catalogueFromPack($pack, $company);
    }

    /**
     * @return array{rule_pack: array<string, mixed>, options: array<string, list<array<string, mixed>>>, snapshot: array<string, mixed>, checksum: string}
     */
    public function build(Company $company, PayPeriod $period): array
    {
        $pack = $this->resolvePack($company, $period);
        $options = $this->catalogueFromPack($pack, $company);
        $employees = $this->activeEmployees($company, $period);
        $contractsByEmployee = $this->validatedContracts($company, $period, $employees);

        $this->assertAttendanceResolved($company, $period);

        $snapshot = [
            'company_id' => (int) $company->id,
            'pay_period' => [
                'id' => (int) $period->id,
                'year_jalali' => (int) $period->year_jalali,
                'month_jalali' => (int) $period->month_jalali,
                'start_date' => $period->start_date->toDateString(),
                'end_date' => $period->end_date->toDateString(),
            ],
            'rule_pack' => $this->rulePackSummary($pack),
            'options' => $options,
            'employees' => $this->snapshotEmployees($company, $period, $employees, $contractsByEmployee),
        ];

        $checksum = hash('sha256', $this->canonicalJson($snapshot));

        return [
            'rule_pack' => $this->rulePackSummary($pack),
            'options' => $options,
            'snapshot' => $snapshot,
            'checksum' => $checksum,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function confirm(Company $company, PayPeriod $period, array $data, User $actor): PayrollBasisConfirmation
    {
        if (
            ! $actor->can('payroll.manage')
            || $actor->company_id === null
            || (int) $actor->company_id !== (int) $company->id
            || (int) $period->company_id !== (int) $company->id
        ) {
            throw new AuthorizationException('تأیید مبناهای قانونی این دوره برای این کاربر مجاز نیست.');
        }

        $pack = $this->resolvePack($company, $period);
        $options = $this->catalogueFromPack($pack, $company);

        $housingOption = $this->chosenOption($options['housing_basis'], $data['housing_basis'] ?? null, 'housing_basis');
        $listTotalOption = $this->chosenOption($options['list_total_basis'], $data['list_total_basis'] ?? null, 'list_total_basis');
        $roundingOption = $this->chosenOption($options['rounding_policy'], $data['rounding_policy'] ?? null, 'rounding_policy');

        $pendingDecision = $data['pending_bonus_decision'] ?? null;

        if (! is_string($pendingDecision) || $pendingDecision === '') {
            throw ValidationException::withMessages([
                'pending_bonus_decision' => $pendingDecision === null ? self::PENDING_DECISION_REQUIRED_MESSAGE : self::PENDING_DECISION_INVALID_MESSAGE,
            ]);
        }

        if (! in_array($pendingDecision, ['exclude', 'include'], true)) {
            throw ValidationException::withMessages([
                'pending_bonus_decision' => self::PENDING_DECISION_INVALID_MESSAGE,
            ]);
        }

        $pendingSource = null;

        if ($pendingDecision === 'include') {
            $rawSource = $data['pending_bonus_source'] ?? null;

            if (! is_string($rawSource) || trim($rawSource) === '') {
                throw ValidationException::withMessages([
                    'pending_bonus_source' => self::PENDING_SOURCE_REQUIRED_MESSAGE,
                ]);
            }

            if (mb_strlen($rawSource) > 200) {
                throw ValidationException::withMessages([
                    'pending_bonus_source' => self::PENDING_SOURCE_INVALID_MESSAGE,
                ]);
            }

            $pendingSource = $rawSource;
        }

        $customRial = (int) $housingOption['amount_rial'];

        if (($housingOption['requires_custom_rial'] ?? false) === true) {
            $rawCustom = $data['housing_custom_rial'] ?? null;

            if (! $this->isNonNegativeInteger($rawCustom)) {
                throw ValidationException::withMessages([
                    'housing_custom_rial' => self::CUSTOM_RIAL_MESSAGE,
                ]);
            }

            $customRial = (int) $rawCustom;
        }

        $reason = $data['reason'] ?? null;

        if (! is_string($reason)) {
            $reason = null;
        }

        $employees = $this->activeEmployees($company, $period);
        $contractsByEmployee = $this->validatedContracts($company, $period, $employees);
        $this->assertAttendanceResolved($company, $period);

        $snapshot = [
            'company_id' => (int) $company->id,
            'pay_period' => [
                'id' => (int) $period->id,
                'year_jalali' => (int) $period->year_jalali,
                'month_jalali' => (int) $period->month_jalali,
                'start_date' => $period->start_date->toDateString(),
                'end_date' => $period->end_date->toDateString(),
            ],
            'rule_pack' => $this->rulePackSummary($pack),
            'options' => $options,
            'employees' => $this->snapshotEmployees($company, $period, $employees, $contractsByEmployee),
        ];

        $basis = [
            'housing_basis' => (string) $housingOption['code'],
            'housing_custom_rial' => $customRial,
            'list_total_basis' => (string) $listTotalOption['code'],
            'insurance_total_basis' => (int) $listTotalOption['percent'],
            'rounding_policy' => (string) $roundingOption['code'],
            'pending_notification_bonus' => $pendingDecision,
            'pending_notification_bonus_decision' => $pendingDecision,
            'pending_notification_bonus_source' => $pendingSource,
        ];

        $checksum = hash('sha256', $this->canonicalJson([
            'basis' => $basis,
            'snapshot' => $snapshot,
        ]));

        return DB::transaction(function () use ($company, $period, $basis, $snapshot, $checksum, $actor, $pack, $reason): PayrollBasisConfirmation {
            /** @var Company $lockedCompany */
            $lockedCompany = Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();

            $current = PayrollBasisConfirmation::withoutGlobalScopes()
                ->where('company_id', $lockedCompany->id)
                ->where('pay_period_id', $period->id)
                ->where('status', PayrollBasisConfirmation::STATUS_CONFIRMED)
                ->orderByDesc('confirmed_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($current !== null && hash_equals((string) $current->checksum, $checksum)) {
                return $current;
            }

            $now = now();
            $previousId = $current?->id;

            $before = [
                'housing_basis' => $lockedCompany->housing_basis,
                'housing_custom_rial' => $lockedCompany->housing_custom_rial,
                'insurance_total_basis' => $lockedCompany->insurance_total_basis,
                'rounding_policy' => $lockedCompany->rounding_policy,
                'previous_confirmation_id' => $previousId,
            ];

            if ($current !== null) {
                $current->status = PayrollBasisConfirmation::STATUS_SUPERSEDED;
                $current->superseded_at = $now;
                $current->save();
            }

            $confirmation = new PayrollBasisConfirmation([
                'company_id' => $lockedCompany->id,
                'pay_period_id' => $period->id,
                'rule_pack_id' => $pack->id,
                'status' => PayrollBasisConfirmation::STATUS_CONFIRMED,
                'basis_json' => $basis,
                'snapshot_json' => $snapshot,
                'confirmed_by' => $actor->id,
                'confirmed_at' => $now,
            ]);
            $confirmation->checksum = $checksum;
            $confirmation->save();

            $lockedCompany->housing_basis = $basis['housing_basis'];
            $lockedCompany->housing_custom_rial = $basis['housing_custom_rial'];
            $lockedCompany->insurance_total_basis = $basis['insurance_total_basis'];
            $lockedCompany->rounding_policy = $basis['rounding_policy'];
            $lockedCompany->save();

            AuditLog::record(
                'payroll_basis.confirmed',
                PayrollBasisConfirmation::class,
                $confirmation->id,
                $lockedCompany->id,
                $before,
                [
                    'confirmation_id' => $confirmation->id,
                    'pay_period_id' => $period->id,
                    'rule_pack_id' => $pack->id,
                    'checksum' => $checksum,
                    'housing_basis' => $basis['housing_basis'],
                    'housing_custom_rial' => $basis['housing_custom_rial'],
                    'insurance_total_basis' => $basis['insurance_total_basis'],
                    'rounding_policy' => $basis['rounding_policy'],
                    'list_total_basis' => $basis['list_total_basis'],
                    'pending_notification_bonus' => $basis['pending_notification_bonus_decision'],
                    'previous_confirmation_id' => $previousId,
                ],
                $reason,
            );

            if ($current !== null) {
                AuditLog::record(
                    'payroll_basis.superseded',
                    PayrollBasisConfirmation::class,
                    $current->id,
                    $lockedCompany->id,
                    [
                        'status' => PayrollBasisConfirmation::STATUS_CONFIRMED,
                        'checksum' => (string) $current->checksum,
                    ],
                    [
                        'status' => PayrollBasisConfirmation::STATUS_SUPERSEDED,
                        'superseded_at' => $now->toDateTimeString(),
                        'superseded_by_confirmation_id' => $confirmation->id,
                    ],
                );
            }

            return $confirmation;
        });
    }

    public function current(Company $company, PayPeriod $period): ?PayrollBasisConfirmation
    {
        return PayrollBasisConfirmation::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('pay_period_id', $period->id)
            ->where('status', PayrollBasisConfirmation::STATUS_CONFIRMED)
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->first();
    }

    private function resolvePack(Company $company, PayPeriod $period): RulePack
    {
        try {
            $pack = $this->resolver->forDate($company, $period->start_date);
        } catch (ValidationException $exception) {
            if ($this->hasErrorKey($exception, 'checksum')) {
                throw ValidationException::withMessages(['basis' => self::CHECKSUM_MESSAGE]);
            }

            throw $exception;
        }

        $checksum = $pack->checksum;

        if (! is_string($checksum) || preg_match('/^[a-f0-9]{64}$/', $checksum) !== 1 || ! $pack->hasValidChecksum()) {
            throw ValidationException::withMessages(['basis' => self::CHECKSUM_MESSAGE]);
        }

        return $pack;
    }

    /**
     * @return array{housing_basis: list<array<string, mixed>>, list_total_basis: list<array<string, mixed>>, rounding_policy: list<array<string, mixed>>}
     */
    private function catalogueFromPack(RulePack $pack, Company $company): array
    {
        try {
            $raw = $this->resolver->value($pack, 'basis.options', $company);
        } catch (MissingRuleValue) {
            throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
        } catch (ValidationException $exception) {
            if ($this->hasErrorKey($exception, 'checksum')) {
                throw ValidationException::withMessages(['basis' => self::CHECKSUM_MESSAGE]);
            }

            throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
        }

        if (! is_array($raw) || ! array_is_list($raw) || $raw === []) {
            throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
        }

        $groups = [
            'housing_basis' => [],
            'list_total_basis' => [],
            'rounding_policy' => [],
        ];
        $seen = [
            'housing_basis' => [],
            'list_total_basis' => [],
            'rounding_policy' => [],
        ];

        foreach ($raw as $row) {
            if (! is_array($row) || array_is_list($row)) {
                throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
            }

            $group = $row['group'] ?? null;

            if (! is_string($group) || ! in_array($group, self::GROUPS, true)) {
                throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
            }

            $code = $row['code'] ?? null;
            $label = $row['label_fa'] ?? null;
            $source = $row['source_reference'] ?? null;
            $impact = $row['rial_impact_rial'] ?? null;

            if (
                ! is_string($code) || trim($code) === '' || mb_strlen($code) > 30
                || ! is_string($label) || trim($label) === '' || mb_strlen($label) > 120
                || ! is_string($source) || trim($source) === '' || mb_strlen($source) > 191
                || ! is_int($impact)
                || isset($seen[$group][$code])
            ) {
                throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
            }

            $option = [
                'group' => $group,
                'code' => $code,
                'label_fa' => $label,
                'source_reference' => $source,
                'rial_impact_rial' => $impact,
            ];

            if ($group === 'housing_basis') {
                $amount = $row['amount_rial'] ?? null;

                if (! is_int($amount) || $amount < 0) {
                    throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
                }

                $requiresCustom = $row['requires_custom_rial'] ?? false;

                if (! is_bool($requiresCustom)) {
                    throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
                }

                $option['amount_rial'] = $amount;
                $option['requires_custom_rial'] = $requiresCustom;
            }

            if ($group === 'list_total_basis') {
                $percent = $row['percent'] ?? null;

                if (! is_int($percent) || $percent < 0 || $percent > 100) {
                    throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
                }

                $option['percent'] = $percent;
            }

            $seen[$group][$code] = true;
            $groups[$group][] = $option;
        }

        foreach (self::GROUPS as $group) {
            if ($groups[$group] === []) {
                throw ValidationException::withMessages(['basis' => self::CATALOGUE_MESSAGE]);
            }

            usort(
                $groups[$group],
                static fn (array $a, array $b): int => strcmp((string) $a['code'], (string) $b['code']),
            );
        }

        return $groups;
    }

    /**
     * @param  list<array<string, mixed>>  $options
     * @param  mixed  $chosen
     * @return array<string, mixed>
     */
    private function chosenOption(array $options, $chosen, string $field): array
    {
        if (! is_string($chosen) || $chosen === '') {
            throw ValidationException::withMessages([$field => self::CHOICE_MESSAGE]);
        }

        foreach ($options as $option) {
            if ($option['code'] === $chosen) {
                return $option;
            }
        }

        throw ValidationException::withMessages([$field => self::CHOICE_MESSAGE]);
    }

    private function isNonNegativeInteger(mixed $value): bool
    {
        if (is_int($value)) {
            return $value >= 0;
        }

        if (is_string($value) && preg_match('/^\d+$/', $value) === 1) {
            return true;
        }

        return false;
    }

    /**
     * @return Collection<int, Employee>
     */
    private function activeEmployees(Company $company, PayPeriod $period): Collection
    {
        $endDate = $period->end_date->toDateString();
        $startDate = $period->start_date->toDateString();

        return Employee::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->whereDate('hire_date', '<=', $endDate)
            ->where(function ($query) use ($startDate): void {
                $query->whereNull('termination_date')
                    ->orWhereDate('termination_date', '>=', $startDate);
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return array<int, Collection<int, Contract>>
     */
    private function validatedContracts(Company $company, PayPeriod $period, Collection $employees): array
    {
        $endDate = $period->end_date->toDateString();
        $startDate = $period->start_date->toDateString();
        $result = [];

        foreach ($employees as $employee) {
            $contracts = Contract::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('employee_id', $employee->id)
                ->where('status', 'active')
                ->whereDate('start_date', '<=', $endDate)
                ->where(function ($query) use ($startDate): void {
                    $query->whereNull('end_date')
                        ->orWhereDate('end_date', '>=', $startDate);
                })
                ->orderBy('id')
                ->get();

            if ($contracts->isEmpty()) {
                throw ValidationException::withMessages(['basis' => self::MISSING_CONTRACT_MESSAGE]);
            }

            if ($contracts->count() > 1) {
                throw ValidationException::withMessages(['basis' => self::AMBIGUOUS_CONTRACT_MESSAGE]);
            }

            $result[(int) $employee->id] = $contracts;
        }

        return $result;
    }

    private function assertAttendanceResolved(Company $company, PayPeriod $period): void
    {
        $preflight = $this->attendancePreflight->evaluate($period);
        $codes = array_column($preflight['issues'] ?? [], 'code');
        $blockingCodes = ['pending_punches', 'import_rows_rejected', 'incomplete_days'];

        if (array_intersect($blockingCodes, $codes) !== [] || $this->hasIncompleteDay($company, $period)) {
            throw ValidationException::withMessages(['basis' => self::ATTENDANCE_MESSAGE]);
        }
    }

    private function hasIncompleteDay(Company $company, PayPeriod $period): bool
    {
        return AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereBetween('work_date', [
                $period->start_date->toDateString(),
                $period->end_date->toDateString(),
            ])
            ->where('status', 'incomplete')
            ->exists();
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @param  array<int, Collection<int, Contract>>  $contractsByEmployee
     * @return list<array<string, mixed>>
     */
    private function snapshotEmployees(Company $company, PayPeriod $period, Collection $employees, array $contractsByEmployee): array
    {
        $startDate = $period->start_date->toDateString();
        $endDate = $period->end_date->toDateString();
        $rows = [];

        foreach ($employees as $employee) {
            $contracts = [];

            foreach ($contractsByEmployee[(int) $employee->id] ?? [] as $contract) {
                $allowances = ContractAllowance::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('contract_id', $contract->id)
                    ->whereDate('effective_from', '<=', $endDate)
                    ->where(function ($query) use ($startDate): void {
                        $query->whereNull('effective_to')
                            ->orWhereDate('effective_to', '>=', $startDate);
                    })
                    ->orderBy('allowance_type_id')
                    ->orderBy('effective_from')
                    ->orderBy('id')
                    ->get()
                    ->map(static fn (ContractAllowance $allowance): array => [
                        'id' => (int) $allowance->id,
                        'allowance_type_id' => (int) $allowance->allowance_type_id,
                        'amount_rial' => $allowance->amount_rial === null ? null : (int) $allowance->amount_rial,
                        'percent' => $allowance->percent === null ? null : (string) $allowance->percent,
                        'effective_from' => $allowance->effective_from?->toDateString(),
                        'effective_to' => $allowance->effective_to?->toDateString(),
                    ])
                    ->all();

                $salaryChanges = SalaryChange::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->where('contract_id', $contract->id)
                    ->whereDate('effective_date', '<=', $endDate)
                    ->orderBy('effective_date')
                    ->orderBy('id')
                    ->get()
                    ->map(static fn (SalaryChange $change): array => [
                        'id' => (int) $change->id,
                        'effective_date' => $change->effective_date?->toDateString(),
                        'old_base_rial' => (int) $change->old_base_rial,
                        'new_base_rial' => (int) $change->new_base_rial,
                    ])
                    ->all();

                $contracts[] = [
                    'id' => (int) $contract->id,
                    'contract_no' => (string) $contract->contract_no,
                    'start_date' => $contract->start_date?->toDateString(),
                    'end_date' => $contract->end_date?->toDateString(),
                    'base_salary_rial' => $contract->baseSalaryOn(CarbonImmutable::parse($endDate)),
                    'allowances' => $allowances,
                    'salary_changes' => $salaryChanges,
                ];
            }

            $attendanceQuery = AttendanceDay::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('employee_id', $employee->id)
                ->whereBetween('work_date', [$startDate, $endDate]);

            $days = (clone $attendanceQuery)->count();
            $completeDays = (clone $attendanceQuery)->where('status', 'complete')->count();
            $incompleteDays = (clone $attendanceQuery)->where('status', 'incomplete')->count();

            $leaveDatesByType = [];

            $leaveEntries = LeaveEntry::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('employee_id', $employee->id)
                ->where('status', LeaveEntry::APPROVED)
                ->whereDate('starts_on', '<=', $endDate)
                ->whereDate('ends_on', '>=', $startDate)
                ->orderBy('leave_type_id')
                ->orderBy('id')
                ->get(['leave_type_id', 'starts_on', 'ends_on']);

            foreach ($leaveEntries as $entry) {
                $cursor = CarbonImmutable::parse($entry->starts_on->toDateString());
                $entryEnd = CarbonImmutable::parse($entry->ends_on->toDateString());

                if ($cursor->toDateString() < $startDate) {
                    $cursor = CarbonImmutable::parse($startDate);
                }

                if ($entryEnd->toDateString() > $endDate) {
                    $entryEnd = CarbonImmutable::parse($endDate);
                }

                $typeId = (int) $entry->leave_type_id;

                while ($cursor->lessThanOrEqualTo($entryEnd)) {
                    $leaveDatesByType[$typeId][$cursor->toDateString()] = true;
                    $cursor = $cursor->addDay();
                }
            }

            ksort($leaveDatesByType, SORT_NUMERIC);

            $leaveDaysByType = [];

            foreach ($leaveDatesByType as $typeId => $dates) {
                $dayCount = count($dates);

                if ($dayCount <= 0) {
                    continue;
                }

                $leaveDaysByType[] = [
                    'leave_type_id' => (int) $typeId,
                    'days' => $dayCount,
                ];
            }

            $rows[] = [
                'employee_id' => (int) $employee->id,
                'employee_no' => (string) $employee->employee_no,
                'contracts' => $contracts,
                'attendance' => [
                    'days' => $days,
                    'complete_days' => $completeDays,
                    'incomplete_days' => $incompleteDays,
                ],
                'leave_days_by_type' => $leaveDaysByType,
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function rulePackSummary(RulePack $pack): array
    {
        return [
            'id' => (int) $pack->id,
            'code' => (string) $pack->code,
            'checksum' => (string) $pack->checksum,
            'is_synthetic' => (bool) $pack->is_synthetic,
            'effective_from' => $pack->effective_from?->toDateString(),
            'effective_to' => $pack->effective_to?->toDateString(),
        ];
    }

    private function canonicalJson(mixed $value): string
    {
        return json_encode(
            $this->canonicalize($value),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(fn (mixed $item): mixed => $this->canonicalize($item), $value);
        }

        ksort($value, SORT_STRING);

        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalize($item);
        }

        return $value;
    }

    private function hasErrorKey(ValidationException $exception, string $key): bool
    {
        return array_key_exists($key, $exception->errors());
    }
}
