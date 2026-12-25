<?php

return [
    'actions' => [
        'backup.completed' => 'پشتیبان‌گیری پایگاه‌داده',
        'backup.failed' => 'شکست پشتیبان‌گیری پایگاه‌داده',
        'backup.restore_verified' => 'تأیید بازیابی پشتیبان',
        'backup.restore_failed' => 'شکست آزمون بازیابی پشتیبان',
        'export.completed' => 'خروجی دادهٔ شرکت',
    ],

    'entities' => [
        'Backup' => 'پشتیبان پایگاه‌داده',
        'Company' => 'شرکت',
        'Employee' => 'کارمند',
        'Contract' => 'قرارداد',
        'PayrollRun' => 'دورهٔ حقوق',
    ],

    'fields' => [
        'archive' => 'نام بستهٔ پشتیبان',
        'size_bytes' => 'اندازه (بایت)',
        'checksum' => 'اثر انگشت',
        'encrypted' => 'رمزنگاری‌شده',
        'reason_code' => 'کد دلیل',
        'exit_code' => 'کد خروج',
        'type' => 'نوع خروجی',
        'row_count' => 'تعداد ردیف‌ها',
        'payroll_run_id' => 'دورهٔ حقوق',
        'passed' => 'نتیجهٔ آزمون',
    ],
];
