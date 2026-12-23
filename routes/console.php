<?php

use App\Services\Time\AttendancePreviewService;
use App\Support\Jalali;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('attendance:purge-previews', function () {
    $deleted = app(AttendancePreviewService::class)->purgeExpired();

    $this->info(Jalali::toPersianDigits((string) $deleted).' پیش‌نمایش منقضی حذف شد.');
})->purpose('حذف پیش‌نمایش‌های منقضی ورود کارکرد');

Schedule::command('attendance:purge-previews')->hourly()->withoutOverlapping();
