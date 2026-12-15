<?php

return [
    'actions' => [
        'holiday.created' => 'ثبت تعطیلی شرکت',
        'holiday.deleted' => 'حذف تعطیلی شرکت',
        'workweek.updated' => 'به‌روزرسانی هفتهٔ کاری',
    ],

    'entities' => [
        'Holiday' => 'تعطیلی',
        'WorkweekDay' => 'روز هفتهٔ کاری',
    ],

    'fields' => [
        'holiday_date' => 'تاریخ تعطیلی',
        'title_fa' => 'عنوان تعطیلی',
        'is_synthetic' => 'ساختگی',
        'source_reference' => 'منبع یا یادداشت',
        'working_weekdays' => 'روزهای کاری',
    ],
];
