<?php

namespace Database\Seeders;

use App\Models\RulePack;
use App\Services\Rules\RulePackRegistry;
use Illuminate\Database\Seeder;

/**
 * Obviously fake adjacent rule packs for local/testing demos only.
 *
 * None of these keys or values is a legal, tax, insurance or labour rule.
 * The seeder is intentionally not registered in DatabaseSeeder.
 */
class SyntheticRulePackSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $packs = [
            [
                'effective_from' => '2026-01-01',
                'effective_to' => '2026-06-30',
            ],
            [
                'effective_from' => '2026-07-01',
                'effective_to' => '2026-12-31',
            ],
        ];

        $registry = app(RulePackRegistry::class);

        foreach ($packs as $range) {
            $exists = RulePack::query()
                ->whereNull('company_id')
                ->where('code', 'demo.synthetic')
                ->whereDate('effective_from', $range['effective_from'])
                ->exists();

            if ($exists) {
                continue;
            }

            $pack = $registry->create([
                'company_id' => null,
                'code' => 'demo.synthetic',
                'title_fa' => 'بستهٔ قواعد ساختگی نمونه',
                'effective_from' => $range['effective_from'],
                'effective_to' => $range['effective_to'],
                'is_synthetic' => true,
                'source_note' => 'Synthetic fixture — not a legal value',
            ], [
                ['key' => 'demo.alpha', 'value_type' => 'int', 'value_int' => 1000],
                ['key' => 'demo.percent', 'value_type' => 'decimal', 'value_decimal' => '10.000000', 'unit' => 'percent'],
                ['key' => 'demo.flag', 'value_type' => 'bool', 'value_bool' => true],
                ['key' => 'demo.label', 'value_type' => 'string', 'value_text' => 'نمونهٔ ساختگی'],
                [
                    'key' => 'demo.brackets',
                    'value_type' => 'json',
                    'value_text' => '[{"from_rial":0,"to_rial":999999,"rate":0.1},{"from_rial":1000000,"to_rial":null,"rate":0.2}]',
                    'unit' => 'brackets',
                ],
            ]);

            $registry->activateSynthetic($pack);
        }
    }
}
