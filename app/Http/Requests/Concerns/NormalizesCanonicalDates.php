<?php

namespace App\Http\Requests\Concerns;

use App\Support\Jalali;
use Carbon\CarbonImmutable;

/**
 * Normalizes Jalali (Persian digits included) or ISO date input to canonical
 * Gregorian Y-m-d for storage and validation.
 */
trait NormalizesCanonicalDates
{
    public static function canonicalDateInput(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $normalized = trim($value);

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $normalized, $matches) === 1
            && (int) $matches[1] >= 1700) {
            $date = CarbonImmutable::createFromFormat('!Y-m-d', $normalized);

            if ($date !== null && $date->format('Y-m-d') === $normalized) {
                return $normalized;
            }
        }

        return Jalali::parseDate($normalized)?->toDateString();
    }

    protected function mergeCanonicalDate(string $field): void
    {
        $canonical = self::canonicalDateInput($this->input($field));

        if ($canonical !== null) {
            $this->merge([$field => $canonical]);
        }
    }
}
