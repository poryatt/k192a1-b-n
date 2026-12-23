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
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Leave type/entry rules on top of the company working-day calculator.
 *
 * No legal paid/unpaid, carry-over or entitlement rule lives here. Leave
 * entries snapshot the company calendar so attendance coupling stays
 * reproducible even after later calendar edits.
 */
class LeaveService
{
    public function __construct(
        private readonly WorkingDayCalculator $calculator,
        private readonly CalendarSnapshotService $snapshots,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createType(Company $company, array $data): LeaveType
    {
        $attributes = [
            'company_id' => $company->id,
            'name_fa' => (string) $data['name_fa'],
            'code' => (string) $data['code'],
            'paid_status' => (string) ($data['paid_status'] ?? LeaveType::UNSPECIFIED),
            'requires_approval' => array_key_exists('requires_approval', $data)
                ? (bool) $data['requires_approval']
                : true,
            'is_active' => array_key_exists('is_active', $data)
                ? (bool) $data['is_active']
                : true,
        ];

        return DB::transaction(function () use ($company, $attributes): LeaveType {
            try {
                $type = LeaveType::create($attributes);
            } catch (UniqueConstraintViolationException) {
                // The request rule catches this first; this covers a race
                // between validation and insert.
                throw ValidationException::withMessages([
                    'code' => 'نوع مرخصی با این کد در همین شرکت قبلاً ثبت شده است.',
                ]);
            }

            AuditLog::record(
                action: 'leave.type_created',
                entityType: LeaveType::class,
                entityId: $type->id,
                companyId: $company->id,
                after: [
                    'name_fa' => $type->name_fa,
                    'code' => $type->code,
                    'paid_status' => $type->paid_status,
                    'requires_approval' => $type->requires_approval,
                    'is_active' => $type->is_active,
                ],
            );

            return $type;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEntry(Company $company, array $data): LeaveEntry
    {
        $startsOn = CarbonImmutable::parse((string) $data['starts_on']);
        $endsOn = CarbonImmutable::parse((string) $data['ends_on']);
        $employeeId = (int) $data['employee_id'];

        return DB::transaction(function () use ($company, $data, $startsOn, $endsOn, $employeeId): LeaveEntry {
            $this->assertNoLockedPayrollForRange($company->id, $startsOn, $endsOn);
            [$snapshot, $workingDays] = $this->resolveSnapshotAndWorkingDays($company, $startsOn, $endsOn);

            // Serialize per employee so concurrent requests cannot both pass
            // the overlap check on engines that support row locks.
            Employee::query()
                ->withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->whereKey($employeeId)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertNoOverlap($company, $employeeId, $startsOn, $endsOn);

            $entry = new LeaveEntry([
                'company_id' => $company->id,
                'employee_id' => $employeeId,
                'leave_type_id' => (int) $data['leave_type_id'],
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'working_days' => $workingDays,
                'status' => LeaveEntry::PENDING,
                'reason' => $data['reason'] ?? null,
            ]);
            $entry->forceFill([
                'calendar_snapshot_json' => $this->encodeSnapshot($snapshot),
            ]);
            $entry->save();

            AuditLog::record(
                action: 'leave.entry_created',
                entityType: LeaveEntry::class,
                entityId: $entry->id,
                companyId: $company->id,
                after: $this->auditPayload($entry),
            );

            return $entry;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEntry(LeaveEntry $entry, array $data): LeaveEntry
    {
        $company = Company::query()->findOrFail($entry->company_id);
        $startsOn = CarbonImmutable::parse((string) $data['starts_on']);
        $endsOn = CarbonImmutable::parse((string) $data['ends_on']);

        return DB::transaction(function () use ($entry, $company, $data, $startsOn, $endsOn): LeaveEntry {
            $locked = $this->lockEntry($entry);

            $this->assertNoLockedPayrollForRange($company->id, $locked->starts_on, $locked->ends_on);
            $this->assertNoLockedPayrollForRange($company->id, $startsOn, $endsOn);

            [$snapshot, $workingDays] = $this->resolveSnapshotAndWorkingDays($company, $startsOn, $endsOn);

            if ($locked->status !== LeaveEntry::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'فقط درخواست‌های مرخصی در انتظار تأیید قابل ویرایش هستند.',
                ]);
            }

            $this->assertNoOverlap($company, $locked->employee_id, $startsOn, $endsOn, $locked->id);

            $before = $this->auditPayload($locked);

            $locked->forceFill([
                'leave_type_id' => (int) $data['leave_type_id'],
                'starts_on' => $startsOn->toDateString(),
                'ends_on' => $endsOn->toDateString(),
                'working_days' => $workingDays,
                'reason' => $data['reason'] ?? null,
                'calendar_snapshot_json' => $this->encodeSnapshot($snapshot),
            ])->save();

            AuditLog::record(
                action: 'leave.entry_updated',
                entityType: LeaveEntry::class,
                entityId: $locked->id,
                companyId: $company->id,
                before: $before,
                after: $this->auditPayload($locked),
            );

            return $locked;
        });
    }

    public function approve(LeaveEntry $entry): LeaveEntry
    {
        return $this->decide($entry, LeaveEntry::APPROVED);
    }

    public function reject(LeaveEntry $entry): LeaveEntry
    {
        return $this->decide($entry, LeaveEntry::REJECTED);
    }

    public function cancel(LeaveEntry $entry, ?string $reason = null): LeaveEntry
    {
        return DB::transaction(function () use ($entry, $reason): LeaveEntry {
            $locked = $this->lockEntry($entry);
            $this->assertNoLockedPayrollForRange($locked->company_id, $locked->starts_on, $locked->ends_on);

            if (! in_array($locked->status, [LeaveEntry::PENDING, LeaveEntry::APPROVED], true)) {
                throw ValidationException::withMessages([
                    'status' => 'فقط درخواست‌های در انتظار یا تأییدشده قابل لغو هستند.',
                ]);
            }

            $before = $this->auditPayload($locked);

            $locked->forceFill(['status' => LeaveEntry::CANCELLED])->save();

            AuditLog::record(
                action: 'leave.entry_cancelled',
                entityType: LeaveEntry::class,
                entityId: $locked->id,
                companyId: $locked->company_id,
                before: $before,
                after: $this->auditPayload($locked),
                reason: $reason,
            );

            return $locked;
        });
    }

    private function decide(LeaveEntry $entry, string $status): LeaveEntry
    {
        $action = $status === LeaveEntry::APPROVED ? 'leave.entry_approved' : 'leave.entry_rejected';

        return DB::transaction(function () use ($entry, $status, $action): LeaveEntry {
            $locked = $this->lockEntry($entry);
            $this->assertNoLockedPayrollForRange($locked->company_id, $locked->starts_on, $locked->ends_on);

            if ($locked->status !== LeaveEntry::PENDING) {
                throw ValidationException::withMessages([
                    'status' => 'فقط درخواست‌های مرخصی در انتظار تأیید قابل تصمیم‌گیری هستند.',
                ]);
            }

            $before = $this->auditPayload($locked);

            $locked->forceFill([
                'status' => $status,
                'decided_by' => auth()->id(),
                'decided_at' => now(),
            ])->save();

            AuditLog::record(
                action: $action,
                entityType: LeaveEntry::class,
                entityId: $locked->id,
                companyId: $locked->company_id,
                before: $before,
                after: $this->auditPayload($locked),
            );

            return $locked;
        });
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

    /**
     * @return array{0: array<string, mixed>, 1: int}
     */
    private function resolveSnapshotAndWorkingDays(
        Company $company,
        CarbonInterface $startsOn,
        CarbonInterface $endsOn,
    ): array {
        try {
            $snapshot = $this->snapshots->snapshot($company);
            $workingDays = $this->calculator->workingDaysBetweenIn($snapshot, $startsOn, $endsOn);
        } catch (InvalidWorkingDayRange|WorkweekNotConfigured $exception) {
            throw ValidationException::withMessages([
                'ends_on' => $exception->getMessage(),
            ]);
        }

        if ($workingDays === 0) {
            throw ValidationException::withMessages([
                'ends_on' => 'بازهٔ انتخابی حداقل یک روز کاری دارد؛ تعطیلی‌های آخر هفته یا تعطیلی‌های شرکت را بررسی کنید.',
            ]);
        }

        return [$snapshot, $workingDays];
    }

    private function assertNoLockedPayrollForRange(
        int $companyId,
        CarbonInterface $from,
        CarbonInterface $to,
    ): void {
        $fromDate = CarbonImmutable::instance($from)->toDateString();
        $toDate = CarbonImmutable::instance($to)->toDateString();

        $periods = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereDate('start_date', '<=', $toDate)
            ->whereDate('end_date', '>=', $fromDate)
            ->get();

        foreach ($periods as $period) {
            $this->snapshots->assertNoLockedPayrollRun($period);
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function encodeSnapshot(array $snapshot): string
    {
        return json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    private function snapshotChecksum(LeaveEntry $entry): ?string
    {
        $raw = $entry->getAttribute('calendar_snapshot_json');

        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded) || ! isset($decoded['checksum']) || ! is_string($decoded['checksum'])) {
            return null;
        }

        return $decoded['checksum'];
    }

    private function assertNoOverlap(
        Company $company,
        int $employeeId,
        CarbonInterface $startsOn,
        CarbonInterface $endsOn,
        ?int $ignoreEntryId = null,
    ): void {
        $query = LeaveEntry::query()
            ->withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('employee_id', $employeeId)
            ->whereIn('status', LeaveEntry::BLOCKING_STATUSES)
            ->whereDate('starts_on', '<=', $endsOn->toDateString())
            ->whereDate('ends_on', '>=', $startsOn->toDateString());

        if ($ignoreEntryId !== null) {
            $query->where('id', '!=', $ignoreEntryId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_on' => 'برای این کارمند در این بازه درخواست مرخصی در انتظار تأیید یا تأییدشده ثبت شده است.',
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditPayload(LeaveEntry $entry): array
    {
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
            'calendar_checksum' => $this->snapshotChecksum($entry),
        ];
    }
}
