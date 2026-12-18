<?php

namespace App\Http\Requests\Leave;

use App\Http\Requests\Concerns\NormalizesCanonicalDates;
use App\Models\LeaveEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeaveEntryRequest extends FormRequest
{
    use NormalizesCanonicalDates;

    public function authorize(): bool
    {
        return $this->user()?->can('create', LeaveEntry::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->mergeCanonicalDate('starts_on');
        $this->mergeCanonicalDate('ends_on');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'employee_id' => [
                'required',
                'integer',
                Rule::exists('employees', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'leave_type_id' => [
                'required',
                'integer',
                Rule::exists('leave_types', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId)
                ),
            ],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => 'انتخاب کارمند الزامی است.',
            'employee_id.integer' => 'شناسهٔ کارمند نامعتبر است.',
            'employee_id.exists' => 'کارمند انتخاب‌شده در همین شرکت ثبت نشده است.',
            'leave_type_id.required' => 'انتخاب نوع مرخصی الزامی است.',
            'leave_type_id.integer' => 'شناسهٔ نوع مرخصی نامعتبر است.',
            'leave_type_id.exists' => 'نوع مرخصی انتخاب‌شده در همین شرکت ثبت نشده است.',
            'starts_on.required' => 'تاریخ شروع مرخصی الزامی است.',
            'starts_on.date' => 'تاریخ شروع باید یک تاریخ شمسی معتبر مانند ۱۴۰۴/۱۰/۱۵ یا تاریخ میلادی باشد.',
            'ends_on.required' => 'تاریخ پایان مرخصی الزامی است.',
            'ends_on.date' => 'تاریخ پایان باید یک تاریخ شمسی معتبر مانند ۱۴۰۴/۱۰/۱۶ یا تاریخ میلادی باشد.',
            'ends_on.after_or_equal' => 'تاریخ پایان نمی‌تواند قبل از تاریخ شروع باشد.',
            'reason.max' => 'توضیح مرخصی نمی‌تواند بیش از ۱۰۰۰ نویسه باشد.',
        ];
    }
}
