<?php

return [
    'actions' => [
        'payroll_basis.confirmed' => 'تأیید مبناهای قانونی حقوق',
        'payroll_basis.superseded' => 'جایگزینی تأیید مبناهای قانونی',
        'payroll_preflight.evaluated' => 'اجرای پیش‌بررسی حقوق',
        'payroll_preflight.warning_acknowledged' => 'تأیید هشدار پیش‌بررسی حقوق',
    ],
    'entities' => [
        'PayrollBasisConfirmation' => 'تأیید مبناهای حقوق',
        'PayrollPreflightIssue' => 'یافتهٔ پیش‌بررسی حقوق',
        'PayrollRun' => 'دورهٔ حقوق',
    ],
    'fields' => [
        'housing_basis' => 'مبنای مسکن',
        'housing_custom_rial' => 'مبلغ سفارشی مبنای مسکن (ریال)',
        'insurance_total_basis' => 'مبنای کل بیمه',
        'list_total_basis' => 'مبنای کل لیست بیمه',
        'rounding_policy' => 'سیاست گردکردن',
        'pending_notification_bonus' => 'تصمیم پاداش اطلاعیهٔ معلق',
        'pending_notification_bonus_decision' => 'تصمیم پاداش اطلاعیهٔ معلق',
        'checksum' => 'اثر انگشت محتوا',
        'error_count' => 'شمار خطاها',
        'warning_count' => 'شمار هشدارها',
        'unacknowledged_warning_count' => 'شمار هشدارهای تأییدنشده',
        'acknowledgement_reason' => 'دلیل تأیید هشدار',
        'superseded_by_confirmation_id' => 'شناسهٔ تأیید جایگزین',
    ],
];
