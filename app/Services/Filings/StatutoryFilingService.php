<?php

namespace App\Services\Filings;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\FilingError;
use App\Models\PayPeriod;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use App\Models\StatutoryFiling;
use App\Models\StatutoryFilingLine;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Versioned, immutable statutory filings built only from frozen lines of a
 * locked payroll run. Amounts are copied, never recalculated, and the CSV is
 * a generic, explicitly unverified mapping (ADR-035, owner gate G-ACCT-FMT).
 */
class StatutoryFilingService
{
    private const COLUMN_KEYS = [
        'employee_no',
        'employee_name',
        'national_id',
        'insurance_number',
        'month_jalali',
        'rule_key',
        'category',
        'amount_rial',
        'mapping_label',
    ];

    private const RULE_PREFIXES = [
        'insurance' => ['insurance.employee.', 'insurance.employer.'],
        'tax_monthly' => ['tax.'],
    ];

    private const VIEW_FORBIDDEN_MESSAGE = 'اجازهٔ مشاهدهٔ گزارش‌های حقوقی را ندارید.';

    private const EXPORT_FORBIDDEN_MESSAGE = 'اجازهٔ خروجی گزارش‌های حقوقی را ندارید.';

    private const PERIOD_MESSAGE = 'دورهٔ کارکرد انتخاب‌شده با سال یا ماه گزارش هم‌خوانی ندارد.';

    private const RECONCILE_MESSAGE = 'جمع گزارش سالانه با گزارش‌های ماهانه هم‌خوانی ندارد.';

    private const INTEGRITY_MESSAGE = 'رونوشت گزارش حقوقی با اثر انگشت خود هم‌خوانی ندارد؛ خروجی متوقف شد.';

    private const CONCURRENT_MESSAGE = 'نسخهٔ گزارش حقوقی هم‌زمان ثبت شد؛ دوباره تلاش کنید.';

    public function __construct(private readonly CsvExportWriter $csv) {}

    /**
     * @param  array<string, mixed>  $columnMap
     */
    public function generate(
        Company $company,
        PayrollRun $run,
        string $kind,
        int $yearJalali,
        ?int $monthJalali,
        User $actor,
        array $columnMap = [],
    ): StatutoryFiling {
        $attempt = fn (): StatutoryFiling => DB::transaction(
            fn (): StatutoryFiling => $this->generateLocked($company, $run, $kind, $yearJalali, $monthJalali, $actor, $columnMap),
        );

        try {
            return $attempt();
        } catch (UniqueConstraintViolationException) {
            // A concurrent generation took this version; recompute it once.
        }

        try {
            return $attempt();
        } catch (UniqueConstraintViolationException) {
            throw $this->error('filing', self::CONCURRENT_MESSAGE);
        }
    }

    /**
     * @return array{filename: string, content: string, checksum: string, mime: string}
     */
    public function export(StatutoryFiling $filing, User $actor): array
    {
        $this->assertActor($actor, (int) $filing->company_id, 'filings.export', self::EXPORT_FORBIDDEN_MESSAGE);
        $this->assertIntegrity($filing);

        if (
            (int) $filing->error_count !== 0
            || $this->errorsFor($filing)->contains('severity', 'error')
        ) {
            throw $this->error('filing', 'فایل حقوقی دارای خطای هویتی حل‌نشده است و قابل خروجی نیست.');
        }

        $lines = $this->linesFor($filing);
        $columns = $this->columnsFor((string) $filing->kind);
        $map = $filing->column_map_json ?? [];
        $employees = $this->employees((int) $filing->company_id, $lines->pluck('employee_id')->all());

        $content = $this->csv->write(
            array_map(static fn (string $key): string => (string) ($map[$key] ?? $key), $columns),
            $lines->map(fn (StatutoryFilingLine $line): array => $this->csvRow(
                $filing,
                $line,
                $employees->get((int) $line->employee_id),
                $columns,
            ))->all(),
        );
        $checksum = $this->csv->checksum($content);

        AuditLog::record(
            'filing.exported',
            StatutoryFiling::class,
            (int) $filing->id,
            (int) $filing->company_id,
            null,
            [
                'filing_id' => (int) $filing->id,
                'run_id' => (int) $filing->payroll_run_id,
                'kind' => $filing->kind,
                'year_jalali' => $filing->year_jalali,
                'month_jalali' => $filing->month_jalali,
                'version' => $filing->version,
                'checksum' => $checksum,
                'line_count' => $filing->line_count,
            ],
        );

        return [
            'filename' => $this->csv->filename("filing-{$filing->id}-{$filing->kind}-v{$filing->version}"),
            'content' => $content,
            'checksum' => $checksum,
            'mime' => 'text/csv; charset=UTF-8',
        ];
    }

