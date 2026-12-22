<?php

namespace Database\Seeders\Demo;

use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrganizationDemoSeeder extends Seeder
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

        Department::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'مالی و اداری', 'parent_id' => null],
            ['branch_id' => $headOffice->id],
        );

        Department::query()->firstOrCreate(
            ['company_id' => $company->id, 'name' => 'عملیات', 'parent_id' => null],
            ['branch_id' => $factory->id],
        );

        Position::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'POS-001'],
            ['title' => 'حسابدار'],
        );

        Position::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'POS-002'],
            ['title' => 'کارشناس اداری'],
        );

        Position::query()->firstOrCreate(
            ['company_id' => $company->id, 'code' => 'POS-003'],
            ['title' => 'اپراتور تولید'],
        );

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
