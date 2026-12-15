<?php

namespace App\Support;

/**
 * Iranian Sheba (IBAN) normalization and ISO 13616 mod-97 validation.
 */
final class Sheba
{
    public static function normalize(string $value): string
    {
        $compact = strtoupper(Digits::compact($value));

        // Accept a bare 24-digit BBAN by adding the Iranian country prefix.
        if (preg_match('/^\d{24}$/', $compact) === 1) {
            $compact = 'IR'.$compact;
        }

        return $compact;
    }

    public static function isValid(string $value): bool
    {
        $normalized = self::normalize($value);

        if (preg_match('/^IR\d{24}$/', $normalized) !== 1) {
            return false;
        }

        $rearranged = substr($normalized, 4).substr($normalized, 0, 4);
        $numeric = strtr($rearranged, [
            'A' => '10', 'B' => '11', 'C' => '12', 'D' => '13', 'E' => '14',
            'F' => '15', 'G' => '16', 'H' => '17', 'I' => '18', 'J' => '19',
            'K' => '20', 'L' => '21', 'M' => '22', 'N' => '23', 'O' => '24',
            'P' => '25', 'Q' => '26', 'R' => '27', 'S' => '28', 'T' => '29',
            'U' => '30', 'V' => '31', 'W' => '32', 'X' => '33', 'Y' => '34',
            'Z' => '35',
        ]);

        $remainder = 0;

        foreach (str_split($numeric, 7) as $chunk) {
            $remainder = (int) ($remainder.$chunk) % 97;
        }

        return $remainder === 1;
    }

    public static function last4(string $value): string
    {
        return substr(self::normalize($value), -4);
    }
}
