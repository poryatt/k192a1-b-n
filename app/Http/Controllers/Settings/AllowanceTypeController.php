<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AllowanceType;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AllowanceTypeController extends Controller
{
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

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', AllowanceType::class);
        $companyId = $request->user()->company_id;

        $data = $this->validated($request, $companyId, null);
        $type = AllowanceType::create($data);

        AuditLog::record(
            action: 'allowance_type.created',
            entityType: AllowanceType::class,
            entityId: $type->id,
            companyId: $type->company_id,
            after: $type->only(['code', 'name', 'calc_type', 'taxable', 'insurable', 'effective_from', 'effective_to', 'source_note']),
        );

        return back()->with('status', 'نوع مزایا ثبت شد.');
    }

    public function update(Request $request, AllowanceType $allowanceType): RedirectResponse
    {
        $this->authorize('update', $allowanceType);

        // Code, calculation mode and validity window are immutable once created:
        // contract values and any later payslips must stay explainable.
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'taxable' => ['sometimes', 'boolean'],
            'insurable' => ['sometimes', 'boolean'],
            'source_note' => ['nullable', 'string', 'max:200'],
        ], [
            'name.required' => 'نام نوع مزایا الزامی است.',
        ]);

        $before = $allowanceType->only(['name', 'taxable', 'insurable', 'source_note']);
        $allowanceType->fill([
            'name' => $data['name'],
            'taxable' => $request->boolean('taxable'),
            'insurable' => $request->boolean('insurable'),
            'source_note' => $data['source_note'] ?? null,
        ])->save();

        AuditLog::record(
            action: 'allowance_type.updated',
            entityType: AllowanceType::class,
            entityId: $allowanceType->id,
            companyId: $allowanceType->company_id,
            before: $before,
            after: $allowanceType->only(['name', 'taxable', 'insurable', 'source_note']),
        );

        return back()->with('status', 'نوع مزایا به‌روزرسانی شد.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?int $companyId, ?int $ignoreId): array
    {
        $request->merge([
            'taxable' => $request->boolean('taxable'),
            'insurable' => $request->boolean('insurable'),
        ]);

        $data = $request->validate([
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('allowance_types', 'code')
                    ->where('company_id', $companyId)
                    ->where(fn ($query) => $query->whereDate(
                        'effective_from',
                        (string) $request->input('effective_from'),
                    ))
                    ->ignore($ignoreId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'calc_type' => ['required', Rule::in(AllowanceType::CALC_TYPES)],
            'taxable' => ['boolean'],
            'insurable' => ['boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'source_note' => ['nullable', 'string', 'max:200'],
        ], [
            'code.unique' => 'این کد در همین تاریخ اعتبار قبلاً ثبت شده است.',
            'calc_type.in' => 'نوع محاسبه باید «مبلغی» یا «درصدی» باشد؛ محاسبهٔ فرمولی در این نسخه پشتیبانی نمی‌شود.',
            'effective_to.after_or_equal' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
            'name.required' => 'نام نوع مزایا الزامی است.',
        ]);

        if ($data['calc_type'] === 'fixed' && $request->boolean('taxable') && ! $request->filled('source_note')) {
            // Not a legal rule, just an explicit traceability reminder for taxable values.
            throw ValidationException::withMessages([
                'source_note' => 'برای نوع مزایای مشمول مالیات، منبع یا یادداشت مستند را ثبت کنید.',
            ]);
        }

        return $data;
    }
}
