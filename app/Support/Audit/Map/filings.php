<?php

return [
    'actions' => [
        'filing.generated' => 'تولید گزارش حقوقی',
        'filing.exported' => 'خروجی CSV گزارش حقوقی',
        'tax_filing.annual_reconciled' => 'تجمیع گزارش سالانه مالیات',
    ],

    'entities' => [
        'StatutoryFiling' => 'گزارش حقوقی',
        'StatutoryFilingLine' => 'خط گزارش حقوقی',
        'FilingError' => 'خطای گزارش حقوقی',
    ],

    'fields' => [
        'filing_id' => 'گزارش حقوقی',
        'run_id' => 'دورهٔ حقوق',
        'kind' => 'نوع گزارش',
        'year_jalali' => 'سال',
        'month_jalali' => 'ماه',
        'version' => 'نسخه',
        'line_count' => 'تعداد خطوط',
        'employee_count' => 'تعداد کارکنان',
        'error_count' => 'تعداد خطاها',
        'total_rial' => 'جمع (ریال)',
        'checksum' => 'اثر انگشت',
        'source_filing_ids' => 'گزارش‌های ماهانهٔ مبنا',
        'monthly_total_rial' => 'جمع گزارش‌های ماهانه (ریال)',
        'annual_total_rial' => 'جمع گزارش سالانه (ریال)',
    ],
];
