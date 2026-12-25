<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\StatutoryFiling;
use App\Services\Filings\StatutoryFilingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\BuildsFilingRuns;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class InsuranceFilingTest extends TestCase
{
    use BuildsFilingRuns, InteractsWithTenancy, RefreshDatabase;

    private const HEADER = 'employee_no,employee_name,national_id,insurance_number,month_jalali,rule_key,category,amount_rial,mapping_label';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_insurance_filing_requires_locked_terminal_run_and_filings_view(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeFilingEmployee($company, 1);
        $run = $this->makeLockedRun($company, [$employee]);
        $successor = $this->makeLockedRun($company, [$employee], 2);

        DB::table('payroll_runs')->where('id', $run->id)->update(['status' => 'approved']);
        $this->expectFilingError(fn () => $this->generateFiling($run, $owner, 'insurance'), 'run');

        DB::table('payroll_runs')->where('id', $run->id)
            ->update(['status' => 'locked', 'superseded_by_run_id' => $successor->id]);
        $this->expectFilingError(fn () => $this->generateFiling($run, $owner, 'insurance'), 'run');

        $this->expectFilingError(fn () => $this->generateFiling($successor, $owner, 'insurance', 3), 'period');
        $this->expectFilingError(fn () => $this->generateFiling($successor, $owner, 'unknown', 2), 'kind');
        $this->expectFilingError(
            fn () => $this->generateFiling($successor, $owner, 'insurance', 2, ['portal' => 'x']),
            'column_map',
        );

        $this->expectException(AuthorizationException::class);
        $this->generateFiling($successor, $this->makeUser($company, 'hr'), 'insurance', 2);
    }

    public function test_insurance_filing_generates_versioned_lines_from_frozen_insurance_prefixes_only(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $run = $this->makeLockedRun($company, [
            $this->makeFilingEmployee($company, 1),
            $this->makeFilingEmployee($company, 2),
        ]);

        $first = $this->generateFiling($run, $owner, 'insurance');
        $second = $this->generateFiling($run, $owner, 'insurance');

        $this->assertSame(1, $first->version);
        $this->assertSame(2, $second->version);
        $this->assertSame(4, $first->line_count);
        $this->assertSame(2, $first->employee_count);
        $this->assertSame(6_000, $first->total_rial);
        $this->assertSame(0, $first->error_count);
        $this->assertSame(StatutoryFiling::MAPPING_LABEL, $first->mapping_label);

        $lines = app(StatutoryFilingService::class)->linesFor($first);
        $this->assertSame(
            ['insurance.employee.synthetic', 'insurance.employer.synthetic'],
            $lines->pluck('rule_key')->unique()->values()->all(),
        );
        $this->assertNotNull($lines->first()->payroll_item_line_id);
        $this->assertSame(64, strlen((string) $lines->first()->item_checksum));
    }

    public function test_insurance_identity_errors_record_exact_codes_and_block_export(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeFilingEmployee($company, 1, [
            'employee_no' => '',
            'first_name' => '',
            'last_name' => '',
            'insurance_number' => null,
        ]);
        $filing = $this->generateFiling($this->makeLockedRun($company, [$employee]), $owner, 'insurance');
        $service = app(StatutoryFilingService::class);

        $this->assertSame(3, $filing->error_count);
        $this->assertSame(
            [
                'identity.missing_employee_no',
                'identity.missing_insurance_number',
                'identity.missing_name',
            ],
            $service->errorsFor($filing)->pluck('code')->all(),
        );
        $this->expectFilingError(
            fn () => $service->export($filing, $owner),
            'filing',
            'فایل حقوقی دارای خطای هویتی حل‌نشده است و قابل خروجی نیست.',
        );
    }

    public function test_insurance_csv_has_bom_crlf_escaping_formula_neutralization_checksum_and_mapping_label(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeFilingEmployee($company, 1, ['first_name' => '=1+1', 'last_name' => 'a,"b"']);
        $run = $this->makeLockedRun($company, [$employee], 1, [
            ['insurance.employee.synthetic', 'statutory', -500],
        ]);
        $filing = $this->generateFiling($run, $owner, 'insurance', 1, ['employee_no' => '@code']);

        $export = app(StatutoryFilingService::class)->export($filing, $owner);

        $header = str_replace('employee_no,', "'@code,", self::HEADER);
        $row = 'F-1,"\'=1+1 a,""b""",'.$employee->full_national_id.',99000001,1,'
            .'insurance.employee.synthetic,statutory,-500,'.StatutoryFiling::MAPPING_LABEL;

        $this->assertSame("\xEF\xBB\xBF{$header}\r\n{$row}\r\n", $export['content']);
        $this->assertSame(hash('sha256', $export['content']), $export['checksum']);
        $this->assertSame("filing-{$filing->id}-insurance-v1.csv", $export['filename']);
    }

    public function test_insurance_export_requires_permission_is_company_scoped_and_hr_is_forbidden(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $filing = $this->generateFiling(
            $this->makeLockedRun($company, [$this->makeFilingEmployee($company, 1)]),
            $owner,
            'insurance',
        );
        $hr = $this->makeUser($company, 'hr');
        $outsider = $this->makeUser($this->makeCompany(), 'owner');

        $this->actingAs($hr)->get(route('filings.index'))->assertForbidden();
        $this->actingAs($hr)->post(route('filings.store'), [])->assertForbidden();
        $this->actingAs($hr)->get(route('filings.export', $filing->id))->assertForbidden();
        $this->actingAs($outsider)->get(route('filings.export', $filing->id))->assertNotFound();

        $this->expectException(AuthorizationException::class);
        app(StatutoryFilingService::class)->export($filing, $outsider);
    }

    public function test_http_generate_list_and_export_insurance_filing_are_wired_with_audits(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeFilingEmployee($company, 1);
        $run = $this->makeLockedRun($company, [$employee]);

        $this->actingAs($owner)->post(route('filings.store'), [
            'payroll_run_id' => $run->id,
            'kind' => 'insurance',
            'year_jalali' => 1405,
            'month_jalali' => 1,
            'column_map' => ['employee_no' => '', 'category' => ''],
        ])->assertRedirect(route('filings.index'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'گزارش حقوقی تولید شد.');

        $filing = StatutoryFiling::withoutGlobalScopes()->sole();

        $this->actingAs($owner)->get(route('filings.index'))
            ->assertOk()
            ->assertSee(StatutoryFiling::MAPPING_LABEL)
            ->assertSee(route('filings.export', $filing->id), false)
            ->assertDontSee($employee->full_national_id);

        $response = $this->actingAs($owner)->get(route('filings.export', $filing->id));

        $prefix = 'F-1,کارمند آزمایشی1,'.$employee->full_national_id.',99000001,1,';
        $label = StatutoryFiling::MAPPING_LABEL;
        $expected = "\xEF\xBB\xBF".self::HEADER."\r\n"
            ."{$prefix}insurance.employee.synthetic,statutory,1000,{$label}\r\n"
            ."{$prefix}insurance.employer.synthetic,employer_statutory,2000,{$label}\r\n";

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->assertHeader('Content-Disposition', 'attachment; filename="filing-'.$filing->id.'-insurance-v1.csv"')
            ->assertHeader('X-Export-Checksum', hash('sha256', $expected));
        $this->assertSame($expected, $response->getContent());
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        foreach (['filing.generated', 'filing.exported'] as $action) {
            $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', $action)->count());
        }
    }
}
