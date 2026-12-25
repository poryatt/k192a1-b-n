<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\DeadlineOccurrence;
use App\Models\Notification;
use App\Models\PayPeriod;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Models\User;
use App\Services\Deadlines\DeadlineService;
use App\Services\Notifications\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

/**
 * Every offset, window and date here is synthetic and represents no legal rule.
 * Mail is read from the array transport because the mail fake ignores raw mail.
 */
class DeadlinesNotificationsTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2030-06-15 08:00:00');
        $this->seedRoles();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_sync_requires_owner_deadlines_manage_and_rejects_accountant_hr_and_other_company(): void
    {
        [$company, , $period] = $this->context();
        $outsider = $this->makeUser($this->makeCompany(), 'owner');

        foreach ([$this->makeUser($company, 'accountant'), $this->makeUser($company, 'hr'), $outsider] as $actor) {
            try {
                $this->service()->sync($company, $period, $actor);
                $this->fail('Expected an authorization error.');
            } catch (AuthorizationException $exception) {
                $this->assertSame(DeadlineService::MANAGE_DENIED_MESSAGE, $exception->getMessage());
            }
        }

        $this->assertSame(0, DeadlineOccurrence::withoutGlobalScopes()->count());
    }

    public function test_sync_generates_due_dates_only_from_approved_rule_pack_offsets(): void
    {
        [$company, $owner, $period] = $this->context();
        $pack = $this->approvedPack(['deadline.insurance.offset_days' => 2, 'deadline.tax.offset_days' => 10]);

        $result = $this->service()->sync($company, $period, $owner);

        $this->assertSame(2, $result['created']);
        $this->assertSame([], $result['skipped_kinds']);
        $this->assertSame(
            ['insurance' => '2030-06-12', 'tax' => '2030-06-20'],
            DeadlineOccurrence::withoutGlobalScopes()->orderBy('kind')->get()
                ->mapWithKeys(fn (DeadlineOccurrence $row): array => [$row->kind => $row->due_date->toDateString()])
                ->all(),
        );
        $this->assertSame([$pack->id], DeadlineOccurrence::withoutGlobalScopes()->pluck('resolved_rule_pack_id')->unique()->all());
        $this->assertSame(2, AuditLog::where('action', 'deadline.generated')->count());
    }

    public function test_sync_skips_kinds_when_rule_pack_missing_or_offsets_incomplete(): void
    {
        [$company, $owner, $period] = $this->context();

        $result = $this->service()->sync($company, $period, $owner);

        $this->assertSame('rule_pack_incomplete', $result['reason']);
        $this->assertSame(0, DeadlineOccurrence::withoutGlobalScopes()->count());
        $this->assertSame(0, AuditLog::where('action', 'like', 'deadline.%')->count());

        $this->approvedPack(['deadline.tax.offset_days' => 10]);
        $result = $this->service()->sync($company, $period, $owner);

        $this->assertSame(1, $result['created']);
        $this->assertSame(['insurance'], $result['skipped_kinds']);
        $this->assertNull($result['reason']);
    }

    public function test_sync_rejects_negative_or_non_int_offset_and_is_idempotent(): void
    {
        foreach ([-1, '5'] as $bad) {
            [$company, $owner, $period] = $this->context();
            $this->approvedPack(['deadline.insurance.offset_days' => 2, 'deadline.tax.offset_days' => $bad], $company);

            try {
                $this->service()->sync($company, $period, $owner);
                $this->fail('Expected a validation error.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('rule_pack', $exception->errors());
            }

            $this->assertSame(0, DeadlineOccurrence::withoutGlobalScopes()->where('company_id', $company->id)->count());
        }

        [$company, $owner, $period] = $this->context();
        $this->approvedPack(['deadline.insurance.offset_days' => 2], $company);

        $this->service()->sync($company, $period, $owner);
        $again = $this->service()->sync($company, $period, $owner);

        $this->assertSame(0, $again['created']);
        $this->assertSame(1, $again['existing']);
        $this->assertSame(0, $again['notified']);
    }

    public function test_completed_occurrence_is_preserved_across_resync_and_penalty_amount_is_always_null(): void
    {
        [$company, $owner, $period] = $this->syncedContext();
        $deadline = DeadlineOccurrence::withoutGlobalScopes()->where('kind', 'insurance')->firstOrFail();
        $this->service()->complete($deadline, $owner);

        $this->service()->sync($company, $period, $owner);

        $this->assertSame('completed', $deadline->fresh()->status);
        $this->assertSame(2, DeadlineOccurrence::withoutGlobalScopes()->whereNull('penalty_amount_rial')->count());
    }

    public function test_penalty_amount_model_write_guard_and_no_penalty_number_in_ui(): void
    {
        [, $owner] = $this->syncedContext();

        $this->actingAs($owner)->get(route('deadlines.index'))
            ->assertOk()
            ->assertSee('مبلغی محاسبه نمی‌شود — قواعد تأییدنشده');

        $deadline = DeadlineOccurrence::query()->firstOrFail();
        $deadline->penalty_amount_rial = 1;

        $this->expectException(LogicException::class);
        $deadline->save();
    }

    public function test_overdue_and_due_soon_notices_use_rule_pack_warning_days_only(): void
    {
        $this->syncedContext();

        $this->assertSame(
            ['deadline.due_soon', 'deadline.overdue'],
            Notification::withoutGlobalScopes()->orderBy('type')->pluck('type')->unique()->values()->all(),
        );

        [$company, $owner, $period] = $this->context();
        $this->approvedPack(['deadline.insurance.offset_days' => 2, 'deadline.tax.offset_days' => 10], $company);
        $this->service()->sync($company, $period, $owner);

        $this->assertSame(
            ['deadline.overdue'],
            Notification::withoutGlobalScopes()->where('company_id', $company->id)->pluck('type')->unique()->values()->all(),
        );
    }

    public function test_notifications_persist_per_permission_scoped_recipient_and_dedupe(): void
    {
        [$company, $owner] = $this->context();
        $accountant = $this->makeUser($company, 'accountant');
        $this->makeUser($company, 'hr');

        $first = $this->notify($company);
        $second = $this->notify($company);

        $this->assertSame(2, $first['created_count']);
        $this->assertSame(0, $second['created_count']);
        $this->assertSame(2, $second['existing_count']);
        $this->assertSame(
            [$owner->id, $accountant->id],
            Notification::withoutGlobalScopes()->orderBy('user_id')->pluck('user_id')->all(),
        );
    }

    public function test_notifications_recipients_exclude_inactive_and_other_company_users(): void
    {
        [$company, $owner] = $this->context();
        $this->makeUser($company, 'accountant', ['status' => 'inactive']);
        $this->makeUser($this->makeCompany(), 'owner');

        $this->notify($company);

        $this->assertSame([$owner->id], Notification::withoutGlobalScopes()->pluck('user_id')->all());
    }

    public function test_mail_is_sent_only_to_new_permission_scoped_recipients_without_pii(): void
    {
        [$company, $owner] = $this->context();
        $accountant = $this->makeUser($company, 'accountant');
        $this->makeUser($company, 'hr');

        $this->notify($company);
        $this->notify($company);

        $this->assertSame([$owner->email, $accountant->email], $this->mailedAddresses());

        $body = Mail::mailer()->getSymfonyTransport()->messages()->first()->getOriginalMessage()->getTextBody();
        $this->assertStringNotContainsString($owner->name, $body);
        $this->assertStringNotContainsString($owner->email, $body);
    }

    public function test_mark_read_requires_notification_owner_and_updates_once(): void
    {
        [$company, $owner] = $this->context();
        $accountant = $this->makeUser($company, 'accountant');
        $this->notify($company);
        $notification = Notification::withoutGlobalScopes()->where('user_id', $owner->id)->firstOrFail();
        $service = app(NotificationService::class);

        $this->actingAs($accountant)->post(route('notifications.read', $notification->id))->assertForbidden();

        $first = $service->markRead($notification, $owner)->read_at;
        Carbon::setTestNow('2030-06-16 08:00:00');
        $second = $service->markRead($notification->fresh(), $owner)->read_at;

        $this->assertNotNull($first);
        $this->assertTrue($first->equalTo($second));
        $this->assertSame(0, $service->unreadCount($owner));
    }

    public function test_complete_requires_pending_and_records_note_and_audit_tail(): void
    {
        [, $owner] = $this->syncedContext();
        $deadline = DeadlineOccurrence::withoutGlobalScopes()->firstOrFail();

        $done = $this->service()->complete($deadline, $owner, '  یادداشت آزمایشی  ');

        $this->assertSame('یادداشت آزمایشی', $done->completion_note);
        $this->assertSame($owner->id, $done->completed_by);
        $this->assertSame(1, AuditLog::where('action', 'deadline.completed')->count());

        $this->expectException(ValidationException::class);
        $this->service()->complete($done, $owner);
    }

    public function test_hr_and_employee_get_403_and_other_company_deadline_is_404(): void
    {
        [$company] = $this->syncedContext();
        $deadline = DeadlineOccurrence::withoutGlobalScopes()->firstOrFail();
        $employee = User::factory()->create(['company_id' => $company->id, 'status' => 'active']);

        foreach ([$this->makeUser($company, 'hr'), $employee] as $user) {
            $this->actingAs($user)->get(route('deadlines.index'))->assertForbidden();
            $this->actingAs($user)->post(route('deadlines.sync'))->assertForbidden();
            $this->actingAs($user)->post(route('deadlines.complete', $deadline->id))->assertForbidden();
        }

        $this->actingAs($this->makeUser($company, 'accountant'))
            ->post(route('deadlines.complete', $deadline->id))
            ->assertForbidden();

        $this->actingAs($this->makeUser($this->makeCompany(), 'owner'))
            ->post(route('deadlines.complete', $deadline->id))
            ->assertNotFound();
    }

    public function test_http_deadlines_sync_complete_notifications_read_nav_and_dashboard_section_are_wired(): void
    {
        [, $owner] = $this->context();
        $this->approvedPack($this->syntheticRules());

        $this->actingAs($owner)->post(route('deadlines.sync'))
            ->assertRedirect(route('deadlines.index'))
            ->assertSessionHas('status', 'مهلت‌های قانونی همگام‌سازی شد.');

        $this->actingAs($owner)->get(route('deadlines.index'))
            ->assertOk()
            ->assertSee('اعلان‌های من')
            ->assertSee('گذشته از سررسید')
            ->assertSee('خوانده‌نشده')
            ->assertSee('href="'.route('deadlines.index').'"', false);

        $deadline = DeadlineOccurrence::query()->where('kind', 'insurance')->firstOrFail();
        $this->actingAs($owner)->post(route('deadlines.complete', $deadline->id), ['completion_note' => 'آزمایشی'])
            ->assertSessionHas('status', 'مهلت قانونی تکمیل شد.');

        $this->actingAs($owner)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('مشاهدهٔ مهلت‌ها')
            ->assertSee('اعلان خوانده‌نشده:');

        $notification = Notification::query()->where('user_id', $owner->id)->firstOrFail();
        $this->actingAs($owner)->post(route('notifications.read', $notification->id))
            ->assertSessionHas('status', 'اعلان خوانده شد.');

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertContains($owner->email, $this->mailedAddresses());

        foreach (['deadline.generated', 'deadline.notified', 'deadline.completed'] as $action) {
            $this->assertGreaterThan(0, AuditLog::where('action', $action)->count());
        }
    }

    private function service(): DeadlineService
    {
        return app(DeadlineService::class);
    }

    /**
     * @return array{0: Company, 1: User, 2: PayPeriod}
     */
    private function context(): array
    {
        $company = $this->makeCompany();
        $period = PayPeriod::factory()->create([
            'company_id' => $company->id,
            'year_jalali' => 1409,
            'month_jalali' => 3,
            'start_date' => '2030-05-11',
            'end_date' => '2030-06-10',
            'status' => 'closed',
        ]);

        return [$company, $this->makeUser($company, 'owner'), $period];
    }

    /**
     * @return array{0: Company, 1: User, 2: PayPeriod}
     */
    private function syncedContext(): array
    {
        $context = $this->context();
        $this->approvedPack($this->syntheticRules());
        $this->service()->sync($context[0], $context[2], $context[1]);

        return $context;
    }

    /**
     * @return array<string, int>
     */
    private function syntheticRules(): array
    {
        return [
            'deadline.insurance.offset_days' => 2,
            'deadline.tax.offset_days' => 10,
            'deadline.warning_days' => 7,
        ];
    }

    /**
     * @param  array<string, int|string>  $rules
     */
    private function approvedPack(array $rules, ?Company $company = null): RulePack
    {
        $pack = RulePack::query()->create([
            'company_id' => $company?->id,
            'code' => 'synthetic.deadlines.'.($company?->id ?? 'global'),
            'title_fa' => 'بستهٔ آزمایشی مهلت‌ها',
            'effective_from' => '2000-01-01',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ]);

        foreach ($rules as $key => $value) {
            RuleValue::query()->create([
                'rule_pack_id' => $pack->id,
                'key' => $key,
                'value_type' => is_int($value) ? 'int' : 'string',
                is_int($value) ? 'value_int' : 'value_text' => $value,
            ]);
        }

        $pack->forceFill(['status' => 'approved'])->save();
        $pack->recalculateChecksum();

        return $pack;
    }

    /**
     * @return array{recipient_count: int, created_count: int, existing_count: int, mailed_count: int}
     */
    private function notify(Company $company): array
    {
        return app(NotificationService::class)->notifyPermission(
            $company,
            'deadlines.view',
            'deadline.overdue',
            'عنوان آزمایشی',
            'متن آزمایشی',
            'synthetic:1',
        );
    }

    /**
     * @return list<string>
     */
    private function mailedAddresses(): array
    {
        return Mail::mailer()->getSymfonyTransport()->messages()
            ->map(fn ($sent): string => $sent->getOriginalMessage()->getTo()[0]->getAddress())
            ->values()
            ->all();
    }
}
