<?php

namespace App\Services\Payroll;

use App\Exceptions\Payroll\InvalidPayrollTransition;
use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\User;
use App\Services\Rules\RulePackResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Guarded payroll-run lifecycle: draft creation, preflight/calculation entry,
 * review, approval, lock, void and correction lineage.
 *
 * Every write path runs inside a transaction with explicit company filters and
 * emits allowlisted audit events without personal data.
 */
class PayrollRunService
{
    private const MANAGE_FORBIDDEN_MESSAGE = 'اجازهٔ مدیریت دورهٔ حقوق را ندارید.';

    private const APPROVE_FORBIDDEN_MESSAGE = 'فقط مالک شرکت می‌تواند دورهٔ حقوق را تأیید یا قفل کند.';

    private const PERIOD_CLOSED_MESSAGE = 'دورهٔ حقوق فقط برای دورهٔ کارکرد بسته‌شده قابل ایجاد است.';

    private const INVALID_SUPERSEDES_MESSAGE = 'دورهٔ حقوق قفل‌شده برای نسخهٔ جدید معتبر نیست.';

    private const DUPLICATE_ACTIVE_MESSAGE = 'برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.';

    private const VERSION_CONFLICT_MESSAGE = 'نسخهٔ دورهٔ حقوق تغییر کرده است؛ صفحه را دوباره بارگذاری کنید.';

    private const CALCULATE_PREFLIGHT_MESSAGE = 'محاسبهٔ حقوق تا زمان رفع خطاهای مسدودکنندهٔ پیش‌بررسی ممکن نیست.';

    private const APPROVE_PREFLIGHT_MESSAGE = 'پیش‌بررسی این دورهٔ حقوق هنوز خطا یا هشدار تأییدنشده دارد.';

    private const REASON_MESSAGE = 'دلیل ابطال دورهٔ حقوق حداقل ۳ نویسه است.';

    private const BASIS_MISMATCH_MESSAGE = 'تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.';

    public function __construct(
        private readonly PayrollCalculationService $calculationService,
        private readonly PreflightService $preflightService,
        private readonly BasisService $basisService,
        private readonly RulePackResolver $rulePackResolver,
    ) {}

