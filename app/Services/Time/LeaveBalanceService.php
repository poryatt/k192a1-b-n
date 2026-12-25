<?php

namespace App\Services\Time;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveBalanceEntry;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Rules\RulePackResolver;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Append-only leave balance ledger.
 *
 * No entitlement value lives here: annual accrual is read from an approved
 * rule pack and nothing is written when that value is unavailable.
 */
class LeaveBalanceService
{
    public const ENTITLEMENT_KEY = 'leave.entitlement.annual_days';

    private const USAGE_RULE_KEY = 'leave.usage.actual';

    private const MAX_DAYS_X100 = 36600;

    private const MANAGE_DENIED = 'اجازهٔ مدیریت ماندهٔ مرخصی را ندارید.';

    public function __construct(private readonly RulePackResolver $resolver) {}

    public function balanceDaysX100(Company $company, Employee $employee, ?LeaveType $type = null): int
    {
        return (int) LeaveBalanceEntry::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->when($type !== null, static fn ($query) => $query->where('leave_type_id', $type->id))
            ->sum('days_x100');
    }

    /**
     * Balances of active employees. `by_type` is keyed by leave type id, with 0
     * for movements that are not tied to a type; it is empty without any row.
     *
     * @return list<array{employee_id: int, employee_no: mixed, days_x100: int, by_type: array<int, int>}>
     */
    public function balancesForCompany(Company $company, User $actor): array
    {
        if (
            (int) $actor->company_id !== (int) $company->id
            || (! $actor->can('leave.balances.manage') && ! $actor->can('leave.view'))
        ) {
            throw new AuthorizationException('اجازهٔ مشاهدهٔ ماندهٔ مرخصی را ندارید.');
        }

        $sums = LeaveBalanceEntry::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->groupBy('employee_id', 'leave_type_id')
            ->selectRaw('employee_id, leave_type_id, SUM(days_x100) as total')
            ->toBase()
            ->get()
            ->groupBy('employee_id');

        return Employee::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->orderBy('employee_no')
            ->orderBy('id')
            ->get()
            ->map(static function (Employee $employee) use ($sums): array {
                $byType = [];

                foreach ($sums->get($employee->id, []) as $row) {
                    $byType[(int) $row->leave_type_id] = (int) $row->total;
                }

                return [
                    'employee_id' => (int) $employee->id,
                    'employee_no' => $employee->employee_no,
                    'days_x100' => array_sum($byType),
                    'by_type' => $byType,
                ];
            })
            ->values()
            ->all();
    }

    /** Appends one movement. A repeated dedupe key returns the stored row untouched. */
    public function append(
        Company $company,
        Employee $employee,
        ?LeaveType $type,
        string $entryType,
        int $daysX100,
        string $dedupeKey,
        ?string $ruleKey,
        ?string $reason,
        ?LeaveEntry $leaveEntry,
        User $actor,
    ): LeaveBalanceEntry {
        if ((int) $actor->company_id !== (int) $company->id) {
            throw new AuthorizationException(self::MANAGE_DENIED);
        }

        if (! in_array($entryType, LeaveBalanceEntry::TYPES, true)) {
            throw ValidationException::withMessages(['entry_type' => 'نوع ثبت مانده معتبر نیست.']);
        }

        $this->assertDays($daysX100);

        if ((int) $employee->company_id !== (int) $company->id) {
            throw ValidationException::withMessages(['employee_id' => 'کارمند انتخاب‌شده در همین شرکت ثبت نشده است.']);
        }

        if (
            ($type !== null && (int) $type->company_id !== (int) $company->id)
            || ($leaveEntry !== null && (int) $leaveEntry->company_id !== (int) $company->id)
        ) {
            throw ValidationException::withMessages(['leave_type_id' => 'نوع مرخصی انتخاب‌شده در همین شرکت ثبت نشده است.']);
        }

        return DB::transaction(function () use ($company, $employee, $type, $entryType, $daysX100, $dedupeKey, $ruleKey, $reason, $leaveEntry, $actor): LeaveBalanceEntry {
            $row = LeaveBalanceEntry::query()
                ->withoutGlobalScopes()
                ->firstOrCreate(
                    ['company_id' => $company->id, 'dedupe_key' => $dedupeKey],
                    [
                        'employee_id' => $employee->id,
                        'leave_type_id' => $type?->id,
                        'entry_type' => $entryType,
                        'days_x100' => $daysX100,
                        'rule_key' => $ruleKey,
                        'reason' => $reason,
                        'leave_entry_id' => $leaveEntry?->id,
                        'created_by' => $actor->id,
                    ],
                );

            if ($row->wasRecentlyCreated) {
                AuditLog::record(
                    action: 'leave.balance_appended',
                    entityType: LeaveBalanceEntry::class,
                    entityId: $row->id,
                    companyId: $company->id,
                    after: [
                        'employee_id' => $row->employee_id,
                        'leave_type_id' => $row->leave_type_id,
                        'entry_type' => $row->entry_type,
                        'days_x100' => $row->days_x100,
                        'rule_key' => $row->rule_key,
                        'leave_entry_id' => $row->leave_entry_id,
                    ],
                );
            }

            return $row;
        });
    }

