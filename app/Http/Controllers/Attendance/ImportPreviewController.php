<?php

namespace App\Http\Controllers\Attendance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CommitAttendanceImportPreviewRequest;
use App\Http\Requests\Attendance\StoreAttendanceImportPreviewRequest;
use App\Models\AttendanceImportPreview;
use App\Models\PayPeriod;
use App\Services\Time\AttendancePreviewService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ImportPreviewController extends Controller
{
    public function create(Request $request): View
    {
        $this->authorize('create', AttendanceImportPreview::class);

        $companyId = $request->user()->company_id;

        abort_if($companyId === null, 403);

        $periods = PayPeriod::query()
            ->where('company_id', $companyId)
            ->where('status', 'open')
            ->orderByDesc('year_jalali')
            ->orderByDesc('month_jalali')
            ->get();

        return view('attendance.import.create', [
            'periods' => $periods,
        ]);
    }

    public function store(
        StoreAttendanceImportPreviewRequest $request,
        AttendancePreviewService $previews,
    ): RedirectResponse {
        $this->authorize('create', AttendanceImportPreview::class);

        $periodId = (int) $request->validated('pay_period_id');
        $period = PayPeriod::query()
            ->where('company_id', $request->user()->company_id)
            ->find($periodId);

        if ($period === null) {
            throw ValidationException::withMessages([
                'pay_period_id' => 'دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.',
            ]);
        }

        $preview = $previews->createPreview($period, $request->file('file'), $request->user());

        return redirect()
            ->route('attendance.import.preview.show', $preview)
            ->with('status', 'پیش‌نمایش فایل ساخته شد. نقشهٔ ستون‌ها و خطاهای ردیفی را بررسی کنید.');
    }

    public function show(
        AttendanceImportPreview $preview,
        AttendancePreviewService $previews,
    ): View|Response {
        $this->authorize('view', $preview);

        if ($preview->isExpired()) {
            $previews->deletePreview($preview);

            return response()->view('attendance.import.expired', [
                'message' => 'مهلت این پیش‌نمایش به پایان رسیده است.',
            ], 410);
        }

        $preview->load('period');
        $analysis = $previews->analyzePreview($preview);

        return view('attendance.import.show', [
            'preview' => $preview,
            'canCommit' => request()->user()->can('commit', $preview),
            'fieldLabels' => AttendancePreviewService::FIELD_LABELS,
            'duplicateFilePeriod' => $analysis['duplicate_file_period'],
            'duplicateRows' => $analysis['duplicate_rows'],
            'unmatchedEmployees' => $analysis['unmatched_employees'],
        ]);
    }

    public function commit(
        CommitAttendanceImportPreviewRequest $request,
        AttendanceImportPreview $preview,
        AttendancePreviewService $previews,
    ): RedirectResponse|Response {
        $this->authorize('commit', $preview);

        if ($preview->isExpired()) {
            $previews->deletePreview($preview);

            return response()->view('attendance.import.expired', [
                'message' => 'مهلت این پیش‌نمایش به پایان رسیده است.',
            ], 410);
        }

        $periodId = (int) $preview->pay_period_id;
        $batch = $previews->commitPreview($preview, $request->input('mapping'), $request->user());

        $summary = 'فایل «'.$batch->original_name.'» پس از پیش‌نمایش ثبت شد: '
            .Jalali::toPersianDigits((string) $batch->accepted_rows).' ردیف پذیرفته، '
            .Jalali::toPersianDigits((string) $batch->pending_rows).' ردیف در صف اصلاح و '
            .Jalali::toPersianDigits((string) $batch->rejected_rows).' ردیف رد شد.';

        $redirect = redirect()
            ->route('attendance.periods.show', $periodId)
            ->with('status', $summary);

        if ($batch->pending_rows > 0 || $batch->rejected_rows > 0) {
            $redirect->with('warning', 'پیش از ادامه، خطاها و ردیف‌های در صف اصلاح را بررسی کنید.');
        }

        return $redirect;
    }
}
