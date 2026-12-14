<?php

use App\Support\NationalIdHashKey;

return [
    /*
    |--------------------------------------------------------------------------
    | Blind-index key for national IDs
    |--------------------------------------------------------------------------
    |
    | National IDs are encrypted for storage and hashed with HMAC-SHA-256 for
    | duplicate detection. The hash key must be stable for the life of the
    | data and must be stored outside the database, never rotated casually.
    |
    | A dedicated NATIONAL_ID_HASH_KEY is mandatory outside local/testing.
    | Only local/testing may fall back to APP_KEY for convenience. Keep the
    | exact key value stable: changing it changes every blind index.
    |
    */
    'national_id_hash_key' => NationalIdHashKey::resolve(
        env('NATIONAL_ID_HASH_KEY'),
        env('APP_KEY'),
        (string) env('APP_ENV', 'production'),
    ),
];
