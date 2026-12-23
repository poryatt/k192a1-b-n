<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use stdClass;
use Throwable;

/**
 * A single effective-dated rule value.
 *
 * Exactly one typed value column is populated; the model refuses any other
 * shape so a rule can never silently fall back to the wrong type.
 */
class RuleValue extends Model
{
    public const TYPES = ['int', 'decimal', 'bool', 'string', 'date', 'json'];

    public const PACK_IMMUTABLE_MESSAGE = 'مقادیر بستهٔ قواعد تأییدشده قابل تغییر نیست.';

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

    /**
     * @var list<string>
     */
    private const VALUE_COLUMNS = ['value_int', 'value_decimal', 'value_bool', 'value_text'];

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
            $value->assertPackMutable();
            $value->assertValueShape();
        });

        static::deleting(function (RuleValue $value): void {
            $value->assertPackMutable();
        });

        static::saved(function (RuleValue $value): void {
            $pack = RulePack::query()->find($value->rule_pack_id);

            if ($pack !== null && $pack->status === 'draft') {
                $pack->recalculateChecksum();
            }
        });

        static::deleted(function (RuleValue $value): void {
            $pack = RulePack::query()->find($value->rule_pack_id);

            if ($pack !== null && $pack->status === 'draft') {
                $pack->recalculateChecksum();
            }
        });
    }

    public function pack(): BelongsTo
    {
        return $this->belongsTo(RulePack::class, 'rule_pack_id');
    }

    /**
     * @return array<string, string>
     */
    public static function shapeErrors(array $attributes, string $prefix = ''): array
    {
        if ($prefix !== '' && ! str_ends_with($prefix, '.')) {
            $prefix .= '.';
        }

        $type = $attributes['value_type'] ?? null;

        if (! is_string($type) || ! in_array($type, self::TYPES, true)) {
            return [$prefix.'value_type' => 'نوع مقدار قاعده معتبر نیست.'];
        }

        $populated = [];

        foreach (self::VALUE_COLUMNS as $column) {
            $value = $attributes[$column] ?? null;

            if ($value !== null) {
                $populated[] = $column;
            }
        }

        if (count($populated) !== 1) {
            return [$prefix.'value' => 'هر قاعده باید دقیقاً یک مقدار داشته باشد؛ چند مقدار هم‌زمان مجاز نیست.'];
        }

        if ($populated[0] !== self::COLUMN_FOR_TYPE[$type]) {
            return [$prefix.'value_type' => 'نوع مقدار قاعده با ستون مقدار هم‌خوانی ندارد.'];
        }

        if ($type === 'json') {
            $text = $attributes['value_text'] ?? null;

            if (! is_string($text)) {
                return [$prefix.'value_text' => 'مقدار JSON قاعده معتبر نیست.'];
            }

            $decoded = json_decode($text, true);

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return [$prefix.'value_text' => 'مقدار JSON قاعده معتبر نیست.'];
            }

            $bracketError = self::bracketError($text);

            if ($bracketError !== null) {
                return [$prefix.'value_text' => $bracketError];
            }
        }

        if ($type === 'date') {
            $text = $attributes['value_text'] ?? null;

            if (! is_string($text) || ! self::isCanonicalDate($text)) {
                return [$prefix.'value_text' => 'تاریخ قاعده باید به قالب YYYY-MM-DD باشد.'];
            }
        }

        return [];
    }

    /**
     * @return int|float|bool|string|array<mixed>|null
     */
    public function resolvedValue(): int|float|bool|string|array|null
    {
        $this->assertReadableRow();

        return match ($this->value_type) {
            'int' => (int) $this->value_int,
            'decimal' => (float) $this->value_decimal,
            'bool' => (bool) $this->value_bool,
            'json' => $this->decodedJson(),
            'string', 'date' => (string) $this->value_text,
            default => throw ValidationException::withMessages([
                'value_type' => 'نوع مقدار قاعده معتبر نیست.',
            ]),
        };
    }

    /**
     * Stable, DB-independent representation used by the pack checksum.
     *
     * @return int|string|bool|array<mixed>|null
     */
    public function canonicalValue(): int|string|bool|array|null
    {
        $this->assertReadableRow();

        return match ($this->value_type) {
            'int' => (int) $this->value_int,
            'decimal' => self::canonicalDecimal($this->value_decimal),
            'bool' => (bool) $this->value_bool,
            'json' => $this->decodedJson(),
            'string', 'date' => (string) $this->value_text,
            default => throw ValidationException::withMessages([
                'value_type' => 'نوع مقدار قاعده معتبر نیست.',
            ]),
        };
    }

    /**
     * @return array<mixed>
     */
    private function decodedJson(): array
    {
        $decoded = json_decode((string) $this->value_text, true);

        if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
            throw ValidationException::withMessages([
                'value_text' => 'مقدار JSON قاعده معتبر نیست.',
            ]);
        }

        return $decoded;
    }

    private static function canonicalDecimal(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        $formatted = number_format((float) $value, 6, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    private static function bracketError(string $text): ?string
    {
        $shape = json_decode($text, false);

        if (! is_array($shape) || $shape === [] || ! array_is_list($shape)) {
            return null;
        }

        $isBracketArray = false;

        foreach ($shape as $element) {
            if (! $element instanceof stdClass) {
                continue;
            }

            foreach (['from_rial', 'to_rial', 'rate'] as $key) {
                if (property_exists($element, $key)) {
                    $isBracketArray = true;
                    break 2;
                }
            }
        }

        if (! $isBracketArray) {
            return null;
        }

        $structureMessage = 'ساختار پله‌های قاعده باید آرایه‌ای از {from_rial, to_rial, rate} باشد.';
        $violationMessage = 'پله‌های قاعده باید صعودی، پیوسته، با نرخ بین ۰ تا ۱ و آخرین پلهٔ باز باشند.';
        $expectedKeys = ['from_rial', 'rate', 'to_rial'];

        foreach ($shape as $element) {
            if (! $element instanceof stdClass) {
                return $structureMessage;
            }

            $keys = array_keys(get_object_vars($element));
            sort($keys);

            if ($keys !== $expectedKeys) {
                return $structureMessage;
            }
        }

        $count = count($shape);

        foreach ($shape as $index => $element) {
            $from = $element->from_rial;
            $to = $element->to_rial;
            $rate = $element->rate;

            if (! is_int($from) || $from < 0) {
                return $violationMessage;
            }

            if (! (is_int($rate) || is_float($rate)) || $rate < 0 || $rate > 1) {
                return $violationMessage;
            }

            if ($index === 0 && $from !== 0) {
                return $violationMessage;
            }

            if ($index === $count - 1) {
                if ($to !== null) {
                    return $violationMessage;
                }

                continue;
            }

            if (! is_int($to) || $to <= $from) {
                return $violationMessage;
            }

            $next = $shape[$index + 1];

            if (! is_int($next->from_rial) || $next->from_rial !== $to + 1) {
                return $violationMessage;
            }
        }

        return null;
    }

    private static function isCanonicalDate(string $value): bool
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return false;
        }

        try {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (Throwable) {
            return false;
        }

        return $date instanceof CarbonImmutable && $date->format('Y-m-d') === $value;
    }

    private function assertReadableRow(): void
    {
        $errors = self::shapeErrors($this->getAttributes());

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertValueShape(): void
    {
        $errors = self::shapeErrors($this->getAttributes());

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertPackMutable(): void
    {
        $packIds = [];

        foreach ([$this->rule_pack_id, $this->getOriginal('rule_pack_id')] as $packId) {
            if ($packId !== null) {
                $packIds[(string) $packId] = $packId;
            }
        }

        foreach ($packIds as $packId) {
            $pack = RulePack::query()->find($packId);

            if ($pack !== null && $pack->status !== 'draft' && is_string($pack->checksum) && $pack->checksum !== '') {
                throw ValidationException::withMessages([
                    'rule_pack' => self::PACK_IMMUTABLE_MESSAGE,
                ]);
            }
        }
    }
}
