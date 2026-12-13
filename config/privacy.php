<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Blind-index key for national IDs
    |--------------------------------------------------------------------------
    |
    | National IDs are encrypted for storage and hashed with HMAC-SHA-256 for
    | duplicate detection. The hash key must be stable for the life of the
    | data and must be stored outside the database. In local/prototype mode
    | it falls back to APP_KEY so tests run without extra setup.
    |
    */
    'national_id_hash_key' => env('NATIONAL_ID_HASH_KEY') ?: env('APP_KEY'),
];
