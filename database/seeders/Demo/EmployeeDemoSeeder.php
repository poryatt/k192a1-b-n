<?php

namespace Database\Seeders\Demo;

use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Support\NationalId;
use Illuminate\Database\Seeder;

class EmployeeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('national_id', '10101010101')->firstOrFail();

        $headOffice = Branch::query()
            ->where('company_id', $company->id)
            ->where('code', 'BR-001')
            ->firstOrFail();
        $factory = Branch::query()
            ->where('company_id', $company->id)
            ->where('code', 'BR-002')
            ->firstOrFail();

        $finance = Department::query()
            ->where('company_id', $company->id)
            ->where('name', 'مالی و اداری')
            ->whereNull('parent_id')
            ->firstOrFail();
        $operations = Department::query()
            ->where('company_id', $company->id)
            ->where('name', 'عملیات')
            ->whereNull('parent_id')
            ->firstOrFail();

        $accountant = Position::query()
            ->where('company_id', $company->id)
            ->where('code', 'POS-001')
            ->firstOrFail();
        $clerk = Position::query()
            ->where('company_id', $company->id)
            ->where('code', 'POS-002')
            ->firstOrFail();
        $operator = Position::query()
            ->where('company_id', $company->id)
            ->where('code', 'POS-003')
            ->firstOrFail();

        $employees = [
            ['EMP-1001', 'سارا', 'احمدی', '001234567', $finance->id, $accountant->id, $headOffice->id, 'active'],
            ['EMP-1002', 'رضا', 'کریمی', '001234568', $operations->id, $operator->id, $factory->id, 'active'],
            ['EMP-1003', 'مینا', 'رضایی', '001234569', $finance->id, $clerk->id, $headOffice->id, 'active'],
            ['EMP-1004', 'علی', 'موسوی', '001234570', $operations->id, $operator->id, $factory->id, 'suspended'],
            ['EMP-1005', 'نگار', 'حسینی', '001234571', $finance->id, $clerk->id, $headOffice->id, 'active'],
            ['EMP-1006', 'حسن', 'نوری', '001234572', $operations->id, $operator->id, $factory->id, 'terminated'],
        ];

        foreach ($employees as [$no, $first, $last, $nationalIdSeed, $departmentId, $positionId, $branchId, $status]) {
            $exists = Employee::query()
                ->where('company_id', $company->id)
                ->where('employee_no', $no)
                ->exists();

            if ($exists) {
                continue;
            }

            $nationalId = NationalId::withCheckDigit($nationalIdSeed);
            $employee = new Employee([
                'company_id' => $company->id,
                'employee_no' => $no,
                'first_name' => $first,
                'last_name' => $last,
                'insurance_number' => '20'.substr($nationalId, -6),
                'hire_date' => '2023-04-01',
                'status' => $status,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'position_id' => $positionId,
            ]);
            $employee->setNationalId($nationalId);
            $employee->save();
        }
    }
}
