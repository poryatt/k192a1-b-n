<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\ReopenPayPeriodRequest;
use App\Http\Requests\Attendance\StorePayPeriodRequest;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Services\Time\AttendancePreflight;
use App\Services\Time\PayPeriodService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PeriodController extends Controller
{
    public function __construct(private readonly PayPeriodService $payPeriodService) {}

    public function index(): View
    {
        $this->authorize('viewAny', PayPeriod::class);

        return view('attendance.index', [
            'periods' => PayPeriod::query()
                ->withCount('batches')
                ->orderByDesc('start_date')
                ->paginate(12)
                ->withQueryString(),
        ]);
    }

    public function store(StorePayPeriodRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $companyId = $request->user()->company_id;

        abort_if($companyId === null, 403);

        $period = $this->payPeriodService->create($companyId, $data);
        $days = Jalali::monthBounds(
            (int) $data['year_jalali'],
            (int) $data['month_jalali'],
        )[2];

        return redirect()
            ->route('attendance.periods.show', $period)
            ->with('status', "دورهٔ {$period->label()} با ".Jalali::toPersianDigits((string) $days).' روز ایجاد شد.');
    }

    public function close(PayPeriod $period): RedirectResponse
    {
        $this->authorize('close', $period);

        $closed = $this->payPeriodService->close($period);

        return redirect()
            ->route('attendance.periods.show', $closed)
            ->with('status', "دورهٔ {$closed->label()} بسته شد. ورود فایل و اصلاح کارکرد تا بازگشایی مجاز نیست.");
    }

    public function reopen(ReopenPayPeriodRequest $request, PayPeriod $period): RedirectResponse
    {
        $this->authorize('reopen', $period);

        $reason = (string) $request->validated('reason');

        $reopened = $this->payPeriodService->reopen($period, $reason);

        return redirect()
            ->route('attendance.periods.show', $reopened)
            ->with('status', "دورهٔ {$reopened->label()} با دلیل ثبت‌شده بازگشایی شد.");
    }

    public function show(PayPeriod $period, AttendancePreflight $preflight): View
    {
        $this->authorize('view', $period);

        $start = $period->start_date->toDateString();
        $end = $period->end_date->endOfDay()->toDateTimeString();

        $batches = AttendanceImportBatch::withoutGlobalScopes()
            ->with(['importer', 'voider'])
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->orderByDesc('id')
            ->get();

        $activeBatchIds = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('pay_period_id', $period->id)
            ->whereNull('voided_at')
            ->select('id');

        $pendingPunches = AttendancePunch::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->where('status', 'pending')
            ->whereIn('attendance_import_batch_id', $activeBatchIds)
            ->orderBy('work_date')
            ->orderBy('punch_at')
            ->orderBy('id')
            ->get();

        $dayTotal = AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->count();

        $attendanceDays = AttendanceDay::withoutGlobalScopes()
            ->with(['employee', 'correction.corrector'])
            ->where('company_id', $period->company_id)
            ->whereBetween('work_date', [$start, $end])
            ->orderByDesc('work_date')
            ->orderBy('employee_id')
            ->paginate(50)
            ->withQueryString();

        $employees = Employee::withoutGlobalScopes()
            ->where('company_id', $period->company_id)
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'employee_no']);

        return view('attendance.show', [
            'period' => $period,
            'batches' => $batches,
            'pendingPunches' => $pendingPunches,
            'attendanceDays' => $attendanceDays,
            'dayTotal' => $dayTotal,
            'employees' => $employees,
            'preflight' => $preflight->evaluate($period),
            'canManage' => request()->user()->can('attendance.manage'),
            'companyTimezone' => $period->company?->timezone ?? config('app.timezone'),
        ]);
    }

    public function template(Request $request): Response
    {
        $this->authorize('viewAny', PayPeriod::class);

        $csv = implode("\n", [
            'employee_no,work_date,check_in,check_out',
            'EMP-1001,1405/09/01,08:00,17:00',
            'EMP-1001,1405/09/02,08:00,17:00',
        ])."\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="attendance-template.csv"',
        ]);
    }
}