    public function create(
        Company $company,
        PayPeriod $period,
        User $actor,
        ?PayrollRun $supersedes = null,
    ): PayrollRun {
        $this->assertManage($actor, (int) $company->id);

        try {
            return DB::transaction(function () use ($company, $period, $supersedes): PayrollRun {
                /** @var Company $lockedCompany */
                $lockedCompany = Company::withoutGlobalScopes()
                    ->whereKey($company->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                /** @var PayPeriod $lockedPeriod */
                $lockedPeriod = PayPeriod::withoutGlobalScopes()
                    ->where('company_id', $lockedCompany->id)
                    ->whereKey($period->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedPeriod->status !== 'closed') {
                    throw ValidationException::withMessages(['period' => self::PERIOD_CLOSED_MESSAGE]);
                }

                $pack = $this->resolveEffectivePack($lockedCompany, $lockedPeriod);
                $oldRun = null;

                if ($supersedes !== null) {
                    /** @var PayrollRun|null $oldRun */
                    $oldRun = PayrollRun::withoutGlobalScopes()
                        ->where('company_id', $lockedCompany->id)
                        ->where('pay_period_id', $lockedPeriod->id)
                        ->whereKey($supersedes->id)
                        ->lockForUpdate()
                        ->first();

                    if (
                        $oldRun === null
                        || $oldRun->status !== 'locked'
                        || $oldRun->superseded_by_run_id !== null
                    ) {
                        throw ValidationException::withMessages(['run' => self::INVALID_SUPERSEDES_MESSAGE]);
                    }

                    // Release the active slot and advance the superseded row's
                    // version before inserting the successor; the transaction
                    // rolls both changes back if the insert fails.
                    $oldRun->active_key = null;
                    $oldRun->version = (int) $oldRun->version + 1;
                    $oldRun->save();
                }

                $runNo = (int) PayrollRun::withoutGlobalScopes()
                    ->where('company_id', $lockedCompany->id)
                    ->where('pay_period_id', $lockedPeriod->id)
                    ->max('run_no') + 1;

                $created = new PayrollRun([
                    'company_id' => $lockedCompany->id,
                    'pay_period_id' => $lockedPeriod->id,
                    'run_no' => $runNo,
                    'version' => 1,
                    'rule_pack_id' => $pack->id,
                    'status' => 'draft',
                    'is_synthetic' => true,
                    'supersedes_run_id' => $oldRun?->id,
                ]);
                $created->forceFill([
                    'active_key' => hash('sha256', $lockedCompany->id.'|'.$lockedPeriod->id),
                ]);
                $created->save();

                if ($oldRun !== null) {
                    $oldRun->superseded_by_run_id = $created->id;
                    $oldRun->save();
                }

                AuditLog::record(
                    'payroll.run_created',
                    PayrollRun::class,
                    (int) $created->id,
                    (int) $lockedCompany->id,
                    null,
                    [
                        'run_id' => (int) $created->id,
                        'pay_period_id' => (int) $lockedPeriod->id,
                        'run_no' => (int) $created->run_no,
                        'version' => (int) $created->version,
                        'status' => (string) $created->status,
                        'rule_pack_id' => (int) $pack->id,
                        'supersedes_run_id' => $oldRun === null ? null : (int) $oldRun->id,
                    ],
                );

                if ($oldRun !== null) {
                    AuditLog::record(
                        'payroll.run_superseded',
                        PayrollRun::class,
                        (int) $oldRun->id,
                        (int) $lockedCompany->id,
                        null,
                        [
                            'run_id' => (int) $oldRun->id,
                            'superseded_by_run_id' => (int) $created->id,
                            'version' => (int) $oldRun->version,
                        ],
                    );
                }

                return $created;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['period' => self::DUPLICATE_ACTIVE_MESSAGE]);
        }
    }

    public function calculate(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun
    {
        $result = DB::transaction(function () use ($run, $actor, $expectedVersion): ?PayrollRun {
            $locked = $this->lockRun($run);
            $this->assertManage($actor, (int) $locked->company_id);
            $this->assertExpectedVersion($locked, $expectedVersion);

            if (! in_array($locked->status, ['draft', 'preflight_failed'], true)) {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'calculated');
            }

            $company = Company::withoutGlobalScopes()->findOrFail($locked->company_id);
            $period = $this->lockPeriod($locked);

            $preflight = $this->preflightService->evaluate($locked);

            if (! ($preflight['can_calculate'] ?? false)) {
                // Commit the preflight findings/status so the operator can see
                // and resolve them, then reject the calculation.
                return null;
            }

            $basis = $this->basisService->current($company, $period);

            if ($basis === null) {
                throw ValidationException::withMessages(['basis' => self::BASIS_MISMATCH_MESSAGE]);
            }

            $pack = $this->resolveEffectivePack($company, $period);

            if ((int) $pack->id !== (int) $locked->rule_pack_id) {
                throw ValidationException::withMessages(['rule_pack' => self::BASIS_MISMATCH_MESSAGE]);
            }

            if ((int) $basis->rule_pack_id !== (int) $pack->id) {
                throw ValidationException::withMessages(['basis' => self::BASIS_MISMATCH_MESSAGE]);
            }

            return $this->calculationService->calculate($locked, $actor);
        });

        if ($result === null) {
            throw ValidationException::withMessages(['preflight' => self::CALCULATE_PREFLIGHT_MESSAGE]);
        }

        return $result;
    }

    public function review(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun
    {
        return DB::transaction(function () use ($run, $actor, $expectedVersion): PayrollRun {
            $locked = $this->lockRun($run);
            $this->assertManage($actor, (int) $locked->company_id);
            $this->assertExpectedVersion($locked, $expectedVersion);

            if ($locked->status !== 'calculated') {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'reviewed');
            }

            $now = now();
            $locked->status = 'reviewed';
            $locked->reviewed_by = $actor->id;
            $locked->reviewed_at = $now;
            $locked->version = (int) $locked->version + 1;
            $locked->save();

            AuditLog::record(
                'payroll.run_reviewed',
                PayrollRun::class,
                (int) $locked->id,
                (int) $locked->company_id,
                null,
                [
                    'run_id' => (int) $locked->id,
                    'version' => (int) $locked->version,
                    'status' => 'reviewed',
                    'reviewed_by' => (int) $actor->id,
                ],
            );

            return $locked;
        });
    }

    public function approve(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun
    {
        return DB::transaction(function () use ($run, $actor, $expectedVersion): PayrollRun {
            $locked = $this->lockRun($run);
            $this->assertApprove($actor, (int) $locked->company_id);
            $this->assertExpectedVersion($locked, $expectedVersion);

            if ($locked->status !== 'reviewed') {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'approved');
            }

            $company = Company::withoutGlobalScopes()->findOrFail($locked->company_id);
            $period = $this->lockPeriod($locked);

            if (! $this->preflightAllowsApproval($company, $period, $locked)) {
                throw ValidationException::withMessages(['preflight' => self::APPROVE_PREFLIGHT_MESSAGE]);
            }

            $now = now();
            $locked->status = 'approved';
            $locked->approved_by = $actor->id;
            $locked->approved_at = $now;
            $locked->version = (int) $locked->version + 1;
            $locked->save();

            AuditLog::record(
                'payroll.run_approved',
                PayrollRun::class,
                (int) $locked->id,
                (int) $locked->company_id,
                null,
                [
                    'run_id' => (int) $locked->id,
                    'version' => (int) $locked->version,
                    'status' => 'approved',
                    'approved_by' => (int) $actor->id,
                    'checksum' => (string) $locked->checksum,
                ],
            );

            return $locked;
        });
    }

    public function lock(PayrollRun $run, User $actor, ?int $expectedVersion = null): PayrollRun
    {
        return DB::transaction(function () use ($run, $actor, $expectedVersion): PayrollRun {
            $locked = $this->lockRun($run);
            $this->assertApprove($actor, (int) $locked->company_id);
            $this->assertExpectedVersion($locked, $expectedVersion);

            if ($locked->status !== 'approved') {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'locked');
            }

            $company = Company::withoutGlobalScopes()->findOrFail($locked->company_id);
            $period = $this->lockPeriod($locked);

            if ($period->status !== 'closed') {
                throw ValidationException::withMessages(['period' => self::PERIOD_CLOSED_MESSAGE]);
            }

            $this->calculationService->assertStoredChecksumMatches($locked, $company, $period);

            $now = now();
            $locked->status = 'locked';
            $locked->locked_at = $now;
            $locked->version = (int) $locked->version + 1;
            $locked->save();

            AuditLog::record(
                'payroll.run_locked',
                PayrollRun::class,
                (int) $locked->id,
                (int) $locked->company_id,
                null,
                [
                    'run_id' => (int) $locked->id,
                    'version' => (int) $locked->version,
                    'status' => 'locked',
                    'locked_at' => $now->toDateTimeString(),
                    'checksum' => (string) $locked->checksum,
                ],
            );

            return $locked;
        });
    }

    public function void(PayrollRun $run, string $reason, User $actor, ?int $expectedVersion = null): PayrollRun
    {
        return DB::transaction(function () use ($run, $reason, $actor, $expectedVersion): PayrollRun {
            $locked = $this->lockRun($run);
            $this->assertManage($actor, (int) $locked->company_id);
            $this->assertExpectedVersion($locked, $expectedVersion);

            if (! in_array($locked->status, ['draft', 'preflight_failed', 'calculated', 'reviewed'], true)) {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'void');
            }

            $trimmedReason = trim($reason);

            if (mb_strlen($trimmedReason) < 3) {
                throw ValidationException::withMessages(['reason' => self::REASON_MESSAGE]);
            }

            $originalStatus = (string) $locked->status;
            $originalVersion = (int) $locked->version;
            $newVersion = $originalVersion + 1;

            $locked->status = 'void';
            $locked->active_key = null;
            $locked->version = $newVersion;
            $locked->save();

            AuditLog::record(
                'payroll.run_voided',
                PayrollRun::class,
                (int) $locked->id,
                (int) $locked->company_id,
                [
                    'run_id' => (int) $locked->id,
                    'status' => $originalStatus,
                    'version' => $originalVersion,
                ],
                [
                    'run_id' => (int) $locked->id,
                    'status' => 'void',
                    'version' => $newVersion,
                ],
                $trimmedReason,
            );

            return $locked;
        });
    }

