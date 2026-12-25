<?php

return [
    'actions' => [
        'attendance_device.token_issued' => 'صدور توکن دستگاه حضور و غیاب',
        'attendance_device.token_revoked' => 'ابطال توکن دستگاه حضور و غیاب',
        'attendance_device.push_accepted' => 'پذیرش ارسال دستگاه حضور و غیاب',
        'attendance_device.push_rejected' => 'رد ارسال دستگاه حضور و غیاب',
    ],

    'entities' => [
        'AttendanceDeviceToken' => 'توکن دستگاه حضور و غیاب',
        'AttendanceImportBatch' => 'فایل ورود کارکرد',
    ],

    'fields' => [
        'token_id' => 'شناسهٔ توکن',
        'token_prefix' => 'پیشوند توکن',
        'device_token_id' => 'توکن دستگاه',
        'device_prefix' => 'پیشوند دستگاه',
        'pay_period_id' => 'دورهٔ کارکرد',
        'batch_id' => 'فایل ورود کارکرد',
        'total_rows' => 'کل ردیف‌ها',
        'accepted_rows' => 'ردیف‌های پذیرفته',
        'pending_rows' => 'ردیف‌های در انتظار',
        'rejected_rows' => 'ردیف‌های ردشده',
        'expires_at' => 'انقضا',
        'error_count' => 'تعداد خطاها',
    ],
];
