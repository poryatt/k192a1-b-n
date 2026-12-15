<?php

namespace App\Support;

/**
 * Iranian 10-digit national ID format and check digit.
 *
 * The check-digit algorithm is a structural format check, not identity
 * verification and not a legal ruling.
 */
final class NationalId
{
    public static function normalize(string $value): string
    {
        return Digits::compact($value);
    }

    public static function isValid(string $value): bool
    {
        $normalized = self::normalize($value);

        if (preg_match('/^\d{10}$/', $normalized) !== 1) {
            return false;
        }

        if (preg_match('/^(\d)\1{9}$/', $normalized) === 1) {
            return false;
        }

        return self::checkDigit(substr($normalized, 0, 9)) === (int) $normalized[9];
    }

    public static function checkDigit(string $firstNine): int
    {
        $sum = 0;

        for ($i = 0; $i < 9; $i++) {
            $sum += ((int) $firstNine[$i]) * (10 - $i);
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? $remainder : 11 - $remainder;
    }

    /**
     * Build a structurally valid 10-digit ID from a numeric seed.
     */
    public static function withCheckDigit(string $seed): string
    {
        $digits = Digits::only($seed);
        $firstNine = str_pad(substr($digits, 0, 9), 9, '0', STR_PAD_LEFT);

        return $firstNine.self::checkDigit($firstNine);
    }
}
