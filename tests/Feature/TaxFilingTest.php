<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\StatutoryFiling;
use App\Models\User;
use App\Services\Filings\StatutoryFilingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\Concerns\BuildsFilingRuns;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class TaxFilingTest extends TestCase
{
    use BuildsFilingRuns, InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @return array{0: Company, 1: User}
     */
    private function companyWithOwner(): array
    {
        $company = $this->makeCompany();

        return [$company, $this->makeUser($company, 'owner')];
    }

    private function service(): StatutoryFilingService
    {
        return app(StatutoryFilingService::class);
    }

    public function test_monthly_tax_filing_selects_only_tax_prefix_lines_from_locked_run(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $run = $this->makeLockedRun($company, [$this->makeFilingEmployee($company, 1)]);

        $filing = $this->generateFiling($run, $owner, 'tax_monthly');

        $this->assertSame(['tax.synthetic.demo'], $this->service()->linesFor($filing)->pluck('rule_key')->all());
        $this->assertSame(500, $filing->total_rial);
        $this->assertNull($filing->source_filing_ids_json);
    }

    public function test_monthly_tax_filing_records_missing_identity_errors_and_blocks_export(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $employee = $this->makeFilingEmployee($company, 1, [
            'employee_no' => '',
            'first_name' => '',
            'last_name' => '',
            'insurance_number' => null,
        ]);

        $filing = $this->generateFiling($this->makeLockedRun($company, [$employee]), $owner, 'tax_monthly');

        $this->assertSame(
            ['identity.missing_employee_no', 'identity.missing_name'],
            $this->service()->errorsFor($filing)->pluck('code')->all(),
        );
        $this->expectFilingError(fn () => $this->service()->export($filing, $owner), 'filing');
    }

    public function test_annual_tax_report_requires_monthly_filings_and_reconciles_exact_monthly_sum(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $employee = $this->makeFilingEmployee($company, 1);
        $first = $this->makeLockedRun($company, [$employee], 1);
        $second = $this->makeLockedRun($company, [$employee], 2, [['tax.synthetic.demo', 'statutory', 700]]);

        $this->expectFilingError(fn () => $this->generateFiling($second, $owner, 'tax_annual', null), 'filing');

        $sources = [
            $this->generateFiling($first, $owner, 'tax_monthly', 1)->id,
            $this->generateFiling($second, $owner, 'tax_monthly', 2)->id,
        ];
        $annual = $this->generateFiling($second, $owner, 'tax_annual', null);

        $this->assertSame(1_200, $annual->total_rial);
        $this->assertSame($sources, $annual->source_filing_ids_json);
        $this->assertSame([1, 2], $this->service()->linesFor($annual)->pluck('month_jalali')->all());

        $audit = AuditLog::withoutGlobalScopes()->where('action', 'tax_filing.annual_reconciled')->sole();
        $this->assertSame(1_200, $audit->after_json['monthly_total_rial']);
        $this->assertSame(1_200, $audit->after_json['annual_total_rial']);
    }

    public function test_annual_tax_report_uses_latest_monthly_versions_without_double_counting(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $run = $this->makeLockedRun($company, [$this->makeFilingEmployee($company, 1)]);

        $this->generateFiling($run, $owner, 'tax_monthly');
        $latest = $this->generateFiling($run, $owner, 'tax_monthly');
        $annual = $this->generateFiling($run, $owner, 'tax_annual', null);

        $this->assertSame([$latest->id], $annual->source_filing_ids_json);
        $this->assertSame(500, $annual->total_rial);
    }

    public function test_regenerate_creates_new_version_and_keeps_old_filing_immutable(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $run = $this->makeLockedRun($company, [$this->makeFilingEmployee($company, 1)]);

        $first = $this->generateFiling($run, $owner, 'tax_monthly');
        $before = DB::table('statutory_filings')->where('id', $first->id)->first();
        $second = $this->generateFiling($run, $owner, 'tax_monthly');

        $this->assertSame(2, $second->version);
        $this->assertEquals($before, DB::table('statutory_filings')->where('id', $first->id)->first());
        $this->assertSame(
            $second->id,
            $this->service()->latest($company, $run, 'tax_monthly')?->id,
        );
        $this->service()->assertIntegrity($first);
    }

    public function test_filing_models_block_update_delete_and_integrity_mismatch_blocks_export(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $employee = $this->makeFilingEmployee($company, 1, ['first_name' => '', 'last_name' => '']);
        $run = $this->makeLockedRun($company, [$employee]);
        $filing = $this->generateFiling($run, $owner, 'tax_monthly');
        $line = $this->service()->linesFor($filing)->first();
        $error = $this->service()->errorsFor($filing)->first();

        foreach ([$filing, $line, $error] as $model) {
            foreach ([fn () => $model->update(['company_id' => $company->id + 1]), fn () => $model->delete()] as $change) {
                try {
                    $change();
                    $this->fail('Filing evidence must be immutable.');
                } catch (LogicException $exception) {
                    $this->assertSame(StatutoryFiling::IMMUTABLE_MESSAGE, $exception->getMessage());
                }
            }
        }

        DB::table('statutory_filing_lines')->where('id', $line->id)->update(['amount_rial' => 1]);

        $this->expectFilingError(
            fn () => $this->service()->export($filing->fresh(), $owner),
            'filing',
            'رونوشت گزارش حقوقی با اثر انگشت خود هم‌خوانی ندارد؛ خروجی متوقف شد.',
        );
    }

    public function test_tax_csv_neutralizes_formula_cells_and_audits_never_contain_national_id_or_insurance_number(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $employee = $this->makeFilingEmployee($company, 1, ['first_name' => '+SUM(A1)', 'last_name' => '']);
        $filing = $this->generateFiling(
            $this->makeLockedRun($company, [$employee]),
            $owner,
            'tax_monthly',
        );

        $content = $this->service()->export($filing, $owner)['content'];

        $this->assertStringContainsString(",'+SUM(A1),", $content);
        $this->assertStringContainsString($employee->full_national_id, $content);
        $this->assertStringNotContainsString('insurance_number', $content);

        $audits = AuditLog::withoutGlobalScopes()->get()->toJson();
        $this->assertStringNotContainsString($employee->full_national_id, $audits);
        $this->assertStringNotContainsString((string) $employee->insurance_number, $audits);
    }

    public function test_owner_and_accountant_can_view_and_export_while_hr_other_company_and_invalid_inputs_are_rejected(): void
    {
        [$company, $owner] = $this->companyWithOwner();
        $run = $this->makeLockedRun($company, [$this->makeFilingEmployee($company, 1)]);
        $filing = $this->generateFiling($run, $owner, 'tax_monthly');

        [$otherCompany, $outsider] = $this->companyWithOwner();
        $otherRun = $this->makeLockedRun($otherCompany, [$this->makeFilingEmployee($otherCompany, 2)]);

        foreach ([$owner, $this->makeUser($company, 'accountant')] as $user) {
            $this->actingAs($user)->get(route('filings.index'))->assertOk();
            $this->actingAs($user)->get(route('filings.export', $filing->id))->assertOk();
        }

        $this->actingAs($this->makeUser($company, 'hr'))->get(route('filings.index'))->assertForbidden();
        $this->actingAs($outsider)->get(route('filings.export', $filing->id))->assertNotFound();

        $valid = ['payroll_run_id' => $run->id, 'kind' => 'tax_monthly', 'year_jalali' => 1405, 'month_jalali' => 1];

        foreach ([
            'payroll_run_id' => ['payroll_run_id' => $otherRun->id],
            'kind' => ['kind' => 'unknown'],
            'year_jalali' => ['year_jalali' => 1200],
            'month_jalali' => ['month_jalali' => null],
            'column_map' => ['column_map' => ['portal' => 'x']],
        ] as $key => $override) {
            $this->actingAs($owner)->post(route('filings.store'), array_merge($valid, $override))
                ->assertSessionHasErrors($key);
        }

        $this->actingAs($owner)->post(route('filings.store'), array_merge($valid, ['kind' => 'tax_annual']))
            ->assertSessionHasErrors('month_jalali');

        $this->assertSame(1, StatutoryFiling::withoutGlobalScopes()->count());
    }
}
