<?php

namespace Tests\Feature;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Services\Rules\RulePackRegistry;
use App\Services\Rules\RulePackResolver;
use Carbon\CarbonImmutable;
use Database\Seeders\SyntheticRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class RulePackTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @param  list<array<string, mixed>>  $values
     */
    private function makePack(array $overrides = [], array $values = []): RulePack
    {
        return app(RulePackRegistry::class)->create(array_merge([
            'company_id' => null,
            'code' => 'demo.pack',
            'title_fa' => 'بستهٔ آزمایشی',
            'effective_from' => '2026-01-01',
            'effective_to' => '2026-01-31',
            'status' => 'approved',
            'is_synthetic' => true,
            'source_note' => 'Synthetic fixture — not a legal value',
        ], $overrides), $values);
    }

    private function resolver(): RulePackResolver
    {
        return app(RulePackResolver::class);
    }

    public function test_effective_date_boundaries_select_the_matching_pack(): void
    {
        $pack = $this->makePack(values: [
            ['key' => 'demo.alpha', 'value_type' => 'int', 'value_int' => 1000, 'unit' => 'rial'],
        ]);

        $this->assertTrue($this->resolver()->forDate(null, CarbonImmutable::parse('2026-01-01'))->is($pack));
        $this->assertTrue($this->resolver()->forDate(null, CarbonImmutable::parse('2026-01-31'))->is($pack));

        foreach (['2025-12-31', '2026-02-01'] as $date) {
            try {
                $this->resolver()->forDate(null, CarbonImmutable::parse($date));
                $this->fail("Expected MissingRulePack for {$date}.");
            } catch (MissingRulePack) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_company_pack_wins_over_a_global_pack(): void
    {
        $company = $this->makeCompany();

        $global = $this->makePack();
        $companyPack = $this->makePack([
            'company_id' => $company->id,
            'code' => 'demo.pack.company',
        ]);

        $selected = $this->resolver()->forDate($company, CarbonImmutable::parse('2026-01-15'));

        $this->assertTrue($selected->is($companyPack));
        $this->assertFalse($selected->is($global));
    }

    public function test_company_without_a_matching_pack_falls_back_to_the_global_pack(): void
    {
        $company = $this->makeCompany();
        $global = $this->makePack();

        $this->assertTrue(
            $this->resolver()->forDate($company, CarbonImmutable::parse('2026-01-15'))->is($global)
        );
    }

    public function test_overlapping_packs_at_the_same_scope_are_ambiguous(): void
    {
        $this->makePack(['code' => 'demo.overlap.a', 'effective_to' => '2026-02-15']);
        $this->makePack(['code' => 'demo.overlap.b', 'effective_from' => '2026-01-15', 'effective_to' => '2026-03-01']);

        $this->expectException(AmbiguousRulePack::class);
        $this->resolver()->forDate(null, CarbonImmutable::parse('2026-02-01'));
    }

    public function test_synthetic_pack_is_refused_outside_local_and_testing(): void
    {
        $this->makePack();

        $this->app['env'] = 'production';

        try {
            $this->expectException(SyntheticRulePackNotAllowed::class);
            $this->resolver()->forDate(null, CarbonImmutable::parse('2026-01-15'));
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_unknown_key_throws_missing_rule_value(): void
    {
        $pack = $this->makePack(values: [
            ['key' => 'demo.alpha', 'value_type' => 'int', 'value_int' => 1000],
        ]);

        $this->expectException(MissingRuleValue::class);
        $this->resolver()->value($pack, 'demo.missing');
    }

    public function test_values_are_returned_with_their_declared_type(): void
    {
        $pack = $this->makePack(values: [
            ['key' => 'demo.int', 'value_type' => 'int', 'value_int' => 1000],
            ['key' => 'demo.decimal', 'value_type' => 'decimal', 'value_decimal' => '10.500000', 'unit' => 'percent'],
            ['key' => 'demo.bool', 'value_type' => 'bool', 'value_bool' => true],
            ['key' => 'demo.json', 'value_type' => 'json', 'value_text' => '{"a":1,"b":[2,3]}'],
        ]);

        $resolver = $this->resolver();

        $this->assertSame(1000, $resolver->value($pack, 'demo.int'));
        $this->assertSame(10.5, $resolver->value($pack, 'demo.decimal'));
        $this->assertTrue($resolver->value($pack, 'demo.bool'));
        $this->assertSame(['a' => 1, 'b' => [2, 3]], $resolver->value($pack, 'demo.json'));
    }

    public function test_checksum_is_stable_across_value_order_and_changes_with_a_value(): void
    {
        $first = $this->makePack(values: [
            ['key' => 'demo.b', 'value_type' => 'int', 'value_int' => 2],
            ['key' => 'demo.a', 'value_type' => 'int', 'value_int' => 1],
        ]);
        $second = $this->makePack([
            'code' => 'demo.checksum.second',
        ], [
            ['key' => 'demo.a', 'value_type' => 'int', 'value_int' => 1],
            ['key' => 'demo.b', 'value_type' => 'int', 'value_int' => 2],
        ]);

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $first->checksum);
        $this->assertSame($first->checksum, $second->checksum);

        $first->values()->where('key', 'demo.a')->firstOrFail()->update(['value_int' => 9]);

        $this->assertNotSame($first->checksum, $first->fresh()->checksum);
    }

    public function test_a_rule_value_must_set_exactly_one_value_column(): void
    {
        $pack = $this->makePack();

        $this->expectException(ValidationException::class);

        RuleValue::create([
            'rule_pack_id' => $pack->id,
            'key' => 'demo.invalid',
            'value_type' => 'int',
            'value_int' => 1,
            'value_decimal' => '2.000000',
        ]);
    }

    public function test_a_rule_value_type_must_match_its_value_column(): void
    {
        $pack = $this->makePack();

        $this->expectException(ValidationException::class);

        RuleValue::create([
            'rule_pack_id' => $pack->id,
            'key' => 'demo.invalid-type',
            'value_type' => 'decimal',
            'value_int' => 1,
        ]);
    }

    public function test_global_pack_duplicates_are_refused_by_the_registry(): void
    {
        $this->makePack();

        $this->expectException(ValidationException::class);

        $this->makePack();
    }

    public function test_synthetic_seeder_creates_two_idempotent_fake_packs(): void
    {
        $this->seed(SyntheticRulePackSeeder::class);
        $this->seed(SyntheticRulePackSeeder::class);

        $packs = RulePack::query()
            ->whereNull('company_id')
            ->where('code', 'demo.synthetic')
            ->orderBy('effective_from')
            ->get();

        $this->assertCount(2, $packs);
        $this->assertTrue($packs->every(fn (RulePack $pack): bool => $pack->is_synthetic));
        $this->assertSame('2026-01-01', $packs[0]->effective_from->toDateString());
        $this->assertSame('2026-06-30', $packs[0]->effective_to->toDateString());
        $this->assertSame('2026-07-01', $packs[1]->effective_from->toDateString());

        $this->assertSame(
            1000,
            $this->resolver()->value($packs[0], 'demo.alpha'),
        );
        $this->assertSame(
            10.0,
            $this->resolver()->value($packs[0], 'demo.percent'),
        );
    }
}
