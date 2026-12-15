<?php

return [
    'actions' => [
        'contract.created' => 'ایجاد قرارداد',
        'contract.updated' => 'ویرایش قرارداد',
        'contract_allowance.created' => 'ثبت مقدار مزایا',
        'contract_allowance.updated' => 'ویرایش مقدار مزایا',
        'salary_change.recorded' => 'ثبت تغییر مزد',
        'allowance_type.created' => 'ایجاد نوع مزایا',
        'allowance_type.updated' => 'ویرایش نوع مزایا',
    ],

    'entities' => [
        'Contract' => 'قرارداد',
        'ContractAllowance' => 'مقدار مزایا',
        'SalaryChange' => 'تغییر مزد',
        'AllowanceType' => 'نوع مزایا',
    ],

    'fields' => [
        'contract_no' => 'شمارهٔ قرارداد',
        'type' => 'نوع',
        'start_date' => 'تاریخ شروع',
        'end_date' => 'تاریخ پایان',
        'base_salary_rial' => 'مزد پایه (ریال)',
        'signed_at' => 'تاریخ امضا',
        'contract_id' => 'شناسهٔ قرارداد',
        'allowance_type_id' => 'شناسهٔ نوع مزایا',
        'amount_rial' => 'مبلغ (ریال)',
        'percent' => 'درصد',
        'effective_from' => 'شروع اعتبار',
        'effective_to' => 'پایان اعتبار',
        'source' => 'منبع',
        'source_note' => 'منبع یا یادداشت',
        'calc_type' => 'مبنای محاسبه',
        'taxable' => 'مشمول مالیات',
        'insurable' => 'مشمول بیمه',
        'old_base_rial' => 'مزد قبلی (ریال)',
        'new_base_rial' => 'مزد جدید (ریال)',
        'effective_date' => 'تاریخ اثر',
        'reason' => 'دلیل',
        'approved_by' => 'تأییدکننده',
        'approved_at' => 'زمان تأیید',
    ],
];
