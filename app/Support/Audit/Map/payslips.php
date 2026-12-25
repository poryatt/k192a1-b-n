<?php

return [
    'actions' => [
        'payslip.generated' => 'تولید رونوشت فیش حقوقی',
        'payslip.printed' => 'چاپ فیش حقوقی',
        'payslip.batch_printed' => 'چاپ گروهی فیش حقوقی',
    ],

    'entities' => [
        'PayslipSnapshot' => 'رونوشت فیش حقوقی',
        'PayrollRun' => 'دورهٔ حقوق',
    ],

    'fields' => [
        'run_id' => 'دورهٔ حقوق',
        'payslip_id' => 'رونوشت فیش حقوقی',
        'snapshots_generated' => 'رونوشت‌های تولیدشده',
        'snapshots_existing' => 'رونوشت‌های موجود',
        'total' => 'جمع رونوشت‌ها',
        'page' => 'صفحه',
        'per_page' => 'تعداد در هر صفحه',
        'count' => 'تعداد در صفحه',
        'first_payslip_id' => 'نخستین رونوشت',
        'last_payslip_id' => 'آخرین رونوشت',
        'checksum' => 'اثر انگشت',
    ],
];
