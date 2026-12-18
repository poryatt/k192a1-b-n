<?php

namespace App\Http\Controllers\Time;

use App\Http\Controllers\Controller;
use App\Http\Requests\Time\UpdateWorkweekRequest;
use App\Models\AuditLog;
use App\Models\WorkweekDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkweekController extends Controller
{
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

        /** @var list<int> $working */
        $working = array_values(array_unique(array_map(
            static fn ($weekday): int => (int) $weekday,
            $request->validated('working'),
        )));

        sort($working);

        DB::transaction(function () use ($companyId, $working): void {
            $before = WorkweekDay::query()
                ->withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('is_working', true)
                ->orderBy('weekday')
                ->pluck('weekday')
                ->map(static fn ($weekday): int => (int) $weekday)
                ->values()
                ->all();

            foreach (range(0, 6) as $weekday) {
                WorkweekDay::withoutGlobalScopes()->updateOrCreate(
                    ['company_id' => $companyId, 'weekday' => $weekday],
                    ['is_working' => in_array($weekday, $working, true)],
                );
            }

            AuditLog::record(
                action: 'workweek.updated',
                entityType: WorkweekDay::class,
                entityId: null,
                companyId: $companyId,
                before: ['working_weekdays' => $before],
                after: ['working_weekdays' => $working],
            );
        });

        return redirect()
            ->route('time.workweek.edit')
            ->with('status', 'هفتهٔ کاری شرکت ذخیره شد. این تنظیم دادهٔ پیکربندی شرکت است، نه یک قاعدهٔ قانونی.');
    }
}
