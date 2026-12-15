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
 *    may not overlap;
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
            $this->assertNoOverlap(
                $employee->company_id,
                $employee->id,
                $data['start_date'],
                $data['end_date'] ?? null,
            );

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

            // Base salary is only changed through the approved salary-change flow.
            unset($data['base_salary_rial']);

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

            $type = AllowanceType::withoutGlobalScopes()
                ->where('company_id', $contract->company_id)
                ->findOrFail($data['allowance_type_id']);

            $this->assertAllowanceWithinContract($contract, $data['effective_from'], $data['effective_to'] ?? null);
            $this->assertAllowanceWithinType($type, $data['effective_from'], $data['effective_to'] ?? null);
            $this->assertNoAllowanceOverlap(
                $contract,
                $type->id,
                $data['effective_from'],
                $data['effective_to'] ?? null,
            );

            $allowance = new ContractAllowance($data);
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
            unset($data['allowance_type_id']);
            $data['company_id'] = $contract->company_id;
            $data['contract_id'] = $contract->id;

            $type = AllowanceType::withoutGlobalScopes()
                ->where('company_id', $contract->company_id)
                ->findOrFail($allowance->allowance_type_id);

            $this->assertAllowanceWithinContract($contract, $data['effective_from'], $data['effective_to'] ?? null);
            $this->assertAllowanceWithinType($type, $data['effective_from'], $data['effective_to'] ?? null);
            $this->assertNoAllowanceOverlap(
                $contract,
                $allowance->allowance_type_id,
                $data['effective_from'],
                $data['effective_to'] ?? null,
                $allowance->id,
            );

            $before = $this->allowanceAuditPayload($allowance);
            $allowance->fill($data)->save();

            AuditLog::record(
                action: 'contract_allowance.updated',
                entityType: ContractAllowance::class,
                entityId: $allowance->id,
                companyId: $contract->company_id,
                before: $before,
                after: $this->allowanceAuditPayload($allowance),
            );

            return $allowance;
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

            $effective = CarbonImmutable::parse($data['effective_date'])->startOfDay();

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

            $latest = $contract->salaryChanges()
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->first();

            if ($latest !== null && $effective->lessThanOrEqualTo($latest->effective_date)) {
                throw ValidationException::withMessages([
                    'effective_date' => 'تغییر مزد باید بعد از آخرین تغییر ثبت‌شده باشد؛ برای اصلاح سابقه با حسابدار هماهنگ کنید.',
                ]);
            }

            $duplicate = SalaryChange::withoutGlobalScopes()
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
                'reason' => $data['reason'],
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
                    'reason' => $data['reason'],
                    'approved_by' => $approver->id,
                ],
            );

            return $change;
        });
    }

    /**
     * Base salary in force on a date (public wrapper for controllers/views).
     */
    public function baseSalaryOn(Contract $contract, ?CarbonInterface $date = null): int
    {
        return $this->resolveBaseSalary($contract, ($date ?? now())->toDateString());
    }

    private function resolveBaseSalary(Contract $contract, CarbonInterface|string $date): int
    {
        $on = $date instanceof CarbonInterface
            ? $date
            : CarbonImmutable::parse($date)->startOfDay();

        return $contract->baseSalaryOn($on);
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
        $start = CarbonImmutable::parse($startDate)->startOfDay();
        $end = filled($endDate) ? CarbonImmutable::parse($endDate)->startOfDay() : null;

        if ($end !== null && $end->lessThan($start)) {
            // A separate validation rule reports the reversed range.
            return;
        }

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

    private function assertAllowanceWithinContract(Contract $contract, string $fromDate, ?string $toDate): void
    {
        $from = CarbonImmutable::parse($fromDate)->startOfDay();
        $to = filled($toDate) ? CarbonImmutable::parse($toDate)->startOfDay() : null;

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

    private function assertAllowanceWithinType(AllowanceType $type, string $fromDate, ?string $toDate): void
    {
        $from = CarbonImmutable::parse($fromDate)->startOfDay();
        $to = filled($toDate) ? CarbonImmutable::parse($toDate)->startOfDay() : null;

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
        int $allowanceTypeId,
        string $fromDate,
        ?string $toDate,
        ?int $ignoreId = null,
    ): void {
        $from = CarbonImmutable::parse($fromDate)->startOfDay();
        $to = filled($toDate) ? CarbonImmutable::parse($toDate)->startOfDay() : null;

        $others = ContractAllowance::withoutGlobalScopes()
            ->where('company_id', $contract->company_id)
            ->where('contract_id', $contract->id)
            ->where('allowance_type_id', $allowanceTypeId)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->lockForUpdate()
            ->get(['id', 'effective_from', 'effective_to']);

        foreach ($others as $other) {
            $otherFrom = $other->effective_from->toImmutable()->startOfDay();
            $otherTo = $other->effective_to?->toImmutable()->startOfDay();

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
