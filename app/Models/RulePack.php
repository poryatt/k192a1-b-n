<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An effective-dated rule pack.
 *
 * Company packs are scoped to one company; a null company is a global pack.
 * The model deliberately does not use the tenant global scope because global
 * packs must stay resolvable for every company; callers filter explicitly.
 */
class RulePack extends Model
{
    public const STATUSES = ['draft', 'approved', 'retired'];

    protected $fillable = [
        'company_id',
        'code',
        'title_fa',
        'effective_from',
        'effective_to',
        'status',
        'is_synthetic',
        'source_note',
        'checksum',
        'approved_by_name',
        'approved_at',
        'approval_reference',
    ];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
            'effective_to' => 'date',
            'is_synthetic' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function values(): HasMany
    {
        return $this->hasMany(RuleValue::class);
    }

    public function isEffectiveOn(CarbonInterface $date): bool
    {
        $day = CarbonImmutable::instance($date)->toDateString();

        if ($day < $this->effective_from->toDateString()) {
            return false;
        }

        return $this->effective_to === null || $day <= $this->effective_to->toDateString();
    }

    /**
     * Recompute and persist the canonical checksum of this pack's values.
     */
    public function recalculateChecksum(): ?string
    {
        $checksum = self::computeChecksum($this->values()->orderBy('key')->get());

        $this->forceFill(['checksum' => $checksum])->saveQuietly();

        return $checksum;
    }

    /**
     * SHA-256 over a canonical JSON document: [key, value_type, value, unit]
     * entries sorted by key.
     *
     * @param  iterable<RuleValue>  $values
     */
    public static function computeChecksum(iterable $values): string
    {
        $entries = [];

        foreach ($values as $value) {
            $entries[] = [
                (string) $value->key,
                (string) $value->value_type,
                $value->canonicalValue(),
                $value->unit === null ? null : (string) $value->unit,
            ];
        }

        usort($entries, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return hash(
            'sha256',
            json_encode($entries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }
}
