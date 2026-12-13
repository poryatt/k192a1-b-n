<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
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
            ['EMP-1001', 'سارا', 'احمدی', '0012345671', $finance->id, $accountant->id, $headOffice->id, 'active'],
            ['EMP-1002', 'رضا', 'کریمی', '0012345672', $operations->id, $operator->id, $factory->id, 'active'],
            ['EMP-1003', 'مینا', 'رضایی', '0012345673', $finance->id, $clerk->id, $headOffice->id, 'active'],
            ['EMP-1004', 'علی', 'موسوی', '0012345674', $operations->id, $operator->id, $factory->id, 'suspended'],
            ['EMP-1005', 'نگار', 'حسینی', '0012345675', $finance->id, $clerk->id, $headOffice->id, 'active'],
            ['EMP-1006', 'حسن', 'نوری', '0012345676', $operations->id, $operator->id, $factory->id, 'terminated'],
        ];

        foreach ($employees as [$no, $first, $last, $nationalId, $departmentId, $positionId, $branchId, $status]) {
            $employee = Employee::query()->firstOrCreate(
                ['company_id' => $company->id, 'employee_no' => $no],
                [
                    'first_name' => $first,
                    'last_name' => $last,
                    'national_id_encrypted' => Crypt::encryptString($nationalId),
                    'national_id_hash' => Employee::hashNationalId($nationalId),
                    'national_id_last4' => substr($nationalId, -4),
                    'insurance_number' => '20'.substr($nationalId, -8),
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

        AuditLog::query()->firstOrCreate(
            ['company_id' => $company->id, 'action' => 'system.seeded', 'entity_type' => Company::class, 'entity_id' => $company->id],
            ['user_id' => null, 'reason' => 'دادهٔ ساختگی نمونه'],
        );
    }
}
