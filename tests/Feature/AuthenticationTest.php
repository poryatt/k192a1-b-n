<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_guests_are_redirected_to_the_persian_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/employees')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('ورود به کابین')
            ->assertSee('dir="rtl"', false);
    }

    public function test_an_active_user_can_log_in_and_reaches_the_dashboard(): void
    {
        $company = $this->makeCompany(['name' => 'شرکت آزمون']);
        $user = $this->makeUser($company, 'owner', ['email' => 'owner@example.test']);

        $response = $this->post('/login', [
            'email' => 'owner@example.test',
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.login',
            'user_id' => $user->id,
            'company_id' => $company->id,
        ]);

        $this->get('/dashboard')->assertOk()->assertSee('شرکت آزمون');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $company = $this->makeCompany();
        $this->makeUser($company, 'owner', ['email' => 'owner@example.test']);

        $this->from('/login')->post('/login', [
            'email' => 'owner@example.test',
            'password' => 'wrong-password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_users_cannot_log_in(): void
    {
        $company = $this->makeCompany();
        $this->makeUser($company, 'owner', [
            'email' => 'disabled@example.test',
            'status' => 'suspended',
        ]);

        $this->from('/login')->post('/login', [
            'email' => 'disabled@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_email_is_normalized_to_lowercase(): void
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner', ['email' => 'owner@example.test']);

        $this->post('/login', [
            'email' => 'OWNER@EXAMPLE.TEST',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_a_suspended_user_with_an_existing_session_is_logged_out_on_the_next_request(): void
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner');

        $this->actingAs($user);

        $user->forceFill(['status' => 'suspended'])->save();

        $this->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_user_can_log_out_and_the_event_is_audited(): void
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner');

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.logout',
            'user_id' => $user->id,
        ]);
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'nobody@example.test',
                'password' => 'wrong-password',
            ]);
        }

        $this->post('/login', [
            'email' => 'nobody@example.test',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }
}