    public function supersede(PayrollRun $lockedRun, User $actor): PayrollRun
    {
        return DB::transaction(function () use ($lockedRun, $actor): PayrollRun {
            $locked = $this->lockRun($lockedRun);
            $this->assertManage($actor, (int) $locked->company_id);

            if ($locked->status !== 'locked') {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'superseded');
            }

            $company = Company::withoutGlobalScopes()->findOrFail($locked->company_id);
            $period = $this->lockPeriod($locked);

            return $this->create($company, $period, $actor, $locked);
        });
    }

    private function preflightAllowsApproval(Company $company, PayPeriod $period, PayrollRun $run): bool
    {
        $freshIssues = $this->preflightService->check($company, $period, $run);

        $storedIssues = PayrollPreflightIssue::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->whereNull('resolved_at')
            ->orderBy('id')
            ->get();

        $acknowledgedKeys = [];

        foreach ($storedIssues as $issue) {
            if ($issue->acknowledged_at !== null) {
                $acknowledgedKeys[$this->issueKey(
                    (string) $issue->code,
                    (string) $issue->entity_type,
                    $issue->entity_id === null ? null : (int) $issue->entity_id,
                )] = true;
            }
        }

        foreach ($freshIssues as $issue) {
            $severity = $issue['severity'] ?? null;

            if ($severity === 'error') {
                return false;
            }

            if ($severity === 'warning') {
                $key = $this->issueKey(
                    (string) ($issue['code'] ?? ''),
                    (string) ($issue['entity_type'] ?? ''),
                    isset($issue['entity_id']) ? (int) $issue['entity_id'] : null,
                );

                if (! isset($acknowledgedKeys[$key])) {
                    return false;
                }
            }
        }

        foreach ($storedIssues as $issue) {
            if ($issue->severity === 'error') {
                return false;
            }

            if ($issue->severity === 'warning' && $issue->acknowledged_at === null) {
                return false;
            }
        }

        return true;
    }

    private function issueKey(string $code, string $entityType, ?int $entityId): string
    {
        return $code.'|'.$entityType.'|'.($entityId === null ? '' : (string) $entityId);
    }

    private function lockRun(PayrollRun $run): PayrollRun
    {
        /** @var PayrollRun $locked */
        $locked = PayrollRun::withoutGlobalScopes()
            ->whereKey($run->id)
            ->lockForUpdate()
            ->firstOrFail();

        return $locked;
    }

    private function lockPeriod(PayrollRun $run): PayPeriod
    {
        /** @var PayPeriod $period */
        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $run->company_id)
            ->whereKey($run->pay_period_id)
            ->lockForUpdate()
            ->firstOrFail();

        return $period;
    }

    private function assertManage(User $actor, int $companyId): void
    {
        if (
            $actor->company_id === null
            || (int) $actor->company_id !== $companyId
            || ! $actor->can('payroll.manage')
        ) {
            throw new AuthorizationException(self::MANAGE_FORBIDDEN_MESSAGE);
        }
    }

    private function assertApprove(User $actor, int $companyId): void
    {
        if (
            $actor->company_id === null
            || (int) $actor->company_id !== $companyId
            || ! $actor->can('payroll.approve')
        ) {
            throw new AuthorizationException(self::APPROVE_FORBIDDEN_MESSAGE);
        }
    }

    private function assertExpectedVersion(PayrollRun $run, ?int $expectedVersion): void
    {
        if ($expectedVersion !== null && (int) $run->version !== $expectedVersion) {
            throw ValidationException::withMessages(['run' => self::VERSION_CONFLICT_MESSAGE]);
        }
    }

    private function resolveEffectivePack(Company $company, PayPeriod $period): RulePack
    {
        try {
            return $this->rulePackResolver->forDate($company, $period->end_date);
        } catch (MissingRulePack|AmbiguousRulePack $exception) {
            throw ValidationException::withMessages(['rule_pack' => $exception->getMessage()]);
        } catch (ValidationException $exception) {
            $first = collect($exception->errors())->flatten()->first();

            throw ValidationException::withMessages([
                'rule_pack' => is_string($first) && $first !== '' ? $first : $exception->getMessage(),
            ]);
        }
    }
}
