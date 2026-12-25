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
 * Immutable, versioned statutory filings copied from locked payroll runs.
 *
 * Amounts are copied from frozen payroll lines and never recalculated. Every
 * query filters by company explicitly; identity values are resolved only in
 * memory while the CSV bytes of an authorized export are built.
 */
class StatutoryFilingService
{
    private const VIEW_FORBIDDEN_MESSAGE = 'اجازهٔ مشاهدهٔ گزارش‌های حقوقی را ندارید.';

    private const EXPORT_FORBIDDEN_MESSAGE = 'اجازهٔ خروجی گزارش‌های حقوقی را ندارید.';

    private const KIND_MESSAGE = 'نوع گزارش حقوقی معتبر نیست.';

    private const RUN_NOT_LOCKED_MESSAGE = 'گزارش حقوقی فقط برای دورهٔ حقوق قفل‌شدهٔ همین شرکت قابل تولید است.';

    private const RUN_SUPERSEDED_MESSAGE = 'نسخهٔ جایگزین‌شدهٔ دورهٔ حقوق مبنای گزارش حقوقی نیست.';

    private const PERIOD_MESSAGE = 'دورهٔ کارکرد انتخاب‌شده با سال یا ماه گزارش هم‌خوانی ندارد.';

    private const VERSION_RACE_MESSAGE = 'نسخهٔ گزارش حقوقی هم‌زمان ثبت شد؛ دوباره تلاش کنید.';

    private const NO_MONTHLY_MESSAGE = 'برای گزارش سالانه حداقل یک گزارش مالیات ماهانه لازم است.';

    private const RECONCILE_MESSAGE = 'جمع گزارش سالانه با گزارش‌های ماهانه هم‌خوانی ندارد.';

    private const INTEGRITY_MESSAGE = 'رونوشت گزارش حقوقی با اثر انگشت خود هم‌خوانی ندارد؛ خروجی متوقف شد.';

    private const UNRESOLVED_ERRORS_MESSAGE = 'فایل حقوقی دارای خطای هویتی حل‌نشده است و قابل خروجی نیست.';

    /** Source rule-key prefixes; the amounts themselves come from frozen lines. */
    private const PREFIXES = [
        'insurance' => ['insurance.employee.', 'insurance.employer.'],
        'tax_monthly' => ['tax.'],
    ];

    /** Logical CSV columns in output order (ADR-035). */
    private const COLUMNS = [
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

    private const INSERT_CHUNK = 200;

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
        $this->assertActor($actor, (int) $company->id, 'filings.view', self::VIEW_FORBIDDEN_MESSAGE);

        if (! in_array($kind, StatutoryFiling::KINDS, true)) {
            $this->fail('kind', self::KIND_MESSAGE);
        }

        $columnMap = $this->normalizeColumnMap($columnMap, $kind);

        $attempt = fn (): StatutoryFiling => DB::transaction(
            fn (): StatutoryFiling => $this->generateVersion(
                $company, $run, $kind, $yearJalali, $monthJalali, $actor, $columnMap,
            ),
        );

        try {
            return $attempt();
        } catch (UniqueConstraintViolationException) {
            try {
                return $attempt();
            } catch (UniqueConstraintViolationException) {
                $this->fail('filing', self::VERSION_RACE_MESSAGE);
            }
        }
    }

