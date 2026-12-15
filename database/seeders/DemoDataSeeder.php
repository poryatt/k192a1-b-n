<?php

namespace Database\Seeders;

use App\Models\AllowanceType;
use App\Models\AttendanceImportBatch;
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
use App\Models\User;
use App\Services\Time\AttendanceImportService;
use App\Support\Jalali;
use App\Support\NationalId;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

/**
 * Synthetic demonstration data. Never use in a real payroll environment.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->firstOrCreate(
            ['national_id' => '10101010101'],
            [
                'name' => 'شرکت نمونهٔ آفتاب',
                'registration_no' => '12345',
                'insurance_no' => '99887766',
                'tax_no' => '44556677',
                'status' => 'active',
            ],
        );

        $headOffice = Branch::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'BR-001'],
            ['name' => 'دفتر مرکزی', 'address' => 'تهران، خیابان نمونه'],
        );

        $factory = Branch::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'BR-002'],
            ['name' => 'کارگاه نمونه', 'address' => 'کرج، شهرک صنعتی'],
        );

        $finance = Department::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'مالی و اداری', 'parent_id' => null],
            ['branch_id' => $headOffice->id],
        );

        $operations = Department::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'عملیات', 'parent_id' => null],
            ['branch_id' => $factory->id],
        );

        $accountant = Position::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'POS-001'],
            ['title' => 'حسابدار'],
        );

        $clerk = Position::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'POS-002'],
            ['title' => 'کارشناس اداری'],
        );

        $operator = Position::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'POS-003'],
            ['title' => 'اپراتور تولید'],
        );

        $employees = [
            ['EMP-1001', 'سارا', 'احمدی', '001234567', $finance->id, $accountant->id, $headOffice->id, 'active'],
            ['EMP-1002', 'رضا', 'کریمی', '001234568', $operations->id, $operator->id, $factory->id, 'active'],
            ['EMP-1003', 'مینا', 'رضایی', '001234569', $finance->id, $clerk->id, $headOffice->id, 'active'],
            ['EMP-1004', 'علی', 'موسوی', '001234570', $operations->id, $operator->id, $factory->id, 'suspended'],
            ['EMP-1005', 'نگار', 'حسینی', '001234571', $finance->id, $clerk->id, $headOffice->id, 'active'],
            ['EMP-1006', 'حسن', 'نوری', '001234572', $operations->id, $operator->id, $factory->id, 'terminated'],
        ];

        foreach ($employees as [$no, $first, $last, $nationalIdSeed, $departmentId, $positionId, $branchId, $status]) {
            $nationalId = NationalId::withCheckDigit($nationalIdSeed);
            $employee = Employee::query()->firstOrCreate(
                ['company_id' => $company->id, 'employee_no' => $no],
                [
                    'first_name' => $first,
                    'last_name' => $last,
                    'national_id_encrypted' => Crypt::encryptString($nationalId),
                    'national_id_hash' => Employee::hashNationalId($nationalId),
                    'national_id_last4' => substr($nationalId, -4),
                    'insurance_number' => '20'.substr($nationalId, -6),
                    'hire_date' => '2023-04-01',
                    'status' => $status,
                    'branch_id' => $branchId,
                    'department_id' => $departmentId,
                    'position_id' => $positionId,
                ],
            );
        }

        $owner = User::query()->firstOrCreate(
            ['email' => 'owner@kabin.test'],
            ['company_id' => $company->id, 'name' => 'مدیر نمونه', 'password' => 'Demo!1405', 'status' => 'active'],
        );
        $owner->syncRoles(['owner']);

        $hr = User::query()->firstOrCreate(
            ['email' => 'hr@kabin.test'],
            ['company_id' => $company->id, 'name' => 'کارشناس منابع انسانی', 'password' => 'Demo!1405', 'status' => 'active'],
        );
        $hr->syncRoles(['hr']);

        $accountantUser = User::query()->firstOrCreate(
            ['email' => 'accountant@kabin.test'],
            ['company_id' => $company->id, 'name' => 'حسابدار نمونه', 'password' => 'Demo!1405', 'status' => 'active'],
        );
        $accountantUser->syncRoles(['accountant']);

        // Synthetic contracts and allowance values. These are deliberately made-up
        // numbers for the prototype and are not any legal rate, threshold or amount.
        $housingType = AllowanceType::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'SYN-HOUSING', 'effective_from' => '2023-01-01'],
            [
                'name' => 'کمک‌هزینهٔ مسکن (نمونه)',
                'calc_type' => 'fixed',
                'taxable' => false,
                'insurable' => false,
                'effective_to' => null,
                'source_note' => 'دادهٔ ساختگی نمونه — هیچ مقدار قانونی نیست',
            ],
        );

        $hardshipType = AllowanceType::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'SYN-HARDSHIP', 'effective_from' => '2023-01-01'],
            [
                'name' => 'فوق‌العادهٔ سختی کار (نمونه)',
                'calc_type' => 'percent',
                'taxable' => false,
                'insurable' => false,
                'effective_to' => null,
                'source_note' => 'دادهٔ ساختگی نمونه — هیچ مقدار قانونی نیست',
            ],
        );

        $contractSeeds = [
            ['EMP-1001', 'CT-1405-001', 'permanent', '2023-04-01', null, 150_000_000, 'active'],
            ['EMP-1002', 'CT-1405-002', 'fixed_term', '2024-01-01', '2025-12-31', 120_000_000, 'active'],
            ['EMP-1003', 'CT-1405-003', 'permanent', '2023-04-01', null, 110_000_000, 'active'],
            ['EMP-1004', 'CT-1405-004', 'permanent', '2023-04-01', null, 100_000_000, 'active'],
            ['EMP-1005', 'CT-1405-005', 'permanent', '2024-01-01', null, 130_000_000, 'active'],
            ['EMP-1006', 'CT-1405-006', 'fixed_term', '2023-04-01', '2024-03-31', 95_000_000, 'ended'],
        ];

        $contracts = [];

        foreach ($contractSeeds as [$employeeNo, $contractNo, $type, $start, $end, $base, $status]) {
            $employee = Employee::query()
                ->where('company_id', $company->id)
                ->where('employee_no', $employeeNo)
                ->firstOrFail();

            $contracts[$employeeNo] = Contract::query()->firstOrCreate(
                ['company_id' => $company->id, 'contract_no' => $contractNo],
                [
                    'employee_id' => $employee->id,
                    'type' => $type,
                    'start_date' => $start,
                    'end_date' => $end,
                    'base_salary_rial' => $base,
                    'status' => $status,
                    'signed_at' => $start,
                ],
            );
        }

        $mainContract = $contracts['EMP-1001'];

        ContractAllowance::query()->firstOrCreate(
            [
                'contract_id' => $mainContract->id,
                'allowance_type_id' => $housingType->id,
                'effective_from' => '2024-01-01',
            ],
            [
                'company_id' => $company->id,
                'amount_rial' => 20_000_000,
                'percent' => null,
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی نمونه — بند ۴ قرارداد نمونه',
            ],
        );

        ContractAllowance::query()->firstOrCreate(
            [
                'contract_id' => $mainContract->id,
                'allowance_type_id' => $hardshipType->id,
                'effective_from' => '2024-01-01',
            ],
            [
                'company_id' => $company->id,
                'amount_rial' => null,
                'percent' => 5,
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی نمونه — مصوبهٔ فرضی داخلی',
            ],
        );

        SalaryChange::query()->firstOrCreate(
            ['contract_id' => $mainContract->id, 'effective_date' => '2025-01-01'],
            [
                'company_id' => $company->id,
                'employee_id' => $mainContract->employee_id,
                'old_base_rial' => 150_000_000,
                'new_base_rial' => 180_000_000,
                'reason' => 'افزایش دوره‌ای نمونه (ساختگی)',
                'approved_by' => $owner->id,
                'approved_at' => now(),
            ],
        );

        // Synthetic attendance for a completed month. Times and days are made up
        // demo values, not a real shift calendar and not a legal rule.
        $attendancePeriod = PayPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'year_jalali' => 1405, 'month_jalali' => 8],
            [
                'start_date' => Jalali::monthBounds(1405, 8)[0],
                'end_date' => Jalali::monthBounds(1405, 8)[1],
                'status' => 'open',
            ],
        );

        if (AttendanceImportBatch::query()->where('pay_period_id', $attendancePeriod->id)->doesntExist()) {
            $activeEmployees = Employee::query()
                ->where('company_id', $company->id)
                ->where('status', 'active')
                ->orderBy('employee_no')
                ->get(['employee_no']);

            $rows = ['employee_no,work_date,check_in,check_out'];

            foreach ($activeEmployees as $employee) {
                for ($day = 1; $day <= 10; $day++) {
                    $rows[] = sprintf('%s,1405/08/%02d,08:00,17:00', $employee->employee_no, $day);
                }
            }

            app(AttendanceImportService::class)->importContents(
                $attendancePeriod,
                implode("\n", $rows)."\n",
                'demo-attendance-1405-08.csv',
                $owner,
            );
        }

        AuditLog::query()->firstOrCreate(
            ['company_id' => $company->id, 'action' => 'system.seeded', 'entity_type' => Company::class, 'entity_id' => $company->id],
            ['user_id' => null, 'reason' => 'دادهٔ ساختگی نمونه'],
        );
    }
}
