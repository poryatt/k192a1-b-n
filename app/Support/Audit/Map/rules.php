<?php

return [
    'actions' => [
        'rule_pack.created' => 'ایجاد بستهٔ قواعد',
        'rule_pack.updated' => 'ویرایش بستهٔ قواعد',
        'rule_pack.approved' => 'ثبت تأیید بستهٔ قواعد',
        'rule_pack.deleted' => 'حذف پیش‌نویس بستهٔ قواعد',
    ],

    'entities' => [
        'RulePack' => 'بستهٔ قواعد',
        'RuleValue' => 'مقدار قاعده',
    ],

    'fields' => [
        'checksum' => 'اثر انگشت محتوا',
        'effective_from' => 'شروع اعتبار',
        'effective_to' => 'پایان اعتبار',
        'is_synthetic' => 'ساختگی',
        'approval_reference' => 'مرجع تأیید',
        'approved_by_name' => 'نام تأییدکننده',
    ],
];
