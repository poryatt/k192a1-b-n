<?php

namespace Database\Seeders\Demo;

use App\Models\AllowanceType;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\SalaryChange;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

class ContractDemoSeeder extends Seeder
{
    /**
     * Date casts are stored as datetime strings on SQLite, so compare the date
     * portion for the natural key while keeping the original firstOrCreate.
     *
     * @param  array<string, mixed>  $keys
     * @param  array<string, mixed>  $values
     */
    private function firstOrCreateOnDate(string $modelClass, array $keys, string $dateColumn, string $date, array $values): Model
    {
        $query = $modelClass::query();

        foreach ($keys as $key => $value) {
            $query->where($key, $value);
        }

        $existing = $query->whereDate($dateColumn, $date)->first();

        if ($existing instanceof Model) {
            return $existing;
        }

        return $modelClass::query()->firstOrCreate(
            array_merge($keys, [$dateColumn => $date]),
            $values,
        );
    }

    public function run(): void
    {
        $company = Company::query()->where('national_id', '10101010101')->firstOrFail();

        $owner = User::query()
            ->where('company_id', $company->id)
            ->where('email', 'owner@kabin.test')
            ->firstOrFail();

        // Synthetic contracts and allowance values. These are deliberately made-up
        // numbers for the prototype and are not any legal rate, threshold or amount.
        /** @var AllowanceType $housingType */
        $housingType = $this->firstOrCreateOnDate(
            AllowanceType::class,
            ['company_id' => $company->id, 'code' => 'SYN-HOUSING'],
            'effective_from',
            '2023-01-01',
            [
                'name' => 'کمک‌هزینهٔ مسکن (نمونه)',
                'calc_type' => 'fixed',
                'taxable' => false,
                'insurable' => false,
                'effective_to' => null,
                'source_note' => 'دادهٔ ساختگی نمونه — هیچ مقدار قانونی نیست',
            ],
        );

        /** @var AllowanceType $hardshipType */
        $hardshipType = $this->firstOrCreateOnDate(
            AllowanceType::class,
            ['company_id' => $company->id, 'code' => 'SYN-HARDSHIP'],
            'effective_from',
            '2023-01-01',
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

        $this->firstOrCreateOnDate(
            ContractAllowance::class,
            [
                'contract_id' => $mainContract->id,
                'allowance_type_id' => $housingType->id,
            ],
            'effective_from',
            '2024-01-01',
            [
                'company_id' => $company->id,
                'amount_rial' => 20_000_000,
                'percent' => null,
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی نمونه — بند ۴ قرارداد نمونه',
            ],
        );

        $this->firstOrCreateOnDate(
            ContractAllowance::class,
            [
                'contract_id' => $mainContract->id,
                'allowance_type_id' => $hardshipType->id,
            ],
            'effective_from',
            '2024-01-01',
            [
                'company_id' => $company->id,
                'amount_rial' => null,
                'percent' => 5,
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی نمونه — مصوبهٔ فرضی داخلی',
            ],
        );

        $this->firstOrCreateOnDate(
            SalaryChange::class,
            ['contract_id' => $mainContract->id],
            'effective_date',
            '2025-01-01',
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
    }
}
