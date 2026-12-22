<?php

namespace Tests\Feature;

use App\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class EmployeeBankTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'employee_no' => 'EMP-9301',
            'first_name' => 'مریم',
            'last_name' => 'کاظمی',
            'national_id' => '1234567891',
            'hire_date' => '2024-02-01',
            'status' => 'active',
        ], $overrides);
    }

    public function test_bank_account_and_sheba_are_encrypted_and_masked(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post('/employees', $this->payload([
            'bank_name' => 'بانک ملی ایران',
            'bank_account' => '0123456789001',
            'sheba' => 'IR820540102680020817909002',
        ]))->assertSessionDoesntHaveErrors();

        $employee = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-9301')->firstOrFail();

        $this->assertSame('بانک ملی ایران', $employee->bank_name);
        $this->assertSame('0123456789001', $employee->full_bank_account);
        $this->assertSame('IR820540102680020817909002', $employee->full_sheba);

        $raw = DB::table('employees')->where('id', $employee->id)->first();
        $this->assertNotSame('0123456789001', $raw->bank_account_encrypted);
        $this->assertSame('9001', $raw->bank_account_last4);
        $this->assertSame(Employee::hashBankAccount('0123456789001'), $raw->bank_account_hash);
        $this->assertNotSame('IR820540102680020817909002', $raw->sheba_encrypted);
        $this->assertSame('9002', $raw->sheba_last4);
        $this->assertSame(Employee::hashSheba('IR820540102680020817909002'), $raw->sheba_hash);

        $this->assertSame('0123456789001', Crypt::decryptString($raw->bank_account_encrypted));
        $this->assertSame('IR820540102680020817909002', Crypt::decryptString($raw->sheba_encrypted));

        $response = $this->actingAs($owner)->get("/employees/{$employee->id}");
        $response->assertOk()
            ->assertSee('بانک ملی ایران')
            ->assertSee('••••••9001')
            ->assertSee('IR••••••••••••••••••••9002')
            ->assertDontSee('0123456789001')
            ->assertDontSee('IR820540102680020817909002');

        $list = $this->actingAs($owner)->get('/employees');
        $list->assertOk()
            ->assertDontSee('0123456789001')
            ->assertDontSee('IR820540102680020817909002');

        foreach (DB::table('audit_logs')->where('entity_id', $employee->id)->pluck('after_json') as $after) {
            $payload = (string) $after;
            $this->assertStringNotContainsString('0123456789001', $payload);
            $this->assertStringNotContainsString('IR820540102680020817909002', $payload);
        }
    }

    public function test_invalid_sheba_checksum_is_rejected_with_persian_message(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post('/employees', $this->payload([
            'sheba' => 'IR120540102680020817909002',
        ]));

        $response->assertSessionHasErrors('sheba');
        $message = session('errors')->first('sheba');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $message);
        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-9301']);
    }

    public function test_invalid_bank_account_format_is_rejected_with_persian_message(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        foreach (['12345', '12-34', 'ABCDEFGHIJK', str_repeat('9', 21)] as $invalid) {
            $response = $this->actingAs($owner)->post('/employees', $this->payload([
                'bank_account' => $invalid,
            ]));
            $response->assertSessionHasErrors('bank_account');
            $message = session('errors')->first('bank_account');
            $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', $message);
        }

        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-9301']);
    }

    public function test_persian_digits_and_bare_sheba_are_normalized(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post('/employees', $this->payload([
            'employee_no' => 'EMP-9302',
            'national_id' => '0012345679',
            'bank_account' => '۹۸۷۶۵۴۳۲۱۰',
            'sheba' => 'ir820540102680020817909002',
        ]))->assertSessionDoesntHaveErrors();

        $employee = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-9302')->firstOrFail();
        $this->assertSame('9876543210', $employee->full_bank_account);
        $this->assertSame('IR820540102680020817909002', $employee->full_sheba);

        $this->actingAs($owner)->post('/employees', $this->payload([
            'employee_no' => 'EMP-9303',
            'national_id' => '0013542419',
            'sheba' => '220000000000000000000001',
        ]))->assertSessionDoesntHaveErrors('sheba');

        $bare = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-9303')->firstOrFail();
        $this->assertSame('IR220000000000000000000001', $bare->full_sheba);
    }

    public function test_update_keeps_bank_details_when_left_blank_and_audits_masked_only(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post('/employees', $this->payload([
            'bank_account' => '0123456789001',
            'sheba' => 'IR820540102680020817909002',
        ]))->assertSessionDoesntHaveErrors();

        $employee = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-9301')->firstOrFail();

        $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-9301',
            'first_name' => 'مریم',
            'last_name' => 'کاظمی‌نژاد',
            'national_id' => '',
            'bank_account' => '',
            'sheba' => '',
            'hire_date' => '2024-02-01',
            'status' => 'active',
        ])->assertSessionDoesntHaveErrors();

        $fresh = $employee->fresh();
        $this->assertSame('0123456789001', $fresh->full_bank_account);
        $this->assertSame('IR820540102680020817909002', $fresh->full_sheba);

        $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-9301',
            'first_name' => 'مریم',
            'last_name' => 'کاظمی‌نژاد',
            'national_id' => '',
            'bank_name' => 'بانک ملت',
            'bank_account' => '5555444433332222',
            'sheba' => 'IR220000000000000000000001',
            'hire_date' => '2024-02-01',
            'status' => 'active',
        ])->assertSessionDoesntHaveErrors();

        $fresh = $employee->fresh();
        $this->assertSame('بانک ملت', $fresh->bank_name);
        $this->assertSame('5555444433332222', $fresh->full_bank_account);
        $this->assertSame('IR220000000000000000000001', $fresh->full_sheba);

        $log = DB::table('audit_logs')
            ->where('action', 'employee.updated')
            ->where('entity_id', $employee->id)
            ->orderByDesc('id')
            ->first();
        $this->assertNotNull($log);
        $combined = (string) $log->before_json.' '.(string) $log->after_json;
        $this->assertStringNotContainsString('5555444433332222', $combined);
        $this->assertStringNotContainsString('IR220000000000000000000001', $combined);
        $this->assertStringContainsString('2222', (string) $log->after_json);
    }
}
