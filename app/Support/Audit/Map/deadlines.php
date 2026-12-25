<?php

return [
    'actions' => [
        'deadline.generated' => 'ایجاد مهلت قانونی',
        'deadline.completed' => 'تکمیل مهلت قانونی',
        'deadline.notified' => 'اطلاع‌رسانی مهلت قانونی',
    ],

    'entities' => [
        'DeadlineOccurrence' => 'مهلت قانونی',
        'Notification' => 'اعلان',
    ],

    'fields' => [
        'deadline_id' => 'مهلت قانونی',
        'pay_period_id' => 'دورهٔ کارکرد',
        'kind' => 'نوع مهلت',
        'due_date' => 'تاریخ سررسید',
        'resolved_rule_pack_id' => 'بستهٔ قواعد',
        'completed_by' => 'تکمیل‌کننده',
        'type' => 'نوع اعلان',
        'recipient_count' => 'تعداد گیرندگان',
        'created_count' => 'اعلان‌های ایجادشده',
    ],
];