    public function latest(Company $company, PayrollRun $run, string $kind): ?StatutoryFiling
    {
        return StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('payroll_run_id', $run->id)
            ->where('kind', $kind)
            ->orderByDesc('version')
            ->first();
    }

    public function assertIntegrity(StatutoryFiling $filing): void
    {
        // Always verify the persisted row, not a possibly stale instance.
        $stored = StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', $filing->company_id)
            ->whereKey($filing->id)
            ->first();

        $expected = $stored?->snapshot_checksum;

        if (
            $stored === null
            || ! is_string($expected)
            || ! hash_equals($expected, $this->snapshotChecksum(
                $stored->getAttributes(),
                $stored->column_map_json ?? [],
                $stored->source_filing_ids_json,
                $this->linesFor($stored)->map->getAttributes()->all(),
                $this->errorsFor($stored)->map->getAttributes()->all(),
            ))
        ) {
            throw $this->error('filing', self::INTEGRITY_MESSAGE);
        }
    }

    /**
     * @return Collection<int, StatutoryFilingLine>
     */
    public function linesFor(StatutoryFiling $filing): Collection
    {
        // Sorted in PHP so the checksum order never depends on DB collation.
        return StatutoryFilingLine::withoutGlobalScopes()
            ->where('company_id', $filing->company_id)
            ->where('statutory_filing_id', $filing->id)
            ->orderBy('id')
            ->get()
            ->toBase()
            ->sort(self::compareLines(...))
            ->values();
    }

    /**
     * @return Collection<int, FilingError>
     */
    public function errorsFor(StatutoryFiling $filing): Collection
    {
        return FilingError::withoutGlobalScopes()
            ->where('company_id', $filing->company_id)
            ->where('statutory_filing_id', $filing->id)
            ->orderBy('id')
            ->get()
            ->toBase()
            ->sort(self::compareErrors(...))
            ->values();
    }

