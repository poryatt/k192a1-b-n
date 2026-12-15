<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class CompanyOnboardingTest extends TestCase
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
            'company_name' => 'شرکت نوپای آزمون',
            'national_id' => '10101010101',
            'registration_no' => 'REG-9001',
            'name' => 'سارا محمدی',
            'email' => 'owner@newcompany.test',
            'password' => 'Strong!Pass1405',
            'password_confirmation' => 'Strong!Pass1405',
        ], $overrides);
    }

    public function test_guest_can_onboard_a_company_with_owner_and_default_branch(): void
    {
        $this->get('/onboarding')
            ->assertOk()
            ->assertSee('ایجاد شرکت')
            ->assertSee('dir="rtl"', false);

        $response = $this->post('/onboarding', $this->payload());

        $response->assertRedirect('/dashboard')->assertSessionHasNoErrors();

        $company = Company::withoutGlobalScopes()->where('national_id', '10101010101')->firstOrFail();
        $this->assertSame('شرکت نوپای آزمون', $company->name);
        $this->assertSame('REG-9001', $company->registration_no);
        $this->assertSame('Asia/Tehran', $company->timezone);

        $branch = Branch::withoutGlobalScopes()->where('company_id', $company->id)->sole();
        $this->assertSame('دفتر مرکزی', $branch->name);
        $this->assertSame('HQ', $branch->code);

        $owner = User::query()->where('email', 'owner@newcompany.test')->firstOrFail();
        $this->assertSame($company->id, $owner->company_id);
        $this->assertTrue($owner->hasRole('owner'));
        $this->assertNotNull($owner->last_login_at);
        $this->assertAuthenticatedAs($owner);

        $log = DB::table('audit_logs')
            ->where('action', 'company.onboarded')
            ->where('entity_id', $company->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertSame($company->id, (int) $log->company_id);
        $this->assertStringNotContainsString('Strong!Pass1405', (string) $log->after_json);

        $this->get('/dashboard')->assertOk();
    }

    public function test_onboarding_normalizes_persian_digits_and_rejects_duplicate_identifiers(): void
    {
        $existing = $this->makeCompany([
            'national_id' => '10101010101',
            'registration_no' => 'REG-100',
        ]);

        $this->post('/onboarding', $this->payload([
            'national_id' => '۱۰۱۰۱۰۱۰۱۰۱',
            'registration_no' => 'REG-200',
            'email' => 'other@newcompany.test',
        ]))->assertSessionHasErrors('national_id');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first('national_id'));

        $this->post('/onboarding', $this->payload([
            'national_id' => '20202020202',
            'registration_no' => 'REG-100',
            'email' => 'other@newcompany.test',
        ]))->assertSessionHasErrors('registration_no');
        $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first('registration_no'));

        $this->makeUser($existing, 'owner', ['email' => 'taken@newcompany.test']);

        $this->post('/onboarding', $this->payload([
            'national_id' => '30303030303',
            'registration_no' => 'REG-300',
            'email' => 'TAKEN@newcompany.test',
        ]))->assertSessionHasErrors('email');

        $this->assertDatabaseCount('companies', 1);
        $this->assertDatabaseMissing('companies', ['national_id' => '20202020202']);
        $this->assertGuest();
    }

    public function test_onboarding_rejects_invalid_input_with_persian_messages(): void
    {
        $this->from('/onboarding')
            ->post('/onboarding', [
                'company_name' => '',
                'national_id' => 'abc',
                'registration_no' => '',
                'name' => '',
                'email' => 'not-an-email',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect('/onboarding')
            ->assertSessionHasErrors(['company_name', 'national_id', 'registration_no', 'name', 'email', 'password']);

        foreach (['national_id', 'email', 'password'] as $field) {
            $this->assertMatchesRegularExpression('/[\x{0600}-\x{06FF}]/u', session('errors')->first($field));
        }

        $this->assertDatabaseCount('companies', 0);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    public function test_authenticated_users_are_redirected_away_from_onboarding(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->get('/onboarding')->assertRedirect('/dashboard');
        $this->actingAs($owner)->post('/onboarding', $this->payload(['email' => 'another@newcompany.test']))
            ->assertRedirect('/dashboard');

        $this->assertDatabaseMissing('companies', ['national_id' => '10101010101']);
    }

    public function test_onboarding_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/onboarding', ['email' => 'invalid'])->assertSessionHasErrors('email');
        }

        $this->post('/onboarding', ['email' => 'invalid'])->assertStatus(429);
    }
}
