<?php

namespace App\Services\Payroll;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Models\AttendanceDay;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\SalaryChange;
use App\Models\User;
use App\Services\Rules\RulePackResolver;
use App\Services\Time\AttendancePreflight;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Deterministic twelve-code payroll preflight catalogue, read-only preview,
 * persisted evaluation, warning acknowledgment and export gate.
 */
class PreflightService
{
    private const EVALUATE_BLOCKED_MESSAGE = 'پیش‌بررسی فقط برای دورهٔ حقوق در وضعیت پیش‌نویس یا پیش‌بررسی‌ناموفق مجاز است.';

    private const EXPORT_BLOCKED_ERROR_MESSAGE = 'خروجی تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.';

    private const EXPORT_BLOCKED_WARNING_MESSAGE = 'تا زمانی که هشدارهای پیش‌بررسی تأیید نشوند، خروجی مجاز نیست.';

    private const ACK_ERROR_ISSUE_MESSAGE = 'فقط هشدارهای پیش‌بررسی قابل تأیید هستند؛ خطای مسدودکننده باید رفع شود.';

    private const ACK_RESOLVED_MESSAGE = 'این هشدار قبلاً رفع شده است و قابل تأیید نیست.';

    private const ACK_REASON_MESSAGE = 'دلیل تأیید هشدار را وارد کنید.';

    public function __construct(
        private readonly RulePackResolver $resolver,
        private readonly AttendancePreflight $attendancePreflight,
        private readonly BasisService $basisService,
    ) {}

    /**
     * @return array<string, array{severity: string, message_fa: string}>
     */
    public function catalogue(): array
    {
        $entries = [
            'rule_pack.missing' => ['error', 'بستهٔ قواعد مؤثر برای این دوره یافت نشد یا نامعین است.'],
            'rule_pack.synthetic' => ['warning', 'بستهٔ قواعد این دوره ساختگی است؛ داده‌ها آزمایشی و غیرتولیدی هستند.'],
            'period.not_closed' => ['error', 'دورهٔ کارکرد این ماه هنوز بسته نشده است.'],
            'contract.missing' => ['error', 'برای این کارمند قرارداد فعالی در این دوره ثبت نشده است.'],
            'contract.ambiguous' => ['error', 'برای این کارمند بیش از یک قرارداد هم‌پوشان در این دوره ثبت شده است.'],
            'basis.unconfirmed' => ['error', 'مبناهای قانونی این دوره برای همین دوره تأیید نشده‌اند.'],
            'attendance.incomplete' => ['error', 'روزهای کارکرد ناقص، تردد حل‌نشده یا ردیف ردشده در این دوره وجود دارد.'],
            'employee.no_attendance' => ['error', 'برای این کارمند در این دوره هیچ روز کارکردی ثبت نشده است.'],
            'run.duplicate' => ['error', 'برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.'],
            'salary.change.overlap' => ['error', 'تغییر مزد این قرارداد با بازهٔ قرارداد یا تغییر مزد دیگری هم‌پوشانی دارد.'],
            'employee.duplicate_national_id' => ['error', 'کد ملی تکراری بین کارکنان فعال این شرکت وجود دارد.'],
            'employee.insurance_number_invalid' => ['error', 'شمارهٔ بیمهٔ این کارمند خالی یا نامعتبر است.'],
        ];

        $catalogue = [];

        foreach ($entries as $code => [$severity, $message]) {
            $catalogue[$code] = [
                'severity' => $severity,
                'message_fa' => $message,
            ];
        }

        return $catalogue;
    }

    /**
     * @return list<array{code: string, severity: string, message_fa: string, entity_type: string, entity_id: int, employee_id: ?int}>
     */
    public function check(Company $company, PayPeriod $period, ?PayrollRun $run = null): array
    {
        $catalogue = $this->catalogue();
        $issues = [];
        $add = function (string $code, string $entityType, int $entityId, ?int $employeeId = null) use (&$issues, $catalogue): void {
            $issues[] = [
                'code' => $code,
                'severity' => $catalogue[$code]['severity'],
                'message_fa' => $catalogue[$code]['message_fa'],
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'employee_id' => $entityType === Employee::class ? $employeeId : null,
            ];
        };

        $pack = null;

        try {
            $pack = $this->resolver->forDate($company, $period->start_date);
        } catch (MissingRulePack|AmbiguousRulePack|SyntheticRulePackNotAllowed|ValidationException) {
            $pack = null;
        }

        if ($pack === null) {
            $add('rule_pack.missing', PayPeriod::class, (int) $period->id);
        } elseif ($pack->is_synthetic) {
            $add('rule_pack.synthetic', RulePack::class, (int) $pack->id);
        }

        if ($period->status !== 'closed') {
            $add('period.not_closed', PayPeriod::class, (int) $period->id);
        }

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
            ->get(['id', 'employee_no', 'national_id_hash', 'insurance_number', 'status', 'hire_date', 'termination_date']);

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
            ->get(['id', 'employee_id']);

        $contractsByEmployee = [];

        foreach ($contracts as $contract) {
            $employeeId = (int) $contract->employee_id;
            $contractsByEmployee[$employeeId] = ($contractsByEmployee[$employeeId] ?? 0) + 1;
        }

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;
            $count = $contractsByEmployee[$employeeId] ?? 0;

            if ($count === 0) {
                $add('contract.missing', Employee::class, $employeeId, $employeeId);
            } elseif ($count > 1) {
                $add('contract.ambiguous', Employee::class, $employeeId, $employeeId);
            }
        }