    /**
     * @param  array<string, mixed>  $columnMap
     */
    private function generateLocked(
        Company $company,
        PayrollRun $run,
        string $kind,
        int $yearJalali,
        ?int $monthJalali,
        User $actor,
        array $columnMap,
    ): StatutoryFiling {
        $companyId = (int) $company->id;
        $this->assertActor($actor, $companyId, 'filings.view', self::VIEW_FORBIDDEN_MESSAGE);

        if (! in_array($kind, StatutoryFiling::KINDS, true)) {
            throw $this->error('kind', 'نوع گزارش حقوقی معتبر نیست.');
        }

        $locked = PayrollRun::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereKey($run->id)
            ->lockForUpdate()
            ->first();

        if ($locked === null || $locked->status !== 'locked') {
            throw $this->error('run', 'گزارش حقوقی فقط برای دورهٔ حقوق قفل‌شدهٔ همین شرکت قابل تولید است.');
        }

        if ($locked->superseded_by_run_id !== null) {
            throw $this->error('run', 'نسخهٔ جایگزین‌شدهٔ دورهٔ حقوق مبنای گزارش حقوقی نیست.');
        }

        $this->assertPeriod($locked, $kind, $yearJalali, $monthJalali);
        $columnMap = $this->normalizeColumnMap($columnMap, $kind);

        $sources = $kind === 'tax_annual' ? $this->annualSources($companyId, $yearJalali) : null;
        $lines = $sources === null
            ? $this->runLines($locked, $kind, (int) $monthJalali)
            : $this->annualLines($sources);
        usort($lines, self::compareLines(...));

        $errors = $this->identityErrors($companyId, $kind, array_column($lines, 'employee_id'));
        usort($errors, self::compareErrors(...));

        $total = array_sum(array_column($lines, 'amount_rial'));
        $monthlyTotal = $sources === null ? null : $this->assertReconciled($sources, $lines, $total);

        $sourceIds = $sources?->pluck('id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();
        $now = now();

        $attributes = [
            'company_id' => $companyId,
            'payroll_run_id' => (int) $locked->id,
            'kind' => $kind,
            'year_jalali' => $yearJalali,
            'month_jalali' => $monthJalali,
            'version' => $this->nextVersion($companyId, (int) $locked->id, $kind),
            'status' => 'generated',
            'total_rial' => $total,
            'line_count' => count($lines),
            'employee_count' => count(array_unique(array_column($lines, 'employee_id'))),
            'error_count' => count($errors),
            'column_map_json' => $columnMap,
            'source_filing_ids_json' => $sourceIds,
            'mapping_label' => StatutoryFiling::MAPPING_LABEL,
            'generated_by' => (int) $actor->id,
            'generated_at' => $now,
        ];

        $filing = new StatutoryFiling($attributes);
        $filing->forceFill([
            'snapshot_checksum' => $this->snapshotChecksum($attributes, $columnMap, $sourceIds, $lines, $errors),
        ]);
        $filing->save();

        $owner = [
            'statutory_filing_id' => (int) $filing->id,
            'company_id' => $companyId,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        // Bulk inserts keep a 250-employee filing to a handful of statements.
        foreach (array_chunk($lines, 200) as $chunk) {
            StatutoryFilingLine::withoutGlobalScopes()->insert(
                array_map(static fn (array $line): array => $line + $owner, $chunk),
            );
        }

        foreach (array_chunk($errors, 200) as $chunk) {
            FilingError::withoutGlobalScopes()->insert(
                array_map(static fn (array $error): array => $error + $owner, $chunk),
            );
        }

        AuditLog::record(
            'filing.generated',
            StatutoryFiling::class,
            (int) $filing->id,
            $companyId,
            null,
            [
                'filing_id' => (int) $filing->id,
                'run_id' => (int) $locked->id,
                'kind' => $kind,
                'year_jalali' => $yearJalali,
                'month_jalali' => $monthJalali,
                'version' => $filing->version,
                'line_count' => $filing->line_count,
                'employee_count' => $filing->employee_count,
                'error_count' => $filing->error_count,
                'total_rial' => $filing->total_rial,
            ],
        );

        if ($sources !== null) {
            AuditLog::record(
                'tax_filing.annual_reconciled',
                StatutoryFiling::class,
                (int) $filing->id,
                $companyId,
                null,
                [
                    'filing_id' => (int) $filing->id,
                    'run_id' => (int) $locked->id,
                    'year_jalali' => $yearJalali,
                    'source_filing_ids' => $sourceIds,
                    'monthly_total_rial' => $monthlyTotal,
                    'annual_total_rial' => $filing->total_rial,
                ],
            );
        }

        return $filing;
    }

    private function assertPeriod(PayrollRun $run, string $kind, int $year, ?int $month): void
    {
        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $run->company_id)
            ->whereKey($run->pay_period_id)
            ->first();

        $monthMatches = $kind === 'tax_annual'
            ? $month === null
            : $month !== null && $month === (int) $period?->month_jalali;

        if ($period === null || (int) $period->year_jalali !== $year || ! $monthMatches) {
            throw $this->error('period', self::PERIOD_MESSAGE);
        }
    }

    /**
     * @param  array<string, mixed>  $columnMap
     * @return array<string, string>
     */
    private function normalizeColumnMap(array $columnMap, string $kind): array
    {
        $allowed = $this->columnsFor($kind);

        foreach ($columnMap as $key => $title) {
            if (! in_array($key, $allowed, true)) {
                throw $this->error('column_map', "کلید نگاشت ستون «{$key}» مجاز نیست.");
            }

            if (! is_string($title)) {
                throw $this->error('column_map', 'عنوان ستون نگاشت معتبر نیست.');
            }

            if (mb_strlen($title) > 64) {
                throw $this->error('column_map', 'عنوان ستون نگاشت حداکثر ۶۴ نویسه است.');
            }
        }

        ksort($columnMap, SORT_STRING);

        return $columnMap;
    }

    /**
     * @return list<string>
     */
    private function columnsFor(string $kind): array
    {
        return array_values(array_filter(
            self::COLUMN_KEYS,
            static fn (string $key): bool => $key !== 'insurance_number' || $kind === 'insurance',
        ));
    }

    private function nextVersion(int $companyId, int $runId, string $kind): int
    {
        return 1 + (int) StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('payroll_run_id', $runId)
            ->where('kind', $kind)
            ->max('version');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function runLines(PayrollRun $run, string $kind, int $month): array
    {
        $items = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->get(['id', 'employee_id', 'checksum'])
            ->keyBy('id');

        return PayrollItemLine::withoutGlobalScopes()
            ->whereIn('payroll_item_id', PayrollItem::withoutGlobalScopes()
                ->where('payroll_run_id', $run->id)
                ->select('id'))
            ->orderBy('id')
            ->get(['id', 'payroll_item_id', 'rule_key', 'category', 'amount_rial'])
            ->filter(static fn (PayrollItemLine $line): bool => Str::startsWith(
                (string) $line->rule_key,
                self::RULE_PREFIXES[$kind],
            ))
            ->map(static fn (PayrollItemLine $line): array => [
                'employee_id' => (int) $items[$line->payroll_item_id]->employee_id,
                'month_jalali' => $month,
                'rule_key' => (string) $line->rule_key,
                'category' => (string) $line->category,
                'amount_rial' => (int) $line->amount_rial,
                'payroll_item_id' => (int) $line->payroll_item_id,
                'payroll_item_line_id' => (int) $line->id,
                'item_checksum' => $items[$line->payroll_item_id]->checksum,
            ])
            ->values()
            ->all();
    }

    /**
     * Latest monthly tax filing per month whose source run is still the
     * terminal locked run, so corrected months are never counted twice.
     *
     * @return Collection<int, StatutoryFiling> keyed by Jalali month
     */
    private function annualSources(int $companyId, int $year): Collection
    {
        $sources = StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('kind', 'tax_monthly')
            ->where('year_jalali', $year)
            ->whereBetween('month_jalali', [1, 12])
            ->whereIn('payroll_run_id', PayrollRun::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('status', 'locked')
                ->whereNull('superseded_by_run_id')
                ->select('id'))
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get()
            ->toBase()
            ->unique('month_jalali')
            ->keyBy('month_jalali')
            ->sortKeys();

        if ($sources->isEmpty()) {
            throw $this->error('filing', 'برای گزارش سالانه حداقل یک گزارش مالیات ماهانه لازم است.');
        }

        // A tampered month must not flow into the annual evidence.
        $sources->each($this->assertIntegrity(...));

        return $sources;
    }

    /**
     * @param  Collection<int, StatutoryFiling>  $sources
     * @return list<array<string, mixed>>
     */
    private function annualLines(Collection $sources): array
    {
        $aggregates = [];

        foreach ($sources as $month => $source) {
            foreach ($this->linesFor($source) as $line) {
                $key = implode('|', [$month, $line->employee_id, $line->rule_key, $line->category]);
                $aggregates[$key] ??= [
                    'employee_id' => (int) $line->employee_id,
                    'month_jalali' => (int) $month,
                    'rule_key' => (string) $line->rule_key,
                    'category' => (string) $line->category,
                    'amount_rial' => 0,
                    'payroll_item_id' => null,
                    'payroll_item_line_id' => null,
                    'item_checksum' => null,
                ];
                $aggregates[$key]['amount_rial'] += (int) $line->amount_rial;
            }
        }

        return array_values($aggregates);
    }

    /**
     * @param  Collection<int, StatutoryFiling>  $sources
     * @param  list<array<string, mixed>>  $lines
     */
    private function assertReconciled(Collection $sources, array $lines, int $annualTotal): int
    {
        $monthlySums = [];

        foreach ($lines as $line) {
            $monthlySums[$line['month_jalali']] = ($monthlySums[$line['month_jalali']] ?? 0) + $line['amount_rial'];
        }

        foreach ($sources as $month => $source) {
            if (($monthlySums[$month] ?? 0) !== (int) $source->total_rial) {
                throw $this->error('filing', self::RECONCILE_MESSAGE);
            }
        }

        $monthlyTotal = (int) $sources->sum('total_rial');

        if ($monthlyTotal !== $annualTotal) {
            throw $this->error('filing', self::RECONCILE_MESSAGE);
        }

        return $monthlyTotal;
    }

    /**
     * @param  list<int>  $employeeIds
     * @return list<array<string, mixed>>
     */
    private function identityErrors(int $companyId, string $kind, array $employeeIds): array
    {
        $errors = [];
        $employees = $this->employees($companyId, $employeeIds);

        foreach (array_unique($employeeIds) as $employeeId) {
            $employee = $employees->get($employeeId);
            $add = static function (string $code, string $field, string $message) use (&$errors, $employeeId): void {
                $errors[] = [
                    'employee_id' => $employeeId,
                    'code' => $code,
                    'severity' => 'error',
                    'field' => $field,
                    'message_fa' => $message,
                ];
            };

            if (blank($employee?->employee_no)) {
                $add('identity.missing_employee_no', 'employee_no', 'شمارهٔ کارمند برای خروجی هویتی ثبت نشده است.');
            }

            if (blank($employee?->full_name)) {
                $add('identity.missing_name', 'full_name', 'نام کارمند برای خروجی هویتی ثبت نشده است.');
            }

            if ($kind === 'insurance' && blank($employee?->insurance_number)) {
                $add('identity.missing_insurance_number', 'insurance_number', 'شمارهٔ بیمهٔ کارمند ثبت نشده است.');
            }

            // The annual CSV carries the same identity column as the monthly one.
            if ($employee?->national_id_encrypted === null) {
                $add('identity.missing_national_id', 'national_id', 'کد ملی کارمند برای خروجی هویتی در دسترس نیست.');
            }
        }

        return $errors;
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, Employee>
     */
    private function employees(int $companyId, array $ids): Collection
    {
        return Employee::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereIn('id', array_values(array_unique($ids)))
            ->get()
            ->toBase()
            ->keyBy('id');
    }

    /**
     * @param  list<string>  $columns
     * @return list<mixed>
     */
    private function csvRow(StatutoryFiling $filing, StatutoryFilingLine $line, ?Employee $employee, array $columns): array
    {
        return array_map(static fn (string $key): mixed => match ($key) {
            'employee_no' => $employee?->employee_no,
            'employee_name' => $employee?->full_name,
            'national_id' => $employee?->full_national_id,
            'insurance_number' => $employee?->insurance_number,
            'month_jalali' => $line->month_jalali ?? $filing->month_jalali,
            'rule_key' => $line->rule_key,
            'category' => $line->category,
            'amount_rial' => (int) $line->amount_rial,
            'mapping_label' => StatutoryFiling::MAPPING_LABEL,
        }, $columns);
    }

    /**
     * @param  array<string, mixed>  $filing
     * @param  array<string, string>  $columnMap
     * @param  list<int>|null  $sourceIds
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>  $errors
     */
    private function snapshotChecksum(array $filing, array $columnMap, ?array $sourceIds, array $lines, array $errors): string
    {
        $int = static fn (mixed $value): ?int => $value === null ? null : (int) $value;

        $payload = [
            'company_id' => $int($filing['company_id']),
            'payroll_run_id' => $int($filing['payroll_run_id']),
            'kind' => (string) $filing['kind'],
            'year_jalali' => $int($filing['year_jalali']),
            'month_jalali' => $int($filing['month_jalali']),
            'version' => $int($filing['version']),
            'mapping_label' => (string) $filing['mapping_label'],
            'column_map' => $columnMap,
            'snapshot_lines' => array_map(static fn (array $line): array => [
                'employee_id' => $int($line['employee_id']),
                'month_jalali' => $int($line['month_jalali']),
                'rule_key' => (string) $line['rule_key'],
                'category' => (string) $line['category'],
                'amount_rial' => $int($line['amount_rial']),
                'payroll_item_line_id' => $int($line['payroll_item_line_id']),
                'item_checksum' => $line['item_checksum'],
            ], $lines),
            'errors' => array_map(static fn (array $error): array => [
                'employee_id' => $int($error['employee_id']),
                'code' => (string) $error['code'],
                'severity' => (string) $error['severity'],
                'field' => $error['field'],
                'message_fa' => (string) $error['message_fa'],
            ], $errors),
            'total_rial' => $int($filing['total_rial']),
            'line_count' => $int($filing['line_count']),
            'employee_count' => $int($filing['employee_count']),
            'error_count' => $int($filing['error_count']),
            'source_filing_ids' => $sourceIds,
        ];

        return hash('sha256', json_encode(
            self::canonicalize($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        ));
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::canonicalize(...), $value);
    }

    private static function compareLines(array|StatutoryFilingLine $a, array|StatutoryFilingLine $b): int
    {
        return [(int) $a['employee_id'], (int) $a['month_jalali']] <=> [(int) $b['employee_id'], (int) $b['month_jalali']]
            ?: strcmp((string) $a['rule_key'], (string) $b['rule_key'])
            ?: strcmp((string) $a['category'], (string) $b['category'])
            ?: (int) $a['payroll_item_line_id'] <=> (int) $b['payroll_item_line_id'];
    }

    private static function compareErrors(array|FilingError $a, array|FilingError $b): int
    {
        return strcmp((string) $a['code'], (string) $b['code'])
            ?: (int) $a['employee_id'] <=> (int) $b['employee_id'];
    }

    private function assertActor(User $actor, int $companyId, string $permission, string $message): void
    {
        if (
            $actor->company_id === null
            || (int) $actor->company_id !== $companyId
            || ! $actor->can($permission)
        ) {
            throw new AuthorizationException($message);
        }
    }

    private function error(string $key, string $message): ValidationException
    {
        return ValidationException::withMessages([$key => $message]);
    }
}
