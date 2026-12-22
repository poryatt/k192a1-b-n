<?php

namespace App\Services\People;

use App\Models\AllowanceType;
use App\Models\AuditLog;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\SalaryChange;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Effective-dated employment contracts, allowance values and salary changes.
 *
 * Rules enforced here (see ADR-015):
 *  - a contract's date range may not overlap any non-cancelled contract of the
 *    same employee in the same company;
 *  - allowance values carry an effective date and source; the amount or percent
 *    must match the allowance type's calculation mode; values of the same type
 *    or code may not overlap;
 *  - salary changes require a reason and an authorized approver, keep history
 *    immutable, and resolve by effective date.
 *
 * No legal rate, threshold or allowance amount is hard-coded in this class.
 */
class ContractService
{
    public function create(Employee $employee, array $data): Contract
    {
        return DB::transaction(function () use ($employee, $data): Contract {
            $this->assertValidContractDateRange($data['start_date'], $data['end_date'] ?? null);

            $this->assertNoOverlap(
                $employee->company_id,
                $employee->id,
                $data['start_date'],
                $data['end_date'] ?? null,
            );

            unset($data['company_id'], $data['employee_id']);

            $contract = new Contract($data);
            $contract->company_id = $employee->company_id;
            $contract->employee_id = $employee->id;
            $contract->save();

            AuditLog::record(
                action: 'contract.created',
                entityType: Contract::class,
                entityId: $contract->id,
                companyId: $contract->company_id,
                after: $this->contractAuditPayload($contract),
            );

            return $contract;
        });
    }

    public function update(Contract $contract, array $data): Contract
    {
        return DB::transaction(function () use ($contract, $data): Contract {
            $this->assertValidContractDateRange($data['start_date'], $data['end_date'] ?? null);

            $this->assertNoOverlap(
                $contract->company_id,
                $contract->employee_id,
                $data['start_date'],
                $data['end_date'] ?? null,
                $contract->id,
            );

            // Serialize with allowance and salary-change writes, and refresh any
            // committed changes made after route-model binding.
            $contract = $this->lockContract($contract);

            $this->assertRangeContainsHistory($contract, $data['start_date'], $data['end_date'] ?? null);

            // Tenant keys and base salary are never changed through contract update.
            unset($data['company_id'], $data['employee_id'], $data['base_salary_rial']);

            $before = $this->contractAuditPayload($contract);
            $contract->fill($data)->save();
            AuditLog::record(
                action: 'contract.updated',
                entityType: Contract::class,
                entityId: $contract->id,
                companyId: $contract->company_id,
                before: $before,
                after: $this->contractAuditPayload($contract),
            );

            return $contract;
        });
    }

    public function addAllowance(Contract $contract, array $data): ContractAllowance
    {
        return DB::transaction(function () use ($contract, $data): ContractAllowance {
            $contract = $this->lockContract($contract);
            $this->assertContractNotCancelled(
                $contract,
                'effective_from',
                'برای قرارداد لغوشده نمی‌توان مقدار مزایا افزود.',
            );

            $type = $this->findAllowanceTypeForContract($contract, $data['allowance_type_id'] ?? null);

            $this->assertAllowanceSource($data);
            [$from, $to] = $this->parseAllowanceRange($data);
            $this->assertAllowanceWithinContract($contract, $from, $to);
            $this->assertAllowanceWithinType($type, $from, $to);
            $this->assertAllowanceMode($type, $data);
            $this->assertNoAllowanceOverlap($contract, $type, $from, $to);

            $allowance = new ContractAllowance($this->normalizedAllowanceData($type, $data));
            $allowance->company_id = $contract->company_id;
            $allowance->contract_id = $contract->id;
            $allowance->save();

            AuditLog::record(
                action: 'contract_allowance.created',
                entityType: ContractAllowance::class,
                entityId: $allowance->id,
                companyId: $contract->company_id,
                after: $this->allowanceAuditPayload($allowance),
            );

            return $allowance;
        });
    }

