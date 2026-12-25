<?php

return [
    'actions' => [
        'leave.type_created' => 'ثبت نوع مرخصی',
        'leave.entry_created' => 'ثبت درخواست مرخصی',
        'leave.entry_updated' => 'ویرایش درخواست مرخصی',
        'leave.entry_approved' => 'تأیید درخواست مرخصی',
        'leave.entry_rejected' => 'رد درخواست مرخصی',
        'leave.entry_cancelled' => 'لغو درخواست مرخصی',
        'leave.type_toggled' => 'تغییر وضعیت نوع مرخصی',
        'leave.balance_appended' => 'ثبت دفتر ماندهٔ مرخصی',
    ],

    'entities' => [
        'LeaveType' => 'نوع مرخصی',
        'LeaveEntry' => 'درخواست مرخصی',
        'LeaveBalanceEntry' => 'دفتر ماندهٔ مرخصی',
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
        'entry_type' => 'نوع ثبت مانده',
        'days_x100' => 'مقدار روز (صدم روز)',
        'leave_entry_id' => 'درخواست مرخصی',
        'rule_key' => 'کلید قاعده',
    ],
];
