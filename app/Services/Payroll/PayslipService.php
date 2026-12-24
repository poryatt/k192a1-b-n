<?php

namespace App\Services\Payroll;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use App\Models\PayslipSnapshot;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Immutable payslip snapshots built from frozen approved/locked payroll runs.
 *
 * Every read and write filters by company explicitly; frozen item snapshots
 * and line rows are copied verbatim and never recomputed from live data.
 */
class PayslipService
{
    public const BATCH_PER_PAGE = 250;

    private const VIEW_FORBIDDEN_MESSAGE = 'اجازهٔ مشاهدهٔ فیش‌های حقوق را ندارید.';

    private const RUN_NOT_READY_MESSAGE = 'فیش حقوقی فقط برای دورهٔ حقوق تأییدشده یا قفل‌شده تولید می‌شود.';

    private const INCOMPLETE_ITEM_MESSAGE = 'داده‌های قلم حقوق برای تولید فیش کامل نیست.';

    public const INTEGRITY_MESSAGE = 'رونوشت فیش حقوقی با اثر انگشت خود هم‌خوانی ندارد؛ چاپ متوقف شد.';

    /**
     * @var array<string, string>
     */
    private const CATEGORY_LABELS = [
        'earning' => 'درآمد',
        'deduction' => 'کسور',
        'statutory' => 'قانونی',
        'employer_statutory' => 'قانونی کارفرما',
        'employer_cost' => 'هزینهٔ کارفرما',
    ];

    /**
     * @var list<string>
     */
    private const TOTAL_KEYS = [
        'gross_rial',
        'deduction_rial',
        'statutory_rial',
        'net_rial',
        'employer_cost_rial',
    ];

