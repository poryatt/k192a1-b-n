<?php

return [
    'actions' => [
        'attendance.period_created' => 'ایجاد دورهٔ کارکرد',
        'attendance.period_closed' => 'بستن دورهٔ کارکرد',
        'attendance.period_reopened' => 'بازگشایی دورهٔ کارکرد',
        'attendance.imported' => 'ورود فایل کارکرد',
        'attendance.batch_voided' => 'ابطال فایل کارکرد',
        'attendance.punch_resolved' => 'اصلاح تردد در صف اصلاح',
        'attendance.day_corrected' => 'اصلاح روز کارکرد',
        'attendance.day_rebuilt' => 'بازسازی روز کارکرد',
        'attendance.import_previewed' => 'ساخت پیش‌نمایش ورود فایل کارکرد',
        'attendance.import_preview_deleted' => 'حذف پیش‌نمایش ورود کارکرد',
    ],

    'entities' => [
        'PayPeriod' => 'دورهٔ کارکرد',
        'AttendanceImportBatch' => 'فایل ورود کارکرد',
        'AttendancePunch' => 'تردد',
        'AttendanceImportPreview' => 'پیش‌نمایش ورود کارکرد',
        'AttendanceDay' => 'روز کارکرد',
        'AttendanceDayCorrection' => 'اصلاح روز کارکرد',
    ],
];
