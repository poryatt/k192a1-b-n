<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportAttendanceRequest;
use App\Models\AttendanceImportBatch;
use App\Models\PayPeriod;
use App\Services\Time\AttendanceImportService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;

class ImportController extends Controller
{
    public function store(
        ImportAttendanceRequest $request,
        PayPeriod $period,
        AttendanceImportService $service,
    ): RedirectResponse {
        $this->authorize('create', AttendanceImportBatch::class);
        $this->authorize('view', $period);

        $batch = $service->importUploadedFile($period, $request->file('file'), $request->user());

        $summary = 'فایل «'.$batch->original_name.'» ثبت شد: '
            .Jalali::toPersianDigits((string) $batch->accepted_rows).' ردیف پذیرفته، '
            .Jalali::toPersianDigits((string) $batch->pending_rows).' ردیف در صف اصلاح و '
            .Jalali::toPersianDigits((string) $batch->rejected_rows).' ردیف رد شد.';

        $redirect = redirect()->route('attendance.periods.show', $period);

        if ($batch->pending_rows > 0 || $batch->rejected_rows > 0) {
            return $redirect->with('warning', $summary.' پیش از ادامه، خطاها و ردیف‌های در صف اصلاح را بررسی کنید.');
        }

        return $redirect->with('status', $summary);
    }
}
