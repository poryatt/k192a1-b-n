<?php

namespace App\Services\Time;

use App\Exceptions\Time\InvalidWorkingDayRange;
use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\PayPeriod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Leave approval workflow around the calendar and balance ledger.
 *
 * Every blocking (pending or approved) entry claims its working dates, so two
 * entries of one employee may touch only on non-working days.
 */
class LeaveWorkflowService
{
    private const DAYS_TABLE = 'leave_entry_working_days';

    private const MANAGE_TYPES_DENIED = 'اجازهٔ مدیریت انواع مرخصی را ندارید.';

    private const MANAGE_DENIED = 'اجازهٔ مدیریت مرخصی را ندارید.';

    private const DECIDE_DENIED = 'اجازهٔ تصمیم‌گیری دربارهٔ درخواست مرخصی را ندارید.';

    private const SELF_DENIED = 'اجازهٔ ثبت درخواست مرخصی شخصی را ندارید.';

    private const OVERLAP_MESSAGE = 'برای این کارمند در این بازه درخواست مرخصی در انتظار تأیید یا تأییدشده در روز کاری مشترک وجود دارد.';

    public function __construct(
        private readonly LeaveService $leaveService,
        private readonly CalendarSnapshotService $snapshots,
        private readonly WorkingDayCalculator $calculator,
        private readonly LeaveBalanceService $balances,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createType(Company $company, array $data, User $actor): LeaveType
    {
        $this->assertActor($actor, $company->id, 'leave.manage', self::MANAGE_TYPES_DENIED);

        return $this->leaveService->createType($company, $data);
    }

    public function toggleType(LeaveType $type, User $actor, bool $active): LeaveType
    {
        $this->assertActor($actor, $type->company_id, 'leave.manage', self::MANAGE_TYPES_DENIED);

        return DB::transaction(function () use ($type, $active): LeaveType {
            $before = ['is_active' => $type->is_active];
            $type->forceFill(['is_active' => $active])->save();

            AuditLog::record(
                action: 'leave.type_toggled',
                entityType: LeaveType::class,
                entityId: $type->id,
                companyId: $type->company_id,
                before: $before,
                after: ['is_active' => $active],
            );

            return $type;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntry(Company $company, array $data, User $actor): LeaveEntry
    {
        $this->assertActor($actor, $company->id, 'leave.manage', self::MANAGE_DENIED);

        return $this->store($company, (int) ($data['employee_id'] ?? 0), $data, $actor);
    }

    /**
     * Own-leave request. The employee comes only from the actor's account link.
     *
     * @param  array<string, mixed>  $data
     */
    public function createSelfEntry(Company $company, array $data, User $actor): LeaveEntry
    {
        $this->assertActor($actor, $company->id, 'self.leave.request', self::SELF_DENIED);

        $employeeId = (int) $actor->getAttribute('employee_id');
        $isActive = $employeeId !== 0 && Employee::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('status', 'active')
            ->whereKey($employeeId)
            ->exists();

        if (! $isActive) {
            throw new AuthorizationException(self::SELF_DENIED);
        }

        return $this->store($company, $employeeId, $data, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(LeaveEntry $entry, array $data, User $actor): LeaveEntry
    {
        $this->assertActor($actor, $entry->company_id, 'leave.manage', self::MANAGE_DENIED);

        $company = Company::query()->findOrFail($entry->company_id);

        return DB::transaction(function () use ($entry, $company, $data, $actor): LeaveEntry {
            $locked = $this->lockEntry($entry);
            $type = $this->activeType($company, (int) ($data['leave_type_id'] ?? 0));
            [$startsOn, $endsOn] = $this->range($data);

            $this->assertPeriodsWritable($company->id, $locked->starts_on, $locked->ends_on);
            $this->assertPeriodsWritable($company->id, $startsOn, $endsOn);

            if ($locked->status !== LeaveEntry::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'فقط درخواست‌های مرخصی در انتظار تأیید قابل ویرایش هستند.',
                ]);
            }

            [$snapshot, $dates] = $this->workingDates($company, $startsOn, $endsOn);
            $this->lockEmployee($company->id, $locked->employee_id);
            $this->assertNoSharedWorkingDate($company, $locked->employee_id, $startsOn, $endsOn, $dates, $locked->id);

            $before = $this->auditPayload($locked);

            $locked->forceFill([
                'leave_type_id' => $type->id,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'working_days' => count($dates),
                'reason' => $data['reason'] ?? null,
                'calendar_snapshot_json' => $this->encode($snapshot),
            ])->save();

            $this->releaseDates($locked);
            $this->claimDates($locked, $dates);
            $this->auditEntry('leave.entry_updated', $locked, $before);

            if (! $type->requires_approval) {
                $this->markApproved($locked, $actor);
            }

            return $locked;
        });
    }

    public function decide(LeaveEntry $entry, string $decision, User $actor, ?string $reason = null): LeaveEntry
    {
        $this->assertActor($actor, $entry->company_id, 'leave.approve', self::DECIDE_DENIED);

        if (! in_array($decision, ['approve', 'reject'], true)) {
            throw ValidationException::withMessages(['status' => 'تصمیم انتخاب‌شده معتبر نیست.']);
        }

        $reason = $this->note($reason);

        return DB::transaction(function () use ($entry, $decision, $actor, $reason): LeaveEntry {
            $locked = $this->lockEntry($entry);
            $this->assertPeriodsWritable($locked->company_id, $locked->starts_on, $locked->ends_on);

            if ($locked->status !== LeaveEntry::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'فقط درخواست‌های مرخصی در انتظار تأیید قابل تصمیم‌گیری هستند.',
                ]);
            }

            if ($decision === 'approve') {
                $this->ensureClaims($locked);
                $this->markApproved($locked, $actor, $reason);

                return $locked;
            }

            $before = $this->auditPayload($locked);
            $locked->forceFill([
                'status' => LeaveEntry::REJECTED,
                'decided_by' => $actor->id,
                'decided_at' => now(),
            ])->save();
            $this->releaseDates($locked);
            $this->auditEntry('leave.entry_rejected', $locked, $before, $reason);

            return $locked;
        });
    }

    public function cancel(LeaveEntry $entry, User $actor, ?string $reason = null): LeaveEntry
    {
        $this->assertActor($actor, $entry->company_id, 'leave.manage', self::MANAGE_DENIED);

        $reason = $this->note($reason);

        return DB::transaction(function () use ($entry, $actor, $reason): LeaveEntry {
            $locked = $this->lockEntry($entry);
            $wasApproved = $locked->status === LeaveEntry::APPROVED;
            $this->assertPeriodsWritable($locked->company_id, $locked->starts_on, $locked->ends_on);

            // S05 service validates the status, writes it and audits the reason.
            $cancelled = $this->leaveService->cancel($locked, $reason);
            $this->releaseDates($cancelled);

            if ($wasApproved) {
                $this->balances->reverseForCancelledEntry($cancelled, $actor, $reason);
            }

            return $cancelled;
        });
    }

    /** Whether a blocking entry of this employee shares a working day with the range. */
    public function overlappingWorkDateExists(
        Company $company,
        int $employeeId,
        CarbonInterface $startsOn,
        CarbonInterface $endsOn,
        ?int $ignoreEntryId = null,
    ): bool {
        [, $dates] = $this->workingDates($company, $startsOn, $endsOn);

        return $this->sharesWorkingDate($company, $employeeId, $startsOn, $endsOn, $dates, $ignoreEntryId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function store(Company $company, int $employeeId, array $data, User $actor): LeaveEntry
    {
        return DB::transaction(function () use ($company, $employeeId, $data, $actor): LeaveEntry {
            $exists = Employee::query()
                ->withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereKey($employeeId)
                ->exists();

            if (! $exists) {
                throw ValidationException::withMessages(['employee_id' => 'کارمند انتخاب‌شده در همین شرکت ثبت نشده است.']);
            }

            $type = $this->activeType($company, (int) ($data['leave_type_id'] ?? 0));
            [$startsOn, $endsOn] = $this->range($data);
            $this->assertPeriodsWritable($company->id, $startsOn, $endsOn);
            [$snapshot, $dates] = $this->workingDates($company, $startsOn, $endsOn);
            $this->lockEmployee($company->id, $employeeId);
            $this->assertNoSharedWorkingDate($company, $employeeId, $startsOn, $endsOn, $dates);

            $entry = new LeaveEntry([
                'company_id' => $company->id,
                'employee_id' => $employeeId,
                'leave_type_id' => $type->id,
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'working_days' => count($dates),
                'status' => LeaveEntry::PENDING,
                'reason' => $data['reason'] ?? null,
            ]);
            $entry->forceFill(['calendar_snapshot_json' => $this->encode($snapshot)])->save();

            $this->claimDates($entry, $dates);
            $this->auditEntry('leave.entry_created', $entry);

            if (! $type->requires_approval) {
                $this->markApproved($entry, $actor);
            }

            return $entry;
        });
    }

    /** Must run inside the caller's transaction: a balance shortfall rolls everything back. */
    private function markApproved(LeaveEntry $entry, User $actor, ?string $reason = null): void
    {
        $before = $this->auditPayload($entry);

        $entry->forceFill([
            'status' => LeaveEntry::APPROVED,
            'decided_by' => $actor->id,
            'decided_at' => now(),
        ])->save();

        $this->balances->usageForApprovedEntry($entry, $actor);
        $this->auditEntry('leave.entry_approved', $entry, $before, $reason);
    }

    private function assertActor(User $actor, int $companyId, string $permission, string $message): void
    {
        if ((int) $actor->company_id !== $companyId || ! $actor->can($permission)) {
            throw new AuthorizationException($message);
        }
    }

    private function activeType(Company $company, int $typeId): LeaveType
    {
        $type = LeaveType::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->find($typeId);

        if ($type === null) {
            throw ValidationException::withMessages(['leave_type_id' => 'نوع مرخصی انتخاب‌شده در همین شرکت ثبت نشده است.']);
        }

        if (! $type->is_active) {
            throw ValidationException::withMessages(['leave_type_id' => 'نوع مرخصی انتخاب‌شده فعال نیست.']);
        }

        return $type;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private function range(array $data): array
    {
        $startsOn = $this->canonicalDate($data['starts_on'] ?? null, 'starts_on', 'تاریخ شروع مرخصی الزامی است.');
        $endsOn = $this->canonicalDate($data['ends_on'] ?? null, 'ends_on', 'تاریخ پایان مرخصی الزامی است.');

        if ($startsOn->greaterThan($endsOn)) {
            throw ValidationException::withMessages(['ends_on' => 'تاریخ پایان نمی‌تواند قبل از تاریخ شروع باشد.']);
        }

        return [$startsOn, $endsOn];
    }

    private function canonicalDate(mixed $value, string $key, string $message): CarbonImmutable
    {
        if (! is_string($value) || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $parts) !== 1
            || ! checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw ValidationException::withMessages([$key => $message]);
        }

        return CarbonImmutable::parse($value);
    }

    private function assertPeriodsWritable(int $companyId, CarbonInterface $from, CarbonInterface $to): void
    {
        $periods = PayPeriod::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString())
            ->get();

        foreach ($periods as $period) {
            if ($period->status === 'closed') {
                throw ValidationException::withMessages([
                    'ends_on' => 'در بازهٔ انتخابی دورهٔ کارکرد بسته‌شده وجود دارد و ثبت یا تغییر مرخصی مجاز نیست.',
                ]);
            }

            $this->snapshots->assertNoLockedPayrollRun($period);
        }
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<string>}
     */
    private function workingDates(Company $company, CarbonInterface $startsOn, CarbonInterface $endsOn): array
    {
        try {
            $snapshot = $this->snapshots->snapshot($company);
            // Also rejects reversed and oversized ranges before dates are listed.
            $count = $this->calculator->workingDaysBetweenIn($snapshot, $startsOn, $endsOn);
        } catch (InvalidWorkingDayRange|WorkweekNotConfigured $exception) {
            throw ValidationException::withMessages(['ends_on' => $exception->getMessage()]);
        }

        if ($count === 0) {
            throw ValidationException::withMessages([
                'ends_on' => 'بازهٔ انتخابی حداقل یک روز کاری دارد؛ تعطیلی‌های آخر هفته یا تعطیلی‌های شرکت را بررسی کنید.',
            ]);
        }

        return [$snapshot, $this->snapshots->expectedWorkingDates($snapshot, $startsOn, $endsOn)];
    }

    /**
     * @param  list<string>  $dates
     */
    private function assertNoSharedWorkingDate(
        Company $company,
        int $employeeId,
        CarbonInterface $startsOn,
        CarbonInterface $endsOn,
        array $dates,
        ?int $ignoreEntryId = null,
    ): void {
        if ($this->sharesWorkingDate($company, $employeeId, $startsOn, $endsOn, $dates, $ignoreEntryId)) {
            throw ValidationException::withMessages(['starts_on' => self::OVERLAP_MESSAGE]);
        }
    }

    /**
     * @param  list<string>  $dates
     */
    private function sharesWorkingDate(
        Company $company,
        int $employeeId,
        CarbonInterface $startsOn,
        CarbonInterface $endsOn,
        array $dates,
        ?int $ignoreEntryId,
    ): bool {
        $others = LeaveEntry::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('employee_id', $employeeId)
            ->whereIn('status', LeaveEntry::BLOCKING_STATUSES)
            ->whereDate('starts_on', '<=', $endsOn->toDateString())
            ->whereDate('ends_on', '>=', $startsOn->toDateString())
            ->when($ignoreEntryId !== null, static fn ($query) => $query->where('id', '!=', $ignoreEntryId))
            ->get();

        foreach ($others as $other) {
            if (array_intersect($dates, $this->datesOf($other)) !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * Claimed dates of a stored entry; entries older than the claims table are
     * derived from their calendar snapshot.
     *
     * @return list<string>
     */
    private function datesOf(LeaveEntry $entry): array
    {
        $claimed = DB::table(self::DAYS_TABLE)
            ->where('company_id', $entry->company_id)
            ->where('leave_entry_id', $entry->id)
            ->pluck('work_date')
            ->map(static fn ($date): string => substr((string) $date, 0, 10))
            ->all();

        if ($claimed !== []) {
            return array_values($claimed);
        }

        $stored = json_decode((string) $entry->getAttribute('calendar_snapshot_json'), true);

        if (! is_array($stored) || ! isset($stored['workweek'])) {
            $company = Company::query()->findOrFail($entry->company_id);

            return $this->workingDates($company, $entry->starts_on, $entry->ends_on)[1];
        }

        return $this->snapshots->expectedWorkingDates($stored, $entry->starts_on, $entry->ends_on);
    }

    private function ensureClaims(LeaveEntry $entry): void
    {
        $claimed = DB::table(self::DAYS_TABLE)
            ->where('company_id', $entry->company_id)
            ->where('leave_entry_id', $entry->id)
            ->exists();

        if (! $claimed) {
            $this->claimDates($entry, $this->datesOf($entry));
        }
    }

    /**
     * @param  list<string>  $dates
     */
    private function claimDates(LeaveEntry $entry, array $dates): void
    {
        try {
            DB::table(self::DAYS_TABLE)->insert(array_map(static fn (string $date): array => [
                'company_id' => $entry->company_id,
                'employee_id' => $entry->employee_id,
                'leave_entry_id' => $entry->id,
                'work_date' => $date,
            ], $dates));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['starts_on' => self::OVERLAP_MESSAGE]);
        }
    }

    private function releaseDates(LeaveEntry $entry): void
    {
        DB::table(self::DAYS_TABLE)
            ->where('company_id', $entry->company_id)
            ->where('leave_entry_id', $entry->id)
            ->delete();
    }

    private function lockEntry(LeaveEntry $entry): LeaveEntry
    {
        return LeaveEntry::query()
            ->withoutGlobalScopes()
            ->whereKey($entry->getKey())
            ->where('company_id', $entry->company_id)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockEmployee(int $companyId, int $employeeId): void
    {
        Employee::query()
            ->withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereKey($employeeId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function note(?string $reason): ?string
    {
        $reason = trim((string) $reason);

        if (mb_strlen($reason) > 500) {
            throw ValidationException::withMessages(['reason' => 'توضیح نمی‌تواند بیش از ۵۰۰ نویسه باشد.']);
        }

        return $reason === '' ? null : $reason;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function encode(array $snapshot): string
    {
        return json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    /**
     * @param  array<string, mixed>|null  $before
     */
    private function auditEntry(string $action, LeaveEntry $entry, ?array $before = null, ?string $reason = null): void
    {
        AuditLog::record(
            action: $action,
            entityType: LeaveEntry::class,
            entityId: $entry->id,
            companyId: $entry->company_id,
            before: $before,
            after: $this->auditPayload($entry),
            reason: $reason,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(LeaveEntry $entry): array
    {
        $snapshot = json_decode((string) $entry->getAttribute('calendar_snapshot_json'), true);

        return [
            'employee_id' => $entry->employee_id,
            'leave_type_id' => $entry->leave_type_id,
            'starts_on' => $entry->starts_on?->toDateString(),
            'ends_on' => $entry->ends_on?->toDateString(),
            'working_days' => $entry->working_days,
            'status' => $entry->status,
            'reason' => $entry->reason,
            'decided_by' => $entry->decided_by,
            'decided_at' => $entry->decided_at?->toIso8601String(),
            'calendar_checksum' => is_array($snapshot) ? ($snapshot['checksum'] ?? null) : null,
        ];
    }
}