    public function updateAllowance(Contract $contract, ContractAllowance $allowance, array $data): ContractAllowance
    {
        return DB::transaction(function () use ($contract, $allowance, $data): ContractAllowance {
            $contract = $this->lockContract($contract);
            $this->assertContractNotCancelled(
                $contract,
                'effective_from',
                'برای قرارداد لغوشده نمی‌توان مقدار مزایا را ویرایش کرد.',
            );

            // The type of an existing value is fixed; changing it would silently
            // reinterpret earlier payroll evidence.
            $lockedAllowance = ContractAllowance::withoutGlobalScopes()
                ->where('company_id', $contract->company_id)
                ->where('contract_id', $contract->id)
                ->whereKey($allowance->id)
                ->lockForUpdate()
                ->firstOrFail();

            $type = $this->findAllowanceTypeForContract($contract, $lockedAllowance->allowance_type_id);

            $this->assertAllowanceSource($data);
            [$from, $to] = $this->parseAllowanceRange($data);
            $this->assertAllowanceWithinContract($contract, $from, $to);
            $this->assertAllowanceWithinType($type, $from, $to);
            $this->assertAllowanceMode($type, $data);
            $this->assertNoAllowanceOverlap($contract, $type, $from, $to, $lockedAllowance->id);

            $before = $this->allowanceAuditPayload($lockedAllowance);
            $lockedAllowance->fill($this->normalizedAllowanceData($type, $data))->save();

            AuditLog::record(
                action: 'contract_allowance.updated',
                entityType: ContractAllowance::class,
                entityId: $lockedAllowance->id,
                companyId: $contract->company_id,
                before: $before,
                after: $this->allowanceAuditPayload($lockedAllowance),
            );

            return $lockedAllowance;
        });
    }

