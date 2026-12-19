<?php

namespace App\Http\Controllers\Time;

use App\Http\Controllers\Controller;
use App\Http\Requests\Time\StoreHolidayRequest;
use App\Models\Holiday;
use App\Services\Time\HolidayService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(private readonly HolidayService $holidayService) {}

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

        $holiday = $this->holidayService->create($companyId, $data);

        return redirect()
            ->route('time.holidays.index')
            ->with('status', "تعطیلی «{$holiday->title_fa}» ثبت شد. این رکورد ساختگی است و منبع رسمی نیست.");
    }

    public function destroy(Holiday $holiday): RedirectResponse
    {
        $this->authorize('delete', $holiday);

        $title = $holiday->title_fa;

        $this->holidayService->delete($holiday);

        return redirect()
            ->route('time.holidays.index')
            ->with('status', "تعطیلی «{$title}» حذف شد.");
    }
}