    /**
     * @return array{run_id: int, generated: int, existing: int, total: int}
     */
    public function generate(Company $company, PayrollRun $run, User $actor): array
    {
        return DB::transaction(function () use ($company, $run, $actor): array {
            /** @var PayrollRun|null $locked */
            $locked = PayrollRun::withoutGlobalScopes()
                ->whereKey($run->id)
                ->lockForUpdate()
                ->first();

            if (
                $locked === null
                || (int) $locked->company_id !== (int) $company->id
                || $actor->company_id === null
                || (int) $actor->company_id !== (int) $company->id
                || ! $actor->can('payslips.view')
            ) {
                throw new AuthorizationException(self::VIEW_FORBIDDEN_MESSAGE);
            }

            if (
                ! in_array($locked->status, ['approved', 'locked'], true)
                || $locked->superseded_by_run_id !== null
            ) {
                throw ValidationException::withMessages(['run' => self::RUN_NOT_READY_MESSAGE]);
            }

            /** @var Company $lockedCompany */
            $lockedCompany = Company::query()->whereKey($company->id)->firstOrFail();

            $existingSnapshots = PayslipSnapshot::withoutGlobalScopes()
                ->where('company_id', $lockedCompany->id)
                ->where('payroll_run_id', $locked->id)
                ->orderBy('employee_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $existingByItem = [];

            foreach ($existingSnapshots as $snapshot) {
                $this->assertIntegrity($snapshot);
                $existingByItem[(int) $snapshot->payroll_item_id] = $snapshot;
            }

            $existing = $existingSnapshots->count();
            $generated = 0;
            $now = now();

            $items = PayrollItem::withoutGlobalScopes()
                ->where('payroll_run_id', $locked->id)
                ->whereHas('run', static function ($query) use ($locked): void {
                    $query->withoutGlobalScopes()->where('company_id', $locked->company_id);
                })
                ->orderBy('employee_id')
                ->orderBy('id')
                ->get();

            foreach ($items as $item) {
                if (isset($existingByItem[(int) $item->id])) {
                    continue;
                }

                $built = $this->buildSnapshotAt($locked, $item, $now, $lockedCompany);

                $snapshot = new PayslipSnapshot([
                    'company_id' => $lockedCompany->id,
                    'payroll_run_id' => $locked->id,
                    'payroll_item_id' => $item->id,
                    'pay_period_id' => $locked->pay_period_id,
                    'employee_id' => $item->employee_id,
                    'snapshot_json' => $built['snapshot'],
                    'generated_by' => $actor->id,
                    'generated_at' => $now,
                ]);
                $snapshot->forceFill(['checksum' => $built['checksum']]);
                $snapshot->save();

                $generated++;
            }

            $total = $existing + $generated;

            AuditLog::record(
                'payslip.generated',
                PayrollRun::class,
                (int) $locked->id,
                (int) $lockedCompany->id,
                null,
                [
                    'run_id' => (int) $locked->id,
                    'snapshots_generated' => $generated,
                    'snapshots_existing' => $existing,
                    'total' => $total,
                ],
            );

            return [
                'run_id' => (int) $locked->id,
                'generated' => $generated,
                'existing' => $existing,
                'total' => $total,
            ];
        });
    }

    /**
     * @return Collection<int, PayslipSnapshot>
     */
    public function snapshotsForRun(PayrollRun $run): Collection
    {
        return PayslipSnapshot::withoutGlobalScopes()
            ->where('company_id', (int) $run->company_id)
            ->where('payroll_run_id', (int) $run->id)
            ->orderBy('employee_id')
            ->orderBy('id')
            ->get();
    }

    public function snapshotForEmployee(PayrollRun $run, int $employeeId): ?PayslipSnapshot
    {
        return PayslipSnapshot::withoutGlobalScopes()
            ->where('company_id', (int) $run->company_id)
            ->where('payroll_run_id', (int) $run->id)
            ->where('employee_id', $employeeId)
            ->first();
    }

    /**
     * @return array{snapshot: array<string, mixed>, checksum: string}
     */
    public function buildSnapshot(PayrollRun $run, PayrollItem $item): array
    {
        return $this->buildSnapshotAt($run, $item, now());
    }

    public function assertIntegrity(PayslipSnapshot $snapshot): void
    {
        $payload = $snapshot->snapshot_json;
        $stored = $snapshot->checksum;

        if (
            ! is_array($payload)
            || ! $this->hasValidPayloadShape($payload)
            || ! is_string($stored)
            || $stored === ''
        ) {
            throw ValidationException::withMessages(['payslip' => self::INTEGRITY_MESSAGE]);
        }

        $encoded = json_encode(
            self::canonicalize($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        if (! is_string($encoded)) {
            throw ValidationException::withMessages(['payslip' => self::INTEGRITY_MESSAGE]);
        }

        $computed = hash('sha256', $encoded);

        if (! hash_equals($stored, $computed)) {
            throw ValidationException::withMessages(['payslip' => self::INTEGRITY_MESSAGE]);
        }
    }

    /**
     * @return array{
     *     snapshots: Collection<int, PayslipSnapshot>,
     *     page: int,
     *     per_page: int,
     *     total: int,
     *     last_page: int
     * }
     */
    public function batchPage(PayrollRun $run, int $page = 1): array
    {
        $base = PayslipSnapshot::withoutGlobalScopes()
            ->where('company_id', (int) $run->company_id)
            ->where('payroll_run_id', (int) $run->id);

        $total = (clone $base)->count();
        $lastPage = max(1, (int) ceil($total / self::BATCH_PER_PAGE));
        $page = max(1, min($page, $lastPage));

        $snapshots = (clone $base)
            ->orderBy('employee_id')
            ->orderBy('id')
            ->offset(($page - 1) * self::BATCH_PER_PAGE)
            ->limit(self::BATCH_PER_PAGE)
            ->get();

        foreach ($snapshots as $snapshot) {
            $this->assertIntegrity($snapshot);
        }

        return [
            'snapshots' => $snapshots,
            'page' => $page,
            'per_page' => self::BATCH_PER_PAGE,
            'total' => (int) $total,
            'last_page' => $lastPage,
        ];
    }

    /**
     * @return array{
     *     snapshot: array<string, mixed>,
     *     checksum: string,
     *     generated_at: string|null,
     *     payslip_id: int
     * }
     */
    public function printData(PayslipSnapshot $payslip, User $actor): array
    {
        $this->assertCanViewCompany($actor, (int) $payslip->company_id);
        $this->assertIntegrity($payslip);

        AuditLog::record(
            'payslip.printed',
            PayslipSnapshot::class,
            (int) $payslip->id,
            (int) $payslip->company_id,
            null,
            [
                'payslip_id' => (int) $payslip->id,
                'run_id' => (int) $payslip->payroll_run_id,
                'checksum' => (string) $payslip->checksum,
            ],
        );

        $payload = (array) $payslip->snapshot_json;
        $generatedAt = is_string($payload['generated_at'] ?? null)
            ? $payload['generated_at']
            : $payslip->generated_at?->toIso8601String();

        return [
            'snapshot' => $payload,
            'checksum' => (string) $payslip->checksum,
            'generated_at' => $generatedAt,
            'payslip_id' => (int) $payslip->id,
        ];
    }

    /**
     * @return array{
     *     snapshots: Collection<int, PayslipSnapshot>,
     *     page: int,
     *     per_page: int,
     *     total: int,
     *     last_page: int
     * }
     */
    public function batchData(PayrollRun $run, User $actor, int $page = 1): array
    {
        $this->assertCanViewCompany($actor, (int) $run->company_id);

        $batch = $this->batchPage($run, $page);
        $first = $batch['snapshots']->first();
        $last = $batch['snapshots']->last();

        AuditLog::record(
            'payslip.batch_printed',
            PayrollRun::class,
            (int) $run->id,
            (int) $run->company_id,
            null,
            [
                'run_id' => (int) $run->id,
                'page' => (int) $batch['page'],
                'per_page' => self::BATCH_PER_PAGE,
                'count' => $batch['snapshots']->count(),
                'total' => (int) $batch['total'],
                'first_payslip_id' => $first === null ? null : (int) $first->id,
                'last_payslip_id' => $last === null ? null : (int) $last->id,
            ],
        );

        return $batch;
    }

    /**
     * @return array{snapshot: array<string, mixed>, checksum: string}
     */
    private function buildSnapshotAt(
        PayrollRun $run,
        PayrollItem $item,
        CarbonInterface $generatedAt,
        ?Company $company = null,
    ): array {
        if ((int) $item->payroll_run_id !== (int) $run->id) {
            throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
        }

        $company ??= Company::query()->whereKey($run->company_id)->first();

        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', (int) $run->company_id)
            ->whereKey($run->pay_period_id)
            ->first();

        $employee = Employee::withoutGlobalScopes()
            ->where('company_id', (int) $run->company_id)
            ->whereKey($item->employee_id)
            ->first();

        if ($company === null || $period === null || $employee === null) {
            throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
        }

        $itemSnapshot = $item->snapshot;

        if (! is_array($itemSnapshot) || ! isset($itemSnapshot['totals']) || ! is_array($itemSnapshot['totals'])) {
            throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
        }

        $rawTotals = $itemSnapshot['totals'];
        $totals = [];

        foreach (self::TOTAL_KEYS as $key) {
            if (! array_key_exists($key, $rawTotals) || ! is_int($rawTotals[$key])) {
                throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
            }

            $totals[$key] = $rawTotals[$key];
        }

        $inputs = $itemSnapshot['inputs'] ?? null;

        if (
            ! is_array($inputs)
            || ! is_string($inputs['rule_pack_checksum'] ?? null)
            || $inputs['rule_pack_checksum'] === ''
            || ! array_key_exists('rule_pack_is_synthetic', $inputs)
            || ! is_bool($inputs['rule_pack_is_synthetic'])
            || ! is_int($inputs['basis_confirmation_id'] ?? null)
            || ! is_string($inputs['basis_checksum'] ?? null)
            || $inputs['basis_checksum'] === ''
        ) {
            throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
        }

        $lines = PayrollItemLine::withoutGlobalScopes()
            ->where('payroll_item_id', $item->id)
            ->whereIn(
                'payroll_item_id',
                PayrollItem::withoutGlobalScopes()
                    ->where('payroll_run_id', $run->id)
                    ->select('id'),
            )
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        if ($lines->isEmpty()) {
            throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
        }

        $payloadLines = [];

        foreach ($lines as $line) {
            $category = (string) $line->category;

            if (
                ! in_array($category, PayrollItemLine::CATEGORIES, true)
                || ! is_string($line->rule_key)
                || $line->rule_key === ''
                || ! is_int($line->amount_rial)
                || ! is_array($line->basis)
            ) {
                throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
            }

            $payloadLines[] = [
                'rule_key' => $line->rule_key,
                'category' => $category,
                'category_label_fa' => self::CATEGORY_LABELS[$category] ?? $category,
                'label_fa' => self::labelFor($line->rule_key, $category),
                'amount_rial' => $line->amount_rial,
                'basis' => $line->basis,
            ];
        }

        $payload = [
            'company_name' => (string) $company->name,
            'payroll_run_id' => (int) $run->id,
            'run_no' => (int) ($run->run_no ?? 0),
            'version' => (int) ($run->version ?? 1),
            'pay_period_id' => (int) $run->pay_period_id,
            'period_label' => $period->label(),
            'period_start' => $period->start_date->toDateString(),
            'period_end' => $period->end_date->toDateString(),
            'employee_id' => (int) $item->employee_id,
            'employee_no' => (string) $employee->employee_no,
            'employee_name' => (string) $employee->full_name,
            'employee_hire_date' => $employee->hire_date?->toDateString(),
            'payroll_item_id' => (int) $item->id,
            'rule_pack_id' => (int) $run->rule_pack_id,
            'rule_pack_checksum' => $inputs['rule_pack_checksum'],
            'rule_pack_is_synthetic' => $inputs['rule_pack_is_synthetic'],
            'basis_confirmation_id' => $inputs['basis_confirmation_id'],
            'basis_checksum' => $inputs['basis_checksum'],
            'run_checksum' => (string) ($run->checksum ?? ''),
            'item_checksum' => (string) ($item->checksum ?? ''),
            'currency' => 'IRR',
            'is_synthetic' => (bool) $run->is_synthetic,
            'negative_net' => $totals['net_rial'] < 0,
            'generated_at' => $generatedAt->toIso8601String(),
            'totals' => $totals,
            'lines' => $payloadLines,
        ];

        $encoded = json_encode(
            self::canonicalize($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );

        if (! is_string($encoded)) {
            throw ValidationException::withMessages(['run' => self::INCOMPLETE_ITEM_MESSAGE]);
        }

        return [
            'snapshot' => $payload,
            'checksum' => hash('sha256', $encoded),
        ];
    }

    private function assertCanViewCompany(User $actor, int $companyId): void
    {
        if (
            $actor->company_id === null
            || (int) $actor->company_id !== $companyId
            || ! $actor->can('payslips.view')
        ) {
            throw new AuthorizationException(self::VIEW_FORBIDDEN_MESSAGE);
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function hasValidPayloadShape(array $payload): bool
    {
        if (
            ! isset($payload['totals'])
            || ! is_array($payload['totals'])
            || ! array_key_exists('lines', $payload)
            || ! is_array($payload['lines'])
            || ! array_is_list($payload['lines'])
        ) {
            return false;
        }

        foreach (self::TOTAL_KEYS as $key) {
            if (! array_key_exists($key, $payload['totals']) || ! is_int($payload['totals'][$key])) {
                return false;
            }
        }

        return true;
    }

    private static function labelFor(string $ruleKey, string $category): string
    {
        if ($ruleKey === 'earning.base_salary') {
            return 'حقوق پایه';
        }

        if (str_starts_with($ruleKey, 'earning.allowance.')) {
            return 'مزایا';
        }

        if (str_starts_with($ruleKey, 'insurance.employee.')) {
            return 'بیمه سهم کارمند';
        }

        if (str_starts_with($ruleKey, 'insurance.employer.')) {
            return 'بیمه سهم کارفرما';
        }

        if (str_starts_with($ruleKey, 'tax.')) {
            return 'مالیات';
        }

        return self::CATEGORY_LABELS[$category] ?? $category;
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }

        ksort($value);

        return array_map(self::canonicalize(...), $value);
    }
}
