<?php

namespace App\Http\Requests\Leave;

use App\Support\Jalali;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdjustLeaveBalanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('leave.balances.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $days = $this->input('days_x100');
        $reason = $this->input('reason');

        $this->merge([
            'days_x100' => is_string($days) ? Jalali::toLatinDigits(trim($days)) : $days,
            'reason' => is_string($reason) ? trim($reason) : $reason,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;
        $sameCompany = static fn ($query) => $query->where('company_id', $companyId);

        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')->where($sameCompany)],
            'leave_type_id' => ['nullable', 'integer', Rule::exists('leave_types', 'id')->where($sameCompany)],
            'days_x100' => ['required', 'integer', 'not_in:0', 'between:-36600,36600'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'employee_id.required' => 'انتخاب کارمند الزامی است.',
            'employee_id.exists' => 'کارمند انتخاب‌شده در همین شرکت ثبت نشده است.',
            'leave_type_id.exists' => 'نوع مرخصی انتخاب‌شده در همین شرکت ثبت نشده است.',
            'days_x100.required' => 'تعداد روز اصلاح الزامی است.',
            'days_x100.integer' => 'تعداد روز اصلاح باید عدد صحیح (بر حسب صدم روز) باشد.',
            'days_x100.not_in' => 'تعداد روز اصلاح نباید صفر باشد.',
            'days_x100.between' => 'تعداد روز اصلاح باید بین منفی ۳۶۶ تا مثبت ۳۶۶ روز باشد.',
            'reason.required' => 'دلیل اصلاح مانده الزامی است.',
            'reason.min' => 'دلیل اصلاح باید حداقل ۳ نویسه باشد.',
            'reason.max' => 'دلیل اصلاح حداکثر ۵۰۰ نویسه است.',
        ];
    }
}