        if ($this->basisService->current($company, $period) === null) {
            $add('basis.unconfirmed', PayPeriod::class, (int) $period->id);
        }

        $attendancePreflight = $this->attendancePreflight->evaluate($period);
        $hasIncompleteDay = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->where('status', 'incomplete')
            ->exists();

        if ($attendancePreflight['issues'] !== [] || $hasIncompleteDay) {
            $add('attendance.incomplete', PayPeriod::class, (int) $period->id);
        }

        $attendanceCounts = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereBetween('work_date', [$startDate, $endDate])
            ->whereIn('employee_id', $employeeIds === [] ? [0] : $employeeIds)
            ->selectRaw('employee_id, COUNT(*) as aggregate')
            ->groupBy('employee_id')
            ->pluck('aggregate', 'employee_id');

        foreach ($employees as $employee) {
            $employeeId = (int) $employee->id;

            if ((int) ($attendanceCounts[$employeeId] ?? 0) === 0) {
                $add('employee.no_attendance', Employee::class, $employeeId, $employeeId);
            }
        }

        $duplicateRun = PayrollRun::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('pay_period_id', $period->id)
            ->where('status', '!=', 'void')
            ->whereNull('superseded_by_run_id')
            ->when($run !== null, fn ($query) => $query->where('id', '!=', $run->id))
            ->orderBy('id')
            ->first(['id']);

        if ($duplicateRun !== null) {
            $add('run.duplicate', PayrollRun::class, (int) $duplicateRun->id);
        }

        $hashGroups = [];

        foreach ($employees as $employee) {
            $hash = $employee->getAttribute('national_id_hash');

            if (! is_string($hash) || trim($hash) === '') {
                continue;
            }

            $hashGroups[$hash][] = (int) $employee->id;
        }

        foreach ($hashGroups as $ids) {
            if (count($ids) < 2) {
                continue;
            }

            sort($ids, SORT_NUMERIC);

            foreach ($ids as $employeeId) {
                $add('employee.duplicate_national_id', Employee::class, $employeeId, $employeeId);
            }
        }

        foreach ($employees as $employee) {
            $insuranceNumber = $employee->insurance_number;

            if ($insuranceNumber === null || trim((string) $insuranceNumber) === '') {
                $employeeId = (int) $employee->id;
                $add('employee.insurance_number_invalid', Employee::class, $employeeId, $employeeId);
            }
        }

        $salaryChanges = SalaryChange::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('id')
            ->get(['id', 'employee_id', 'contract_id', 'effective_date']);

        $contractIds = $salaryChanges->pluck('contract_id')->unique()->values()->all();
        $changeContracts = Contract::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereIn('id', $contractIds === [] ? [0] : $contractIds)
            ->get(['id', 'start_date', 'end_date'])
            ->keyBy('id');

        $offendingChangeIds = [];
        $employeeDateGroups = [];

        foreach ($salaryChanges as $change) {
            $changeId = (int) $change->id;
            $employeeId = (int) $change->employee_id;
            $effectiveDate = $change->effective_date?->toDateString();
            $contract = $changeContracts->get((int) $change->contract_id);

            if ($effectiveDate !== null) {
                $employeeDateGroups[$employeeId.'|'.$effectiveDate][] = $changeId;
            }

            if ($contract === null || $effectiveDate === null) {
                $offendingChangeIds[$changeId] = true;

                continue;
            }

            $contractStart = $contract->start_date?->toDateString();
            $contractEnd = $contract->end_date?->toDateString();

            if (
                $contractStart === null
                || $effectiveDate < $contractStart
                || ($contractEnd !== null && $effectiveDate > $contractEnd)
            ) {
                $offendingChangeIds[$changeId] = true;
            }
        }

