<?php

namespace Tests\Feature;

use App\Http\Middleware\AssignRequestContext;
use App\Http\Middleware\AuthenticateAttendanceDevice;
use App\Http\Requests\Attendance\DevicePushRequest;
use App\Models\AttendanceDeviceToken;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\WorkweekDay;
use App\Services\Attendance\AttendanceDeviceAdapter;
use App\Services\Attendance\DeviceTokenService;
use App\Services\Attendance\HttpPushAttendanceDeviceAdapter;
use App\Support\Audit\AuditMap;
use App\Support\Jalali;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class AttendanceDeviceAdapterTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const HEADER = "employee_no,work_date,check_in,check_out\n";

    private const ROW = "EMP-1001,1405/09/05,08:00,17:00\n";

    private function configuredCompany(): Company
    {
        $company = $this->makeCompany();

        foreach (range(0, 6) as $weekday) {
            WorkweekDay::withoutGlobalScopes()->create([
                'company_id' => $company->id,
                'weekday' => $weekday,
                'is_working' => true,
            ]);
        }

        $this->makeEmployee($company, ['employee_no' => 'EMP-1001', 'hire_date' => '2020-01-01']);

        return $company;
    }

    private function period(Company $company, string $status = 'open'): PayPeriod
    {
        [$start, $end] = Jalali::monthBounds(1405, 9);

        return PayPeriod::factory()->create([
            'company_id' => $company->id,
            'year_jalali' => 1405,
            'month_jalali' => 9,
            'start_date' => $start,
            'end_date' => $end,
            'status' => $status,
        ]);
    }

    private function tokens(): DeviceTokenService
    {
        return app(DeviceTokenService::class);
    }

    /**
     * @return array{token: string, id: int, prefix: string, expires_at: ?string}
     */
    private function issue(Company $company): array
    {
        return $this->tokens()->issue($company, 'دستگاه ورودی');
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function push(?string $token, array $payload): TestResponse
    {
        $this->flushHeaders();
        $headers = $token === null ? [] : ['Authorization' => 'Bearer '.$token];

        return $this->postJson(route('attendance.device.push'), $payload, $headers);
    }

    /**
     * @return array<string, mixed>
     */
    private function csvPayload(PayPeriod $period, string $rows = self::ROW): array
    {
        return ['pay_period_id' => $period->id, 'format' => 'csv', 'csv' => self::HEADER.$rows];
    }

    public function test_issue_command_stores_only_hash_prints_token_once_and_validates_company_and_name(): void
    {
        $company = $this->makeCompany();

        $exit = Artisan::call('attendance:device-token', ['company_id' => $company->id, 'name' => 'گیت اصلی']);
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertSame(1, preg_match_all('/kdt_[0-9a-f]{64}/', $output, $matches));
        $plain = $matches[0][0];
        $token = AttendanceDeviceToken::query()->sole();
        $this->assertSame(hash('sha256', $plain), $token->token_hash);
        $this->assertSame(substr($plain, 0, 12), $token->token_prefix);
        $this->assertStringNotContainsString($plain, json_encode($token->getAttributes()));
        $this->assertStringNotContainsString($token->token_hash, $output);

        $this->assertSame(1, Artisan::call('attendance:device-token', ['company_id' => 999999, 'name' => 'x']));
        $this->assertStringContainsString('شرکت با این شناسه یافت نشد.', Artisan::output());
        $this->assertSame(1, Artisan::call('attendance:device-token', ['company_id' => $company->id, 'name' => ' ']));
        $this->assertSame(1, Artisan::call('attendance:device-token', [
            'company_id' => $company->id,
            'name' => 'x',
            '--expires-days' => '3651',
        ]));
        $this->assertSame(1, AttendanceDeviceToken::query()->count());
    }

    public function test_token_service_verify_accepts_active_and_rejects_missing_expired_revoked_or_inactive_company(): void
    {
        $company = $this->makeCompany();
        $issued = $this->issue($company);

        $verified = $this->tokens()->verify($issued['token']);
        $this->assertSame($issued['id'], $verified?->id);
        $this->assertNotNull($verified->fresh()->last_used_at);
        $this->assertNull($this->tokens()->verify(''));
        $this->assertNull($this->tokens()->verify('kdt_'.str_repeat('0', 64)));

        $verified->update(['expires_at' => now()->subMinute()]);
        $this->assertNull($this->tokens()->verify($issued['token']));

        $verified->update(['expires_at' => null]);
        $company->update(['status' => 'suspended']);
        $this->assertNull($this->tokens()->verify($issued['token']));

        $company->update(['status' => 'active']);
        $this->tokens()->revoke($verified);
        $this->assertNull($this->tokens()->verify($issued['token']));
    }

    public function test_middleware_returns_json_401_without_authenticating_and_accepts_bearer_and_header(): void
    {
        $issued = $this->issue($this->makeCompany());
        $middleware = app(AuthenticateAttendanceDevice::class);
        $next = fn () => response('ok');

        $denied = $middleware->handle(Request::create('/api/attendance/push', 'POST'), $next);
        $this->assertSame(401, $denied->getStatusCode());
        $this->assertStringContainsString('توکن دستگاه معتبر نیست.', (string) $denied->getContent());
        $this->assertStringContainsString('no-store', (string) $denied->headers->get('Cache-Control'));

        foreach (['HTTP_AUTHORIZATION' => 'Bearer '.$issued['token'], 'HTTP_X_DEVICE_TOKEN' => $issued['token']] as $key => $value) {
            $request = Request::create('/api/attendance/push', 'POST', server: [$key => $value]);
            $this->assertSame(200, $middleware->handle($request, $next)->getStatusCode());
            $this->assertSame($issued['id'], $request->attributes->get('attendance_device_token')->id);
        }

        $this->assertFalse(Auth::check());
    }

    public function test_push_endpoint_requires_middleware_token_and_rejects_missing_invalid(): void
    {
        $this->assertFalse((new DevicePushRequest)->authorize());
        $this->push(null, [])->assertStatus(401)->assertJsonPath('message', 'توکن دستگاه معتبر نیست.');
        $this->push('not-a-token', [])->assertStatus(401);
    }

    public function test_csv_push_feeds_existing_import_service_and_returns_batch_counts(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);
        $issued = $this->issue($company);

        $this->push($issued['token'], $this->csvPayload($period))
            ->assertStatus(201)
            ->assertJson(['pay_period_id' => $period->id, 'total_rows' => 1, 'accepted_rows' => 1, 'pending_rows' => 0, 'rejected_rows' => 0])
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $batch = AttendanceImportBatch::query()->sole();
        $this->assertSame('device-'.$issued['prefix'].'.csv', $batch->original_name);
        $this->assertNull($batch->imported_by);
        $this->assertSame(2, AttendancePunch::query()->where('company_id', $company->id)->count());
    }

    public function test_json_push_converts_rows_to_canonical_csv_and_keeps_pending_unknown_employee(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);

        $this->push($this->issue($company)['token'], [
            'pay_period_id' => $period->id,
            'format' => 'json',
            'rows' => [
                ['employee_no' => 'EMP-1001', 'work_date' => '1405/09/05', 'check_in' => '08:00', 'check_out' => '17:00'],
                ['check_out' => '', 'employee_no' => 'EMP-9999', 'check_in' => '08:00', 'work_date' => '1405/09/05'],
            ],
        ])->assertStatus(201)->assertJson(['total_rows' => 2, 'accepted_rows' => 1, 'pending_rows' => 1]);

        $this->assertDatabaseHas('attendance_punches', ['employee_no_raw' => 'EMP-9999', 'status' => 'pending']);
    }

    public function test_duplicate_file_and_closed_period_are_rejected_through_existing_import_rules(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);
        $token = $this->issue($company)['token'];

        $this->push($token, $this->csvPayload($period))->assertStatus(201);
        $this->push($token, $this->csvPayload($period))
            ->assertStatus(422)
            ->assertJsonPath('message', 'محتوای ارسالی دستگاه معتبر نیست.')
            ->assertJsonValidationErrors('file');

        $period->update(['status' => 'closed']);
        $this->push($token, $this->csvPayload($period, "EMP-1001,1405/09/06,08:00,17:00\n"))
            ->assertStatus(422)
            ->assertJsonPath('errors.file.0', 'این دوره بسته شده است و ورود کارکرد تازه در آن مجاز نیست.');

        $this->assertSame(1, AttendanceImportBatch::query()->count());
    }

    public function test_payload_validation_rejects_bad_format_missing_content_foreign_period_and_bad_json_rows(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);
        $token = $this->issue($company)['token'];
        $row = ['employee_no' => 'EMP-1001', 'work_date' => '1405/09/05', 'check_in' => '08:00', 'check_out' => '17:00'];
        $json = ['pay_period_id' => $period->id, 'format' => 'json'];

        $this->push($token, ['pay_period_id' => $period->id, 'format' => 'xml'])->assertStatus(422)->assertJsonValidationErrors('format');
        $this->push($token, ['pay_period_id' => $period->id, 'format' => 'csv'])->assertStatus(422)->assertJsonValidationErrors('csv');
        $this->push($token, $json)->assertStatus(422)->assertJsonValidationErrors('rows');
        $this->push($token, ['pay_period_id' => 999999, 'format' => 'csv', 'csv' => self::HEADER])
            ->assertStatus(422)->assertJsonValidationErrors('pay_period_id');
        $this->push($token, $json + ['rows' => [$row + ['extra' => 'x']]])->assertStatus(422)->assertJsonValidationErrors('rows');
        $this->push($token, $json + ['rows' => [array_diff_key($row, ['check_out' => 1])]])->assertStatus(422)->assertJsonValidationErrors('rows');
        $this->push($token, $json + ['rows' => [array_merge($row, ['check_in' => ['08:00']])]])
            ->assertStatus(422)->assertJsonValidationErrors('rows.0.check_in');

        $this->assertSame(0, AttendanceImportBatch::query()->count());
    }

    public function test_device_token_is_company_scoped_and_foreign_period_is_rejected_without_leak(): void
    {
        $company = $this->configuredCompany();
        $other = $this->configuredCompany();
        $foreign = $this->period($other);
        $token = $this->issue($company)['token'];

        $foreignResponse = $this->push($token, $this->csvPayload($foreign))->assertStatus(422);
        $missing = $this->push($token, array_merge($this->csvPayload($foreign), ['pay_period_id' => 999999]))->assertStatus(422);
        $this->assertSame($missing->json(), $foreignResponse->json());

        $this->expectException(ValidationException::class);
        app(HttpPushAttendanceDeviceAdapter::class)->push(
            $this->tokens()->verify($token),
            $this->csvPayload($foreign),
        );
    }

    public function test_rate_limit_applies_at_sixty_per_minute_and_no_session_cookie_is_set(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);

        $response = $this->push($this->issue($company)['token'], $this->csvPayload($period))->assertStatus(201);
        $this->assertSame([], $response->headers->getCookies());

        for ($i = 1; $i < 60; $i++) {
            $this->push(null, [])->assertStatus(401);
        }

        $this->push(null, [])->assertStatus(429);
    }

    public function test_token_issue_verify_revoke_and_push_audits_are_redacted_and_labelled(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);
        $issued = $this->issue($company);

        $this->push($issued['token'], $this->csvPayload($period))->assertStatus(201);
        $this->push($issued['token'], $this->csvPayload($period))->assertStatus(422);
        $this->tokens()->revoke(AttendanceDeviceToken::query()->findOrFail($issued['id']));

        $logs = AuditLog::query()->where('action', 'like', 'attendance_device.%')->get();
        $this->assertEqualsCanonicalizing([
            'attendance_device.token_issued',
            'attendance_device.push_accepted',
            'attendance_device.push_rejected',
            'attendance_device.token_revoked',
        ], $logs->pluck('action')->all());

        foreach ($logs as $log) {
            $this->assertSame($company->id, $log->company_id);
            $this->assertArrayHasKey($log->action, AuditMap::all()['actions']);
            $payload = json_encode($log->after_json);
            $this->assertStringNotContainsString($issued['token'], $payload);
            $this->assertStringNotContainsString(hash('sha256', $issued['token']), $payload);
            $this->assertStringNotContainsString('EMP-1001', $payload);
        }
    }

    public function test_revocation_and_expiry_immediately_block_push(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);
        $issued = $this->issue($company);
        $token = AttendanceDeviceToken::query()->findOrFail($issued['id']);

        $this->push($issued['token'], $this->csvPayload($period))->assertStatus(201);
        $this->tokens()->revoke($token);
        $this->push($issued['token'], $this->csvPayload($period))->assertStatus(401);

        $this->assertFalse(AttendanceDeviceToken::factory()->expired()->create(['company_id' => $company->id])->isUsable());
        $this->assertFalse(AttendanceDeviceToken::factory()->revoked()->create(['company_id' => $company->id])->isUsable());

        $expiring = $this->tokens()->issue($company, 'موقت', 1);
        $this->travel(2)->days();
        $this->push($expiring['token'], $this->csvPayload($period))->assertStatus(401);
    }

    public function test_adr_030_and_public_route_glob_and_no_dependency_added(): void
    {
        $this->assertFileExists(base_path('docs/decisions/ADR-030-attendance-device-push-endpoint.md'));
        $this->assertFileExists(base_path('routes/public/device_api.php'));

        $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);
        $this->assertEqualsCanonicalizing(
            ['php', 'hekmatinasser/verta', 'laravel/framework', 'laravel/tinker', 'spatie/laravel-permission'],
            array_keys($composer['require']),
        );
    }

    public function test_public_push_route_wiring_middleware_request_adapter_import_audit(): void
    {
        $company = $this->configuredCompany();
        $period = $this->period($company);
        $route = app('router')->getRoutes()->getByName('attendance.device.push');
        $middleware = app('router')->gatherRouteMiddleware($route);

        $this->assertContains(AuthenticateAttendanceDevice::class, $middleware);
        $this->assertNotContains(StartSession::class, $middleware);
        $this->assertNotContains(EncryptCookies::class, $middleware);
        $this->assertNotContains('auth', $route->gatherMiddleware());
        // CSRF is skipped under tests, so assert that no web-group class is left on the route.
        $webOnly = array_diff(app('router')->getMiddlewareGroups()['web'], app('router')->getMiddlewareGroups()['api']);
        $webOnly = array_diff($webOnly, [AssignRequestContext::class]);
        $this->assertSame([], array_values(array_intersect($webOnly, $middleware)));
        $this->assertInstanceOf(AttendanceDeviceAdapter::class, app(HttpPushAttendanceDeviceAdapter::class));

        $this->push($this->issue($company)['token'], $this->csvPayload($period))
            ->assertStatus(201)
            ->assertJsonStructure(['batch_id', 'pay_period_id', 'total_rows', 'accepted_rows', 'pending_rows', 'rejected_rows']);

        $this->assertGuest();
        $this->assertSame(1, AttendanceImportBatch::query()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'attendance_device.push_accepted', 'company_id' => $company->id]);
        $this->push(null, [])->assertStatus(401)->assertJsonStructure(['message']);
    }
}
