<?php

namespace App\Services\Ops;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Filings\CsvExportWriter;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Company-scoped CSV exports. Nothing is written to disk; identity and bank
 * data leave only in masked form.
 */
class DataExportService
{
    public const TYPES = ['employees', 'contracts', 'runs'];

    public const DENIED_MESSAGE = 'اجازهٔ خروجی داده‌ها را ندارید.';

    public const INVALID_TYPE_MESSAGE = 'نوع خروجی معتبر نیست.';

    public const INVALID_RUN_MESSAGE = 'خروجی دورهٔ حقوق فقط از دورهٔ حقوق قفل‌شدهٔ معتبر همین شرکت ممکن است.';

    private const ENTITIES = ['employees' => 'Employee', 'contracts' => 'Contract', 'runs' => 'PayrollRun'];

    private const TOTAL_KEYS = ['gross_rial', 'deduction_rial', 'statutory_rial', 'net_rial', 'employer_cost_rial'];

    public function __construct(private readonly CsvExportWriter $csv) {}

    /**
     * @return array{filename: string, content: string, checksum: string, row_count: int, mime: string}
     */
    public function export(Company $company, string $type, User $actor, ?PayrollRun $run = null): array
    {
        if ((int) $actor->company_id !== (int) $company->id || ! $actor->can('exports.run')) {
            throw new AuthorizationException(self::DENIED_MESSAGE);
        }

        if (! in_array($type, self::TYPES, true)) {
            throw ValidationException::withMessages(['type' => self::INVALID_TYPE_MESSAGE]);
        }

        $runId = null;

        if ($type === 'runs') {
            $run = $this->exportableRun($company, $run);
            $runId = (int) $run->id;
            [$headers, $rows] = $this->runRows($company, $run);
        } else {
            [$headers, $rows] = $type === 'employees'
                ? $this->employeeRows($company)
                : $this->contractRows($company);
        }

        $content = $this->csv->write($headers, $rows);
        $checksum = $this->csv->checksum($content);

        AuditLog::record('export.completed', self::ENTITIES[$type], $runId, (int) $company->id, null, [
            'type' => $type,
            'row_count' => count($rows),
            'checksum' => $checksum,
            'payroll_run_id' => $runId,
        ]);

        return [
            'filename' => $this->csv->filename('export-'.$type.'-'.now('UTC')->format('Ymd\THis\Z')),
            'content' => $content,
            'checksum' => $checksum,
            'row_count' => count($rows),
            'mime' => 'text/csv; charset=UTF-8',
        ];
    }

    /**
     * @return Collection<int, AuditLog>
     */
    public function recentExports(Company $company, int $limit = 10): Collection
    {
        return AuditLog::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('action', 'export.completed')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /** Re-read the run so a stale or forged model can never widen access. */
    private function exportableRun(Company $company, ?PayrollRun $run): PayrollRun
    {
        $fresh = $run === null ? null : PayrollRun::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereKey($run->id)
            ->first();

        if ($fresh === null || $fresh->status !== 'locked' || $fresh->superseded_by_run_id !== null) {
            throw ValidationException::withMessages(['payroll_run_id' => self::INVALID_RUN_MESSAGE]);
        }

        return $fresh;
    }

    /**
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function employeeRows(Company $company): array
    {
        $rows = Employee::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('employee_no')
            ->orderBy('id')
            ->get()
            ->map(fn (Employee $employee): array => [
                $employee->employee_no,
                $employee->first_name,
                $employee->last_name,
                $employee->status,
                $employee->hire_date?->format('Y-m-d'),
                $employee->termination_date?->format('Y-m-d'),
                $employee->masked_national_id,
                $employee->masked_bank_account,
                $employee->masked_sheba,
            ])
            ->all();

        return [[
            'employee_no', 'first_name', 'last_name', 'status', 'hire_date', 'termination_date',
            'masked_national_id', 'masked_bank_account', 'masked_sheba',
        ], $rows];
    }

    /**
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function contractRows(Company $company): array
    {
        $numbers = $this->employeeNumbers($company);

        $rows = Contract::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('contract_no')
            ->orderBy('id')
            ->get()
            ->filter(fn (Contract $contract): bool => $numbers->has($contract->employee_id))
            ->map(fn (Contract $contract): array => [
                $contract->contract_no,
                $numbers->get($contract->employee_id),
                $contract->type,
                $contract->start_date?->format('Y-m-d'),
                $contract->end_date?->format('Y-m-d'),
                (int) $contract->base_salary_rial,
                $contract->status,
                $contract->signed_at?->format('Y-m-d'),
            ])
            ->values()
            ->all();

        return [[
            'contract_no', 'employee_no', 'type', 'start_date', 'end_date',
            'base_salary_rial', 'status', 'signed_at',
        ], $rows];
    }

    /**
     * Rows come only from the frozen run: item lines and item snapshot totals.
     *
     * @return array{0: list<string>, 1: list<list<mixed>>}
     */
    private function runRows(Company $company, PayrollRun $run): array
    {
        $numbers = $this->employeeNumbers($company);
        $periodLabel = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->find($run->pay_period_id)
            ?->label();

        $items = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->orderBy('employee_id')
            ->orderBy('id')
            ->get();
        $lines = PayrollItemLine::withoutGlobalScopes()
            ->whereIn('payroll_item_id', $items->modelKeys())
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->groupBy('payroll_item_id');

        $rows = [];

        foreach ($items as $item) {
            $totals = array_map(
                static function (string $key) use ($item): ?int {
                    $value = $item->snapshot['totals'][$key] ?? null;

                    return $value === null ? null : (int) $value;
                },
                self::TOTAL_KEYS,
            );

            foreach ($lines->get($item->id, []) as $line) {
                $rows[] = [
                    (int) $run->run_no,
                    (int) $run->version,
                    $periodLabel,
                    $numbers->get($item->employee_id),
                    $line->rule_key,
                    $line->category,
                    (int) $line->amount_rial,
                    ...$totals,
                    $run->checksum,
                ];
            }
        }

        return [[
            'run_no', 'version', 'pay_period_label', 'employee_no', 'rule_key', 'category', 'amount_rial',
            'item_gross_rial', 'item_deduction_rial', 'item_statutory_rial', 'item_net_rial',
            'item_employer_cost_rial', 'run_checksum',
        ], $rows];
    }

    /**
     * @return Collection<int, string>
     */
    private function employeeNumbers(Company $company): Collection
    {
        return Employee::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->pluck('employee_no', 'id');
    }
}
