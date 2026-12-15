<?php

namespace Database\Seeders;

use App\Models\AllowanceType;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\Position;
use App\Models\SalaryChange;
use App\Support\Jalali;
use App\Support\NationalId;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Synthetic performance dataset for the report's upper ICP boundary (250 employees).
 *
 * Every value here is deliberately arbitrary and made up for local timing work.
 * Nothing in this file is a legal rate, threshold, allowance amount or shift
 * rule, and the class must never be used as payroll input in production.
 *
 * The company is keyed by a reserved synthetic national ID. Re-running replaces
 * that company's synthetic rows (employees, contracts, allowances, attendance)
 * instead of duplicating them; the company row itself is kept so its ID stays
 * stable for repeated measurements.
 */
class PerformanceSeeder extends Seeder
{
    public const COMPANY_NATIONAL_ID = '99999999999';

    public const EMPLOYEE_COUNT = 250;

    public const PERIOD_YEAR_JALALI = 1405;

    public const PERIOD_MONTH_JALALI = 9;

    private const BRANCH_COUNT = 3;

    private const DEPARTMENT_COUNT = 6;

    private const POSITION_COUNT = 12;

    /** @var list<string> */
    private const FIRST_NAMES = [
        'سارا', 'رضا', 'مینا', 'علی', 'نگار', 'حسن', 'مریم', 'احمد', 'زهرا', 'محمد',
        'فاطمه', 'امیر', 'نرگس', 'کامران', 'الهام', 'بهرام', 'شیرین', 'داریوش', 'پریسا', 'سعید',
    ];

    /** @var list<string> */
    private const LAST_NAMES = [
        'احمدی', 'کریمی', 'رضایی', 'موسوی', 'حسینی', 'نوری', 'محمدی', 'صادقی', 'جعفری', 'قاسمی',
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException(
                'PerformanceSeeder is synthetic local data and refuses to run outside local/testing.'
            );
        }

        $startedAt = microtime(true);

        $company = Company::query()->firstOrCreate(
            ['national_id' => self::COMPANY_NATIONAL_ID],
            [
                'name' => 'شرکت آزمون کارایی ۲۵۰ نفر',
                'registration_no' => 'PERF-REG-0001',
                'insurance_no' => 'PERF-INS-0001',
                'tax_no' => 'PERF-TAX-0001',
                'timezone' => 'Asia/Tehran',
                'status' => 'active',
            ],
        );

        $this->purgeSyntheticRows($company);

        $branches = $this->seedBranches($company);
        $departments = $this->seedDepartments($company, $branches);
        $positions = $this->seedPositions($company);
        $employees = $this->seedEmployees($company, $branches, $departments, $positions);
        $contracts = $this->seedContracts($company, $employees);
        $this->seedAllowances($company, $contracts);

        $period = $this->seedAttendancePeriod($company);
        $this->seedAttendance($period, $employees);

        $elapsed = microtime(true) - $startedAt;

