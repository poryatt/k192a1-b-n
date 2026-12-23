<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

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

    public const CHECKSUM_MESSAGE = 'اثر انگشت بستهٔ قواعد با محتوای آن هم‌خوانی ندارد؛ بسته دستکاری شده است.';

    public const IMMUTABLE_MESSAGE = 'بستهٔ قواعد تأییدشده یا بازنشسته قابل تغییر نیست.';

    public const DELETE_MESSAGE = 'فقط پیش‌نویس بستهٔ قواعد قابل حذف است.';

    protected $attributes = [
        'status' => 'draft',
        'is_synthetic' => true,
    ];

    protected $fillable = [
        'company_id',
        'code',
        'title_fa',
        'effective_from',
        'effective_to',
        'status',
        'is_synthetic',
        'source_note',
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

    protected static function booted(): void
    {
        static::saving(function (self $pack): void {
            if ($pack->exists && in_array($pack->getRawOriginal('status'), ['approved', 'retired'], true)) {
                throw new LogicException(self::IMMUTABLE_MESSAGE);
            }

            $pack->assertValidState();
        });

        static::deleting(function (self $pack): void {
            if ($pack->isImmutable() || in_array($pack->getRawOriginal('status'), ['approved', 'retired'], true)) {
                throw new LogicException(self::DELETE_MESSAGE);
            }
        });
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

    public function isImmutable(): bool
    {
        return in_array($this->status, ['approved', 'retired'], true);
    }

    public function scopeVisibleTo(Builder $query, int $companyId): Builder
    {
        return $query->where(function (Builder $builder) use ($companyId): void {
            $builder->where('company_id', $companyId)->orWhereNull('company_id');
        });
    }

    /**
     * Recompute and persist the checksum of this pack and its values.
     */
    public function recalculateChecksum(): ?string
    {
        $values = $this->valuesForChecksum();

        $checksum = $this->calculateChecksum($values);

        if ($this->exists) {
            $this->forceFill(['checksum' => $checksum])->saveQuietly();
        }

        return $checksum;
    }

    public function hasValidChecksum(): bool
    {
        $stored = $this->checksum;

        if (! is_string($stored) || $stored === '') {
            return false;
        }

        try {
            $computed = $this->calculateChecksum($this->valuesForChecksum());
        } catch (ValidationException) {
            return false;
        }

        return hash_equals($stored, $computed);
    }

    public function assertChecksumValid(): void
    {
        if (! $this->hasValidChecksum()) {
            throw ValidationException::withMessages([
                'checksum' => self::CHECKSUM_MESSAGE,
            ]);
        }
    }

    /**
     * SHA-256 over canonical JSON: pack metadata plus sorted value entries.
     *
     * @param  iterable<RuleValue>  $values
     */
    public function calculateChecksum(iterable $values): string
    {
        $metadata = [
            $this->company_id === null ? null : (int) $this->company_id,
            (string) $this->code,
            (string) $this->title_fa,
            $this->canonicalDate('effective_from'),
            $this->canonicalDate('effective_to'),
            (string) $this->status,
            (bool) $this->is_synthetic,
            $this->source_note === null ? null : (string) $this->source_note,
            $this->approved_by_name === null ? null : (string) $this->approved_by_name,
            $this->approved_at === null ? null : $this->approved_at->format('Y-m-d H:i:s'),
            $this->approval_reference === null ? null : (string) $this->approval_reference,
        ];

        $entries = [];

        foreach ($values as $value) {
            $entries[] = [
                (string) $value->key,
                (string) $value->value_type,
                $value->canonicalValue(),
                $value->unit === null ? null : (string) $value->unit,
                $value->source_reference === null ? null : (string) $value->source_reference,
            ];
        }

        usort($entries, static fn (array $a, array $b): int => $a[0] <=> $b[0]);

        return hash(
            'sha256',
            json_encode([$metadata, $entries], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    private function assertValidState(): void
    {
        if (! in_array($this->status, self::STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'وضعیت بستهٔ قواعد معتبر نیست.',
            ]);
        }

        $effectiveFrom = $this->canonicalDate('effective_from');

        if ($effectiveFrom === null) {
            $fromRaw = $this->getAttributes()['effective_from'] ?? null;

            if ($fromRaw === null || $fromRaw === '') {
                throw ValidationException::withMessages([
                    'effective_from' => 'تاریخ شروع اعتبار الزامی است.',
                ]);
            }

            throw ValidationException::withMessages([
                'effective_from' => 'تاریخ شروع اعتبار باید به قالب YYYY-MM-DD باشد.',
            ]);
        }

        $toRaw = $this->getAttributes()['effective_to'] ?? null;

        if ($toRaw !== null && $toRaw !== '') {
            $effectiveTo = $this->canonicalDate('effective_to');

            if ($effectiveTo === null) {
                throw ValidationException::withMessages([
                    'effective_to' => 'تاریخ پایان اعتبار باید به قالب YYYY-MM-DD باشد.',
                ]);
            }

            if ($effectiveTo < $effectiveFrom) {
                throw ValidationException::withMessages([
                    'effective_to' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
                ]);
            }
        }

        if (! $this->is_synthetic && trim((string) ($this->source_note ?? '')) === '') {
            throw ValidationException::withMessages([
                'source_note' => 'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.',
            ]);
        }
    }

    private function canonicalDate(string $attribute): ?string
    {
        $raw = $this->getAttributes()[$attribute] ?? null;

        if ($raw === null || $raw === '') {
            return null;
        }

        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        if (! is_string($raw)) {
            return null;
        }

        if (! preg_match('/^(\d{4}-\d{2}-\d{2})(?: 00:00:00)?$/', $raw, $matches)) {
            return null;
        }

        $candidate = $matches[1];

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $candidate);
        } catch (Throwable) {
            return null;
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $candidate) {
            return null;
        }

        return $candidate;
    }

    /**
     * @return iterable<RuleValue>
     */
    private function valuesForChecksum(): iterable
    {
        if ($this->exists) {
            return $this->values()->orderBy('key')->get();
        }

        if ($this->relationLoaded('values')) {
            return $this->values;
        }

        return [];
    }
}