    /**
     * @return array{created: int, existing: int, employees: int, reason?: string}
     */
    public function accrueAnnual(Company $company, int $jalaliYear, User $actor): array
    {
        $this->assertManager($company, $actor);

        try {
            $pack = $this->resolver->forDate($company, CarbonImmutable::now($company->timezone));
            $days = $this->resolver->value($pack, self::ENTITLEMENT_KEY, $company);
        } catch (MissingRulePack|MissingRuleValue|AmbiguousRulePack|SyntheticRulePackNotAllowed|ValidationException) {
            return ['created' => 0, 'existing' => 0, 'employees' => 0, 'reason' => 'rule_pack_incomplete'];
        }

        if ((! is_int($days) && ! is_float($days)) || $days < 0 || $days > 365) {
            throw ValidationException::withMessages([
                'rule_pack' => 'مقدار قاعدهٔ مرخصی «leave.entitlement.annual_days» باید عدد بین ۰ تا ۳۶۵ روز باشد.',
            ]);
        }

        $daysX100 = (int) round($days * 100, 0, PHP_ROUND_HALF_UP);

        return DB::transaction(function () use ($company, $jalaliYear, $actor, $daysX100): array {
            $employees = Employee::query()
                ->withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->get();

            $result = ['created' => 0, 'existing' => 0, 'employees' => $employees->count()];

            // The ledger holds no zero movements.
            if ($daysX100 === 0) {
                return $result;
            }

            foreach ($employees as $employee) {
                $row = $this->append(
                    $company,
                    $employee,
                    null,
                    LeaveBalanceEntry::ACCRUAL,
                    $daysX100,
                    "accrual:{$jalaliYear}:{$employee->id}",
                    self::ENTITLEMENT_KEY,
                    null,
                    null,
                    $actor,
                );

                $result[$row->wasRecentlyCreated ? 'created' : 'existing']++;
            }

            return $result;
        });
    }

    public function adjust(
        Company $company,
        Employee $employee,
        ?LeaveType $type,
        int $daysX100,
        string $reason,
        User $actor,
    ): LeaveBalanceEntry {
        $this->assertManager($company, $actor);

        $reason = trim($reason);

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'دلیل اصلاح مانده الزامی است (حداقل ۳ و حداکثر ۵۰۰ نویسه).',
            ]);
        }

        $unique = hash('sha256', implode('|', [$employee->id, $daysX100, $reason, (string) Str::ulid()]));

        return $this->append(
            $company,
            $employee,
            $type,
            LeaveBalanceEntry::ADJUSTMENT,
            $daysX100,
            "adjustment:{$actor->id}:{$unique}",
            null,
            $reason,
            null,
            $actor,
        );
    }

    /**
     * Debits an approved entry. Once an accrual exists for the year the leave
     * starts in, the balance may not go negative; without one nothing is assumed.
     */
    public function usageForApprovedEntry(LeaveEntry $entry, User $actor): LeaveBalanceEntry
    {
        [$company, $employee, $type] = $this->contextFor($entry);
        $daysX100 = $entry->working_days * 100;

        return DB::transaction(function () use ($entry, $actor, $company, $employee, $type, $daysX100): LeaveBalanceEntry {
            if (
                $this->hasAccrualForYearOf($company, $employee, $entry)
                && $this->balanceDaysX100($company, $employee) - $daysX100 < 0
            ) {
                throw ValidationException::withMessages([
                    'status' => 'ماندهٔ مرخصی کارمند برای این درخواست کافی نیست.',
                ]);
            }

            return $this->append(
                $company,
                $employee,
                $type,
                LeaveBalanceEntry::USAGE,
                -$daysX100,
                "leave_entry:{$entry->id}:usage",
                self::USAGE_RULE_KEY,
                null,
                $entry,
                $actor,
            );
        });
    }

    /** Credits back a cancelled entry. Entries that were never debited get nothing. */
    public function reverseForCancelledEntry(LeaveEntry $entry, User $actor, ?string $reason = null): ?LeaveBalanceEntry
    {
        [$company, $employee, $type] = $this->contextFor($entry);

        $usage = LeaveBalanceEntry::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('dedupe_key', "leave_entry:{$entry->id}:usage")
            ->first();

        if ($usage === null) {
            return null;
        }

        return $this->append(
            $company,
            $employee,
            $type,
            LeaveBalanceEntry::REVERSAL,
            -$usage->days_x100,
            "leave_entry:{$entry->id}:reversal",
            self::USAGE_RULE_KEY,
            $reason,
            $entry,
            $actor,
        );
    }

    private function hasAccrualForYearOf(Company $company, Employee $employee, LeaveEntry $entry): bool
    {
        $year = substr((string) Jalali::date($entry->starts_on), 0, 4);

        return LeaveBalanceEntry::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->where('entry_type', LeaveBalanceEntry::ACCRUAL)
            ->get(['created_at'])
            ->contains(static fn (LeaveBalanceEntry $row): bool => substr((string) Jalali::date($row->created_at), 0, 4) === $year);
    }

    /**
     * @return array{0: Company, 1: Employee, 2: LeaveType}
     */
    private function contextFor(LeaveEntry $entry): array
    {
        return [
            Company::query()->findOrFail($entry->company_id),
            Employee::query()->withoutGlobalScopes()->where('company_id', $entry->company_id)->findOrFail($entry->employee_id),
            LeaveType::query()->withoutGlobalScopes()->where('company_id', $entry->company_id)->findOrFail($entry->leave_type_id),
        ];
    }

    private function assertManager(Company $company, User $actor): void
    {
        if ((int) $actor->company_id !== (int) $company->id || ! $actor->can('leave.balances.manage')) {
            throw new AuthorizationException(self::MANAGE_DENIED);
        }
    }

    private function assertDays(int $daysX100): void
    {
        if ($daysX100 === 0 || abs($daysX100) > self::MAX_DAYS_X100) {
            throw ValidationException::withMessages([
                'days' => 'تعداد روز اصلاح باید عددی غیرصفر و حداکثر ۳۶۶ روز باشد.',
            ]);
        }
    }
}
