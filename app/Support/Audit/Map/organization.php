<?php

return [
    'actions' => [
        'company.onboarded' => 'ایجاد شرکت و مالک',
        'branch.created' => 'ایجاد شعبه',
        'branch.updated' => 'ویرایش شعبه',
        'branch.deleted' => 'حذف شعبه',
        'department.created' => 'ایجاد واحد سازمانی',
        'department.updated' => 'ویرایش واحد سازمانی',
        'department.deleted' => 'حذف واحد سازمانی',
        'position.created' => 'ایجاد عنوان شغلی',
        'position.updated' => 'ویرایش عنوان شغلی',
        'position.deleted' => 'حذف عنوان شغلی',
        'company.updated' => 'ویرایش اطلاعات شرکت',
    ],

    'entities' => [
        'Branch' => 'شعبه',
        'Department' => 'واحد سازمانی',
        'Position' => 'عنوان شغلی',
        'Company' => 'شرکت',
    ],

    'fields' => [
        'name' => 'نام',
        'national_id' => 'شناسهٔ ملی',
        'insurance_no' => 'شمارهٔ بیمه',
        'default_department' => 'واحد پیش‌فرض',
        'code' => 'کد',
        'title' => 'عنوان',
        'address' => 'نشانی',
        'registration_no' => 'شمارهٔ ثبت',
        'tax_no' => 'شمارهٔ مالیاتی',
        'branch_id' => 'شناسهٔ شعبه',
        'parent_id' => 'واحد والد',
        'housing_basis' => 'مبنای مسکن',
        'insurance_total_basis' => 'مبنای کل بیمه',
        'rounding_policy' => 'سیاست گردکردن',
        'owner_user_id' => 'شناسهٔ کاربر مالک',
        'default_branch' => 'شعبهٔ پیش‌فرض',
    ],
];
