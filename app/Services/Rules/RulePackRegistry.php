<?php

namespace App\Services\Rules;

use App\Models\RulePack;
use App\Models\RuleValue;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates and extends rule packs with the invariants a database unique index
 * cannot enforce on its own (nullable company_id allows duplicate global rows
 * on MySQL/MariaDB).
 */
class RulePackRegistry
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $values
     */
    public function create(array $attributes, array $values = []): RulePack
    {
        return DB::transaction(function () use ($attributes, $values): RulePack {
            $this->assertUnique($attributes);

            $pack = RulePack::create($attributes);

            foreach ($values as $value) {
                $this->addValue($pack, $value);
            }

            $pack->recalculateChecksum();

            return $pack->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addValue(RulePack $pack, array $attributes): RuleValue
    {
        return $pack->values()->create($attributes);
    }

    /**
     * Record an external accountant's sign-off on a pack.
     *
     * This is evidence metadata, not a substitute for the G4 gate, and it is
     * only accepted for approved packs that are not synthetic in production.
     */
    public function approve(
        RulePack $pack,
        string $approvedByName,
        ?string $approvalReference = null,
        ?CarbonInterface $approvedAt = null,
    ): RulePack {
        if ($pack->status !== 'approved') {
            throw ValidationException::withMessages([
                'status' => 'فقط بستهٔ قواعد با وضعیت تأییدشده می‌تواند امضای حسابدار را ثبت کند.',
            ]);
        }

        if ($pack->is_synthetic && ! app()->environment(['local', 'testing'])) {
            throw ValidationException::withMessages([
                'is_synthetic' => 'بستهٔ قواعد ساختگی در محیط غیرنمونه‌ای قابل تأیید نیست.',
            ]);
        }

        $pack->forceFill([
            'approved_by_name' => $approvedByName,
            'approved_at' => $approvedAt ?? now(),
            'approval_reference' => $approvalReference,
        ])->save();

        return $pack->refresh();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function assertUnique(array $attributes): void
    {
        $companyId = $attributes['company_id'] ?? null;
        $code = (string) $attributes['code'];
        $effectiveFrom = $attributes['effective_from'];

        $query = RulePack::query()
            ->where('code', $code)
            ->whereDate('effective_from', $effectiveFrom);

        if ($companyId === null) {
            $query->whereNull('company_id');
        } else {
            $query->where('company_id', $companyId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'code' => 'برای این کد و تاریخ شروع، بستهٔ قواعد دیگری در همین دامنه ثبت شده است.',
            ]);
        }
    }
}
