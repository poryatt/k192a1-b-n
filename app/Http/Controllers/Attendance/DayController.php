<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CorrectAttendanceDayRequest;
use App\Models\AttendanceDay;
use App\Models\PayPeriod;
use App\Services\Time\AttendanceImportService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class DayController extends Controller
{
    public function correct(
        CorrectAttendanceDayRequest $request,
        PayPeriod $period,
        AttendanceDay $day,
        AttendanceImportService $service,
    ): RedirectResponse {
        $this->authorize('view', $period);
        $this->authorize('correct', $day);

        if ($day->company_id !== $period->company_id
            || $day->work_date->toDateString() < $period->start_date->toDateString()
            || $day->work_date->toDateString() > $period->end_date->toDateString()) {
            abort(404);
        }

        if (! $period->isOpen()) {
            throw ValidationException::withMessages([
                'period' => 'این دوره بسته شده است و اصلاح روز کارکرد در آن مجاز نیست.',
            ]);
        }

        $correction = $service->correctDay(
            $period,
            $day,
            (string) $request->validated('first_in'),
            (string) $request->validated('last_out'),
            (string) $request->validated('reason'),
            $request->user(),
        );

        return redirect()
            ->route('attendance.periods.show', $period)
            ->with('status', 'روز '.Jalali::toPersianDigits((string) Jalali::date($correction->work_date)).' برای '
                .$day->employee->full_name.' اصلاح شد. اصلاح شمارهٔ '
                .Jalali::toPersianDigits((string) $correction->id)
                .' در سابقهٔ تغییرات ثبت شد.');
    }
}
