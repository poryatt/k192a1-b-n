<?php

return [
    'actions' => [
        'system.seeded' => 'بارگذاری دادهٔ نمونه',
        'audit.login_failed' => 'ورود ناموفق',
    ],

    'fields' => [
        'email_sha256' => 'اثر انگشت ایمیل',
    ],

    'sensitive' => [
        'password',
        'remember_token',
        'national_id',
        'national_id_encrypted',
        'national_id_hash',
        'bank_account',
        'bank_account_encrypted',
        'bank_iban',
        'bank_card',
        'sheba',
        'sheba_encrypted',
    ],
];
