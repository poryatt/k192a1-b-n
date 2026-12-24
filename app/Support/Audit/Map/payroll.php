<?php

return [
    'actions' => [
        'payroll.run_created' => 'ایجاد دورهٔ حقوق',
        'payroll.run_calculated' => 'محاسبهٔ دورهٔ حقوق',
        'payroll.run_reviewed' => 'بازبینی دورهٔ حقوق',
        'payroll.run_approved' => 'تأیید دورهٔ حقوق',
        'payroll.run_locked' => 'قفل دورهٔ حقوق',
        'payroll.run_voided' => 'ابطال دورهٔ حقوق',
        'payroll.run_superseded' => 'نسخهٔ جایگزین دورهٔ حقوق',
    ],

    'entities' => [
        'PayrollRun' => 'دورهٔ حقوق',
        'PayrollItem' => 'آیتم حقوق',
        'PayrollItemLine' => 'ردیف حقوق',
    ],

    'fields' => [
        'run_id' => 'دورهٔ حقوق',
        'pay_period_id' => 'دورهٔ کارکرد',
        'run_no' => 'شمارهٔ اجرا',
        'version' => 'نسخه',
        'status' => 'وضعیت',
        'rule_pack_id' => 'بستهٔ قواعد',
        'rule_pack_checksum' => 'اثر انگشت بستهٔ قواعد',
        'basis_confirmation_id' => 'تأیید مبنا',
        'basis_checksum' => 'اثر انگشت مبنا',
        'checksum' => 'اثر انگشت',
        'item_count' => 'تعداد آیتم',
        'line_count' => 'تعداد ردیف',
        'total_gross_rial' => 'جمع درآمد (ریال)',
        'total_deduction_rial' => 'جمع کسور (ریال)',
        'total_statutory_rial' => 'جمع قانونی (ریال)',
        'total_net_rial' => 'جمع خالص (ریال)',
        'total_employer_cost_rial' => 'جمع هزینهٔ کارفرما (ریال)',
        'approved_by' => 'تأییدکننده',
        'reviewed_by' => 'بازبین',
        'locked_at' => 'زمان قفل',
        'supersedes_run_id' => 'دورهٔ جایگزین‌شونده',
        'superseded_by_run_id' => 'دورهٔ جایگزین',
    ],
];
