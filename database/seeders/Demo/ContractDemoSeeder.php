<?php

namespace Database\Seeders\Demo;

use App\Models\AllowanceType;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\SalaryChange;
use App\Models\User;
use App\Services\People\AllowanceTypeService;
use App\Services\People\ContractService;
use Illuminate\Database\Seeder;

class ContractDemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('national_id', '10101010101')->firstOrFail();

        $owner = User::query()
            ->where('company_id', $company->id)
            ->where('email', 'owner@kabin.test')
            ->firstOrFail();

        $typeService = app(AllowanceTypeService::class);
        $contractService = app(ContractService::class);

        // Synthetic contracts and allowance values. These are deliberately made-up
        // numbers for the prototype and are not any legal rate, threshold or amount.
        $housingType = $this->ensureAllowanceType(
            $typeService,
            $company->id,
            [
                'code' => 'SYN-HOUSING',
                'name' => 'کمک‌هزینهٔ مسکن (نمونه)',
                'calc_type' => 'fixed',
                'taxable' => false,
                'insurable' => false,
                'effective_from' => '2023-01-01',
                'effective_to' => null,
                'source_note' => 'دادهٔ ساختگی نمونه — هیچ مقدار قانونی نیست',
            ],
        );

        $hardshipType = $this->ensureAllowanceType(
            $typeService,
            $company->id,
            [
                'code' => 'SYN-HARDSHIP',
                'name' => 'فوق‌العادهٔ سختی کار (نمونه)',
                'calc_type' => 'percent',
                'taxable' => false,
                'insurable' => false,
                'effective_from' => '2023-01-01',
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

            $contracts[$employeeNo] = $this->ensureContract(
                $contractService,
                $company->id,
                $employee,
                $contractNo,
                [
                    'contract_no' => $contractNo,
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

        $this->ensureAllowance(
            $contractService,
            $mainContract,
            $housingType,
            '2024-01-01',
            [
                'allowance_type_id' => $housingType->id,
                'amount_rial' => 20_000_000,
                'effective_from' => '2024-01-01',
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی نمونه — بند ۴ قرارداد نمونه',
            ],
        );

        $this->ensureAllowance(
            $contractService,
            $mainContract,
            $hardshipType,
            '2024-01-01',
            [
                'allowance_type_id' => $hardshipType->id,
                'percent' => 5,
                'effective_from' => '2024-01-01',
                'effective_to' => null,
                'source' => 'دادهٔ ساختگی نمونه — مصوبهٔ فرضی داخلی',
            ],
        );

        $existingChange = SalaryChange::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('contract_id', $mainContract->id)
            ->whereDate('effective_date', '2025-01-01')
            ->exists();

        if (! $existingChange) {
            $contractService->recordSalaryChange($mainContract, [
                'new_base_rial' => 180_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'افزایش دوره‌ای نمونه (ساختگی)',
            ], $owner);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureAllowanceType(
        AllowanceTypeService $service,
        int $companyId,
        array $data,
    ): AllowanceType {
        $existing = AllowanceType::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', $data['code'])
            ->whereDate('effective_from', $data['effective_from'])
            ->first();

        if ($existing instanceof AllowanceType) {
            return $existing;
        }

        return $service->create($companyId, array_merge($data, ['company_id' => $companyId]));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureContract(
        ContractService $service,
        int $companyId,
        Employee $employee,
        string $contractNo,
        array $data,
    ): Contract {
        $existing = Contract::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('contract_no', $contractNo)
            ->first();

        if ($existing instanceof Contract) {
            return $existing;
        }

        return $service->create($employee, $data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureAllowance(
        ContractService $service,
        Contract $contract,
        AllowanceType $type,
        string $effectiveFrom,
        array $data,
    ): void {
        $existing = ContractAllowance::withoutGlobalScopes()
            ->where('company_id', $contract->company_id)
            ->where('contract_id', $contract->id)
            ->where('allowance_type_id', $type->id)
            ->whereDate('effective_from', $effectiveFrom)
            ->exists();

        if ($existing) {
            return;
        }

        $service->addAllowance($contract, $data);
    }
}
