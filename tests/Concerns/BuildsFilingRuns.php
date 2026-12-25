<?php

namespace Tests\Concerns;

use App\Models\Company;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use App\Models\StatutoryFiling;
use App\Models\User;
use App\Services\Filings\StatutoryFilingService;
use App\Support\Jalali;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Locked-run fixtures for statutory filing tests. Every amount and rule key is
 * synthetic and represents no legal rate.
 */
trait BuildsFilingRuns
{
    /** @var array<int, int> contract id keyed by employee id */
    private array $filingContracts = [];

    /**
     * @param  list<Employee>  $employees
     * @param  list<array{0: string, 1: string, 2: int}>|null  $lines  rule key, category, amount
     */
    protected function makeLockedRun(Company $company, array $employees, int $month = 1, ?array $lines = null): PayrollRun
    {
        [$start, $end] = Jalali::monthBounds(1405, $month);

        $period = PayPeriod::factory()->create([
            'company_id' => $company->id,
            'year_jalali' => 1405,
            'month_jalali' => $month,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'closed',
        ]);
        $run = PayrollRun::factory()->create([
            'company_id' => $company->id,
            'pay_period_id' => $period->id,
        ]);

        foreach ($employees as $employee) {
            $this->filingContracts[$employee->id] ??= Contract::factory()->create([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
            ])->id;

            $item = PayrollItem::factory()->create([
                'payroll_run_id' => $run->id,
                'employee_id' => $employee->id,
                'contract_id' => $this->filingContracts[$employee->id],
            ]);

            foreach ($lines ?? $this->syntheticLines() as $order => [$ruleKey, $category, $amount]) {
                PayrollItemLine::factory()->create([
                    'payroll_item_id' => $item->id,
                    'rule_key' => $ruleKey,
                    'category' => $category,
                    'amount_rial' => $amount,
                    'sort_order' => $order,
                ]);
            }

            DB::table('payroll_items')->where('id', $item->id)
                ->update(['checksum' => hash('sha256', 'synthetic-item-'.$item->id)]);
        }

        // Lock after the lines exist: model guards forbid writes to locked runs.
        DB::table('payroll_runs')->where('id', $run->id)
            ->update(['status' => 'locked', 'locked_at' => now()]);

        return $run->refresh();
    }

    /**
     * @return list<array{0: string, 1: string, 2: int}>
     */
    protected function syntheticLines(): array
    {
        return [
            ['synthetic.earning.demo', 'earning', 1_000_000],
            ['insurance.employer.synthetic', 'employer_statutory', 2_000],
            ['insurance.employee.synthetic', 'statutory', 1_000],
            ['tax.synthetic.demo', 'statutory', 500],
        ];
    }

    protected function makeFilingEmployee(Company $company, int $number, array $attributes = []): Employee
    {
        return $this->makeEmployee($company, array_merge([
            'employee_no' => 'F-'.$number,
            'first_name' => 'کارمند',
            'last_name' => 'آزمایشی'.$number,
            'insurance_number' => '9900000'.$number,
        ], $attributes));
    }

    protected function generateFiling(
        PayrollRun $run,
        User $actor,
        string $kind,
        ?int $month = 1,
        array $columnMap = [],
    ): StatutoryFiling {
        return app(StatutoryFilingService::class)->generate(
            Company::query()->findOrFail($run->company_id),
            $run,
            $kind,
            1405,
            $month,
            $actor,
            $columnMap,
        );
    }

    protected function expectFilingError(callable $callback, string $key, ?string $message = null): void
    {
        try {
            $callback();
            $this->fail("Expected a validation error on [{$key}].");
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($key, $exception->errors());

            if ($message !== null) {
                $this->assertSame($message, $exception->errors()[$key][0]);
            }
        }
    }
}
