<?php

namespace App\Http\Controllers\Time;

use App\Http\Controllers\Controller;
use App\Http\Requests\Time\StoreHolidayRequest;
use App\Models\AuditLog;
use App\Models\Holiday;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Holiday::class);

        return view('time.holidays.index', [
            'holidays' => Holiday::query()
                ->orderByDesc('holiday_date')
                ->paginate(20)
                ->withQueryString(),
            'canManage' => auth()->user()?->can('create', Holiday::class) ?? false,
        ]);
    }

    public function store(StoreHolidayRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $companyId = $request->user()->company_id;

        abort_if($companyId === null, 403);

        $holiday = DB::transaction(function () use ($data, $companyId): Holiday {
            try {
                $holiday = Holiday::create([
                    'company_id' => $companyId,
                    'holiday_date' => $data['holiday_date'],
                    'title_fa' => $data['title_fa'],
                    'is_synthetic' => true,
                    'source_reference' => $data['source_reference'] ?? null,
                ]);
            } catch (UniqueConstraintViolationException) {
                // The request rule catches this first; this covers a race
                // between validation and insert.
                throw ValidationException::withMessages([
                    'holiday_date' => 'برای این تاریخ قبلاً تعطیلی در همین شرکت ثبت شده است.',
                ]);
            }

            AuditLog::record(
                action: 'holiday.created',
                entityType: Holiday::class,
                entityId: $holiday->id,
                companyId: $companyId,
                after: $this->auditable($holiday),
            );

            return $holiday;
        });

        return redirect()
            ->route('time.holidays.index')
            ->with('status', "تعطیلی «{$holiday->title_fa}» ثبت شد. این رکورد ساختگی است و منبع رسمی نیست.");
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $this->authorize('delete', $holiday);

        $before = $this->auditable($holiday);
        $title = $holiday->title_fa;

        DB::transaction(function () use ($holiday, $before): void {
            AuditLog::record(
                action: 'holiday.deleted',
                entityType: Holiday::class,
                entityId: $holiday->id,
                companyId: $holiday->company_id,
                before: $before,
            );

            $holiday->delete();
        });

        return redirect()
            ->route('time.holidays.index')
            ->with('status', "تعطیلی «{$title}» حذف شد.");
    }

    /**
     * @return array<string, mixed>
     */
    private function auditable(Holiday $holiday): array
    {
        return [
            'holiday_date' => $holiday->holiday_date->toDateString(),
            'title_fa' => $holiday->title_fa,
            'is_synthetic' => $holiday->is_synthetic,
            'source_reference' => $holiday->source_reference,
        ];
    }
}
