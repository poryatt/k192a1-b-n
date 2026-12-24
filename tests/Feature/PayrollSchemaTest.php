<?php

namespace Tests\Feature;

use App\Exceptions\Payroll\LockedPayrollRunImmutable;
use App\Models\Contract;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Services\Payroll\PayrollRunService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PayrollSchemaTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_payroll_money_columns_are_integer_rial(): void
    {
        $driver = DB::connection()->getDriverName();
        $expected = in_array($driver, ['mysql', 'mariadb'], true) ? 'bigint' : 'integer';

        $moneyColumns = [
            ['payroll_items', 'gross_rial'],
            ['payroll_items', 'deduction_rial'],
            ['payroll_items', 'net_rial'],
            ['payroll_items', 'employer_cost_rial'],
            ['payroll_item_lines', 'amount_rial'],
        ];

        foreach ($moneyColumns as [$table, $column]) {
            $this->assertTrue(
                Schema::hasColumn($table, $column),
                "ستون {$table}.{$column} باید وجود داشته باشد.",
            );

            $this->assertSame(
                $expected,
                Schema::getColumnType($table, $column),
                "{$table}.{$column} باید عدد صحیح (ریال) باشد، نه اعشاری.",
            );
        }

        $this->assertTrue(Schema::hasTable('payroll_runs'));
        $this->assertTrue(Schema::hasTable('payroll_items'));
        $this->assertTrue(Schema::hasTable('payroll_item_lines'));
        $this->assertTrue(Schema::hasTable('payroll_preflight_issues'));
    }

    public function test_factory_produces_a_valid_synthetic_draft_run(): void
    {
        $run = PayrollRun::factory()->create();

        $this->assertSame('draft', $run->status);
        $this->assertTrue($run->is_synthetic);
        $this->assertNull($run->checksum);
        $this->assertNull($run->calculated_at);

        $this->assertSame(
            $run->company_id,
            $run->payPeriod()->withoutGlobalScopes()->value('company_id'),
            'دورهٔ حقوق باید متعلق به همان شرکت باشد.',
        );

        $this->assertSame('approved', $run->rulePack()->value('status'));
        $this->assertTrue((bool) $run->rulePack()->value('is_synthetic'));
    }

    public function test_only_one_item_per_run_and_employee_is_allowed(): void
    {
        $item = PayrollItem::factory()->create();

        $this->expectException(QueryException::class);

        PayrollItem::factory()->create([
            'payroll_run_id' => $item->payroll_run_id,
            'employee_id' => $item->employee_id,
            'contract_id' => $item->contract_id,
        ]);
    }

    public function test_locked_run_cannot_be_updated_or_deleted(): void
    {
        $run = PayrollRun::factory()->locked()->create();

        try {
            $run->status = 'void';
            $run->save();
            $this->fail('به‌روزرسانی دورهٔ قفل‌شده باید رد شود.');
        } catch (LockedPayrollRunImmutable) {
            // expected
        }

        try {
            $run->delete();
            $this->fail('حذف دورهٔ قفل‌شده باید رد شود.');
        } catch (LockedPayrollRunImmutable) {
            // expected
        }

        $this->assertDatabaseHas('payroll_runs', [
            'id' => $run->id,
            'status' => 'locked',
        ]);
    }

    public function test_void_run_is_immutable(): void
    {
        $run = PayrollRun::factory()->create(['status' => 'void']);

        try {
            $run->delete();
            $this->fail('حذف دورهٔ باطل‌شده باید رد شود.');
        } catch (LockedPayrollRunImmutable) {
            // expected
        }

        $this->assertDatabaseHas('payroll_runs', ['id' => $run->id]);
    }

    public function test_locked_item_and_line_cannot_be_deleted_or_updated(): void
    {
        $run = PayrollRun::factory()->create();
        $item = PayrollItem::factory()->create(['payroll_run_id' => $run->id]);
        $line = PayrollItemLine::factory()->create(['payroll_item_id' => $item->id]);

        $run->status = 'locked';
        $run->save();

        try {
            $line->amount_rial = 1;
            $line->save();
            $this->fail('به‌روزرسانی ردیف دورهٔ قفل‌شده باید رد شود.');
        } catch (LockedPayrollRunImmutable) {
            // expected
        }

        try {
            $line->delete();
            $this->fail('حذف ردیف دورهٔ قفل‌شده باید رد شود.');
        } catch (LockedPayrollRunImmutable) {
            // expected
        }

        try {
            $item->delete();
            $this->fail('حذف آیتم دورهٔ قفل‌شده باید رد شود.');
        } catch (LockedPayrollRunImmutable) {
            // expected
        }

        $this->assertDatabaseHas('payroll_item_lines', ['id' => $line->id]);
        $this->assertDatabaseHas('payroll_items', ['id' => $item->id]);
    }

    public function test_employee_and_contract_with_payroll_items_cannot_be_deleted(): void
    {
        $item = PayrollItem::factory()->create();

        $contract = Contract::withoutGlobalScopes()->findOrFail($item->contract_id);
        $employee = Employee::withoutGlobalScopes()->findOrFail($item->employee_id);

        try {
            $contract->delete();
            $this->fail('قرارداد دارای آیتم حقوق نباید حذف شود.');
        } catch (QueryException) {
            // expected: restrictOnDelete
        }

        try {
            $employee->delete();
            $this->fail('کارمند دارای آیتم حقوق نباید حذف شود.');
        } catch (QueryException) {
            // expected: restrictOnDelete
        }

        $this->assertDatabaseHas('contracts', ['id' => $contract->id]);
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    public function test_payroll_models_are_tenant_scoped(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();

        $runA = PayrollRun::factory()->create(['company_id' => $companyA->id]);
        $runB = PayrollRun::factory()->create(['company_id' => $companyB->id]);

        $itemA = PayrollItem::factory()->create(['payroll_run_id' => $runA->id]);
        $itemB = PayrollItem::factory()->create(['payroll_run_id' => $runB->id]);

        $lineA = PayrollItemLine::factory()->create(['payroll_item_id' => $itemA->id]);
        $lineB = PayrollItemLine::factory()->create(['payroll_item_id' => $itemB->id]);

        $issueA = PayrollPreflightIssue::factory()->create(['payroll_run_id' => $runA->id]);
        $issueB = PayrollPreflightIssue::factory()->create(['payroll_run_id' => $runB->id]);

        $ownerA = $this->makeUser($companyA, 'owner');
        $this->actingAs($ownerA);

        $this->assertSame([$runA->id], PayrollRun::query()->pluck('id')->all());
        $this->assertNull(PayrollRun::query()->find($runB->id));

        $this->assertSame([$itemA->id], PayrollItem::query()->pluck('id')->all());
        $this->assertNull(PayrollItem::query()->find($itemB->id));

        $this->assertSame([$lineA->id], PayrollItemLine::query()->pluck('id')->all());
        $this->assertNull(PayrollItemLine::query()->find($lineB->id));

        $this->assertSame([$issueA->id], PayrollPreflightIssue::query()->pluck('id')->all());
        $this->assertNull(PayrollPreflightIssue::query()->find($issueB->id));
    }

    public function test_checksum_and_approval_fields_are_not_mass_assignable(): void
    {
        $run = PayrollRun::factory()->create();

        $run->fill([
            'checksum' => str_repeat('a', 64),
            'calculated_at' => now(),
            'reviewed_by' => 1,
            'reviewed_at' => now(),
            'approved_by' => 1,
            'approved_at' => now(),
            'locked_at' => now(),
            'superseded_by_run_id' => 1,
        ]);
        $run->refresh();

        $this->assertNull($run->checksum);
        $this->assertNull($run->calculated_at);
        $this->assertNull($run->reviewed_by);
        $this->assertNull($run->reviewed_at);
        $this->assertNull($run->approved_by);
        $this->assertNull($run->approved_at);
        $this->assertNull($run->locked_at);
        $this->assertNull($run->superseded_by_run_id);

        $item = PayrollItem::factory()->create();
        $item->fill(['checksum' => str_repeat('b', 64)]);
        $item->refresh();

        $this->assertNull($item->checksum);
    }

    public function test_duplicate_active_run_for_the_same_period_is_refused(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $period = PayPeriod::factory()->create([
            'company_id' => $company->id,
            'status' => 'closed',
        ]);
        $pack = RulePack::query()->create([
            'company_id' => null,
            'code' => 'synthetic.schema.duplicate',
            'title_fa' => 'بستهٔ قواعد آزمایشی تکرار دورهٔ حقوق',
            'effective_from' => '2020-01-01',
            'effective_to' => null,
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal rule.',
        ]);
        $pack->recalculateChecksum();

        $service = app(PayrollRunService::class);
        $first = $service->create($company, $period, $owner);

        try {
            $service->create($company, $period, $owner);
            $this->fail('ایجاد دورهٔ حقوق فعال دوم برای همان دوره باید رد شود.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'برای این شرکت و دوره از قبل یک دورهٔ حقوق فعال وجود دارد.',
                $exception->errors()['period'][0] ?? null,
            );
        }

        $this->assertDatabaseCount('payroll_runs', 1);

        try {
            $duplicate = new PayrollRun([
                'company_id' => $company->id,
                'pay_period_id' => $period->id,
                'run_no' => 2,
                'version' => 1,
                'rule_pack_id' => $pack->id,
                'status' => 'draft',
                'is_synthetic' => true,
            ]);
            $duplicate->forceFill(['active_key' => $first->active_key]);
            $duplicate->save();
            $this->fail('کلید فعال تکراری باید توسط قید پایگاه داده رد شود.');
        } catch (QueryException) {
            // expected
        }

        $this->assertDatabaseCount('payroll_runs', 1);
    }
}
