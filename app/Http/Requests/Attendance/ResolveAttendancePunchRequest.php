<?php

namespace App\Http\Requests\Attendance;

use App\Models\AttendancePunch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveAttendancePunchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $punch = $this->route('punch');

        return $punch instanceof AttendancePunch
            && $this->user()?->can('update', $punch);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['assign', 'exclude'])],
            'employee_id' => ['nullable', 'integer', Rule::requiredIf(fn (): bool => $this->input('action') === 'assign')],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'نوع اقدام (نسبت دادن یا حذف از کارکرد) را انتخاب کنید.',
            'action.in' => 'نوع اقدام معتبر نیست.',
            'employee_id.required' => 'برای نسبت دادن ردیف، یک کارمند انتخاب کنید.',
            'employee_id.integer' => 'کارمند انتخاب‌شده معتبر نیست.',
            'reason.required' => 'دلیل اصلاح الزامی است.',
            'reason.min' => 'دلیل اصلاح باید دست‌کم ۵ نویسه باشد.',
            'reason.max' => 'دلیل اصلاح نمی‌تواند بیشتر از ۲۰۰ نویسه باشد.',
        ];
    }
}
