<?php

namespace App\Services\Rules;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Models\Company;
use App\Models\RulePack;
use App\Models\RuleValue;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Selects the approved rule pack effective on a date.
 *
 * A company pack wins over a global pack. Ambiguity is an error, never a
 * silent first-row choice. Synthetic packs are only usable in local/testing.
 */
class RulePackResolver
{
    public function forDate(?Company $company, CarbonInterface $date): RulePack
    {
        $day = CarbonImmutable::instance($date)->toDateString();

        if ($company !== null) {
            $pack = $this->select($company->id, $day);

            if ($pack !== null) {
                $this->assertSyntheticAllowed($pack);

                return $pack;
            }
        }

        $pack = $this->select(null, $day);

        if ($pack === null) {
            throw MissingRulePack::forDate($company?->id, $day);
        }

        $this->assertSyntheticAllowed($pack);

        return $pack;
    }

    /**
     * @return int|float|bool|string|array<mixed>|null
     */
    public function value(RulePack $pack, string $key): int|float|bool|string|array|null
    {
        $this->assertSyntheticAllowed($pack);

        /** @var RuleValue|null $value */
        $value = $pack->values()->where('key', $key)->first();

        if ($value === null) {
            throw MissingRuleValue::forKey($key, $pack);
        }

        return $value->resolvedValue();
    }

    private function select(?int $companyId, string $day): ?RulePack
    {
        /** @var Collection<int, RulePack> $packs */
        $packs = RulePack::query()
            ->where('status', 'approved')
            ->when(
                $companyId === null,
                static fn ($query) => $query->whereNull('company_id'),
                static fn ($query) => $query->where('company_id', $companyId),
            )
            ->whereDate('effective_from', '<=', $day)
            ->where(static function ($query) use ($day): void {
                $query->whereNull('effective_to')->orWhereDate('effective_to', '>=', $day);
            })
            ->orderBy('effective_from')
            ->get();

        if ($packs->count() > 1) {
            throw AmbiguousRulePack::forDate($companyId, $day, $packs->count());
        }

        return $packs->first();
    }

    private function assertSyntheticAllowed(RulePack $pack): void
    {
        if ($pack->is_synthetic && ! app()->environment(['local', 'testing'])) {
            throw SyntheticRulePackNotAllowed::forPack($pack);
        }
    }
}
