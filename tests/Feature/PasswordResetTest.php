<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const GENERIC_STATUS = 'اگر این ایمیل در سامانه ثبت شده باشد، پیوند بازیابی رمز عبور ارسال می‌شود.';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_guest_can_request_a_reset_link_without_account_enumeration(): void
    {
        Notification::fake();

        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner', ['email' => 'owner@example.test']);

        $this->get('/forgot-password')
            ->assertOk()
            ->assertSee('بازیابی رمز عبور');

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => ' OWNER@EXAMPLE.TEST '])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', self::GENERIC_STATUS);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'owner@example.test']);

        $this->from('/forgot-password')
            ->post('/forgot-password', ['email' => 'nobody@example.test'])
            ->assertRedirect('/forgot-password')
            ->assertSessionHas('status', self::GENERIC_STATUS)
            ->assertSessionDoesntHaveErrors();
    }

    public function test_reset_link_requests_are_throttled(): void
    {
        Notification::fake();

        $company = $this->makeCompany();
        $this->makeUser($company, 'owner', ['email' => 'owner@example.test']);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/forgot-password', ['email' => 'owner@example.test'])->assertRedirect();
        }

        $this->post('/forgot-password', ['email' => 'owner@example.test'])->assertStatus(429);
    }

    public function test_valid_token_resets_the_password_once_revokes_sessions_and_is_audited(): void
    {
        Notification::fake();

        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner', [
            'email' => 'owner@example.test',
            'password' => 'Old!Passw0rd12',
            'remember_token' => 'old-remember-token',
        ]);

        DB::table('sessions')->insert([
            'id' => 'target-session',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();

        $token = null;
        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $this->assertIsString($token);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.password_reset_requested',
            'entity_id' => $user->id,
            'company_id' => $company->id,
        ]);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('تعیین رمز عبور تازه');

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New!Passw0rd34',
            'password_confirmation' => 'New!Passw0rd34',
        ])->assertRedirect('/login')->assertSessionHas('status');

        $user->refresh();
        $this->assertTrue(Hash::check('New!Passw0rd34', $user->password));
        $this->assertNotSame('old-remember-token', $user->remember_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);

        $audit = AuditLog::query()->where('action', 'auth.password_reset')->latest('id')->firstOrFail();
        $this->assertSame($user->id, $audit->entity_id);
        $this->assertStringNotContainsString($token, json_encode($audit->after_json));

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'Another!Passw0rd56',
            'password_confirmation' => 'Another!Passw0rd56',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'Old!Passw0rd12',
        ])->assertSessionHasErrors('email');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'New!Passw0rd34',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_token_is_rejected(): void
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner', [
            'email' => 'owner@example.test',
            'password' => 'Old!Passw0rd12',
        ]);

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('expired-token'),
            'created_at' => now()->subMinutes(61),
        ]);

        $this->post(route('password.store'), [
            'token' => 'expired-token',
            'email' => $user->email,
            'password' => 'New!Passw0rd34',
            'password_confirmation' => 'New!Passw0rd34',
        ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('Old!Passw0rd12', $user->fresh()->password));
    }

    public function test_reset_rejects_weak_or_mismatched_passwords_without_consuming_the_token(): void
    {
        Notification::fake();

        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner', [
            'email' => 'owner@example.test',
            'password' => 'Old!Passw0rd12',
        ]);

        $this->post('/forgot-password', ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo(
            $user,
            ResetPasswordNotification::class,
            function (ResetPasswordNotification $notification) use (&$token): bool {
                $token = $notification->token;

                return true;
            },
        );

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors(['password' => 'رمز عبور باید حداقل ۱۲ نویسه باشد.']);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New!Passw0rd34',
            'password_confirmation' => 'Different!Passw0rd34',
        ])->assertSessionHasErrors(['password' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.']);

        $this->assertTrue(Hash::check('Old!Passw0rd12', $user->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_reset_notification_is_persian_and_points_to_the_reset_route(): void
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, 'owner', ['name' => 'مدیر آزمون']);

        $notification = new ResetPasswordNotification('sample-token');
        $mail = $notification->toMail($user);

        $this->assertSame('بازیابی رمز عبور — کابین', $mail->subject);
        $this->assertSame(route('password.reset', ['token' => 'sample-token', 'email' => $user->email]), $mail->actionUrl);
        $this->assertStringContainsString('مدیر آزمون', (string) $mail->greeting);
    }
}
