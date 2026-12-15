<?php

return [
    'actions' => [
        'branch.created' => 'ایجاد شعبه',
        'branch.updated' => 'ویرایش شعبه',
        'department.created' => 'ایجاد واحد سازمانی',
        'department.updated' => 'ویرایش واحد سازمانی',
        'position.created' => 'ایجاد عنوان شغلی',
        'position.updated' => 'ویرایش عنوان شغلی',
        'company.updated' => 'ویرایش اطلاعات شرکت',
    ],

    'entities' => [
        'Branch' => 'شعبه',
        'Department' => 'واحد سازمانی',
        'Position' => 'عنوان شغلی',
        'Company' => 'شرکت',
    ],

    'fields' => [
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
    ],
];
