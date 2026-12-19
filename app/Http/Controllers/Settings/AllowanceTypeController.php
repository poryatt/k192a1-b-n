<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreAllowanceTypeRequest;
use App\Http\Requests\Settings\UpdateAllowanceTypeRequest;
use App\Models\AllowanceType;
use App\Services\People\AllowanceTypeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AllowanceTypeController extends Controller
{
    public function __construct(private readonly AllowanceTypeService $allowanceTypeService) {}

    public function index(): View
    {
        $this->authorize('viewAny', AllowanceType::class);

        return view('settings.allowance-types', [
            'allowanceTypes' => AllowanceType::query()
                ->orderBy('name')
                ->orderByDesc('effective_from')
                ->get(),
        ]);
    }

    public function store(StoreAllowanceTypeRequest $request): RedirectResponse
    {
        $this->allowanceTypeService->create($request->user()->company_id, $request->validated());

        return back()->with('status', 'نوع مزایا ثبت شد.');
    }

    public function update(UpdateAllowanceTypeRequest $request, AllowanceType $allowanceType): RedirectResponse
    {
        $this->allowanceTypeService->update($allowanceType, $request->validated());

        return back()->with('status', 'نوع مزایا به‌روزرسانی شد.');
    }
}
