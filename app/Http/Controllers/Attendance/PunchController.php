<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ResolveAttendancePunchRequest;
use App\Models\AttendancePunch;
use App\Services\Time\AttendanceImportService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;

class PunchController extends Controller
{
    public function resolve(
        ResolveAttendancePunchRequest $request,
        AttendancePunch $punch,
        AttendanceImportService $service,
    ): RedirectResponse {
        $this->authorize('update', $punch);

        $batch = $punch->batch;
        $period = $batch?->period;

        abort_if($period === null, 404);

        $updated = $service->resolve(
            $punch,
            (string) $request->validated('action'),
            $request->filled('employee_id') ? (int) $request->validated('employee_id') : null,
            (string) $request->validated('reason'),
            $request->user(),
        );

        $message = $updated->status === 'accepted'
            ? 'ردیف تردد به کارمند نسبت داده شد.'
            : 'ردیف تردد با دلیل ثبت‌شده از کارکرد این دوره خارج شد.';

        return redirect()
            ->route('attendance.periods.show', $period)
            ->with('status', $message.' شمارهٔ ردیف فایل: '.Jalali::toPersianDigits((string) $updated->row_number).'.');
    }
}
