<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Ops\DataExportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsFilingRuns;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class DataExportTest extends TestCase
{
    use BuildsFilingRuns, InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_exports_require_owner_exports_run_and_deny_accountant_hr_employee_403(): void
    {
        $company = $this->makeCompany();
        $users = [
            $this->makeUser($company, 'accountant'),
            $this->makeUser($company, 'hr'),
            User::factory()->create(['company_id' => $company->id, 'status' => 'active']),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->get('/exports')->assertForbidden();
            $this->actingAs($user)->post('/exports', ['type' => 'employees'])->assertForbidden();
        }

        $this->actingAs($this->makeUser($company, 'owner'))->get('/exports')->assertOk();
    }

    public function test_employees_export_is_company_scoped_ordered_and_masked_only(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $second = $this->makeFilingEmployee($company, 2);
        $this->makeFilingEmployee($company, 1);
        $this->makeFilingEmployee($this->makeCompany(), 9);

        $file = $this->export($company, 'employees', $owner);
        $lines = $this->lines($file['content']);

        $this->assertSame(
            'employee_no,first_name,last_name,status,hire_date,termination_date,masked_national_id,masked_bank_account,masked_sheba',
            $lines[0],
        );
        $this->assertSame(2, $file['row_count']);
        $this->assertStringStartsWith('F-1,', $lines[1]);
        $this->assertStringStartsWith('F-2,', $lines[2]);
        $this->assertStringContainsString($second->masked_national_id, $lines[2]);
        $this->assertStringNotContainsString($second->full_national_id, $file['content']);
        $this->assertStringNotContainsString('F-9', $file['content']);
    }

    public function test_contracts_export_is_company_scoped_with_effective_contract_columns(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, 1, 'C-1');
        $other = $this->makeContract($this->makeCompany(), 2, 'C-OTHER');

        $file = $this->export($company, 'contracts', $owner);
        $lines = $this->lines($file['content']);

        $this->assertSame(
            'contract_no,employee_no,type,start_date,end_date,base_salary_rial,status,signed_at',
            $lines[0],
        );
        $this->assertSame(1, $file['row_count']);
        $this->assertSame(
            'C-1,F-1,permanent,'.$contract->start_date->format('Y-m-d').',,100000000,active,'.$contract->signed_at->format('Y-m-d'),
            $lines[1],
        );
        $this->assertStringNotContainsString($other->contract_no, $file['content']);
    }

    public function test_runs_export_requires_locked_terminal_run_and_uses_frozen_item_lines(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeFilingEmployee($company, 1);
        $run = $this->makeRun($company, [$employee]);

        $employee->update(['first_name' => 'تغییر']);
        DB::table('contracts')->where('employee_id', $employee->id)->update(['base_salary_rial' => 7]);

        $file = $this->export($company, 'runs', $owner, $run);
        $lines = $this->lines($file['content']);

        $this->assertSame(4, $file['row_count']);
        $this->assertStringContainsString(
            ',F-1,synthetic.earning.demo,earning,1000000,10,2,3,8,12,'.str_repeat('b', 64),
            $lines[1],
        );

        DB::table('payroll_runs')->where('id', $run->id)->update(['status' => 'approved']);
        $this->expectFilingError(
            fn () => $this->export($company, 'runs', $owner, $run),
            'payroll_run_id',
            DataExportService::INVALID_RUN_MESSAGE,
        );

        $successor = $this->makeLockedRun($company, [$employee], 2);
        DB::table('payroll_runs')->where('id', $run->id)
            ->update(['status' => 'locked', 'superseded_by_run_id' => $successor->id]);
        $this->expectFilingError(fn () => $this->export($company, 'runs', $owner, $run), 'payroll_run_id');
        $this->expectFilingError(fn () => $this->export($company, 'runs', $owner), 'payroll_run_id');
    }

    public function test_csv_export_has_bom_crlf_formula_neutralization_and_checksum_header(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $this->makeFilingEmployee($company, 1, ['first_name' => '=1+1']);

        $response = $this->actingAs($owner)->post('/exports', ['type' => 'employees'])->assertOk();
        $content = (string) $response->getContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);
        $this->assertStringEndsWith("\r\n", $content);
        $this->assertStringContainsString(",'=1+1,", $content);
        $response->assertHeader('X-Export-Checksum', hash('sha256', $content));
        $response->assertHeader('X-Export-Rows', '1');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_export_validation_rejects_invalid_type_and_missing_or_foreign_run(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $other = $this->makeCompany();
        $foreign = $this->makeRun($other, [$this->makeFilingEmployee($other, 9)]);
        $this->actingAs($owner);

        $this->post('/exports', [])->assertSessionHasErrors(['type' => 'نوع خروجی را انتخاب کنید.']);
        $this->post('/exports', ['type' => 'bank'])->assertSessionHasErrors(['type' => 'نوع خروجی معتبر نیست.']);
        $this->post('/exports', ['type' => 'runs'])->assertSessionHasErrors([
            'payroll_run_id' => 'برای خروجی دورهٔ حقوق، دورهٔ حقوق قفل‌شده را انتخاب کنید.',
        ]);
        $this->post('/exports', ['type' => 'runs', 'payroll_run_id' => $foreign->id])->assertSessionHasErrors([
            'payroll_run_id' => 'دورهٔ حقوق انتخاب‌شده در این شرکت وجود ندارد.',
        ]);
        $this->postJson('/exports', ['type' => 'bank'])->assertStatus(422);
    }

    public function test_other_company_actor_is_denied_and_cannot_read_other_company_data(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $other = $this->makeCompany();
        $foreign = $this->makeRun($other, [$this->makeFilingEmployee($other, 9)]);

        $this->expectFilingError(fn () => $this->export($company, 'runs', $owner, $foreign), 'payroll_run_id');

        $this->expectException(AuthorizationException::class);
        $this->export($other, 'employees', $owner);
    }

    public function test_export_audit_has_type_row_count_checksum_and_no_pii_or_rows(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $this->makeFilingEmployee($company, 1);

        $file = $this->export($company, 'employees', $owner);

        $log = AuditLog::withoutGlobalScopes()->where('action', 'export.completed')->sole();
        $this->assertSame($company->id, $log->company_id);
        $this->assertSame(
            ['type' => 'employees', 'row_count' => 1, 'checksum' => $file['checksum'], 'payroll_run_id' => null],
            $log->after_json,
        );
        $this->assertSame([$log->id], app(DataExportService::class)->recentExports($company)->modelKeys());
    }

    public function test_empty_dataset_returns_header_only_and_no_file_is_stored(): void
    {
        Storage::fake('local');
        $company = $this->makeCompany();

        $file = $this->export($company, 'contracts', $this->makeUser($company, 'owner'));

        $this->assertSame(0, $file['row_count']);
        $this->assertCount(1, $this->lines($file['content']));
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_http_exports_index_post_download_nav_and_headers_are_wired(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $run = $this->makeRun($company, [$this->makeFilingEmployee($company, 1)]);
        $this->actingAs($owner);

        $this->get('/exports')->assertOk()
            ->assertSee('خروجی داده‌ها')
            ->assertSee('هنوز خروجی داده‌ای گرفته نشده است.')
            ->assertSee('href="'.route('exports.index').'"', false);

        foreach (['employees' => [], 'contracts' => [], 'runs' => ['payroll_run_id' => $run->id]] as $type => $extra) {
            $response = $this->post('/exports', ['type' => $type, ...$extra])->assertOk();
            $response->assertHeader('X-Export-Checksum', hash('sha256', (string) $response->getContent()));
            $this->assertStringContainsString(
                'export-'.$type.'-',
                (string) $response->headers->get('Content-Disposition'),
            );
        }

        $this->assertSame(3, AuditLog::withoutGlobalScopes()->where('action', 'export.completed')->count());
    }

    /**
     * @return array{filename: string, content: string, checksum: string, row_count: int, mime: string}
     */
    private function export(Company $company, string $type, User $actor, ?PayrollRun $run = null): array
    {
        return app(DataExportService::class)->export($company, $type, $actor, $run);
    }

    /**
     * @return list<string>
     */
    private function lines(string $content): array
    {
        return explode("\r\n", rtrim(substr($content, 3), "\r\n"));
    }

    private function makeContract(Company $company, int $number, string $contractNo): Contract
    {
        return Contract::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $this->makeFilingEmployee($company, $number)->id,
            'contract_no' => $contractNo,
        ]);
    }

    /** Locked run with synthetic frozen totals and run checksum. */
    private function makeRun(Company $company, array $employees): PayrollRun
    {
        $run = $this->makeLockedRun($company, $employees);

        DB::table('payroll_items')->where('payroll_run_id', $run->id)->update([
            'snapshot' => json_encode(['totals' => [
                'gross_rial' => 10,
                'deduction_rial' => 2,
                'statutory_rial' => 3,
                'net_rial' => 8,
                'employer_cost_rial' => 12,
            ]]),
        ]);
        DB::table('payroll_runs')->where('id', $run->id)->update(['checksum' => str_repeat('b', 64)]);

        return $run->refresh();
    }
}
