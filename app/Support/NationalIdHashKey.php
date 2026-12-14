<?php

namespace App\Support;

use RuntimeException;

/**
 * Resolves the HMAC key used for national-ID blind indexes.
 *
 * A dedicated key is mandatory everywhere except local/testing. Falling back
 * to APP_KEY is only a development convenience: rotating APP_KEY must never
 * silently change blind indexes in a real environment.
 */
final class NationalIdHashKey
{
    public static function resolve(?string $configured, ?string $appKey, string $environment): string
    {
        if (trim((string) $configured) !== '') {
            return (string) $configured;
        }

        if (in_array($environment, ['local', 'testing'], true) && trim((string) $appKey) !== '') {
            return (string) $appKey;
        }

        throw new RuntimeException(
            'NATIONAL_ID_HASH_KEY is required outside local/testing. '
            .'Generate a dedicated key with "php artisan key:generate --show" and set it in the environment. '
            .'The APP_KEY fallback is intentionally disabled because rotating it would break national-ID blind indexes.',
        );
    }
}