    /**
     * @return array{filename: string, content: string, checksum: string, mime: string}
     */
    public function export(StatutoryFiling $filing, User $actor): array
    {
        $this->assertActor($actor, (int) $filing->company_id, 'filings.export', self::EXPORT_FORBIDDEN_MESSAGE);
        $this->assertIntegrity($filing);

        $filing = $this->persisted($filing);
        $lines = $this->linesFor($filing);
        $employees = $this->employees((int) $filing->company_id, $lines->pluck('employee_id'));

        // Identity is re-checked against the live employee file as well, so a
        // value removed after generation can never produce a blank CSV cell.
        if (
            $filing->error_count !== 0
            || $this->errorsFor($filing)->contains('severity', 'error')
            || $this->identityErrors($filing->kind, $lines->pluck('employee_id'), $employees) !== []
        ) {
            $this->fail('filing', self::UNRESOLVED_ERRORS_MESSAGE);
        }

        $content = $this->buildCsv($filing, $lines, $employees);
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
            'filename' => $this->csv->filename('filing-'.$filing->id.'-'.$filing->kind.'-v'.$filing->version),
            'content' => $content,
            'checksum' => $checksum,
            'mime' => 'text/csv; charset=UTF-8',
        ];
    }

    public function latest(Company $company, PayrollRun $run, string $kind): ?StatutoryFiling
    {
        return StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', (int) $company->id)
            ->where('payroll_run_id', (int) $run->id)
            ->where('kind', $kind)
            ->orderByDesc('version')
            ->first();
    }

    public function assertIntegrity(StatutoryFiling $filing): void
    {
        $stored = $this->persisted($filing);

        if ($stored === null) {
            $this->fail('filing', self::INTEGRITY_MESSAGE);
        }

        $checksum = $this->snapshotChecksum(
            $stored->only([
                'company_id', 'payroll_run_id', 'kind', 'year_jalali', 'month_jalali', 'version',
                'mapping_label', 'total_rial', 'line_count', 'employee_count', 'error_count',
            ]),
            $stored->column_map_json ?? [],
            $stored->source_filing_ids_json,
            $this->linesFor($stored)->map->getAttributes()->all(),
            $this->errorsFor($stored)->map->getAttributes()->all(),
        );

        if (! hash_equals((string) $stored->snapshot_checksum, $checksum)) {
            $this->fail('filing', self::INTEGRITY_MESSAGE);
        }
    }

    /**
     * @return Collection<int, StatutoryFilingLine>
     */
    public function linesFor(StatutoryFiling $filing): Collection
    {
        // Sorted in PHP: database collations must not influence the checksum.
        return StatutoryFilingLine::withoutGlobalScopes()
            ->where('company_id', (int) $filing->company_id)
            ->where('statutory_filing_id', (int) $filing->id)
            ->orderBy('id')
            ->get()
            ->toBase()
            ->sort(static fn (StatutoryFilingLine $a, StatutoryFilingLine $b): int => self::compareLines(
                $a->getAttributes(),
                $b->getAttributes(),
            ))
            ->values();
    }

    /**
     * @return Collection<int, FilingError>
     */
    public function errorsFor(StatutoryFiling $filing): Collection
    {
        return FilingError::withoutGlobalScopes()
            ->where('company_id', (int) $filing->company_id)
            ->where('statutory_filing_id', (int) $filing->id)
            ->orderBy('id')
            ->get()
            ->toBase()
            ->sort(static fn (FilingError $a, FilingError $b): int => self::compareErrors(
                $a->getAttributes(),
                $b->getAttributes(),
            ))
            ->values();
    }

    /**
     * @param  array<string, string>  $columnMap
     */
    private function generateVersion(
        Company $company,
        PayrollRun $run,
        string $kind,
        int $yearJalali,
        ?int $monthJalali,
        User $actor,
        array $columnMap,
    ): StatutoryFiling {
        $companyId = (int) $company->id;
        $run = $this->lockTerminalRun($companyId, $run);
        $period = $this->assertPeriod($companyId, $run, $kind, $yearJalali, $monthJalali);

        $sources = null;

        if ($kind === 'tax_annual') {
            $sources = $this->monthlySources($companyId, $yearJalali);
            $lines = $this->annualLines($sources);
        } else {
            $lines = $this->frozenLines($run, $period, self::PREFIXES[$kind]);
        }

        $employeeIds = collect($lines)->pluck('employee_id')->unique()->values();
        $errors = $this->identityErrors($kind, $employeeIds, $this->employees($companyId, $employeeIds));
        $sourceIds = $sources?->pluck('id')->map(static fn ($id): int => (int) $id)->sort()->values()->all();

        $header = [
            'company_id' => $companyId,
            'payroll_run_id' => (int) $run->id,
            'kind' => $kind,
            'year_jalali' => $yearJalali,
            'month_jalali' => $monthJalali,
            'version' => ($this->latest($company, $run, $kind)?->version ?? 0) + 1,
            'mapping_label' => StatutoryFiling::MAPPING_LABEL,
            'total_rial' => array_sum(array_column($lines, 'amount_rial')),
            'line_count' => count($lines),
            'employee_count' => $employeeIds->count(),
            'error_count' => count($errors),
        ];

        $filing = new StatutoryFiling([
            ...$header,
            'status' => 'generated',
            'column_map_json' => $columnMap,
            'source_filing_ids_json' => $sourceIds,
            'generated_by' => $actor->id,
            'generated_at' => now(),
        ]);
        $filing->forceFill([
            'snapshot_checksum' => $this->snapshotChecksum($header, $columnMap, $sourceIds, $lines, $errors),
        ]);
        $filing->save();

        $this->insertChildren(StatutoryFilingLine::class, $filing, $lines);
        $this->insertChildren(FilingError::class, $filing, $errors);

        AuditLog::record(
            'filing.generated',
            StatutoryFiling::class,
            (int) $filing->id,
            $companyId,
            null,
            [
                'filing_id' => (int) $filing->id,
                'run_id' => (int) $run->id,
                'kind' => $kind,
                'year_jalali' => $yearJalali,
                'month_jalali' => $monthJalali,
                'version' => $header['version'],
                'line_count' => $header['line_count'],
                'employee_count' => $header['employee_count'],
                'error_count' => $header['error_count'],
                'total_rial' => $header['total_rial'],
            ],
        );

        if ($sources !== null) {
            $this->reconcileAnnual($filing, $sources, $lines);
        }

        return $filing;
    }

    private function lockTerminalRun(int $companyId, PayrollRun $run): PayrollRun
    {
        /** @var PayrollRun|null $locked */
        $locked = PayrollRun::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereKey($run->id)
            ->lockForUpdate()
            ->first();

        if ($locked === null || $locked->status !== 'locked') {
            $this->fail('run', self::RUN_NOT_LOCKED_MESSAGE);
        }

        if ($locked->superseded_by_run_id !== null) {
            $this->fail('run', self::RUN_SUPERSEDED_MESSAGE);
        }

        return $locked;
    }

    private function assertPeriod(
        int $companyId,
        PayrollRun $run,
        string $kind,
        int $yearJalali,
        ?int $monthJalali,
    ): PayPeriod {
        /** @var PayPeriod|null $period */
        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->whereKey($run->pay_period_id)
            ->first();

        $matches = $period !== null
            && $period->year_jalali === $yearJalali
            && ($kind === 'tax_annual' ? $monthJalali === null : $period->month_jalali === $monthJalali);

        if (! $matches) {
            $this->fail('period', self::PERIOD_MESSAGE);
        }

        return $period;
    }

    /**
     * Copy matching frozen payroll lines verbatim, one filing line per source.
     *
     * @param  list<string>  $prefixes
     * @return list<array<string, mixed>>
     */
    private function frozenLines(PayrollRun $run, PayPeriod $period, array $prefixes): array
    {
        $items = PayrollItem::withoutGlobalScopes()
            ->where('payroll_run_id', (int) $run->id)
            ->get()
            ->keyBy('id');

        $lines = PayrollItemLine::withoutGlobalScopes()
            ->whereIn(
                'payroll_item_id',
                PayrollItem::withoutGlobalScopes()->where('payroll_run_id', (int) $run->id)->select('id'),
            )
            ->orderBy('id')
            ->get()
            ->filter(static fn (PayrollItemLine $line): bool => Str::startsWith($line->rule_key, $prefixes))
            ->map(static function (PayrollItemLine $line) use ($items, $period): array {
                $item = $items[$line->payroll_item_id];

                return [
                    'employee_id' => (int) $item->employee_id,
                    'month_jalali' => $period->month_jalali,
                    'rule_key' => $line->rule_key,
                    'category' => $line->category,
                    'amount_rial' => $line->amount_rial,
                    'payroll_item_id' => (int) $item->id,
                    'payroll_item_line_id' => (int) $line->id,
                    'item_checksum' => $item->checksum,
                ];
            })
            ->values()
            ->all();

        usort($lines, self::compareLines(...));

        return $lines;
    }

    /**
     * Latest monthly tax filing of every month whose run is still terminal.
     *
     * @return Collection<int, StatutoryFiling> keyed by Jalali month
     */
    private function monthlySources(int $companyId, int $yearJalali): Collection
    {
        $sources = StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('kind', 'tax_monthly')
            ->where('year_jalali', $yearJalali)
            ->whereBetween('month_jalali', [1, 12])
            ->whereIn(
                'payroll_run_id',
                PayrollRun::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('status', 'locked')
                    ->whereNull('superseded_by_run_id')
                    ->select('id'),
            )
            ->orderBy('month_jalali')
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->get()
            ->toBase()
            ->unique('month_jalali')
            ->keyBy('month_jalali');

        if ($sources->isEmpty()) {
            $this->fail('filing', self::NO_MONTHLY_MESSAGE);
        }

        return $sources;
    }

    /**
     * @param  Collection<int, StatutoryFiling>  $sources
     * @return list<array<string, mixed>>
     */
    private function annualLines(Collection $sources): array
    {
        $groups = [];

        foreach ($sources as $month => $source) {
            foreach ($this->linesFor($source) as $line) {
                $key = implode('|', [$month, $line->employee_id, $line->category, $line->rule_key]);
                $groups[$key] ??= [
                    'employee_id' => (int) $line->employee_id,
                    'month_jalali' => (int) $month,
                    'rule_key' => $line->rule_key,
                    'category' => $line->category,
                    'amount_rial' => 0,
                    'payroll_item_id' => null,
                    'payroll_item_line_id' => null,
                    'item_checksum' => null,
                ];
                $groups[$key]['amount_rial'] += $line->amount_rial;
            }
        }

        $lines = array_values($groups);
        usort($lines, self::compareLines(...));

        return $lines;
    }

    /**
     * @param  Collection<int, StatutoryFiling>  $sources
     * @param  list<array<string, mixed>>  $lines
     */
    private function reconcileAnnual(StatutoryFiling $filing, Collection $sources, array $lines): void
    {
        $monthlyTotal = 0;
        $byMonth = collect($lines)->groupBy('month_jalali');

        foreach ($sources as $month => $source) {
            $monthlyTotal += $source->total_rial;

            if ((int) $byMonth->get($month, collect())->sum('amount_rial') !== $source->total_rial) {
                $this->fail('filing', self::RECONCILE_MESSAGE);
            }
        }

        if ($filing->total_rial !== $monthlyTotal) {
            $this->fail('filing', self::RECONCILE_MESSAGE);
        }

        // Totals can agree while a source row was altered; fail closed on that too.
        $sources->each(fn (StatutoryFiling $source) => $this->assertIntegrity($source));

        AuditLog::record(
            'tax_filing.annual_reconciled',
            StatutoryFiling::class,
            (int) $filing->id,
            (int) $filing->company_id,
            null,
            [
                'filing_id' => (int) $filing->id,
                'run_id' => (int) $filing->payroll_run_id,
                'year_jalali' => $filing->year_jalali,
                'source_filing_ids' => $filing->source_filing_ids_json,
                'monthly_total_rial' => $monthlyTotal,
                'annual_total_rial' => $filing->total_rial,
            ],
        );
    }

    /**
     * @param  Collection<int, mixed>  $employeeIds
     * @return Collection<int, Employee> keyed by employee id
     */
    private function employees(int $companyId, Collection $employeeIds): Collection
    {
        return $employeeIds->unique()->values()->chunk(self::INSERT_CHUNK)
            ->flatMap(static fn (Collection $ids) => Employee::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->whereIn('id', $ids->all())
                ->get())
            ->keyBy('id');
    }

    /**
     * Identity findings without any identity value in them. An employee that
     * cannot be resolved inside the company fails every check.
     *
     * @param  Collection<int, mixed>  $employeeIds
     * @param  Collection<int, Employee>  $employees
     * @return list<array<string, mixed>>
     */
    private function identityErrors(string $kind, Collection $employeeIds, Collection $employees): array
    {
        $errors = [];

        foreach ($employeeIds->unique() as $employeeId) {
            $employee = $employees->get((int) $employeeId);

            $checks = [
                ['employee_no', 'missing_employee_no', $employee?->employee_no, 'شمارهٔ کارمند برای خروجی هویتی ثبت نشده است.'],
                ['full_name', 'missing_name', $employee?->full_name, 'نام کارمند برای خروجی هویتی ثبت نشده است.'],
                ['national_id', 'missing_national_id', $employee?->national_id_encrypted, 'کد ملی کارمند برای خروجی هویتی در دسترس نیست.'],
            ];

            if ($kind === 'insurance') {
                $checks[] = ['insurance_number', 'missing_insurance_number', $employee?->insurance_number, 'شمارهٔ بیمهٔ کارمند ثبت نشده است.'];
            }

            foreach ($checks as [$field, $code, $value, $message]) {
                if (trim((string) $value) === '') {
                    $errors[] = [
                        'employee_id' => (int) $employeeId,
                        'code' => 'identity.'.$code,
                        'severity' => 'error',
                        'field' => $field,
                        'message_fa' => $message,
                    ];
                }
            }
        }

        usort($errors, self::compareErrors(...));

        return $errors;
    }

    /**
     * @param  Collection<int, StatutoryFilingLine>  $lines
     * @param  Collection<int, Employee>  $employees
     */
    private function buildCsv(StatutoryFiling $filing, Collection $lines, Collection $employees): string
    {
        $columns = self::columnsFor($filing->kind);
        $map = $filing->column_map_json ?? [];

        // Decrypt once per employee, not once per line.
        $identities = $employees->map(static fn (Employee $employee): array => [
            'employee_no' => (string) $employee->employee_no,
            'employee_name' => $employee->full_name,
            'national_id' => $employee->full_national_id,
            'insurance_number' => $employee->insurance_number,
        ]);

        $rows = $lines->map(static function (StatutoryFilingLine $line) use ($filing, $columns, $identities): array {
            $values = $identities[$line->employee_id] + [
                'month_jalali' => $line->month_jalali ?? $filing->month_jalali,
                'rule_key' => $line->rule_key,
                'category' => $line->category,
                'amount_rial' => $line->amount_rial,
                'mapping_label' => $filing->mapping_label,
            ];

            return array_map(static fn (string $column): mixed => $values[$column], $columns);
        })->all();

        return $this->csv->write(
            array_map(static fn (string $column): string => $map[$column] ?? $column, $columns),
            $rows,
        );
    }

    /**
     * @return list<string>
     */
    private static function columnsFor(string $kind): array
    {
        return $kind === 'insurance'
            ? self::COLUMNS
            : array_values(array_diff(self::COLUMNS, ['insurance_number']));
    }

    /**
     * @param  array<int|string, mixed>  $columnMap
     * @return array<string, string>
     */
    private function normalizeColumnMap(array $columnMap, string $kind): array
    {
        foreach ($columnMap as $key => $title) {
            if (! in_array($key, self::columnsFor($kind), true)) {
                $this->fail('column_map', "کلید نگاشت ستون «{$key}» مجاز نیست.");
            }

            if (! is_string($title)) {
                $this->fail('column_map', 'عنوان ستون نگاشت معتبر نیست.');
            }

            if (mb_strlen($title) > 64) {
                $this->fail('column_map', 'عنوان ستون نگاشت حداکثر ۶۴ نویسه است.');
            }
        }

        ksort($columnMap, SORT_STRING);

        return $columnMap;
    }

    private function persisted(StatutoryFiling $filing): ?StatutoryFiling
    {
        return StatutoryFiling::withoutGlobalScopes()
            ->where('company_id', (int) $filing->company_id)
            ->whereKey($filing->getKey())
            ->first();
    }

    /**
     * @param  class-string<StatutoryFilingLine|FilingError>  $model
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertChildren(string $model, StatutoryFiling $filing, array $rows): void
    {
        $now = now();
        $shared = [
            'statutory_filing_id' => (int) $filing->id,
            'company_id' => (int) $filing->company_id,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        foreach (array_chunk($rows, self::INSERT_CHUNK) as $chunk) {
            $model::query()->insert(array_map(static fn (array $row): array => $row + $shared, $chunk));
        }
    }

    /**
     * @param  array<string, mixed>  $header
     * @param  array<string, string>  $columnMap
     * @param  list<int>|null  $sourceIds
     * @param  list<array<string, mixed>>  $lines
     * @param  list<array<string, mixed>>  $errors
     */
    private function snapshotChecksum(
        array $header,
        array $columnMap,
        ?array $sourceIds,
        array $lines,
        array $errors,
    ): string {
        $int = static fn (mixed $value): ?int => $value === null ? null : (int) $value;

        $payload = [
            ...$header,
            'company_id' => (int) $header['company_id'],
            'payroll_run_id' => (int) $header['payroll_run_id'],
            'column_map' => $columnMap,
            'source_filing_ids' => $sourceIds,
            'snapshot_lines' => array_map(static fn (array $line): array => [
                'employee_id' => (int) $line['employee_id'],
                'month_jalali' => $int($line['month_jalali']),
                'rule_key' => $line['rule_key'],
                'category' => $line['category'],
                'amount_rial' => (int) $line['amount_rial'],
                'payroll_item_line_id' => $int($line['payroll_item_line_id']),
                'item_checksum' => $line['item_checksum'],
            ], $lines),
            'errors' => array_map(static fn (array $error): array => [
                'employee_id' => $int($error['employee_id']),
                'code' => $error['code'],
                'severity' => $error['severity'],
                'field' => $error['field'],
                'message_fa' => $error['message_fa'],
            ], $errors),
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
            ksort($value, SORT_STRING);
        }

        return array_map(self::canonicalize(...), $value);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private static function compareLines(array $a, array $b): int
    {
        return [(int) $a['employee_id'], (int) $a['month_jalali']] <=> [(int) $b['employee_id'], (int) $b['month_jalali']]
            ?: strcmp($a['rule_key'], $b['rule_key'])
            ?: strcmp($a['category'], $b['category']);
    }

    /**
     * @param  array<string, mixed>  $a
     * @param  array<string, mixed>  $b
     */
    private static function compareErrors(array $a, array $b): int
    {
        return strcmp($a['code'], $b['code'])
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

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