        $this->reportCounts($company, $period, $elapsed);
    }

    private function purgeSyntheticRows(Company $company): void
    {
        $companyId = $company->id;

        // Attendance rows first: punches restrict their import batch, days
        // restrict their employee, and batches restrict the pay period.
        AttendanceDay::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        AttendancePunch::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        AttendanceImportBatch::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        PayPeriod::withoutGlobalScopes()->where('company_id', $companyId)->delete();

        SalaryChange::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        ContractAllowance::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        Contract::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        Employee::withoutGlobalScopes()->where('company_id', $companyId)->delete();

        AllowanceType::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        Position::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        Department::withoutGlobalScopes()->where('company_id', $companyId)->delete();
        Branch::withoutGlobalScopes()->where('company_id', $companyId)->delete();
    }

    /** @return list<Branch> */
    private function seedBranches(Company $company): array
    {
        $branches = [];

        for ($index = 1; $index <= self::BRANCH_COUNT; $index++) {
            $branches[] = Branch::query()->create([
                'company_id' => $company->id,
                'name' => "شعبهٔ آزمون {$index}",
                'code' => sprintf('PERF-BR-%02d', $index),
                'address' => "نشانی ساختگی شعبهٔ {$index} — فقط برای آزمون کارایی",
            ]);
        }

        return $branches;
    }

    /**
     * @param  list<Branch>  $branches
     * @return list<Department>
     */
    private function seedDepartments(Company $company, array $branches): array
    {
        $departments = [];

        for ($index = 1; $index <= self::DEPARTMENT_COUNT; $index++) {
            $branch = $branches[($index - 1) % count($branches)];

            $departments[] = Department::query()->create([
                'company_id' => $company->id,
                'branch_id' => $branch->id,
                'name' => "واحد آزمون {$index}",
                'parent_id' => null,
            ]);
        }

        return $departments;
    }

    /** @return list<Position> */
    private function seedPositions(Company $company): array
    {
        $positions = [];

        for ($index = 1; $index <= self::POSITION_COUNT; $index++) {
            $positions[] = Position::query()->create([
                'company_id' => $company->id,
                'code' => sprintf('PERF-POS-%02d', $index),
                'title' => "عنوان شغلی آزمون {$index}",
            ]);
        }

        return $positions;
    }

    /**
     * @param  list<Branch>  $branches
     * @param  list<Department>  $departments
     * @param  list<Position>  $positions
     * @return list<Employee>
     */
    private function seedEmployees(Company $company, array $branches, array $departments, array $positions): array
    {
        $employees = [];

        for ($index = 1; $index <= self::EMPLOYEE_COUNT; $index++) {
            $employeeNo = sprintf('PERF-%04d', $index);
            $nationalId = NationalId::withCheckDigit(sprintf('9%08d', $index));

            $employee = new Employee([
                'company_id' => $company->id,
                'employee_no' => $employeeNo,
                'first_name' => 'آزمون '.self::FIRST_NAMES[($index - 1) % count(self::FIRST_NAMES)],
                'last_name' => self::LAST_NAMES[($index - 1) % count(self::LAST_NAMES)].' '.$index,
                'insurance_number' => sprintf('30%06d', $index),
                'birth_date' => Carbon::parse('1990-01-01')->addDays($index % 3000)->toDateString(),
                'hire_date' => Carbon::parse('2024-01-01')->addMonths($index % 12)->toDateString(),
                'status' => 'active',
                'branch_id' => $branches[($index - 1) % count($branches)]->id,
                'department_id' => $departments[($index - 1) % count($departments)]->id,
                'position_id' => $positions[($index - 1) % count($positions)]->id,
            ]);

            // National ID fields are intentionally not mass assignable.
            $employee->setNationalId($nationalId);
            $employee->save();

            $employees[] = $employee;
        }

        return $employees;
    }

    /**
     * @param  list<Employee>  $employees
     * @return list<Contract>
     */
    private function seedContracts(Company $company, array $employees): array
    {
        $contracts = [];

        foreach ($employees as $index => $employee) {
            $number = $index + 1;

            $contract = Contract::query()->create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_no' => sprintf('PERF-CT-%04d', $number),
                'type' => $number % 3 === 0 ? 'fixed_term' : 'permanent',
                // Arbitrary round amounts for timing only; not a legal wage.
                'base_salary_rial' => 70_000_000 + ($number % 10) * 5_000_000,
                'status' => 'active',
                'start_date' => $employee->hire_date->toDateString(),
                'end_date' => null,
                'signed_at' => $employee->hire_date->toDateString(),
            ]);

            $contracts[] = $contract;

            SalaryChange::query()->create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_id' => $contract->id,
                'old_base_rial' => $contract->base_salary_rial - 2_000_000,
                'new_base_rial' => $contract->base_salary_rial,
                'effective_date' => '2025-01-01',
                'reason' => 'تغییر مزد ساختگی برای آزمون کارایی',
                'approved_by' => null,
                'approved_at' => now(),
            ]);
        }

        return $contracts;
    }

    /**
     * @param  list<Contract>  $contracts
     */
    private function seedAllowances(Company $company, array $contracts): void
    {
        // Clearly synthetic allowance types; names and amounts are arbitrary.
        $housing = AllowanceType::query()->create([
            'company_id' => $company->id,
            'code' => 'PERF-SYN-HOUSING',
            'name' => 'کمک‌هزینهٔ مسکن ساختگی (آزمون)',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source_note' => 'مقدار ساختگی برای آزمون کارایی — هیچ ارزش قانونی ندارد',
        ]);

        $duty = AllowanceType::query()->create([
            'company_id' => $company->id,
            'code' => 'PERF-SYN-DUTY',
            'name' => 'فوق‌العادهٔ ساختگی (آزمون)',
            'calc_type' => 'percent',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source_note' => 'درصد ساختگی برای آزمون کارایی — هیچ ارزش قانونی ندارد',
        ]);

        foreach ($contracts as $index => $contract) {
            ContractAllowance::query()->create([
                'company_id' => $company->id,
                'contract_id' => $contract->id,
                'allowance_type_id' => $housing->id,
                'amount_rial' => 8_000_000 + ($index % 4) * 1_000_000,
                'percent' => null,
                'effective_from' => '2025-01-01',
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی آزمون کارایی',
            ]);

            ContractAllowance::query()->create([
                'company_id' => $company->id,
                'contract_id' => $contract->id,
                'allowance_type_id' => $duty->id,
                'amount_rial' => null,
                'percent' => 4.5,
                'effective_from' => '2025-01-01',
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی آزمون کارایی',
            ]);
        }
    }

    private function seedAttendancePeriod(Company $company): PayPeriod
    {
        [$startDate, $endDate] = Jalali::monthBounds(self::PERIOD_YEAR_JALALI, self::PERIOD_MONTH_JALALI);

        return PayPeriod::query()->create([
            'company_id' => $company->id,
            'year_jalali' => self::PERIOD_YEAR_JALALI,
            'month_jalali' => self::PERIOD_MONTH_JALALI,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => 'open',
        ]);
    }

    /**
     * Writes the one-month, two-punch-per-day dataset in bulk.
     *
     * The import service is the authoritative path, but rebuilding 7,500
     * derived days one row at a time makes a 250-employee seed take minutes.
     * This method therefore writes the same row shapes (same source hashes,
     * UTC punches, import batches and audit entries) directly. The real import
     * path is measured separately by W0-E-03.
     *
     * @param  list<Employee>  $employees
     */
    private function seedAttendance(PayPeriod $period, array $employees): void
    {
        $company = Company::query()->findOrFail($period->company_id);
        $timezone = $company->timezone ?: 'Asia/Tehran';
        $now = now()->toDateTimeString();
        $periodStart = CarbonImmutable::parse($period->start_date->toDateString());

        // Two half-month files: 250 employees x 15 days = 3,750 rows each.
        foreach ([[1, 15], [16, 30]] as $partIndex => [$fromDay, $toDay]) {
            $rowCount = count($employees) * ($toDay - $fromDay + 1);

            $batch = AttendanceImportBatch::query()->create([
                'company_id' => $period->company_id,
                'pay_period_id' => $period->id,
                'imported_by' => null,
                'original_name' => sprintf('perf-attendance-1405-09-part%d.csv', $partIndex + 1),
                'file_hash' => hash('sha256', sprintf(
                    'performance-seeder|%d|%d|%d',
                    $period->company_id,
                    $period->id,
                    $partIndex + 1,
                )),
                'total_rows' => $rowCount,
                'accepted_rows' => $rowCount,
                'rejected_rows' => 0,
                'pending_rows' => 0,
                'errors_json' => [],
            ]);

            $punches = [];
            $days = [];
            $line = 1;

            foreach ($employees as $index => $employee) {
                $offset = $index % 30;

                for ($day = $fromDay; $day <= $toDay; $day++) {
                    $line++;

                    $workDate = $periodStart->addDays($day - 1)->toDateString();
                    $checkIn = sprintf('08:%02d', $offset);
                    $checkOut = sprintf('17:%02d', $offset);
                    $checkInUtc = $this->localToUtc($workDate, $checkIn, $timezone);
                    $checkOutUtc = $this->localToUtc($workDate, $checkOut, $timezone);

                    foreach (['in' => [$checkIn, $checkInUtc], 'out' => [$checkOut, $checkOutUtc]] as $direction => [$time, $utc]) {
                        $punches[] = [
                            'company_id' => $period->company_id,
                            'attendance_import_batch_id' => $batch->id,
                            'employee_id' => $employee->id,
                            'employee_no_raw' => $employee->employee_no,
                            'work_date' => $workDate,
                            'punch_at' => $utc,
                            'direction' => $direction,
                            'source_hash' => hash('sha256', implode('|', [
                                (string) $period->company_id,
                                mb_strtolower($employee->employee_no),
                                $workDate,
                                $time,
                                $direction,
                            ])),
                            'status' => 'accepted',
                            'row_number' => $line,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    $days[] = [
                        'company_id' => $period->company_id,
                        'employee_id' => $employee->id,
                        'work_date' => $workDate,
                        'first_in_at' => $checkInUtc,
                        'last_out_at' => $checkOutUtc,
                        'punch_count' => 2,
                        'status' => 'complete',
                        'attendance_day_correction_id' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            $this->insertChunks('attendance_punches', $punches);
            $this->insertChunks('attendance_days', $days);

            AuditLog::record(
                action: 'attendance.imported',
                entityType: AttendanceImportBatch::class,
                entityId: $batch->id,
                companyId: $period->company_id,
                after: [
                    'pay_period_id' => $period->id,
                    'original_name' => $batch->original_name,
                    'total_rows' => $rowCount,
                    'accepted_rows' => $rowCount,
                    'rejected_rows' => 0,
                    'pending_rows' => 0,
                ],
            );
        }
    }

    private function localToUtc(string $date, string $time, string $timezone): string
    {
        return CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, $timezone)
            ->utc()
            ->format('Y-m-d H:i:s');
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    private function insertChunks(string $table, array $rows): void
    {
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function reportCounts(Company $company, PayPeriod $period, float $elapsed): void
    {
        $counts = [
            'companies' => 1,
            'branches' => Branch::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'departments' => Department::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'positions' => Position::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'employees' => Employee::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'contracts' => Contract::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'contract_allowances' => ContractAllowance::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'salary_changes' => SalaryChange::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'allowance_types' => AllowanceType::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'pay_periods' => 1,
            'attendance_import_batches' => AttendanceImportBatch::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'attendance_punches' => AttendancePunch::withoutGlobalScopes()->where('company_id', $company->id)->count(),
            'attendance_days' => AttendanceDay::withoutGlobalScopes()->where('company_id', $company->id)->count(),
        ];

        $this->command?->info(sprintf(
            'PerformanceSeeder: company #%d national_id=%s period=%s (%s..%s)',
            $company->id,
            self::COMPANY_NATIONAL_ID,
            $period->label(),
            $period->start_date->toDateString(),
            $period->end_date->toDateString(),
        ));

        foreach ($counts as $table => $count) {
            $this->command?->info(sprintf('  %-26s %s', $table.':', number_format($count)));
        }

        $this->command?->info(sprintf('  %-26s %.2f s', 'elapsed:', $elapsed));
    }
}
