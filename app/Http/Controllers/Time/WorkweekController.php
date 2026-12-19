<?php

namespace App\Http\Controllers\Time;

use App\Http\Controllers\Controller;
use App\Http\Requests\Time\UpdateWorkweekRequest;
use App\Models\WorkweekDay;
use App\Services\Time\WorkweekService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class WorkweekController extends Controller
{
    public function __construct(private readonly WorkweekService $workweekService) {}

    public function edit(): View
    {
        $this->authorize('viewAny', WorkweekDay::class);

        /** @var array<int, bool> $configured */
        $configured = WorkweekDay::query()
            ->pluck('is_working', 'weekday')
            ->map(static fn ($isWorking): bool => (bool) $isWorking)
            ->all();

        $days = [];

        foreach (WorkweekDay::PERSIAN_WEEKDAYS as $weekday => $label) {
            $days[] = [
                'weekday' => $weekday,
                'label' => $label,
                'is_working' => $configured[$weekday] ?? false,
            ];
        }

        return view('time.workweek.edit', [
            'days' => $days,
            'canManage' => auth()->user()?->can('update', WorkweekDay::class) ?? false,
            'configured' => $configured !== [],
        ]);
    }

    public function update(UpdateWorkweekRequest $request): RedirectResponse
    {
        $companyId = $request->user()->company_id;

        abort_if($companyId === null, 403);

        $this->workweekService->update($companyId, $request->validated('working'));

        return redirect()
            ->route('time.workweek.edit')
            ->with('status', 'هفتهٔ کاری شرکت ذخیره شد. این تنظیم دادهٔ پیکربندی شرکت است، نه یک قاعدهٔ قانونی.');
    }
}
