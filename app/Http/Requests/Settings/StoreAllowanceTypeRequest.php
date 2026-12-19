<?php

namespace App\Http\Requests\Settings;

use App\Models\AllowanceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAllowanceTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', AllowanceType::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'taxable' => $this->boolean('taxable'),
            'insurable' => $this->boolean('insurable'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'code' => [
                'required', 'string', 'max:30',
                Rule::unique('allowance_types', 'code')
                    ->where('company_id', $companyId)
                    ->where(fn ($query) => $query->whereDate(
                        'effective_from',
                        (string) $this->input('effective_from'),
                    )),
            ],
            'name' => ['required', 'string', 'max:120'],
            'calc_type' => ['required', Rule::in(AllowanceType::CALC_TYPES)],
            'taxable' => ['boolean'],
            'insurable' => ['boolean'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'source_note' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.unique' => 'این کد در همین تاریخ اعتبار قبلاً ثبت شده است.',
            'calc_type.in' => 'نوع محاسبه باید «مبلغی» یا «درصدی» باشد؛ محاسبهٔ فرمولی در این نسخه پشتیبانی نمی‌شود.',
            'effective_to.after_or_equal' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
            'name.required' => 'نام نوع مزایا الزامی است.',
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->input('calc_type') === 'fixed' && $this->boolean('taxable') && ! $this->filled('source_note')) {
                    // Not a legal rule, just an explicit traceability reminder for taxable values.
                    $validator->errors()->add(
                        'source_note',
                        'برای نوع مزایای مشمول مالیات، منبع یا یادداشت مستند را ثبت کنید.',
                    );
                }
            },
        ];
    }
}
