<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function userPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'کارشناس تازه',
            'email' => 'new.user@example.test',
            'role' => 'accountant',
            'password' => 'Strong!Passw0rd12',
            'password_confirmation' => 'Strong!Passw0rd12',
        ], $overrides);
    }

    public function test_owner_can_view_only_users_from_their_own_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $owner = $this->makeUser($companyA, 'owner');
        $colleague = $this->makeUser($companyA, 'accountant', [
            'name' => 'همکار خودی',
            'email' => 'colleague@example.test',
        ]);
        $foreign = $this->makeUser($companyB, 'accountant', [
            'name' => 'همکار بیگانه',
            'email' => 'foreign@example.test',
        ]);

        $this->actingAs($owner)
            ->get('/settings/users')
            ->assertOk()
            ->assertSee('همکار خودی')
            ->assertSee($colleague->email)
            ->assertDontSee('همکار بیگانه')
            ->assertDontSee($foreign->email)
            ->assertSee('افزودن کاربر');
    }

    public function test_owner_can_create_a_user_in_their_company_with_a_role_and_audit(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload())
            ->assertRedirect('/settings/users');

        $created = User::query()->where('email', 'new.user@example.test')->firstOrFail();

        $this->assertSame($company->id, $created->company_id);
        $this->assertSame('active', $created->status);
        $this->assertTrue($created->hasRole('accountant'));
        $this->assertFalse($created->hasRole('owner'));
        $this->assertTrue(Hash::check('Strong!Passw0rd12', $created->password));
        $this->assertNotSame('Strong!Passw0rd12', $created->getRawOriginal('password'));

        $log = DB::table('audit_logs')->where('action', 'user.created')->where('entity_id', $created->id)->first();
        $this->assertNotNull($log);
        $this->assertSame($company->id, (int) $log->company_id);
        $this->assertStringContainsString('accountant', (string) $log->after_json);
        $this->assertStringNotContainsString('Strong!Passw0rd12', (string) $log->after_json);
        $this->assertStringNotContainsString('password', (string) $log->after_json);
    }

    public function test_a_created_user_can_log_in_with_the_assigned_password(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload())
            ->assertRedirect('/settings/users');

        $created = User::query()->where('email', 'new.user@example.test')->firstOrFail();

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'NEW.USER@EXAMPLE.TEST',
            'password' => 'Strong!Passw0rd12',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($created);
    }

    public function test_email_is_normalized_before_uniqueness_validation_and_storage(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner', ['email' => 'taken@example.test']);

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload(['email' => ' TAKEN@EXAMPLE.TEST ']))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload(['email' => ' New.User@Example.Test ']))
            ->assertRedirect('/settings/users');

        $created = User::query()->where('email', 'new.user@example.test')->firstOrFail();
        $this->assertSame('new.user@example.test', $created->email);
    }

    public function test_creating_a_user_rejects_duplicate_email_weak_password_and_unknown_role(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner', ['email' => 'taken@example.test']);

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload(['email' => 'taken@example.test']))
            ->assertSessionHasErrors('email');

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload([
                'email' => 'weak@example.test',
                'password' => 'short',
                'password_confirmation' => 'short',
            ]))
            ->assertSessionHasErrors('password');

        $this->actingAs($owner)
            ->post('/settings/users', $this->userPayload([
                'email' => 'role@example.test',
                'role' => 'super-admin',
            ]))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'weak@example.test']);
        $this->assertDatabaseMissing('users', ['email' => 'role@example.test']);
    }

    public function test_owner_can_deactivate_and_reactivate_a_user_with_audit_and_session_revocation(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $target = $this->makeUser($company, 'accountant', [
            'email' => 'target@example.test',
            'remember_token' => 'remember-me',
        ]);

        DB::table('sessions')->insert([
            'id' => 'target-session',
            'user_id' => $target->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => 'payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($owner)
            ->post("/settings/users/{$target->id}/deactivate")
            ->assertRedirect('/settings/users');

        $target->refresh();
        $this->assertSame('suspended', $target->status);
        $this->assertNull($target->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'entity_id' => $target->id,
            'company_id' => $company->id,
        ]);

        $this->post('/logout');

        $this->from('/login')->post('/login', [
            'email' => 'target@example.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($owner)
            ->post("/settings/users/{$target->id}/activate")
            ->assertRedirect('/settings/users');

        $target->refresh();
        $this->assertSame('active', $target->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.activated',
            'entity_id' => $target->id,
            'company_id' => $company->id,
        ]);

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'target@example.test',
            'password' => 'password',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($target);
    }

    public function test_owner_cannot_deactivate_their_own_account_or_a_user_from_another_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $owner = $this->makeUser($companyA, 'owner');
        $foreign = $this->makeUser($companyB, 'accountant');

        $this->actingAs($owner)
            ->post("/settings/users/{$owner->id}/deactivate")
            ->assertForbidden();

        $this->assertSame('active', $owner->fresh()->status);

        $this->actingAs($owner)
            ->post("/settings/users/{$foreign->id}/deactivate")
            ->assertForbidden();

        $this->assertSame('active', $foreign->fresh()->status);
    }

    public function test_the_last_active_owner_cannot_be_deactivated_even_by_another_role_with_users_manage(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $hr = $this->makeUser($company, 'hr');
        $hr->givePermissionTo('users.manage');

        $this->actingAs($hr)
            ->from('/settings/users')
            ->post("/settings/users/{$owner->id}/deactivate")
            ->assertRedirect('/settings/users')
            ->assertSessionHasErrors('user');

        $this->assertSame('active', $owner->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'user.deactivated',
            'entity_id' => $owner->id,
        ]);
    }

    public function test_hr_and_accountant_cannot_access_user_administration(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');

        foreach ([$hr, $accountant] as $actor) {
            $this->actingAs($actor)->get('/settings/users')->assertForbidden();
            $this->actingAs($actor)->get('/settings/users/create')->assertForbidden();
            $this->actingAs($actor)
                ->post('/settings/users', $this->userPayload(['email' => 'blocked@example.test']))
                ->assertForbidden();
            $this->actingAs($actor)
                ->post("/settings/users/{$owner->id}/deactivate")
                ->assertForbidden();
        }

        $this->assertDatabaseMissing('users', ['email' => 'blocked@example.test']);
        $this->assertSame('active', $owner->fresh()->status);
    }

    public function test_audit_entries_for_users_never_store_credentials(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post('/settings/users', $this->userPayload([
            'email' => 'audit.user@example.test',
        ]));

        $log = AuditLog::query()->where('action', 'user.created')->latest('id')->firstOrFail();

        $this->assertStringNotContainsString('Strong!Passw0rd12', json_encode($log->after_json));
        $this->assertArrayNotHasKey('password', $log->after_json ?? []);
        $this->assertArrayNotHasKey('remember_token', $log->after_json ?? []);
    }
}
