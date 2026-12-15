<?php

return [
    'actions' => [
        'employee.created' => 'ایجاد پروندهٔ کارمند',
        'employee.updated' => 'ویرایش پروندهٔ کارمند',
        'employee.status_changed' => 'تغییر وضعیت کارمند',
        'dependent.created' => 'افزودن وابستهٔ تحت تکفل',
        'dependent.updated' => 'ویرایش وابستهٔ تحت تکفل',
        'dependent.deleted' => 'حذف وابستهٔ تحت تکفل',
        'document.uploaded' => 'بارگذاری مدرک کارمند',
    ],

    'entities' => [
        'Employee' => 'کارمند',
        'Dependent' => 'وابستهٔ تحت تکفل',
        'Document' => 'مدرک کارمند',
    ],

    'fields' => [
        'insurance_no' => 'شمارهٔ بیمه',
        'insurance_number' => 'شمارهٔ بیمه',
        'national_id' => 'شناسهٔ ملی',
        'status' => 'وضعیت',
        'employee_no' => 'شمارهٔ کارمندی',
        'first_name' => 'نام',
        'last_name' => 'نام خانوادگی',
        'hire_date' => 'تاریخ استخدام',
        'termination_date' => 'پایان همکاری',
        'birth_date' => 'تاریخ تولد',
        'department_id' => 'شناسهٔ واحد',
        'position_id' => 'شناسهٔ عنوان شغلی',
        'employee_id' => 'کارمند',
        'name' => 'نام',
        'relation' => 'نسبت',
        'is_insured' => 'مشمول بیمه',
        'bank_name' => 'نام بانک',
        'bank_account_last4' => 'چهار رقم آخر حساب',
        'sheba_last4' => 'چهار رقم آخر شبا',
        'national_id_last4' => 'چهار رقم آخر کد ملی',
        'type' => 'نوع مدرک',
        'title' => 'عنوان',
        'original_name' => 'نام فایل',
        'mime_type' => 'نوع محتوا',
        'size_bytes' => 'حجم فایل',
        'file_hash' => 'هش فایل',
        'uploaded_by' => 'بارگذاری‌کننده',
    ],
];
