<?php

namespace Tests\Feature;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Http\Controllers\Settings\RulePackController;
use App\Models\Company;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Policies\RulePackPolicy;
use App\Services\Rules\RulePackRegistry;
use App\Services\Rules\RulePackResolver;
use App\Support\Audit\AuditMap;
use Carbon\CarbonImmutable;
use Database\Seeders\Permissions\RulePermissionsSeeder;
use Database\Seeders\SyntheticRulePackSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate as GateContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class RulePackAdminTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function registry(): RulePackRegistry
    {
        return app(RulePackRegistry::class);
    }

    private function resolver(): RulePackResolver
    {
        return app(RulePackResolver::class);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function draftAttributes(array $overrides = []): array
    {
        return array_merge([
            'company_id' => null,
            'code' => 'demo.admin',
            'title_fa' => 'بستهٔ آزمایشی',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $values
     */
    private function makeDraft(array $overrides = [], array $values = []): RulePack
    {
        return $this->registry()->create($this->draftAttributes($overrides), $values);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $values
     */
    private function makeActive(array $overrides = [], array $values = []): RulePack
    {
        return $this->registry()->activateSynthetic($this->makeDraft($overrides, $values));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $values
     */
    private function makeCompanyDraft(Company $company, array $overrides = [], array $values = []): RulePack
    {
        return $this->makeDraft(array_merge(['company_id' => $company->id], $overrides), $values);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title_fa' => 'بستهٔ آزمایشی',
            'code' => 'demo.http',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
            'is_synthetic' => '1',
            'source_note' => 'Synthetic fixture — not a legal value',
            'values' => [
                [
                    'key' => 'demo.alpha',
                    'value_type' => 'int',
                    'unit' => 'rial',
                    'source_reference' => 'fixture',
                    'value_int' => 1000,
                ],
            ],
        ], $overrides);
    }

    private function latestAudit(string $action, ?int $entityId = null): ?object
    {
        $query = DB::table('audit_logs')->where('action', $action);

        if ($entityId !== null) {
            $query->where('entity_id', $entityId);
        }

        return $query->orderByDesc('id')->first();
    }

    private function assertValidationMessage(callable $callback, string $key, string $message): void
    {
        try {
            $callback();
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $this->assertSame([$message], $exception->errors()[$key] ?? null);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    private function sortedKeys(array $data): array
    {
        $keys = array_keys($data);
        sort($keys, SORT_STRING);

        return $keys;
    }

    public function test_owner_and_accountant_can_view_rule_packs_index_and_hr_is_forbidden(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $hr = $this->makeUser($company, 'hr');

        $global = $this->makeActive([
            'code' => 'demo.global.view',
            'title_fa' => 'بستهٔ عمومی قابل مشاهده',
        ]);
        $local = $this->makeCompanyDraft($company, [
            'code' => 'demo.company.view',
            'title_fa' => 'بستهٔ شرکت قابل مشاهده',
        ]);

        $this->actingAs($owner)
            ->get(route('settings.rule-packs.index'))
            ->assertOk()
            ->assertSee('بسته‌های قواعد — کابین')
            ->assertSee('بسته‌های قواعد')
            ->assertSee($global->title_fa)
            ->assertSee($local->title_fa);

        $this->actingAs($accountant)
            ->get(route('settings.rule-packs.index'))
            ->assertOk()
            ->assertSee($global->title_fa)
            ->assertSee($local->title_fa);

        $this->actingAs($hr)
            ->get(route('settings.rule-packs.index'))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('settings.rule-packs.index'))->assertRedirect(route('login'));
    }

    public function test_accountant_creates_company_draft_pack_with_values_and_audit_is_recorded(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $response = $this->actingAs($accountant)->post(route('settings.rule-packs.store'), $this->payload([
            'values' => [
                [
                    'key' => 'demo.alpha',
                    'value_type' => 'int',
                    'unit' => 'rial',
                    'source_reference' => 'fixture-int',
                    'value_int' => 1500,
                ],
                [
                    'key' => 'demo.percent',
                    'value_type' => 'decimal',
                    'unit' => 'percent',
                    'source_reference' => 'fixture-dec',
                    'value_decimal' => '12.500000',
                ],
            ],
        ]));

        $response->assertRedirect(route('settings.rule-packs.index'));
        $response->assertSessionHas('status', 'پیش‌نویس بستهٔ قواعد ثبت شد.');

        $pack = RulePack::query()->where('code', 'demo.http')->firstOrFail();

        $this->assertSame($company->id, $pack->company_id);
        $this->assertSame('draft', $pack->status);
        $this->assertTrue($pack->is_synthetic);
        $this->assertNull($pack->approved_by_name);
        $this->assertNull($pack->approved_at);
        $this->assertNull($pack->approval_reference);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $pack->checksum);
        $this->assertTrue($pack->hasValidChecksum());
        $this->assertSame(2, $pack->values()->count());

        $intValue = $pack->values()->where('key', 'demo.alpha')->firstOrFail();
        $this->assertSame(1500, $intValue->value_int);
        $this->assertSame('rial', $intValue->unit);
        $this->assertSame('fixture-int', $intValue->source_reference);

        $decimalValue = $pack->values()->where('key', 'demo.percent')->firstOrFail();
        $this->assertSame('percent', $decimalValue->unit);
        $this->assertSame('12.500000', $decimalValue->value_decimal);

        $audit = $this->latestAudit('rule_pack.created', $pack->id);
        $this->assertNotNull($audit);
        $this->assertSame(RulePack::class, $audit->entity_type);
        $this->assertSame($company->id, (int) $audit->company_id);
        $this->assertSame($accountant->id, (int) $audit->user_id);
        $this->assertSame('accountant', $audit->actor_role);

        $after = json_decode((string) $audit->after_json, true);
        $this->assertIsArray($after);
        $this->assertSame(
            ['approval_reference', 'approved_by_name', 'checksum', 'effective_from', 'effective_to', 'is_synthetic'],
            $this->sortedKeys($after),
        );
        $this->assertSame($pack->checksum, $after['checksum']);
        $this->assertSame('2026-01-01', $after['effective_from']);
        $this->assertSame('2026-01-31', $after['effective_to']);
        $this->assertTrue($after['is_synthetic']);
        $this->assertNull($audit->before_json);
    }

    public function test_owner_creates_company_draft_pack(): void
    {
        $company = $this->makeCompany();
        $otherCompany = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $payload = $this->payload([
            'values' => [],
            'company_id' => $otherCompany->id,
            'status' => 'approved',
            'checksum' => str_repeat('a', 64),
            'approved_by_name' => 'جعل‌شده',
        ]);

        $response = $this->actingAs($owner)->post(route('settings.rule-packs.store'), $payload);

        $response->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.http')->firstOrFail();

        $this->assertSame($company->id, $pack->company_id);
        $this->assertNotSame($otherCompany->id, $pack->company_id);
        $this->assertSame('draft', $pack->status);
        $this->assertNull($pack->approved_by_name);
        $this->assertNull($pack->approved_at);
        $this->assertNull($pack->approval_reference);
        $this->assertNotSame(str_repeat('a', 64), $pack->checksum);
        $this->assertTrue($pack->hasValidChecksum());
        $this->assertSame(0, $pack->values()->count());

        $audit = $this->latestAudit('rule_pack.created', $pack->id);
        $this->assertNotNull($audit);
        $this->assertSame($owner->id, (int) $audit->user_id);
        $this->assertSame('owner', $audit->actor_role);
        $this->assertSame($company->id, (int) $audit->company_id);
    }

    public function test_global_packs_are_listed_read_only_and_cannot_be_edited_or_approved(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $active = $this->makeActive([
            'code' => 'demo.global.active',
            'title_fa' => 'بستهٔ عمومی تأییدشده',
        ]);
        $draft = $this->makeDraft([
            'code' => 'demo.global.draft',
            'title_fa' => 'بستهٔ عمومی پیش‌نویس',
            'effective_from' => '2026-02-01',
            'effective_to' => '2026-02-28',
        ]);

        $this->actingAs($owner)
            ->get(route('settings.rule-packs.index'))
            ->assertOk()
            ->assertSee($active->title_fa)
            ->assertSee($draft->title_fa)
            ->assertSee('عمومی — فقط خواندنی')
            ->assertDontSee(route('settings.rule-packs.edit', $active))
            ->assertDontSee(route('settings.rule-packs.edit', $draft));

        foreach ([$active, $draft] as $pack) {
            $this->actingAs($owner)
                ->get(route('settings.rule-packs.edit', $pack))
                ->assertForbidden();

            $this->actingAs($owner)
                ->put(route('settings.rule-packs.update', $pack), $this->payload())
                ->assertForbidden();

            $this->actingAs($owner)
                ->delete(route('settings.rule-packs.destroy', $pack))
                ->assertForbidden();

            $this->actingAs($owner)
                ->post(route('settings.rule-packs.approve', $pack))
                ->assertForbidden();
        }

        $this->assertDatabaseHas('rule_packs', ['id' => $active->id, 'status' => 'approved']);
        $this->assertDatabaseHas('rule_packs', ['id' => $draft->id, 'status' => 'draft']);
        $this->assertSame(0, DB::table('audit_logs')->where('entity_id', $draft->id)->whereIn('action', ['rule_pack.updated', 'rule_pack.deleted', 'rule_pack.approved'])->count());
    }

    public function test_rule_pack_admin_is_wired_from_route_through_policy_and_registry_to_audit_log(): void
    {
        $router = app('router');
        $expectedRoutes = [
            'settings.rule-packs.index' => ['GET', 'settings/rule-packs', 'index'],
            'settings.rule-packs.create' => ['GET', 'settings/rule-packs/create', 'create'],
            'settings.rule-packs.store' => ['POST', 'settings/rule-packs', 'store'],
            'settings.rule-packs.edit' => ['GET', 'settings/rule-packs/{rulePack}/edit', 'edit'],
            'settings.rule-packs.update' => ['PUT', 'settings/rule-packs/{rulePack}', 'update'],
            'settings.rule-packs.destroy' => ['DELETE', 'settings/rule-packs/{rulePack}', 'destroy'],
            'settings.rule-packs.approve' => ['POST', 'settings/rule-packs/{rulePack}/approve', 'approve'],
        ];

        foreach ($expectedRoutes as $name => [$method, $uri, $action]) {
            $route = $router->getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route [{$name}] is not registered.");
            $this->assertContains($method, $route->methods());
            $this->assertSame($uri, $route->uri());
            $this->assertSame(RulePackController::class.'@'.$action, $route->getActionName());
        }

        /** @var GateContract $gate */
        $gate = app(GateContract::class);
        $policy = $gate->getPolicyFor(RulePack::class);
        $this->assertInstanceOf(RulePackPolicy::class, $policy);

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.wired',
                'title_fa' => 'بستهٔ متصل به مسیر',
                'values' => [
                    ['key' => 'demo.wired.int', 'value_type' => 'int', 'value_int' => 42],
                ],
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.wired')->firstOrFail();
        $this->assertSame('draft', $pack->status);
        $this->assertSame($company->id, $pack->company_id);
        $this->assertSame(42, $pack->values()->where('key', 'demo.wired.int')->firstOrFail()->value_int);

        $audit = $this->latestAudit('rule_pack.created', $pack->id);
        $this->assertNotNull($audit);
        $this->assertSame($owner->id, (int) $audit->user_id);
        $this->assertSame($company->id, (int) $audit->company_id);
        $this->assertSame(RulePack::class, $audit->entity_type);

        $this->actingAs($owner)
            ->get(route('settings.rule-packs.index'))
            ->assertOk()
            ->assertSee('بستهٔ متصل به مسیر');
    }

    public function test_rule_pack_validation_rejects_missing_title_bad_code_and_reversed_dates(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), [
                'title_fa' => '',
                'code' => '',
                'effective_from' => '',
                'is_synthetic' => '1',
            ])
            ->assertSessionHasErrors([
                'title_fa' => 'عنوان بستهٔ قواعد الزامی است.',
                'code' => 'کد بستهٔ قواعد الزامی است.',
                'effective_from' => 'تاریخ شروع اعتبار الزامی است.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), [
                'title_fa' => str_repeat('ع', 192),
                'code' => 'Bad Code!',
                'effective_from' => '2026/01/01',
                'effective_to' => 'not-a-date',
                'is_synthetic' => '0',
                'source_note' => '',
            ])
            ->assertSessionHasErrors([
                'title_fa' => 'عنوان بستهٔ قواعد حداکثر ۱۹۱ نویسه است.',
                'code' => 'کد فقط می‌تواند شامل حروف کوچک انگلیسی، رقم، نقطه، خط تیره و زیرخط باشد.',
                'effective_from' => 'تاریخ شروع اعتبار باید به قالب YYYY-MM-DD باشد.',
                'effective_to' => 'تاریخ پایان اعتبار باید به قالب YYYY-MM-DD باشد.',
                'source_note' => 'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'effective_from' => '2026-02-01',
                'effective_to' => '2026-01-15',
            ]))
            ->assertSessionHasErrors([
                'effective_to' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
            ]);

        $this->assertSame(0, RulePack::query()->count());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.created')->count());
    }

    public function test_non_synthetic_pack_requires_source_note(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'is_synthetic' => '0',
                'source_note' => '',
            ]))
            ->assertSessionHasErrors([
                'source_note' => 'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.realnote',
                'is_synthetic' => '0',
                'source_note' => 'قرارداد داخلی شماره ۱۲',
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.realnote')->firstOrFail();
        $this->assertFalse($pack->is_synthetic);
        $this->assertSame('قرارداد داخلی شماره ۱۲', $pack->source_note);

        $this->assertValidationMessage(
            fn () => $this->registry()->create($this->draftAttributes([
                'code' => 'demo.realnote.registry',
                'effective_from' => '2026-03-01',
                'effective_to' => '2026-03-31',
                'is_synthetic' => false,
                'source_note' => '   ',
            ])),
            'source_note',
            'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
        );

        $draft = $this->makeCompanyDraft($company, [
            'code' => 'demo.toggle',
            'effective_from' => '2026-04-01',
            'effective_to' => '2026-04-30',
            'source_note' => null,
        ]);

        $this->assertValidationMessage(
            fn () => $this->registry()->update($draft, [
                'is_synthetic' => false,
                'source_note' => null,
            ]),
            'source_note',
            'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
        );
    }

    public function test_rule_pack_creation_rejects_duplicate_code_and_overlapping_range_in_same_scope(): void
    {
        $company = $this->makeCompany();
        $draft = $this->makeCompanyDraft($company, [
            'code' => 'demo.dup',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ]);

        $this->assertValidationMessage(
            fn () => $this->makeCompanyDraft($company, [
                'code' => 'demo.dup',
                'effective_from' => '2026-01-01',
                'effective_to' => '2026-02-28',
            ]),
            'code',
            'برای این کد و تاریخ شروع، بستهٔ قواعد دیگری در همین دامنه ثبت شده است.',
        );

        $this->assertValidationMessage(
            fn () => $this->makeCompanyDraft($company, [
                'code' => 'demo.other',
                'effective_from' => '2026-01-15',
                'effective_to' => '2026-02-15',
            ]),
            'effective_from',
            'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.',
        );

        $this->assertValidationMessage(
            fn () => $this->makeCompanyDraft($company, [
                'code' => 'demo.before',
                'effective_from' => '2025-12-01',
                'effective_to' => '2026-01-01',
            ]),
            'effective_from',
            'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.',
        );

        $this->assertValidationMessage(
            fn () => $this->makeCompanyDraft($company, [
                'code' => 'demo.after',
                'effective_from' => '2026-01-31',
                'effective_to' => '2026-02-28',
            ]),
            'effective_from',
            'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.',
        );

        $global = $this->makeActive([
            'code' => 'demo.global.dup',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ]);

        $this->assertValidationMessage(
            fn () => $this->makeDraft([
                'code' => 'demo.global.dup',
                'effective_from' => '2026-01-01',
                'effective_to' => '2026-02-28',
            ]),
            'code',
            'برای این کد و تاریخ شروع، بستهٔ قواعد دیگری در همین دامنه ثبت شده است.',
        );

        $this->assertValidationMessage(
            fn () => $this->makeDraft([
                'code' => 'demo.global.overlap',
                'effective_from' => '2026-01-10',
                'effective_to' => '2026-01-20',
            ]),
            'effective_from',
            'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.',
        );

        $otherCompany = $this->makeCompany();
        $retired = RulePack::query()->create(array_merge($this->draftAttributes([
            'company_id' => $otherCompany->id,
            'code' => 'demo.retired',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ]), ['status' => 'retired']));

        $fresh = $this->makeCompanyDraft($otherCompany, [
            'code' => 'demo.fresh',
            'effective_from' => '2026-01-15',
            'effective_to' => '2026-02-15',
        ]);

        $this->assertTrue($fresh->exists);
        $this->assertTrue($retired->exists);
        $this->assertSame($draft->id, RulePack::query()->where('code', 'demo.dup')->where('company_id', $company->id)->firstOrFail()->id);
        $this->assertSame($global->id, RulePack::query()->where('code', 'demo.global.dup')->whereNull('company_id')->firstOrFail()->id);
    }

    public function test_same_range_is_allowed_for_company_pack_when_global_pack_exists(): void
    {
        $company = $this->makeCompany();
        $global = $this->makeActive([
            'code' => 'demo.shared',
            'title_fa' => 'بستهٔ عمومی هم‌بازه',
        ]);

        $companyPack = $this->makeCompanyDraft($company, [
            'code' => 'demo.shared',
            'title_fa' => 'بستهٔ شرکت هم‌بازه',
        ]);

        $this->assertTrue($companyPack->exists);
        $this->assertNotSame($global->id, $companyPack->id);
        $this->assertSame(2, RulePack::query()->where('code', 'demo.shared')->count());

        $this->assertTrue($this->resolver()->forDate($company, CarbonImmutable::parse('2026-01-15'))->is($global));

        $activated = $this->registry()->activateSynthetic($companyPack);
        $selected = $this->resolver()->forDate($company, CarbonImmutable::parse('2026-01-15'));

        $this->assertTrue($selected->is($activated));
        $this->assertFalse($selected->is($global));
    }

    public function test_update_rejects_overlap_and_edits_own_draft_with_single_updated_audit(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $first = $this->makeCompanyDraft($company, [
            'code' => 'demo.edit.a',
            'title_fa' => 'بستهٔ قابل ویرایش',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ], [
            ['key' => 'demo.old', 'value_type' => 'int', 'value_int' => 1],
        ]);

        $second = $this->makeCompanyDraft($company, [
            'code' => 'demo.edit.b',
            'effective_from' => '2026-03-01',
            'effective_to' => '2026-03-31',
        ]);

        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.updated')->count());

        $this->actingAs($accountant)
            ->put(route('settings.rule-packs.update', $first), $this->payload([
                'code' => 'demo.edit.a',
                'title_fa' => 'عنوان هم‌پوشان',
                'effective_from' => '2026-03-15',
                'effective_to' => '2026-03-20',
                'values' => [],
            ]))
            ->assertSessionHasErrors([
                'effective_from' => 'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.',
            ]);

        $this->assertSame('بستهٔ قابل ویرایش', $first->fresh()->title_fa);
        $this->assertSame('2026-03-01', $second->fresh()->effective_from->toDateString());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.updated')->count());

        $oldChecksum = $first->fresh()->checksum;

        $this->actingAs($accountant)
            ->put(route('settings.rule-packs.update', $first), $this->payload([
                'code' => 'demo.edit.a',
                'title_fa' => 'بستهٔ ویرایش‌شده',
                'effective_from' => '2026-01-01',
                'effective_to' => '2026-01-31',
                'values' => [
                    ['key' => 'demo.new', 'value_type' => 'int', 'value_int' => 7],
                ],
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $updated = $first->fresh();
        $this->assertSame('بستهٔ ویرایش‌شده', $updated->title_fa);
        $this->assertSame('demo.edit.a', $updated->code);
        $this->assertNotSame($oldChecksum, $updated->checksum);
        $this->assertTrue($updated->hasValidChecksum());
        $this->assertSame(0, $updated->values()->where('key', 'demo.old')->count());
        $this->assertSame(7, $updated->values()->where('key', 'demo.new')->firstOrFail()->value_int);

        $audits = DB::table('audit_logs')
            ->where('action', 'rule_pack.updated')
            ->where('entity_id', $first->id)
            ->get();
        $this->assertCount(1, $audits);

        $audit = $audits->first();
        $this->assertSame($accountant->id, (int) $audit->user_id);
        $this->assertSame($company->id, (int) $audit->company_id);
        $before = json_decode((string) $audit->before_json, true);
        $after = json_decode((string) $audit->after_json, true);
        $this->assertSame($oldChecksum, $before['checksum']);
        $this->assertSame($updated->checksum, $after['checksum']);
        $this->assertNotSame($before['checksum'], $after['checksum']);
    }

    public function test_rule_value_requires_exactly_one_typed_column_and_type_match(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->assertSame(
            ['value' => 'هر قاعده باید دقیقاً یک مقدار داشته باشد؛ چند مقدار هم‌زمان مجاز نیست.'],
            RuleValue::shapeErrors(['value_type' => 'int']),
        );
        $this->assertSame(
            ['value' => 'هر قاعده باید دقیقاً یک مقدار داشته باشد؛ چند مقدار هم‌زمان مجاز نیست.'],
            RuleValue::shapeErrors(['value_type' => 'int', 'value_int' => 1, 'value_decimal' => '2.000000']),
        );
        $this->assertSame(
            ['value_type' => 'نوع مقدار قاعده با ستون مقدار هم‌خوانی ندارد.'],
            RuleValue::shapeErrors(['value_type' => 'decimal', 'value_int' => 1]),
        );
        $this->assertSame(
            ['value_type' => 'نوع مقدار قاعده معتبر نیست.'],
            RuleValue::shapeErrors(['value_type' => 'nope', 'value_int' => 1]),
        );
        $this->assertSame(
            ['values.0.value' => 'هر قاعده باید دقیقاً یک مقدار داشته باشد؛ چند مقدار هم‌زمان مجاز نیست.'],
            RuleValue::shapeErrors(['value_type' => 'bool'], 'values.0.'),
        );

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => '', 'value_type' => '', 'value_int' => 1],
                ],
            ]))
            ->assertSessionHasErrors([
                'values.0.key' => 'کلید قاعده الزامی است.',
                'values.0.value_type' => 'نوع مقدار قاعده را انتخاب کنید.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => 'demo.dup.row', 'value_type' => 'int', 'value_int' => 1],
                    ['key' => 'demo.dup.row', 'value_type' => 'int', 'value_int' => 2],
                ],
            ]))
            ->assertSessionHasErrors([
                'values.0.key' => 'کلیدهای قواعد در یک بسته نباید تکراری باشند.',
                'values.1.key' => 'کلیدهای قواعد در یک بسته نباید تکراری باشند.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => 'demo.mismatch', 'value_type' => 'decimal', 'value_int' => 1],
                ],
            ]))
            ->assertSessionHasErrors([
                'values.0.value_type' => 'نوع مقدار قاعده با ستون مقدار هم‌خوانی ندارد.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => 'demo.two', 'value_type' => 'int', 'value_int' => 1, 'value_decimal' => '2.0'],
                ],
            ]))
            ->assertSessionHasErrors([
                'values.0.value' => 'هر قاعده باید دقیقاً یک مقدار داشته باشد؛ چند مقدار هم‌زمان مجاز نیست.',
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => 'Bad Key', 'value_type' => 'int', 'value_int' => 1],
                ],
            ]))
            ->assertSessionHasErrors([
                'values.0.key' => 'کلید قاعده فقط می‌تواند شامل حروف کوچک انگلیسی، رقم، نقطه، خط تیره و زیرخط باشد.',
            ]);

        $this->assertSame(0, RulePack::query()->count());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.created')->count());
    }

    public function test_json_bracket_validation_accepts_contiguous_open_last_and_rejects_gaps_rates_and_structure(): void
    {
        $structure = 'ساختار پله‌های قاعده باید آرایه‌ای از {from_rial, to_rial, rate} باشد.';
        $violation = 'پله‌های قاعده باید صعودی، پیوسته، با نرخ بین ۰ تا ۱ و آخرین پلهٔ باز باشند.';

        $valid = [
            '[{"from_rial":0,"to_rial":999999,"rate":0.1},{"from_rial":1000000,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":0,"to_rial":null,"rate":0.5}]',
            '[{"from_rial":0,"to_rial":10,"rate":1},{"from_rial":11,"to_rial":null,"rate":0}]',
            '{"a":1,"b":[2,3]}',
            '[{"x":1},{"y":2}]',
        ];

        foreach ($valid as $text) {
            $this->assertSame(
                [],
                RuleValue::shapeErrors(['value_type' => 'json', 'value_text' => $text]),
                "Expected valid JSON [{$text}]",
            );
        }

        $structureCases = [
            '[{"from_rial":0,"rate":0.1}]',
            '[{"from_rial":0,"to_rial":null,"rate":0.1,"extra":1}]',
            '[{"from_rial":0,"to_rial":null,"rate":0.1},"not-an-object"]',
            '[{"from_rial":0,"to_rial":null,"rate":0.1},[]]',
        ];

        foreach ($structureCases as $text) {
            $this->assertSame(
                ['value_text' => $structure],
                RuleValue::shapeErrors(['value_type' => 'json', 'value_text' => $text]),
                "Expected structure error for JSON [{$text}]",
            );
        }

        $violationCases = [
            '[{"from_rial":0,"to_rial":999,"rate":0.1},{"from_rial":1001,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":5,"to_rial":null,"rate":0.1}]',
            '[{"from_rial":0,"to_rial":0,"rate":0.1},{"from_rial":1,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":0,"to_rial":10,"rate":1.2},{"from_rial":11,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":0,"to_rial":10,"rate":-0.1},{"from_rial":11,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":0,"to_rial":10,"rate":"0.1"},{"from_rial":11,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":0,"to_rial":10,"rate":0.1},{"from_rial":11,"to_rial":20,"rate":0.2}]',
            '[{"from_rial":0,"to_rial":null,"rate":0.1},{"from_rial":1,"to_rial":null,"rate":0.2}]',
            '[{"from_rial":-1,"to_rial":null,"rate":0.1}]',
        ];

        foreach ($violationCases as $text) {
            $this->assertSame(
                ['value_text' => $violation],
                RuleValue::shapeErrors(['value_type' => 'json', 'value_text' => $text]),
                "Expected violation error for JSON [{$text}]",
            );
        }

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $bracketJson = '[{"from_rial":0,"to_rial":999999,"rate":0.1},{"from_rial":1000000,"to_rial":null,"rate":0.2}]';

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.brackets.bad',
                'values' => [
                    ['key' => 'demo.brackets', 'value_type' => 'json', 'value_text' => '[{"from_rial":0,"to_rial":100,"rate":0.2},{"from_rial":102,"to_rial":null,"rate":0.3}]'],
                ],
            ]))
            ->assertSessionHasErrors([
                'values.0.value_text' => $violation,
            ]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.brackets.ok',
                'values' => [
                    ['key' => 'demo.brackets', 'value_type' => 'json', 'unit' => 'brackets', 'value_text' => $bracketJson],
                ],
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.brackets.ok')->firstOrFail();
        $value = $pack->values()->where('key', 'demo.brackets')->firstOrFail();
        $this->assertSame($bracketJson, $value->value_text);
        $this->assertSame([
            ['from_rial' => 0, 'to_rial' => 999999, 'rate' => 0.1],
            ['from_rial' => 1000000, 'to_rial' => null, 'rate' => 0.2],
        ], $value->resolvedValue());
        $this->assertFalse(RulePack::query()->where('code', 'demo.brackets.bad')->exists());
    }

    public function test_invalid_date_and_corrupt_json_fail_as_validation_exception(): void
    {
        $dateMessage = 'تاریخ قاعده باید به قالب YYYY-MM-DD باشد.';
        $jsonMessage = 'مقدار JSON قاعده معتبر نیست.';

        $this->assertSame([], RuleValue::shapeErrors(['value_type' => 'date', 'value_text' => '2026-02-28']));
        $this->assertSame([], RuleValue::shapeErrors(['value_type' => 'date', 'value_text' => '2028-02-29']));

        foreach (['2026-02-30', '2026-13-01', '9999-99-99', '2026-2-8', '2026-02-28T00:00:00', '', 'not-a-date'] as $badDate) {
            $this->assertSame(
                ['value_text' => $dateMessage],
                RuleValue::shapeErrors(['value_type' => 'date', 'value_text' => $badDate]),
                "Expected date error for [{$badDate}]",
            );
        }

        foreach (['{bad json', '123', 'null', 'true', '"text"', '[1,2', ''] as $badJson) {
            $this->assertSame(
                ['value_text' => $jsonMessage],
                RuleValue::shapeErrors(['value_type' => 'json', 'value_text' => $badJson]),
                "Expected JSON error for [{$badJson}]",
            );
        }

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => 'demo.date.bad', 'value_type' => 'date', 'value_text' => '2026-02-30'],
                ],
            ]))
            ->assertSessionHasErrors(['values.0.value_text' => $dateMessage]);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'values' => [
                    ['key' => 'demo.json.bad', 'value_type' => 'json', 'value_text' => '{bad json'],
                ],
            ]))
            ->assertSessionHasErrors(['values.0.value_text' => $jsonMessage]);

        $this->assertSame(0, RulePack::query()->count());

        $pack = $this->makeCompanyDraft($company, ['code' => 'demo.corrupt']);

        $this->assertValidationMessage(
            fn () => RuleValue::create([
                'rule_pack_id' => $pack->id,
                'key' => 'demo.invalid.date',
                'value_type' => 'date',
                'value_text' => '2026-13-40',
            ]),
            'value_text',
            $dateMessage,
        );

        $this->assertValidationMessage(
            fn () => RuleValue::create([
                'rule_pack_id' => $pack->id,
                'key' => 'demo.invalid.json',
                'value_type' => 'json',
                'value_text' => '{broken',
            ]),
            'value_text',
            $jsonMessage,
        );

        $now = now();
        $rows = [
            [
                'key' => 'demo.corrupt.json',
                'value_type' => 'json',
                'value_int' => null,
                'value_decimal' => null,
                'value_bool' => null,
                'value_text' => '{bad',
            ],
            [
                'key' => 'demo.corrupt.date',
                'value_type' => 'date',
                'value_int' => null,
                'value_decimal' => null,
                'value_bool' => null,
                'value_text' => '2026-02-30',
            ],
            [
                'key' => 'demo.corrupt.shape',
                'value_type' => 'int',
                'value_int' => null,
                'value_decimal' => null,
                'value_bool' => null,
                'value_text' => '5',
            ],
        ];

        foreach ($rows as $row) {
            DB::table('rule_values')->insert(array_merge($row, [
                'rule_pack_id' => $pack->id,
                'unit' => null,
                'source_reference' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]));
        }

        $corruptJson = RuleValue::query()->where('rule_pack_id', $pack->id)->where('key', 'demo.corrupt.json')->firstOrFail();
        $this->assertValidationMessage(fn () => $corruptJson->resolvedValue(), 'value_text', $jsonMessage);
        $this->assertValidationMessage(fn () => $corruptJson->canonicalValue(), 'value_text', $jsonMessage);

        $corruptDate = RuleValue::query()->where('rule_pack_id', $pack->id)->where('key', 'demo.corrupt.date')->firstOrFail();
        $this->assertValidationMessage(fn () => $corruptDate->resolvedValue(), 'value_text', $dateMessage);
        $this->assertValidationMessage(fn () => $corruptDate->canonicalValue(), 'value_text', $dateMessage);

        $corruptShape = RuleValue::query()->where('rule_pack_id', $pack->id)->where('key', 'demo.corrupt.shape')->firstOrFail();
        $this->assertValidationMessage(
            fn () => $corruptShape->resolvedValue(),
            'value_type',
            'نوع مقدار قاعده با ستون مقدار هم‌خوانی ندارد.',
        );
        $this->assertValidationMessage(
            fn () => $corruptShape->canonicalValue(),
            'value_type',
            'نوع مقدار قاعده با ستون مقدار هم‌خوانی ندارد.',
        );
    }

    public function test_hr_cannot_view_or_write_rule_packs(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');
        $draft = $this->makeCompanyDraft($company, ['code' => 'demo.hr.target']);

        $this->actingAs($hr)->get(route('settings.rule-packs.index'))->assertForbidden();
        $this->actingAs($hr)->get(route('settings.rule-packs.create'))->assertForbidden();
        $this->actingAs($hr)->post(route('settings.rule-packs.store'), $this->payload())->assertForbidden();
        $this->actingAs($hr)->get(route('settings.rule-packs.edit', $draft))->assertForbidden();
        $this->actingAs($hr)->put(route('settings.rule-packs.update', $draft), $this->payload())->assertForbidden();
        $this->actingAs($hr)->delete(route('settings.rule-packs.destroy', $draft))->assertForbidden();
        $this->actingAs($hr)->post(route('settings.rule-packs.approve', $draft))->assertForbidden();

        $this->assertSame('demo.hr.target', $draft->fresh()->code);
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertFalse(RulePack::query()->where('code', 'demo.http')->exists());
        $this->assertSame(0, DB::table('audit_logs')->where('user_id', $hr->id)->count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'rule_pack.created')->where('entity_id', $draft->id)->count());
        $this->assertSame(0, DB::table('audit_logs')->whereIn('action', ['rule_pack.updated', 'rule_pack.deleted', 'rule_pack.approved'])->count());
    }

    public function test_accountant_cannot_approve_pack(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($accountant)
            ->post(route('settings.rule-packs.store'), $this->payload())
            ->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.http')->firstOrFail();

        $this->actingAs($accountant)
            ->post(route('settings.rule-packs.approve', $pack))
            ->assertForbidden();

        try {
            $this->registry()->approve($pack, $accountant);
            $this->fail('Expected AuthorizationException was not thrown.');
        } catch (AuthorizationException $exception) {
            $this->assertSame('اجازهٔ تأیید بستهٔ قواعد را ندارید.', $exception->getMessage());
        }

        $pack->refresh();
        $this->assertSame('draft', $pack->status);
        $this->assertNull($pack->approved_by_name);
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.approved')->count());
    }

    public function test_owner_approves_accountant_draft_and_audit_records_signoff(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($accountant)
            ->post(route('settings.rule-packs.store'), $this->payload())
            ->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.http')->firstOrFail();
        $draftChecksum = $pack->checksum;

        $response = $this->actingAs($owner)->post(route('settings.rule-packs.approve', $pack));

        $response->assertRedirect(route('settings.rule-packs.index'));
        $response->assertSessionHas('status', 'بستهٔ قواعد تأیید شد.');

        $pack->refresh();
        $this->assertSame('approved', $pack->status);
        $this->assertSame($owner->name, $pack->approved_by_name);
        $this->assertNotNull($pack->approved_at);
        $this->assertNull($pack->approval_reference);
        $this->assertNotSame($draftChecksum, $pack->checksum);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $pack->checksum);
        $this->assertTrue($pack->hasValidChecksum());

        $audit = $this->latestAudit('rule_pack.approved', $pack->id);
        $this->assertNotNull($audit);
        $this->assertSame($owner->id, (int) $audit->user_id);
        $this->assertSame('owner', $audit->actor_role);
        $this->assertSame($company->id, (int) $audit->company_id);
        $this->assertNull($audit->reason);

        $before = json_decode((string) $audit->before_json, true);
        $after = json_decode((string) $audit->after_json, true);
        $this->assertSame($draftChecksum, $before['checksum']);
        $this->assertSame($pack->checksum, $after['checksum']);
        $this->assertNull($before['approved_by_name']);
        $this->assertSame($owner->name, $after['approved_by_name']);
        $this->assertSame(
            ['approval_reference', 'approved_by_name', 'checksum', 'effective_from', 'effective_to', 'is_synthetic'],
            $this->sortedKeys($before),
        );
        $this->assertSame($this->sortedKeys($before), $this->sortedKeys($after));

        $map = AuditMap::all();
        $this->assertSame('ثبت تأیید بستهٔ قواعد', $map['actions']['rule_pack.approved']);
        $this->assertSame('اثر انگشت محتوا', $map['fields']['checksum']);
        $this->assertSame('شروع اعتبار', $map['fields']['effective_from']);
        $this->assertSame('پایان اعتبار', $map['fields']['effective_to']);
        $this->assertSame('ساختگی', $map['fields']['is_synthetic']);
        $this->assertSame('مرجع تأیید', $map['fields']['approval_reference']);
        $this->assertSame('نام تأییدکننده', $map['fields']['approved_by_name']);

        $this->assertSame(1000, $this->resolver()->value($pack, 'demo.alpha', $company));

        $this->actingAs($accountant)->post(route('settings.rule-packs.store'), $this->payload([
            'code' => 'demo.reference',
            'effective_from' => '2026-03-01',
            'effective_to' => '2026-03-31',
        ]))->assertRedirect(route('settings.rule-packs.index'));

        $second = RulePack::query()->where('code', 'demo.reference')->firstOrFail();
        $approved = $this->registry()->approve(
            $second,
            $owner,
            '  مرجع ۱۲  ',
            CarbonImmutable::parse('2026-02-01 10:30:00'),
        );

        $this->assertSame('approved', $approved->status);
        $this->assertSame('مرجع ۱۲', $approved->approval_reference);
        $this->assertSame('2026-02-01 10:30:00', $approved->approved_at?->format('Y-m-d H:i:s'));
        $secondAudit = $this->latestAudit('rule_pack.approved', $approved->id);
        $this->assertNotNull($secondAudit);
        $afterSecond = json_decode((string) $secondAudit->after_json, true);
        $this->assertSame('مرجع ۱۲', $afterSecond['approval_reference']);
        $this->assertNull($secondAudit->reason);
    }

    public function test_creator_and_editor_cannot_approve_own_draft_sod(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $secondOwner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $sodMessage = 'پیشنهاددهنده یا ویرایشگر بسته نمی‌تواند همان بسته را تأیید کند.';

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.sod.creator',
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $creatorPack = RulePack::query()->where('code', 'demo.sod.creator')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.approve', $creatorPack))
            ->assertSessionHasErrors(['approval' => $sodMessage]);

        $this->assertSame('draft', $creatorPack->fresh()->status);
        $this->assertNull($creatorPack->fresh()->approved_by_name);
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.approved')->where('entity_id', $creatorPack->id)->count());

        $this->actingAs($secondOwner)
            ->post(route('settings.rule-packs.approve', $creatorPack))
            ->assertRedirect(route('settings.rule-packs.index'));

        $creatorPack->refresh();
        $this->assertSame('approved', $creatorPack->status);
        $this->assertSame($secondOwner->name, $creatorPack->approved_by_name);

        $this->actingAs($accountant)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.sod.editor',
                'effective_from' => '2026-02-01',
                'effective_to' => '2026-02-28',
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $editedPack = RulePack::query()->where('code', 'demo.sod.editor')->firstOrFail();

        $this->actingAs($owner)
            ->put(route('settings.rule-packs.update', $editedPack), $this->payload([
                'code' => 'demo.sod.editor',
                'title_fa' => 'بستهٔ ویرایش‌شده توسط مالک',
                'effective_from' => '2026-02-01',
                'effective_to' => '2026-02-28',
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $this->assertSame('بستهٔ ویرایش‌شده توسط مالک', $editedPack->fresh()->title_fa);

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.approve', $editedPack))
            ->assertSessionHasErrors(['approval' => $sodMessage]);

        $this->assertSame('draft', $editedPack->fresh()->status);
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.approved')->where('entity_id', $editedPack->id)->count());

        $this->assertValidationMessage(
            fn () => $this->registry()->approve($editedPack, $owner),
            'approval',
            $sodMessage,
        );
    }

    public function test_approved_pack_is_immutable_for_update_delete_and_value_changes(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $draft = $this->makeCompanyDraft($company, [
            'code' => 'demo.immutable',
        ], [
            ['key' => 'demo.value', 'value_type' => 'int', 'value_int' => 5],
        ]);

        $approved = $this->registry()->approve($draft, $owner);
        $originalChecksum = $approved->checksum;
        $value = $approved->values()->where('key', 'demo.value')->firstOrFail();

        try {
            $approved->update(['title_fa' => 'تلاش برای تغییر']);
            $this->fail('Expected LogicException on approved pack update.');
        } catch (LogicException $exception) {
            $this->assertSame('بستهٔ قواعد تأییدشده یا بازنشسته قابل تغییر نیست.', $exception->getMessage());
        }

        $approved->refresh();

        try {
            $approved->delete();
            $this->fail('Expected LogicException on approved pack delete.');
        } catch (LogicException $exception) {
            $this->assertSame('فقط پیش‌نویس بستهٔ قواعد قابل حذف است.', $exception->getMessage());
        }

        $this->assertValidationMessage(
            fn () => $this->registry()->update($approved, ['title_fa' => 'تلاش دیگر']),
            'status',
            'فقط بستهٔ قواعد پیش‌نویس قابل ویرایش است.',
        );

        $this->assertValidationMessage(
            fn () => $this->registry()->deleteDraft($approved),
            'status',
            'فقط پیش‌نویس بستهٔ قواعد قابل حذف است.',
        );

        $this->assertValidationMessage(
            fn () => $this->registry()->addValue($approved, [
                'key' => 'demo.extra',
                'value_type' => 'int',
                'value_int' => 9,
            ]),
            'status',
            'فقط بستهٔ قواعد پیش‌نویس قابل ویرایش است.',
        );

        $immutableValueMessage = 'مقادیر بستهٔ قواعد تأییدشده قابل تغییر نیست.';

        $this->assertValidationMessage(
            fn () => RuleValue::create([
                'rule_pack_id' => $approved->id,
                'key' => 'demo.new',
                'value_type' => 'int',
                'value_int' => 1,
            ]),
            'rule_pack',
            $immutableValueMessage,
        );

        $this->assertValidationMessage(
            fn () => $value->update(['value_int' => 99]),
            'rule_pack',
            $immutableValueMessage,
        );

        $this->assertValidationMessage(
            fn () => $value->delete(),
            'rule_pack',
            $immutableValueMessage,
        );

        $approved->refresh();
        $this->assertSame('approved', $approved->status);
        $this->assertSame($originalChecksum, $approved->checksum);
        $this->assertTrue($approved->hasValidChecksum());
        $this->assertSame(5, $approved->values()->where('key', 'demo.value')->firstOrFail()->value_int);

        $this->actingAs($owner)->get(route('settings.rule-packs.edit', $approved))->assertForbidden();
        $this->actingAs($owner)->put(route('settings.rule-packs.update', $approved), $this->payload())->assertForbidden();
        $this->actingAs($owner)->delete(route('settings.rule-packs.destroy', $approved))->assertForbidden();
        $this->actingAs($owner)->post(route('settings.rule-packs.approve', $approved))->assertForbidden();
    }

    public function test_only_draft_pack_can_be_deleted_and_delete_is_audited(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($accountant)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.delete.http',
                'values' => [
                    ['key' => 'demo.delete.value', 'value_type' => 'json', 'value_text' => '{"a":1}'],
                ],
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $pack = RulePack::query()->where('code', 'demo.delete.http')->firstOrFail();
        $valueId = $pack->values()->firstOrFail()->id;
        $createdChecksum = $pack->checksum;

        $response = $this->actingAs($accountant)->delete(route('settings.rule-packs.destroy', $pack));

        $response->assertRedirect(route('settings.rule-packs.index'));
        $response->assertSessionHas('status', 'پیش‌نویس بستهٔ قواعد حذف شد.');

        $this->assertDatabaseMissing('rule_packs', ['id' => $pack->id]);
        $this->assertDatabaseMissing('rule_values', ['id' => $valueId]);

        $audit = $this->latestAudit('rule_pack.deleted', $pack->id);
        $this->assertNotNull($audit);
        $this->assertSame($company->id, (int) $audit->company_id);
        $this->assertSame($accountant->id, (int) $audit->user_id);
        $this->assertNull($audit->after_json);
        $before = json_decode((string) $audit->before_json, true);
        $this->assertSame($createdChecksum, $before['checksum']);
        $this->assertSame('2026-01-01', $before['effective_from']);

        $this->actingAs($accountant)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.delete.approved',
                'effective_from' => '2026-02-01',
                'effective_to' => '2026-02-28',
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $second = RulePack::query()->where('code', 'demo.delete.approved')->firstOrFail();

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.approve', $second))
            ->assertRedirect(route('settings.rule-packs.index'));

        $this->assertSame('approved', $second->fresh()->status);

        $this->actingAs($owner)
            ->delete(route('settings.rule-packs.destroy', $second))
            ->assertForbidden();

        $this->assertValidationMessage(
            fn () => $this->registry()->deleteDraft($second->fresh()),
            'status',
            'فقط پیش‌نویس بستهٔ قواعد قابل حذف است.',
        );

        $this->assertDatabaseHas('rule_packs', ['id' => $second->id, 'status' => 'approved']);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'rule_pack.deleted')->where('entity_id', $pack->id)->count());
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.deleted')->where('entity_id', $second->id)->count());
    }

    public function test_synthetic_pack_cannot_be_approved_outside_local_and_testing(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $syntheticMessage = 'بستهٔ قواعد ساختگی در محیط غیرنمونه‌ای قابل تأیید نیست.';

        $globalActive = $this->makeActive([
            'code' => 'demo.env.global',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ]);

        $syntheticDraft = $this->makeCompanyDraft($company, [
            'code' => 'demo.env.synthetic',
            'effective_from' => '2026-02-01',
            'effective_to' => '2026-02-28',
        ]);

        $nonSyntheticDraft = $this->makeCompanyDraft($company, [
            'code' => 'demo.env.documented',
            'effective_from' => '2026-03-01',
            'effective_to' => '2026-03-31',
            'is_synthetic' => false,
            'source_note' => 'قرارداد داخلی شماره ۹۹',
        ]);

        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $this->assertValidationMessage(
                fn () => $this->registry()->approve($syntheticDraft, $owner),
                'is_synthetic',
                $syntheticMessage,
            );

            $this->assertValidationMessage(
                fn () => $this->registry()->activateSynthetic($syntheticDraft),
                'is_synthetic',
                $syntheticMessage,
            );

            $this->assertSame('draft', $syntheticDraft->fresh()->status);
            $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.approved')->where('entity_id', $syntheticDraft->id)->count());

            try {
                $this->resolver()->forDate(null, CarbonImmutable::parse('2026-01-15'));
                $this->fail('Expected SyntheticRulePackNotAllowed forDate.');
            } catch (SyntheticRulePackNotAllowed) {
                $this->addToAssertionCount(1);
            }

            try {
                $this->resolver()->value($globalActive, 'demo.missing');
                $this->fail('Expected SyntheticRulePackNotAllowed value.');
            } catch (SyntheticRulePackNotAllowed) {
                $this->addToAssertionCount(1);
            }

            (new SyntheticRulePackSeeder)->run();
            $this->assertSame(0, RulePack::query()->where('code', 'demo.synthetic')->count());

            $documented = $this->registry()->approve($nonSyntheticDraft, $owner);
            $this->assertSame('approved', $documented->status);
            $this->assertFalse($documented->is_synthetic);
        } finally {
            $this->app['env'] = $originalEnv;
        }

        $this->assertSame('testing', $this->app['env']);
        $this->assertSame('approved', RulePack::query()->findOrFail($nonSyntheticDraft->id)->status);
    }

    public function test_other_company_pack_is_forbidden_on_read_write_delete_and_approve(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');

        $global = $this->makeActive([
            'code' => 'demo.scope.global',
            'title_fa' => 'بستهٔ عمومی برای همه',
        ]);

        $this->actingAs($ownerB)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'code' => 'demo.scope.secret',
                'title_fa' => 'بستهٔ محرمانهٔ شرکت ب',
            ]))
            ->assertRedirect(route('settings.rule-packs.index'));

        $foreign = RulePack::query()->where('code', 'demo.scope.secret')->firstOrFail();
        $this->assertSame($companyB->id, $foreign->company_id);

        $this->actingAs($ownerA)
            ->get(route('settings.rule-packs.index'))
            ->assertOk()
            ->assertSee($global->title_fa)
            ->assertDontSee('بستهٔ محرمانهٔ شرکت ب');

        $this->actingAs($ownerA)->get(route('settings.rule-packs.edit', $foreign))->assertForbidden();
        $this->actingAs($ownerA)->put(route('settings.rule-packs.update', $foreign), $this->payload())->assertForbidden();
        $this->actingAs($ownerA)->delete(route('settings.rule-packs.destroy', $foreign))->assertForbidden();
        $this->actingAs($ownerA)->post(route('settings.rule-packs.approve', $foreign))->assertForbidden();

        $this->assertDatabaseHas('rule_packs', [
            'id' => $foreign->id,
            'company_id' => $companyB->id,
            'status' => 'draft',
            'title_fa' => 'بستهٔ محرمانهٔ شرکت ب',
        ]);
        $this->assertSame(1, DB::table('audit_logs')->where('entity_id', $foreign->id)->where('action', 'rule_pack.created')->count());
        $this->assertSame(0, DB::table('audit_logs')->where('entity_id', $foreign->id)->whereIn('action', ['rule_pack.updated', 'rule_pack.deleted', 'rule_pack.approved'])->count());
    }

    public function test_checksum_covers_metadata_and_values_and_resolver_rejects_tampering(): void
    {
        $company = $this->makeCompany();
        $registry = $this->registry();
        $message = RulePack::CHECKSUM_MESSAGE;

        $draft = $this->makeCompanyDraft($company, [
            'code' => 'demo.checksum.full',
            'title_fa' => 'بستهٔ اثر انگشت',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ], [
            ['key' => 'demo.alpha', 'value_type' => 'int', 'value_int' => 7, 'unit' => 'rial', 'source_reference' => 'fixture'],
            ['key' => 'demo.beta', 'value_type' => 'decimal', 'value_decimal' => '2.500000', 'unit' => 'percent'],
        ]);

        $c0 = $draft->checksum;
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $c0);
        $this->assertTrue($draft->hasValidChecksum());

        $c1 = $registry->update($draft, ['title_fa' => 'بستهٔ اثر انگشت ویرایش‌شده'])->checksum;
        $this->assertNotSame($c0, $c1);

        $c2 = $registry->update($draft->fresh(), ['effective_to' => '2026-02-28'])->checksum;
        $this->assertNotSame($c1, $c2);

        $c3 = $registry->update($draft->fresh(), [], [
            ['key' => 'demo.alpha', 'value_type' => 'int', 'value_int' => 7, 'unit' => 'toman', 'source_reference' => 'fixture'],
            ['key' => 'demo.beta', 'value_type' => 'decimal', 'value_decimal' => '2.500000', 'unit' => 'percent'],
        ])->checksum;
        $this->assertNotSame($c2, $c3);

        $alpha = $draft->fresh()->values()->where('key', 'demo.alpha')->firstOrFail();
        $alpha->update(['source_reference' => 'fixture-updated']);
        $c4 = $draft->fresh()->checksum;
        $this->assertNotSame($c3, $c4);

        $c5 = $registry->update($draft->fresh(), ['source_note' => 'Synthetic fixture updated note'])->checksum;
        $this->assertNotSame($c4, $c5);

        $c6 = $registry->update($draft->fresh(), [
            'is_synthetic' => false,
            'source_note' => 'سند داخلی آزمایشی',
        ])->checksum;
        $this->assertNotSame($c5, $c6);
        $this->assertTrue($draft->fresh()->hasValidChecksum());

        $approved = $this->registry()->activateSynthetic($this->makeCompanyDraft($company, [
            'code' => 'demo.checksum.approved',
            'effective_from' => '2026-04-01',
            'effective_to' => '2026-04-30',
        ], [
            ['key' => 'demo.alpha', 'value_type' => 'int', 'value_int' => 7],
        ]));

        $originalTitle = $approved->title_fa;
        $originalChecksum = $approved->checksum;
        $value = $approved->values()->where('key', 'demo.alpha')->firstOrFail();

        DB::table('rule_packs')->where('id', $approved->id)->update(['title_fa' => 'عنوان دستکاری‌شده']);
        $this->assertFalse(RulePack::query()->findOrFail($approved->id)->hasValidChecksum());
        $this->assertValidationMessage(
            fn () => $this->resolver()->forDate($company, CarbonImmutable::parse('2026-04-15')),
            'checksum',
            $message,
        );
        $this->assertValidationMessage(
            fn () => $this->resolver()->value(RulePack::query()->findOrFail($approved->id), 'demo.alpha', $company),
            'checksum',
            $message,
        );
        DB::table('rule_packs')->where('id', $approved->id)->update(['title_fa' => $originalTitle]);

        DB::table('rule_packs')->where('id', $approved->id)->update(['checksum' => null]);
        $this->assertFalse(RulePack::query()->findOrFail($approved->id)->hasValidChecksum());
        $this->assertValidationMessage(
            fn () => $this->resolver()->forDate($company, CarbonImmutable::parse('2026-04-15')),
            'checksum',
            $message,
        );
        DB::table('rule_packs')->where('id', $approved->id)->update(['checksum' => $originalChecksum]);

        DB::table('rule_values')->where('id', $value->id)->update(['value_int' => 9999]);
        $this->assertFalse(RulePack::query()->findOrFail($approved->id)->hasValidChecksum());
        $this->assertValidationMessage(
            fn () => $this->resolver()->forDate($company, CarbonImmutable::parse('2026-04-15')),
            'checksum',
            $message,
        );
        $this->assertValidationMessage(
            fn () => $this->resolver()->value(RulePack::query()->findOrFail($approved->id), 'demo.alpha', $company),
            'checksum',
            $message,
        );
        DB::table('rule_values')->where('id', $value->id)->update(['value_int' => 7]);

        $resolved = $this->resolver()->forDate($company, CarbonImmutable::parse('2026-04-15'));
        $this->assertTrue($resolved->is($approved));
        $this->assertTrue($resolved->relationLoaded('values'));
        $this->assertSame(7, $this->resolver()->value($resolved, 'demo.alpha', $company));
    }

    public function test_resolver_fails_closed_on_missing_or_ambiguous_packs_and_eager_loads_values(): void
    {
        try {
            $this->resolver()->forDate(null, CarbonImmutable::parse('2026-01-15'));
            $this->fail('Expected MissingRulePack for missing global pack.');
        } catch (MissingRulePack) {
            $this->addToAssertionCount(1);
        }

        $emptyCompany = $this->makeCompany();

        try {
            $this->resolver()->forDate($emptyCompany, CarbonImmutable::parse('2026-01-15'));
            $this->fail('Expected MissingRulePack for missing company/global pack.');
        } catch (MissingRulePack) {
            $this->addToAssertionCount(1);
        }

        $legacy = [
            'company_id' => null,
            'title_fa' => 'بستهٔ قدیمی هم‌پوشان',
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ];

        RulePack::query()->create(array_merge($legacy, [
            'code' => 'demo.ambiguous.a',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-02-15',
        ]));
        RulePack::query()->create(array_merge($legacy, [
            'code' => 'demo.ambiguous.b',
            'effective_from' => '2026-01-15',
            'effective_to' => '2026-03-01',
        ]));

        try {
            $this->resolver()->forDate(null, CarbonImmutable::parse('2026-02-01'));
            $this->fail('Expected AmbiguousRulePack for overlapping global packs.');
        } catch (AmbiguousRulePack) {
            $this->addToAssertionCount(1);
        }

        $company = $this->makeCompany();
        $companyLegacy = array_merge($legacy, [
            'company_id' => $company->id,
            'source_note' => 'Synthetic fixture — not a legal value',
        ]);
        RulePack::query()->create(array_merge($companyLegacy, [
            'code' => 'demo.ambiguous.company.a',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-02-15',
        ]));
        RulePack::query()->create(array_merge($companyLegacy, [
            'code' => 'demo.ambiguous.company.b',
            'effective_from' => '2026-01-15',
            'effective_to' => '2026-03-01',
        ]));

        try {
            $this->resolver()->forDate($company, CarbonImmutable::parse('2026-02-01'));
            $this->fail('Expected AmbiguousRulePack for overlapping company packs.');
        } catch (AmbiguousRulePack) {
            $this->addToAssertionCount(1);
        }

        $eagerCompany = $this->makeCompany();
        $eagerPack = $this->registry()->activateSynthetic($this->makeCompanyDraft($eagerCompany, [
            'code' => 'demo.eager.company',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ], [
            ['key' => 'demo.eager', 'value_type' => 'int', 'value_int' => 11],
        ]));

        $selected = $this->resolver()->forDate($eagerCompany, CarbonImmutable::parse('2026-01-15'));
        $this->assertTrue($selected->is($eagerPack));
        $this->assertTrue($selected->relationLoaded('values'));
        $this->assertSame(11, $this->resolver()->value($selected, 'demo.eager', $eagerCompany));

        $globalEager = $this->makeActive([
            'code' => 'demo.eager.global',
            'effective_from' => '2027-01-01',
            'effective_to' => '2027-01-31',
        ], [
            ['key' => 'demo.eager.global', 'value_type' => 'string', 'value_text' => 'نمونه'],
        ]);

        $fallbackCompany = $this->makeCompany();
        $fallback = $this->resolver()->forDate($fallbackCompany, CarbonImmutable::parse('2027-01-15'));
        $this->assertTrue($fallback->is($globalEager));
        $this->assertTrue($fallback->relationLoaded('values'));
        $this->assertSame('نمونه', $this->resolver()->value($fallback, 'demo.eager.global', $fallbackCompany));
    }

    public function test_resolver_value_refuses_cross_company_pack_and_draft_pack(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $scopeMessage = 'دسترسی به بستهٔ قواعد این شرکت مجاز نیست.';

        $assertAuthorization = function (callable $callback, string $message) use (&$scopeMessage): void {
            try {
                $callback();
                $this->fail('Expected AuthorizationException was not thrown.');
            } catch (AuthorizationException $exception) {
                $this->assertSame($scopeMessage, $exception->getMessage());
            }
        };

        $draft = $this->makeCompanyDraft($companyA, [
            'code' => 'demo.resolver.draft',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ], [
            ['key' => 'demo.value', 'value_type' => 'int', 'value_int' => 3],
        ]);

        $this->assertValidationMessage(
            fn () => $this->resolver()->value($draft, 'demo.value', $companyA),
            'status',
            'فقط بستهٔ قواعد تأییدشده قابل استفاده است.',
        );

        $assertAuthorization(fn () => $this->resolver()->value($draft, 'demo.value', $companyB), $scopeMessage);
        $assertAuthorization(fn () => $this->resolver()->value($draft, 'demo.value', null), $scopeMessage);

        $approved = $this->registry()->activateSynthetic($draft);

        $this->assertSame(3, $this->resolver()->value($approved, 'demo.value', $companyA));
        $assertAuthorization(fn () => $this->resolver()->value($approved, 'demo.value', $companyB), $scopeMessage);
        $assertAuthorization(fn () => $this->resolver()->value($approved, 'demo.value', null), $scopeMessage);

        try {
            $this->resolver()->value($approved, 'demo.unknown', $companyA);
            $this->fail('Expected MissingRuleValue.');
        } catch (MissingRuleValue) {
            $this->addToAssertionCount(1);
        }

        $global = $this->makeActive([
            'code' => 'demo.resolver.global',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ], [
            ['key' => 'demo.value', 'value_type' => 'int', 'value_int' => 4],
        ]);

        $this->assertSame(4, $this->resolver()->value($global, 'demo.value', $companyA));
        $this->assertSame(4, $this->resolver()->value($global, 'demo.value', $companyB));
        $this->assertSame(4, $this->resolver()->value($global, 'demo.value'));

        $selectedForB = $this->resolver()->forDate($companyB, CarbonImmutable::parse('2026-01-15'));
        $this->assertTrue($selectedForB->is($global));
        $this->assertFalse($selectedForB->is($approved));
    }

    public function test_approval_rejects_overlap_and_tampered_draft_checksum(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $first = $this->makeCompanyDraft($company, [
            'code' => 'demo.approve.overlap.a',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
        ]);
        $second = $this->makeCompanyDraft($company, [
            'code' => 'demo.approve.overlap.b',
            'effective_from' => '2026-03-01',
            'effective_to' => '2026-03-31',
        ]);

        DB::table('rule_packs')->where('id', $first->id)->update(['effective_to' => '2026-03-15']);

        $this->assertValidationMessage(
            fn () => $this->registry()->approve($first->fresh(), $owner),
            'effective_from',
            'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.',
        );
        $this->assertSame('draft', $first->fresh()->status);
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.approved')->count());

        DB::table('rule_packs')->where('id', $first->id)->update(['effective_to' => '2026-01-31']);

        $third = $this->makeCompanyDraft($company, [
            'code' => 'demo.approve.tamper',
            'effective_from' => '2026-05-01',
            'effective_to' => '2026-05-31',
        ], [
            ['key' => 'demo.value', 'value_type' => 'int', 'value_int' => 5],
        ]);
        $originalChecksum = $third->checksum;
        $value = $third->values()->firstOrFail();

        DB::table('rule_values')->where('id', $value->id)->update(['value_int' => 99]);

        $this->assertValidationMessage(
            fn () => $this->registry()->approve($third->fresh(), $owner),
            'checksum',
            RulePack::CHECKSUM_MESSAGE,
        );
        $this->assertSame('draft', $third->fresh()->status);
        $this->assertSame(0, DB::table('audit_logs')->where('action', 'rule_pack.approved')->where('entity_id', $third->id)->count());

        DB::table('rule_values')->where('id', $value->id)->update(['value_int' => 5]);
        DB::table('rule_packs')->where('id', $third->id)->update(['checksum' => null]);

        $this->assertValidationMessage(
            fn () => $this->registry()->approve($third->fresh(), $owner),
            'checksum',
            RulePack::CHECKSUM_MESSAGE,
        );

        DB::table('rule_packs')->where('id', $third->id)->update(['checksum' => $originalChecksum]);
        $approved = $this->registry()->approve($third->fresh(), $owner);

        $this->assertSame('approved', $approved->status);
        $this->assertTrue($approved->hasValidChecksum());
        $this->assertSame($owner->name, $approved->approved_by_name);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'rule_pack.approved')->where('entity_id', $third->id)->count());
        $this->assertSame($second->id, RulePack::query()->where('code', 'demo.approve.overlap.b')->firstOrFail()->id);
    }

    public function test_rule_permissions_are_seeded_additively_for_owner_and_accountant_only(): void
    {
        $this->assertSame(['accountant', 'hr', 'owner'], Role::query()->orderBy('name')->pluck('name')->all());
        $this->assertSame(3, Role::query()->count());

        $rulesPermissions = Permission::query()
            ->whereIn('name', ['rules.view', 'rules.manage', 'rules.approve'])
            ->orderBy('name')
            ->pluck('name')
            ->all();
        $this->assertSame(['rules.approve', 'rules.manage', 'rules.view'], $rulesPermissions);
        $this->assertSame(3, Permission::query()->where('name', 'like', 'rules.%')->count());
        $this->assertSame('web', Permission::findByName('rules.view', 'web')->guard_name);

        $rolePermissions = function (string $role): array {
            $names = Role::findByName($role, 'web')->permissions()->pluck('name')->all();
            sort($names, SORT_STRING);

            return $names;
        };

        $this->assertContains('rules.view', $rolePermissions('owner'));
        $this->assertContains('rules.manage', $rolePermissions('owner'));
        $this->assertContains('rules.approve', $rolePermissions('owner'));
        $this->assertContains('organization.view', $rolePermissions('owner'));
        $this->assertContains('users.manage', $rolePermissions('owner'));

        $this->assertContains('rules.view', $rolePermissions('accountant'));
        $this->assertContains('rules.manage', $rolePermissions('accountant'));
        $this->assertNotContains('rules.approve', $rolePermissions('accountant'));
        $this->assertContains('audit.view', $rolePermissions('accountant'));

        $hrPermissions = $rolePermissions('hr');
        $this->assertNotContains('rules.view', $hrPermissions);
        $this->assertNotContains('rules.manage', $hrPermissions);
        $this->assertNotContains('rules.approve', $hrPermissions);
        $this->assertContains('employees.manage', $hrPermissions);

        Permission::findOrCreate('custom.probe', 'web');
        Role::findByName('accountant', 'web')->givePermissionTo('custom.probe');

        $this->seed(RulePermissionsSeeder::class);
        $this->seed(RulePermissionsSeeder::class);

        $accountantPermissions = $rolePermissions('accountant');
        $this->assertContains('custom.probe', $accountantPermissions);
        $this->assertContains('rules.view', $accountantPermissions);
        $this->assertContains('rules.manage', $accountantPermissions);
        $this->assertNotContains('rules.approve', $accountantPermissions);
        $this->assertSame(3, Role::query()->count());
        $this->assertSame(3, Permission::query()->where('name', 'like', 'rules.%')->count());

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');
        $hr = $this->makeUser($company, 'hr');

        $this->assertTrue($owner->can('rules.view'));
        $this->assertTrue($owner->can('rules.manage'));
        $this->assertTrue($owner->can('rules.approve'));
        $this->assertTrue($accountant->can('rules.view'));
        $this->assertTrue($accountant->can('rules.manage'));
        $this->assertFalse($accountant->can('rules.approve'));
        $this->assertFalse($hr->can('rules.view'));
        $this->assertFalse($hr->can('rules.manage'));
        $this->assertFalse($hr->can('rules.approve'));
    }

    public function test_forms_render_exact_persian_labels_and_errors(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $description = 'فیلدهای ستاره‌دار الزامی‌اند. این فرم فقط پیش‌نویس ثبت می‌کند و هیچ نرخ یا سقف قانونی را پیش‌فرض نمی‌گیرد. بستهٔ تأییدشده قابل ویرایش نیست.';

        $this->actingAs($owner)
            ->get(route('settings.rule-packs.create'))
            ->assertOk()
            ->assertSee('افزودن بستهٔ قواعد — کابین')
            ->assertSee('بسته‌های قواعد')
            ->assertSee('افزودن بستهٔ قواعد')
            ->assertSee($description)
            ->assertSee('عنوان بستهٔ قواعد')
            ->assertSee('کد بستهٔ قواعد')
            ->assertSee('کد یکتا در دامنهٔ شرکت و بازهٔ اعتبار است.')
            ->assertSee('شروع اعتبار (میلادی)')
            ->assertSee('پایان اعتبار (میلادی)')
            ->assertSee('خالی یعنی بدون پایان.')
            ->assertSee('منبع یا یادداشت مستند')
            ->assertSee('برای بستهٔ غیرساختگی الزامی است.')
            ->assertSee('بستهٔ ساختگی (فقط محیط نمونه)')
            ->assertSee('بستهٔ ساختگی در محیط غیرنمونه‌ای قابل تأیید و استفاده نیست.')
            ->assertSee('type="hidden" name="is_synthetic" value="0"', false)
            ->assertSee('name="values[0][key]"', false)
            ->assertSee('مقادیر قاعده')
            ->assertSee('کلید قاعده')
            ->assertSee('نوع مقدار')
            ->assertSee('عدد صحیح')
            ->assertSee('اعشاری')
            ->assertSee('بولی')
            ->assertSee('متن')
            ->assertSee('تاریخ')
            ->assertSee('JSON')
            ->assertSee('واحد')
            ->assertSee('مثال: percent / rial / brackets')
            ->assertSee('منبع مقدار')
            ->assertSee('مقدار عدد صحیح')
            ->assertSee('مقدار اعشاری')
            ->assertSee('بولی (بله)')
            ->assertSee('مقدار متنی / تاریخ / JSON')
            ->assertSee('افزودن ردیف مقدار')
            ->assertSee('حذف ردیف')
            ->assertSee('ثبت پیش‌نویس بستهٔ قواعد')
            ->assertSee('بازگشت به فهرست');

        $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'title_fa' => '',
                'code' => 'demo.form.errors',
                'effective_from' => '2026-02-01',
                'effective_to' => '2026-01-15',
                'values' => [
                    ['key' => 'demo.form.value', 'value_type' => 'int', 'value_int' => 5],
                ],
            ]))
            ->assertSessionHasErrors([
                'title_fa' => 'عنوان بستهٔ قواعد الزامی است.',
                'effective_to' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
            ]);

        $secondInvalid = $this->actingAs($owner)
            ->post(route('settings.rule-packs.store'), $this->payload([
                'title_fa' => '',
                'code' => 'demo.form.errors',
                'effective_from' => '2026-02-01',
                'effective_to' => '2026-01-15',
                'values' => [
                    ['key' => 'demo.form.value', 'value_type' => 'int', 'value_int' => 5],
                ],
            ]));
        $this->assertSame(302, $secondInvalid->getStatusCode());

        $this->actingAs($owner)
            ->get(route('settings.rule-packs.create'))
            ->assertOk()
            ->assertSee('عنوان بستهٔ قواعد الزامی است.')
            ->assertSee('پایان اعتبار نمی‌تواند قبل از شروع آن باشد.')
            ->assertSee('field__error', false)
            ->assertSee('is-invalid', false)
            ->assertSee('value="demo.form.errors"', false)
            ->assertSee('demo.form.value', false);

        $draft = $this->makeCompanyDraft($company, [
            'code' => 'demo.form.edit',
            'title_fa' => 'بستهٔ قابل ویرایش فرم',
        ], [
            ['key' => 'demo.form.existing', 'value_type' => 'string', 'value_text' => 'مقدار موجود', 'unit' => 'text'],
        ]);

        $this->actingAs($owner)
            ->get(route('settings.rule-packs.edit', $draft))
            ->assertOk()
            ->assertSee('ویرایش بستهٔ قواعد — کابین')
            ->assertSee('ویرایش بستهٔ قواعد')
            ->assertSee($description)
            ->assertSee('ذخیرهٔ تغییرات پیش‌نویس')
            ->assertSee('بازگشت به فهرست')
            ->assertSee('demo.form.existing', false)
            ->assertSee('مقدار موجود', false)
            ->assertSee('name="_method" value="PUT"', false);
    }

    public function test_rule_pack_writes_are_throttled_to_ten_per_minute(): void
    {
        $writeRoutes = [
            'settings.rule-packs.store',
            'settings.rule-packs.update',
            'settings.rule-packs.destroy',
            'settings.rule-packs.approve',
        ];

        foreach ($writeRoutes as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route [{$name}] is not registered.");
            $this->assertContains('throttle:10,1', $route->gatherMiddleware());
        }

        foreach (['settings.rule-packs.index', 'settings.rule-packs.create', 'settings.rule-packs.edit'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route [{$name}] is not registered.");
            $this->assertNotContains('throttle:10,1', $route->gatherMiddleware());
        }

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        for ($attempt = 1; $attempt <= 10; $attempt++) {
            $response = $this->actingAs($owner)->post('/settings/rule-packs', []);
            $this->assertSame(302, $response->getStatusCode(), "Attempt {$attempt} should pass validation redirect.");
        }

        $blocked = $this->actingAs($owner)->post('/settings/rule-packs', []);
        $blocked->assertStatus(429);
        $blocked->assertSee('کمی صبر کنید');
    }
}
