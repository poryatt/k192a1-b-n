<?php

namespace Tests\Feature;

use App\Exceptions\Payroll\InvalidPayrollRuleValue;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Time\InvalidWorkingDayRange;
use App\Http\Middleware\SecurityHeaders;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Policies\CompanyPolicy;
use App\Services\Identity\UserService;
use App\Support\Audit\AuditMap;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class SecurityAuditHardeningTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function companylessUser(string $role = 'owner'): User
    {
        $company = $this->makeCompany();
        $user = $this->makeUser($company, $role);
        $user->forceFill(['company_id' => null])->save();

        return $user->refresh();
    }

    public function test_companyless_authenticated_user_is_forbidden_on_tenant_routes(): void
    {
        $user = $this->companylessUser('owner');

        $this->actingAs($user)->get('/dashboard')->assertForbidden();
        $this->actingAs($user)->get('/organization')->assertForbidden();
        $this->actingAs($user)
            ->getJson('/dashboard')
            ->assertForbidden()
            ->assertJson(['message' => 'حساب کاربری به هیچ شرکتی متصل نیست.']);

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'auth.logout',
            'user_id' => $user->id,
            'company_id' => null,
        ]);
    }

    public function test_company_scoped_queries_fail_closed_for_companyless_users(): void
    {
        $company = $this->makeCompany();
        Branch::factory()->create(['company_id' => $company->id]);
        $this->makeEmployee($company);
        AuditLog::record('branch.created', Branch::class, 1, $company->id);

        $user = $this->companylessUser('owner');
        $this->actingAs($user);

        $this->assertSame(0, Branch::query()->count());
        $this->assertSame(0, Employee::query()->count());
        $this->assertSame(0, AuditLog::query()->count());
        $this->assertSame(1, Branch::withoutGlobalScopes()->count());
    }

    public function test_companyless_user_cannot_create_a_tenant_row_without_company(): void
    {
        $company = $this->makeCompany();
        $user = $this->companylessUser('owner');
        $this->actingAs($user);

        try {
            Branch::query()->create(['name' => 'شعبهٔ بدون شرکت', 'code' => 'NO-CO']);
            $this->fail('Companyless user must not create a tenant row without a company.');
        } catch (AuthorizationException $e) {
            $this->assertSame('حساب کاربری به هیچ شرکتی متصل نیست.', $e->getMessage());
        }

        try {
            Branch::query()->create([
                'company_id' => $company->id,
                'name' => 'شعبهٔ شرکت دیگر',
                'code' => 'EXPLICIT-CO',
            ]);
            $this->fail('Companyless user must not create a tenant row with an explicit company.');
        } catch (AuthorizationException $e) {
            $this->assertSame('حساب کاربری به هیچ شرکتی متصل نیست.', $e->getMessage());
        }

        $this->assertDatabaseMissing('branches', ['code' => 'NO-CO']);
        $this->assertDatabaseMissing('branches', ['code' => 'EXPLICIT-CO']);
    }

    public function test_companyless_accountant_cannot_read_audit_logs(): void
    {
        $company = $this->makeCompany();
        AuditLog::record('branch.created', Branch::class, 1, $company->id, after: ['name' => 'شعبهٔ محرمانه']);
        AuditLog::record('system.seeded', Company::class, $company->id, null, after: ['name' => 'سیستمی']);

        $user = $this->companylessUser('accountant');
        $this->assertTrue($user->can('audit.view'));

        $this->actingAs($user)->get('/audit-logs')->assertForbidden();
        $this->assertSame(0, AuditLog::query()->count());
        $this->assertSame(0, AuditLog::query()->whereNull('company_id')->count());
    }

    public function test_audit_reads_are_scoped_to_the_actor_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');

        $own = AuditLog::record('branch.created', Branch::class, 1, $companyA->id, after: ['name' => 'شعبهٔ خودی']);
        $foreign = AuditLog::record('branch.created', Branch::class, 2, $companyB->id, after: ['name' => 'شعبهٔ بیگانه']);

        $this->actingAs($ownerA);

        $this->assertSame(1, AuditLog::query()->count());
        $this->assertNull(AuditLog::query()->whereKey($foreign->id)->first());
        $this->assertNotNull(AuditLog::query()->whereKey($own->id)->first());

        $this->get('/audit-logs')
            ->assertOk()
            ->assertSee('شعبهٔ خودی')
            ->assertDontSee('شعبهٔ بیگانه');

        Auth::logout();
        $this->assertSame(2, AuditLog::query()->count());
    }

    public function test_audit_view_gates_the_shell_activity_bell_end_to_end(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        AuditLog::record('branch.created', Branch::class, 1, $company->id, after: ['name' => 'شعبهٔ تازه']);

        foreach ([$owner, $accountant] as $user) {
            $response = $this->actingAs($user)->get('/dashboard')->assertOk();

            $response->assertSee('class="notif"', false);
            $response->assertSee('notif__panel', false);
            $response->assertSee('آخرین رویدادها');
            $response->assertSee('همهٔ رویدادها');
            $response->assertSee('href="'.route('audit.index').'"', false);
        }
    }

    public function test_hr_receives_no_audit_bell_labels_count_or_markup(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');

        AuditLog::record('branch.created', Branch::class, 1, $company->id, after: ['name' => 'شعبهٔ محرمانه']);

        $response = $this->actingAs($hr)->get('/dashboard')->assertOk();
        $header = Str::between($response->getContent(), '<header', '</header>');

        $response->assertDontSee('class="notif"', false);
        $response->assertDontSee('notif__', false);
        $response->assertDontSee('اعلان تازه‌ای نیست.');
        $response->assertDontSee('همهٔ رویدادها');
        $response->assertDontSee('aria-label="اعلان‌ها"', false);
        $this->assertStringNotContainsString('آخرین رویدادها', $header);
        $this->assertStringNotContainsString('همهٔ رویدادها', $header);
    }

    public function test_audit_record_captures_request_id_actor_role_user_agent_and_reason(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        Route::middleware('web')->get('/_test/s01-audit-context', function (): string {
            AuditLog::record(
                action: 'test.context',
                entityType: User::class,
                entityId: 1,
                after: ['ok' => true],
                reason: 'manual-check',
            );

            return 'ok';
        });

        $this->actingAs($owner)
            ->withHeaders([
                'X-Request-Id' => 'Req_12345-abc',
                'User-Agent' => str_repeat('A', 300),
            ])
            ->get('/_test/s01-audit-context')
            ->assertOk();

        $log = AuditLog::withoutGlobalScopes()->where('action', 'test.context')->firstOrFail();

        $this->assertSame('Req_12345-abc', $log->request_id);
        $this->assertSame('owner', $log->actor_role);
        $this->assertSame(255, strlen((string) $log->user_agent));
        $this->assertNotNull($log->ip);
        $this->assertSame('manual-check', $log->reason);
        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame($company->id, $log->company_id);
    }

    public function test_request_id_header_is_preserved_when_valid_and_replaced_when_invalid(): void
    {
        $valid = 'Req_Valid-1234';

        $this->withHeader('X-Request-Id', $valid)
            ->get('/')
            ->assertOk()
            ->assertHeader('X-Request-Id', $valid);

        foreach (['short', str_repeat('a', 65), 'bad/slash!', 'bad space!'] as $invalid) {
            $response = $this->withHeader('X-Request-Id', $invalid)->get('/')->assertOk();
            $header = $response->headers->get('X-Request-Id');

            $this->assertNotSame($invalid, $header);
            $this->assertMatchesRegularExpression(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/',
                (string) $header,
            );
        }
    }

    public function test_audit_sensitive_keys_are_redacted_on_write_and_read(): void
    {
        $payload = [
            'password' => 'secret-password',
            'remember_token' => 'secret-token',
            'national_id' => '0012345678',
            'national_id_encrypted' => 'enc-id',
            'national_id_hash' => 'hash-id',
            'bank_account' => '6037991234',
            'bank_account_encrypted' => 'enc-bank',
            'bank_iban' => 'IR123456789',
            'bank_card' => '6037000000',
            'sheba' => 'IR000000000000000000000001',
            'sheba_encrypted' => 'enc-sheba',
            'safe' => 'visible',
            'nested' => [
                'password' => 'nested-secret',
                'keep' => ['bank_account' => 'nested-bank', 'visible' => true],
            ],
        ];

        $redacted = AuditLog::redactPayload($payload);

        foreach ([
            'password', 'remember_token', 'national_id', 'national_id_encrypted',
            'national_id_hash', 'bank_account', 'bank_account_encrypted',
            'bank_iban', 'bank_card', 'sheba', 'sheba_encrypted',
        ] as $key) {
            $this->assertSame(AuditLog::REDACTED, $redacted[$key], "Key [{$key}] must be redacted.");
        }

        $this->assertSame('visible', $redacted['safe']);
        $this->assertSame(AuditLog::REDACTED, $redacted['nested']['password']);
        $this->assertSame(AuditLog::REDACTED, $redacted['nested']['keep']['bank_account']);
        $this->assertTrue($redacted['nested']['keep']['visible']);

        $company = $this->makeCompany();
        $log = AuditLog::record(
            action: 'employee.updated',
            entityType: Employee::class,
            entityId: 1,
            companyId: $company->id,
            before: ['bank_account' => 'old-secret-account', 'name' => 'قدیمی'],
            after: [
                'password' => 'top-secret-password',
                'bank_iban' => 'IR-SECRET-IBAN',
                'nested' => ['national_id' => '0098765432', 'label' => 'ok'],
            ],
        );

        $raw = (string) DB::table('audit_logs')->where('id', $log->id)->value('after_json');
        $this->assertStringNotContainsString('top-secret-password', $raw);
        $this->assertStringNotContainsString('IR-SECRET-IBAN', $raw);
        $this->assertStringNotContainsString('0098765432', $raw);
        $this->assertStringContainsString(AuditLog::REDACTED, $raw);

        $loaded = AuditLog::withoutGlobalScopes()->findOrFail($log->id);
        $this->assertSame(AuditLog::REDACTED, $loaded->after_json['password']);
        $this->assertSame(AuditLog::REDACTED, $loaded->after_json['bank_iban']);
        $this->assertSame(AuditLog::REDACTED, $loaded->after_json['nested']['national_id']);
        $this->assertSame('ok', $loaded->after_json['nested']['label']);
        $this->assertSame(AuditLog::REDACTED, $loaded->before_json['bank_account']);

        DB::table('audit_logs')->insert([
            'company_id' => $company->id,
            'user_id' => null,
            'action' => 'legacy.event',
            'entity_type' => Branch::class,
            'entity_id' => 1,
            'before_json' => json_encode(['national_id' => 'legacy-secret-id', 'name' => 'قدیمی'], JSON_UNESCAPED_UNICODE),
            'after_json' => json_encode(['password' => 'legacy-secret-password'], JSON_UNESCAPED_UNICODE),
            'reason' => null,
            'request_id' => null,
            'ip' => null,
            'created_at' => now()->toDateTimeString(),
        ]);

        $legacy = AuditLog::withoutGlobalScopes()->where('action', 'legacy.event')->firstOrFail();
        $this->assertSame(AuditLog::REDACTED, $legacy->before_json['national_id']);
        $this->assertSame('قدیمی', $legacy->before_json['name']);
        $this->assertSame(AuditLog::REDACTED, $legacy->after_json['password']);
    }

    public function test_audit_raw_json_disclosure_never_shows_sensitive_values(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        AuditLog::record(
            action: 'employee.updated',
            entityType: Employee::class,
            entityId: 1,
            companyId: $company->id,
            before: [
                'name' => 'قدیمی',
            ],
            after: [
                'national_id' => '0098765432',
                'bank_account' => '6037000000',
                'nested' => ['sheba' => 'IR000000000000000000000001', 'password' => 'SecretPass'],
                'name' => 'جدید',
            ],
        );

        $response = $this->actingAs($owner)->get('/audit-logs')->assertOk();

        $response->assertSee('جزئیات تغییر');
        $response->assertSee('نمایش دادهٔ خام');
        $response->assertSee('فقط خواندنی');
        $response->assertSee('پوشیده');
        $response->assertSee('***');
        $response->assertDontSee('0098765432');
        $response->assertDontSee('0012345678');
        $response->assertDontSee('6037000000');
        $response->assertDontSee('6037991234');
        $response->assertDontSee('IR000000000000000000000001');
        $response->assertDontSee('SecretPass');
    }

    public function test_audit_log_rejects_update_and_delete_and_exposes_no_write_route(): void
    {
        $company = $this->makeCompany();
        $log = AuditLog::record('branch.created', Branch::class, 1, $company->id, after: ['name' => 'x']);

        try {
            $log->reason = 'changed';
            $log->save();
            $this->fail('Audit log update must throw LogicException.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('قابل ویرایش نیست', $e->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Audit log delete must throw LogicException.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('قابل حذف نیست', $e->getMessage());
        }

        $this->assertDatabaseHas('audit_logs', ['id' => $log->id, 'reason' => null]);

        $auditRoutes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route): bool => $route->uri() === 'audit-logs');

        $this->assertGreaterThan(0, $auditRoutes->count());

        foreach ($auditRoutes as $route) {
            foreach ($route->methods() as $method) {
                $this->assertContains($method, ['GET', 'HEAD']);
            }
        }
    }

    public function test_failed_login_is_audited_without_password_or_plain_email(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner', ['email' => 'owner@example.test']);
        $disabled = $this->makeUser($company, 'owner', [
            'email' => 'disabled@example.test',
            'status' => 'suspended',
        ]);

        $this->from('/login')->post('/login', [
            'email' => ' OWNER@Example.TEST ',
            'password' => 'wrong-secret-password',
        ])->assertRedirect('/login')->assertSessionHasErrors([
            'email' => 'ایمیل یا رمز عبور نادرست است.',
        ]);

        $this->assertGuest();

        $normalized = 'owner@example.test';
        $log = AuditLog::withoutGlobalScopes()
            ->where('action', 'audit.login_failed')
            ->where('entity_id', $owner->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(hash('sha256', $normalized), $log->after_json['email_sha256']);
        $this->assertSame('invalid_credentials', $log->reason);
        $this->assertSame($company->id, $log->company_id);

        $raw = (string) DB::table('audit_logs')->where('id', $log->id)->value('after_json');
        $this->assertStringNotContainsString($normalized, $raw);
        $this->assertStringNotContainsString('OWNER@Example.TEST', $raw);
        $this->assertStringNotContainsString('wrong-secret-password', $raw);
        $this->assertStringNotContainsString('"email"', $raw);

        $this->from('/login')->post('/login', [
            'email' => $disabled->email,
            'password' => 'password',
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->assertGuest();

        $inactiveLog = AuditLog::withoutGlobalScopes()
            ->where('action', 'audit.login_failed')
            ->where('entity_id', $disabled->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame(hash('sha256', $disabled->email), $inactiveLog->after_json['email_sha256']);
        $this->assertSame('inactive_account', $inactiveLog->reason);
        $this->assertSame($company->id, $inactiveLog->company_id);

        $inactiveRaw = (string) DB::table('audit_logs')->where('id', $inactiveLog->id)->value('after_json');
        $this->assertStringNotContainsString($disabled->email, $inactiveRaw);
        $this->assertStringNotContainsString('password', $inactiveRaw);
    }

    public function test_failed_login_for_unknown_email_is_audited_without_company(): void
    {
        $this->from('/login')->post('/login', [
            'email' => ' UNKNOWN@Example.TEST ',
            'password' => 'unknown-secret-password',
        ])->assertRedirect('/login')->assertSessionHasErrors([
            'email' => 'ایمیل یا رمز عبور نادرست است.',
        ]);

        $this->assertGuest();

        $log = AuditLog::withoutGlobalScopes()
            ->where('action', 'audit.login_failed')
            ->latest('id')
            ->firstOrFail();

        $this->assertNull($log->company_id);
        $this->assertNull($log->user_id);
        $this->assertSame(hash('sha256', 'unknown@example.test'), $log->after_json['email_sha256']);
        $this->assertSame('invalid_credentials', $log->reason);

        $raw = (string) DB::table('audit_logs')->where('id', $log->id)->value('after_json');
        $this->assertStringNotContainsString('unknown@example.test', $raw);
        $this->assertStringNotContainsString('UNKNOWN@Example.TEST', $raw);
        $this->assertStringNotContainsString('unknown-secret-password', $raw);
    }

    public function test_login_is_throttled_per_account_across_ips(): void
    {
        $company = $this->makeCompany();
        $this->makeUser($company, 'owner', ['email' => 'throttle@example.test']);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.'.$attempt])
                ->post('/login', [
                    'email' => 'throttle@example.test',
                    'password' => 'wrong-password',
                ]);

            $this->assertNotSame(429, $response->status(), "Attempt {$attempt} should be below the account limit.");
        }

        $blocked = $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.99'])
            ->post('/login', [
                'email' => 'THROTTLE@Example.TEST',
                'password' => 'wrong-password',
            ]);

        $blocked->assertStatus(429)->assertSee('کمی صبر کنید');

        $this->makeUser($company, 'owner', ['email' => 'cleared@example.test']);

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.20.40.'.$attempt])
                ->post('/login', [
                    'email' => 'cleared@example.test',
                    'password' => 'wrong-password',
                ])->assertStatus(302);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.40.55'])
            ->post('/login', [
                'email' => 'cleared@example.test',
                'password' => 'password',
            ])->assertRedirect('/dashboard');

        $this->post('/logout')->assertRedirect('/login');

        $this->withServerVariables(['REMOTE_ADDR' => '10.20.40.56'])
            ->post('/login', [
                'email' => 'cleared@example.test',
                'password' => 'wrong-password',
            ])->assertStatus(302);
    }

    public function test_write_requests_share_a_uniform_persian_429_throttle(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        for ($request = 1; $request <= 60; $request++) {
            $response = $this->actingAs($owner)->post('/settings/users', []);

            $this->assertSame(302, $response->status(), "Write request {$request} should pass the uniform quota.");
        }

        $this->actingAs($owner)
            ->post('/settings/users', [])
            ->assertStatus(429)
            ->assertSee('کمی صبر کنید');
    }

    public function test_owner_idle_timeout_invalidates_the_session(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($owner)
            ->withSession([SecurityHeaders::LAST_ACTIVITY_KEY => now()->subMinutes(31)->timestamp])
            ->get('/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'نشست شما به دلیل بی‌فعالی طولانی بسته شد؛ دوباره وارد شوید.',
            ]);

        $this->assertGuest();

        $this->actingAs($accountant)
            ->withSession([SecurityHeaders::LAST_ACTIVITY_KEY => now()->subMinutes(31)->timestamp])
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_security_headers_and_correlation_id_are_added_to_web_responses(): void
    {
        $response = $this->withHeader('X-Request-Id', 'Req-Header-1234')->get('/');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->assertHeader(
            'Content-Security-Policy',
            "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        );
        $response->assertHeader('X-Request-Id', 'Req-Header-1234');
        $this->assertFalse($response->headers->has('Strict-Transport-Security'));

        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertFalse((bool) config('session.secure'));

        $cookie = collect($response->headers->getCookies())
            ->first(fn ($cookie): bool => $cookie->getName() === config('session.cookie'));

        $this->assertNotNull($cookie, 'Session cookie must be present on web responses.');
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('lax', $cookie->getSameSite());
        $this->assertFalse($cookie->isSecure());
    }

    public function test_health_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_error_page_500_shows_stable_code_and_correlation_id(): void
    {
        Route::middleware('web')->get('/_test/s01-error-500', function (): never {
            throw new RuntimeException('Sensitive-detail-S01-must-not-leak');
        });

        $response = $this->withHeader('X-Request-Id', 'Corr-500-Test-123')
            ->get('/_test/s01-error-500');

        $response->assertStatus(500);
        $response->assertHeader('X-Request-Id', 'Corr-500-Test-123');
        $response->assertSee('خطای پیش‌بینی‌نشده رخ داد');
        $response->assertSee('کد خطا: E-500');
        $response->assertSee('شناسهٔ پیگیری: Corr-500-Test-123');
        $response->assertSee('این شناسه را هنگام تماس با پشتیبانی اعلام کنید.');
        $response->assertDontSee('Sensitive-detail-S01-must-not-leak');
        $response->assertDontSee(base_path());
    }

    public function test_domain_exceptions_render_persian_422_with_correlation_id(): void
    {
        Route::middleware('web')->get('/_test/s01-domain-web', function (): never {
            throw InvalidWorkingDayRange::reversed();
        });

        Route::middleware('web')->get('/_test/s01-domain-json', function (): never {
            throw InvalidWorkingDayRange::reversed();
        });

        $message = 'تاریخ شروع بازه نمی‌تواند بعد از تاریخ پایان آن باشد.';

        $json = $this->withHeader('X-Request-Id', 'Corr-Domain-123')
            ->getJson('/_test/s01-domain-json');

        $json->assertStatus(422);
        $json->assertHeader('X-Request-Id', 'Corr-Domain-123');
        $json->assertExactJson([
            'message' => $message,
            'code' => 'E-DOMAIN',
            'correlation_id' => 'Corr-Domain-123',
        ]);

        $web = $this->from('/dashboard')->get('/_test/s01-domain-web');

        $web->assertRedirect('/dashboard');
        $web->assertSessionHasErrors(['domain' => $message]);

        $handler = app(ExceptionHandler::class);

        foreach ([
            InvalidPayrollRuleValue::forType('base', 'bool'),
            MissingRulePack::forDate(null, '2026-01-01'),
        ] as $exception) {
            $request = Request::create('/test-domain', 'GET', [], [], [], [
                'HTTP_ACCEPT' => 'application/json',
            ]);
            $response = $handler->render($request, $exception);

            $this->assertSame(422, $response->getStatusCode());
            $payload = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame('E-DOMAIN', $payload['code']);
            $this->assertSame($exception->getMessage(), $payload['message']);
            $this->assertNotEmpty($payload['correlation_id']);
        }
    }

    public function test_csrf_token_is_required_for_state_changing_web_posts(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->post('/login', [
                'email' => 'csrf@example.test',
                'password' => 'password',
            ])->assertStatus(419);
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }

    public function test_last_owner_deactivation_is_refused_inside_the_service_transaction(): void
    {
        $company = $this->makeCompany();
        $firstOwner = $this->makeUser($company, 'owner', ['email' => 'owner1@example.test']);
        $secondOwner = $this->makeUser($company, 'owner', ['email' => 'owner2@example.test']);
        $service = app(UserService::class);
        $message = 'آخرین مالک فعال شرکت را نمی‌توان غیرفعال کرد؛ ابتدا مالک فعال دیگری تعیین کنید.';

        try {
            $service->deactivate($firstOwner);
        } catch (ValidationException) {
            $this->fail('First deactivation must succeed while two active owners exist.');
        }

        $this->assertSame('suspended', $firstOwner->fresh()->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.deactivated',
            'entity_id' => $firstOwner->id,
        ]);

        try {
            $service->deactivate($secondOwner);
            $this->fail('Last active owner deactivation must be refused.');
        } catch (ValidationException $e) {
            $this->assertSame([$message], $e->errors()['user'] ?? []);
        }

        $this->assertSame('active', $secondOwner->fresh()->status);
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'user.deactivated',
            'entity_id' => $secondOwner->id,
        ]);

        $singleCompany = $this->makeCompany();
        $onlyOwner = $this->makeUser($singleCompany, 'owner', ['email' => 'only@example.test']);

        try {
            $service->deactivate($onlyOwner);
            $this->fail('Single active owner deactivation must be refused.');
        } catch (ValidationException $e) {
            $this->assertSame([$message], $e->errors()['user'] ?? []);
        }

        $this->assertSame('active', $onlyOwner->fresh()->status);
    }

    public function test_dead_company_policy_view_method_is_removed(): void
    {
        $this->assertFalse(method_exists(CompanyPolicy::class, 'view'));
        $this->assertTrue(method_exists(CompanyPolicy::class, 'update'));
    }

    public function test_audit_map_sensitive_keys_cover_encrypted_employee_fields(): void
    {
        $expected = [
            'password',
            'remember_token',
            'national_id',
            'national_id_encrypted',
            'national_id_hash',
            'bank_account',
            'bank_account_encrypted',
            'bank_iban',
            'bank_card',
            'sheba',
            'sheba_encrypted',
        ];

        $actual = array_values(AuditMap::all()['sensitive']);

        $this->assertSame($expected, $actual);

        foreach ([
            'national_id_encrypted',
            'national_id_hash',
            'bank_account_encrypted',
            'bank_iban',
            'bank_card',
            'sheba_encrypted',
        ] as $key) {
            $this->assertContains($key, $actual);
        }
    }
}