        foreach ($employeeDateGroups as $ids) {
            if (count($ids) < 2) {
                continue;
            }

            foreach ($ids as $changeId) {
                $offendingChangeIds[$changeId] = true;
            }
        }

        $offendingIds = array_keys($offendingChangeIds);
        sort($offendingIds, SORT_NUMERIC);

        foreach ($offendingIds as $changeId) {
            $add('salary.change.overlap', SalaryChange::class, (int) $changeId);
        }

        usort($issues, static function (array $a, array $b): int {
            return [$a['code'], $a['entity_type'], $a['entity_id']]
                <=> [$b['code'], $b['entity_type'], $b['entity_id']];
        });

        return array_values($issues);
    }

    /**
     * @return array{status: string, can_calculate: bool, can_export: bool, error_count: int, warning_count: int, unacknowledged_warning_count: int, issues: Collection<int, PayrollPreflightIssue>}
     */
    public function evaluate(PayrollRun $run): array
    {
        if (! in_array($run->status, ['draft', 'preflight_failed'], true)) {
            throw ValidationException::withMessages(['preflight' => self::EVALUATE_BLOCKED_MESSAGE]);
        }

        return DB::transaction(function () use ($run): array {
            /** @var PayrollRun $locked */
            $locked = PayrollRun::withoutGlobalScopes()
                ->whereKey($run->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($locked->status, ['draft', 'preflight_failed'], true)) {
                throw ValidationException::withMessages(['preflight' => self::EVALUATE_BLOCKED_MESSAGE]);
            }

            $company = Company::withoutGlobalScopes()->findOrFail($locked->company_id);
            $period = PayPeriod::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->findOrFail($locked->pay_period_id);

            $issues = $this->check($company, $period, $locked);
            $now = now();

            $existing = PayrollPreflightIssue::withoutGlobalScopes()
                ->where('payroll_run_id', $locked->id)
                ->whereNull('resolved_at')
                ->orderBy('id')
                ->get();

            $buckets = [];

            foreach ($existing as $row) {
                $buckets[$this->issueKey($row->code, $row->entity_type, $row->entity_id)][] = $row;
            }

            foreach ($issues as $issue) {
                $key = $this->issueKey($issue['code'], $issue['entity_type'], $issue['entity_id']);
                /** @var PayrollPreflightIssue|null $row */
                $row = isset($buckets[$key]) && $buckets[$key] !== [] ? array_shift($buckets[$key]) : null;

                if ($row !== null) {
                    $wasWarning = $row->severity === 'warning';

                    $row->severity = $issue['severity'];
                    $row->message_fa = $issue['message_fa'];
                    $row->employee_id = $issue['employee_id'];

                    // Preserve a warning acknowledgment for the same issue key;
                    // an issue that became blocking can no longer be acknowledged.
                    if ($issue['severity'] !== 'warning') {
                        $row->acknowledged_by = null;
                        $row->acknowledged_at = null;
                        $row->acknowledgement_reason = null;
                    } elseif (! $wasWarning) {
                        $row->acknowledged_by = null;
                        $row->acknowledged_at = null;
                        $row->acknowledgement_reason = null;
                    }

                    $row->save();
                } else {
                    $created = new PayrollPreflightIssue([
                        'payroll_run_id' => $locked->id,
                        'employee_id' => $issue['employee_id'],
                        'entity_type' => $issue['entity_type'],
                        'entity_id' => $issue['entity_id'],
                        'code' => $issue['code'],
                        'severity' => $issue['severity'],
                        'message_fa' => $issue['message_fa'],
                        'resolved_at' => null,
                    ]);
                    $created->save();
                }
            }

            foreach ($buckets as $rows) {
                foreach ($rows as $row) {
                    if ($row->resolved_at === null) {
                        $row->resolved_at = $now;
                        $row->save();
                    }
                }
            }

            $unresolved = PayrollPreflightIssue::withoutGlobalScopes()
                ->where('payroll_run_id', $locked->id)
                ->whereNull('resolved_at')
                ->orderBy('code')
                ->orderBy('entity_type')
                ->orderBy('entity_id')
                ->orderBy('id')
                ->get();

            $errorCount = (int) $unresolved->where('severity', 'error')->count();
            $warningCount = (int) $unresolved->where('severity', 'warning')->count();
            $unacknowledgedWarningCount = (int) $unresolved
                ->where('severity', 'warning')
                ->whereNull('acknowledged_at')
                ->count();

            $originalStatus = (string) $locked->status;

            if ($errorCount > 0) {
                $newStatus = 'preflight_failed';
            } elseif ($originalStatus === 'preflight_failed') {
                $newStatus = 'draft';
            } else {
                $newStatus = $originalStatus;
            }

            if ($newStatus !== $originalStatus) {
                $locked->status = $newStatus;
                $locked->save();
            }

            $codes = $unresolved->pluck('code')->unique()->sort(SORT_STRING)->values()->all();

            AuditLog::record(
                'payroll_preflight.evaluated',
                PayrollRun::class,
                $locked->id,
                $company->id,
                ['status' => $originalStatus],
                [
                    'status' => $newStatus,
                    'error_count' => $errorCount,
                    'warning_count' => $warningCount,
                    'unacknowledged_warning_count' => $unacknowledgedWarningCount,
                    'codes' => $codes,
                ],
            );

            return [
                'status' => $errorCount > 0 ? 'failed' : ($warningCount > 0 ? 'warnings' : 'passed'),
                'can_calculate' => $errorCount === 0,
                'can_export' => $errorCount === 0 && $unacknowledgedWarningCount === 0,
                'error_count' => $errorCount,
                'warning_count' => $warningCount,
                'unacknowledged_warning_count' => $unacknowledgedWarningCount,
                'issues' => $unresolved,
            ];
        });
    }

    public function acknowledgeWarning(PayrollPreflightIssue $issue, User $actor, string $reason): PayrollPreflightIssue
    {
        $fresh = PayrollPreflightIssue::withoutGlobalScopes()->findOrFail($issue->getKey());
        $run = PayrollRun::withoutGlobalScopes()->find($fresh->payroll_run_id);

        if (
            ! $actor->can('payroll.manage')
            || $run === null
            || $actor->company_id === null
            || (int) $actor->company_id !== (int) $run->company_id
        ) {
            throw new AuthorizationException('تأیید هشدار پیش‌بررسی برای این کاربر مجاز نیست.');
        }

        if ($fresh->severity !== 'warning') {
            throw ValidationException::withMessages(['issue' => self::ACK_ERROR_ISSUE_MESSAGE]);
        }

        if ($fresh->resolved_at !== null) {
            throw ValidationException::withMessages(['issue' => self::ACK_RESOLVED_MESSAGE]);
        }

        if ($fresh->acknowledged_at !== null) {
            return $fresh;
        }

        $trimmedReason = trim($reason);

        if ($trimmedReason === '' || mb_strlen($trimmedReason) > 200) {
            throw ValidationException::withMessages(['reason' => self::ACK_REASON_MESSAGE]);
        }

        return DB::transaction(function () use ($fresh, $actor, $trimmedReason, $run): PayrollPreflightIssue {
            /** @var PayrollPreflightIssue $locked */
            $locked = PayrollPreflightIssue::withoutGlobalScopes()
                ->whereKey($fresh->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->severity !== 'warning') {
                throw ValidationException::withMessages(['issue' => self::ACK_ERROR_ISSUE_MESSAGE]);
            }

            if ($locked->resolved_at !== null) {
                throw ValidationException::withMessages(['issue' => self::ACK_RESOLVED_MESSAGE]);
            }

            if ($locked->acknowledged_at !== null) {
                return $locked;
            }

            $now = now();

            $locked->acknowledged_by = $actor->id;
            $locked->acknowledged_at = $now;
            $locked->acknowledgement_reason = $trimmedReason;
            $locked->save();

            AuditLog::record(
                'payroll_preflight.warning_acknowledged',
                PayrollPreflightIssue::class,
                $locked->id,
                $run->company_id,
                [
                    'acknowledged_by' => null,
                    'acknowledged_at' => null,
                ],
                [
                    'acknowledged_by' => $actor->id,
                    'acknowledged_at' => $now->toDateTimeString(),
                    'acknowledgement_reason' => $trimmedReason,
                    'code' => $locked->code,
                    'payroll_run_id' => $locked->payroll_run_id,
                ],
                $trimmedReason,
            );

            return $locked->fresh();
        });
    }

    public function assertExportAllowed(PayrollRun $run): void
    {
        $hasError = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->whereNull('resolved_at')
            ->where('severity', 'error')
            ->exists();

        if ($hasError) {
            throw ValidationException::withMessages(['preflight' => self::EXPORT_BLOCKED_ERROR_MESSAGE]);
        }

        $hasUnacknowledgedWarning = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->whereNull('resolved_at')
            ->where('severity', 'warning')
            ->whereNull('acknowledged_at')
            ->exists();

        if ($hasUnacknowledgedWarning) {
            throw ValidationException::withMessages(['preflight' => self::EXPORT_BLOCKED_WARNING_MESSAGE]);
        }
    }

    private function issueKey(?string $code, ?string $entityType, mixed $entityId): string
    {
        return (string) $code.'|'.(string) $entityType.'|'.($entityId === null ? '' : (string) $entityId);
    }
}
