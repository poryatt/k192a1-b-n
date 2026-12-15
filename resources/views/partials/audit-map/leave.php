<?php

return [
    'actions' => [
        'leave.type_created' => 'ثبت نوع مرخصی',
        'leave.entry_created' => 'ثبت درخواست مرخصی',
        'leave.entry_updated' => 'ویرایش درخواست مرخصی',
        'leave.entry_approved' => 'تأیید درخواست مرخصی',
        'leave.entry_rejected' => 'رد درخواست مرخصی',
        'leave.entry_cancelled' => 'لغو درخواست مرخصی',
    ],

    'entities' => [
        'LeaveType' => 'نوع مرخصی',
        'LeaveEntry' => 'درخواست مرخصی',
    ],

    'fields' => [
        'name_fa' => 'نام نوع مرخصی',
        'code' => 'کد نوع مرخصی',
        'paid_status' => 'وضعیت حقوقی مرخصی',
        'requires_approval' => 'نیاز به تأیید',
        'is_active' => 'فعال',
        'leave_type_id' => 'نوع مرخصی',
        'starts_on' => 'تاریخ شروع',
        'ends_on' => 'تاریخ پایان',
        'working_days' => 'روزهای کاری',
        'reason' => 'توضیح',
        'decided_by' => 'تصمیم‌گیرنده',
        'decided_at' => 'زمان تصمیم',
    ],
];
