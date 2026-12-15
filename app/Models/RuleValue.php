<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

/**
 * A single effective-dated rule value.
 *
 * Exactly one typed value column is populated; the model refuses any other
 * shape so a rule can never silently fall back to the wrong type.
 */
class RuleValue extends Model
{
    public const TYPES = ['int', 'decimal', 'bool', 'string', 'date', 'json'];

    /**
     * @var array<string, string>
     */
    private const COLUMN_FOR_TYPE = [
        'int' => 'value_int',
        'decimal' => 'value_decimal',
        'bool' => 'value_bool',
        'string' => 'value_text',
        'date' => 'value_text',
        'json' => 'value_text',
    ];

    protected $fillable = [
        'rule_pack_id',
        'key',
        'value_type',
        'value_int',
        'value_decimal',
        'value_bool',
        'value_text',
        'unit',
        'source_reference',
    ];

    protected function casts(): array
    {
        return [
            'value_int' => 'integer',
            'value_decimal' => 'decimal:6',
            'value_bool' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (RuleValue $value): void {
            $value->assertValueShape();
        });

        static::saved(function (RuleValue $value): void {
            $value->pack?->recalculateChecksum();
        });

        static::deleted(function (RuleValue $value): void {
            $value->pack?->recalculateChecksum();
        });
    }

    public function pack(): BelongsTo
    {
        return $this->belongsTo(RulePack::class, 'rule_pack_id');
    }

    /**
     * @return int|float|bool|string|array<mixed>|null
     */
    public function resolvedValue(): int|float|bool|string|array|null
    {
        return match ($this->value_type) {
            'int' => (int) $this->value_int,
            'decimal' => (float) $this->value_decimal,
            'bool' => (bool) $this->value_bool,
            'json' => $this->decodedJson(),
            'string', 'date' => (string) $this->value_text,
            default => null,
        };
    }

    /**
     * Stable, DB-independent representation used by the pack checksum.
     *
     * @return int|string|bool|array<mixed>|null
     */
    public function canonicalValue(): int|string|bool|array|null
    {
        return match ($this->value_type) {
            'int' => (int) $this->value_int,
            'decimal' => self::canonicalDecimal($this->value_decimal),
            'bool' => (bool) $this->value_bool,
            'json' => $this->decodedJson(),
            'string', 'date' => (string) $this->value_text,
            default => null,
        };
    }

    /**
     * @return array<mixed>
     */
    private function decodedJson(): array
    {
        $decoded = json_decode((string) $this->value_text, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function canonicalDecimal(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $formatted = number_format((float) $value, 6, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    private function assertValueShape(): void
    {
        if (! in_array($this->value_type, self::TYPES, true)) {
            throw ValidationException::withMessages([
                'value_type' => 'نوع مقدار قاعده معتبر نیست.',
            ]);
        }

        $columns = ['value_int', 'value_decimal', 'value_bool', 'value_text'];
        $populated = array_values(array_filter(
            $columns,
            fn (string $column): bool => $this->getAttribute($column) !== null,
        ));

        if (count($populated) !== 1) {
            throw ValidationException::withMessages([
                'value' => 'هر قاعده باید دقیقاً یک مقدار داشته باشد؛ چند مقدار هم‌زمان مجاز نیست.',
            ]);
        }

        $expected = self::COLUMN_FOR_TYPE[$this->value_type];

        if ($populated[0] !== $expected) {
            throw ValidationException::withMessages([
                'value_type' => 'نوع مقدار قاعده با ستون مقدار هم‌خوانی ندارد.',
            ]);
        }

        if ($this->value_type === 'json') {
            json_decode((string) $this->value_text, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages([
                    'value_text' => 'مقدار JSON قاعده معتبر نیست.',
                ]);
            }
        }

        if ($this->value_type === 'date') {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', (string) $this->value_text);

            if ($date === null || $date->format('Y-m-d') !== $this->value_text) {
                throw ValidationException::withMessages([
                    'value_text' => 'تاریخ قاعده باید به قالب YYYY-MM-DD باشد.',
                ]);
            }
        }
    }
}