    public function recordSalaryChange(Contract $contract, array $data, User $approver): SalaryChange
    {
        return DB::transaction(function () use ($contract, $data, $approver): SalaryChange {
            // Serialize salary changes for the same contract; the unique date
            // constraint is the final backstop.
            $contract = $this->lockContract($contract);
            $this->assertContractNotCancelled(
                $contract,
                'effective_date',
                'برای قرارداد لغوشده نمی‌توان تغییر مزد ثبت کرد.',
            );

            if ((int) $approver->company_id !== (int) $contract->company_id
                || ! $approver->can('contracts.approve')) {
                throw new AuthorizationException(
                    'ثبت تغییر مزد فقط توسط تأییدکنندهٔ مجاز همان شرکت انجام می‌شود.'
                );
            }

            $reason = $data['reason'] ?? null;

            if (! is_string($reason) || trim($reason) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'دلیل تغییر مزد الزامی است.',
                ]);
            }

            if (mb_strlen(trim($reason)) < 3) {
                throw ValidationException::withMessages([
                    'reason' => 'دلیل تغییر مزد را کامل‌تر بنویسید.',
                ]);
            }

            $effectiveDate = $data['effective_date'] ?? null;

            if (! is_string($effectiveDate) || trim($effectiveDate) === '') {
                throw ValidationException::withMessages([
                    'effective_date' => 'تاریخ اثر تغییر مزد الزامی است.',
                ]);
            }

            $effective = CarbonImmutable::parse($effectiveDate)->startOfDay();

            if ($effective->lessThan($contract->start_date)) {
                throw ValidationException::withMessages([
                    'effective_date' => 'تاریخ اثر تغییر مزد نمی‌تواند قبل از شروع قرارداد باشد.',
                ]);
            }

            if ($contract->end_date !== null && $effective->greaterThan($contract->end_date)) {
                throw ValidationException::withMessages([
                    'effective_date' => 'تاریخ اثر تغییر مزد نمی‌تواند بعد از پایان قرارداد باشد.',
                ]);
            }

            $latest = SalaryChange::withoutGlobalScopes()
                ->where('company_id', $contract->company_id)
                ->where('contract_id', $contract->id)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($latest !== null && $effective->lessThanOrEqualTo($latest->effective_date)) {
                throw ValidationException::withMessages([
                    'effective_date' => 'تغییر مزد باید بعد از آخرین تغییر ثبت‌شده باشد؛ برای اصلاح سابقه با حسابدار هماهنگ کنید.',
                ]);
            }

            $duplicate = SalaryChange::withoutGlobalScopes()
                ->where('company_id', $contract->company_id)
                ->where('contract_id', $contract->id)
                ->whereDate('effective_date', $effective->toDateString())
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'effective_date' => 'برای این قرارداد در این تاریخ قبلاً تغییر مزد ثبت شده است.',
                ]);
            }

            $oldBase = $this->resolveBaseSalary($contract, $effective->subDay());
            $newBase = (int) $data['new_base_rial'];

            if ($newBase === $oldBase) {
                throw ValidationException::withMessages([
                    'new_base_rial' => 'مزد جدید با مزد فعلی در این تاریخ یکسان است.',
                ]);
            }

            $change = SalaryChange::create([
                'company_id' => $contract->company_id,
                'employee_id' => $contract->employee_id,
                'contract_id' => $contract->id,
                'old_base_rial' => $oldBase,
                'new_base_rial' => $newBase,
                'effective_date' => $effective->toDateString(),
                'reason' => $reason,
                'approved_by' => $approver->id,
                'approved_at' => now(),
            ]);

            AuditLog::record(
                action: 'salary_change.recorded',
                entityType: SalaryChange::class,
                entityId: $change->id,
                companyId: $contract->company_id,
                after: [
                    'contract_id' => $contract->id,
                    'old_base_rial' => $oldBase,
                    'new_base_rial' => $newBase,
                    'effective_date' => $effective->toDateString(),
                    'reason' => $reason,
                    'approved_by' => $approver->id,
                    'approved_at' => $change->approved_at?->format('Y-m-d H:i:s'),
                ],
            );

            return $change;
        });
    }

    private function resolveBaseSalary(Contract $contract, CarbonInterface|string $date): int
    {
        $on = $date instanceof CarbonInterface
            ? $date
            : CarbonImmutable::parse($date)->startOfDay();

        return $contract->baseSalaryOn($on);
    }

    private function assertValidContractDateRange(string $startDate, ?string $endDate): void
    {
        if (! filled($endDate)) {
            return;
        }

        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = CarbonImmutable::parse($endDate)->startOfDay();

        if ($end->lessThan($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'تاریخ پایان قرارداد نمی‌تواند قبل از تاریخ شروع باشد.',
            ]);
        }
    }

    /**
     * Block any date-range intersection with a non-cancelled contract of the same
     * employee. Rows are locked inside the caller's transaction so two concurrent
     * creates cannot both pass the check.
     */
    private function assertNoOverlap(
        int $companyId,
        int $employeeId,
        string $startDate,
        ?string $endDate,
        ?int $ignoreId = null,
    ): void {
        $this->assertValidContractDateRange($startDate, $endDate);

        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = filled($endDate) ? CarbonImmutable::parse($endDate)->startOfDay() : null;

        // Serialize concurrent contract writes for this employee even when no
        // contract row exists yet (locking only existing contract rows is not
        // enough to close that race).
        Employee::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereKey($employeeId)
            ->lockForUpdate()
            ->firstOrFail();

        $others = Contract::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('employee_id', $employeeId)
            ->where('status', '!=', 'cancelled')
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->lockForUpdate()
            ->get(['id', 'contract_no', 'start_date', 'end_date']);

        foreach ($others as $other) {
            $otherStart = $other->start_date->toImmutable()->startOfDay();
            $otherEnd = $other->end_date?->toImmutable()->startOfDay();

            $overlaps = ($end === null || $otherStart->lessThanOrEqualTo($end))
                && ($otherEnd === null || $otherEnd->greaterThanOrEqualTo($start));

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'start_date' => "این بازه با قرارداد «{$other->contract_no}» هم‌پوشانی دارد. برای هر کارمند در یک زمان فقط یک قرارداد فعال مجاز است.",
                ]);
            }
        }
    }

    /**
     * Shrinking a contract must not orphan effective-dated history that already
     * exists. The owner must correct or cancel those records explicitly.
     */
    private function assertRangeContainsHistory(Contract $contract, string $startDate, ?string $endDate): void
    {
        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = filled($endDate) ? CarbonImmutable::parse($endDate)->startOfDay() : null;

        $earliestChange = $contract->salaryChanges()->min('effective_date');
        $latestChange = $contract->salaryChanges()->max('effective_date');

        if ($earliestChange !== null && CarbonImmutable::parse($earliestChange)->startOfDay()->lessThan($start)) {
            throw ValidationException::withMessages([
                'start_date' => 'تاریخ شروع قرارداد نمی‌تواند بعد از تاریخ یک تغییر مزد ثبت‌شده باشد.',
            ]);
        }

        if ($end !== null && $latestChange !== null && CarbonImmutable::parse($latestChange)->startOfDay()->greaterThan($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'تاریخ پایان قرارداد نمی‌تواند قبل از آخرین تغییر مزد ثبت‌شده باشد.',
            ]);
        }

        $earliestAllowance = $contract->allowances()->min('effective_from');
        if ($earliestAllowance !== null && CarbonImmutable::parse($earliestAllowance)->startOfDay()->lessThan($start)) {
            throw ValidationException::withMessages([
                'start_date' => 'تاریخ شروع قرارداد نمی‌تواند بعد از تاریخ اثر یک مزایای ثبت‌شده باشد.',
            ]);
        }

        if ($end === null) {
            return;
        }

        $openEndedAllowance = $contract->allowances()->whereNull('effective_to')->exists();
        $latestAllowance = $contract->allowances()->whereNotNull('effective_to')->max('effective_to');

        if ($openEndedAllowance || ($latestAllowance !== null && CarbonImmutable::parse($latestAllowance)->startOfDay()->greaterThan($end))) {
            throw ValidationException::withMessages([
                'end_date' => 'پیش از کوتاه‌کردن قرارداد، بازهٔ مزایای ثبت‌شده را اصلاح کنید.',
            ]);
        }
    }

    private function assertAllowanceWithinContract(Contract $contract, CarbonInterface $from, ?CarbonInterface $to): void
    {
        if ($from->lessThan($contract->start_date)) {
            throw ValidationException::withMessages([
                'effective_from' => 'تاریخ اثر مزایا نمی‌تواند قبل از شروع قرارداد باشد.',
            ]);
        }

        if ($contract->end_date === null) {
            return;
        }

        if ($to === null) {
            throw ValidationException::withMessages([
                'effective_to' => 'برای قرارداد دارای تاریخ پایان، تاریخ پایان اثر مزایا الزامی است.',
            ]);
        }

        if ($to->greaterThan($contract->end_date)) {
            throw ValidationException::withMessages([
                'effective_to' => 'تاریخ پایان مزایا نمی‌تواند بعد از پایان قرارداد باشد.',
            ]);
        }
    }

    private function assertAllowanceWithinType(AllowanceType $type, CarbonInterface $from, ?CarbonInterface $to): void
    {
        if ($from->lessThan($type->effective_from)) {
            throw ValidationException::withMessages([
                'effective_from' => 'تاریخ اثر مزایا نمی‌تواند قبل از شروع اعتبار نوع مزایا باشد.',
            ]);
        }

        if ($type->effective_to === null) {
            return;
        }

        if ($to === null) {
            throw ValidationException::withMessages([
                'effective_to' => 'برای این نوع مزایا تاریخ پایان اثر الزامی است.',
            ]);
        }

        if ($to->greaterThan($type->effective_to)) {
            throw ValidationException::withMessages([
                'effective_to' => 'تاریخ پایان مزایا نمی‌تواند بعد از پایان اعتبار نوع مزایا باشد.',
            ]);
        }
    }

    private function findAllowanceTypeForContract(Contract $contract, mixed $allowanceTypeId): AllowanceType
    {
        if (! is_int($allowanceTypeId)
            && ! (is_string($allowanceTypeId) && ctype_digit($allowanceTypeId))) {
            throw ValidationException::withMessages([
                'allowance_type_id' => 'نوع مزایای انتخاب‌شده در این شرکت وجود ندارد.',
            ]);
        }

        $typeId = (int) $allowanceTypeId;

        if ($typeId <= 0) {
            throw ValidationException::withMessages([
                'allowance_type_id' => 'نوع مزایای انتخاب‌شده در این شرکت وجود ندارد.',
            ]);
        }

        return AllowanceType::withoutGlobalScopes()
            ->where('company_id', $contract->company_id)
            ->findOrFail($typeId);
    }

    private function assertAllowanceSource(array $data): void
    {
        $source = $data['source'] ?? null;

        if (! is_string($source) || trim($source) === '' || mb_strlen($source) > 200) {
            throw ValidationException::withMessages([
                'source' => 'منبع یا مستند مقدار مزایا الزامی است.',
            ]);
        }
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable|null}
     */
    private function parseAllowanceRange(array $data): array
    {
        $fromRaw = $data['effective_from'] ?? null;

        if (! is_string($fromRaw) || trim($fromRaw) === '') {
            throw ValidationException::withMessages([
                'effective_from' => 'تاریخ اثر مزایا الزامی است.',
            ]);
        }

        $from = CarbonImmutable::parse($fromRaw)->startOfDay();
        $toRaw = $data['effective_to'] ?? null;
        $to = filled($toRaw) ? CarbonImmutable::parse((string) $toRaw)->startOfDay() : null;

        if ($to !== null && $to->lessThan($from)) {
            throw ValidationException::withMessages([
                'effective_to' => 'تاریخ پایان مزایا نمی‌تواند قبل از تاریخ اثر باشد.',
            ]);
        }

        return [$from, $to];
    }

    private function assertAllowanceMode(AllowanceType $type, array $data): void
    {
        $amount = $data['amount_rial'] ?? null;
        $percent = $data['percent'] ?? null;
        $hasAmount = $amount !== null && $amount !== '';
        $hasPercent = $percent !== null && $percent !== '';
        $errors = [];

        if ($type->calc_type === 'fixed') {
            if ($hasPercent) {
                $errors['percent'] = 'برای مزایای مبلغی، درصد قابل قبول نیست.';
            }

            if (! $hasAmount) {
                $errors['amount_rial'] = 'برای مزایای مبلغی، مبلغ به ریال الزامی است.';
            } elseif (! is_int($amount) && ! (is_string($amount) && preg_match('/^[+-]?\d+$/', trim($amount)) === 1)) {
                $errors['amount_rial'] = 'مبلغ مزایا باید عدد صحیح و به ریال باشد.';
            } elseif ((int) $amount < 0) {
                $errors['amount_rial'] = 'مبلغ مزایا نمی‌تواند منفی باشد.';
            } elseif ((int) $amount > 9_000_000_000_000) {
                $errors['amount_rial'] = 'مبلغ مزایا باید عدد صحیح و به ریال باشد.';
            }
        } elseif ($type->calc_type === 'percent') {
            if ($hasAmount) {
                $errors['amount_rial'] = 'برای مزایای درصدی، مبلغ ریالی قابل قبول نیست.';
            }

            if (! $hasPercent) {
                $errors['percent'] = 'برای مزایای درصدی، درصد الزامی است.';
            } elseif (! is_numeric($percent)) {
                $errors['percent'] = 'درصد مزایا باید عدد باشد.';
            } else {
                $value = (float) $percent;

                if ($value < 0 || $value > 100) {
                    $errors['percent'] = 'درصد مزایا باید بین ۰ تا ۱۰۰ باشد.';
                } else {
                    $decimals = $this->decimalPlaces($percent);

                    if ($decimals === null) {
                        $errors['percent'] = 'درصد مزایا باید عدد باشد.';
                    } elseif ($decimals > 2) {
                        $errors['percent'] = 'درصد مزایا حداکثر دو رقم اعشار می‌تواند داشته باشد.';
                    }
                }
            }
        } else {
            $errors['allowance_type_id'] = 'نوع محاسبهٔ «فرمولی» در این نسخه پشتیبانی نمی‌شود؛ نوع مبلغی یا درصدی انتخاب کنید.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function decimalPlaces(mixed $value): ?int
    {
        if (is_int($value)) {
            return 0;
        }

        if (is_string($value)) {
            $normalized = trim($value);

            if (preg_match('/^[+-]?\d+(?:\.(\d+))?$/', $normalized, $matches) === 1) {
                return isset($matches[1]) ? strlen($matches[1]) : 0;
            }

            if (! is_numeric($normalized)) {
                return null;
            }

            $value = (float) $normalized;
        }

        if (! is_float($value) || ! is_finite($value)) {
            return null;
        }

        $formatted = rtrim(rtrim(sprintf('%.14F', $value), '0'), '.');

        if (str_contains($formatted, '.')) {
            return strlen(substr($formatted, strpos($formatted, '.') + 1));
        }

        return 0;
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedAllowanceData(AllowanceType $type, array $data): array
    {
        $normalized = [
            'allowance_type_id' => $type->id,
            'effective_from' => $data['effective_from'],
            'effective_to' => filled($data['effective_to'] ?? null) ? $data['effective_to'] : null,
            'source' => $data['source'],
        ];

        if ($type->calc_type === 'fixed') {
            $normalized['amount_rial'] = (int) $data['amount_rial'];
            $normalized['percent'] = null;
        } else {
            $normalized['amount_rial'] = null;
            $normalized['percent'] = is_string($data['percent'])
                ? trim($data['percent'])
                : (string) $data['percent'];
        }

        return $normalized;
    }

    private function lockContract(Contract $contract): Contract
    {
        return Contract::withoutGlobalScopes()
            ->whereKey($contract->id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function assertContractNotCancelled(Contract $contract, string $field, string $message): void
    {
        if ($contract->status === 'cancelled') {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function assertNoAllowanceOverlap(
        Contract $contract,
        AllowanceType $type,
        CarbonInterface $from,
        ?CarbonInterface $to,
        ?int $ignoreId = null,
    ): void {
        $others = ContractAllowance::withoutGlobalScopes()
            ->join('allowance_types', 'allowance_types.id', '=', 'contract_allowances.allowance_type_id')
            ->where('contract_allowances.company_id', $contract->company_id)
            ->where('contract_allowances.contract_id', $contract->id)
            ->where('allowance_types.company_id', $contract->company_id)
            ->where('allowance_types.code', $type->code)
            ->when($ignoreId !== null, fn ($query) => $query->where('contract_allowances.id', '!=', $ignoreId))
            ->lockForUpdate()
            ->get([
                'contract_allowances.id as id',
                'contract_allowances.effective_from as effective_from',
                'contract_allowances.effective_to as effective_to',
            ]);

        foreach ($others as $other) {
            $otherFrom = CarbonImmutable::parse($other->effective_from)->startOfDay();
            $otherTo = $other->effective_to !== null
                ? CarbonImmutable::parse($other->effective_to)->startOfDay()
                : null;

            $overlaps = ($to === null || $otherFrom->lessThanOrEqualTo($to))
                && ($otherTo === null || $otherTo->greaterThanOrEqualTo($from));

            if ($overlaps) {
                throw ValidationException::withMessages([
                    'effective_from' => 'این بازه با مقدار دیگری از همین نوع مزایا در این قرارداد هم‌پوشانی دارد.',
                ]);
            }
        }
    }

    /**
     * Audit allowlist: no personal identifiers, only contractual facts.
     *
     * @return array<string, mixed>
     */
    private function contractAuditPayload(Contract $contract): array
    {
        return [
            'contract_no' => $contract->contract_no,
            'employee_id' => $contract->employee_id,
            'type' => $contract->type,
            'start_date' => $contract->start_date?->toDateString(),
            'end_date' => $contract->end_date?->toDateString(),
            'base_salary_rial' => $contract->base_salary_rial,
            'status' => $contract->status,
            'signed_at' => $contract->signed_at?->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function allowanceAuditPayload(ContractAllowance $allowance): array
    {
        return [
            'contract_id' => $allowance->contract_id,
            'allowance_type_id' => $allowance->allowance_type_id,
            'amount_rial' => $allowance->amount_rial,
            'percent' => $allowance->percent,
            'effective_from' => $allowance->effective_from?->toDateString(),
            'effective_to' => $allowance->effective_to?->toDateString(),
            'source' => $allowance->source,
        ];
    }
}
